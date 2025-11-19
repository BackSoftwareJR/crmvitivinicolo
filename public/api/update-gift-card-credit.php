<?php
/**
 * API per aggiornare il credito della gift card dopo checkout completato
 */

define('BASEPATH', dirname(dirname(__DIR__)));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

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
$booking_id = $input['booking_id'] ?? null;
$amount_used = $input['amount_used'] ?? null;

if (!$gift_card_code || !$booking_id || !$amount_used) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parametri mancanti']);
    exit;
}

try {
    // Inizia transazione
    db_query('START TRANSACTION');
    
    // 1. Recupera la gift card
    $gift_card = db_fetch_assoc("
        SELECT * FROM gift_cards 
        WHERE code = '" . db_escape($gift_card_code) . "' 
        AND status = 'active'
    ");
    
    if (!$gift_card) {
        throw new Exception('Gift card non trovata o non attiva');
    }
    
    // 2. Recupera booking_number dalla prenotazione (più affidabile di booking_id)
    $booking = db_fetch_assoc("SELECT booking_number FROM experience_bookings WHERE id = " . (int)$booking_id . " LIMIT 1");
    $booking_number = $booking['booking_number'] ?? null;
    
    // 3. Verifica PRIMA se esiste già un record di utilizzo per questa prenotazione
    // (per evitare doppio utilizzo se la gift card è già stata utilizzata in create-booking.php)
    // Verifica sia con booking_number che con booking_id
    $existing_usage = null;
    if ($booking_number) {
        $existing_usage = db_fetch_assoc("
            SELECT gcu.id 
            FROM gift_card_usage gcu
            INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
            WHERE eb.booking_number = '" . db_escape($booking_number) . "'
            LIMIT 1
        ");
    }
    
    if (!$existing_usage) {
        // Verifica anche con booking_id per sicurezza
        $existing_usage = db_fetch_assoc("
            SELECT id FROM gift_card_usage 
            WHERE gift_card_id = " . (int)$gift_card['id'] . " 
            AND booking_id = " . (int)$booking_id . " 
            LIMIT 1
        ");
    }
    
    if ($existing_usage) {
        // La gift card è già stata utilizzata per questa prenotazione
        error_log("Gift card già utilizzata per booking " . ($booking_number ?? $booking_id) . " - Skip doppio utilizzo");
        db_query('COMMIT');
        
        // Recupera il credito residuo attuale
        $current_gift_card = db_fetch_assoc("SELECT remaining_balance, used_amount FROM gift_cards WHERE id = " . (int)$gift_card['id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Gift card già utilizzata per questa prenotazione',
            'data' => [
                'gift_card_code' => $gift_card_code,
                'amount_used' => $amount_used,
                'remaining_balance' => $current_gift_card['remaining_balance'] ?? $gift_card['remaining_balance'],
                'already_used' => true
            ]
        ]);
        exit;
    }
    
    // 4. Verifica che ci sia credito sufficiente
    if ($gift_card['remaining_balance'] < $amount_used) {
        throw new Exception('Credito insufficiente sulla gift card');
    }
    
    // 5. IMPORTANTE: Usa transazione con lock per evitare race conditions
    // Questo garantisce che solo un processo possa aggiornare la gift card
    db_query('START TRANSACTION');
    
    try {
        // Lock esplicito sulla gift card per evitare race conditions
        $lock_gc_sql = "SELECT * FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE";
        db_query($lock_gc_sql);
        
        // Verifica di nuovo se esiste già un record di utilizzo (con lock)
        $check_usage_locked = null;
        if ($booking_number) {
            $check_usage_locked = db_fetch_assoc("
                SELECT gcu.id 
                FROM gift_card_usage gcu
                INNER JOIN experience_bookings eb ON gcu.booking_id = eb.id
                WHERE eb.booking_number = '" . db_escape($booking_number) . "'
                LIMIT 1
            ");
        }
        
        if (!$check_usage_locked) {
            // Verifica anche con booking_id per sicurezza
            $check_usage_locked = db_fetch_assoc("
                SELECT id FROM gift_card_usage 
                WHERE gift_card_id = " . (int)$gift_card['id'] . " 
                AND booking_id = " . (int)$booking_id . " 
                LIMIT 1
            ");
        }
        
        if ($check_usage_locked) {
            // La gift card è già stata utilizzata
            db_query('ROLLBACK');
            error_log("Gift card già utilizzata per booking " . ($booking_number ?? $booking_id) . " - Skip doppio utilizzo (con lock)");
            
            // Recupera il credito residuo attuale
            $current_gift_card = db_fetch_assoc("SELECT remaining_balance, used_amount FROM gift_cards WHERE id = " . (int)$gift_card['id']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Gift card già utilizzata per questa prenotazione',
                'data' => [
                    'gift_card_code' => $gift_card_code,
                    'amount_used' => $amount_used,
                    'remaining_balance' => $current_gift_card['remaining_balance'] ?? $gift_card['remaining_balance'],
                    'already_used' => true
                ]
            ]);
            exit;
        }
        
        // Recupera la gift card con lock per verificare il credito
        // IMPORTANTE: Per utilizzi parziali, verifichiamo che il credito residuo sia >= all'importo da utilizzare
        // Anche se l'importo da utilizzare è parziale (es. 35€ su 100€), dobbiamo verificare che ci sia credito sufficiente
        // Se il credito residuo è minore dell'importo da utilizzare, potrebbe essere che la gift card è già stata utilizzata parzialmente
        // In questo caso, utilizziamo comunque il credito residuo disponibile (utilizzo parziale)
        $gc_locked = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id'] . " FOR UPDATE");
        
        // IMPORTANTE: Per utilizzi parziali, utilizziamo il minimo tra l'importo richiesto e il credito residuo disponibile
        $actual_amount_to_use = min($amount_used, $gc_locked['remaining_balance'] ?? 0);
        
        if ($gc_locked && $actual_amount_to_use > 0) {
            // IMPORTANTE: Il trigger update_gift_card_balance_after_usage aggiorna automaticamente
            // remaining_balance, used_amount, usage_count, last_used_date quando inseriamo in gift_card_usage
            // Quindi NON facciamo UPDATE manuale, solo INSERT
            
            // Crea record di utilizzo (il trigger aggiornerà automaticamente gift_cards)
            // IMPORTANTE: Usa actual_amount_to_use invece di amount_used per gestire utilizzi parziali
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
                    " . (float)$actual_amount_to_use . ",
                    'booking',
                    'Utilizzo per prenotazione " . ($booking_number ?? "#$booking_id") . "',
                    NOW()
                )
            ";
            
            if (!db_query($insert_usage)) {
                throw new Exception('Errore creazione record utilizzo');
            }
            
            // Commit transazione
            db_query('COMMIT');
        } else {
            // Credito insufficiente o già utilizzato
            db_query('ROLLBACK');
            error_log("Gift card non aggiornata per booking " . ($booking_number ?? $booking_id) . " - Credito insufficiente o già utilizzato (remaining_balance: " . ($gc_locked['remaining_balance'] ?? 0) . ", richiesto: $amount_used)");
            throw new Exception('Credito insufficiente sulla gift card');
        }
    } catch (Exception $e) {
        db_query('ROLLBACK');
        throw $e;
    }
    
    // 7. Recupera il nuovo credito residuo
    $updated_gift_card = db_fetch_assoc("SELECT remaining_balance FROM gift_cards WHERE id = " . (int)$gift_card['id']);
    $new_remaining_balance = $updated_gift_card['remaining_balance'] ?? 0;
    
    // 8. Aggiorna la prenotazione con l'importo gift card utilizzato (usa actual_amount_to_use)
    $update_booking = "
        UPDATE experience_bookings SET 
            gift_card_used_amount = " . (float)$actual_amount_to_use . ",
            final_amount = total_amount - " . (float)$actual_amount_to_use . "
        WHERE id = " . (int)$booking_id;
    
    if (!db_query($update_booking)) {
        throw new Exception('Errore aggiornamento prenotazione');
    }
    
    // 9. Pulisci le prenotazioni temporanee per questa gift card
    $cleanup_reservations = "
        DELETE FROM gift_card_reservations 
        WHERE gift_card_id = " . (int)$gift_card['id'] . "
        AND booking_reference = '" . db_escape($booking_id) . "'
    ";
    
    db_query($cleanup_reservations);
    
    // 10. Il credito residuo rimane sulla gift card originale
    // Non generiamo più una nuova gift card, lasciamo il credito residuo sulla stessa
    if ($new_remaining_balance > 0) {
        error_log("Credito residuo rimasto sulla gift card originale: €$new_remaining_balance");
        error_log("La gift card " . $gift_card_code . " è ancora utilizzabile con credito residuo di €$new_remaining_balance");
    }
    
    // Commit transazione
    db_query('COMMIT');
    
    // Log dell'operazione
    error_log("Gift card {$gift_card_code} aggiornata: utilizzato €{$actual_amount_to_use} (richiesto: €{$amount_used}), credito rimanente €{$new_remaining_balance}");
    
    // Se l'importo utilizzato è diverso da quello richiesto, logga un avviso
    if ($actual_amount_to_use != $amount_used) {
        error_log("⚠️ Utilizzo parziale gift card per booking " . ($booking_number ?? $booking_id) . ": utilizzati €$actual_amount_to_use invece di €$amount_used (credito residuo insufficiente)");
    }
    
    $response_data = [
        'gift_card_code' => $gift_card_code,
        'amount_used' => $actual_amount_to_use,
        'amount_requested' => $amount_used,
        'remaining_balance' => $new_remaining_balance,
        'is_exhausted' => $new_remaining_balance <= 0,
        'partial_usage' => ($actual_amount_to_use != $amount_used)
    ];
    
    echo json_encode([
        'success' => true,
        'message' => 'Credito gift card aggiornato con successo',
        'data' => $response_data
    ]);
    
} catch (Exception $e) {
    // Rollback in caso di errore
    db_query('ROLLBACK');
    
    error_log("Errore aggiornamento gift card: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Errore aggiornamento credito: ' . $e->getMessage()
    ]);
}
?>
