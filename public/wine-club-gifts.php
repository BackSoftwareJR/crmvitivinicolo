<?php
/**
 * Wine Club - Idee Regalo
 * 
 * Pagina dedicata alle idee regalo personalizzate del Wine Club
 * Accesso esclusivo per membri iscritti
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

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

// Gestisce il form di personalizzazione
$customization_error = '';
$customization_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'customize_magnum') {
        // Gestisce la personalizzazione della Magnum
        $custom_name = trim($_POST['custom_name'] ?? '');
        $custom_date = trim($_POST['custom_date'] ?? '');
        $custom_dedication = trim($_POST['custom_dedication'] ?? '');
        
        if (empty($custom_name) && empty($custom_date) && empty($custom_dedication)) {
            $customization_error = 'Inserisci almeno un elemento di personalizzazione.';
        } else {
            // Salva i dati di personalizzazione nella sessione
            $_SESSION['magnum_customization'] = [
                'name' => $custom_name,
                'date' => $custom_date,
                'dedication' => $custom_dedication,
                'timestamp' => time()
            ];
            $customization_success = 'Personalizzazione salvata! Procedi con il checkout.';
        }
    } elseif ($_POST['action'] === 'customize_barolo') {
        // Gestisce la personalizzazione del Barolo DOCG
        $custom_text = trim($_POST['custom_text'] ?? '');
        $custom_name = trim($_POST['custom_name'] ?? '');
        $custom_dedication = trim($_POST['custom_dedication'] ?? '');
        
        if (empty($custom_text) && empty($custom_name) && empty($custom_dedication)) {
            $customization_error = 'Inserisci almeno un elemento di personalizzazione.';
        } else {
            // Salva i dati di personalizzazione nella sessione
            $_SESSION['barolo_customization'] = [
                'text' => $custom_text,
                'name' => $custom_name,
                'dedication' => $custom_dedication,
                'timestamp' => time()
            ];
            $customization_success = 'Personalizzazione salvata! Procedi con il checkout.';
        }
    }
}

// Titolo della pagina
$page_title = 'Idee Regalo - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
/* Mobile hero adjustments - Wine Club Gifts */
@media (max-width: 768px) {
    .gifts-hero-bg .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .gifts-hero-bg .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
        display: block !important;
    }
    
    .gifts-hero-bg .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }
}

@media (max-width: 480px) {
    .gifts-hero-bg .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .gifts-hero-bg .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
        display: block !important;
    }
    
    .gifts-hero-bg .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
}
</style>

<!-- Wine Club Gifts Hero Section -->
<section class="hero gifts-hero-bg">
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="Regali che parlano di te.">Regali che parlano di te</span>
                <span data-text="E di chi li riceve.">E di chi li riceve</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Regalare una bottiglia di vino è un gesto che resta.<br>In questa pagina trovi proposte pensate per dare forma a un'attenzione vera: personalizzabili, curate, pensate per lasciare il segno.</p>
        </div>
        <?php if ($is_logged_in): ?>
        <div class="hero-cta" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem; opacity: 0; transform: translateY(30px); animation: titleReveal 1.5s cubic-bezier(0.19, 1, 0.22, 1) 1s forwards;">
            <a href="#gifts-section" class="hero-button gifts-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                Scopri i regali
            </a>
            <a href="magnum-my-gifts.php" class="hero-button gifts-hero-btn" style="display: inline-block; padding: 1rem 2rem; background-color: rgba(255, 255, 255, 0.1); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); font-size: 0.95rem; font-weight: 500; text-decoration: none; text-transform: uppercase; letter-spacing: 1px; transition: all 0.3s ease; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);">
                I miei regali
            </a>
        </div>
        <style>
        .gifts-hero-btn:hover {
            background-color: rgba(255, 255, 255, 0.2) !important;
            border-color: rgba(255, 255, 255, 0.5) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3) !important;
        }
        </style>
        <?php endif; ?>
    </div>
</section>


