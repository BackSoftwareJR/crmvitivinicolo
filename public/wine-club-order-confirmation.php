<?php
/**
 * Wine Club Order Confirmation
 * 
 * Pagina di conferma ordine per il Wine Club Shop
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

// Ottieni ID ordine
$order_id = (int)($_GET['order_id'] ?? 0);

if (!$is_wine_club_member || !$order_id) {
    header('Location: wine-club-shop.php');
    exit;
}

// Carica il modello
require_once BASEPATH . '/admin/models/WineClubShopModel.php';

// Ottieni i dettagli dell'ordine
$order = WineClubShopModel::getOrderById($order_id);

if (!$order || $order['user_id'] != $current_user['id']) {
    header('Location: wine-club-shop.php');
    exit;
}

// Ottieni gli elementi dell'ordine
$order_items = WineClubShopModel::getOrderItems($order_id);

// Titolo della pagina
$page_title = 'Conferma Ordine - Wine Club - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- CSS Order Confirmation -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/wine-club-order-confirmation.css?v=<?php echo time(); ?>">

<!-- Wine Club Order Confirmation -->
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
        
        <!-- Azioni -->
        <div class="confirmation-actions">
            <a href="wine-club-shop.php" class="btn-primary">Continua lo shopping</a>
            <a href="wine-club-myorders.php" class="btn-secondary">I miei ordini</a>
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
                    <span class="print-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="print-info-row">
                    <span class="print-label">Stato:</span>
                    <span class="print-value"><?php 
                        $status_labels = [
                            'pending' => 'In elaborazione',
                            'confirmed' => 'Confermato',
                            'processing' => 'In preparazione',
                            'shipped' => 'Spedito',
                            'delivered' => 'Consegnato',
                            'cancelled' => 'Annullato'
                        ];
                        echo $status_labels[$order['status']] ?? $order['status'];
                    ?></span>
                </div>
                <div class="print-info-row">
                    <span class="print-label">Metodo di pagamento:</span>
                    <span class="print-value"><?php 
                        $payment_labels = [
                            'bank_transfer' => 'Bonifico bancario',
                            'stripe' => 'Carta di credito',
                            'paypal' => 'PayPal'
                        ];
                        echo $payment_labels[$order['payment_method']] ?? $order['payment_method'];
                    ?></span>
                </div>
            </div>
            
            <div class="printable-products">
                <h3>Prodotti ordinati</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Prodotto</th>
                            <th>Quantità</th>
                            <th>Prezzo unitario</th>
                            <th>Totale</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                <span class="print-detail"><?php echo $item['vintage_year']; ?> - <?php echo $item['format']; ?></span>
                            </td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>€<?php echo number_format($item['unit_price'], 2); ?></td>
                            <td>€<?php echo number_format($item['total_price'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="printable-totals">
                <div class="print-total-row">
                    <span>Subtotale:</span>
                    <span>€<?php echo number_format($order['total_amount'], 2); ?></span>
                </div>
                <?php if ($order['shipping_cost'] > 0): ?>
                <div class="print-total-row">
                    <span>Spedizione:</span>
                    <span>€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                </div>
                <?php else: ?>
                <div class="print-total-row">
                    <span>Spedizione:</span>
                    <span>Gratuita</span>
                </div>
                <?php endif; ?>
                <?php if ($order['discount_amount'] > 0): ?>
                <div class="print-total-row">
                    <span>Sconto:</span>
                    <span>-€<?php echo number_format($order['discount_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="print-total-row print-total-final">
                    <span>Totale:</span>
                    <span>€<?php echo number_format($order['final_amount'], 2); ?></span>
                </div>
            </div>
        </div>
        
        <!-- Dettagli ordine -->
        <div class="order-details">
            <div class="order-info">
                <h2>Dettagli ordine</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="label">Numero ordine:</span>
                        <span class="value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Data ordine:</span>
                        <span class="value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">Stato:</span>
                        <span class="value status-<?php echo $order['status']; ?>">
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
                    </div>
                    <div class="info-item">
                        <span class="label">Metodo di pagamento:</span>
                        <span class="value">
                            <?php 
                            $payment_labels = [
                                'bank_transfer' => 'Bonifico bancario',
                                'stripe' => 'Carta di credito',
                                'paypal' => 'PayPal'
                            ];
                            echo $payment_labels[$order['payment_method']] ?? $order['payment_method'];
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Riepilogo prodotti -->
            <div class="order-items">
                <h3>Prodotti ordinati</h3>
                <div class="items-list">
                    <?php foreach ($order_items as $item): ?>
                    <div class="item-row">
                        <div class="item-details">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p><?php echo $item['vintage_year']; ?> - <?php echo $item['format']; ?></p>
                        </div>
                        <div class="item-quantity">
                            <span><?php echo $item['quantity']; ?>x</span>
                        </div>
                        <div class="item-price">
                            <span>€<?php echo number_format($item['unit_price'], 2); ?></span>
                        </div>
                        <div class="item-total">
                            <span>€<?php echo number_format($item['total_price'], 2); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Totali -->
                <div class="order-totals">
                    <div class="total-row">
                        <span>Subtotale:</span>
                        <span>€<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    
                    <?php if ($order['shipping_cost'] > 0): ?>
                    <div class="total-row">
                        <span>Spedizione:</span>
                        <span>€<?php echo number_format($order['shipping_cost'], 2); ?></span>
                    </div>
                    <?php else: ?>
                    <div class="total-row">
                        <span>Spedizione:</span>
                        <span class="free-shipping">Gratuita</span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($order['discount_amount'] > 0): ?>
                    <div class="total-row discount">
                        <span>Sconto:</span>
                        <span>-€<?php echo number_format($order['discount_amount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="total-row final">
                        <span>Totale:</span>
                        <span>€<?php echo number_format($order['final_amount'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Informazioni spedizione -->
        <div class="shipping-info">
            <h3>Informazioni spedizione</h3>
            <div class="shipping-details">
                <div class="shipping-address">
                    <h4>Indirizzo di spedizione:</h4>
                    <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                </div>
                
                <div class="shipping-timeline">
                    <h4>Prossimi passi:</h4>
                    <div class="timeline">
                        <div class="timeline-item completed">
                            <div class="timeline-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                                </svg>
                            </div>
                            <div class="timeline-content">
                                <strong>Ordine confermato</strong>
                                <p>Il tuo ordine è stato ricevuto e verrà elaborato</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($order['status'], ['confirmed', 'processing', 'shipped', 'delivered']) ? 'completed' : ''; ?>">
                            <div class="timeline-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="M12 6v6l4 2"></path>
                                </svg>
                            </div>
                            <div class="timeline-content">
                                <strong>In preparazione</strong>
                                <p>I tuoi vini vengono preparati per la spedizione</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($order['status'], ['shipped', 'delivered']) ? 'completed' : ''; ?>">
                            <div class="timeline-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    <polyline points="3.27,6.96 12,12.01 20.73,6.96"></polyline>
                                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                </svg>
                            </div>
                            <div class="timeline-content">
                                <strong>Spedito</strong>
                                <p>Il tuo ordine è stato spedito e arriverà in 7-10 giorni lavorativi</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $order['status'] === 'delivered' ? 'completed' : ''; ?>">
                            <div class="timeline-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                                </svg>
                            </div>
                            <div class="timeline-content">
                                <strong>Consegnato</strong>
                                <p>Il tuo ordine è stato consegnato con successo</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Note ordine -->
        <?php if (!empty($order['notes'])): ?>
        <div class="order-notes">
            <h3>Note per l'ordine</h3>
            <p><?php echo nl2br(htmlspecialchars($order['notes'])); ?></p>
        </div>
        <?php endif; ?>
        
        <!-- Informazioni aggiuntive -->
        <div class="additional-info">
            <div class="info-card">
                <h4>Hai bisogno di aiuto?</h4>
                <p>Se hai domande sul tuo ordine o hai bisogno di assistenza, non esitare a contattarci.</p>
                <a href="https://josettasaffirio.com/it/contatti/" class="btn-secondary" target="_blank" rel="noopener noreferrer">Contattaci</a>
            </div>
        </div>
    </div>
</section>

<script>
function printOrderDetails() {
    // Aggiungi una classe al body per attivare la modalità stampa
    document.body.classList.add('printing');
    
    // Stampa
    window.print();
    
    // Rimuovi la classe dopo la stampa
    setTimeout(() => {
        document.body.classList.remove('printing');
    }, 100);
}
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
