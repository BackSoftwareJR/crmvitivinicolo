<?php
/**
 * Subscription Checkout
 * 
 * Pagina di checkout per la sottoscrizione degli abbonamenti Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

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

// Verifica se l'utente ha già un abbonamento attivo
$has_active_subscription = false;
if ($is_wine_club_member && $current_user) {
    $has_active_subscription = has_active_subscription($current_user['id']);
}

// Gestisce il tipo di abbonamento selezionato o box_id per rinnovo
$subscription_type = $_GET['type'] ?? '';
$subscription_id = isset($_GET['subscription_id']) ? (int)$_GET['subscription_id'] : 0;
$box_id = isset($_GET['box_id']) ? (int)$_GET['box_id'] : 0;
$subscription_data = null;
$existing_subscription = null;
$existing_box = null;

// Se è un pagamento box esistente (box_id fornito)
if ($box_id > 0) {
    $existing_box = SubscriptionBoxModel::getBoxById($box_id);
    if ($existing_box) {
        // Verifica che la box appartenga all'utente loggato
        if (!$is_logged_in || $current_user['id'] != $existing_box['user_id']) {
            header('Location: my-subscription.php?error=unauthorized');
            exit;
        }
        // Verifica che la box non sia già pagata
        if ($existing_box['payment_status'] === 'paid') {
            header('Location: my-subscription.php?error=already_paid');
            exit;
        }
        $existing_subscription = get_subscription($existing_box['subscription_id']);
        if ($existing_subscription) {
            $subscription_type = $existing_subscription['type'];
            // Usa il prezzo della box esistente
            $subscription_data = [
                'name' => $subscription_type === 'box_6' ? 'Abbonamento Radici' : 'Abbonamento Cru',
                'type' => $subscription_type,
                'price' => $existing_box['price'],
                'bottles' => $subscription_type === 'box_6' ? 6 : 12,
                'description' => ($subscription_type === 'box_6' ? '6' : '12') . ' bottiglie per 4 volte l\'anno'
            ];
        }
    }
} elseif ($subscription_id > 0) {
    // Se è fornito subscription_id, ottieni l'abbonamento
    $existing_subscription = get_subscription($subscription_id);
    if ($existing_subscription) {
        // Verifica che l'abbonamento appartenga all'utente loggato
        if (!$is_logged_in || $current_user['id'] != $existing_subscription['user_id']) {
            header('Location: my-subscription.php?error=unauthorized');
            exit;
        }
        $subscription_type = $existing_subscription['type'];
    }
}

if ($subscription_type === 'box_6') {
    $subscription_data = [
        'name' => 'Abbonamento Radici',
        'type' => 'box_6',
        'price' => 150.00,
        'bottles' => 6,
        'description' => '6 bottiglie per 4 volte l\'anno'
    ];
} elseif ($subscription_type === 'box_12') {
    $subscription_data = [
        'name' => 'Abbonamento Cru',
        'type' => 'box_12',
        'price' => 290.00,
        'bottles' => 12,
        'description' => '12 bottiglie per 4 volte l\'anno'
    ];
}

$checkout_error = '';
$checkout_success = '';

// Se non c'è un tipo di abbonamento selezionato e non è un rinnovo, reindirizza
if (!$subscription_data && !$existing_subscription && !$has_active_subscription) {
    header('Location: wine-club-subscriptions.php');
    exit;
}

// Titolo della pagina
$page_title = 'Checkout Abbonamento - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<section class="subscription-checkout">
    <div class="checkout-container">
        
        <?php if (!$is_wine_club_member): ?>
        <!-- Accesso negato -->
        <div class="checkout-denied">
            <div class="denied-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <circle cx="12" cy="16" r="1"></circle>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h2>Accesso riservato</h2>
            <p>Questa sezione è riservata ai membri del Wine Club.<br>Iscriviti gratuitamente per sottoscrivere un abbonamento.</p>
            <a href="wine-club.php" class="btn-primary">ENTRA NEL CLUB</a>
        </div>
        
        <?php elseif ($has_active_subscription && !$box_id && !$subscription_id): ?>
        <!-- Abbonamento attivo - solo se non si sta pagando una box esistente -->
        <div class="checkout-denied">
            <div class="denied-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 12l2 2 4-4"></path>
                    <path d="M21 12c-1 0-3-1-3-3s2-3 3-3 3 1 3 3-2 3-3 3"></path>
                    <path d="M3 12c1 0 3-1 3-3s-2-3-3-3-3 1-3 3 2 3 3 3"></path>
                    <path d="M5 6H3a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h2"></path>
                    <path d="M18.2 21.6c.2.4.6.8 1.2.8h2a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-2"></path>
                </svg>
            </div>
            <h2>Abbonamento già attivo</h2>
            <p>Hai già un abbonamento attivo.<br>Gestisci il tuo abbonamento dalla tua area riservata.</p>
            <a href="my-subscription.php" class="btn-primary">VEDI IL MIO ABBONAMENTO</a>
        </div>
        
        <?php else: ?>
        <!-- Form di checkout abbonamento -->
        <div class="checkout-content">
            <div class="checkout-header" style="margin-top: 120px;">
                <h1><?php echo $existing_box ? 'Paga la tua box' : 'Sottoscrivi il tuo abbonamento'; ?></h1>
                <p><?php echo $existing_box ? 'Completa il pagamento per la tua box' : 'Completa i dati per attivare il tuo abbonamento'; ?></p>
            </div>
            
            <?php if ($checkout_error): ?>
                <div class="alert alert-error">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                    <span><?php echo htmlspecialchars($checkout_error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($checkout_success): ?>
                <div class="alert alert-success">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 12l2 2 4-4"></path>
                        <path d="M21 12c-1 0-3-1-3-3s2-3 3-3 3 1 3 3-2 3-3 3"></path>
                        <path d="M3 12c1 0 3-1 3-3s-2-3-3-3-3 1-3 3 2 3 3 3"></path>
                    </svg>
                    <span><?php echo htmlspecialchars($checkout_success); ?></span>
                </div>
            <?php endif; ?>
            
            <div class="checkout-grid">
                
                <!-- Riepilogo abbonamento -->
                <div class="checkout-summary">
                    <div class="summary-header">
                        <h3>Il tuo abbonamento</h3>
                    </div>
                    
                    <div class="subscription-info">
                        <div class="subscription-name">
                            <h4><?php echo htmlspecialchars($subscription_data['name']); ?></h4>
                            <p><?php echo htmlspecialchars($subscription_data['description']); ?></p>
                        </div>
                        
                        <div class="subscription-details">
                        <div class="subscription-highlights">
                            <div class="highlight-item">
                                <div class="highlight-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                    </svg>
                                </div>
                                <div class="highlight-content">
                                    <span class="highlight-label">Box con <?php echo $subscription_data['bottles']; ?> bottiglie</span>
                                    <span class="highlight-detail">Ogni 4 mesi</span>
                                </div>
                            </div>
                            <div class="highlight-divider"></div>
                            <div class="highlight-item">
                                <div class="highlight-icon">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M20 8H17V4H3C1.9 4 1 4.9 1 6V17H3C3 18.66 4.34 20 6 20S9 18.66 9 17H15C15 18.66 16.34 20 18 20S21 18.66 21 17H23V12L20 8Z"></path>
                                    </svg>
                                </div>
                                <div class="highlight-content">
                                    <span class="highlight-label">Spedizione inclusa</span>
                                    <span class="highlight-detail">In tutta Italia</span>
                                </div>
                            </div>
                        </div>
                        </div>
                        
                        <div class="subscription-price">
                            <span class="price-label">Importo:</span>
                            <span class="price-value">€<?php echo number_format($subscription_data['price'], 2); ?></span>
                            <span class="price-note">ogni 4 mesi</span>
                        </div>
                    </div>
                    
                    <div class="summary-footer">
                        <div class="info-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"></path>
                            </svg>
                            <span>Nessun vincolo</span>
                        </div>
                        
                        <div class="info-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                <line x1="9" y1="9" x2="15" y2="15"></line>
                            </svg>
                            <span>Disdici quando vuoi</span>
                        </div>
                    </div>
                </div>
                
                <!-- Form dati spedizione -->
                <div class="checkout-form-section">
                    <form id="subscriptionCheckoutForm" class="subscription-form">
                        <input type="hidden" id="subscription_type" value="<?php echo htmlspecialchars($subscription_type ?? ''); ?>">
                        <input type="hidden" id="subscription_id" value="<?php echo $existing_subscription ? $existing_subscription['id'] : ''; ?>">
                        <input type="hidden" id="box_id" value="<?php echo $existing_box ? $existing_box['id'] : ''; ?>">
                        
                        <!-- Indirizzo di spedizione -->
                        <div class="form-section">
                            <h3>Indirizzo di spedizione</h3>
                            <p class="form-description">Inserisci l'indirizzo dove ricevere la box</p>
                            
                            <div class="form-group">
                                <label for="shipping_address">Indirizzo completo *</label>
                                <textarea id="shipping_address" name="shipping_address" rows="3" required 
                                          placeholder="Via, numero civico"><?php echo htmlspecialchars($current_user['address'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="shipping_city">Città *</label>
                                    <input type="text" id="shipping_city" name="shipping_city" required 
                                           placeholder="Es. Roma" value="<?php echo htmlspecialchars($current_user['city'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="shipping_postal_code">CAP *</label>
                                    <input type="text" id="shipping_postal_code" name="shipping_postal_code" required 
                                           placeholder="Es. 00100" value="<?php echo htmlspecialchars($current_user['postal_code'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="shipping_country">Paese</label>
                                <input type="text" id="shipping_country" name="shipping_country" 
                                       value="Italia" readonly>
                            </div>
                        </div>
                        
                        <!-- Note aggiuntive -->
                        <div class="form-section">
                            <h3>Note aggiuntive (opzionale)</h3>
                            <div class="form-group">
                                <label for="notes">Istruzioni per la consegna</label>
                                <textarea id="notes" name="notes" rows="3" 
                                          placeholder="Es. Orario preferenziale, piano, citofono, etc."></textarea>
                            </div>
                        </div>
                        
                        <?php if (!$existing_box): ?>
                        <div class="form-note">
                            <p><strong>Come funziona:</strong></p>
                            <p>Una volta sottoscritto l'abbonamento, riceverai un'email di conferma con le informazioni per il pagamento. La cantina preparerà e spedirà la tua prima box entro 10 giorni lavorativi.</p>
                            <p>Riceverai poi un promemoria per confermare e pagare la box successiva.</p>
                        </div>
                        <?php else: ?>
                        <div class="form-note">
                            <p><strong>Pagamento box:</strong></p>
                            <p>Completa il pagamento per la tua box. Una volta pagata, la cantina preparerà e spedirà la box entro 10 giorni lavorativi.</p>
                            <p>Riceverai una notifica quando la box sarà spedita.</p>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Pulsanti -->
                        <div class="form-actions">
                            <a href="<?php echo $existing_box ? 'my-subscription.php' : 'wine-club-subscriptions.php'; ?>" class="btn-secondary">Indietro</a>
                            <button type="button" id="proceedToPaymentBtn" class="btn-primary">
                                <span id="btnText">Paga Ora</span>
                                <span id="btnLoading" style="display: none;">Caricamento...</span>
                            </button>
                        </div>
                    </form>
                </div>
                
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const form = document.getElementById('subscriptionCheckoutForm');
                    const proceedBtn = document.getElementById('proceedToPaymentBtn');
                    const btnText = document.getElementById('btnText');
                    const btnLoading = document.getElementById('btnLoading');
                    
                    proceedBtn.addEventListener('click', async function() {
                        // Validazione form
                        const shippingAddress = document.getElementById('shipping_address').value.trim();
                        const shippingCity = document.getElementById('shipping_city').value.trim();
                        const shippingPostalCode = document.getElementById('shipping_postal_code').value.trim();
                        
                        if (!shippingAddress || !shippingCity || !shippingPostalCode) {
                            alert('Compila tutti i campi obbligatori per la spedizione.');
                            return;
                        }
                        
                        // Disabilita pulsante
                        proceedBtn.disabled = true;
                        btnText.style.display = 'none';
                        btnLoading.style.display = 'inline';
                        
                        try {
                            const subscriptionId = document.getElementById('subscription_id').value;
                            const boxId = document.getElementById('box_id').value;
                            const subscriptionType = document.getElementById('subscription_type').value;
                            
                            let requestData = {};
                            
                            // Se è un nuovo abbonamento, crea prima l'abbonamento
                            if (!subscriptionId && !boxId) {
                                // Crea abbonamento prima
                                const createSubResponse = await fetch('<?php echo BASE_URL; ?>/public/api/create-subscription.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                    },
                                    body: JSON.stringify({
                                        type: subscriptionType,
                                        shipping_address: shippingAddress,
                                        shipping_city: shippingCity,
                                        shipping_postal_code: shippingPostalCode,
                                        shipping_country: document.getElementById('shipping_country').value || 'Italia',
                                        notes: document.getElementById('notes').value.trim() || ''
                                    })
                                });
                                
                                const createSubData = await createSubResponse.json();
                                if (!createSubData.success) {
                                    throw new Error(createSubData.error || 'Errore nella creazione dell\'abbonamento');
                                }
                                
                                requestData.subscription_id = createSubData.subscription_id;
                            } else if (boxId) {
                                // Rinnovo: usa box esistente
                                requestData.box_id = parseInt(boxId);
                            } else if (subscriptionId) {
                                // Nuova box per abbonamento esistente
                                requestData.subscription_id = parseInt(subscriptionId);
                            }
                            
                            // Crea Stripe Checkout Session
                            const response = await fetch('<?php echo BASE_URL; ?>/public/api/create-subscription-checkout-session.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify(requestData)
                            });
                            
                            const data = await response.json();
                            
                            if (!data.success) {
                                throw new Error(data.error || 'Errore nella creazione della sessione di pagamento');
                            }
                            
                            // Reindirizza a Stripe
                            window.location.href = data.checkout_url;
                            
                        } catch (error) {
                            console.error('Errore:', error);
                            alert('Errore: ' + error.message);
                            
                            // Riabilita pulsante
                            proceedBtn.disabled = false;
                            btnText.style.display = 'inline';
                            btnLoading.style.display = 'none';
                        }
                    });
                });
                </script>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
.subscription-checkout {
    padding: 40px 0;
    background: white;
    min-height: 100vh;
}

.checkout-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.checkout-header {
    text-align: center;
    margin-bottom: 25px;
}

.checkout-header h1 {
    font-family: var(--font-primary);
    font-size: 2.2rem;
    font-weight: 300;
    margin-bottom: 6px;
    color: #2c2c2c;
    letter-spacing: -0.5px;
}

.checkout-header p {
    font-size: 1rem;
    color: #666;
}

.checkout-denied, .checkout-empty {
    text-align: center;
    background: white;
    padding: 60px 40px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.denied-icon {
    margin: 0 auto 30px;
    width: 80px;
    height: 80px;
    color: #A39067;
}

.denied-icon svg {
    width: 100%;
    height: 100%;
}

.checkout-denied h2 {
    font-family: var(--font-primary);
    font-size: 2rem;
    font-weight: 300;
    margin-bottom: 20px;
    color: #2c2c2c;
}

.checkout-denied p {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 30px;
    line-height: 1.6;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 25px;
    align-items: start;
}

.checkout-summary {
    background: white;
    padding: 20px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    position: sticky;
    top: 20px;
}

.summary-header {
    border-bottom: 1px solid #eee;
    padding-bottom: 12px;
    margin-bottom: 15px;
}

.summary-header h3 {
    font-family: var(--font-primary);
    font-size: 1.3rem;
    font-weight: 300;
    color: #2c2c2c;
}


.subscription-name h4 {
    font-size: 1.2rem;
    font-weight: 500;
    color: #2c2c2c;
    margin-bottom: 3px;
}

.subscription-name p {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 0;
}

.subscription-info {
    margin-bottom: 0;
}

.subscription-details {
    margin: 0;
    padding: 0;
}

.subscription-highlights {
    background: white;
    border: 1px solid rgba(163, 144, 103, 0.15);
    border-radius: 12px;
    padding: 24px;
    display: flex;
    align-items: center;
    gap: 24px;
    position: relative;
}

.highlight-item {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
    position: relative;
    z-index: 1;
}

.highlight-icon {
    width: 48px;
    height: 48px;
    background: rgba(163, 144, 103, 0.1);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.highlight-icon svg {
    color: #A39067;
    width: 24px;
    height: 24px;
}

.highlight-content {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.highlight-label {
    font-family: 'Montserrat', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    color: #2c2c2c;
    letter-spacing: 0.3px;
    display: block;
}

.highlight-detail {
    font-size: 0.9rem;
    color: #666;
    font-weight: 400;
    display: block;
}

.highlight-divider {
    width: 1px;
    height: 50px;
    background: linear-gradient(to bottom, transparent, rgba(163, 144, 103, 0.2), transparent);
    flex-shrink: 0;
    position: relative;
    z-index: 1;
}

.subscription-price {
    background: white;
    padding: 15px;
    border: 2px solid #A39067;
    border-radius: 8px;
    text-align: center;
}

.price-label {
    display: block;
    color: #666;
    font-size: 0.85rem;
    margin-bottom: 5px;
}

.price-value {
    display: block;
    font-size: 2.2rem;
    font-weight: 300;
    color: #A39067;
    margin-bottom: 3px;
}

.price-note {
    display: block;
    color: #999;
    font-size: 0.8rem;
}

.summary-footer {
    border-top: 1px solid #eee;
    padding-top: 12px;
    margin-top: 15px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 0;
    color: #666;
    font-size: 0.85rem;
}

.info-item svg {
    flex-shrink: 0;
    color: #A39067;
}

.checkout-form-section {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.form-section {
    margin-bottom: 20px;
}

.form-section h3 {
    font-family: var(--font-primary);
    font-size: 1.2rem;
    font-weight: 400;
    color: #2c2c2c;
    margin-bottom: 6px;
}

.form-description {
    color: #666;
    font-size: 0.9rem;
    margin-bottom: 12px;
}

.form-group {
    margin-bottom: 12px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #2c2c2c;
    font-size: 0.9rem;
}

.form-group input[type="text"],
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    font-family: inherit;
    background: white;
}

.form-group input[type="text"]:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #A39067;
    box-shadow: 0 0 0 2px rgba(163, 144, 103, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 60px;
}

.form-row {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 15px;
}

.form-note {
    background: white;
    border-left: 3px solid #A39067;
    padding: 12px 15px;
    border-radius: 6px;
    margin: 20px 0;
}

.form-note p {
    margin: 0 0 6px 0;
    font-size: 0.85rem;
    line-height: 1.5;
    color: #666;
}

.form-note p:last-child {
    margin-bottom: 0;
}

.form-note strong {
    color: #2c2c2c;
}

.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 25px;
}

.btn-primary,
.btn-secondary {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-block;
    transition: all 0.3s ease;
    cursor: pointer;
}

.btn-primary {
    background: #A39067;
    color: white;
    flex: 1;
}

.btn-primary:hover {
    background: #8b7554;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.3);
}

.btn-secondary {
    background: white;
    color: #2c2c2c;
    border: 1px solid #ddd;
    flex: 1;
}

.btn-secondary:hover {
    border-color: #A39067;
    color: #A39067;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 0.95rem;
}

.alert-error {
    background: #fee;
    color: #c33;
    border: 1px solid #fcc;
}

.alert-success {
    background: #efe;
    color: #3c3;
    border: 1px solid #cfc;
}

.alert svg {
    flex-shrink: 0;
}

/* Responsive */
@media (max-width: 968px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
    
    .checkout-summary {
        position: static;
    }
    
    .subscription-highlights {
        flex-direction: column;
        gap: 20px;
        padding: 20px;
    }
    
    .highlight-divider {
        width: 100%;
        height: 1px;
        background: linear-gradient(to right, transparent, rgba(163, 144, 103, 0.2), transparent);
    }
}

@media (max-width: 768px) {
    .subscription-checkout {
        padding: 40px 0;
    }
    
    .checkout-header h1 {
        font-size: 2rem;
    }
    
    .checkout-form-section {
        padding: 25px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .price-value {
        font-size: 2rem;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

