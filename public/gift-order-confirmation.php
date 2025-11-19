<?php
/**
 * Conferma Ordine Regalo
 * 
 * Pagina di conferma per ordini di regali personalizzati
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

// Verifica parametro ordine
$order_number = $_GET['order'] ?? '';

if (empty($order_number)) {
    header('Location: wine-club-gifts.php');
    exit;
}

// Recupera i dati dell'ordine
$order = db_select_one('gift_orders', '*', 'order_number = ?', 's', [$order_number]);

if (!$order || $order['user_id'] != $current_user['id']) {
    header('Location: wine-club-gifts.php');
    exit;
}

// Decodifica i dati di personalizzazione
$customization = json_decode($order['customization_data'], true) ?? [];

// Titolo della pagina
$page_title = 'Conferma Ordine - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Order Confirmation Section -->
<section class="order-confirmation">
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="success-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <h1>Ordine Confermato!</h1>
            <p class="confirmation-subtitle">Grazie per aver scelto i nostri regali personalizzati</p>
        </div>
        
        <div class="order-details">
            <div class="order-info">
                <h2>Dettagli Ordine</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Numero Ordine:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Data:</span>
                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tipo Regalo:</span>
                        <span class="info-value">
                            <?php 
                            echo $order['gift_type'] === 'magnum' ? 'Barolo Magnum Personalizzato' : 'Barolo DOCG con Etichetta Personalizzata';
                            ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Stato:</span>
                        <span class="info-value status-<?php echo $order['status']; ?>">
                            <?php 
                            $status_labels = [
                                'pending' => 'In elaborazione',
                                'processing' => 'In lavorazione',
                                'shipped' => 'Spedito',
                                'delivered' => 'Consegnato',
                                'cancelled' => 'Annullato'
                            ];
                            echo $status_labels[$order['status']] ?? 'Sconosciuto';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="customization-details">
                <h2>Personalizzazione</h2>
                <div class="customization-preview">
                    <?php if ($order['gift_type'] === 'magnum'): ?>
                        <div class="preview-item">
                            <?php if (!empty($customization['name'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Nome:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['name']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($customization['date'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Data:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['date']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($customization['dedication'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Dedica:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['dedication']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="preview-item">
                            <?php if (!empty($customization['text'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Frase:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['text']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($customization['name'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Nome:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['name']); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($customization['dedication'])): ?>
                                <div class="custom-field">
                                    <span class="field-label">Dedica:</span>
                                    <span class="field-value"><?php echo htmlspecialchars($customization['dedication']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="recipient-details">
                <h2>Destinatario</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nome:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['recipient_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['recipient_email']); ?></span>
                    </div>
                    <?php if (!empty($order['recipient_phone'])): ?>
                    <div class="info-item">
                        <span class="info-label">Telefono:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['recipient_phone']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="shipping-details">
                <h2>Indirizzo di Spedizione</h2>
                <div class="shipping-address">
                    <p><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                    <p><?php echo htmlspecialchars($order['shipping_postal_code'] . ' ' . $order['shipping_city']); ?></p>
                    <p><?php echo htmlspecialchars($order['shipping_country']); ?></p>
                </div>
            </div>
            
            <div class="pricing-details">
                <h2>Riepilogo Prezzi</h2>
                <div class="price-breakdown">
                    <?php if ($order['base_price'] > 0): ?>
                    <div class="price-item">
                        <span class="price-label">Prodotto base:</span>
                        <span class="price-amount">€<?php echo number_format($order['base_price'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="price-item">
                        <span class="price-label">Personalizzazione:</span>
                        <span class="price-amount">€<?php echo number_format($order['customization_price'], 2); ?></span>
                    </div>
                    <div class="price-item total">
                        <span class="price-label">Totale:</span>
                        <span class="price-amount">€<?php echo number_format($order['total_price'], 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="confirmation-actions">
            <a href="wine-club-gifts.php" class="btn-primary">Torna alle Idee Regalo</a>
            <a href="dashboard.php" class="btn-secondary">Vai alla Dashboard</a>
        </div>
        
        <div class="next-steps">
            <h3>Prossimi Passi</h3>
            <div class="steps-list">
                <div class="step-item">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h4>Conferma Ordine</h4>
                        <p>Riceverai una email di conferma con tutti i dettagli del tuo ordine.</p>
                    </div>
                </div>
                <div class="step-item">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h4>Personalizzazione</h4>
                        <p>Il nostro team personalizzerà la tua bottiglia secondo le tue specifiche.</p>
                    </div>
                </div>
                <div class="step-item">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h4>Spedizione</h4>
                        <p>Riceverai un tracking number per seguire la spedizione del tuo regalo.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Order Confirmation Styles */
