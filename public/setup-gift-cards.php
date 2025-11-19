<?php
/**
 * Setup Gift Cards - Verifica e crea directory necessarie
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';

// Directory da creare
$directories = [
    BASEPATH . '/uploads/gift-cards',
    BASEPATH . '/src/email/logs'
];

echo "<h2>Setup Gift Cards System</h2>\n";

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "<p style='color: green;'>[OK] Creata directory: $dir</p>\n";
        } else {
            echo "<p style='color: red;'>[ERROR] Errore creando directory: $dir</p>\n";
        }
    } else {
        echo "<p style='color: blue;'>[INFO] Directory già esistente: $dir</p>\n";
    }
    
    // Verifica permessi
    if (is_writable($dir)) {
        echo "<p style='color: green;'>[OK] Directory scrivibile: $dir</p>\n";
    } else {
        echo "<p style='color: red;'>[ERROR] Directory NON scrivibile: $dir</p>\n";
    }
}

// Verifica configurazione Stripe
echo "<h3>Verifica Configurazione</h3>\n";

// Carica la configurazione Stripe come fa l'API
try {
    require_once BASEPATH . '/stripe-config.php';
    if (defined('STRIPE_SECRET_KEY') && !empty(STRIPE_SECRET_KEY) && STRIPE_SECRET_KEY !== 'sk_test_TUA_CHIAVE_SEGRETA_SANDBOX') {
        echo "<p style='color: green;'>[OK] Stripe Secret Key configurata: " . substr(STRIPE_SECRET_KEY, 0, 12) . "...</p>\n";
    } else {
        echo "<p style='color: red;'>[ERROR] Stripe Secret Key NON configurata o usa valore di default</p>\n";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>[ERROR] Errore caricamento Stripe config: " . $e->getMessage() . "</p>\n";
}

if (defined('BASE_URL') && !empty(BASE_URL)) {
    echo "<p style='color: green;'>[OK] Base URL configurata: " . BASE_URL . "</p>\n";
} else {
    echo "<p style='color: red;'>[ERROR] Base URL NON configurata</p>\n";
}

// Test connessione database
try {
    require_once BASEPATH . '/src/db.php';
    $test_query = db_query("SELECT 1");
    if ($test_query) {
        echo "<p style='color: green;'>[OK] Connessione database OK</p>\n";
        
        // Verifica tabelle gift cards
        $tables_check = db_query("SHOW TABLES LIKE 'gift_cards'");
        if ($tables_check && $tables_check->num_rows > 0) {
            echo "<p style='color: green;'>[OK] Tabella gift_cards esistente</p>\n";
        } else {
            echo "<p style='color: red;'>[ERROR] Tabella gift_cards NON trovata</p>\n";
            echo "<p>Esegui le query SQL per creare le tabelle!</p>\n";
        }
        
        $usage_check = db_query("SHOW TABLES LIKE 'gift_card_usage'");
        if ($usage_check && $usage_check->num_rows > 0) {
            echo "<p style='color: green;'>[OK] Tabella gift_card_usage esistente</p>\n";
        } else {
            echo "<p style='color: red;'>[ERROR] Tabella gift_card_usage NON trovata</p>\n";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>[ERROR] Errore connessione database: " . $e->getMessage() . "</p>\n";
}

echo "<h3>Test Email</h3>\n";
try {
    require_once BASEPATH . '/src/email/EmailManager.php';
    $emailManager = new EmailManager();
    echo "<p style='color: green;'>[OK] EmailManager caricato correttamente</p>\n";
    
    // Verifica template
    $template_path = BASEPATH . '/src/email/templates/gift_card_confirmation.html';
    if (file_exists($template_path)) {
        echo "<p style='color: green;'>[OK] Template gift_card_confirmation.html trovato</p>\n";
    } else {
        echo "<p style='color: red;'>[ERROR] Template gift_card_confirmation.html NON trovato</p>\n";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>[ERROR] Errore EmailManager: " . $e->getMessage() . "</p>\n";
}

echo "<p><strong>Setup completato!</strong></p>\n";
?>
