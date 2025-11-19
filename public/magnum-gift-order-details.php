<?php
/**
 * Gift Order Details - Dettaglio Ordine Regalo
 * Pagina per visualizzare i dettagli completi di un ordine regalo (lato utente)
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/admin/models/MagnumGiftModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Recupera ID ordine
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: magnum-my-gifts.php');
    exit;
}

// Recupera ordine
$order = MagnumGiftModel::getOrderById($order_id);

if (!$order) {
    header('Location: magnum-my-gifts.php?error=order_not_found');
    exit;
}

// Verifica che l'ordine appartenga all'utente
$can_view_order = false;
if ($is_logged_in && $current_user) {
    // Verifica per user_id
    if ($order['user_id'] == $current_user['id']) {
        $can_view_order = true;
    }
    // Verifica anche per email (per ordini creati prima del login)
    if (!$can_view_order && !empty($current_user['email']) && strtolower($order['user_email']) === strtolower($current_user['email'])) {
        $can_view_order = true;
    }
} else {
    // Se non loggato, verifica per email dalla sessione o parametro
    $email = $_GET['email'] ?? $_SESSION['magnum_order_email'] ?? '';
    if (!empty($email) && strtolower($order['user_email']) === strtolower($email)) {
        $can_view_order = true;
    }
}

if (!$can_view_order) {
    header('Location: magnum-my-gifts.php?error=unauthorized');
    exit;
}

// Determina il tipo di regalo per il titolo
$gift_type = $order['gift_type'] ?? 'magnum';
$gift_type_names = [
    'magnum' => 'Barolo Magnum',
    'barolo_docg' => 'Barolo DOCG'
];
$gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo';

$page_title = 'Dettaglio ' . $gift_type_name . ' ' . htmlspecialchars($order['order_number']) . ' - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS My Orders (stesso dello shop) -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-myorders.css?v=<?php echo time(); ?>">

<!-- My Orders -->
<section class="my-orders-section">
    <div class="orders-container" style="margin-top: 130px;">
        
        <!-- Dettaglio Ordine -->
        <div class="order-detail-view">
            <div class="detail-header">
                <a href="magnum-my-gifts.php<?php 
                    if (!$is_logged_in) {
                        $email = $_GET['email'] ?? $_SESSION['magnum_order_email'] ?? $order['user_email'] ?? '';
                        echo !empty($email) ? '?email=' . urlencode($email) : '';
                    }
                ?>" class="btn-back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Torna ai regali
                </a>
                <h2>Regalo <?php echo htmlspecialchars($order['order_number']); ?></h2>
            </div>
            
            <div class="detail-content">
                <!-- Info Ordine -->
                <div class="detail-section order-info-section">
                    <div class="order-info-header">
                        <div class="order-info-main">
                            <div class="order-info-item">
                                <span class="info-label">Numero ordine:</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                            </div>
                            <div class="order-info-item">
                                <span class="info-label">Data ordine:</span>
                                <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                        </div>
                        <div class="order-info-status">
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'In elaborazione',
                                    'processing' => 'In preparazione',
                                    'shipped' => 'Spedito',
                                    'delivered' => 'Consegnato',
                                    'cancelled' => 'Annullato'
                                ];
                                echo $status_labels[$order['status']] ?? ucfirst($order['status']);
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Dettagli Regalo -->
                <div class="detail-section products-section">
                    <h3>Dettagli Regalo</h3>
                    <div class="items-list">
                        <div class="item-row">
                            <div class="item-image-col">
                                <div class="item-detail-placeholder">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                        <path d="M20 7h-4M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2M4 7h16M4 7v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7M4 7l2-4h12l2 4"></path>
                                    </svg>
                                </div>
                            </div>
                            <div class="item-info-col">
                                <h4 class="item-name"><?php 
                                    // Determina il tipo di regalo
                                    $gift_type = $order['gift_type'] ?? 'magnum';
                                    $is_barolo_docg = ($gift_type === 'barolo_docg');
                                    $gift_type_names = [
                                        'magnum' => 'Barolo Magnum Personalizzato',
                                        'barolo_docg' => 'Barolo DOCG Etichetta Personalizzata'
                                    ];
                                    $gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';
                                    echo htmlspecialchars($gift_type_name);
                                ?></h4>
                                <div class="item-details">
                                    <?php if (!$is_barolo_docg): ?>
                                    <span>Annata <?php echo htmlspecialchars($order['vintage']); ?></span>
                                    <span>•</span>
                                    <?php endif; ?>
                                    <?php if ($order['is_gift']): ?>
                                    <span>Regalo</span>
                                    <?php else: ?>
                                    <span>Uso personale</span>
                                    <?php endif; ?>
                                    <?php if ($order['is_gift'] && !empty($order['gift_recipient_name'])): ?>
                                    <span>• Per <?php echo htmlspecialchars($order['gift_recipient_name'] . ' ' . $order['gift_recipient_surname']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($order['dedication'])): ?>
                                <div style="margin-top: 12px; padding: 12px; background: var(--background, #f8f9fa); border-left: 3px solid var(--primary-gold, #C9A961); border-radius: 4px; font-style: italic; color: var(--text-secondary, #666); font-size: 14px; line-height: 1.6;">
                                    "<?php echo htmlspecialchars($order['dedication']); ?>"
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($order['motivation'])): ?>
                                <div style="margin-top: 8px; font-size: 13px; color: var(--text-secondary, #666);">
                                    <strong>Motivazione:</strong> <?php echo htmlspecialchars($order['motivation']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="item-quantity-col">
                                <span class="quantity-label">Quantità:</span>
                                <span class="quantity-value">1</span>
                            </div>
                            <div class="item-price-col">
                                <?php if ($is_barolo_docg): ?>
                                <span class="price-label">Barolo DOCG + scatola:</span>
                                <span class="price-value">€<?php echo number_format($order['base_price'], 2); ?></span>
                                <?php else: ?>
                                <span class="price-label">Prezzo base:</span>
                                <span class="price-value">€<?php echo number_format($order['base_price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="item-total-col">
                                <?php if ($is_barolo_docg): ?>
                                <span class="total-label">Personalizzazione:</span>
                                <span class="total-value">€20.00</span>
                                <?php else: ?>
                                <span class="total-label">Annata:</span>
                                <span class="total-value">€<?php echo number_format($order['vintage_price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="order-totals">
                        <div class="total-row">
                            <span class="total-label">Subtotale:</span>
                            <span class="total-amount">€<?php 
                                if ($is_barolo_docg) {
                                    echo number_format($order['base_price'] + 20.00, 2);
                                } else {
                                    echo number_format($order['base_price'] + $order['vintage_price'], 2);
                                }
                            ?></span>
                        </div>
                        <?php if ($order['shipping_cost'] > 0): ?>
                        <div class="total-row">
                            <span class="total-label">Spedizione<?php echo !empty($order['shipping_country']) ? ' (' . htmlspecialchars($order['shipping_country']) . ')' : ''; ?>:</span>
                            <span class="total-amount">€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                        </div>
                        <?php else: ?>
                        <div class="total-row">
                            <span class="total-label">Spedizione:</span>
                            <span class="total-amount free-shipping">Gratuita</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($order['discount_amount'] > 0): ?>
                        <div class="total-row discount">
                            <span class="total-label">Sconto:</span>
                            <span class="total-amount discount-amount">-€<?php echo number_format($order['discount_amount'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="total-row final">
                            <span class="total-label">Totale ordine:</span>
                            <span class="total-amount final-amount">€<?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Informazioni Spedizione -->
                <div class="detail-section">
                    <h3>Informazioni spedizione</h3>
                    <div class="shipping-details">
                        <div class="shipping-address">
                            <h4>Indirizzo di spedizione</h4>
                            <p>
                                <strong><?php echo htmlspecialchars($order['shipping_name'] . ' ' . $order['shipping_surname']); ?></strong><br>
                                <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?><br>
                                <?php if (!empty($order['shipping_address2'])): ?>
                                    <?php echo nl2br(htmlspecialchars($order['shipping_address2'])); ?><br>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($order['shipping_postal_code'] . ' ' . $order['shipping_city'] . ' (' . $order['shipping_province'] . ')'); ?><br>
                                <?php echo htmlspecialchars($order['shipping_country']); ?><br>
                                <?php if (!empty($order['shipping_phone'])): ?>
                                    Tel: <?php echo htmlspecialchars($order['shipping_phone']); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <?php 
                        // Calcola stato temporale se spedito
                        $temporal_status = null;
                        if (!empty($order['shipping_date'])) {
                            $temporal_status = MagnumGiftModel::getOrderTemporalStatus($order);
                        }
                        ?>
                        
                        <?php if (!empty($order['tracking_number'])): ?>
                        <div class="shipping-tracking" style="margin-top: 1.5rem; padding: 1.5rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-md, 12px);">
                            <h4 style="margin-bottom: 0.75rem; font-weight: 600;">Tracciamento Spedizione</h4>
                            <?php if ($temporal_status): ?>
                            <p style="margin-bottom: 1rem; color: var(--text-dark, #1a1a1a); line-height: 1.6;">
                                <?php echo htmlspecialchars($temporal_status['message']); ?>
                            </p>
                            <?php endif; ?>
                            <?php if (filter_var($order['tracking_number'], FILTER_VALIDATE_URL)): ?>
                            <a href="<?php echo htmlspecialchars($order['tracking_number']); ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--primary-gold, #C9A961); text-decoration: none; font-weight: 600;">
                                <i class="fas fa-external-link-alt"></i>
                                Visualizza tracciamento
                            </a>
                            <?php else: ?>
                            <div style="font-size: 14px; color: var(--text-secondary, #666);">
                                <strong>Numero tracking:</strong> <?php echo htmlspecialchars($order['tracking_number']); ?>
                                <?php if (!empty($order['carrier'])): ?>
                                <br><strong>Corriere:</strong> <?php echo htmlspecialchars($order['carrier']); ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($order['shipping_date'])): ?>
                            <div style="font-size: 0.875rem; color: var(--text-muted, #666); margin-top: 0.5rem;">
                                Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipping_date'])); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php elseif ($temporal_status): ?>
                        <div class="shipping-status" style="margin-top: 1.5rem; padding: 1.5rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-md, 12px);">
                            <h4 style="margin-bottom: 0.75rem; font-weight: 600;">Stato Spedizione</h4>
                            <p style="color: var(--text-dark, #1a1a1a); line-height: 1.6;">
                                <?php echo htmlspecialchars($temporal_status['message']); ?>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Informazioni Pagamento -->
                <div class="detail-section">
                    <h3>Informazioni pagamento</h3>
                    <div class="payment-details">
                        <div class="info-item">
                            <span class="label">Metodo di pagamento:</span>
                            <span class="value">
                                <?php 
                                $payment_labels = [
                                    'card' => 'Carta di credito',
                                    'stripe' => 'Carta di credito (Stripe)',
                                    'bank_transfer' => 'Bonifico bancario',
                                    'paypal' => 'PayPal',
                                    'manual' => 'Pagamento manuale'
                                ];
                                $payment_method = $order['payment_method_type'] ?? 'card';
                                echo $payment_labels[$payment_method] ?? ucfirst($payment_method);
                                ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="label">Stato pagamento:</span>
                            <span class="value payment-status-<?php echo $order['payment_status']; ?>">
                                <?php 
                                if ($order['payment_status'] === 'paid') {
                                    echo 'Già pagato';
                                } else {
                                    echo 'Da pagare';
                                }
                                ?>
                            </span>
                        </div>
                        <?php if ($order['payment_status'] !== 'paid'): ?>
                        <div class="info-item" style="margin-top: 1rem; padding: 1rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-md, 12px);">
                            <p style="margin: 0; color: var(--text-dark, #1a1a1a); line-height: 1.6;">
                                <strong>Per completare l'ordine:</strong> Scrivi a <a href="mailto:info@josettasaffirio.com" style="color: var(--primary-gold, #C9A961); text-decoration: none; font-weight: 600;">info@josettasaffirio.com</a>
                            </p>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($order['payment_date'])): ?>
                        <div class="info-item">
                            <span class="label">Data pagamento:</span>
                            <span class="value"><?php echo date('d/m/Y H:i', strtotime($order['payment_date'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
