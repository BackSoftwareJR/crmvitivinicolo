<?php
/**
 * Gift Card Purchase Page - Josetta Saffirio
 * 
 * Pagina per l'acquisto delle gift card con integrazione Stripe
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Controlla autenticazione per header
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

$page_title = 'Gift Card - Regala un\'Esperienza - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">

<!-- Stripe JS -->
<script src="https://js.stripe.com/v3/"></script>

<!-- Hero Section -->
<section class="gift-hero-section" style="margin-top: 80px;">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title" style="color: white !important;">REGALA UN'ESPERIENZA</h1>
            <p class="hero-subtitle">Un modo autentico per vivere le Langhe e i suoi vini</p>
            <p class="hero-tagline">Attimi che restano</p>
        </div>
    </div>
</section>

<!-- Main Gift Card Form -->
<section class="gift-form-section">
    <div class="container">
        <div class="gift-form-wrapper">
            
            <!-- Left Side - Form -->
            <div class="gift-form-container">
                <div class="form-header">
                    <h2>Personalizza la tua Gift Card</h2>
                    <p>Scegli l'importo che vuoi regalare</p>
                </div>

                <form id="gift-card-form" class="gift-form">
                    <!-- Amount Selection -->
                    <div class="form-section">
                        <h3>Scegli l'importo che vuoi regalare</h3>
                        <p class="amount-subtitle">da 50 euro a 500 euro</p>
                        
                        <div class="amount-grid">
                            <?php 
                            $amounts = [50, 60, 70, 80, 90, 100, 150, 200, 250, 300, 350, 400, 450, 500];
                            foreach ($amounts as $amount): 
                            ?>
                                <label class="amount-option">
                                    <input type="radio" name="amount" value="<?php echo $amount; ?>" <?php echo $amount === 100 ? 'checked' : ''; ?>>
                                    <span class="amount-value">€<?php echo $amount; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>


                    <!-- Buyer Information -->
                    <div class="form-section">
                        <h3>I tuoi dati</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="buyer_name">Nome e Cognome *</label>
                                <input type="text" id="buyer_name" name="buyer_name" 
                                    value="<?php echo $current_user ? htmlspecialchars(trim($current_user['first_name'] . ' ' . $current_user['last_name'])) : ''; ?>" 
                                    required>
                            </div>
                            <div class="form-group">
                                <label for="buyer_email">Email *</label>
                                <input type="email" id="buyer_email" name="buyer_email" 
                                    value="<?php echo $current_user ? htmlspecialchars($current_user['email']) : ''; ?>" 
                                    required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="buyer_phone">Telefono</label>
                                <input type="tel" id="buyer_phone" name="buyer_phone" 
                                    value="<?php echo $current_user && !empty($current_user['phone']) ? htmlspecialchars($current_user['phone']) : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Privacy Policy -->
                    <div class="form-section">
                        <div class="checkbox-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="privacy_accepted" required>
                                <span class="checkmark"></span>
                                Accetto il trattamento dei dati personali secondo la <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-actions">
                        <button type="submit" class="purchase-btn" id="purchase-btn">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                            Procedi al Pagamento
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right Side - Info & Preview -->
            <div class="gift-info-container">
                <!-- Gift Card Preview -->
                <div class="gift-preview">
                    <h3>Anteprima Gift Card</h3>
                    <div class="card-preview">
                        <div class="card-front-preview">
                            <div class="card-logo">JS</div>
                            <div class="card-title">JOSETTA SAFFIRIO</div>
                            <div class="card-subtitle">Gift Card Esperienza</div>
                            <div class="card-amount" id="preview-amount">€ 100</div>
                            <div class="card-code">GC2024XXXXXX</div>
                            <div class="card-pattern"></div>
                        </div>
                    </div>
                </div>

                <!-- How it Works -->
                <div class="how-it-works">
                    <h3>Come funziona</h3>
                                    <div class="steps">
                    <div class="step">
                        <div class="step-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                            </svg>
                        </div>
                        <div class="step-content">
                            <h4>Acquista la gift card</h4>
                            <p>Scegli l'importo della gift card che vuoi regalare fra quelli proposti.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </div>
                        <div class="step-content">
                            <h4>Ricevi gift card</h4>
                            <p>Riceverai tramite email la gift card con il codice regalo da utilizzare durante la prenotazione.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"></path>
                            </svg>
                        </div>
                        <div class="step-content">
                            <h4>Consegna la gift card</h4>
                            <p>Puoi inviare il PDF della gift card a chi vuoi tu tramite email o WhatsApp oppure stamparla.</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 2v4"></path>
                                <path d="M16 2v4"></path>
                                <rect width="18" height="18" x="3" y="4" rx="2"></rect>
                                <path d="M3 10h18"></path>
                            </svg>
                        </div>
                        <div class="step-content">
                            <h4>Prenotazioni esperienze</h4>
                            <p>La gift card può essere utilizzata per la prenotazione di tutte le nostre esperienze proposte.</p>
                        </div>
                    </div>
                </div>
                </div>

                <!-- Validity Info -->
                <div class="validity-info">
                    <div class="validity-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="validity-content">
                        <h4>Validità 12 mesi</h4>
                        <p>Il buono ha una validità di 12 mesi dal momento dell'acquisto.</p>
                    </div>
                </div>

                <!-- Payment Info -->
                <div class="payment-info">
                    <h4>Metodi di pagamento accettati</h4>
                    <div class="payment-methods">
                        <div class="payment-method">Visa</div>
                        <div class="payment-method">Mastercard</div>
                        <div class="payment-method">American Express</div>
                        <div class="payment-method">Maestro</div>
                    </div>
                    <p class="payment-note">Pagamento sicuro tramite Stripe. Il pagamento verrà addebitato solo dopo conferma dell'ordine.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="faq-section">
    <div class="container">
        <div class="faq-content">
            <h2 class="faq-title">FAQ – DOMANDE FREQUENTI</h2>
            <div class="faq-divider"></div>
            
            <div class="faq-intro">
                <p>Consulta il nostro elenco di risposte.</p>
                <p>Se non trovi la risposta cercata puoi scriverci a <a href="mailto:info@josettasaffirio.it" class="faq-email">info@josettasaffirio.it</a></p>
            </div>
            
            <div class="faq-accordion">
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFaq(this)">
                        La gift card è rimborsabile? Ha una validità di utilizzo?
                        <svg class="faq-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Sì, ha una validità di 12 mesi dalla data di acquisto per le prenotazioni; pertanto superato questo arco di tempo non è più rimborsabile.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFaq(this)">
                        Come posso usare la differenza rimanente della gift card?
                        <svg class="faq-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Se l'esperienza scelta ha un costo inferiore della gift card potrai utilizzare la differenza rimasta acquistando vini in cantina durante la stessa giornata di visita.</p>
                        <p><strong>Ad esempio:</strong> hai ricevuto un buono dal valore di 100 euro – e hai scelto un'esperienza per il costo di 50 euro, la restante differenza potrai utilizzarla per l'acquisto di vino durante la stessa giornata.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <button class="faq-question" onclick="toggleFaq(this)">
                        Con quali metodi di pagamento posso pagare?
                        <svg class="faq-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Puoi pagare l'esperienza tramite pagamento online con carta di credito su circuiti Visa, Mastercard, American Express, Maestro, Discover, Diners Club o carta prepagata.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Gift Card Page Styles */
