<?php
/**
 * Test Email System - Josetta Saffirio CRM
 * 
 * Script per testare il sistema email centralizzato
 */

// Carica le configurazioni
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/EmailManager.php';

// Inizializza il sistema email
$emailManager = new EmailManager();

echo "<h1>Test Sistema Email - Josetta Saffirio CRM</h1>\n";
echo "<p>Data e ora: " . date('Y-m-d H:i:s') . "</p>\n";

// Test 1: Verifica configurazione
echo "<h2>1. Verifica Configurazione</h2>\n";
$configErrors = validateEmailConfig();
if (empty($configErrors)) {
    echo "<p style='color: green;'>✅ Configurazione valida</p>\n";
} else {
    echo "<p style='color: red;'>❌ Errori di configurazione:</p>\n";
    echo "<ul>\n";
    foreach ($configErrors as $error) {
        echo "<li style='color: red;'>$error</li>\n";
    }
    echo "</ul>\n";
}

// Test 2: Verifica connessione SMTP
echo "<h2>2. Test Connessione SMTP</h2>\n";
$connectionTest = $emailManager->testConnection();
if ($connectionTest) {
    echo "<p style='color: green;'>✅ Connessione SMTP riuscita</p>\n";
} else {
    echo "<p style='color: red;'>❌ Errore connessione SMTP</p>\n";
    echo "<p>Errore: " . $emailManager->getLastError() . "</p>\n";
}

// Test 3: Verifica template
echo "<h2>3. Verifica Template</h2>\n";
$templateManager = new TemplateManager();
$templates = $templateManager->listTemplates();
echo "<p>Template disponibili: " . count($templates) . "</p>\n";
if (!empty($templates)) {
    echo "<ul>\n";
    foreach ($templates as $template) {
        echo "<li>$template</li>\n";
    }
    echo "</ul>\n";
}

// Test 4: Test invio email (solo se non in produzione)
if (EMAIL_TEST_MODE) {
    echo "<h2>4. Test Invio Email</h2>\n";
    
    // Test email di benvenuto
    $welcomeResult = $emailManager->sendWelcomeEmail(
        EMAIL_TEST_RECIPIENT,
        'Utente Test',
        ['test_mode' => true]
    );
    
    if ($welcomeResult['success']) {
        echo "<p style='color: green;'>✅ Email di benvenuto inviata con successo</p>\n";
        echo "<p>ID Email: " . $welcomeResult['email_id'] . "</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Errore invio email di benvenuto</p>\n";
        echo "<p>Errore: " . $welcomeResult['error'] . "</p>\n";
    }
    
    // Test email di conferma prenotazione
    $bookingData = [
        'id' => 'TEST-001',
        'event_title' => 'Degustazione Vini Test',
        'booking_date' => '2024-01-15',
        'guests_count' => 2,
        'total_amount' => '120.00',
        'event_location' => 'Cantina Josetta Saffirio',
        'event_time' => '18:00',
        'user_name' => 'Utente Test'
    ];
    
    $bookingResult = $emailManager->sendBookingConfirmationEmail(
        EMAIL_TEST_RECIPIENT,
        $bookingData
    );
    
    if ($bookingResult['success']) {
        echo "<p style='color: green;'>✅ Email conferma prenotazione inviata con successo</p>\n";
        echo "<p>ID Email: " . $bookingResult['email_id'] . "</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Errore invio email conferma prenotazione</p>\n";
        echo "<p>Errore: " . $bookingResult['error'] . "</p>\n";
    }
} else {
    echo "<h2>4. Test Invio Email</h2>\n";
    echo "<p style='color: orange;'>⚠️ Modalità test disabilitata. Impostare EMAIL_TEST_MODE = true per abilitare i test di invio.</p>\n";
}

