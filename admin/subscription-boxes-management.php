<?php
/**
 * Subscription Boxes Management
 * Gestione delle box degli abbonamenti (lato cantina)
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

// Filtri
$payment_status_filter = $_GET['payment_status'] ?? 'paid'; // Default: solo pagate
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Filtro per subscription_id se fornito
$subscription_id_filter = isset($_GET['subscription_id']) ? (int)$_GET['subscription_id'] : 0;

// Cerca box
$filters = [
    'subscription_id' => $subscription_id_filter > 0 ? $subscription_id_filter : '',
    'payment_status' => $payment_status_filter === 'all' ? '' : $payment_status_filter,
    'status' => $status_filter,
    'search' => $search
];

$boxes = SubscriptionBoxModel::searchBoxes($filters);

// Statistiche
$stats = [
    'total' => count(SubscriptionBoxModel::searchBoxes([])),
    'paid' => count(SubscriptionBoxModel::searchBoxes(['payment_status' => 'paid'])),
    'pending' => count(SubscriptionBoxModel::searchBoxes(['payment_status' => 'pending'])),
    'shipped' => count(SubscriptionBoxModel::searchBoxes(['status' => 'shipped'])),
];

$page_title = 'Gestione Box Abbonamenti - ' . APP_NAME;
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

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-lg);
}

.stat-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-md);
    box-shadow: var(--shadow-sm);
}

.stat-value {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}

.filters-section {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-md);
    box-shadow: var(--shadow-sm);
    margin-bottom: var(--spacing-lg);
}

.filters-row {
    display: flex;
    gap: var(--spacing-md);
    flex-wrap: wrap;
    align-items: flex-end;
}

.filter-group {
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-size: 0.875rem;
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

.btn {
    padding: 0.75rem 1.5rem;
    border-radius: var(--radius-md);
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-primary:hover {
    background: var(--color-accent-hover);
}

.btn-secondary {
    background: var(--color-surface);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.btn-secondary:hover {
    background: var(--color-bg);
}

.table-container {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

table {
    width: 100%;
    border-collapse: collapse;
}

thead {
    background: var(--color-bg);
}

th {
    padding: var(--spacing-md);
    text-align: left;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

td {
    padding: var(--spacing-md);
    border-top: 1px solid var(--color-border);
    font-size: 0.9rem;
    color: var(--color-text);
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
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


.order-actions {
    display: flex;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
}

.empty-state {
    text-align: center;
    padding: var(--spacing-xl);
    color: var(--color-text-secondary);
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
</style>

<div class="cantina-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-lg);">
        <h1 style="font-size: 2rem; font-weight: 600; color: var(--color-text); margin: 0;">Gestione Box Abbonamenti</h1>
        <a href="gestione-abbonamenti.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Torna agli Abbonamenti
        </a>
    </div>
    
    <!-- Statistiche -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Totale Box</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #166534;"><?php echo $stats['paid']; ?></div>
            <div class="stat-label">Pagate</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #92400e;"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">In attesa</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #1e40af;"><?php echo $stats['shipped']; ?></div>
            <div class="stat-label">Spedite</div>
        </div>
    </div>
    
    <!-- Filtri -->
    <div class="filters-section">
        <form method="GET" class="filters-row">
            <div class="filter-group">
                <label>Stato Pagamento</label>
                <select name="payment_status" onchange="this.form.submit()">
                    <option value="paid" <?php echo $payment_status_filter === 'paid' ? 'selected' : ''; ?>>Pagate</option>
                    <option value="pending" <?php echo $payment_status_filter === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                    <option value="all" <?php echo $payment_status_filter === 'all' ? 'selected' : ''; ?>>Tutte</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Cerca</label>
                <input type="text" name="search" placeholder="Numero box, email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="filter-group">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-search"></i>
                    Cerca
                </button>
            </div>
        </form>
    </div>
    
    <!-- Tabella Box -->
    <div class="table-container">
        <?php if (empty($boxes)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox" style="font-size: 3rem; color: var(--color-text-secondary); margin-bottom: var(--spacing-md);"></i>
            <p>Nessuna box trovata</p>
        </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Numero Box</th>
                    <th>Abbonamento</th>
                    <th>Cliente</th>
                    <th>Tipo</th>
                    <th>Importo</th>
                    <th>Stato Pagamento</th>
                    <th>Stato Box</th>
                    <th>Data Creazione</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($boxes as $box): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($box['box_order_number']); ?></strong></td>
                    <td><?php echo htmlspecialchars($box['subscription_number']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($box['first_name'] . ' ' . $box['last_name']); ?><br>
                        <small style="color: var(--color-text-secondary);"><?php echo htmlspecialchars($box['email']); ?></small>
                    </td>
                    <td><?php echo $box['type'] === 'box_6' ? 'Radici (6)' : 'Cru (12)'; ?></td>
                    <td><strong>€<?php echo number_format($box['price'], 2); ?></strong></td>
                    <td>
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
                    </td>
                    <td>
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
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($box['created_at'])); ?></td>
                    <td>
                        <div class="order-actions">
                            <button class="btn btn-secondary btn-sm" onclick="viewBoxDetails(<?php echo $box['id']; ?>)" title="Visualizza dettagli">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if ($box['payment_status'] === 'paid' && empty($box['shipping_date'])): ?>
                            <a href="spedizioni-box.php?box_id=<?php echo $box['id']; ?>" class="btn btn-primary btn-sm" title="Gestisci spedizione">
                                <i class="fas fa-truck"></i>
                            </a>
                            <?php elseif ($box['payment_status'] === 'paid' && !empty($box['shipping_date'])): ?>
                            <span style="color: var(--color-text-secondary); font-size: 0.875rem;">Già spedita</span>
                            <?php elseif ($box['payment_status'] === 'pending'): ?>
                            <span style="color: var(--color-text-secondary); font-size: 0.875rem;">In attesa pagamento</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Approva Box -->
<div id="approveModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Approva Box e Aggiungi Spedizione</h2>
            <button class="modal-close" onclick="closeApproveModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="approveForm">
                <input type="hidden" id="approveBoxId" name="box_id">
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
            <button class="btn btn-secondary" onclick="closeApproveModal()">Annulla</button>
            <button class="btn btn-primary" onclick="confirmApprove()">Approva e Riscuoti</button>
        </div>
    </div>
</div>

<!-- Modal Rifiuta Box -->
<div id="rejectModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Rifiuta Box</h2>
            <button class="modal-close" onclick="closeRejectModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="rejectForm">
                <input type="hidden" id="rejectBoxId" name="box_id">
                <div class="filter-group">
                    <label for="reject_reason">Motivo del rifiuto (opzionale)</label>
                    <textarea id="reject_reason" name="reason" rows="3" placeholder="Inserisci il motivo del rifiuto..."></textarea>
                </div>
                <p style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 1rem;">
                    La box verrà rifiutata e il pagamento preautorizzato verrà rilasciato.
                </p>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeRejectModal()">Annulla</button>
            <button class="btn btn-danger" onclick="confirmReject()">Conferma Rifiuto</button>
        </div>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';

function viewBoxDetails(boxId) {
    const subscriptionId = new URLSearchParams(window.location.search).get('subscription_id');
    let url = 'subscription-box-details.php?id=' + boxId;
    if (subscriptionId) {
        url += '&subscription_id=' + subscriptionId;
    }
    window.location.href = url;
}

function approveBox(boxId) {
    document.getElementById('approveBoxId').value = boxId;
    document.getElementById('shipping_type').value = '';
    document.getElementById('tracking_url').value = '';
    document.getElementById('tracking_url_group').style.display = 'none';
    document.getElementById('tracking_url').removeAttribute('required');
    document.getElementById('approveModal').classList.add('show');
}

function closeApproveModal() {
    document.getElementById('approveModal').classList.remove('show');
}

function rejectBox(boxId) {
    document.getElementById('rejectBoxId').value = boxId;
    document.getElementById('reject_reason').value = '';
    document.getElementById('rejectModal').classList.add('show');
}

function closeRejectModal() {
    document.getElementById('rejectModal').classList.remove('show');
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

function confirmApprove() {
    const boxId = document.getElementById('approveBoxId').value;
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

function confirmReject() {
    const boxId = document.getElementById('rejectBoxId').value;
    const reason = document.getElementById('reject_reason').value;
    
    if (!confirm('Sei sicuro di voler rifiutare questa box?')) {
        return;
    }
    
    fetch(API_BASE + 'subscription-box-actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'reject',
            box_id: boxId,
            reason: reason
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Box rifiutata con successo');
            location.reload();
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante il rifiuto');
    });
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