.gift-hero-section {
    background-image: url('/uploads/experiences/22/hero_image.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    color: white;
    padding: 120px 0 100px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.gift-hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.4);
    pointer-events: none;
}

.hero-content {
    position: relative;
    z-index: 2;
}

.hero-title {
    font-family: 'Playfair Display', serif;
    font-size: 4rem;
    font-weight: 700;
    margin-bottom: 20px;
    letter-spacing: -1px;
    color: white;
}

.hero-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 1.4rem;
    font-weight: 500;
    color: #C9A961;
    margin-bottom: 10px;
    letter-spacing: 0.5px;
}

.hero-tagline {
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    font-style: italic;
    color: #ccc;
    margin-bottom: 0;
}

/* Form Section */
.gift-form-section {
    padding: 80px 0;
    background: #f8f6f0;
    margin-top: 60px;
}

.gift-form-wrapper {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 60px;
    max-width: 1200px;
    margin: 0 auto;
}

.gift-form-container {
    background: white;
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}

.form-header {
    margin-bottom: 40px;
}

.form-header h2 {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 10px;
}

.form-header p {
    font-family: 'Inter', sans-serif;
    color: #666;
    font-size: 1.1rem;
}

.form-section {
    margin-bottom: 40px;
}

.form-section h3 {
    font-family: 'Inter', sans-serif;
    font-size: 1.3rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 15px;
}

.amount-subtitle {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 25px;
}

/* Amount Grid */
.amount-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.amount-option {
    position: relative;
    cursor: pointer;
}

.amount-option input[type="radio"] {
    display: none;
}

.amount-value {
    display: block;
    padding: 15px 10px;
    background: #f8f6f0;
    border: 2px solid #e0e0e0;
    border-radius: 12px;
    text-align: center;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 1rem;
    color: #2c2c2c;
    transition: all 0.3s ease;
}

