<?php
/**
 * ApiLogger - Logging semplice su file per le API pubbliche
 */

// Percorso base del progetto
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
}

class ApiLogger {
    private static function ensureDir(string $channel): string {
        $base = BASEPATH . '/src/logs/api/' . $channel . '/';
        if (!is_dir($base)) {
            @mkdir($base, 0755, true);
        }
        return $base;
    }

    private static function filePath(string $channel): string {
        $dir = self::ensureDir($channel);
        return $dir . 'api_' . $channel . '_' . date('Y-m-d') . '.log';
    }

    /**
     * Scrive una riga di log in formato JSON line
     */
    public static function log(string $channel, string $level, string $message, array $context = []): void {
        try {
            $entry = [
                'timestamp' => date('Y-m-d H:i:s'),
                'level' => strtoupper($level),
                'channel' => $channel,
                'message' => $message,
                'context' => $context,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                'method' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
                'uri' => $_SERVER['REQUEST_URI'] ?? '',
                'host' => $_SERVER['HTTP_HOST'] ?? ''
            ];

            $line = json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            @file_put_contents(self::filePath($channel), $line, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // Fallback minimo
            error_log('ApiLogger error: ' . $e->getMessage());
        }
    }
}

