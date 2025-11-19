<?php
session_start();
require_once __DIR__ . '/models/AdminAuth.php';
require_once __DIR__ . '/models/GiftOrderModel.php';

// Verifica autenticazione admin
$adminAuth = new AdminAuth();
if (!$adminAuth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$giftOrderModel = new GiftOrderModel();

// Gestione azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $orderId = (int)$_POST['order_id'];
    
    switch ($_POST['action']) {
        case 'update_status':
            $status = $_POST['status'];
            $notes = $_POST['admin_notes'] ?? '';
            $giftOrderModel->updateOrderStatus($orderId, $status, $notes);
            $success_message = "Status ordine aggiornato con successo";
            break;
    }
}

// Filtri
$filters = [];
if (isset($_GET['status'])) {
    $filters['status'] = $_GET['status'];
}
if (isset($_GET['payment_status'])) {
    $filters['payment_status'] = $_GET['payment_status'];
}

// Recupera ordini
$orders = $giftOrderModel->getOrders($filters);
$stats = $giftOrderModel->getOrderStats();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Ordini Regalo - Admin</title>
    <link rel="stylesheet" href="assets/css/admin-main.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow-soft);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent-gold);
        }
        
        .stat-label {
            color: var(--text-light);
            margin-top: 0.5rem;
        }
        
        .filters {
            background: var(--white);
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: var(--shadow-soft);
            margin-bottom: 2rem;
        }
        
        .filters form {
            display: flex;
            gap: 1rem;
            align-items: end;
            flex-wrap: wrap;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            min-width: 150px;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        
        .form-group select {
            padding: 0.5rem;
            border: 1px solid var(--border-light);
            border-radius: 4px;
        }
        
        .orders-table {
            background: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow-soft);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            background: var(--primary-beige);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #d1ecf1; color: #0c5460; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d1ecf1; color: #0c5460; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .payment-paid { background: #d4edda; color: #155724; }
        .payment-pending { background: #fff3cd; color: #856404; }
        .payment-failed { background: #f8d7da; color: #721c24; }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-primary { background: var(--accent-gold); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.8rem; }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background: var(--white);
            margin: 5% auto;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .close {
            font-size: 1.5rem;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'views/layouts/header.php'; ?>
    
    <div class="admin-container">
        <h1>Gestione Ordini Regalo</h1>
        
        <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <!-- Statistiche -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Totale Ordini</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['paid_orders']; ?></div>
                <div class="stat-label">Pagati</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                <div class="stat-label">In Attesa</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">€<?php echo number_format($stats['total_revenue'], 2, ',', '.'); ?></div>
                <div class="stat-label">Fatturato</div>
            </div>
        </div>
        
        <!-- Filtri -->
        <div class="filters">
            <form method="GET">
                <div class="form-group">
                    <label>Status Ordine</label>
                    <select name="status">
                        <option value="">Tutti</option>
                        <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                        <option value="processing" <?php echo ($_GET['status'] ?? '') === 'processing' ? 'selected' : ''; ?>>In Elaborazione</option>
                        <option value="shipped" <?php echo ($_GET['status'] ?? '') === 'shipped' ? 'selected' : ''; ?>>Spedito</option>
                        <option value="delivered" <?php echo ($_GET['status'] ?? '') === 'delivered' ? 'selected' : ''; ?>>Consegnato</option>
                        <option value="cancelled" <?php echo ($_GET['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Cancellato</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status Pagamento</label>
                    <select name="payment_status">
                        <option value="">Tutti</option>
                        <option value="pending" <?php echo ($_GET['payment_status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                        <option value="paid" <?php echo ($_GET['payment_status'] ?? '') === 'paid' ? 'selected' : ''; ?>>Pagato</option>
                        <option value="failed" <?php echo ($_GET['payment_status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Fallito</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filtra</button>
                <a href="gift-orders.php" class="btn btn-secondary">Reset</a>
            </form>
        </div>
        
        <!-- Tabella Ordini -->
        <div class="orders-table">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Cliente</th>
                        <th>Annata</th>
                        <th>Dedica</th>
                        <th>Importo</th>
                        <th>Status</th>
                        <th>Pagamento</th>
                        <th>Data</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <?php echo htmlspecialchars($order['user_first_name'] . ' ' . $order['user_last_name']); ?><br>
                            <small><?php echo htmlspecialchars($order['user_email']); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars($order['vintage']); ?></td>
                        <td>
                            <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                "<?php echo htmlspecialchars($order['dedication']); ?>"
                            </div>
                        </td>
                        <td>€<?php echo number_format($order['total_amount'], 2, ',', '.'); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $order['order_status']; ?>">
                                <?php echo ucfirst($order['order_status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge payment-<?php echo $order['payment_status']; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="openOrderModal(<?php echo $order['id']; ?>)">
                                Gestisci
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal Gestione Ordine -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Gestisci Ordine</h3>
                <span class="close" onclick="closeOrderModal()">&times;</span>
            </div>
            <form method="POST" id="orderForm">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="modal_order_id">
                
                <div class="form-group">
                    <label>Status Ordine</label>
                    <select name="status" id="modal_status" required>
                        <option value="pending">In Attesa</option>
                        <option value="processing">In Elaborazione</option>
                        <option value="shipped">Spedito</option>
                        <option value="delivered">Consegnato</option>
                        <option value="cancelled">Cancellato</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Note Admin</label>
                    <textarea name="admin_notes" id="modal_notes" rows="4" style="width: 100%; padding: 0.5rem; border: 1px solid var(--border-light); border-radius: 4px;"></textarea>
                </div>
                
                <div style="text-align: right; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" onclick="closeOrderModal()">Annulla</button>
                    <button type="submit" class="btn btn-primary">Salva</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openOrderModal(orderId) {
            // Qui potresti caricare i dettagli dell'ordine via AJAX
            document.getElementById('modal_order_id').value = orderId;
            document.getElementById('orderModal').style.display = 'block';
        }
        
        function closeOrderModal() {
            document.getElementById('orderModal').style.display = 'none';
        }
        
        // Chiudi modal cliccando fuori
        window.onclick = function(event) {
            const modal = document.getElementById('orderModal');
            if (event.target === modal) {
                closeOrderModal();
            }
        }
    </script>
</body>
</html>
