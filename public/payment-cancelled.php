<?php
/**
 * Payment Cancelled Page - permette di riprovare il pagamento
 * URL params: booking
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

$booking_number = $_GET['booking'] ?? '';

if ($booking_number === '') {
    http_response_code(400);
    echo 'Parametro booking mancante.';
    exit;
}

$booking = db_fetch_assoc("SELECT eb.*, e.title AS experience_title FROM experience_bookings eb LEFT JOIN events e ON e.id = eb.event_id WHERE eb.booking_number = '" . db_escape($booking_number) . "' LIMIT 1");

$page_title = 'Pagamento Annullato - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<div class="confirmation-container" style="max-width:700px;margin:40px auto;padding:20px;">
  <div class="confirmation-card" style="background:#fff;border-radius:12px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,0.08);">
    <h1 style="margin-top:0;color:#b91c1c;">Pagamento annullato</h1>
    <p>La procedura di pagamento è stata annullata. La tua prenotazione resta in sospeso.</p>
    <?php if ($booking): ?>
      <div class="booking-details" style="background:#f8f8f8;border-radius:8px;padding:16px;margin-top:16px;">
        <p><strong>Prenotazione:</strong> <?php echo htmlspecialchars($booking['booking_number']); ?></p>
        <p><strong>Esperienza:</strong> <?php echo htmlspecialchars($booking['experience_title'] ?? 'Esperienza'); ?></p>
        <p><strong>Importo:</strong> €<?php echo number_format((float)($booking['final_amount'] ?? $booking['total_amount'] ?? 0), 2); ?></p>
      </div>
      <div style="margin-top:20px;display:flex;gap:10px;">
        <a href="index_esperienze.php" class="btn-action btn-secondary" style="padding:10px 16px;border:1px solid #ddd;border-radius:8px;text-decoration:none;color:#333;">Torna alle esperienze</a>
      </div>
    <?php endif; ?>
  </div>
 </div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>



