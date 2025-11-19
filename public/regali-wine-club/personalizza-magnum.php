<?php
/**
 * Personalizza Barolo Magnum - Wine Club
 * 
 * Pagina dedicata per la personalizzazione del Barolo Magnum
 * Accesso esclusivo per membri iscritti
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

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

// La pagina è ora accessibile a tutti, non solo ai membri del wine club

// Gestisce il form di personalizzazione
$customization_error = '';
$customization_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'personalize_magnum') {
        $custom_dedication = trim($_POST['custom_dedication'] ?? '');
        
        if (empty($custom_dedication)) {
            $customization_error = 'Inserisci una dedica per personalizzare la tua Magnum.';
        } elseif (strlen($custom_dedication) > 50) {
            $customization_error = 'La dedica non può superare i 50 caratteri.';
        } else {
            // Salva i dati di personalizzazione nella sessione
            $_SESSION['magnum_customization'] = [
                'dedication' => $custom_dedication,
                'timestamp' => time()
            ];
            $customization_success = 'Personalizzazione salvata! Procedi con il checkout.';
        }
    }
}

// Titolo della pagina
$page_title = 'Personalizza Barolo Magnum - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Meta tag per forzare refresh cache -->
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate, max-age=0">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<meta name="cache-control" content="no-cache">
<meta name="expires" content="0">
<meta name="pragma" content="no-cache">

<!-- CSS specifico per personalizza magnum - Inline per evitare problemi MIME -->
    <style>
    <?php 
    $css_file = __DIR__ . '/../../css/personalizza-magnum-styles.css';
    if (file_exists($css_file)) {
        echo file_get_contents($css_file);
    }
    ?>
    </style>

<!-- CSS inline per forzare il layout a due colonne e stile minimalista -->
<style>
/* Importa il font Indie Flower */
@import url('https://fonts.googleapis.com/css2?family=Indie+Flower:wght@400&display=swap');

/* Forza stile minimalista per la sezione acquisto */
.purchase-section {
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
}

.purchase-section h3 {
    font-family: 'Inter', sans-serif !important;
    font-size: 1.5rem !important;
    font-weight: 600 !important;
    color: #333 !important;
    margin-bottom: 0.5rem !important;
    margin-top: 3rem !important;
}

.purchase-section p {
    color: #666 !important;
    margin-bottom: 1rem !important;
    line-height: 1.5 !important;
    font-size: 0.95rem !important;
}

.vintage-options {
    display: flex !important;
    flex-direction: column !important;
    gap: 0.5rem !important;
    margin-top: 1rem !important;
}

.vintage-option {
    background: transparent !important;
    border: none !important;
    border-bottom: 1px solid #f0f0f0 !important;
    border-radius: 0 !important;
    padding: 0.8rem 0 !important;
    margin-bottom: 0 !important;
    box-shadow: none !important;
    width: 100% !important;
    display: block !important;
}

.vintage-option:hover {
    background: #fafafa !important;
    border-bottom-color: #a39067 !important;
}

.gift-options {
    display: flex !important;
    flex-direction: column !important;
    gap: 0.5rem !important;
    margin-top: 1rem !important;
}

.gift-option {
    background: transparent !important;
    border: none !important;
    border-bottom: 1px solid #f0f0f0 !important;
    border-radius: 0 !important;
    padding: 0.8rem 0 !important;
    margin-bottom: 0 !important;
    box-shadow: none !important;
    width: 100% !important;
    display: block !important;
}

.gift-option:hover {
    background: #fafafa !important;
    border-bottom-color: #a39067 !important;
}

.shipping-form {
    background: transparent !important;
    border: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    margin-top: 1.5rem !important;
    box-shadow: none !important;
}

.form-group input {
    background: transparent !important;
    border: none !important;
    border-bottom: 1px solid #e0e0e0 !important;
    border-radius: 0 !important;
    padding: 0.8rem 0 !important;
}

.form-group input:focus {
    border-bottom-color: #a39067 !important;
    box-shadow: none !important;
}

.newsletter-option,
.wine-club-option {
    background: transparent !important;
    border: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    margin-bottom: 2rem !important;
    box-shadow: none !important;
}

.privacy-option,
.terms-option {
    background: transparent !important;
    border: none !important;
    border-radius: 0 !important;
    padding: 0 !important;
    margin-bottom: 1rem !important;
    box-shadow: none !important;
}

.motivation-select {
    margin-top: 1rem !important;
    margin-bottom: 1rem !important;
}

.motivation-select select {
    width: 100% !important;
    padding: 0.8rem 0 !important;
    background: transparent !important;
    border: none !important;
    border-bottom: 1px solid #e0e0e0 !important;
    border-radius: 0 !important;
    font-family: 'Inter', sans-serif !important;
    font-size: 1rem !important;
    color: #333 !important;
    cursor: pointer !important;
    outline: none !important;
    transition: all 0.3s ease !important;
}

.motivation-select select:focus {
    border-bottom-color: #a39067 !important;
    box-shadow: none !important;
}

.motivation-select select option {
    padding: 0.5rem !important;
    background: white !important;
    color: #333 !important;
}

.form-select {
    width: 100% !important;
    padding: 0.8rem !important;
    background: white !important;
    border: 1px solid #e0e0e0 !important;
    border-radius: 4px !important;
    font-family: 'Inter', sans-serif !important;
    font-size: 1rem !important;
    color: #333 !important;
    cursor: pointer !important;
    outline: none !important;
    transition: all 0.3s ease !important;
}

.form-select:focus {
    border-color: #a39067 !important;
    box-shadow: 0 0 0 3px rgba(163, 144, 103, 0.1) !important;
}

