<?php
/**
 * Script per invio email di benvenuto - Josetta Saffirio CRM
 * Test email a jrovera05@gmail.com
 */

// Carica la configurazione
require_once 'config.php';
require_once 'EmailManager.php';
require_once 'Logger.php';
require_once 'TemplateManager.php';
require_once 'RateLimiter.php';

// Inizializza il logger
$logger = new Logger();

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
    
    echo "<h2>🎉 Invio Email di Benvenuto</h2>\n";
    echo "<p><strong>Destinatario:</strong> jrovera05@gmail.com</p>\n";
    echo "<p><strong>Data e ora:</strong> " . date('Y-m-d H:i:s') . "</p>\n";
    echo "<hr>\n";
    
    // Invia l'email di benvenuto
    $result = $emailManager->sendWelcomeEmail(
        'jrovera05@gmail.com',
        $userData['name'],
        $userData
    );
    
    if ($result['success']) {
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
        echo "✅ <strong>Email inviata con successo!</strong><br>\n";
        echo "ID Email: " . $result['email_id'] . "<br>\n";
        echo "Tempo di invio: " . $result['send_time'] . " secondi\n";
        echo "</div>\n";
        
        // Log del successo
        $logger->info('Email di benvenuto inviata con successo', [
            'recipient' => 'jrovera05@gmail.com',
            'email_id' => $result['email_id'],
            'send_time' => $result['send_time']
        ]);
        
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
        echo "❌ <strong>Errore nell'invio dell'email:</strong><br>\n";
        echo "Errore: " . $result['error'] . "\n";
        echo "</div>\n";
        
        // Log dell'errore
        $logger->error('Errore nell\'invio email di benvenuto', [
            'recipient' => 'jrovera05@gmail.com',
            'error' => $result['error']
        ]);
    }
    
    // Mostra statistiche
    echo "<hr>\n";
    echo "<h3>📊 Statistiche</h3>\n";
    
    // Rate limiting
    $rateLimiter = new RateLimiter();
    $hourlyStats = $rateLimiter->getHourlyStats();
    $dailyStats = $rateLimiter->getDailyStats();
    
    echo "<p><strong>Rate Limiting:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Email inviate oggi: " . $dailyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_DAY . "</li>\n";
    echo "<li>Email inviate quest'ora: " . $hourlyStats['count'] . " / " . EMAIL_RATE_LIMIT_PER_HOUR . "</li>\n";
    echo "</ul>\n";
    
    // Log recenti
    $logFile = EMAIL_LOG_PATH . 'email_' . date('Y-m-d') . '.log';
    if (file_exists($logFile)) {
        $logLines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recentLogs = array_slice($logLines, -5); // Ultimi 5 log
        
        echo "<p><strong>Log recenti:</strong></p>\n";
        echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; font-size: 12px;'>\n";
        foreach ($recentLogs as $log) {
            echo htmlspecialchars($log) . "<br>\n";
        }
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>\n";
    echo "❌ <strong>Errore critico:</strong><br>\n";
    echo "Messaggio: " . $e->getMessage() . "<br>\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "</div>\n";
    
    // Log dell'errore critico
    $logger->error('Errore critico nell\'invio email di benvenuto', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}

echo "<hr>\n";
echo "<p><em>Test completato alle " . date('Y-m-d H:i:s') . "</em></p>\n";
echo "<p><a href='test_email.php'>← Torna al test generale</a></p>\n";
?> 