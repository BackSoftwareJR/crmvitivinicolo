<?php
/**
 * API: Setup Password
 * 
 * Permette agli utenti di impostare una password dopo la verifica email
 */

define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/ApiLogger.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    if (function_exists('ob_get_level')) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('setup_password', 'INFO', 'setup-password: method-not-allowed', ['method' => $_SERVER['REQUEST_METHOD']]);
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('setup_password', 'INFO', 'setup-password: invalid-email', ['email' => $email]);
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }

    if (empty($password) || strlen($password) < 8) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'La password deve essere di almeno 8 caratteri']);
        exit;
    }

    // Verifica che la password contenga almeno una lettera minuscola, una maiuscola e un numero
    if (!preg_match('/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'La password deve contenere almeno una lettera minuscola, una maiuscola e un numero']);
        exit;
    }

    ApiLogger::log('setup_password', 'INFO', 'setup-password: incoming', ['email' => $email]);

    // Verifica che l'utente esista
    $email_escaped = db_escape($email);
    $user = db_fetch_assoc("SELECT id, email, first_name, last_name, password, is_active FROM users WHERE email = '$email_escaped'");

    if (!$user) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('setup_password', 'INFO', 'setup-password: user-not-found', ['email' => $email]);
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }

    if (!((int)$user['is_active'] === 1)) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('setup_password', 'INFO', 'setup-password: user-inactive', ['email' => $email]);
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }

    // Verifica che l'utente non abbia già una password
    if (!empty($user['password'])) {
        // Per motivi di sicurezza, mostriamo un messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('setup_password', 'INFO', 'setup-password: password-already-set', ['email' => $email]);
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
        exit;
    }

    // Hash della password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);

    // Aggiorna la password nel database
    $update_data = [
        'password' => $hashed_password,
        'updated_at' => date('Y-m-d H:i:s')
    ];

    if (!db_update('users', $update_data, 'id = ?', 'i', [$user['id']])) {
        ApiLogger::log('setup_password', 'ERROR', 'setup-password: db-update-failed', ['email' => $email, 'user_id' => (int)$user['id']]);
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Errore nel salvataggio della password']);
        exit;
    }

    // Inizializza la sessione
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }

    // Autentica automaticamente l'utente
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    $_SESSION['user_role'] = 'user'; // Default role
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();

    // Aggiorna l'ultimo accesso
    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', 'i', [$user['id']]);

    // Log success
    log_login_attempt((int)$user['id'], $email, $_SERVER['REMOTE_ADDR'] ?? '', true, 'Setup password completato');
    ApiLogger::log('setup_password', 'INFO', 'setup-password: success', ['email' => $email, 'user_id' => (int)$user['id']]);

    echo json_encode([
        'success' => true, 
        'redirect' => BASE_URL . '/public/dashboard.php',
        'message' => 'Password impostata con successo!'
    ]);
    exit;

} catch (Throwable $e) {
    ApiLogger::log('setup_password', 'ERROR', 'setup-password: exception', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
    log_system_error('setup_password_exception', $e->getMessage(), json_encode(['email' => $email ?? 'unknown']));
    
    // Per motivi di sicurezza, mostriamo un messaggio generico anche in caso di errore
    usleep(500000); // 0.5 secondi
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Impossibile completare l\'operazione. Verifica i dati inseriti.']);
    exit;
}
?>
