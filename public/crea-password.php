<?php
/**
 * Pagina Creazione Password
 * 
 * Permette agli utenti che hanno fatto una prenotazione di impostare una password
 * per completare la registrazione e accedere alla dashboard
 */

// Definisce BASEPATH per includere i file del progetto
define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
session_name(SESSION_NAME);
session_start();

// Ottiene l'email dalla URL
$email = $_GET['email'] ?? '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php');
    exit;
}

// Verifica che l'utente esista
$user = get_user_by_email($email);
if (!$user) {
    header('Location: index.php');
    exit;
}

// Se l'utente ha già una password, reindirizza al login
if (!empty($user['password'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
$success_message = '';

// Gestisce il form di creazione password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validazione
    if (empty($password)) {
        $errors[] = 'La password è richiesta';
    } elseif (strlen($password) < 8) {
        $errors[] = 'La password deve contenere almeno 8 caratteri';
    } elseif (!preg_match('/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $errors[] = 'La password deve contenere almeno una lettera minuscola, una maiuscola e un numero';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Le password non coincidono';
    }
    
    // Se non ci sono errori, salva la password
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
        
        $update_data = [
            'password' => $hashed_password,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if (db_update('users', $update_data, 'id = ?', 'i', [$user['id']])) {
            // Autentica automaticamente l'utente
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Aggiorna l'ultimo accesso
            $update_login_data = ['last_login' => date('Y-m-d H:i:s')];
            db_update('users', $update_login_data, 'id = ?', 'i', [$user['id']]);
            
            // Reindirizza alla dashboard
            header('Location: dashboard.php?welcome=1');
            exit;
        } else {
            $errors[] = 'Errore nel salvataggio della password. Riprova.';
        }
    }
}

$page_title = 'Crea Password - ' . APP_NAME;
$page_description = 'Completa la registrazione creando una password per il tuo account';

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
.password-creation-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    background: #f7f7f7;
    padding: 2rem 0;
}

.password-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    padding: 3rem;
    max-width: 500px;
    width: 100%;
    margin: 0 auto;
}

.password-card h1 {
    text-align: center;
    color: #333;
    margin-bottom: 1rem;
    font-size: 2rem;
}

.welcome-message {
    text-align: center;
    color: #666;
    margin-bottom: 2rem;
    line-height: 1.6;
}

.welcome-message .user-email {
    font-weight: 600;
    color: #8B0000;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #333;
}

.form-group input {
    width: 100%;
    padding: 1rem;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: #8B0000;
}

.password-requirements {
    background: #f8f9fa;
    border-left: 4px solid #8B0000;
    padding: 1rem;
    margin-bottom: 1.5rem;
    border-radius: 0 5px 5px 0;
}

.password-requirements h4 {
    margin: 0 0 0.5rem 0;
    color: #333;
    font-size: 1rem;
}

.password-requirements ul {
    margin: 0;
    padding-left: 1.5rem;
    color: #666;
    font-size: 0.9rem;
}

.password-requirements li {
    margin-bottom: 0.25rem;
}

.btn-create-password {
    width: 100%;
    background: #8B0000;
    color: white;
    padding: 1rem;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-create-password:hover {
    background: #a01010;
}

.btn-create-password:disabled {
    background: #ccc;
    cursor: not-allowed;
}

.error-messages {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    border-radius: 5px;
    padding: 1rem;
    margin-bottom: 1.5rem;
}

.error-messages ul {
    margin: 0;
    padding-left: 1.5rem;
    color: #721c24;
}

.success-booking-info {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 5px;
    padding: 1rem;
    margin-bottom: 2rem;
    text-align: center;
}

.success-booking-info h3 {
    color: #155724;
    margin: 0 0 0.5rem 0;
}

.success-booking-info p {
    color: #155724;
    margin: 0;
}

.login-link {
    text-align: center;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #eee;
}

.login-link a {
    color: #8B0000;
    text-decoration: none;
    font-weight: 600;
}

.login-link a:hover {
    text-decoration: underline;
}

@media (max-width: 768px) {
    .password-card {
        margin: 1rem;
        padding: 2rem;
    }
}
</style>

<main class="password-creation-page">
    <div class="container">
        <div class="password-card">
            <h1>Crea la tua password</h1>

            <div class="welcome-message">
                <p>Imposta una nuova password per l'account <span class="user-email"><?php echo htmlspecialchars($email); ?></span></p>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="error-messages">
                <ul>
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST" id="passwordForm">
                <div class="password-requirements">
                    <h4>Requisiti password</h4>
                    <ul>
                        <li>Minimo 8 caratteri</li>
                        <li>Almeno una lettera minuscola e una maiuscola</li>
                        <li>Almeno un numero</li>
                    </ul>
                </div>

                <div class="form-group">
                    <label for="password">Nuova Password:</label>
                    <input type="password" 
                           name="password" 
                           id="password" 
                           required
                           minlength="8"
                           placeholder="Inserisci la tua password">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Conferma Password:</label>
                    <input type="password" 
                           name="confirm_password" 
                           id="confirm_password" 
                           required
                           minlength="8"
                           placeholder="Conferma la password">
                </div>

                <button type="submit" class="btn-create-password" id="submitBtn">
                    Crea password e accedi
                </button>
            </form>

            <div class="login-link">
                <p>Hai già un account? <a href="login.php">Accedi qui</a></p>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordForm = document.getElementById('passwordForm');
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    const submitBtn = document.getElementById('submitBtn');

    // Validazione in tempo reale
    function validatePassword() {
        const password = passwordField.value;
        const confirmPassword = confirmPasswordField.value;
        
        // Verifica requisiti password
        const hasMinLength = password.length >= 8;
        const hasLowerCase = /[a-z]/.test(password);
        const hasUpperCase = /[A-Z]/.test(password);
        const hasNumber = /\d/.test(password);
        const passwordsMatch = password === confirmPassword && password !== '';
        
        const isValid = hasMinLength && hasLowerCase && hasUpperCase && hasNumber && passwordsMatch;
        
        submitBtn.disabled = !isValid;
        
        // Feedback visivo per la conferma password
        if (confirmPassword && !passwordsMatch) {
            confirmPasswordField.style.borderColor = '#dc3545';
        } else if (confirmPassword && passwordsMatch) {
            confirmPasswordField.style.borderColor = '#28a745';
        } else {
            confirmPasswordField.style.borderColor = '#ddd';
        }
        
        // Feedback visivo per la password principale
        if (password && !isValid) {
            passwordField.style.borderColor = '#dc3545';
        } else if (password && hasMinLength && hasLowerCase && hasUpperCase && hasNumber) {
            passwordField.style.borderColor = '#28a745';
        } else {
            passwordField.style.borderColor = '#ddd';
        }
    }

    passwordField.addEventListener('input', validatePassword);
    confirmPasswordField.addEventListener('input', validatePassword);
    
    // Previeni submit se non valido
    passwordForm.addEventListener('submit', function(e) {
        if (submitBtn.disabled) {
            e.preventDefault();
        }
    });
});
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?> 