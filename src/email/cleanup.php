<?php
/**
 * Cleanup Automatico - Sistema Email Josetta Saffirio CRM
 * 
 * Script per la pulizia automatica di log e backup vecchi
 * Da eseguire tramite cron job
 */

// Carica le configurazioni
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/EmailManager.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/RateLimiter.php';

// Inizializza le classi
$emailManager = new EmailManager();
$logger = new Logger();
$rateLimiter = new RateLimiter();

// Log dell'inizio della pulizia
$logger->info("Inizio pulizia automatica sistema email");

echo "=== Pulizia Automatica Sistema Email Josetta Saffirio ===\n";
echo "Data e ora: " . date('Y-m-d H:i:s') . "\n\n";

// 1. Pulizia backup email vecchi
echo "1. Pulizia backup email...\n";
$backupFiles = glob(EMAIL_BACKUP_PATH . 'email_*.json');
$backupDeleted = 0;

foreach ($backupFiles as $file) {
    $fileTime = filemtime($file);
    $daysOld = (time() - $fileTime) / (24 * 60 * 60);
    
    if ($daysOld > EMAIL_BACKUP_RETENTION_DAYS) {
        if (unlink($file)) {
            $backupDeleted++;
            echo "  - Rimosso: " . basename($file) . " (" . round($daysOld, 1) . " giorni)\n";
        } else {
            echo "  - Errore rimozione: " . basename($file) . "\n";
        }
    }
}

echo "  Backup rimossi: $backupDeleted\n\n";

// 2. Pulizia log vecchi
echo "2. Pulizia log vecchi...\n";
$logFiles = glob(EMAIL_LOG_PATH . 'email_*.log');
$logDeleted = 0;

foreach ($logFiles as $file) {
    $fileTime = filemtime($file);
    $daysOld = (time() - $fileTime) / (24 * 60 * 60);
    
    if ($daysOld > 30) { // Mantieni log per 30 giorni
        if (unlink($file)) {
            $logDeleted++;
            echo "  - Rimosso: " . basename($file) . " (" . round($daysOld, 1) . " giorni)\n";
        } else {
            echo "  - Errore rimozione: " . basename($file) . "\n";
        }
    }
}

echo "  Log rimossi: $logDeleted\n\n";

// 3. Pulizia file di configurazione log
echo "3. Pulizia log configurazione...\n";
$configLogFiles = glob(EMAIL_LOG_PATH . 'config_*.log');
$configLogDeleted = 0;

foreach ($configLogFiles as $file) {
    $fileTime = filemtime($file);
    $daysOld = (time() - $fileTime) / (24 * 60 * 60);
    
    if ($daysOld > 7) { // Mantieni log configurazione per 7 giorni
        if (unlink($file)) {
            $configLogDeleted++;
            echo "  - Rimosso: " . basename($file) . " (" . round($daysOld, 1) . " giorni)\n";
        } else {
            echo "  - Errore rimozione: " . basename($file) . "\n";
        }
    }
}

echo "  Log configurazione rimossi: $configLogDeleted\n\n";

// 4. Pulizia rate limiting
echo "4. Pulizia rate limiting...\n";
$rateLimitDeleted = 0;

// Pulizia file orari vecchi (più di 24 ore)
$hourlyFiles = glob(EMAIL_LOG_PATH . 'rate_limit_hourly_*.json');
foreach ($hourlyFiles as $file) {
    $fileTime = filemtime($file);
    if (time() - $fileTime > 24 * 60 * 60) {
        if (unlink($file)) {
            $rateLimitDeleted++;
            echo "  - Rimosso: " . basename($file) . "\n";
        }
    }
}

// Pulizia file giornalieri vecchi (più di 7 giorni)
$dailyFiles = glob(EMAIL_LOG_PATH . 'rate_limit_daily_*.json');
foreach ($dailyFiles as $file) {
    $fileTime = filemtime($file);
    if (time() - $fileTime > 7 * 24 * 60 * 60) {
        if (unlink($file)) {
            $rateLimitDeleted++;
            echo "  - Rimosso: " . basename($file) . "\n";
        }
    }
}

