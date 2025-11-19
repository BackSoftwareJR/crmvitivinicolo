<?php
/**
 * Test API Event Actions - Debug
 */

// Abilita errori per debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

echo "BASEPATH: " . BASEPATH . "\n";

// Carica le configurazioni
try {
    require_once BASEPATH . '/src/config.php';
    echo "Config caricato\n";
} catch (Exception $e) {
    echo "Errore config: " . $e->getMessage() . "\n";
    exit;
}

try {
    require_once BASEPATH . '/src/db.php';
    echo "DB caricato\n";
} catch (Exception $e) {
    echo "Errore DB: " . $e->getMessage() . "\n";
    exit;
}

try {
    require_once BASEPATH . '/src/auth.php';
    echo "Auth caricato\n";
} catch (Exception $e) {
    echo "Errore Auth: " . $e->getMessage() . "\n";
    exit;
}

// Test connessione database
try {
    $conn = db_connect();
    echo "Connessione DB OK\n";
} catch (Exception $e) {
    echo "Errore connessione DB: " . $e->getMessage() . "\n";
    exit;
}

// Test query semplice
try {
    $result = db_query("SELECT 1 as test");
    echo "Query test OK\n";
} catch (Exception $e) {
    echo "Errore query test: " . $e->getMessage() . "\n";
    exit;
}

echo "Tutti i test passati!\n";
?> 