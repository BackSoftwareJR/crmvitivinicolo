<?php
/**
 * CRM Viti - Registrazione a step
 * 
 * Pagina di registrazione per nuovi utenti con interfaccia a step progressivi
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
    header('Location: dashboard.php');
    exit;
}

// Recupera i dati di registrazione dalla sessione (se presenti)
$register_data = $_SESSION['register_data'] ?? [];

// Imposta i valori di default dei campi del form
$first_name = $register_data['first_name'] ?? '';
$last_name = $register_data['last_name'] ?? '';
$email = $register_data['email'] ?? '';
$phone = $register_data['phone'] ?? '';
$birth_date = $register_data['birth_date'] ?? '';
$country = $register_data['country'] ?? '';
$address = $register_data['address'] ?? '';
$city = $register_data['city'] ?? '';
$postal_code = $register_data['postal_code'] ?? '';
$error = '';
$success = '';

// Gestisce il form di registrazione finale
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_submit'])) {
    // Recupera tutti i dati dalla sessione e integra con eventuali dati mancanti dal POST
    $form_data = $_SESSION['register_data'] ?? [];
    
    // Aggiorna con gli ultimi dati del form
    foreach ($_POST as $key => $value) {
        if ($key !== 'final_submit') {
            $form_data[$key] = $value;
        }
    }
    
    // Estrai i dati necessari per la registrazione
    $first_name = trim($form_data['first_name'] ?? '');
    $last_name = trim($form_data['last_name'] ?? '');
    $email = strtolower(trim($form_data['email'] ?? '')); // Normalizza email a lowercase
    $password = $form_data['password'] ?? '';
    $confirm_password = $form_data['confirm_password'] ?? '';
    $phone = trim($form_data['phone'] ?? '');
    $birth_date = trim($form_data['birth_date'] ?? '');
    $country = trim($form_data['country'] ?? '');
    $address = trim($form_data['address'] ?? '');
    $city = trim($form_data['city'] ?? '');
    $postal_code = trim($form_data['postal_code'] ?? '');
    $privacy_policy = isset($form_data['privacy_policy']);
    
    // Validazione completa dei dati
    if (empty($first_name)) {
        $error = 'Inserisci il tuo nome';
    } elseif (empty($last_name)) {
        $error = 'Inserisci il tuo cognome';
    } elseif (empty($email)) {
        $error = 'Inserisci la tua email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Inserisci un indirizzo email valido';
    } elseif (empty($password)) {
        $error = 'Inserisci una password';
    } elseif ($password !== $confirm_password) {
        $error = 'Le password non corrispondono';
    } elseif (strlen($password) < 8) {
        $error = 'La password deve contenere almeno 8 caratteri';
    } elseif (!$privacy_policy) {
        $error = 'Devi accettare l\'informativa sulla privacy per continuare';
    } else {
        // Verifica se l'email è già registrata
        $existing_user = get_user_by_email($email);
        
        if ($existing_user) {
            // Log per debugging
            error_log("Registrazione bloccata - email già esistente (primo controllo): $email - User ID: " . ($existing_user['id'] ?? 'unknown'));
            
            // Salva un messaggio informativo in sessione
            $_SESSION['login_info_message'] = 'Prova ad accedere o contattaci a info@josettasaffirio.com';
            
            // Reindirizza al login
            header('Location: login.php');
            exit;
        } else {
            // Formatta la data di nascita nel formato corretto per il database (Y-m-d)
            $formatted_birth_date = !empty($birth_date) ? 
                date('Y-m-d', strtotime(str_replace('/', '-', $birth_date))) : null;
            
            // Prepara i dati completi dell'utente
            $user_data = [
                'email' => $email,
                'password' => $password,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'birth_date' => $formatted_birth_date,
                'country' => $country,
                'address' => $address,
                'city' => $city,
                'postal_code' => $postal_code,
                'phone' => $phone,
                'privacy_policy' => $privacy_policy ? 1 : 0
            ];
            
            // Registra l'utente
            $user_id = register_user(
                $email, 
                $password, 
                $first_name, 
                $last_name, 
                $formatted_birth_date, 
                $country, 
                $address, 
                $city,
                $postal_code,
                $phone, 
                $privacy_policy
            );
            
            if ($user_id) {
                // Pulisci i dati di registrazione dalla sessione
                unset($_SESSION['register_data']);
                unset($_SESSION['register_current_step']);
                
                // Effettua il login automatico
                login_user($email, $password);
                
                // Imposta un messaggio di successo in sessione
                $_SESSION['registration_success'] = true;
                
                // Reindirizza alla dashboard
                header('Location: dashboard.php');
                exit;
            } else {
                // Controlla il codice di errore del database per email duplicata
                $db_error_code = $GLOBALS['DB_LAST_ERROR_CODE'] ?? 0;
                
                // 1062 è il codice MySQL per "Duplicate entry"
                if ($db_error_code == 1062) {
                    // Salva un messaggio informativo in sessione
                    $_SESSION['login_info_message'] = 'Prova ad accedere o contattaci a info@josettasaffirio.com';
                    
                    // Log per debugging
                    error_log("Registrazione fallita - email duplicata (errore DB 1062): $email");
                    
                    // Reindirizza al login
                    header('Location: login.php');
                    exit;
                }
                
                // Verifica ulteriore se l'errore è dovuto a un'email duplicata
                // (controllo di fallback nel caso il codice non sia impostato)
                $check_user = get_user_by_email($email);
                if ($check_user || email_exists($email)) {
                    // Salva un messaggio informativo in sessione
                    $_SESSION['login_info_message'] = 'Prova ad accedere o contattaci a info@josettasaffirio.com';
                    
                    // Log per debugging
                    error_log("Registrazione fallita - email duplicata (controllo fallback): $email");
                    
                    // Reindirizza al login
                    header('Location: login.php');
                    exit;
                }
                
                // Log per debugging di altri errori
                error_log("Registrazione fallita per email $email - errore DB: " . ($GLOBALS['DB_LAST_ERROR_MSG'] ?? 'sconosciuto'));
                
                $error = 'Si è verificato un errore durante la registrazione';
            }
        }
    }
}

// Titolo della pagina
$page_title = 'Registrati - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Immersive Registration Section -->
<section class="login-section">
    <div class="login-bg"></div>
    <div class="login-decoration"></div>
    <div class="login-decoration"></div>
    
    <div class="login-container">
        <div class="login-header">
            <h1 class="login-title">Registrati alla storia di Josetta Saffirio</h1>
            <p class="login-subtitle">Crea il tuo account per accedere a tutti i servizi esclusivi. Potrai acquistare vini, partecipare a eventi, abbonarti al Wine Club e adottare un filare.</p>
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
            
        <div class="register-steps-container">
            <!-- Barra di progresso -->
            <div class="progress-container">
                <div class="progress-bar">
                    <div class="progress-bar-inner"></div>
                </div>
                <div class="progress-steps">
                    <div class="progress-step active" data-step="1">
                        <span>1</span>
                        <div class="progress-step-label">Dati personali</div>
                    </div>
                    <div class="progress-step" data-step="2">
                        <span>2</span>
                        <div class="progress-step-label">Account</div>
                    </div>
                    <div class="progress-step" data-step="3">
                        <span>3</span>
                        <div class="progress-step-label">Conferma</div>
                    </div>
                </div>
            </div>
            
        <form action="register.php" method="post" class="login-form" id="registration-form" data-validate>
            <!-- Step 1: Dati personali -->
            <div class="register-step active" data-step="1">
                <h3 class="register-step-title">I tuoi dati personali</h3>
                <p class="register-step-subtitle">Iscriversi al Saffirio Wine club è semplice e gratuito. Questi dati ci aiutano a offrirti un'esperienza personalizzata.</p>
                
                <div class="form-group">
                    <label for="first_name" class="form-label">Nome</label>
                    <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($first_name); ?>" placeholder="Il tuo nome" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name" class="form-label">Cognome</label>
                    <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($last_name); ?>" placeholder="Il tuo cognome" required>
                </div>
                
                <div class="form-group">
                    <label for="birth_date" class="form-label">Data di nascita</label>
                    <input type="date" id="birth_date" name="birth_date" class="form-control" value="<?php echo htmlspecialchars($birth_date); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="phone" class="form-label">Telefono</label>
                    <input type="tel" id="phone" name="phone" class="form-control" placeholder="Es. +39 123456789" value="<?php echo htmlspecialchars($phone); ?>">
                </div>
                
                <!-- Pulsanti di navigazione passo 1 -->
                <div class="step-navigation">
                    <div></div> <!-- Spazio vuoto a sinistra per allineamento -->
                    <button type="button" class="btn-next" data-step="1">
                        Continua
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14"></path>
                            <path d="m12 5 7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Step 2: Dati indirizzo -->
            <div class="register-step" data-step="2">
                <h3 class="register-step-title">Il tuo indirizzo</h3>
                <p class="register-step-subtitle">Questi dati ci servono per offrirti un servizio personalizzato e per la spedizione dei prodotti.</p>
                
                <div class="form-group">
                    <label for="country" class="form-label">Paese</label>
                    <input type="text" id="country" name="country" class="form-control" value="<?php echo htmlspecialchars($country); ?>" placeholder="Es. Italia" required>
                </div>
                
                <div class="form-group">
                    <label for="address" class="form-label">Indirizzo</label>
                    <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($address); ?>" placeholder="Via/Piazza e numero civico" required>
                </div>
                
                <div class="form-group">
                    <label for="city" class="form-label">Città</label>
                    <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($city); ?>" placeholder="La tua città" required>
                </div>
                
                <div class="form-group">
                    <label for="postal_code" class="form-label">CAP</label>
                    <input type="text" id="postal_code" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($postal_code); ?>" placeholder="Es. 12345" pattern="[0-9]{5}" required>
                </div>
                
                <!-- Pulsanti di navigazione passo 2 -->
                <div class="step-navigation">
                    <button type="button" class="btn-prev" data-step="2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5"></path>
                            <path d="m12 19-7-7 7-7"></path>
                        </svg>
                        Indietro
                    </button>
                    <button type="button" class="btn-next" data-step="2">
                        Continua
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14"></path>
                            <path d="m12 5 7 7-7 7"></path>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Step 3: Account e conferma -->
            <div class="register-step" data-step="3">
                <h3 class="register-step-title">Il tuo account Wine Club</h3>
                <p class="register-step-subtitle">Crea le tue credenziali di accesso per il Wine Club di Josetta Saffirio. L'iscrizione è completamente gratuita.</p>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" placeholder="La tua email" required>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-with-icon">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Crea una password sicura" required minlength="8" 
                               pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$" 
                               data-error-message="La password deve contenere almeno 8 caratteri, una lettera maiuscola, una lettera minuscola, un numero e un carattere speciale">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIconPassword">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <small class="form-text">La password deve contenere almeno 8 caratteri, una lettera maiuscola, una lettera minuscola, un numero e un carattere speciale</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Conferma Password</label>
                    <div class="input-with-icon">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Conferma la tua password" required data-match="#password">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIconConfirmPassword">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                
                <div class="form-group form-check">
                    <input type="checkbox" id="privacy_policy" name="privacy_policy" class="form-check-input" required>
                    <label for="privacy_policy" class="form-check-label">Ho letto e accetto la <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">Privacy Policy</a> e i <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">Termini di Servizio</a></label>
                </div>
                
                <!-- Pulsanti di navigazione passo 3 -->
                <div class="step-navigation">
                    <button type="button" class="btn-prev" data-step="3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5"></path>
                            <path d="m12 19-7-7 7-7"></path>
                        </svg>
                        Indietro
                    </button>
                    <button type="submit" class="btn-submit" name="final_submit" value="1">
                        Completa registrazione
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 13l4 4L19 7"></path>
                        </svg>
                    </button>
                </div>
            </div>
                
            <div class="login-links mt-4">
                <a href="login.php" class="login-link">Hai già un account? Accedi</a>
            </div>
            </form>
            
            <div class="register-cta">
                <p class="register-text">Hai già un account?</p>
                <a href="login.php" class="register-btn">Accedi ora</a>
            </div>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

<!-- JavaScript per la gestione degli step di registrazione -->
<script src="js/register-steps.js?v=1.1.0"></script>

<script>
// Funzione per mostrare/nascondere la password con animazione elegante
function togglePassword(inputId) {
    const passwordInput = document.getElementById(inputId);
    const eyeIconId = inputId === 'password' ? 'eyeIconPassword' : 'eyeIconConfirmPassword';
    const eyeIcon = document.getElementById(eyeIconId);
    const toggleButton = passwordInput.parentNode.querySelector('.password-toggle');
    
    if (!passwordInput || !eyeIcon || !toggleButton) {
        return;
    }
    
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
