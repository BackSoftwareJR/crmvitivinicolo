<?php
/**
 * Gift Orders Management - Gestione Ordini Regali
 * Pagina per visualizzare, cercare e gestire gli ordini di regali personalizzati
 * Stile identico a wine-club-orders-management.php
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

// Gestione ricerca e filtri
$search = $_GET['search'] ?? '';
$filters = [
    'status' => $_GET['status'] ?? '',
    'payment_status' => $_GET['payment_status'] ?? '',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? ''
];

// Rimuovi filtri vuoti
$filters = array_filter($filters, function($value) {
    return $value !== '';
});

// Statistiche ordini dal database (tutti gli ordini, non solo quelli filtrati)
    $stats = [
    'total' => 0,
    'paid' => 0,
    'unpaid' => 0,
        'pending' => 0,
        'processing' => 0,
        'shipped' => 0,
    'delivered' => 0,
    'cancelled' => 0
];

try {
    $stats['total'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders")['count'] ?? 0;
    $stats['paid'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE payment_status = 'paid'")['count'] ?? 0;
    $stats['unpaid'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE payment_status IN ('pending', 'unpaid', 'failed')")['count'] ?? 0;
    $stats['pending'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE status = 'pending'")['count'] ?? 0;
    $stats['processing'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE status = 'processing'")['count'] ?? 0;
    $stats['shipped'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE status = 'shipped'")['count'] ?? 0;
    $stats['delivered'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE status = 'delivered'")['count'] ?? 0;
    $stats['cancelled'] = db_fetch_assoc("SELECT COUNT(*) as count FROM magnum_gift_orders WHERE status = 'cancelled'")['count'] ?? 0;
} catch (Exception $e) {
    log_error('Magnum Gift Orders Management - Errore statistiche', [
        'error' => $e->getMessage()
    ]);
}

// Recupera ordini
try {
    $orders = MagnumGiftModel::searchOrders($search, $filters);
    
    // Debug temporaneo - rimuovere in produzione
    if (DEBUG_MODE) {
        error_log('Magnum Orders Search - Search: ' . $search . ', Filters: ' . json_encode($filters) . ', Found: ' . count($orders));
    }
} catch (Exception $e) {
    log_error('Magnum Gift Orders Management - Errore ricerca ordini', [
        'error' => $e->getMessage(),
        'search' => $search,
        'filters' => $filters
    ]);
    $orders = [];
}

$page_title = 'Regali';
?>
<?php include 'views/layouts/cantina-header.php'; ?>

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

* {
    box-sizing: border-box;
}

body {
    background: var(--color-bg);
    color: var(--color-text);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.cantina-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: var(--spacing-lg);
}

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

/* Stats Grid */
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
    line-height: 1.2;
    }
    
.stat-label {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    font-weight: 500;
}

/* Filters */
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
.btn-primary {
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
    

/* Table */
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

/* Status Badges */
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
    background: #fef3c7;
    color: #92400e;
}

/* Evidenzia righe con status processing */
.data-table tbody tr[data-status="processing"] {
    background: #fef3c7 !important;
    border-left: 3px solid #f59e0b;
}

.data-table tbody tr[data-status="processing"]:hover {
    background: #fde68a !important;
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
    
/* Buttons */
.btn {
    padding: 0.5rem 0.75rem;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    }
    
.btn-secondary {
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    }
    
.btn-secondary:hover {
    background: var(--color-border);
    }
    
.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
    }
    
.btn-sm {
    padding: 0.5rem 0.75rem;
    font-size: 0.75rem;
    }
    
.order-actions {
    display: flex;
    gap: 0.5rem;
    }
    
/* Empty State */
.empty-state {
        text-align: center;
    padding: var(--spacing-2xl);
    color: var(--color-text-secondary);
        }
        
.empty-state i {
    font-size: 3rem;
    margin-bottom: var(--spacing-md);
    opacity: 0.5;
    }
    
.empty-state h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.empty-state p {
    color: var(--color-text-secondary);
    }
    
/* Modal */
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
        opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s, visibility 0.3s;
    }
    
    .modal.show {
    display: flex;
        align-items: center;
        justify-content: center;
    opacity: 1;
    visibility: visible;
    }
    
    .modal-content {
    background-color: var(--color-surface);
    margin: auto;
        padding: 0;
    border-radius: var(--radius-lg);
        width: 90%;
    max-width: 500px;
    box-shadow: var(--shadow-lg);
    animation: modalFadeIn 0.3s;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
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
    padding: var(--spacing-xs);
    width: 30px;
    height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    border-radius: var(--radius-sm);
    transition: var(--transition);
    }
    
