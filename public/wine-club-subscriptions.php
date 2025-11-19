<?php
/**
 * Wine Club - Abbonamenti
 * 
 * Pagina dedicata agli abbonamenti del Wine Club
 * Accesso esclusivo per membri iscritti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/subscriptions.php';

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

// Verifica se l'utente è in attesa di approvazione
$is_pending_approval = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && (($current_user['wine_club_status'] ?? '') === '' || ($current_user['wine_club_status'] ?? '') === null);

// Verifica se l'utente è in pausa
$is_paused = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'sospeso';

// Verifica se l'utente ha già un abbonamento attivo
$has_active_subscription = false;
$active_subscription = null;
if ($is_wine_club_member && $current_user) {
    $has_active_subscription = has_active_subscription($current_user['id']);
    if ($has_active_subscription) {
        $active_subscription = get_active_user_subscription($current_user['id']);
    }
}

// Gestisce la selezione dell'abbonamento
$subscription_error = '';
$subscription_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'select_subscription') {
    $subscription_type = $_POST['subscription_type'] ?? '';
    
    if (empty($subscription_type)) {
        $subscription_error = 'Seleziona un tipo di abbonamento.';
    } elseif (!$is_logged_in || !$is_wine_club_member) {
        $subscription_error = 'Accesso non autorizzato.';
    } elseif ($has_active_subscription) {
        $subscription_error = 'Hai già un abbonamento attivo. Gestisci il tuo abbonamento dalla tua area riservata.';
    } else {
        // Salva la selezione nella sessione
        $_SESSION['selected_subscription'] = [
            'type' => $subscription_type,
            'timestamp' => time()
        ];
        
        // Reindirizza alla pagina di checkout per abbonamenti
        header('Location: subscription-checkout.php?type=' . urlencode($subscription_type));
        exit;
    }
}

// Titolo della pagina
$page_title = 'Abbonamenti Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Wine Club Subscriptions Hero Section -->
<section class="hero wine-club-subscriptions-hero">
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="Abbonamenti membership">Abbonamenti membership</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Ogni quattro mesi ricevi una selezione pensata per accompagnarti nella stagione.<br>Nessuna fretta, nessuna scelta obbligata: solo il piacere di lasciarti guidare da chi il vino lo fa ogni giorno.</p>
        </div>
        <div class="hero-subtitle">
            <p>Le box sono composte direttamente dalla cantina, con bottiglie scelte in base all'annata, al momento, e al valore che portano con sé.</p>
        </div>
        
        <?php if ($is_logged_in): ?>
        <div class="hero-cta" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem; opacity: 0; transform: translateY(30px); animation: titleReveal 1.5s cubic-bezier(0.19, 1, 0.22, 1) 1s forwards;">
            <?php if ($has_active_subscription): ?>
            <a href="my-subscription.php" class="hero-button subscriptions-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                Visualizza il tuo abbonamento
                </a>
            <?php else: ?>
            <a href="#subscriptions" class="hero-button subscriptions-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                Scopri gli abbonamenti
                </a>
            <?php endif; ?>
        </div>
        <style>
        .subscriptions-hero-btn:hover {
            background-color: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3) !important;
        }
        </style>
        <?php endif; ?>
    </div>
</section>

<!-- Subscriptions Section -->
<section id="subscriptions" class="wine-club-subscriptions">
    <div class="subscriptions-container">
        <div class="subscriptions-header">
            <h2>Due formule di abbonamento</h2>
            <p class="subscriptions-subtitle">SCEGLI IL TUO PERCORSO</p>
        </div>
        
        <div class="subscriptions-grid">
            <!-- Abbonamento Radici -->
            <?php if ($is_wine_club_member): ?>
                <?php if ($has_active_subscription): ?>
                    <a href="my-subscription.php" class="subscription-option radici-option clickable-box" data-aos="fade-up" data-aos-delay="100">
                <?php else: ?>
                    <form method="POST" action="" class="subscription-option radici-option clickable-box" data-aos="fade-up" data-aos-delay="100">
                        <input type="hidden" name="action" value="select_subscription">
                        <input type="hidden" name="subscription_type" value="box_6">
                <?php endif; ?>
            <?php else: ?>
                <a href="wine-club.php" class="subscription-option radici-option clickable-box" data-aos="fade-up" data-aos-delay="100">
            <?php endif; ?>
                <div class="option-header">
                    <h2>Abbonamento Radici</h2>
                    <p class="option-subtitle">6 BOTTIGLIE PER 4 VOLTE L'ANNO</p>
                </div>
                
                <div class="option-content">
                    <p class="option-intro">Per chi vuole scoprire, con continuità, l'essenza della nostra produzione.</p>
                    
                    <div class="option-details">
                        <p>Riceverai un totale di 6 bottiglie Fra cui:</p>
                        <ul class="option-features">
                            <li>1 Langhe Nebbiolo</li>
                            <li>1 Barolo del comune di Monforte d'Alba DOCG</li>
                            <li>1 Barbera d'Alba Superiore</li>
                            <li>+3 bottiglie selezionate dalla cantina fra cui: vino, vermouth, grappa, olio EVO da raccolta selezionata.</li>
                        </ul>
                    </div>
                    
                    <div class="option-pricing">
                        <div class="price-display">
                            <span class="price-label">PREZZO:</span>
                            <span class="price-amount">150€</span>
                        </div>
                        <p class="price-details">(a volta) a singolo box da 6 bottiglie l'anno (1 ogni 4 mesi)</p>
                        <p class="shipping-info">
                            <svg class="shipping-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M20 8H17V4H3C1.9 4 1 4.9 1 6V17H3C3 18.66 4.34 20 6 20S9 18.66 9 17H15C15 18.66 16.34 20 18 20S21 18.66 21 17H23V12L20 8ZM6 18.5C5.17 18.5 4.5 17.83 4.5 17S5.17 15.5 6 15.5S7.5 16.17 7.5 17S6.83 18.5 6 18.5ZM18 18.5C17.17 18.5 16.5 17.83 16.5 17S17.17 15.5 18 15.5S19.5 16.17 19.5 17S18.83 18.5 18 18.5ZM17 12V10H19.5L21.46 12H17Z" fill="#A39067"/>
                            </svg>
                            Spedizioni in Italia incluse
                        </p>
                    </div>
                </div>

                <div class="option-cta">
                    <div class="btn-subscribe">
                        <?php if ($has_active_subscription): ?>
                            VISUALIZZA IL TUO ABBONAMENTO
                        <?php elseif ($is_wine_club_member): ?>
                            SCEGLI RADICI
                        <?php else: ?>
                            ENTRÀ NEL WINE CLUB
                        <?php endif; ?>
                    </div>
                </div>
            <?php if ($is_wine_club_member && !$has_active_subscription): ?>
                </form>
            <?php else: ?>
                </a>
            <?php endif; ?>
            
            <!-- Abbonamento Cru -->
            <?php if ($is_wine_club_member): ?>
                <?php if ($has_active_subscription): ?>
                    <a href="my-subscription.php" class="subscription-option cru-option clickable-box" data-aos="fade-up" data-aos-delay="200">
                <?php else: ?>
                    <form method="POST" action="" class="subscription-option cru-option clickable-box" data-aos="fade-up" data-aos-delay="200">
                        <input type="hidden" name="action" value="select_subscription">
                        <input type="hidden" name="subscription_type" value="box_12">
                <?php endif; ?>
            <?php else: ?>
                <a href="wine-club.php" class="subscription-option cru-option clickable-box" data-aos="fade-up" data-aos-delay="200">
            <?php endif; ?>
                <div class="option-header">
                    <h2>Abbonamento Cru</h2>
                    <p class="option-subtitle">12 BOTTIGLIE PER 4 VOLTE L'ANNO</p>
                </div>
                
                <div class="option-content">
                    <p class="option-intro">Per chi apprezza il carattere unico di ogni grande vino.</p>
                    
                    <div class="option-details">
                        <p>Riceverai un totale di 12 bottiglie Fra cui:</p>
                        <ul class="option-features">
                            <li>2 Langhe Nebbiolo</li>
                            <li>2 Barolo del comune di Monforte</li>
                            <li>2 Barbera d'Alba Superiore</li>
                            <li>+ 6 bottiglie selezionate dalla cantina fra: vino, vermouth, grappa, olio EVO da raccolta selezionata.</li>
                        </ul>
                    </div>
                    
                    <div class="option-pricing">
                        <div class="price-display">
                            <span class="price-label">PREZZO:</span>
                            <span class="price-amount">290€</span>
                        </div>
                        <p class="price-details">(a volta) a singolo box da 12 bottiglie l'anno (1 ogni 4 mesi)</p>
                        <p class="shipping-info">
                            <svg class="shipping-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M20 8H17V4H3C1.9 4 1 4.9 1 6V17H3C3 18.66 4.34 20 6 20S9 18.66 9 17H15C15 18.66 16.34 20 18 20S21 18.66 21 17H23V12L20 8ZM6 18.5C5.17 18.5 4.5 17.83 4.5 17S5.17 15.5 6 15.5S7.5 16.17 7.5 17S6.83 18.5 6 18.5ZM18 18.5C17.17 18.5 16.5 17.83 16.5 17S17.17 15.5 18 15.5S19.5 16.17 19.5 17S18.83 18.5 18 18.5ZM17 12V10H19.5L21.46 12H17Z" fill="#A39067"/>
                            </svg>
                            Spedizioni in Italia incluse
                        </p>
                    </div>
                </div>
                
                <div class="option-cta">
                    <div class="btn-subscribe">
                        <?php if ($has_active_subscription): ?>
                            VISUALIZZA IL TUO ABBONAMENTO
                        <?php elseif ($is_wine_club_member): ?>
                            SCEGLI CRU
                        <?php else: ?>
                            ENTRÀ NEL WINE CLUB
                        <?php endif; ?>
                    </div>
                </div>
            <?php if ($is_wine_club_member && !$has_active_subscription): ?>
                </form>
            <?php else: ?>
                </a>
            <?php endif; ?>
        </div>
        
        <?php if ($subscription_error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($subscription_error); ?></div>
        <?php endif; ?>
        
        <?php if ($subscription_success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($subscription_success); ?></div>
        <?php endif; ?>
    </div>
</section>

<!-- Come funziona l'abbonamento Section -->
<section class="subscription-process">
    <div class="process-container">
        <div class="process-header">
            <h2>Come funziona l'abbonamento</h2>
        </div>
        
        <div class="process-content">
            <div class="process-step">
                <div class="step-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 9V7L15 1H5C3.89 1 3 1.89 3 3V21C3 22.11 3.89 23 5 23H19C20.11 23 21 22.11 21 21V9M19 9H14V4H5V21H19V9Z" fill="#A39067"/>
                    </svg>
                </div>
                <div class="step-content">
                    <h3>Ti iscrivi oggi</h3>
                    <p>Ricevi la prima box entro 10 giorni lavorativi.</p>
                </div>
            </div>
            
            <div class="process-step">
                <div class="step-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 4H4C2.9 4 2.01 4.9 2.01 6L2 18C2 19.1 2.9 20 4 20H20C21.1 20 22 19.1 22 18V6C22 4.9 21.1 4 20 4ZM20 8L12 13L4 8V6L12 11L20 6V8Z" fill="#A39067"/>
                    </svg>
                </div>
                <div class="step-content">
                    <h3>Rinnovo ogni 4 mesi</h3>
                    <p>Ogni 4 mesi riceverai la disponibilità per il nuovo box sia tramite email che nella tua area personale. Nessun rinnovo automatico: potrai decidere se rinnovare o sospendere.</p>
                </div>
            </div>
            
            <div class="process-step">
                <div class="step-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 8H17V4H3C1.9 4 1 4.9 1 6V17H3C3 18.66 4.34 20 6 20S9 18.66 9 17H15C15 18.66 16.34 20 18 20S21 18.66 21 17H23V12L20 8ZM6 18.5C5.17 18.5 4.5 17.83 4.5 17S5.17 15.5 6 15.5S7.5 16.17 7.5 17S6.83 18.5 6 18.5ZM18 18.5C17.17 18.5 16.5 17.83 16.5 17S17.17 15.5 18 15.5S19.5 16.17 19.5 17S18.83 18.5 18 18.5ZM17 12V10H19.5L21.46 12H17Z" fill="#A39067"/>
                    </svg>
                </div>
                <div class="step-content">
                    <h3>Consegna della box</h3>
                    <p>Dopo aver confermato e pagato il rinnovo, riceverai la tua box curata dalla cantina con vini selezionati per la stagione.</p>
                </div>
            </div>
        </div>
        
        <div class="process-note">
            <p><strong>Nessun rinnovo automatico:</strong> ogni box viene attivata da te (pagando al link che ricevi).</p>
            <p>Puoi disdire in qualsiasi momento scrivendoci a <a href="mailto:info@josettasaffirio.com">info@josettasaffirio.com</a></p>
        </div>
    </div>
</section>

<!-- Prezzi e pagamenti Section -->
<section class="pricing-payment">
    <div class="pricing-container">
        <div class="pricing-header">
            <h2>Prezzi e pagamenti</h2>
        </div>
        
        <div class="pricing-content">
            <div class="pricing-info">
                <div class="pricing-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2C6.48 2 2 6.48 2 12S6.48 22 12 22 22 17.52 22 12 17.52 2 12 2ZM12 20C7.59 20 4 16.41 4 12S7.59 4 12 4 20 7.59 20 12 16.41 20 12 20ZM12.5 6H11V13L16.25 16.15L17 14.92L12.5 12.25V6Z" fill="#A39067"/>
                    </svg>
                </div>
                <div class="pricing-text">
                    <p>Il pagamento avviene tramite link sicuro carta di credito o bonifico, generato direttamente dal nostro sistema.</p>
                    <p><strong>Nessun addebito automatico.</strong></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
    <div class="faq-container">
        <div class="faq-header">
            <h2>FAQ principali</h2>
        </div>
        
        <div class="faq-content">
            <div class="faq-item">
                <h3>L'abbonamento è vincolante?</h3>
                <p>No. Puoi decidere se proseguire o sospendere in qualsiasi momento.</p>
            </div>
            
            <div class="faq-item">
                <h3>Posso scegliere io le bottiglie?</h3>
                <p>No, le selezioni sono curate in cantina per offrire un'esperienza coerente e completa. Ma puoi indicarci le tue preferenze.</p>
            </div>
            
            <div class="faq-item">
                <h3>Cosa succede se non voglio ricevere una box?</h3>
                <p>Basta non completare il pagamento della box successiva. Nessun addebito automatico.</p>
            </div>
            
            <div class="faq-item">
                <h3>Quanto tempo passa tra l'iscrizione e la spedizione?</h3>
                <p>Circa 10 giorni lavorativi. La cantina prepara ogni invio con attenzione.</p>
            </div>
            
            <div class="faq-item">
                <h3>Posso ricevere l'abbonamento all'estero?</h3>
                <p>Per ora il servizio è attivo solo in Italia.</p>
            </div>
            
            <div class="faq-item">
                <h3>Come effettuo il pagamento?</h3>
                <p>Tramite link sicuro che riceverai per mail, puoi pagare con carta di credito o bonifico.</p>
            </div>
        </div>
    </div>
</section>

<!-- Additional Info Section -->
<section class="subscription-info">
    <div class="info-container">
        <div class="info-content">
            <h3>Come funziona</h3>
            <div class="info-steps">
                <div class="info-step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h4>Scegli il tuo abbonamento</h4>
                        <p>Seleziona tra Radici (6 bottiglie) o Cru (12 bottiglie) in base alle tue preferenze.</p>
                    </div>
                </div>
                
                <div class="info-step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h4>Ricevi la tua selezione</h4>
                        <p>Ogni 4 mesi riceverai una box curata dalla cantina con vini selezionati per la stagione.</p>
                    </div>
                </div>
                
                <div class="info-step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h4>Scopri e gusta</h4>
                        <p>Ogni bottiglia è accompagnata da note di degustazione e suggerimenti per l'abbinamento.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Prevenzione overflow orizzontale e verticale */
