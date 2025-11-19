<?php
/**
 * Users Module
 * 
 * Gestisce le operazioni relative agli utenti: creazione, modifica, eliminazione e ricerca
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php, auth.php
 * 
 * TODO: Implementare paginazione per la lista utenti
 * TODO: Aggiungere filtri di ricerca avanzati
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
}

// Include le dipendenze necessarie
require_once BASEPATH . '/src/db.php';

// Determina il path corretto per i file src
$src_path = '';
if (strpos(BASEPATH, 'public_html') !== false) {
    // BASEPATH già include public_html
    $src_path = BASEPATH . '/src/';
} else {
    // BASEPATH è la root del progetto
    $src_path = BASEPATH . '/public_html/src/';
}

// Carica config solo se non è già stato caricato
if (!defined('DB_HOST')) {
    require_once $src_path . 'config-hostinger.php';
}

require_once $src_path . 'db.php';
require_once $src_path . 'auth.php';

/**
 * Ottiene un utente tramite ID
 * 
 * @param int $user_id ID dell'utente
 * @return array|bool Dati dell'utente o false se non trovato
 */
function get_user($user_id) {
    $user_id = (int)$user_id;
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    $sql = "SELECT id, email, first_name, last_name, phone, address, city, postal_code, country, role, created_at, last_login 
            FROM users 
            WHERE id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

/**
 * Ottiene un utente tramite email
 * 
 * @param string $email Email dell'utente
 * @return array|bool Dati dell'utente o false se non trovato
 * 
 * NOTA: Questa funzione è ora definita in auth.php per evitare dipendenze circolari
 * Se auth.php non è stato caricato, la funzione non sarà disponibile
 */
if (!function_exists('get_user_by_email')) {
    function get_user_by_email($email) {
        $email = strtolower(trim($email));
        
        if (empty($email)) {
            return null;
        }
        
        $sql = "SELECT id, email, first_name, last_name, phone, address, city, postal_code, country, role, wine_club, wine_club_join_date, created_at, last_login 
                FROM users 
                WHERE email = ?";
        
        $result = db_prepared_query($sql, 's', [$email]);
        
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
}

/**
 * Ottiene tutti gli utenti
 * 
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @param string $order_by Campo per l'ordinamento
 * @param string $order_dir Direzione dell'ordinamento (ASC o DESC)
 * @return array Array di utenti
 */
function get_all_users($limit = 0, $offset = 0, $order_by = 'id', $order_dir = 'ASC') {
    $sql = "SELECT id, email, first_name, last_name, phone, role, created_at, last_login 
            FROM users 
            ORDER BY $order_by $order_dir";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Conta il numero totale di utenti
 * 
 * @return int Numero di utenti
 */
function count_users() {
    return db_count('users');
}

/**
 * Crea un nuovo utente (per amministratori) - VERSIONE DEPRECATA
 * 
 * @param array $user_data Dati dell'utente
 * @return int|bool ID dell'utente creato o false in caso di errore
 * @deprecated Usa la versione aggiornata più in basso nel file
 */
function create_user_old($user_data) {
    // Verifica se l'email è già registrata
    $email = strtolower(trim($user_data['email']));
    $existing_user = get_user_by_email($email);
    
    if ($existing_user) {
        return false; // L'utente esiste già
    }
    
    // Hash della password se fornita e non è NULL
    if (isset($user_data['password']) && $user_data['password'] !== null) {
        $user_data['password'] = password_hash($user_data['password'], PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    }
    
    // Aggiunge la data di creazione
    $user_data['created_at'] = date('Y-m-d H:i:s');
    
    return db_insert('users', $user_data);
}

/**
 * Aggiorna un utente esistente - VERSIONE DEPRECATA
 * 
 * @param int $user_id ID dell'utente
 * @param array $user_data Dati dell'utente da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 * @deprecated Usa la versione aggiornata più in basso nel file
 */
function update_user_old($user_id, $user_data) {
    // Se viene fornita una nuova password, la cripta
    if (isset($user_data['password']) && !empty($user_data['password'])) {
        $user_data['password'] = password_hash($user_data['password'], PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    } else {
        unset($user_data['password']); // Rimuove la password se vuota
    }
    
    // Aggiunge la data di aggiornamento
    $user_data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('users', $user_data, 'id = ?', 'i', [$user_id]);
}

/**
 * Elimina un utente - VERSIONE DEPRECATA
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se l'eliminazione è riuscita, false altrimenti
 * @deprecated Usa la versione aggiornata più in basso nel file
 */
function delete_user_old($user_id) {
    return db_delete('users', 'id = ?', 'i', [$user_id]);
}

/**
 * Cerca utenti in base a criteri specifici
 * 
 * @param string $search Termine di ricerca
 * @param string $role Ruolo dell'utente (opzionale)
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di utenti che corrispondono ai criteri di ricerca
 */
function search_users($search, $role = '', $limit = 0, $offset = 0) {
    $search = db_escape($search);
    $role = db_escape($role);
    
    $sql = "SELECT id, email, first_name, last_name, phone, role, created_at, last_login 
            FROM users 
            WHERE (email LIKE '%$search%' OR first_name LIKE '%$search%' OR last_name LIKE '%$search%')";
    
    if (!empty($role)) {
        $sql .= " AND role = '$role'";
    }
    
    $sql .= " ORDER BY id DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli ordini di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di ordini dell'utente
 */
function get_user_orders($user_id, $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT o.id, o.order_number, o.status, o.total_amount, o.payment_status, o.created_at 
            FROM orders o 
            WHERE o.user_id = $user_id 
            ORDER BY o.created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli eventi a cui è registrato un utente
 * 
 * @param int $user_id ID dell'utente
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di eventi dell'utente
 */
function get_user_events($user_id, $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT e.id, e.title, e.event_date, e.location, e.type, er.status, er.created_at 
            FROM events e 
            JOIN event_registrations er ON e.id = er.event_id 
            WHERE er.user_id = $user_id 
            ORDER BY e.event_date DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene gli abbonamenti di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di abbonamenti dell'utente
 */
function get_user_subscription_list($user_id, $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT id, subscription_number, type, status, start_date, end_date, renewal_date, price, payment_status, created_at 
            FROM subscriptions 
            WHERE user_id = $user_id 
            ORDER BY created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Ottiene le adozioni filari di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param int $limit Limite di risultati
 * @param int $offset Offset per la paginazione
 * @return array Array di adozioni filari dell'utente
 */
function get_user_adoption_list($user_id, $limit = 0, $offset = 0) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT id, row_number, start_date, end_date, status, price, payment_status, created_at 
            FROM adopters 
            WHERE user_id = $user_id 
            ORDER BY created_at DESC";
    
    if ($limit > 0) {
        $offset = (int)$offset;
        $limit = (int)$limit;
        $sql .= " LIMIT $offset, $limit";
    }
    
    return db_fetch_all($sql);
}

/**
 * Verifica se un utente è un adottante di filare attivo
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se l'utente è un adottante attivo, false altrimenti
 */
function check_user_active_adopter($user_id) {
    $user_id = (int)$user_id;
    
    // Usa prepared statement per maggiore sicurezza
    $conn = db_connect();
    $sql = "SELECT COUNT(*) as count 
            FROM adopters 
            WHERE user_id = ? 
            AND status = 'active' 
            AND end_date >= CURDATE()";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }
    
    return false;
}

/**
 * Verifica se un utente ha un abbonamento wine club attivo
 * 
 * @param int $user_id ID dell'utente
 * @return bool True se l'utente ha un abbonamento attivo, false altrimenti
 */
function check_user_active_subscription($user_id) {
    $user_id = (int)$user_id;
    
    $sql = "SELECT COUNT(*) as count 
            FROM subscriptions 
            WHERE user_id = $user_id 
            AND status = 'active'";
    
    $result = db_fetch_assoc($sql);
    
    return $result && $result['count'] > 0;
}





/**
 * Esporta gli utenti in formato CSV
 * 
 * @param string $role Ruolo degli utenti da esportare (opzionale)
 * @return string Contenuto CSV
 */
function export_users_csv($role = '') {
    $sql = "SELECT id, email, first_name, last_name, phone, address, city, postal_code, country, role, created_at, last_login 
            FROM users";
    
    if (!empty($role)) {
        $role = db_escape($role);
        $sql .= " WHERE role = '$role'";
    }
    
    $sql .= " ORDER BY id ASC";
    
    $users = db_fetch_all($sql);
    
    if (empty($users)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    // Intestazioni CSV
    fputcsv($output, array_keys($users[0]));
    
    // Dati
    foreach ($users as $user) {
        fputcsv($output, $user);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

/**
 * Funzioni per la gestione utenti
 * Estende le funzionalità esistenti per l'area amministrativa
 */

/**
 * Conta tutti gli utenti
 */
function count_all_users() {
    try {
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM users");
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Errore nel conteggio utenti: " . $e->getMessage());
        return 0;
    }
}

/**
 * Conta gli utenti attivi
 */
function count_active_users() {
    try {
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Errore nel conteggio utenti attivi: " . $e->getMessage());
        return 0;
    }
}

/**
 * Conta i nuovi utenti di oggi
 */
function count_new_users_today() {
    try {
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Errore nel conteggio nuovi utenti: " . $e->getMessage());
        return 0;
    }
}

/**
 * Conta gli accessi di oggi
 */
function count_logins_today() {
    try {
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM login_logs WHERE DATE(login_time) = CURDATE() AND success = 1");
        return $result ? (int)$result['count'] : 0;
    } catch (Exception $e) {
        error_log("Errore nel conteggio accessi: " . $e->getMessage());
        return 0;
    }
}

/**
 * Ottiene gli ultimi accessi
 */
function get_recent_logins($limit = 10) {
    try {
        $limit = (int)$limit;
        $sql = "
            SELECT ll.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
            FROM login_logs ll
            LEFT JOIN users u ON ll.user_id = u.id
            ORDER BY ll.login_time DESC
            LIMIT $limit
        ";
        return db_fetch_all($sql);
    } catch (Exception $e) {
        error_log("Errore nel recupero log accessi: " . $e->getMessage());
        return [];
    }
}

/**
 * Ottiene gli errori recenti
 */
function get_recent_errors($limit = 10) {
    try {
        $limit = (int)$limit;
        $sql = "
            SELECT * FROM system_errors
            ORDER BY timestamp DESC
            LIMIT $limit
        ";
        return db_fetch_all($sql);
    } catch (Exception $e) {
        error_log("Errore nel recupero errori: " . $e->getMessage());
        return [];
    }
}

/**
 * Ottiene le performance recenti
 */
function get_recent_performance($limit = 10) {
    try {
        $limit = (int)$limit;
        $sql = "
            SELECT * FROM system_performance
            ORDER BY timestamp DESC
            LIMIT $limit
        ";
        return db_fetch_all($sql);
    } catch (Exception $e) {
        error_log("Errore nel recupero performance: " . $e->getMessage());
        return [];
    }
}

/**
 * Ottiene gli utenti con paginazione
 */
function get_users_paginated($page = 1, $limit = 20, $search = '') {
    try {
        $offset = ($page - 1) * $limit;
        $where_clause = '';
        
        if (!empty($search)) {
            $search_escaped = db_escape($search);
            $where_clause = "WHERE first_name LIKE '%$search_escaped%' OR last_name LIKE '%$search_escaped%' OR email LIKE '%$search_escaped%'";
        }
        
        // Query per il conteggio totale
        $count_result = db_fetch_assoc("SELECT COUNT(*) as count FROM users $where_clause");
        $total = $count_result ? (int)$count_result['count'] : 0;
        
        // Query per i dati
        $sql = "
            SELECT id, first_name, last_name, email, is_active, role, created_at, last_login
            FROM users
            $where_clause
            ORDER BY created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        
        $users = db_fetch_all($sql);
        
        return [
            'users' => $users ?: [],
            'total' => $total,
            'current_page' => $page,
            'total_pages' => ceil($total / $limit),
            'limit' => $limit
        ];
    } catch (Exception $e) {
        error_log("Errore nel recupero utenti: " . $e->getMessage());
        return [
            'users' => [],
            'total' => 0,
            'current_page' => 1,
            'total_pages' => 1,
            'limit' => $limit
        ];
    }
}

/**
 * Ottiene un singolo utente per ID
 */
function get_user_by_id($user_id) {
    try {
        $user_id = (int)$user_id;
        $sql = "
            SELECT id, first_name, last_name, email, is_active, role, created_at, last_login
            FROM users
            WHERE id = $user_id
        ";
        return db_fetch_assoc($sql);
    } catch (Exception $e) {
        error_log("Errore nel recupero utente: " . $e->getMessage());
        return false;
    }
}

/**
 * Crea un nuovo utente
 */
function create_user($data) {
    global $pdo;
    
    try {
        // Verifica se l'email esiste già
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email già registrata'];
        }
        
        // Hash della password
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (first_name, last_name, email, password, role, status, created_at)
            VALUES (?, ?, ?, ?, ?, 'active', NOW())
        ");
        
        $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $password_hash,
            $data['role'] ?? 'user'
        ]);
        
        return ['success' => true, 'user_id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        error_log("Errore nella creazione utente: " . $e->getMessage());
        return ['success' => false, 'message' => 'Errore nella creazione dell\'utente'];
    }
}

/**
 * Aggiorna un utente
 */
function update_user($user_id, $data) {
    global $pdo;
    
    try {
        // Verifica se l'email esiste già per altri utenti
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$data['email'], $user_id]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Email già registrata da un altro utente'];
        }
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, role = ?, status = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['role'],
            $data['status'],
            $user_id
        ]);
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Errore nell'aggiornamento utente: " . $e->getMessage());
        return ['success' => false, 'message' => 'Errore nell\'aggiornamento dell\'utente'];
    }
}

/**
 * Cambia password utente
 */
function change_user_password($user_id, $new_password) {
    global $pdo;
    
    try {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$password_hash, $user_id]);
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Errore nel cambio password: " . $e->getMessage());
        return ['success' => false, 'message' => 'Errore nel cambio password'];
    }
}

/**
 * Elimina un utente
 */
function delete_user($user_id) {
    global $pdo;
    
    try {
        // Verifica se l'utente ha prenotazioni attive
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('confirmed', 'pending')");
        $stmt->execute([$user_id]);
        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Impossibile eliminare utente con prenotazioni attive'];
        }
        
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        return ['success' => true];
    } catch (PDOException $e) {
        error_log("Errore nell'eliminazione utente: " . $e->getMessage());
        return ['success' => false, 'message' => 'Errore nell\'eliminazione dell\'utente'];
    }
}

/**
 * Registra un tentativo di accesso
 */
function log_login_attempt($user_id, $email, $ip_address, $success, $message = '') {
    try {
        // Usa le funzioni helper invece di PDO direttamente
        $data = [
            'user_id' => $user_id,
            'email' => $email,
            'ip_address' => $ip_address,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'success' => $success ? 1 : 0,
            'message' => $message,
            'login_time' => date('Y-m-d H:i:s')
        ];
        
        db_insert('login_logs', $data);
        
        // Se l'accesso è riuscito, aggiorna last_login
        if ($success && $user_id) {
            $update_data = ['last_login' => date('Y-m-d H:i:s')];
            db_update('users', $update_data, 'id = ?', 'i', [$user_id]);
        }
    } catch (Exception $e) {
        error_log("Errore nel logging accesso: " . $e->getMessage());
    }
}

/**
 * Registra un errore di sistema
 */
function log_system_error($type, $message, $details = '') {
    try {
        $data = [
            'type' => $type,
            'message' => $message,
            'details' => $details,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        db_insert('system_errors', $data);
    } catch (Exception $e) {
        error_log("Errore nel logging errore sistema: " . $e->getMessage());
    }
}

/**
 * Registra metriche di performance
 */
function log_performance($metric, $value, $details = '') {
    try {
        $data = [
            'metric' => $metric,
            'value' => $value,
            'details' => $details,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        db_insert('system_performance', $data);
    } catch (Exception $e) {
        error_log("Errore nel logging performance: " . $e->getMessage());
    }
}

/**
 * Verifica se l'utente è admin
 */
function require_admin_login($redirect_url = 'login.php') {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Ottiene i dati dell'utente corrente - VERSIONE DEPRECATA
 * 
 * @deprecated Usa la versione in auth.php che è più completa
 */
function get_current_user_data_old() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $user_id = (int)$_SESSION['user_id'];
        $sql = "SELECT id, first_name, last_name, email, role, last_login FROM users WHERE id = $user_id";
        return db_fetch_assoc($sql);
    } catch (Exception $e) {
        error_log("Errore nel recupero dati utente corrente: " . $e->getMessage());
        return null;
    }
}
