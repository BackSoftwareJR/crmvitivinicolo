<?php
/**
 * Wine Club My Orders
 * 
 * Pagina per visualizzare gli ordini dell'utente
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

// Se non è membro attivo, reindirizza
if (!$is_wine_club_member) {
    header('Location: wine-club-shop.php');
    exit;
}

// Carica il modello
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni gli ordini dell'utente
$orders = WineClubShopModel::getUserOrders($current_user['id']);

// Gestisce la visualizzazione del dettaglio ordine
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$order_detail = null;
$order_items = [];

if ($order_id > 0) {
    $order_detail = WineClubShopModel::getOrderById($order_id);
    
    // Verifica che l'ordine appartenga all'utente
    if ($order_detail && $order_detail['user_id'] == $current_user['id']) {
        $order_items = WineClubShopModel::getOrderItems($order_id);
    } else {
        $order_detail = null;
    }
}

// Titolo della pagina
$page_title = 'I miei ordini - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS My Orders -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-myorders.css?v=<?php echo time(); ?>">

<style>
/* Regole inline forti per desktop e mobile */
.orders-header {
    margin-top: 150px !important;
    padding-top: 40px !important;
}

/* Mobile: riduci drasticamente il margin-top */
@media (max-width: 768px) {
    .orders-header {
        margin-top: 80px !important;
        padding-top: 20px !important;
    }
}

@media (max-width: 480px) {
    .orders-header {
        margin-top: 60px !important;
        padding-top: 15px !important;
    }
}

/* Nascondi header nella vista dettaglio ordine */
<?php if ($order_detail): ?>
.orders-header {
    display: none !important;
}

.order-detail-view {
    margin-top: 140px !important;
}

@media (max-width: 768px) {
    .order-detail-view {
        margin-top: 90px !important;
    }
}

@media (max-width: 480px) {
    .order-detail-view {
        margin-top: 70px !important;
    }
}
<?php endif; ?>
</style>

