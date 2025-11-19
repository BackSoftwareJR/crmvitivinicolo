<?php
/**
 * API Endpoint - Create Gift Card Checkout Session
 * 
 * Crea una sessione di pagamento Stripe per l'acquisto di gift card
 */

header('Content-Type: application/json');

define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/stripe-config.php';

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Metodo non consentito');
    }
    
    // Validate and sanitize input
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $buyer_name = trim($_POST['buyer_name'] ?? '');
    $buyer_email = filter_input(INPUT_POST, 'buyer_email', FILTER_VALIDATE_EMAIL);
    $buyer_phone = trim($_POST['buyer_phone'] ?? '');
    $custom_message = trim($_POST['custom_message'] ?? '');
    $recipient_name = trim($_POST['recipient_name'] ?? '');
    $recipient_email = filter_input(INPUT_POST, 'recipient_email', FILTER_VALIDATE_EMAIL);
    $privacy_accepted = isset($_POST['privacy_accepted']);
    
    // Validation
    if (!$amount || $amount < 50 || $amount > 500) {
        throw new Exception('Importo non valido. Deve essere tra 50 e 500 euro.');
    }
    
    if (!$buyer_name || strlen($buyer_name) < 2) {
        throw new Exception('Nome obbligatorio (minimo 2 caratteri)');
    }
    
    if (!$buyer_email) {
        throw new Exception('Email obbligatoria e deve essere valida');
    }
    
    if (!$privacy_accepted) {
        throw new Exception('Devi accettare la privacy policy');
    }
    
    // Validate message length
    if (strlen($custom_message) > 500) {
        throw new Exception('Il messaggio non può superare i 500 caratteri');
    }
    
    // Validate recipient email if provided
    if ($recipient_email && !filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email destinatario non valida');
    }
    
    // Generate unique gift card code
    $gift_card_code = generateGiftCardCode();
    
    // Calculate expiry date (12 months from now)
    $expiry_date = date('Y-m-d', strtotime('+12 months'));
    
    // Start database transaction
    db_query("START TRANSACTION");
    
    try {
        // Insert gift card record (pending payment)
        $gift_card_data = [
            'code' => $gift_card_code,
            'amount' => $amount,
            'remaining_balance' => $amount,
            'custom_message' => $custom_message,
            'buyer_name' => $buyer_name,
            'buyer_email' => $buyer_email,
            'buyer_phone' => $buyer_phone,
            'recipient_name' => $recipient_name,
            'recipient_email' => $recipient_email,
            'expiry_date' => $expiry_date,
            'payment_status' => 'pending',
            'status' => 'active'
        ];
        
        $gift_card_id = db_insert('gift_cards', $gift_card_data);
        
        if (!$gift_card_id) {
            throw new Exception('Errore durante il salvataggio della gift card');
        }
        
        // Create Stripe checkout session
        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur',
                    'product_data' => [
                        'name' => 'Gift Card Josetta Saffirio',
                        'description' => "Gift Card del valore di €{$amount} - Codice: {$gift_card_code}",
                        'images' => ['https://josettasaffirio.backsoftware.it/public/images/gift-card-preview.jpg'],
                    ],
                    'unit_amount' => $amount * 100, // Stripe uses cents
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => BASE_URL . '/gift-card-success.php?session_id={CHECKOUT_SESSION_ID}&gift_card_id=' . $gift_card_id,
            'cancel_url' => BASE_URL . '/gift-card.php?cancelled=1',
            'customer_email' => $buyer_email,
            'metadata' => [
                'gift_card_id' => $gift_card_id,
                'gift_card_code' => $gift_card_code,
                'type' => 'gift_card'
            ],
            'payment_intent_data' => [
                'metadata' => [
                    'gift_card_id' => $gift_card_id,
                    'gift_card_code' => $gift_card_code,
                    'buyer_name' => $buyer_name,
                    'buyer_email' => $buyer_email
                ]
            ]
        ]);
        
        // Update gift card with Stripe session ID
        $update_result = db_update(
            'gift_cards', 
            ['stripe_session_id' => $session->id], 
            'id = ?', 
            'i', 
            [$gift_card_id]
        );
        
        if (!$update_result) {
            throw new Exception('Errore durante l\'aggiornamento della sessione');
        }
        
        // Commit transaction
        db_query("COMMIT");
        
        // Return success response
        echo json_encode([
            'success' => true,
            'checkout_url' => $session->url,
            'session_id' => $session->id,
            'gift_card_id' => $gift_card_id,
            'gift_card_code' => $gift_card_code
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction
        db_query("ROLLBACK");
        throw $e;
    }
    
} catch (Exception $e) {
    // Log error with more details
    $error_details = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'post_data' => $_POST
    ];
    error_log("Gift Card Checkout Error: " . json_encode($error_details));
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug' => DEBUG_MODE ? $error_details : null
    ]);
}

/**
 * Generate unique gift card code
 */
function generateGiftCardCode() {
    $max_attempts = 10;
    $attempts = 0;
    
    do {
        $code = 'GC' . date('Y') . str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Check if code already exists
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE code = '" . db_escape($code) . "'");
        
        if ($result['count'] == 0) {
            return $code;
        }
        
        $attempts++;
    } while ($attempts < $max_attempts);
    
    throw new Exception('Impossibile generare un codice gift card unico');
}
?>
