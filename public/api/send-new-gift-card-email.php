<?php
/**
 * API per inviare email con nuova gift card generata
 */

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/email/EmailManager.php';

header('Content-Type: application/json');

// Verifica metodo HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

// Recupera dati dalla richiesta
$input = json_decode(file_get_contents('php://input'), true);
$booking_id = $input['booking_id'] ?? null;
$new_gift_card_code = $input['new_gift_card_code'] ?? null;
$new_gift_card_amount = $input['new_gift_card_amount'] ?? null;
$user_email = $input['user_email'] ?? null;

if (!$booking_id || !$new_gift_card_code || !$new_gift_card_amount || !$user_email) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parametri mancanti']);
    exit;
}

try {
    // Recupera i dettagli della prenotazione
    $booking = db_fetch_assoc("
        SELECT * FROM experience_bookings 
        WHERE id = " . (int)$booking_id
    );
    
    if (!$booking) {
        throw new Exception('Prenotazione non trovata');
    }
    
    // Recupera i dettagli della nuova gift card
    $new_gift_card = db_fetch_assoc("
        SELECT * FROM gift_cards 
        WHERE code = '" . db_escape($new_gift_card_code) . "'
    ");
    
    if (!$new_gift_card) {
        throw new Exception('Nuova gift card non trovata');
    }
    
    // Prepara i dati per l'email
    $email_data = [
        'user_name' => $booking['guest_name'] . ' ' . $booking['guest_surname'],
        'user_email' => $user_email,
        'new_gift_card_code' => $new_gift_card_code,
        'new_gift_card_amount' => $new_gift_card_amount,
        'expiry_date' => date('d/m/Y', strtotime($new_gift_card['expiry_date'])),
        'original_gift_card_code' => $booking['gift_card_code'] ?? 'N/A',
        'amount_used' => $booking['gift_card_used_amount'] ?? 0,
        'experience_title' => $booking['experience_title'] ?? 'Esperienza',
        'booking_date' => date('d/m/Y', strtotime($booking['booking_date'])),
        'booking_time' => $booking['booking_time']
    ];
    
    // Invia email con nuova gift card
    $emailMgr = new EmailManager();
    $result = $emailMgr->sendNewGiftCardEmail($user_email, $email_data);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'Email nuova gift card inviata con successo',
            'data' => [
                'email_sent' => true,
                'new_gift_card_code' => $new_gift_card_code,
                'new_gift_card_amount' => $new_gift_card_amount
            ]
        ]);
    } else {
        throw new Exception('Errore invio email: ' . ($result['error'] ?? 'Errore sconosciuto'));
    }
    
} catch (Exception $e) {
    error_log("Errore invio email nuova gift card: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Errore invio email: ' . $e->getMessage()
    ]);
}
?>
