<?php
/**
 * Get Time Slots - API endpoint per caricare dinamicamente gli orari disponibili
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/experiences.php';

// Imposta header JSON
header('Content-Type: application/json');

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Recupera i parametri
$experience_id = $_POST['experience_id'] ?? null;
$date = $_POST['date'] ?? null;

// Validazione parametri
if (!$experience_id || !$date) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

try {
    // Connessione al database
    $pdo = get_pdo_connection();
    
    // Recupera l'esperienza
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND is_active = 1");
    $stmt->execute([$experience_id]);
    $experience = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$experience) {
        echo json_encode(['success' => false, 'error' => 'Experience not found']);
        exit;
    }
    
    // Converte la data dal formato d/m/Y a Y-m-d per il database
    $date_parts = explode('/', $date);
    if (count($date_parts) !== 3) {
        echo json_encode(['success' => false, 'error' => 'Invalid date format']);
        exit;
    }
    
    $mysql_date = sprintf('%04d-%02d-%02d', $date_parts[2], $date_parts[1], $date_parts[0]);
    
    // NUOVO: Recupera gli slot programmati dal calendario admin per questa data ed esperienza
    $stmt = $pdo->prepare("
        SELECT time, value as capacity, note
        FROM calendar_overrides 
        WHERE event_id = ? AND date = ? AND override_type = 'manual_booking'
        ORDER BY time ASC
    ");
    $stmt->execute([$experience_id, $mysql_date]);
    $scheduled_slots = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Se non ci sono slot programmati per questa data, non ci sono orari disponibili
    if (empty($scheduled_slots)) {
        echo json_encode([
            'success' => true,
            'timeSlots' => [],
            'date' => $date,
            'mysql_date' => $mysql_date,
            'message' => 'Nessun orario programmato per questa data'
        ]);
        exit;
    }
    
    // Recupera le prenotazioni esistenti per quella data e esperienza
    $stmt = $pdo->prepare("
        SELECT booking_time, SUM(guests_count) as total_guests 
        FROM experience_bookings 
        WHERE event_id = ? AND booking_date = ? AND status IN ('confirmed', 'pending')
        GROUP BY booking_time
    ");
    $stmt->execute([$experience_id, $mysql_date]);
    $bookings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Prepara la risposta con gli slot disponibili
    $available_slots = [];
    
    foreach ($scheduled_slots as $slot) {
        $time = $slot['time'];
        $capacity = (int)$slot['capacity'];
        $booked_guests = (int)($bookings[$time] ?? 0);
        $available_spots = $capacity - $booked_guests;
        
        // Verifica se lo slot è nascosto
        $slot_metadata = json_decode($slot['note'], true) ?? [];
        $is_hidden = ($slot_metadata['status'] ?? 'active') === 'hidden';
        
        // Solo gli slot attivi e con posti disponibili sono mostrati
        if (!$is_hidden) {
            $available_slots[] = [
                'time' => substr($time, 0, 5), // Rimuove i secondi
                'available' => $available_spots > 0,
                'available_spots' => max(0, $available_spots),
                'capacity' => $capacity,
                'booked' => $booked_guests,
                'languages' => $slot_metadata['languages'] ?? 'it',
                'booking_mode' => $slot_metadata['booking_mode'] ?? 'confirm'
            ];
        }
    }
    
    // Restituisce la risposta JSON
    echo json_encode([
        'success' => true,
        'timeSlots' => $available_slots,
        'date' => $date,
        'mysql_date' => $mysql_date,
        'total_scheduled_slots' => count($scheduled_slots),
        'available_slots_count' => count($available_slots),
        'experience' => [
            'id' => $experience['id'],
            'title' => $experience['title'],
            'uses_admin_calendar' => true
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in get-time-slots.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?> 