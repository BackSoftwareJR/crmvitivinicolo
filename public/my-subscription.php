<?php
/**
 * My Subscription
 * 
 * Pagina per visualizzare e gestire il proprio abbonamento Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/subscriptions.php';
require_once BASEPATH . '/admin/models/SubscriptionBoxModel.php';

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

// Ottieni l'abbonamento attivo dell'utente
$subscription = null;
$has_active_subscription = false;

if ($is_wine_club_member && $current_user) {
    $subscription = get_active_user_subscription($current_user['id']);
    $has_active_subscription = $subscription !== false && $subscription !== null;
    
    // Ottieni tutte le box dell'abbonamento
    $boxes = [];
    $calculated_payment_status = 'pending'; // Default
    if ($has_active_subscription) {
        $boxes = SubscriptionBoxModel::getBoxesBySubscriptionId($subscription['id']);
        // Ordina per numero box (più recente prima)
        usort($boxes, function($a, $b) {
            return $b['box_number'] - $a['box_number'];
        });
        
        // Calcola lo stato pagamento basandosi sulle box
        if (!empty($boxes)) {
            // Trova la box più recente con pagamento in attesa
            $has_pending = false;
            $has_paid = false;
            $has_failed = false;
            
            foreach ($boxes as $box) {
                if ($box['payment_status'] === 'pending') {
                    $has_pending = true;
                } elseif ($box['payment_status'] === 'paid') {
                    $has_paid = true;
                } elseif ($box['payment_status'] === 'failed') {
                    $has_failed = true;
                }
            }
            
            // Priorità: pending > paid > failed
            if ($has_pending) {
                $calculated_payment_status = 'pending';
            } elseif ($has_paid && !$has_pending) {
                $calculated_payment_status = 'paid';
            } elseif ($has_failed) {
                $calculated_payment_status = 'failed';
            }
        }
    }
}

// Titolo della pagina
$page_title = 'Il Mio Abbonamento - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<section class="my-subscription">
    <div class="subscription-container">
        
        <?php if (!$is_wine_club_member): ?>
        <!-- Accesso negato -->
        <div class="subscription-denied">
            <div class="denied-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <circle cx="12" cy="16" r="1"></circle>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <h2>Accesso riservato</h2>
            <p>Questa sezione è riservata ai membri del Wine Club.<br>Iscriviti gratuitamente per accedere agli abbonamenti.</p>
            <a href="wine-club.php" class="btn-primary">ENTRA NEL CLUB</a>
        </div>
        
        <?php elseif (!$has_active_subscription): ?>
        <!-- Nessun abbonamento attivo -->
        <div class="no-subscription">
            <div class="no-subscription-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="7.5 4.21 12 6.81 16.5 4.21"></polyline>
                    <polyline points="7.5 19.79 7.5 14.6 3 12"></polyline>
                    <polyline points="21 12 16.5 14.6 16.5 19.79"></polyline>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
            </div>
            <h2>Nessun abbonamento attivo</h2>
            <p>Non hai ancora sottoscritto un abbonamento.<br>Scegli il tuo abbonamento e ricevi una box ogni 4 mesi.</p>
            <a href="wine-club-subscriptions.php" class="btn-primary">SCEGLI IL TUO ABBONAMENTO</a>
        </div>
        
        <?php else: ?>
        <!-- Dettagli abbonamento -->
        
        <!-- Header abbonamento -->
        <div class="subscription-header">
            <div class="header-content">
                <div class="header-title">
                    <h1>Il mio abbonamento</h1>
                    <p class="subscription-number">n. <?php echo htmlspecialchars($subscription['subscription_number']); ?></p>
                </div>
                
                <div class="header-badge">
                    <?php if ($subscription['status'] === 'active'): ?>
                        <span class="badge active">Attivo</span>
                    <?php elseif ($subscription['status'] === 'paused'): ?>
                        <span class="badge paused">In pausa</span>
                    <?php elseif ($subscription['status'] === 'cancelled'): ?>
                        <span class="badge cancelled">Cancellato</span>
                    <?php else: ?>
                        <span class="badge expired">Scaduto</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="subscription-details-grid">
            
            <!-- Card Info abbonamento -->
            <div class="detail-card">
                <div class="card-header">
                    <h3>Informazioni abbonamento</h3>
                </div>
                <div class="card-content">
                    <div class="info-row">
                        <div class="info-label">Tipo abbonamento</div>
                        <div class="info-value">
                            <?php if ($subscription['type'] === 'box_6'): ?>
                                Abbonamento Radici (6 bottiglie)
                            <?php else: ?>
                                Abbonamento Cru (12 bottiglie)
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Data inizio</div>
                        <div class="info-value">
                            <?php echo date('d/m/Y', strtotime($subscription['start_date'])); ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Prossimo rinnovo</div>
                        <div class="info-value">
                            <?php if ($subscription['renewal_date']): ?>
                                <?php echo date('d/m/Y', strtotime($subscription['renewal_date'])); ?>
                            <?php else: ?>
                                Non programmato
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Card Pagamento -->
            <div class="detail-card">
                <div class="card-header">
                    <h3>Pagamento</h3>
                </div>
                <div class="card-content">
                    <div class="info-row">
                        <div class="info-label">Importo</div>
                        <div class="info-value price">
                            €<?php echo number_format($subscription['price'], 2); ?>
                        </div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-label">Stato pagamento</div>
                        <div class="info-value">
                            <?php
                            // Usa lo stato calcolato dalle box se disponibile, altrimenti quello dell'abbonamento
                            $display_payment_status = isset($calculated_payment_status) ? $calculated_payment_status : ($subscription['payment_status'] ?? 'pending');
                            
                            if ($display_payment_status === 'paid'): ?>
                                <span class="status-paid">Pagato</span>
                            <?php elseif ($display_payment_status === 'pending'): ?>
                                <span class="status-pending">In attesa</span>
                            <?php elseif ($display_payment_status === 'failed'): ?>
                                <span class="status-failed">Fallito</span>
                            <?php else: ?>
                                <span class="status-failed">Non riuscito</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($subscription['payment_method'])): ?>
                    <div class="info-row">
                        <div class="info-label">Metodo di pagamento</div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($subscription['payment_method']); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    </div>
            </div>
            
            <!-- Card Spedizione -->
            <div class="detail-card">
                <div class="card-header">
                    <h3>Indirizzo di spedizione</h3>
                </div>
                <div class="card-content">
                    <div class="shipping-address">
                        <?php if (!empty($subscription['shipping_address'])): ?>
                            <p><?php echo nl2br(htmlspecialchars($subscription['shipping_address'])); ?></p>
                        <?php else: ?>
                            <p class="no-data">Non specificato</p>
                        <?php endif; ?>
                        
                        <?php if (!empty($subscription['shipping_city'])): ?>
                            <p><?php echo htmlspecialchars($subscription['shipping_city']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($subscription['shipping_postal_code'])): ?>
                            <p>CAP: <?php echo htmlspecialchars($subscription['shipping_postal_code']); ?></p>
                        <?php endif; ?>
                        
                        <?php if (!empty($subscription['shipping_country'])): ?>
                            <p><?php echo htmlspecialchars($subscription['shipping_country']); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="shipping-note">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 8H17V4H3C1.9 4 1 4.9 1 6V17H3C3 18.66 4.34 20 6 20S9 18.66 9 17H15C15 18.66 16.34 20 18 20S21 18.66 21 17H23V12L20 8Z"></path>
                        </svg>
                        <span>Spedizione inclusa in tutta Italia</span>
                    </div>
                </div>
            </div>
            
            <!-- Card Le tue Box -->
            <div class="detail-card" style="grid-column: 1 / -1;">
                <div class="card-header">
                    <h3>Le tue Box</h3>
                </div>
                <div class="card-content">
                    <?php if (empty($boxes)): ?>
                    <div class="empty-state" style="text-align: center; padding: 2rem;">
                        <p style="color: #666;">Nessuna box ancora creata per questo abbonamento.</p>
                        <p style="color: #999; font-size: 0.9rem; margin-top: 0.5rem;">Riceverai una notifica quando sarà disponibile una nuova box.</p>
                    </div>
                    <?php else: ?>
                    <div class="boxes-list" style="display: grid; gap: 1rem;">
                        <?php foreach ($boxes as $box): ?>
                        <div class="box-item" style="background: #f8f9fa; border-radius: 8px; padding: 1.5rem; border: 1px solid #e0e0e0;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                                <div>
                                    <h4 style="font-size: 1.1rem; font-weight: 600; color: #1a1a1a; margin-bottom: 0.25rem;">
                                        Box <?php echo $box['box_number']; ?> - <?php echo htmlspecialchars($box['box_order_number']); ?>
                                    </h4>
                                    <p style="color: #666; font-size: 0.9rem;">
                                        <?php echo $box['type'] === 'box_6' ? 'Radici (6 bottiglie)' : 'Cru (12 bottiglie)'; ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 1.25rem; font-weight: 600; color: #1a1a1a; margin-bottom: 0.25rem;">
                                        €<?php echo number_format($box['price'], 2); ?>
                                    </div>
                                    <span class="status-badge" style="display: inline-block; padding: 0.25rem 0.75rem; border-radius: 6px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase;">
                    <?php
                                        $status_labels = [
                                            'pending' => ['label' => 'In attesa', 'class' => 'bg-yellow-100 text-yellow-800'],
                                            'processing' => ['label' => 'In preparazione', 'class' => 'bg-blue-100 text-blue-800'],
                                            'shipped' => ['label' => 'Spedita', 'class' => 'bg-green-100 text-green-800'],
                                            'cancelled' => ['label' => 'Annullata', 'class' => 'bg-red-100 text-red-800']
                                        ];
                                        $status_info = $status_labels[$box['status']] ?? ['label' => ucfirst($box['status']), 'class' => 'bg-gray-100 text-gray-800'];
                                        ?>
                                        <span class="<?php echo $status_info['class']; ?>"><?php echo $status_info['label']; ?></span>
                                    </span>
                                </div>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 1rem; padding-top: 1rem; border-top: 1px solid #e0e0e0;">
                                <div>
                                    <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.25rem;">Stato Pagamento</div>
                                    <div style="font-weight: 600; color: #1a1a1a;">
                                        <?php
                                        $payment_labels = [
                                            'pending' => 'In attesa',
                                            'paid' => 'Pagato',
                                            'failed' => 'Fallito',
                                            'cancelled' => 'Annullato'
                                        ];
                                        echo $payment_labels[$box['payment_status']] ?? ucfirst($box['payment_status']);
                                        ?>
                                </div>
                                </div>
                                <?php if ($box['shipping_date']): ?>
                                <div>
                                    <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.25rem;">Data Spedizione</div>
                                    <div style="font-weight: 600; color: #1a1a1a;">
                                        <?php echo date('d/m/Y', strtotime($box['shipping_date'])); ?>
                                </div>
                            </div>
                                <?php endif; ?>
                                <?php if ($box['tracking_number']): ?>
                                <div>
                                    <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.25rem;">Tracking</div>
                                    <a href="<?php echo htmlspecialchars($box['tracking_number']); ?>" target="_blank" style="color: #C9A961; text-decoration: none; font-weight: 600;">
                                        Visualizza <i class="fas fa-external-link-alt" style="font-size: 0.7rem;"></i>
                                    </a>
                        </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($box['payment_status'] === 'pending'): ?>
                            <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e0e0e0;">
                                <a href="subscription-checkout.php?subscription_id=<?php echo $subscription['id']; ?>&box_id=<?php echo $box['id']; ?>" 
                                   class="btn-primary" 
                                   style="display: inline-block; padding: 0.75rem 1.5rem; background: #C9A961; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 500; transition: all 0.3s;">
                                    <i class="fas fa-credit-card"></i>
                                    Paga Ora
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Card Azioni -->
            <div class="detail-card actions-card">
                <div class="card-header">
                    <h3>Gestisci abbonamento</h3>
                </div>
                <div class="card-content">
                    <div class="actions-note">
                        <p>Hai bisogno di modificare o cancellare il tuo abbonamento?</p>
                        <p>Contattaci tramite email o telefono.</p>
                    </div>
                    
                    <div class="actions-buttons">
                        <a href="mailto:info@josettasaffirio.com" class="btn-secondary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            Scrivici
                        </a>
                        
                        <a href="wine-club-subscriptions.php" class="btn-primary">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            </svg>
                            Vedi altri abbonamenti
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <?php endif; ?>
    </div>
</section>

<style>
.my-subscription {
    padding: 60px 0;
    background: #fafafa;
    min-height: 100vh;
}

.subscription-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.subscription-denied,
.no-subscription {
    text-align: center;
    background: white;
    padding: 80px 40px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.denied-icon,
.no-subscription-icon {
    margin: 0 auto 30px;
    width: 100px;
    height: 100px;
    color: #A39067;
}

.denied-icon svg,
.no-subscription-icon svg {
    width: 100%;
    height: 100%;
}

.subscription-denied h2,
.no-subscription h2 {
    font-family: var(--font-primary);
    font-size: 2.2rem;
    font-weight: 300;
    margin-bottom: 20px;
    color: #2c2c2c;
}

.subscription-denied p,
.no-subscription p {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 40px;
    line-height: 1.6;
}

.subscription-header {
    background: white;
    padding: 50px 40px;
    border-radius: 16px;
    margin-top: 80px;
    margin-bottom: 40px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    color: #2c2c2c;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 20px;
}

.header-title h1 {
    font-family: var(--font-primary);
    font-size: 2.5rem;
    font-weight: 300;
    margin-bottom: 10px;
    letter-spacing: -0.5px;
}

.subscription-number {
    color: #666;
    font-size: 0.95rem;
}

.header-badge .badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 500;
}

.badge.active {
    background: #4caf50;
    color: white;
}

.badge.paused {
    background: #ff9800;
    color: white;
}

.badge.cancelled {
    background: #f44336;
    color: white;
}

.badge.expired {
    background: #999;
    color: white;
}

.subscription-details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 30px;
}

.detail-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
}

.detail-card.actions-card {
    grid-column: 1 / -1;
}

.card-header {
    padding: 25px 30px;
    border-bottom: 1px solid #f0f0f0;
    background: #fafafa;
}

.card-header h3 {
    font-family: var(--font-primary);
    font-size: 1.3rem;
    font-weight: 400;
    color: #2c2c2c;
}

.card-content {
    padding: 30px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #f5f5f5;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 500;
    color: #666;
    font-size: 0.95rem;
}

.info-value {
    text-align: right;
    color: #2c2c2c;
    font-weight: 400;
}

.info-value.price {
    font-size: 1.3rem;
    font-weight: 300;
    color: #A39067;
}

.status-paid,
.status-pending,
.status-failed {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-paid {
    background: #e8f5e9;
    color: #4caf50;
}

.status-pending {
    background: #fff3e0;
    color: #ff9800;
}

.status-failed {
    background: #ffebee;
    color: #f44336;
}

.shipping-address {
    margin-bottom: 20px;
}

.shipping-address p {
    margin: 0 0 8px 0;
    color: #2c2c2c;
    line-height: 1.6;
}

.no-data {
    color: #999;
    font-style: italic;
}

.shipping-note {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    color: #666;
    font-size: 0.9rem;
}

.shipping-note svg {
    flex-shrink: 0;
    color: #A39067;
}

/* Payment Link styles */
.payment-link-section {
    margin-top: 20px;
}

