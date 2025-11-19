<?php
/**
 * View Logs - Visualizzatore log in tempo reale
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$log_file = $_GET['file'] ?? 'api_debug';
$lines = (int)($_GET['lines'] ?? 100);

$log_files = [
    'api_debug' => 'logs/api_debug.log',
    'api_errors' => 'logs/api_errors.log',
    'password_resets' => 'logs/password_resets.log',
    'user_deletions' => 'logs/user_deletions.log'
];

$log_path = __DIR__ . '/' . ($log_files[$log_file] ?? 'logs/api_debug.log');
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Viewer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
        }
        
        .header {
            background: #2d2d2d;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.5rem;
            color: #4ec9b0;
        }
        
        .controls {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            background: #0e639c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .btn:hover {
            background: #1177bb;
        }
        
        .btn-danger {
            background: #d16969;
        }
        
        .btn-danger:hover {
            background: #e07a7a;
        }
        
        .log-selector {
            background: #2d2d2d;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .log-selector label {
            color: #d4d4d4;
            margin-right: 10px;
        }
        
        .log-selector select {
            padding: 8px;
            background: #3c3c3c;
            color: #d4d4d4;
            border: 1px solid #555;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .log-container {
            background: #2d2d2d;
            border: 1px solid #3c3c3c;
            border-radius: 8px;
            padding: 20px;
            overflow-x: auto;
        }
        
        .log-line {
            margin-bottom: 4px;
            line-height: 1.6;
        }
        
        .log-line.error {
            color: #f48771;
        }
        
        .log-line.success {
            color: #4ec9b0;
        }
        
        .log-line.warning {
            color: #dcdcaa;
        }
        
        .empty {
            color: #858585;
            text-align: center;
            padding: 40px;
        }
        
        .timestamp {
            color: #608b4e;
        }
        
        .info {
            background: #264f78;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📋 Log Viewer</h1>
        <div class="controls">
            <button class="btn" onclick="location.reload()">🔄 Aggiorna</button>
            <a href="users_management.php" class="btn">← Torna agli Utenti</a>
            <?php if (file_exists($log_path)): ?>
                <button class="btn btn-danger" onclick="if(confirm('Vuoi cancellare questo log?')) clearLog('<?php echo $log_file; ?>')">🗑️ Cancella Log</button>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="info">
        👀 Auto-refresh ogni 5 secondi | 📁 File: <strong><?php echo htmlspecialchars($log_path); ?></strong> | 
        📊 Ultime <strong><?php echo $lines; ?></strong> righe
    </div>
    
    <div class="log-selector">
        <label for="logFile">Seleziona Log:</label>
        <select id="logFile" onchange="changeLog(this.value)">
            <option value="api_debug" <?php echo $log_file === 'api_debug' ? 'selected' : ''; ?>>API Debug</option>
            <option value="api_errors" <?php echo $log_file === 'api_errors' ? 'selected' : ''; ?>>API Errors</option>
            <option value="password_resets" <?php echo $log_file === 'password_resets' ? 'selected' : ''; ?>>Password Resets</option>
            <option value="user_deletions" <?php echo $log_file === 'user_deletions' ? 'selected' : ''; ?>>User Deletions</option>
        </select>
        
        <label for="lineCount" style="margin-left: 20px;">Numero righe:</label>
        <select id="lineCount" onchange="changeLines(this.value)">
            <option value="50" <?php echo $lines === 50 ? 'selected' : ''; ?>>50</option>
            <option value="100" <?php echo $lines === 100 ? 'selected' : ''; ?>>100</option>
            <option value="200" <?php echo $lines === 200 ? 'selected' : ''; ?>>200</option>
            <option value="500" <?php echo $lines === 500 ? 'selected' : ''; ?>>500</option>
        </select>
    </div>
    
    <div class="log-container">
        <?php
        if (file_exists($log_path)) {
            $content = file_get_contents($log_path);
            
            if (empty(trim($content))) {
                echo '<div class="empty">📭 Log vuoto</div>';
            } else {
                $log_lines = explode("\n", $content);
                $log_lines = array_filter($log_lines); // Rimuovi righe vuote
                $log_lines = array_slice($log_lines, -$lines); // Prendi le ultime N righe
                
                foreach ($log_lines as $line) {
                    $class = '';
                    if (stripos($line, 'error') !== false || stripos($line, 'fail') !== false) {
                        $class = 'error';
                    } elseif (stripos($line, 'success') !== false || stripos($line, 'complete') !== false) {
                        $class = 'success';
                    } elseif (stripos($line, 'warning') !== false) {
                        $class = 'warning';
                    }
                    
                    // Evidenzia timestamp
                    $line = preg_replace('/\[(.*?)\]/', '<span class="timestamp">[$1]</span>', $line);
                    
                    echo '<div class="log-line ' . $class . '">' . $line . '</div>';
                }
            }
        } else {
            echo '<div class="empty">📂 File log non trovato<br><small>Il file verrà creato automaticamente quando ci saranno log da registrare</small></div>';
        }
        ?>
    </div>
    
    <script>
        function changeLog(logFile) {
            window.location.href = `?file=${logFile}&lines=<?php echo $lines; ?>`;
        }
        
        function changeLines(lines) {
            window.location.href = `?file=<?php echo $log_file; ?>&lines=${lines}`;
        }
        
        function clearLog(logFile) {
            fetch('api/clear_log.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({log_file: logFile})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
        
        // Auto-refresh ogni 5 secondi
        setTimeout(() => location.reload(), 5000);
    </script>
</body>
</html>

