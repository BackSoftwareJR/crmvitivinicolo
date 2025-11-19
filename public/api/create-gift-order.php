<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/stripe-config.php';
require_once __DIR__ . '/../admin/models/GiftOrderModel.php';

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

try {
    // Recupera i dati dal POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // Validazione dati obbligatori
    $required_fields = [
        'dedication', 'vintage', 'is_gift', 'shipping_name', 'shipping_surname',
        'shipping_address', 'shipping_city', 'shipping_province', 'shipping_postal_code',
        'shipping_phone', 'privacy_consent', 'terms_consent', 'motivation'
    ];
    
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            throw new Exception("Campo obbligatorio mancante: $field");
        }
    }
    
    // Verifica consensi
    if (!$input['privacy_consent'] || !$input['terms_consent']) {
        throw new Exception("È necessario accettare i termini e condizioni e la privacy policy");
    }
    
    // Recupera i prezzi delle annate
    $giftOrderModel = new GiftOrderModel();
    $vintagePrices = $giftOrderModel->getVintagePrices();
    
    if (!isset($vintagePrices[$input['vintage']])) {
        throw new Exception("Annata non valida");
    }
    
    $vintagePrice = $vintagePrices[$input['vintage']];
    
    // Prepara i dati per l'ordine
    $orderData = [
        'user_id' => $_SESSION['user_id'] ?? null,
        'user_first_name' => $input['user_first_name'] ?? '',
        'user_last_name' => $input['user_last_name'] ?? '',
        'user_email' => $input['user_email'] ?? '',
        'dedication' => $input['dedication'],
        'vintage' => $input['vintage'],
        'vintage_price' => $vintagePrice,
        'is_gift' => $input['is_gift'] === 'yes' ? 1 : 0,
        'gift_recipient_name' => $input['gift_recipient_name'] ?? null,
        'gift_recipient_surname' => $input['gift_recipient_surname'] ?? null,
        'shipping_name' => $input['shipping_name'],
        'shipping_surname' => $input['shipping_surname'],
        'shipping_address' => $input['shipping_address'],
        'shipping_address2' => $input['shipping_address2'] ?? null,
        'shipping_city' => $input['shipping_city'],
        'shipping_province' => $input['shipping_province'],
        'shipping_postal_code' => $input['shipping_postal_code'],
        'shipping_phone' => $input['shipping_phone'],
        'privacy_consent' => 1,
        'terms_consent' => 1,
        'motivation' => $input['motivation'],
        'stripe_payment_intent_id' => null,
        'total_amount' => $vintagePrice
    ];
    
    // Crea l'ordine
    $orderId = $giftOrderModel->createOrder($orderData);
    
    if (!$orderId) {
        throw new Exception("Errore nella creazione dell'ordine");
    }
    
    // Salva l'ID ordine in sessione per il pagamento
    $_SESSION['gift_order_id'] = $orderId;
    $_SESSION['gift_order_amount'] = $vintagePrice;
    
    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'amount' => $vintagePrice,
        'message' => 'Ordine creato con successo'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}