<?php
/**
 * CRM Viti - Pagina 500
 * 
 * Pagina personalizzata per errori 500 (errore interno del server)
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';

// Assicura che BASE_URL sia definito
if (!defined('BASE_URL')) {
    // Fallback: costruisci BASE_URL dal server
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    define('BASE_URL', $protocol . $host . $path);
}

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Imposta il codice di stato HTTP 500
http_response_code(500);

// Titolo della pagina
$page_title = 'Errore del server - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
.error-500-container {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #fefdfb 0%, #f8f6f3 50%, #f1ece6 100%);
}

.error-500-content {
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

.error-500-icon {
    font-size: 5rem;
    margin-bottom: 1.5rem;
    color: #dc2626;
}

.error-500-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 400;
    color: #1a1a1a;
    margin-bottom: 1rem;
    line-height: 1.2;
}

.error-500-message {
    font-size: 1.1rem;
    color: #666;
    line-height: 1.6;
    margin-bottom: 2.5rem;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.error-500-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.error-500-button {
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

.error-500-button:hover {
    background: #b89951;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(201, 169, 97, 0.3);
}

.error-500-button:active {
    transform: translateY(0);
}

.error-500-countdown {
    margin-top: 2rem;
    font-size: 0.9rem;
    color: #999;
}

.error-500-countdown strong {
    color: var(--primary-gold, #C9A961);
    font-weight: 600;
}

@media (max-width: 768px) {
    .error-500-title {
        font-size: 1.8rem;
    }
    
    .error-500-message {
        font-size: 1rem;
    }
    
    .error-500-button {
        padding: 12px 24px;
        font-size: 0.9rem;
    }
}
</style>

<div class="error-500-container">
    <div class="error-500-content">
        <div class="error-500-icon">⚠️</div>
        <h1 class="error-500-title">Qualcosa è andato storto</h1>
        <p class="error-500-message">
            Si è verificato un errore interno del server. Il nostro team è stato notificato e sta lavorando per risolvere il problema.
        </p>
        <div class="error-500-actions">
            <a href="<?php echo BASE_URL; ?>/index.php" class="error-500-button">Torna alla Home</a>
            <a href="javascript:history.back()" class="error-500-button" style="background: #f3f4f6; color: #1a1a1a; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                Torna Indietro
            </a>
        </div>
        <div class="error-500-countdown">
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

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

