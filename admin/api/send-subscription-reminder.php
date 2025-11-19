<?php
/**
 * Send Subscription Reminder Email API
 * Invia email reminder per rinnovo abbonamento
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
    $box_id = isset($data['box_id']) ? (int)$data['box_id'] : 0;
    
    if ($subscription_id <= 0) {
        throw new Exception('ID abbonamento non valido');
    }
    
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        throw new Exception('Abbonamento non trovato');
    }
    
    // Ottieni utente
    $user = db_fetch_assoc("SELECT * FROM users WHERE id = ? LIMIT 1", [$subscription['user_id']], 'i');
    if (!$user) {
        throw new Exception('Utente non trovato');
    }
    
    // Se box_id è fornito, usa quella box, altrimenti trova la prima box pending
    if ($box_id > 0) {
        $pending_box = SubscriptionBoxModel::getBoxById($box_id);
        if (!$pending_box || $pending_box['subscription_id'] != $subscription_id) {
            throw new Exception('Box non trovata');
        }
    } else {
        // Trova la prima box con pagamento in attesa
        $existing_boxes = SubscriptionBoxModel::getBoxesBySubscriptionId($subscription_id);
        $pending_box = null;
        foreach ($existing_boxes as $box) {
            if ($box['payment_status'] === 'pending') {
                $pending_box = $box;
                break;
            }
        }
        
        if (!$pending_box) {
            throw new Exception('Nessuna box in attesa di pagamento trovata');
        }
    }
    
    // Se la box non ha ancora un link Stripe, crealo
    if (empty($pending_box['stripe_session_id'])) {
        // Crea Stripe Checkout Session
        require_once BASEPATH . '/stripe-config.php';
        
        $amount_cents = (int) round($pending_box['price'] * 100);
        $subscription_name = $subscription['type'] === 'box_6' ? 'Abbonamento Radici' : 'Abbonamento Cru';
        $bottles = $subscription['type'] === 'box_6' ? '6' : '12';
        
        $success_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-success.php?session_id={CHECKOUT_SESSION_ID}&box=' . urlencode($pending_box['box_order_number']);
        $cancel_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-cancelled.php?box=' . urlencode($pending_box['box_order_number']);
        
        $sessionParams = [
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => $subscription_name . ' - Box ' . $pending_box['box_number'],
                        'description' => "Box con {$bottles} bottiglie selezionate dalla cantina",
                    ],
                    'unit_amount' => $amount_cents,
                ],
                'quantity' => 1,
            ]],
            'customer_email' => $user['email'] ?? null,
            'metadata' => [
                'box_order_number' => $pending_box['box_order_number'],
                'box_id' => (string)$pending_box['id'],
                'subscription_id' => (string)$subscription_id,
                'subscription_number' => $subscription['subscription_number'],
                'user_id' => (string)$user['id'],
                'box_number' => (string)$pending_box['box_number'],
            ],
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
        ];
        
        $sessionParams['payment_intent_data'] = [
            'capture_method' => 'manual',
            'metadata' => [
                'box_order_number' => $pending_box['box_order_number'],
                'box_id' => (string)$pending_box['id'],
                'subscription_id' => (string)$subscription_id,
                'subscription_number' => $subscription['subscription_number'],
                'user_id' => (string)$user['id'],
                'box_number' => (string)$pending_box['box_number'],
            ],
        ];
        
        $session = \Stripe\Checkout\Session::create($sessionParams);
        
        // Salva stripe_session_id nella box
        SubscriptionBoxModel::updateStripeInfo($pending_box['id'], $session->id, $session->payment_intent);
        SubscriptionBoxModel::updatePaymentStatus($pending_box['id'], 'pending');
        
        $checkout_url = $session->url;
    } else {
        // Recupera la sessione esistente
        require_once BASEPATH . '/stripe-config.php';
        try {
            $existing_session = \Stripe\Checkout\Session::retrieve($pending_box['stripe_session_id']);
            $checkout_url = $existing_session->url;
        } catch (Exception $e) {
            // Se la sessione non esiste più, creane una nuova
            $amount_cents = (int) round($pending_box['price'] * 100);
            $subscription_name = $subscription['type'] === 'box_6' ? 'Abbonamento Radici' : 'Abbonamento Cru';
            $bottles = $subscription['type'] === 'box_6' ? '6' : '12';
            
            $success_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-success.php?session_id={CHECKOUT_SESSION_ID}&box=' . urlencode($pending_box['box_order_number']);
            $cancel_url = rtrim(SITE_URL, '/') . '/public/subscription-payment-cancelled.php?box=' . urlencode($pending_box['box_order_number']);
            
            $sessionParams = [
                'mode' => 'payment',
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'eur',
                        'product_data' => [
                            'name' => $subscription_name . ' - Box ' . $pending_box['box_number'],
                            'description' => "Box con {$bottles} bottiglie selezionate dalla cantina",
                        ],
                        'unit_amount' => $amount_cents,
                    ],
                    'quantity' => 1,
                ]],
                'customer_email' => $user['email'] ?? null,
                'metadata' => [
                    'box_order_number' => $pending_box['box_order_number'],
                    'box_id' => (string)$pending_box['id'],
                    'subscription_id' => (string)$subscription_id,
                    'subscription_number' => $subscription['subscription_number'],
                    'user_id' => (string)$user['id'],
                    'box_number' => (string)$pending_box['box_number'],
                ],
                'success_url' => $success_url,
                'cancel_url' => $cancel_url,
            ];
            
            $sessionParams['payment_intent_data'] = [
                'capture_method' => 'manual',
                'metadata' => [
                    'box_order_number' => $pending_box['box_order_number'],
                    'box_id' => (string)$pending_box['id'],
                    'subscription_id' => (string)$subscription_id,
                    'subscription_number' => $subscription['subscription_number'],
                    'user_id' => (string)$user['id'],
                    'box_number' => (string)$pending_box['box_number'],
                ],
            ];
            
            $session = \Stripe\Checkout\Session::create($sessionParams);
            SubscriptionBoxModel::updateStripeInfo($pending_box['id'], $session->id, $session->payment_intent);
            $checkout_url = $session->url;
        }
    }
    
    // Invia email usando EmailManager con template elegante
    try {
        $emailManager = new EmailManager();
        $userName = $user['first_name'] ?? 'Cliente';
        
        $emailResult = $emailManager->sendSubscriptionPaymentEmail(
            $user['email'],
            $userName,
            $subscription,
            $checkout_url
        );
        
        if (!$emailResult['success']) {
            error_log("Failed to send subscription reminder email: " . ($emailResult['error'] ?? 'Unknown error'));
            throw new Exception('Errore nell\'invio dell\'email');
        }
    } catch (Exception $e) {
        error_log("Exception sending subscription reminder email: " . $e->getMessage());
        throw new Exception('Errore nell\'invio dell\'email');
    }
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'message' => 'Email reminder inviata con successo',
        'box_id' => $pending_box['id'],
        'box_order_number' => $pending_box['box_order_number']
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

