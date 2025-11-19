<?php
/**
 * Debug Email System - Josetta Saffirio CRM
 * Script per debuggare il sistema email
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
    <title>Debug Email System - Josetta Saffirio</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #17a2b8; }
        .debug { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; font-family: monospace; font-size: 12px; }
        h1, h2, h3 { color: #333; }
        hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class='container'>";

try {
    echo "<h1>🔍 Debug Email System</h1>";
    echo "<div class='info'>";
    echo "<strong>Data e ora:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<strong>Modalità test:</strong> " . (EMAIL_TEST_MODE ? 'Attiva' : 'Disattiva') . "<br>";
    echo "<strong>SMTP Host:</strong> " . SMTP_HOST . ":" . SMTP_PORT;
    echo "</div>";
    
    echo "<hr>";
    
    // Test 1: Verifica configurazione PHP
    echo "<h2>1. Configurazione PHP</h2>";
    echo "<div class='debug'>";
    echo "<strong>PHP Version:</strong> " . phpversion() . "<br>";
    echo "<strong>mail() function:</strong> " . (function_exists('mail') ? 'Disponibile' : 'Non disponibile') . "<br>";
    echo "<strong>SMTP settings in php.ini:</strong><br>";
    
    $smtpSettings = [
        'SMTP' => ini_get('SMTP'),
        'smtp_port' => ini_get('smtp_port'),
        'sendmail_from' => ini_get('sendmail_from'),
        'sendmail_path' => ini_get('sendmail_path')
    ];
    
    foreach ($smtpSettings as $setting => $value) {
        echo "  $setting: " . ($value ?: 'Non impostato') . "<br>";
    }
    echo "</div>";
    
    // Test 2: Verifica template
    echo "<h2>2. Verifica Template</h2>";
    $templateManager = new TemplateManager();
    $templates = $templateManager->getAvailableTemplates();
    
    if (empty($templates)) {
        echo "<div class='warning'>⚠️ Nessun template disponibile</div>";
    } else {
        echo "<div class='success'>✅ Template disponibili: " . count($templates) . "</div>";
        echo "<ul>";
        foreach ($templates as $template) {
            echo "<li>$template</li>";
        }
        echo "</ul>";
    }
    
    // Test 3: Verifica contenuto template welcome
    echo "<h2>3. Contenuto Template Welcome</h2>";
    $welcomeTemplatePath = EMAIL_TEMPLATES_PATH . 'welcome.html';
    if (file_exists($welcomeTemplatePath)) {
        echo "<div class='success'>✅ Template welcome.html trovato</div>";
        echo "<div class='debug'>";
        echo "<strong>Contenuto template:</strong><br>";
        echo "<pre>" . htmlspecialchars(file_get_contents($welcomeTemplatePath)) . "</pre>";
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Template welcome.html non trovato</div>";
    }
    
    // Test 4: Test invio email con debug
    echo "<h2>4. Test Invio Email con Debug</h2>";
    
    // Abilita temporaneamente il debug
    define('EMAIL_DEBUG', true);
    
    $emailManager = new EmailManager();
    
    // Test email di benvenuto
    $welcomeResult = $emailManager->sendWelcomeEmail(
        'jrovera05@gmail.com',
        'Utente Test',
        ['test_mode' => true]
    );
    
    echo "<div class='info'>";
    echo "<strong>Risultato invio:</strong><br>";
    echo "<pre>" . print_r($welcomeResult, true) . "</pre>";
    echo "</div>";
    
    if ($welcomeResult['success']) {
        echo "<div class='success'>✅ Email inviata con successo</div>";
    } else {
        echo "<div class='error'>❌ Errore invio email</div>";
        echo "<div class='debug'>";
        echo "<strong>Errore:</strong> " . $welcomeResult['error'];
        echo "</div>";
    }
    
    // Test 5: Verifica log
    echo "<h2>5. Log Recenti</h2>";
    $logFile = EMAIL_LOG_PATH . 'email_' . date('Y-m-d') . '.log';
    if (file_exists($logFile)) {
        echo "<div class='success'>✅ File log trovato</div>";
        echo "<div class='debug'>";
        echo "<strong>Ultimi 10 log:</strong><br>";
        $logLines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recentLogs = array_slice($logLines, -10);
        foreach ($recentLogs as $log) {
            echo htmlspecialchars($log) . "<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='error'>❌ File log non trovato</div>";
    }
    
    // Test 6: Verifica backup
    echo "<h2>6. Backup Email</h2>";
    $backupFiles = glob(EMAIL_BACKUP_PATH . 'email_*.json');
    if (!empty($backupFiles)) {
        echo "<div class='success'>✅ Backup email trovati: " . count($backupFiles) . "</div>";
        $latestBackup = end($backupFiles);
        echo "<div class='debug'>";
        echo "<strong>Ultimo backup:</strong> " . basename($latestBackup) . "<br>";
        echo "<strong>Contenuto:</strong><br>";
        $backupContent = json_decode(file_get_contents($latestBackup), true);
        echo "<pre>" . print_r($backupContent, true) . "</pre>";
        echo "</div>";
    } else {
        echo "<div class='warning'>⚠️ Nessun backup email trovato</div>";
    }
    
    // Test 7: Test diretto mail()
    echo "<h2>7. Test Diretto mail()</h2>";
    $testHeaders = [
        'From: ' . EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>',
        'Reply-To: ' . EMAIL_REPLY_TO,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: Josetta Saffirio CRM Email System'
    ];
    
    $testSubject = 'Test Diretto mail() - ' . date('Y-m-d H:i:s');
    $testMessage = '<html><body><h1>Test Email</h1><p>Questo è un test diretto della funzione mail().</p></body></html>';
    
    $directResult = mail(
        'jrovera05@gmail.com',
        $testSubject,
        $testMessage,
        implode("\r\n", $testHeaders)
    );
    
    if ($directResult) {
        echo "<div class='success'>✅ Test diretto mail() riuscito</div>";
    } else {
        echo "<div class='error'>❌ Test diretto mail() fallito</div>";
    }
    
    echo "<div class='debug'>";
    echo "<strong>Headers inviati:</strong><br>";
    echo "<pre>" . implode("\n", $testHeaders) . "</pre>";
    echo "</div>";
    
    echo "<hr>";
    echo "<div class='info'>";
    echo "<strong>Debug Completato</strong><br>";
    echo "Controlla i risultati sopra per identificare il problema.";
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
echo "<a href='test_simple.php' class='btn btn-secondary'>← Test Semplificato</a>";
echo "<a href='send_welcome_web.php' class='btn'>🎉 Test Email Benvenuto</a>";
echo "<a href='debug_email.php' class='btn'>🔄 Ripeti Debug</a>";
echo "</div>";

echo "</div></body></html>";
?> 