// Test 5: Verifica rate limiting
echo "<h2>5. Verifica Rate Limiting</h2>\n";
$rateLimiter = new RateLimiter();
$hourlyStats = $rateLimiter->getHourlyStats();
$dailyStats = $rateLimiter->getDailyStats();
echo "<p>Statistiche rate limiting:</p>\n";
echo "<ul>\n";
echo "<li>Totale orario: " . $hourlyStats['count'] . "</li>\n";
echo "<li>Totale giornaliero: " . $dailyStats['count'] . "</li>\n";
echo "<li>Limite orario: " . EMAIL_RATE_LIMIT_PER_HOUR . "</li>\n";
echo "<li>Limite giornaliero: " . EMAIL_RATE_LIMIT_PER_DAY . "</li>\n";
echo "</ul>\n";

// Test 6: Verifica logging
echo "<h2>6. Verifica Sistema Logging</h2>\n";
$logger = new Logger();
$logStats = $logger->getLogStats(1);
echo "<p>Statistiche log (ultimo giorno):</p>\n";
echo "<ul>\n";
echo "<li>Totale entries: " . $logStats['total_entries'] . "</li>\n";
echo "<li>Errori: " . $logStats['errors'] . "</li>\n";
echo "<li>Warning: " . $logStats['warnings'] . "</li>\n";
echo "<li>Info: " . $logStats['info'] . "</li>\n";
echo "<li>Debug: " . $logStats['debug'] . "</li>\n";
echo "</ul>\n";

// Test 7: Informazioni sistema
echo "<h2>7. Informazioni Sistema</h2>\n";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
echo "<tr><th>Parametro</th><th>Valore</th></tr>\n";
echo "<tr><td>SMTP Host</td><td>" . SMTP_HOST . "</td></tr>\n";
echo "<tr><td>SMTP Port</td><td>" . SMTP_PORT . "</td></tr>\n";
echo "<tr><td>SMTP Encryption</td><td>" . SMTP_ENCRYPTION . "</td></tr>\n";
echo "<tr><td>From Email</td><td>" . EMAIL_FROM_ADDRESS . "</td></tr>\n";
echo "<tr><td>From Name</td><td>" . EMAIL_FROM_NAME . "</td></tr>\n";
echo "<tr><td>Test Mode</td><td>" . (EMAIL_TEST_MODE ? 'Sì' : 'No') . "</td></tr>\n";
echo "<tr><td>Debug Mode</td><td>" . (EMAIL_DEBUG ? 'Sì' : 'No') . "</td></tr>\n";
echo "<tr><td>Log Enabled</td><td>" . (EMAIL_LOG_ENABLED ? 'Sì' : 'No') . "</td></tr>\n";
echo "<tr><td>Backup Enabled</td><td>" . (EMAIL_BACKUP_ENABLED ? 'Sì' : 'No') . "</td></tr>\n";
echo "</table>\n";

// Test 8: Verifica directory
echo "<h2>8. Verifica Directory</h2>\n";
$directories = [
    'Templates' => EMAIL_TEMPLATES_PATH,
    'Logs' => EMAIL_LOG_PATH,
    'Backup' => EMAIL_BACKUP_PATH
];

foreach ($directories as $name => $path) {
    if (is_dir($path)) {
        echo "<p style='color: green;'>✅ Directory $name: $path (esiste)</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Directory $name: $path (non esiste)</p>\n";
    }
}

echo "<h2>Test Completato</h2>\n";
echo "<p>Il sistema email è pronto per l'uso!</p>\n";

// Funzione per pulire i dati di test
function cleanupTestData() {
    $emailManager = new EmailManager();
    $rateLimiter = new RateLimiter();
    $logger = new Logger();
    
    // Pulisce backup vecchi
    $emailManager->cleanupOldBackups();
    
    // Pulisce rate limiting
    $rateLimiter->cleanup();
    
    // Pulisce log vecchi
    $logger->cleanupOldLogs();
}

// Pulisce i dati di test se richiesto
if (isset($_GET['cleanup']) && $_GET['cleanup'] === '1') {
    echo "<h2>Pulizia Dati Test</h2>\n";
    cleanupTestData();
    echo "<p style='color: green;'>✅ Pulizia completata</p>\n";
}

echo "<hr>\n";
echo "<p><a href='?cleanup=1'>Pulisci dati di test</a> | <a href='test_email.php'>Ricarica test</a></p>\n";
?> 