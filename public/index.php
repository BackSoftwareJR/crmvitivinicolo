<?php
/**
 * CRM Viti - Index
 * 
 * Punto di ingresso principale dell'applicazione
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/wines.php';
require_once BASEPATH . '/src/events.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Ottiene i vini in evidenza
$featured_wines = get_featured_wines(4);

// Ottiene gli eventi futuri pubblici
$upcoming_events = get_upcoming_events('public', 3);

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto';

// Gestisce il messaggio di benvenuto per la registrazione wine club
$welcome_message = '';
$show_welcome_message = false;
if (isset($_SESSION['wine_club_registration_success']) && $_SESSION['wine_club_registration_success']) {
    $welcome_message = $_SESSION['welcome_message'] ?? 'Benvenuto nel Wine Club!';
    $show_welcome_message = true;
    // Rimuove il flag dalla sessione per non mostrare il messaggio di nuovo
    unset($_SESSION['wine_club_registration_success']);
    unset($_SESSION['welcome_message']);
}

// Titolo della pagina
$page_title = 'Home - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Hero Section with Immersive Experience -->
<style>
/* Media Query Potente per Hero Title Mobile */
@media (max-width: 768px) {
    .hero .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .hero .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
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
}
</style>

<section class="hero">
    <?php if ($show_welcome_message): ?>
    <div class="welcome-message" style="position: fixed; top: 20px; left: 50%; transform: translateX(-50%); background: #A39067; color: white; padding: 15px 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); z-index: 1000; font-weight: 500; text-align: center; max-width: 90%;">
        <?php echo htmlspecialchars($welcome_message); ?>
    </div>
    <?php endif; ?>
    
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="Per chi ha scelto il vino">Per chi ha scelto il vino</span>
                <span data-text="come modo di stare nel tempo.">come modo di stare nel tempo.</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Immergiti nel mondo del vino attraverso degustazioni raffinate,<br>visite private in cantina e momenti unici nelle Langhe. Ogni esperienza è un viaggio sensoriale indimenticabile.</p>
        </div>
        <?php if (!$is_wine_club_member): ?>
            <div class="hero-cta">
                <a href="wine-club.php" class="hero-button">ENTRA NEL WINE CLUB</a>
            </div>
        <?php else: ?>
            <div class="hero-welcome">
                <p><?php echo htmlspecialchars($current_user['first_name']); ?>, sei di nuovo nel posto giusto</p>
            </div>
            <div class="hero-cta">
                <a href="dashboard.php" class="hero-button">LA MIA AREA RISERVATA</a>
            </div>
        <?php endif; ?>
    </div>
</section>


<section class="wine-club-benefits">
    <div class="benefits-header">
        <h2 class="benefits-title">Le porte che si aprono per te</h2>
        <p class="benefits-intro">Non tutti possono accedere a questi vantaggi. Il Wine Club è un luogo pensato per chi cerca autenticità, attenzione e relazioni durature.</p>
    </div>
    
    <div class="benefits-container">
        <div class="benefit-row">
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="100">
                <div class="benefit-content">
                    <h3>Condizioni riservate per gli acquisti</h3>
                    <p>Prezzi diretti dalla cantina, vantaggi esclusivi e offerte dedicate ai membri.</p>
                </div>
            </div>
            
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="200">
                <div class="benefit-content">
                    <h3>Accesso anticipato a edizioni limitate</h3>
                    <p>Scopri in anteprima nuove annate, cru e riserve con disponibilità limitata.</p>
                </div>
            </div>
            
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="300">
                <div class="benefit-content">
                    <h3>Eventi privati e inviti su selezione</h3>
                    <p>Degustazioni, giornate in vigna, cene con il produttore: esperienze pensate per chi condivide la nostra visione.</p>
                </div>
            </div>
        </div>
        
        <div class="benefit-row">
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="150">
                <div class="benefit-content">
                    <h3>Box in abbonamento curati dalla cantina</h3>
                    <p>Ricevi selezioni stagionali con condizioni privilegiate e formule su misura.</p>
                </div>
            </div>
            
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="250">
                <div class="benefit-content">
                    <h3>Consulenza personale con il nostro team</h3>
                    <p>Un contatto diretto per consigli su abbinamenti, scelte d'annata e regali speciali.</p>
                </div>
            </div>
            
            <div class="benefit-item" data-aos="fade-up" data-aos-delay="350">
                <div class="benefit-content">
                    <h3>Regali personalizzati, confezioni su richiesta</h3>
                    <p>Etichette dedicate, scatole brandizzate, messaggi scritti a mano: ogni dono può essere curato nei dettagli.</p>
                </div>
            </div>
        </div>
        
        <div class="benefit-row">
            <div class="benefit-item centered" data-aos="fade-up" data-aos-delay="200">
                <div class="benefit-content">
                    <h3>Contenuti riservati e aggiornamenti esclusivi</h3>
                    <p>Newsletter dedicate con anteprime, storie dalla cantina e accesso a esperienze fuori calendario.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="benefits-footer">
        <?php if (!$is_wine_club_member): ?>
            <div class="benefits-cta" data-aos="fade-up">
                <a href="wine-club.php" class="benefits-button">ENTRA NEL WINE CLUB</a>
            </div>
        <?php else: ?>
            <div class="benefits-cta" data-aos="fade-up">
                <p class="welcome-back"><?php echo htmlspecialchars($current_user['first_name']); ?>, sei di nuovo nel posto giusto</p>
            </div>
        <?php endif; ?>
    </div>
