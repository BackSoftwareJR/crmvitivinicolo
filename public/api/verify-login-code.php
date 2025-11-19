<?php
// API: Verify Login Code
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
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Metodo non permesso']);
        exit;
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $code = trim($_POST['code'] ?? '');
    $action = trim($_POST['action'] ?? 'login'); // 'login', 'setup_password', or 'reset_password'

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $code)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Dati non validi']);
        exit;
    }

    ApiLogger::log('otp', 'INFO', 'verify-login-code: incoming', ['email' => $email, 'action' => $action]);
    $email_escaped = db_escape($email);
    $code_escaped = db_escape($code);

    // Find the latest unused, unexpired code
    $sql = "SELECT lc.*, u.id AS uid, u.email AS uemail, u.first_name, u.last_name, u.role, u.is_active, u.password
            FROM login_codes lc
            JOIN users u ON u.id = lc.user_id
            WHERE lc.email = '$email_escaped' AND lc.code = '$code_escaped' AND lc.used_at IS NULL AND lc.expires_at > NOW()
            ORDER BY lc.id DESC LIMIT 1";

    $row = db_fetch_assoc($sql);

    if (!$row) {
        // Log failed attempt
        log_login_attempt(null, $email, $_SERVER['REMOTE_ADDR'] ?? '', false, 'Codice login non valido o scaduto');
        log_system_error('otp_verify_failed', 'Codice non valido o scaduto', json_encode(['email' => $email]));
        ApiLogger::log('otp', 'WARNING', 'verify-login-code: invalid-or-expired', ['email' => $email]);
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Codice non valido o scaduto']);
        exit;
    }

    // Per setup password, non fare login automatico ma solo verifica
    if ($action === 'setup_password') {
        // Verifica che l'utente non abbia già una password
        if (!empty($row['password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'L\'utente ha già una password impostata']);
            exit;
        }
        
        // Per setup password, non marcare il codice come usato e non fare login automatico
        echo json_encode(['success' => true, 'message' => 'Codice verificato correttamente']);
        exit;
    }
    
    // Per reset password, non fare login automatico ma solo verifica
    if ($action === 'reset_password') {
        // Verifica che l'utente abbia già una password
        if (empty($row['password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'L\'utente non ha ancora una password impostata']);
            exit;
        }
        
        // Per reset password, NON marcare il codice come usato e non fare login automatico
        echo json_encode(['success' => true, 'message' => 'Codice verificato correttamente']);
        exit;
    }

    // Per login normale, marca il codice come usato e procedi con l'autenticazione
    db_update('login_codes', ['used_at' => date('Y-m-d H:i:s')], 'id = ?', 'i', [$row['id']]);

    // Initialize session like password login
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }

    $_SESSION['user_id'] = (int)$row['uid'];
    $_SESSION['user_email'] = $row['uemail'];
    $_SESSION['user_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    $_SESSION['user_role'] = $row['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time();

    // Update last_login
    db_update('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', 'i', [$row['uid']]);

    // Log success
    log_login_attempt((int)$row['uid'], $email, $_SERVER['REMOTE_ADDR'] ?? '', true, 'Login con codice riuscito');
    ApiLogger::log('otp', 'INFO', 'verify-login-code: success', ['email' => $email, 'user_id' => (int)$row['uid']]);

    // Per login normale, procedi con l'autenticazione
    // Flag if needs to set password (empty password field)
    $needs_password = empty($row['password']);
    if ($needs_password) {
        $_SESSION['needs_password_setup'] = true;
    }

    echo json_encode(['success' => true, 'redirect' => BASE_URL . '/public/dashboard.php']);
    exit;
} catch (Throwable $e) {
    error_log('verify-login-code error: ' . $e->getMessage());
    log_system_error('otp_verify_error', $e->getMessage(), $e->getTraceAsString());
    ApiLogger::log('otp', 'ERROR', 'verify-login-code: exception', ['error' => $e->getMessage()]);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Errore interno']);
    exit;
}
