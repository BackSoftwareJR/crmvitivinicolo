<?php
/**
 * API per recuperare i dettagli completi di una gift card
 */

define('BASEPATH', dirname(__DIR__, 2));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/GiftCardManager.php';

// Headers JSON
header('Content-Type: application/json');

// Verifica autenticazione admin
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Verifica metodo GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

try {
    // Recupera ID gift card
    $gift_card_id = intval($_GET['id'] ?? 0);
    
    if ($gift_card_id <= 0) {
        throw new Exception('ID gift card non valido');
    }
    
    // Recupera gift card
    $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . $gift_card_id);
    
    if (!$gift_card) {
        throw new Exception('Gift card non trovata');
    }
    
    // Recupera utilizzi
    $usage = GiftCardManager::getGiftCardUsage($gift_card_id);
    
    // Risposta di successo
    echo json_encode([
        'success' => true,
        'gift_card' => $gift_card,
        'usage' => $usage
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

