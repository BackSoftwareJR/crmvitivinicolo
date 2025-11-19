<?php
/**
 * Test per l'aggiornamento del credito gift card
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

// Test data
$gift_card_code = 'GC2025866097'; // La tua gift card di test
$test_amount = 50.00; // Importo di test

echo "<h1>Test Aggiornamento Gift Card</h1>";

// 1. Verifica stato attuale
echo "<h2>1. Stato Attuale Gift Card</h2>";
$gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
if ($gift_card) {
    echo "<p><strong>Codice:</strong> {$gift_card['code']}</p>";
    echo "<p><strong>Importo originale:</strong> €{$gift_card['amount']}</p>";
    echo "<p><strong>Credito rimanente:</strong> €{$gift_card['remaining_balance']}</p>";
    echo "<p><strong>Importo utilizzato:</strong> €{$gift_card['used_amount']}</p>";
    echo "<p><strong>Stato:</strong> {$gift_card['status']}</p>";
    echo "<p><strong>Utilizzi:</strong> {$gift_card['usage_count']}</p>";
} else {
    echo "<p style='color: red;'>Gift card non trovata!</p>";
    exit;
}

// 2. Verifica prenotazioni temporanee
echo "<h2>2. Prenotazioni Temporanee Attive</h2>";
$reservations = db_query("SELECT * FROM gift_card_reservations WHERE gift_card_id = " . (int)$gift_card['id']);
if ($reservations && db_num_rows($reservations) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Session ID</th><th>Importo Riservato</th><th>Scade</th></tr>";
    while ($row = db_fetch_assoc($reservations)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['session_id']}</td>";
        echo "<td>€{$row['reserved_amount']}</td>";
        echo "<td>{$row['expires_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Nessuna prenotazione temporanea attiva</p>";
}

// 3. Test chiamata API
echo "<h2>3. Test Chiamata API Aggiornamento</h2>";
$test_data = [
    'gift_card_code' => $gift_card_code,
    'booking_id' => 999, // ID di test
    'amount_used' => $test_amount
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://' . $_SERVER['HTTP_HOST'] . '/api/update-gift-card-credit.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($test_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $http_code</p>";
echo "<p><strong>CURL Error:</strong> " . ($curl_error ?: 'Nessuno') . "</p>";
echo "<p><strong>Response:</strong> <pre>" . htmlspecialchars($response) . "</pre></p>";

if ($http_code === 200 && $response) {
    $result = json_decode($response, true);
    if ($result && $result['success']) {
        echo "<p style='color: green;'>✅ API chiamata con successo!</p>";
        echo "<p><strong>Dati risposta:</strong></p>";
        echo "<pre>" . json_encode($result['data'], JSON_PRETTY_PRINT) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ API restituisce errore: " . ($result['error'] ?? 'Errore sconosciuto') . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Errore chiamata API</p>";
}

// 4. Verifica stato dopo test
echo "<h2>4. Stato Dopo Test</h2>";
$gift_card_after = db_fetch_assoc("SELECT * FROM gift_cards WHERE code = '" . db_escape($gift_card_code) . "'");
if ($gift_card_after) {
    echo "<p><strong>Credito rimanente:</strong> €{$gift_card_after['remaining_balance']}</p>";
    echo "<p><strong>Importo utilizzato:</strong> €{$gift_card_after['used_amount']}</p>";
    echo "<p><strong>Utilizzi:</strong> {$gift_card_after['usage_count']}</p>";
    echo "<p><strong>Stato:</strong> {$gift_card_after['status']}</p>";
    
    // Calcola differenze
    $balance_diff = $gift_card['remaining_balance'] - $gift_card_after['remaining_balance'];
    $used_diff = $gift_card_after['used_amount'] - $gift_card['used_amount'];
    $usage_diff = $gift_card_after['usage_count'] - $gift_card['usage_count'];
    
    echo "<p><strong>Differenze:</strong></p>";
    echo "<ul>";
    echo "<li>Credito utilizzato: €$balance_diff</li>";
    echo "<li>Importo utilizzato incrementato: €$used_diff</li>";
    echo "<li>Numero utilizzi incrementato: $usage_diff</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>Gift card non trovata dopo il test!</p>";
}

// 5. Verifica record utilizzo
echo "<h2>5. Record Utilizzo</h2>";
$usage_records = db_query("SELECT * FROM gift_card_usage WHERE gift_card_id = " . (int)$gift_card['id'] . " ORDER BY used_at DESC LIMIT 5");
if ($usage_records && db_num_rows($usage_records) > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Booking ID</th><th>Importo Utilizzato</th><th>Tipo</th><th>Data</th></tr>";
    while ($row = db_fetch_assoc($usage_records)) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['booking_id']}</td>";
        echo "<td>€{$row['amount_used']}</td>";
        echo "<td>{$row['usage_type']}</td>";
        echo "<td>{$row['used_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Nessun record di utilizzo trovato</p>";
}

echo "<hr>";
echo "<p><em>Test completato. Ricorda di ripristinare i dati se necessario.</em></p>";
?>
