<?php
/**
 * API Endpoint - Export Logs
 * Esporta i log di accesso in formato CSV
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

try {
    // Ottieni parametri dalla query string
    $start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
    $end_date = $_GET['end_date'] ?? date('Y-m-d');
    $type = $_GET['type'] ?? 'all'; // all, success, failed
    
    // Validazione date
    if (!strtotime($start_date) || !strtotime($end_date)) {
        throw new Exception('Date non valide');
    }
    
    // Query per i log
    $where_conditions = ["DATE(login_time) BETWEEN ? AND ?"];
    $params = [$start_date, $end_date];
    
    if ($type === 'success') {
        $where_conditions[] = "success = 1";
    } elseif ($type === 'failed') {
        $where_conditions[] = "success = 0";
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $stmt = $pdo->prepare("
        SELECT 
            ll.login_time,
            ll.email,
            ll.ip_address,
            ll.success,
            ll.message,
            CONCAT(u.first_name, ' ', u.last_name) as user_name
        FROM login_logs ll
        LEFT JOIN users u ON ll.user_id = u.id
        WHERE $where_clause
        ORDER BY ll.login_time DESC
    ");
    
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Prepara il CSV
    $filename = "logs_" . date('Y-m-d_H-i-s') . ".csv";
    
    // Imposta header per download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    
    // Output BOM per UTF-8
    echo "\xEF\xBB\xBF";
    
    // Apri output stream
    $output = fopen('php://output', 'w');
    
    // Header CSV
    fputcsv($output, [
        'Data e Ora',
        'Email',
        'Nome Utente',
        'IP Address',
        'Successo',
        'Messaggio'
    ], ';');
    
    // Dati CSV
    foreach ($logs as $log) {
        fputcsv($output, [
            $log['login_time'],
            $log['email'],
            $log['user_name'] ?: 'N/A',
            $log['ip_address'],
            $log['success'] ? 'Sì' : 'No',
            $log['message'] ?: ''
        ], ';');
    }
    
    fclose($output);
    
    // Log dell'esportazione
    log_performance('api_export_logs', 'success', json_encode([
        'start_date' => $start_date,
        'end_date' => $end_date,
        'type' => $type,
        'total_records' => count($logs)
    ]));
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API export_logs: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Errore nell\'esportazione dei log',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 