.form-select option {
    padding: 0.5rem !important;
    background: white !important;
    color: #333 !important;
}

.btn-payment {
    background: #a39067 !important;
    color: white !important;
    border: none !important;
    border-radius: 4px !important;
    padding: 1rem 2rem !important;
    font-size: 1rem !important;
    font-weight: 600 !important;
    box-shadow: none !important;
    width: 100% !important;
    max-width: 200px !important;
    margin: 2rem auto 0 !important;
}

.btn-payment:hover {
    background: #b8941f !important;
    transform: none !important;
    box-shadow: none !important;
}

/* Forza il layout a due colonne */
.customization-layout {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 3rem !important;
    align-items: start !important;
    width: 100% !important;
    max-width: none !important;
}

.form-column {
    display: flex !important;
    flex-direction: column !important;
    width: 100% !important;
    min-width: 0 !important;
    flex: 1 !important;
}

.preview-column {
    display: flex !important;
    flex-direction: column !important;
    width: 100% !important;
    min-width: 0 !important;
    flex: 1 !important;
}

/* Forza anche i container interni */
.form-container,
.preview-container {
    width: 100% !important;
    max-width: none !important;
    flex: 1 !important;
}

@media (max-width: 992px) {
    .customization-layout {
        grid-template-columns: 1fr !important;
        display: block !important;
    }
    
    .form-column,
    .preview-column {
        width: 100% !important;
        margin-bottom: 2rem !important;
    }
}

/* Stile anteprima esatto dallo screenshot */
.custom-text-preview {
    font-family: 'Indie Flower', cursive !important;
    font-size: 24px !important;
    color: #333333 !important;
    line-height: 1.2 !important;
    font-weight: 400 !important;
    text-align: center !important;
    font-style: italic !important;
}

.label-preview-overlay {
    background: #FEFEF2 !important;
    border: none !important;
    border-radius: 6px !important;
    width: 380px !important;
    height: 60px !important;
    padding: 8px 24px !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1) !important;
}

/* Page Header - Margin Top */
.page-header {
    margin-top: 180px;
}

@media (max-width: 768px) {
    .page-header {
        margin-top: 90px;
    }
}
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <div class="page-header-content">
            <h1>Personalizza il tuo Barolo Magnum</h1>
            <p>Inserisci la tua dedica personalizzata e guarda l'anteprima in tempo reale</p>
        </div>
    </div>
</section>

