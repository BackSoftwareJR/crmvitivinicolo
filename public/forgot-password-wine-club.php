<?php
/**
 * Forgot Password - Wine Club
 * 
 * Gestisce il reset password per tutti gli utenti (principali + wine club)
 * Riconosce automaticamente il tipo di utente e invia il link appropriato
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/email/config.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Variabili per i messaggi
$message = '';
$error = '';
$success = false;

// Gestisce la richiesta di reset password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Inserisci la tua email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Inserisci un indirizzo email valido.';
    } else {
        // Cerca l'utente nel database
        $user = get_user_by_email($email);
        
        if (!$user) {
            $error = 'Nessun account trovato con questa email.';
        } else {
            // Genera token di reset
            $reset_token = bin2hex(random_bytes(32));
            $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Aggiorna il database con il token
            $update_result = db_update('users', [
                'reset_token' => $reset_token,
                'reset_expires' => $reset_expires,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', 'i', [$user['id']]);
            
            if ($update_result) {
                // Determina il tipo di utente e il link di reset appropriato
                $is_wine_club_member = isset($user['wine_club']) && $user['wine_club'] === 'iscritto';
                
                // URL di reset appropriato
                $reset_url = $is_wine_club_member 
                    ? "https://josettasaffirio.backsoftware.it/reset-password-wine-club.php?token=" . $reset_token
                    : "https://josettasaffirio.backsoftware.it/reset-password.php?token=" . $reset_token;
                
                // Invia email di reset usando il sistema esistente
                $email_sent = send_password_reset_email_simple($user['email'], $user['first_name'], $reset_url, $is_wine_club_member);
                
                if ($email_sent) {
                    $success = true;
                    $message = 'Ti abbiamo inviato un link per reimpostare la password. Controlla la tua email.';
                    
                    // Log dell'operazione
                    log_debug("Password reset requested", [
                        'email' => $email,
                        'user_id' => $user['id'],
                        'is_wine_club' => $is_wine_club_member,
                        'reset_url' => $reset_url
                    ]);
                } else {
                    $error = 'Errore durante l\'invio dell\'email. Riprova più tardi.';
                    log_error("Failed to send password reset email", ['email' => $email, 'user_id' => $user['id']]);
                }
            } else {
                $error = 'Errore durante la generazione del link di reset. Riprova più tardi.';
                log_error("Failed to generate reset token", ['email' => $email, 'user_id' => $user['id']]);
            }
        }
    }
}

/**
 * Invia email di reset password usando il sistema esistente
 */
function send_password_reset_email_simple($email, $first_name, $reset_url, $is_wine_club_member) {
    $subject = $is_wine_club_member 
        ? 'Reset Password - Wine Club Josetta Saffirio'
        : 'Reset Password - Josetta Saffirio';
    
    $html_content = $is_wine_club_member 
        ? get_wine_club_reset_email_html($first_name, $reset_url)
        : get_standard_reset_email_html($first_name, $reset_url);
    
    $text_content = $is_wine_club_member
        ? get_wine_club_reset_email_text($first_name, $reset_url)
        : get_standard_reset_email_text($first_name, $reset_url);
    
    // Usa il sistema di email esistente con mail()
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM_ADDRESS . ">\r\n";
    $headers .= "Reply-To: " . EMAIL_REPLY_TO . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    
    return @mail($email, $subject, $html_content, $headers);
}

/**
 * Template HTML per reset password Wine Club
 */
function get_wine_club_reset_email_html($first_name, $reset_url) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Reset Password - Wine Club</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #8B4513; color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .button { display: inline-block; background: #8B4513; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🍷 Wine Club Josetta Saffirio</h1>
            </div>
            <div class='content'>
                <h2>Ciao " . htmlspecialchars($first_name) . "!</h2>
                <p>Abbiamo ricevuto una richiesta per reimpostare la password del tuo account Wine Club.</p>
                <p>Per creare una nuova password, clicca sul pulsante qui sotto:</p>
                <p style='text-align: center;'>
                    <a href='" . htmlspecialchars($reset_url) . "' class='button'>Reimposta Password</a>
                </p>
                <p><strong>Il link scadrà tra 1 ora per motivi di sicurezza.</strong></p>
                <p>Se non hai richiesto questo reset, puoi ignorare questa email.</p>
            </div>
            <div class='footer'>
                <p>Wine Club Josetta Saffirio - Accesso Esclusivo</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Template HTML per reset password standard
 */
