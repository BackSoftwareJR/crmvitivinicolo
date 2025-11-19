<?php
/**
 * Setup Cantina Users Table - Crea la tabella cantina_users
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

echo "<h1>Setup Tabella Cantina Users</h1>";

try {
    $conn = db_connect();
    echo "<p style='color: green;'>✓ Connessione database: OK</p>";
    
    // Tabella cantina_users
    $sql_cantina_users = "
    CREATE TABLE IF NOT EXISTS cantina_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('manager', 'staff', 'admin') NOT NULL DEFAULT 'staff',
        permissions JSON,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        last_login DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_email (email),
        INDEX idx_role (role),
        INDEX idx_is_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if (db_query($sql_cantina_users)) {
        echo "<p style='color: green;'>✓ Tabella cantina_users creata/aggiornata</p>";
    } else {
        echo "<p style='color: red;'>✗ Errore creazione cantina_users</p>";
    }
    
    // Inserisci utente di default
    $default_password = password_hash('cantina2024', PASSWORD_DEFAULT);
    $default_permissions = json_encode([
        'calendar' => true,
        'experiences' => true,
        'bookings' => true,
        'approve' => true,
        'reject' => true,
        'move' => true,
        'reports' => true
    ]);
    
    $sql_insert_default = "
    INSERT INTO cantina_users (name, email, password, role, permissions, is_active) VALUES
    ('Gestore Cantina', 'cantina@josettasaffirio.it', '$default_password', 'manager', '$default_permissions', 1)
    ON DUPLICATE KEY UPDATE 
        name = VALUES(name),
        password = VALUES(password),
        role = VALUES(role),
        permissions = VALUES(permissions),
        is_active = VALUES(is_active);
    ";
    
    if (db_query($sql_insert_default)) {
        echo "<p style='color: green;'>✓ Utente di default inserito/aggiornato</p>";
        echo "<p><strong>Credenziali di default:</strong></p>";
        echo "<p>Email: cantina@josettasaffirio.it</p>";
        echo "<p>Password: cantina2024</p>";
    }
    
    // Inserisci altri utenti di esempio
    $staff_password = password_hash('staff2024', PASSWORD_DEFAULT);
    $staff_permissions = json_encode([
        'calendar' => true,
        'experiences' => true,
        'bookings' => true,
        'approve' => false,
        'reject' => false,
        'move' => true,
        'reports' => false
    ]);
    
    $sql_insert_staff = "
    INSERT INTO cantina_users (name, email, password, role, permissions, is_active) VALUES
    ('Staff Cantina', 'staff@josettasaffirio.it', '$staff_password', 'staff', '$staff_permissions', 1)
    ON DUPLICATE KEY UPDATE 
        name = VALUES(name),
        password = VALUES(password),
        role = VALUES(role),
        permissions = VALUES(permissions),
        is_active = VALUES(is_active);
    ";
    
    if (db_query($sql_insert_staff)) {
        echo "<p style='color: green;'>✓ Utente staff inserito/aggiornato</p>";
        echo "<p><strong>Credenziali staff:</strong></p>";
        echo "<p>Email: staff@josettasaffirio.it</p>";
        echo "<p>Password: staff2024</p>";
    }
    
    echo "<h2>Setup completato!</h2>";
    echo "<p><a href='cantina_login.php'>← Vai al Login Cantina</a></p>";
    echo "<p><a href='index.php'>← Torna alla Dashboard Admin</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Errore: " . $e->getMessage() . "</p>";
}
?> 