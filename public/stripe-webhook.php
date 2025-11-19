<?php
/**
 * Stripe Webhook handler
 * Configure endpoint in Stripe dashboard with STRIPE_WEBHOOK_SECRET
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';

$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    if (!STRIPE_WEBHOOK_SECRET) {
        throw new Exception('Webhook secret non configurato');
    }

    $event = \Stripe\Webhook::constructEvent($payload, $sig_header, STRIPE_WEBHOOK_SECRET);
} catch (\UnexpectedValueException $e) {
    http_response_code(400);
    echo 'Invalid payload';
    exit;
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    echo 'Invalid signature';
    exit;
} catch (\Throwable $e) {
    http_response_code(500);
    echo 'Error: ' . $e->getMessage();
    exit;
}

$conn = db_connect();

switch ($event->type) {
    case 'checkout.session.completed': {
        /** @var \Stripe\Checkout\Session $session */
        $session = $event->data->object;
        $booking_number = $session->metadata->booking_number ?? null;
        $order_id = $session->metadata->order_id ?? null;
        $gift_type = $session->metadata->gift_type ?? null;
        
        // Gestione regali Magnum
        if ($gift_type === 'magnum' && $order_id) {
            try {
                $pi = \Stripe\PaymentIntent::retrieve($session->payment_intent);
                if ($pi->status === 'succeeded') {
                    // Aggiorna ordine come pagato con tutti i dati Stripe
                    $stmt = $conn->prepare("
                        UPDATE magnum_gift_orders SET 
                            payment_status = 'paid', 
                            status = 'processing',
                            stripe_charge_id = ?,
                            stripe_session_id = ?,
                            payment_intent_id = ?,
                            payment_method = ?,
                            payment_date = NOW(),
                            final_amount = ?,
                            webhook_processed = 1,
                            updated_at = NOW() 
                        WHERE id = ?
                    ");
                    
                    $payment_method = $session->payment_method_types[0] ?? 'card';
                    $stmt->bind_param('ssssdi', 
                        $pi->charges->data[0]->id ?? null,
                        $session->id,
                        $pi->id,
                        $payment_method,
                        $pi->amount_received / 100, // Converti da centesimi
                        $order_id
                    );
                    $stmt->execute();
                    
                    error_log("Ordine Magnum pagato: ID $order_id, Session: " . $session->id . ", Amount: €" . ($pi->amount_received / 100));
                } else {
                    error_log("Pagamento Magnum fallito: ID $order_id, Status: " . $pi->status);
                }
            } catch (Exception $e) {
                error_log("Errore webhook Magnum: " . $e->getMessage());
            }
        }
        // Gestione prenotazioni esperienze
        elseif ($booking_number) {
            // Pagamento completato: per pagamenti diretti set paid; per preauth PaymentIntent richiede capture
            try {
                $pi = \Stripe\PaymentIntent::retrieve($session->payment_intent);
                if ($pi->status === 'succeeded') {
                    $payment_status = 'paid';
                    $status = 'confirmed';
                } elseif ($pi->status === 'requires_capture') {
                    $payment_status = 'unpaid'; // autorizzato ma non catturato
                    $status = 'pending';
                } else {
                    $payment_status = 'unpaid';
                    $status = 'pending';
                }

                $payment_method = $session->payment_method_types[0] ?? null;
                $payment_id = $pi->id ?? null;

                // Sposta record dalla tabella provvisoria a quella definitiva
                $conn->query("CREATE TABLE IF NOT EXISTS failed_experience_bookings LIKE experience_bookings");
                $sel = $conn->prepare("SELECT * FROM failed_experience_bookings WHERE booking_number = ? LIMIT 1");
                $sel->bind_param('s', $booking_number);
                $sel->execute();
                $res = $sel->get_result();
                if ($res && $res->num_rows > 0) {
                    $row = $res->fetch_assoc();
                    // Inserisci nella definitiva copiando tutti i campi principali (escludi ID e colonne vecchie)
                    $fields = array_keys($row);
                    $fields = array_filter($fields, function($f) { 
                        // Escludi ID e colonne vecchie che non esistono più
                        return $f !== 'id' && $f !== 'teens_11_16' && $f !== 'children_0_11'; 
                    });
                    $fieldsList = '`' . implode('`,`', $fields) . '`';
                    $values = [];
                    foreach ($fields as $f) { $values[] = "'" . $conn->real_escape_string((string)$row[$f]) . "'"; }
                    $valuesList = implode(',', $values);
                    $conn->query("INSERT INTO experience_bookings ($fieldsList) VALUES ($valuesList)");
                    $newId = $conn->insert_id;
                    // Aggiorna stato/pagamento sul nuovo record
                    $upd = $conn->prepare("UPDATE experience_bookings SET status = ?, payment_status = ?, stripe_charge_id = ?, payment_method = ?, stripe_session_id = ?, payment_date = NOW(), updated_at = NOW() WHERE id = ?");
                    $upd->bind_param('sssssi', $status, $payment_status, $payment_id, $payment_method, $session->id, $newId);
                    $upd->execute();
                    $upd->close();
                    
                    // IMPORTANTE: Aggiorna il booking_id nel record di utilizzo gift card se esiste
                    // (perché il booking_id cambia quando la prenotazione viene spostata)
                    $old_booking_id = $row['id'];
                    if ($old_booking_id != $newId) {
                        $update_usage = $conn->prepare("UPDATE gift_card_usage SET booking_id = ? WHERE booking_id = ?");
                        $update_usage->bind_param('ii', $newId, $old_booking_id);
                        $update_usage->execute();
                        if ($update_usage->affected_rows > 0) {
                            error_log("Aggiornato booking_id nel record di utilizzo gift card: $old_booking_id -> $newId per booking $booking_number");
                        }
                        $update_usage->close();
                    }
                    
                    // IMPORTANTE: NON gestiamo la gift card qui in checkout.session.completed
                    // La gift card viene gestita SOLO in payment_intent.succeeded per evitare doppio utilizzo
                    // Stripe invia entrambi gli eventi per la stessa prenotazione, quindi gestiamo la gift card solo in uno
                    
                    // Rimuovi dalla provvisoria
                    $del = $conn->prepare("DELETE FROM failed_experience_bookings WHERE booking_number = ?");
                    $del->bind_param('s', $booking_number);
                    $del->execute();
                    $del->close();
                } else {
                    // Se già definitivo, aggiorna
                    $upd = $conn->prepare("UPDATE experience_bookings SET status = ?, payment_status = ?, stripe_charge_id = ?, payment_method = ?, stripe_session_id = ?, updated_at = NOW() WHERE booking_number = ?");
                    $upd->bind_param('ssssss', $status, $payment_status, $payment_id, $payment_method, $session->id, $booking_number);
                    $upd->execute();
                    $upd->close();
                }
            } catch (\Throwable $e) {
                // log silent
            }
        }
        break;
    }

    case 'payment_intent.succeeded': {
        $pi = $event->data->object;
        $booking_number = $pi->metadata->booking_number ?? null;
        if ($booking_number) {
            // Se è ancora in failed_experience_bookings spostalo e poi aggiorna
            $conn->query("CREATE TABLE IF NOT EXISTS failed_experience_bookings LIKE experience_bookings");
            $sel = $conn->prepare("SELECT * FROM failed_experience_bookings WHERE booking_number = ? LIMIT 1");
            $sel->bind_param('s', $booking_number);
            $sel->execute();
            $res = $sel->get_result();
            if ($res && $res->num_rows > 0) {
                $row = $res->fetch_assoc();
                // Escludi l'ID e le colonne vecchie per evitare duplicati e errori SQL
                $fields = array_keys($row);
                $fields = array_filter($fields, function($f) { 
                    // Escludi ID e colonne vecchie che non esistono più
                    return $f !== 'id' && $f !== 'teens_11_16' && $f !== 'children_0_11'; 
                });
                $fieldsList = '`' . implode('`,`', $fields) . '`';
                $values = [];
                foreach ($fields as $f) { $values[] = "'" . $conn->real_escape_string((string)$row[$f]) . "'"; }
                $valuesList = implode(',', $values);
                $conn->query("INSERT INTO experience_bookings ($fieldsList) VALUES ($valuesList)");
                $newId = $conn->insert_id;
                $upd = $conn->prepare("UPDATE experience_bookings SET payment_status = 'paid', status = 'confirmed', stripe_charge_id = ?, payment_date = NOW(), updated_at = NOW() WHERE id = ?");
                $upd->bind_param('si', $pi->id, $newId);
                $upd->execute();
                $upd->close();
                
                // IMPORTANTE: Aggiorna il booking_id nel record di utilizzo gift card se esiste
                // (perché il booking_id cambia quando la prenotazione viene spostata)
                $old_booking_id = $row['id'];
                if ($old_booking_id != $newId) {
                    $update_usage = $conn->prepare("UPDATE gift_card_usage SET booking_id = ? WHERE booking_id = ?");
                    $update_usage->bind_param('ii', $newId, $old_booking_id);
                    $update_usage->execute();
                    if ($update_usage->affected_rows > 0) {
                        error_log("Aggiornato booking_id nel record di utilizzo gift card: $old_booking_id -> $newId per booking $booking_number");
                    }
                    $update_usage->close();
                }
                
                // Gestisci utilizzo gift card se presente (SOLO quando il pagamento è confermato)
                // IMPORTANTE: Quando final_amount > 0, il record in gift_card_usage NON viene creato in create-booking.php
                // perché la prenotazione è ancora in failed_experience_bookings e la foreign key fallirebbe
                // Quindi il webhook DEVE creare il record quando la prenotazione viene spostata in experience_bookings
                if (!empty($row['gift_card_code']) && $row['gift_card_used_amount'] > 0) {
                    error_log("=== WEBHOOK: Gestione gift card per booking $booking_number ===");
                    error_log("Gift card code: " . $row['gift_card_code']);
                    error_log("Gift card used amount: €" . $row['gift_card_used_amount']);
                    error_log("Old booking_id (failed_experience_bookings): " . $row['id']);
                    error_log("New booking_id (experience_bookings): $newId");
                    
                    try {
                        // IMPORTANTE: Verifica PRIMA se esiste già un record di utilizzo per questa prenotazione
                        // usando il booking_id della prenotazione provvisoria (prima che venga spostata)
                        $old_booking_id = $row['id'];
                        $check_usage_old_id = $conn->prepare("SELECT id FROM gift_card_usage WHERE booking_id = ? LIMIT 1");
                        $check_usage_old_id->bind_param('i', $old_booking_id);
                        $check_usage_old_id->execute();
                        $usage_result_old_id = $check_usage_old_id->get_result();
                        $check_usage_old_id->close();
                        
                        // Verifica anche con il nuovo booking_id (dopo lo spostamento)
                        $check_usage_new_id = $conn->prepare("SELECT id FROM gift_card_usage WHERE booking_id = ? LIMIT 1");
                        $check_usage_new_id->bind_param('i', $newId);
                        $check_usage_new_id->execute();
                        $usage_result_new_id = $check_usage_new_id->get_result();
                        $check_usage_new_id->close();
                        
                        // Verifica anche con booking_number (per sicurezza)
                        $check_usage_by_number = $conn->prepare("
                            SELECT gcu.id 
                            FROM gift_card_usage gcu
                            INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                            WHERE eb.booking_number = ?
                            LIMIT 1
                        ");
                        $check_usage_by_number->bind_param('s', $booking_number);
                        $check_usage_by_number->execute();
                        $usage_result_by_number = $check_usage_by_number->get_result();
                        $check_usage_by_number->close();
                        
                        $has_old_usage = ($usage_result_old_id && $usage_result_old_id->num_rows > 0);
                        $has_new_usage = ($usage_result_new_id && $usage_result_new_id->num_rows > 0);
                        $has_number_usage = ($usage_result_by_number && $usage_result_by_number->num_rows > 0);
                        
                        error_log("Verifica record utilizzo esistente:");
                        error_log("- booking_id vecchio ($old_booking_id): " . ($has_old_usage ? "TROVATO" : "NON TROVATO"));
                        error_log("- booking_id nuovo ($newId): " . ($has_new_usage ? "TROVATO" : "NON TROVATO"));
                        error_log("- booking_number ($booking_number): " . ($has_number_usage ? "TROVATO" : "NON TROVATO"));
                        
                        // Se esiste già un record di utilizzo, la gift card è già stata utilizzata
                        // (questo succede solo quando final_amount == 0, perché in quel caso il record viene creato in create-booking.php)
                        if ($has_old_usage || $has_new_usage || $has_number_usage) {
                            error_log("⚠️ Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo");
                            error_log("Il record in gift_card_usage esiste già (probabilmente creato in create-booking.php quando final_amount == 0)");
                        } else {
                            // IMPORTANTE: La gift card NON è stata utilizzata in create-booking.php
                            // Questo è normale quando final_amount > 0, perché il record non può essere creato
                            // finché la prenotazione non è in experience_bookings
                            // Il webhook DEVE creare il record ora
                            error_log("✅ Record di utilizzo NON trovato - Il webhook deve crearlo");
                            error_log("Questo è normale quando final_amount > 0");
                            
                            // Recupera la gift card
                            $gc_sel = $conn->prepare("SELECT * FROM gift_cards WHERE code = ? AND status = 'active' LIMIT 1");
                            $gc_sel->bind_param('s', $row['gift_card_code']);
                            $gc_sel->execute();
                            $gc_res = $gc_sel->get_result();
                            
                            if ($gc_res && $gc_res->num_rows > 0) {
                                $gift_card = $gc_res->fetch_assoc();
                                $gift_card_used_amount = (float)$row['gift_card_used_amount'];
                                
                                error_log("Gift card trovata: ID=" . $gift_card['id'] . ", Code=" . $gift_card['code']);
                                error_log("Gift card remaining_balance prima: €" . $gift_card['remaining_balance']);
                                error_log("Importo da utilizzare: €$gift_card_used_amount");
                                
                                // IMPORTANTE: Usa transazione con lock per evitare race conditions
                                // Questo garantisce che solo un processo possa aggiornare la gift card
                                $conn->begin_transaction();
                                error_log("Transazione iniziata");
                                
                                try {
                                        // Lock esplicito sulla gift card per evitare race conditions
                                        $lock_gc = $conn->prepare("SELECT * FROM gift_cards WHERE id = ? FOR UPDATE");
                                        $lock_gc->bind_param('i', $gift_card['id']);
                                        $lock_gc->execute();
                                        $lock_gc->get_result();
                                        $lock_gc->close();
                                        error_log("Lock sulla gift card acquisito");
                                        
                                        // Verifica di nuovo se esiste già un record di utilizzo (con lock)
                                        $check_usage_locked = $conn->prepare("
                                            SELECT gcu.id 
                                            FROM gift_card_usage gcu
                                            INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                                            WHERE eb.booking_number = ?
                                            LIMIT 1
                                        ");
                                        $check_usage_locked->bind_param('s', $booking_number);
                                        $check_usage_locked->execute();
                                        $usage_locked_result = $check_usage_locked->get_result();
                                        $check_usage_locked->close();
                                        
                                        if ($usage_locked_result && $usage_locked_result->num_rows > 0) {
                                            // La gift card è già stata utilizzata
                                            $conn->rollback();
                                            error_log("❌ Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (con lock)");
                                        } else {
                                            // Verifica anche con booking_id
                                            $check_usage_id_locked = $conn->prepare("SELECT id FROM gift_card_usage WHERE gift_card_id = ? AND booking_id = ? LIMIT 1");
                                            $check_usage_id_locked->bind_param('ii', $gift_card['id'], $newId);
                                            $check_usage_id_locked->execute();
                                            $usage_id_locked_result = $check_usage_id_locked->get_result();
                                            $check_usage_id_locked->close();
                                            
                                            if ($usage_id_locked_result && $usage_id_locked_result->num_rows > 0) {
                                                // La gift card è già stata utilizzata
                                                $conn->rollback();
                                                error_log("❌ Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (verifica booking_id con lock)");
                                            } else {
                                                error_log("✅ Verifica doppio utilizzo completata - Nessun record trovato, procedo con l'inserimento");
                                                
                                                // Recupera la gift card con lock per verificare il credito
                                                $gc_locked = $conn->prepare("SELECT remaining_balance FROM gift_cards WHERE id = ? FOR UPDATE");
                                                $gc_locked->bind_param('i', $gift_card['id']);
                                                $gc_locked->execute();
                                                $gc_locked_res = $gc_locked->get_result();
                                                $gc_locked_data = $gc_locked_res->fetch_assoc();
                                                $gc_locked->close();
                                                
                                                error_log("Gift card locked remaining_balance: €" . ($gc_locked_data['remaining_balance'] ?? 0));
                                                
                                                // IMPORTANTE: Per utilizzi parziali, utilizziamo il minimo tra l'importo richiesto e il credito residuo disponibile
                                                $actual_amount_to_use = min($gift_card_used_amount, $gc_locked_data['remaining_balance'] ?? 0);
                                                
                                                error_log("Actual amount to use calcolato: €$actual_amount_to_use");
                                                
                                                if ($gc_locked_data && $actual_amount_to_use > 0) {
                                                    // IMPORTANTE: Il trigger update_gift_card_balance_after_usage aggiorna automaticamente
                                                    // remaining_balance, used_amount, usage_count, last_used_date quando inseriamo in gift_card_usage
                                                    // Quindi NON facciamo UPDATE manuale, solo INSERT
                                                    
                                                    error_log("Preparo INSERT in gift_card_usage:");
                                                    error_log("- gift_card_id: " . $gift_card['id']);
                                                    error_log("- booking_id: $newId");
                                                    error_log("- amount_used: €$actual_amount_to_use");
                                                    
                                                    // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
                                                    $usage_ins = $conn->prepare("INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) VALUES (?, ?, ?, 'booking', ?, NOW())");
                                                    $usage_desc = "Utilizzo per prenotazione #$booking_number";
                                                    $usage_ins->bind_param('iids', $gift_card['id'], $newId, $actual_amount_to_use, $usage_desc);
                                                    
                                                    if ($usage_ins->execute()) {
                                                        $usage_id = $conn->insert_id;
                                                        error_log("✅ INSERT in gift_card_usage eseguito con successo! ID record: $usage_id");
                                                    $usage_ins->close();
                                                    
                                                    // Commit transazione
                                                    $conn->commit();
                                                        error_log("✅ Transazione committata");
                                                    
                                                    // Recupera il nuovo credito residuo
                                                        $gc_sel_after = $conn->prepare("SELECT remaining_balance, used_amount, usage_count FROM gift_cards WHERE id = ?");
                                                    $gc_sel_after->bind_param('i', $gift_card['id']);
                                                    $gc_sel_after->execute();
                                                    $gc_res_after = $gc_sel_after->get_result();
                                                    $gc_data_after = $gc_res_after->fetch_assoc();
                                                    $gc_sel_after->close();
                                                    
                                                    $new_remaining_balance = $gc_data_after['remaining_balance'] ?? 0;
                                                        $new_used_amount = $gc_data_after['used_amount'] ?? 0;
                                                        $new_usage_count = $gc_data_after['usage_count'] ?? 0;
                                                        
                                                        error_log("✅ Gift card utilizzata con successo per booking $booking_number:");
                                                        error_log("- Importo utilizzato: €$actual_amount_to_use (richiesto: €$gift_card_used_amount)");
                                                        error_log("- Remaining balance dopo: €$new_remaining_balance (prima: €" . ($gc_locked_data['remaining_balance'] ?? 0) . ")");
                                                        error_log("- Used amount dopo: €$new_used_amount");
                                                        error_log("- Usage count dopo: $new_usage_count");
                                                    
                                                    // Se l'importo utilizzato è diverso da quello richiesto, logga un avviso
                                                    if ($actual_amount_to_use != $gift_card_used_amount) {
                                                        error_log("⚠️ Utilizzo parziale gift card per booking $booking_number: utilizzati €$actual_amount_to_use invece di €$gift_card_used_amount (credito residuo insufficiente)");
                                                    }
                                                    
                                                    if ($new_remaining_balance > 0) {
                                                            error_log("✅ Credito residuo rimasto sulla gift card originale: €$new_remaining_balance");
                                                            error_log("✅ La gift card " . $gift_card['code'] . " è ancora utilizzabile con credito residuo di €$new_remaining_balance");
                                                        } else {
                                                            error_log("✅ Gift card completamente utilizzata (remaining_balance = 0)");
                                                        }
                                                    } else {
                                                        $error = $conn->error;
                                                        $conn->rollback();
                                                        error_log("❌ ERRORE durante INSERT in gift_card_usage: $error");
                                                        error_log("❌ SQL Error: " . $conn->errno . " - " . $conn->error);
                                                    }
                                                } else {
                                                    // Credito insufficiente o già utilizzato
                                                    $conn->rollback();
                                                    error_log("❌ Gift card non aggiornata per booking $booking_number - Credito insufficiente o già utilizzato");
                                                    error_log("❌ remaining_balance: €" . ($gc_locked_data['remaining_balance'] ?? 0) . ", richiesto: €$gift_card_used_amount, actual_amount_to_use: €$actual_amount_to_use");
                                                }
                                            }
                                        }
                                } catch (\Throwable $e) {
                                    $conn->rollback();
                                    error_log("❌ ERRORE transazione gift card per booking $booking_number: " . $e->getMessage());
                                    error_log("❌ Stack trace: " . $e->getTraceAsString());
                                }
                            } else {
                                error_log("❌ Gift card non trovata o non attiva: " . $row['gift_card_code']);
                            }
                            $gc_sel->close();
                        }
                    } catch (\Throwable $e) {
                        error_log("Errore gestione gift card per booking $booking_number: " . $e->getMessage());
                    }
                }
                
                $del = $conn->prepare("DELETE FROM failed_experience_bookings WHERE booking_number = ?");
                $del->bind_param('s', $booking_number);
                $del->execute();
                $del->close();
            } else {
                // La prenotazione è già in experience_bookings (probabilmente final_amount == 0)
                // IMPORTANTE: Verifica PRIMA se esiste già un record di utilizzo per questa prenotazione
                // usando il booking_number invece del booking_id (più affidabile)
                $check_usage_by_number = $conn->prepare("
                    SELECT gcu.id 
                    FROM gift_card_usage gcu
                    INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                    WHERE eb.booking_number = ?
                    LIMIT 1
                ");
                $check_usage_by_number->bind_param('s', $booking_number);
                $check_usage_by_number->execute();
                $usage_check_result = $check_usage_by_number->get_result();
                $check_usage_by_number->close();
                
                if ($usage_check_result && $usage_check_result->num_rows > 0) {
                    // La gift card è già stata utilizzata per questa prenotazione
                    error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (prenotazione già in experience_bookings)");
                } else {
                    // Aggiorna la prenotazione
                    $upd = $conn->prepare("UPDATE experience_bookings SET payment_status = 'paid', status = 'confirmed', stripe_charge_id = ?, payment_date = NOW(), updated_at = NOW() WHERE booking_number = ?");
                    $upd->bind_param('ss', $pi->id, $booking_number);
                    $upd->execute();
                    $upd->close();
                    
                    // Gestisci utilizzo gift card se presente (solo se non è già stata utilizzata)
                    $booking = db_fetch_assoc("SELECT * FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "'");
                    if ($booking && !empty($booking['gift_card_code']) && $booking['gift_card_used_amount'] > 0) {
                        // Usa UPDATE atomico con condizione NOT EXISTS per evitare doppio utilizzo
                        $gc_sel = $conn->prepare("SELECT * FROM gift_cards WHERE code = ? AND status = 'active' LIMIT 1");
                        $gc_sel->bind_param('s', $booking['gift_card_code']);
                        $gc_sel->execute();
                        $gc_res = $gc_sel->get_result();
                        
                        if ($gc_res && $gc_res->num_rows > 0) {
                            $gift_card = $gc_res->fetch_assoc();
                            $gift_card_used_amount = (float)$booking['gift_card_used_amount'];
                            
                            // IMPORTANTE: Usa transazione con lock per evitare race conditions
                            $conn->begin_transaction();
                            
                            try {
                                // Lock esplicito sulla gift card per evitare race conditions
                                $lock_gc = $conn->prepare("SELECT * FROM gift_cards WHERE id = ? FOR UPDATE");
                                $lock_gc->bind_param('i', $gift_card['id']);
                                $lock_gc->execute();
                                $lock_gc->get_result();
                                $lock_gc->close();
                                
                                // Verifica di nuovo se esiste già un record di utilizzo (con lock)
                                $check_usage_locked = $conn->prepare("
                                    SELECT gcu.id 
                                    FROM gift_card_usage gcu
                                    INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                                    WHERE eb.booking_number = ?
                                    LIMIT 1
                                ");
                                $check_usage_locked->bind_param('s', $booking_number);
                                $check_usage_locked->execute();
                                $usage_locked_result = $check_usage_locked->get_result();
                                $check_usage_locked->close();
                                
                                if ($usage_locked_result && $usage_locked_result->num_rows > 0) {
                                    // La gift card è già stata utilizzata
                                    $conn->rollback();
                                    error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (prenotazione già in experience_bookings con lock)");
                                } else {
                                    // Verifica anche con booking_id
                                    $check_usage_id_locked = $conn->prepare("SELECT id FROM gift_card_usage WHERE gift_card_id = ? AND booking_id = ? LIMIT 1");
                                    $check_usage_id_locked->bind_param('ii', $gift_card['id'], $booking['id']);
                                    $check_usage_id_locked->execute();
                                    $usage_id_locked_result = $check_usage_id_locked->get_result();
                                    $check_usage_id_locked->close();
                                    
                                    if ($usage_id_locked_result && $usage_id_locked_result->num_rows > 0) {
                                        // La gift card è già stata utilizzata
                                        $conn->rollback();
                                        error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (verifica booking_id con lock)");
                                    } else {
                                        // Recupera la gift card con lock per verificare il credito
                                        // IMPORTANTE: Per utilizzi parziali, verifichiamo che il credito residuo sia >= all'importo da utilizzare
                                        // Anche se l'importo da utilizzare è parziale (es. 35€ su 100€), dobbiamo verificare che ci sia credito sufficiente
                                        $gc_locked = $conn->prepare("SELECT remaining_balance FROM gift_cards WHERE id = ? FOR UPDATE");
                                        $gc_locked->bind_param('i', $gift_card['id']);
                                        $gc_locked->execute();
                                        $gc_locked_res = $gc_locked->get_result();
                                        $gc_locked_data = $gc_locked_res->fetch_assoc();
                                        $gc_locked->close();
                                        
                                        // IMPORTANTE: Per utilizzi parziali, verifichiamo che il credito residuo sia >= all'importo da utilizzare
                                        // Anche se l'importo da utilizzare è parziale (es. 35€ su 100€), dobbiamo verificare che ci sia credito sufficiente
                                        // Se il credito residuo è minore dell'importo da utilizzare, potrebbe essere che la gift card è già stata utilizzata parzialmente
                                        // In questo caso, utilizziamo comunque il credito residuo disponibile (utilizzo parziale)
                                        $actual_amount_to_use = min($gift_card_used_amount, $gc_locked_data['remaining_balance'] ?? 0);
                                        
                                        if ($gc_locked_data && $actual_amount_to_use > 0) {
                                            // IMPORTANTE: Il trigger update_gift_card_balance_after_usage aggiorna automaticamente
                                            // remaining_balance, used_amount, usage_count, last_used_date quando inseriamo in gift_card_usage
                                            // Quindi NON facciamo UPDATE manuale, solo INSERT
                                            
                                            // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
                                            // IMPORTANTE: Usa actual_amount_to_use invece di gift_card_used_amount per gestire utilizzi parziali
                                            $usage_ins = $conn->prepare("INSERT INTO gift_card_usage (gift_card_id, booking_id, amount_used, usage_type, usage_description, used_at) VALUES (?, ?, ?, 'booking', ?, NOW())");
                                            $usage_desc = "Utilizzo per prenotazione #$booking_number";
                                            $usage_ins->bind_param('iids', $gift_card['id'], $booking['id'], $actual_amount_to_use, $usage_desc);
                                            $usage_ins->execute();
                                            $usage_ins->close();
                                            
                                            // Commit transazione
                                            $conn->commit();
                                            
                                            // Recupera il nuovo credito residuo
                                            $gc_sel_after = $conn->prepare("SELECT remaining_balance FROM gift_cards WHERE id = ?");
                                            $gc_sel_after->bind_param('i', $gift_card['id']);
                                            $gc_sel_after->execute();
                                            $gc_res_after = $gc_sel_after->get_result();
                                            $gc_data_after = $gc_res_after->fetch_assoc();
                                            $gc_sel_after->close();
                                            
                                                    $new_remaining_balance = $gc_data_after['remaining_balance'] ?? 0;
                                                    
                                                    error_log("Gift card utilizzata con successo per booking $booking_number: €$actual_amount_to_use (importo richiesto: €$gift_card_used_amount)");
                                                    
                                                    // Se l'importo utilizzato è diverso da quello richiesto, logga un avviso
                                                    if ($actual_amount_to_use != $gift_card_used_amount) {
                                                        error_log("⚠️ Utilizzo parziale gift card per booking $booking_number: utilizzati €$actual_amount_to_use invece di €$gift_card_used_amount (credito residuo insufficiente)");
                                                    }
                                                    
                                                    if ($new_remaining_balance > 0) {
                                                        error_log("Credito residuo rimasto sulla gift card originale: €$new_remaining_balance");
                                                        error_log("La gift card " . $gift_card['code'] . " è ancora utilizzabile con credito residuo di €$new_remaining_balance");
                                                    }
                                                } else {
                                                    // Credito insufficiente o già utilizzato
                                                    $conn->rollback();
                                                    error_log("Gift card non aggiornata per booking $booking_number - Credito insufficiente o già utilizzato (remaining_balance: " . ($gc_locked_data['remaining_balance'] ?? 0) . ", richiesto: $gift_card_used_amount)");
                                                }
                                    }
                                }
                            } catch (\Throwable $e) {
                                $conn->rollback();
                                error_log("Errore transazione gift card per booking $booking_number: " . $e->getMessage());
                            }
                        }
                        $gc_sel->close();
                    }
                }
            }
        }
        break;
    }

    case 'payment_intent.payment_failed': {
        $pi = $event->data->object;
        $booking_number = $pi->metadata->booking_number ?? null;
        if ($booking_number) {
            // lascia la prenotazione nella tabella provvisoria; se fosse già nella definitiva, segna failed
            $upd = $conn->prepare("UPDATE experience_bookings SET payment_status = 'failed', status = 'pending', updated_at = NOW() WHERE booking_number = ?");
            $upd->bind_param('s', $booking_number);
            $upd->execute();
            $upd->close();
        }
        break;
    }

    case 'charge.refunded':
    case 'charge.refund.updated': {
        $charge = $event->data->object;
        $booking_number = $charge->metadata->booking_number ?? null;
        if ($booking_number) {
            $upd = $conn->prepare("UPDATE experience_bookings SET payment_status = 'refunded', updated_at = NOW() WHERE booking_number = ?");
            $upd->bind_param('s', $booking_number);
            $upd->execute();
            $upd->close();
        }
        break;
    }
}

http_response_code(200);
echo 'ok';


