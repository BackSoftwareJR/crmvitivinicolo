<?php
/**
 * Create Stripe Checkout Session for Collection Order
 * Con preautorizzazione (capture_method = manual)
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
    
    // Verifica autenticazione
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    if (!is_logged_in()) {
        throw new Exception('Utente non autenticato');
    }
    
    $current_user = get_current_user_data();
    if (!$current_user) {
        throw new Exception('Dati utente non trovati');
    }
    
    // Verifica membro Wine Club attivo
    if (!isset($current_user['wine_club']) || $current_user['wine_club'] !== 'iscritto' || ($current_user['wine_club_status'] ?? '') !== 'attivo') {
        throw new Exception('Accesso riservato ai membri attivi del Wine Club');
    }
    
    $payload = file_get_contents('php://input');
    $data = json_decode($payload, true) ?: $_POST;
    
    $wine_id = isset($data['wine_id']) ? (int)$data['wine_id'] : 0;
    $quantity = isset($data['quantity']) ? (int)$data['quantity'] : 1;
    $shipping_address = isset($data['shipping_address']) ? json_encode($data['shipping_address']) : null;
    $customer_notes = isset($data['customer_notes']) ? trim($data['customer_notes']) : null;
    
    if ($wine_id <= 0) {
        throw new Exception('ID vino non valido');
    }
    
    if ($quantity < 1) {
        throw new Exception('Quantità non valida');
    }
    
    // Verifica disponibilità vino
    $wine = db_fetch_assoc("SELECT * FROM wine_collection WHERE id = ? AND is_active = 1", [$wine_id], 'i');
    if (!$wine) {
        throw new Exception('Vino non trovato o non disponibile');
    }
    
    if ($wine['available_bottles'] < $quantity) {
        throw new Exception('Quantità non disponibile. Disponibili: ' . $wine['available_bottles'] . ' bottiglie');
    }
    
    // Crea ordine
    $order_id = CollectionOrderModel::createOrder(
        $current_user['id'],
        $wine_id,
        $quantity,
        [
            'shipping_address' => $shipping_address,
            'customer_notes' => $customer_notes,
            'shipping_cost' => 0.00 // Da calcolare in base all'indirizzo se necessario
        ]
    );
    
    if (!$order_id) {
        throw new Exception('Errore nella creazione dell\'ordine');
    }
    
    // Ottieni ordine creato
    $order = CollectionOrderModel::getOrderById($order_id);
    if (!$order) {
        throw new Exception('Ordine non trovato');
    }
    
    // Importo in centesimi
    $amount_cents = (int) round($order['final_amount'] * 100);
    
    // Crea sessione Stripe Checkout con preautorizzazione
    $success_url = rtrim(SITE_URL, '/') . '/public/success-collection-preauth.php?session_id={CHECKOUT_SESSION_ID}&order=' . urlencode($order['order_number']);
    $cancel_url = rtrim(SITE_URL, '/') . '/public/payment-collection-cancelled.php?order=' . urlencode($order['order_number']);
    
    $sessionParams = [
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'eur',
                'product_data' => [
                    'name' => $wine['name'] . ' - ' . $order['order_number'],
                    'description' => $wine['vintage'] . ' - ' . $wine['format'] . ' x' . $quantity,
                ],
                'unit_amount' => $amount_cents,
            ],
            'quantity' => 1,
        ]],
        'customer_email' => $current_user['email'] ?? null,
        'metadata' => [
            'order_number' => $order['order_number'],
            'order_id' => (string)$order_id,
            'wine_id' => (string)$wine_id,
            'user_id' => (string)$current_user['id'],
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];
    
    // Preautorizzazione: capture_method = manual
    $sessionParams['payment_intent_data'] = [
        'capture_method' => 'manual',
        'metadata' => [
            'order_number' => $order['order_number'],
            'order_id' => (string)$order_id,
            'wine_id' => (string)$wine_id,
            'user_id' => (string)$current_user['id'],
        ],
    ];
    
    $session = \Stripe\Checkout\Session::create($sessionParams);
    
    // Salva stripe_session_id
    CollectionOrderModel::updateStripeInfo($order_id, $session->id);
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url,
        'order_number' => $order['order_number'],
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

