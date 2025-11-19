<?php
/**
 * API Endpoint - Validate Gift Card (Semplificata)
 * 
 * Valida una gift card e restituisce il credito disponibile
 */

header('Content-Type: application/json');

define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/stripe-config.php';

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    $gift_card_code = trim(strtoupper($_POST['gift_card_code'] ?? ''));
    
    if (empty($gift_card_code)) {
        throw new Exception('Codice gift card obbligatorio');
    }
    
    // Get gift card (cerca anche senza case sensitivity)
    $gift_card = db_fetch_assoc("
        SELECT * FROM gift_cards 
        WHERE UPPER(code) = '" . db_escape($gift_card_code) . "' 
        AND payment_status = 'paid'
    ");
    
    if (!$gift_card) {
        throw new Exception('Gift card non trovata o non pagata');
    }
    
    // Check if gift card is active
    if ($gift_card['status'] !== 'active') {
        throw new Exception('Gift card non attiva');
    }
    
    // Check expiry date
    $expiry_date = new DateTime($gift_card['expiry_date']);
    $today = new DateTime();
    
    if ($today > $expiry_date) {
        // Update status to expired
        db_update(
            'gift_cards',
            ['status' => 'expired'],
            'id = ?',
            'i',
            [$gift_card['id']]
        );
        
        throw new Exception('Gift card scaduta il ' . $expiry_date->format('d/m/Y'));
    }
    
    // Check if gift card has remaining balance
    if ($gift_card['remaining_balance'] <= 0) {
        // Update status to used
        db_update(
            'gift_cards',
            ['status' => 'used'],
            'id = ?',
            'i',
            [$gift_card['id']]
        );
        throw new Exception('Gift card senza credito residuo');
    }
    
    // Return gift card information
    echo json_encode([
        'success' => true,
        'gift_card' => [
            'id' => $gift_card['id'],
            'code' => $gift_card['code'],
            'amount' => (float) $gift_card['remaining_balance'],
            'remaining_balance' => (float) $gift_card['remaining_balance'],
            'available_balance' => (float) $gift_card['remaining_balance'], // Semplicemente il credito rimanente
            'expiry_date' => $expiry_date->format('d/m/Y'),
            'status' => $gift_card['status']
        ]
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log("Gift Card Validation Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
