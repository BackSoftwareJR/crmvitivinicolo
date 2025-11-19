<?php
/**
 * API per gestire prenotazioni con gift card che coprono tutto il costo
 * (senza passare per Stripe)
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
$gift_card_code = $input['gift_card_code'] ?? null;
$booking_data = $input['booking_data'] ?? null;

if (!$gift_card_code || !$booking_data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parametri mancanti']);
    exit;
}

try {
    // Inizia transazione
    db_query('START TRANSACTION');
    
    // 1. Verifica la gift card
    $gift_card = db_fetch_assoc("
        SELECT * FROM gift_cards 
        WHERE code = '" . db_escape($gift_card_code) . "' 
        AND status = 'active'
    ");
    
    if (!$gift_card) {
        throw new Exception('Gift card non trovata o non attiva');
    }
    
    // 2. Calcola il costo totale dell'esperienza
    $total_cost = 0;
    if (isset($booking_data['adults']) && $booking_data['adults'] > 0) {
        $total_cost += ($booking_data['adults'] * $booking_data['adult_price']);
    }
    $teens = $booking_data['teens_9_17'] ?? $booking_data['teens_11_16'] ?? 0;
    if ($teens > 0) {
        $total_cost += ($teens * $booking_data['teen_price']);
    }
    $children = $booking_data['children_5_8'] ?? $booking_data['children_0_11'] ?? 0;
    if ($children > 0) {
        $total_cost += ($children * $booking_data['child_price']);
    }
    $babies = $booking_data['babies_0_4'] ?? 0;
    if ($babies > 0) {
        $total_cost += ($babies * ($booking_data['baby_price'] ?? 0));
    }
    
    // 3. Verifica che la gift card copra tutto il costo
    if ($gift_card['remaining_balance'] < $total_cost) {
        throw new Exception('Credito gift card insufficiente per coprire il costo totale');
    }
    
    // 4. Genera numero prenotazione
    $booking_number = 'EXP-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // 5. Crea la prenotazione
    $insert_booking = "
        INSERT INTO experience_bookings (
            booking_number, event_id, guest_name, guest_surname, guest_email, guest_phone,
            adults, teens_9_17, children_5_8, babies_0_4, guests_count,
            adult_price_used, teen_price_used, child_price_used, baby_price_used,
            total_amount, final_amount, gift_card_code, gift_card_used_amount,
            status, payment_status, language, selected_language,
            special_requests, created_at, updated_at
        ) VALUES (
            '" . db_escape($booking_number) . "',
            " . (int)$booking_data['event_id'] . ",
            '" . db_escape($booking_data['guest_name']) . "',
            '" . db_escape($booking_data['guest_surname']) . "',
            '" . db_escape($booking_data['guest_email']) . "',
            '" . db_escape($booking_data['guest_phone']) . "',
            " . (int)($booking_data['adults'] ?? 0) . ",
            " . (int)$teens . ",
            " . (int)$children . ",
            " . (int)$babies . ",
            " . (int)($booking_data['guests_count']) . ",
            " . (float)($booking_data['adult_price'] ?? 0) . ",
            " . (float)($booking_data['teen_price'] ?? 0) . ",
            " . (float)($booking_data['child_price'] ?? 0) . ",
            " . (float)($booking_data['baby_price'] ?? 0) . ",
            " . (float)$total_cost . ",
            " . (float)$total_cost . ",
            '" . db_escape($gift_card_code) . "',
            " . (float)$total_cost . ",
            'confirmed',
            'paid',
            '" . db_escape($booking_data['language'] ?? 'it') . "',
            '" . db_escape($booking_data['selected_language'] ?? 'it') . "',
            '" . db_escape($booking_data['special_requests'] ?? '') . "',
            NOW(),
            NOW()
        )
    ";
    
    if (!db_query($insert_booking)) {
        throw new Exception('Errore creazione prenotazione');
    }
    
    $booking_id = db_last_insert_id();
    
    // 6. IMPORTANTE: Verifica PRIMA se esiste già un record di utilizzo per questa prenotazione
    // usando booking_number (più affidabile di booking_id)
    $check_existing_usage = db_fetch_assoc("
        SELECT gcu.id 
        FROM gift_card_usage gcu
        INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
        WHERE eb.booking_number = '" . db_escape($booking_number) . "'
        LIMIT 1
    ");
    
    if ($check_existing_usage) {
        error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (process-gift-card-booking)");
        db_query('ROLLBACK');
        throw new Exception('Gift card già utilizzata per questa prenotazione');
    }
    
    // Verifica anche con booking_id per sicurezza
    $check_existing_usage_id = db_fetch_assoc("
        SELECT id FROM gift_card_usage 
        WHERE gift_card_id = " . (int)$gift_card['id'] . " 
        AND booking_id = " . (int)$booking_id . " 
        LIMIT 1
    ");
    
    if ($check_existing_usage_id) {
        error_log("Gift card già utilizzata per booking $booking_number (verifica booking_id) - Skip doppio utilizzo");
        db_query('ROLLBACK');
        throw new Exception('Gift card già utilizzata per questa prenotazione');
    }
    
    // 7. IMPORTANTE: Usa transazione con lock per evitare race conditions
    // Questo garantisce che solo un processo possa aggiornare la gift card
    db_query('START TRANSACTION');
    
    try {
        // Lock esplicito sulla gift card per evitare race conditions
        $lock_gc_sql = "SELECT * FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE";
        db_query($lock_gc_sql);
        
        // Verifica di nuovo se esiste già un record di utilizzo (con lock)
        $check_usage_locked = db_fetch_assoc("
            SELECT gcu.id 
            FROM gift_card_usage gcu
            INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
            WHERE eb.booking_number = '" . db_escape($booking_number) . "'
            LIMIT 1
        ");
        
        if ($check_usage_locked) {
            // La gift card è già stata utilizzata
            db_query('ROLLBACK');
            error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (con lock)");
            throw new Exception('Gift card già utilizzata per questa prenotazione');
        }
        
        // Verifica anche con booking_id per sicurezza
        $check_usage_id_locked = db_fetch_assoc("
            SELECT id FROM gift_card_usage 
            WHERE gift_card_id = " . (int)$gift_card['id'] . " 
            AND booking_id = " . (int)$booking_id . " 
            LIMIT 1
        ");
        
        if ($check_usage_id_locked) {
            // La gift card è già stata utilizzata
            db_query('ROLLBACK');
            error_log("Gift card già utilizzata per booking $booking_number - Skip doppio utilizzo (verifica booking_id con lock)");
            throw new Exception('Gift card già utilizzata per questa prenotazione');
        }
        
        // Recupera la gift card con lock per verificare il credito
        $gc_locked = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE");
        
        if ($gc_locked && $gc_locked['remaining_balance'] >= $total_cost) {
            // IMPORTANTE: Il trigger update_gift_card_balance_after_usage aggiorna automaticamente
            // remaining_balance, used_amount, usage_count, last_used_date quando inseriamo in gift_card_usage
            // Quindi NON facciamo UPDATE manuale, solo INSERT
            
            // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
            $insert_usage = "
                INSERT INTO gift_card_usage (
                    gift_card_id, 
                    booking_id, 
                    amount_used, 
                    usage_type, 
                    usage_description,
                    used_at
                ) VALUES (
                    " . (int)$gift_card['id'] . ",
                    " . (int)$booking_id . ",
                    " . (float)$total_cost . ",
                    'booking',
                    'Utilizzo per prenotazione $booking_number',
                    NOW()
                )
            ";
            
            if (!db_query($insert_usage)) {
                throw new Exception('Errore creazione record utilizzo');
            }
            
            // Commit transazione
            db_query('COMMIT');
        } else {
            // Credito insufficiente
            db_query('ROLLBACK');
            throw new Exception('Credito insufficiente sulla gift card');
        }
    } catch (Exception $e) {
        db_query('ROLLBACK');
        throw $e;
    }
    
    // Recupera il nuovo credito residuo
    $updated_gift_card = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id']);
    $new_remaining_balance = $updated_gift_card['remaining_balance'] ?? 0;
    
    // 9. Gestisci credito rimanente e genera nuova gift card se necessario
    $new_gift_card_code = null;
    if ($new_remaining_balance > 0) {
        // Genera NUOVA gift card con credito residuo
        $new_gift_card_code = 'GC' . date('Y') . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        
        $insert_new_gift_card = "
            INSERT INTO gift_cards (
                code, amount, remaining_balance, custom_message,
                buyer_name, buyer_email, buyer_phone,
                recipient_name, recipient_email,
                payment_status, purchase_date, expiry_date, status,
                used_amount, usage_count, pdf_path, pdf_generated_at,
                parent_gift_card_id, is_replacement, created_at, updated_at
            ) VALUES (
                '" . db_escape($new_gift_card_code) . "',
                " . (float)$new_remaining_balance . ",
                " . (float)$new_remaining_balance . ",
                'Gift Card generata automaticamente dal credito residuo di " . db_escape($gift_card_code) . "',
                '" . db_escape($gift_card['buyer_name']) . "',
                '" . db_escape($gift_card['buyer_email']) . "',
                '" . db_escape($gift_card['buyer_phone']) . "',
                '" . db_escape($gift_card['recipient_name']) . "',
                '" . db_escape($gift_card['recipient_email']) . "',
                'paid',
                NOW(),
                DATE_ADD(NOW(), INTERVAL 12 MONTH),
                'active',
                0.00,
                0,
                NULL,
                NULL,
                " . (int)$gift_card['id'] . ",
                TRUE,
                NOW(),
                NOW()
            )
        ";
        
        if (!db_query($insert_new_gift_card)) {
            throw new Exception('Errore creazione nuova gift card');
        }
        
        // Aggiorna la prenotazione con i dettagli della nuova gift card
        $update_booking_new_gc = "
            UPDATE experience_bookings SET 
                new_gift_card_generated = '" . db_escape($new_gift_card_code) . "',
                new_gift_card_amount = " . (float)$new_remaining_balance . "
            WHERE id = " . (int)$booking_id;
        
        if (!db_query($update_booking_new_gc)) {
            throw new Exception('Errore aggiornamento prenotazione con nuova gift card');
        }
    }
    
    // 9. Marca la gift card originale come usata
    $mark_used = "
        UPDATE gift_cards SET 
            status = 'used',
            updated_at = NOW()
        WHERE id = " . (int)$gift_card['id'];
    
    if (!db_query($mark_used)) {
        throw new Exception('Errore aggiornamento status gift card');
    }
    
    // 10. Crea utente se non esiste
    $user_id = null;
    $existing_user = db_fetch_assoc("
        SELECT id FROM users WHERE email = '" . db_escape($booking_data['guest_email']) . "'
    ");
    
    if ($existing_user) {
        $user_id = $existing_user['id'];
    } else {
        $insert_user = "
            INSERT INTO users (
                name, surname, email, phone, language, created_at, updated_at
            ) VALUES (
                '" . db_escape($booking_data['guest_name']) . "',
                '" . db_escape($booking_data['guest_surname']) . "',
                '" . db_escape($booking_data['guest_email']) . "',
                '" . db_escape($booking_data['guest_phone']) . "',
                '" . db_escape($booking_data['language'] ?? 'it') . "',
                NOW(),
                NOW()
            )
        ";
        
        if (!db_query($insert_user)) {
            throw new Exception('Errore creazione utente');
        }
        
        $user_id = db_last_insert_id();
        
        // Aggiorna la prenotazione con l'user_id
        $update_user_id = "
            UPDATE experience_bookings SET user_id = " . (int)$user_id . " WHERE id = " . (int)$booking_id;
        
        if (!db_query($update_user_id)) {
            throw new Exception('Errore aggiornamento user_id prenotazione');
        }
    }
    
    // Commit transazione
    db_query('COMMIT');
    
    // 11. Invia email di conferma
    $email_data = [
        'id' => $booking_id,
        'user_name' => $booking_data['guest_name'] . ' ' . $booking_data['guest_surname'],
        'user_email' => $booking_data['guest_email'],
        'experience_title' => $booking_data['experience_title'] ?? 'Esperienza',
        'booking_date' => $booking_data['booking_date'] ?? '',
        'booking_time' => $booking_data['booking_time'] ?? '',
        'guests_count' => $booking_data['guests_count'],
        'language' => $booking_data['language'] ?? 'it',
        'selected_language' => $booking_data['selected_language'] ?? 'it',
        'total_amount' => $total_cost,
        'final_amount' => $total_cost,
        'adults' => $booking_data['adults'] ?? 0,
        'teens_9_17' => $teens,
        'children_5_8' => $children,
        'babies_0_4' => $babies,
        'adult_price_used' => $booking_data['adult_price'] ?? 0,
        'teen_price_used' => $booking_data['teen_price'] ?? 0,
        'child_price_used' => $booking_data['child_price'] ?? 0,
        'baby_price_used' => $booking_data['baby_price'] ?? 0,
        'gift_card_used_amount' => $total_cost,
        'special_requests' => $booking_data['special_requests'] ?? '',
        'event_location' => $booking_data['event_location'] ?? ''
    ];
    
    $emailMgr = new EmailManager();
    $email_result = $emailMgr->sendBookingConfirmationEmail($booking_data['guest_email'], $email_data);
    
    // 12. Invia email con nuova gift card se generata
    if ($new_gift_card_code && $new_remaining_balance > 0) {
        $new_gc_data = [
            'booking_id' => $booking_id,
            'new_gift_card_code' => $new_gift_card_code,
            'new_gift_card_amount' => $new_remaining_balance,
            'user_email' => $booking_data['guest_email']
        ];
        
        $ch_email = curl_init();
        curl_setopt($ch_email, CURLOPT_URL, 'https://' . $_SERVER['HTTP_HOST'] . '/api/send-new-gift-card-email.php');
        curl_setopt($ch_email, CURLOPT_POST, true);
        curl_setopt($ch_email, CURLOPT_POSTFIELDS, json_encode($new_gc_data));
        curl_setopt($ch_email, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch_email, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_email, CURLOPT_TIMEOUT, 10);
        
        $email_response = curl_exec($ch_email);
        curl_close($ch_email);
        
        if ($email_response) {
            $email_result_gc = json_decode($email_response, true);
            if ($email_result_gc['success']) {
                error_log("Email nuova gift card inviata con successo per booking $booking_number");
            }
        }
    }
    
    // Log dell'operazione
    error_log("Prenotazione con gift card completata: booking $booking_number, gift card $gift_card_code utilizzata per €$total_cost");
    
    echo json_encode([
        'success' => true,
        'message' => 'Prenotazione completata con successo',
        'data' => [
            'booking_id' => $booking_id,
            'booking_number' => $booking_number,
            'user_id' => $user_id,
            'gift_card_code' => $gift_card_code,
            'amount_used' => $total_cost,
            'remaining_balance' => $new_remaining_balance,
            'new_gift_card' => $new_gift_card_code ? [
                'code' => $new_gift_card_code,
                'amount' => $new_remaining_balance,
                'expiry_date' => date('Y-m-d', strtotime('+12 months'))
            ] : null,
            'email_sent' => $email_result['success'] ?? false
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback in caso di errore
    db_query('ROLLBACK');
    
    error_log("Errore prenotazione con gift card: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Errore prenotazione: ' . $e->getMessage()
    ]);
}
?>