<!-- Personalizza Magnum Section -->
<section class="personalizza-magnum">
    <div class="container">
        
        <!-- Sezione Dati Utente -->
        <div class="user-data-section">
            <div class="section-title" style="margin-top: 50px;">
                <h2>I tuoi dati</h2>
                <p>Inserisci il tuo nome, cognome ed email</p>
            </div>
            <div class="user-form">
                <form id="user-data-form" class="data-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="user_surname">Il tuo Cognome *</label>
                            <input type="text" id="user_surname" name="surname" value="<?php echo htmlspecialchars($current_user['last_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="user_name">Il tuo Nome *</label>
                            <input type="text" id="user_name" name="name" value="<?php echo htmlspecialchars($current_user['first_name'] ?? ''); ?>" required>
                        </div>
                    </div>
            <div class="form-group">
                        <label for="user_email">La tua Email *</label>
                <input type="email" id="user_email" name="email" value="<?php echo htmlspecialchars($current_user['email'] ?? ''); ?>" required>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Sezione Personalizzazione -->
        <div class="customization-section">
            <div class="customization-layout">
                
                <!-- Colonna Form -->
                <div class="form-column">
                    <div class="form-container">
                        <div class="form-header">
                            <h3>La tua dedica personalizzata</h3>
                            <p>Inserisci una breve frase o un nome che desideri. Rispettiamo ogni dedica, ma ci riserviamo un controllo finale.</p>
                        </div>
                        
                        <form method="POST" id="magnum-customization-form" class="customization-form">
                        <input type="hidden" name="action" value="personalize_magnum">
                        
                        <?php if ($customization_error): ?>
                            <div class="alert alert-error"><?php echo htmlspecialchars($customization_error); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($customization_success): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($customization_success); ?></div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                                <label for="custom_dedication">Dedica personalizzata *</label>
                            <textarea 
                                id="custom_dedication" 
                                name="custom_dedication" 
                                placeholder="Es. Per il nostro anniversario, Con affetto, Grazie per tutto" 
                                maxlength="50" 
                                rows="3"
                                required
                            ><?php echo htmlspecialchars($_SESSION['magnum_customization']['dedication'] ?? ''); ?></textarea>
                            <div class="char-counter">
                                <span id="char-count">0</span>/50 caratteri
                            </div>
                            <div class="form-help">
                                <p>Il limite è di 50 caratteri e puoi andare a capo manualmente una volta.</p>
                            </div>
                        </div>
                            
                            <div class="form-actions">
                                <button type="button" class="btn btn-primary" onclick="proceedToNextStep()">
                                    Prossimo Step
                                </button>
                        </div>
                    </form>
                    </div>
                </div>
                
                <!-- Colonna Anteprima -->
                <div class="preview-column">
                    <div class="preview-container">
                    <div class="preview-header">
                            <h3>Anteprima del risultato finale</h3>
                            <p>Il carattere tipografico simula la scrittura a mano</p>
                    </div>
                    
                    <div class="label-preview">
                            <div class="label-container">
                            <!-- Immagine top dell'etichetta -->
                            <img src="<?php echo BASE_URL; ?>/images/etichette-regali/etichetta_top.jpg" alt="Etichetta Top" class="label-image-top">
                            
                            <!-- Campo di anteprima sovrapposto -->
                            <div class="label-preview-overlay" id="anteprima">
                                <div class="custom-text-preview" id="dedication-preview">
                                    <?php 
                                    if (isset($_SESSION['magnum_customization']['dedication'])) {
                                        echo htmlspecialchars($_SESSION['magnum_customization']['dedication']);
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <!-- Immagine bottom dell'etichetta -->
                            <img src="<?php echo BASE_URL; ?>/images/etichette-regali/etichetta_bottom.jpg" alt="Etichetta Bottom" class="label-image-bottom">
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Sezione Acquisto -->
        <div class="purchase-section" id="purchase-section">
            <div class="purchase-container">
                
                <!-- Sezione Annata -->
                <div class="vintage-section">
                    <h3>Scegli la tua annata</h3>
                    <p>Seleziona quella che desideri</p>
                    <div class="vintage-options">
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2004" data-price="350.00">
                            <span class="vintage-text">2004 (€ 350,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2005" data-price="320.00">
                            <span class="vintage-text">2005 (€ 320,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2007" data-price="320.00">
                            <span class="vintage-text">2007 (€ 320,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2010" data-price="300.00">
                            <span class="vintage-text">2010 (€ 300,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2012" data-price="200.00">
                            <span class="vintage-text">2012 (€ 200,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2015" data-price="350.00">
                            <span class="vintage-text">2015 (€ 350,00)</span>
                        </label>
                        <label class="vintage-option">
                            <input type="radio" name="vintage" value="2016" data-price="200.00">
                            <span class="vintage-text">2016 (€ 200,00)</span>
                        </label>
                    </div>
                </div>
                
                <!-- Sezione Regalo -->
                <div class="gift-section">
                    <h3>Stai acquistando per un regalo? *</h3>
                    <div class="gift-options">
                        <label class="gift-option">
                            <input type="radio" name="is_gift" value="yes" id="is_gift_yes">
                            <span class="gift-text">SI, desidero fare un regalo</span>
                        </label>
                        <label class="gift-option">
                            <input type="radio" name="is_gift" value="no" id="is_gift_no">
                            <span class="gift-text">NO, non è un regalo. Se scegli questa opzione utilizzeremo il tuo nome per personalizzare il certificato.</span>
                        </label>
                    </div>
                    
                    <!-- Campi destinatario regalo (visibili solo se is_gift = yes) -->
                    <div id="gift_recipient_fields" style="display: none; margin-top: 1.5rem; padding: 1.5rem; background: #fafafa; border-radius: 8px; border: 1px solid #e0e0e0;">
                        <h4 style="margin-top: 0; margin-bottom: 1rem; font-size: 1.1rem; color: #333;">Dati del destinatario del regalo</h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="gift_recipient_name">Nome destinatario *</label>
                                <input type="text" id="gift_recipient_name" name="gift_recipient_name" placeholder="Nome di chi riceve il regalo">
                            </div>
                            <div class="form-group">
                                <label for="gift_recipient_surname">Cognome destinatario *</label>
                                <input type="text" id="gift_recipient_surname" name="gift_recipient_surname" placeholder="Cognome di chi riceve il regalo">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sezione Spedizione -->
                <div class="shipping-section">
                    <h3>Dove spediamo?</h3>
                    <p>Inserisci nome, cognome e indirizzo del ricevente. Se stai facendo un regalo inserisci il nome e l'indirizzo di chi riceve.</p>
                    
                    <div class="shipping-form">
                        <div class="form-group">
                            <label for="shipping_country">Paese di spedizione *</label>
                            <select id="shipping_country" name="shipping_country" class="form-select" required>
                                <option value="">Seleziona paese...</option>
                            </select>
                            <div id="shipping_cost_info" style="margin-top: 0.75rem; font-size: 0.9rem; color: #666; display: none;">
                                <span id="shipping_cost_display">Costo spedizione: <strong id="shipping_cost_value">€0.00</strong></span>
                                <span id="shipping_days_info" style="display: block; margin-top: 0.25rem; font-size: 0.85rem;"></span>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="recipient_name">Nome *</label>
                                <input type="text" id="recipient_name" name="recipient_name" required>
                            </div>
                            <div class="form-group">
                                <label for="recipient_surname">Cognome *</label>
                                <input type="text" id="recipient_surname" name="recipient_surname" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="shipping_address">Indirizzo per la spedizione *</label>
                            <input type="text" id="shipping_address" name="shipping_address" placeholder="Via / Piazza" required>
                        </div>
                        <div class="form-group">
                            <input type="text" id="shipping_address2" name="shipping_address2" placeholder="Indirizzo completo">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="city">Città *</label>
                                <input type="text" id="city" name="city" required>
                            </div>
                            <div class="form-group">
                                <label for="province">Provincia *</label>
                                <input type="text" id="province" name="province" required>
                            </div>
                            <div class="form-group">
                                <label for="postal_code">CAP *</label>
                                <input type="text" id="postal_code" name="postal_code" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="phone">Telefono *</label>
                            <input type="tel" id="phone" name="phone" required>
                            <p class="form-help">Numero di telefono del ricevente in caso di urgenze</p>
                        </div>
                    </div>
                </div>
                
                <!-- Sezione Newsletter e Wine Club -->
                
                
                <!-- Sezione Privacy e Termini -->
                <div class="privacy-section">
                    <div class="privacy-option">
                        <label class="privacy-checkbox">
                            <input type="checkbox" name="privacy_consent" required>
                            <span>Ho letto l'<a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">Informativa sulla privacy</a> e autorizzo il trattamento dei dati personali secondo normativa vigente. *</span>
                        </label>
                    </div>
                    
                    <div class="terms-option">
                        <label class="terms-checkbox">
                            <input type="checkbox" name="terms_consent" required>
                            <span>Ho letto i <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">termini e condizioni di vendita</a> *</span>
                        </label>
                    </div>
                </div>
                
                <!-- Sezione Wine Club (solo per utenti non loggati) -->
                <?php if (!$is_logged_in): ?>
                <div id="wine_club_request_section" class="wine-club-request-section" style="margin-top: 2rem; margin-bottom: 2rem; padding: 1.5rem; background: #fafafa; border-radius: 8px; border: 1px solid #e0e0e0;">
                    <div style="display: flex; align-items: flex-start; gap: 1rem;">
                        <div style="flex: 1;">
                            <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer;">
                                <input type="checkbox" name="wine_club_request" id="wine_club_request" style="margin-top: 0.25rem; cursor: pointer;">
                                <div style="flex: 1;">
                                    <strong style="display: block; margin-bottom: 0.25rem; color: #333;">Voglio richiedere l'iscrizione al Wine Club gratuitamente</strong>
                                    <span style="font-size: 0.9rem; color: #666;">Riceverai vantaggi esclusivi e accesso anticipato alle nuove annate</span>
                                </div>
                            </label>
                        </div>
                        <a href="https://josettasaffirio.com/it/vivi-il-barolo-da-protagonista/" target="_blank" rel="noopener noreferrer" style="padding: 0.5rem 1rem; background: #a39067; color: white; text-decoration: none; border-radius: 4px; font-size: 0.9rem; white-space: nowrap; transition: background 0.2s;" onmouseover="this.style.background='#b8941f'" onmouseout="this.style.background='#a39067'">
                            Scopri di più
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Sezione Motivazione -->
                <div class="motivation-section">
                    <h3>Ti chiediamo un'ultima informazione…</h3>
                    <h4>Qual è la motivazione del tuo acquisto?</h4>
                    <div class="motivation-select">
                        <select name="motivation" id="motivation">
                            <option value="">Seleziona una motivazione (opzionale)</option>
                            <option value="compleanno">Compleanno</option>
                            <option value="anniversario">Anniversario</option>
                            <option value="regalo">Regalo</option>
                            <option value="collezione">Collezione</option>
                            <option value="altro">Altro</option>
                        </select>
                    </div>
                    <p class="motivation-help">Queste informazioni per noi sono importanti per poter conoscere meglio i bisogni dei nostri clienti; aiutaci a migliorare sempre. Grazie!</p>
                </div>
                
                <!-- Riepilogo Totale -->
                <div class="order-summary-section" style="margin-top: 2rem; padding: 1.5rem; background: #fafafa; border-radius: 8px; border: 1px solid #e0e0e0;">
                    <h3 style="margin-top: 0; margin-bottom: 1rem; font-size: 1.2rem; color: #333;">Riepilogo Ordine</h3>
                    <div class="summary-row" style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Prezzo base personalizzazione:</span>
                        <span style="font-weight: 600; color: #333;">€<span id="summary_base_price">20.00</span></span>
                    </div>
                    <div class="summary-row" style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Prezzo annata:</span>
                        <span style="font-weight: 600; color: #333;">€<span id="summary_vintage_price">0.00</span></span>
                    </div>
                    <div class="summary-row" style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Spedizione:</span>
                        <span style="font-weight: 600; color: #333;" id="summary_shipping_cost">-</span>
                    </div>
                    <div class="summary-row" style="display: flex; justify-content: space-between; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #333;">
                        <span style="font-size: 1.1rem; font-weight: 600; color: #333;">Totale:</span>
                        <span style="font-size: 1.3rem; font-weight: 700; color: #a39067;">€<span id="summary_total">0.00</span></span>
                    </div>
                </div>
                
                <!-- Pulsante Paga Ora -->
                <div class="payment-section" style="margin-top: 1.5rem;">
                    <button type="button" class="btn btn-payment" onclick="proceedToPayment()">
                        Paga Ora
                    </button>
                </div>
                
            </div>
        </div>
        
        
    </div>
</section>

<script>
// Timestamp per forzare refresh cache
console.log('Script caricato alle:', new Date().toISOString());

// Variabili globali per la gestione spedizione
let currentShippingCost = 0;
let currentSubtotal = 0;

// Gestione contatore caratteri
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('custom_dedication');
    const charCount = document.getElementById('char-count');
    const preview = document.getElementById('dedication-preview');
    
    function updateCharCount() {
        const count = textarea.value.length;
        charCount.textContent = count;
        
        // Aggiorna anteprima in tempo reale
        if (count > 0) {
            preview.textContent = textarea.value;
        } else {
            preview.textContent = '';
        }
        
        // Cambia colore se si avvicina al limite
        if (count > 40) {
            charCount.style.color = '#dc2626';
        } else if (count > 30) {
            charCount.style.color = '#f59e0b';
        } else {
            charCount.style.color = '#6b7280';
        }
    }
    
    textarea.addEventListener('input', updateCharCount);
    
    // Gestione andata a capo manuale
    textarea.addEventListener('keydown', function(e) {
        const currentLines = textarea.value.split('\n').length;
        if (e.key === 'Enter' && currentLines >= 2) {
            e.preventDefault();
        }
    });
    
    // Inizializza contatore
    updateCharCount();
    
    // Verifica che tutti gli elementi necessari esistano
    const requiredElements = [
        'recipient_name', 'recipient_surname', 'shipping_address', 
        'city', 'province', 'postal_code', 'phone', 'motivation'
    ];
    
    const missingElements = requiredElements.filter(id => !document.getElementById(id));
    if (missingElements.length > 0) {
        console.error('Elementi mancanti:', missingElements);
    }
    
    // Verifica email per wine club (solo se utente non loggato)
    <?php if (!$is_logged_in): ?>
    const emailInput = document.getElementById('user_email');
    const wineClubSection = document.getElementById('wine_club_request_section');
    let emailCheckTimeout = null;
    
    if (emailInput && wineClubSection) {
        emailInput.addEventListener('input', function() {
            const email = this.value.trim().toLowerCase();
            
            // Cancella il timeout precedente
            if (emailCheckTimeout) {
                clearTimeout(emailCheckTimeout);
            }
            
            // Se l'email è vuota o non valida, mostra il box
            if (!email || !email.includes('@')) {
                wineClubSection.style.display = 'block';
                return;
            }
            
            // Aspetta 500ms dopo che l'utente ha smesso di digitare
            emailCheckTimeout = setTimeout(function() {
                // Verifica se l'email appartiene a un membro del wine club
                fetch('<?php echo BASE_URL; ?>/api/check-wine-club-email.php?email=' + encodeURIComponent(email))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.is_member) {
                            // Nascondi il box se l'email appartiene a un membro del wine club
                            wineClubSection.style.display = 'none';
                            // Deseleziona il checkbox se era selezionato
                            const checkbox = document.getElementById('wine_club_request');
                            if (checkbox) {
                                checkbox.checked = false;
                            }
                        } else {
                            // Mostra il box se l'email non appartiene a un membro
                            wineClubSection.style.display = 'block';
                        }
                    })
                    .catch(error => {
                        console.error('Errore verifica email wine club:', error);
                        // In caso di errore, mostra il box per sicurezza
                        wineClubSection.style.display = 'block';
                    });
            }, 500);
        });
        
        // Verifica anche al caricamento della pagina se c'è già un'email
        if (emailInput.value.trim()) {
            emailInput.dispatchEvent(new Event('input'));
        }
    }
    <?php endif; ?>
    
    // Gestione logica regalo/senza regalo
    const isGiftYes = document.getElementById('is_gift_yes');
    const isGiftNo = document.getElementById('is_gift_no');
    const giftRecipientFields = document.getElementById('gift_recipient_fields');
    const giftRecipientName = document.getElementById('gift_recipient_name');
    const giftRecipientSurname = document.getElementById('gift_recipient_surname');
    
    // Campi di spedizione
    const recipientName = document.getElementById('recipient_name');
    const recipientSurname = document.getElementById('recipient_surname');
    const shippingAddress = document.getElementById('shipping_address');
    const shippingAddress2 = document.getElementById('shipping_address2');
    const city = document.getElementById('city');
    const province = document.getElementById('province');
    const postalCode = document.getElementById('postal_code');
    const phone = document.getElementById('phone');
    
    // Dati utente loggato (se disponibili)
    const userData = {
        first_name: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['first_name'] ?? '') : ''; ?>',
        last_name: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['last_name'] ?? '') : ''; ?>',
        address: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['address'] ?? '') : ''; ?>',
        city: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['city'] ?? '') : ''; ?>',
        postal_code: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['postal_code'] ?? '') : ''; ?>',
        phone: '<?php echo $is_logged_in && $current_user ? addslashes($current_user['phone'] ?? '') : ''; ?>'
    };
    
    function handleGiftSelection() {
        const isGift = isGiftYes && isGiftYes.checked;
        
        if (isGift) {
            // Se è un regalo: mostra i campi destinatario
            if (giftRecipientFields) {
                giftRecipientFields.style.display = 'block';
            }
            // I campi di spedizione rimangono vuoti per essere compilati manualmente
        } else {
            // Se NON è un regalo: nascondi i campi destinatario
            if (giftRecipientFields) {
                giftRecipientFields.style.display = 'none';
            }
            // Precompila i campi di spedizione con i dati dell'utente (se loggato)
            if (userData.first_name && recipientName) {
                recipientName.value = userData.first_name;
            }
            if (userData.last_name && recipientSurname) {
                recipientSurname.value = userData.last_name;
            }
            if (userData.address && shippingAddress) {
                shippingAddress.value = userData.address;
            }
            if (userData.city && city) {
                city.value = userData.city;
            }
            if (userData.postal_code && postalCode) {
                postalCode.value = userData.postal_code;
            }
            if (userData.phone && phone) {
                phone.value = userData.phone;
            }
        }
    }
    
    // Aggiungi event listeners
    if (isGiftYes) {
        isGiftYes.addEventListener('change', handleGiftSelection);
    }
    if (isGiftNo) {
        isGiftNo.addEventListener('change', handleGiftSelection);
    }
    
    // Gestione spedizione: carica paesi e calcola costi
    const shippingCountry = document.getElementById('shipping_country');
    const shippingCostInfo = document.getElementById('shipping_cost_info');
    const shippingCostValue = document.getElementById('shipping_cost_value');
    const shippingDaysInfo = document.getElementById('shipping_days_info');
    
    // Funzione per calcolare il subtotale (base_price + vintage_price)
    function calculateSubtotal() {
        const vintage = document.querySelector('input[name="vintage"]:checked');
        if (!vintage) return 0;
        
        const vintagePrices = {
            '2004': 350.00,
            '2005': 320.00,
            '2007': 320.00,
            '2010': 300.00,
            '2012': 200.00,
            '2015': 350.00,
            '2016': 200.00
        };
        
        const basePrice = 20.00;
        const vintagePrice = vintagePrices[vintage.value] || 0;
        return basePrice + vintagePrice;
    }
    
    // Carica i paesi disponibili
    async function loadShippingCountries() {
        try {
            const response = await fetch('<?php echo BASE_URL; ?>/public/api/get-magnum-shipping-rates.php');
            const data = await response.json();
            
            if (data.success && data.data) {
                shippingCountry.innerHTML = '<option value="">Seleziona paese...</option>';
                
                data.data.forEach(rate => {
                    const option = document.createElement('option');
                    option.value = rate.country_code;
                    option.textContent = rate.country_name;
                    // Seleziona Italia di default
                    if (rate.country_code === 'IT') {
                        option.selected = true;
                        calculateMagnumShipping('IT');
                    }
                    shippingCountry.appendChild(option);
                });
            }
        } catch (error) {
            console.error('Errore nel caricamento dei paesi:', error);
        }
    }
    
    // Calcola il costo di spedizione per il Magnum
    async function calculateMagnumShipping(countryCode) {
        if (!countryCode) {
            shippingCostInfo.style.display = 'none';
            currentShippingCost = 0;
            return;
        }
        
        currentSubtotal = calculateSubtotal();
        
        try {
            const response = await fetch('<?php echo BASE_URL; ?>/public/api/calculate-magnum-shipping.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    country_code: countryCode,
                    subtotal: currentSubtotal
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.data) {
                currentShippingCost = parseFloat(data.data.shipping_cost || 0);
                
                // Mostra le informazioni di spedizione
                shippingCostInfo.style.display = 'block';
                
                if (data.data.is_free_shipping) {
                    shippingCostValue.textContent = 'Gratuita';
                    shippingCostValue.style.color = '#10b981';
                } else {
                    shippingCostValue.textContent = '€' + currentShippingCost.toFixed(2);
                    shippingCostValue.style.color = '#333';
                }
                
                shippingDaysInfo.textContent = `Spedizione in ${data.data.estimated_days_min}-${data.data.estimated_days_max} giorni lavorativi`;
                
                // Aggiorna il riepilogo totale
                updateOrderSummary();
            }
        } catch (error) {
            console.error('Errore nel calcolo della spedizione:', error);
        }
    }
    
    // Funzione per aggiornare il riepilogo totale
    function updateOrderSummary() {
        const vintage = document.querySelector('input[name="vintage"]:checked');
        const vintagePrices = {
            '2004': 350.00,
            '2005': 320.00,
            '2007': 320.00,
            '2010': 300.00,
            '2012': 200.00,
            '2015': 350.00,
            '2016': 200.00
        };
        
        const basePrice = 20.00;
        const vintagePrice = vintage ? (vintagePrices[vintage.value] || 0) : 0;
        const shippingCost = currentShippingCost || 0;
        const total = basePrice + vintagePrice + shippingCost;
        
        // Aggiorna gli elementi del riepilogo
        const summaryBasePrice = document.getElementById('summary_base_price');
        const summaryVintagePrice = document.getElementById('summary_vintage_price');
        const summaryShippingCost = document.getElementById('summary_shipping_cost');
        const summaryTotal = document.getElementById('summary_total');
        
        if (summaryBasePrice) {
            summaryBasePrice.textContent = basePrice.toFixed(2);
        }
        if (summaryVintagePrice) {
            summaryVintagePrice.textContent = vintagePrice.toFixed(2);
        }
        if (summaryShippingCost) {
            if (shippingCost === 0 && shippingCountry && shippingCountry.value) {
                summaryShippingCost.textContent = 'Gratuita';
                summaryShippingCost.style.color = '#10b981';
            } else if (shippingCountry && shippingCountry.value) {
                summaryShippingCost.textContent = '€' + shippingCost.toFixed(2);
                summaryShippingCost.style.color = '#333';
            } else {
                summaryShippingCost.textContent = '-';
                summaryShippingCost.style.color = '#666';
            }
        }
        if (summaryTotal) {
            summaryTotal.textContent = total.toFixed(2);
        }
    }
    
    // Event listener per cambio paese
    if (shippingCountry) {
        shippingCountry.addEventListener('change', function() {
            calculateMagnumShipping(this.value);
        });
    }
    
    // Event listener per cambio annata (per ricalcolare spedizione gratuita e totale)
    const vintageInputs = document.querySelectorAll('input[name="vintage"]');
    vintageInputs.forEach(input => {
        input.addEventListener('change', function() {
            updateOrderSummary(); // Aggiorna il totale quando cambia l'annata
            if (shippingCountry && shippingCountry.value) {
                calculateMagnumShipping(shippingCountry.value);
            }
        });
    });
    
    // Carica i paesi al caricamento della pagina
    loadShippingCountries();
    
    // Aggiorna il riepilogo iniziale
    updateOrderSummary();
});

