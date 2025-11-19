<?php
/**
 * Capture a manual preauthorized PaymentIntent for Subscription Box
 * Quando la cantina conferma la spedizione, riscuote il pagamento
 */

ob_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__)));
    require_once BASEPATH . '/stripe-config.php';
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';
    
    // Verifica autenticazione cantina
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    if (!isset($_SESSION['cantina_user_id'])) {
        throw new Exception('Accesso non autorizzato');
    }
    
    $payload = file_get_contents('php://input');
    $data = json_decode($payload, true) ?: $_POST;
    
    $box_id = isset($data['box_id']) ? (int)$data['box_id'] : 0;
    $box_order_number = isset($data['box_order_number']) ? trim($data['box_order_number']) : '';
    
    if ($box_id <= 0 && $box_order_number === '') {
        throw new Exception('ID box o numero ordine richiesto');
    }
    
    // Ottieni box
    if ($box_id > 0) {
        $box = SubscriptionBoxModel::getBoxById($box_id);
    } else {
        $box = SubscriptionBoxModel::getBoxByOrderNumber($box_order_number);
    }
    
    if (!$box) {
        throw new Exception('Box non trovata');
    }
    
    // Verifica che il pagamento sia preautorizzato (lo status della box può essere diverso se già spedita)
    if ($box['payment_status'] !== 'preauthorized') {
        throw new Exception('Pagamento non in stato preautorizzato. Stato attuale: ' . $box['payment_status']);
    }
    
    $payment_intent_id = $box['stripe_payment_intent_id'] ?? '';
    if ($payment_intent_id === '') {
        throw new Exception('PaymentIntent non presente per la box');
    }
    
    // Cattura il pagamento
    $pi = \Stripe\PaymentIntent::retrieve($payment_intent_id);
    if ($pi->status !== 'requires_capture') {
        throw new Exception('PaymentIntent non in stato catturabile: ' . $pi->status);
    }
    
    $captured = $pi->capture();
    
    // Aggiorna box
    SubscriptionBoxModel::updatePaymentStatus($box['id'], 'paid', $captured->id, date('Y-m-d H:i:s'));
    SubscriptionBoxModel::updateStatus($box['id'], 'processing');
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'payment_intent' => $captured->id,
        'message' => 'Pagamento riscosso con successo'
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

