<?php
/**
 * API per ottenere slot disponibili per una data specifica
 * Utilizzata per il modal di spostamento prenotazioni
 */

// Debug e gestione errori - disabilita warnings per output JSON pulito
error_reporting(E_ERROR | E_PARSE);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Verifica percorsi
if (!file_exists('../config.php')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Config file not found']);
    exit;
}

if (!file_exists('../../src/db.php')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB file not found']);
    exit;
}

require_once '../config.php';
require_once '../../src/db.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

header('Content-Type: application/json');

try {
    // Log della richiesta
    error_log("get_available_slots.php chiamata con parametri: " . json_encode($_GET));
    
    $date = $_GET['date'] ?? '';
    $event_id = (int)($_GET['event_id'] ?? 0);
    
    if (empty($date)) {
        throw new Exception('Data mancante');
    }
    
    if (!$event_id) {
        throw new Exception('Event ID mancante');
    }
    
    error_log("get_available_slots.php: elaborazione data $date per evento $event_id");
    
    // Valida formato data
    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
        throw new Exception('Formato data non valido');
    }
    
    // Verifica che la data sia nel futuro
    if ($dateObj <= new DateTime()) {
        throw new Exception('La data deve essere nel futuro');
    }
    
    // Query per ottenere slot disponibili per la data specificata
    // USA LA STESSA LOGICA DI experience-slots.php CHE FUNZIONA
    $sql = "SELECT 
                co.id,
                co.event_id,
                e.title as event_title,
                co.date,
                co.time,
                co.value as slot_capacity,
                e.max_guests as event_max_guests,
                co.note
            FROM calendar_overrides co
            JOIN events e ON co.event_id = e.id
            WHERE co.date = ?
                AND co.event_id = ?
                AND co.override_type = 'manual_booking'
                AND e.is_active = 1
            ORDER BY co.time ASC";
    
    $stmt = db_prepared_query($sql, 'si', [$date, $event_id]);
    
    if (!$stmt) {
        throw new Exception('Errore nella query degli slot');
    }
    
    $result = $stmt->get_result();
    $slots = [];
    
    while ($row = $result->fetch_assoc()) {
        // Calcola prenotazioni esistenti per questo slot
        $bookings_sql = "SELECT SUM(guests_count) as total_booked 
                        FROM experience_bookings 
                        WHERE event_id = ? 
                        AND booking_date = ? 
                        AND booking_time = ? 
                        AND status IN ('confirmed', 'pending')";
        
        $bookings_stmt = db_prepared_query($bookings_sql, 'iss', [$row['event_id'], $date, $row['time']]);
        $total_booked = 0;
        if ($bookings_stmt) {
            $bookings_result = $bookings_stmt->get_result();
            if ($bookings_result && $bookings_result->num_rows > 0) {
                $booking_row = $bookings_result->fetch_assoc();
                $total_booked = (int)($booking_row['total_booked'] ?? 0);
            }
            $bookings_stmt->close();
        }

        // Usa il minimo tra capacità slot e massimo evento (se max_guests > 0)
        $slot_capacity = (int)$row['slot_capacity'];
        $event_max = (int)$row['event_max_guests'];
        
        if ($event_max > 0) {
            $capacity = min($slot_capacity, $event_max);
        } else {
            $capacity = $slot_capacity;
        }
        
        $available_seats = max(0, $capacity - $total_booked);
        
        error_log("get_available_slots.php: Slot capacity=$slot_capacity, Event max=$event_max, Final capacity=$capacity, Available=$available_seats");
        
        // Verifica metadata dello slot (stesso pattern di experience-slots.php)
        $slot_metadata = json_decode($row['note'], true) ?? [];
        $status = $slot_metadata['status'] ?? 'active';
        
        // Solo slot attivi e con posti disponibili
        if ($status === 'active' && $available_seats > 0) {
            $slots[] = [
                'id' => $row['id'],
                'event_id' => $row['event_id'],
                'event_title' => $row['event_title'],
                'date' => $row['date'],
                'time' => substr($row['time'], 0, 5), // Rimuovi secondi
                'capacity' => $capacity,
                'booked_guests' => $total_booked,
                'available_seats' => $available_seats
            ];
        }
    }
    
    // Chiudi statement principale
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'date' => $date,
        'slots' => $slots,
        'count' => count($slots)
    ]);
    
} catch (Exception $e) {
    error_log("Errore get_available_slots.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
