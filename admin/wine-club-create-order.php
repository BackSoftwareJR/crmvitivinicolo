<?php
/**
 * Wine Club Create Order - Crea Ordine Manuale
 * Pagina per creare ordini manuali dalla cantina
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$user_id = $_SESSION['cantina_user_id'];
$user_name = $_SESSION['cantina_user_name'];
$user_role = $_SESSION['cantina_user_role'];

$message = '';
$error = '';

// Gestione creazione ordine
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_order') {
    try {
        // Gestione email utente
        $user_id_order = null;
        $user_email = trim($_POST['user_email'] ?? '');
        
        if (!empty($user_email)) {
            // Verifica se l'utente esiste
            $email_escaped = db_escape($user_email);
            $user = db_fetch_assoc("SELECT id FROM users WHERE email = '$email_escaped' LIMIT 1");
            if ($user) {
                $user_id_order = (int)$user['id'];
            }
        }
        
        // Costruisce note: note cantina + note ordine
        $notes_parts = [];
        if (!empty($_POST['admin_notes'])) {
            $notes_parts[] = '[Note Cantina] ' . trim($_POST['admin_notes']);
        }
        if (!empty($_POST['notes'])) {
            $notes_parts[] = '[Note Ordine] ' . trim($_POST['notes']);
        }
        $notes = implode("\n\n", $notes_parts);
        
        $order_type = $_POST['order_type'] ?? 'online';
        $payment_status = $_POST['payment_status'] ?? 'pending';
        
        $order_data = [
            'order_type' => $order_type,
            'payment_method' => 'manual',
            'payment_status' => $payment_status,
            'shipping_address' => $_POST['shipping_address'] ?? '',
            'billing_address' => $_POST['billing_address'] ?? '',
            'shipping_cost' => (float)($_POST['shipping_cost'] ?? 0),
            'discount_amount' => (float)($_POST['discount_amount'] ?? 0),
            'notes' => $notes
        ];
        
        // Se è già pagato, imposta la data di pagamento
        if ($payment_status === 'paid') {
            $order_data['payment_date'] = date('Y-m-d H:i:s');
        }
        
        // Recupera items
        $order_items = [];
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $item) {
                if (empty($item['wine_id']) || (int)$item['quantity'] <= 0) {
                    continue;
                }
                
                $order_items[] = [
                    'wine_id' => (int)$item['wine_id'],
                    'quantity' => (int)$item['quantity'],
                    'price' => (float)($item['price'] ?? 0),
                    'member_price' => (float)($item['price'] ?? 0)
                ];
            }
        }
        
        if (empty($order_items)) {
            throw new Exception('Aggiungi almeno un prodotto all\'ordine');
        }
        
        $order_id = WineClubShopModel::createManualOrder($user_id_order, $order_data, $order_items, $user_id);
        
        if ($order_id) {
            log_info('Wine Club Create Order - Ordine creato', [
                'order_id' => $order_id,
                'order_type' => $order_data['order_type'],
                'created_by' => $user_id
            ]);
            
            header('Location: wine-club-order-details.php?id=' . $order_id . '&created=1');
            exit;
        } else {
            throw new Exception('Errore nella creazione dell\'ordine');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
        log_error('Wine Club Create Order - Errore creazione ordine', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
}

$page_title = 'Crea Ordine Manuale - Wine Club - ' . APP_NAME;
?>
<?php include 'views/layouts/cantina-header.php'; ?>

<link rel="stylesheet" href="assets/css/cantina-style.css">
<style>
.create-order-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.form-section {
    background: var(--bg-white);
    border-radius: var(--radius-lg);
    padding: 2rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border-light);
}

.form-section.full-width {
    grid-column: 1 / -1;
}

.form-section h2 {
    font-family: var(--font-heading);
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-light);
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
    font-size: 0.9rem;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--border-light);
    border-radius: var(--radius-sm);
    font-size: 0.9rem;
    font-family: inherit;
    transition: var(--transition);
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: var(--primary-gold);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.items-section {
    margin-top: 1.5rem;
}

.item-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr auto;
    gap: 1rem;
    align-items: end;
    padding: 1rem;
    background: var(--bg-lighter);
    border-radius: var(--radius-sm);
    margin-bottom: 1rem;
}

.item-select {
    min-width: 0;
}

.item-quantity,
.item-price {
    max-width: 100px;
}

.btn-remove-item {
    background: var(--error-color);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: var(--radius-sm);
    cursor: pointer;
    font-size: 0.875rem;
}

.btn-remove-item:hover {
    background: #dc2626;
}

.btn-add-item {
    background: var(--bg-light);
    color: var(--text-dark);
    border: 1px solid var(--border-light);
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-md);
    cursor: pointer;
    font-size: 0.9rem;
    font-weight: 600;
    width: 100%;
    margin-top: 1rem;
}

.btn-add-item:hover {
    background: var(--border-light);
}

.order-summary {
    background: var(--bg-lighter);
    padding: 1.5rem;
    border-radius: var(--radius-md);
    margin-top: 1.5rem;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-light);
}

.summary-row:last-child {
    border-bottom: none;
    border-top: 2px solid var(--border-light);
    padding-top: 1rem;
    font-size: 1.25rem;
    font-weight: 700;
}


@media (max-width: 1024px) {
    .create-order-form {
        grid-template-columns: 1fr;
    }
    
    .item-row {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="cantina-header">
        <div class="header-content">
            <div class="welcome-section">
                <h1>Crea Ordine Manuale</h1>
                <p class="subtitle">Crea un nuovo ordine per un cliente Wine Club o per tracciare una vendita</p>
            </div>
            <div class="section-actions">
                <a href="wine-club-orders-management.php" class="btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Torna agli ordini
                </a>
            </div>
        </div>
    </div>
    
    <?php if ($error): ?>
    <div class="content-section" style="background: #fee2e2; border-color: var(--error-color); margin-bottom: 2rem;">
        <div style="padding: 1.5rem; color: #991b1b;">
            <strong>Errore:</strong> <?php echo htmlspecialchars($error); ?>
        </div>
    </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="createOrderForm">
        <input type="hidden" name="action" value="create_order">
        
        <div class="create-order-form">
            <!-- Sezione Cliente e Tipo -->
            <div class="form-section">
                <h2>Cliente e Tipo Ordine</h2>
                
                <div class="form-group">
                    <label for="user_email">Email Cliente (opzionale)</label>
                    <input type="email" id="user_email" name="user_email" placeholder="email@esempio.com" autocomplete="off" onblur="checkUserEmail()">
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Se l'utente esiste già, i dati di fatturazione e spedizione verranno precompilati automaticamente. Se non inserisci nessuna email, l'ordine non sarà collegato a nessun utente.
                    </small>
                    <div id="user_found_info" style="margin-top: 0.75rem; padding: 0.75rem; background: var(--bg-lighter); border-radius: var(--radius-sm); display: none;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong id="user_found_name"></strong><br>
                                <small style="color: var(--text-muted);" id="user_found_email"></small>
                            </div>
                            <span style="font-size: 0.875rem; color: var(--success-color); font-weight: 600;">
                                <i class="fas fa-check-circle"></i> Utente trovato
                            </span>
                        </div>
                    </div>
                    <div id="user_not_found_info" style="margin-top: 0.75rem; padding: 0.75rem; background: #fef3c7; border-radius: var(--radius-sm); display: none;">
                        <span style="font-size: 0.875rem; color: #92400e;">
                            <i class="fas fa-info-circle"></i> Utente non trovato. L'ordine non sarà collegato a nessun utente.
                        </span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="order_type">Tipo Ordine *</label>
                    <select id="order_type" name="order_type" required onchange="handleOrderTypeChange()">
                        <option value="online">Online</option>
                        <option value="gift">Regalo a Wine Club Member</option>
                        <option value="in_store">Acquistato in cantina</option>
                    </select>
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        <strong>Regalo:</strong> L'utente vedrà l'ordine come regalo dalla cantina. <strong>Non avrà un prezzo associato.</strong><br>
                        <strong>In cantina:</strong> L'utente vedrà l'ordine come acquisto in cantina
                    </small>
                    <div id="gift_warning" style="margin-top: 0.75rem; padding: 0.75rem; background: #fef3c7; border-radius: var(--radius-sm); display: none;">
                        <span style="font-size: 0.875rem; color: #92400e;">
                            <i class="fas fa-info-circle"></i> <strong>Regalo:</strong> Questo ordine apparirà come regalo dalla cantina e non avrà un prezzo associato lato utente.
                        </span>
                    </div>
                </div>
                
                <div class="form-group" id="payment_status_group">
                    <label for="payment_status">Stato Pagamento *</label>
                    <select id="payment_status" name="payment_status" required>
                        <option value="pending">Ancora da pagare</option>
                        <option value="paid">Già pagato</option>
                    </select>
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        <strong>Ancora da pagare:</strong> L'utente vedrà "Da pagare" e dovrà scrivere a info@josettasaffirio.com per completare l'ordine<br>
                        <strong>Già pagato:</strong> L'utente vedrà "Già pagato"
                    </small>
                </div>
            </div>
            
            <!-- Sezione Spedizione -->
            <div class="form-section">
                <h2>Spedizione</h2>
                
                <div class="form-group">
                    <label for="shipping_address">Indirizzo di Spedizione</label>
                    <textarea id="shipping_address" name="shipping_address" rows="4" placeholder="Via, numero civico, CAP, città, paese..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="billing_address">Indirizzo di Fatturazione (opzionale)</label>
                    <textarea id="billing_address" name="billing_address" rows="4" placeholder="Via, numero civico, CAP, città, paese..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="shipping_cost">Costo Spedizione (€)</label>
                    <input type="number" id="shipping_cost" name="shipping_cost" step="0.01" min="0" value="0" onchange="updateTotals()">
                </div>
            </div>
            
            <!-- Sezione Prodotti -->
            <div class="form-section full-width">
                <h2>Prodotti</h2>
                
                <div id="items_container">
                    <!-- Items verranno aggiunti qui via JavaScript -->
                </div>
                
                <button type="button" class="btn-add-item" onclick="addItem()">
                    <i class="fas fa-plus"></i>
                    Aggiungi Prodotto
                </button>
            </div>
            
            <!-- Sezione Totali e Note -->
            <div class="form-section">
                <h2>Riepilogo</h2>
                
                <div class="order-summary">
                    <div class="summary-row">
                        <span>Subtotale</span>
                        <span id="subtotal">€0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Spedizione</span>
                        <span id="shipping_display">€0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Sconto</span>
                        <span id="discount_display">€0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Totale</span>
                        <span id="total">€0.00</span>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label for="discount_amount">Sconto (€)</label>
                    <input type="number" id="discount_amount" name="discount_amount" step="0.01" min="0" value="0" onchange="updateTotals()">
                </div>
            </div>
            
            <!-- Sezione Note -->
            <div class="form-section">
                <h2>Note</h2>
                
                <div class="form-group">
                    <label for="admin_notes">Note Cantina *</label>
                    <textarea id="admin_notes" name="admin_notes" rows="4" placeholder="Note interne della cantina per questo ordine..." required></textarea>
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Note riservate alla cantina, non visibili al cliente.
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="notes">Note Ordine (opzionale)</label>
                    <textarea id="notes" name="notes" rows="4" placeholder="Note aggiuntive per questo ordine..."></textarea>
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Note aggiuntive che possono essere visibili al cliente.
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Azioni -->
        <div style="display: flex; justify-content: flex-end; gap: 1rem; margin-top: 2rem;">
            <a href="wine-club-orders-management.php" class="btn-secondary">Annulla</a>
            <button type="submit" class="btn-primary">
                <i class="fas fa-check"></i>
                Crea Ordine
            </button>
        </div>
    </form>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';
let itemCounter = 0;
let currentUserData = null;

// Verifica email utente
let emailCheckTimeout;
function checkUserEmail() {
    clearTimeout(emailCheckTimeout);
    const email = document.getElementById('user_email').value.trim();
    
    // Nascondi tutti i messaggi
    document.getElementById('user_found_info').style.display = 'none';
    document.getElementById('user_not_found_info').style.display = 'none';
    
    if (!email) {
        // Se l'email è vuota, pulisci i campi
        clearUserData();
        return;
    }
    
    // Valida formato email
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        document.getElementById('user_not_found_info').style.display = 'block';
        document.getElementById('user_not_found_info').innerHTML = '<span style="font-size: 0.875rem; color: #92400e;"><i class="fas fa-exclamation-circle"></i> Formato email non valido.</span>';
        clearUserData();
        return;
    }
    
    emailCheckTimeout = setTimeout(() => {
        fetch(API_BASE + 'get_user_by_email.php?email=' + encodeURIComponent(email))
            .then(response => response.json())
            .then(data => {
                if (data.success && data.user) {
                    // Utente trovato
                    currentUserData = data.user;
                    document.getElementById('user_found_name').textContent = (data.user.first_name || '') + ' ' + (data.user.last_name || '');
                    document.getElementById('user_found_email').textContent = data.user.email;
                    document.getElementById('user_found_info').style.display = 'block';
                    document.getElementById('user_not_found_info').style.display = 'none';
                    
                    // Precompila indirizzi
                    if (data.user.shipping_address) {
                        document.getElementById('shipping_address').value = data.user.shipping_address;
                    } else if (data.user.address) {
                        // Costruisce indirizzo completo
                        let address = data.user.address;
                        if (data.user.city) address += '\n' + data.user.city;
                        if (data.user.postal_code) address += ' ' + data.user.postal_code;
                        if (data.user.country) address += '\n' + data.user.country;
                        document.getElementById('shipping_address').value = address;
                    }
                    
                    if (data.user.address) {
                        // Costruisce indirizzo fatturazione
                        let billingAddress = data.user.address;
                        if (data.user.city) billingAddress += '\n' + data.user.city;
                        if (data.user.postal_code) billingAddress += ' ' + data.user.postal_code;
                        if (data.user.country) billingAddress += '\n' + data.user.country;
                        document.getElementById('billing_address').value = billingAddress;
                    }
                } else {
                    // Utente non trovato
                    currentUserData = null;
                    document.getElementById('user_found_info').style.display = 'none';
                    document.getElementById('user_not_found_info').style.display = 'block';
                    clearUserData();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                currentUserData = null;
                document.getElementById('user_found_info').style.display = 'none';
                document.getElementById('user_not_found_info').style.display = 'block';
                clearUserData();
            });
    }, 500);
}

function clearUserData() {
    currentUserData = null;
    // Non pulire i campi indirizzo se sono stati modificati manualmente
    // L'utente può averli modificati dopo il precompilamento
}

// Aggiungi item
function addItem() {
    itemCounter++;
    const container = document.getElementById('items_container');
    
    const itemRow = document.createElement('div');
    itemRow.className = 'item-row';
    itemRow.id = 'item_' + itemCounter;
    itemRow.innerHTML = `
        <div class="form-group" style="margin: 0;">
            <select class="item-select" name="items[${itemCounter}][wine_id]" required onchange="loadProductPrice(this, ${itemCounter})">
                <option value="">Seleziona prodotto...</option>
            </select>
        </div>
        <div class="form-group" style="margin: 0;">
            <input type="number" class="item-quantity" name="items[${itemCounter}][quantity]" min="1" value="1" required onchange="updateItemTotal(${itemCounter})">
        </div>
        <div class="form-group" style="margin: 0;">
            <input type="number" class="item-price" name="items[${itemCounter}][price]" step="0.01" min="0" value="0" required onchange="updateItemTotal(${itemCounter})" placeholder="Prezzo">
        </div>
        <div style="display: flex; align-items: center; font-weight: 600;">
            <span class="item-total">€0.00</span>
        </div>
        <button type="button" class="btn-remove-item" onclick="removeItem(${itemCounter})">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(itemRow);
    
    // Carica prodotti
    loadProducts(itemCounter);
}

function removeItem(id) {
    const item = document.getElementById('item_' + id);
    if (item) {
        item.remove();
        updateTotals();
    }
}

// Carica prodotti
function loadProducts(itemId) {
    fetch(API_BASE + 'search-wine-club-shop-products.php?search=')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.products) {
                const select = document.querySelector(`#item_${itemId} .item-select`);
                data.products.forEach(product => {
                    const option = document.createElement('option');
                    option.value = product.id;
                    option.textContent = `${product.name}${product.vintage_year ? ' - ' + product.vintage_year : ''}${product.format ? ' - ' + product.format : ''} (€${parseFloat(product.member_price).toFixed(2)})`;
                    option.dataset.price = product.member_price;
                    select.appendChild(option);
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function loadProductPrice(select, itemId) {
    const option = select.options[select.selectedIndex];
    if (option && option.dataset.price) {
        const priceInput = document.querySelector(`#item_${itemId} .item-price`);
        priceInput.value = parseFloat(option.dataset.price).toFixed(2);
        updateItemTotal(itemId);
    }
}

function updateItemTotal(itemId) {
    const item = document.getElementById('item_' + itemId);
    if (!item) return;
    
    const quantity = parseFloat(item.querySelector('.item-quantity').value) || 0;
    const price = parseFloat(item.querySelector('.item-price').value) || 0;
    const total = quantity * price;
    
    item.querySelector('.item-total').textContent = '€' + total.toFixed(2);
    updateTotals();
}

function updateTotals() {
    let subtotal = 0;
    
    document.querySelectorAll('.item-row').forEach(item => {
        const quantity = parseFloat(item.querySelector('.item-quantity').value) || 0;
        const price = parseFloat(item.querySelector('.item-price').value) || 0;
        subtotal += quantity * price;
    });
    
    const shipping = parseFloat(document.getElementById('shipping_cost').value) || 0;
    const discount = parseFloat(document.getElementById('discount_amount').value) || 0;
    const total = subtotal + shipping - discount;
    
    document.getElementById('subtotal').textContent = '€' + subtotal.toFixed(2);
    document.getElementById('shipping_display').textContent = '€' + shipping.toFixed(2);
    document.getElementById('discount_display').textContent = '-€' + discount.toFixed(2);
    document.getElementById('total').textContent = '€' + total.toFixed(2);
}

// Gestisce il cambio del tipo ordine
function handleOrderTypeChange() {
    const orderType = document.getElementById('order_type').value;
    const giftWarning = document.getElementById('gift_warning');
    const paymentStatusGroup = document.getElementById('payment_status_group');
    
    if (orderType === 'gift') {
        giftWarning.style.display = 'block';
        paymentStatusGroup.style.display = 'none';
        // Imposta payment_status a 'paid' per i regali (non viene mostrato ma viene salvato)
        document.getElementById('payment_status').value = 'paid';
    } else {
        giftWarning.style.display = 'none';
        paymentStatusGroup.style.display = 'block';
    }
}

// Aggiorna totali quando cambia shipping
document.getElementById('shipping_cost').addEventListener('input', updateTotals);

// Aggiungi primo item al caricamento
document.addEventListener('DOMContentLoaded', function() {
    addItem();
    handleOrderTypeChange(); // Inizializza lo stato
});
</script>
</body>
</html>

