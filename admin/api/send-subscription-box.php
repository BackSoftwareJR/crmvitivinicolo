<?php
/**
 * Send Subscription Box API
 * Crea una nuova box per il rinnovo e invia email con link Stripe checkout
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
    require_once BASEPATH . '/src/subscriptions.php';
    require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';
    require_once BASEPATH . '/src/email/EmailManager.php';
    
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
    
    $subscription_id = isset($data['subscription_id']) ? (int)$data['subscription_id'] : 0;
    
    if ($subscription_id <= 0) {
        throw new Exception('ID abbonamento non valido');
    }
    
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        throw new Exception('Abbonamento non trovato');
    }
    
    if ($subscription['status'] !== 'active') {
        throw new Exception('Abbonamento non attivo');
    }
    
    // Ottieni utente
    $user = db_fetch_assoc("SELECT * FROM users WHERE id = ? LIMIT 1", [$subscription['user_id']], 'i');
    if (!$user) {
        throw new Exception('Utente non trovato');
    }
    
    // Crea nuova box per il rinnovo
    $box_data = [
        'type' => $subscription['type'],
        'price' => $subscription['type'] === 'box_6' ? 150.00 : 290.00
    ];
    $box_id = SubscriptionBoxModel::createBox($subscription_id, $box_data);
    
    if (!$box_id) {
        throw new Exception('Errore nella creazione della box');
    }
    
    $box = SubscriptionBoxModel::getBoxById($box_id);
    
    // Crea Stripe Checkout Session con pagamento diretto
    $amount_cents = (int) round($box['price'] * 100);
    $subscription_name = $subscription['type'] === 'box_6' ? 'Abbonamento Radici' : 'Abbonamento Cru';
    $bottles = $subscription['type'] === 'box_6' ? '6' : '12';
    
    $success_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-success.php?session_id={CHECKOUT_SESSION_ID}&box=' . urlencode($box['box_order_number']);
    $cancel_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-cancelled.php?box=' . urlencode($box['box_order_number']);
    
    $sessionParams = [
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'eur',
                'product_data' => [
                    'name' => $subscription_name . ' - Box ' . $box['box_number'],
                    'description' => "Box con {$bottles} bottiglie selezionate dalla cantina",
                ],
                'unit_amount' => $amount_cents,
            ],
            'quantity' => 1,
        ]],
        'customer_email' => $user['email'] ?? null,
        'metadata' => [
            'box_order_number' => $box['box_order_number'],
            'box_id' => (string)$box_id,
            'subscription_id' => (string)$subscription_id,
            'subscription_number' => $subscription['subscription_number'],
            'user_id' => (string)$user['id'],
            'box_number' => (string)$box['box_number'],
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];
    
    // Pagamento diretto (senza preautorizzazione)
    $session = \Stripe\Checkout\Session::create($sessionParams);
    
    // Salva stripe_session_id nella box
    SubscriptionBoxModel::updateStripeInfo($box_id, $session->id, $session->payment_intent);
    SubscriptionBoxModel::updatePaymentStatus($box_id, 'pending');
    
    // Invia email usando EmailManager con template elegante
    try {
        $emailManager = new EmailManager();
        $userName = $user['first_name'] ?? 'Cliente';
    $checkout_url = $session->url;
        
        $emailResult = $emailManager->sendSubscriptionPaymentEmail(
            $user['email'],
            $userName,
            $subscription,
            $checkout_url
        );
        
        if (!$emailResult['success']) {
            error_log("Failed to send subscription box email: " . ($emailResult['error'] ?? 'Unknown error'));
            throw new Exception('Errore nell\'invio dell\'email');
        }
    } catch (Exception $e) {
        error_log("Exception sending subscription box email: " . $e->getMessage());
        throw new Exception('Errore nell\'invio dell\'email');
    }
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'message' => 'Box creata e email inviata con successo',
        'box_id' => $box_id,
        'box_order_number' => $box['box_order_number'],
        'checkout_url' => $checkout_url
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