* {
    box-sizing: border-box;
}

body {
    overflow-x: hidden;
    max-width: 100vw;
    height: 100vh;
    overflow-y: auto;
}

/* Fix specifico per la hero section */
.wine-club-subscriptions-hero {
    position: relative;
    overflow: hidden;
}

/* Wine Club Subscriptions Styles */
.wine-club-subscriptions-hero {
    background: linear-gradient(135deg, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.6) 100%), 
                url('../images/hero-abbonamenti.webp') center/cover;
    height: 100vh;
    min-height: 100vh;
    max-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: white;
    padding: 0;
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    box-sizing: border-box;
    position: relative;
}

.wine-club-subscriptions-hero .hero-content {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 40px 20px;
    box-sizing: border-box;
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.wine-club-subscriptions-hero .hero-title h1 {
    font-family: var(--font-primary);
    font-size: 3.5rem;
    font-weight: 300;
    margin-bottom: 1.5rem;
    line-height: 1.1;
    letter-spacing: -0.5px;
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}

.wine-club-subscriptions-hero .hero-description p {
    font-size: 1.2rem;
    line-height: 1.5;
    max-width: 800px;
    margin: 0 auto 1.5rem;
    font-weight: 300;
    color: #CCCCCC;
}

.wine-club-subscriptions-hero .hero-subtitle p {
    font-size: 1rem;
    line-height: 1.4;
    max-width: 700px;
    margin: 0 auto 30px;
    font-weight: 300;
    color: #AAAAAA;
    font-style: italic;
}

.hero-cta {
    margin-top: 20px;
}

.hero-button {
    display: inline-block;
    padding: 18px 40px;
    background-color: transparent;
    color: #A39067;
    border: 2px solid #A39067;
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.4s ease;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    position: relative;
    overflow: hidden;
    border-radius: 8px;
}

.hero-button:hover {
    background-color: #A39067;
    color: #000000;
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(163, 144, 103, 0.3);
}

.hero-button span {
    position: relative;
    z-index: 2;
}

.wine-club-subscriptions {
    padding: 100px 0;
    background: #fafafa;
    position: relative;
    overflow: hidden;
}

.wine-club-subscriptions::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at center, rgba(163, 144, 103, 0.05) 0%, rgba(0, 0, 0, 0) 70%);
    pointer-events: none;
}

