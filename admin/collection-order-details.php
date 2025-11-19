<?php
/**
 * Collection Order Details - Dettaglio Ordine Collezione (Admin)
 * Pagina per visualizzare e gestire i dettagli completi di un ordine collezione
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/CollectionOrderModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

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
    header('Location: collection-orders-management.php');
    exit;
}

// Recupera ordine
$order = CollectionOrderModel::getOrderById($order_id);

if (!$order) {
    header('Location: collection-orders-management.php?error=order_not_found');
    exit;
}

$page_title = 'Dettaglio Ordine ' . htmlspecialchars($order['order_number']);
?>

<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">
<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<?php include 'views/layouts/cantina-header.php'; ?>

<style>
:root {
    --spacing-xs: 0.5rem;
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --radius-md: 12px;
    --radius-lg: 16px;
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.cantina-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: var(--spacing-lg);
}

.order-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-lg);
}

.order-detail-header h1 {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.5rem;
}

.order-number {
    background: var(--color-accent);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    display: inline-block;
    margin-bottom: 0.5rem;
}

.detail-actions {
    display: flex;
    gap: 0.75rem;
}

.btn-primary, .btn-success, .btn-danger, .btn-secondary {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-primary:hover {
    background: #A39067;
}

.btn-success {
    background: #10b981;
    color: white;
}

.btn-success:hover {
    background: #059669;
}

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.btn-secondary {
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.btn-secondary:hover {
    background: var(--color-border);
}

.detail-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--spacing-lg);
}

.detail-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}

.detail-card h2 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-md);
    padding-bottom: var(--spacing-sm);
    border-bottom: 1px solid var(--color-border);
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: var(--spacing-sm) 0;
    border-bottom: 1px solid var(--color-border);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    color: var(--color-text-secondary);
    font-size: 0.9rem;
}

.detail-value {
    font-weight: 500;
    color: var(--color-text);
}

.detail-value.amount {
    font-size: 1.5rem;
    color: var(--color-accent);
    font-weight: 600;
}

.wine-image-detail {
    width: 200px;
    height: 200px;
    border-radius: 12px;
    background: #f3f4f6;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    margin-bottom: var(--spacing-md);
}

.wine-image-detail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.tracking-section {
    margin-top: var(--spacing-md);
}

.tracking-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: #3B82F6;
    text-decoration: none;
    font-weight: 500;
}

.tracking-link:hover {
    color: #2563EB;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
    align-items: center;
    justify-content: center;
}

.modal.show {
    display: flex;
}

.modal-content {
    background: var(--color-surface);
    margin: auto;
    padding: 0;
    border-radius: var(--radius-lg);
    width: 90%;
    max-width: 500px;
    box-shadow: var(--shadow-md);
}

.modal-header {
    padding: var(--spacing-lg);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--color-text-secondary);
    cursor: pointer;
    padding: 0.5rem;
}

.modal-body {
    padding: var(--spacing-lg);
}

.modal-footer {
    padding: var(--spacing-lg);
    border-top: 1px solid var(--color-border);
    display: flex;
    justify-content: flex-end;
    gap: var(--spacing-sm);
}

.filter-group {
    display: flex;
    flex-direction: column;
    margin-bottom: var(--spacing-md);
}

.filter-group label {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.filter-group select,
.filter-group input {
    padding: var(--spacing-sm) var(--spacing-md);
    border: 1px solid var(--color-border);
    border-radius: 8px;
    font-size: 0.9375rem;
    background: var(--color-surface);
    color: var(--color-text);
    transition: var(--transition);
    font-family: inherit;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

@media (max-width: 768px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .order-detail-header {
        flex-direction: column;
        gap: var(--spacing-md);
    }
}
</style>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Navigation Menu -->
        <?php include 'views/wine-collection-nav.php'; ?>
        
    <div class="order-detail-header">
        <div>
            <a href="collection-orders-management.php" class="btn-secondary" style="margin-bottom: 1rem;">
                <i class="fas fa-arrow-left"></i>
                Torna agli ordini
            </a>
            <h1>Ordine <?php echo htmlspecialchars($order['order_number']); ?></h1>
            <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>
        </div>
        <div class="detail-actions">
            <?php if ($order['status'] === 'approved' && $order['payment_status'] === 'preauthorized'): ?>
            <button class="btn-success" onclick="capturePayment(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['order_number']); ?>')">
                <i class="fas fa-money-bill-wave"></i>
                Riscuoti Pagamento
            </button>
            <?php endif; ?>
            <?php if ($order['status'] !== 'cancelled' && empty($order['shipped_at'])): ?>
            <button class="btn-primary" onclick="addShipping(<?php echo $order['id']; ?>)">
                <i class="fas fa-truck"></i>
                Aggiungi Spedizione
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
                <div class="detail-row">
                    <span class="detail-label">Numero Ordine</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Data Ordine</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Stato</span>
                    <span class="detail-value">
                        <?php
                        $status_labels = [
                            'pending' => 'In attesa approvazione',
                            'approved' => 'Approvato',
                            'rejected' => 'Rifiutato',
                            'processing' => 'In preparazione',
                            'shipped' => 'Spedito',
                            'delivered' => 'Consegnato',
                            'cancelled' => 'Annullato'
                        ];
                        echo $status_labels[$order['status'] ?? 'pending'] ?? 'In attesa';
                        ?>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Stato Pagamento</span>
                    <span class="detail-value">
                        <?php
                        $payment_labels = [
                            'unpaid' => 'Non pagato',
                            'preauthorized' => 'Preautorizzato',
                            'paid' => 'Pagato',
                            'failed' => 'Fallito',
                            'refunded' => 'Rimborsato'
                        ];
                        echo $payment_labels[$order['payment_status'] ?? 'unpaid'] ?? 'Non pagato';
                        ?>
                    </span>
                </div>
                <?php if ($order['approved_at']): ?>
                <div class="detail-row">
                    <span class="detail-label">Approvato il</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($order['approved_at'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($order['payment_date']): ?>
                <div class="detail-row">
                    <span class="detail-label">Pagato il</span>
                    <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($order['payment_date'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Prodotto -->
            <div class="detail-card" style="margin-top: var(--spacing-lg);">
                <h2>Prodotto</h2>
                <div class="wine-image-detail">
                    <?php if (!empty($order['image_path']) && file_exists(BASEPATH . '/' . $order['image_path'])): ?>
                    <img src="<?php echo BASE_URL . '/' . $order['image_path']; ?>" alt="<?php echo htmlspecialchars($order['wine_name'] ?? ''); ?>">
                    <?php else: ?>
                    <i class="fas fa-wine-bottle" style="font-size: 4rem; color: #d1d5db;"></i>
                    <?php endif; ?>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Vino</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Annata</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['vintage'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Formato</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['format'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Quantità</span>
                    <span class="detail-value"><?php echo $order['quantity']; ?> bottiglie</span>
                </div>
            </div>
            
            <!-- Spedizione -->
            <div class="detail-card" style="margin-top: var(--spacing-lg);">
                <h2>Spedizione</h2>
                <?php if (!empty($order['shipping_address'])): ?>
                <?php 
                $shipping_address = is_string($order['shipping_address']) ? json_decode($order['shipping_address'], true) : $order['shipping_address'];
                if (is_array($shipping_address)):
                ?>
                <div style="color: var(--color-text); line-height: 1.8;">
                    <?php if (!empty($shipping_address['street'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['street']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['city'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['city']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['postal_code'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['postal_code']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['country'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['country']); ?></div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div style="color: var(--color-text); line-height: 1.8; white-space: pre-line;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p style="color: var(--color-text-secondary);">Indirizzo di spedizione non disponibile</p>
                <?php endif; ?>
                
                <?php if (!empty($order['tracking_url'])): ?>
                <div class="tracking-section">
                    <div style="font-weight: 600; margin-bottom: 0.5rem; color: var(--color-text);">Tracciamento</div>
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="tracking-link">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizza tracciamento
                    </a>
                    <?php if (!empty($order['shipped_at'])): ?>
                    <div style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 0.5rem;">
                        Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipped_at'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Note -->
            <?php if (!empty($order['customer_notes'])): ?>
            <div class="detail-card" style="margin-top: var(--spacing-lg);">
                <h2>Note Cliente</h2>
                <p style="color: var(--color-text); line-height: 1.6; white-space: pre-line;">
                    <?php echo nl2br(htmlspecialchars($order['customer_notes'])); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Colonna Laterale -->
        <div>
            <!-- Riepilogo -->
            <div class="detail-card">
                <h2>Riepilogo</h2>
                <div class="detail-row">
                    <span class="detail-label">Prezzo Unitario</span>
                    <span class="detail-value">€<?php echo number_format($order['unit_price'], 2); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Quantità</span>
                    <span class="detail-value"><?php echo $order['quantity']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Subtotale</span>
                    <span class="detail-value">€<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Spedizione</span>
                    <span class="detail-value">€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Totale</span>
                    <span class="detail-value amount">€<?php echo number_format($order['final_amount'], 2); ?></span>
                </div>
            </div>
            
            <!-- Cliente -->
            <div class="detail-card" style="margin-top: var(--spacing-lg);">
                <h2>Cliente</h2>
                <div class="detail-row">
                    <span class="detail-label">Nome</span>
                    <span class="detail-value"><?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['email'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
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
                <div class="filter-group">
                    <label for="shipping_type">Tipo di Spedizione *</label>
                    <select id="shipping_type" name="shipping_type" required onchange="handleShippingTypeChange()">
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
                    <input type="url" id="tracking_url" name="tracking_url" placeholder="https://...">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeShippingModal()">Annulla</button>
            <button class="btn-primary" onclick="saveShipping()">Salva</button>
        </div>
    </div>
</div>

<script>
function capturePayment(orderId, orderNumber) {
    if (!confirm('Riscuotere il pagamento per l\'ordine ' + orderNumber + '?')) {
        return;
    }
    
    fetch('api/capture-collection-payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            order_id: orderId,
            order_number: orderNumber
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Pagamento riscosso con successo');
            location.reload();
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        alert('Errore nella riscossione del pagamento');
    });
}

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
    
    // Invia al form POST della pagina principale
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'collection-orders-management.php';
    form.innerHTML = `
        <input type="hidden" name="action" value="update_shipping">
        <input type="hidden" name="order_id" value="${orderId}">
        <input type="hidden" name="tracking_url" value="${shippingType === 'with_tracking' ? trackingUrl : ''}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Chiudi modal cliccando fuori
window.onclick = function(event) {
    const modal = document.getElementById('shippingModal');
    if (event.target == modal) {
        closeShippingModal();
    }
}
</script>

<?php include 'views/layouts/footer.php'; ?>

