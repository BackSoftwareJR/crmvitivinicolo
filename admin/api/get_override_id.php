<?php
/**
 * API per trovare l'override_id dato event_id, date e time
 */

require_once '../config.php';
require_once '../../src/db.php';

header('Content-Type: application/json');

try {
    // Verifica parametri richiesti
    if (!isset($_GET['event_id']) || !isset($_GET['date']) || !isset($_GET['time'])) {
        throw new Exception('Parametri mancanti: event_id, date, time');
    }
    
    $event_id = intval($_GET['event_id']);
    $date = $_GET['date'];
    $time = $_GET['time'];
    
    // Cerca l'override per questo evento/date/time
    $sql = "SELECT id FROM calendar_overrides 
            WHERE event_id = $event_id 
            AND date = '$date' 
            AND time = '$time'
            ORDER BY created_at DESC 
            LIMIT 1";
    
    $override = db_fetch_assoc($sql);
    
    if (!$override) {
        throw new Exception('Override non trovato per questo slot');
    }
    
    $response = [
        'success' => true,
        'override_id' => $override['id']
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