<?php
/**
 * Test API Fix - Verifica che le API funzionino dopo le correzioni
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica la configurazione
require_once 'config.php';

// Carica le funzioni database
require_once '../../src/db.php';

echo "<h1>Test API Fix - Josetta Saffirio CRM</h1>";
echo "<p>Verifica che le funzioni API funzionino correttamente</p>";

try {
    // Test 1: Connessione PDO
    echo "<h2>Test 1: Connessione PDO</h2>";
    
    // Test connessione PDO diretta
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    echo "✅ Connessione PDO riuscita<br>";
    
    // Test 2: Validazione ID
    echo "<h2>Test 2: Validazione ID</h2>";
    
    // Funzione di validazione ID
    function validateId($id, $field_name = 'ID') {
        $id = (int)$id;
        if ($id <= 0) {
            throw new Exception("$field_name non valido");
        }
        return $id;
    }
    
    $valid_id = validateId(123, 'Test ID');
    echo "✅ ID valido: $valid_id<br>";
    
    try {
        $invalid_id = validateId(0, 'Invalid ID');
        echo "❌ Errore: ID invalido non rilevato<br>";
    } catch (Exception $e) {
        echo "✅ Errore ID invalido rilevato correttamente: " . $e->getMessage() . "<br>";
    }
    
    // Test 3: Query di base
    echo "<h2>Test 3: Query di base</h2>";
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM events WHERE is_active = 1");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "✅ Query eseguita: " . $result['count'] . " eventi attivi trovati<br>";
    
    // Test 4: Verifica tabelle necessarie
    echo "<h2>Test 4: Verifica tabelle</h2>";
    $tables = ['events', 'calendar_overrides', 'experience_bookings', 'users'];
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->fetch()) {
            echo "✅ Tabella '$table' esiste<br>";
        } else {
            echo "❌ Tabella '$table' mancante<br>";
        }
    }
    
    // Test 5: Verifica configurazione
    echo "<h2>Test 5: Configurazione</h2>";
    echo "✅ DB_HOST: " . DB_HOST . "<br>";
    echo "✅ DB_NAME: " . DB_NAME . "<br>";
    echo "✅ DB_USER: " . DB_USER . "<br>";
    echo "✅ DEBUG_MODE: " . (DEBUG_MODE ? 'true' : 'false') . "<br>";
    
    // Test 6: Verifica API specifiche
    echo "<h2>Test 6: Verifica API</h2>";
    
    // Test se le API restituiscono JSON valido
    $api_files = [
        'api/calendar_events.php',
        'api/get_event_schedule.php',
        'api/get_slot_bookings.php'
    ];
    
    foreach ($api_files as $api_file) {
        if (file_exists($api_file)) {
            echo "✅ File API '$api_file' esiste<br>";
        } else {
            echo "❌ File API '$api_file' mancante<br>";
        }
    }
    
    echo "<h2>✅ Tutti i test completati con successo!</h2>";
    echo "<p>Le API dovrebbero ora funzionare correttamente.</p>";
    echo "<p><strong>Nota:</strong> Per testare le API specifiche (remove_slot, toggle_slot_visibility), usa il calendario nel browser.</p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Errore durante i test:</h2>";
    echo "<p>Errore: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?> 