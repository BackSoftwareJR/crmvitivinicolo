<?php
/**
 * Reset dei dati gift card dopo i test
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

$gift_card_code = 'GC2025866097';

echo "<h1>Reset Gift Card Test</h1>";

try {
    // Inizia transazione
    db_query('START TRANSACTION');
    
    // 1. Recupera la gift card
    $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
    if (!$gift_card) {
        throw new Exception('Gift card non trovata');
    }
    
    echo "<p>Gift card trovata: {$gift_card['code']}</p>";
    
    // 2. Ripristina i valori originali
    $reset_sql = "
        UPDATE gift_cards SET 
            remaining_balance = " . (float)$gift_card['amount'] . ",
            used_amount = 0.00,
            usage_count = 0,
            status = 'active',
            first_used_date = NULL,
            last_used_date = NULL,
            updated_at = NOW()
        WHERE id = " . (int)$gift_card['id'];
    
    if (!db_query($reset_sql)) {
        throw new Exception('Errore reset gift card');
    }
    
    echo "<p>✅ Gift card resettata ai valori originali</p>";
    
    // 3. Rimuovi i record di utilizzo di test
    $delete_usage = "
        DELETE FROM gift_card_usage 
        WHERE gift_card_id = " . (int)$gift_card['id'] . "
        AND booking_id = 999
    ";
    
    if (!db_query($delete_usage)) {
        throw new Exception('Errore rimozione record utilizzo test');
    }
    
    echo "<p>✅ Record utilizzo test rimossi</p>";
    
    // 4. Pulisci le prenotazioni temporanee
    $cleanup_reservations = "
        DELETE FROM gift_card_reservations 
        WHERE gift_card_id = " . (int)$gift_card['id'];
    
    if (!db_query($cleanup_reservations)) {
        throw new Exception('Errore pulizia prenotazioni temporanee');
    }
    
    echo "<p>✅ Prenotazioni temporanee pulite</p>";
    
    // Commit transazione
    db_query('COMMIT');
    
    echo "<p style='color: green;'>✅ Reset completato con successo!</p>";
    
    // 5. Verifica stato finale
    $gift_card_final = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
    if ($gift_card_final) {
        echo "<h3>Stato Finale Gift Card</h3>";
        echo "<p><strong>Codice:</strong> {$gift_card_final['code']}</p>";
        echo "<p><strong>Importo originale:</strong> €{$gift_card_final['amount']}</p>";
        echo "<p><strong>Credito rimanente:</strong> €{$gift_card_final['remaining_balance']}</p>";
        echo "<p><strong>Importo utilizzato:</strong> €{$gift_card_final['used_amount']}</p>";
        echo "<p><strong>Stato:</strong> {$gift_card_final['status']}</p>";
        echo "<p><strong>Utilizzi:</strong> {$gift_card_final['usage_count']}</p>";
    }
    
} catch (Exception $e) {
    // Rollback in caso di errore
    db_query('ROLLBACK');
    
    echo "<p style='color: red;'>❌ Errore durante il reset: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><em>Reset completato.</em></p>";
?>
