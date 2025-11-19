<?php
/**
 * API - Search Users
 * Ricerca utenti con AJAX per autocompletamento
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione cantina
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorizzato'
    ]);
    exit;
}

header('Content-Type: application/json');

// Leggi input
$search = $_GET['search'] ?? '';
$limit = (int)($_GET['limit'] ?? 50);
$offset = (int)($_GET['offset'] ?? 0);

try {
    $conn = db_connect();
    
    $where_conditions = [];
    $params = [];
    $types = '';
    
    if (!empty($search)) {
        $search_param = '%' . $search . '%';
        $where_conditions[] = "(email LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ?)";
        $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
        $types .= 'sssss';
    }
    
    $where_sql = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Query per contare il totale
    $count_sql = "SELECT COUNT(*) as total FROM users $where_sql";
    $stmt = $conn->prepare($count_sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    
    // Query per ottenere gli utenti (senza subquery per evitare errori)
    $sql = "
        SELECT 
            u.id,
            u.email,
            u.first_name,
            u.last_name,
            u.phone,
            u.role,
            u.wine_club,
            u.wine_club_status,
            u.wine_club_join_date,
            u.is_active,
            u.created_at,
            u.last_login,
            u.referral_source
        FROM users u
        $where_sql
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?
    ";
    
    $stmt = $conn->prepare($sql);
    $limit_params = array_merge($params, [$limit, $offset]);
    $limit_types = $types . 'ii';
    $stmt->bind_param($limit_types, ...$limit_params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $users = [];
    while ($row = $result->fetch_assoc()) {
        // Calcola i conteggi separatamente per evitare errori
        $bookings_count = 0;
        $orders_count = 0;
        $adoptions_count = 0;
        
        try {
            $count_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM experience_bookings WHERE user_id = ?");
            $count_stmt->bind_param('i', $row['id']);
            $count_stmt->execute();
            $bookings_count = (int)$count_stmt->get_result()->fetch_assoc()['cnt'];
        } catch (Exception $e) {}
        
        try {
            $count_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM wine_club_orders WHERE user_id = ?");
            $count_stmt->bind_param('i', $row['id']);
            $count_stmt->execute();
            $orders_count = (int)$count_stmt->get_result()->fetch_assoc()['cnt'];
        } catch (Exception $e) {}
        
        try {
            $count_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM adopters WHERE user_id = ? AND status = 'active'");
            $count_stmt->bind_param('i', $row['id']);
            $count_stmt->execute();
            $adoptions_count = (int)$count_stmt->get_result()->fetch_assoc()['cnt'];
        } catch (Exception $e) {}
        
        // Determina la fonte di iscrizione principale
        $source = 'Registrazione Diretta';
        if ($row['referral_source']) {
            $source = ucfirst($row['referral_source']);
        } elseif ($adoptions_count > 0) {
            $source = 'Adotta un Filare';
        } elseif ($row['wine_club'] === 'iscritto') {
            $source = 'Wine Club';
        } elseif ($bookings_count > 0) {
            $source = 'Esperienze';
        }
        
        $users[] = [
            'id' => $row['id'],
            'email' => $row['email'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'full_name' => trim($row['first_name'] . ' ' . $row['last_name']),
            'phone' => $row['phone'],
            'role' => $row['role'],
            'wine_club' => $row['wine_club'],
            'wine_club_status' => $row['wine_club_status'],
            'wine_club_join_date' => $row['wine_club_join_date'],
            'is_active' => (bool)$row['is_active'],
            'created_at' => $row['created_at'],
            'last_login' => $row['last_login'],
            'source' => $source,
            'bookings_count' => $bookings_count,
            'orders_count' => $orders_count,
            'adoptions_count' => $adoptions_count
        ];
    }
    
    echo json_encode([
        'success' => true,
        'users' => $users,
        'total' => (int)$total,
        'limit' => $limit,
        'offset' => $offset
    ]);
    
} catch (Exception $e) {
    // Log dell'errore per debug
    error_log("Error in search_users.php: " . $e->getMessage() . "\n", 3, dirname(__DIR__) . '/logs/api_errors.log');
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante la ricerca degli utenti',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

