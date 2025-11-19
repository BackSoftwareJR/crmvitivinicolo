<?php
/**
 * API Endpoint - System Logs
 * Restituisce i log di sistema (errori e performance)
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
    // Ottieni parametri dalla query string
    $type = $_GET['type'] ?? 'all'; // all, errors, performance
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    
    // Validazione parametri
    if ($limit < 1 || $limit > 1000) $limit = 50;
    
    $logs = [];
    
    if ($type === 'all' || $type === 'errors') {
        // Ottieni errori di sistema
        $stmt = $pdo->prepare("
            SELECT 
                'error' as type,
                timestamp,
                type as error_type,
                message,
                details
            FROM system_errors
            WHERE DATE(timestamp) BETWEEN ? AND ?
            ORDER BY timestamp DESC
            LIMIT ?
        ");
        $stmt->execute([$start_date, $end_date, $limit]);
        $errors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $logs = array_merge($logs, $errors);
    }
    
    if ($type === 'all' || $type === 'performance') {
        // Ottieni log di performance
        $stmt = $pdo->prepare("
            SELECT 
                'performance' as type,
                timestamp,
                metric as error_type,
                value as message,
                details
            FROM system_performance
            WHERE DATE(timestamp) BETWEEN ? AND ?
            ORDER BY timestamp DESC
            LIMIT ?
        ");
        $stmt->execute([$start_date, $end_date, $limit]);
        $performance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $logs = array_merge($logs, $performance);
    }
    
    // Ordina per timestamp
    usort($logs, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    // Limita il numero di risultati
    $logs = array_slice($logs, 0, $limit);
    
    // Formatta i log per la visualizzazione
    $formatted_logs = [];
    foreach ($logs as $log) {
        $formatted_logs[] = [
            'type' => $log['type'],
            'timestamp' => $log['timestamp'],
            'level' => $log['error_type'],
            'message' => $log['message'],
            'details' => $log['details'] ? json_decode($log['details'], true) : null
        ];
    }
    
    // Log della richiesta
    log_performance('api_system_logs', 'success', json_encode([
        'type' => $type,
        'limit' => $limit,
        'start_date' => $start_date,
        'end_date' => $end_date,
        'total_results' => count($formatted_logs)
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'logs' => $formatted_logs,
        'total' => count($formatted_logs)
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API system_logs: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore nel recupero dei log di sistema',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 