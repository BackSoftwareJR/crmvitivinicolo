<?php
/**
 * Wine Club Orders
 * 
 * Pagina per visualizzare gli ordini dell'utente Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è iscritto al wine club e approvato
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Carica il modello
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni gli ordini dell'utente
$orders = [];
if ($is_wine_club_member) {
    $orders = WineClubShopModel::getUserOrders($current_user['id']);
}

// Titolo della pagina
$page_title = 'I miei ordini - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Wine Club Orders -->
<section class="wine-orders">
    <div class="orders-container">
        
        <?php if (!$is_wine_club_member): ?>
        <!-- Accesso negato -->
        <div class="orders-denied">
            <div class="denied-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <circle cx="12" cy="16" r="1"></circle>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h2>Accesso riservato</h2>
            <p>Questa sezione è riservata ai membri del Wine Club.<br>Iscriviti gratuitamente per accedere ai tuoi ordini.</p>
            <a href="wine-club.php" class="btn-primary">ENTRA NEL CLUB</a>
        </div>
        
        <?php elseif (empty($orders)): ?>
        <!-- Nessun ordine -->
        <div class="orders-empty">
            <div class="empty-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="m1 1 4 4 13 0 4-4"></path>
                </svg>
            </div>
            <h2>Nessun ordine trovato</h2>
            <p>Non hai ancora effettuato ordini nel nostro shop riservato.<br>Esplora la nostra selezione esclusiva.</p>
            <a href="wine-club-shop.php" class="btn-primary">VAI ALLO SHOP</a>
        </div>
        
        <?php else: ?>
        <!-- Lista ordini -->
        <div class="orders-content">
            <div class="orders-header">
                <h1>I miei ordini</h1>
                <p>Gestisci e monitora i tuoi acquisti riservati</p>
            </div>
            
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-info">
                            <h3>Ordine #<?php echo htmlspecialchars($order['order_number']); ?></h3>
                            <p class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="order-status">
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'In elaborazione',
                                    'confirmed' => 'Confermato',
                                    'processing' => 'In preparazione',
                                    'shipped' => 'Spedito',
                                    'delivered' => 'Consegnato',
                                    'cancelled' => 'Annullato'
                                ];
                                echo $status_labels[$order['status']] ?? $order['status'];
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="order-details">
                        <div class="order-items">
                            <?php 
                            $order_items = WineClubShopModel::getOrderItems($order['id']);
                            foreach ($order_items as $item): 
                            ?>
                            <div class="order-item">
                                <div class="item-info">
                                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                                    <p><?php echo $item['vintage_year']; ?> - <?php echo $item['format']; ?></p>
                                </div>
                                <div class="item-quantity">
                                    <span><?php echo $item['quantity']; ?>x</span>
                                </div>
                                <div class="item-price">
                                    <span>€<?php echo number_format($item['total_price'], 2); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-totals">
                            <div class="total-row">
                                <span>Subtotale:</span>
                                <span>€<?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            
                            <?php if ($order['shipping_cost'] > 0): ?>
                            <div class="total-row">
                                <span>Spedizione:</span>
                                <span>€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                            </div>
                            <?php else: ?>
                            <div class="total-row">
                                <span>Spedizione:</span>
                                <span class="free-shipping">Gratuita</span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($order['discount_amount'] > 0): ?>
                            <div class="total-row discount">
                                <span>Sconto:</span>
                                <span>-€<?php echo number_format($order['discount_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="total-row final">
                                <span>Totale:</span>
                                <span>€<?php echo number_format($order['final_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-actions">
                        <a href="wine-club-order-details.php?order_id=<?php echo $order['id']; ?>" class="btn-secondary">
                            Dettagli ordine
                        </a>
                        
                        <?php if ($order['status'] === 'pending'): ?>
                        <button class="btn-danger" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                            Annulla ordine
                        </button>
                        <?php endif; ?>
                        
                        <button class="btn-secondary" onclick="printOrder(<?php echo $order['id']; ?>)">
                            Stampa ordine
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
/* =====================================================
   WINE ORDERS STYLES
   ===================================================== */
.wine-orders {
    padding: 80px 0;
    background: var(--background);
    min-height: 100vh;
}

.orders-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 20px;
}

.orders-denied,
.orders-empty {
    text-align: center;
    padding: 120px 20px;
    background: var(--white);
    border-radius: 12px;
    box-shadow: var(--shadow);
}

.denied-icon,
.empty-icon {
    margin-bottom: 30px;
    color: var(--text-light);
}

.orders-denied h2,
.orders-empty h2 {
    font-size: 2rem;
    font-weight: 300;
    color: var(--primary-color);
    margin-bottom: 20px;
}

.orders-denied p,
.orders-empty p {
    font-size: 1.1rem;
    line-height: 1.6;
    color: var(--text-secondary);
    margin-bottom: 30px;
}

.orders-content {
    background: var(--white);
    border-radius: 12px;
    box-shadow: var(--shadow);
    overflow: hidden;
}

