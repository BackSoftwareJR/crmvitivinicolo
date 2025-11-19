<?php
/**
 * API Endpoint - Calendar Events
 * Carica gli eventi programmati per il calendario
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Inizializzazione
require_once 'db_utils.php';

// Solo GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Parametri opzionali
    $start_date = $_GET['start'] ?? date('Y-m-d');
    $end_date = $_GET['end'] ?? date('Y-m-d', strtotime('+30 days'));
    $view = $_GET['view'] ?? 'week'; // week, month, day
    // Filtro per esperienze (lista ID separati da virgola)
    $event_ids_param = $_GET['event_ids'] ?? '';
    $event_ids = array_values(array_filter(array_map(function($v){
        $id = (int)trim($v);
        return $id > 0 ? $id : null;
    }, explode(',', $event_ids_param))));
    
    // Validazione date
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) || 
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
        throw new Exception('Formato data non valido (richiesto YYYY-MM-DD)');
    }
    
    // Debug: Log parametri richiesta
    error_log("=== Calendar Events API ===");
    error_log("Start date: " . $start_date);
    error_log("End date: " . $end_date);
    error_log("View: " . $view);
    
    // Query per ottenere eventi programmati
    $sql = "
        SELECT 
            co.id as schedule_id,
            co.event_id,
            co.date as override_date,
            co.time as override_time,
            co.value as override_capacity,
            co.note,
            e.title,
            e.description,
            e.experience_type,
            e.price,
            e.duration_hours,
            e.location,
            COUNT(eb.id) as bookings_count,
            SUM(eb.guests_count) as total_guests
        FROM calendar_overrides co
        JOIN events e ON co.event_id = e.id
        LEFT JOIN experience_bookings eb ON e.id = eb.event_id 
            AND DATE(eb.booking_date) = co.date 
            AND eb.booking_time = co.time
            AND eb.status IN ('confirmed', 'pending')
        WHERE co.date BETWEEN ? AND ?
        AND e.is_active = 1
        AND co.override_type = 'manual_booking'
    ";
    
    // Applica filtro per event_ids se presente
    $params = [$start_date, $end_date];
    if (!empty($event_ids)) {
        $placeholders = implode(',', array_fill(0, count($event_ids), '?'));
        $sql .= " AND co.event_id IN (" . $placeholders . ")";
        $params = array_merge($params, $event_ids);
    }
    
    $sql .= "
        GROUP BY co.id, co.event_id, co.date, co.time
        ORDER BY co.date ASC, co.time ASC
    ";
    
    error_log("SQL Query: " . $sql);
    
    $pdo = getPDOConnection();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $scheduled_events = $stmt->fetchAll();
    
    error_log("Found " . count($scheduled_events) . " scheduled events");
    if (count($scheduled_events) > 0) {
        error_log("First event: " . json_encode($scheduled_events[0]));
    }
    
    // Formatta eventi per il calendario
    $calendar_events = [];
    
    foreach ($scheduled_events as $event) {
        $datetime = $event['override_date'] . ' ' . $event['override_time'];
        $available_seats = $event['override_capacity'] - ($event['total_guests'] ?? 0);
        
        // Determina stato
        $status = 'available';
        if ($available_seats <= 0) {
            $status = 'full';
        } elseif ($event['total_guests'] > 0) {
            $status = 'partial';
        }
        
        // Decodifica informazioni dalla nota JSON
        $schedule_info = json_decode($event['note'], true) ?? [];
        $booking_mode = $schedule_info['booking_mode'] ?? 'confirm';
        $languages_str = $schedule_info['languages'] ?? 'it';
        $languages = explode(',', $languages_str);
        
        // Determina lo status dalla nota (hidden/active) sovrascrivendo quello delle prenotazioni se necessario
        $visibility_status = $schedule_info['status'] ?? 'active';
        if ($visibility_status === 'hidden') {
            $status = 'hidden';
        }
        
        $calendar_events[] = [
            'id' => $event['schedule_id'],
            'event_id' => $event['event_id'],
            'override_id' => $event['schedule_id'], // ID dell'override per modifiche
            'title' => $event['title'],
            'description' => $event['description'],
            'date' => $event['override_date'],
            'time' => $event['override_time'],
            'datetime' => $datetime,
            'capacity' => $event['override_capacity'],
            'booked' => $event['total_guests'] ?? 0,
            'available' => $available_seats,
            'status' => $status,
            'visibility_status' => $visibility_status, // Status specifico per visibilità
            'booking_mode' => $booking_mode,
            'languages' => $languages,
            'experience_type' => $event['experience_type'],
            'price' => $event['price'],
            'duration_hours' => $event['duration_hours'],
            'location' => $event['location'],
            'bookings_count' => $event['bookings_count'],
            'schedule_info' => $schedule_info
        ];
    }
    
    // Raggruppa per date se richiesto
    if ($view === 'week' || $view === 'month') {
        $grouped_events = [];
        foreach ($calendar_events as $event) {
            $date = $event['date'];
            if (!isset($grouped_events[$date])) {
                $grouped_events[$date] = [];
            }
            $grouped_events[$date][] = $event;
        }
        
        error_log("Final grouped events: " . json_encode($grouped_events));
        
        echo json_encode([
            'success' => true,
            'view' => $view,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'events_by_date' => $grouped_events,
            'total_events' => count($calendar_events)
        ]);
    } else {
        // Raggruppa eventi anche per le altre viste per consistenza
        $grouped_events = [];
        foreach ($calendar_events as $event) {
            $date = $event['date'];
            if (!isset($grouped_events[$date])) {
                $grouped_events[$date] = [];
            }
            $grouped_events[$date][] = $event;
        }
        
        echo json_encode([
            'success' => true,
            'view' => $view,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'events_by_date' => $grouped_events,
            'total_events' => count($calendar_events)
        ]);
    }
    
} catch (Exception $e) {
    handleApiError($e, 'calendar_events');
}
?> 