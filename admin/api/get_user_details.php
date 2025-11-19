<?php
/**
 * API - Get User Details
 * Ottiene tutti i dettagli di un utente specifico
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

// Log iniziale
error_log("[get_user_details] START - Request received\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
error_log("[get_user_details] GET params: " . print_r($_GET, true) . "\n", 3, dirname(__DIR__) . '/logs/api_debug.log');

header('Content-Type: application/json');

$user_id = (int)($_GET['id'] ?? 0);

error_log("[get_user_details] User ID: $user_id\n", 3, dirname(__DIR__) . '/logs/api_debug.log');

if ($user_id <= 0) {
    error_log("[get_user_details] ERROR - Invalid user ID\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    echo json_encode([
        'success' => false,
        'message' => 'ID utente non valido'
    ]);
    exit;
}

try {
    error_log("[get_user_details] Connecting to database...\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    $conn = db_connect();
    error_log("[get_user_details] Database connected\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    
    // Dati utente base
    error_log("[get_user_details] Fetching user data...\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        error_log("[get_user_details] ERROR - User not found\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
        echo json_encode([
            'success' => false,
            'message' => 'Utente non trovato'
        ]);
        exit;
    }
    
    $user = $result->fetch_assoc();
    error_log("[get_user_details] User found: " . $user['email'] . "\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    
    // Prenotazioni esperienze (con gestione errori)
    $bookings = [];
    try {
        $bookings_sql = "
            SELECT 
                eb.id,
                eb.booking_date,
                eb.status,
                eb.guest_count,
                eb.total_price,
                e.name,
                e.slug
            FROM experience_bookings eb
            LEFT JOIN experiences e ON eb.experience_id = e.id
            WHERE eb.user_id = ?
            ORDER BY eb.booking_date DESC
            LIMIT 10
        ";
        $stmt = $conn->prepare($bookings_sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        // Tabella non esiste o errore query - continua senza prenotazioni
        $bookings = [];
    }
    
    // Ordini Wine Club (con gestione errori)
    $orders = [];
    try {
        $orders_sql = "
            SELECT 
                id,
                order_number,
                created_at,
                status,
                total_amount,
                shipping_status
            FROM wine_club_orders
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT 10
        ";
        $stmt = $conn->prepare($orders_sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        // Tabella non esiste o errore query - continua senza ordini
        $orders = [];
    }
    
    // Adozioni filari (con gestione errori)
    $adoptions = [];
    try {
        $adoptions_sql = "
            SELECT 
                id,
                row_number,
                adoption_year,
                start_date,
                end_date,
                status,
                amount
            FROM adopters
            WHERE user_id = ?
            ORDER BY start_date DESC
        ";
        $stmt = $conn->prepare($adoptions_sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $adoptions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (Exception $e) {
        // Tabella non esiste o errore query - continua senza adozioni
        $adoptions = [];
    }
    
    // Statistiche (calcolo manuale per evitare errori con tabelle mancanti)
    $stats = [
        'total_bookings' => 0,
        'total_bookings_spent' => 0,
        'total_orders' => 0,
        'total_orders_spent' => 0,
        'active_adoptions' => 0,
        'total_adoptions_spent' => 0
    ];
    
    // Calcola statistiche prenotazioni
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(total_price) as spent FROM experience_bookings WHERE user_id = ? AND status = 'confirmed'");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['total_bookings'] = (int)$result['count'];
        $stats['total_bookings_spent'] = floatval($result['spent'] ?? 0);
    } catch (Exception $e) {}
    
    // Calcola statistiche ordini
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count, SUM(total_amount) as spent FROM wine_club_orders WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['total_orders'] = (int)$result['count'];
        
        $stmt = $conn->prepare("SELECT SUM(total_amount) as spent FROM wine_club_orders WHERE user_id = ? AND status = 'completed'");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['total_orders_spent'] = floatval($result['spent'] ?? 0);
    } catch (Exception $e) {}
    
    // Calcola statistiche adozioni
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM adopters WHERE user_id = ? AND status = 'active'");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['active_adoptions'] = (int)$result['count'];
        
        $stmt = $conn->prepare("SELECT SUM(amount) as spent FROM adopters WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['total_adoptions_spent'] = floatval($result['spent'] ?? 0);
    } catch (Exception $e) {}
    
    // Calcola lifetime value
    $lifetime_value = floatval($stats['total_bookings_spent'] ?? 0) + 
                     floatval($stats['total_orders_spent'] ?? 0) + 
                     floatval($stats['total_adoptions_spent'] ?? 0);
    
    // Determina la fonte di iscrizione
    $source = 'Registrazione Diretta';
    if ($user['referral_source']) {
        $source = ucfirst($user['referral_source']);
    } elseif (count($adoptions) > 0) {
        $source = 'Adotta un Filare';
    } elseif ($user['wine_club'] === 'iscritto') {
        $source = 'Wine Club';
    } elseif (count($bookings) > 0) {
        $source = 'Esperienze';
    }
    
    error_log("[get_user_details] Preparing response...\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    error_log("[get_user_details] Bookings: " . count($bookings) . ", Orders: " . count($orders) . ", Adoptions: " . count($adoptions) . "\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'full_name' => trim($user['first_name'] . ' ' . $user['last_name']),
            'birth_date' => $user['birth_date'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'shipping_address' => $user['shipping_address'],
            'city' => $user['city'],
            'postal_code' => $user['postal_code'],
            'country' => $user['country'],
            'role' => $user['role'],
            'wine_club' => $user['wine_club'],
            'wine_club_status' => $user['wine_club_status'],
            'wine_club_join_date' => $user['wine_club_join_date'],
            'wine_experience' => $user['wine_experience'],
            'wine_preferences' => $user['wine_preferences'],
            'is_active' => (bool)$user['is_active'],
            'can_access_admin' => (bool)$user['can_access_admin'],
            'privacy_accepted' => (bool)$user['privacy_accepted'],
            'newsletter_consent' => (bool)$user['newsletter_consent'],
            'newsletter_consent_date' => $user['newsletter_consent_date'],
            'newsletter_frequency' => $user['newsletter_frequency'],
            'marketing_consent' => (bool)$user['marketing_consent'],
            'marketing_consent_date' => $user['marketing_consent_date'],
            'preferred_language' => $user['preferred_language'],
            'timezone' => $user['timezone'],
            'last_login' => $user['last_login'],
            'created_at' => $user['created_at'],
            'updated_at' => $user['updated_at'],
            'referral_source' => $user['referral_source'],
            'source' => $source
        ],
        'bookings' => $bookings,
        'orders' => $orders,
        'adoptions' => $adoptions,
        'stats' => [
            'total_bookings' => (int)$stats['total_bookings'],
            'total_bookings_spent' => floatval($stats['total_bookings_spent'] ?? 0),
            'total_orders' => (int)$stats['total_orders'],
            'total_orders_spent' => floatval($stats['total_orders_spent'] ?? 0),
            'active_adoptions' => (int)$stats['active_adoptions'],
            'total_adoptions_spent' => floatval($stats['total_adoptions_spent'] ?? 0),
            'lifetime_value' => $lifetime_value
        ]
    ]);
    
    error_log("[get_user_details] SUCCESS - Response sent\n", 3, dirname(__DIR__) . '/logs/api_debug.log');
    
} catch (Exception $e) {
    // Log dell'errore per debug
    error_log("Error in get_user_details.php for user $user_id: " . $e->getMessage() . "\n", 3, dirname(__DIR__) . '/logs/api_errors.log');
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante il recupero dei dettagli utente',
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

