<?php
/**
 * Payment Success Page - Verifica e conferma prenotazione
 * URL params: session_id, booking
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/email/EmailManager.php';

$session_id = $_GET['session_id'] ?? '';
$booking_number = $_GET['booking'] ?? '';

if ($session_id === '' || $booking_number === '') {
    http_response_code(400);
    echo 'Parametri mancanti.';
    exit;
}

$conn = db_connect();

// Verifica prenotazione - prima cerca in experience_bookings, poi in failed_experience_bookings
$stmt = $conn->prepare("SELECT * FROM experience_bookings WHERE booking_number = ? LIMIT 1");
$stmt->bind_param('s', $booking_number);
$stmt->execute();
$res = $stmt->get_result();
$booking = null;
$is_in_failed = false;

if ($res->num_rows > 0) {
    $booking = $res->fetch_assoc();
} else {
    // Cerca in failed_experience_bookings
    $conn->query("CREATE TABLE IF NOT EXISTS failed_experience_bookings LIKE experience_bookings");
    $stmt_failed = $conn->prepare("SELECT * FROM failed_experience_bookings WHERE booking_number = ? LIMIT 1");
    $stmt_failed->bind_param('s', $booking_number);
    $stmt_failed->execute();
    $res_failed = $stmt_failed->get_result();
    if ($res_failed->num_rows > 0) {
        $booking = $res_failed->fetch_assoc();
        $is_in_failed = true;
    }
    $stmt_failed->close();
}
$stmt->close();

if (!$booking) {
    http_response_code(404);
    echo 'Prenotazione non trovata.';
    exit;
}

if (!empty($booking['stripe_session_id']) && $booking['stripe_session_id'] !== $session_id) {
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

        // Se la prenotazione è ancora in failed_experience_bookings, spostala in experience_bookings
        if ($is_in_failed) {
            error_log("PAYMENT-SUCCESS: Prenotazione $booking_number ancora in failed_experience_bookings, sposto in experience_bookings");
            
            // Escludi l'ID e le colonne vecchie per evitare duplicati e errori SQL
            $fields = array_keys($booking);
            $fields = array_filter($fields, function($f) { 
                // Escludi ID e colonne vecchie che non esistono più
                return $f !== 'id' && $f !== 'teens_11_16' && $f !== 'children_0_11'; 
            });
            $fieldsList = '`' . implode('`,`', $fields) . '`';
            $values = [];
            foreach ($fields as $f) {
                $val = $booking[$f];
                if ($val === null) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . $conn->real_escape_string((string)$val) . "'";
                }
            }
            $valuesList = implode(',', $values);
            
            $conn->query("INSERT INTO experience_bookings ($fieldsList) VALUES ($valuesList)");
            $new_booking_id = $conn->insert_id;
            error_log("PAYMENT-SUCCESS: Prenotazione spostata con ID: $new_booking_id");
            
            // Aggiorna con i dati del pagamento
            $upd = $conn->prepare("UPDATE experience_bookings SET status = 'confirmed', payment_status = 'paid', stripe_charge_id = ?, payment_method = ?, payment_date = ?, updated_at = ? WHERE id = ?");
            $upd->bind_param('ssssi', $payment_id, $payment_method, $current_datetime, $current_datetime, $new_booking_id);
            $upd->execute();
            $upd->close();
            
            // Rimuovi da failed_experience_bookings
            $del = $conn->prepare("DELETE FROM failed_experience_bookings WHERE booking_number = ?");
            $del->bind_param('s', $booking_number);
            $del->execute();
            $del->close();
            
            $booking['id'] = $new_booking_id;
        } else {
            // Aggiorna la prenotazione esistente
            $upd = $conn->prepare("UPDATE experience_bookings SET status = 'confirmed', payment_status = 'paid', stripe_charge_id = ?, payment_method = ?, payment_date = ?, updated_at = ? WHERE booking_number = ?");
            $upd->bind_param('sssss', $payment_id, $payment_method, $current_datetime, $current_datetime, $booking_number);
            $upd->execute();
            $upd->close();
        }

        // GESTIONE GIFT CARD - Solo se il pagamento è confermato
        // IMPORTANTE: Gestiamo la gift card qui come fallback se il webhook non funziona
        if (!empty($booking['gift_card_code']) && $booking['gift_card_used_amount'] > 0) {
            error_log("PAYMENT-SUCCESS: Gestione gift card per booking $booking_number");
            error_log("Gift card code: " . $booking['gift_card_code']);
            error_log("Gift card used amount: €" . $booking['gift_card_used_amount']);
            error_log("Booking ID: " . $booking['id']);
            
            // Verifica se esiste già un record di utilizzo
            $check_usage = $conn->prepare("SELECT id FROM gift_card_usage WHERE booking_id = ? LIMIT 1");
            $check_usage->bind_param('i', $booking['id']);
            $check_usage->execute();
            $usage_result = $check_usage->get_result();
            $check_usage->close();
            
            if ($usage_result && $usage_result->num_rows > 0) {
                error_log("PAYMENT-SUCCESS: Gift card già utilizzata per booking $booking_number (probabilmente gestita dal webhook)");
            } else {
                error_log("PAYMENT-SUCCESS: Record di utilizzo NON trovato, creo il record");
                
                // Recupera la gift card
                $gc_sel = $conn->prepare("SELECT * FROM gift_cards WHERE code = ? AND status = 'active' LIMIT 1");
                $gc_sel->bind_param('s', $booking['gift_card_code']);
                $gc_sel->execute();
                $gc_res = $gc_sel->get_result();
                
                if ($gc_res && $gc_res->num_rows > 0) {
                    $gift_card = $gc_res->fetch_assoc();
                    $gift_card_used_amount = (float)$booking['gift_card_used_amount'];
                    
                    error_log("PAYMENT-SUCCESS: Gift card trovata: ID=" . $gift_card['id'] . ", Remaining balance: €" . $gift_card['remaining_balance']);
                    
                    // Usa transazione con lock
                    $conn->begin_transaction();
                    
                    try {
                        // Lock sulla gift card
                        $lock_gc = $conn->prepare("SELECT remaining_balance FROM gift_cards WHERE id = ? FOR UPDATE");
                        $lock_gc->bind_param('i', $gift_card['id']);
                        $lock_gc->execute();
                        $lock_res = $lock_gc->get_result();
                        $gc_locked_data = $lock_res->fetch_assoc();
                        $lock_gc->close();
                        
                        // Verifica di nuovo se esiste già un record (con lock)
                        $check_usage_locked = $conn->prepare("SELECT id FROM gift_card_usage WHERE booking_id = ? LIMIT 1");
                        $check_usage_locked->bind_param('i', $booking['id']);
                        $check_usage_locked->execute();
                        $usage_locked_result = $check_usage_locked->get_result();
                        $check_usage_locked->close();
                        
                        if ($usage_locked_result && $usage_locked_result->num_rows > 0) {
                            $conn->rollback();
                            error_log("PAYMENT-SUCCESS: Gift card già utilizzata (verifica con lock)");
                        } else {
                            // Calcola importo da utilizzare
                            $actual_amount_to_use = min($gift_card_used_amount, $gc_locked_data['remaining_balance'] ?? 0);
                            
                            if ($actual_amount_to_use > 0) {
                                error_log("PAYMENT-SUCCESS: Inserisco record in gift_card_usage: amount_used=€$actual_amount_to_use");
                                
                                // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
                                $usage_ins = $conn->prepare("INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) VALUES (?, ?, ?, 'booking', ?, NOW())");
                                $usage_desc = "Utilizzo per prenotazione #$booking_number";
                                $usage_ins->bind_param('iids', $gift_card['id'], $booking['id'], $actual_amount_to_use, $usage_desc);
                                
                                if ($usage_ins->execute()) {
                                    $usage_id = $conn->insert_id;
                                    $conn->commit();
                                    error_log("PAYMENT-SUCCESS: ✅ Gift card utilizzata con successo! Record ID: $usage_id, Amount: €$actual_amount_to_use");
                                    
                                    // Verifica che il trigger abbia funzionato
                                    $gc_after = $conn->prepare("SELECT remaining_balance, used_amount FROM gift_cards WHERE id = ?");
                                    $gc_after->bind_param('i', $gift_card['id']);
                                    $gc_after->execute();
                                    $gc_after_res = $gc_after->get_result();
                                    $gc_after_data = $gc_after_res->fetch_assoc();
                                    $gc_after->close();
                                    
                                    error_log("PAYMENT-SUCCESS: Gift card dopo utilizzo - Remaining: €" . ($gc_after_data['remaining_balance'] ?? 0) . ", Used: €" . ($gc_after_data['used_amount'] ?? 0));
                                } else {
                                    $conn->rollback();
                                    error_log("PAYMENT-SUCCESS: ❌ ERRORE durante INSERT in gift_card_usage: " . $conn->error);
                                }
                                $usage_ins->close();
                            } else {
                                $conn->rollback();
                                error_log("PAYMENT-SUCCESS: ❌ Credito insufficiente: remaining=" . ($gc_locked_data['remaining_balance'] ?? 0) . ", richiesto=$gift_card_used_amount");
                            }
                        }
                    } catch (\Throwable $e) {
                        $conn->rollback();
                        error_log("PAYMENT-SUCCESS: ❌ ERRORE transazione gift card: " . $e->getMessage());
                    }
                } else {
                    error_log("PAYMENT-SUCCESS: ❌ Gift card non trovata o non attiva: " . $booking['gift_card_code']);
                }
                $gc_sel->close();
            }
        }

        // Login automatico se l'utente non è già loggato e la prenotazione ha un user_id
        if (!empty($booking['user_id'])) {
            // Inizializza la sessione se non è già inizializzata
            if (session_status() == PHP_SESSION_NONE) {
                if (defined('SESSION_NAME')) {
                    session_name(SESSION_NAME);
                }
                session_start();
            }
            
            // Verifica se l'utente è già loggato usando la funzione is_logged_in
            if (!is_logged_in() || (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $booking['user_id'])) {
                // Recupera i dati dell'utente
                $user_sql = "SELECT id, email, first_name, last_name, role FROM users WHERE id = " . (int)$booking['user_id'];
                $user = db_fetch_assoc($user_sql);
                
                if ($user) {
                    // Login automatico
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
                    $_SESSION['user_role'] = $user['role'] ?? 'customer';
                    $_SESSION['logged_in'] = true;
                    $_SESSION['login_time'] = time();
                    
                    // Aggiorna l'ultimo accesso
                    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', 'i', [(int)$user['id']]);
                }
            }
        }
        
        // Invia notifica admin per nuova prenotazione
        try {
            $emailManager = new EmailManager();
            
            // Recupera dettagli evento
            $event_query = "SELECT title FROM events WHERE id = " . (int)$booking['event_id'];
            $event = db_fetch_assoc($event_query);
            $event_title = $event['title'] ?? 'N/D';
            
            $notificationContent = "
                <p>Una nuova <strong>prenotazione</strong> è stata confermata e pagata.</p>
                <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d; width:40%;'>Numero prenotazione:</td>
                        <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($booking_number) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Esperienza:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($event_title) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Cliente:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($booking['guest_name'] . ' ' . $booking['guest_surname']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                        <td style='padding:8px 0;'>" . htmlspecialchars($booking['guest_email']) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Data esperienza:</td>
                        <td style='padding:8px 0;'>" . date('d/m/Y', strtotime($booking['booking_date'])) . " ore " . substr($booking['booking_time'], 0, 5) . "</td>
                    </tr>
                    <tr style='border-bottom:1px solid #dee2e6;'>
                        <td style='padding:8px 0; color:#6c757d;'>Ospiti:</td>
                        <td style='padding:8px 0;'>" . (int)$booking['guests_count'] . "</td>
                    </tr>
                    <tr>
                        <td style='padding:8px 0; color:#6c757d;'>Importo totale:</td>
                        <td style='padding:8px 0; font-weight:700; color:#27ae60;'>€ " . number_format($booking['total_amount'], 2, ',', '.') . "</td>
                    </tr>
                </table>
            ";
            
            $notificationText = "Nuova prenotazione confermata\n\n" .
                "Numero prenotazione: " . $booking_number . "\n" .
                "Esperienza: " . $event_title . "\n" .
                "Cliente: " . $booking['guest_name'] . ' ' . $booking['guest_surname'] . "\n" .
                "Email: " . $booking['guest_email'] . "\n" .
                "Data: " . date('d/m/Y', strtotime($booking['booking_date'])) . " ore " . substr($booking['booking_time'], 0, 5) . "\n" .
                "Ospiti: " . $booking['guests_count'] . "\n" .
                "Totale: €" . number_format($booking['total_amount'], 2, ',', '.');
            
            $emailManager->sendAdminNotificationEmail(
                'Nuova Prenotazione Esperienza #' . $booking_number,
                $notificationContent,
                $notificationText
            );
        } catch (Exception $e) {
            error_log("Errore invio notifica admin per prenotazione: " . $e->getMessage());
            // Non bloccare il flusso se la notifica fallisce
        }
        
        // Redirect alla pagina conferma già presente nel sito passando l'ID prenotazione
        header('Location: ' . rtrim(SITE_URL, '/') . '/public/conferma-prenotazione.php?booking_id=' . urlencode($booking['id']) . '&paid=1');
        exit;
    } else {
        // Pagamento NON completato - NON utilizziamo la gift card
        error_log("PAYMENT-SUCCESS: Pagamento NON completato per booking $booking_number - Stato: " . $checkout_session->payment_status);
        error_log("PAYMENT-SUCCESS: Gift card NON utilizzata (pagamento fallito)");
        echo 'Pagamento non completato. Stato: ' . htmlspecialchars($checkout_session->payment_status);
    }
} catch (\Throwable $e) {
    error_log("PAYMENT-SUCCESS: ❌ ERRORE durante verifica pagamento: " . $e->getMessage());
    http_response_code(500);
    echo 'Errore durante la verifica del pagamento: ' . htmlspecialchars($e->getMessage());
}