echo "  File rate limiting rimossi: $rateLimitDeleted\n\n";

// 5. Pulizia directory temporanee
echo "5. Pulizia directory temporanee...\n";
$tempFiles = glob(EMAIL_LOG_PATH . 'temp_*');
$tempDeleted = 0;

foreach ($tempFiles as $file) {
    $fileTime = filemtime($file);
    if (time() - $fileTime > 60 * 60) { // Rimuovi file temporanei più vecchi di 1 ora
        if (unlink($file)) {
            $tempDeleted++;
            echo "  - Rimosso: " . basename($file) . "\n";
        }
    }
}

echo "  File temporanei rimossi: $tempDeleted\n\n";

// 6. Verifica spazio disco
echo "6. Verifica spazio disco...\n";
$logDirSize = 0;
$backupDirSize = 0;

// Calcola dimensione directory log
$logFiles = glob(EMAIL_LOG_PATH . '*');
foreach ($logFiles as $file) {
    if (is_file($file)) {
        $logDirSize += filesize($file);
    }
}

// Calcola dimensione directory backup
$backupFiles = glob(EMAIL_BACKUP_PATH . '*');
foreach ($backupFiles as $file) {
    if (is_file($file)) {
        $backupDirSize += filesize($file);
    }
}

$logDirSizeMB = round($logDirSize / (1024 * 1024), 2);
$backupDirSizeMB = round($backupDirSize / (1024 * 1024), 2);

echo "  Dimensione directory log: {$logDirSizeMB} MB\n";
echo "  Dimensione directory backup: {$backupDirSizeMB} MB\n";
echo "  Totale spazio utilizzato: " . round(($logDirSize + $backupDirSize) / (1024 * 1024), 2) . " MB\n\n";

// 7. Statistiche finali
echo "7. Statistiche finali...\n";
$totalDeleted = $backupDeleted + $logDeleted + $configLogDeleted + $rateLimitDeleted + $tempDeleted;

echo "  File totali rimossi: $totalDeleted\n";
echo "  Backup rimossi: $backupDeleted\n";
echo "  Log rimossi: $logDeleted\n";
echo "  Log configurazione rimossi: $configLogDeleted\n";
echo "  File rate limiting rimossi: $rateLimitDeleted\n";
echo "  File temporanei rimossi: $tempDeleted\n\n";

// 8. Log del completamento
$logger->info("Pulizia automatica completata", [
    'files_deleted' => $totalDeleted,
    'backup_deleted' => $backupDeleted,
    'logs_deleted' => $logDeleted,
    'config_logs_deleted' => $configLogDeleted,
    'rate_limit_deleted' => $rateLimitDeleted,
    'temp_deleted' => $tempDeleted,
    'log_dir_size_mb' => $logDirSizeMB,
    'backup_dir_size_mb' => $backupDirSizeMB
]);

echo "=== Pulizia Completata ===\n";
echo "Tempo di esecuzione: " . date('Y-m-d H:i:s') . "\n";
echo "File rimossi: $totalDeleted\n";
echo "Spazio liberato: " . round(($logDirSize + $backupDirSize) / (1024 * 1024), 2) . " MB\n";

// Invia notifica amministratore se abilitato
if (EMAIL_BACKUP_ENABLED && $totalDeleted > 0) {
    try {
        $notificationData = [
            'type' => 'cleanup_completed',
            'message' => 'Pulizia automatica sistema email completata',
            'details' => [
                'files_deleted' => $totalDeleted,
                'backup_deleted' => $backupDeleted,
                'logs_deleted' => $logDeleted,
                'space_freed_mb' => round(($logDirSize + $backupDirSize) / (1024 * 1024), 2)
            ]
        ];
        
        // Invia notifica solo se ci sono stati file rimossi
        if ($totalDeleted > 0) {
            $emailManager->sendAdminNotification('admin@josettasaffirio.com', $notificationData);
            echo "Notifica amministratore inviata.\n";
        }
        
    } catch (Exception $e) {
        echo "Errore invio notifica: " . $e->getMessage() . "\n";
    }
}

echo "\nPulizia automatica completata con successo!\n";
?> 