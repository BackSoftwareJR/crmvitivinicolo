<?php
// API: Request Login Code
define('BASEPATH', dirname(dirname(__DIR__)));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/email/EmailManager.php';
require_once BASEPATH . '/src/ApiLogger.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    if (function_exists('ob_get_level')) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
    }
    // Allow only POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        // Per motivi di sicurezza, mostriamo il messaggio generico anche per metodi non permessi
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: method-not-allowed', ['method' => $_SERVER['REQUEST_METHOD']]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $action = trim($_POST['action'] ?? 'login'); // 'login' or 'setup_password'

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Per motivi di sicurezza, mostriamo il messaggio generico anche per email non valide
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: invalid-email', ['email' => $email]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    // Log richiesta in ingresso
    ApiLogger::log('otp', 'INFO', 'request-login-code: incoming', ['email' => $email, 'action' => $action]);

    // Check user exists and active
    $email_escaped = db_escape($email);
    $user = db_fetch_assoc("SELECT id, first_name, last_name, is_active, password, wine_club FROM users WHERE email = '$email_escaped'");

    // Per motivi di sicurezza, mostriamo sempre un messaggio generico
    // indipendentemente dal fatto che l'account esista o meno
    if (!$user) {
        // Simula il tempo di elaborazione per non rivelare che l'account non esiste
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: user-not-found', ['email' => $email]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    if (!((int)$user['is_active'] === 1)) {
        // Anche per account non attivi, mostriamo il messaggio generico
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: user-inactive', ['email' => $email]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    // Per setup password, verifica che l'utente non abbia già una password
    if ($action === 'setup_password' && !empty($user['password'])) {
        // Per motivi di sicurezza, mostriamo il messaggio generico anche in questo caso
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: password-already-set', ['email' => $email]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }
    
    // Per reset password, verifica che l'utente abbia già una password
    if ($action === 'reset_password' && empty($user['password'])) {
        // Per motivi di sicurezza, mostriamo il messaggio generico anche in questo caso
        usleep(500000); // 0.5 secondi
        ApiLogger::log('otp', 'INFO', 'request-login-code: no-password-set', ['email' => $email]);
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    // Generate 6-digit code
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', time() + 5 * 60); // 5 minutes

    // Insert code entry
    $data = [
        'user_id' => (int)$user['id'],
        'email' => $email,
        'code' => $code,
        'expires_at' => $expiresAt,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'created_at' => date('Y-m-d H:i:s'),
    ];

    // Ensure table exists lazily (optional safety)
    db_query("CREATE TABLE IF NOT EXISTS login_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        email VARCHAR(255) NOT NULL,
        code VARCHAR(12) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        ip_address VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_email (email),
        INDEX idx_user_id (user_id),
        INDEX idx_expires_at (expires_at),
        INDEX idx_used_at (used_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    db_insert('login_codes', $data);
    ApiLogger::log('otp', 'INFO', 'request-login-code: code-created', ['email' => $email, 'user_id' => (int)$user['id']]);

    // Determina il tipo di accesso dell'utente
    $is_wine_club_member = isset($user['wine_club']) && $user['wine_club'] === 'iscritto';
    $has_main_access = !empty($user['password']); // Se ha password, ha accesso principale
    
    // Determina il template email appropriato
    $email_template = 'login_code'; // Default
    $email_subject = 'Il tuo codice di accesso';
    
    if ($action === 'reset_password') {
        if ($is_wine_club_member && $has_main_access) {
            // Ha accesso a entrambi - usa template principale
            $email_template = 'login_code';
            $email_subject = 'Reset Password - Josetta Saffirio';
        } elseif ($is_wine_club_member && !$has_main_access) {
            // Solo wine club
            $email_template = 'wine_club_login_code';
            $email_subject = 'Reset Password - Wine Club Josetta Saffirio';
        } else {
            // Solo accesso principale
            $email_template = 'login_code';
            $email_subject = 'Reset Password - Josetta Saffirio';
        }
    }

    // Send email with code
    $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    $emailManager = new EmailManager();
    $sent = $emailManager->send(
        $email,
        $email_subject,
        $email_template,
        [
            'user_name' => $fullName !== '' ? $fullName : $email,
            'login_code' => $code,
            'code_expiry_minutes' => '5',
            'is_wine_club' => $is_wine_club_member,
            'has_main_access' => $has_main_access,
        ]
    );

    if (!$sent) {
        // L'OTP è salvato comunque; per motivi di sicurezza mostriamo comunque il messaggio generico
        log_system_error('otp_email_send_failed', 'Invio email OTP fallito', json_encode(['email' => $email]));
        ApiLogger::log('otp', 'ERROR', 'request-login-code: email-send-failed', ['email' => $email]);
        // Non riveliamo l'errore di invio per motivi di sicurezza
        echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
        exit;
    }

    ApiLogger::log('otp', 'INFO', 'request-login-code: success', ['email' => $email]);
    echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
    exit;
} catch (Throwable $e) {
    error_log('request-login-code error: ' . $e->getMessage());
    log_system_error('otp_request_error', $e->getMessage(), $e->getTraceAsString());
    ApiLogger::log('otp', 'ERROR', 'request-login-code: exception', ['error' => $e->getMessage()]);
    // Per motivi di sicurezza, anche in caso di errore mostriamo il messaggio generico
    echo json_encode(['success' => true, 'message' => 'Se il tuo account esiste nei nostri sistemi, riceverai un\'email con il codice di accesso']);
    exit;
}
