<?php
/**
 * API Endpoint - Release Gift Card Reservation
 * 
 * Rilascia una prenotazione temporanea di gift card
 */

header('Content-Type: application/json');

define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/stripe-config.php';

// Start session for tracking
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    $gift_card_code = trim($_POST['gift_card_code'] ?? '');
    $session_id = session_id() ?: 'temp_' . uniqid();
    
    if (empty($gift_card_code)) {
        throw new Exception('Codice gift card obbligatorio');
    }
    
    // Get gift card ID
    $gift_card = db_fetch_assoc("SELECT id FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
    
    if (!$gift_card) {
        throw new Exception('Gift card non trovata');
    }
    
    // Remove reservation for this session
    $deleted = db_query("DELETE FROM gift_card_reservations 
                        WHERE gift_card_id = " . $gift_card['id'] . " 
                        AND session_id = '" . db_escape($session_id) . "'");
    
    echo json_encode([
        'success' => true,
        'message' => 'Prenotazione rilasciata'
    ]);
    
} catch (Exception $e) {
    error_log("Gift Card Release Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
