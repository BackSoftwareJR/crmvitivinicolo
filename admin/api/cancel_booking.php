<?php
// API per annullamento prenotazioni

// Pulisci qualsiasi output precedente
if (ob_get_level()) {
    ob_end_clean();
}

// Inizia nuovo output buffer
ob_start();

// Gestione errori per evitare output HTML
error_reporting(0);
ini_set('display_errors', 0);

// Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestione preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    exit(0);
}

// Solo metodi POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

try {
    // Carica configurazione admin (cattura eventuali output)
    ob_start();
    require_once __DIR__ . '/../config.php';
    $configOutput = ob_get_clean();
    
    // Log eventuali output indesiderati
    if (!empty($configOutput)) {
        error_log("Config output captured: " . $configOutput);
    }
    
    // Connessione al database
    $db_config = getDbConfig();
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Leggi i dati JSON dal body della richiesta
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati richiesta non validi');
    }
    
    $booking_id = $input['booking_id'] ?? null;
    $reason = trim($input['reason'] ?? '');
    $refund_status = $input['refund_status'] ?? 'not_required';
    $cancelled_by = $input['cancelled_by'] ?? 'admin';
    
    // Validazione parametri
    if (!$booking_id) {
        throw new Exception('ID prenotazione mancante');
    }
    
    if (!$reason) {
        throw new Exception('Motivo annullamento obbligatorio');
    }
    
    // Validazione refund_status
    $valid_refund_statuses = ['not_required', 'pending', 'completed', 'failed'];
    if (!in_array($refund_status, $valid_refund_statuses)) {
        throw new Exception('Stato rimborso non valido');
    }
    
    // Inizia transazione
    $pdo->beginTransaction();
    
    // 1. Ottieni i dati della prenotazione originale
    $booking_query = "
        SELECT eb.*, e.title as event_title, e.location, e.duration_hours
        FROM experience_bookings eb
        JOIN events e ON eb.event_id = e.id
        WHERE eb.id = :booking_id
        AND eb.status IN ('confirmed', 'pending')
    ";
    
    $booking_stmt = $pdo->prepare($booking_query);
    $booking_stmt->execute([':booking_id' => $booking_id]);
    $booking = $booking_stmt->fetch();
    
    if (!$booking) {
        throw new Exception('Prenotazione non trovata o già annullata');
    }
    
    logInfo('Cancelling booking', [
        'booking_id' => $booking_id,
        'customer' => $booking['guest_name'] . ' ' . $booking['guest_surname'],
        'event' => $booking['event_title'],
        'date' => $booking['booking_date'],
        'time' => $booking['booking_time'],
        'reason' => $reason
    ]);
    
    // 2. Inserisci nella tabella cancelled_bookings (cestino)
    $insert_cancelled_query = "
        INSERT INTO cancelled_bookings (
            original_booking_id, event_id, booking_number, guest_name, guest_surname, 
            guest_email, guest_phone, shipping_address, booking_date, booking_time,
            guests_count, adults, teens_9_17, children_5_8, babies_0_4, adult_price_used,
            teen_price_used, child_price_used, baby_price_used, language, selected_language,
            total_amount, status, notes, admin_note, extra_data, coupon_code,
            payment_status, payment_method, payment_date, stripe_session_id,
            created_at, updated_at, cancelled_at, cancelled_by, cancellation_reason,
            refund_status, refund_amount, refund_notes
        ) VALUES (
            :original_booking_id, :event_id, :booking_number, :guest_name, :guest_surname,
            :guest_email, :guest_phone, :shipping_address, :booking_date, :booking_time,
            :guests_count, :adults, :teens_9_17, :children_5_8, :babies_0_4, :adult_price_used,
            :teen_price_used, :child_price_used, :baby_price_used, :language, :selected_language,
            :total_amount, 'cancelled', :notes, :admin_note, IFNULL(:extra_data, '{}'), :coupon_code,
            'cancelled', :payment_method, :payment_date, :stripe_session_id,
            :created_at, :updated_at, NOW(), :cancelled_by, :cancellation_reason,
            :refund_status, :refund_amount, :refund_notes
        )
    ";
    
    $refund_amount = ($refund_status === 'completed') ? $booking['total_amount'] : 0.00;
    $refund_notes = ($refund_status !== 'not_required') ? "Rimborso richiesto per annullamento: {$reason}" : null;
    
    $insert_stmt = $pdo->prepare($insert_cancelled_query);
    // Prepara i dati per l'inserimento, gestendo correttamente il campo JSON
    $extra_data = $booking['extra_data'];
    if ($extra_data === null) {
        $extra_data = '{}'; // JSON vuoto se null
    } else if (is_string($extra_data) && empty($extra_data)) {
        $extra_data = '{}'; // JSON vuoto se stringa vuota
    } else if (is_string($extra_data) && !json_decode($extra_data)) {
        // Se è una stringa ma non è un JSON valido
        $extra_data = json_encode(['original_data' => $extra_data]);
    }
    
    $insert_stmt->execute([
        ':original_booking_id' => $booking['id'],
        ':event_id' => $booking['event_id'],
        ':booking_number' => $booking['booking_number'],
        ':guest_name' => $booking['guest_name'],
        ':guest_surname' => $booking['guest_surname'],
        ':guest_email' => $booking['guest_email'],
        ':guest_phone' => $booking['guest_phone'],
        ':shipping_address' => $booking['shipping_address'],
        ':booking_date' => $booking['booking_date'],
        ':booking_time' => $booking['booking_time'],
        ':guests_count' => $booking['guests_count'],
        ':adults' => $booking['adults'],
        ':teens_9_17' => ($booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0),
        ':children_5_8' => ($booking['children_5_8'] ?? $booking['children_0_11'] ?? 0),
        ':babies_0_4' => ($booking['babies_0_4'] ?? 0),
        ':adult_price_used' => $booking['adult_price_used'],
        ':teen_price_used' => $booking['teen_price_used'],
        ':child_price_used' => $booking['child_price_used'],
        ':baby_price_used' => ($booking['baby_price_used'] ?? 0),
        ':language' => $booking['language'],
        ':selected_language' => $booking['selected_language'],
        ':total_amount' => $booking['total_amount'],
        ':notes' => $booking['notes'],
        ':admin_note' => $booking['admin_note'],
        ':extra_data' => $extra_data,
        ':coupon_code' => $booking['coupon_code'],
        ':payment_method' => $booking['payment_method'],
        ':payment_date' => $booking['payment_date'],
        ':stripe_session_id' => $booking['stripe_session_id'],
        ':created_at' => $booking['created_at'],
        ':updated_at' => $booking['updated_at'],
        ':cancelled_by' => $cancelled_by,
        ':cancellation_reason' => $reason,
        ':refund_status' => $refund_status,
        ':refund_amount' => $refund_amount,
        ':refund_notes' => $refund_notes
    ]);
    
    $cancelled_booking_id = $pdo->lastInsertId();
    
    // 3. Elimina la prenotazione originale dalla tabella experience_bookings
    $delete_query = "DELETE FROM experience_bookings WHERE id = :booking_id";
    $delete_stmt = $pdo->prepare($delete_query);
    $delete_stmt->execute([':booking_id' => $booking_id]);
    
    // 4. Invia email di notifica al cliente
    try {
        ob_start();
        require_once __DIR__ . '/../../src/email/EmailManager.php';
        $emailManagerOutput = ob_get_clean();
        
        if (!empty($emailManagerOutput)) {
            error_log("EmailManager output captured: " . $emailManagerOutput);
        }
        
        $emailManager = new EmailManager();
        
        // Prepara i dati per l'email
        $emailData = [
            'guest_name' => $booking['guest_name'],
            'guest_surname' => $booking['guest_surname'],
            'guest_email' => $booking['guest_email'],
            'event_title' => $booking['event_title'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'booking_number' => $booking['booking_number'],
            'location' => $booking['location'],
            'guests_count' => $booking['guests_count'],
            'total_amount' => $booking['total_amount'],
            'cancellation_reason' => $reason,
            'refund_status' => $refund_status,
            'refund_amount' => $refund_amount,
            'cancelled_at' => date('Y-m-d H:i:s')
        ];
        
        // Determina la lingua dell'email
        $language = $booking['selected_language'] ?: $booking['language'] ?: 'it';
        
        $emailSent = $emailManager->sendBookingCancellationEmail($emailData, $language);
        
        if (!$emailSent) {
            logError('Failed to send cancellation email', [
                'booking_id' => $booking_id,
                'email' => $booking['guest_email'],
                'language' => $language
            ]);
        }
        
    } catch (Exception $emailError) {
        // Log l'errore ma non interrompere il processo di annullamento
        logError('Email sending failed during booking cancellation', [
            'booking_id' => $booking_id,
            'error' => $emailError->getMessage()
        ]);
        $emailSent = false;
    }
    
    // Commit della transazione
    $pdo->commit();
    
    logInfo('Booking successfully cancelled', [
        'booking_id' => $booking_id,
        'cancelled_booking_id' => $cancelled_booking_id,
        'email_sent' => $emailSent,
        'refund_status' => $refund_status
    ]);
    
    // Pulisci buffer e invia risposta di successo
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Prenotazione annullata con successo',
        'data' => [
            'original_booking_id' => $booking_id,
            'cancelled_booking_id' => $cancelled_booking_id,
            'customer_name' => $booking['guest_name'] . ' ' . $booking['guest_surname'],
            'event_title' => $booking['event_title'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'email_sent' => $emailSent,
            'refund_status' => $refund_status,
            'refund_amount' => $refund_amount
        ]
    ]);
    
} catch (PDOException $e) {
    // Rollback in caso di errore database
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    logError('Database error during booking cancellation', [
        'error' => $e->getMessage(),
        'booking_id' => $booking_id ?? 'unknown'
    ]);
    
    // Pulisci buffer e invia errore
    ob_end_clean();
    http_response_code(500);
    
    // Controlla se è un errore di tabella mancante
    $errorMessage = $e->getMessage();
    $isTableMissing = (strpos($errorMessage, "doesn't exist") !== false || 
                      strpos($errorMessage, "Table") !== false && strpos($errorMessage, "cancelled_bookings") !== false);
    
    if ($isTableMissing) {
        echo json_encode([
            'success' => false,
            'error' => 'Tabella cancelled_bookings non trovata. Vai a: /admin/api/check_cancelled_bookings_table.php per crearla automaticamente.',
            'details' => $errorMessage,
            'code' => 'TABLE_MISSING',
            'fix_url' => '/admin/api/check_cancelled_bookings_table.php'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Errore database durante l\'annullamento',
            'details' => $errorMessage,
            'code' => 'DB_ERROR'
        ]);
    }
    
} catch (Exception $e) {
    // Rollback in caso di errore generico
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    logError('Error during booking cancellation', [
        'error' => $e->getMessage(),
        'booking_id' => $booking_id ?? 'unknown'
    ]);
    
    // Pulisci buffer e invia errore
    ob_end_clean();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => 'CANCEL_ERROR'
    ]);
}
?>
