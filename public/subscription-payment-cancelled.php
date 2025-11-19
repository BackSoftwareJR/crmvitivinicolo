<?php
/**
 * Subscription Payment Cancelled Page
 * Pagina mostrata quando l'utente cancella il pagamento Stripe
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

$box_order_number = $_GET['box'] ?? '';

// Titolo della pagina
$page_title = 'Pagamento Annullato - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';

// Ottieni box se disponibile
$box = null;
if (!empty($box_order_number)) {
    $box = SubscriptionBoxModel::getBoxByOrderNumber($box_order_number);
}
?>

<section class="payment-cancelled-section" style="min-height: 70vh; display: flex; align-items: center; justify-content: center; padding: 2rem; margin-top: 120px;">
    <div class="cancelled-container" style="max-width: 600px; text-align: center; background: #fff; padding: 3rem; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
        <div class="cancelled-icon" style="width: 80px; height: 80px; margin: 0 auto 2rem; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="15" y1="9" x2="9" y2="15"></line>
                <line x1="9" y1="9" x2="15" y2="15"></line>
            </svg>
        </div>
        
        <h1 style="font-size: 2rem; font-weight: 600; color: #1a1a1a; margin-bottom: 1rem;">Pagamento Annullato</h1>
        
        <p style="font-size: 1.1rem; color: #666; line-height: 1.6; margin-bottom: 2rem;">
            Hai annullato il pagamento per la box del tuo abbonamento.<br>
            Non è stato addebitato alcun importo.
        </p>
        
        <?php if ($box): ?>
        <div class="box-info" style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
            <p style="margin: 0; color: #1a1a1a; font-weight: 500;">
                Box: <strong><?php echo htmlspecialchars($box['box_order_number']); ?></strong>
            </p>
            <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.95rem;">
                Importo: <strong>€<?php echo number_format($box['price'], 2); ?></strong>
            </p>
        </div>
        <?php endif; ?>
        
        <div class="cancelled-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
            <?php if ($box): ?>
            <a href="subscription-checkout.php?subscription_id=<?php echo $box['subscription_id']; ?>&box_id=<?php echo $box['id']; ?>" 
               class="btn-primary" 
               style="display: inline-block; padding: 0.75rem 2rem; background: #C9A961; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 500; transition: all 0.3s;">
                Riprova il Pagamento
            </a>
            <?php endif; ?>
            <a href="my-subscription.php" 
               class="btn-secondary" 
               style="display: inline-block; padding: 0.75rem 2rem; background: #f8f9fa; color: #1a1a1a; text-decoration: none; border-radius: 8px; font-weight: 500; border: 1px solid #e0e0e0; transition: all 0.3s;">
                Vai al Mio Abbonamento
            </a>
        </div>
        
        <p style="margin-top: 2rem; font-size: 0.9rem; color: #999;">
            Se hai bisogno di assistenza, contattaci a <a href="mailto:info@josettasaffirio.com" style="color: #C9A961;">info@josettasaffirio.com</a>
        </p>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

