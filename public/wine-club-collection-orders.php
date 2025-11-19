<?php
/**
 * Wine Club Collection Orders - I Miei Acquisti Collezione
 * Pagina per visualizzare gli ordini collezione dell'utente
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/admin/models/CollectionOrderModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

if (!$is_logged_in || !$current_user) {
    header('Location: login.php');
    exit;
}

// Verifica membro Wine Club
$is_wine_club_member = isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

if (!$is_wine_club_member) {
    header('Location: wine-club-collection.php');
    exit;
}

// Ottieni ordini utente
$orders = CollectionOrderModel::getAllOrders(['user_id' => $current_user['id']]);

$page_title = 'I Miei Acquisti Collezione - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<style>
:root {
    --luxury-gold: #C9A961;
    --luxury-text: #2C2C2C;
    --text-muted: #86868b;
    --border-color: #e5e7eb;
}

.orders-container {
    max-width: 1200px;
    margin: 10rem auto 0;
    padding: 2rem 1rem;
}

.page-header {
    margin-bottom: 2rem;
}

.page-title {
    font-size: 2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #1d1d1f;
    text-shadow: none;
}

.page-subtitle {
    color: #86868b;
    font-size: 1rem;
    text-shadow: none;
}

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.order-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    border: 1px solid #e5e7eb;
    transition: all 0.2s;
}

.order-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e5e7eb;
}

.order-number {
    font-size: 1.125rem;
    font-weight: 600;
    color: #1d1d1f;
    text-shadow: none;
}

.order-date {
    color: #86868b;
    font-size: 0.875rem;
}

.order-content {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 1.5rem;
    margin-bottom: 1rem;
    align-items: start;
}

.wine-image {
    display: none;
}

.wine-image img {
    display: none;
}

.wine-info {
    flex: 1;
}

.wine-info h3 {
    font-size: 1.125rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #1d1d1f;
    text-shadow: none;
}

.wine-details {
    font-size: 0.875rem;
    color: #86868b;
    margin-bottom: 0.5rem;
    line-height: 1.6;
}

.order-amount {
    text-align: right;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    justify-content: center;
}

.order-amount .amount {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--luxury-gold);
    text-shadow: none;
    margin-bottom: 0.25rem;
}

.order-amount .quantity {
    font-size: 0.875rem;
    color: #86868b;
}

.order-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1rem;
    border-top: 1px solid #e5e7eb;
}

.status-badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: 6px;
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

.status-badge.delivered {
    background: #dcfce7;
    color: #166534;
}

.status-badge.rejected {
    background: #fee2e2;
    color: #991b1b;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.empty-state i {
    font-size: 4rem;
    color: #d1d5db;
    margin-bottom: 1rem;
}

.empty-state h3 {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: #1d1d1f;
    text-shadow: none;
}

.empty-state p {
    color: #86868b;
    margin-bottom: 1.5rem;
}

.back-button {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--luxury-text);
    text-decoration: none;
    margin-bottom: 2rem;
    font-weight: 500;
    padding: 0.75rem 1.5rem;
    background: white;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    transition: all 0.2s;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.back-button:hover {
    color: var(--luxury-gold);
    border-color: var(--luxury-gold);
    background: #fafafa;
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}

.btn-primary {
    display: inline-block;
    padding: 0.5rem 1rem;
    background: var(--luxury-gold);
    color: white;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: background 0.2s;
    font-size: 0.875rem;
}

.btn-primary:hover {
    background: #A39067;
}

/* Rimuovi tutte le ombre dal testo */
.orders-container * {
    text-shadow: none !important;
}

