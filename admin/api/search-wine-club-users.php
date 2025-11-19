<?php
/**
 * API per ricerca AJAX utenti Wine Club
 * Endpoint: /admin/api/search-wine-club-users.php
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorizzato']);
    exit;
}

// Imposta header JSON
header('Content-Type: application/json');

try {
    // Ottiene i parametri
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? 'all';
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 50);
    $offset = ($page - 1) * $limit;

    // Query base
    $where_conditions = ["wine_club = 'iscritto'"];
    $params = [];

    // Filtro per stato
    if ($status !== 'all') {
        if ($status === 'rejected') {
            $where_conditions[] = "(wine_club_status = 'cancellato' OR wine_club_status IS NULL OR wine_club_status = '')";
        } elseif ($status === 'approved') {
            $where_conditions[] = "wine_club_status = 'attivo'";
        } elseif ($status === 'paused') {
            $where_conditions[] = "wine_club_status = 'sospeso'";
        } else {
            $where_conditions[] = "wine_club_status = ?";
            $params[] = $status;
        }
    }

    // Filtro per ricerca
    if (!empty($search)) {
        $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Query per contare i risultati totali
    $count_sql = "SELECT COUNT(*) as total FROM users WHERE $where_clause";
    $total_count = db_fetch_assoc($count_sql, $params)['total'];

    // Query per i risultati
    $sql = "
        SELECT id, first_name, last_name, email, phone, city, postal_code, 
               wine_club_status, wine_club_join_date, created_at, last_login
        FROM users 
        WHERE $where_clause
        ORDER BY wine_club_join_date DESC
        LIMIT ? OFFSET ?
    ";
    
    $params[] = $limit;
    $params[] = $offset;

    $users = db_fetch_all($sql, $params);

    // Formatta i dati per il frontend
    $formatted_users = array_map(function($user) {
        return [
            'id' => $user['id'],
            'name' => trim($user['first_name'] . ' ' . $user['last_name']),
            'email' => $user['email'],
            'phone' => $user['phone'],
            'city' => $user['city'],
            'postal_code' => $user['postal_code'],
            'status' => $user['wine_club_status'] ?? '',
            'join_date' => $user['wine_club_join_date'],
            'last_login' => $user['last_login'],
            'created_at' => $user['created_at']
        ];
    }, $users);

    // Calcola le statistiche
    $stats = [
        'total' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto'")['count'],
        'approved' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'attivo'")['count'],
        'paused' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'sospeso'")['count'],
        'rejected' => db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND (wine_club_status = 'cancellato' OR wine_club_status IS NULL OR wine_club_status = '')")['count']
    ];

    // Risposta JSON
    echo json_encode([
        'success' => true,
        'data' => [
            'users' => $formatted_users,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total_count,
                'pages' => ceil($total_count / $limit)
            ],
            'stats' => $stats
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Errore interno del server',
        'message' => DEBUG_MODE ? $e->getMessage() : 'Si è verificato un errore'
    ]);
}