.amount-option input[type="radio"]:checked + .amount-value {
    background: #C9A961;
    border-color: #C9A961;
    color: white;
    transform: scale(1.05);
}

.amount-option:hover .amount-value {
    border-color: #C9A961;
    transform: scale(1.02);
}

/* Form Fields */
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-family: 'Inter', sans-serif;
    font-weight: 500;
    color: #2c2c2c;
    margin-bottom: 8px;
}

.form-group input,
.form-section textarea {
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-section textarea:focus {
    outline: none;
    border-color: #C9A961;
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.form-section textarea {
    width: 100%;
    min-height: 120px;
    resize: vertical;
    margin-bottom: 10px;
}

.char-counter {
    text-align: right;
    font-size: 0.8rem;
    color: #666;
}

.section-header {
    margin-bottom: 20px;
}

.section-header h3 {
    margin-bottom: 5px;
}

.section-header p {
    font-size: 0.9rem;
    color: #666;
    margin: 0;
}

/* Checkbox */
.checkbox-group {
    margin-top: 20px;
}

.checkbox-container {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    font-family: 'Inter', sans-serif;
    line-height: 1.5;
}

.checkbox-container input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid #e0e0e0;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    flex-shrink: 0;
    margin-top: 2px;
}

.checkbox-container input[type="checkbox"]:checked + .checkmark {
    background: #C9A961;
    border-color: #C9A961;
}

.checkbox-container input[type="checkbox"]:checked + .checkmark::after {
    content: '✓';
    color: white;
    font-weight: bold;
    font-size: 12px;
}

.checkbox-container a {
    color: #C9A961;
    text-decoration: none;
}

.checkbox-container a:hover {
    text-decoration: underline;
}

/* Purchase Button */
.form-actions {
    margin-top: 40px;
}

.purchase-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #C9A961 0%, #e5c570 100%);
    color: white;
    border: none;
    padding: 20px 40px;
    border-radius: 50px;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 1.1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 10px 30px rgba(201, 169, 97, 0.3);
    width: 100%;
    justify-content: center;
}

.purchase-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 15px 40px rgba(201, 169, 97, 0.4);
    background: linear-gradient(135deg, #e5c570 0%, #C9A961 100%);
}

.purchase-btn svg {
    width: 20px;
    height: 20px;
}

.purchase-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

/* Right Side Info */
.gift-info-container {
    display: flex;
    flex-direction: column;
    gap: 30px;
}

