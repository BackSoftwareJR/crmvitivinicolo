<?php
/**
 * Collection Orders Management - Gestione Ordini Collezione
 * Pagina per visualizzare, approvare e gestire gli ordini della collezione vini
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/stripe-config.php';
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

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = $_POST['order_id'] ?? null;
    
    if ($order_id) {
        switch ($action) {
            case 'approve':
                // Recupera ordine per verificare stato pagamento
                $order = CollectionOrderModel::getOrderById($order_id);
                
                if (!$order) {
                    $error_message = 'Ordine non trovato';
                    break;
                }
                
                // Tentativo di cattura Stripe se c'è una preautorizzazione
                $didCapture = false;
                $captureError = null;
                
                if ($order['payment_status'] === 'preauthorized' && !empty($order['stripe_charge_id'])) {
                    try {
                        $paymentIntentId = $order['stripe_charge_id'];
                        if ($paymentIntentId && strpos($paymentIntentId, 'pi_') === 0) {
                            $pi = \Stripe\PaymentIntent::retrieve($paymentIntentId);
                            if ($pi && $pi->status === 'requires_capture') {
                                $pi->capture();
                                $didCapture = true;
                            }
                        }
                    } catch (\Throwable $e) {
                        $captureError = $e->getMessage();
                        error_log('Collection Order Approve - Errore cattura pagamento: ' . $captureError);
                    }
                }
                
                if ($captureError) {
                    $error_message = 'Errore cattura pagamento: ' . $captureError;
                    break;
                }
                
                // Aggiorna stato ordine
                if ($didCapture) {
                    // Se il pagamento è stato catturato, aggiorna anche payment_status
                    CollectionOrderModel::updatePaymentStatus($order_id, 'paid', $paymentIntentId);
                    CollectionOrderModel::updateOrderStatus($order_id, 'approved', $user_id);
                    
                    // Aggiorna scorte vino
                    $conn = db_connect();
                    $stmt = $conn->prepare("UPDATE wine_collection SET available_bottles = available_bottles - ? WHERE id = ?");
                    $stmt->bind_param('ii', $order['quantity'], $order['wine_id']);
                    $stmt->execute();
                    $stmt->close();
                    
                    $success_message = 'Ordine approvato e pagamento riscosso con successo';
                } else {
                    // Approva solo lo stato ordine (senza cattura pagamento)
                    if (CollectionOrderModel::updateOrderStatus($order_id, 'approved', $user_id)) {
                        $success_message = 'Ordine approvato con successo';
                    } else {
                        $error_message = 'Errore nell\'approvazione dell\'ordine';
                    }
                }
                break;
                
            case 'reject':
                $rejection_reason = $_POST['rejection_reason'] ?? '';
                $sql = "UPDATE collection_orders SET status = 'rejected', rejection_reason = ?, updated_at = NOW() WHERE id = ?";
                db_prepared_query($sql, 'si', [$rejection_reason, $order_id]);
                $success_message = 'Ordine rifiutato';
                break;
                
            case 'update_shipping':
                $tracking_url = $_POST['tracking_url'] ?? null;
                if (CollectionOrderModel::updateShippingInfo($order_id, $tracking_url)) {
                    $success_message = 'Informazioni spedizione aggiornate';
                } else {
                    $error_message = 'Errore nell\'aggiornamento della spedizione';
                }
                break;
        }
    }
}

// Gestione ricerca e filtri
$search = $_GET['search'] ?? '';
$filters = [
    'status' => $_GET['status'] ?? '',
    'payment_status' => $_GET['payment_status'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

$filters = array_filter($filters, function($value) {
    return $value !== '';
});

// Statistiche
$stats = CollectionOrderModel::getStats();

// Recupera ordini
try {
    $orders = CollectionOrderModel::getAllOrders($filters);
} catch (Exception $e) {
    log_error('Collection Orders Management - Errore ricerca ordini', [
        'error' => $e->getMessage()
    ]);
    $orders = [];
}

$page_title = 'Ordini Collezione';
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
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

/* .cantina-container è gestito da Tailwind, rimuoviamo lo stile custom per evitare conflitti */

