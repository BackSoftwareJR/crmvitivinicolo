<?php
/**
 * Verifica struttura tabella calendar_overrides
 */

// Abilita errori per debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🔍 Verifica Struttura calendar_overrides</h1>";
echo "<style>
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .info { color: blue; font-weight: bold; }
    .test-item { margin: 10px 0; padding: 10px; border: 1px solid #ccc; }
    pre { background: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

// Definizione BASEPATH
define('BASEPATH', dirname(dirname(__DIR__)));

// Caricamento file necessari
require_once BASEPATH . '/public_html/src/config-hostinger.php';
require_once BASEPATH . '/public_html/src/db.php';

echo "<div class='test-item'>";
echo "<strong>Connessione database:</strong> ";
$conn = db_connect();
if ($conn && !$conn->connect_error) {
    echo "<span class='success'>✅ Connessione OK</span>";
} else {
    echo "<span class='error'>❌ Errore connessione</span>";
    exit;
}
echo "</div>";

// Verifica esistenza tabella
echo "<div class='test-item'>";
echo "<strong>Verifica tabella calendar_overrides:</strong> ";
$table_exists = db_table_exists('calendar_overrides');
if ($table_exists) {
    echo "<span class='success'>✅ Tabella esiste</span>";
} else {
    echo "<span class='error'>❌ Tabella non esiste</span>";
    exit;
}
echo "</div>";

// Descrivi struttura tabella
echo "<div class='test-item'>";
echo "<strong>Struttura tabella calendar_overrides:</strong> ";
$describe_sql = "DESCRIBE calendar_overrides";
$result = db_query($describe_sql);

if ($result) {
    echo "<pre>";
    while ($row = $result->fetch_assoc()) {
        echo "Campo: " . $row['Field'] . " | Tipo: " . $row['Type'] . " | Null: " . $row['Null'] . " | Key: " . $row['Key'] . " | Default: " . $row['Default'] . " | Extra: " . $row['Extra'] . "\n";
    }
    echo "</pre>";
} else {
    echo "<span class='error'>❌ Errore nel descrivere la tabella</span>";
}
echo "</div>";

// Mostra alcuni record di esempio
echo "<div class='test-item'>";
echo "<strong>Record di esempio (primi 3):</strong> ";
$sample_sql = "SELECT * FROM calendar_overrides LIMIT 3";
$result = db_query($sample_sql);

if ($result) {
    echo "<pre>";
    while ($row = $result->fetch_assoc()) {
        echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
        echo "---\n";
    }
    echo "</pre>";
} else {
    echo "<span class='error'>❌ Errore nel recuperare i record</span>";
}
echo "</div>";

// Verifica override specifico per evento 19
echo "<div class='test-item'>";
echo "<strong>Override per evento 19 (2025-08-06 11:00):</strong> ";
$override_sql = "SELECT * FROM calendar_overrides WHERE event_id = 19 AND date = '2025-08-06' AND time = '11:00'";
$override = db_fetch_assoc($override_sql);

if ($override) {
    echo "<span class='success'>✅ Override trovato</span>";
    echo "<pre>" . json_encode($override, JSON_PRETTY_PRINT) . "</pre>";
} else {
    echo "<span class='error'>❌ Override non trovato</span>";
}
echo "</div>";

echo "<hr>";
echo "<p><strong>Verifica completata.</strong></p>";
?> 