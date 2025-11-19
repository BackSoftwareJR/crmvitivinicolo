<?php
/**
 * Debug Gift Card - Verifica stato gift card
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/stripe-config.php';

$gift_card_code = $_GET['code'] ?? '';

if (empty($gift_card_code)) {
    echo "<h2>Debug Gift Card</h2>";
    echo "<form method='GET'>";
    echo "<input type='text' name='code' placeholder='Inserisci codice gift card (es: GC2024123456)' style='padding: 10px; width: 300px;'>";
    echo "<button type='submit' style='padding: 10px 20px; margin-left: 10px;'>Verifica</button>";
    echo "</form>";
    exit;
}

echo "<h2>Debug Gift Card: $gift_card_code</h2>";

try {
    // 1. Verifica gift card base
    echo "<h3>1. Dati Gift Card Base</h3>";
    $gift_card_base = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
    
    if ($gift_card_base) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        foreach ($gift_card_base as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>Gift card non trovata!</p>";
        exit;
    }
    
    // 2. Verifica prenotazioni attive
    echo "<h3>2. Prenotazioni Temporanee Attive</h3>";
    $reservations = db_fetch_all("
        SELECT * FROM gift_card_reservations 
        WHERE gift_card_id = " . $gift_card_base['id'] . " 
        AND expires_at > NOW()
        ORDER BY reserved_at DESC
    ");
    
    if ($reservations) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Session ID</th><th>Importo</th><th>Prenotato</th><th>Scade</th></tr>";
        foreach ($reservations as $res) {
            echo "<tr>";
            echo "<td>" . $res['id'] . "</td>";
            echo "<td>" . htmlspecialchars($res['session_id']) . "</td>";
            echo "<td>€" . $res['reserved_amount'] . "</td>";
            echo "<td>" . $res['reserved_at'] . "</td>";
            echo "<td>" . $res['expires_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $total_reserved = array_sum(array_column($reservations, 'reserved_amount'));
        echo "<p><strong>Totale prenotato:</strong> €$total_reserved</p>";
    } else {
        echo "<p>Nessuna prenotazione temporanea attiva</p>";
    }
    
    // 3. Verifica query completa
    echo "<h3>3. Query Completa (come usata dall'API)</h3>";
    $gift_card_full = db_fetch_assoc("
        SELECT gc.*, 
               COALESCE(SUM(gcr.reserved_amount), 0) as currently_reserved
        FROM gift_cards gc
        LEFT JOIN gift_card_reservations gcr ON gc.id = gcr.gift_card_id AND gcr.expires_at > NOW()
        WHERE gc.code = '" . db_escape($gift_card_code) . "' 
        AND gc.payment_status = 'paid'
        GROUP BY gc.id
    ");
    
    if ($gift_card_full) {
        $available_balance = $gift_card_full['remaining_balance'] - $gift_card_full['currently_reserved'];
        
        echo "<div style='background: #f0f0f0; padding: 20px; border-radius: 8px;'>";
        echo "<p><strong>Remaining Balance:</strong> €" . $gift_card_full['remaining_balance'] . "</p>";
        echo "<p><strong>Currently Reserved:</strong> €" . $gift_card_full['currently_reserved'] . "</p>";
        echo "<p><strong>Available Balance:</strong> €" . $available_balance . "</p>";
        echo "</div>";
        
        if ($available_balance <= 0) {
            echo "<p style='color: red;'><strong>PROBLEMA:</strong> Credito disponibile = 0</p>";
            
            if ($gift_card_full['currently_reserved'] > 0) {
                echo "<p style='color: orange;'>La gift card ha prenotazioni temporanee attive che stanno bloccando tutto il credito.</p>";
            }
        } else {
            echo "<p style='color: green;'><strong>OK:</strong> Gift card utilizzabile</p>";
        }
    }
    
    // 4. Utilizzi effettivi
    echo "<h3>4. Utilizzi Effettivi</h3>";
    $usages = db_fetch_all("
        SELECT gcu.*, eb.booking_number, eb.booking_date 
        FROM gift_card_usage gcu 
        LEFT JOIN experience_bookings eb ON gcu.booking_id = eb.id
        WHERE gcu.gift_card_id = " . $gift_card_base['id'] . "
        ORDER BY gcu.used_at DESC
    ");
    
    if ($usages) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Prenotazione</th><th>Importo</th><th>Tipo</th><th>Data</th></tr>";
        foreach ($usages as $usage) {
            echo "<tr>";
            echo "<td>" . $usage['id'] . "</td>";
            echo "<td>" . ($usage['booking_number'] ?: 'N/A') . "</td>";
            echo "<td>€" . $usage['amount_used'] . "</td>";
            echo "<td>" . $usage['usage_type'] . "</td>";
            echo "<td>" . $usage['used_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>Nessun utilizzo registrato</p>";
    }
    
    // 5. Azioni di pulizia
    echo "<h3>5. Azioni di Pulizia</h3>";
    echo "<form method='POST' style='margin: 20px 0;'>";
    echo "<input type='hidden' name='gift_card_id' value='" . $gift_card_base['id'] . "'>";
    echo "<button type='submit' name='action' value='clean_reservations' style='padding: 10px 20px; background: #ff6b6b; color: white; border: none; border-radius: 5px; margin-right: 10px;'>Pulisci Prenotazioni</button>";
    echo "<button type='submit' name='action' value='reset_status' style='padding: 10px 20px; background: #4ecdc4; color: white; border: none; border-radius: 5px;'>Reset Status Active</button>";
    echo "</form>";
    
    // Gestisci azioni POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $gift_card_id = (int)($_POST['gift_card_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        
        if ($action === 'clean_reservations') {
            $deleted = db_query("DELETE FROM gift_card_reservations WHERE gift_card_id = $gift_card_id");
            echo "<p style='color: green;'>Prenotazioni pulite! Ricarica la pagina.</p>";
        } elseif ($action === 'reset_status') {
            db_update('gift_cards', ['status' => 'active'], 'id = ?', 'i', [$gift_card_id]);
            echo "<p style='color: green;'>Status resettato ad 'active'! Ricarica la pagina.</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Errore: " . $e->getMessage() . "</p>";
}

echo "<p><a href='?'>← Torna al form</a></p>";
?>
