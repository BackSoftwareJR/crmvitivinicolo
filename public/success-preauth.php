<?php
/**
 * Success page for preauthorizations (manual capture)
 * Shows a message that the amount is preauthorized and booking is pending/authorized.
 */

define('BASEPATH', dirname(__DIR__));
@ini_set('log_errors', 1);
@ini_set('error_log', BASEPATH . '/public/experience_booking.log');
require_once BASEPATH . '/stripe-config.php';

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

try {
    $checkout_session = \Stripe\Checkout\Session::retrieve($session_id);
    // Per preautorizzazioni, lo stato pagamenti su sessione puo' risultare 'paid' ma il PaymentIntent e' in requires_capture
    $payment_intent = \Stripe\PaymentIntent::retrieve($checkout_session->payment_intent);

    if ($payment_intent->status === 'requires_capture') {
        // Se la prenotazione è ancora in failed_experience_bookings, spostala in experience_bookings
        if ($is_in_failed) {
            error_log("SUCCESS-PREAUTH: Prenotazione $booking_number ancora in failed_experience_bookings, sposto in experience_bookings");
            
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
            error_log("SUCCESS-PREAUTH: Prenotazione spostata con ID: $new_booking_id");
            
            // Aggiorna con i dati della preautorizzazione
            $current_datetime = date('Y-m-d H:i:s');
            $payment_id = $payment_intent->id;
            $payment_method = isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : null;
            
            $upd = $conn->prepare("UPDATE experience_bookings SET status = 'pending', payment_status = 'unpaid', stripe_charge_id = ?, payment_method = ?, updated_at = ? WHERE id = ?");
            $upd->bind_param('sssi', $payment_id, $payment_method, $current_datetime, $new_booking_id);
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
            $current_datetime = date('Y-m-d H:i:s');
            $payment_id = $payment_intent->id;
            $payment_method = isset($checkout_session->payment_method_types[0]) ? $checkout_session->payment_method_types[0] : null;

            $upd = $conn->prepare("UPDATE experience_bookings SET status = 'pending', payment_status = 'unpaid', stripe_charge_id = ?, payment_method = ?, updated_at = ? WHERE booking_number = ?");
            $upd->bind_param('ssss', $payment_id, $payment_method, $current_datetime, $booking_number);
            $upd->execute();
            $upd->close();
        }

        // GESTIONE GIFT CARD - Anche per preautorizzazioni, utilizziamo la gift card SUBITO
        // perché lo sconto è già stato applicato e se il pagamento fallisce gestiremo il rollback
        if (!empty($booking['gift_card_code']) && $booking['gift_card_used_amount'] > 0) {
            error_log("SUCCESS-PREAUTH: Gestione gift card per booking $booking_number (preautorizzazione)");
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
                error_log("SUCCESS-PREAUTH: Gift card già utilizzata per booking $booking_number");
            } else {
                error_log("SUCCESS-PREAUTH: Record di utilizzo NON trovato, creo il record");
                
                // Recupera la gift card
                $gc_sel = $conn->prepare("SELECT * FROM gift_cards WHERE code = ? AND status = 'active' LIMIT 1");
                $gc_sel->bind_param('s', $booking['gift_card_code']);
                $gc_sel->execute();
                $gc_res = $gc_sel->get_result();
                
                if ($gc_res && $gc_res->num_rows > 0) {
                    $gift_card = $gc_res->fetch_assoc();
                    $gift_card_used_amount = (float)$booking['gift_card_used_amount'];
                    
                    error_log("SUCCESS-PREAUTH: Gift card trovata: ID=" . $gift_card['id'] . ", Remaining balance: €" . $gift_card['remaining_balance']);
                    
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
                            error_log("SUCCESS-PREAUTH: Gift card già utilizzata (verifica con lock)");
                        } else {
                            // Calcola importo da utilizzare
                            $actual_amount_to_use = min($gift_card_used_amount, $gc_locked_data['remaining_balance'] ?? 0);
                            
                            if ($actual_amount_to_use > 0) {
                                error_log("SUCCESS-PREAUTH: Inserisco record in gift_card_usage: amount_used=€$actual_amount_to_use");
                                
                                // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
                                $usage_ins = $conn->prepare("INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) VALUES (?, ?, ?, 'booking', ?, NOW())");
                                $usage_desc = "Utilizzo per prenotazione #$booking_number (preautorizzazione)";
                                $usage_ins->bind_param('iids', $gift_card['id'], $booking['id'], $actual_amount_to_use, $usage_desc);
                                
                                if ($usage_ins->execute()) {
                                    $usage_id = $conn->insert_id;
                                    $conn->commit();
                                    error_log("SUCCESS-PREAUTH: ✅ Gift card utilizzata con successo! Record ID: $usage_id, Amount: €$actual_amount_to_use");
                                    
                                    // Verifica che il trigger abbia funzionato
                                    $gc_after = $conn->prepare("SELECT remaining_balance, used_amount FROM gift_cards WHERE id = ?");
                                    $gc_after->bind_param('i', $gift_card['id']);
                                    $gc_after->execute();
                                    $gc_after_res = $gc_after->get_result();
                                    $gc_after_data = $gc_after_res->fetch_assoc();
                                    $gc_after->close();
                                    
                                    error_log("SUCCESS-PREAUTH: Gift card dopo utilizzo - Remaining: €" . ($gc_after_data['remaining_balance'] ?? 0) . ", Used: €" . ($gc_after_data['used_amount'] ?? 0));
                                } else {
                                    $conn->rollback();
                                    error_log("SUCCESS-PREAUTH: ❌ ERRORE durante INSERT in gift_card_usage: " . $conn->error);
                                }
                                $usage_ins->close();
                            } else {
                                $conn->rollback();
                                error_log("SUCCESS-PREAUTH: ❌ Credito insufficiente: remaining=" . ($gc_locked_data['remaining_balance'] ?? 0) . ", richiesto=$gift_card_used_amount");
                            }
                        }
                    } catch (\Throwable $e) {
                        $conn->rollback();
                        error_log("SUCCESS-PREAUTH: ❌ ERRORE transazione gift card: " . $e->getMessage());
                    }
                } else {
                    error_log("SUCCESS-PREAUTH: ❌ Gift card non trovata o non attiva: " . $booking['gift_card_code']);
                }
                $gc_sel->close();
            }
        }
    }
} catch (\Throwable $e) {
    error_log('SUCCESS-PREAUTH: ❌ ERRORE: ' . $e->getMessage());
    if (isset($_GET['debug'])) {
        http_response_code(500);
        echo 'DEBUG: ' . htmlspecialchars($e->getMessage());
        exit;
    }
}

// Redirect unificato alla pagina di conferma standard
header('Location: ' . rtrim(SITE_URL, '/') . '/public/conferma-prenotazione.php?booking_id=' . urlencode($booking['id']) . '&preauth=1');
exit;