.subscriptions-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    position: relative;
    z-index: 1;
}

.subscriptions-header {
    text-align: center;
    margin-bottom: 80px;
}

.subscriptions-header h2 {
    font-family: var(--font-primary);
    font-size: 2.8rem;
    font-weight: 300;
    margin-bottom: 1rem;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.subscriptions-subtitle {
    font-size: 1.1rem;
    font-weight: 500;
    color: #A39067;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.subscriptions-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 3rem;
    margin-bottom: 80px;
    justify-content: center;
}

/* Nuovo design delle card ispirato a subscription.php */
.subscription-option {
    flex: 1;
    min-width: 300px;
    max-width: 500px;
    background-color: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(163, 144, 103, 0.2);
    border-radius: 16px;
    overflow: hidden;
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.08), 0 0 30px rgba(163, 144, 103, 0.1);
    transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    opacity: 0;
    transform: translateY(50px);
    animation: fadeInUp 1s ease-out 0.8s forwards;
}

/* Stile premium per Abbonamento Cru */
.cru-option {
    border: 3px solid #D4AF37;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.08), 0 0 30px rgba(212, 175, 55, 0.25);
    position: relative;
}

.cru-option:hover {
    border-color: #FFD700;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.12), 0 0 40px rgba(212, 175, 55, 0.35);
}