.order-confirmation {
    padding: 4rem 0;
    background: var(--white);
    min-height: 80vh;
}

.confirmation-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 2rem;
}

.confirmation-header {
    text-align: center;
    margin-bottom: 3rem;
}

.success-icon {
    color: #16a34a;
    margin-bottom: 1.5rem;
}

.confirmation-header h1 {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.confirmation-subtitle {
    font-size: 1.1rem;
    color: var(--text-light);
    margin: 0;
}

.order-details {
    background: #f8f9fa;
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 3rem;
}

.order-details h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1.5rem;
    border-bottom: 2px solid var(--accent-gold);
    padding-bottom: 0.5rem;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #e5e7eb;
}

.info-label {
    font-weight: 600;
    color: var(--text-dark);
}

.info-value {
    color: var(--text-light);
    text-align: right;
}

.status-pending { color: #f59e0b; }
.status-processing { color: #3b82f6; }
.status-shipped { color: #8b5cf6; }
.status-delivered { color: #16a34a; }
.status-cancelled { color: #dc2626; }

.customization-preview {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #e5e7eb;
}

.custom-field {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.custom-field:last-child {
    border-bottom: none;
}

.field-label {
    font-weight: 600;
    color: var(--text-dark);
}

.field-value {
    color: var(--text-light);
    text-align: right;
    font-style: italic;
}

.shipping-address {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #e5e7eb;
}

.shipping-address p {
    margin: 0 0 0.5rem 0;
    color: var(--text-dark);
}

.shipping-address p:last-child {
    margin-bottom: 0;
}

.price-breakdown {
    background: var(--white);
    border-radius: 12px;
    padding: 1.5rem;
    border: 1px solid #e5e7eb;
}

.price-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.price-item:last-child {
    border-bottom: none;
}

.price-item.total {
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--accent-gold);
    border-top: 2px solid var(--accent-gold);
    margin-top: 0.5rem;
    padding-top: 1rem;
}

.price-label {
    color: var(--text-dark);
}

.price-amount {
    color: var(--accent-gold);
    font-weight: 600;
}

.confirmation-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-bottom: 3rem;
    flex-wrap: wrap;
}

.btn-primary,
.btn-secondary {
    padding: 1rem 2rem;
    border-radius: 12px;
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    text-align: center;
    transition: var(--transition);
    cursor: pointer;
    border: none;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    min-width: 200px;
}

.btn-primary {
    background: var(--accent-gold);
    color: var(--white);
}

.btn-primary:hover {
    background: #8B7A5A;
    transform: translateY(-2px);
}

.btn-secondary {
    background: transparent;
    color: var(--accent-gold);
    border: 2px solid var(--accent-gold);
}

.btn-secondary:hover {
    background: var(--accent-gold);
    color: var(--white);
    transform: translateY(-2px);
}

.next-steps {
    background: rgba(163, 144, 103, 0.05);
    border-radius: 16px;
    padding: 2rem;
    border: 1px solid rgba(163, 144, 103, 0.1);
}

.next-steps h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1.5rem;
    text-align: center;
}

.steps-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
}

.step-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.step-number {
    width: 40px;
    height: 40px;
    background: var(--accent-gold);
    color: var(--white);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
    flex-shrink: 0;
}

.step-content h4 {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.step-content p {
    color: var(--text-light);
    line-height: 1.5;
    margin: 0;
}

@media (max-width: 768px) {
    .confirmation-container {
        padding: 0 1rem;
    }
    
    .confirmation-header h1 {
        font-size: 2rem;
    }
    
    .order-details {
        padding: 1.5rem;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .confirmation-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
        max-width: 300px;
    }
    
    .steps-list {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