<!-- My Orders -->
<section class="my-orders-section">
    <div class="orders-container">
        
        <!-- Header -->
        <div class="orders-header">
            <div class="header-title-row">
                <h1>I miei ordini</h1>
                <a href="wine-club-shop.php" class="btn-back-to-shop">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Torna allo shop
                </a>
            </div>
            <p class="header-subtitle">Visualizza e gestisci i tuoi ordini Wine Club</p>
        </div>
        
        <?php if ($order_detail): ?>
        <!-- Dettaglio Ordine -->
        <div class="order-detail-view">
            <div class="detail-header">
                <a href="wine-club-myorders.php" class="btn-back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Torna agli ordini
                </a>
                <h2>Ordine <?php echo htmlspecialchars($order_detail['order_number']); ?></h2>
            </div>
            
            <div class="detail-content">
                <!-- Info Ordine -->
                <div class="detail-section order-info-section">
                    <div class="order-info-header">
                        <div class="order-info-main">
                            <div class="order-info-item">
                                <span class="info-label">Numero ordine:</span>
                                <span class="info-value"><?php echo htmlspecialchars($order_detail['order_number']); ?></span>
                            </div>
                            <div class="order-info-item">
                                <span class="info-label">Data ordine:</span>
                                <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order_detail['created_at'])); ?></span>
                            </div>
                        </div>
                        <div class="order-info-status">
                            <span class="status-badge status-<?php echo $order_detail['status']; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'In elaborazione',
                                    'confirmed' => 'Confermato',
                                    'processing' => 'In preparazione',
                                    'shipped' => 'Spedito',
                                    'delivered' => 'Consegnato',
                                    'cancelled' => 'Annullato'
                                ];
                                echo $status_labels[$order_detail['status']] ?? $order_detail['status'];
                                ?>
                            </span>
                            <?php 
                            // Mostra tipo ordine se regalo o in cantina
                            if (($order_detail['order_type'] ?? 'online') !== 'online'): 
                                $order_type_labels = [
                                    'gift' => 'Regalo dalla cantina',
                                    'in_store' => 'Acquistato in cantina'
                                ];
                                $order_type_label = $order_type_labels[$order_detail['order_type']] ?? '';
                            ?>
                            <div style="margin-top: 0.75rem; font-size: 0.875rem; color: var(--text-muted, #666); display: flex; align-items: center; gap: 0.5rem;">
                                <i class="fas fa-gift"></i>
                                <?php echo htmlspecialchars($order_type_label); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Prodotti -->
                <div class="detail-section products-section">
                    <h3>Prodotti ordinati</h3>
                    <div class="items-list">
                        <?php foreach ($order_items as $item): ?>
                        <div class="item-row">
                            <div class="item-image-col">
                                <?php if (!empty($item['main_image']) && file_exists(BASEPATH . '/' . $item['main_image'])): ?>
                                <img src="<?php echo BASE_URL . '/' . $item['main_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     class="item-detail-image">
                                <?php else: ?>
                                <div class="item-detail-placeholder">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                        <path d="M12 2v20M2 12h20"/>
                                    </svg>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="item-info-col">
                                <h4 class="item-name"><?php echo htmlspecialchars($item['name']); ?></h4>
                                <div class="item-details">
                                    <?php if (!empty($item['vintage_year'])): ?>
                                    <span>Annata <?php echo $item['vintage_year']; ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['format'])): ?>
                                    <span>• <?php echo htmlspecialchars($item['format']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['vigna'])): ?>
                                    <span>• <?php echo htmlspecialchars($item['vigna']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="item-quantity-col">
                                <span class="quantity-label">Quantità:</span>
                                <span class="quantity-value"><?php echo $item['quantity']; ?></span>
                            </div>
                            <?php if (($order_detail['order_type'] ?? 'online') !== 'gift'): ?>
                            <div class="item-price-col">
                                <span class="price-label">Prezzo unitario:</span>
                                <span class="price-value">€<?php echo number_format($item['unit_price'], 2); ?></span>
                            </div>
                            <div class="item-total-col">
                                <span class="total-label">Totale:</span>
                                <span class="total-value">€<?php echo number_format($item['total_price'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (($order_detail['order_type'] ?? 'online') !== 'gift'): ?>
                    <div class="order-totals">
                        <div class="total-row">
                            <span class="total-label">Subtotale:</span>
                            <span class="total-amount">€<?php echo number_format($order_detail['total_amount'], 2); ?></span>
                        </div>
                        <?php if ($order_detail['shipping_cost'] > 0): ?>
                        <div class="total-row">
                            <span class="total-label">Spedizione:</span>
                            <span class="total-amount">€<?php echo number_format($order_detail['shipping_cost'], 2); ?></span>
                        </div>
                        <?php else: ?>
                        <div class="total-row">
                            <span class="total-label">Spedizione:</span>
                            <span class="total-amount free-shipping">Gratuita</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($order_detail['discount_amount'] > 0): ?>
                        <div class="total-row discount">
                            <span class="total-label">Sconto:</span>
                            <span class="total-amount discount-amount">-€<?php echo number_format($order_detail['discount_amount'], 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="total-row final">
                            <span class="total-label">Totale ordine:</span>
                            <span class="total-amount final-amount">€<?php echo number_format($order_detail['final_amount'], 2); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Informazioni Spedizione -->
                <div class="detail-section">
                    <h3>Informazioni spedizione</h3>
                    <div class="shipping-details">
                        <div class="shipping-address">
                            <h4>Indirizzo di spedizione</h4>
                            <p><?php echo nl2br(htmlspecialchars($order_detail['shipping_address'])); ?></p>
                        </div>
                        <div class="shipping-address">
                            <h4>Indirizzo di fatturazione</h4>
                            <p><?php echo nl2br(htmlspecialchars($order_detail['billing_address'])); ?></p>
                        </div>
                        
                        <?php 
                        // Calcola stato temporale se spedito
                        $temporal_status = null;
                        if (!empty($order_detail['shipped_at'])) {
                            $temporal_status = WineClubShopModel::getOrderTemporalStatus($order_detail);
                        }
                        ?>
                        
                        <?php if (!empty($order_detail['tracking_url'])): ?>
                        <div class="shipping-tracking" style="margin-top: 1.5rem; padding: 1.5rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-md, 12px);">
                            <h4 style="margin-bottom: 0.75rem; font-weight: 600;">Tracciamento Spedizione</h4>
                            <?php if ($temporal_status): ?>
                            <p style="margin-bottom: 1rem; color: var(--text-dark, #1a1a1a); line-height: 1.6;">
                                <?php echo htmlspecialchars($temporal_status['message']); ?>
                            </p>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars($order_detail['tracking_url']); ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 0.5rem; color: var(--primary-gold, #C9A961); text-decoration: none; font-weight: 600;">
                                <i class="fas fa-external-link-alt"></i>
                                Visualizza tracciamento
                            </a>
                            <?php if (!empty($order_detail['shipped_at'])): ?>
                            <div style="font-size: 0.875rem; color: var(--text-muted, #666); margin-top: 0.5rem;">
                                Spedito il <?php echo date('d/m/Y H:i', strtotime($order_detail['shipped_at'])); ?>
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
                <?php if (($order_detail['order_type'] ?? 'online') !== 'gift'): ?>
                <div class="detail-section">
                    <h3>Informazioni pagamento</h3>
                    <div class="payment-details">
                        <div class="info-item">
                            <span class="label">Metodo di pagamento:</span>
                            <span class="value">
                                <?php 
                                $payment_labels = [
                                    'bank_transfer' => 'Bonifico bancario',
                                    'stripe' => 'Carta di credito (Stripe)',
                                    'paypal' => 'PayPal',
                                    'manual' => 'Pagamento manuale'
                                ];
                                echo $payment_labels[$order_detail['payment_method']] ?? $order_detail['payment_method'];
                                ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="label">Stato pagamento:</span>
                            <span class="value payment-status-<?php echo $order_detail['payment_status']; ?>">
                                <?php 
                                if ($order_detail['payment_status'] === 'paid') {
                                    echo 'Già pagato';
                                } else {
                                    echo 'Da pagare';
                                }
                                ?>
                            </span>
                        </div>
                        <?php if ($order_detail['payment_status'] !== 'paid'): ?>
                        <div class="info-item" style="margin-top: 1rem; padding: 1rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-md, 12px);">
                            <p style="margin: 0; color: var(--text-dark, #1a1a1a); line-height: 1.6;">
                                <strong>Per completare l'ordine:</strong> Scrivi a <a href="mailto:info@josettasaffirio.com" style="color: var(--primary-gold, #C9A961); text-decoration: none; font-weight: 600;">info@josettasaffirio.com</a>
                            </p>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($order_detail['payment_date'])): ?>
                        <div class="info-item">
                            <span class="label">Data pagamento:</span>
                            <span class="value"><?php echo date('d/m/Y H:i', strtotime($order_detail['payment_date'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Note -->
                <?php 
                // Estrae solo le "Note Ordine" (nasconde le "Note Cantina")
                $user_notes = '';
                if (!empty($order_detail['notes'])) {
                    $notes_lines = explode("\n", $order_detail['notes']);
                    $user_notes_parts = [];
                    $in_order_notes = false;
                    
                    foreach ($notes_lines as $line) {
                        $line = trim($line);
                        if (empty($line)) {
                            if ($in_order_notes && !empty($user_notes_parts)) {
                                $user_notes_parts[] = '';
                            }
                            continue;
                        }
                        
                        if (strpos($line, '[Note Ordine]') === 0) {
                            $in_order_notes = true;
                            // Rimuovi il prefisso "[Note Ordine] " se presente
                            $note_text = preg_replace('/^\[Note Ordine\]\s*/', '', $line);
                            if (!empty($note_text)) {
                                $user_notes_parts[] = $note_text;
                            }
                        } elseif (strpos($line, '[Note Cantina]') === 0) {
                            $in_order_notes = false;
                            // Ignora le note cantina
                        } elseif ($in_order_notes) {
                            // Aggiungi la riga alle note ordine
                            $user_notes_parts[] = $line;
                        }
                    }
                    
                    $user_notes = implode("\n", $user_notes_parts);
                }
                ?>
                <?php if (!empty($user_notes)): ?>
                <div class="detail-section">
                    <h3>Note ordine</h3>
                    <p><?php echo nl2br(htmlspecialchars($user_notes)); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php else: ?>
        <!-- Lista Ordini -->
        <div class="orders-list">
            <?php if (empty($orders)): ?>
            <div class="empty-orders">
                <div class="empty-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="8.5" cy="7" r="4"></circle>
                        <path d="M20 8v6M23 11h-6"></path>
                    </svg>
                </div>
                <h2>Nessun ordine trovato</h2>
                <p>Non hai ancora effettuato ordini nel Wine Club Shop.</p>
                <a href="wine-club-shop.php" class="btn-primary">Vai allo shop</a>
            </div>
            <?php else: ?>
            <?php foreach ($orders as $order): 
                // Ottieni gli items dell'ordine per mostrare le immagini
                $order_items = WineClubShopModel::getOrderItems($order['id']);
                
                // Calcola stato temporale se spedito
                $temporal_status = null;
                if (!empty($order['shipped_at'])) {
                    $temporal_status = WineClubShopModel::getOrderTemporalStatus($order);
                }
                $items_count = count($order_items);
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
                                'confirmed' => 'Confermato',
                                'processing' => 'In preparazione',
                                'shipped' => 'Spedito',
                                'delivered' => 'Consegnato',
                                'cancelled' => 'Annullato'
                            ];
                            echo $status_labels[$order['status']] ?? $order['status'];
                            ?>
                        </span>
                        <?php 
                        // Mostra tipo ordine se regalo o in cantina
                        if (($order['order_type'] ?? 'online') !== 'online'): 
                            $order_type_labels = [
                                'gift' => 'Regalo dalla cantina',
                                'in_store' => 'Acquistato in cantina'
                            ];
                            $order_type_label = $order_type_labels[$order['order_type']] ?? '';
                        ?>
                        <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-muted, #666);">
                            <i class="fas fa-gift" style="margin-right: 0.25rem;"></i>
                            <?php echo htmlspecialchars($order_type_label); ?>
                        </div>
                        <?php endif; ?>
                        <?php if (($order['order_type'] ?? 'online') !== 'gift'): ?>
                        <div class="payment-status">
                            <span class="payment-label">Pagamento:</span>
                            <span class="payment-value payment-status-<?php echo $order['payment_status']; ?>">
                                <?php 
                                if ($order['payment_status'] === 'paid') {
                                    echo 'Già pagato';
                                } else {
                                    echo 'Da pagare';
                                }
                                ?>
                            </span>
                            <?php if ($order['payment_status'] !== 'paid'): ?>
                            <div style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-muted, #666);">
                                Scrivi a <a href="mailto:info@josettasaffirio.com" style="color: var(--primary-gold, #C9A961); text-decoration: none;">info@josettasaffirio.com</a> per completare l'ordine
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($temporal_status): ?>
                        <div style="margin-top: 0.75rem; padding: 0.75rem; background: var(--bg-lighter, #f8f9fa); border-radius: var(--radius-sm, 8px); font-size: 0.875rem; color: var(--text-dark, #1a1a1a); line-height: 1.5;">
                            <?php echo htmlspecialchars($temporal_status['message']); ?>
                            <?php if (!empty($order['tracking_url'])): ?>
                            <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 0.25rem; margin-top: 0.5rem; color: var(--primary-gold, #C9A961); text-decoration: none; font-weight: 600;">
                                <i class="fas fa-external-link-alt"></i>
                                Traccia ordine
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="order-items-preview">
                        <?php 
                        $displayed_items = array_slice($order_items, 0, 3);
                        foreach ($displayed_items as $item): 
                        ?>
                        <div class="order-item-preview">
                            <?php if (!empty($item['main_image']) && file_exists(BASEPATH . '/' . $item['main_image'])): ?>
                            <img src="<?php echo BASE_URL . '/' . $item['main_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="item-preview-image">
                            <?php else: ?>
                            <div class="item-preview-placeholder">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                                    <path d="M12 2v20M2 12h20"/>
                                </svg>
                            </div>
                            <?php endif; ?>
                            <div class="item-preview-info">
                                <div class="item-preview-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="item-preview-details">
                                    <?php if (!empty($item['vintage_year'])): ?>
                                    <span>Annata <?php echo $item['vintage_year']; ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['format'])): ?>
                                    <span>• <?php echo htmlspecialchars($item['format']); ?></span>
                                    <?php endif; ?>
                                    <span>• Qty: <?php echo $item['quantity']; ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if ($items_count > 3): ?>
                        <div class="order-items-more">
                            <span>+<?php echo $items_count - 3; ?> altri prodotti</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (($order['order_type'] ?? 'online') !== 'gift'): ?>
                    <div class="order-total-section">
                        <div class="order-total-label">Totale ordine:</div>
                        <div class="order-total-value">€<?php echo number_format($order['final_amount'], 2); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="order-card-actions">
                    <a href="wine-club-myorders.php?order_id=<?php echo $order['id']; ?>" class="btn-action-primary">
                        Visualizza dettagli ordine
                    </a>
                    <?php if (!empty($order['tracking_url'])): ?>
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="btn-action-secondary">
                        <i class="fas fa-external-link-alt"></i>
                        Traccia ordine
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

