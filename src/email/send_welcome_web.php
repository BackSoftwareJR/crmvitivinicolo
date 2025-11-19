<?php
/**
 * Script Web per invio email di benvenuto - Josetta Saffirio CRM
 * Test email a jrovera05@gmail.com
 * Accessibile via browser
 */

// Imposta header per output HTML
header('Content-Type: text/html; charset=UTF-8');

// Carica la configurazione
require_once 'config.php';
require_once 'EmailManager.php';
require_once 'Logger.php';
require_once 'TemplateManager.php';
require_once 'RateLimiter.php';

// Inizializza il logger
$logger = new Logger();

// Stile CSS per l'output
echo "<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Test Email di Benvenuto - Josetta Saffirio</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #17a2b8; }
        .stats { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .logs { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 12px; max-height: 200px; overflow-y: auto; }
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
    // Inizializza l'EmailManager
    $emailManager = new EmailManager();
    
    // Dati per l'email di benvenuto
    $userData = [
        'name' => 'Utente Test',
        'email' => 'jrovera05@gmail.com',
        'welcome_date' => date('d/m/Y'),
        'login_url' => 'https://josettasaffirio.backsoftware.it/admin/cantina_login.php',
        'support_email' => 'info@josettasaffirio.com',
        'website_url' => 'https://josettasaffirio.com'
    ];
    
    echo "<h1>🎉 Test Email di Benvenuto</h1>";
    echo "<div class='info'>";
    echo "<strong>Destinatario:</strong> jrovera05@gmail.com<br>";
    echo "<strong>Data e ora:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<strong>Modalità test:</strong> " . (EMAIL_TEST_MODE ? 'Attiva' : 'Disattiva');
    echo "</div>";
    
    echo "<hr>";
    
    // Verifica se la modalità test è attiva
    if (!EMAIL_TEST_MODE) {
        echo "<div class='warning'>";
        echo "⚠️ <strong>Attenzione:</strong> La modalità test è disattivata. Abilitare EMAIL_TEST_MODE = true in config.php per procedere.";
        echo "</div>";
        echo "<a href='test_email.php' class='btn btn-secondary'>← Torna al test generale</a>";
        echo "</div></body></html>";
        exit;
    }
    
    // Invia l'email di benvenuto
    $result = $emailManager->sendWelcomeEmail(
        'jrovera05@gmail.com',
        $userData['name'],
        $userData
    );
    
    if ($result['success']) {
        echo "<div class='success'>";
        echo "✅ <strong>Email inviata con successo!</strong><br>";
        echo "ID Email: " . $result['email_id'] . "<br>";
        echo "Tempo di invio: " . $result['send_time'] . " secondi";
        echo "</div>";
        
        // Log del successo
        $logger->info('Email di benvenuto inviata con successo', [
            'recipient' => 'jrovera05@gmail.com',
            'email_id' => $result['email_id'],
            'send_time' => $result['send_time']
        ]);
        
    } else {
        echo "<div class='error'>";
        echo "❌ <strong>Errore nell'invio dell'email:</strong><br>";
        echo "Errore: " . $result['error'];
        echo "</div>";
        
        // Log dell'errore
        $logger->error('Errore nell\'invio email di benvenuto', [
            'recipient' => 'jrovera05@gmail.com',
            'error' => $result['error']
        ]);
    }
    
    // Mostra statistiche
    echo "<hr>";
    echo "<h3>📊 Statistiche</h3>";
    
    // Rate limiting
    $rateLimiter = new RateLimiter();
    $hourlyStats = $rateLimiter->getHourlyStats();
    $dailyStats = $rateLimiter->getDailyStats();
    
    echo "<div class='stats'>";
    echo "<p><strong>Rate Limiting:</strong></p>";
    echo "<ul>";
    echo "<li>Email inviate oggi: " . $dailyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_DAY . "</li>";
    echo "<li>Email inviate quest'ora: " . $hourlyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_HOUR . "</li>";
    echo "</ul>";
    echo "</div>";
    
    // Log recenti
    $logFile = EMAIL_LOG_PATH . 'email_' . date('Y-m-d') . '.log';
    if (file_exists($logFile)) {
        $logLines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recentLogs = array_slice($logLines, -5); // Ultimi 5 log
        
        echo "<p><strong>Log recenti:</strong></p>";
        echo "<div class='logs'>";
        foreach ($recentLogs as $log) {
            echo htmlspecialchars($log) . "<br>";
        }
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "❌ <strong>Errore critico:</strong><br>";
    echo "Messaggio: " . $e->getMessage() . "<br>";
    echo "File: " . $e->getFile() . ":" . $e->getLine();
    echo "</div>";
    
    // Log dell'errore critico
    $logger->error('Errore critico nell\'invio email di benvenuto', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}

echo "<hr>";
echo "<p><em>Test completato alle " . date('Y-m-d H:i:s') . "</em></p>";
echo "<div style='text-align: center; margin-top: 20px;'>";
echo "<a href='test_email.php' class='btn btn-secondary'>← Torna al test generale</a>";
echo "<a href='send_welcome_web.php' class='btn'>🔄 Ripeti test</a>";
echo "</div>";

echo "</div></body></html>";
?> 