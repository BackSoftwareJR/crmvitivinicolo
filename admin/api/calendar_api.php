<?php
// API per il calendario admin - Carica dati reali dal database
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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
    
    // Parametri di richiesta
    $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('monday this week'));
    $end_date = $_GET['end_date'] ?? date('Y-m-d', strtotime('sunday this week'));
    
    // 1. Carica tutti gli eventi attivi
    $events_query = "
        SELECT 
            e.id,
            e.title,
            e.slug,
            e.description,
            e.time_slots,
            e.capacity,
            e.min_guests,
            e.max_guests,
            e.price,
            e.location,
            e.languages,
            e.type,
            e.experience_type,
            e.is_active,
            e.is_hidden
        FROM events e 
        WHERE e.is_active = 1 AND e.is_hidden = 0
        ORDER BY e.title
    ";
    
    $events_stmt = $pdo->prepare($events_query);
    $events_stmt->execute();
    $events = $events_stmt->fetchAll();
    
    // 2. Carica prenotazioni per il periodo con tutti i dettagli
    $bookings_query = "
        SELECT 
            eb.id,
            eb.event_id,
            eb.booking_number,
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
            eb.children_5_8,
            eb.babies_0_4,
            eb.adult_price_used,
            eb.teen_price_used,
            eb.child_price_used,
            eb.baby_price_used,
            eb.language,
            eb.selected_language,
            eb.total_amount,
            eb.status,
            eb.notes,
            eb.admin_note,
            eb.extra_data,
            eb.coupon_code,
            eb.payment_status,
            eb.payment_method,
            eb.payment_date,
            eb.stripe_session_id,
            eb.created_at,
            e.title as event_title,
            e.capacity as event_capacity,
            e.duration_hours,
            e.location
        FROM experience_bookings eb
        JOIN events e ON eb.event_id = e.id
        WHERE eb.booking_date BETWEEN :start_date AND :end_date
        AND eb.status IN ('confirmed', 'pending')
        ORDER BY eb.booking_date, eb.booking_time
    ";
    
    $bookings_stmt = $pdo->prepare($bookings_query);
    $bookings_stmt->execute([
        ':start_date' => $start_date,
        ':end_date' => $end_date
    ]);
    $bookings = $bookings_stmt->fetchAll();
    
    // 3. Carica override del calendario
    $overrides_query = "
        SELECT 
            co.id,
            co.event_id,
            co.date,
            co.time,
            co.override_type,
            co.value,
            co.note,
            e.title as event_title
        FROM calendar_overrides co
        JOIN events e ON co.event_id = e.id
        WHERE co.date BETWEEN :start_date AND :end_date
        ORDER BY co.date, co.time
    ";
    
    $overrides_stmt = $pdo->prepare($overrides_query);
    $overrides_stmt->execute([
        ':start_date' => $start_date,
        ':end_date' => $end_date
    ]);
    $overrides = $overrides_stmt->fetchAll();
    
    // 4. Carica tag eventi
    $tags_query = "
        SELECT 
            et.id,
            et.name_it,
            et.name_en,
            et.color,
            et.icon,
            etr.event_id
        FROM event_tags et
        LEFT JOIN event_tag_relationships etr ON et.id = etr.tag_id
        ORDER BY et.name_it
    ";
    
    $tags_stmt = $pdo->prepare($tags_query);
    $tags_stmt->execute();
    $tags = $tags_stmt->fetchAll();
    
    // 5. Genera slot del calendario per ogni evento
    $calendar_slots = [];
    
    foreach ($events as $event) {
        $time_slots = json_decode($event['time_slots'], true) ?: [];
        
        // Per ogni giorno della settimana
        for ($i = 0; $i < 7; $i++) {
            $current_date = date('Y-m-d', strtotime($start_date . ' +' . $i . ' days'));
            
            foreach ($time_slots as $time_slot) {
                $slot_key = $current_date . '_' . $time_slot;
                
                // Trova prenotazioni per questo slot
                $slot_bookings = array_filter($bookings, function($booking) use ($current_date, $time_slot, $event) {
                    return $booking['event_id'] == $event['id'] && 
                           $booking['booking_date'] == $current_date && 
                           $booking['booking_time'] == $time_slot;
                });
                
                // Trova override per questo slot
                $slot_overrides = array_filter($overrides, function($override) use ($current_date, $time_slot, $event) {
                    return $override['event_id'] == $event['id'] && 
                           $override['date'] == $current_date && 
                           $override['time'] == $time_slot;
                });
                
                $total_booked = array_sum(array_column($slot_bookings, 'guests_count'));
                $available_capacity = $event['capacity'] - $total_booked;
                
                // Determina stato slot usando le funzioni di configurazione
                $slot_status = 'available';
                if ($available_capacity <= 0) {
                    $slot_status = 'full';
                } elseif ($total_booked > 0) {
                    $slot_status = 'partial';
                }
                
                // Controlla override
                foreach ($slot_overrides as $override) {
                    if ($override['override_type'] == 'hide') {
                        $slot_status = 'hidden';
                    } elseif ($override['override_type'] == 'capacity') {
                        $available_capacity = (int)$override['value'];
                    }
                }
                
                // Genera testo slot
                $slot_text = $time_slot . ' ' . $event['title'];
                if ($total_booked > 0) {
                    $slot_text .= ' (' . $total_booked . '/' . $event['capacity'] . ')';
                }
                
                $calendar_slots[] = [
                    'id' => $event['id'],
                    'date' => $current_date,
                    'time' => $time_slot,
                    'title' => $event['title'],
                    'slot_text' => $slot_text,
                    'status' => $slot_status,
                    'color' => getSlotColor($slot_status),
                    'text_color' => getSlotTextColor($slot_status),
                    'capacity' => $event['capacity'],
                    'available' => $available_capacity,
                    'booked' => $total_booked,
                    'price' => $event['price'],
                    'languages' => $event['languages'],
                    'experience_type' => $event['experience_type'],
                    'bookings' => array_values($slot_bookings),
                    'overrides' => array_values($slot_overrides)
                ];
            }
        }
    }
    
    // 6. Prepara dati per sidebar (eventi con stato visibilità)
    $sidebar_events = [];
    foreach ($events as $event) {
        $sidebar_events[] = [
            'id' => $event['id'],
            'title' => $event['title'],
            'is_visible' => !$event['is_hidden'],
            'type' => $event['type'],
            'experience_type' => $event['experience_type'],
            'price' => $event['price']
        ];
    }
    
    // 7. Statistiche generali
    $stats = [
        'total_events' => count($events),
        'total_bookings' => count($bookings),
        'total_revenue' => array_sum(array_column($bookings, 'total_amount')),
        'period_start' => $start_date,
        'period_end' => $end_date
    ];
    
    // Log info per debug
    logInfo('Calendar API called', [
        'period' => "$start_date to $end_date",
        'events' => count($events),
        'bookings' => count($bookings),
        'slots' => count($calendar_slots)
    ]);
    
    // Risposta JSON
    echo json_encode([
        'success' => true,
        'data' => [
            'events' => $events,
            'bookings' => $bookings,
            'overrides' => $overrides,
            'tags' => $tags,
            'calendar_slots' => $calendar_slots,
            'sidebar_events' => $sidebar_events,
            'stats' => $stats
        ],
        'meta' => [
            'generated_at' => date('Y-m-d H:i:s'),
            'period' => [
                'start' => $start_date,
                'end' => $end_date
            ],
            'app_version' => APP_VERSION
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    logError('Database connection failed', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database connection failed',
        'details' => DEBUG_MODE ? $e->getMessage() : 'Check database configuration',
        'code' => 'DB_ERROR'
    ]);
} catch (Exception $e) {
    logError('API error', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error occurred',
        'details' => DEBUG_MODE ? $e->getMessage() : 'Internal server error',
        'code' => 'SERVER_ERROR'
    ]);
}
?> 