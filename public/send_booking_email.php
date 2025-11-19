<?php
/**
 * Endpoint per invio automatico email di prenotazione
 * 
 * Questo file viene chiamato automaticamente quando una prenotazione viene completata
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/email/config.php';
require_once BASEPATH . '/src/email/EmailManager.php';
require_once BASEPATH . '/src/email/PDFGenerator.php';

// Imposta header JSON
header('Content-Type: application/json; charset=UTF-8');

// Verifica metodo HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo non consentito']);
    exit;
}

try {
    // Recupera booking_id o booking_number
    $booking_id = $_POST['booking_id'] ?? null;
    $booking_number = $_POST['booking_number'] ?? null;
    
    // Recupera dati prenotazione dal database
    if ($booking_id && is_numeric($booking_id)) {
        $whereClause = 'eb.id = ' . (int)$booking_id;
    } elseif (!empty($booking_number)) {
        $safeNumber = db_escape($booking_number);
        $whereClause = "eb.booking_number = '" . $safeNumber . "'";
    } else {
        throw new Exception('Parametro prenotazione mancante: specificare booking_id o booking_number');
    }

    $booking_sql = "SELECT 
        eb.*,
        e.title as experience_title,
        e.price as experience_price,
        e.requires_approval,
        e.location as event_location,
        e.email_template as email_template,
        u.password as user_password
    FROM experience_bookings eb
    LEFT JOIN events e ON eb.event_id = e.id
    LEFT JOIN users u ON eb.user_id = u.id
    WHERE $whereClause";
    
    $booking = db_fetch_assoc($booking_sql);
    
    if (!$booking) {
        throw new Exception('Prenotazione non trovata');
    }
    
    // Calcola importo da DB con fallback robusto
    $eventLocation = $booking['event_location'];
    if (empty(trim((string)$eventLocation))) {
        $eventLocation = 'Località Castelletto, 39 – Monforte d\'Alba (CN)';
    }

    $totalAmountDb = (float)($booking['total_amount'] ?? 0);
    $finalAmountDb = (float)($booking['final_amount'] ?? 0);
    if ($finalAmountDb <= 0) {
        $adults = (int)($booking['adults'] ?? $booking['guests_count'] ?? 0);
        $teens = (int)($booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0);
        $children = (int)($booking['children_5_8'] ?? $booking['children_0_11'] ?? 0);
        $babies = (int)($booking['babies_0_4'] ?? 0);
        $adultPrice = (float)($booking['adult_price_used'] ?? 0);
        $teenPrice = (float)($booking['teen_price_used'] ?? 0);
        $childPrice = (float)($booking['child_price_used'] ?? 0);
        $babyPrice = (float)($booking['baby_price_used'] ?? 0);
        $couponDiscount = (float)($booking['coupon_discount_amount'] ?? 0);
        $computed = ($adults * $adultPrice) + ($teens * $teenPrice) + ($children * $childPrice) + ($babies * $babyPrice);
        $finalAmountDb = max(0, $computed - $couponDiscount);
        if ($finalAmountDb <= 0 && $totalAmountDb > 0) {
            $finalAmountDb = (float)$totalAmountDb;
        }
    }

    // Prepara i dati per l'email
    $bookingData = [
        'id' => $booking['id'],
        'user_name' => $booking['guest_name'] . ' ' . $booking['guest_surname'],
        'user_email' => $booking['guest_email'],
        'experience_title' => $booking['experience_title'],
        'booking_date' => date('d/m/Y', strtotime($booking['booking_date'])),
        'booking_time' => $booking['booking_time'] ?? 'Da confermare',
        'guests_count' => $booking['guests_count'],
        'total_amount' => $totalAmountDb,
        'final_amount' => $finalAmountDb,
        'language' => $booking['language'] ?? '',
        'selected_language' => $booking['selected_language'] ?? '',
        'special_requests' => $booking['special_requests'] ?? '',
        'requires_approval' => $booking['requires_approval'] ?? true,
        'event_location' => $eventLocation,
        'email_template' => $booking['email_template'] ?? 'classico'
    ];
    
    // Inizializza EmailManager
    $emailManager = new EmailManager();
    
    // Determina il tipo di email da inviare
    $emailResult = null;
    
    // Se l'esperienza richiede approvazione inviamo la richiesta; altrimenti conferma immediata
    if ($bookingData['requires_approval']) {
        $emailResult = $emailManager->sendBookingRequestEmail(
            $bookingData['user_email'],
            $bookingData,
            $bookingData['email_template']
        );
    } else {
        // Invia email di conferma immediata
        $emailResult = $emailManager->sendBookingConfirmationEmail(
            $bookingData['user_email'],
            $bookingData
        );
    }
    
    // Genera PDF se l'email è stata inviata con successo
    $pdfResult = null;
    if (is_array($emailResult) && ($emailResult['success'] ?? false)) {
        $pdfGenerator = new PDFGenerator();
        $pdfResult = $pdfGenerator->generateBookingPDF($bookingData);
        
        // Aggiorna il database con lo stato dell'email
        $update_sql = "UPDATE experience_bookings SET 
            email_sent = 1, 
            email_sent_at = NOW(),
            email_id = ?,
            pdf_filename = ?
            WHERE id = ?";
        
        db_prepared_query($update_sql, 'ssi', [
            $emailResult['email_id'],
            $pdfResult['success'] ? $pdfResult['filename'] : null,
            $booking_id
        ]);
    }
    
    // Prepara risposta
    $response = [
        'success' => (bool)($emailResult['success'] ?? false),
        'booking_id' => $booking['id'] ?? $booking_id,
        'booking_number' => $booking['booking_number'] ?? $booking_number,
        'email' => [
            'sent' => $emailResult['success'],
            'email_id' => $emailResult['email_id'] ?? null,
            'send_time' => $emailResult['send_time'] ?? 0,
            'recipient' => $bookingData['user_email'],
            'type' => $bookingData['requires_approval'] ? ('booking_request:' . ($bookingData['email_template'] ?? 'classico')) : 'booking_confirmation'
        ],
        'pdf' => $pdfResult ? [
            'generated' => $pdfResult['success'],
            'filename' => $pdfResult['filename'] ?? null,
            'size' => $pdfResult['size'] ?? 0
        ] : null
    ];
    
    if (!$emailResult['success']) {
        $response['error'] = $emailResult['error'];
    }
    
    // Log dell'operazione
    error_log("Email prenotazione inviata - ID: $booking_id, Email: {$bookingData['user_email']}, Success: " . ($emailResult['success'] ? 'true' : 'false'));
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Errore invio email prenotazione: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 