.payment-link-card {
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border: 2px solid #A39067;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(163, 144, 103, 0.1);
}

.payment-link-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
    color: #A39067;
    font-weight: 600;
}

.payment-link-header svg {
    flex-shrink: 0;
}

.payment-link-content {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.payment-link-message {
    color: #2c2c2c;
    font-size: 0.95rem;
    line-height: 1.6;
    margin: 0;
}

.payment-link-expiry {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #666;
    font-size: 0.85rem;
    margin: 0;
}

.payment-link-expiry i {
    color: #A39067;
}

.payment-link-expired {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #f44336;
    font-size: 0.9rem;
    padding: 12px;
    background: #ffebee;
    border-radius: 8px;
    margin: 0;
}

.payment-link-expired i {
    flex-shrink: 0;
}

.payment-link-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #A39067;
    color: white;
    padding: 14px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    margin-top: 8px;
    border: none;
    cursor: pointer;
}

.payment-link-button:hover {
    background: #C9A961;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.3);
}

.payment-link-button:active {
    transform: translateY(0);
}

.payment-link-button i {
    font-size: 1.1rem;
}

/* Shipment styles */
.shipment-active {
    padding: 10px 0;
}

.shipment-status-badge {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    background: #e8f5e9;
    border-radius: 8px;
    margin-bottom: 20px;
}

