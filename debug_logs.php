<?php
/**
 * Debug Logs Viewer
 * 
 * Pagina per visualizzare i log di debug e errori
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Gestisce le azioni sui log
if ($_POST['action'] ?? '' === 'clear_logs') {
    if (file_exists(LOG_FILE)) {
        unlink(LOG_FILE);
        log_info("Log file cleared manually");
    }
    header('Location: debug_logs.php');
    exit;
}

if ($_POST['action'] ?? '' === 'test_logging') {
    log_debug("Test debug message", ['test' => true, 'timestamp' => time()]);
    log_info("Test info message", ['test' => true]);
    log_warning("Test warning message", ['test' => true]);
    log_error("Test error message", ['test' => true]);
    log_registration('test@example.com', false, 'Test error');
    log_wine_club_error('test', 'Test error', ['test' => true]);
    header('Location: debug_logs.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Logs - Josetta Saffirio</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: #A39067;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .controls {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
        }
        .btn {
            background: #A39067;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 10px;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #8a7a5a;
        }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .log-container {
            padding: 20px;
            max-height: 600px;
            overflow-y: auto;
        }
        .log-entry {
            margin: 5px 0;
            padding: 8px;
            border-radius: 4px;
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            font-size: 12px;
            line-height: 1.4;
        }
        .log-entry.error {
            background: #ffebee;
            border-left: 4px solid #f44336;
            color: #c62828;
        }
        .log-entry.warning {
            background: #fff8e1;
            border-left: 4px solid #ff9800;
            color: #ef6c00;
        }
        .log-entry.info {
            background: #e8f5e8;
            border-left: 4px solid #4caf50;
            color: #2e7d32;
        }
        .log-entry.debug {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            color: #1565c0;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 20px;
            background: #f8f9fa;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #A39067;
        }
        .stat-label {
            color: #666;
            margin-top: 5px;
        }
        .no-logs {
            text-align: center;
            padding: 40px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Debug Logs Viewer</h1>
            <p>Monitoraggio errori e debug del sistema</p>
        </div>
        
        <div class="controls">
            <a href="debug_logs.php" class="btn">🔄 Refresh</a>
            <a href="wine-club.php" class="btn">🍷 Wine Club</a>
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="test_logging">
                <button type="submit" class="btn">🧪 Test Logging</button>
            </form>
            <form method="POST" style="display: inline;" onsubmit="return confirm('Sei sicuro di voler cancellare tutti i log?')">
                <input type="hidden" name="action" value="clear_logs">
                <button type="submit" class="btn btn-danger">🗑️ Clear Logs</button>
            </form>
        </div>
        
        <?php
        // Statistiche dei log
        $log_file = LOG_FILE;
        $log_stats = [
            'total_lines' => 0,
            'errors' => 0,
            'warnings' => 0,
            'info' => 0,
            'debug' => 0
        ];
        
        if (file_exists($log_file)) {
            $lines = file($log_file);
            $log_stats['total_lines'] = count($lines);
            
            foreach ($lines as $line) {
                if (strpos($line, '[ERROR]') !== false) $log_stats['errors']++;
                elseif (strpos($line, '[WARNING]') !== false) $log_stats['warnings']++;
                elseif (strpos($line, '[INFO]') !== false) $log_stats['info']++;
                elseif (strpos($line, '[DEBUG]') !== false) $log_stats['debug']++;
            }
        }
        ?>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $log_stats['total_lines']; ?></div>
                <div class="stat-label">Total Logs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #f44336;"><?php echo $log_stats['errors']; ?></div>
                <div class="stat-label">Errors</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ff9800;"><?php echo $log_stats['warnings']; ?></div>
                <div class="stat-label">Warnings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #4caf50;"><?php echo $log_stats['info']; ?></div>
                <div class="stat-label">Info</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #2196f3;"><?php echo $log_stats['debug']; ?></div>
                <div class="stat-label">Debug</div>
            </div>
        </div>
        
        <div class="log-container">
            <?php if (file_exists($log_file) && filesize($log_file) > 0): ?>
                <?php
                $log_content = read_log(100); // Ultime 100 righe
                $lines = explode("\n", $log_content);
                
                foreach (array_reverse($lines) as $line):
                    if (empty(trim($line))) continue;
                    
                    $class = 'log-entry';
                    if (strpos($line, '[ERROR]') !== false) $class .= ' error';
                    elseif (strpos($line, '[WARNING]') !== false) $class .= ' warning';
                    elseif (strpos($line, '[INFO]') !== false) $class .= ' info';
                    elseif (strpos($line, '[DEBUG]') !== false) $class .= ' debug';
                ?>
                    <div class="<?php echo $class; ?>">
                        <?php echo htmlspecialchars($line); ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-logs">
                    <h3>📝 Nessun log disponibile</h3>
                    <p>I log appariranno qui quando ci saranno errori o eventi da tracciare.</p>
                    <p>Prova a fare una registrazione nel Wine Club per generare dei log.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-refresh ogni 30 secondi
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
