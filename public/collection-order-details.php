<?php
/**
 * Collection Order Details - Dettaglio Ordine Collezione
 * Pagina per visualizzare i dettagli completi di un ordine collezione (lato utente)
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

// Recupera ID ordine
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: wine-club-collection-orders.php');
    exit;
}

// Recupera ordine
$order = CollectionOrderModel::getOrderById($order_id);

if (!$order) {
    header('Location: wine-club-collection-orders.php?error=order_not_found');
    exit;
}

// Verifica che l'ordine appartenga all'utente
if ($order['user_id'] != $current_user['id']) {
    header('Location: wine-club-collection-orders.php?error=unauthorized');
    exit;
}

$page_title = 'Dettaglio Ordine ' . htmlspecialchars($order['order_number']) . ' - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<style>
:root {
    --luxury-gold: #C9A961;
    --luxury-dark: #0D0D0D;
    --luxury-cream: #F8F6F0;
    --luxury-text: #2C2C2C;
    --text-muted: #86868b;
    --border-color: #e5e7eb;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: var(--luxury-cream);
    min-height: 100vh;
}

.order-details-container {
    max-width: 900px;
    margin: 10rem auto 0;
    padding: 0 2rem 4rem;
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

.order-detail-card {
    background: white;
    border-radius: 16px;
    padding: 2.5rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    margin-bottom: 2rem;
}

.order-header-section {
    border-bottom: 1px solid var(--border-color);
    padding-bottom: 2rem;
    margin-bottom: 2rem;
}

.order-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 300;
    color: var(--luxury-text);
    margin-bottom: 0.5rem;
}

.order-number-badge {
    display: inline-block;
    background: var(--luxury-gold);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    margin-bottom: 1rem;
}

.order-date {
    color: var(--text-muted);
    font-size: 0.95rem;
}

.status-section {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-top: 1rem;
}

.status-badge {
    display: inline-block;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.875rem;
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
    background: #f3f4f6;
    color: var(--luxury-text);
    border: 1px solid var(--border-color);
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

.order-content-section {
    margin-bottom: 2rem;
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border-color);
}

.wine-detail-card {
    display: flex;
    gap: 1.5rem;
    padding: 1.5rem;
    background: #f8f8f8;
    border-radius: 12px;
    margin-bottom: 1.5rem;
}

.wine-image-large {
    display: none;
}

.wine-image-large img {
    display: none;
}

.wine-info-detail {
    flex: 1;
}

.wine-info-detail h3 {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-bottom: 0.75rem;
}

.wine-info-detail .wine-meta {
    color: var(--text-muted);
    font-size: 1rem;
    margin-bottom: 1.25rem;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.5rem;
    margin-top: 1.5rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-label {
    font-size: 0.875rem;
    color: var(--text-muted);
    font-weight: 500;
}

.detail-value {
    font-size: 1.125rem;
    color: var(--luxury-text);
    font-weight: 600;
}

.detail-value.amount {
    font-size: 1.75rem;
    color: var(--luxury-gold);
}

.shipping-section {
    background: #f8f8f8;
    border-radius: 12px;
    padding: 1.5rem;
    margin-top: 1.5rem;
}

.tracking-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: #3B82F6;
    text-decoration: none;
    font-weight: 500;
    margin-top: 0.5rem;
    transition: color 0.2s;
}

.tracking-link:hover {
    color: #2563EB;
}

.shipped-date {
    font-size: 0.875rem;
    color: var(--text-muted);
    margin-top: 0.5rem;
}

.info-box {
    background: #f8f8f8;
    border-left: 4px solid var(--luxury-gold);
    border-radius: 8px;
    padding: 1rem 1.5rem;
    margin-top: 1.5rem;
}

.info-box p {
    margin: 0;
    color: var(--luxury-text);
    font-size: 0.9rem;
    line-height: 1.6;
}

/* Rimuovi tutte le ombre dal testo */
.order-details-container * {
    text-shadow: none !important;
}

