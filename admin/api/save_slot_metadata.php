<?php
/**
 * API per salvare tag e note di uno slot del calendario
 */

require_once '../config.php';
require_once '../../src/db.php';
require_once '../models/CalendarModel.php';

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
    $tags = isset($_POST['tags']) ? trim($_POST['tags']) : '';
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    
    // Verifica che lo slot esista
    $slot_details = CalendarModel::getSlotDetails($override_id);
    if (!$slot_details) {
        throw new Exception('Slot non trovato');
    }
    
    // Salva tag e note
    $success = CalendarModel::saveSlotMetadata($override_id, $tags, $notes);
    
    if (!$success) {
        throw new Exception('Errore durante il salvataggio dei metadati');
    }
    
    $response = [
        'success' => true,
        'message' => 'Tag e note salvati con successo',
        'tags' => $tags,
        'notes' => $notes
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