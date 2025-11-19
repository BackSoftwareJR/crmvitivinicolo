<?php
/**
 * Capture a manual preauthorized PaymentIntent for Collection Order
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
    require_once BASEPATH . '/admin/models/CollectionOrderModel.php';
    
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
    
    $order_id = isset($data['order_id']) ? (int)$data['order_id'] : 0;
    $order_number = isset($data['order_number']) ? trim($data['order_number']) : '';
    
    if ($order_id <= 0 && $order_number === '') {
        throw new Exception('ID ordine o numero ordine richiesto');
    }
    
    // Ottieni ordine
    if ($order_id > 0) {
        $order = CollectionOrderModel::getOrderById($order_id);
    } else {
        $order = CollectionOrderModel::getOrderByNumber($order_number);
    }
    
    if (!$order) {
        throw new Exception('Ordine non trovato');
    }
    
    if ($order['status'] !== 'approved') {
        throw new Exception('Ordine non approvato. Impossibile riscuotere il pagamento.');
    }
    
    if ($order['payment_status'] !== 'preauthorized') {
        throw new Exception('Pagamento non in stato preautorizzato');
    }
    
    $payment_intent_id = $order['stripe_charge_id'] ?? '';
    if ($payment_intent_id === '') {
        throw new Exception('PaymentIntent non presente per l\'ordine');
    }
    
    // Cattura il pagamento
    $pi = \Stripe\PaymentIntent::retrieve($payment_intent_id);
    if ($pi->status !== 'requires_capture') {
        throw new Exception('PaymentIntent non in stato catturabile: ' . $pi->status);
    }
    
    $captured = $pi->capture();
    
    // Aggiorna ordine
    CollectionOrderModel::updatePaymentStatus($order['id'], 'paid', $payment_intent_id);
    CollectionOrderModel::updateOrderStatus($order['id'], 'processing');
    
    // Aggiorna scorte vino
    $conn = db_connect();
    $stmt = $conn->prepare("UPDATE wine_collection SET available_bottles = available_bottles - ? WHERE id = ?");
    $stmt->bind_param('ii', $order['quantity'], $order['wine_id']);
    $stmt->execute();
    $stmt->close();
    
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

