<?php
/**
 * API Endpoint - Backup Status
 * Restituisce lo stato del backup del sistema
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è admin
require_admin_login();

// Imposta header JSON
header('Content-Type: application/json');

try {
    $backup_dir = BASEPATH . '/backups/';
    $backup_info = [];
    
    // Verifica se la directory backup esiste
    if (!is_dir($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }
    
    // Ottieni l'ultimo backup
    $backup_files = glob($backup_dir . '*.sql');
    $last_backup = null;
    $backup_size = 0;
    
    if (!empty($backup_files)) {
        // Trova il file più recente
        $last_backup_file = end($backup_files);
        $last_backup = [
            'file' => basename($last_backup_file),
            'size' => format_bytes(filesize($last_backup_file)),
            'date' => date('Y-m-d H:i:s', filemtime($last_backup_file)),
            'age_days' => floor((time() - filemtime($last_backup_file)) / 86400)
        ];
        
        // Calcola dimensione totale
        foreach ($backup_files as $file) {
            $backup_size += filesize($file);
        }
    }
    
    // Calcola prossimo backup (esempio: ogni giorno alle 2:00)
    $next_backup = date('Y-m-d H:i:s', strtotime('tomorrow 02:00:00'));
    
    // Determina stato backup
    $backup_status = 'unknown';
    if ($last_backup) {
        if ($last_backup['age_days'] <= 1) {
            $backup_status = 'recent';
        } elseif ($last_backup['age_days'] <= 3) {
            $backup_status = 'warning';
        } else {
            $backup_status = 'old';
        }
    } else {
        $backup_status = 'none';
    }
    
    // Informazioni sul backup
    $backup_info = [
        'last_backup' => $last_backup ? $last_backup['date'] : 'Mai',
        'next_backup' => $next_backup,
        'size' => format_bytes($backup_size),
        'status' => $backup_status,
        'total_files' => count($backup_files),
        'backup_dir' => $backup_dir,
        'last_backup_age' => $last_backup ? $last_backup['age_days'] . ' giorni fa' : 'N/A'
    ];
    
    // Log della richiesta
    log_performance('api_backup_status', 'success', json_encode([
        'status' => $backup_status,
        'total_files' => count($backup_files),
        'total_size' => $backup_size
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'backup' => $backup_info
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API backup_status: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel recupero dello stato backup',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
}

/**
 * Formatta bytes in formato leggibile
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
} 