.shipment-status-badge svg {
    flex-shrink: 0;
    color: #4caf50;
}

.shipment-status-badge .status-label {
    font-weight: 500;
    color: #4caf50;
    font-size: 0.95rem;
}

.shipment-details {
    margin-top: 20px;
}

.shipment-empty {
    text-align: center;
    padding: 40px 20px;
}

.empty-icon {
    margin: 0 auto 20px;
    width: 64px;
    height: 64px;
    color: #ccc;
    display: flex;
    align-items: center;
    justify-content: center;
}

.empty-icon svg {
    width: 100%;
    height: 100%;
}

.empty-message {
    font-size: 1.1rem;
    font-weight: 400;
    color: #666;
    margin-bottom: 10px;
}

.empty-subtitle {
    font-size: 0.9rem;
    color: #999;
    line-height: 1.6;
    margin: 0;
}

.payment-note {
    margin-top: 20px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 3px solid #A39067;
}

.payment-note p {
    margin: 0;
    font-size: 0.9rem;
    color: #666;
}

.actions-note {
    margin-bottom: 25px;
}

.actions-note p {
    margin: 0 0 10px 0;
    color: #666;
    line-height: 1.6;
}

.actions-note p:last-child {
    margin-bottom: 0;
}

.actions-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.actions-buttons a {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 16px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-secondary {
    background: white;
    color: #2c2c2c;
    border: 1px solid #ddd;
}

.btn-secondary:hover {
    border-color: #A39067;
    color: #A39067;
}

.btn-primary {
    background: #A39067;
    color: white;
}

.btn-primary:hover {
    background: #8b7554;
    transform: translateY(-2px);
}

.btn-primary svg,
.btn-secondary svg {
    flex-shrink: 0;
}

/* Responsive */
@media (max-width: 968px) {
    .subscription-details-grid {
        grid-template-columns: 1fr;
    }
    
    .detail-card.actions-card {
        grid-column: 1;
    }
    
    .actions-buttons {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .my-subscription {
        padding: 40px 0;
    }
    
    .subscription-header {
        padding: 30px 20px;
        margin-top: 60px;
    }
    
    .header-title h1 {
        font-size: 1.8rem;
    }
    
    .card-content {
        padding: 20px;
    }
    
    .subscription-denied,
    .no-subscription {
        padding: 60px 20px;
    }
    
    /* Ridurre grandezza CTA su mobile */
    .btn-primary,
    .btn-secondary,
    .actions-buttons a,
    .payment-link-button {
        font-size: 0.85rem !important;
        padding: 12px 18px !important;
    }
}

@media (max-width: 480px) {
    .btn-primary,
    .btn-secondary,
    .actions-buttons a,
    .payment-link-button {
        font-size: 0.8rem !important;
        padding: 10px 16px !important;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>