<!-- Wine Club Gifts Section - Visibile a tutti -->
<section id="gifts-section" class="wine-club-gifts">
    <div class="gifts-container">
        
        <!-- Barolo Magnum Personalizzato -->
        <div class="gift-item magnum-gift" data-aos="fade-up" data-aos-delay="100">
            <div class="gift-image">
                <div class="magnum-carousel">
                    <div class="carousel-container">
                        <div class="carousel-slide active">
                            <img src="images/idee-regalo/Barolo-Magnum-Personalizzato/barolo-magnum-regalo-personalizzato2.jpg" alt="Barolo Magnum Personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/regalo-wine-lover.webp" alt="Regalo Wine Lover">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/botti-vini.webp" alt="Botti Vini">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/idee-regalo/Barolo-Magnum-Personalizzato/barolo-scatola-regalo.jpg" alt="Scatola Regalo Barolo">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/idee-regalo/Barolo-Magnum-Personalizzato/vigna-barolo-persiera.jpg" alt="Vigna Barolo Persiera">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/idee-regalo/Barolo-Magnum-Personalizzato/vigna-persiera.jpg" alt="Vigna Persiera">
                        </div>
                    </div>
                    <div class="carousel-indicators">
                        <span class="indicator active" onclick="currentSlide(1)"></span>
                        <span class="indicator" onclick="currentSlide(2)"></span>
                        <span class="indicator" onclick="currentSlide(3)"></span>
                        <span class="indicator" onclick="currentSlide(4)"></span>
                        <span class="indicator" onclick="currentSlide(5)"></span>
                        <span class="indicator" onclick="currentSlide(6)"></span>
                    </div>
                </div>
            </div>
            
            <div class="gift-content">
                <div class="gift-header">
                    <h2>Barolo Magnum Personalizzato</h2>
                    <p class="gift-subtitle">Un vino importante, reso irripetibile.</p>
                </div>
                
                <div class="gift-description">
                    <p>Il Barolo Magnum è una bottiglia che non passa inosservata. Ma quando porta un nome, una data o una dedica, diventa un ricordo.</p>
                    <p>Ideale per celebrare un traguardo, per dire "grazie", per lasciare un segno.</p>
                    <p>Il risultato è elegante, discreto, completamente personalizzato.</p>
                    <p>Puoi vederlo in anteprima, prima ancora di stappare la bottiglia.</p>
                </div>
                
                <div class="gift-actions">
                    <?php if ($is_wine_club_member): ?>
                        <a href="regali-wine-club/personalizza-magnum.php" class="gift-btn primary">
                            Personalizza la tua Magnum
                        </a>
                        <a href="https://www.magnumbarolo.josettasaffirio.com/" class="gift-btn secondary" target="_blank">
                            Scopri di più
                        </a>
                    <?php else: ?>
                        <a href="wine-club.php" class="gift-btn primary">
                            Entra nel Wine Club
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Barolo DOCG con Etichetta Personalizzata -->
        <div class="gift-item barolo-gift" data-aos="fade-up" data-aos-delay="200">
            <div class="gift-image">
                <img src="images/Barolo-etichetta-personalizzata2.webp" alt="Barolo Etichetta Personalizzata">
            </div>
            
            <div class="gift-content">
                <div class="gift-header">
                    <h2>Etichette personalizzate Barolo DOCG</h2>
                    <p class="gift-subtitle">Un pensiero che resta.</p>
                </div>
                
                <div class="gift-description">
                    <p>Il Barolo DOCG del comune di Monforte d'Alba è già di per sé un dono prezioso.</p>
                    <p>Ma con un'etichetta pensata su misura — una frase, un nome, una dedica — racconta qualcosa in più.</p>
                    <p>La confezione in legno lo rende perfetto per essere consegnato, custodito, ricordato.</p>
                </div>
                
                <?php if ($is_wine_club_member): ?>
                <div class="gift-pricing">
                    <div class="price-item">
                        <div class="price-header">
                        <span class="price-label">Include:</span>
                        <span class="price-amount">€49</span>
                        </div>
                        <p class="price-details">1 bottiglia 0,75L con personalizzazione di Barolo DOCG del comune di Monforte d'Alba + scatola in legno</p>
                    </div>
                    <div class="price-item">
                        <div class="price-header">
                        <span class="price-label">Costo aggiuntivo per personalizzazione:</span>
                        <span class="price-amount">€20</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="gift-actions">
                    <?php if ($is_wine_club_member): ?>
                        <a href="<?php echo BASE_URL; ?>/public/regali-wine-club/personalizza-barolo-docg.php" class="gift-btn primary">
                            Personalizza il tuo Barolo
                        </a>
                        <a href="support.php" class="gift-btn secondary">
                            Contattaci per altre etichette
                        </a>
                    <?php else: ?>
                        <a href="wine-club.php" class="gift-btn primary">
                            Entra nel Wine Club
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Regali su misura -->
        <div class="gift-item custom-gift" data-aos="fade-up" data-aos-delay="300">
            <div class="gift-image">
                <div class="custom-gift-carousel">
                    <div class="carousel-container">
                        <div class="carousel-slide active">
                            <img src="images/slide-regali-personalizzati/DSC01088.webp" alt="Regalo personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/slide-regali-personalizzati/DSC01093.webp" alt="Regalo personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/slide-regali-personalizzati/SLIDE 2.webp" alt="Regalo personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/slide-regali-personalizzati/DSC01088.webp" alt="Regalo personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/slide-regali-personalizzati/DSC01093.webp" alt="Regalo personalizzato">
                        </div>
                        <div class="carousel-slide">
                            <img src="images/slide-regali-personalizzati/SLIDE 2.webp" alt="Regalo personalizzato">
                        </div>
                    </div>
                    <div class="carousel-indicators">
                        <span class="indicator active" onclick="currentCustomSlide(1)"></span>
                        <span class="indicator" onclick="currentCustomSlide(2)"></span>
                        <span class="indicator" onclick="currentCustomSlide(3)"></span>
                        <span class="indicator" onclick="currentCustomSlide(4)"></span>
                        <span class="indicator" onclick="currentCustomSlide(5)"></span>
                        <span class="indicator" onclick="currentCustomSlide(6)"></span>
                    </div>
                </div>
            </div>
            
            <div class="gift-content">
                <div class="gift-header">
                    <h2>Regali su misura</h2>
                    <p class="gift-subtitle">Quando il regalo è davvero pensato, si vede. E si sente.</p>
                </div>
                
                <div class="gift-description">
                    <p>Hai in mente un'idea particolare? Vuoi aggiungere un biglietto, scegliere i vini, curare ogni dettaglio della spedizione?</p>
                    <p>Scrivici. Insieme, possiamo creare la confezione perfetta per chi vuoi sorprendere.</p>
                    <p>Dal vino al packaging, tutto può essere pensato intorno al tuo gesto.</p>
                </div>
                
                <div class="custom-gift-details">
                    <h4>Packaging disponibili</h4>
                    <ul class="packaging-list">
                        <li>Scatole in cartone brandizzate – 2 o 3 bottiglie</li>
                        <li>Scatole in legno brandizzate – singole e per Magnum</li>
                        <li>Possibilità di inserire biglietti scritti a mano</li>
                    </ul>
                    
                    <h4>Alcuni esempi di composizioni molto richieste:</h4>
                    <ul class="compositions-list">
                        <li>Barolo Monforte, Langhe Nebbiolo, Barbera d'Alba Superiore</li>
                        <li>Barolo Monforte e Langhe Nebbiolo</li>
                        <li>Spumante Alta Langa DOCG in confezione singola</li>
                        <li>Barolo Persiera Magnum in scatola di legno</li>
                        <li>Barolo Riserva in scatola di legno</li>
                    </ul>
                </div>
                
                <div class="gift-actions">
                    <?php if ($is_wine_club_member): ?>
                        <button class="gift-btn primary" id="contact-email-btn">
                            Contattaci per un regalo su misura
                        </button>
                        <div id="contact-info" class="contact-info" style="display: none;">
                            <div class="contact-message">
                                <p>Contattaci tramite mail a:</p>
                                <div class="email-container">
                                    <input type="text" value="info@josettasaffirio.com" readonly class="email-input" id="contact-email">
                                    <button class="copy-btn" onclick="copyEmail()">Copia</button>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="wine-club.php" class="gift-btn primary">
                            Entra nel Wine Club
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
    </div>
