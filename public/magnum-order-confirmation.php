<?php
/**
 * Gift Order Confirmation
 * 
 * Pagina di conferma ordine generica per regali personalizzati (Magnum e Barolo DOCG)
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

// Ottieni ID ordine
$order_id = (int)($_GET['order_id'] ?? 0);
$paid = isset($_GET['paid']) && $_GET['paid'] == '1';

if (!$order_id) {
    header('Location: wine-club-gifts.php');
    exit;
}

// Ottieni i dettagli dell'ordine
$conn = db_connect();
$stmt = $conn->prepare("SELECT * FROM magnum_gift_orders WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    header('Location: wine-club-gifts.php');
    exit;
}

$order = $result->fetch_assoc();
$stmt->close();

// Determina il tipo di regalo
$gift_type = $order['gift_type'] ?? 'magnum'; // Default a 'magnum' per retrocompatibilità
$is_barolo_docg = ($gift_type === 'barolo_docg');

// Nomi e descrizioni in base al tipo
$gift_type_names = [
    'magnum' => 'Barolo Magnum',
    'barolo_docg' => 'Barolo DOCG'
];

$gift_type_name = $gift_type_names[$gift_type] ?? 'Regalo Personalizzato';
$personalization_page = $is_barolo_docg ? 'regali-wine-club/personalizza-barolo-docg.php' : 'regali-wine-club/personalizza-magnum.php';

// Titolo della pagina
$page_title = 'Conferma Ordine ' . $gift_type_name . ' - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS Order Confirmation -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-order-confirmation.css?v=<?php echo time(); ?>">

<!-- Magnum Order Confirmation -->
<section class="order-confirmation">
    <div class="confirmation-container">
        
        <!-- Header conferma -->
        <div class="confirmation-header">
            <div class="success-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                </svg>
            </div>
            <h1>Ordine confermato!</h1>
            <p>Grazie per il tuo acquisto. Il tuo ordine è stato ricevuto e verrà elaborato al più presto.</p>
        </div>
        
        <!-- Riepilogo Ordine Visibile -->
        <div class="order-summary-card" style="background: #fff; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 32px; margin-bottom: 32px;">
            <h2 style="margin-top: 0; margin-bottom: 24px; font-size: 1.5rem; color: #333; font-weight: 600;">Riepilogo Ordine</h2>
            
            <div class="summary-section" style="margin-bottom: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 1.1rem; color: #666; font-weight: 500;">Dettagli <?php echo htmlspecialchars($gift_type_name); ?></h3>
                <div style="background: #f8f8f8; border-radius: 8px; padding: 20px;">
                    <?php if (!$is_barolo_docg): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="color: #666;">Annata:</span>
                        <span style="color: #333; font-weight: 600;"><?php echo htmlspecialchars($order['vintage']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #666;">Dedica personalizzata:</span>
                        <span style="color: #333; font-style: italic;">"<?php echo htmlspecialchars($order['dedication']); ?>"</span>
                    </div>
                    <?php if ($order['is_gift'] && !empty($order['gift_recipient_name'])): ?>
                    <div style="display: flex; justify-content: space-between; margin-top: 12px; padding-top: 12px; border-top: 1px solid #e0e0e0;">
                        <span style="color: #666;">Destinatario regalo:</span>
                        <span style="color: #333; font-weight: 600;"><?php echo htmlspecialchars($order['gift_recipient_name'] . ' ' . $order['gift_recipient_surname']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="summary-section" style="margin-bottom: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 1.1rem; color: #666; font-weight: 500;">Riepilogo Costi</h3>
                <div style="background: #fafafa; border-radius: 8px; padding: 20px; border: 1px solid #e0e0e0;">
                    <?php if ($is_barolo_docg): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Barolo DOCG + scatola:</span>
                        <span style="color: #333; font-weight: 500;">€<?php echo number_format($order['base_price'], 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Personalizzazione etichetta:</span>
                        <span style="color: #333; font-weight: 500;">€20.00</span>
                    </div>
                    <?php else: ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Prezzo base personalizzazione:</span>
                        <span style="color: #333; font-weight: 500;">€<?php echo number_format($order['base_price'], 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Prezzo annata <?php echo htmlspecialchars($order['vintage']); ?>:</span>
                        <span style="color: #333; font-weight: 500;">€<?php echo number_format($order['vintage_price'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($order['shipping_cost']) && $order['shipping_cost'] > 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Spedizione<?php echo !empty($order['shipping_country']) ? ' (' . htmlspecialchars($order['shipping_country']) . ')' : ''; ?>:</span>
                        <span style="color: #333; font-weight: 500;">€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                    </div>
                    <?php elseif (isset($order['shipping_cost']) && $order['shipping_cost'] == 0): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e0e0e0;">
                        <span style="color: #666;">Spedizione:</span>
                        <span style="color: #10b981; font-weight: 500;">Gratuita</span>
                    </div>
                    <?php endif; ?>
                    <div style="display: flex; justify-content: space-between; margin-top: 16px; padding-top: 16px; border-top: 2px solid #333;">
                        <span style="font-size: 1.1rem; font-weight: 600; color: #333;">Totale ordine:</span>
                        <span style="font-size: 1.4rem; font-weight: 700; color: #a39067;">€<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="summary-section">
                <h3 style="margin-bottom: 16px; font-size: 1.1rem; color: #666; font-weight: 500;">Informazioni Ordine</h3>
                <div style="background: #f8f8f8; border-radius: 8px; padding: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="color: #666;">Numero ordine:</span>
                        <span style="color: #333; font-weight: 600;"><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <span style="color: #666;">Data ordine:</span>
                        <span style="color: #333;"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #666;">Stato pagamento:</span>
                        <span style="color: <?php echo $order['payment_status'] === 'paid' ? '#10b981' : '#f59e0b'; ?>; font-weight: 600;">
                            <?php 
                            $payment_labels = [
                                'paid' => 'Pagato',
                                'pending' => 'In attesa',
                                'unpaid' => 'Non pagato',
                                'failed' => 'Fallito'
                            ];
                            echo $payment_labels[$order['payment_status']] ?? $order['payment_status'];
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Azioni -->
        <div class="confirmation-actions">
            <a href="<?php echo htmlspecialchars($personalization_page); ?>" class="btn-primary">Crea un altro <?php echo htmlspecialchars($gift_type_name); ?></a>
            <?php if ($is_logged_in && $current_user): ?>
                <a href="magnum-my-gifts.php" class="btn-secondary">I miei regali</a>
            <?php endif; ?>
            <button onclick="printOrderDetails()" class="btn-secondary">Stampa ordine</button>
        </div>
        
        <!-- Box stampabile per i dettagli ordine -->
        <div id="printable-order" class="printable-order">
            <div class="printable-header">
                <h2>Dettagli Ordine</h2>
                <p class="print-date">Stampato il <?php echo date('d/m/Y H:i'); ?></p>
            </div>
            
            <div class="printable-order-info">
                <div class="print-info-row">
                    <span class="print-label">Numero ordine:</span>
                    <span class="print-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="print-info-row">
                    <span class="print-label">Data ordine:</span>
                    <span class="print-value"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="print-info-row">
                    <span class="print-label">Stato:</span>
                    <span class="print-value"><?php 
                        $status_labels = [
                            'pending' => 'In elaborazione',
                            'processing' => 'In preparazione',
                            'shipped' => 'Spedito',
                            'delivered' => 'Consegnato',
                            'cancelled' => 'Annullato'
                        ];
                        echo $status_labels[$order['status']] ?? $order['status'];
                    ?></span>
                </div>
                <div class="print-info-row">
                    <span class="print-label">Stato pagamento:</span>
                    <span class="print-value"><?php 
                        $payment_labels = [
                            'paid' => 'Pagato',
                            'pending' => 'In attesa',
                            'unpaid' => 'Non pagato',
                            'failed' => 'Fallito'
                        ];
                        echo $payment_labels[$order['payment_status']] ?? $order['payment_status'];
                    ?></span>
                </div>
                <?php if (!empty($order['payment_method'])): ?>
                <div class="print-info-row">
                    <span class="print-label">Metodo di pagamento:</span>
                    <span class="print-value"><?php 
                        $payment_method_labels = [
                            'card' => 'Carta di credito',
                            'stripe' => 'Carta di credito'
                        ];
                        echo $payment_method_labels[$order['payment_method']] ?? $order['payment_method'];
                    ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="printable-products">
                <h3>Dettagli <?php echo htmlspecialchars($gift_type_name); ?></h3>
                <div class="gift-details" style="background: #f8f8f8; border-radius: 8px; padding: 20px; margin-top: 16px;">
                    <?php if (!$is_barolo_docg): ?>
                    <div style="margin-bottom: 12px;">
                        <strong style="display: block; margin-bottom: 4px; color: #333;">Annata:</strong>
                        <span style="color: #666;"><?php echo htmlspecialchars($order['vintage']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div style="margin-bottom: 12px;">
                        <strong style="display: block; margin-bottom: 4px; color: #333;">Dedica personalizzata:</strong>
                        <span style="color: #666; font-style: italic;"><?php echo htmlspecialchars($order['dedication']); ?></span>
                    </div>
                    <div style="margin-bottom: 12px;">
                        <strong style="display: block; margin-bottom: 4px; color: #333;">Tipo:</strong>
                        <span style="color: #666;"><?php echo $order['is_gift'] ? 'Regalo' : 'Uso personale'; ?></span>
                    </div>
                    <?php if ($order['is_gift'] && !empty($order['gift_recipient_name'])): ?>
                    <div style="margin-bottom: 12px;">
                        <strong style="display: block; margin-bottom: 4px; color: #333;">Destinatario regalo:</strong>
                        <span style="color: #666;"><?php echo htmlspecialchars($order['gift_recipient_name'] . ' ' . $order['gift_recipient_surname']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="printable-shipping">
                <h3>Indirizzo di spedizione</h3>
                <div class="shipping-address" style="background: #f8f8f8; border-radius: 8px; padding: 20px; margin-top: 16px;">
                    <p style="margin: 0 0 8px 0; color: #333;">
                        <strong><?php echo htmlspecialchars($order['shipping_name'] . ' ' . $order['shipping_surname']); ?></strong>
                    </p>
                    <p style="margin: 0 0 8px 0; color: #666;">
                        <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                        <?php if (!empty($order['shipping_address2'])): ?>
                            <?php echo htmlspecialchars($order['shipping_address2']); ?><br>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($order['shipping_postal_code'] . ' ' . $order['shipping_city'] . ' (' . $order['shipping_province'] . ')'); ?>
                    </p>
                    <?php if (!empty($order['shipping_phone'])): ?>
                    <p style="margin: 0; color: #666;">
                        Tel: <?php echo htmlspecialchars($order['shipping_phone']); ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="printable-totals">
                <h3>Riepilogo costi</h3>
                <div class="order-summary-box" style="background: #fafafa; border-radius: 8px; padding: 24px; margin-top: 16px; border: 1px solid #e0e0e0;">
                    <table class="print-table" style="width: 100%; border-collapse: collapse;">
                        <tbody>
                            <?php if ($is_barolo_docg): ?>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Barolo DOCG + scatola:</td>
                                <td style="padding: 12px 0; text-align: right; color: #333; font-weight: 500;">€<?php echo number_format($order['base_price'], 2); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Personalizzazione etichetta:</td>
                                <td style="padding: 12px 0; text-align: right; color: #333; font-weight: 500;">€20.00</td>
                            </tr>
                            <?php else: ?>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Prezzo base personalizzazione:</td>
                                <td style="padding: 12px 0; text-align: right; color: #333; font-weight: 500;">€<?php echo number_format($order['base_price'], 2); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Prezzo annata <?php echo htmlspecialchars($order['vintage']); ?>:</td>
                                <td style="padding: 12px 0; text-align: right; color: #333; font-weight: 500;">€<?php echo number_format($order['vintage_price'], 2); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($order['shipping_cost']) && $order['shipping_cost'] > 0): ?>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Spedizione<?php echo !empty($order['shipping_country']) ? ' (' . htmlspecialchars($order['shipping_country']) . ')' : ''; ?>:</td>
                                <td style="padding: 12px 0; text-align: right; color: #333; font-weight: 500;">€<?php echo number_format($order['shipping_cost'], 2); ?></td>
                            </tr>
                            <?php elseif (!empty($order['shipping_cost']) && $order['shipping_cost'] == 0): ?>
                            <tr>
                                <td style="padding: 12px 0; color: #666; font-size: 0.95rem;">Spedizione:</td>
                                <td style="padding: 12px 0; text-align: right; color: #10b981; font-weight: 500;">Gratuita</td>
                            </tr>
                            <?php endif; ?>
                            <tr style="border-top: 2px solid #333; margin-top: 8px;">
                                <td style="padding: 16px 0 0 0; font-weight: 600; color: #333; font-size: 1.1rem;">Totale ordine:</td>
                                <td style="padding: 16px 0 0 0; text-align: right; font-weight: 700; font-size: 1.3rem; color: #a39067;">€<?php echo number_format($order['total_amount'], 2); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <?php if (!empty($order['motivation'])): ?>
            <div class="printable-motivation" style="margin-top: 24px; padding-top: 24px; border-top: 1px solid #eee;">
                <p style="color: #666; font-size: 0.9em;">
                    <strong>Motivazione acquisto:</strong> <?php echo htmlspecialchars($order['motivation']); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
        
    </div>
</section>

<script>
function printOrderDetails() {
    const printContent = document.getElementById('printable-order').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