// Funzioni per le azioni
function proceedToNextStep() {
    // Salva la personalizzazione prima di procedere
    const dedication = document.getElementById('custom_dedication').value.trim();
    
    if (!dedication) {
        alert('Inserisci una dedica per personalizzare la tua Magnum.');
        return;
    }
    
    if (dedication.length > 50) {
        alert('La dedica non può superare i 50 caratteri.');
        return;
    }
    
    // Salva nella sessione
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=personalize_magnum&custom_dedication=' + encodeURIComponent(dedication)
    }).then(() => {
        // Scorri alla sezione acquisto
        document.getElementById('purchase-section').scrollIntoView({ 
            behavior: 'smooth',
            block: 'start'
        });
    });
}

function proceedToPayment() {
    console.log('proceedToPayment chiamata alle:', new Date().toISOString());
    
    // Validazione form acquisto
    const vintage = document.querySelector('input[name="vintage"]:checked');
    const isGift = document.querySelector('input[name="is_gift"]:checked');
    
    console.log('Vintage selezionato:', vintage);
    console.log('IsGift selezionato:', isGift);
    
    // Controlla che tutti gli elementi esistano
    const recipientNameEl = document.getElementById('recipient_name');
    const recipientSurnameEl = document.getElementById('recipient_surname');
    const shippingAddressEl = document.getElementById('shipping_address');
    const cityEl = document.getElementById('city');
    const provinceEl = document.getElementById('province');
    const postalCodeEl = document.getElementById('postal_code');
    const phoneEl = document.getElementById('phone');
    const privacy = document.querySelector('input[name="privacy_consent"]');
    const terms = document.querySelector('input[name="terms_consent"]');
    const motivationSelect = document.getElementById('motivation');
    
    // Debug: controlla quali elementi mancano
    console.log('Elementi trovati:');
    console.log('recipient_name:', recipientNameEl);
    console.log('recipient_surname:', recipientSurnameEl);
    console.log('shipping_address:', shippingAddressEl);
    console.log('city:', cityEl);
    console.log('province:', provinceEl);
    console.log('postal_code:', postalCodeEl);
    console.log('phone:', phoneEl);
    console.log('privacy:', privacy);
    console.log('terms:', terms);
    console.log('motivation:', motivationSelect);
    
    console.log('Tutti gli elementi trovati, procedo con la validazione...');
    
    const recipientName = recipientNameEl ? recipientNameEl.value.trim() : '';
    const recipientSurname = recipientSurnameEl ? recipientSurnameEl.value.trim() : '';
    const shippingAddress = shippingAddressEl ? shippingAddressEl.value.trim() : '';
    const city = cityEl ? cityEl.value.trim() : '';
    const province = provinceEl ? provinceEl.value.trim() : '';
    const postalCode = postalCodeEl ? postalCodeEl.value.trim() : '';
    const phone = phoneEl ? phoneEl.value.trim() : '';
    const motivation = motivationSelect ? motivationSelect.value : '';
    
    console.log('Valori dei campi:');
    console.log('recipientName:', recipientName);
    console.log('recipientSurname:', recipientSurname);
    console.log('shippingAddress:', shippingAddress);
    console.log('city:', city);
    console.log('province:', province);
    console.log('postalCode:', postalCode);
    console.log('phone:', phone);
    console.log('motivation:', motivation);
    console.log('privacy checked:', privacy ? privacy.checked : 'N/A');
    console.log('terms checked:', terms ? terms.checked : 'N/A');
    
    // Validazione campi obbligatori
    if (!vintage) {
        alert('Seleziona un\'annata.');
        return;
    }
    
    if (!isGift) {
        alert('Seleziona se è un regalo o meno.');
        return;
    }
    
    // Validazione campi destinatario se è un regalo
    if (isGift.value === 'yes') {
        const giftRecipientNameEl = document.getElementById('gift_recipient_name');
        const giftRecipientSurnameEl = document.getElementById('gift_recipient_surname');
        
        if (!giftRecipientNameEl || !giftRecipientNameEl.value.trim()) {
            alert('Inserisci il nome del destinatario del regalo.');
            return;
        }
        if (!giftRecipientSurnameEl || !giftRecipientSurnameEl.value.trim()) {
            alert('Inserisci il cognome del destinatario del regalo.');
            return;
        }
    }
    
    // Validazione paese di spedizione
    const shippingCountryEl = document.getElementById('shipping_country');
    if (!shippingCountryEl || !shippingCountryEl.value) {
        alert('Seleziona il paese di spedizione.');
        return;
    }
    
    // Validazione dettagliata dei campi di spedizione con messaggi specifici
    if (!recipientName) {
        alert('Inserisci il nome del destinatario.');
        recipientNameEl?.focus();
        return;
    }
    if (!recipientSurname) {
        alert('Inserisci il cognome del destinatario.');
        recipientSurnameEl?.focus();
        return;
    }
    if (!shippingAddress) {
        alert('Inserisci l\'indirizzo di spedizione.');
        shippingAddressEl?.focus();
        return;
    }
    if (!city) {
        alert('Inserisci la città.');
        cityEl?.focus();
        return;
    }
    if (!province) {
        alert('Inserisci la provincia.');
        provinceEl?.focus();
        return;
    }
    if (!postalCode) {
        alert('Inserisci il CAP.');
        postalCodeEl?.focus();
        return;
    }
    if (!phone) {
        alert('Inserisci il numero di telefono.');
        phoneEl?.focus();
        return;
    }
    
    if (!privacy || !privacy.checked) {
        alert('Devi accettare la privacy policy.');
        return;
    }
    
    if (!terms || !terms.checked) {
        alert('Devi accettare i termini e condizioni di vendita.');
        return;
    }
    
    // La motivazione è opzionale, non serve validarla
    
    // Mostra loading
    const paymentBtn = document.querySelector('.btn-payment');
    if (!paymentBtn) {
        alert('Errore: pulsante di pagamento non trovato. Ricarica la pagina e riprova.');
        return;
    }
    
    const originalText = paymentBtn.textContent;
    paymentBtn.textContent = 'Elaborazione...';
    paymentBtn.disabled = true;
    
    // Prepara i dati per l'invio - con controlli di sicurezza
    const customDedicationEl = document.getElementById('custom_dedication');
    const shippingAddress2El = document.getElementById('shipping_address2');
    const userFirstNameEl = document.getElementById('user_name');
    const userLastNameEl = document.getElementById('user_surname');
    const userEmailEl = document.getElementById('user_email');
    
    if (!customDedicationEl || !userFirstNameEl || !userLastNameEl || !userEmailEl) {
        alert('Errore: alcuni campi del form non sono stati trovati. Ricarica la pagina e riprova.');
        paymentBtn.textContent = originalText;
        paymentBtn.disabled = false;
        return;
    }
    
    // Controlla se il checkbox wine club è spuntato (solo per utenti non loggati)
    const wineClubRequestEl = document.getElementById('wine_club_request');
    const wineClubRequest = wineClubRequestEl ? wineClubRequestEl.checked : false;
    
    // Ottieni i dati del destinatario del regalo se è un regalo
    const giftRecipientNameEl = document.getElementById('gift_recipient_name');
    const giftRecipientSurnameEl = document.getElementById('gift_recipient_surname');
    const giftRecipientNameValue = (isGift.value === 'yes' && giftRecipientNameEl) ? giftRecipientNameEl.value.trim() : '';
    const giftRecipientSurnameValue = (isGift.value === 'yes' && giftRecipientSurnameEl) ? giftRecipientSurnameEl.value.trim() : '';
    
    // Ottieni il paese e il costo di spedizione
    const shippingCountryValue = shippingCountryEl ? shippingCountryEl.value : 'IT';
    
    // Assicurati che il costo di spedizione sia stato calcolato
    // Se non è stato ancora calcolato, usa 0 (verrà calcolato dal backend)
    // IMPORTANTE: Non impostare un valore di default qui, lascia che il backend calcoli correttamente
    if (currentShippingCost === undefined || currentShippingCost === null) {
        currentShippingCost = 0;
    }
    
    const orderData = {
        dedication: customDedicationEl.value.trim(),
        vintage: vintage.value,
        is_gift: isGift.value === 'yes' ? '1' : '0',
        gift_recipient_name: giftRecipientNameValue,
        gift_recipient_surname: giftRecipientSurnameValue,
        shipping_name: recipientName,
        shipping_surname: recipientSurname,
        shipping_address: shippingAddress,
        shipping_address2: shippingAddress2El ? shippingAddress2El.value.trim() : '',
        shipping_city: city,
        shipping_province: province,
        shipping_postal_code: postalCode,
        shipping_phone: phone,
        shipping_country: shippingCountryValue,
        shipping_cost: currentShippingCost || 0,
        privacy_consent: privacy ? privacy.checked : false,
        terms_consent: terms ? terms.checked : false,
        motivation: motivation || '', // Invia stringa vuota invece di null se non selezionato
        user_first_name: userFirstNameEl.value.trim(),
        user_last_name: userLastNameEl.value.trim(),
        user_email: userEmailEl.value.trim(),
        wine_club_request: wineClubRequest
    };
    
    // Validazione aggiuntiva dei campi obbligatori
    // Nota: 'motivation' è opzionale, non viene validato qui
    const requiredFields = {
        'dedication': orderData.dedication,
        'vintage': orderData.vintage,
        'is_gift': orderData.is_gift,
        'shipping_name': orderData.shipping_name,
        'shipping_surname': orderData.shipping_surname,
        'shipping_address': orderData.shipping_address,
        'shipping_city': orderData.shipping_city,
        'shipping_province': orderData.shipping_province,
        'shipping_postal_code': orderData.shipping_postal_code,
        'shipping_phone': orderData.shipping_phone,
        'user_first_name': orderData.user_first_name,
        'user_last_name': orderData.user_last_name,
        'user_email': orderData.user_email
    };
    
    for (const [field, value] of Object.entries(requiredFields)) {
        if (!value || (typeof value === 'string' && value.trim() === '')) {
            console.error(`Campo obbligatorio vuoto: ${field} = "${value}"`);
            alert(`Errore: il campo ${field} è obbligatorio ma risulta vuoto.`);
            paymentBtn.textContent = originalText;
            paymentBtn.disabled = false;
            return;
        }
    }
    
    // Debug: mostra i dati che verranno inviati
    console.log('Dati da inviare:', orderData);
    
    // Invia i dati al backend
    fetch('<?php echo BASE_URL; ?>/api/create-magnum-gift-order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(orderData)
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        if (!response.ok) {
            // Se c'è un errore, prova a leggere il messaggio di errore
            return response.text().then(text => {
                console.log('Error response text:', text);
                throw new Error(`HTTP error! status: ${response.status} - ${text}`);
            });
        }
        
        // Prima controlla se la risposta è JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.log('Response text (not JSON):', text);
                throw new Error('Risposta non valida dal server: ' + text.substring(0, 200));
            });
        }
        
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        
        if (data.success) {
            // Crea la sessione Stripe usando order_number
            console.log('Creating Stripe session...');
            return fetch('<?php echo BASE_URL; ?>/api/create-magnum-checkout-session.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ order_number: data.order_number })
            })
                .then(response => {
                    console.log('Stripe response status:', response.status);
                    if (!response.ok) {
                        return response.text().then(text => {
                            console.log('Stripe error response:', text);
                            throw new Error(`Stripe error: ${response.status} - ${text}`);
                        });
                    }
                    return response.json();
                })
                .then(stripeData => {
                    if (stripeData.success) {
                        console.log('Redirecting to Stripe checkout...');
                        window.location.href = stripeData.checkout_url;
                    } else {
                        throw new Error(stripeData.error || 'Errore creazione sessione Stripe');
                    }
                });
        } else {
            console.error('API Error:', data.message);
            alert('Errore: ' + data.message);
            paymentBtn.textContent = originalText;
            paymentBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Errore completo:', error);
        alert('Si è verificato un errore durante l\'elaborazione dell\'ordine. Controlla la console per i dettagli.');
        paymentBtn.textContent = originalText;
        paymentBtn.disabled = false;
    });
}


// Validazione form personalizzazione
document.getElementById('magnum-customization-form').addEventListener('submit', function(e) {
    const dedication = document.getElementById('custom_dedication').value.trim();
    
    if (!dedication) {
        e.preventDefault();
        alert('Inserisci una dedica per personalizzare la tua Magnum.');
        return;
    }
    
    if (dedication.length > 50) {
        e.preventDefault();
        alert('La dedica non può superare i 50 caratteri.');
        return;
    }
});
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>