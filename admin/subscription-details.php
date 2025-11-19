<?php
/**
 * Subscription Details - Dettaglio Abbonamento
 * Mostra elenco box, data rinnovo, tasto Invia Box e Reminder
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

$subscription_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$subscription_id) {
    header('Location: gestisci-abbonamenti-dettaglio.php');
    exit;
}

$subscription = get_subscription($subscription_id);
if (!$subscription) {
    header('Location: gestisci-abbonamenti-dettaglio.php?error=subscription_not_found');
    exit;
}

// Ottieni utente
$user = db_fetch_assoc("SELECT * FROM users WHERE id = ? LIMIT 1", [$subscription['user_id']], 'i');

// Ottieni tutte le box dell'abbonamento
$boxes = SubscriptionBoxModel::getBoxesBySubscriptionId($subscription_id);
// Ordina per numero box (più recente prima)
usort($boxes, function($a, $b) {
    return $b['box_number'] - $a['box_number'];
});

// Calcola prossimo rinnovo (4 mesi dopo l'ultima box o dalla data di inizio)
$next_renewal_date = null;
if (!empty($boxes)) {
    // Usa la data di creazione dell'ultima box + 4 mesi
    $last_box = $boxes[0];
    $next_renewal_date = date('Y-m-d', strtotime($last_box['created_at'] . ' +4 months'));
} elseif ($subscription['renewal_date']) {
    $next_renewal_date = $subscription['renewal_date'];
} else {
    // Calcola dalla data di inizio
    $next_renewal_date = date('Y-m-d', strtotime($subscription['start_date'] . ' +4 months'));
}

$page_title = 'Dettaglio Abbonamento ' . htmlspecialchars($subscription['subscription_number']) . ' - ' . APP_NAME;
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

.detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.detail-header h1 {
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0;
}

.info-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    margin-bottom: var(--spacing-md);
}

.info-card h2 {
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

.action-buttons {
    display: flex;
    gap: 1rem;
    margin-top: var(--spacing-md);
    flex-wrap: wrap;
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

.btn-danger {
    background: #dc2626;
    color: white;
}

.btn-danger:hover {
    background: #b91c1c;
}

.btn-orange {
    background: #f59e0b;
    color: white;
}

.btn-orange:hover {
    background: #d97706;
}

.boxes-list {
    display: grid;
    gap: 1rem;
}

.box-item {
    background: var(--color-bg);
    border-radius: var(--radius-md);
    padding: var(--spacing-md);
    border: 1px solid var(--color-border);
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


.status-badge.cancelled {
    background: #fee2e2;
    color: #991b1b;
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

.filter-group textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.9rem;
    color: var(--color-text);
    background: var(--color-surface);
    font-family: inherit;
    resize: vertical;
}
</style>

<div class="cantina-container">
    <div class="detail-header">
        <div>
            <a href="gestisci-abbonamenti-dettaglio.php" class="btn btn-secondary" style="margin-bottom: 1rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-arrow-left"></i>
                Torna agli Abbonamenti
            </a>
            <h1>Abbonamento <?php echo htmlspecialchars($subscription['subscription_number']); ?></h1>
        </div>
        <?php if ($subscription['status'] === 'active'): ?>
        <button class="btn btn-danger" onclick="cancelSubscription(<?php echo $subscription_id; ?>)">
            <i class="fas fa-times"></i>
            Annulla Abbonamento
        </button>
        <?php endif; ?>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-lg); align-items: start;">
        <!-- Colonna Sinistra -->
        <div>
            <!-- Info Abbonamento -->
            <div class="info-card">
                <h2>Informazioni Abbonamento</h2>
                <div class="info-row">
                    <span class="info-label">Cliente</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value" style="font-size: 0.875rem;"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tipo</span>
                    <span class="info-value"><?php echo $subscription['type'] === 'box_6' ? 'Radici (6 bottiglie)' : 'Cru (12 bottiglie)'; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato</span>
                    <span class="info-value">
                        <?php
                        $status_labels = [
                            'active' => 'Attivo',
                            'cancelled' => 'Annullato',
                            'paused' => 'In pausa',
                            'expired' => 'Scaduto'
                        ];
                        echo $status_labels[$subscription['status']] ?? ucfirst($subscription['status']);
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Data Inizio</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($subscription['start_date'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Prossimo Rinnovo</span>
                    <span class="info-value" style="color: var(--color-accent); font-weight: 600;">
                        <?php echo $next_renewal_date ? date('d/m/Y', strtotime($next_renewal_date)) : 'Non programmato'; ?>
                    </span>
                </div>
            </div>
            
            <!-- Azioni -->
            <?php if ($subscription['status'] === 'active'): ?>
            <div class="info-card">
                <h2>Azioni</h2>
                <div class="action-buttons">
                    <button class="btn btn-primary" onclick="sendBox(<?php echo $subscription_id; ?>)">
                        <i class="fas fa-box"></i>
                        Invia Box
                    </button>
                    <?php 
                    // Trova box con pagamento in attesa
                    $pending_box = null;
                    foreach ($boxes as $box) {
                        if ($box['payment_status'] === 'pending') {
                            $pending_box = $box;
                            break;
                        }
                    }
                    ?>
                    <?php if ($pending_box): ?>
                    <button class="btn btn-orange" onclick="sendReminder(<?php echo $subscription_id; ?>, <?php echo $pending_box['id']; ?>)">
                        <i class="fas fa-envelope"></i>
                        Invia Reminder
                    </button>
                    <?php endif; ?>
                </div>
                <p style="margin-top: 1rem; font-size: 0.875rem; color: var(--color-text-secondary);">
                    <strong>Invia Box:</strong> Crea una nuova box per il rinnovo e invia email con link pagamento Stripe.<br>
                    <strong>Invia Reminder:</strong> Invia email reminder per box non ancora pagata.
                </p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Colonna Destra -->
        <div>
            <!-- Elenco Box -->
            <div class="info-card">
                <h2>Box Abbonamento (<?php echo count($boxes); ?>)</h2>
                <?php if (empty($boxes)): ?>
                <div style="text-align: center; padding: 2rem; color: var(--color-text-secondary);">
                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                    <p>Nessuna box ancora creata</p>
                </div>
                <?php else: ?>
                <div class="boxes-list">
                    <?php foreach ($boxes as $box): ?>
                    <div class="box-item">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.75rem;">
                            <div>
                                <h4 style="font-size: 1rem; font-weight: 600; color: var(--color-text); margin-bottom: 0.25rem;">
                                    Box <?php echo $box['box_number']; ?> - <?php echo htmlspecialchars($box['box_order_number']); ?>
                                </h4>
                                <p style="font-size: 0.875rem; color: var(--color-text-secondary);">
                                    <?php echo $box['type'] === 'box_6' ? 'Radici (6 bottiglie)' : 'Cru (12 bottiglie)'; ?>
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 1.1rem; font-weight: 600; color: var(--color-text); margin-bottom: 0.25rem;">
                                    €<?php echo number_format($box['price'], 2); ?>
                                </div>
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
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--color-border); font-size: 0.875rem;">
                            <div>
                                <div style="color: var(--color-text-secondary);">Pagamento:</div>
                                <div style="font-weight: 600; color: var(--color-text);">
                                    <?php
                                    $payment_labels = [
                                        'pending' => 'In attesa',
                                        'paid' => 'Pagato',
                                        'failed' => 'Fallito',
                                        'cancelled' => 'Annullato'
                                    ];
                                    echo $payment_labels[$box['payment_status']] ?? ucfirst($box['payment_status']);
                                    ?>
                                </div>
                            </div>
                            <?php if ($box['shipping_date']): ?>
                            <div>
                                <div style="color: var(--color-text-secondary);">Spedita:</div>
                                <div style="font-weight: 600; color: var(--color-text);">
                                    <?php echo date('d/m/Y', strtotime($box['shipping_date'])); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if ($box['tracking_number']): ?>
                            <div>
                                <div style="color: var(--color-text-secondary);">Tracking:</div>
                                <a href="<?php echo htmlspecialchars($box['tracking_number']); ?>" target="_blank" style="color: var(--color-accent); text-decoration: none; font-weight: 600;">
                                    Visualizza <i class="fas fa-external-link-alt" style="font-size: 0.7rem;"></i>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--color-border); display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                            <a href="subscription-box-details.php?id=<?php echo $box['id']; ?>&subscription_id=<?php echo $subscription_id; ?>" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                                <i class="fas fa-eye"></i>
                                Dettagli
                            </a>
                            <?php if ($box['payment_status'] === 'paid' && empty($box['shipping_date'])): ?>
                            <a href="spedizioni-box.php?box_id=<?php echo $box['id']; ?>" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.875rem;">
                                <i class="fas fa-truck"></i>
                                Gestisci Spedizione
                            </a>
                            <?php elseif ($box['payment_status'] === 'paid' && !empty($box['shipping_date'])): ?>
                            <span style="color: var(--color-text-secondary); font-size: 0.875rem; padding: 0.5rem 1rem;">
                                <i class="fas fa-check-circle" style="color: green;"></i> Già spedita
                            </span>
                            <?php elseif ($box['payment_status'] === 'pending'): ?>
                            <span style="color: var(--color-text-secondary); font-size: 0.875rem; padding: 0.5rem 1rem;">
                                <i class="fas fa-clock"></i> In attesa pagamento
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Approva Box -->
<div id="approveBoxModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Approva Box e Aggiungi Spedizione</h2>
            <button class="modal-close" onclick="closeApproveBoxModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="approveBoxForm">
                <input type="hidden" id="approveBoxId" name="box_id">
                <p style="margin-bottom: 1rem; font-weight: 600;" id="approveBoxNumber"></p>
                <div class="filter-group" style="margin-bottom: 1.5rem;">
                    <label for="approve_shipping_type">Tipo di Spedizione *</label>
                    <select id="approve_shipping_type" name="shipping_type" required onchange="handleApproveShippingTypeChange()">
                        <option value="">Seleziona tipo...</option>
                        <option value="with_tracking">Con tracciamento</option>
                        <option value="without_tracking">Senza tracciamento</option>
                    </select>
                </div>
                <div class="filter-group" id="approve_tracking_url_group" style="display: none;">
                    <label for="approve_tracking_url">URL di Tracciamento *</label>
                    <input type="url" id="approve_tracking_url" name="tracking_url" placeholder="https://...">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeApproveBoxModal()">Annulla</button>
            <button class="btn btn-primary" onclick="confirmApproveBox()">Approva e Riscuoti</button>
        </div>
    </div>
</div>

<!-- Modal Rifiuta Box -->
<div id="rejectBoxModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Rifiuta Box</h2>
            <button class="modal-close" onclick="closeRejectBoxModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="rejectBoxForm">
                <input type="hidden" id="rejectBoxId" name="box_id">
                <p style="margin-bottom: 1rem; font-weight: 600;" id="rejectBoxNumber"></p>
                <div class="filter-group">
                    <label for="reject_box_reason">Motivo del rifiuto (opzionale)</label>
                    <textarea id="reject_box_reason" name="reason" rows="3" placeholder="Inserisci il motivo del rifiuto..."></textarea>
                </div>
                <p style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 1rem;">
                    La box verrà rifiutata e il pagamento preautorizzato verrà rilasciato.
                </p>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeRejectBoxModal()">Annulla</button>
            <button class="btn btn-danger" onclick="confirmRejectBox()">Conferma Rifiuto</button>
        </div>
    </div>
</div>

<!-- Modal Annulla Abbonamento -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Annulla Abbonamento</h2>
            <button class="modal-close" onclick="closeCancelModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="cancelForm">
                <input type="hidden" id="cancelSubscriptionId" name="subscription_id">
                <div class="filter-group">
                    <label for="cancel_reason">Motivo dell'annullamento (opzionale)</label>
                    <textarea id="cancel_reason" name="reason" rows="3" placeholder="Inserisci il motivo dell'annullamento..."></textarea>
                </div>
                <p style="font-size: 0.875rem; color: var(--color-text-secondary); margin-top: 1rem;">
                    L'abbonamento verrà annullato ma lo storico rimarrà visibile all'utente.
                </p>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeCancelModal()">Annulla</button>
            <button class="btn btn-danger" onclick="confirmCancel()">Conferma Annullamento</button>
        </div>
    </div>
</div>

<script>
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/';

function sendBox(subscriptionId) {
    if (!confirm('Creare una nuova box per questo rinnovo e inviare email con link pagamento?')) {
        return;
    }
    
    fetch(API_BASE + 'send-subscription-box.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            subscription_id: subscriptionId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Box creata e email inviata con successo!');
            location.reload();
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        alert('Errore durante l\'invio');
    });
}

function sendReminder(subscriptionId, boxId) {
    if (!confirm('Inviare email reminder per il pagamento della box?')) {
        return;
    }
    
    fetch(API_BASE + 'send-subscription-reminder.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            subscription_id: subscriptionId,
            box_id: boxId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Email reminder inviata con successo!');
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        alert('Errore durante l\'invio');
    });
}

function approveBox(boxId, boxNumber) {
    document.getElementById('approveBoxId').value = boxId;
    document.getElementById('approveBoxNumber').textContent = 'Box: ' + boxNumber;
    document.getElementById('approve_shipping_type').value = '';
    document.getElementById('approve_tracking_url').value = '';
    document.getElementById('approve_tracking_url_group').style.display = 'none';
    document.getElementById('approve_tracking_url').removeAttribute('required');
    document.getElementById('approveBoxModal').classList.add('show');
}

function closeApproveBoxModal() {
    document.getElementById('approveBoxModal').classList.remove('show');
}

function rejectBox(boxId, boxNumber) {
    document.getElementById('rejectBoxId').value = boxId;
    document.getElementById('rejectBoxNumber').textContent = 'Box: ' + boxNumber;
    document.getElementById('reject_box_reason').value = '';
    document.getElementById('rejectBoxModal').classList.add('show');
}

function closeRejectBoxModal() {
    document.getElementById('rejectBoxModal').classList.remove('show');
}

function handleApproveShippingTypeChange() {
    const shippingType = document.getElementById('approve_shipping_type').value;
    const trackingUrlGroup = document.getElementById('approve_tracking_url_group');
    const trackingUrlInput = document.getElementById('approve_tracking_url');
    
    if (shippingType === 'with_tracking') {
        trackingUrlGroup.style.display = 'block';
        trackingUrlInput.setAttribute('required', 'required');
    } else {
        trackingUrlGroup.style.display = 'none';
        trackingUrlInput.removeAttribute('required');
        trackingUrlInput.value = '';
    }
}

function confirmApproveBox() {
    const boxId = document.getElementById('approveBoxId').value;
    const shippingType = document.getElementById('approve_shipping_type').value;
    const trackingUrl = document.getElementById('approve_tracking_url').value;
    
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

function confirmRejectBox() {
    const boxId = document.getElementById('rejectBoxId').value;
    const reason = document.getElementById('reject_box_reason').value;
    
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

function cancelSubscription(subscriptionId) {
    document.getElementById('cancelSubscriptionId').value = subscriptionId;
    document.getElementById('cancel_reason').value = '';
    document.getElementById('cancelModal').classList.add('show');
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('show');
}

function confirmCancel() {
    const subscriptionId = document.getElementById('cancelSubscriptionId').value;
    const reason = document.getElementById('cancel_reason').value;
    
    if (!confirm('Sei sicuro di voler annullare questo abbonamento?')) {
        return;
    }
    
    fetch(API_BASE + 'subscription_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'subscription_id=' + subscriptionId + '&action=cancel&reason=' + encodeURIComponent(reason)
    })
    .then(response => {
        if (response.redirected) {
            window.location.href = response.url;
        } else {
            return response.text();
        }
    })
    .then(data => {
        if (data) {
            alert('Abbonamento annullato con successo');
            location.reload();
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        alert('Errore durante l\'annullamento');
    });
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

