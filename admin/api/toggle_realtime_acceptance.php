<?php
/**
 * API per attivare/disattivare l'accettazione real-time per uno slot
 */

require_once '../config.php';
require_once '../../src/db.php';
require_once '../models/CalendarModel.php';
require_once '../models/EventModel.php';

header('Content-Type: application/json');

try {
    // Verifica metodo
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    // Verifica parametri richiesti
    if (!isset($_POST['override_id'])) {
        throw new Exception('ID override mancante');
    }
    
    $override_id = intval($_POST['override_id']);
    // Normalizza il valore booleano proveniente da FormData ('true'/'false', '1'/'0')
    $raw = $_POST['accepts_realtime'] ?? '1';
    if (is_string($raw)) {
        $rawLower = strtolower(trim($raw));
        if ($rawLower === 'true' || $rawLower === '1' || $rawLower === 'on' || $rawLower === 'yes') {
            $accepts_realtime = true;
        } elseif ($rawLower === 'false' || $rawLower === '0' || $rawLower === 'off' || $rawLower === 'no') {
            $accepts_realtime = false;
        } else {
            $accepts_realtime = (bool)$raw;
        }
    } else {
        $accepts_realtime = (bool)$raw;
    }
    
    // Verifica che lo slot esista
    $slot_details = CalendarModel::getSlotDetails($override_id);
    if (!$slot_details) {
        throw new Exception('Slot non trovato');
    }
    
    // Aggiorna configurazione real-time a livello slot (back-compat UI)
    $success = CalendarModel::updateRealtimeAcceptance($override_id, $accepts_realtime);
    
    // Aggiorna anche lo stato globale dell'evento per coerenza su tutti gli slot
    $slot_details = CalendarModel::getSlotDetails($override_id);
    if ($slot_details && isset($slot_details['event_id'])) {
        EventModel::updateEvent((int)$slot_details['event_id'], [ 'accepts_realtime' => $accepts_realtime ? 1 : 0 ]);
    }
    
    if (!$success) {
        throw new Exception('Errore durante l\'aggiornamento della configurazione');
    }
    
    $status_text = $accepts_realtime ? 'attivata' : 'disattivata';
    
    $response = [
        'success' => true,
        'message' => "Accettazione real-time $status_text con successo",
        'accepts_realtime' => $accepts_realtime,
        'booking_mode' => $accepts_realtime ? 'realtime' : 'confirm'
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