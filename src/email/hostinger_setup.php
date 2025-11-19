<?php
/**
 * Configurazione Hostinger per Sistema Email - Josetta Saffirio CRM
 * 
 * Questo file verifica e configura il sistema email per Hostinger
 */

// Carica le configurazioni
require_once __DIR__ . '/config.php';

echo "<h1>Configurazione Hostinger - Sistema Email Josetta Saffirio</h1>\n";
echo "<p>Data e ora: " . date('Y-m-d H:i:s') . "</p>\n";

// Verifica configurazione Hostinger
echo "<h2>1. Verifica Configurazione Hostinger</h2>\n";

$hostingerConfig = [
    'SMTP_HOST' => SMTP_HOST,
    'SMTP_PORT' => SMTP_PORT,
    'SMTP_ENCRYPTION' => SMTP_ENCRYPTION,
    'SMTP_USERNAME' => SMTP_USERNAME,
    'EMAIL_FROM_ADDRESS' => EMAIL_FROM_ADDRESS
];

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>\n";
echo "<tr><th>Parametro</th><th>Valore</th><th>Stato</th></tr>\n";

foreach ($hostingerConfig as $param => $value) {
    $status = '✅ OK';
    $statusColor = 'green';
    
    if ($param === 'SMTP_HOST' && $value !== 'smtp.hostinger.com') {
        $status = '❌ Errore';
        $statusColor = 'red';
    }
    
    if ($param === 'SMTP_PORT' && $value !== 465) {
        $status = '❌ Errore';
        $statusColor = 'red';
    }
    
    if ($param === 'SMTP_ENCRYPTION' && $value !== 'ssl') {
        $status = '❌ Errore';
        $statusColor = 'red';
    }
    
    if ($param === 'SMTP_USERNAME' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        $status = '❌ Errore';
        $statusColor = 'red';
    }
    
    echo "<tr>";
    echo "<td><strong>$param</strong></td>";
    echo "<td>$value</td>";
    echo "<td style='color: $statusColor;'>$status</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Verifica estensioni PHP necessarie
echo "<h2>2. Verifica Estensioni PHP</h2>\n";

$requiredExtensions = [
    'openssl' => 'Crittografia SSL/TLS',
    'json' => 'Gestione JSON',
    'mbstring' => 'Gestione stringhe multibyte',
    'fileinfo' => 'Informazioni file'
];

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>\n";
echo "<tr><th>Estensione</th><th>Descrizione</th><th>Stato</th></tr>\n";

foreach ($requiredExtensions as $extension => $description) {
    $loaded = extension_loaded($extension);
    $status = $loaded ? '✅ Caricata' : '❌ Non caricata';
    $statusColor = $loaded ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><strong>$extension</strong></td>";
    echo "<td>$description</td>";
    echo "<td style='color: $statusColor;'>$status</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Verifica funzioni PHP necessarie
echo "<h2>3. Verifica Funzioni PHP</h2>\n";

$requiredFunctions = [
    'mail' => 'Funzione mail() nativa',
    'file_put_contents' => 'Scrittura file',
    'file_get_contents' => 'Lettura file',
    'json_encode' => 'Codifica JSON',
    'json_decode' => 'Decodifica JSON',
    'filter_var' => 'Validazione email',
    'mkdir' => 'Creazione directory'
];

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>\n";
echo "<tr><th>Funzione</th><th>Descrizione</th><th>Stato</th></tr>\n";

foreach ($requiredFunctions as $function => $description) {
    $exists = function_exists($function);
    $status = $exists ? '✅ Disponibile' : '❌ Non disponibile';
    $statusColor = $exists ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><strong>$function()</strong></td>";
    echo "<td>$description</td>";
    echo "<td style='color: $statusColor;'>$status</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Verifica permessi directory
echo "<h2>4. Verifica Permessi Directory</h2>\n";

$directories = [
    'Templates' => EMAIL_TEMPLATES_PATH,
    'Logs' => EMAIL_LOG_PATH,
    'Backup' => EMAIL_BACKUP_PATH
];

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>\n";
echo "<tr><th>Directory</th><th>Percorso</th><th>Esiste</th><th>Scrivibile</th></tr>\n";

foreach ($directories as $name => $path) {
    $exists = is_dir($path);
    $writable = is_writable($path);
    
    $existsStatus = $exists ? '✅ Sì' : '❌ No';
    $writableStatus = $writable ? '✅ Sì' : '❌ No';
    
    $existsColor = $exists ? 'green' : 'red';
    $writableColor = $writable ? 'green' : 'red';
    
    echo "<tr>";
    echo "<td><strong>$name</strong></td>";
    echo "<td>$path</td>";
    echo "<td style='color: $existsColor;'>$existsStatus</td>";
    echo "<td style='color: $writableColor;'>$writableStatus</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Verifica configurazione PHP
echo "<h2>5. Verifica Configurazione PHP</h2>\n";

$phpSettings = [
    'max_execution_time' => 'Tempo massimo esecuzione',
    'memory_limit' => 'Limite memoria',
    'upload_max_filesize' => 'Dimensione massima upload',
    'post_max_size' => 'Dimensione massima POST',
    'allow_url_fopen' => 'Permetti fopen URL'
];

echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>\n";
echo "<tr><th>Impostazione</th><th>Descrizione</th><th>Valore</th><th>Stato</th></tr>\n";

foreach ($phpSettings as $setting => $description) {
    $value = ini_get($setting);
    
    $status = '✅ OK';
    $statusColor = 'green';
    
    if ($setting === 'max_execution_time' && $value < 30) {
        $status = '⚠️ Basso';
        $statusColor = 'orange';
    }
    
    if ($setting === 'memory_limit' && intval($value) < 128) {
        $status = '⚠️ Basso';
        $statusColor = 'orange';
    }
    
    if ($setting === 'upload_max_filesize' && intval($value) < 5) {
        $status = '⚠️ Basso';
        $statusColor = 'orange';
    }
    
    echo "<tr>";
    echo "<td><strong>$setting</strong></td>";
    echo "<td>$description</td>";
    echo "<td>$value</td>";
    echo "<td style='color: $statusColor;'>$status</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Test connessione SMTP
echo "<h2>6. Test Connessione SMTP Hostinger</h2>\n";

try {
    // Test base con mail()
    $testSubject = 'Test SMTP Hostinger - ' . date('Y-m-d H:i:s');
    $testMessage = 'Questo è un test del sistema email Josetta Saffirio CRM tramite SMTP Hostinger.';
    $testHeaders = 'From: ' . EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>' . "\r\n";
    $testHeaders .= 'Reply-To: ' . EMAIL_REPLY_TO . "\r\n";
    $testHeaders .= 'Content-Type: text/plain; charset=UTF-8' . "\r\n";
    
    if (EMAIL_TEST_MODE) {
        $testTo = EMAIL_TEST_RECIPIENT;
    } else {
        $testTo = 'test@example.com'; // Email di test sicura
    }
    
    $testResult = mail($testTo, $testSubject, $testMessage, $testHeaders);
    
    if ($testResult) {
        echo "<p style='color: green;'>✅ Test connessione SMTP riuscito</p>\n";
        echo "<p>Email di test inviata a: $testTo</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Test connessione SMTP fallito</p>\n";
        echo "<p>Verifica la configurazione SMTP in config.php</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Errore durante il test SMTP: " . $e->getMessage() . "</p>\n";
}

// Raccomandazioni
echo "<h2>7. Raccomandazioni per Hostinger</h2>\n";

echo "<div style='background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;'>\n";
echo "<h3>Configurazione Consigliata</h3>\n";
echo "<ul>\n";
echo "<li><strong>Email:</strong> Usa sempre noreply@josettasaffirio.backsoftware.it per le email automatiche</li>\n";
echo "<li><strong>Rate Limiting:</strong> Rispetta i limiti di Hostinger (100 email/ora, 1000/giorno)</li>\n";
echo "<li><strong>Template:</strong> Usa template HTML responsive per migliorare la deliverability</li>\n";
echo "<li><strong>Logging:</strong> Mantieni i log abilitati per il monitoraggio</li>\n";
echo "<li><strong>Backup:</strong> Abilita il backup delle email per audit</li>\n";
echo "<li><strong>Test:</strong> Usa sempre la modalità test durante lo sviluppo</li>\n";
echo "</ul>\n";
echo "</div>\n";

// Configurazione cron job
echo "<h2>8. Configurazione Cron Job (Opzionale)</h2>\n";

echo "<div style='background-color: #e7f3ff; padding: 20px; border-radius: 8px; margin-bottom: 20px;'>\n";
echo "<h3>Cron Job per Pulizia Automatica</h3>\n";
echo "<p>Aggiungi questo cron job per la pulizia automatica:</p>\n";
echo "<pre style='background-color: #f4f4f4; padding: 10px; border-radius: 4px;'>\n";
echo "# Pulizia log e backup ogni giorno alle 2:00 AM\n";
echo "0 2 * * * php " . realpath(__DIR__ . '/cleanup.php') . "\n";
echo "</pre>\n";
echo "</div>\n";

// Link utili
echo "<h2>9. Link Utili</h2>\n";
echo "<ul>\n";
echo "<li><a href='test_email.php' target='_blank'>Test Completo Sistema Email</a></li>\n";
echo "<li><a href='integration_example.php' target='_blank'>Esempi di Integrazione</a></li>\n";
echo "<li><a href='README.md' target='_blank'>Documentazione Completa</a></li>\n";
echo "</ul>\n";

echo "<hr>\n";
echo "<p><strong>Sistema Email Josetta Saffirio CRM - Configurato per Hostinger</strong></p>\n";
echo "<p>Versione: 1.0.0 | Data: " . date('Y-m-d') . "</p>\n";
?> 