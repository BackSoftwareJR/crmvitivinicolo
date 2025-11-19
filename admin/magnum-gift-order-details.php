<?php
/**
 * Gift Order Details - Dettaglio Ordine Regalo
 * Pagina per visualizzare i dettagli completi di un ordine regalo
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/MagnumGiftModel.php';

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

// Recupera ID ordine
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: magnum-gift-orders.php');
    exit;
}

// Recupera ordine
$order = MagnumGiftModel::getOrderById($order_id);

if (!$order) {
    header('Location: magnum-gift-orders.php?error=order_not_found');
    exit;
}

// Determina il tipo di regalo
$gift_type = $order['gift_type'] ?? 'magnum'; // Default a 'magnum' per retrocompatibilità
$is_barolo_docg = ($gift_type === 'barolo_docg');

// Nomi e descrizioni in base al tipo
$gift_type_names = [
    'magnum' => 'Barolo Magnum',
    'barolo_docg' => 'Barolo DOCG'
];

$gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';

$page_title = 'Dettaglio Ordine ' . $gift_type_name . ' ' . htmlspecialchars($order['order_number']) . ' - ' . APP_NAME;
?>
<?php include 'views/layouts/cantina-header.php'; ?>

<link rel="stylesheet" href="assets/css/cantina-style.css">
<style>
:root {
    --spacing-xs: 0.5rem;
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --spacing-xl: 3rem;
    --spacing-2xl: 4rem;
    
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --color-accent-hover: #A39067;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.order-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.order-detail-header h1 {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0;
}

.detail-actions {
    display: flex;
    gap: 1rem;
}

.detail-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.detail-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: 2rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}

.detail-card h2 {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--color-border);
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-bottom: 1px solid var(--color-border);
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: var(--color-text-secondary);
    font-size: 0.9rem;
}

.info-value {
    color: var(--color-text);
    font-weight: 500;
    text-align: right;
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge.pending {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.processing {
    background: #dbeafe;
    color: #1e40af;
}

.status-badge.shipped {
    background: #dbeafe;
    color: #1e40af;
}

.status-badge.delivered {
    background: #dcfce7;
    color: #166534;
}

.status-badge.cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.status-badge.paid {
    background: #dcfce7;
    color: #166534;
}

.status-badge.unpaid,
.status-badge.failed {
    background: #fee2e2;
    color: #991b1b;
}

.btn-secondary,
.btn-primary,
.btn-danger {
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    border: none;
}

.btn-secondary {
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.btn-secondary:hover {
    background: var(--color-border);
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-primary:hover {
    background: var(--color-accent-hover);
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.tracking-section {
    background: var(--color-bg);
    padding: 1.5rem;
    border-radius: var(--radius-md);
    margin-top: 1rem;
}

.tracking-link {
    color: var(--color-accent);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.tracking-link:hover {
    text-decoration: underline;
}

.magnum-details-box {
    background: var(--color-bg);
    padding: 1.5rem;
    border-radius: var(--radius-md);
    margin-top: 1rem;
}

.magnum-details-box p {
    margin: 0.5rem 0;
    color: var(--color-text);
}

.magnum-details-box strong {
    color: var(--color-text);
    font-weight: 600;
}

@media (max-width: 1024px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="order-detail-header">
        <div>
            <a href="magnum-gift-orders.php" class="btn-secondary" style="margin-bottom: 1rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-arrow-left"></i>
                Torna agli ordini
            </a>
            <h1>Regalo <?php echo htmlspecialchars($order['order_number']); ?></h1>
        </div>
        <div class="detail-actions">
            <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered' && empty($order['shipping_date'])): ?>
            <button class="btn-primary" onclick="addShipping(<?php echo $order['id']; ?>)">
                <i class="fas fa-truck"></i>
                Aggiungi Spedizione
            </button>
            <?php endif; ?>
            <?php if ($order['status'] !== 'cancelled'): ?>
            <button class="btn-danger" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                <i class="fas fa-times"></i>
                Annulla Ordine
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="detail-grid">
        <!-- Colonna Principale -->
        <div>
            <!-- Info Ordine -->
            <div class="detail-card">
                <h2>Informazioni Ordine</h2>
                <div class="info-row">
                    <span class="info-label">Numero Ordine</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Data Ordine</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo htmlspecialchars($order['status']); ?>">
                            <?php
                            $status_labels = [
                                'pending' => 'In attesa',
                                'processing' => 'In elaborazione',
                                'shipped' => 'Spedito',
                                'delivered' => 'Consegnato',
                                'cancelled' => 'Annullato'
                            ];
                            echo $status_labels[$order['status']] ?? ucfirst($order['status']);
                            ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato Pagamento</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo htmlspecialchars($order['payment_status']); ?>">
                            <?php
                            $payment_labels = [
                                'paid' => 'Pagato',
                                'pending' => 'In attesa',
                                'unpaid' => 'Non pagato',
                                'failed' => 'Fallito'
                            ];
                            echo $payment_labels[$order['payment_status']] ?? ucfirst($order['payment_status']);
                            ?>
                        </span>
                    </span>
                </div>
                <?php if (!empty($order['payment_date'])): ?>
                <div class="info-row">
                    <span class="info-label">Data Pagamento</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['payment_date'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['stripe_charge_id'])): ?>
                <div class="info-row">
                    <span class="info-label">ID Transazione Stripe</span>
                    <span class="info-value" style="font-size: 0.875rem;"><?php echo htmlspecialchars($order['stripe_charge_id']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Dettagli Regalo -->
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Dettagli Regalo</h2>
                <div class="magnum-details-box">
                    <p style="font-size: 1.1rem; font-weight: 600; color: var(--color-text); margin-bottom: 0.75rem;">
                        <strong><?php echo htmlspecialchars($gift_type_name); ?> Personalizzato</strong>
                    </p>
                    <?php if (!$is_barolo_docg): ?>
                    <p><strong>Annata:</strong> <?php echo htmlspecialchars($order['vintage']); ?></p>
                    <?php endif; ?>
                    <p><strong>Dedica personalizzata:</strong> "<?php echo nl2br(htmlspecialchars($order['dedication'])); ?>"</p>
                    <?php if ($order['is_gift'] && !empty($order['gift_recipient_name'])): ?>
                    <p><strong>Destinatario regalo:</strong> <?php echo htmlspecialchars($order['gift_recipient_name'] . ' ' . $order['gift_recipient_surname']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['motivation'])): ?>
                    <p><strong>Qual è la motivazione del tuo acquisto?</strong> <?php echo htmlspecialchars($order['motivation']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--color-border);">
                    <?php if ($is_barolo_docg): ?>
                    <div class="info-row">
                        <span class="info-label">Barolo DOCG + scatola</span>
                        <span class="info-value">€<?php echo number_format($order['base_price'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Personalizzazione etichetta</span>
                        <span class="info-value">€20.00</span>
                    </div>
                    <?php else: ?>
                    <div class="info-row">
                        <span class="info-label">Prezzo base personalizzazione</span>
                        <span class="info-value">€<?php echo number_format($order['base_price'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Prezzo annata</span>
                        <span class="info-value">€<?php echo number_format($order['vintage_price'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($order['shipping_cost'] > 0): ?>
                    <div class="info-row">
                        <span class="info-label">Spedizione</span>
                        <span class="info-value">€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                    </div>
                    <?php else: ?>
                    <div class="info-row">
                        <span class="info-label">Spedizione</span>
                        <span class="info-value" style="color: #10b981;">Gratuita</span>
                    </div>
                    <?php endif; ?>
                    <div class="info-row" style="margin-top: 1rem; padding-top: 1rem; border-top: 2px solid var(--color-border); font-size: 1.25rem; font-weight: 700;">
                        <span class="info-label">Totale</span>
                        <span class="info-value" style="color: var(--color-accent);">€<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Colonna Laterale -->
        <div>
            <!-- Cliente -->
            <div class="detail-card">
                <h2>Cliente</h2>
                <div class="info-row">
                    <span class="info-label">Nome</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['user_first_name'] . ' ' . $order['user_last_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($order['user_email']); ?></span>
                </div>
            </div>
            
            <!-- Spedizione -->
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Spedizione</h2>
                <div style="color: var(--color-text); line-height: 1.8;">
                    <p><strong><?php echo htmlspecialchars($order['shipping_name'] . ' ' . $order['shipping_surname']); ?></strong></p>
                    <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                    <?php if (!empty($order['shipping_address2'])): ?>
                    <p><?php echo nl2br(htmlspecialchars($order['shipping_address2'])); ?></p>
                    <?php endif; ?>
                    <p><?php echo htmlspecialchars($order['shipping_postal_code'] . ' ' . $order['shipping_city'] . ' (' . $order['shipping_province'] . ')'); ?></p>
                    <p><?php echo htmlspecialchars($order['shipping_country']); ?></p>
                    <?php if (!empty($order['shipping_phone'])): ?>
                    <p>Tel: <?php echo htmlspecialchars($order['shipping_phone']); ?></p>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($order['tracking_number'])): ?>
                <div class="tracking-section">
                    <div style="font-weight: 600; margin-bottom: 0.5rem; color: var(--color-text);">Tracciamento</div>
                    <?php if (filter_var($order['tracking_number'], FILTER_VALIDATE_URL)): ?>
                    <a href="<?php echo htmlspecialchars($order['tracking_number']); ?>" target="_blank" class="tracking-link">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizza tracciamento
                    </a>
                    <?php else: ?>
                    <p style="color: var(--color-text);"><?php echo htmlspecialchars($order['tracking_number']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['carrier'])): ?>
                    <p style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 0.5rem;">Corriere: <?php echo htmlspecialchars($order['carrier']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($order['shipping_date'])): ?>
                    <div style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 0.5rem;">
                        Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipping_date'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Note -->
            <?php if (!empty($order['admin_notes'])): ?>
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Note Amministrative</h2>
                <div style="color: var(--color-text); line-height: 1.8; white-space: pre-line; padding: 1rem; background: var(--color-bg); border-radius: var(--radius-sm);">
                    <?php echo nl2br(htmlspecialchars($order['admin_notes'])); ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal per aggiungere spedizione -->
<div id="shippingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Aggiungi Spedizione</h2>
            <button class="modal-close" onclick="closeShippingModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="shippingForm">
                <input type="hidden" id="shippingOrderId" name="order_id">
                <div class="filter-group" style="margin-bottom: 1.5rem;">
                    <label for="shipping_type">Tipo di Spedizione *</label>
                    <select id="shipping_type" name="shipping_type" required onchange="handleShippingTypeChange()" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-size: 0.9rem;">
                        <option value="">Seleziona tipo...</option>
                        <option value="with_tracking">Con tracciamento</option>
                        <option value="without_tracking">Senza tracciamento</option>
                    </select>
                    <small style="color: var(--color-text-secondary); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        <strong>Con tracciamento:</strong> Inserisci il link di tracciamento<br>
                        <strong>Senza tracciamento:</strong> Segna come spedito senza link
                    </small>
                </div>
                <div class="filter-group" id="tracking_url_group" style="display: none;">
                    <label for="tracking_url">URL di Tracciamento *</label>
                    <input type="url" id="tracking_url" name="tracking_url" placeholder="https://..." style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-size: 0.9rem;">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeShippingModal()">Annulla</button>
            <button class="btn-primary" onclick="saveShipping()">Salva</button>
        </div>
    </div>
</div>

<!-- Modal per annullare ordine -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Annulla Ordine</h2>
            <button class="modal-close" onclick="closeCancelModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="cancelForm">
                <input type="hidden" id="cancelOrderId" name="order_id">
                <div class="filter-group">
                    <label for="cancel_reason">Motivo dell'annullamento</label>
                    <textarea id="cancel_reason" name="reason" rows="3" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-size: 0.9rem; font-family: inherit;" placeholder="Inserisci il motivo dell'annullamento..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeCancelModal()">Annulla</button>
            <button class="btn-danger" onclick="confirmCancel()">Conferma Annullamento</button>
        </div>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/magnum-order-actions.php';

function addShipping(orderId) {
    document.getElementById('shippingOrderId').value = orderId;
    document.getElementById('shipping_type').value = '';
    document.getElementById('tracking_url').value = '';
    document.getElementById('tracking_url_group').style.display = 'none';
    document.getElementById('tracking_url').removeAttribute('required');
    document.getElementById('shippingModal').classList.add('show');
}

function closeShippingModal() {
    document.getElementById('shippingModal').classList.remove('show');
}

function handleShippingTypeChange() {
    const shippingType = document.getElementById('shipping_type').value;
    const trackingUrlGroup = document.getElementById('tracking_url_group');
    const trackingUrlInput = document.getElementById('tracking_url');
    
    if (shippingType === 'with_tracking') {
        trackingUrlGroup.style.display = 'block';
        trackingUrlInput.setAttribute('required', 'required');
    } else {
        trackingUrlGroup.style.display = 'none';
        trackingUrlInput.removeAttribute('required');
        trackingUrlInput.value = '';
    }
}

function saveShipping() {
    const orderId = document.getElementById('shippingOrderId').value;
    const shippingType = document.getElementById('shipping_type').value;
    const trackingUrl = document.getElementById('tracking_url').value;
    
    if (!shippingType) {
        alert('Seleziona un tipo di spedizione');
        return;
    }
    
    if (shippingType === 'with_tracking' && !trackingUrl) {
        alert('Inserisci un URL di tracciamento valido');
        return;
    }
    
    if (shippingType === 'with_tracking') {
        try {
            new URL(trackingUrl);
        } catch (e) {
            alert('URL di tracciamento non valido');
            return;
        }
    }
    
    fetch(API_BASE, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add_shipping',
            order_id: orderId,
            shipping_type: shippingType,
            tracking_url: shippingType === 'with_tracking' ? trackingUrl : null
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Spedizione aggiunta con successo');
            location.reload();
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante il salvataggio');
    });
}

function cancelOrder(orderId) {
    document.getElementById('cancelOrderId').value = orderId;
    document.getElementById('cancel_reason').value = '';
    document.getElementById('cancelModal').classList.add('show');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('show');
}

function confirmCancel() {
    const orderId = document.getElementById('cancelOrderId').value;
    const reason = document.getElementById('cancel_reason').value.trim();
    
    if (!confirm('Sei sicuro di voler annullare questo ordine?')) {
        return;
    }
    
    fetch(API_BASE, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'cancel',
            order_id: orderId,
            reason: reason || 'Annullato dalla cantina'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Ordine annullato con successo');
            location.reload();
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante l\'annullamento');
    });
}

// Chiudi modal cliccando fuori
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