.page-header {
    margin-bottom: var(--spacing-xl);
}

.page-title {
    font-size: 2.5rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    margin-bottom: var(--spacing-xs);
    color: var(--color-text);
}

.page-subtitle {
    font-size: 1.125rem;
    color: var(--color-text-secondary);
    font-weight: 400;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-lg);
}

.stat-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-sm) var(--spacing-md);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    text-align: center;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    font-weight: 500;
}

.filters-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    margin-bottom: var(--spacing-xl);
}

.filters-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--spacing-md);
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.filter-input,
.filter-select {
    padding: var(--spacing-sm) var(--spacing-md);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    background: var(--color-surface);
    color: var(--color-text);
    transition: var(--transition);
    font-family: inherit;
}

.filter-input:focus,
.filter-select:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.btn-filter,
.btn-primary,
.btn-success,
.btn-danger {
    background: var(--color-accent);
    color: white;
    border: none;
    padding: var(--spacing-sm) var(--spacing-lg);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-xs);
    text-decoration: none;
}

.btn-filter:hover,
.btn-primary:hover {
    background: var(--color-accent-hover);
}

.btn-success {
    background: #10b981;
}

.btn-success:hover {
    background: #059669;
}

.btn-danger {
    background: #ef4444;
}

.btn-danger:hover {
    background: #dc2626;
}

.table-container {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: var(--color-bg);
}

.data-table th {
    padding: var(--spacing-sm) var(--spacing-md);
    text-align: left;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
    border-bottom: 1px solid var(--color-border);
}

.data-table td {
    padding: var(--spacing-sm) var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
    font-size: 0.9375rem;
}

.data-table tbody tr:hover {
    background: var(--color-bg);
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

.status-badge.approved {
    background: #dcfce7;
    color: #166534;
}

.status-badge.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.status-badge.preauthorized {
    background: #dbeafe;
    color: #1e40af;
}

.status-badge.paid {
    background: #dcfce7;
    color: #166534;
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
    padding: 0.5rem 0.75rem;
    font-size: 0.75rem;
}

.empty-state {
    text-align: center;
    padding: var(--spacing-2xl);
    color: var(--color-text-secondary);
}

.alert {
    padding: var(--spacing-md);
    border-radius: var(--radius-md);
    margin-bottom: var(--spacing-lg);
}

.alert-success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}
</style>

