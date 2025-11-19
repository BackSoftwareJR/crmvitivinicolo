<?php
/**
 * Wine Club Payment Success Page - Verifica e conferma ordine
 * URL params: session_id, order
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

$session_id = $_GET['session_id'] ?? '';
$order_number = $_GET['order'] ?? '';

if ($session_id === '' || $order_number === '') {
    http_response_code(400);
    echo 'Parametri mancanti.';
    exit;
}

$conn = db_connect();

// Verifica ordine
$stmt = $conn->prepare("SELECT * FROM wine_club_orders WHERE order_number = ? LIMIT 1");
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
        $payment_method = isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : null;

        // Aggiorna l'ordine con i dati del pagamento
        $upd = $conn->prepare("UPDATE wine_club_orders SET status = 'confirmed', payment_status = 'paid', stripe_charge_id = ?, stripe_payment_intent_id = ?, payment_method = ?, payment_date = ?, updated_at = ? WHERE order_number = ?");
        $upd->bind_param('ssssss', $payment_id, $payment_intent->id, $payment_method, $current_datetime, $current_datetime, $order_number);
        $upd->execute();
        $upd->close();
        
        // Ricarica l'ordine aggiornato per avere i dati corretti
        $stmt = $conn->prepare("SELECT * FROM wine_club_orders WHERE order_number = ? LIMIT 1");
        $stmt->bind_param('s', $order_number);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows > 0) {
            $order = $res->fetch_assoc();
        }
        $stmt->close();

        log_info('Wine Club Payment Success - Pagamento confermato', [
            'order_number' => $order_number,
            'order_id' => $order['id'],
            'payment_intent_id' => $payment_intent->id,
            'amount' => $order['final_amount']
        ]);

        // Invia email di conferma ordine
        try {
            require_once BASEPATH . '/admin/models/WineClubShopModel.php';
            require_once BASEPATH . '/src/email/EmailManager.php';
            
            // Recupera i dati dell'utente
            $user_sql = "SELECT id, email, first_name, last_name FROM users WHERE id = " . (int)$order['user_id'];
            $user = db_fetch_assoc($user_sql);
            
            if ($user && !empty($user['email'])) {
                // Recupera gli items dell'ordine
                $order_items = WineClubShopModel::getOrderItems($order['id']);
                
                // Prepara i dati per il template
                $user_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                if (empty($user_name)) {
                    $user_name = 'Cliente';
                }
                
                // Prepara le righe degli items per HTML
                $order_items_html = '';
                $order_items_text = '';
                foreach ($order_items as $item) {
                    $item_total = number_format($item['total_price'], 2);
                    $item_unit_price = number_format($item['unit_price'], 2);
                    $item_name = htmlspecialchars($item['name']);
                    $item_details = '';
                    if (!empty($item['vintage_year'])) {
                        $item_details .= htmlspecialchars($item['vintage_year']);
                    }
                    if (!empty($item['format'])) {
                        if (!empty($item_details)) $item_details .= ' - ';
                        $item_details .= htmlspecialchars($item['format']);
                    }
                    if (!empty($item['vigna'])) {
                        if (!empty($item_details)) $item_details .= ' - ';
                        $item_details .= htmlspecialchars($item['vigna']);
                    }
                    
                    // HTML row
                    $order_items_html .= '<tr>';
                    $order_items_html .= '<td style="padding:12px 14px; border-top:1px solid #efeae0; font-size:14px; color:#111;">';
                    $order_items_html .= '<strong>' . $item_name . '</strong>';
                    if (!empty($item_details)) {
                        $order_items_html .= '<br><span style="color:#6b6b6b; font-size:12px;">' . $item_details . '</span>';
                    }
                    $order_items_html .= '</td>';
                    $order_items_html .= '<td style="padding:12px 14px; border-top:1px solid #efeae0; text-align:center; font-size:14px; color:#111;">' . $item['quantity'] . '</td>';
                    $order_items_html .= '<td style="padding:12px 14px; border-top:1px solid #efeae0; text-align:right; font-size:14px; color:#111;">€' . $item_unit_price . '</td>';
                    $order_items_html .= '<td style="padding:12px 14px; border-top:1px solid #efeae0; text-align:right; font-size:14px; color:#111; font-weight:600;">€' . $item_total . '</td>';
                    $order_items_html .= '</tr>';
                    
                    // Text row
                    $order_items_text .= '- ' . $item_name;
                    if (!empty($item_details)) {
                        $order_items_text .= ' (' . $item_details . ')';
                    }
                    $order_items_text .= ' - Qty: ' . $item['quantity'] . ' - €' . $item_unit_price . ' = €' . $item_total . "\n";
                }
                
                // Prepara le righe per shipping e discount
                $shipping_row_html = '';
                $shipping_row_text = '';
                if ($order['shipping_cost'] > 0) {
                    $shipping_row_html = '<tr><td style="padding:8px 0; color:#6b6b6b; font-size:14px;">Spedizione:</td><td style="padding:8px 0; text-align:right; color:#111; font-size:14px; font-weight:500;">€' . number_format($order['shipping_cost'], 2) . '</td></tr>';
                    $shipping_row_text = '- Spedizione: €' . number_format($order['shipping_cost'], 2) . "\n";
                } else {
                    $shipping_row_html = '<tr><td style="padding:8px 0; color:#6b6b6b; font-size:14px;">Spedizione:</td><td style="padding:8px 0; text-align:right; color:#27ae60; font-size:14px; font-weight:500;">Gratuita</td></tr>';
                    $shipping_row_text = '- Spedizione: Gratuita' . "\n";
                }
                
                $discount_row_html = '';
                $discount_row_text = '';
                if ($order['discount_amount'] > 0) {
                    $discount_row_html = '<tr><td style="padding:8px 0; color:#6b6b6b; font-size:14px;">Sconto:</td><td style="padding:8px 0; text-align:right; color:#27ae60; font-size:14px; font-weight:500;">-€' . number_format($order['discount_amount'], 2) . '</td></tr>';
                    $discount_row_text = '- Sconto: -€' . number_format($order['discount_amount'], 2) . "\n";
                }
                
                // Prepara i dati per il template
                $status_labels = [
                    'pending' => 'In elaborazione',
                    'confirmed' => 'Confermato',
                    'processing' => 'In preparazione',
                    'shipped' => 'Spedito',
                    'delivered' => 'Consegnato',
                    'cancelled' => 'Annullato'
                ];
                
                $payment_labels = [
                    'bank_transfer' => 'Bonifico bancario',
                    'stripe' => 'Carta di credito',
                    'card' => 'Carta di credito',
                    'paypal' => 'PayPal'
                ];
                
                $email_data = [
                    'user_name' => $user_name,
                    'order_number' => $order['order_number'],
                    'order_date' => date('d/m/Y H:i', strtotime($order['created_at'])),
                    'order_status' => $status_labels[$order['status']] ?? $order['status'],
                    'payment_method' => $payment_labels[$order['payment_method']] ?? $order['payment_method'],
                    'total_amount' => number_format($order['final_amount'], 2),
                    'subtotal' => number_format($order['total_amount'], 2),
                    'order_items' => $order_items_html,
                    'order_items_text' => $order_items_text,
                    'shipping_row' => $shipping_row_html,
                    'shipping_text' => $shipping_row_text,
                    'discount_row' => $discount_row_html,
                    'discount_text' => $discount_row_text,
                    'shipping_address' => nl2br(htmlspecialchars($order['shipping_address'])),
                    'my_orders_url' => rtrim(BASE_URL, '/') . '/wine-club-myorders.php',
                    'site_url' => BASE_URL,
                    // logo_url viene gestito automaticamente dal TemplateManager usando EMAIL_LOGO_URL dal config
                    'brand_color' => '#C9A961',
                    'site_name' => 'Josetta Saffirio',
                    'terms_url' => 'https://www.iubenda.com/privacy-policy/10481114',
                    'privacy_url' => 'https://www.iubenda.com/privacy-policy/10481114'
                ];
                
                // Invia l'email usando il metodo dedicato
                $emailManager = new EmailManager();
                $emailResult = $emailManager->sendWineClubOrderConfirmationEmail($user['email'], $email_data);
                
                if ($emailResult && ($emailResult['success'] ?? false)) {
                    log_info('Wine Club Payment Success - Email di conferma ordine inviata', [
                        'order_number' => $order_number,
                        'user_email' => $user['email'],
                        'email_id' => $emailResult['email_id'] ?? null,
                        'send_time' => $emailResult['send_time'] ?? null
                    ]);
                } else {
                    log_warning('Wine Club Payment Success - Errore invio email di conferma ordine', [
                        'order_number' => $order_number,
                        'user_email' => $user['email'],
                        'error' => $emailResult['error'] ?? ($emailManager->getLastError() ?? 'Errore sconosciuto')
                    ]);
                }
            }
        } catch (Exception $e) {
            log_error('Wine Club Payment Success - Errore preparazione email di conferma ordine', [
                'order_number' => $order_number,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            // Non bloccare il flusso se l'email fallisce
        }
        
        // Invia notifica admin per nuovo ordine Wine Club Shop
        try {
            require_once BASEPATH . '/src/email/EmailManager.php';
            $emailManager = new EmailManager();
            
            // Recupera i dati dell'utente se non già caricati
            if (!isset($user)) {
                $user_sql = "SELECT id, email, first_name, last_name FROM users WHERE id = " . (int)$order['user_id'];
                $user = db_fetch_assoc($user_sql);
            }
            
            $user_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            if (empty($user_name)) $user_name = 'Cliente';
            
            // Recupera gli items dell'ordine se non già caricati
            if (!isset($order_items)) {
                require_once BASEPATH . '/admin/models/WineClubShopModel.php';
                $order_items = WineClubShopModel::getOrderItems($order['id']);
            }
            
            // Prepara riepilogo items per notifica admin
            $items_html = '';
            foreach ($order_items as $item) {
                $item_details = [];
                if (!empty($item['vintage_year'])) $item_details[] = $item['vintage_year'];
                if (!empty($item['format'])) $item_details[] = $item['format'];
                if (!empty($item['vigna'])) $item_details[] = $item['vigna'];
                $details_str = !empty($item_details) ? ' (' . implode(', ', $item_details) . ')' : '';
                
                $items_html .= '<tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:8px 0;">' . htmlspecialchars($item['name']) . $details_str . '</td>
                    <td style="padding:8px 0; text-align:center;">' . $item['quantity'] . '</td>
                    <td style="padding:8px 0; text-align:right; font-weight:600;">€' . number_format($item['total_price'], 2, ',', '.') . '</td>
                </tr>';
            }
            
            $notificationContent = "
                <p>È stato effettuato un nuovo <strong>acquisto nel Wine Club Shop</strong>.</p>
                <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d; width:40%;'>Numero ordine:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($order['order_number']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Cliente:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($user_name) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($user['email']) . "</td>
                    </tr>
                    <tr>
                        <td style='padding:8px 0; color:#6c757d;'>Data ordine:</td>
                        <td style='padding:8px 0;'>" . date('d/m/Y H:i', strtotime($order['created_at'])) . "</td>
                    </tr>
                </table>
                
                <h3 style='font-size:15px; margin:20px 0 10px 0; color:#2c2c2c;'>Prodotti ordinati</h3>
                <table style='width:100%; border-collapse:collapse; margin:10px 0;'>
                    <thead>
                        <tr style='background:#f8f9fa; border-bottom:2px solid #dee2e6;'>
                            <th style='padding:8px 0; text-align:left; font-size:13px; color:#6c757d; text-transform:uppercase;'>Prodotto</th>
                            <th style='padding:8px 0; text-align:center; font-size:13px; color:#6c757d; text-transform:uppercase;'>Qty</th>
                            <th style='padding:8px 0; text-align:right; font-size:13px; color:#6c757d; text-transform:uppercase;'>Totale</th>
                        </tr>
                    </thead>
                    <tbody>
                        $items_html
                    </tbody>
                </table>
                
                <table style='width:100%; margin:16px 0;'>
                    <tr style='border-top:2px solid #dee2e6;'>
                        <td style='padding:12px 0; color:#6c757d;'>Subtotale:</td>
                        <td style='padding:12px 0; text-align:right;'>€" . number_format($order['total_amount'], 2, ',', '.') . "</td>
                    </tr>
                    " . ($order['discount_amount'] > 0 ? "
                    <tr>
                        <td style='padding:8px 0; color:#27ae60;'>Sconto:</td>
                        <td style='padding:8px 0; text-align:right; color:#27ae60;'>-€" . number_format($order['discount_amount'], 2, ',', '.') . "</td>
                    </tr>" : "") . "
                    <tr>
                        <td style='padding:8px 0; color:#6c757d;'>Spedizione:</td>
                        <td style='padding:8px 0; text-align:right;'>" . ($order['shipping_cost'] > 0 ? "€" . number_format($order['shipping_cost'], 2, ',', '.') : 'Gratuita') . "</td>
                    </tr>
                    <tr style='border-top:2px solid #dee2e6;'>
                        <td style='padding:12px 0; font-weight:700; font-size:16px;'>TOTALE:</td>
                        <td style='padding:12px 0; text-align:right; font-weight:700; font-size:16px; color:#27ae60;'>€" . number_format($order['final_amount'], 2, ',', '.') . "</td>
                    </tr>
                </table>
                
                <div style='margin:20px 0; padding:12px; background:#e3f2fd; border-left:4px solid #2196f3; border-radius:4px;'>
                    <strong>📦 Indirizzo di spedizione:</strong><br>
                    " . nl2br(htmlspecialchars($order['shipping_address'])) . "
                </div>
            ";
            
            $items_text = '';
            foreach ($order_items as $item) {
                $item_details = [];
                if (!empty($item['vintage_year'])) $item_details[] = $item['vintage_year'];
                if (!empty($item['format'])) $item_details[] = $item['format'];
                if (!empty($item['vigna'])) $item_details[] = $item['vigna'];
                $details_str = !empty($item_details) ? ' (' . implode(', ', $item_details) . ')' : '';
                
                $items_text .= '- ' . $item['name'] . $details_str . ' x' . $item['quantity'] . ' = €' . number_format($item['total_price'], 2, ',', '.') . "\n";
            }
            
            $notificationText = "Nuovo ordine Wine Club Shop\n\n" .
                "Numero ordine: " . $order['order_number'] . "\n" .
                "Cliente: " . $user_name . "\n" .
                "Email: " . $user['email'] . "\n" .
                "Data: " . date('d/m/Y H:i', strtotime($order['created_at'])) . "\n\n" .
                "PRODOTTI:\n" . $items_text . "\n" .
                "Subtotale: €" . number_format($order['total_amount'], 2, ',', '.') . "\n" .
                ($order['discount_amount'] > 0 ? "Sconto: -€" . number_format($order['discount_amount'], 2, ',', '.') . "\n" : "") .
                "Spedizione: " . ($order['shipping_cost'] > 0 ? "€" . number_format($order['shipping_cost'], 2, ',', '.') : 'Gratuita') . "\n" .
                "TOTALE: €" . number_format($order['final_amount'], 2, ',', '.') . "\n\n" .
                "Indirizzo spedizione:\n" . $order['shipping_address'];
            
            $emailManager->sendAdminNotificationEmail(
                'Nuovo Ordine Wine Club Shop #' . $order['order_number'],
                $notificationContent,
                $notificationText
            );
        } catch (Exception $e) {
            error_log("Errore invio notifica admin Wine Club Shop: " . $e->getMessage());
            // Non bloccare il flusso se la notifica fallisce
        }

        // Svuota il carrello dell'utente
        $clear_cart = $conn->prepare("DELETE FROM wine_club_cart WHERE user_id = ?");
        $clear_cart->bind_param('i', $order['user_id']);
        $clear_cart->execute();
        $clear_cart->close();

        // Login automatico se l'utente non è già loggato
        if (!empty($order['user_id'])) {
            if (session_status() == PHP_SESSION_NONE) {
                if (defined('SESSION_NAME')) {
                    session_name(SESSION_NAME);
                }
                session_start();
            }
            
            if (!is_logged_in() || (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $order['user_id'])) {
                $user_sql = "SELECT id, email, first_name, last_name, role FROM users WHERE id = " . (int)$order['user_id'];
                $user = db_fetch_assoc($user_sql);
                
                if ($user) {
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
                    $_SESSION['user_role'] = $user['role'] ?? 'customer';
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', 'i', [(int)$user['id']]);
                }
            }
        }
        
        // Redirect alla pagina conferma ordine
        header('Location: ' . rtrim(SITE_URL, '/') . '/public/wine-club-order-confirmation.php?order_id=' . urlencode($order['id']) . '&paid=1');
        exit;
    } else {
        // Pagamento NON completato
        log_warning('Wine Club Payment Success - Pagamento non completato', [
            'order_number' => $order_number,
            'payment_status' => $checkout_session->payment_status
        ]);
        echo 'Pagamento non completato. Stato: ' . htmlspecialchars($checkout_session->payment_status);
    }
} catch (\Throwable $e) {
    log_error('Wine Club Payment Success - Errore durante verifica pagamento', [
        'order_number' => $order_number,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    http_response_code(500);
    echo 'Errore durante la verifica del pagamento: ' . htmlspecialchars($e->getMessage());
}

