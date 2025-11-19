<?php
/**
 * Logger Module
 * 
 * Sistema di logging centralizzato per debug e errori
 * 
 * @version 1.0
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
}

// Definisce il percorso del file di log
define('LOG_FILE', BASEPATH . '/logs/error.log');

// Crea la directory logs se non esiste
if (!file_exists(BASEPATH . '/logs')) {
    mkdir(BASEPATH . '/logs', 0755, true);
}

/**
 * Scrive un messaggio nel file di log
 * 
 * @param string $message Messaggio da loggare
 * @param string $level Livello del log (INFO, WARNING, ERROR, DEBUG)
 * @param array $context Contesto aggiuntivo
 */
function write_log($message, $level = 'INFO', $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    // Formatta il messaggio
    $log_message = "[$timestamp] [$level] [$ip] $message";
    
    // Aggiungi il contesto se presente
    if (!empty($context)) {
        $log_message .= " | Context: " . json_encode($context);
    }
    
    // Aggiungi user agent per debug
    if ($level === 'DEBUG') {
        $log_message .= " | UA: " . substr($user_agent, 0, 100);
    }
    
    $log_message .= PHP_EOL;
    
    // Scrive nel file di log
    file_put_contents(LOG_FILE, $log_message, FILE_APPEND | LOCK_EX);
}

/**
 * Log di debug
 */
function log_debug($message, $context = []) {
    write_log($message, 'DEBUG', $context);
}

/**
 * Log di informazione
 */
function log_info($message, $context = []) {
    write_log($message, 'INFO', $context);
}

/**
 * Log di warning
 */
function log_warning($message, $context = []) {
    write_log($message, 'WARNING', $context);
}

/**
 * Log di errore
 */
function log_error($message, $context = []) {
    write_log($message, 'ERROR', $context);
}

/**
 * Log di registrazione utente
 */
function log_registration($email, $success, $error = null) {
    $context = [
        'email' => $email,
        'success' => $success,
        'error' => $error,
        'timestamp' => time()
    ];
    
    if ($success) {
        log_info("User registration successful", $context);
    } else {
        log_error("User registration failed", $context);
    }
}

/**
 * Log di login utente
 */
function log_login($email, $success, $error = null) {
    $context = [
        'email' => $email,
        'success' => $success,
        'error' => $error,
        'timestamp' => time()
    ];
    
    if ($success) {
        log_info("User login successful", $context);
    } else {
        log_warning("User login failed", $context);
    }
}

/**
 * Log di errori database
 */
function log_db_error($query, $error, $params = []) {
    $context = [
        'query' => $query,
        'error' => $error,
        'params' => $params,
        'timestamp' => time()
    ];
    
    log_error("Database error", $context);
}

/**
 * Log di errori Wine Club
 */
function log_wine_club_error($action, $error, $data = []) {
    $context = [
        'action' => $action,
        'error' => $error,
        'data' => $data,
        'timestamp' => time()
    ];
    
    log_error("Wine Club error: $action", $context);
}

/**
 * Pulisce i log più vecchi di X giorni
 */
function clean_old_logs($days = 7) {
    $log_file = LOG_FILE;
    
    if (file_exists($log_file)) {
        $file_time = filemtime($log_file);
        $cutoff_time = time() - ($days * 24 * 60 * 60);
        
        if ($file_time < $cutoff_time) {
            unlink($log_file);
            log_info("Old log file cleaned");
        }
    }
}

/**
 * Legge le ultime N righe del log
 */
function read_log($lines = 50) {
    $log_file = LOG_FILE;
    
    if (!file_exists($log_file)) {
        return "Log file not found";
    }
    
    $file = file($log_file);
    $last_lines = array_slice($file, -$lines);
    
    return implode('', $last_lines);
}

/**
 * Mostra il log in formato HTML
 */
function show_log_html($lines = 100) {
    $log_content = read_log($lines);
    $lines = explode("\n", $log_content);
    
    echo "<div style='background: #1e1e1e; color: #f8f8f2; padding: 20px; border-radius: 8px; font-family: monospace; font-size: 12px; max-height: 600px; overflow-y: auto;'>";
    
    foreach ($lines as $line) {
        if (empty(trim($line))) continue;
        
        $color = '#f8f8f2'; // Default
        
        if (strpos($line, '[ERROR]') !== false) {
            $color = '#ff6b6b';
        } elseif (strpos($line, '[WARNING]') !== false) {
            $color = '#ffd93d';
        } elseif (strpos($line, '[INFO]') !== false) {
            $color = '#6bcf7f';
        } elseif (strpos($line, '[DEBUG]') !== false) {
            $color = '#4dabf7';
        }
        
        echo "<div style='color: $color; margin: 2px 0;'>" . htmlspecialchars($line) . "</div>";
    }
    
    echo "</div>";
}
?>
