<?php
/**
 * RateLimiter - Gestione rate limiting per il sistema email
 */

require_once __DIR__ . '/config.php';

class RateLimiter {
    
    private $logPath;
    
    public function __construct() {
        $this->logPath = EMAIL_LOG_PATH;
        
        // Crea directory log se non esiste
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0755, true);
        }
    }
    
    /**
     * Verifica se il rate limit è superato
     */
    public function checkLimit($email) {
        $hourlyLimit = EMAIL_RATE_LIMIT_PER_HOUR;
        $dailyLimit = EMAIL_RATE_LIMIT_PER_DAY;
        
        // Verifica limite orario
        if ($this->getHourlyCount($email) >= $hourlyLimit) {
            return false;
        }
        
        // Verifica limite giornaliero
        if ($this->getDailyCount($email) >= $dailyLimit) {
            return false;
        }
        
        // Registra l'invio
        $this->logEmail($email);
        
        return true;
    }
    
    /**
     * Ottiene il conteggio orario per un'email
     */
    private function getHourlyCount($email) {
        $hourlyFile = $this->logPath . 'rate_limit_hourly_' . date('Y-m-d-H') . '.json';
        
        if (!file_exists($hourlyFile)) {
            return 0;
        }
        
        $data = json_decode(file_get_contents($hourlyFile), true);
        
        return $data[$email] ?? 0;
    }
    
    /**
     * Ottiene il conteggio giornaliero per un'email
     */
    private function getDailyCount($email) {
        $dailyFile = $this->logPath . 'rate_limit_daily_' . date('Y-m-d') . '.json';
        
        if (!file_exists($dailyFile)) {
            return 0;
        }
        
        $data = json_decode(file_get_contents($dailyFile), true);
        
        return $data[$email] ?? 0;
    }
    
    /**
     * Registra l'invio di un'email
     */
    private function logEmail($email) {
        $timestamp = time();
        
        // Aggiorna conteggio orario
        $this->updateHourlyCount($email, $timestamp);
        
        // Aggiorna conteggio giornaliero
        $this->updateDailyCount($email, $timestamp);
    }
    
    /**
     * Aggiorna il conteggio orario
     */
    private function updateHourlyCount($email, $timestamp) {
        $hourlyFile = $this->logPath . 'rate_limit_hourly_' . date('Y-m-d-H') . '.json';
        
        $data = [];
        if (file_exists($hourlyFile)) {
            $data = json_decode(file_get_contents($hourlyFile), true) ?? [];
        }
        
        if (!isset($data[$email])) {
            $data[$email] = 0;
        }
        
        $data[$email]++;
        
        file_put_contents($hourlyFile, json_encode($data));
    }
    
    /**
     * Aggiorna il conteggio giornaliero
     */
    private function updateDailyCount($email, $timestamp) {
        $dailyFile = $this->logPath . 'rate_limit_daily_' . date('Y-m-d') . '.json';
        
        $data = [];
        if (file_exists($dailyFile)) {
            $data = json_decode(file_get_contents($dailyFile), true) ?? [];
        }
        
        if (!isset($data[$email])) {
            $data[$email] = 0;
        }
        
        $data[$email]++;
        
        file_put_contents($dailyFile, json_encode($data));
    }
    
    /**
     * Ottiene le statistiche del rate limiting
     */
    public function getStats($email = null) {
        $stats = [
            'hourly' => [],
            'daily' => [],
            'total_hourly' => 0,
            'total_daily' => 0
        ];
        
        // Statistiche orarie
        $hourlyFile = $this->logPath . 'rate_limit_hourly_' . date('Y-m-d-H') . '.json';
        if (file_exists($hourlyFile)) {
            $hourlyData = json_decode(file_get_contents($hourlyFile), true) ?? [];
            $stats['hourly'] = $hourlyData;
            $stats['total_hourly'] = array_sum($hourlyData);
        }
        
        // Statistiche giornaliere
        $dailyFile = $this->logPath . 'rate_limit_daily_' . date('Y-m-d') . '.json';
        if (file_exists($dailyFile)) {
            $dailyData = json_decode(file_get_contents($dailyFile), true) ?? [];
            $stats['daily'] = $dailyData;
            $stats['total_daily'] = array_sum($dailyData);
        }
        
        // Filtra per email specifica se richiesto
        if ($email) {
            $stats['hourly'] = [$email => $stats['hourly'][$email] ?? 0];
            $stats['daily'] = [$email => $stats['daily'][$email] ?? 0];
            $stats['total_hourly'] = $stats['hourly'][$email];
            $stats['total_daily'] = $stats['daily'][$email];
        }
        
        return $stats;
    }
    
    /**
     * Pulisce i file di rate limiting vecchi
     */
    public function cleanup() {
        // Pulisce file orari vecchi (più di 24 ore)
        $hourlyFiles = glob($this->logPath . 'rate_limit_hourly_*.json');
        foreach ($hourlyFiles as $file) {
            $fileTime = filemtime($file);
            if (time() - $fileTime > 24 * 60 * 60) {
                unlink($file);
            }
        }
        
        // Pulisce file giornalieri vecchi (più di 7 giorni)
        $dailyFiles = glob($this->logPath . 'rate_limit_daily_*.json');
        foreach ($dailyFiles as $file) {
            $fileTime = filemtime($file);
            if (time() - $fileTime > 7 * 24 * 60 * 60) {
                unlink($file);
            }
        }
    }
    
    /**
     * Resetta il rate limit per un'email specifica
     */
    public function resetLimit($email) {
        // Resetta conteggio orario
        $hourlyFile = $this->logPath . 'rate_limit_hourly_' . date('Y-m-d-H') . '.json';
        if (file_exists($hourlyFile)) {
            $data = json_decode(file_get_contents($hourlyFile), true) ?? [];
            unset($data[$email]);
            file_put_contents($hourlyFile, json_encode($data));
        }
        
        // Resetta conteggio giornaliero
        $dailyFile = $this->logPath . 'rate_limit_daily_' . date('Y-m-d') . '.json';
        if (file_exists($dailyFile)) {
            $data = json_decode(file_get_contents($dailyFile), true) ?? [];
            unset($data[$email]);
            file_put_contents($dailyFile, json_encode($data));
        }
    }
    
    /**
     * Verifica se un'email è bloccata
     */
    public function isBlocked($email) {
        return !$this->checkLimit($email);
    }
    
    /**
     * Ottiene il tempo rimanente prima del reset
     */
    public function getTimeUntilReset($email) {
        $hourlyCount = $this->getHourlyCount($email);
        $dailyCount = $this->getDailyCount($email);
        
        $hourlyLimit = EMAIL_RATE_LIMIT_PER_HOUR;
        $dailyLimit = EMAIL_RATE_LIMIT_PER_DAY;
        
        if ($hourlyCount >= $hourlyLimit) {
            // Reset orario tra 1 ora
            $nextHour = strtotime('+1 hour');
            return $nextHour - time();
        }
        
        if ($dailyCount >= $dailyLimit) {
            // Reset giornaliero domani
            $nextDay = strtotime('tomorrow');
            return $nextDay - time();
        }
        
        return 0; // Non bloccato
    }
}
?> 