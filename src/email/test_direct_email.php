<?php
/**
 * Test Invio Email Diretto - Josetta Saffirio CRM
 * Versione semplificata per testare l'invio email
 */

// Imposta header per output HTML
header('Content-Type: text/html; charset=UTF-8');

// Carica la configurazione
require_once 'config.php';
require_once 'Logger.php';

// Stile CSS per l'output
echo "<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Test Email Diretto - Josetta Saffirio</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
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
    echo "<h1>📧 Test Invio Email Diretto</h1>";
    echo "<div class='info'>";
    echo "<strong>Data e ora:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<strong>Destinatario:</strong> jrovera05@gmail.com<br>";
    echo "<strong>SMTP Host:</strong> " . SMTP_HOST . ":" . SMTP_PORT;
    echo "</div>";
    
    echo "<hr>";
    
    // Test 1: Verifica configurazione
    echo "<h2>1. Verifica Configurazione</h2>";
    echo "<div class='debug'>";
    echo "<strong>SMTP Host:</strong> " . SMTP_HOST . "<br>";
    echo "<strong>SMTP Port:</strong> " . SMTP_PORT . "<br>";
    echo "<strong>SMTP Encryption:</strong> " . SMTP_ENCRYPTION . "<br>";
    echo "<strong>From Email:</strong> " . EMAIL_FROM_ADDRESS . "<br>";
    echo "<strong>From Name:</strong> " . EMAIL_FROM_NAME . "<br>";
    echo "<strong>Reply To:</strong> " . EMAIL_REPLY_TO . "<br>";
    echo "<strong>PHP mail() function:</strong> " . (function_exists('mail') ? 'Disponibile' : 'Non disponibile');
    echo "</div>";
    
    // Test 2: Email semplice HTML
    echo "<h2>2. Test Email Semplice HTML</h2>";
    
    $to = 'jrovera05@gmail.com';
    $subject = 'Test Email Diretto - ' . date('Y-m-d H:i:s');
    
    $htmlMessage = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Test Email</title>
    </head>
    <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
        <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: #C9A961; color: white; padding: 20px; text-align: center;">
                <h1>🍷 Josetta Saffirio</h1>
                <p>Test Email Diretto</p>
            </div>
            
            <div style="padding: 20px; background: #f9f9f9;">
                <h2>Ciao!</h2>
                <p>Questo è un test di invio email diretto dal sistema Josetta Saffirio CRM.</p>
                
                <p><strong>Dettagli del test:</strong></p>
                <ul>
                    <li>Data e ora: ' . date('Y-m-d H:i:s') . '</li>
                    <li>SMTP Host: ' . SMTP_HOST . '</li>
                    <li>From: ' . EMAIL_FROM_ADDRESS . '</li>
                    <li>To: ' . $to . '</li>
                </ul>
                
                <p>Se ricevi questa email, il sistema di invio funziona correttamente!</p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . BASE_URL . '" style="display: inline-block; padding: 12px 24px; background: #C9A961; color: white; text-decoration: none; border-radius: 5px;">Visita il Sito</a>
                </div>
            </div>
            
            <div style="background: #4A3A5A; color: white; padding: 15px; text-align: center; font-size: 12px;">
                <p>© ' . date('Y') . ' Josetta Saffirio. Tutti i diritti riservati.</p>
            </div>
        </div>
    </body>
    </html>';
    
    $textMessage = "Ciao!

Questo è un test di invio email diretto dal sistema Josetta Saffirio CRM.

Dettagli del test:
- Data e ora: " . date('Y-m-d H:i:s') . "
- SMTP Host: " . SMTP_HOST . "
- From: " . EMAIL_FROM_ADDRESS . "
- To: " . $to . "

Se ricevi questa email, il sistema di invio funziona correttamente!

Visita il sito: " . BASE_URL . "

© " . date('Y') . " Josetta Saffirio. Tutti i diritti riservati.";
    
    $headers = [
        'From: ' . EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>',
        'Reply-To: ' . EMAIL_REPLY_TO,
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'X-Mailer: Josetta Saffirio CRM Email System',
        'X-Priority: 1',
        'X-Auto-Response-Suppress: All'
    ];
    
    echo "<div class='debug'>";
    echo "<strong>Headers:</strong><br>";
    echo "<pre>" . implode("\n", $headers) . "</pre>";
    echo "</div>";
    
    // Invio email
    $startTime = microtime(true);
    $result = mail($to, $subject, $htmlMessage, implode("\r\n", $headers));
    $sendTime = round(microtime(true) - $startTime, 3);
    
    if ($result) {
        echo "<div class='success'>";
        echo "✅ Email inviata con successo!<br>";
        echo "Tempo di invio: " . $sendTime . " secondi<br>";
        echo "Destinatario: " . $to;
        echo "</div>";
    } else {
        echo "<div class='error'>";
        echo "❌ Errore nell'invio dell'email<br>";
        echo "Tempo di invio: " . $sendTime . " secondi";
        echo "</div>";
    }
    
    // Test 3: Email di testo semplice
    echo "<h2>3. Test Email Testo Semplice</h2>";
    
    $textSubject = 'Test Email Testo - ' . date('Y-m-d H:i:s');
    $simpleTextMessage = "Test email di testo semplice da Josetta Saffirio CRM.

Data: " . date('Y-m-d H:i:s') . "
From: " . EMAIL_FROM_ADDRESS . "
To: " . $to . "

Questo è un test di invio email in formato testo semplice.";

    $textHeaders = [
        'From: ' . EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>',
        'Reply-To: ' . EMAIL_REPLY_TO,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: Josetta Saffirio CRM Email System'
    ];
    
    $textResult = mail($to, $textSubject, $simpleTextMessage, implode("\r\n", $textHeaders));
    
    if ($textResult) {
        echo "<div class='success'>✅ Email di testo inviata con successo!</div>";
    } else {
        echo "<div class='error'>❌ Errore nell'invio dell'email di testo</div>";
    }
    
    // Test 4: Verifica log
    echo "<h2>4. Verifica Log</h2>";
    $logger = new Logger();
    $logFile = EMAIL_LOG_PATH . 'email_' . date('Y-m-d') . '.log';
    
    if (file_exists($logFile)) {
        echo "<div class='success'>✅ File log trovato</div>";
        echo "<div class='debug'>";
        echo "<strong>Ultimi 5 log:</strong><br>";
        $logLines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $recentLogs = array_slice($logLines, -5);
        foreach ($recentLogs as $log) {
            echo htmlspecialchars($log) . "<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='warning'>⚠️ File log non trovato</div>";
    }
    
    echo "<hr>";
    echo "<div class='info'>";
    echo "<strong>Test Completato</strong><br>";
    echo "Controlla la tua email jrovera05@gmail.com per verificare se hai ricevuto i messaggi di test.";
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
echo "<a href='debug_email.php' class='btn'>🔍 Debug Completo</a>";
echo "<a href='test_direct_email.php' class='btn'>🔄 Ripeti Test</a>";
echo "</div>";

echo "</div></body></html>";
?> 