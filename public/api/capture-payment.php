<?php
/**
 * Capture a manual preauthorized PaymentIntent
 * Input: POST { booking_number }
 */

ob_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__))); // /public/api -> root
    require_once BASEPATH . '/stripe-config.php';

    $payload = file_get_contents('php://input');
    $data = json_decode($payload, true) ?: $_POST;
    $booking_number = isset($data['booking_number']) ? trim($data['booking_number']) : '';
    if ($booking_number === '') {
        throw new Exception('booking_number mancante');
    }

    $conn = db_connect();
    $stmt = $conn->prepare("SELECT stripe_charge_id, id FROM experience_bookings WHERE booking_number = ? LIMIT 1");
    $stmt->bind_param('s', $booking_number);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        throw new Exception('Prenotazione non trovata');
    }
    $row = $res->fetch_assoc();
    $stmt->close();

    $payment_intent_id = $row['stripe_charge_id'] ?? '';
    if ($payment_intent_id === '') {
        throw new Exception('PaymentIntent non presente per la prenotazione');
    }

    $pi = \Stripe\PaymentIntent::retrieve($payment_intent_id);
    if ($pi->status !== 'requires_capture') {
        throw new Exception('PaymentIntent non in stato catturabile');
    }

    $captured = $pi->capture();

    $upd = $conn->prepare("UPDATE experience_bookings SET payment_status = 'paid', status = 'confirmed', payment_date = NOW(), updated_at = NOW() WHERE booking_number = ?");
    $upd->bind_param('s', $booking_number);
    $upd->execute();
    $upd->close();
    
    // IMPORTANTE: Verifica PRIMA se la gift card è già stata utilizzata per questa prenotazione
    // usando booking_number (più affidabile di booking_id)
    $check_gift_card_usage = $conn->prepare("
        SELECT gcu.id 
        FROM gift_card_usage gcu
        INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
        WHERE eb.booking_number = ?
        LIMIT 1
    ");
    $check_gift_card_usage->bind_param('s', $booking_number);
    $check_gift_card_usage->execute();
    $gift_card_usage_result = $check_gift_card_usage->get_result();
    $gift_card_already_used = ($gift_card_usage_result && $gift_card_usage_result->num_rows > 0);
    $check_gift_card_usage->close();
    
    // Gestisci utilizzo gift card se presente E non è già stata utilizzata
    $booking = db_fetch_assoc("SELECT * FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "'");
    if ($booking && !empty($booking['gift_card_code']) && $booking['gift_card_used_amount'] > 0 && !$gift_card_already_used) {
        $gift_card_data = [
            'gift_card_code' => $booking['gift_card_code'],
            'booking_id' => $booking['id'],
            'amount_used' => $booking['gift_card_used_amount']
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://' . $_SERVER['HTTP_HOST'] . '/api/update-gift-card-credit.php');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($gift_card_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code !== 200 || !$response) {
            error_log("Failed to update gift card credit for booking $booking_number. HTTP: $http_code, Response: $response");
        } else {
            $result = json_decode($response, true);
            if (!$result['success']) {
                error_log("Failed to update gift card credit for booking $booking_number: " . ($result['error'] ?? 'Unknown error'));
            } else {
                error_log("Gift card credit updated successfully for booking $booking_number: " . json_encode($result['data']));
                
                // Se è stata generata una nuova gift card, invia email
                if (isset($result['data']['new_gift_card'])) {
                    $new_gc_data = [
                        'booking_id' => $booking['id'],
                        'new_gift_card_code' => $result['data']['new_gift_card']['code'],
                        'new_gift_card_amount' => $result['data']['new_gift_card']['amount'],
                        'user_email' => $booking['guest_email']
                    ];
                    
                    $ch_email = curl_init();
                    curl_setopt($ch_email, CURLOPT_URL, 'https://' . $_SERVER['HTTP_HOST'] . '/api/send-new-gift-card-email.php');
                    curl_setopt($ch_email, CURLOPT_POST, true);
                    curl_setopt($ch_email, CURLOPT_POSTFIELDS, json_encode($new_gc_data));
                    curl_setopt($ch_email, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch_email, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch_email, CURLOPT_TIMEOUT, 10);
                    
                    $email_response = curl_exec($ch_email);
                    $email_http_code = curl_getinfo($ch_email, CURLINFO_HTTP_CODE);
                    curl_close($ch_email);
                    
                    if ($email_http_code === 200 && $email_response) {
                        $email_result = json_decode($email_response, true);
                        if ($email_result['success']) {
                            error_log("Email nuova gift card inviata con successo per booking $booking_number");
                        } else {
                            error_log("Errore invio email nuova gift card per booking $booking_number: " . ($email_result['error'] ?? 'Errore sconosciuto'));
                        }
                    } else {
                        error_log("Errore chiamata API email nuova gift card per booking $booking_number. HTTP: $email_http_code, Response: $email_response");
                    }
                }
            }
        }
    } elseif ($gift_card_already_used) {
        error_log("Gift card già utilizzata per booking $booking_number - Skip chiamata update-gift-card-credit.php (capture-payment)");
    }

    if (ob_get_length()) { ob_clean(); }
    echo json_encode(['success' => true, 'payment_intent' => $captured->id]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}


