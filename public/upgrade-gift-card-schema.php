<?php
/**
 * Aggiorna la tabella experience_bookings con colonne per Gift Card
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

function column_exists($table, $column) {
    $row = db_fetch_assoc("SHOW COLUMNS FROM `$table` LIKE '" . db_escape($column) . "'");
    return (bool)$row;
}

$changes = [];

// Colonne per Gift Card
$desired = [
    ["name" => "gift_card_code", "ddl" => "ADD COLUMN gift_card_code VARCHAR(50) AFTER coupon_code"],
    ["name" => "gift_card_used_amount", "ddl" => "ADD COLUMN gift_card_used_amount DECIMAL(10,2) DEFAULT 0.00 AFTER gift_card_code"],
];

foreach ($desired as $col) {
    if (!column_exists('experience_bookings', $col['name'])) {
        $sql = "ALTER TABLE experience_bookings " . $col['ddl'];
        if (db_query($sql)) {
            $changes[] = "Aggiunta colonna: " . $col['name'];
        } else {
            $changes[] = "Errore aggiunta colonna: " . $col['name'];
        }
    } else {
        $changes[] = "Colonna già esistente: " . $col['name'];
    }
}

// Aggiorna anche la tabella failed_experience_bookings se esiste
$failed_table_exists = db_query("SHOW TABLES LIKE 'failed_experience_bookings'");
if ($failed_table_exists && $failed_table_exists->num_rows > 0) {
    foreach ($desired as $col) {
        if (!column_exists('failed_experience_bookings', $col['name'])) {
            $sql = "ALTER TABLE failed_experience_bookings " . $col['ddl'];
            if (db_query($sql)) {
                $changes[] = "Aggiunta colonna failed_experience_bookings: " . $col['name'];
            } else {
                $changes[] = "Errore aggiunta colonna failed_experience_bookings: " . $col['name'];
            }
        }
    }
}

header('Content-Type: text/html; charset=utf-8');
echo "<h2>Upgrade Gift Card Schema</h2>";
echo "<div style='font-family: monospace; background: #f0f0f0; padding: 20px; border-radius: 8px;'>";
if (empty($changes)) {
    echo "<p style='color: green;'>[OK] Nessuna modifica necessaria.</p>";
} else {
    foreach ($changes as $c) { 
        $color = strpos($c, 'Errore') !== false ? 'red' : 'green';
        echo "<p style='color: $color;'>- $c</p>"; 
    }
}
echo "</div>";

// Crea tabella gift_card_reservations se non esiste
$reservations_table_sql = "
CREATE TABLE IF NOT EXISTS gift_card_reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gift_card_id INT NOT NULL,
    session_id VARCHAR(100) NOT NULL COMMENT 'Session ID del browser per identificare la sessione',
    reserved_amount DECIMAL(10,2) NOT NULL COMMENT 'Importo prenotato temporaneamente',
    reserved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL COMMENT 'Scadenza della prenotazione (es: 30 minuti)',
    booking_reference VARCHAR(100) COMMENT 'Riferimento opzionale alla prenotazione',
    
    FOREIGN KEY (gift_card_id) REFERENCES gift_cards(id) ON DELETE CASCADE,
    
    INDEX idx_gift_card_id (gift_card_id),
    INDEX idx_session_id (session_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
";

if (db_query($reservations_table_sql)) {
    $changes[] = "Creata/verificata tabella gift_card_reservations";
} else {
    $changes[] = "Errore creazione tabella gift_card_reservations";
}

// Crea evento per pulizia automatica prenotazioni scadute
$cleanup_event_sql = "
CREATE EVENT IF NOT EXISTS cleanup_expired_gift_card_reservations
ON SCHEDULE EVERY 5 MINUTE
DO
DELETE FROM gift_card_reservations WHERE expires_at < NOW()
";

if (db_query($cleanup_event_sql)) {
    $changes[] = "Creato evento automatico pulizia prenotazioni scadute";
} else {
    $changes[] = "Errore creazione evento pulizia (potrebbe non essere supportato)";
}

echo "<h3>Tabelle Gift Card</h3>";
echo "<div style='font-family: monospace; background: #f0f0f0; padding: 20px; border-radius: 8px;'>";
foreach ($changes as $c) { 
    $color = strpos($c, 'Errore') !== false ? 'red' : 'green';
    echo "<p style='color: $color;'>- $c</p>"; 
}
echo "</div>";

echo "<p><strong>Sistema Gift Card completamente configurato!</strong></p>";
echo "<p>Le gift card ora vengono 'prenotate' temporaneamente quando applicate, evitando utilizzi multipli.</p>";
?>
