<?php
/**
 * Test Debug - Verifica configurazione
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<h1>Test Debug - Configurazione</h1>";
echo "<p><strong>APP_NAME:</strong> " . APP_NAME . "</p>";
echo "<p><strong>DEBUG_MODE:</strong> " . (DEBUG_MODE ? 'true' : 'false') . "</p>";
echo "<p><strong>BASE_URL:</strong> " . BASE_URL . "</p>";
echo "<p><strong>DB_HOST:</strong> " . DB_HOST . "</p>";
echo "<p><strong>DB_NAME:</strong> " . DB_NAME . "</p>";

// Test connessione database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'><strong>✓ Connessione database:</strong> OK</p>";
    
    // Test query semplice
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Utenti nel database:</strong> " . $result['count'] . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>✗ Errore database:</strong> " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='login.php'>Vai al login admin</a></p>";
echo "<p><a href='index.php'>Vai alla dashboard</a></p>";
?> 