.modal-close:hover {
    background-color: var(--color-bg);
    color: var(--color-text);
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
    
/* Responsive */
@media (max-width: 768px) {
    .cantina-container {
        padding: var(--spacing-md);
    }
    
    .page-title {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters-form {
        grid-template-columns: 1fr;
    }
    
    .table-container {
        overflow-x: auto;
    }
}

@media (max-width: 480px) {
    .cantina-container {
        padding: var(--spacing-sm);
    }
    
    .page-title {
        font-size: 1.75rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

/* Animazione pulse per badge */
@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="page-header">
        <h1 class="page-title">Gestione Ordini Regali</h1>
        <p class="page-subtitle">Visualizza e gestisci gli ordini di regali personalizzati</p>
    </div>

    <!-- Statistiche -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Ordini Totali</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['paid']; ?></div>
            <div class="stat-label">Pagati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #ef4444;"><?php echo $stats['unpaid']; ?></div>
            <div class="stat-label">Non Pagati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['pending']; ?></div>
            <div class="stat-label">In Attesa</div>
        </div>
        <div class="stat-card" style="position: relative;">
            <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['processing']; ?></div>
            <div class="stat-label">In Elaborazione</div>
            <?php if ($stats['processing'] > 0): ?>
            <span style="position: absolute; top: -8px; right: -8px; background: #f97316; color: white; font-size: 0.75rem; font-weight: bold; border-radius: 50%; height: 20px; width: 20px; display: flex; align-items: center; justify-content: center; animation: pulse 2s infinite;">
                <?php echo $stats['processing']; ?>
            </span>
            <?php endif; ?>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['shipped']; ?></div>
            <div class="stat-label">Spediti</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['delivered']; ?></div>
            <div class="stat-label">Consegnati</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #ef4444;"><?php echo $stats['cancelled']; ?></div>
            <div class="stat-label">Annullati</div>
        </div>
    </div>
    
    <!-- Filtri e Ricerca -->
    <div class="filters-card">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label class="filter-label" for="search">Cerca</label>
                <input type="text" id="search" name="search" class="filter-input" placeholder="Numero ordine, nome, email..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="status">Stato Ordine</label>
                <select id="status" name="status" class="filter-select">
                    <option value="">Tutti</option>
                    <option value="pending" <?php echo ($filters['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                    <option value="processing" <?php echo ($filters['status'] ?? '') === 'processing' ? 'selected' : ''; ?>>In elaborazione</option>
                    <option value="shipped" <?php echo ($filters['status'] ?? '') === 'shipped' ? 'selected' : ''; ?>>Spedito</option>
                    <option value="delivered" <?php echo ($filters['status'] ?? '') === 'delivered' ? 'selected' : ''; ?>>Consegnato</option>
                    <option value="cancelled" <?php echo ($filters['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Annullato</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label" for="payment_status">Stato Pagamento</label>
                <select id="payment_status" name="payment_status" class="filter-select">
                    <option value="">Tutti</option>
                    <option value="paid" <?php echo ($filters['payment_status'] ?? '') === 'paid' ? 'selected' : ''; ?>>Pagato</option>
                    <option value="unpaid" <?php echo ($filters['payment_status'] ?? '') === 'unpaid' ? 'selected' : ''; ?>>Non Pagato</option>
                    <option value="pending" <?php echo ($filters['payment_status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                    <option value="failed" <?php echo ($filters['payment_status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Fallito</option>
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
                    <th>Destinatario</th>
                    <th>Prodotto</th>
                    <th>Dedica</th>
                    <th>Totale</th>
                    <th>Stato</th>
                    <th>Pagamento</th>
                    <th>Data Ordine</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="10" class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Nessun ordine regalo trovato</h3>
                        <p>Prova a modificare i filtri di ricerca</p>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr data-status="<?php echo htmlspecialchars($order['status']); ?>">
                    <td>
                        <strong><?php echo htmlspecialchars($order['order_number']); ?></strong>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($order['user_first_name'] . ' ' . $order['user_last_name']); ?><br>
                        <small style="color: var(--color-text-secondary);"><?php echo htmlspecialchars($order['user_email']); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($order['shipping_name'] . ' ' . $order['shipping_surname']); ?>
                    </td>
                    <td>
                        <?php 
                        $gift_type = $order['gift_type'] ?? 'magnum';
                        $gift_type_names = [
                            'magnum' => 'Barolo Magnum',
                            'barolo_docg' => 'Barolo DOCG'
                        ];
                        $gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';
                        ?>
                        <strong><?php echo htmlspecialchars($gift_type_name); ?> Personalizzato</strong><br>
                        <?php if ($gift_type !== 'barolo_docg'): ?>
                        <small style="color: var(--color-text-secondary);">Annata <?php echo htmlspecialchars($order['vintage']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>"<?php echo htmlspecialchars(substr($order['dedication'], 0, 30)); ?><?php echo strlen($order['dedication']) > 30 ? '...' : ''; ?>"</td>
                    <td><strong>€<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                    <td>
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
                    </td>
                    <td>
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
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                    <td>
                        <div class="order-actions">
                            <button class="btn btn-secondary btn-sm" onclick="viewOrderDetails(<?php echo $order['id']; ?>)" title="Visualizza dettagli">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered' && empty($order['shipping_date'])): ?>
                            <button class="btn btn-primary btn-sm" onclick="addShipping(<?php echo $order['id']; ?>)" title="Aggiungi spedizione">
                                <i class="fas fa-truck"></i>
                            </button>
                            <?php endif; ?>
                            <?php if ($order['status'] !== 'cancelled'): ?>
                            <button class="btn btn-danger btn-sm" onclick="cancelOrder(<?php echo $order['id']; ?>)" title="Annulla ordine">
                                <i class="fas fa-times"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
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
                    <small style="color: var(--color-text-secondary); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        <strong>Con tracciamento:</strong> Inserisci il link di tracciamento<br>
                        <strong>Senza tracciamento:</strong> Segna come spedito senza link
                    </small>
                </div>
                <div class="filter-group" id="tracking_url_group" style="display: none;">
                    <label for="tracking_url">URL di Tracciamento *</label>
                    <input type="url" id="tracking_url" name="tracking_url" class="filter-input" placeholder="https://...">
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

function viewOrderDetails(orderId) {
    window.location.href = 'magnum-gift-order-details.php?id=' + orderId;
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
        alert('Errore durante il salvataggio della spedizione.');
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
    
    if (!confirm('Sei sicuro di voler annullare questo ordine? Questa azione è irreversibile.')) {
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
            reason: reason || 'Annullato dall\'amministratore'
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
        alert('Errore durante l\'annullamento dell\'ordine.');
    });
        }
        
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
        }
});
    </script>

<?php include 'views/layouts/footer.php'; ?>
