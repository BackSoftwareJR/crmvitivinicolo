<?php
/**
 * Aggiorna la tabella experience_bookings con colonne per Stripe (se mancanti)
 * Esecuzione: apri /admin/upgrade_stripe_schema.php da browser (solo admin!)
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

function column_exists($table, $column) {
    $row = db_fetch_assoc("SHOW COLUMNS FROM `$table` LIKE '" . db_escape($column) . "'");
    return (bool)$row;
}

$changes = [];

// Colonne già note: stripe_session_id, payment_status, payment_method, payment_date
// Aggiungiamo eventuali colonne accessorie utili a webhook/preauth
$desired = [
    ["name" => "stripe_session_id", "ddl" => "ADD COLUMN stripe_session_id VARCHAR(100) AFTER stripe_charge_id"],
    ["name" => "payment_status", "ddl" => "ADD COLUMN payment_status ENUM('unpaid','paid','refunded','failed') DEFAULT 'unpaid' AFTER stripe_session_id"],
    ["name" => "payment_method", "ddl" => "ADD COLUMN payment_method VARCHAR(50) AFTER payment_status"],
    ["name" => "payment_date", "ddl" => "ADD COLUMN payment_date DATETIME AFTER payment_method"],
];

foreach ($desired as $col) {
    if (!column_exists('experience_bookings', $col['name'])) {
        $sql = "ALTER TABLE experience_bookings " . $col['ddl'];
        if (db_query($sql)) {
            $changes[] = "Aggiunta colonna: " . $col['name'];
        } else {
            $changes[] = "Errore aggiunta colonna: " . $col['name'];
        }
    }
}

header('Content-Type: text/plain; charset=utf-8');
echo "Upgrade Stripe Schema\n";
echo "=====================\n";
if (empty($changes)) {
    echo "Nessuna modifica necessaria.\n";
} else {
    foreach ($changes as $c) { echo "- $c\n"; }
}


