<?php
/**
 * Magnum Payment Cancelled Page - permette di riprovare il pagamento
 * URL params: order
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';

$order_number = $_GET['order'] ?? '';

if ($order_number === '') {
    http_response_code(400);
    echo 'Parametro order mancante.';
    exit;
}

$order = db_fetch_assoc("SELECT * FROM magnum_gift_orders WHERE order_number = '" . db_escape($order_number) . "' LIMIT 1");

$page_title = 'Pagamento Annullato - Magnum - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<div class="confirmation-container" style="max-width:700px;margin:40px auto;padding:20px;">
  <div class="confirmation-card" style="background:#fff;border-radius:12px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,0.08);">
    <h1 style="margin-top:0;color:#b91c1c;">Pagamento annullato</h1>
    <p>La procedura di pagamento è stata annullata. Il tuo ordine resta in sospeso.</p>
    <?php if ($order): ?>
      <div class="order-details" style="background:#f8f8f8;border-radius:8px;padding:16px;margin-top:16px;">
        <p><strong>Ordine:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
        <p><strong>Importo:</strong> €<?php echo number_format((float)($order['total_amount'] ?? 0), 2); ?></p>
        <p><strong>Stato:</strong> <?php echo htmlspecialchars($order['payment_status'] ?? 'pending'); ?></p>
      </div>
      <div style="margin-top:20px;display:flex;gap:10px;">
        <a href="regali-wine-club/personalizza-magnum.php" class="btn-action btn-secondary" style="padding:10px 16px;border:1px solid #ddd;border-radius:8px;text-decoration:none;color:#333;">Torna alla personalizzazione</a>
        <?php if ($order['payment_status'] === 'unpaid' || $order['payment_status'] === 'pending'): ?>
        <button onclick="retryPayment()" class="btn-action btn-primary" style="padding:10px 16px;background:#2c2c2c;color:#fff;border-radius:8px;text-decoration:none;border:none;cursor:pointer;">Riprova il pagamento</button>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function retryPayment() {
    const orderNumber = '<?php echo htmlspecialchars($order_number); ?>';
    
    fetch('<?php echo BASE_URL; ?>/api/create-magnum-checkout-session.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ order_number: orderNumber })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.checkout_url;
        } else {
            alert('Errore: ' + (data.error || 'Impossibile creare la sessione di pagamento'));
        }
    })
    .catch(error => {
        console.error('Errore:', error);
        alert('Si è verificato un errore. Riprova più tardi.');
    });
}
</script>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