</section>

<?php if ($is_wine_club_member): ?>
<!-- Modali di Personalizzazione - Solo per membri -->
<!-- Modale Magnum -->
<div id="magnum-modal" class="customization-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Personalizza la tua Barolo Magnum</h3>
            <button class="modal-close" onclick="closeCustomizationModal('magnum')">&times;</button>
        </div>
        
        <form method="POST" class="customization-form">
            <input type="hidden" name="action" value="customize_magnum">
            
            <?php if ($customization_error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($customization_error); ?></div>
            <?php endif; ?>
            
            <?php if ($customization_success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($customization_success); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="magnum_name">Nome o iniziali</label>
                <input type="text" id="magnum_name" name="custom_name" placeholder="Es. Marco, M. Rossi, 25° Anniversario" maxlength="30">
            </div>
            
            <div class="form-group">
                <label for="magnum_date">Data speciale</label>
                <input type="text" id="magnum_date" name="custom_date" placeholder="Es. 15 Giugno 2024, 25° Compleanno" maxlength="40">
            </div>
            
            <div class="form-group">
                <label for="magnum_dedication">Dedica personale</label>
                <textarea id="magnum_dedication" name="custom_dedication" placeholder="Es. Per il nostro anniversario, Con affetto, Grazie per tutto" maxlength="100" rows="3"></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeCustomizationModal('magnum')">Annulla</button>
                <button type="submit" class="btn-primary">Salva Personalizzazione</button>
            </div>
        </form>
    </div>
</div>

<!-- Modale Barolo DOCG -->
<div id="barolo-modal" class="customization-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Personalizza il tuo Barolo DOCG</h3>
            <button class="modal-close" onclick="closeCustomizationModal('barolo')">&times;</button>
        </div>
        
        <form method="POST" class="customization-form">
            <input type="hidden" name="action" value="customize_barolo">
            
            <?php if ($customization_error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($customization_error); ?></div>
            <?php endif; ?>
            
            <?php if ($customization_success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($customization_success); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="barolo_text">Frase o messaggio</label>
                <input type="text" id="barolo_text" name="custom_text" placeholder="Es. Auguri speciali, Per un momento unico" maxlength="50">
            </div>
            
            <div class="form-group">
                <label for="barolo_name">Nome del destinatario</label>
                <input type="text" id="barolo_name" name="custom_name" placeholder="Es. Marco, Papà, Amore mio" maxlength="25">
            </div>
            
            <div class="form-group">
                <label for="barolo_dedication">Dedica personale</label>
                <textarea id="barolo_dedication" name="custom_dedication" placeholder="Es. Con affetto, Per il tuo compleanno, Grazie per essere sempre presente" maxlength="80" rows="3"></textarea>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeCustomizationModal('barolo')">Annulla</button>
                <button type="submit" class="btn-primary">Salva Personalizzazione</button>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<!-- Contenuto per non membri -->
<section class="wine-club-gifts-guest">
    <div class="gifts-container">
        <div class="guest-message">
            <h2>Accedi al Wine Club per scoprire le nostre idee regalo esclusive</h2>
            <p>Personalizza le tue bottiglie con etichette dedicate, scatole brandizzate e messaggi scritti a mano.</p>
            <div class="guest-actions">
                <a href="wine-club.php" class="gift-btn primary">Entra nel Wine Club</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Modale Checkout -->
<div id="checkout-modal" class="customization-modal">
    <div class="modal-content checkout-modal-content">
        <div class="modal-header">
            <h3>Completa il tuo ordine</h3>
            <button class="modal-close" onclick="closeCheckoutModal()">&times;</button>
        </div>
        
        <form id="checkout-form" class="checkout-form">
            <input type="hidden" id="checkout-gift-type" name="gift_type" value="">
            
            <div class="checkout-sections">
                <!-- Informazioni Destinatario -->
                <div class="checkout-section">
                    <h4>Informazioni Destinatario</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="recipient_name">Nome completo *</label>
                            <input type="text" id="recipient_name" name="recipient_name" required>
                        </div>
                        <div class="form-group">
                            <label for="recipient_email">Email *</label>
                            <input type="email" id="recipient_email" name="recipient_email" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="recipient_phone">Telefono</label>
                        <input type="tel" id="recipient_phone" name="recipient_phone">
                    </div>
                </div>
                
                <!-- Indirizzo di Spedizione -->
                <div class="checkout-section">
                    <h4>Indirizzo di Spedizione</h4>
                    <div class="form-group">
                        <label for="shipping_address">Indirizzo *</label>
                        <input type="text" id="shipping_address" name="shipping_address" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="shipping_city">Città *</label>
                            <input type="text" id="shipping_city" name="shipping_city" required>
                        </div>
                        <div class="form-group">
                            <label for="shipping_postal_code">CAP *</label>
                            <input type="text" id="shipping_postal_code" name="shipping_postal_code" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="shipping_country">Paese</label>
                        <select id="shipping_country" name="shipping_country">
                            <option value="Italia">Italia</option>
                            <option value="Svizzera">Svizzera</option>
                            <option value="Francia">Francia</option>
                            <option value="Germania">Germania</option>
                            <option value="Austria">Austria</option>
                            <option value="Altro">Altro</option>
                        </select>
                    </div>
                </div>
                
                <!-- Riepilogo Ordine -->
                <div class="checkout-section">
                    <h4>Riepilogo Ordine</h4>
                    <div class="order-summary">
                        <div class="summary-item">
                            <span class="summary-label">Prodotto:</span>
                            <span class="summary-value" id="summary-product"></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Personalizzazione:</span>
                            <span class="summary-value">€20.00</span>
                        </div>
                        <div class="summary-item total">
                            <span class="summary-label">Totale:</span>
                            <span class="summary-value" id="summary-total"></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeCheckoutModal()">Annulla</button>
                <button type="submit" class="btn-primary" id="submit-order">
                    <span class="btn-text">Conferma Ordine</span>
                    <span class="btn-loading" style="display: none;">Elaborazione...</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Gestione modali di personalizzazione
function openCustomizationModal(type) {
    const modal = document.getElementById(type + '-modal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeCustomizationModal(type) {
    const modal = document.getElementById(type + '-modal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Chiudi modale cliccando fuori
window.onclick = function(event) {
    const modals = document.querySelectorAll('.customization-modal');
    modals.forEach(modal => {
        if (event.target === modal) {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
}

// Aggiorna anteprima in tempo reale
document.addEventListener('DOMContentLoaded', function() {
    // Magnum preview
    const magnumInputs = ['magnum_name', 'magnum_date', 'magnum_dedication'];
    magnumInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', updateMagnumPreview);
        }
    });
    
    // Barolo preview
    const baroloInputs = ['barolo_text', 'barolo_name', 'barolo_dedication'];
    baroloInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', updateBaroloPreview);
        }
    });
});

function updateMagnumPreview() {
    const name = document.getElementById('magnum_name')?.value || '';
    const date = document.getElementById('magnum_date')?.value || '';
    const dedication = document.getElementById('magnum_dedication')?.value || '';
    
    const preview = document.getElementById('magnum-preview-text');
    if (preview) {
        let content = '';
        if (name) content += name;
        if (date) content += (content ? '<br>' : '') + date;
        if (dedication) content += (content ? '<br>' : '') + '<em>' + dedication + '</em>';
        if (!content) content = 'Nome, data o dedica';
        
        preview.innerHTML = content;
    }
}

function updateBaroloPreview() {
    const text = document.getElementById('barolo_text')?.value || '';
    const name = document.getElementById('barolo_name')?.value || '';
    const dedication = document.getElementById('barolo_dedication')?.value || '';
    
    const preview = document.getElementById('barolo-preview-text');
    if (preview) {
        let content = '';
        if (text) content += text;
        if (name) content += (content ? '<br>' : '') + name;
        if (dedication) content += (content ? '<br>' : '') + '<em>' + dedication + '</em>';
        if (!content) content = 'Frase, nome o dedica';
        
        preview.innerHTML = content;
    }
}

// Gestione modale checkout
function openCheckoutModal(giftType) {
    const modal = document.getElementById('checkout-modal');
    const giftTypeInput = document.getElementById('checkout-gift-type');
    const summaryProduct = document.getElementById('summary-product');
    const summaryTotal = document.getElementById('summary-total');
    
    giftTypeInput.value = giftType;
    
    // Aggiorna riepilogo
    if (giftType === 'magnum') {
        summaryProduct.textContent = 'Barolo Magnum Personalizzato';
        summaryTotal.textContent = '€20.00';
    } else {
        summaryProduct.textContent = 'Barolo DOCG con Etichetta Personalizzata';
        summaryTotal.textContent = '€69.00';
    }
    
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeCheckoutModal() {
    const modal = document.getElementById('checkout-modal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
}

// Gestione form checkout
document.getElementById('checkout-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submit-order');
    const btnText = submitBtn.querySelector('.btn-text');
    const btnLoading = submitBtn.querySelector('.btn-loading');
    
    // Mostra stato di caricamento
    btnText.style.display = 'none';
    btnLoading.style.display = 'inline';
    submitBtn.disabled = true;
    
    try {
        // Raccoglie i dati del form
        const formData = new FormData(this);
        const giftType = formData.get('gift_type');
        
        // Raccoglie i dati di personalizzazione dalla sessione
        const customization = giftType === 'magnum' 
            ? <?php echo json_encode($_SESSION['magnum_customization'] ?? []); ?>
            : <?php echo json_encode($_SESSION['barolo_customization'] ?? []); ?>;
        
        // Prepara i dati per l'API
        const orderData = {
            gift_type: giftType,
            customization: customization,
            recipient_info: {
                name: formData.get('recipient_name'),
                email: formData.get('recipient_email'),
                phone: formData.get('recipient_phone')
            },
            shipping_info: {
                address: formData.get('shipping_address'),
                city: formData.get('shipping_city'),
                postal_code: formData.get('shipping_postal_code'),
                country: formData.get('shipping_country')
            }
        };
        
        // Invia ordine all'API
        const response = await fetch('api/create-gift-order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Reindirizza alla pagina di conferma
            window.location.href = result.redirect_url;
        } else {
            throw new Error(result.message || 'Errore durante la creazione dell\'ordine');
        }
        
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore: ' + error.message);
    } finally {
        // Ripristina stato del pulsante
        btnText.style.display = 'inline';
        btnLoading.style.display = 'none';
        submitBtn.disabled = false;
    }
});

// Magnum Carousel JavaScript
let currentSlideIndex = 0;
const magnumCarousel = document.querySelector('.magnum-carousel');
const slides = magnumCarousel ? magnumCarousel.querySelectorAll('.carousel-slide') : [];
const indicators = magnumCarousel ? magnumCarousel.querySelectorAll('.indicator') : [];
const totalSlides = slides.length;

// Auto-advance carousel every 4 seconds
let magnumCarouselInterval;
if (totalSlides > 0) {
    magnumCarouselInterval = setInterval(() => {
    nextSlide();
}, 4000);
}

function nextSlide() {
    if (totalSlides === 0) return;
    
    // Remove active class from current slide and indicator
    slides[currentSlideIndex].classList.remove('active');
    indicators[currentSlideIndex].classList.remove('active');
    
    // Move to next slide
    currentSlideIndex = (currentSlideIndex + 1) % totalSlides;
    
    // Add active class to new slide and indicator
    slides[currentSlideIndex].classList.add('active');
    indicators[currentSlideIndex].classList.add('active');
}

function currentSlide(n) {
    if (totalSlides === 0) return;
    
    // Remove active class from current slide and indicator
    slides[currentSlideIndex].classList.remove('active');
    indicators[currentSlideIndex].classList.remove('active');
    
    // Set new slide index
    currentSlideIndex = n - 1;
    
    // Add active class to new slide and indicator
    slides[currentSlideIndex].classList.add('active');
    indicators[currentSlideIndex].classList.add('active');
}

// Pause carousel on hover
if (magnumCarousel && totalSlides > 0) {
    magnumCarousel.addEventListener('mouseenter', () => {
        // Clear any existing interval
        clearInterval(magnumCarouselInterval);
    });
    
    magnumCarousel.addEventListener('mouseleave', () => {
        // Restart auto-advance
        magnumCarouselInterval = setInterval(() => {
            nextSlide();
        }, 4000);
    });
}

// Custom Gift Carousel JavaScript
let currentCustomSlideIndex = 0;
const customSlides = document.querySelectorAll('.custom-gift-carousel .carousel-slide');
const customIndicators = document.querySelectorAll('.custom-gift-carousel .indicator');
const totalCustomSlides = customSlides.length;

// Auto-advance custom carousel every 4 seconds
setInterval(() => {
    nextCustomSlide();
}, 4000);

function nextCustomSlide() {
    if (customSlides.length === 0) return;
    
    // Remove active class from current slide and indicator
    customSlides[currentCustomSlideIndex].classList.remove('active');
    customIndicators[currentCustomSlideIndex].classList.remove('active');
    
    // Move to next slide
    currentCustomSlideIndex = (currentCustomSlideIndex + 1) % totalCustomSlides;
    
    // Add active class to new slide and indicator
    customSlides[currentCustomSlideIndex].classList.add('active');
    customIndicators[currentCustomSlideIndex].classList.add('active');
}

function currentCustomSlide(n) {
    if (customSlides.length === 0) return;
    
    // Remove active class from current slide and indicator
    customSlides[currentCustomSlideIndex].classList.remove('active');
    customIndicators[currentCustomSlideIndex].classList.remove('active');
    
    // Set new slide index
    currentCustomSlideIndex = n - 1;
    
    // Add active class to new slide and indicator
    customSlides[currentCustomSlideIndex].classList.add('active');
    customIndicators[currentCustomSlideIndex].classList.add('active');
}

// Pause custom carousel on hover
const customCarousel = document.querySelector('.custom-gift-carousel');
if (customCarousel) {
    customCarousel.addEventListener('mouseenter', () => {
        // Clear any existing interval
        clearInterval(window.customCarouselInterval);
    });
    
    customCarousel.addEventListener('mouseleave', () => {
        // Restart auto-advance
        window.customCarouselInterval = setInterval(() => {
            nextCustomSlide();
        }, 4000);
    });
}

// Gestione contatto email - mostra email e apre client email
document.addEventListener('DOMContentLoaded', function() {
    const emailBtn = document.getElementById('contact-email-btn');
    const contactInfo = document.getElementById('contact-info');
    
    if (emailBtn && contactInfo) {
        emailBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Mostra la sezione con l'email da copiare
            contactInfo.style.display = 'block';
            contactInfo.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            
            // Apri automaticamente il client email
            const mailtoLink = 'mailto:info@josettasaffirio.com?subject=Richiesta%20regalo%20su%20misura';
            
            // Metodo compatibile Mac/Windows: crea un elemento <a> temporaneo e cliccalo
            const tempLink = document.createElement('a');
            tempLink.href = mailtoLink;
            tempLink.style.display = 'none';
            document.body.appendChild(tempLink);
            tempLink.click();
            
            // Rimuovi l'elemento dopo un breve delay
            setTimeout(function() {
                if (document.body.contains(tempLink)) {
                    document.body.removeChild(tempLink);
                }
            }, 100);
        });
    }
});

// Funzione per copiare l'email
function copyEmail() {
    const emailInput = document.getElementById('contact-email');
    if (emailInput) {
        emailInput.select();
        emailInput.setSelectionRange(0, 99999); // For mobile devices
        
        try {
            navigator.clipboard.writeText(emailInput.value).then(function() {
                // Show feedback
                const copyBtn = document.querySelector('.copy-btn');
                const originalText = copyBtn.textContent;
                copyBtn.textContent = 'Copiato!';
                copyBtn.style.background = '#28a745';
                
                setTimeout(() => {
                    copyBtn.textContent = originalText;
                    copyBtn.style.background = '';
                }, 2000);
            }).catch(function(err) {
                // Fallback per browser più vecchi
                document.execCommand('copy');
                const copyBtn = document.querySelector('.copy-btn');
                const originalText = copyBtn.textContent;
                copyBtn.textContent = 'Copiato!';
                copyBtn.style.background = '#28a745';
                
                setTimeout(() => {
                    copyBtn.textContent = originalText;
                    copyBtn.style.background = '';
                }, 2000);
            });
        } catch (err) {
            console.error('Failed to copy email: ', err);
            alert('Impossibile copiare l\'email. Per favore copia manualmente: info@josettasaffirio.com');
        }
    }
}

</script>


<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