<div class="cantina-container">
    <div class="max-w-7xl mx-auto">
        <!-- Navigation Menu -->
        <?php include 'views/wine-collection-nav.php'; ?>
        
        <div class="page-header">
        <h1 class="page-title">Ordini Collezione</h1>
        <p class="page-subtitle">Gestione e approvazione ordini collezione vini</p>
    </div>
    
    <?php if (isset($success_message)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
    </div>
    <?php endif; ?>
    
    <!-- Statistiche -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Ordini Totali</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">In Attesa</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #3b82f6;"><?php echo $stats['preauthorized']; ?></div>
            <div class="stat-label">Preautorizzati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['approved']; ?></div>
            <div class="stat-label">Approvati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['paid']; ?></div>
            <div class="stat-label">Pagati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #3b82f6;"><?php echo $stats['shipped']; ?></div>
            <div class="stat-label">Spediti</div>
        </div>
    </div>
    
    <!-- Filtri -->
    <div class="filters-card">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label class="filter-label" for="search">Cerca</label>
                <input type="text" id="search" name="search" class="filter-input" placeholder="Numero ordine, email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="status">Stato</label>
                <select id="status" name="status" class="filter-select">
                    <option value="">Tutti</option>
                    <option value="pending" <?php echo ($filters['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                    <option value="approved" <?php echo ($filters['status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approvato</option>
                    <option value="rejected" <?php echo ($filters['status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rifiutato</option>
                    <option value="shipped" <?php echo ($filters['status'] ?? '') === 'shipped' ? 'selected' : ''; ?>>Spedito</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="payment_status">Pagamento</label>
                <select id="payment_status" name="payment_status" class="filter-select">
                    <option value="">Tutti</option>
                    <option value="unpaid" <?php echo ($filters['payment_status'] ?? '') === 'unpaid' ? 'selected' : ''; ?>>Non pagato</option>
                    <option value="preauthorized" <?php echo ($filters['payment_status'] ?? '') === 'preauthorized' ? 'selected' : ''; ?>>Preautorizzato</option>
                    <option value="paid" <?php echo ($filters['payment_status'] ?? '') === 'paid' ? 'selected' : ''; ?>>Pagato</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="date_from">Da</label>
                <input type="date" id="date_from" name="date_from" class="filter-input" value="<?php echo htmlspecialchars($filters['date_from'] ?? ''); ?>">
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="date_to">A</label>
                <input type="date" id="date_to" name="date_to" class="filter-input" value="<?php echo htmlspecialchars($filters['date_to'] ?? ''); ?>">
            </div>
            
            <div class="filter-group">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-search"></i>
                    <span>Filtra</span>
                </button>
            </div>
        </form>
    </div>
    
    <!-- Tabella Ordini -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Numero Ordine</th>
                    <th>Cliente</th>
                    <th>Vino</th>
                    <th>Quantità</th>
                    <th>Stato</th>
                    <th>Pagamento</th>
                    <th>Totale</th>
                    <th>Data</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="9" class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Nessun ordine trovato</h3>
                        <p>Prova a modificare i filtri di ricerca</p>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                    <td>
                        <?php echo htmlspecialchars(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')); ?><br>
                        <small style="color: var(--color-text-secondary);"><?php echo htmlspecialchars($order['email'] ?? ''); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?><br>
                        <small style="color: var(--color-text-secondary);"><?php echo htmlspecialchars($order['vintage'] ?? ''); ?> - <?php echo htmlspecialchars($order['format'] ?? ''); ?></small>
                    </td>
                    <td><?php echo $order['quantity']; ?></td>
                    <td>
                        <span class="status-badge <?php echo htmlspecialchars($order['status'] ?? 'pending'); ?>">
                            <?php
                            $status_labels = [
                                'pending' => 'In attesa',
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
                    </td>
                    <td>
                        <span class="status-badge <?php echo htmlspecialchars($order['payment_status'] ?? 'unpaid'); ?>">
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
                    </td>
                    <td><strong>€<?php echo number_format($order['final_amount'], 2); ?></strong></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                    <td>
                        <div class="order-actions">
                            <?php if ($order['status'] === 'pending'): ?>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Approvare questo ordine?');">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <button type="submit" class="btn-success btn-sm" title="Approva">
                                    <i class="fas fa-check"></i>
                                </button>
                            </form>
                            <button class="btn-danger btn-sm" onclick="rejectOrder(<?php echo $order['id']; ?>)" title="Rifiuta">
                                <i class="fas fa-times"></i>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] === 'approved' && $order['payment_status'] === 'preauthorized'): ?>
                            <button class="btn-primary btn-sm" onclick="capturePayment(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['order_number']); ?>')" title="Riscuoti pagamento">
                                <i class="fas fa-money-bill-wave"></i>
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] === 'approved' && $order['payment_status'] === 'paid' && empty($order['shipped_at'])): ?>
                            <button class="btn-primary btn-sm" onclick="addShipping(<?php echo $order['id']; ?>)" title="Aggiungi spedizione">
                                <i class="fas fa-truck"></i>
                            </button>
                            <?php endif; ?>
                            
                            <a href="collection-order-details.php?id=<?php echo $order['id']; ?>" class="btn-secondary btn-sm" title="Dettagli">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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

function rejectOrder(orderId) {
    const reason = prompt('Motivo del rifiuto (opzionale):');
    if (reason !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="order_id" value="${orderId}">
            <input type="hidden" name="rejection_reason" value="${reason}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function addShipping(orderId) {
    const trackingUrl = prompt('URL tracking spedizione (opzionale):');
    if (trackingUrl !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_shipping">
            <input type="hidden" name="order_id" value="${orderId}">
            <input type="hidden" name="tracking_url" value="${trackingUrl}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

</script>

    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>

