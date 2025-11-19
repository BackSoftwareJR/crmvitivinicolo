<?php
/**
 * Create Stripe Checkout Session for Barolo DOCG Gift Order
 * Input: POST { order_number: string }
 * Output: JSON { success, session_id, checkout_url, error }
 */

// Strict headers and error handling
ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
    }
    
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
    require_once BASEPATH . '/src/logger.php';

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: $_POST;

    $order_number = isset($data['order_number']) ? trim($data['order_number']) : '';
    if ($order_number === '') {
        throw new Exception('order_number mancante');
    }

    // Carica ordine
    $conn = db_connect();
    $sql = "SELECT * FROM magnum_gift_orders WHERE order_number = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $order_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        throw new Exception('Ordine non trovato');
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();

    // Verifica che l'ordine non sia già pagato
    if ($order['payment_status'] === 'paid') {
        throw new Exception('Ordine già pagato');
    }

    // Importo in centesimi
    $amount = (float)($order['total_amount'] ?? 0);
    if ($amount <= 0) {
        throw new Exception('Importo non valido per l\'ordine');
    }
    $amount_cents = (int) round($amount * 100);

    // Prepara nome prodotto
    $product_name = 'Barolo DOCG Etichetta Personalizzata';
    $product_description = "Barolo DOCG del comune di Monforte d'Alba con etichetta personalizzata + scatola in legno";
    if (!empty($order['dedication'])) {
        $product_description .= " - Dedica: " . substr($order['dedication'], 0, 50);
    }

    $success_url = rtrim(SITE_URL, '/') . '/public/magnum-payment-success.php?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($order_number);
    $cancel_url = rtrim(SITE_URL, '/') . '/public/magnum-payment-cancelled.php?order=' . urlencode($order_number);

    $sessionParams = [
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'eur',
                'product_data' => [
                    'name' => $product_name,
                    'description' => $product_description,
                ],
                'unit_amount' => $amount_cents,
            ],
            'quantity' => 1,
        ]],
        'customer_email' => $order['user_email'] ?? null,
        'metadata' => [
            'order_number' => $order_number,
            'order_id' => (string)$order['id'],
            'user_id' => $order['user_id'] ? (string)$order['user_id'] : '',
            'gift_type' => 'barolo_docg',
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];

    // Imposta metadata anche sul PaymentIntent
    $sessionParams['payment_intent_data'] = [
        'metadata' => [
            'order_number' => $order_number,
            'order_id' => (string)$order['id'],
            'user_id' => $order['user_id'] ? (string)$order['user_id'] : '',
            'gift_type' => 'barolo_docg',
        ],
    ];

    $session = \Stripe\Checkout\Session::create($sessionParams);
    
    // Salva stripe_session_id e payment_status iniziale
    $initialStatus = 'unpaid';
    $upd = $conn->prepare("UPDATE magnum_gift_orders SET stripe_session_id = ?, payment_status = ?, updated_at = NOW() WHERE id = ?");
    $upd->bind_param('ssi', $session->id, $initialStatus, $order['id']);
    $upd->execute();
    $upd->close();

    log_info('Barolo DOCG Checkout - Sessione Stripe creata', [
        'order_number' => $order_number,
        'order_id' => $order['id'],
        'session_id' => $session->id,
        'amount' => $amount
    ]);
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url,
    ]);
} catch (Throwable $e) {
    log_error('Barolo DOCG Checkout - Errore creazione sessione Stripe', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