</section>




<!-- Wine Club Subscription Section -->
<section class="subscription-section" data-aos="fade-up">
    <div class="container">
        <div class="subscription-content">
            <div class="subscription-header">
                <h2 class="subscription-title">Un legame costante <br>con la cantina.</h2>
                <p class="subscription-intro">Quattro volte l'anno ricevi una selezione curata direttamente in cantina. Bottiglie pensate per accompagnare la stagione, raccontare il lavoro in vigna e mantenere viva la relazione tra chi produce e chi sceglie.</p>
            </div>
            
            <div class="subscription-boxes" data-aos="fade-up" data-aos-delay="100">
                <?php 
                $target_url = $is_wine_club_member ? "wine-club-subscriptions.php" : "register.php";
                ?>
                <a href="<?php echo $target_url; ?>?type=classico" class="box-link">
                    <div class="subscription-box">
                        <div class="box-header">
                            <h3>Abbonamento Classico</h3>
                        </div>
                        <div class="box-content">
                            <ul class="box-features">
                                <li>6 bottiglie selezionate</li>
                                <li>Schede tecniche dei vini</li>
                                <li>Accesso a eventi esclusivi</li>
                                <li>Spedizione gratuita</li>
                            </ul>
                        </div>
                    </div>
                </a>
                
                <a href="<?php echo $target_url; ?>?type=premium" class="box-link">
                    <div class="subscription-box featured">
                        <div class="box-header">
                            <h3>Abbonamento Premium</h3>
                        </div>
                        <div class="box-content">
                            <ul class="box-features">
                                <li>12 bottiglie selezionate</li>
                                <li>Schede tecniche dei vini</li>
                                <li>Accesso a eventi esclusivi</li>
                                <li>Spedizione gratuita</li>
                                <li>Sconto del 10% sugli acquisti</li>
                                <li>Invito annuale in cantina</li>
                            </ul>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="subscription-cta" data-aos="fade-up" data-aos-delay="200">
                <?php if (!$is_wine_club_member): ?>
                    <a href="wine-club.php" class="subscription-button">ENTRA NEL WINE CLUB</a>
                <?php else: ?>
                    <a href="wine-club-subscriptions.php" class="subscription-button">SCEGLI IL TUO ABBONAMENTO</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>


<?php if ($show_welcome_message): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const welcomeMessage = document.querySelector('.welcome-message');
    if (welcomeMessage) {
        // Mostra il messaggio con animazione
        welcomeMessage.style.opacity = '0';
        welcomeMessage.style.transform = 'translateX(-50%) translateY(-20px)';
        welcomeMessage.style.transition = 'all 0.3s ease-out';
        
        setTimeout(() => {
            welcomeMessage.style.opacity = '1';
            welcomeMessage.style.transform = 'translateX(-50%) translateY(0)';
        }, 100);
        
        // Nasconde il messaggio dopo 4 secondi
        setTimeout(() => {
            welcomeMessage.style.opacity = '0';
            welcomeMessage.style.transform = 'translateX(-50%) translateY(-20px)';
            setTimeout(() => {
                welcomeMessage.remove();
            }, 300);
        }, 4000);
    }
});
</script>
<?php endif; ?>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
