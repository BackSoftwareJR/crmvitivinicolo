<?php
/**
 * Create Stripe Checkout Session for Wine Club Order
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
    $sql = "SELECT * FROM wine_club_orders WHERE order_number = ? LIMIT 1";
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
    $amount = (float)($order['final_amount'] ?? 0);
    if ($amount <= 0) {
        throw new Exception('Importo non valido per l\'ordine');
    }
    $amount_cents = (int) round($amount * 100);

    // Recupera email utente
    $user_sql = "SELECT email FROM users WHERE id = ? LIMIT 1";
    $user_stmt = $conn->prepare($user_sql);
    $user_stmt->bind_param('i', $order['user_id']);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user = $user_result->fetch_assoc();
    $user_stmt->close();

    // Recupera items dell'ordine per la descrizione
    $items_sql = "SELECT oi.*, p.name 
                  FROM wine_club_order_items oi 
                  LEFT JOIN wine_club_shop_products p ON oi.wine_id = p.id 
                  WHERE oi.order_id = ?";
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param('i', $order['id']);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    $items_description = [];
    while ($item = $items_result->fetch_assoc()) {
        $item_name = $item['name'] ?? 'Vino';
        $quantity = (int)($item['quantity'] ?? 1);
        $items_description[] = $item_name . ($quantity > 1 ? ' x' . $quantity : '');
    }
    $items_stmt->close();
    
    $product_name = 'Ordine Wine Club ' . $order_number;
    if (!empty($items_description)) {
        $product_name .= ' - ' . implode(', ', array_slice($items_description, 0, 3));
        if (count($items_description) > 3) {
            $product_name .= ' e altri';
        }
    }

    $success_url = rtrim(SITE_URL, '/') . '/public/wine-club-payment-success.php?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($order_number);
    $cancel_url = rtrim(SITE_URL, '/') . '/public/wine-club-payment-cancelled.php?order=' . urlencode($order_number);

    $sessionParams = [
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'eur',
                'product_data' => [
                    'name' => $product_name,
                ],
                'unit_amount' => $amount_cents,
            ],
            'quantity' => 1,
        ]],
        'customer_email' => $user['email'] ?? null,
        'metadata' => [
            'order_number' => $order_number,
            'order_id' => (string)$order['id'],
            'user_id' => (string)$order['user_id'],
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];

    // Imposta metadata anche sul PaymentIntent (fondamentale per il webhook)
    $sessionParams['payment_intent_data'] = [
        'metadata' => [
            'order_number' => $order_number,
            'order_id' => (string)$order['id'],
            'user_id' => (string)$order['user_id'],
        ],
    ];

    $session = \Stripe\Checkout\Session::create($sessionParams);

    // Salva stripe_session_id e payment_status iniziale
    $initialStatus = 'unpaid';
    $upd = $conn->prepare("UPDATE wine_club_orders SET stripe_session_id = ?, payment_status = ?, updated_at = NOW() WHERE id = ?");
    $upd->bind_param('ssi', $session->id, $initialStatus, $order['id']);
    $upd->execute();
    $upd->close();

    log_info('Wine Club Checkout - Sessione Stripe creata', [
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
    log_error('Wine Club Checkout - Errore creazione sessione Stripe', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

