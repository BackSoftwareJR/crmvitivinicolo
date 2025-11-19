<?php
/**
 * CRM Viti - Login
 * 
 * Pagina di login per gli utenti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Reindirizza se l'utente è già autenticato
if (is_logged_in()) {
    $current_user = get_current_user_data();
    $is_wine_club_member = $current_user && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto';
    $is_wine_club_approved = $is_wine_club_member && ($current_user['wine_club_status'] ?? '') === 'attivo';
    
    if ($is_wine_club_approved) {
        header('Location: index.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

// Inizializza le variabili
$email = '';
$error = '';
$success = '';
$info = '';

// Verifica se c'è un messaggio informativo dalla registrazione
if (isset($_SESSION['login_info_message'])) {
    $info = $_SESSION['login_info_message'];
    unset($_SESSION['login_info_message']);
}

// Gestisce il form di login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // Validazione
    if (empty($email)) {
        $error = 'Inserisci la tua email';
    } elseif (empty($password)) {
        $error = 'Inserisci la tua password';
    } else {
        // Tenta il login
        $login_success = login_user($email, $password, $remember_me);
        
        if ($login_success) {
            // Ottieni i dati dell'utente per verificare se è membro del wine club
            $current_user = get_current_user_data();
            $is_wine_club_member = $current_user && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto';
            $is_wine_club_approved = $is_wine_club_member && ($current_user['wine_club_status'] ?? '') === 'attivo';
            
            // Reindirizzamento intelligente
            if ($is_wine_club_approved) {
                // Se è membro del wine club approvato, reindirizza alla home
                $redirect_to = $_SESSION['redirect_after_login'] ?? 'index.php';
            } else {
                // Altrimenti reindirizza alla dashboard o alla pagina richiesta
                $redirect_to = $_SESSION['redirect_after_login'] ?? 'dashboard.php';
            }
            
            unset($_SESSION['redirect_after_login']);
            
            // Log del login per debugging
            log_debug("User login successful", [
                'user_id' => $current_user['id'] ?? 'unknown',
                'email' => $email,
                'is_wine_club_member' => $is_wine_club_member,
                'is_wine_club_approved' => $is_wine_club_approved,
                'wine_club_status' => $current_user['wine_club_status'] ?? 'null',
                'redirect_to' => $redirect_to
            ]);
            
            header("Location: $redirect_to");
            exit;
        } else {
            $error = 'Email o password non validi';
        }
    }
}

// Titolo della pagina
$page_title = 'Accedi - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Immersive Login Section -->
<section class="login-section">
    <div class="login-bg"></div>
    <div class="login-decoration"></div>
    <div class="login-decoration"></div>
    
    <div class="login-container">
        <div class="login-header">
            <h1 class="login-title">Il tuo posto riservato nella storia di Josetta Saffirio</h1>
            <p class="login-subtitle">Accedi alla tua area riservata e continua il tuo percorso tra selezioni dedicate, inviti privati e novità pensate per te.</p>
            <div class="setup-password-link">
                <a href="setup-password.php" class="setup-link">Non hai ancora la password?</a>
            </div>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($info)): ?>
            <div class="alert alert-info">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="12" x2="12" y2="16"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <?php echo htmlspecialchars($info); ?>
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="post" class="login-form" data-validate id="passwordLoginForm">
            <div class="form-group">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="Inserisci la tua email" required>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="input-with-icon">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Inserisci la tua password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIcon">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>
            
            <div class="form-group form-check">
                <input type="checkbox" id="remember_me" name="remember_me" class="form-check-input">
                <label for="remember_me" class="form-check-label">Ricordami</label>
            </div>
            
            <div class="form-group">
                <button type="submit" class="login-btn">
                    <span class="login-btn-text">Accedi</span>
                </button>
            </div>
            
            <div class="login-links">
                <a href="forgot-password.php" class="login-link">Hai dimenticato la password?</a>
                <a href="support.php" class="login-link">Serve aiuto? Contatta il nostro supporto.</a>
            </div>
        </form>

        <div class="divider" style="display:flex;align-items:center;gap:12px;margin:24px 0;">
            <div style="flex:1;height:1px;background:#eee;"></div>
            <div style="color:#666;font-size:14px;">oppure</div>
            <div style="flex:1;height:1px;background:#eee;"></div>
        </div>

        <div class="magic-login" style="text-align:center;">
            <a href="login-code.php" class="login-btn" style="display:inline-block;">
                <span class="login-btn-text">Accedi con codice via email</span>
            </a>
        </div>
        
        <div class="register-cta">
            <p class="register-text">Non hai ancora un account?</p>
            <a href="register.php" class="register-btn">Registrati ora</a>
        </div>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Nessuna logica aggiuntiva qui: il login con codice è su una pagina dedicata
});

// Funzione per mostrare/nascondere la password con animazione elegante
function togglePassword() {
    const passwordInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    const toggleButton = document.querySelector('.password-toggle');
    
    // Aggiungi animazione di blink
    toggleButton.classList.add('animating');
    
    // Rimuovi l'animazione dopo il completamento
    setTimeout(() => {
        toggleButton.classList.remove('animating');
    }, 300);
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        // Cambia l'icona a "occhio barrato" (nascondi)
        eyeIcon.innerHTML = `
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
        `;
    } else {
        passwordInput.type = 'password';
        // Cambia l'icona a "occhio normale" (mostra)
        eyeIcon.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        `;
    }
}
</script>
