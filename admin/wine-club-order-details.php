<?php
/**
 * Wine Club Order Details - Dettaglio Ordine Wine Club
 * Pagina per visualizzare i dettagli completi di un ordine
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

// Recupera ID ordine
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: wine-club-orders-management.php');
    exit;
}

// Recupera ordine e dettagli
$order = WineClubShopModel::getOrderById($order_id);

if (!$order) {
    header('Location: wine-club-orders-management.php?error=order_not_found');
    exit;
}

// Recupera items ordine
$order_items = WineClubShopModel::getOrderItems($order_id);

// Recupera dati cliente
$customer = null;
if ($order['user_id']) {
    $customer_sql = "SELECT id, first_name, last_name, email, phone, address, city, postal_code, country FROM users WHERE id = " . (int)$order['user_id'];
    $customer = db_fetch_assoc($customer_sql);
}

// Calcola stato temporale se spedito
$temporal_status = null;
if (!empty($order['shipped_at'])) {
    $temporal_status = WineClubShopModel::getOrderTemporalStatus($order);
}

$page_title = 'Dettaglio Ordine ' . htmlspecialchars($order['order_number']) . ' - ' . APP_NAME;
?>
<?php include 'views/layouts/cantina-header.php'; ?>

<link rel="stylesheet" href="assets/css/cantina-style.css">
<style>
.order-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.order-detail-header h1 {
    font-family: var(--font-heading);
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-dark);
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
    background: var(--bg-white);
    border-radius: var(--radius-lg);
    padding: 2rem;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border-light);
}

.detail-card h2 {
    font-family: var(--font-heading);
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-light);
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-bottom: 1px solid var(--border-lighter);
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: var(--text-light);
    font-size: 0.9rem;
}

.info-value {
    color: var(--text-dark);
    font-weight: 500;
    text-align: right;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
}

.items-table th,
.items-table td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--border-light);
}

.items-table th {
    background: var(--bg-light);
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.items-table tr:hover {
    background: var(--bg-lighter);
}

.item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: var(--radius-sm);
}

.item-placeholder {
    width: 60px;
    height: 60px;
    background: var(--bg-light);
    border-radius: var(--radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
}

.totals-section {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid var(--border-light);
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 0.75rem 0;
    font-size: 1rem;
}

.total-row.final {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text-dark);
    padding-top: 1rem;
    border-top: 1px solid var(--border-light);
}

.tracking-section {
    background: var(--bg-lighter);
    padding: 1.5rem;
    border-radius: var(--radius-md);
    margin-top: 1rem;
}

.tracking-link {
    color: var(--primary-gold);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.tracking-link:hover {
    text-decoration: underline;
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
            <a href="wine-club-orders-management.php" class="btn-secondary" style="margin-bottom: 1rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-arrow-left"></i>
                Torna agli ordini
            </a>
            <h1>Ordine <?php echo htmlspecialchars($order['order_number']); ?></h1>
        </div>
        <div class="detail-actions">
            <?php if ($order['status'] !== 'cancelled' && empty($order['shipped_at'])): ?>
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
                        <span class="status-badge <?php echo htmlspecialchars($order['status'] ?? 'pending'); ?>">
                            <?php
                            $status_labels = [
                                'pending' => 'In elaborazione',
                                'confirmed' => 'Confermato',
                                'processing' => 'In preparazione',
                                'shipped' => 'Spedito',
                                'delivered' => 'Consegnato',
                                'cancelled' => 'Annullato'
                            ];
                            echo $status_labels[$order['status'] ?? 'pending'] ?? 'In elaborazione';
                            ?>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tipo Ordine</span>
                    <span class="info-value">
                        <?php
                        $order_type_labels = [
                            'online' => 'Online',
                            'gift' => 'Regalo dalla cantina',
                            'in_store' => 'Acquistato in cantina'
                        ];
                        echo $order_type_labels[$order['order_type'] ?? 'online'] ?? 'Online';
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Metodo di Pagamento</span>
                    <span class="info-value">
                        <?php
                        $payment_labels = [
                            'bank_transfer' => 'Bonifico bancario',
                            'stripe' => 'Carta di credito',
                            'card' => 'Carta di credito',
                            'paypal' => 'PayPal',
                            'manual' => 'Pagamento manuale'
                        ];
                        echo $payment_labels[$order['payment_method'] ?? ''] ?? $order['payment_method'] ?? 'N/A';
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Stato Pagamento</span>
                    <span class="info-value">
                        <span class="status-badge <?php echo $order['payment_status'] === 'paid' ? 'confirmed' : 'pending'; ?>" id="payment_status_badge">
                            <?php echo $order['payment_status'] === 'paid' ? 'Pagato' : 'In attesa'; ?>
                        </span>
                        <?php if ($order['payment_status'] !== 'paid' && ($order['order_type'] ?? 'online') !== 'gift'): ?>
                        <button class="btn-primary" onclick="markAsPaid(<?php echo $order['id']; ?>)" style="margin-left: 1rem; padding: 0.5rem 1rem; font-size: 0.875rem;">
                            <i class="fas fa-check"></i>
                            Contrassegna come pagato
                        </button>
                        <?php endif; ?>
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
            
            <!-- Prodotti -->
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Prodotti Ordinati</h2>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Prodotto</th>
                            <th style="text-align: center;">Quantità</th>
                            <?php if (($order['order_type'] ?? 'online') !== 'gift'): ?>
                            <th style="text-align: right;">Prezzo Unit.</th>
                            <th style="text-align: right;">Totale</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <?php if (!empty($item['main_image']) && file_exists(BASEPATH . '/' . $item['main_image'])): ?>
                                    <img src="<?php echo BASE_URL . '/' . $item['main_image']; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                                    <?php else: ?>
                                    <div class="item-placeholder">
                                        <i class="fas fa-wine-bottle"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                        <div style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.25rem;">
                                            <?php if (!empty($item['vintage_year'])): ?>
                                            <span><?php echo (int)$item['vintage_year']; ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($item['vintage_year']) && !empty($item['format'])): ?>
                                            <span> • </span>
                                            <?php endif; ?>
                                            <?php if (!empty($item['format'])): ?>
                                            <span><?php echo htmlspecialchars($item['format']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($item['vigna'])): ?>
                                            <span> • <?php echo htmlspecialchars($item['vigna']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                            <?php if (($order['order_type'] ?? 'online') !== 'gift'): ?>
                            <td style="text-align: right;">€<?php echo number_format($item['unit_price'], 2); ?></td>
                            <td style="text-align: right; font-weight: 600;">€<?php echo number_format($item['total_price'], 2); ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (($order['order_type'] ?? 'online') !== 'gift'): ?>
                <div class="totals-section">
                    <div class="total-row">
                        <span>Subtotale</span>
                        <span>€<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    <?php if ($order['shipping_cost'] > 0): ?>
                    <div class="total-row">
                        <span>Spedizione</span>
                        <span>€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                    </div>
                    <?php else: ?>
                    <div class="total-row">
                        <span>Spedizione</span>
                        <span style="color: var(--success-color);">Gratuita</span>
                    </div>
                    <?php endif; ?>
                    <?php if ($order['discount_amount'] > 0): ?>
                    <div class="total-row">
                        <span>Sconto</span>
                        <span style="color: var(--success-color);">-€<?php echo number_format($order['discount_amount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row final">
                        <span>Totale</span>
                        <span>€<?php echo number_format($order['final_amount'], 2); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Colonna Laterale -->
        <div>
            <!-- Cliente -->
            <?php if ($customer): ?>
            <div class="detail-card">
                <h2>Cliente</h2>
                <div class="info-row">
                    <span class="info-label">Nome</span>
                    <span class="info-value"><?php echo htmlspecialchars(trim($customer['first_name'] . ' ' . $customer['last_name'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email</span>
                    <span class="info-value"><?php echo htmlspecialchars($customer['email']); ?></span>
                </div>
                <?php if (!empty($customer['phone'])): ?>
                <div class="info-row">
                    <span class="info-label">Telefono</span>
                    <span class="info-value"><?php echo htmlspecialchars($customer['phone']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="detail-card">
                <h2>Cliente</h2>
                <p style="color: var(--text-muted);">Cliente non registrato</p>
            </div>
            <?php endif; ?>
            
            <!-- Spedizione -->
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Spedizione</h2>
                <?php if (!empty($order['shipping_address'])): ?>
                <div style="color: var(--text-dark); line-height: 1.8; white-space: pre-line;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
                <?php else: ?>
                <p style="color: var(--text-muted);">Indirizzo di spedizione non disponibile</p>
                <?php endif; ?>
                
                <?php if (!empty($order['tracking_url'])): ?>
                <div class="tracking-section">
                    <div style="font-weight: 600; margin-bottom: 0.5rem; color: var(--text-dark);">Tracciamento</div>
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="tracking-link">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizza tracciamento
                    </a>
                    <?php if (!empty($order['shipped_at'])): ?>
                    <div style="font-size: 0.875rem; color: var(--text-muted); margin-top: 0.5rem;">
                        Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipped_at'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Note -->
            <?php 
            // Separa le note cantina dalle note ordine
            $admin_notes = '';
            $order_notes = '';
            if (!empty($order['notes'])) {
                $notes_lines = explode("\n", $order['notes']);
                $admin_notes_parts = [];
                $order_notes_parts = [];
                $in_admin_notes = false;
                $in_order_notes = false;
                
                foreach ($notes_lines as $line) {
                    $line = trim($line);
                    if (empty($line)) {
                        if ($in_admin_notes && !empty($admin_notes_parts)) {
                            $admin_notes_parts[] = '';
                        }
                        if ($in_order_notes && !empty($order_notes_parts)) {
                            $order_notes_parts[] = '';
                        }
                        continue;
                    }
                    
                    if (strpos($line, '[Note Cantina]') === 0) {
                        $in_admin_notes = true;
                        $in_order_notes = false;
                        // Rimuovi il prefisso "[Note Cantina] " se presente
                        $note_text = preg_replace('/^\[Note Cantina\]\s*/', '', $line);
                        if (!empty($note_text)) {
                            $admin_notes_parts[] = $note_text;
                        }
                    } elseif (strpos($line, '[Note Ordine]') === 0) {
                        $in_order_notes = true;
                        $in_admin_notes = false;
                        // Rimuovi il prefisso "[Note Ordine] " se presente
                        $note_text = preg_replace('/^\[Note Ordine\]\s*/', '', $line);
                        if (!empty($note_text)) {
                            $order_notes_parts[] = $note_text;
                        }
                    } elseif ($in_admin_notes) {
                        $admin_notes_parts[] = $line;
                    } elseif ($in_order_notes) {
                        $order_notes_parts[] = $line;
                    }
                }
                
                $admin_notes = implode("\n", $admin_notes_parts);
                $order_notes = implode("\n", $order_notes_parts);
            }
            ?>
            <?php if (!empty($admin_notes) || !empty($order_notes)): ?>
            <div class="detail-card" style="margin-top: 2rem;">
                <h2>Note</h2>
                <?php if (!empty($admin_notes)): ?>
                <div style="margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-light);">
                        <i class="fas fa-lock" style="margin-right: 0.5rem; color: var(--primary-gold);"></i>
                        Note Cantina (solo visibili alla cantina)
                    </h3>
                    <div style="color: var(--text-dark); line-height: 1.8; white-space: pre-line; padding: 1rem; background: var(--bg-lighter); border-radius: var(--radius-sm);">
                        <?php echo nl2br(htmlspecialchars($admin_notes)); ?>
                    </div>
                </div>
                <?php endif; ?>
                <?php if (!empty($order_notes)): ?>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-light);">
                        <i class="fas fa-user" style="margin-right: 0.5rem; color: var(--primary-gold);"></i>
                        Note Ordine (visibili all'utente)
                    </h3>
                    <div style="color: var(--text-dark); line-height: 1.8; white-space: pre-line; padding: 1rem; background: var(--bg-lighter); border-radius: var(--radius-sm);">
                        <?php echo nl2br(htmlspecialchars($order_notes)); ?>
                    </div>
                </div>
                <?php endif; ?>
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
                    <select id="shipping_type" name="shipping_type" required onchange="handleShippingTypeChange()">
                        <option value="">Seleziona tipo...</option>
                        <option value="with_tracking">Con tracciamento</option>
                        <option value="without_tracking">Senza tracciamento</option>
                    </select>
                    <small style="color: var(--text-muted); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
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
                    <textarea id="cancel_reason" name="reason" rows="3" style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--border-light); border-radius: var(--radius-sm); font-size: 0.9rem; font-family: inherit;" placeholder="Inserisci il motivo dell'annullamento..."></textarea>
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
const API_BASE = '<?php echo BASE_URL; ?>/admin/api/wine-club-order-actions.php';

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
        // Valida URL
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
    const reason = document.getElementById('cancel_reason').value;
    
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

function markAsPaid(orderId) {
    if (!confirm('Sei sicuro di voler contrassegnare questo ordine come pagato?')) {
        return;
    }
    
    const button = document.querySelector(`button[onclick="markAsPaid(${orderId})"]`);
    
    fetch(API_BASE, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_as_paid',
            order_id: orderId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Aggiorna il badge senza ricaricare la pagina
            const badge = document.getElementById('payment_status_badge');
            if (badge) {
                badge.className = 'status-badge confirmed';
                badge.textContent = 'Pagato';
            }
            // Rimuovi il pulsante
            if (button) {
                button.remove();
            }
            alert('Ordine contrassegnato come pagato con successo');
        } else {
            alert('Errore: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante l\'aggiornamento');
    });
}

// Chiudi modal cliccando fuori
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>
</body>
</html>