function get_standard_reset_email_html($first_name, $reset_url) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Reset Password - Josetta Saffirio</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
            .content { padding: 30px; background: #f9f9f9; }
            .button { display: inline-block; background: #2c3e50; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Josetta Saffirio</h1>
            </div>
            <div class='content'>
                <h2>Ciao " . htmlspecialchars($first_name) . "!</h2>
                <p>Abbiamo ricevuto una richiesta per reimpostare la password del tuo account.</p>
                <p>Per creare una nuova password, clicca sul pulsante qui sotto:</p>
                <p style='text-align: center;'>
                    <a href='" . htmlspecialchars($reset_url) . "' class='button'>Reimposta Password</a>
                </p>
                <p><strong>Il link scadrà tra 1 ora per motivi di sicurezza.</strong></p>
                <p>Se non hai richiesto questo reset, puoi ignorare questa email.</p>
            </div>
            <div class='footer'>
                <p>Josetta Saffirio - Cantine e Vini</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Template testo per reset password Wine Club
 */
function get_wine_club_reset_email_text($first_name, $reset_url) {
    return "
Wine Club Josetta Saffirio - Reset Password

Ciao $first_name!

Abbiamo ricevuto una richiesta per reimpostare la password del tuo account Wine Club.

Per creare una nuova password, visita questo link:
$reset_url

Il link scadrà tra 1 ora per motivi di sicurezza.

Se non hai richiesto questo reset, puoi ignorare questa email.

Wine Club Josetta Saffirio - Accesso Esclusivo
";
}

/**
 * Template testo per reset password standard
 */
function get_standard_reset_email_text($first_name, $reset_url) {
    return "
Josetta Saffirio - Reset Password

Ciao $first_name!

Abbiamo ricevuto una richiesta per reimpostare la password del tuo account.

Per creare una nuova password, visita questo link:
$reset_url

Il link scadrà tra 1 ora per motivi di sicurezza.

Se non hai richiesto questo reset, puoi ignorare questa email.

Josetta Saffirio - Cantine e Vini
";
}

// Titolo della pagina
$page_title = 'Reset Password - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Forgot Password Section -->
<section class="forgot-password-section">
    <div class="container">
        <div class="forgot-password-container">
            <div class="forgot-password-form">
                <h1>Reset Password</h1>
                <p class="forgot-password-description">
                    Inserisci la tua email e ti invieremo un link per reimpostare la password.
                </p>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <div class="success-actions">
                        <a href="login.php" class="btn btn-primary">Torna al Login</a>
                        <a href="wine-club.php" class="btn btn-secondary">Vai al Wine Club</a>
                    </div>
                <?php else: ?>
                    <form method="POST" class="forgot-password-form-content">
                        <input type="hidden" name="action" value="reset_password">
                        
                        <div class="form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" placeholder="Inserisci la tua email" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-full">
                            Invia Link di Reset
                        </button>
                    </form>
                    
                    <div class="forgot-password-links">
                        <a href="login.php" class="forgot-password-link">Torna al Login</a>
                        <a href="wine-club.php" class="forgot-password-link">Vai al Wine Club</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.forgot-password-section {
    min-height: 80vh;
    display: flex;
    align-items: center;
    background: #ffffff;
    padding: 40px 0;
}

.forgot-password-container {
    max-width: 500px;
    margin: 0 auto;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
}

.forgot-password-form {
    padding: 40px;
}

.forgot-password-form h1 {
    text-align: center;
    color: #2c3e50;
    margin-top: 40px;
    margin-bottom: 10px;
    font-size: 2rem;
}

.forgot-password-description {
    text-align: center;
    color: #666;
    margin-bottom: 30px;
    line-height: 1.6;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    color: #2c3e50;
    font-weight: 600;
}

.form-group input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.form-group input:focus {
    outline: none;
    border-color: #8B4513;
    box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.1);
}

.btn {
    display: inline-block;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-primary {
    background: #8B4513;
    color: white;
}

.btn-primary:hover {
    background: #6d3410;
    transform: translateY(-2px);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #545b62;
}

.btn-full {
    width: 100%;
    margin-bottom: 20px;
}

.success-actions {
    text-align: center;
    margin-top: 30px;
}

.success-actions .btn {
    margin: 0 10px;
}

.forgot-password-links {
    text-align: center;
    margin-top: 20px;
}

.forgot-password-link {
    color: #8B4513;
    text-decoration: none;
    margin: 0 15px;
    font-weight: 500;
}

.forgot-password-link:hover {
    text-decoration: underline;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 500;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
