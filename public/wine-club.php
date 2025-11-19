<?php
/**
 * Wine Club - Pagina Esclusiva
 * 
 * Pagina dedicata al Wine Club di Josetta Saffirio
 * Accesso esclusivo per membri iscritti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/email/EmailManager.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;


// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';


// Verifica se l'utente è in attesa di approvazione (stato vuoto/NULL = nuova richiesta)
$is_pending_approval = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && (($current_user['wine_club_status'] ?? '') === '' || ($current_user['wine_club_status'] ?? '') === null);

// Verifica se l'utente è in pausa
$is_paused = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'sospeso';

// Gestisce il form di login
$login_error = '';
$login_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $login_error = 'Inserisci email e password.';
    } else {
        $login_result = login_user($email, $password, $remember_me);
        if ($login_result) {
            // Login riuscito - la funzione login_user() ha già impostato la sessione
            // Reindirizza per aggiornare la pagina
            header('Location: wine-club.php');
            exit;
        } else {
            $login_error = 'Email o password non corretti.';
        }
    }
}

// Gestisce il form di registrazione al wine club
$registration_error = '';
$registration_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $birth_date = $_POST['birth_date'] ?? '';
    $country = trim($_POST['country'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $privacy_accepted = isset($_POST['privacy_accepted']);
    
    // Validazione
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $registration_error = 'Compila tutti i campi obbligatori.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $registration_error = 'Inserisci un indirizzo email valido.';
    } elseif (!$is_logged_in && (empty($password) || strlen($password) < 8)) {
        $registration_error = 'La password deve essere di almeno 8 caratteri.';
    } elseif (!$privacy_accepted) {
        $registration_error = 'Devi accettare l\'informativa sulla privacy.';
    } else {
        // Se l'utente è già loggato e sta usando la stessa email, aggiorna il suo account per il wine club
        if ($is_logged_in && $current_user && strtolower($current_user['email']) === strtolower($email)) {
            // Aggiorna l'account esistente per il wine club
            $update_data = [
                'wine_club' => 'iscritto',
                'wine_club_status' => 'rejected', // Stato iniziale: in attesa di approvazione
                'wine_club_join_date' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Aggiorna anche i dati anagrafici se forniti
            if (!empty($first_name)) $update_data['first_name'] = $first_name;
            if (!empty($last_name)) $update_data['last_name'] = $last_name;
            if (!empty($birth_date)) $update_data['birth_date'] = $birth_date;
            if (!empty($country)) $update_data['country'] = $country;
            if (!empty($address)) $update_data['address'] = $address;
            if (!empty($city)) $update_data['city'] = $city;
            if (!empty($postal_code)) $update_data['postal_code'] = $postal_code;
            if (!empty($phone)) $update_data['phone'] = $phone;
            
            $update_result = db_update('users', $update_data, 'id = ?', 'i', [$current_user['id']]);
            
            if ($update_result) {
                // Invia email di conferma ricezione richiesta
                try {
                    $emailManager = new EmailManager();
                    $userName = !empty($first_name) ? $first_name : ($current_user['first_name'] ?? 'Cliente');
                    $emailResult = $emailManager->sendWineClubRequestEmail($email, $userName);
                    
                    if ($emailResult['success']) {
                        log_info('Wine Club request email sent', [
                            'user_id' => $current_user['id'],
                            'email' => $email,
                            'email_id' => $emailResult['email_id']
                        ]);
                    } else {
                        log_wine_club_error('email_failed', 'Failed to send Wine Club request email', [
                            'user_id' => $current_user['id'],
                            'email' => $email,
                            'error' => $emailResult['error'] ?? 'Unknown error'
                        ]);
                    }
                } catch (Exception $e) {
                    log_wine_club_error('email_exception', 'Exception sending Wine Club request email', [
                        'user_id' => $current_user['id'],
                        'email' => $email,
                        'exception' => $e->getMessage()
                    ]);
                }
                
                // Invia notifica admin
                try {
                    $emailManager = new EmailManager();
                    $fullName = trim($first_name . ' ' . $last_name);
                    
                    $notificationContent = "
                        <p>È stata ricevuta una <strong>nuova richiesta di iscrizione</strong> al Wine Club.</p>
                        <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d; width:40%;'>Nome completo:</td>
                                <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($fullName) . "</td>
                            </tr>
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($email) . "</td>
                            </tr>
                            " . (!empty($phone) ? "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Telefono:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($phone) . "</td>
                            </tr>" : "") . "
                            " . (!empty($birth_date) ? "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Data di nascita:</td>
                                <td style='padding:8px 0;'>" . date('d/m/Y', strtotime($birth_date)) . "</td>
                            </tr>" : "") . "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Città:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($city ?: 'N/D') . "</td>
                            </tr>
                            <tr>
                                <td style='padding:8px 0; color:#6c757d;'>Tipo:</td>
                                <td style='padding:8px 0;'><span style='background:#e3f2fd; color:#1976d2; padding:4px 8px; border-radius:4px; font-size:12px;'>Utente esistente</span></td>
                            </tr>
                        </table>
                        <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                            <strong>⚠️ Azione richiesta:</strong> Accedi all'area admin per approvare o rifiutare la richiesta.
                        </p>
                    ";
                    
                    $notificationText = "Nuova richiesta iscrizione Wine Club\n\n" .
                        "Nome: " . $fullName . "\n" .
                        "Email: " . $email . "\n" .
                        (!empty($phone) ? "Telefono: " . $phone . "\n" : "") .
                        (!empty($birth_date) ? "Data di nascita: " . date('d/m/Y', strtotime($birth_date)) . "\n" : "") .
                        "Città: " . ($city ?: 'N/D') . "\n" .
                        "Tipo: Utente esistente\n\n" .
                        "Azione richiesta: Accedi all'area admin per approvare o rifiutare la richiesta.";
                    
                    $emailManager->sendAdminNotificationEmail(
                        'Nuova Richiesta Wine Club - ' . $fullName,
                        $notificationContent,
                        $notificationText
                    );
                } catch (Exception $e) {
                    error_log("Errore invio notifica admin Wine Club: " . $e->getMessage());
                }
                
                // Aggiorna i dati della sessione
                $_SESSION['user_wine_club'] = 'iscritto';
                // Reindirizza per mostrare la pagina di attesa
                header('Location: wine-club.php');
                exit;
            } else {
                $registration_error = 'Errore durante l\'aggiornamento del tuo account. Riprova più tardi.';
                log_wine_club_error('registration', 'Account update failed', ['user_id' => $current_user['id'], 'email' => $email]);
            }
        } else {
            // Registra un nuovo utente (register_user() fa già la verifica email)
            $user_id = register_user(
                $email,
                $password,
                $first_name,
                $last_name,
                $birth_date ?: null,
                $country ?: null,
                $address ?: null,
                $city ?: null,
                $postal_code ?: null,
                $phone ?: null,
                true, // privacy_accepted
                'customer', // role
                'iscritto' // wine_club
            );
            
            if ($user_id) {
                // Invia email di conferma ricezione richiesta
                try {
                    $emailManager = new EmailManager();
                    $emailResult = $emailManager->sendWineClubRequestEmail($email, $first_name);
                    
                    if ($emailResult['success']) {
                        log_info('Wine Club request email sent', [
                            'user_id' => $user_id,
                            'email' => $email,
                            'email_id' => $emailResult['email_id']
                        ]);
                    } else {
                        log_wine_club_error('email_failed', 'Failed to send Wine Club request email', [
                            'user_id' => $user_id,
                            'email' => $email,
                            'error' => $emailResult['error'] ?? 'Unknown error'
                        ]);
                    }
                } catch (Exception $e) {
                    log_wine_club_error('email_exception', 'Exception sending Wine Club request email', [
                        'user_id' => $user_id,
                        'email' => $email,
                        'exception' => $e->getMessage()
                    ]);
                }
                
                // Invia notifica admin
                try {
                    $emailManager = new EmailManager();
                    $fullName = trim($first_name . ' ' . $last_name);
                    
                    $notificationContent = "
                        <p>È stata ricevuta una <strong>nuova richiesta di iscrizione</strong> al Wine Club da un <strong>nuovo utente registrato</strong>.</p>
                        <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d; width:40%;'>Nome completo:</td>
                                <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($fullName) . "</td>
                            </tr>
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($email) . "</td>
                            </tr>
                            " . (!empty($phone) ? "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Telefono:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($phone) . "</td>
                            </tr>" : "") . "
                            " . (!empty($birth_date) ? "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Data di nascita:</td>
                                <td style='padding:8px 0;'>" . date('d/m/Y', strtotime($birth_date)) . "</td>
                            </tr>" : "") . "
                            <tr style='border-bottom:1px solid #dee2e6;'>
                                <td style='padding:8px 0; color:#6c757d;'>Città:</td>
                                <td style='padding:8px 0;'>" . htmlspecialchars($city ?: 'N/D') . "</td>
                            </tr>
                            <tr>
                                <td style='padding:8px 0; color:#6c757d;'>Tipo:</td>
                                <td style='padding:8px 0;'><span style='background:#c8e6c9; color:#2e7d32; padding:4px 8px; border-radius:4px; font-size:12px;'>Nuovo utente</span></td>
                            </tr>
                        </table>
                        <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                            <strong>⚠️ Azione richiesta:</strong> Accedi all'area admin per approvare o rifiutare la richiesta.
                        </p>
                    ";
                    
                    $notificationText = "Nuova richiesta iscrizione Wine Club\n\n" .
                        "Nome: " . $fullName . "\n" .
                        "Email: " . $email . "\n" .
                        (!empty($phone) ? "Telefono: " . $phone . "\n" : "") .
                        (!empty($birth_date) ? "Data di nascita: " . date('d/m/Y', strtotime($birth_date)) . "\n" : "") .
                        "Città: " . ($city ?: 'N/D') . "\n" .
                        "Tipo: Nuovo utente\n\n" .
                        "Azione richiesta: Accedi all'area admin per approvare o rifiutare la richiesta.";
                    
                    $emailManager->sendAdminNotificationEmail(
                        'Nuova Richiesta Wine Club - ' . $fullName,
                        $notificationContent,
                        $notificationText
                    );
                } catch (Exception $e) {
                    error_log("Errore invio notifica admin Wine Club: " . $e->getMessage());
                }
                
                // Auto-login dopo registrazione
                $_SESSION['user_id'] = $user_id;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'customer';
                $_SESSION['user_wine_club'] = 'iscritto';
                // Reindirizza per mostrare la pagina di attesa
                header('Location: wine-club.php');
                exit;
            } else {
                // Controlla se l'errore è dovuto a email duplicata
                // Prima verifica con get_user_by_email per maggiore affidabilità
                $existing_user = get_user_by_email($email);
                if ($existing_user) {
                    $registration_error = 'Questa email è già registrata. Se hai già un account, puoi effettuare il login.';
                    log_wine_club_error('registration', 'Email already exists', ['email' => $email, 'existing_user_id' => $existing_user['id']]);
                } elseif (email_exists($email)) {
                    $registration_error = 'Questa email è già registrata. Se hai già un account, puoi effettuare il login.';
                    log_wine_club_error('registration', 'Email already exists (fallback check)', ['email' => $email]);
                } else {
                    $registration_error = 'Errore durante la registrazione. Riprova più tardi o contatta il supporto.';
                    log_wine_club_error('registration', 'Unknown registration error', [
                        'email' => $email,
                        'first_name' => $first_name,
                        'last_name' => $last_name
                    ]);
                }
            }
        }
    }
}

// Titolo della pagina
$page_title = 'Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>


<?php
?>

<!-- Media Query Potente per Hero Title Mobile -->
<style>
@media (max-width: 768px) {
    .hero .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }
}

@media (max-width: 480px) {
    .hero .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
}
</style>

<!-- Wine Club Hero Section -->
<section class="hero">
    <?php if ($is_wine_club_member): ?>
        <!-- Contenuto per membri iscritti -->
        <div class="hero-content">
                    <div class="hero-title">
                        <h1>
                            <span data-text="Ti diamo il benvenuto nel tuo spazio riservato della cantina">Ti diamo il benvenuto nel tuo spazio riservato della cantina</span>
                        </h1>
                    </div>
                    <div class="hero-description">
                        <p>Scopri esperienze esclusive, degustazioni private e collezioni rare<br>riservate ai membri del Wine Club. Ogni momento è un viaggio sensoriale unico.</p>
                    </div>
                    <div class="hero-welcome">
                        <p><?php echo htmlspecialchars($current_user['first_name']); ?>, sei di nuovo nel posto giusto</p>
                    </div>
            <div class="hero-cta">
                <a href="dashboard.php" class="hero-button">LA MIA AREA RISERVATA</a>
            </div>
        </div>
    <?php elseif ($is_pending_approval): ?>
        <!-- Contenuto per utenti in attesa di approvazione -->
        <div class="hero-content">
            <div class="hero-title">
                <h1>
                    <span data-text="La tua richiesta è in fase di valutazione">La tua richiesta è in fase di valutazione</span>
                </h1>
            </div>
            <div class="hero-description">
                <p>Grazie per esserti iscritto al Wine Club! Stiamo prendendo in carico la tua registrazione,<br>entro 48 h potrai accedere e scoprire tutte le offerte a te dedicate, a presto!</p>
            </div>
        </div>
    <?php elseif ($is_paused): ?>
        <!-- Contenuto per utenti in pausa -->
        <div class="hero-content">
            <div class="hero-title">
                <h1>
                    <span data-text="Il tuo account è stato sospeso">Il tuo account è stato sospeso</span>
                </h1>
            </div>
            <div class="hero-description">
                <p>Il tuo accesso al Wine Club è stato temporaneamente sospeso.<br>Contattaci tramite la pagina contatti per maggiori informazioni.</p>
            </div>
        </div>
    <?php else: ?>
        <!-- Contenuto per non iscritti -->
        <div class="hero-content">
            <div class="hero-title">
                <h1>
                    <span data-text="Accedi al tuo spazio riservato">Scopri un modo diverso </span>
                    <span data-text="nel cuore della cantina.">di vivere il vino.</span>
                </h1>
            </div>
            <div class="hero-description">
                <p>Accedi alla tua area riservata e continua il tuo percorso tra selezioni dedicate,<br>inviti esclusivi e novità pensate per te.</p>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if ($is_wine_club_member): ?>
<!-- Wine Club Benefits Section per membri attivi -->
<section class="wine-club-benefits">
    <div class="benefits-header">
        <h2 class="benefits-title">I tuoi vantaggi esclusivi</h2>
        <p class="benefits-intro">Che bello riaverti qui, <?php echo htmlspecialchars($current_user['first_name']); ?>. Ecco tutto quello che ti aspetta come membro attivo del nostro Wine Club.</p>
    </div>
    
    <div class="benefits-container">
        <div class="benefit-row">
            <a href="wine-club-shop.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="100">
                    <div class="benefit-content">
                        <h3>Shop esclusivo</h3>
                        <p>La selezione riservata del Wine Club con condizioni privilegiate e accesso diretto alla nostra gamma di vini.</p>
                    </div>
                </div>
            </a>
            
            <a href="wine-club-events.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="200">
                    <div class="benefit-content">
                        <h3>Eventi dedicati</h3>
                        <p>Esperienze da condividere: degustazioni, giornate in vigna, cene con il produttore pensate per chi condivide la nostra visione.</p>
                    </div>
                </div>
            </a>
            
            <a href="wine-club-collection.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="300">
                    <div class="benefit-content">
                        <h3>Collezione vini</h3>
                        <p>La nostra collezione. Bottiglie che attraversano il tempo. Alcuni vini non si ripetono e l'accesso è riservato ai membri attivi.</p>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="benefit-row">
            <a href="wine-club-gifts.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="150">
                    <div class="benefit-content">
                        <h3>Idee regalo</h3>
                        <p>Regali che parlano di te. E di chi li riceve. Etichette dedicate, scatole brandizzate, messaggi scritti a mano.</p>
                    </div>
                </div>
            </a>
            
            <a href="personal-sommelier.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="250">
                    <div class="benefit-content">
                        <h3>Personal Sommelier</h3>
                        <p>A volte una bottiglia ha bisogno di una voce che l'accompagni. Consulenza personale per abbinamenti e scelte d'annata.</p>
                    </div>
                </div>
            </a>
            
            <a href="dashboard.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="350">
                    <div class="benefit-content">
                        <h3>Accesso anticipato</h3>
                        <p>Scopri in anteprima nuove annate, cru e riserve con disponibilità limitata riservate ai membri del Wine Club.</p>
                    </div>
                </div>
            </a>
        </div>
        
        <div class="benefit-row">
            <a href="wine-club-subscriptions.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="200">
                    <div class="benefit-content">
                        <h3>Abbonamenti membership</h3>
                        <p>Un legame costante con la cantina. Ogni quattro mesi ricevi una selezione pensata per accompagnarti nella stagione.</p>
                    </div>
                </div>
            </a>
            
            <a href="wine-club-orders.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="250">
                    <div class="benefit-content">
                        <h3>I miei ordini</h3>
                        <p>Gestisci e monitora i tuoi acquisti riservati. Tracking ordini, cronologia acquisti e gestione spedizioni.</p>
                    </div>
                </div>
            </a>
            
            <a href="dashboard.php" class="benefit-link">
                <div class="benefit-item" data-aos="fade-up" data-aos-delay="300">
                    <div class="benefit-content">
                        <h3>Contenuti riservati e aggiornamenti esclusivi</h3>
                        <p>Newsletter dedicate con anteprime, storie dalla cantina e accesso a esperienze fuori calendario pensate solo per te.</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
    
    <div class="benefits-footer">
        <div class="benefits-cta" data-aos="fade-up">
            <a href="dashboard.php" class="benefits-button">ACCEDI ALLA TUA AREA RISERVATA</a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!$is_wine_club_member && !$is_pending_approval && !$is_paused): ?>
<!-- Login/Registration Section -->
<section class="wine-club-auth">
    <div class="wine-club-container">
        <div class="auth-tabs">
            <button class="auth-tab <?php echo $is_logged_in ? 'active' : ''; ?>" data-tab="login">Accedi</button>
            <button class="auth-tab <?php echo !$is_logged_in ? 'active' : ''; ?>" data-tab="register">Unisciti al Wine Club</button>
        </div>
        
        <!-- Login Form -->
        <div class="auth-content" id="login-content" style="display: <?php echo $is_logged_in ? 'block' : 'none'; ?>;">
            <div class="auth-form-container">
                <h2>Accedi al Wine Club</h2>
                <p class="auth-description">Inserisci le tue credenziali per accedere alla tua area riservata</p>
                
                <?php if ($login_error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($login_error); ?></div>
                <?php endif; ?>
                
                <?php if ($login_success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($login_success); ?></div>
                <?php endif; ?>
                
                <form method="POST" class="wine-club-form">
                    <input type="hidden" name="action" value="login">
                    
                    <div class="form-group">
                        <label for="login_email" class="form-label">Email</label>
                        <input type="email" id="login_email" name="email" class="form-control" placeholder="Inserisci la tua email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="login_password" class="form-label">Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="login_password" name="password" class="form-control" placeholder="Inserisci la tua password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('login_password')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIconLogin">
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
                    
                    <button type="submit" class="wine-club-btn">
                        <span class="wine-club-btn-text">Accedi</span>
                    </button>
                </form>
                
                <div class="auth-links">
                    <a href="forgot-password.php" class="auth-link">Hai dimenticato la password?</a>
                    <a href="support.php" class="auth-link">Serve aiuto? Contatta il nostro supporto</a>
                </div>
            </div>
        </div>
        
        <!-- Registration Form -->
        <div class="auth-content" id="register-content" style="display: <?php echo !$is_logged_in ? 'block' : 'none'; ?>;">
            <div class="auth-form-container">
                <?php if ($is_logged_in): ?>
                    <h2>Unisciti al Wine Club</h2>
                    <p class="auth-description">Benvenuto <?php echo htmlspecialchars($current_user['first_name'] ?? ''); ?>! Entrare nel Wine Club di Saffirio significa accedere a qualcosa che non è per tutti. Un gesto che apre le porte a vini rari, esperienze dedicate e a un rapporto diretto con la cantina.</p>
                    <p class="auth-description">L'iscrizione è gratuita e ti permette di accedere a vantaggi esclusivi, riservati a chi condivide i nostri stessi valori.</p>
                <?php else: ?>
                    <h2>Un invito a scoprire, degustare, condividere</h2>
                    <p class="auth-description">Entrare nel Wine Club di Saffirio significa accedere a qualcosa che non è per tutti. Un gesto che apre le porte a vini rari, esperienze dedicate e a un rapporto diretto con la cantina.</p>
                    <p class="auth-description">L'iscrizione è gratuita e ti permette di accedere a vantaggi esclusivi, riservati a chi condivide i nostri stessi valori.</p>
                <?php endif; ?>
                
                <?php if ($registration_error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($registration_error); ?></div>
                <?php endif; ?>
                
                <?php if ($registration_success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($registration_success); ?></div>
                <?php endif; ?>
                
                <?php if ($is_logged_in): ?>
                    <div class="alert alert-info" style="background: #e7f3ff; border: 1px solid #007bff; color: #004085; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong>Dati precompilati automaticamente</strong>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="wine-club-form">
                    <input type="hidden" name="action" value="register">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">Nome *</label>
                            <input type="text" id="first_name" name="first_name" placeholder="Inserisci il tuo nome" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['first_name'] ?? '') : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name">Cognome *</label>
                            <input type="text" id="last_name" name="last_name" placeholder="Inserisci il tuo cognome" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['last_name'] ?? '') : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="birth_date">Data di nascita</label>
                        <input type="date" id="birth_date" name="birth_date" value="<?php 
                            if ($is_logged_in && !empty($current_user['birth_date'])) {
                                // Assicurati che la data sia nel formato corretto per input HTML
                                $birth_date = $current_user['birth_date'];
                                // Se la data è in formato diverso, convertila
                                if (strpos($birth_date, '/') !== false) {
                                    // Se è in formato DD/MM/YYYY, converti in YYYY-MM-DD
                                    $date_parts = explode('/', $birth_date);
                                    if (count($date_parts) === 3) {
                                        $birth_date = $date_parts[2] . '-' . str_pad($date_parts[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad($date_parts[0], 2, '0', STR_PAD_LEFT);
                                    }
                                }
                                echo htmlspecialchars($birth_date);
                            }
                        ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="country">Paese</label>
                        <input type="text" id="country" name="country" placeholder="Inserisci il tuo paese" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['country'] ?? '') : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Indirizzo di residenza</label>
                        <input type="text" id="address" name="address" placeholder="Inserisci il tuo indirizzo" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['address'] ?? '') : ''; ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">Città</label>
                            <input type="text" id="city" name="city" placeholder="Inserisci la tua città" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['city'] ?? '') : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="postal_code">CAP</label>
                            <input type="text" id="postal_code" name="postal_code" placeholder="Inserisci il CAP" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['postal_code'] ?? '') : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Telefono</label>
                        <input type="tel" id="phone" name="phone" placeholder="Inserisci il tuo numero di telefono" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['phone'] ?? '') : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="register_email" class="form-label">Email *</label>
                        <input type="email" id="register_email" name="email" class="form-control" placeholder="Inserisci la tua email" value="<?php echo $is_logged_in ? htmlspecialchars($current_user['email'] ?? '') : ''; ?>" required>
                    </div>
                    
                    <?php if (!$is_logged_in): ?>
                    <div class="form-group">
                        <label for="register_password" class="form-label">Password dedicata al Wine Club *</label>
                        <div class="input-with-icon">
                            <input type="password" id="register_password" name="password" class="form-control" placeholder="Crea una password dedicata al Wine Club" required minlength="8">
                            <button type="button" class="password-toggle" onclick="togglePassword('register_password')">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="eye-icon" id="eyeIconRegister">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-group form-check">
                        <input type="checkbox" id="privacy_accepted" name="privacy_accepted" class="form-check-input" required>
                        <label for="privacy_accepted" class="form-check-label">Accetto l'<a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">informativa sulla privacy</a> e il trattamento dei dati personali *</label>
                    </div>
                    
                    <button type="submit" class="wine-club-btn">
                        <span class="wine-club-btn-text"><?php echo $is_logged_in ? 'Unisciti al Wine Club' : 'Iscriviti al Wine Club'; ?></span>
                    </button>
                </form>
                
                <div class="registration-note">
                    <p><strong>Nota:</strong> Dopo la registrazione, riceverai un'email di conferma con il link per accedere alla tua area riservata.</p>
                </div>
            </div>
        </div>
    </div>
    </section>


<!-- FAQ Section -->
<section class="wine-club-faq">
    <div class="wine-club-container">
        <h2>DOMANDE FREQUENTI</h2>
        <p class="faq-subtitle">CONSULTA IL NOSTRO ELENCO DI RISPOSTE.<br>SE NON TROVI LA RISPOSTA CERCA PUOI SCRIVERCI A INFO@JOSETTASAFFIRIO.COM</p>
        
        <div class="faq-accordion">
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>L'iscrizione è gratuita?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Sì, registrarsi al Wine Club non comporta alcun costo. Ti permette di accedere a contenuti e vantaggi esclusivi.</p>
                </div>
            </div>
            
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>I miei dati sono al sicuro?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Assolutamente sì. Trattiamo i tuoi dati secondo la normativa vigente e non li condivideremo mai con terze parti.</p>
                </div>
            </div>
            
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>Posso cancellare il mio account in qualsiasi momento?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Certamente. Puoi gestire la tua iscrizione direttamente dalla tua area riservata.</p>
                </div>
            </div>
            
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>Come faccio a recuperare la password se la dimentico?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Clicca su "Recupera password" nella pagina di login e segui le istruzioni.</p>
                </div>
            </div>
            
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>Come funziona l'approvazione per il Wine Club?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Dopo la registrazione, la tua richiesta viene presa in carico dal nostro team. Riceverai una conferma via email entro 48 ore.</p>
                </div>
            </div>
            
            <div class="faq-accordion-item">
                <div class="faq-accordion-header">
                    <h3>Quali vantaggi offre il Wine Club?</h3>
                    <span class="faq-accordion-icon">▾</span>
                </div>
                <div class="faq-accordion-content">
                    <p>Accesso a contenuti esclusivi, inviti a eventi speciali, sconti riservati e la possibilità di scoprire collezioni rare di vini.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php endif; ?>

<script>
// Tab switching functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.auth-tab');
    const contents = document.querySelectorAll('.auth-content');
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all tabs and contents
            tabs.forEach(t => t.classList.remove('active'));
            contents.forEach(c => c.style.display = 'none');
            
            // Add active class to clicked tab and show corresponding content
            this.classList.add('active');
            document.getElementById(targetTab + '-content').style.display = 'block';
        });
    });
    
    // FAQ Accordion functionality
    const faqItems = document.querySelectorAll('.faq-accordion-item');
    
    faqItems.forEach(item => {
        const header = item.querySelector('.faq-accordion-header');
        
        header.addEventListener('click', function() {
            // Toggle current item
            item.classList.toggle('active');
            
            // Close other items (optional - remove if you want multiple open)
            faqItems.forEach(otherItem => {
                if (otherItem !== item) {
                    otherItem.classList.remove('active');
                }
            });
        });
    });
});

// Funzione per mostrare/nascondere la password con animazione elegante
function togglePassword(inputId) {
    const passwordInput = document.getElementById(inputId);
    const eyeIcon = document.getElementById('eyeIcon' + (inputId.includes('login') ? 'Login' : 'Register'));
    const toggleButton = passwordInput.parentNode.querySelector('.password-toggle');
    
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

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
