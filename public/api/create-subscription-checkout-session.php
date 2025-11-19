<?php
/**
 * Create Stripe Checkout Session for Subscription Box
 * Pagamento diretto (senza preautorizzazione)
 * Input: POST { subscription_id: int, box_id?: int }
 * Output: JSON { success, session_id, checkout_url, error }
 */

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
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/src/subscriptions.php';
    require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';
    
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
    
    $subscription_id = isset($data['subscription_id']) ? (int)$data['subscription_id'] : 0;
    $box_id = isset($data['box_id']) ? (int)$data['box_id'] : 0;
    
    // Se box_id è fornito, ottieni subscription_id dalla box
    if ($box_id > 0) {
        $box = SubscriptionBoxModel::getBoxById($box_id);
        if (!$box) {
            throw new Exception('Box non trovata');
        }
        if ($box['user_id'] != $current_user['id']) {
            throw new Exception('Box non trovata');
        }
        // Verifica che la box non sia già pagata
        if ($box['payment_status'] === 'paid') {
            throw new Exception('Box già pagata');
        }
        // Usa subscription_id dalla box
        $subscription_id = $box['subscription_id'];
    }
    
    // Verifica che subscription_id sia valido
    if ($subscription_id <= 0) {
        throw new Exception('ID abbonamento non valido');
    }
    
    // Ottieni abbonamento
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        throw new Exception('Abbonamento non trovato');
    }
    
    // Verifica che l'abbonamento appartenga all'utente
    if ($subscription['user_id'] != $current_user['id']) {
        throw new Exception('Abbonamento non trovato');
    }
    
    // Se box_id non era fornito, crea una nuova box
    if ($box_id <= 0) {
        // Crea nuova box per questo abbonamento
        $box_data = [
            'type' => $subscription['type'],
            'price' => $subscription['type'] === 'box_6' ? 150.00 : 290.00
        ];
        $box_id = SubscriptionBoxModel::createBox($subscription_id, $box_data);
        if (!$box_id) {
            throw new Exception('Errore nella creazione della box');
        }
        $box = SubscriptionBoxModel::getBoxById($box_id);
    }
    
    // Importo in centesimi
    $amount = (float)($box['price'] ?? 0);
    if ($amount <= 0) {
        throw new Exception('Importo non valido per la box');
    }
    $amount_cents = (int) round($amount * 100);
    
    // Prepara nome prodotto
    $subscription_name = $subscription['type'] === 'box_6' ? 'Abbonamento Radici' : 'Abbonamento Cru';
    $bottles = $subscription['type'] === 'box_6' ? '6' : '12';
    $product_name = $subscription_name . ' - Box ' . $box['box_number'];
    $product_description = "Box con {$bottles} bottiglie selezionate dalla cantina";
    
    // URL di successo e cancellazione
    $success_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-success.php?session_id={CHECKOUT_SESSION_ID}&box=' . urlencode($box['box_order_number']);
    $cancel_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-cancelled.php?box=' . urlencode($box['box_order_number']);
    
    // Crea sessione Stripe Checkout con pagamento diretto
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
        'customer_email' => $current_user['email'] ?? null,
        'metadata' => [
            'box_order_number' => $box['box_order_number'],
            'box_id' => (string)$box_id,
            'subscription_id' => (string)$subscription_id,
            'subscription_number' => $subscription['subscription_number'],
            'user_id' => (string)$current_user['id'],
            'box_number' => (string)$box['box_number'],
        ],
        'success_url' => $success_url,
        'cancel_url' => $cancel_url,
    ];
    
    // Pagamento diretto (senza preautorizzazione)
    $session = \Stripe\Checkout\Session::create($sessionParams);
    
    // Salva stripe_session_id nella box
    SubscriptionBoxModel::updateStripeInfo($box_id, $session->id, $session->payment_intent);
    
    // Aggiorna stato pagamento iniziale
    SubscriptionBoxModel::updatePaymentStatus($box_id, 'pending');
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'checkout_url' => $session->url,
        'box_order_number' => $box['box_order_number'],
        'box_id' => $box_id,
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

