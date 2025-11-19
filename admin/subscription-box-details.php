<?php
/**
 * Subscription Box Details - Dettaglio Box Abbonamento
 * Pagina per visualizzare i dettagli completi di una box (lato cantina)
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$box_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$box_id) {
    header('Location: subscription-boxes-management.php');
    exit;
}

$box = SubscriptionBoxModel::getBoxById($box_id);

if (!$box) {
    header('Location: subscription-boxes-management.php?error=box_not_found');
    exit;
}

$subscription = get_subscription($box['subscription_id']);

$page_title = 'Dettaglio Box ' . htmlspecialchars($box['box_order_number']) . ' - ' . APP_NAME;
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
    
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --color-accent-hover: #A39067;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.cantina-container {
    padding: var(--spacing-xl) var(--spacing-lg);
    max-width: 1400px;
    margin: 0 auto;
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
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-lg);
    align-items: flex-start;
}

@media (max-width: 992px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

.detail-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    margin-bottom: var(--spacing-md);
}

.detail-card h2 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-top: 0;
    margin-bottom: var(--spacing-md);
    padding-bottom: var(--spacing-xs);
    border-bottom: 1px solid var(--color-border);
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: var(--spacing-xs) 0;
    border-bottom: 1px dashed var(--color-border);
}

.info-row:last-of-type {
    border-bottom: none;
}

.info-label {
    font-size: 0.9rem;
    color: var(--color-text-secondary);
    font-weight: 500;
}

.info-value {
    font-size: 0.95rem;
    color: var(--color-text);
    font-weight: 600;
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


.status-badge.paid {
    background: #dcfce7;
    color: #166534;
}

.status-badge.pending {
    background: #fef3c7;
    color: #92400e;
}

.status-badge.shipped {
    background: #dbeafe;
    color: #1e40af;
}


.btn-secondary,
.btn-primary,
.btn-danger {
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-md);
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    border: none;
}

.btn-secondary {
    background: var(--color-surface);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.btn-secondary:hover {
    background: var(--color-bg);
    border-color: var(--color-text-secondary);
}

.btn-primary {
    background: var(--color-accent);
    color: white;
    border: 1px solid var(--color-accent);
}

.btn-primary:hover {
    background: var(--color-accent-hover);
    border-color: var(--color-accent-hover);
}

.tracking-section {
    background: var(--color-bg);
    padding: var(--spacing-md);
    border-radius: var(--radius-md);
    margin-top: var(--spacing-md);
}

.tracking-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--color-accent);
    text-decoration: none;
    font-weight: 500;
    margin-top: var(--spacing-xs);
    transition: all 0.2s;
}

.tracking-link:hover {
    color: var(--color-accent-hover);
}

.modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.4);
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    background-color: var(--color-surface);
    margin: auto;
    padding: var(--spacing-lg);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    width: 90%;
    max-width: 500px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--spacing-md);
    padding-bottom: var(--spacing-xs);
    border-bottom: 1px solid var(--color-border);
}

.modal-title {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
}

.modal-close {
    color: var(--color-text-secondary);
    font-size: 1.5rem;
    font-weight: bold;
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
}

.modal-body {
    margin-bottom: var(--spacing-md);
}

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: var(--spacing-sm);
    padding-top: var(--spacing-md);
    border-top: 1px solid var(--color-border);
}

.filter-group {
    margin-bottom: var(--spacing-md);
}

.filter-group label {
    display: block;
    margin-bottom: var(--spacing-xs);
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--color-text);
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.9rem;
    color: var(--color-text);
    background: var(--color-surface);
}
</style>

<div class="cantina-container">
    <div class="order-detail-header">
        <div>
            <a href="subscription-boxes-management.php<?php echo isset($_GET['subscription_id']) ? '?subscription_id=' . (int)$_GET['subscription_id'] : ''; ?>" class="btn-secondary" style="margin-bottom: 1rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-arrow-left"></i>
                Torna alle Box
            </a>
            <h1>Box <?php echo htmlspecialchars($box['box_order_number']); ?></h1>
        </div>
        <div class="detail-actions">
            <?php if ($box['payment_status'] === 'paid' && empty($box['shipping_date'])): ?>
            <a href="spedizioni-box.php?box_id=<?php echo $box['id']; ?>" class="btn-primary">
                <i class="fas fa-truck"></i>
                Gestisci Spedizione
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="detail-grid">
        <!-- Colonna Principale -->
        <div>
            <!-- Info Box -->
            <div class="detail-card">
                <h2>Informazioni Box</h2>
                <div class="info-row">
                    <span class="info-label">Numero Box</span>
                    <span class="info-value"><strong><?php echo htmlspecialchars($box['box_order_number']); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Abbonamento</span>
                    <span class="info-value"><?php echo htmlspecialchars($box['subscription_number']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Box Numero</span>
                    <span class="info-value"><?php echo $box['box_number']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tipo</span>
                    <span class="info-value"><?php echo $box['type'] === 'box_6' ? 'Radici (6 bottiglie)' : 'Cru (12 bottiglie)'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Importo</span>
                    <span class="info-value"><strong>€<?php echo number_format($box['price'], 2); ?></strong></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Data Creazione</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($box['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo htmlspecialchars($box['status']); ?>">
                            <?php
                            $status_labels = [
                                'pending' => 'In attesa',
                                'processing' => 'In preparazione',
                                'shipped' => 'Spedita',
                                'cancelled' => 'Annullata'
                            ];
                            echo $status_labels[$box['status']] ?? ucfirst($box['status']);
                            ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato Pagamento</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo htmlspecialchars($box['payment_status']); ?>">
                            <?php
                            $payment_labels = [
                                'paid' => 'Pagato',
                                'pending' => 'In attesa',
                                'failed' => 'Fallito',
                                'cancelled' => 'Annullato'
                            ];
                            echo $payment_labels[$box['payment_status']] ?? ucfirst($box['payment_status']);
                            ?>
                        </span>
                    </span>
                </div>
                <?php if (!empty($box['payment_date'])): ?>
                <div class="info-row">
                    <span class="info-label">Data Pagamento</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($box['payment_date'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($box['stripe_payment_intent_id'])): ?>
                <div class="info-row">
                    <span class="info-label">Payment Intent ID</span>
                    <span class="info-value" style="font-size: 0.875rem;"><?php echo htmlspecialchars($box['stripe_payment_intent_id']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Colonna Laterale -->
        <div>
            <!-- Informazioni Cliente -->
            <div class="detail-card">
                <h2>Informazioni Cliente</h2>
                <div class="info-row">
                    <span class="info-label">Nome</span>
                    <span class="info-value"><?php echo htmlspecialchars($box['first_name'] . ' ' . $box['last_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($box['email']); ?></span>
                </div>
            </div>

            <!-- Spedizione -->
            <?php if (!empty($box['shipping_date'])): ?>
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Informazioni Spedizione</h2>
                <?php if (!empty($box['tracking_number'])): ?>
                <div class="tracking-section">
                    <h4 style="margin-bottom: 0.75rem; font-weight: 600;">Tracciamento</h4>
                    <a href="<?php echo htmlspecialchars($box['tracking_number']); ?>" target="_blank" class="tracking-link">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizza tracciamento
                    </a>
                    <?php if (!empty($box['carrier'])): ?>
                    <div style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 0.5rem;">
                        Corriere: <?php echo htmlspecialchars($box['carrier']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">Data Spedizione</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($box['shipping_date'])); ?></span>
                </div>
                <?php if (!empty($box['delivery_date'])): ?>
                <div class="info-row">
                    <span class="info-label">Data Consegna</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($box['delivery_date'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Spedizione -->
<div id="shippingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Aggiungi Spedizione</h2>
            <button class="modal-close" onclick="closeShippingModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="shippingForm">
                <input type="hidden" id="shippingBoxId" name="box_id">
                <div class="filter-group" style="margin-bottom: 1.5rem;">
                    <label for="shipping_type">Tipo di Spedizione *</label>
                    <select id="shipping_type" name="shipping_type" required onchange="handleShippingTypeChange()">
                        <option value="">Seleziona tipo...</option>
                        <option value="with_tracking">Con tracciamento</option>
                        <option value="without_tracking">Senza tracciamento</option>
                    </select>
                </div>
                <div class="filter-group" id="tracking_url_group" style="display: none;">
                    <label for="tracking_url">URL di Tracciamento *</label>
                    <input type="url" id="tracking_url" name="tracking_url" placeholder="https://...">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeShippingModal()">Annulla</button>
            <button class="btn-primary" onclick="saveShipping()">Salva e Riscuoti</button>
        </div>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';

function addShipping(boxId) {
    document.getElementById('shippingBoxId').value = boxId;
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
    const boxId = document.getElementById('shippingBoxId').value;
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
    
    // Aggiungi spedizione (pagamento già completato con pagamento diretto)
    fetch(API_BASE + 'subscription-box-actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'add_shipping',
            box_id: boxId,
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
            alert('Errore: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante il salvataggio');
    });
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

