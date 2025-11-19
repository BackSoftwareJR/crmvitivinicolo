<?php
/**
 * Magnum Payment Success Page - Verifica e conferma ordine
 * URL params: session_id, order
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/email/EmailManager.php';

$session_id = $_GET['session_id'] ?? '';
$order_number = $_GET['order'] ?? '';

if ($session_id === '' || $order_number === '') {
    http_response_code(400);
    echo 'Parametri mancanti.';
    exit;
}

$conn = db_connect();

// Verifica ordine
$stmt = $conn->prepare("SELECT * FROM magnum_gift_orders WHERE order_number = ? LIMIT 1");
$stmt->bind_param('s', $order_number);
$stmt->execute();
$res = $stmt->get_result();
$order = null;

if ($res->num_rows > 0) {
    $order = $res->fetch_assoc();
} else {
    $stmt->close();
    http_response_code(404);
    echo 'Ordine non trovato.';
    exit;
}
$stmt->close();

if (!empty($order['stripe_session_id']) && $order['stripe_session_id'] !== $session_id) {
    http_response_code(400);
    echo 'ID sessione non corrispondente.';
    exit;
}

try {
    $checkout_session = \Stripe\Checkout\Session::retrieve($session_id);
    if ($checkout_session->payment_status === 'paid') {
        $payment_intent = \Stripe\PaymentIntent::retrieve($checkout_session->payment_intent);
        
            $current_datetime = date('Y-m-d H:i:s');
            $payment_id = $payment_intent->id;
            $payment_method = isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : 'card';
            
        // Aggiorna l'ordine con i dati del pagamento
        $upd = $conn->prepare("UPDATE magnum_gift_orders SET status = 'processing', payment_status = 'paid', stripe_charge_id = ?, stripe_payment_intent_id = ?, payment_method_type = ?, payment_date = ?, updated_at = ? WHERE order_number = ?");
        $upd->bind_param('ssssss', $payment_id, $payment_intent->id, $payment_method, $current_datetime, $current_datetime, $order_number);
            $upd->execute();
            $upd->close();
            
        // Ricarica l'ordine aggiornato per avere i dati corretti
        $stmt = $conn->prepare("SELECT * FROM magnum_gift_orders WHERE order_number = ? LIMIT 1");
        $stmt->bind_param('s', $order_number);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $order = $res->fetch_assoc();
        }
        $stmt->close();

        log_info('Magnum Payment Success - Pagamento confermato', [
            'order_number' => $order_number,
            'order_id' => $order['id'],
            'payment_intent_id' => $payment_intent->id,
            'amount' => $order['total_amount']
        ]);
        
        // Invia notifica admin per nuovo ordine idea regalo
        try {
            $emailManager = new EmailManager();
            
            // Determina il tipo di regalo
            $gift_type = !empty($order['gift_type']) ? $order['gift_type'] : 'Idea Regalo';
            $gift_type_label = match($order['gift_type'] ?? '') {
                'magnum' => 'Magnum (3L)',
                'barolo_docg' => 'Barolo DOCG',
                default => 'Idea Regalo'
            };
            
            $notificationContent = "
                <p>È stato effettuato un nuovo ordine per un <strong>{$gift_type_label}</strong>.</p>
                <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d; width:40%;'>Numero ordine:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($order['order_number']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Tipo regalo:</td>
                        <td style='padding:8px 0; font-weight:600;'>{$gift_type_label}</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Cliente:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($order['user_name']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($order['user_email']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Data ordine:</td>
                        <td style='padding:8px 0;'>" . date('d/m/Y H:i', strtotime($order['created_at'])) . "</td>
                    </tr>
                </table>
                
                <h3 style='font-size:15px; margin:20px 0 10px 0; color:#2c2c2c;'>Dettagli regalo</h3>
                <table style='width:100%; border-collapse:collapse; margin:10px 0;'>
                    " . (!empty($order['recipient_name']) ? "
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Destinatario:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($order['recipient_name']) . "</td>
                    </tr>" : "") . "
                    " . (!empty($order['recipient_email']) ? "
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Email destinatario:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($order['recipient_email']) . "</td>
                    </tr>" : "") . "
                    " . (!empty($order['message']) ? "
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d; vertical-align:top;'>Messaggio:</td>
                        <td style='padding:8px 0; font-style:italic;'>" . nl2br(htmlspecialchars($order['message'])) . "</td>
                    </tr>" : "") . "
                    <tr>
                        <td style='padding:8px 0; color:#6c757d;'>Importo totale:</td>
                        <td style='padding:8px 0; font-weight:700; color:#27ae60; font-size:16px;'>€ " . number_format($order['total_amount'], 2, ',', '.') . "</td>
                    </tr>
                </table>
                
                " . (!empty($order['shipping_address']) ? "
                <div style='margin:20px 0; padding:12px; background:#e3f2fd; border-left:4px solid #2196f3; border-radius:4px;'>
                    <strong>📦 Indirizzo di spedizione:</strong><br>
                    " . nl2br(htmlspecialchars($order['shipping_address'])) . "
                </div>" : "") . "
                
                " . (!empty($order['wine_club_request']) && $order['wine_club_request'] == 1 ? "
                <div style='margin:20px 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                    <strong>⭐ Richiesta Wine Club:</strong> Il cliente ha richiesto di unirsi al Wine Club con questo ordine.
                </div>" : "") . "
            ";
            
            $notificationText = "Nuovo ordine {$gift_type_label}\n\n" .
                "Numero ordine: " . $order['order_number'] . "\n" .
                "Tipo regalo: {$gift_type_label}\n" .
                "Cliente: " . $order['user_name'] . "\n" .
                "Email: " . $order['user_email'] . "\n" .
                "Data: " . date('d/m/Y H:i', strtotime($order['created_at'])) . "\n\n" .
                "DETTAGLI:\n" .
                (!empty($order['recipient_name']) ? "Destinatario: " . $order['recipient_name'] . "\n" : "") .
                (!empty($order['recipient_email']) ? "Email destinatario: " . $order['recipient_email'] . "\n" : "") .
                (!empty($order['message']) ? "Messaggio: " . $order['message'] . "\n" : "") .
                "Totale: €" . number_format($order['total_amount'], 2, ',', '.') . "\n" .
                (!empty($order['shipping_address']) ? "\nIndirizzo spedizione:\n" . $order['shipping_address'] . "\n" : "") .
                (!empty($order['wine_club_request']) && $order['wine_club_request'] == 1 ? "\nRichiesta Wine Club: Sì" : "");
            
            $emailManager->sendAdminNotificationEmail(
                "Nuovo Ordine {$gift_type_label} #{$order['order_number']}",
                $notificationContent,
                $notificationText
            );
        } catch (Exception $e) {
            error_log("Errore invio notifica admin idea regalo: " . $e->getMessage());
            // Non bloccare il flusso se la notifica fallisce
        }
        
        // Salva email nella sessione se utente non loggato (per accesso a "I miei regali")
        if (!is_logged_in() && !empty($order['user_email'])) {
            $_SESSION['magnum_order_email'] = $order['user_email'];
        }

        // Redirect alla pagina conferma ordine
        header('Location: ' . rtrim(SITE_URL, '/') . '/public/magnum-order-confirmation.php?order_id=' . urlencode($order['id']) . '&paid=1');
        exit;
    } else {
        // Pagamento NON completato
        log_warning('Magnum Payment Success - Pagamento non completato', [
            'order_number' => $order_number,
            'payment_status' => $checkout_session->payment_status
        ]);
        echo 'Pagamento non completato. Stato: ' . htmlspecialchars($checkout_session->payment_status);
    }
} catch (\Throwable $e) {
    log_error('Magnum Payment Success - Errore durante verifica pagamento', [
        'order_number' => $order_number,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    http_response_code(500);
    echo 'Errore durante la verifica del pagamento: ' . htmlspecialchars($e->getMessage());
}
?>
