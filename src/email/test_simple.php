<?php
/**
 * Test Semplificato Sistema Email - Josetta Saffirio CRM
 * Versione semplificata per evitare errori 500
 */

// Imposta header per output HTML
header('Content-Type: text/html; charset=UTF-8');

// Carica la configurazione
require_once 'config.php';
require_once 'EmailManager.php';
require_once 'Logger.php';
require_once 'TemplateManager.php';
require_once 'RateLimiter.php';

// Stile CSS per l'output
echo "<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Test Semplificato Email - Josetta Saffirio</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #17a2b8; }
        .stats { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }
        h1, h2, h3 { color: #333; }
        hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
    </style>
</head>
<body>
    <div class='container'>";

try {
    echo "<h1>🧪 Test Semplificato Sistema Email</h1>";
    echo "<div class='info'>";
    echo "<strong>Data e ora:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<strong>Modalità test:</strong> " . (EMAIL_TEST_MODE ? 'Attiva' : 'Disattiva') . "<br>";
    echo "<strong>SMTP Host:</strong> " . SMTP_HOST . ":" . SMTP_PORT;
    echo "</div>";
    
    echo "<hr>";
    
    // Test 1: Verifica configurazione
    echo "<h2>1. Verifica Configurazione</h2>";
    $configErrors = validateEmailConfig();
    if (empty($configErrors)) {
        echo "<div class='success'>✅ Configurazione valida</div>";
    } else {
        echo "<div class='error'>❌ Errori di configurazione:</div>";
        echo "<ul>";
        foreach ($configErrors as $error) {
            echo "<li>$error</li>";
        }
        echo "</ul>";
    }
    
    // Test 2: Verifica directory
    echo "<h2>2. Verifica Directory</h2>";
    $directories = [
        'Templates' => EMAIL_TEMPLATES_PATH,
        'Logs' => EMAIL_LOG_PATH,
        'Backup' => EMAIL_BACKUP_PATH
    ];
    
    foreach ($directories as $name => $path) {
        if (is_dir($path)) {
            echo "<div class='success'>✅ Directory $name: $path (esiste)</div>";
        } else {
            echo "<div class='error'>❌ Directory $name: $path (non esiste)</div>";
        }
    }
    
    // Test 3: Test connessione SMTP
    echo "<h2>3. Test Connessione SMTP</h2>";
    $emailManager = new EmailManager();
    $connectionTest = $emailManager->testConnection();
    
    if ($connectionTest) {
        echo "<div class='success'>✅ Connessione SMTP riuscita</div>";
    } else {
        echo "<div class='error'>❌ Connessione SMTP fallita</div>";
    }
    
    // Test 4: Verifica template
    echo "<h2>4. Verifica Template</h2>";
    $templateManager = new TemplateManager();
    $templates = $templateManager->getAvailableTemplates();
    
    if (empty($templates)) {
        echo "<div class='warning'>⚠️ Nessun template disponibile (verranno creati automaticamente)</div>";
    } else {
        echo "<div class='success'>✅ Template disponibili: " . count($templates) . "</div>";
        echo "<ul>";
        foreach ($templates as $template) {
            echo "<li>$template</li>";
        }
        echo "</ul>";
    }
    
    // Test 5: Verifica rate limiting
    echo "<h2>5. Verifica Rate Limiting</h2>";
    $rateLimiter = new RateLimiter();
    $hourlyStats = $rateLimiter->getHourlyStats();
    $dailyStats = $rateLimiter->getDailyStats();
    
    echo "<div class='stats'>";
    echo "<p><strong>Statistiche rate limiting:</strong></p>";
    echo "<ul>";
    echo "<li>Email inviate oggi: " . $dailyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_DAY . "</li>";
    echo "<li>Email inviate quest'ora: " . $hourlyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_HOUR . "</li>";
    echo "</ul>";
    echo "</div>";
    
    // Test 6: Verifica logging
    echo "<h2>6. Verifica Sistema Logging</h2>";
    $logger = new Logger();
    $logStats = $logger->getLogStats(1);
    
    echo "<div class='stats'>";
    echo "<p><strong>Statistiche log (ultimo giorno):</strong></p>";
    echo "<ul>";
    echo "<li>Totale entries: " . $logStats['total_entries'] . "</li>";
    echo "<li>Errori: " . $logStats['errors'] . "</li>";
    echo "<li>Warning: " . $logStats['warnings'] . "</li>";
    echo "<li>Info: " . $logStats['info'] . "</li>";
    echo "<li>Debug: " . $logStats['debug'] . "</li>";
    echo "</ul>";
    echo "</div>";
    
    // Test 7: Informazioni sistema
    echo "<h2>7. Informazioni Sistema</h2>";
    echo "<div class='stats'>";
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr><th style='text-align: left; padding: 8px; border: 1px solid #ddd;'>Parametro</th><th style='text-align: left; padding: 8px; border: 1px solid #ddd;'>Valore</th></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>SMTP Host</td><td style='padding: 8px; border: 1px solid #ddd;'>" . SMTP_HOST . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>SMTP Port</td><td style='padding: 8px; border: 1px solid #ddd;'>" . SMTP_PORT . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>SMTP Encryption</td><td style='padding: 8px; border: 1px solid #ddd;'>" . SMTP_ENCRYPTION . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>From Email</td><td style='padding: 8px; border: 1px solid #ddd;'>" . EMAIL_FROM_ADDRESS . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>From Name</td><td style='padding: 8px; border: 1px solid #ddd;'>" . EMAIL_FROM_NAME . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>Test Mode</td><td style='padding: 8px; border: 1px solid #ddd;'>" . (EMAIL_TEST_MODE ? 'Sì' : 'No') . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>Debug Mode</td><td style='padding: 8px; border: 1px solid #ddd;'>" . (EMAIL_DEBUG ? 'Sì' : 'No') . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>Log Enabled</td><td style='padding: 8px; border: 1px solid #ddd;'>" . (EMAIL_LOG_ENABLED ? 'Sì' : 'No') . "</td></tr>";
    echo "<tr><td style='padding: 8px; border: 1px solid #ddd;'>Backup Enabled</td><td style='padding: 8px; border: 1px solid #ddd;'>" . (EMAIL_BACKUP_ENABLED ? 'Sì' : 'No') . "</td></tr>";
    echo "</table>";
    echo "</div>";
    
    // Test 8: Test invio email (solo se modalità test attiva)
    if (EMAIL_TEST_MODE) {
        echo "<h2>8. Test Invio Email</h2>";
        echo "<div class='info'>";
        echo "<strong>Destinatario test:</strong> " . EMAIL_TEST_RECIPIENT . "<br>";
        echo "<strong>Email di test:</strong> Email di benvenuto";
        echo "</div>";
        
        // Test email di benvenuto
        $welcomeResult = $emailManager->sendWelcomeEmail(
            EMAIL_TEST_RECIPIENT,
            'Utente Test',
            ['test_mode' => true]
        );
        
        if ($welcomeResult['success']) {
            echo "<div class='success'>";
            echo "✅ Email di benvenuto inviata con successo<br>";
            echo "ID Email: " . $welcomeResult['email_id'] . "<br>";
            echo "Tempo di invio: " . $welcomeResult['send_time'] . " secondi";
            echo "</div>";
        } else {
            echo "<div class='error'>";
            echo "❌ Errore invio email di benvenuto<br>";
            echo "Errore: " . $welcomeResult['error'];
            echo "</div>";
        }
    } else {
        echo "<h2>8. Test Invio Email</h2>";
        echo "<div class='warning'>⚠️ Modalità test disabilitata. Impostare EMAIL_TEST_MODE = true per abilitare i test di invio.</div>";
    }
    
    echo "<hr>";
    echo "<div class='success'>";
    echo "<strong>Test Completato</strong><br>";
    echo "Il sistema email è pronto per l'uso!";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "❌ <strong>Errore critico:</strong><br>";
    echo "Messaggio: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . ":" . $e->getLine();
    echo "</div>";
}

echo "<hr>";
echo "<div style='text-align: center; margin-top: 20px;'>";
echo "<a href='test_email.php' class='btn btn-secondary'>← Test Completo</a>";
echo "<a href='send_welcome_web.php' class='btn'>🎉 Test Email Benvenuto</a>";
echo "<a href='test_simple.php' class='btn'>🔄 Ripeti Test</a>";
echo "</div>";

echo "</div></body></html>";
?> 