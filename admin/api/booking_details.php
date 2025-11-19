<?php
/**
 * API per ottenere i dettagli completi di una prenotazione
 * Endpoint: admin/api/booking_details.php?id={booking_id}
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Gestione errori per evitare output HTML
error_reporting(0);
ini_set('display_errors', 0);

try {
    // Carica configurazione admin
    require_once __DIR__ . '/../config.php';
    
    // Connessione al database usando la configurazione
    $db_config = getDbConfig();
    $dsn = "mysql:host={$db_config['host']};dbname={$db_config['dbname']};charset={$db_config['charset']}";
    
    $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Verifica parametri
    $booking_id = $_GET['id'] ?? null;
    
    if (!$booking_id || !is_numeric($booking_id)) {
        throw new Exception('ID prenotazione non valido');
    }
    
    // Query per ottenere tutti i dettagli della prenotazione
    // Seleziona colonne vecchie e nuove (compatibilità - gestisce entrambi i casi)
    // Se una colonna non esiste, MySQL darà errore, quindi usiamo try-catch
    $booking_query = "
        SELECT 
            eb.id,
            eb.booking_number,
            eb.event_id,
            eb.user_id,
            eb.guest_name,
            eb.guest_surname,
            eb.guest_email,
            eb.guest_phone,
            eb.shipping_address,
            eb.booking_date,
            eb.booking_time,
            eb.guests_count,
            eb.adults,
            eb.teens_9_17,
            eb.teens_11_16,
            eb.children_5_8,
            eb.children_0_11,
            eb.babies_0_4,
            eb.adult_price_used,
            eb.teen_price_used,
            eb.child_price_used,
            eb.baby_price_used,
            eb.language,
            eb.selected_language,
            eb.total_amount,
            eb.final_amount,
            eb.coupon_discount_amount,
            eb.status,
            eb.notes,
            eb.admin_note,
            eb.extra_data,
            eb.coupon_code,
            eb.gift_card_code,
            eb.gift_card_used_amount,
            eb.newsletter_consent,
            eb.payment_status,
            eb.payment_method,
            eb.payment_date,
            eb.stripe_session_id,
            eb.stripe_charge_id,
            eb.created_at,
            eb.updated_at,
            eb.reminder_sent_at,
            eb.followup_sent_at,
            eb.source,
            -- Dati evento
            e.title as event_title,
            e.send_reminder_email,
            e.reminder_hours_before,
            e.send_followup_email,
            e.followup_hours_after,
            e.slug as event_slug,
            e.description as event_description,
            e.duration_hours,
            e.location,
            e.price as event_base_price,
            e.capacity as event_capacity,
            e.experience_type,
            e.type as event_type,
            -- Dati utente (se disponibili)
            u.email as user_email,
            u.first_name as user_first_name,
            u.last_name as user_last_name,
            u.phone as user_phone
        FROM experience_bookings eb
        LEFT JOIN events e ON eb.event_id = e.id
        LEFT JOIN users u ON eb.user_id = u.id
        WHERE eb.id = :booking_id
    ";
    
    // Prova prima con tutte le colonne (nuove e vecchie)
    // Se fallisce, prova solo con le colonne vecchie (compatibilità)
    try {
        $stmt = $pdo->prepare($booking_query);
        $stmt->execute([':booking_id' => $booking_id]);
        $booking = $stmt->fetch();
     } catch (PDOException $e) {
         // Se la query fallisce, verifica quale colonna manca
         if (strpos($e->getMessage(), 'Unknown column') !== false) {
             // Se mancano le colonne vecchie (migrazione già eseguita), usa solo colonne nuove
             if (strpos($e->getMessage(), 'teens_11_16') !== false || strpos($e->getMessage(), 'children_0_11') !== false) {
                 $booking_query_fallback = str_replace(
                     ['eb.teens_11_16,', 'eb.children_0_11,'],
                     ['', ''],
                     $booking_query
                 );
             } 
             // Se mancano le colonne nuove (migrazione non ancora eseguita), usa solo colonne vecchie
             else if (strpos($e->getMessage(), 'teens_9_17') !== false || strpos($e->getMessage(), 'children_5_8') !== false || strpos($e->getMessage(), 'babies_0_4') !== false || strpos($e->getMessage(), 'baby_price_used') !== false) {
                 $booking_query_fallback = str_replace(
                     ['eb.teens_9_17,', 'eb.children_5_8,', 'eb.babies_0_4,', 'eb.baby_price_used,'],
                     ['', '', '', ''],
                     $booking_query
                 );
             } else {
                 throw $e; // Errore sconosciuto
             }
             
             $stmt = $pdo->prepare($booking_query_fallback);
             $stmt->execute([':booking_id' => $booking_id]);
             $booking = $stmt->fetch();
         } else {
             throw $e; // Rilancia se è un altro tipo di errore
         }
     }
    
    if (!$booking) {
        throw new Exception('Prenotazione non trovata');
    }
    
    // Decodifica extra_data se presente
    if ($booking['extra_data']) {
        try {
            $booking['extra_data_parsed'] = json_decode($booking['extra_data'], true);
        } catch (Exception $e) {
            $booking['extra_data_parsed'] = null;
        }
    } else {
        $booking['extra_data_parsed'] = null;
    }
    
    // Calcola statistiche aggiuntive
    $booking['total_guests_breakdown'] = [
        'adults' => (int)($booking['adults'] ?? 0),
        'teens' => (int)($booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0),
        'children' => (int)($booking['children_5_8'] ?? $booking['children_0_11'] ?? 0),
        'babies' => (int)($booking['babies_0_4'] ?? 0),
        'total' => (int)$booking['guests_count']
    ];
    
    // Calcola breakdown prezzi
    $adults = (int)($booking['adults'] ?? 0);
    $teens = (int)($booking['teens_9_17'] ?? $booking['teens_11_16'] ?? 0);
    $children = (int)($booking['children_5_8'] ?? $booking['children_0_11'] ?? 0);
    $babies = (int)($booking['babies_0_4'] ?? 0);
    $adult_price = (float)($booking['adult_price_used'] ?? 0);
    $teen_price = (float)($booking['teen_price_used'] ?? 0);
    $child_price = (float)($booking['child_price_used'] ?? 0);
    $baby_price = (float)($booking['baby_price_used'] ?? 0);
    
    // Calcola subtotal base (senza coupon e extra)
    $base_subtotal = ($adults * $adult_price) + ($teens * $teen_price) + ($children * $child_price) + ($babies * $baby_price);
    
    // Totale extra
    $extras_total = 0;
    if ($booking['extra_data_parsed'] && isset($booking['extra_data_parsed']['extras_total'])) {
        $extras_total = (float)$booking['extra_data_parsed']['extras_total'];
    }
    
    // Usa final_amount se disponibile, altrimenti total_amount
    $final_total = (float)($booking['final_amount'] ?? $booking['total_amount'] ?? 0);
    
    // Usa coupon_discount_amount se disponibile nel database
    $coupon_discount = (float)($booking['coupon_discount_amount'] ?? 0);
    
    // Se non c'è coupon_discount_amount ma c'è un coupon_code, calcolalo
    if ($coupon_discount <= 0 && !empty($booking['coupon_code'])) {
        $theoretical_total = $base_subtotal + $extras_total;
        $coupon_discount = max(0, $theoretical_total - $final_total);
    }
    
    $theoretical_total = $base_subtotal + $extras_total;
    
    $booking['price_breakdown'] = [
        'adults' => [
            'count' => $adults,
            'unit_price' => $adult_price,
            'total' => $adults * $adult_price
        ],
        'teens' => [
            'count' => $teens,
            'unit_price' => $teen_price,
            'total' => $teens * $teen_price
        ],
        'children' => [
            'count' => $children,
            'unit_price' => $child_price,
            'total' => $children * $child_price
        ],
        'babies' => [
            'count' => $babies,
            'unit_price' => $baby_price,
            'total' => $babies * $baby_price
        ],
        'base_subtotal' => $base_subtotal,
        'extras_total' => $extras_total,
        'theoretical_total' => $theoretical_total,
        'coupon_discount' => $coupon_discount,
        'final_total' => $final_total
    ];
    
    // Formatta date per visualizzazione
    if ($booking['booking_date']) {
        $booking['booking_date_formatted'] = date('d/m/Y', strtotime($booking['booking_date']));
        $booking['booking_date_long'] = date('l, d F Y', strtotime($booking['booking_date']));
    }
    
    if ($booking['created_at']) {
        $booking['created_at_formatted'] = date('d/m/Y H:i', strtotime($booking['created_at']));
    }
    
    if ($booking['updated_at']) {
        $booking['updated_at_formatted'] = date('d/m/Y H:i', strtotime($booking['updated_at']));
    }
    
    if ($booking['payment_date']) {
        $booking['payment_date_formatted'] = date('d/m/Y H:i', strtotime($booking['payment_date']));
    }
    
    // Status tradotti
    $status_translations = [
        'confirmed' => 'Confermata',
        'pending' => 'In attesa',
        'cancelled' => 'Cancellata',
        'completed' => 'Completata'
    ];
    
    $payment_status_translations = [
        'paid' => 'Pagato',
        'unpaid' => 'Non pagato',
        'refunded' => 'Rimborsato',
        'failed' => 'Fallito'
    ];
    
    $booking['status_translated'] = $status_translations[$booking['status']] ?? $booking['status'];
    $booking['payment_status_translated'] = $payment_status_translations[$booking['payment_status']] ?? $booking['payment_status'];
    
    // Log info per debug
    logInfo('Booking details loaded', [
        'booking_id' => $booking_id,
        'booking_number' => $booking['booking_number'],
        'guest' => $booking['guest_name'] . ' ' . $booking['guest_surname'],
        'total_amount' => $booking['total_amount']
    ]);
    
    // Risposta JSON
    echo json_encode([
        'success' => true,
        'booking' => $booking,
        'meta' => [
            'generated_at' => date('Y-m-d H:i:s'),
            'booking_id' => $booking_id,
            'app_version' => APP_VERSION
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    logError('Database error in booking details', ['error' => $e->getMessage(), 'booking_id' => $_GET['id'] ?? null]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore database',
        'details' => DEBUG_MODE ? $e->getMessage() : 'Errore nel caricamento dettagli prenotazione',
        'code' => 'DB_ERROR'
    ]);
} catch (Exception $e) {
    logError('Error in booking details', ['error' => $e->getMessage(), 'booking_id' => $_GET['id'] ?? null]);
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'details' => DEBUG_MODE ? $e->getMessage() : 'Errore nel caricamento dettagli',
        'code' => 'API_ERROR'
    ]);
}
?>
