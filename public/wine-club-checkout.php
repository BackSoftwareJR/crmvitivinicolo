<?php
/**
 * Wine Club Checkout
 * 
 * Pagina di checkout per il Wine Club Shop
 * Processo di acquisto riservato ai membri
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

// Carica il modello
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni il carrello
$cart = [];
$total_amount = 0;
$total_items = 0;
$shipping_cost = 0;
$shipping_country = 'IT'; // Default Italia
$estimated_days_min = 3;
$estimated_days_max = 7;

if ($is_wine_club_member) {
    $cart = WineClubShopModel::getCart($current_user['id']);
    
    // Calcola totali
    foreach ($cart as $item) {
        $total_amount += $item['member_price'] * $item['quantity'];
        $total_items += $item['quantity'];
    }
    
    // Recupera paese dall'utente o usa default
    if (!empty($current_user['country'])) {
        $shipping_country = strtoupper(substr($current_user['country'], 0, 2));
    }
    
    // Calcola spedizione iniziale (verrà aggiornata via JavaScript)
    try {
        $sql = "SELECT * FROM wine_club_shipping_rates WHERE country_code = ? AND is_active = 1 LIMIT 1";
        $stmt = db_prepared_query($sql, 's', [$shipping_country]);
        if ($stmt) {
            $result = $stmt->get_result();
            $rate = $result->fetch_assoc();
            $stmt->close();
            
            if ($rate) {
                $base_price = (float)$rate['base_price'];
                $price_per_item = (float)$rate['price_per_item'];
                $free_shipping_threshold = $rate['free_shipping_threshold'] ? (float)$rate['free_shipping_threshold'] : null;
                
                $additional_items = max(0, $total_items - 1);
                $shipping_cost = $base_price + ($price_per_item * $additional_items);
                
                if ($free_shipping_threshold !== null && $total_amount >= $free_shipping_threshold) {
                    $shipping_cost = 0;
                }
                
                $estimated_days_min = (int)$rate['estimated_days_min'];
                $estimated_days_max = (int)$rate['estimated_days_max'];
            }
        }
    } catch (Exception $e) {
        // Usa valori di default in caso di errore
        $shipping_cost = 15.00;
    }
}

$final_amount = $total_amount + $shipping_cost;

// Gestisce il form di checkout
$checkout_error = '';
$checkout_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'checkout') {
    if (empty($cart)) {
        $checkout_error = 'Il carrello è vuoto.';
    } else {
        // Valida i dati del form
        $shipping_address = trim($_POST['shipping_address'] ?? '');
        $billing_address = trim($_POST['billing_address'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($shipping_address)) {
            $checkout_error = 'L\'indirizzo di spedizione è obbligatorio.';
        } elseif (empty($billing_address)) {
            $checkout_error = 'L\'indirizzo di fatturazione è obbligatorio.';
        } else {
                // Crea l'ordine con pagamento Stripe (sempre)
            // Recupera il costo di spedizione dal form (calcolato dinamicamente via JavaScript)
            $shipping_country_selected = isset($_POST['shipping_country']) ? strtoupper(trim($_POST['shipping_country'])) : $shipping_country;
            $shipping_cost_final = isset($_POST['shipping_cost']) ? (float)$_POST['shipping_cost'] : $shipping_cost;
            
            // Se non presente nel form, ricalcola in base al paese selezionato
            if (!isset($_POST['shipping_cost'])) {
                try {
                    $sql = "SELECT * FROM wine_club_shipping_rates WHERE country_code = ? AND is_active = 1 LIMIT 1";
                    $stmt = db_prepared_query($sql, 's', [$shipping_country_selected]);
                    if ($stmt) {
                        $result = $stmt->get_result();
                        $rate = $result->fetch_assoc();
                        $stmt->close();
                        
                        if ($rate) {
                            $base_price = (float)$rate['base_price'];
                            $price_per_item = (float)$rate['price_per_item'];
                            $free_shipping_threshold = $rate['free_shipping_threshold'] ? (float)$rate['free_shipping_threshold'] : null;
                            
                            $additional_items = max(0, $total_items - 1);
                            $shipping_cost_final = $base_price + ($price_per_item * $additional_items);
                            
                            if ($free_shipping_threshold !== null && $total_amount >= $free_shipping_threshold) {
                                $shipping_cost_final = 0;
                            }
                        }
                    }
                } catch (Exception $e) {
                    // Usa il costo di default
                }
            }
            
            $order_data = [
                'shipping_address' => $shipping_address,
                'billing_address' => $billing_address,
                'payment_method' => 'stripe',
                'shipping_cost' => $shipping_cost_final,
                'notes' => $notes
            ];
                
                log_info('Wine Club Checkout - Creazione ordine', [
                    'user_id' => $current_user['id'],
                    'cart_items_count' => count($cart),
                    'final_amount' => $final_amount
                ]);
            
            $order_id = WineClubShopModel::createOrder($current_user['id'], $order_data, $cart);
                
                log_info('Wine Club Checkout - Risultato creazione ordine', [
                    'order_id' => $order_id,
                    'user_id' => $current_user['id']
                ]);
            
            if ($order_id) {
                    // Recupera il numero ordine
                    $order = WineClubShopModel::getOrderById($order_id);
                    if ($order && !empty($order['order_number'])) {
                        log_info('Wine Club Checkout - Ordine creato con successo', [
                            'order_id' => $order_id,
                            'order_number' => $order['order_number']
                        ]);
                        // Crea sessione Stripe via JavaScript (AJAX)
                        $checkout_success = 'redirect_stripe';
                        $_SESSION['pending_stripe_order'] = $order['order_number'];
                    } else {
                        log_error('Wine Club Checkout - Errore nel recupero dell\'ordine', [
                            'order_id' => $order_id,
                            'order' => $order
                        ]);
                        $checkout_error = 'Errore nel recupero dell\'ordine. Riprova più tardi.';
                    }
            } else {
                    log_error('Wine Club Checkout - Errore nella creazione dell\'ordine', [
                        'user_id' => $current_user['id'],
                        'order_data' => $order_data
                    ]);
                $checkout_error = 'Errore nella creazione dell\'ordine. Riprova più tardi.';
                }
            }
        }
    }
}

// Titolo della pagina
$page_title = 'Checkout - Wine Club Shop - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS Checkout -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-checkout.css?v=<?php echo time(); ?>">

<!-- Wine Club Checkout -->
<section class="wine-checkout">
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
            <p>Questa sezione è riservata ai membri del Wine Club.<br>Iscriviti gratuitamente per accedere al nostro shop esclusivo.</p>
            <a href="wine-club.php" class="btn-primary">ENTRA NEL CLUB</a>
        </div>
        
        <?php elseif (empty($cart)): ?>
        <!-- Carrello vuoto -->
        <div class="checkout-empty">
            <div class="empty-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="m1 1 4 4 13 0 4-4"></path>
                </svg>
            </div>
            <h2>Il tuo carrello è vuoto</h2>
            <p>Non ci sono vini nel tuo carrello.<br>Esplora la nostra selezione esclusiva.</p>
            <a href="wine-club-shop.php" class="btn-primary">VAI ALLO SHOP</a>
        </div>
        
        <?php else: ?>
        <!-- Checkout form -->
        <div class="checkout-content">
            <div class="checkout-header" style="margin-top: 120px;">
                <h1>Checkout</h1>
                <p>Completa il tuo ordine riservato</p>
            </div>
            
            <div class="checkout-grid">
                
                <!-- Form di checkout -->
                <div class="checkout-form-section">
                    <form method="POST" class="checkout-form" id="checkoutForm">
                        <input type="hidden" name="action" value="checkout">
                        
                        <!-- Indirizzo di spedizione -->
                        <div class="form-section">
                            <h3>Indirizzo di spedizione</h3>
                            <div class="form-group">
                                <label for="shipping_country">Paese di spedizione *</label>
                                <select id="shipping_country" name="shipping_country" class="form-select" required>
                                    <option value="">Seleziona paese...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="shipping_address">Indirizzo completo *</label>
                                <?php
                                // Precompila l'indirizzo con i dati dell'utente
                                $prefilled_address = '';
                                if (!empty($current_user['address'])) {
                                    $prefilled_address = $current_user['address'];
                                    if (!empty($current_user['city'])) {
                                        $prefilled_address .= ', ' . $current_user['city'];
                                    }
                                    if (!empty($current_user['postal_code'])) {
                                        $prefilled_address .= ', ' . $current_user['postal_code'];
                                    }
                                    if (!empty($current_user['country'])) {
                                        $prefilled_address .= ', ' . $current_user['country'];
                                    }
                                }
                                ?>
                                <textarea id="shipping_address" name="shipping_address" rows="4" required 
                                          placeholder="Via, numero civico, città, CAP, provincia"><?php echo htmlspecialchars($prefilled_address); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Indirizzo di fatturazione -->
                        <div class="form-section">
                            <h3>Indirizzo di fatturazione</h3>
                            <div class="form-group">
                                <label for="billing_address">Indirizzo completo *</label>
                                <textarea id="billing_address" name="billing_address" rows="4" required 
                                          placeholder="Via, numero civico, città, CAP, provincia"><?php echo htmlspecialchars($prefilled_address); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Note aggiuntive -->
                        <div class="form-section">
                            <h3>Note aggiuntive</h3>
                            <div class="form-group">
                                <label for="notes">Note per l'ordine (opzionale)</label>
                                <textarea id="notes" name="notes" rows="3" 
                                          placeholder="Istruzioni speciali per la consegna, regalo, etc."></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Riepilogo ordine -->
                <div class="checkout-summary">
                    <div class="summary-header">
                        <h3>Riepilogo ordine</h3>
                    </div>
                    
                    <div class="summary-items">
                        <?php foreach ($cart as $item): ?>
                        <div class="summary-item">
                            <div class="item-info">
                                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                <?php if (!empty($item['vintage_year'])): ?>
                                <p>Annata <?php echo $item['vintage_year']; ?></p>
                                <?php endif; ?>
                                <?php if (!empty($item['format'])): ?>
                                <p><?php echo htmlspecialchars($item['format']); ?></p>
                                <?php endif; ?>
                                <span class="item-quantity">Qty: <?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="item-price">
                                €<?php echo number_format($item['member_price'] * $item['quantity'], 2); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="total-row">
                            <span>Subtotale:</span>
                            <span>€<?php echo number_format($total_amount, 2); ?></span>
                        </div>
                        
                        <div class="total-row">
                            <span>Spedizione:</span>
                            <span id="shippingCostDisplay">
                                <?php if ($shipping_cost == 0): ?>
                                    <span class="free-shipping">Gratuita</span>
                                <?php else: ?>
                                    €<?php echo number_format($shipping_cost, 2); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        
                        <div id="shippingNotice" class="shipping-notice" style="display: none;">
                            <p id="shippingNoticeText"></p>
                        </div>
                        
                        <div id="shippingInfo" class="shipping-info" style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-muted);">
                            <span id="shippingDays">Spedizione in <?php echo $estimated_days_min; ?>-<?php echo $estimated_days_max; ?> giorni lavorativi</span>
                        </div>
                        
                        <div class="total-row final-total">
                            <span>Totale:</span>
                            <span id="finalTotal">€<?php echo number_format($final_amount, 2); ?></span>
                            <input type="hidden" id="shippingCostInput" name="shipping_cost" value="<?php echo $shipping_cost; ?>">
                        </div>
                    </div>
                    
                    <!-- CTA Paga ora -->
                    <div class="summary-actions">
                        <button type="button" class="btn-pay-now" id="payNowBtn">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                                <line x1="1" y1="10" x2="23" y2="10"></line>
                            </svg>
                            Paga ora
                        </button>
                        <a href="wine-club-cart.php" class="btn-back-to-shop">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 12H5M12 19l-7-7 7-7"/>
                            </svg>
                            Torna al carrello
                        </a>
                    </div>
                    
                    <div class="summary-info">
                        <div class="info-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 6v6l4 2"></path>
                            </svg>
                            <span id="shippingInfoText">Spedizione in <?php echo $estimated_days_min; ?>-<?php echo $estimated_days_max; ?> giorni lavorativi</span>
                        </div>
                        
                        <div class="info-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <circle cx="12" cy="16" r="1"></circle>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span>Pagamento sicuro con Stripe</span>
                        </div>
                        
                        <div class="info-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 12l2 2 4-4"></path>
                                <path d="M21 12c-1 0-3-1-3-3s2-3 3-3 3 1 3 3-2 3-3 3"></path>
                                <path d="M3 12c1 0 3-1 3-3s-2-3-3-3-3 1-3 3 2 3 3 3"></path>
                            </svg>
                            <span>Garanzia di autenticità</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($checkout_error)): ?>
<!-- Messaggio di errore -->
<div class="checkout-message error">
    <div class="message-content">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="15" y1="9" x2="9" y2="15"></line>
            <line x1="9" y1="9" x2="15" y2="15"></line>
        </svg>
        <span><?php echo htmlspecialchars($checkout_error); ?></span>
    </div>
</div>
<?php endif; ?>

<script>
// Validazione form e gestione Stripe
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('checkoutForm');
    const payNowBtn = document.getElementById('payNowBtn');
    const shippingAddress = document.getElementById('shipping_address');
    const billingAddress = document.getElementById('billing_address');
    const shippingCountry = document.getElementById('shipping_country');
    const shippingCostDisplay = document.getElementById('shippingCostDisplay');
    const shippingNotice = document.getElementById('shippingNotice');
    const shippingNoticeText = document.getElementById('shippingNoticeText');
    const shippingInfo = document.getElementById('shippingInfo');
    const shippingInfoText = document.getElementById('shippingInfoText');
    const shippingDays = document.getElementById('shippingDays');
    const finalTotal = document.getElementById('finalTotal');
    
    // Dati iniziali
    const initialSubtotal = <?php echo $total_amount; ?>;
    const initialTotalItems = <?php echo $total_items; ?>;
    const initialShippingCountry = '<?php echo $shipping_country; ?>';
    
    // Carica le tariffe di spedizione disponibili
    let shippingRates = [];
    let currentShippingCost = <?php echo $shipping_cost; ?>;
    let currentFreeShippingThreshold = null;
    
    async function loadShippingRates() {
        try {
            const response = await fetch('<?php echo BASE_URL; ?>/public/api/get-shipping-rates.php');
            const data = await response.json();
            
            if (data.success && data.data) {
                shippingRates = data.data;
                
                // Popola il select dei paesi
                shippingCountry.innerHTML = '<option value="">Seleziona paese...</option>';
                
                // Recupera paese salvato dal localStorage o usa quello iniziale
                const savedCountry = localStorage.getItem('wineClubShippingCountry') || initialShippingCountry;
                let selectedCountry = savedCountry;
                
                shippingRates.forEach(rate => {
                    const option = document.createElement('option');
                    option.value = rate.country_code;
                    option.textContent = rate.country_name;
                    if (rate.country_code === selectedCountry) {
                        option.selected = true;
                    }
                    shippingCountry.appendChild(option);
                });
                
                // Calcola spedizione iniziale
                if (selectedCountry) {
                    calculateShipping(selectedCountry);
                }
            }
        } catch (error) {
            console.error('Errore nel caricamento delle tariffe:', error);
        }
    }
    
    // Calcola il costo di spedizione
    async function calculateShipping(countryCode) {
        if (!countryCode) return;
        
        try {
            const response = await fetch('<?php echo BASE_URL; ?>/public/api/calculate-shipping.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    country_code: countryCode,
                    subtotal: initialSubtotal,
                    total_items: initialTotalItems
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.data) {
                currentShippingCost = data.data.shipping_cost;
                currentFreeShippingThreshold = data.data.free_shipping_threshold;
                
                // Aggiorna display costo spedizione
                if (data.data.is_free_shipping) {
                    shippingCostDisplay.innerHTML = '<span class="free-shipping">Gratuita</span>';
                } else {
                    shippingCostDisplay.textContent = '€' + currentShippingCost.toFixed(2);
                }
                
                // Aggiorna info tempistiche
                shippingDays.textContent = `Spedizione in ${data.data.estimated_days_min}-${data.data.estimated_days_max} giorni lavorativi`;
                shippingInfoText.textContent = `Spedizione in ${data.data.estimated_days_min}-${data.data.estimated_days_max} giorni lavorativi`;
                
                // Aggiorna notifica spedizione gratuita
                if (currentFreeShippingThreshold && initialSubtotal < currentFreeShippingThreshold) {
                    const remaining = currentFreeShippingThreshold - initialSubtotal;
                    shippingNoticeText.textContent = `Aggiungi €${remaining.toFixed(2)} per la spedizione gratuita`;
                    shippingNotice.style.display = 'block';
                } else {
                    shippingNotice.style.display = 'none';
                }
                
                // Aggiorna totale
                const finalAmount = initialSubtotal + currentShippingCost;
                finalTotal.textContent = '€' + finalAmount.toFixed(2);
                
                // Aggiorna input hidden per il form
                const shippingCostInput = document.getElementById('shippingCostInput');
                if (shippingCostInput) {
                    shippingCostInput.value = currentShippingCost;
                }
            }
        } catch (error) {
            console.error('Errore nel calcolo della spedizione:', error);
        }
    }
    
    // Event listener per cambio paese
    shippingCountry.addEventListener('change', function() {
        calculateShipping(this.value);
    });
    
    // Carica le tariffe all'avvio
    loadShippingRates();
    
    // Copia indirizzo di spedizione in fatturazione se vuoto
    shippingAddress.addEventListener('blur', function() {
        if (billingAddress.value === '') {
            billingAddress.value = this.value;
        }
    });
    
    // Gestione pagamento Stripe
    <?php if ($checkout_success === 'redirect_stripe' && !empty($_SESSION['pending_stripe_order'])): ?>
    (async function() {
        const orderNumber = '<?php echo htmlspecialchars($_SESSION['pending_stripe_order']); ?>';
        <?php unset($_SESSION['pending_stripe_order']); ?> // Rimuovi dalla sessione
        
        try {
            const response = await fetch('<?php echo BASE_URL; ?>/public/api/create-wine-club-checkout-session.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ order_number: orderNumber })
            });
            
            const data = await response.json();
            
            if (data.success && data.checkout_url) {
                // Redirect a Stripe Checkout
                window.location.href = data.checkout_url;
            } else {
                console.error('Errore creazione sessione Stripe:', data.error);
                alert('Errore nella creazione della sessione di pagamento. Riprova più tardi.');
                window.location.href = 'wine-club-checkout.php';
            }
        } catch (error) {
            console.error('Errore:', error);
            alert('Errore di connessione. Riprova più tardi.');
            window.location.href = 'wine-club-checkout.php';
        }
    })();
    <?php endif; ?>
    
    // Gestione pulsante "Paga ora"
    if (payNowBtn) {
        payNowBtn.addEventListener('click', function(e) {
            e.preventDefault();
    
    // Validazione form
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('error');
                isValid = false;
            } else {
                field.classList.remove('error');
            }
        });
        
        if (!isValid) {
            alert('Compila tutti i campi obbligatori.');
                return;
            }
            
            // Disabilita pulsante durante il caricamento
            payNowBtn.disabled = true;
            payNowBtn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg> Elaborazione...';
            
            // Invia form
            form.submit();
        });
    }
    
    // Rimuovi classe error quando l'utente inizia a digitare
    const inputs = form.querySelectorAll('input, textarea');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('error');
        });
    });
});
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>