.cru-option .price-amount {
    color: #D4AF37;
    font-size: 2.4rem;
}

.cru-option .option-header {
    background: linear-gradient(to bottom, rgba(212, 175, 55, 0.08), rgba(255, 255, 255, 0.8));
}

/* Box completamente cliccabili */
.clickable-box {
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    display: block;
}

.clickable-box:hover {
    transform: translateY(-15px) scale(1.02);
    border-color: rgba(163, 144, 103, 0.4);
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.12), 0 0 40px rgba(163, 144, 103, 0.2);
}

.clickable-box * {
    pointer-events: none;
}

.subscription-option:nth-child(2) {
    animation-delay: 1.1s;
}

@keyframes fadeInUp {
    from { 
        opacity: 0;
        transform: translateY(50px);
    }
    to { 
        opacity: 1;
        transform: translateY(0);
    }
}

.clickable-box:hover .option-header {
    background-color: rgba(163, 144, 103, 0.05);
}

.clickable-box:hover .option-header h2 {
    transform: translateY(-5px);
    color: #A39067;
}

/* Option header */
.option-header {
    padding: 3rem 2rem;
    text-align: center;
    border-bottom: 1px solid rgba(163, 144, 103, 0.15);
    background-color: rgba(163, 144, 103, 0.02);
    transition: all 0.5s ease;
    position: relative;
    overflow: hidden;
    background-image: linear-gradient(to bottom, rgba(163, 144, 103, 0.03), rgba(255, 255, 255, 0.8));
}