.orders-header {
    padding: 40px 40px 20px;
    border-bottom: 1px solid var(--border);
    text-align: center;
}

.orders-header h1 {
    font-size: 2.5rem;
    font-weight: 300;
    color: var(--primary-color);
    margin: 0 0 10px;
}

.orders-header p {
    color: var(--text-secondary);
    font-size: 1.1rem;
    margin: 0;
}

.orders-list {
    padding: 40px;
}

.order-card {
    border: 1px solid var(--border);
    border-radius: 12px;
    margin-bottom: 30px;
    overflow: hidden;
    transition: var(--transition);
}

.order-card:hover {
    box-shadow: var(--shadow-hover);
    border-color: var(--secondary-color);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 25px 30px;
    background: var(--background);
    border-bottom: 1px solid var(--border);
}

.order-info h3 {
    font-size: 1.3rem;
    font-weight: 500;
    color: var(--primary-color);
    margin: 0 0 5px;
}

.order-date {
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin: 0;
}

.status-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-pending { background: #f39c12; color: white; }
.status-confirmed { background: #27ae60; color: white; }
.status-processing { background: #3498db; color: white; }
.status-shipped { background: #9b59b6; color: white; }
.status-delivered { background: #27ae60; color: white; }
.status-cancelled { background: #e74c3c; color: white; }

.order-details {
    padding: 30px;
}

.order-items {
    margin-bottom: 25px;
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid var(--border);
}

.order-item:last-child {
    border-bottom: none;
}

.item-info h4 {
    font-size: 1rem;
    font-weight: 500;
    color: var(--primary-color);
    margin: 0 0 5px;
}

.item-info p {
    font-size: 0.9rem;
    color: var(--text-secondary);
    margin: 0;
}

.item-quantity,
.item-price {
    font-weight: 500;
    color: var(--primary-color);
}

.order-totals {
    background: var(--background);
    padding: 20px;
    border-radius: 8px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    font-size: 0.95rem;
}

.total-row:not(:last-child) {
    border-bottom: 1px solid var(--border);
}

.total-row.final {
    font-size: 1.2rem;
    font-weight: 600;
    padding-top: 15px;
    margin-top: 10px;
    border-top: 2px solid var(--secondary-color);
}

.free-shipping {
    color: var(--success);
    font-weight: 600;
}

.discount {
    color: var(--success);
}

.order-actions {
    display: flex;
    gap: 15px;
    padding: 25px 30px;
    background: var(--background);
    border-top: 1px solid var(--border);
    flex-wrap: wrap;
}

/* Pulsanti */
.btn-primary,
.btn-secondary,
.btn-danger {
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition);
    display: inline-block;
    text-align: center;
    border: none;
    cursor: pointer;
    font-size: 0.9rem;
}

.btn-primary {
    background: var(--primary-color);
    color: var(--white);
    border: 1px solid var(--primary-color);
}

.btn-primary:hover {
    background: var(--secondary-color);
    border-color: var(--secondary-color);
    transform: translateY(-2px);
}

.btn-secondary {
    background: var(--white);
    color: var(--primary-color);
    border: 1px solid var(--border);
}

.btn-secondary:hover {
    background: var(--background);
    border-color: var(--secondary-color);
}

.btn-danger {
    background: var(--error);
    color: var(--white);
    border: 1px solid var(--error);
}

.btn-danger:hover {
    background: #c0392b;
    border-color: #c0392b;
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 768px) {
    .orders-header {
        padding: 30px 20px 20px;
    }
    
    .orders-header h1 {
        font-size: 2rem;
    }
    
    .orders-list {
        padding: 20px;
    }
    
    .order-header {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .order-item {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    
    .item-quantity,
    .item-price {
        align-self: flex-end;
    }
    
    .order-actions {
        flex-direction: column;
    }
}

/* Variabili CSS */
:root {
    --primary-color: #2c2c2c;
    --secondary-color: #8b7355;
    --accent-color: #d4af37;
    --text-primary: #2c2c2c;
    --text-secondary: #666;
    --text-light: #999;
    --background: #fafafa;
    --white: #ffffff;
    --border: #e5e5e5;
    --success: #27ae60;
    --error: #e74c3c;
    --warning: #f39c12;
    --shadow: 0 2px 10px rgba(0,0,0,0.1);
    --shadow-hover: 0 4px 20px rgba(0,0,0,0.15);
    --transition: all 0.3s ease;
}
</style>

<script>
// Funzioni per gestire gli ordini
function cancelOrder(orderId) {
    if (confirm('Sei sicuro di voler annullare questo ordine?')) {
        // Implementa logica di annullamento
        console.log('Annulla ordine:', orderId);
        // Qui potresti fare una chiamata AJAX per annullare l'ordine
    }
}

function printOrder(orderId) {
    // Apri la pagina di stampa dell'ordine
    window.open(`wine-club-order-details.php?order_id=${orderId}&print=1`, '_blank');
}
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
