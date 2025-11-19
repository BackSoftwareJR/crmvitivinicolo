<?php
/**
 * My Gifts
 * 
 * Pagina per visualizzare i regali dell'utente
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

// Carica il modello
require_once BASEPATH . '/admin/models/MagnumGiftModel.php';

// Ottieni gli ordini dell'utente
$orders = [];
if ($is_logged_in && $current_user) {
    // Se loggato, cerca per user_id E per email (per trovare ordini creati prima del login)
    $user_id_orders = MagnumGiftModel::getUserOrders($current_user['id']);
    $email_orders = [];
    
    // Cerca anche per email per trovare ordini creati senza login
    if (!empty($current_user['email'])) {
        $sql = "SELECT * FROM magnum_gift_orders 
                WHERE user_email = ? 
                ORDER BY created_at DESC";
        $result = db_prepared_query($sql, 's', [strtolower($current_user['email'])]);
        if ($result && $result->num_rows > 0) {
            $email_orders = $result->fetch_all(MYSQLI_ASSOC);
        }
    }
    
    // Unisci i risultati e rimuovi duplicati
    $all_orders = array_merge($user_id_orders, $email_orders);
    $order_ids = [];
    $orders = [];
    foreach ($all_orders as $order) {
        if (!in_array($order['id'], $order_ids)) {
            $order_ids[] = $order['id'];
            $orders[] = $order;
        }
    }
    
    // Ordina per data creazione decrescente
    usort($orders, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
} else {
    // Se non loggato, cerca per email dalla sessione o parametro
    $email = $_GET['email'] ?? $_SESSION['magnum_order_email'] ?? '';
    if (!empty($email)) {
        $sql = "SELECT * FROM magnum_gift_orders 
                WHERE LOWER(user_email) = LOWER(?) 
                ORDER BY created_at DESC";
        $result = db_prepared_query($sql, 's', [$email]);
        if ($result && $result->num_rows > 0) {
            $orders = $result->fetch_all(MYSQLI_ASSOC);
        }
    }
}

// La visualizzazione dettagli è ora gestita da magnum-gift-order-details.php

// Titolo della pagina
$page_title = 'I miei regali - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS My Orders (riutilizziamo lo stesso CSS) -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-myorders.css?v=<?php echo time(); ?>">

<!-- My Gifts -->
<section class="my-orders-section">
    <div class="orders-container">
        
        <!-- Header -->
        <div class="orders-header">
            <div class="header-title-row">
                <h1>I miei regali</h1>
                <a href="wine-club-gifts.php" class="btn-back-to-shop">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Crea un nuovo regalo
                </a>
            </div>
            <p class="header-subtitle">Visualizza e gestisci i tuoi regali personalizzati</p>
        </div>
        
        <!-- Lista Ordini -->
        <div class="orders-list">
            <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <div class="empty-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M20 7h-4M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M4 7h16M4 7v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7M4 7l2-4h12l2 4"></path>
                    </svg>
                </div>
                <h2>Nessun regalo trovato</h2>
                <p>Non hai ancora creato regali personalizzati.</p>
                <a href="wine-club-gifts.php" class="btn-primary">Crea il tuo primo regalo</a>
            </div>
            <?php else: ?>
            <?php foreach ($orders as $order): 
                // Calcola stato temporale se spedito
                $temporal_status = null;
                if (!empty($order['shipping_date'])) {
                    $temporal_status = MagnumGiftModel::getOrderTemporalStatus($order);
                }
            ?>
            <div class="order-card">
                <div class="order-card-top">
                    <div class="order-header-left">
                        <div class="order-date-label">Ordine effettuato il</div>
                        <div class="order-date-value"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></div>
                    </div>
                    <div class="order-header-right">
                        <div class="order-number-label">Numero ordine:</div>
                        <div class="order-number-value"><?php echo htmlspecialchars($order['order_number']); ?></div>
                    </div>
                </div>
                
                <div class="order-card-main">
                    <div class="order-status-section">
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php 
                            $status_labels = [
                                'pending' => 'In elaborazione',
                                'processing' => 'In preparazione',
                                'shipped' => 'Spedito',
                                'delivered' => 'Consegnato',
                                'cancelled' => 'Annullato'
                            ];
                            echo $status_labels[$order['status']] ?? $order['status'];
                            ?>
                        </span>
                        <div class="payment-status">
                            <span class="payment-label">Pagamento:</span>
                            <span class="payment-value payment-status-<?php echo $order['payment_status']; ?>">
                                <?php 
                                if ($order['payment_status'] === 'paid') {
                                    echo 'Pagato';
                                } else {
                                    echo 'In attesa';
                                }
                                ?>
                            </span>
                        </div>
                        <?php if ($temporal_status): ?>
                        <div style="margin-top: 0.75rem; padding: 0.75rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-sm, 8px); font-size: 0.875rem; color: var(--text-dark, #1a1a1a); line-height: 1.5;">
                            <?php echo htmlspecialchars($temporal_status['message']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-items-preview">
                        <div class="order-item-preview">
                            <div class="magnum-preview-icon" style="width: 60px; height: 60px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M20 7h-4M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M4 7h16M4 7v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7M4 7l2-4h12l2 4"></path>
                                </svg>
                            </div>
                            <div class="item-preview-info">
                                <div class="item-preview-name"><?php 
                                    // Determina il tipo di regalo
                                    $gift_type = $order['gift_type'] ?? 'magnum';
                                    $gift_type_names = [
                                        'magnum' => 'Barolo Magnum Personalizzato',
                                        'barolo_docg' => 'Barolo DOCG Etichetta Personalizzata'
                                    ];
                                    $gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';
                                    echo htmlspecialchars($gift_type_name);
                                ?></div>
                                <div class="item-preview-details">
                                    <?php if ($gift_type !== 'barolo_docg'): ?>
                                    <span>Annata <?php echo htmlspecialchars($order['vintage']); ?></span>
                                    <span>•</span>
                                    <?php endif; ?>
                                    <span>Dedica: "<?php echo htmlspecialchars(substr($order['dedication'], 0, 30)) . (strlen($order['dedication']) > 30 ? '...' : ''); ?>"</span>
                                    <?php if ($order['is_gift']): ?>
                                    <span>• Regalo</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-total-section">
                        <div class="order-total-label">Totale ordine:</div>
                        <div class="order-total-value">€<?php echo number_format($order['total_amount'], 2); ?></div>
                    </div>
                </div>
                
                <div class="order-card-actions">
                    <a href="magnum-gift-order-details.php?id=<?php echo $order['id']; ?><?php echo !$is_logged_in && !empty($order['user_email']) ? '&email=' . urlencode($order['user_email']) : ''; ?>" class="btn-action-primary">
                        Visualizza dettagli regalo
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

