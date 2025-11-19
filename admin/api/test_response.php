<?php
/**
 * Test per verificare se la risposta JSON è corretta
 */

// Abilita error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Crea directory log se non esiste
$logDir = dirname(__DIR__) . '/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Imposta log file
$logFile = $logDir . '/test_response.log';
ini_set('error_log', $logFile);

function logTest($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

logTest("=== TEST RISPOSTA JSON ===");

// Test 1: Risposta JSON semplice
header('Content-Type: application/json');
logTest("Header Content-Type impostato");

// Test 2: Verifica se ci sono output precedenti
$outputBuffer = ob_get_contents();
if ($outputBuffer) {
    logTest("⚠️ Output buffer non vuoto: " . strlen($outputBuffer) . " caratteri");
    logTest("Contenuto: " . substr($outputBuffer, 0, 200));
    ob_clean();
}

// Test 3: Risposta JSON
$response = [
    'success' => true,
    'message' => 'Test risposta JSON funzionante',
    'timestamp' => date('Y-m-d H:i:s'),
    'test_data' => [
        'php_version' => PHP_VERSION,
        'server' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
    ]
];

logTest("Risposta preparata: " . json_encode($response));

// Test 4: Invio risposta
echo json_encode($response);

logTest("Risposta inviata");
logTest("=== FINE TEST ===");
?>
