<?php
/**
 * Reset Password - Wine Club
 * 
 * Gestisce il reset della password per tutti gli utenti
 * Riconosce automaticamente il tipo di utente
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Variabili per i messaggi
$message = '';
$error = '';
$success = false;
$token_valid = false;
$user = null;

// Verifica il token
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'Token di reset non valido.';
} else {
    // Cerca l'utente con il token valido
    $sql = "SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()";
    $result = db_prepared_query($sql, 's', [$token]);
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $token_valid = true;
    } else {
        $error = 'Token di reset non valido o scaduto.';
    }
}

// Gestisce il reset della password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password' && $token_valid) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $error = 'Inserisci una nuova password.';
    } elseif (strlen($password) < 8) {
        $error = 'La password deve essere di almeno 8 caratteri.';
    } elseif ($password !== $confirm_password) {
        $error = 'Le password non coincidono.';
    } else {
        // Aggiorna la password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        $update_result = db_update('users', [
            'password' => $hashed_password,
            'reset_token' => null,
            'reset_expires' => null,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$user['id']]);
        
        if ($update_result) {
            $success = true;
            $message = 'Password aggiornata con successo! Ora puoi effettuare il login.';
            
            // Log dell'operazione
            log_debug("Password reset completed", [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'is_wine_club' => isset($user['wine_club']) && $user['wine_club'] === 'iscritto'
            ]);
        } else {
            $error = 'Errore durante l\'aggiornamento della password. Riprova più tardi.';
            log_error("Failed to update password", ['user_id' => $user['id'], 'email' => $user['email']]);
        }
    }
}

// Titolo della pagina
$page_title = 'Reset Password - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Reset Password Section -->
<section class="reset-password-section">
    <div class="container">
        <div class="reset-password-container">
            <div class="reset-password-form">
                <?php if (!$token_valid): ?>
                    <h1>Token Non Valido</h1>
                    <p class="reset-password-description">
                        Il link di reset non è valido o è scaduto.
                    </p>
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <div class="reset-password-actions">
                        <a href="forgot-password.php" class="btn btn-primary">Richiedi Nuovo Link</a>
                        <a href="login.php" class="btn btn-secondary">Torna al Login</a>
                    </div>
                <?php elseif ($success): ?>
                    <h1>Password Aggiornata</h1>
                    <p class="reset-password-description">
                        La tua password è stata aggiornata con successo!
                    </p>
                    <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                    <div class="reset-password-actions">
                        <a href="login.php" class="btn btn-primary">Effettua Login</a>
                        <a href="wine-club.php" class="btn btn-secondary">Vai al Wine Club</a>
                    </div>
                <?php else: ?>
                    <h1>Reimposta Password</h1>
                    <p class="reset-password-description">
                        Ciao <?php echo htmlspecialchars($user['first_name'] ?? 'Utente'); ?>!<br>
                        Inserisci la tua nuova password.
                    </p>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" class="reset-password-form-content">
                        <input type="hidden" name="action" value="reset_password">
                        
                        <div class="form-group">
                            <label for="password">Nuova Password *</label>
                            <div class="input-with-icon">
                                <input type="password" id="password" name="password" placeholder="Inserisci la nuova password" required minlength="8">
                                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Conferma Password *</label>
                            <div class="input-with-icon">
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Conferma la nuova password" required minlength="8">
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-full">
                            Aggiorna Password
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.reset-password-section {
    min-height: 80vh;
    display: flex;
    align-items: center;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    padding: 40px 0;
}

.reset-password-container {
    max-width: 500px;
    margin: 0 auto;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
}

.reset-password-form {
    padding: 40px;
}

.reset-password-form h1 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 2rem;
}

.reset-password-description {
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

.input-with-icon {
    position: relative;
}

.input-with-icon input {
    width: 100%;
    padding: 12px 50px 12px 16px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.input-with-icon input:focus {
    outline: none;
    border-color: #8B4513;
    box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.1);
}

.password-toggle {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    color: #666;
    padding: 5px;
}

.password-toggle:hover {
    color: #8B4513;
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

.reset-password-actions {
    text-align: center;
    margin-top: 30px;
}

.reset-password-actions .btn {
    margin: 0 10px;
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

<script>
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const button = field.nextElementSibling;
    const icon = button.querySelector('.eye-icon');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
    } else {
        field.type = 'password';
        icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
    }
}
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