@media (max-width: 768px) {
    .order-details-container {
        margin-top: 5rem;
        padding: 0 1rem 2rem;
    }

    .back-button {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        margin-bottom: 1rem;
    }

    .order-detail-card {
        padding: 1.25rem;
        border-radius: 12px;
    }

    .order-header-section {
        padding-bottom: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .order-title {
        font-size: 1.5rem;
    }

    .order-number-badge {
        padding: 0.375rem 0.75rem;
        font-size: 0.875rem;
    }

    .order-date {
        font-size: 0.85rem;
    }

    .status-section {
        gap: 0.5rem;
    }

    .status-badge {
        font-size: 0.75rem;
        padding: 0.375rem 0.75rem;
    }

    .section-title {
        font-size: 1.125rem;
        margin-bottom: 1rem;
    }

    .wine-detail-card {
        padding: 1.25rem;
    }

    .wine-info-detail h3 {
        font-size: 1.125rem;
    }

    .wine-info-detail .wine-meta {
        font-size: 0.875rem;
    }

    .detail-grid {
        grid-template-columns: 1fr;
        gap: 0.875rem;
        margin-top: 0.875rem;
    }

    .detail-value.amount {
        font-size: 1.25rem;
    }

    .shipping-section {
        padding: 1.25rem;
        font-size: 0.9rem;
    }

    .info-box {
        padding: 1rem;
    }

    .info-box p {
        font-size: 0.85rem;
    }
}
</style>

<div class="order-details-container">
    <a href="wine-club-collection-orders.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
        Torna ai Miei Acquisti
    </a>

    <div class="order-detail-card">
        <div class="order-header-section">
            <h1 class="order-title">Dettaglio Ordine</h1>
            <div class="order-number-badge"><?php echo htmlspecialchars($order['order_number']); ?></div>
            <div class="order-date">Ordine effettuato il <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
            
            <div class="status-section">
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
                <span class="status-badge preauthorized">
                    Preautorizzato
                </span>
                <?php elseif ($order['payment_status'] === 'paid'): ?>
                <span class="status-badge paid">
                    Pagato
                </span>
                <?php endif; ?>
            </div>
        </div>

        <div class="order-content-section">
            <h2 class="section-title">Prodotto</h2>
            
            <div class="wine-detail-card">
                <div class="wine-image-large">
                    <?php if (!empty($order['image_path']) && file_exists(BASEPATH . '/' . $order['image_path'])): ?>
                    <img src="<?php echo BASE_URL . '/' . $order['image_path']; ?>" alt="<?php echo htmlspecialchars($order['wine_name'] ?? ''); ?>">
                    <?php else: ?>
                    <i class="fas fa-wine-bottle" style="font-size: 4rem; color: #d1d5db;"></i>
                    <?php endif; ?>
                </div>
                
                <div class="wine-info-detail">
                    <h3><?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?></h3>
                    <div class="wine-meta">
                        Annata <?php echo htmlspecialchars($order['vintage'] ?? 'N/A'); ?> • 
                        Formato <?php echo htmlspecialchars($order['format'] ?? 'N/A'); ?>
                    </div>
                    
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">Quantità</span>
                            <span class="detail-value"><?php echo $order['quantity']; ?> bottiglie</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Prezzo Unitario</span>
                            <span class="detail-value">€<?php echo number_format($order['unit_price'], 2); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Spedizione</span>
                            <span class="detail-value">€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Totale</span>
                            <span class="detail-value amount">€<?php echo number_format($order['final_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($order['customer_notes'])): ?>
        <div class="order-content-section">
            <h2 class="section-title">Note</h2>
            <div class="info-box">
                <p><?php echo nl2br(htmlspecialchars($order['customer_notes'])); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="order-content-section">
            <h2 class="section-title">Spedizione</h2>
            <div class="shipping-section">
                <?php if (!empty($order['shipping_address'])): ?>
                <?php 
                $shipping_address = is_string($order['shipping_address']) ? json_decode($order['shipping_address'], true) : $order['shipping_address'];
                if (is_array($shipping_address)):
                ?>
                <div style="line-height: 1.8;">
                    <?php if (!empty($shipping_address['street'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['street']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['city'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['city']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['postal_code'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['postal_code']); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($shipping_address['country'])): ?>
                    <div><?php echo htmlspecialchars($shipping_address['country']); ?></div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div style="line-height: 1.8; white-space: pre-line;">
                    <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p style="color: var(--text-muted);">Indirizzo di spedizione non disponibile</p>
                <?php endif; ?>
                
                <?php if (!empty($order['tracking_url'])): ?>
                <div style="margin-top: 1rem;">
                    <div style="font-weight: 600; margin-bottom: 0.5rem; color: var(--luxury-text);">Tracciamento</div>
                    <a href="<?php echo htmlspecialchars($order['tracking_url']); ?>" target="_blank" class="tracking-link">
                        <i class="fas fa-external-link-alt"></i>
                        Visualizza tracciamento spedizione
                    </a>
                    <?php if (!empty($order['shipped_at'])): ?>
                    <div class="shipped-date">
                        Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipped_at'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php elseif ($order['status'] === 'shipped'): ?>
                <div style="margin-top: 1rem; color: var(--text-muted);">
                    <i class="fas fa-info-circle"></i> Spedito il <?php echo date('d/m/Y H:i', strtotime($order['shipped_at'])); ?>
                </div>
                <?php else: ?>
                <div style="margin-top: 1rem; color: var(--text-muted);">
                    <i class="fas fa-clock"></i> Spedizione non ancora disponibile
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($order['status'] === 'approved' && $order['payment_status'] === 'preauthorized'): ?>
        <div class="info-box">
            <p>
                <i class="fas fa-info-circle"></i> 
                <strong>Importante:</strong> Il pagamento è stato preautorizzato. Verrà riscosso dopo l'approvazione della cantina. 
                Riceverai una notifica via email quando il pagamento sarà completato.
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

