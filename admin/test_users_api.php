<?php
/**
 * Test API Users Management
 * Script di test per verificare le API di gestione utenti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>Test Users API</title>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    h1 { color: #333; }
    .test { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 8px; }
    .success { background: #d4edda; border-color: #c3e6cb; }
    .error { background: #f8d7da; border-color: #f5c6cb; }
    pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto; }
</style></head><body>";

echo "<h1>Test API Users Management</h1>";

// Test 1: Verifica connessione database
echo "<div class='test'>";
echo "<h2>Test 1: Connessione Database</h2>";
try {
    $conn = db_connect();
    echo "<p class='success'>✅ Connessione al database riuscita</p>";
    
    // Verifica tabella users
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "<p class='success'>✅ Tabella 'users' esiste</p>";
        
        // Conta utenti
        $count = $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc()['cnt'];
        echo "<p>Totale utenti nel database: <strong>$count</strong></p>";
    } else {
        echo "<p class='error'>❌ Tabella 'users' non trovata</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Errore: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 2: Verifica tabelle correlate
echo "<div class='test'>";
echo "<h2>Test 2: Verifica Tabelle Correlate</h2>";
try {
    $tables = ['experience_bookings', 'wine_club_orders', 'adopters'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc()['cnt'];
            echo "<p class='success'>✅ Tabella '$table' esiste ($count record)</p>";
        } else {
            echo "<p style='background: #fff3cd; padding: 5px;'>⚠️ Tabella '$table' non trovata (opzionale)</p>";
        }
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Errore: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 3: Query di ricerca utenti
echo "<div class='test'>";
echo "<h2>Test 3: Query Ricerca Utenti</h2>";
try {
    $sql = "SELECT id, email, first_name, last_name, wine_club, is_active FROM users LIMIT 5";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo "<p class='success'>✅ Query eseguita correttamente</p>";
        echo "<p>Primi 5 utenti:</p>";
        echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Nome</th><th>Email</th><th>Wine Club</th><th>Attivo</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . $row['wine_club'] . "</td>";
            echo "<td>" . ($row['is_active'] ? 'Sì' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='background: #fff3cd; padding: 5px;'>⚠️ Nessun utente trovato nel database</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Errore: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 4: Test statistiche
echo "<div class='test'>";
echo "<h2>Test 4: Statistiche Database</h2>";
try {
    // Statistiche generali
    $stats = [
        'Totale Utenti' => $conn->query("SELECT COUNT(*) as cnt FROM users")->fetch_assoc()['cnt'],
        'Utenti Attivi' => $conn->query("SELECT COUNT(*) as cnt FROM users WHERE is_active = 1")->fetch_assoc()['cnt'],
        'Membri Wine Club' => $conn->query("SELECT COUNT(*) as cnt FROM users WHERE wine_club = 'iscritto'")->fetch_assoc()['cnt'],
    ];
    
    // Prova tabelle opzionali
    try {
        $stats['Prenotazioni Esperienze'] = $conn->query("SELECT COUNT(*) as cnt FROM experience_bookings")->fetch_assoc()['cnt'];
    } catch (Exception $e) {
        $stats['Prenotazioni Esperienze'] = 'N/A (tabella non esiste)';
    }
    
    try {
        $stats['Ordini Wine Club'] = $conn->query("SELECT COUNT(*) as cnt FROM wine_club_orders")->fetch_assoc()['cnt'];
    } catch (Exception $e) {
        $stats['Ordini Wine Club'] = 'N/A (tabella non esiste)';
    }
    
    try {
        $stats['Adozioni'] = $conn->query("SELECT COUNT(*) as cnt FROM adopters")->fetch_assoc()['cnt'];
    } catch (Exception $e) {
        $stats['Adozioni'] = 'N/A (tabella non esiste)';
    }
    
    echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse: collapse;'>";
    foreach ($stats as $label => $value) {
        echo "<tr><td><strong>$label</strong></td><td>$value</td></tr>";
    }
    echo "</table>";
    echo "<p class='success'>✅ Statistiche recuperate correttamente</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Errore: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test 5: Verifica struttura tabella users
echo "<div class='test'>";
echo "<h2>Test 5: Struttura Tabella Users</h2>";
try {
    $result = $conn->query("DESCRIBE users");
    echo "<p class='success'>✅ Struttura tabella recuperata</p>";
    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; font-size: 0.9em;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Errore: " . $e->getMessage() . "</p>";
}
echo "</div>";

echo "<hr>";
echo "<p><strong>Test completato!</strong> Se tutti i test sono passati, le API dovrebbero funzionare correttamente.</p>";
echo "<p><a href='users_management.php'>Vai alla Gestione Utenti →</a></p>";

echo "</body></html>";

