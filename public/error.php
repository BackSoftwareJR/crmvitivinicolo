<?php
/**
 * CRM Viti - Pagina di Errore Generica
 * 
 * Pagina personalizzata per errori generici (session expired, accesso negato, ecc.)
 */

// Abilita la visualizzazione degli errori temporaneamente per debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni con gestione errori
try {
    if (file_exists(BASEPATH . '/src/config.php')) {
        require_once BASEPATH . '/src/config.php';
    }
} catch (Exception $e) {
    // Se c'è un errore nel config, usa valori di default
    if (!defined('APP_NAME')) {
        define('APP_NAME', 'Josetta Saffirio');
    }
}

// Assicura che BASE_URL sia definito (fallback solo se non definito dal config)
if (!defined('BASE_URL')) {
    // Fallback: costruisci BASE_URL dal server
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    // Rimuovi /public se presente nel path
    $path = str_replace('/public', '', $path);
    define('BASE_URL', $protocol . $host . ($path !== '/' ? $path : ''));
}

// Assicura che APP_NAME sia definito
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Josetta Saffirio');
}

// Inizializza la sessione solo se SESSION_NAME è definito
if (defined('SESSION_NAME') && session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Determina il tipo di errore e il messaggio
$error_type = $_GET['type'] ?? $_GET['error'] ?? 'generic';
$error_title = 'Qualcosa è andato storto';
$error_message = 'Si è verificato un errore. Riprova più tardi.';
$redirect_url = 'index.php'; // Percorso relativo perché siamo in public/
$redirect_delay = 5;

// Mappa dei tipi di errore
$error_messages = [
    'session_expired' => [
        'title' => 'Sessione scaduta',
        'message' => 'La tua sessione è scaduta per motivi di sicurezza. Effettua nuovamente l\'accesso per continuare.',
        'redirect' => 'index.php',
        'delay' => 3
    ],
    'login_expired' => [
        'title' => 'Sessione scaduta',
        'message' => 'La tua sessione è scaduta per motivi di sicurezza. Effettua nuovamente l\'accesso per continuare.',
        'redirect' => 'index.php',
        'delay' => 3
    ],
    'not_authenticated' => [
        'title' => 'Accesso richiesto',
        'message' => 'Devi effettuare l\'accesso per visualizzare questa pagina.',
        'redirect' => 'index.php',
        'delay' => 3
    ],
    'access_denied' => [
        'title' => 'Accesso negato',
        'message' => 'Non hai i permessi necessari per accedere a questa risorsa.',
        'redirect' => 'index.php',
        'delay' => 5
    ],
    'generic' => [
        'title' => 'Qualcosa è andato storto',
        'message' => 'Si è verificato un errore. Riprova più tardi o torna alla home.',
        'redirect' => 'index.php',
        'delay' => 5
    ]
];

// Ottieni i dettagli dell'errore
if (isset($error_messages[$error_type])) {
    $error_config = $error_messages[$error_type];
    $error_title = $error_config['title'];
    $error_message = $error_config['message'];
    $redirect_url = $error_config['redirect']; // Percorso relativo
    $redirect_delay = $error_config['delay'];
}

// Imposta il codice di stato HTTP appropriato
$http_code = in_array($error_type, ['access_denied', 'not_authenticated']) ? 403 : 401;
http_response_code($http_code);

// Titolo della pagina
$page_title = $error_title . ' - ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body style="margin: 0; padding: 0; font-family: 'Inter', sans-serif;">

<style>
.error-container {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #fefdfb 0%, #f8f6f3 50%, #f1ece6 100%);
}

.error-content {
    text-align: center;
    max-width: 600px;
    animation: fadeInUp 0.6s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.error-icon {
    font-size: 5rem;
    margin-bottom: 1.5rem;
    color: #C9A961;
}

.error-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 1rem;
    line-height: 1.2;
}

.error-message {
    font-size: 1.1rem;
    color: #666;
    line-height: 1.6;
    margin-bottom: 2.5rem;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.error-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.error-button {
    display: inline-block;
    padding: 14px 32px;
    background: var(--primary-gold, #C9A961);
    color: #fff;
    text-decoration: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(201, 169, 97, 0.2);
}

.error-button:hover {
    background: #b89951;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
}

.error-button:active {
    transform: translateY(0);
}

.error-button-secondary {
    background: #f3f4f6;
    color: #1a1a1a;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.error-button-secondary:hover {
    background: #e5e7eb;
}

.error-countdown {
    margin-top: 2rem;
    font-size: 0.9rem;
    color: #999;
}

.error-countdown strong {
    color: var(--primary-gold, #C9A961);
    font-weight: 600;
    cursor: pointer;
}

@media (max-width: 768px) {
    .error-title {
        font-size: 1.8rem;
    }
    
    .error-message {
        font-size: 1rem;
    }
    
    .error-button {
        padding: 12px 24px;
        font-size: 0.9rem;
    }
}
</style>

<div class="error-container">
    <div class="error-content">
        <div class="error-icon">⚠️</div>
        <h1 class="error-title"><?php echo htmlspecialchars($error_title); ?></h1>
        <p class="error-message">
            <?php echo htmlspecialchars($error_message); ?>
        </p>
        <div class="error-actions">
            <a href="index.php" class="error-button">Torna alla Home</a>
            <a href="login.php" class="error-button error-button-secondary">
                Accedi
            </a>
        </div>
        <div class="error-countdown">
            Verrai reindirizzato tra <strong id="countdown"><?php echo $redirect_delay; ?></strong> secondi...
        </div>
    </div>
</div>

<script>
(function() {
    let countdown = <?php echo $redirect_delay; ?>;
    const countdownElement = document.getElementById('countdown');
    const redirectUrl = '<?php echo htmlspecialchars($redirect_url, ENT_QUOTES, 'UTF-8'); ?>';
    
    // Aggiorna il countdown ogni secondo
    const interval = setInterval(function() {
        countdown--;
        if (countdownElement) {
            countdownElement.textContent = countdown;
        }
        
        if (countdown <= 0) {
            clearInterval(interval);
            window.location.href = redirectUrl;
        }
    }, 1000);
    
    // Permetti di annullare il redirect cliccando sul countdown
    if (countdownElement) {
        countdownElement.title = 'Clicca per annullare il redirect automatico';
        countdownElement.addEventListener('click', function() {
            clearInterval(interval);
            countdownElement.parentElement.style.display = 'none';
        });
    }
})();
</script>

</body>
</html>

