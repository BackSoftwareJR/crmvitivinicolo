<?php
/**
 * Subscription Payment Success Page
 * Gestisce il ritorno da Stripe dopo il pagamento diretto di una box
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

$session_id = $_GET['session_id'] ?? '';
$box_order_number = $_GET['box'] ?? '';

if ($session_id === '' || $box_order_number === '') {
    http_response_code(400);
    echo 'Parametri mancanti.';
    exit;
}

$conn = db_connect();

// Ottieni box
$box = SubscriptionBoxModel::getBoxByOrderNumber($box_order_number);
if (!$box) {
    http_response_code(404);
    echo 'Box non trovata.';
    exit;
}

try {
    $checkout_session = \Stripe\Checkout\Session::retrieve($session_id);
    $payment_intent = \Stripe\PaymentIntent::retrieve($checkout_session->payment_intent);
    
    // Verifica che il pagamento sia completato
    if ($payment_intent->status === 'succeeded') {
        // Pagamento diretto completato con successo
        $current_datetime = date('Y-m-d H:i:s');
        $payment_method = isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : 'card';
        
        // Ottieni charge ID se disponibile
        $charge_id = null;
        if (!empty($payment_intent->charges->data)) {
            $charge_id = $payment_intent->charges->data[0]->id;
        }
        
        // Aggiorna la box con i dati del pagamento completato
        SubscriptionBoxModel::updateStripeInfo($box['id'], $session_id, $payment_intent->id);
        SubscriptionBoxModel::updatePaymentStatus($box['id'], 'paid', $charge_id, $current_datetime);
        SubscriptionBoxModel::updateStatus($box['id'], 'processing');
        
        log_info('Subscription Payment Success - Pagamento completato', [
            'box_order_number' => $box_order_number,
            'box_id' => $box['id'],
            'subscription_id' => $box['subscription_id'],
            'payment_intent_id' => $payment_intent->id,
            'charge_id' => $charge_id,
            'amount' => $box['price']
        ]);
        
        // Reindirizza alla pagina di conferma
        header('Location: ' . rtrim(SITE_URL, '/') . '/public/subscription-box-confirmation.php?box=' . urlencode($box_order_number));
        exit;
    } else {
        // Stato non previsto
        log_error('Subscription Payment Success - Stato PaymentIntent non previsto', [
            'box_order_number' => $box_order_number,
            'payment_intent_status' => $payment_intent->status
        ]);
        
        http_response_code(400);
        echo 'Errore nello stato del pagamento. Contatta il supporto.';
        exit;
    }
} catch (Exception $e) {
    log_error('Subscription Payment Success - Errore', [
        'box_order_number' => $box_order_number,
        'error' => $e->getMessage()
    ]);
    
    http_response_code(500);
    echo 'Errore durante la verifica del pagamento. Contatta il supporto.';
    exit;
}

