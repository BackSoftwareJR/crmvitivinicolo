<?php
/**
 * Authentication Module
 * 
 * Gestisce l'autenticazione degli utenti, la registrazione, il login, il logout
 * e il recupero della password
 * 
 * @version 1.0
 * 
 * Dipendenze: config.php, db.php
 * 
 * TODO: Implementare autenticazione a due fattori
 * TODO: Migliorare la sicurezza delle sessioni
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    define('BASEPATH', dirname(__DIR__));
}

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
require_once $src_path . 'logger.php';

/**
 * Recupera un utente per email
 * 
 * @param string $email Email dell'utente
 * @return array|null Dati dell'utente o null se non trovato
 */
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

/**
 * Verifica se un'email esiste già nel database
 * 
 * @param string $email Email da verificare
 * @return bool True se l'email esiste, false altrimenti
 */
function email_exists($email) {
    $email = strtolower(trim($email));
    if (empty($email)) {
        return false;
    }
    
    $sql = "SELECT id FROM users WHERE email = ? LIMIT 1";
    $result = db_prepared_query($sql, 's', [$email]);
    
    if ($result && $result->num_rows > 0) {
        return true;
    }
    
    return false;
}

/**
 * Registra un nuovo utente
 * 
 * @param string $email Email dell'utente
 * @param string $password Password dell'utente
 * @param string $first_name Nome dell'utente
 * @param string $last_name Cognome dell'utente
 * @param string $birth_date Data di nascita dell'utente (formato Y-m-d)
 * @param string $country Paese dell'utente
 * @param string $address Indirizzo dell'utente
 * @param string $phone Numero di telefono dell'utente
 * @param bool $privacy_accepted Accettazione della privacy policy
 * @param string $role Ruolo dell'utente (default: customer)
 * @param bool $newsletter_consent Consenso newsletter
 * @param string $newsletter_source Provenienza iscrizione newsletter
 * @return int|bool ID dell'utente registrato o false in caso di errore
 */
