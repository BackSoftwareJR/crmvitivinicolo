<?php
/**
 * API Endpoint - System Status
 * Restituisce lo stato del sistema (CPU, memoria, disco, uptime)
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
    $status = [];
    
    // CPU Usage (solo su Linux/Unix)
    if (function_exists('sys_getloadavg')) {
        $load = sys_getloadavg();
        $status['cpu'] = [
            'load_1min' => round($load[0], 2),
            'load_5min' => round($load[1], 2),
            'load_15min' => round($load[2], 2)
        ];
    } else {
        $status['cpu'] = ['load_1min' => 0, 'load_5min' => 0, 'load_15min' => 0];
    }
    
    // Memory Usage
    if (function_exists('memory_get_usage')) {
        $memory_usage = memory_get_usage(true);
        $memory_peak = memory_get_peak_usage(true);
        $memory_limit = ini_get('memory_limit');
        
        $status['memory'] = [
            'usage' => format_bytes($memory_usage),
            'peak' => format_bytes($memory_peak),
            'limit' => $memory_limit,
            'usage_percent' => calculate_memory_percent($memory_usage, $memory_limit)
        ];
    } else {
        $status['memory'] = ['usage' => 'N/A', 'peak' => 'N/A', 'limit' => 'N/A', 'usage_percent' => 0];
    }
    
    // Disk Usage
    $disk_total = disk_total_space('/');
    $disk_free = disk_free_space('/');
    $disk_used = $disk_total - $disk_free;
    
    $status['disk'] = [
        'total' => format_bytes($disk_total),
        'used' => format_bytes($disk_used),
        'free' => format_bytes($disk_free),
        'usage_percent' => round(($disk_used / $disk_total) * 100, 2)
    ];
    
    // Uptime
    if (file_exists('/proc/uptime')) {
        $uptime_seconds = file_get_contents('/proc/uptime');
        $uptime_seconds = explode(' ', $uptime_seconds)[0];
        $status['uptime'] = format_uptime($uptime_seconds);
    } else {
        $status['uptime'] = 'N/A';
    }
    
    // Database Status
    try {
        $stmt = $pdo->query("SELECT 1");
        $status['database'] = 'connected';
    } catch (Exception $e) {
        $status['database'] = 'error';
        $status['database_error'] = $e->getMessage();
    }
    
    // PHP Info
    $status['php'] = [
        'version' => PHP_VERSION,
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size')
    ];
    
    // Server Info
    $status['server'] = [
        'software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'protocol' => $_SERVER['SERVER_PROTOCOL'] ?? 'Unknown',
        'timezone' => date_default_timezone_get(),
        'current_time' => date('Y-m-d H:i:s')
    ];
    
    // Log della richiesta
    log_performance('api_system_status', 'success', json_encode([
        'cpu_load' => $status['cpu']['load_1min'],
        'memory_percent' => $status['memory']['usage_percent'],
        'disk_percent' => $status['disk']['usage_percent']
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'status' => $status
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API system_status: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel recupero dello stato sistema',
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

/**
 * Calcola la percentuale di utilizzo della memoria
 */
function calculate_memory_percent($usage, $limit) {
    $limit_bytes = return_bytes($limit);
    if ($limit_bytes > 0) {
        return round(($usage / $limit_bytes) * 100, 2);
    }
    return 0;
}

/**
 * Converte stringa di memoria in bytes
 */
function return_bytes($val) {
    $val = trim($val);
    $last = strtolower($val[strlen($val)-1]);
    $val = (int)$val;
    
    switch($last) {
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    }
    
    return $val;
}

/**
 * Formatta uptime in formato leggibile
 */
function format_uptime($seconds) {
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    
    $parts = [];
    if ($days > 0) $parts[] = $days . ' giorni';
    if ($hours > 0) $parts[] = $hours . ' ore';
    if ($minutes > 0) $parts[] = $minutes . ' minuti';
    
    return implode(', ', $parts);
} 