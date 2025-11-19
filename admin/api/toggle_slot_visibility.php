<?php
/**
 * API Endpoint - Toggle Slot Visibility
 * Nasconde o mostra uno slot specifico nel calendario
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

// Gestione preflight OPTIONS per CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed'
    ]);
    exit;
}

require_once 'db_utils.php';

try {
    // Leggi e valida input JSON
    $input = validateJsonInput();
    $override_id = validateId($input['override_id'] ?? 0, 'ID override');
    $status = $input['status'] ?? '';
    
    if (!in_array($status, ['active', 'hidden'])) {
        throw new Exception('Status non valido (deve essere active o hidden)');
    }
    
    // Verifica che l'override esista
    $pdo = getPDOConnection();
    $check_stmt = $pdo->prepare("SELECT id, note FROM calendar_overrides WHERE id = ?");
    $check_stmt->execute([$override_id]);
    $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$existing) {
        throw new Exception('Slot non trovato nel database');
    }
    
    // Aggiorna lo status nel campo note (JSON)
    $current_note = json_decode($existing['note'] ?? '{}', true);
    $current_note['status'] = $status;
    $updated_note = json_encode($current_note);
    
    $update_stmt = $pdo->prepare("UPDATE calendar_overrides SET note = ? WHERE id = ?");
    $result = $update_stmt->execute([$updated_note, $override_id]);
    
    if (!$result) {
        throw new Exception('Errore nell\'aggiornamento del database');
    }
    
    // Log dell'operazione
    logApiOperation('toggle_slot_visibility', [
        'override_id' => $override_id,
        'new_status' => $status
    ]);
    
    // Risposta di successo
    sendJsonResponse(true, [
        'message' => "Slot " . ($status === 'hidden' ? 'nascosto' : 'reso visibile') . " con successo",
        'override_id' => $override_id,
        'new_status' => $status
    ]);
    
} catch (Exception $e) {
    handleApiError($e, 'toggle_slot_visibility');
} 