function register_user($email, $password, $first_name, $last_name, $birth_date = null, $country = null, $address = null, $city = null, $postal_code = null, $phone = null, $privacy_accepted = false, $role = 'customer', $wine_club = 'non_iscritto', $newsletter_consent = false, $newsletter_source = null) {
    // Verifica se l'email è già registrata
    $email = strtolower(trim($email));
    
    // Log dell'inizio della registrazione per debugging
    log_debug("Starting user registration", ['email' => $email, 'first_name' => $first_name, 'last_name' => $last_name]);
    
    // Prima verifica con get_user_by_email
    $existing_user = get_user_by_email($email);
    if ($existing_user) {
        log_registration($email, false, 'User already exists');
        log_debug("User already exists", ['email' => $email, 'existing_user_id' => $existing_user['id'] ?? 'unknown']);
        return false; // L'utente esiste già
    }
    
    // Seconda verifica con email_exists per maggiore sicurezza
    if (email_exists($email)) {
        log_registration($email, false, 'Email already exists (double check)');
        log_debug("Email exists (double check)", ['email' => $email]);
        return false; // L'email esiste già
    }
    
    // Hash della password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    // Inserimento dell'utente nel database
    $data = [
        'email' => $email,
        'password' => $hashed_password,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'birth_date' => $birth_date,
        'country' => $country,
        'address' => $address,
        'city' => $city,
        'postal_code' => $postal_code,
        'phone' => $phone,
        'privacy_accepted' => $privacy_accepted ? 1 : 0,
        'role' => $role,
        'wine_club' => $wine_club,
        'wine_club_status' => $wine_club === 'iscritto' ? '' : null, // Stato vuoto = in attesa di approvazione
        'wine_club_join_date' => $wine_club === 'iscritto' ? date('Y-m-d H:i:s') : null,
        'newsletter_consent' => $newsletter_consent ? 1 : 0,
        'newsletter_consent_date' => $newsletter_consent ? date('Y-m-d H:i:s') : null,
        'newsletter_source' => $newsletter_source,
        'newsletter_managed' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    log_debug("Attempting database insert", ['email' => $email, 'data_keys' => array_keys($data)]);
    
    $result = db_insert('users', $data);
    
    // Log del risultato della registrazione
    if ($result) {
        log_registration($email, true);
        log_debug("User registered successfully", ['user_id' => $result, 'email' => $email]);
    } else {
        $db_error = $GLOBALS['DB_LAST_ERROR_MSG'] ?? 'Unknown database error';
        $error_code = $GLOBALS['DB_LAST_ERROR_CODE'] ?? 0;
        
        // Se è un errore di chiave duplicata, gestiscilo specificamente
        if ($error_code == 1062) {
            log_registration($email, false, 'Duplicate email (database constraint)');
            log_debug("Duplicate email detected at database level", ['email' => $email, 'error_code' => $error_code]);
            return false;
        }
        
        log_registration($email, false, $db_error);
        log_db_error("INSERT INTO users", $db_error, $data);
        log_error("Registration failed for email: $email", ['data' => $data, 'db_error' => $db_error, 'error_code' => $error_code]);
    }
    
    return $result;
}

/**
 * Effettua il login di un utente
 * 
 * @param string $email Email dell'utente
 * @param string $password Password dell'utente
 * @param bool $remember_me Ricorda l'utente
 * @return bool True se il login è riuscito, false altrimenti
 */
function login_user($email, $password, $remember_me = false) {
    $email = strtolower(trim($email));
    $sql = "SELECT id, email, password, first_name, last_name, role FROM users WHERE email = '$email'";
    $user = db_fetch_assoc($sql);
    
    if (!$user || !password_verify($password, $user['password'])) {
        if (function_exists('log_login_attempt')) {
            log_login_attempt($user['id'] ?? null, $email, $_SERVER['REMOTE_ADDR'] ?? '', false, 'Credenziali non valide');
        }
        return false; // Credenziali non valide
    }
    
    // Aggiorna l'ultimo accesso
    $update_data = [
        'last_login' => date('Y-m-d H:i:s')
    ];
    
    db_update('users', $update_data, 'id = ?', 'i', [$user['id']]);
    
    // Inizializza la sessione
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    // Imposta i dati di sessione
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();
    
    // Imposta un cookie per "ricordami"
    if ($remember_me) {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (30 * 24 * 60 * 60); // 30 giorni
        
        setcookie('remember_token', $token, $expires, '/', '', false, true);
        
        // Salva il token nel database
        $session_data = [
            'id' => session_id(),
            'user_id' => $user['id'],
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'],
            'payload' => json_encode(['token' => $token]),
            'last_activity' => time(),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        db_insert('sessions', $session_data);
    }
    
    if (function_exists('log_login_attempt')) {
        log_login_attempt($user['id'], $user['email'], $_SERVER['REMOTE_ADDR'] ?? '', true, 'Login password riuscito');
    }
    return true;
}

/**
 * Effettua il logout dell'utente corrente
 */
function logout_user() {
    // Inizializza la sessione se non è già inizializzata
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    // Elimina la sessione dal database
    if (isset($_SESSION['user_id'])) {
        $session_id = session_id();
        db_delete('sessions', 'id = ?', 's', [$session_id]);
    }
    
    // Elimina il cookie "ricordami"
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    // Distruggi la sessione
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Verifica se l'utente è autenticato
 * 
 * @return bool True se l'utente è autenticato, false altrimenti
 */
function is_logged_in() {
    // Inizializza la sessione se non è già inizializzata
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    // Verifica se l'utente è loggato
    if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
        // Verifica se la sessione è scaduta
        if (time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
            logout_user();
            return false;
        }
        
        // Aggiorna il timestamp di login
        $_SESSION['login_time'] = time();
        
        return true;
    }
    
    // Verifica se c'è un cookie "ricordami"
    if (isset($_COOKIE['remember_token'])) {
        $token = $_COOKIE['remember_token'];
        
        // Cerca la sessione nel database
        $sql = "SELECT s.*, u.email, u.first_name, u.last_name, u.role 
                FROM sessions s 
                JOIN users u ON s.user_id = u.id 
                WHERE s.payload LIKE '%$token%'";
        
        $session = db_fetch_assoc($sql);
        
        if ($session) {
            // Imposta i dati di sessione
            $_SESSION['user_id'] = $session['user_id'];
            $_SESSION['user_email'] = $session['email'];
            $_SESSION['user_name'] = $session['first_name'] . ' ' . $session['last_name'];
            $_SESSION['user_role'] = $session['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Aggiorna il timestamp dell'ultima attività
            $update_data = [
                'last_activity' => time(),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            db_update('sessions', $update_data, 'id = ?', 's', [$session['id']]);
            
            return true;
        }
        
        // Token non valido, elimina il cookie
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
    
    return false;
}

/**
 * Verifica se l'utente ha un determinato ruolo
 * 
 * @param string|array $roles Ruolo o array di ruoli da verificare
 * @return bool True se l'utente ha il ruolo specificato, false altrimenti
 */
function has_role($roles) {
    if (!is_logged_in()) {
        return false;
    }
    
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    return in_array($_SESSION['user_role'], $roles);
}

/**
 * Reindirizza l'utente se non è autenticato
 * 
 * @param string $redirect_url URL di reindirizzamento
 * @param string $error_type Tipo di errore (session_expired, not_authenticated, ecc.)
 */
function require_login($redirect_url = '/login.php', $error_type = 'not_authenticated') {
    if (!is_logged_in()) {
        // Se la sessione è scaduta, reindirizza alla pagina di errore
        if (isset($_SESSION['login_time']) && time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
            $error_type = 'session_expired';
        }
        
        // Determina il percorso corretto per error.php
        // Se siamo in public/, usa percorso relativo, altrimenti usa BASE_URL
        $script_path = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($script_path, '/public/') !== false) {
            // Siamo in public/, usa percorso relativo
            $error_url = 'error.php?type=' . urlencode($error_type);
        } else {
            // Determina BASE_URL per costruire l'URL corretto
            $base_url = defined('BASE_URL') ? BASE_URL : '';
            if (empty($base_url)) {
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $base_url = $protocol . $host;
            }
            $error_url = rtrim($base_url, '/') . '/error.php?type=' . urlencode($error_type);
        }
        
        // Reindirizza alla pagina di errore personalizzata
        header('Location: ' . $error_url);
        exit;
    }
}

/**
 * Reindirizza l'utente se non ha un determinato ruolo
 * 
 * @param string|array $roles Ruolo o array di ruoli richiesti
 * @param string $redirect_url URL di reindirizzamento
 */
function require_role($roles, $redirect_url = '/login.php') {
    if (!has_role($roles)) {
        // Determina il percorso corretto per error.php
        // Se siamo in public/, usa percorso relativo, altrimenti usa BASE_URL
        $script_path = $_SERVER['SCRIPT_NAME'] ?? '';
        if (strpos($script_path, '/public/') !== false) {
            // Siamo in public/, usa percorso relativo
            $error_url = 'error.php?type=access_denied';
        } else {
            // Determina BASE_URL per costruire l'URL corretto
            $base_url = defined('BASE_URL') ? BASE_URL : '';
            if (empty($base_url)) {
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $base_url = $protocol . $host;
            }
            $error_url = rtrim($base_url, '/') . '/error.php?type=access_denied';
        }
        
        // Reindirizza alla pagina di errore personalizzata
        header('Location: ' . $error_url);
        exit;
    }
}

/**
 * Genera un token per il reset della password
 * 
 * @param string $email Email dell'utente
 * @return string|bool Token generato o false in caso di errore
 */
function generate_password_reset_token($email) {
    $email = strtolower(trim($email));
    $sql = "SELECT id FROM users WHERE email = '$email'";
    $user = db_fetch_assoc($sql);
    
    if (!$user) {
        return false; // Utente non trovato
    }
    
    // Genera un token casuale
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Aggiorna l'utente con il token
    $update_data = [
        'reset_token' => $token,
        'reset_expires' => $expires,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $updated = db_update('users', $update_data, 'id = ?', 'i', [$user['id']]);
    
    return $updated ? $token : false;
}

/**
 * Verifica se un token di reset password è valido
 * 
 * @param string $token Token da verificare
 * @return int|bool ID dell'utente se il token è valido, false altrimenti
 */
function verify_password_reset_token($token) {
    $sql = "SELECT id FROM users WHERE reset_token = '$token' AND reset_expires > NOW()";
    $user = db_fetch_assoc($sql);
    
    return $user ? $user['id'] : false;
}

/**
 * Reimposta la password di un utente
 * 
 * @param int $user_id ID dell'utente
 * @param string $new_password Nuova password
 * @return bool True se la password è stata reimpostata, false altrimenti
 */
function reset_password($user_id, $new_password) {
    // Hash della nuova password
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    // Aggiorna l'utente con la nuova password
    $update_data = [
        'password' => $hashed_password,
        'reset_token' => null,
        'reset_expires' => null,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('users', $update_data, 'id = ?', 'i', [$user_id]);
}

/**
 * Ottiene i dati dell'utente corrente
 * 
 * @return array|bool Dati dell'utente o false se non autenticato
 */
function get_current_user_data() {
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT id, email, first_name, last_name, phone, address, city, postal_code, country, role, wine_club, wine_club_join_date, wine_club_status, newsletter_consent, newsletter_consent_date, newsletter_source, created_at, last_login 
            FROM users 
            WHERE id = $user_id";
    
    return db_fetch_assoc($sql);
}

/**
 * Aggiorna i dati dell'utente corrente
 * 
 * @param array $data Dati da aggiornare
 * @return bool True se l'aggiornamento è riuscito, false altrimenti
 */
function update_logged_in_user($data) {
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $data['updated_at'] = date('Y-m-d H:i:s');
    
    return db_update('users', $data, 'id = ?', 'i', [$user_id]);
}

/**
 * Cambia la password dell'utente corrente
 * 
 * @param string $current_password Password attuale
 * @param string $new_password Nuova password
 * @return bool True se la password è stata cambiata, false altrimenti
 */
/**
 * Verifica se il profilo utente è completo
 * 
 * @param array|null $user Dati utente (se null, usa get_current_user_data)
 * @return bool True se il profilo è completo, false altrimenti
 */
function is_profile_complete($user = null) {
    if ($user === null) {
        $user = get_current_user_data();
    }
    
    if (!$user) {
        return false;
    }
    
    // Campi obbligatori
    $required_fields = ['first_name', 'last_name', 'email'];
    foreach ($required_fields as $field) {
        if (empty($user[$field])) {
            return false;
        }
    }
    
    // Verifica che almeno 3 dei 5 campi opzionali siano compilati
    $optional_fields = ['phone', 'address', 'city', 'postal_code', 'country'];
    $filled_optional = 0;
    foreach ($optional_fields as $field) {
        if (!empty($user[$field])) {
            $filled_optional++;
        }
    }
    
    // Considera il profilo completo se almeno 3 campi opzionali sono compilati
    return $filled_optional >= 3;
}

function change_password($current_password, $new_password) {
    if (!is_logged_in()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT password FROM users WHERE id = $user_id";
    $user = db_fetch_assoc($sql);
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        return false; // Password attuale non valida
    }
    
    // Hash della nuova password
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    
    // Aggiorna l'utente con la nuova password
    $update_data = [
        'password' => $hashed_password,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    return db_update('users', $update_data, 'id = ?', 'i', [$user_id]);
}
