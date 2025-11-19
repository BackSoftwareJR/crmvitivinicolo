<?php
/**
 * Subscription Box Confirmation Page
 * Pagina di conferma dopo il pagamento diretto di una box
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

$box_order_number = $_GET['box'] ?? '';

if (empty($box_order_number)) {
    header('Location: my-subscription.php');
    exit;
}

// Ottieni box
$box = SubscriptionBoxModel::getBoxByOrderNumber($box_order_number);
if (!$box) {
    header('Location: my-subscription.php?error=box_not_found');
    exit;
}

// Verifica che la box appartenga all'utente loggato
if (!$is_logged_in || $current_user['id'] != $box['user_id']) {
    header('Location: my-subscription.php?error=unauthorized');
    exit;
}

// Ottieni abbonamento principale
$subscription = get_subscription($box['subscription_id']);

// Titolo della pagina
$page_title = 'Conferma Box Abbonamento - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-myorders.css?v=<?php echo time(); ?>">

<section class="subscription-box-confirmation" style="margin-top: 120px; padding: 2rem 0;">
    <div class="orders-container">
        <div class="confirmation-content" style="max-width: 800px; margin: 0 auto;">
            
            <!-- Header -->
            <div class="confirmation-header" style="text-align: center; margin-bottom: 3rem;">
                <div class="success-icon" style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: #dcfce7; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2">
                        <path d="M9 12l2 2 4-4"></path>
                        <circle cx="12" cy="12" r="10"></circle>
                    </svg>
                </div>
                <h1 style="font-size: 2rem; font-weight: 600; color: #1a1a1a; margin-bottom: 0.5rem;">
                    Pagamento Completato
                </h1>
                <p style="font-size: 1.1rem; color: #666;">
                    La tua box è stata confermata con successo
                </p>
            </div>
            
            <!-- Info Box -->
            <div class="detail-section" style="background: #fff; border-radius: 12px; padding: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 2rem;">
                <h2 style="font-size: 1.5rem; font-weight: 600; color: #1a1a1a; margin-bottom: 1.5rem;">Dettagli Box</h2>
                
                <div class="info-row" style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px dashed #e0e0e0;">
                    <span class="info-label" style="color: #666; font-weight: 500;">Numero Box:</span>
                    <span class="info-value" style="color: #1a1a1a; font-weight: 600;"><?php echo htmlspecialchars($box['box_order_number']); ?></span>
                </div>
                
                <div class="info-row" style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px dashed #e0e0e0;">
                    <span class="info-label" style="color: #666; font-weight: 500;">Abbonamento:</span>
                    <span class="info-value" style="color: #1a1a1a; font-weight: 600;"><?php echo htmlspecialchars($subscription['subscription_number']); ?></span>
                </div>
                
                <div class="info-row" style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px dashed #e0e0e0;">
                    <span class="info-label" style="color: #666; font-weight: 500;">Tipo Box:</span>
                    <span class="info-value" style="color: #1a1a1a; font-weight: 600;">
                        <?php echo $box['type'] === 'box_6' ? 'Radici (6 bottiglie)' : 'Cru (12 bottiglie)'; ?>
                    </span>
                </div>
                
                <div class="info-row" style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px dashed #e0e0e0;">
                    <span class="info-label" style="color: #666; font-weight: 500;">Stato Pagamento:</span>
                    <span class="info-value" style="color: #16a34a; font-weight: 600;">
                        <?php 
                        if ($box['payment_status'] === 'paid') {
                            echo 'Pagato';
                        } else {
                            echo ucfirst($box['payment_status']);
                        }
                        ?>
                    </span>
                </div>
                
                <div class="info-row" style="display: flex; justify-content: space-between; padding: 1rem 0; border-bottom: 1px dashed #e0e0e0;">
                    <span class="info-label" style="color: #666; font-weight: 500;">Importo:</span>
                    <span class="info-value" style="color: #1a1a1a; font-weight: 600; font-size: 1.2rem;">€<?php echo number_format($box['price'], 2); ?></span>
                </div>
                
            </div>
            
            <!-- Prossimi Passi -->
            <div class="next-steps" style="background: #f8f9fa; border-radius: 12px; padding: 2rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.25rem; font-weight: 600; color: #1a1a1a; margin-bottom: 1rem;">Prossimi Passi</h3>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <li style="padding: 0.75rem 0; color: #666; line-height: 1.6; display: flex; align-items: start;">
                        <span style="color: #C9A961; margin-right: 0.75rem; font-weight: 600;">1.</span>
                        <span>La cantina preparerà la tua box con le bottiglie selezionate</span>
                    </li>
                    <li style="padding: 0.75rem 0; color: #666; line-height: 1.6; display: flex; align-items: start;">
                        <span style="color: #C9A961; margin-right: 0.75rem; font-weight: 600;">2.</span>
                        <span>Riceverai una notifica quando la box sarà spedita</span>
                    </li>
                    <li style="padding: 0.75rem 0; color: #666; line-height: 1.6; display: flex; align-items: start;">
                        <span style="color: #C9A961; margin-right: 0.75rem; font-weight: 600;">3.</span>
                        <span>Riceverai informazioni di tracciamento quando la box sarà spedita</span>
                    </li>
                </ul>
            </div>
            
            <!-- Azioni -->
            <div class="confirmation-actions" style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="my-subscription.php" 
                   class="btn-primary" 
                   style="display: inline-block; padding: 0.75rem 2rem; background: #C9A961; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 500; transition: all 0.3s;">
                    Vai al Mio Abbonamento
                </a>
                <a href="wine-club-subscriptions.php" 
                   class="btn-secondary" 
                   style="display: inline-block; padding: 0.75rem 2rem; background: #f8f9fa; color: #1a1a1a; text-decoration: none; border-radius: 8px; font-weight: 500; border: 1px solid #e0e0e0; transition: all 0.3s;">
                    Torna agli Abbonamenti
                </a>
            </div>
        </div>
    </div>
</section>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

