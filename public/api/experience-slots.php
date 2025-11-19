<?php
/**
 * API Experience Slots - LOGICA ROBUSTA
 * Ottiene gli slot disponibili per un'esperienza in una data specifica
 * USA LA STESSA LOGICA DELL'ADMIN CHE FUNZIONA
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__) . '/experience_booking.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function log_experience($message) {
    $timestamp = date('Y-m-d H:i:s');
    error_log("[$timestamp] EXPERIENCE-SLOTS: $message");
}

try {
    // Configurazione
    define('BASEPATH', dirname(dirname(__DIR__)));
    require_once BASEPATH . '/admin/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/admin/models/CalendarModel.php';
    require_once BASEPATH . '/admin/models/BookingModel.php';

    log_experience("=== API SLOTS CHIAMATA ===");
    log_experience("GET params: " . json_encode($_GET));
    log_experience("Timestamp: " . date('Y-m-d H:i:s'));
    log_experience("User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'));

    // Verifica parametri richiesti
    if (!isset($_GET['experience_id']) || !isset($_GET['date'])) {
        throw new Exception('Parametri mancanti: experience_id e date richiesti');
    }

    $experience_id = (int)$_GET['experience_id'];
    $date = $_GET['date']; // formato YYYY-MM-DD

    log_experience("Richiesta slot per esperienza $experience_id, data $date");

    // Validazione data
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        throw new Exception('Formato data non valido. Usare YYYY-MM-DD');
    }

    // Verifica che la data non sia nel passato
    if ($date < date('Y-m-d')) {
        throw new Exception('Non è possibile prenotare per date passate');
    }

    // Verifica che l'esperienza esista e sia attiva
    $exp_check_sql = "SELECT id, title, is_active FROM events WHERE id = $experience_id";
    $exp_check_result = db_query($exp_check_sql);
    if (!$exp_check_result || $exp_check_result->num_rows === 0) {
        log_experience("❌ Esperienza $experience_id non trovata");
        throw new Exception('Esperienza non trovata');
    }
    
    $exp_data = $exp_check_result->fetch_assoc();
    if (!$exp_data['is_active']) {
        log_experience("❌ Esperienza $experience_id non attiva");
        throw new Exception('Esperienza non disponibile');
    }
    
    log_experience("✅ Esperienza verificata: " . $exp_data['title']);

    // USA LA LOGICA ADMIN: Cerca slot programmati per questa data
    log_experience("Cerco slot in calendar_overrides per evento $experience_id, data $date");
    
    $slots_sql = "SELECT co.*, e.title as event_title, e.max_guests as capacity 
                  FROM calendar_overrides co
                  JOIN events e ON co.event_id = e.id
                  WHERE co.event_id = $experience_id 
                  AND co.date = '$date' 
                  AND co.override_type = 'manual_booking'
                  ORDER BY co.time ASC";

    log_experience("Query slot: $slots_sql");
    $slots_result = db_query($slots_sql);
    $slots = [];
    
    if ($slots_result && $slots_result->num_rows > 0) {
        while ($slot = $slots_result->fetch_assoc()) {
            log_experience("Slot trovato: " . json_encode($slot));

            $override_id = $slot['id'];
            
            // Usa query diretta invece di CalendarModel per debug
            $bookings_sql = "SELECT SUM(guests_count) as total_booked 
                            FROM experience_bookings 
                            WHERE event_id = $experience_id 
                            AND booking_date = '$date' 
                            AND booking_time = '{$slot['time']}' 
                            AND status IN ('confirmed', 'pending')";
            
            $bookings_result = db_query($bookings_sql);
            $total_booked = 0;
            if ($bookings_result && $bookings_result->num_rows > 0) {
                $booking_row = $bookings_result->fetch_assoc();
                $total_booked = (int)($booking_row['total_booked'] ?? 0);
            }

            $capacity = (int)$slot['value']; // Usa direttamente il valore dalla query
            $available = max(0, $capacity - $total_booked);
            
            // Decodifica metadata dello slot
            $slot_metadata = json_decode($slot['note'], true) ?? [];
            $booking_mode = $slot_metadata['booking_mode'] ?? 'confirm';
            $languages = $slot_metadata['languages'] ?? 'it';
            $status = $slot_metadata['status'] ?? 'active';

            log_experience("Metadata slot $override_id: " . json_encode($slot_metadata));
            log_experience("Status: $status, Available: $available, Capacity: $capacity, Booked: $total_booked");

            // Solo slot attivi e disponibili
            if ($status === 'active' && $available > 0) {
                $slots[] = [
                    'time' => substr($slot['time'], 0, 5), // Rimuovi secondi
                    'override_id' => $override_id,
                    'capacity' => $capacity,
                    'available' => $available,
                    'booked' => $total_booked,
                    'booking_mode' => $booking_mode,
                    'languages' => $languages,
                    'display_time' => date('H:i', strtotime($slot['time']))
                ];
                log_experience("✅ Slot aggiunto: time={$slot['time']}, available=$available");
            } else {
                log_experience("❌ Slot escluso: status=$status, available=$available");
            }
        }
    }

    log_experience("Slot totali trovati: " . count($slots));

    // Risposta
    $response = [
        'success' => true,
        'experience_id' => $experience_id,
        'date' => $date,
        'slots' => $slots,
        'total_slots' => count($slots)
    ];

    log_experience("Risposta: " . json_encode($response));
    echo json_encode($response);

} catch (Exception $e) {
    log_experience("❌ ERRORE: " . $e->getMessage());
    log_experience("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => DEBUG_MODE ? [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ] : null
    ]);
}
?> 