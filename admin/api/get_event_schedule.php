<?php
/**
 * API Endpoint - Get Event Schedule
 * Ottiene la configurazione di programmazione di un evento per modifica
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
    // Ottieni event_id
    $event_id = (int)($_GET['event_id'] ?? 0);
    
    if ($event_id <= 0) {
        throw new Exception('ID evento non valido');
    }
    
    // Verifica che l'evento esista
    $event = db_fetch_assoc("SELECT * FROM events WHERE id = $event_id AND is_active = 1");
    if (!$event) {
        throw new Exception('Evento non trovato');
    }
    
    // Ottieni tutte le programmazioni per questo evento
    $pdo = getPDOConnection();
    $stmt = $pdo->prepare("
        SELECT id, date, time, value as capacity, note 
        FROM calendar_overrides 
        WHERE event_id = ? AND override_type = 'manual_booking'
        ORDER BY date ASC, time ASC
    ");
    $stmt->execute([$event_id]);
    $schedules = $stmt->fetchAll();
    
    if (empty($schedules)) {
        echo json_encode([
            'success' => true,
            'event' => [
                'id' => $event['id'],
                'title' => $event['title'],
                'is_scheduled' => false
            ],
            'schedule' => null
        ]);
        exit;
    }
    
    // Analizza le programmazioni per ricostruire la configurazione originale
    $first_schedule = $schedules[0];
    $schedule_info = json_decode($first_schedule['note'], true) ?? [];
    
    // Calcola il range di date
    $dates = array_column($schedules, 'date');
    $start_date = min($dates);
    $end_date = max($dates);
    
    // Raggruppa per orario e calcola i giorni della settimana
    $time_slots = [];
    $times_groups = [];
    $schedule_data = []; // Per memorizzare dati extra per ogni slot
    
    foreach ($schedules as $schedule) {
        $time = $schedule['time'];
        $date = $schedule['date'];
        $override_id = $schedule['id'];
        $note_data = json_decode($schedule['note'], true) ?? [];
        
        if (!isset($times_groups[$time])) {
            $times_groups[$time] = [];
            $schedule_data[$time] = [
                'capacity' => $schedule['capacity'],
                'override_id' => $override_id,
                'status' => $note_data['status'] ?? 'active'
            ];
        }
        $times_groups[$time][] = $date;
    }
    
    // Per ogni orario, calcola i giorni della settimana utilizzati
    foreach ($times_groups as $time => $dates) {
        $days_of_week = [];
        
        foreach ($dates as $date) {
            $day_num = (int)date('w', strtotime($date)); // 0=Dom, 1=Lun, ...
            $day_names = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
            $day_name = $day_names[$day_num];
            
            if (!in_array($day_name, array_column($days_of_week, 'day'))) {
                $days_of_week[] = [
                    'day' => $day_name,
                    'duration' => 1 // Default, potremo migliorare in futuro
                ];
            }
        }
        
        $time_slots[] = [
            'time' => substr($time, 0, 5), // Rimuovi secondi se presenti
            'days' => $days_of_week,
            'capacity' => $schedule_data[$time]['capacity'],
            'override_id' => $schedule_data[$time]['override_id'],
            'status' => $schedule_data[$time]['status']
        ];
    }
    
    // Formatta date per il frontend (DD/MM/YYYY)
    $formatted_start = date('d/m/Y', strtotime($start_date));
    $formatted_end = date('d/m/Y', strtotime($end_date));
    $date_range = $formatted_start . ' to ' . $formatted_end;
    
    $response = [
        'success' => true,
        'event' => [
            'id' => $event['id'],
            'title' => $event['title'],
            'is_scheduled' => true
        ],
        'schedule' => [
            'configuration' => [
                'date_range' => $date_range,
                'languages' => $schedule_info['languages'] ?? 'it',
                'booking_mode' => $schedule_info['booking_mode'] ?? 'confirm'
            ],
            'slots' => $time_slots,
            'total_slots' => count($schedules)
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    handleApiError($e, 'get_event_schedule');
} 