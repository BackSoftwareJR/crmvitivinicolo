<?php
/**
 * Payment Cancelled Page for Collection Orders
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/admin/models/CollectionOrderModel.php';

$order_number = $_GET['order'] ?? '';

if ($order_number === '') {
    http_response_code(400);
    echo 'Parametro order mancante.';
    exit;
}

$order = CollectionOrderModel::getOrderByNumber($order_number);

$page_title = 'Pagamento Annullato - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<div class="confirmation-container" style="max-width:700px;margin:40px auto;padding:20px;">
    <div class="confirmation-card" style="background:#fff;border-radius:12px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,0.08);">
        <h1 style="margin-top:0;color:#b91c1c;">Pagamento annullato</h1>
        <p>La procedura di pagamento è stata annullata. La tua richiesta di acquisto resta in sospeso.</p>
        <?php if ($order): ?>
        <div class="booking-details" style="background:#f8f8f8;border-radius:8px;padding:16px;margin-top:16px;">
            <p><strong>Ordine:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Vino:</strong> <?php echo htmlspecialchars($order['wine_name'] ?? 'N/A'); ?></p>
            <p><strong>Importo:</strong> €<?php echo number_format($order['final_amount'], 2); ?></p>
        </div>
        <div style="margin-top:20px;display:flex;gap:10px;">
            <a href="wine-club-collection.php" class="btn-action btn-secondary" style="padding:10px 16px;border:1px solid #ddd;border-radius:8px;text-decoration:none;color:#333;">Torna alla collezione</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

