<?php
/**
 * Check Table Structure - Verifica struttura tabella users
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<h1>Struttura Tabella Users</h1>";

try {
    $conn = db_connect();
    echo "<p style='color: green;'>✓ Connessione database: OK</p>";
    
    // Verifica se la tabella users esiste
    $result = db_query("SHOW TABLES LIKE 'users'");
    if ($result && $result->num_rows > 0) {
        echo "<p>✓ Tabella 'users' esiste</p>";
        
        // Mostra struttura della tabella
        echo "<h2>Struttura Tabella Users:</h2>";
        $result = db_query("DESCRIBE users");
        if ($result) {
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['Type'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['Null'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['Key'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['Default'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($row['Extra'] ?? '') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        // Mostra alcuni utenti di esempio
        echo "<h2>Utenti nel Database:</h2>";
        $result = db_query("SELECT id, email, first_name, last_name, role FROM users LIMIT 5");
        if ($result && $result->num_rows > 0) {
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>Email</th><th>Nome</th><th>Cognome</th><th>Role</th></tr>";
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                echo "<td>" . htmlspecialchars($row['first_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['last_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['role']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>Nessun utente trovato nel database.</p>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Tabella 'users' non esiste</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Errore: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='debug_login.php'>← Torna al Debug Login</a></p>";
echo "<p><a href='login.php'>← Torna al Login</a></p>";
?> 