.gift-preview,
.how-it-works,
.validity-info,
.payment-info {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.gift-preview h3,
.how-it-works h3,
.payment-info h4 {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 20px;
}

/* Card Preview */
.card-preview {
    display: flex;
    justify-content: center;
}

.card-front-preview {
    width: 280px;
    height: 175px;
    background: linear-gradient(135deg, #2c2c2c 0%, #1a1a1a 100%);
    border-radius: 16px;
    padding: 20px;
    color: white;
    position: relative;
    overflow: hidden;
    transform: scale(0.9);
}

.card-front-preview .card-logo {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 700;
    color: #C9A961;
    margin-bottom: 8px;
}

.card-front-preview .card-title {
    font-family: 'Inter', sans-serif;
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 2px;
    color: #C9A961;
    margin-bottom: 4px;
}

.card-front-preview .card-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 0.6rem;
    color: #ccc;
    margin-bottom: 15px;
}

.card-front-preview .card-amount {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    font-weight: 700;
    color: white;
    margin-bottom: 12px;
}

.card-front-preview .card-code {
    font-family: 'Courier New', monospace;
    font-size: 0.7rem;
    color: #999;
    letter-spacing: 1px;
}

.card-front-preview .card-pattern {
    position: absolute;
    top: 0;
    right: 0;
    width: 120px;
    height: 120px;
    background: linear-gradient(45deg, rgba(201, 169, 97, 0.1) 0%, transparent 100%);
    border-radius: 50%;
    transform: translate(25%, -25%);
}

/* Steps */
.steps {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.step {
    display: flex;
    gap: 15px;
    align-items: flex-start;
}

.step-icon {
    width: 40px;
    height: 40px;
    background: #C9A961;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.step-content h4 {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 5px;
    font-size: 1rem;
}

.step-content p {
    font-family: 'Inter', sans-serif;
    color: #666;
    font-size: 0.9rem;
    line-height: 1.4;
    margin: 0;
}

/* Validity Info */
.validity-info {
    display: flex;
    gap: 15px;
    align-items: center;
    background: linear-gradient(135deg, #f8f6f0 0%, #ede8db 100%);
    border: 2px solid #C9A961;
}

.validity-icon {
    width: 40px;
    height: 40px;
    background: #C9A961;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.validity-icon svg {
    width: 20px;
    height: 20px;
    color: white;
}

.validity-content h4 {
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 5px;
    font-size: 1.1rem;
}

.validity-content p {
    font-family: 'Inter', sans-serif;
    color: #666;
    font-size: 0.9rem;
    margin: 0;
}

/* Payment Methods */
.payment-methods {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.payment-method {
    background: #f0f0f0;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 500;
    color: #666;
}

.payment-note {
    font-size: 0.8rem;
    color: #666;
    line-height: 1.4;
    margin: 0;
}

/* FAQ Section */
.faq-section {
    background: white;
    padding: 80px 0;
}

.faq-content {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
}

.faq-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 600;
    color: #2c2c2c;
    margin-bottom: 20px;
}

.faq-divider {
    width: 80px;
    height: 3px;
    background: #C9A961;
    margin: 0 auto 40px;
}

.faq-intro {
    margin-bottom: 50px;
}

.faq-intro p {
    font-family: 'Inter', sans-serif;
    color: #666;
    font-size: 1.1rem;
    margin-bottom: 10px;
}

.faq-email {
    color: #C9A961;
    text-decoration: none;
    font-weight: 600;
}

.faq-email:hover {
    text-decoration: underline;
}

.faq-accordion {
    text-align: left;
}

.faq-item {
    border-bottom: 1px solid #e0e0e0;
    margin-bottom: 0;
}

.faq-question {
    width: 100%;
    background: none;
    border: none;
    padding: 25px 0;
    text-align: left;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 1.1rem;
    color: #2c2c2c;
    transition: color 0.3s ease;
}

.faq-question:hover {
    color: #C9A961;
}

.faq-icon {
    width: 20px;
    height: 20px;
    transition: transform 0.3s ease;
}

.faq-item.active .faq-icon {
    transform: rotate(180deg);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
}

.faq-item.active .faq-answer {
    max-height: 200px;
    padding-bottom: 25px;
}

.faq-answer p {
    font-family: 'Inter', sans-serif;
    color: #666;
    line-height: 1.6;
    margin-bottom: 15px;
}

.faq-answer p:last-child {
    margin-bottom: 0;
}

/* Responsive Design */
@media (max-width: 768px) {
    .gift-form-wrapper {
        grid-template-columns: 1fr;
        gap: 40px;
    }
    
    .hero-title {
        font-size: 2.5rem;
    }
    
    .amount-grid {
        grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
        gap: 10px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .gift-form-container {
        padding: 30px 20px;
    }
}

@media (max-width: 480px) {
    .gift-hero-section {
        padding: 80px 20px 60px;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    .gift-form-section {
        padding: 60px 20px;
    }
    
    .faq-section {
        padding: 60px 20px;
    }
}
</style>

<script>
// Update preview amount when selection changes
document.querySelectorAll('input[name="amount"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.getElementById('preview-amount').textContent = '€ ' + this.value;
    });
});

// FAQ Toggle
function toggleFaq(button) {
    const faqItem = button.parentNode;
    const isActive = faqItem.classList.contains('active');
    
    // Close all FAQ items
    document.querySelectorAll('.faq-item').forEach(item => {
        item.classList.remove('active');
    });
    
    // Open clicked item if it wasn't active
    if (!isActive) {
        faqItem.classList.add('active');
    }
}

// Form submission
document.getElementById('gift-card-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const purchaseBtn = document.getElementById('purchase-btn');
    
    // Validate required fields
    const requiredFields = ['amount', 'buyer_name', 'buyer_email', 'privacy_accepted'];
    let isValid = true;
    
    requiredFields.forEach(field => {
        const element = document.querySelector(`[name="${field}"]`);
        if (!element || (field === 'privacy_accepted' && !element.checked) || 
            (field !== 'privacy_accepted' && !element.value.trim())) {
            isValid = false;
        }
    });
    
    if (!isValid) {
        alert('Per favore, compila tutti i campi obbligatori e accetta la privacy policy.');
        return;
    }
    
    // Disable button and show loading
    purchaseBtn.disabled = true;
    purchaseBtn.innerHTML = '<svg class="animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Elaborazione...';
    
    try {
        // Create checkout session
        const response = await fetch('api/create-gift-card-checkout.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Redirect to Stripe Checkout
            window.location.href = result.checkout_url;
        } else {
            throw new Error(result.error || 'Errore durante la creazione della sessione di pagamento');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Si è verificato un errore. Riprova più tardi.');
        
        // Reset button
        purchaseBtn.disabled = false;
        purchaseBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg> Procedi al Pagamento';
    }
});
</script>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
