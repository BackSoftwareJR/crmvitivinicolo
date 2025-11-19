<?php
/**
 * Test Remove Slot Direct - Simula una chiamata POST diretta all'API
 */

// Abilita errori per debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Test Remove Slot Direct</h1>";
echo "<p>Simula una chiamata POST diretta all'API remove_slot.php</p>";

// Simula una richiesta POST con dati JSON
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['CONTENT_TYPE'] = 'application/json';
$_SERVER['HTTP_ACCEPT'] = 'application/json';

// Dati di test (usa un override_id che esiste nel database)
$test_data = [
    'override_id' => 1  // Cambia questo con un ID reale dal tuo database
];

// Simula il body della richiesta
$input_json = json_encode($test_data);
file_put_contents('php://input', $input_json);

echo "<h2>Test 1: Verifica Input</h2>";
echo "Metodo: " . $_SERVER['REQUEST_METHOD'] . "<br>";
echo "Content-Type: " . $_SERVER['CONTENT_TYPE'] . "<br>";
echo "Dati inviati: " . $input_json . "<br>";

echo "<h2>Test 2: Esecuzione API</h2>";

try {
    // Cattura l'output dell'API
    ob_start();
    
    // Includi l'API
    include 'api/remove_slot.php';
    
    // Cattura l'output
    $api_output = ob_get_clean();
    
    echo "✅ API eseguita senza errori fatali<br>";
    echo "Output API:<br>";
    echo "<pre>" . htmlspecialchars($api_output) . "</pre>";
    
    // Prova a decodificare il JSON
    $decoded = json_decode($api_output, true);
    if ($decoded !== null) {
        echo "✅ Output JSON valido<br>";
        echo "Success: " . ($decoded['success'] ? 'true' : 'false') . "<br>";
        if (isset($decoded['error'])) {
            echo "Error: " . $decoded['error'] . "<br>";
        }
        if (isset($decoded['message'])) {
            echo "Message: " . $decoded['message'] . "<br>";
        }
    } else {
        echo "❌ Output non è JSON valido<br>";
        echo "JSON Error: " . json_last_error_msg() . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Errore durante l'esecuzione dell'API:<br>";
    echo "Errore: " . $e->getMessage() . "<br>";
    echo "<pre>Stack trace:\n" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>Test 3: Verifica Database</h2>";

try {
    require_once 'config.php';
    require_once 'api/db_utils.php';
    
    $pdo = getPDOConnection();
    
    // Verifica se esistono override nel database
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM calendar_overrides");
    $result = $stmt->fetch();
    echo "✅ Override nel database: " . $result['count'] . "<br>";
    
    if ($result['count'] > 0) {
        // Mostra alcuni esempi
        $stmt = $pdo->query("SELECT id, event_id, date, time FROM calendar_overrides LIMIT 5");
        $overrides = $stmt->fetchAll();
        
        echo "Esempi di override disponibili:<br>";
        foreach ($overrides as $override) {
            echo "- ID: {$override['id']}, Event: {$override['event_id']}, Date: {$override['date']}, Time: {$override['time']}<br>";
        }
        
        echo "<p><strong>Suggerimento:</strong> Usa uno di questi ID nel test sopra per testare con dati reali.</p>";
    }
    
} catch (Exception $e) {
    echo "❌ Errore database: " . $e->getMessage() . "<br>";
}

echo "<h2>Test 4: Verifica CORS e Headers</h2>";

// Verifica che l'API abbia gli headers corretti
$api_content = file_get_contents('api/remove_slot.php');
$required_headers = [
    'Content-Type: application/json',
    'Access-Control-Allow-Origin: *',
    'Access-Control-Allow-Methods: POST'
];

foreach ($required_headers as $header) {
    if (strpos($api_content, $header) !== false) {
        echo "✅ Header presente: $header<br>";
    } else {
        echo "❌ Header mancante: $header<br>";
    }
}

echo "<h2>✅ Test completato!</h2>";
echo "<p>Se l'API restituisce JSON valido, il problema potrebbe essere nel JavaScript del frontend.</p>";
echo "<p>Se l'API non restituisce JSON valido, c'è un problema nel backend.</p>";
?> 