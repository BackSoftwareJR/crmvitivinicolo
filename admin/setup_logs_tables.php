<?php
/**
 * Setup Logs Tables - Crea le tabelle per i log di sistema
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<h1>Setup Tabelle Log</h1>";

try {
    $conn = db_connect();
    echo "<p style='color: green;'>✓ Connessione database: OK</p>";
    
    // 1. Tabella login_logs
    $sql_login_logs = "
    CREATE TABLE IF NOT EXISTS login_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        email VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        success TINYINT(1) NOT NULL DEFAULT 0,
        message TEXT,
        login_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_email (email),
        INDEX idx_login_time (login_time),
        INDEX idx_success (success),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (db_query($sql_login_logs)) {
        echo "<p style='color: green;'>✓ Tabella login_logs creata/aggiornata</p>";
    } else {
        echo "<p style='color: red;'>✗ Errore creazione login_logs</p>";
    }
    
    // 2. Tabella system_errors
    $sql_system_errors = "
    CREATE TABLE IF NOT EXISTS system_errors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(100) NOT NULL,
        message TEXT NOT NULL,
        details TEXT,
        file VARCHAR(255),
        line INT,
        stack_trace TEXT,
        timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_type (type),
        INDEX idx_timestamp (timestamp)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (db_query($sql_system_errors)) {
        echo "<p style='color: green;'>✓ Tabella system_errors creata/aggiornata</p>";
    } else {
        echo "<p style='color: red;'>✗ Errore creazione system_errors</p>";
    }
    
    // 3. Tabella system_performance
    $sql_system_performance = "
    CREATE TABLE IF NOT EXISTS system_performance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        metric VARCHAR(100) NOT NULL,
        value DECIMAL(10,4) NOT NULL,
        details TEXT,
        timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_metric (metric),
        INDEX idx_timestamp (timestamp)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (db_query($sql_system_performance)) {
        echo "<p style='color: green;'>✓ Tabella system_performance creata/aggiornata</p>";
    } else {
        echo "<p style='color: red;'>✗ Errore creazione system_performance</p>";
    }
    
    // Inserisci alcuni dati di esempio
    echo "<h2>Inserimento dati di esempio...</h2>";
    
    // Log di accesso di esempio
    $sql_sample_logs = "
    INSERT INTO login_logs (user_id, email, ip_address, user_agent, success, message, login_time) VALUES
    (10, 'admin@josettasaffirio.it', '127.0.0.1', 'Mozilla/5.0...', 1, 'Login riuscito', NOW() - INTERVAL 1 HOUR),
    (10, 'admin@josettasaffirio.it', '127.0.0.1', 'Mozilla/5.0...', 1, 'Login riuscito', NOW() - INTERVAL 2 HOUR),
    (NULL, 'test@example.com', '192.168.1.1', 'Mozilla/5.0...', 0, 'Password errata', NOW() - INTERVAL 30 MINUTE)
    ON DUPLICATE KEY UPDATE login_time = VALUES(login_time);
    ";
    
    if (db_query($sql_sample_logs)) {
        echo "<p style='color: green;'>✓ Dati di esempio inseriti in login_logs</p>";
    }
    
    // Errori di esempio
    $sql_sample_errors = "
    INSERT INTO system_errors (type, message, details, file, line, timestamp) VALUES
    ('database', 'Errore connessione database', 'Timeout connessione', 'db.php', 25, NOW() - INTERVAL 1 DAY),
    ('api', 'Errore API endpoint', 'Parametri mancanti', 'api.php', 15, NOW() - INTERVAL 12 HOUR),
    ('validation', 'Errore validazione input', 'Email non valida', 'users.php', 45, NOW() - INTERVAL 6 HOUR)
    ON DUPLICATE KEY UPDATE timestamp = VALUES(timestamp);
    ";
    
    if (db_query($sql_sample_errors)) {
        echo "<p style='color: green;'>✓ Dati di esempio inseriti in system_errors</p>";
    }
    
    // Performance di esempio
    $sql_sample_performance = "
    INSERT INTO system_performance (metric, value, details, timestamp) VALUES
    ('page_load_time', 0.245, 'Dashboard admin', NOW() - INTERVAL 1 HOUR),
    ('database_query_time', 0.012, 'SELECT users', NOW() - INTERVAL 30 MINUTE),
    ('memory_usage', 45.2, 'MB utilizzati', NOW() - INTERVAL 15 MINUTE)
    ON DUPLICATE KEY UPDATE timestamp = VALUES(timestamp);
    ";
    
    if (db_query($sql_sample_performance)) {
        echo "<p style='color: green;'>✓ Dati di esempio inseriti in system_performance</p>";
    }
    
    echo "<h2>Setup completato!</h2>";
    echo "<p><a href='index.php'>← Torna alla Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Errore: " . $e->getMessage() . "</p>";
}
?> 