@media (max-width: 768px) {
    .orders-container {
        margin-top: 4rem;
        padding: 1rem 0.75rem;
    }
    
    .page-header {
        margin-bottom: 1.5rem;
    }
    
    .page-header > div {
        flex-direction: column-reverse !important;
        gap: 1rem !important;
    }
    
    .page-title {
        font-size: 1.5rem;
    }
    
    .back-button {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }
    
    .btn-primary {
        padding: 0.5rem 1rem !important;
        font-size: 0.875rem !important;
        width: 100%;
        justify-content: center;
    }
    
    .order-card {
        padding: 1rem;
    }
    
    .wine-info h3 {
        font-size: 0.95rem;
    }
    
    .wine-details {
        font-size: 0.8rem;
    }
    
    .order-content {
        grid-template-columns: 1fr;
        gap: 0.75rem;
    }
    
    .order-amount {
        text-align: left;
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
        margin-top: 0.75rem;
        padding-top: 0.75rem;
        border-top: 1px solid #e5e7eb;
    }
    
    .order-amount .amount {
        font-size: 1.25rem;
        margin-bottom: 0;
    }
    
    .order-amount .quantity {
        order: -1;
    }
    
    .order-header {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .order-number {
        font-size: 1rem;
    }
    
    .order-date {
        font-size: 0.8rem;
    }
    
    .order-footer {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .order-footer > div:first-child {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .order-footer > div:last-child {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .order-footer .btn-primary {
        width: 100%;
        justify-content: center;
    }
    
    .status-badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.5rem;
    }
    
    .empty-state {
        padding: 2rem 1rem;
    }
    
    .empty-state i {
        font-size: 3rem;
    }
    
    .empty-state h3 {
        font-size: 1.125rem;
    }
}
</style>

<div class="orders-container">
    <div class="page-header">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
            <div>
                <h1 class="page-title">I Miei Acquisti della Collezione</h1>
                <p class="page-subtitle">Visualizza lo stato dei tuoi ordini della collezione esclusiva</p>
            </div>
            <a href="wine-club-collection.php" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Torna alla Collezione
            </a>
        </div>
    </div>
    
    <?php if (empty($orders)): ?>
    <div class="empty-state">
        <i class="fas fa-inbox"></i>
        <h3>Nessun ordine trovato</h3>
        <p>Non hai ancora effettuato ordini dalla collezione esclusiva.</p>
        <a href="wine-club-collection.php" class="btn-primary">Esplora la Collezione</a>
    </div>
    <?php else: ?>
    <div class="orders-list">
        <?php foreach ($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div>
                    <div class="order-number"><?php echo htmlspecialchars($order['order_number']); ?></div>
                    <div class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                </div>
            </div>
            
            <div class="order-content">
                <div class="wine-image">
                    <?php if (!empty($order['image_path']) && file_exists(BASEPATH . '/' . $order['image_path'])): ?>
                    <img src="<?php echo BASE_URL . '/' . $order['image_path']; ?>" alt="<?php echo htmlspecialchars($order['wine_name'] ?? ''); ?>">
                    <?php else: ?>
                    <i class="fas fa-wine-bottle" style="font-size: 2rem; color: #d1d5db;"></i>
                    <?php endif; ?>
                </div>
                
                <div class="wine-info">
                    <h3><?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?></h3>
                    <div class="wine-details">
                        <?php echo htmlspecialchars($order['vintage'] ?? ''); ?> - <?php echo htmlspecialchars($order['format'] ?? ''); ?>
                    </div>
                    <?php if (!empty($order['customer_notes'])): ?>
                    <div class="wine-details" style="font-style: italic; margin-top: 0.5rem;">
                        Note: <?php echo htmlspecialchars($order['customer_notes']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="order-amount">
                    <div class="amount">€<?php echo number_format($order['final_amount'], 2); ?></div>
                    <div class="quantity"><?php echo $order['quantity']; ?> bottiglie</div>
                </div>
            </div>
            
            <div class="order-footer">
                <div>
                    <span class="status-badge <?php echo htmlspecialchars($order['status'] ?? 'pending'); ?>">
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
                    <?php if ($order['payment_status'] === 'preauthorized'): ?>
                    <span class="status-badge preauthorized" style="margin-left: 0.5rem;">
                        Preautorizzato
                    </span>
                    <?php elseif ($order['payment_status'] === 'paid'): ?>
                    <span class="status-badge paid" style="margin-left: 0.5rem;">
                        Pagato
                    </span>
                    <?php endif; ?>
                </div>
                
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                    <a href="collection-order-details.php?id=<?php echo $order['id']; ?>" class="btn-primary" style="font-size: 0.875rem; padding: 0.5rem 1rem; text-decoration: none;">
                        <i class="fas fa-eye"></i> Dettagli
                    </a>
                    <?php if (!empty($order['tracking_url'])): ?>
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="btn-primary" style="font-size: 0.875rem; padding: 0.5rem 1rem; text-decoration: none; background: #3B82F6;">
                        <i class="fas fa-truck"></i> Traccia Spedizione
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($order['status'] === 'approved' && $order['payment_status'] === 'preauthorized'): ?>
            <div style="margin-top: 1rem; padding: 1rem; background: #dbeafe; border-radius: 8px; border-left: 4px solid #1e40af;">
                <p style="margin: 0; color: #1e40af; font-size: 0.875rem;">
                    <i class="fas fa-info-circle"></i> Il pagamento è stato preautorizzato. Verrà riscosso dopo l'approvazione della cantina.
                </p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

