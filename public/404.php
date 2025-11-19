<?php
/**
 * CRM Viti - Pagina 404
 * 
 * Pagina personalizzata per errori 404 (pagina non trovata)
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

// Imposta il codice di stato HTTP 404
http_response_code(404);

// Titolo della pagina
$page_title = 'Pagina non trovata - ' . APP_NAME;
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
.error-404-container {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #fefdfb 0%, #f8f6f3 50%, #f1ece6 100%);
}

.error-404-content {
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

.error-404-number {
    font-family: 'Playfair Display', serif;
    font-size: 8rem;
    font-weight: 300;
    color: var(--primary-gold, #C9A961);
    line-height: 1;
    margin-bottom: 1rem;
    letter-spacing: -0.05em;
}

.error-404-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 1rem;
    line-height: 1.2;
}

.error-404-message {
    font-size: 1.1rem;
    color: #666;
    line-height: 1.6;
    margin-bottom: 2.5rem;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.error-404-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.error-404-button {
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

.error-404-button:hover {
    background: #b89951;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
}

.error-404-button:active {
    transform: translateY(0);
}

.error-404-countdown {
    margin-top: 2rem;
    font-size: 0.9rem;
    color: #999;
}

.error-404-countdown strong {
    color: var(--primary-gold, #C9A961);
    font-weight: 600;
}

@media (max-width: 768px) {
    .error-404-number {
        font-size: 5rem;
    }
    
    .error-404-title {
        font-size: 1.8rem;
    }
    
    .error-404-message {
        font-size: 1rem;
    }
    
    .error-404-button {
        padding: 12px 24px;
        font-size: 0.9rem;
    }
}
</style>

<div class="error-404-container">
    <div class="error-404-content">
        <div class="error-404-number">404</div>
        <h1 class="error-404-title">Qualcosa è andato storto</h1>
        <p class="error-404-message">
            La pagina che stai cercando non è stata trovata. Potrebbe essere stata spostata, eliminata o l'URL potrebbe essere errato.
        </p>
        <div class="error-404-actions">
            <a href="<?php echo rtrim(BASE_URL, '/'); ?>/index.php" class="error-404-button">Torna alla Home</a>
            <a href="javascript:history.back()" class="error-404-button" style="background: #f3f4f6; color: #1a1a1a; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                Torna Indietro
            </a>
        </div>
        <div class="error-404-countdown">
            Verrai reindirizzato alla home tra <strong id="countdown">5</strong> secondi...
        </div>
    </div>
</div>

<script>
(function() {
    let countdown = 5;
    const countdownElement = document.getElementById('countdown');
    const redirectUrl = '<?php echo rtrim(BASE_URL, '/'); ?>/index.php';
    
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
        countdownElement.style.cursor = 'pointer';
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

