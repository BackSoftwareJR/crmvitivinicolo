<?php
/**
 * Personal Sommelier - Pagina di Conferma
 * 
 * Pagina di conferma per le richieste Personal Sommelier
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato e membro del wine club
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Se non è un membro del wine club, reindirizza
if (!$is_logged_in || !$is_wine_club_member) {
    header('Location: personal-sommelier.php');
    exit;
}

// Recupera il tipo di richiesta
$request_type = $_GET['type'] ?? 'consulenza';
$request_type_text = $request_type === 'consulenza' ? 'Consulenza' : 'Incontro Personalizzato';

// Titolo della pagina
$page_title = 'Conferma Richiesta - Personal Sommelier - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>


<!-- Confirmation Content Section -->
<section class="confirmation-content" style="margin-top: 50px;">
    <div class="container">
        <div class="confirmation-card" style="margin-top: 50px;">
            <div class="confirmation-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                </svg>
            </div>
            
            <div class="confirmation-details">
                <h2>Richiesta Inviata con Successo</h2>
                <p class="confirmation-subtitle">Ciao <?php echo htmlspecialchars($current_user['first_name']); ?>, la tua richiesta è stata registrata.</p>
                
                <div class="request-info">
                    <div class="info-item">
                        <strong>Tipo di richiesta:</strong>
                        <span><?php echo htmlspecialchars($request_type_text); ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Data invio:</strong>
                        <span><?php echo date('d/m/Y H:i'); ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Stato:</strong>
                        <span class="status-pending">In attesa di risposta</span>
                    </div>
                </div>
                
                <div class="next-steps">
                    <h3>Prossimi passi</h3>
                    <ul>
                        <li>Il nostro team esaminerà la tua richiesta</li>
                        <li>Ti contatteremo entro 24-48 ore</li>
                        <li>Organizzeremo insieme la tua consulenza</li>
                    </ul>
                </div>
                
                <div class="contact-info">
                    <h3>Hai domande?</h3>
                    <p>Se hai bisogno di modificare o cancellare la tua richiesta, contattaci:</p>
                    <div class="contact-methods">
                        <a href="mailto:info@josettasaffirio.com" class="contact-method">
                            <i class="fas fa-envelope"></i>
                            <span>info@josettasaffirio.com</span>
                        </a>
                    </div>
                </div>
                
                <div class="cta-section">
                    <a href="wine-club.php" class="cta-button primary">
                        <span>Torna al Wine Club</span>
                    </a>
                    <a href="personal-sommelier.php" class="cta-button secondary">
                        <span>Altre Richieste</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Personal Sommelier Confirmation Styles */
.personal-sommelier-confirmation-hero {
    background: white;
    min-height: 50vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #2c2c2c;
    padding: 80px 20px;
}

.confirmation-content {
    padding: 80px 0;
    background: white;
}

.container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 20px;
}

.confirmation-card {
    background: white;
    border-radius: 16px;
    padding: 60px 40px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    text-align: center;
}

.confirmation-icon {
    color: #28a745;
    margin-bottom: 30px;
}

.confirmation-details h2 {
    font-size: 2.2rem;
    color: #000;
    margin-bottom: 15px;
    font-weight: 600;
}

.confirmation-subtitle {
    font-size: 1.2rem;
    color: #333;
    margin-bottom: 40px;
}

.request-info {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 40px;
    text-align: left;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #e9ecef;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item strong {
    color: #2c2c2c;
    font-weight: 600;
}

.status-pending {
    color: #fd7e14;
    font-weight: 500;
    background: #fff3cd;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
}

.next-steps {
    text-align: left;
    margin-bottom: 40px;
}

.next-steps h3 {
    font-size: 1.3rem;
    color: #2c2c2c;
    margin-bottom: 20px;
    font-weight: 500;
}

.next-steps ul {
    list-style: none;
    padding: 0;
}

.next-steps li {
    padding: 8px 0;
    color: #555;
    position: relative;
    padding-left: 25px;
}

.next-steps li:before {
    content: "✓";
    color: #28a745;
    font-weight: bold;
    position: absolute;
    left: 0;
}

.contact-info {
    background: #e7f3ff;
    border-radius: 12px;
    padding: 30px;
    margin-bottom: 40px;
    text-align: left;
}

.contact-info h3 {
    font-size: 1.3rem;
    color: #2c2c2c;
    margin-bottom: 15px;
    font-weight: 500;
}

.contact-info p {
    color: #555;
    margin-bottom: 20px;
}

.contact-methods {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.contact-method {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #A39067;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s ease;
}

.contact-method:hover {
    color: #8a7a5a;
}

.cta-section {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.cta-button {
    display: inline-block;
    padding: 15px 30px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 2px solid transparent;
    font-size: 16px;
}

.cta-button.primary {
    background: #A39067;
    color: white;
    border-color: #A39067;
}

.cta-button.primary:hover {
    background: #8a7a5a;
    border-color: #8a7a5a;
    transform: translateY(-2px);
}

.cta-button.secondary {
    background: transparent;
    color: #A39067;
    border-color: #A39067;
}

.cta-button.secondary:hover {
    background: #A39067;
    color: white;
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 768px) {
    .confirmation-card {
        padding: 40px 20px;
    }
    
    .confirmation-details h2 {
        font-size: 1.8rem;
    }
    
    .request-info,
    .contact-info {
        padding: 20px;
    }
    
    .info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .contact-methods {
        flex-direction: column;
    }
    
    .cta-section {
        flex-direction: column;
        align-items: center;
    }
    
    .cta-button {
        width: 100%;
        max-width: 300px;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
