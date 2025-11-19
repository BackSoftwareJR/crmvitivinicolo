<?php
/**
 * API Endpoint - Get Slot Bookings
 * Ottiene le prenotazioni per uno slot specifico (data + ora + evento)
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Gestione preflight OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
    exit;
}

require_once 'db_utils.php';

try {
    // Ottieni parametri
    $event_id = (int)($_GET['event_id'] ?? 0);
    $date = $_GET['date'] ?? '';
    $time = $_GET['time'] ?? '';
    
    if ($event_id <= 0) {
        throw new Exception('ID evento non valido');
    }
    
    if (empty($date) || empty($time)) {
        throw new Exception('Data e ora sono richieste');
    }
    
    // Verifica che l'evento esista
    $event = db_fetch_assoc("SELECT * FROM events WHERE id = $event_id AND is_active = 1");
    if (!$event) {
        throw new Exception('Evento non trovato');
    }
    
    // Ottieni le prenotazioni per questo slot
    $pdo = getPDOConnection();
    $bookings_stmt = $pdo->prepare("
        SELECT 
            b.*,
            u.first_name,
            u.last_name,
            u.email,
            u.phone
        FROM experience_bookings b
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.event_id = ? 
        AND DATE(b.booking_date) = ? 
        AND b.booking_time = ?
        AND b.status IN ('confirmed', 'pending')
        ORDER BY b.created_at ASC
    ");
    $bookings_stmt->execute([$event_id, $date, $time]);
    $bookings = $bookings_stmt->fetchAll();
    
    // Ottieni informazioni sullo slot (capacità, stato)
    $slot_stmt = $pdo->prepare("
        SELECT value as capacity, note
        FROM calendar_overrides 
        WHERE event_id = ? AND date = ? AND time = ? AND override_type = 'manual_booking'
        LIMIT 1
    ");
    $slot_stmt->execute([$event_id, $date, $time]);
    $slot_info = $slot_stmt->fetch();
    
    if (!$slot_info) {
        throw new Exception('Slot non trovato nel calendario');
    }
    
    // Decodifica le informazioni dallo slot
    $slot_metadata = json_decode($slot_info['note'] ?? '{}', true);
    $slot_status = $slot_metadata['status'] ?? 'active';
    $booking_mode = $slot_metadata['booking_mode'] ?? 'confirm';
    $languages = $slot_metadata['languages'] ?? 'it';
    
    // Calcola statistiche
    $total_guests = 0;
    $confirmed_guests = 0;
    $pending_guests = 0;
    
    foreach ($bookings as $booking) {
        $guests = (int)$booking['guests_count']; // Nome colonna corretto
        $total_guests += $guests;
        
        if ($booking['status'] === 'confirmed') {
            $confirmed_guests += $guests;
        } elseif ($booking['status'] === 'pending') {
            $pending_guests += $guests;
        }
    }
    
    $available_seats = (int)$slot_info['capacity'] - $total_guests;
    
    // Formatta le prenotazioni per il frontend
    $formatted_bookings = [];
    foreach ($bookings as $booking) {
        $formatted_bookings[] = [
            'id' => $booking['id'],
            'user_id' => $booking['user_id'],
            'booking_number' => $booking['booking_number'] ?? 'N/A',
            'first_name' => $booking['guest_name'] ?? ($booking['first_name'] ?? 'N/A'),
            'last_name' => $booking['guest_surname'] ?? ($booking['last_name'] ?? 'N/A'),
            'email' => $booking['guest_email'] ?? ($booking['email'] ?? 'N/A'),
            'phone' => $booking['guest_phone'] ?? ($booking['phone'] ?? 'N/A'),
            'guests' => (int)$booking['guests_count'],
            'status' => $booking['status'],
            'special_requests' => $booking['notes'] ?? '',
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'created_at' => $booking['created_at'],
            'total_price' => $booking['total_amount'] ?? 0,
            'language' => $booking['language'] ?? 'italiano'
        ];
    }
    
    // Formatta la data per visualizzazione
    $formatted_date = date('d/m/Y', strtotime($date));
    $formatted_time = substr($time, 0, 5); // Rimuovi secondi
    
    // Risposta
    echo json_encode([
        'success' => true,
        'event' => [
            'id' => $event['id'],
            'title' => $event['title'],
            'description' => $event['description']
        ],
        'slot' => [
            'date' => $date,
            'time' => $time,
            'formatted_date' => $formatted_date,
            'formatted_time' => $formatted_time,
            'capacity' => (int)$slot_info['capacity'],
            'status' => $slot_status,
            'booking_mode' => $booking_mode,
            'languages' => $languages
        ],
        'statistics' => [
            'total_bookings' => count($bookings),
            'total_guests' => $total_guests,
            'confirmed_guests' => $confirmed_guests,
            'pending_guests' => $pending_guests,
            'available_seats' => $available_seats,
            'is_full' => $available_seats <= 0
        ],
        'bookings' => $formatted_bookings
    ]);
    
} catch (Exception $e) {
    handleApiError($e, 'get_slot_bookings');
} 