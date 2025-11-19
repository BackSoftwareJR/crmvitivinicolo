<?php
/**
 * API per ricerca AJAX abbonamenti
 */

define('BASEPATH', dirname(__DIR__, 2));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

header('Content-Type: application/json');

try {
    $search = db_escape($_GET['search'] ?? '');
    $status = db_escape($_GET['status'] ?? 'all');
    
    $where_conditions = [];
    
    if ($status !== 'all') {
        $where_conditions[] = "s.status = '$status'";
    }
    
    if (!empty($search)) {
        $where_conditions[] = "(s.subscription_number LIKE '%$search%' OR u.email LIKE '%$search%' OR u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%')";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Verifica se la colonna approval_status esiste
    $approval_status_exists = false;
    try {
        $check_column = db_fetch_assoc("SHOW COLUMNS FROM subscriptions LIKE 'approval_status'");
        $approval_status_exists = !empty($check_column);
    } catch (Exception $e) {
        $approval_status_exists = false;
    }
    
    // Se cerchiamo abbonamenti attivi, filtra anche per approval_status se esiste
    if ($status === 'active' && $approval_status_exists) {
        if (strpos($where_clause, 'WHERE') !== false) {
            $where_clause .= " AND s.approval_status = 'approved'";
        } else {
            $where_clause = "WHERE s.approval_status = 'approved'";
        }
    }
    
    $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.phone
            FROM subscriptions s 
            LEFT JOIN users u ON s.user_id = u.id 
            $where_clause
            ORDER BY s.created_at DESC 
            LIMIT 50";
    
    $subscriptions = db_fetch_all($sql);
    
    echo json_encode([
        'success' => true,
        'subscriptions' => $subscriptions
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