.option-header::before {
    content: '';
    position: absolute;
    top: -100%;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(163, 144, 103, 0.1), transparent);
    opacity: 0;
    transition: all 0.8s ease;
}

.clickable-box:hover .option-header::before {
    top: 0;
    opacity: 0.1;
}

.wine-visual {
    margin-bottom: 2rem;
    display: flex;
    justify-content: center;
    align-items: center;
}

.wine-box-preview {
    position: relative;
    width: 120px;
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 4px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 12px;
    padding: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.wine-bottles {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 4px;
    width: 100%;
    height: 100%;
    align-items: center;
    justify-items: center;
}

.bottle {
    width: 12px;
    height: 35px;
    background: linear-gradient(135deg, #8B4513 0%, #A0522D 50%, #8B4513 100%);
    border-radius: 2px 2px 6px 6px;
    position: relative;
    box-shadow: 0 1px 4px rgba(0,0,0,0.2);
}

.bottle::before {
    content: '';
    position: absolute;
    top: -2px;
    left: 50%;
    transform: translateX(-50%);
    width: 6px;
    height: 6px;
    background: #654321;
    border-radius: 50%;
}

.bottle::after {
    content: '';
    position: absolute;
    top: 3px;
    left: 50%;
    transform: translateX(-50%);
    width: 8px;
    height: 6px;
    background: #D4AF37;
    border-radius: 2px;
}

.box-label {
    position: absolute;
    bottom: -8px;
    left: 50%;
    transform: translateX(-50%);
    background: #A39067;
    color: white;
    padding: 4px 12px;
    border-radius: 15px;
    font-size: 0.7rem;
    font-weight: 500;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(163, 144, 103, 0.3);
}

.option-header h2 {
    font-family: var(--font-primary);
    font-size: 2.4rem;
    font-weight: 300;
    margin-bottom: 1.2rem;
    letter-spacing: 0.8px;
    transition: all 0.5s ease;
    position: relative;
    display: inline-block;
    color: #2c2c2c;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.option-header h2::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 50%;
    width: 0;
    height: 1px;
    background: linear-gradient(to right, transparent, rgba(163, 144, 103, 0.7), transparent);
    transform: translateX(-50%);
    transition: width 0.5s ease;
}

.clickable-box:hover .option-header h2::after {
    width: 80%;
}

.option-subtitle {
    font-size: 1.1rem;
    font-weight: 600;
    color: #A39067;
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 0;
}

/* Option content */
.option-content {
    padding: 2.5rem 2rem;
}

.option-intro {
    font-size: 1.1rem;
    line-height: 1.6;
    color: #555;
    margin-bottom: 2rem;
    font-style: italic;
    text-align: center;
}

.option-details {
    margin-bottom: 2rem;
}

.option-details p {
    font-size: 1rem;
    color: #333;
    margin-bottom: 15px;
    font-weight: 500;
}

.option-pricing {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
}

.price-display {
    display: flex;
    align-items: baseline;
    gap: 10px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.price-label {
    font-size: 0.9rem;
    font-weight: 600;
    color: #555;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.price-amount {
    font-size: 2.2rem;
    font-weight: 700;
    color: #A39067;
    font-family: 'Playfair Display', serif;
    line-height: 1;
}

.price-details {
    margin: 0 0 10px 0;
    font-size: 0.9rem;
    color: #666;
    line-height: 1.4;
}

.option-pricing p {
    margin: 0 0 10px 0;
    font-size: 0.95rem;
    color: #555;
    line-height: 1.4;
}

.shipping-info {
    margin-bottom: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.shipping-icon {
    flex-shrink: 0;
    opacity: 0.8;
}

.option-features {
    list-style: none;
    padding: 0;
    margin: 0;
}

.option-features li {
    padding: 0.9rem 0;
    color: #555;
    font-size: 1rem;
    line-height: 1.5;
    border-bottom: 1px solid rgba(163, 144, 103, 0.1);
    position: relative;
    padding-left: 1.8rem;
}

.option-features li::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #A39067;
    box-shadow: 0 0 10px rgba(163, 144, 103, 0.3);
}


/* Option CTA */
.option-cta {
    padding: 2rem;
    text-align: center;
    background-color: rgba(163, 144, 103, 0.02);
    border-top: 1px solid rgba(163, 144, 103, 0.1);
}

.btn-subscribe {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 1rem 2.5rem;
    background-color: #A39067;
    color: #FFFFFF;
    border: none;
    font-size: 1rem;
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    transition: all 0.3s ease;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1px;
    border-radius: 6px;
    position: relative;
    overflow: hidden;
    z-index: 1;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    cursor: pointer;
    width: 100%;
    max-width: 300px;
    pointer-events: auto;
    text-align: center;
}

.btn-subscribe:hover {
    background-color: #333333;
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    color: #FFFFFF !important;
}

/* Assicura che il bottone sia sempre leggibile anche quando il box è in hover */
.clickable-box:hover .btn-subscribe {
    background-color: #A39067;
    color: #FFFFFF !important;
}

.clickable-box:hover .btn-subscribe:hover {
    background-color: #333333;
    color: #FFFFFF !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

/* Come funziona l'abbonamento Section */
.subscription-process {
    background: white;
    padding: 80px 0;
    position: relative;
}

.subscription-process::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at center, rgba(163, 144, 103, 0.03) 0%, rgba(0, 0, 0, 0) 70%);
    pointer-events: none;
}

.process-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    position: relative;
    z-index: 1;
}

.process-header {
    text-align: center;
    margin-bottom: 60px;
}

.process-header h2 {
    font-family: var(--font-primary);
    font-size: 2.8rem;
    font-weight: 300;
    margin-bottom: 1rem;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.process-content {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
    margin-bottom: 50px;
}

.process-step {
    text-align: center;
    padding: 30px 20px;
    background: rgba(163, 144, 103, 0.02);
    border-radius: 12px;
    transition: all 0.3s ease;
    border: 1px solid rgba(163, 144, 103, 0.1);
}

.process-step:hover {
    transform: translateY(-5px);
    background: rgba(163, 144, 103, 0.05);
    box-shadow: 0 10px 30px rgba(163, 144, 103, 0.1);
}

.step-icon {
    margin-bottom: 20px;
    display: flex;
    justify-content: center;
}

.step-content h3 {
    font-size: 1.3rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 15px;
    font-family: var(--font-primary);
}

.step-content p {
    color: #666;
    line-height: 1.6;
    font-size: 0.95rem;
}

.process-note {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 12px;
    text-align: center;
    border-left: 4px solid #A39067;
}

.process-note p {
    margin: 0 0 15px 0;
    color: #555;
    line-height: 1.6;
}

.process-note p:last-child {
    margin-bottom: 0;
}

.process-note a {
    color: #A39067;
    text-decoration: none;
    font-weight: 500;
}

.process-note a:hover {
    text-decoration: underline;
}

/* Prezzi e pagamenti Section */
.pricing-payment {
    background: #fafafa;
    padding: 80px 0;
}

.pricing-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.pricing-header {
    text-align: center;
    margin-bottom: 50px;
}

.pricing-header h2 {
    font-family: var(--font-primary);
    font-size: 2.8rem;
    font-weight: 300;
    margin-bottom: 1rem;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.pricing-content {
    max-width: 800px;
    margin: 0 auto;
}

.pricing-info {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    background: white;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.08);
    border: 1px solid rgba(163, 144, 103, 0.1);
}

.pricing-icon {
    flex-shrink: 0;
    margin-top: 5px;
}

.pricing-text p {
    margin: 0 0 15px 0;
    color: #555;
    line-height: 1.6;
    font-size: 1rem;
}

.pricing-text p:last-child {
    margin-bottom: 0;
}

/* FAQ Section */
.faq-section {
    background: white;
    padding: 80px 0;
}

.faq-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.faq-header {
    text-align: center;
    margin-bottom: 60px;
}

.faq-header h2 {
    font-family: var(--font-primary);
    font-size: 2.8rem;
    font-weight: 300;
    margin-bottom: 1rem;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.faq-content {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 30px;
}

.faq-item {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 12px;
    border-left: 4px solid #A39067;
    transition: all 0.3s ease;
}

.faq-item:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(163, 144, 103, 0.1);
}

.faq-item h3 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 15px;
    font-family: var(--font-primary);
}

.faq-item p {
    color: #666;
    line-height: 1.6;
    font-size: 0.95rem;
    margin: 0;
}

.subscription-info {
    background: white;
    padding: 80px 0;
}

.info-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.info-content h3 {
    text-align: center;
    font-family: var(--font-primary);
    font-size: 2.2rem;
    font-weight: 300;
    margin-bottom: 60px;
    color: #2c2c2c;
}

.info-steps {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
}

.info-step {
    text-align: center;
    padding: 30px 20px;
}

.step-number {
    width: 60px;
    height: 60px;
    background: #A39067;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0 auto 20px;
}

.step-content h4 {
    font-size: 1.3rem;
    font-weight: 500;
    margin-bottom: 15px;
    color: #2c2c2c;
}

.step-content p {
    color: #666;
    line-height: 1.6;
    font-size: 0.95rem;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin: 20px 0;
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

/* Responsive */
@media (max-width: 768px) {
    .wine-club-subscriptions-hero {
        padding: 60px 15px;
        min-height: 60vh;
    }
    
    .wine-club-subscriptions-hero .hero-content {
        padding: 0 15px;
    }
    
    .wine-club-subscriptions-hero .hero-title h1 {
        font-size: 2.5rem;
        max-width: 100%;
        word-wrap: break-word;
    }
    
    .wine-club-subscriptions-hero .hero-description p {
        font-size: 1.1rem;
        max-width: 100%;
    }
    
    .wine-club-subscriptions-hero .hero-subtitle p {
        max-width: 100%;
    }
    
    .subscriptions-grid {
        flex-direction: column;
        gap: 2rem;
    }
    
    .subscription-option {
        min-width: 100%;
        max-width: 100%;
    }
    
    /* Inverte l'ordine su mobile: prima Cru, poi Radici */
    .radici-option {
        order: 2;
    }
    
    .cru-option {
        order: 1;
    }
    
    .option-header {
        padding: 2rem 1.5rem;
    }
    
    .option-header h2 {
        font-size: 1.8rem;
    }
    
    .option-content {
        padding: 2rem 1.5rem;
    }
    
    .info-steps {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .wine-box-preview {
        width: 100px;
        height: 100px;
    }
    
    .bottle {
        width: 10px;
        height: 30px;
    }
    
    .process-content {
        grid-template-columns: 1fr;
        gap: 25px;
    }
    
    .faq-content {
        grid-template-columns: 1fr;
        gap: 25px;
    }
    
    .pricing-info {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
}

@media (max-width: 576px) {
    .wine-club-subscriptions-hero {
        min-height: 60vh;
        padding: 40px 10px;
    }
    
    .wine-club-subscriptions-hero .hero-content {
        padding: 0 10px;
    }
    
    .wine-club-subscriptions-hero .hero-title h1 {
        font-size: 2rem;
        line-height: 1.3;
    }
    
    .wine-club-subscriptions-hero .hero-description p {
        font-size: 1rem;
    }
    
    .wine-club-subscriptions-hero .hero-subtitle p {
        font-size: 0.95rem;
    }
    
    .wine-club-subscriptions {
        padding: 60px 0;
    }
    
    .subscriptions-header h2 {
        font-size: 2.2rem;
    }
    
    .option-header {
        padding: 1.5rem 1rem;
    }
    
    .option-header h2 {
        font-size: 1.6rem;
    }
    
    .option-content {
        padding: 1.5rem 1rem;
    }
    
    .btn-subscribe {
        padding: 1rem 2rem;
        font-size: 0.9rem;
    }
    
    .wine-box-preview {
        width: 80px;
        height: 80px;
    }
    
    .bottle {
        width: 8px;
        height: 25px;
    }
    
    .process-content {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .faq-content {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .pricing-info {
        flex-direction: column;
        text-align: center;
        gap: 15px;
    }
    
    .process-header h2,
    .pricing-header h2,
    .faq-header h2 {
        font-size: 2.2rem;
    }
}
</style>

<script>
// Smooth scroll per il pulsante hero
document.addEventListener('DOMContentLoaded', function() {
    const heroButton = document.querySelector('.hero-button[href="#subscriptions"]');
    if (heroButton) {
        heroButton.addEventListener('click', function(e) {
            e.preventDefault();
            const targetSection = document.getElementById('subscriptions');
            if (targetSection) {
                targetSection.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    }
    
    // Gestisce il click sui box cliccabili
    const clickableBoxes = document.querySelectorAll('.clickable-box');
    clickableBoxes.forEach(function(box) {
        box.addEventListener('click', function(e) {
            // Se il box è un form, lo invia
            if (box.tagName === 'FORM') {
                box.submit();
            }
            // Se è un link, il browser si comporterà normalmente
        });
    });
});
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
