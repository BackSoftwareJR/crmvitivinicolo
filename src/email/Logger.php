<?php
/**
 * Logger - Sistema di logging per il sistema email
 */

require_once __DIR__ . '/config.php';

class Logger {
    
    private $logPath;
    private $logLevel;
    
    public function __construct() {
        $this->logPath = EMAIL_LOG_PATH;
        $this->logLevel = EMAIL_LOG_LEVEL;
        
        // Crea directory log se non esiste
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }
    
    /**
     * Log di livello DEBUG
     */
    public function debug($message, $context = []) {
        if ($this->shouldLog('DEBUG')) {
            $this->log('DEBUG', $message, $context);
        }
    }
    
    /**
     * Log di livello INFO
     */
    public function info($message, $context = []) {
        if ($this->shouldLog('INFO')) {
            $this->log('INFO', $message, $context);
        }
    }
    
    /**
     * Log di livello WARNING
     */
    public function warning($message, $context = []) {
        if ($this->shouldLog('WARNING')) {
            $this->log('WARNING', $message, $context);
        }
    }
    
    /**
     * Log di livello ERROR
     */
    public function error($message, $context = []) {
        if ($this->shouldLog('ERROR')) {
            $this->log('ERROR', $message, $context);
        }
    }
    
    /**
     * Verifica se il livello deve essere loggato
     */
    private function shouldLog($level) {
        $levels = [
            'DEBUG' => 1,
            'INFO' => 2,
            'WARNING' => 3,
            'ERROR' => 4
        ];
        
        $currentLevel = $levels[$this->logLevel] ?? 2;
        $messageLevel = $levels[$level] ?? 2;
        
        return $messageLevel >= $currentLevel;
    }
    
    /**
     * Scrive il log
     */
    private function log($level, $message, $context = []) {
        if (!EMAIL_LOG_ENABLED) {
            return;
        }
        
        $logFile = $this->logPath . 'email_' . date('Y-m-d') . '.log';
        
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $logLine = json_encode($logEntry) . PHP_EOL;
        
        file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
        
        // Log anche su error_log se è un errore
        if ($level === 'ERROR') {
            error_log("Email System ERROR: $message - " . json_encode($context));
        }
    }
    
    /**
     * Pulisce i log vecchi
     */
    public function cleanupOldLogs($daysToKeep = 30) {
        $logFiles = glob($this->logPath . 'email_*.log');
        $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);
        
        foreach ($logFiles as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
            }
        }
    }
    
    /**
     * Ottiene le statistiche dei log
     */
    public function getLogStats($days = 7) {
        $stats = [
            'total_entries' => 0,
            'errors' => 0,
            'warnings' => 0,
            'info' => 0,
            'debug' => 0
        ];
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $logFile = $this->logPath . "email_$date.log";
            
            if (file_exists($logFile)) {
                $lines = file($logFile, FILE_IGNORE_NEW_LINES);
                
                foreach ($lines as $line) {
                    $logEntry = json_decode($line, true);
                    if ($logEntry) {
                        $stats['total_entries']++;
                        $level = strtolower($logEntry['level']);
                        if (isset($stats[$level])) {
                            $stats[$level]++;
                        }
                    }
                }
            }
        }
        
        return $stats;
    }
} 