<?php
/**
 * API per caricare gli slot del calendario per una settimana specifica
 */

require_once '../config.php';
require_once '../../src/db.php';
require_once '../models/CalendarModel.php';

header('Content-Type: application/json');

try {
    // Verifica parametri richiesti
    if (!isset($_GET['start_date'])) {
        throw new Exception('Data inizio mancante');
    }
    
    $start_date = $_GET['start_date'];
    $end_date = isset($_GET['end_date']) ? $_GET['end_date'] : null;
    
    // Se non è specificata end_date, calcola la fine della settimana
    if (!$end_date) {
        $start = new DateTime($start_date);
        $end = clone $start;
        $end->modify('+6 days');
        $end_date = $end->format('Y-m-d');
    }
    
    // Carica slot per il range di date
    $slots = CalendarModel::getSlotsForDateRange($start_date, $end_date);
    
    // Formatta slot per il calendario
    $formatted_slots = [];
    foreach ($slots as $slot) {
        // Calcola posizione nel calendario
        $date = new DateTime($slot['date']);
        $day_of_week = $date->format('N') - 1; // 0 = Lunedì, 6 = Domenica
        
        // Calcola posizione oraria (8:00 - 20:00)
        $time_parts = explode(':', $slot['time']);
        $hour = (int)$time_parts[0];
        $minute = (int)$time_parts[1];
        
        $total_minutes = $hour * 60 + $minute;
        $start_minutes = 8 * 60; // 8:00
        $end_minutes = 20 * 60; // 20:00
        $range = $end_minutes - $start_minutes;
        
        $time_position = (($total_minutes - $start_minutes) / $range) * 100;
        
        $formatted_slots[] = [
            'id' => $slot['id'] ?? null,
            'override_id' => $slot['override_id'] ?? null,
            'event_id' => $slot['event_id'],
            'event_title' => $slot['event_title'],
            'date' => $slot['date'],
            'time' => $slot['time'],
            'datetime' => $slot['datetime'],
            'capacity' => $slot['capacity'],
            'guests_booked' => $slot['guests_booked'] ?? 0,
            'guests_available' => $slot['guests_available'] ?? $slot['capacity'],
            'status' => $slot['status'] ?? 'available',
            'day_of_week' => $day_of_week,
            'time_position' => $time_position,
            'is_visible' => $slot['is_visible'] ?? true,
            'accepts_realtime' => $slot['accepts_realtime'] ?? true
        ];
    }
    
    $response = [
        'success' => true,
        'slots' => $formatted_slots,
        'date_range' => [
            'start' => $start_date,
            'end' => $end_date
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?> 