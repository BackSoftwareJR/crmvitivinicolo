<?php
/**
 * CRM Viti - Le Mie Gift Card
 * 
 * Pagina per gestire le gift card dell'utente
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/navigation.php';
require_once BASEPATH . '/src/GiftCardManager.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione
require_login('login.php');
$current_user = get_current_user_data();
$user_id = $current_user['id'];
$user_email = $current_user['email'];

// Recupera tutte le gift card dell'utente (per email)
$gift_cards_sql = "SELECT * FROM gift_cards 
                   WHERE buyer_email = '" . db_escape($user_email) . "'
                   ORDER BY created_at DESC";
$all_gift_cards = db_fetch_all($gift_cards_sql);

// Arricchisci ogni gift card con informazioni aggiuntive
$enriched_gift_cards = [];
foreach ($all_gift_cards as $gc) {
    // Recupera utilizzi
    $usage = GiftCardManager::getGiftCardUsage($gc['id']);
    
    // Conta utilizzi reali dal database (non dal campo usage_count che può essere errato)
    $real_usage_count = count($usage);
    
    // Calcola credito residuo reale basato sugli utilizzi effettivi
    // Questo evita problemi di doppio conteggio
    $total_used_from_usage = 0;
    foreach ($usage as $u) {
        $total_used_from_usage += (float)$u['amount_used'];
    }
    
    // Il credito residuo reale è: amount originale - totale utilizzato dagli utilizzi reali
    $real_remaining_balance = max(0, (float)$gc['amount'] - $total_used_from_usage);
    $real_used_amount = $total_used_from_usage;
    
    // Se il credito residuo nel database è diverso da quello calcolato, CORREGGIAMO il database
    // (più affidabile perché basato sui record di utilizzo reali)
    if (abs($real_remaining_balance - (float)$gc['remaining_balance']) > 0.01 || 
        abs($real_used_amount - (float)$gc['used_amount']) > 0.01 ||
        $real_usage_count != (int)$gc['usage_count']) {
        // C'è una discrepanza, correggiamo il database con i valori calcolati
        $update_sql = "UPDATE gift_cards SET 
                      remaining_balance = " . (float)$real_remaining_balance . ",
                      used_amount = " . (float)$real_used_amount . ",
                      usage_count = " . (int)$real_usage_count . ",
                      updated_at = NOW()
                      WHERE id = " . (int)$gc['id'];
        db_query($update_sql);
        error_log("Gift card " . $gc['code'] . " corretta: remaining_balance da " . $gc['remaining_balance'] . " a " . $real_remaining_balance . ", used_amount da " . $gc['used_amount'] . " a " . $real_used_amount);
        
        // Usa i valori corretti
        $gc['remaining_balance'] = $real_remaining_balance;
        $gc['used_amount'] = $real_used_amount;
        $gc['usage_count'] = $real_usage_count;
    }
    
    // Determina stato basato su utilizzo reale
    $status_label = 'Disponibile';
    $status_class = 'active';
    $is_usable = true;
    
    // Verifica scadenza
    $expiry_date = new DateTime($gc['expiry_date']);
    $today = new DateTime();
    $is_expired = $today > $expiry_date;
    
    // Se è stata usata (anche parzialmente), non è più "attiva"
    if ($gc['used_amount'] > 0) {
        if ($gc['remaining_balance'] > 0) {
            $status_label = 'Parzialmente Utilizzata';
            $status_class = 'partially-used';
            $is_usable = true; // Ha ancora credito residuo
        } else {
            $status_label = 'Utilizzata';
            $status_class = 'used';
            $is_usable = false; // Non ha più credito
        }
    } elseif ($is_expired) {
        $status_label = 'Scaduta';
        $status_class = 'expired';
        $is_usable = false;
    } elseif ($gc['status'] === 'expired') {
        $status_label = 'Scaduta';
        $status_class = 'expired';
        $is_usable = false;
    } elseif ($gc['remaining_balance'] <= 0) {
        $status_label = 'Esaurita';
        $status_class = 'used';
        $is_usable = false;
    }
    
    $enriched_gift_cards[] = [
        'id' => $gc['id'],
        'code' => $gc['code'],
        'amount' => $gc['amount'],
        'remaining_balance' => $gc['remaining_balance'],
        'used_amount' => $gc['used_amount'],
        'status' => $gc['status'],
        'status_label' => $status_label,
        'status_class' => $status_class,
        'is_usable' => $is_usable,
        'expiry_date' => $gc['expiry_date'],
        'expiry_date_formatted' => date('d/m/Y', strtotime($gc['expiry_date'])),
        'created_at' => $gc['created_at'],
        'created_at_formatted' => date('d/m/Y', strtotime($gc['created_at'])),
        'usage_count' => $real_usage_count, // Usa il conteggio reale
        'usage' => $usage,
        'is_replacement' => $gc['is_replacement'] ?? 0,
        'parent_gift_card_id' => $gc['parent_gift_card_id'] ?? null
    ];
}

$page_title = 'Le Mie Gift Card - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<style>
:root {
    --gold: #C9A961;
    --gold-light: #E5C570;
    --text-primary: #1D1D1F;
    --text-secondary: #86868B;
    --bg-card: #FFFFFF;
    --bg-section: #F5F5F7;
    --border: #D2D2D7;
    --success: #34C759;
    --warning: #FF9500;
    --error: #FF3B30;
    --info: #007AFF;
}

.gift-cards-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem 1rem;
}

.page-header {
    margin-top: 2rem;
    margin-bottom: 2.5rem;
}

.page-header h1 {
    font-size: 2rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
    letter-spacing: -0.5px;
}

.page-header p {
    color: var(--text-secondary);
    font-size: 0.95rem;
}

.gift-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 1.25rem;
}

.gift-card-card {
    background: var(--bg-card);
    border-radius: 12px;
    border: 1px solid var(--border);
    padding: 1.25rem;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.gift-card-card:not(.unusable):hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    border-color: var(--gold);
}

.gift-card-card.unusable {
    opacity: 0.7;
    background: #FAFAFA;
}

.gift-card-card.unusable::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, transparent 0%, rgba(0,0,0,0.02) 100%);
    pointer-events: none;
}

.gift-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.gift-card-code-wrapper {
    flex: 1;
}

.gift-card-code {
    font-family: 'SF Mono', 'Monaco', 'Courier New', monospace;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
    letter-spacing: 0.5px;
    margin-bottom: 0.25rem;
}

.replacement-badge {
    display: inline-block;
    background: #E3F2FD;
    color: var(--info);
    padding: 0.125rem 0.5rem;
    border-radius: 4px;
    font-size: 0.7rem;
    font-weight: 500;
    margin-left: 0.5rem;
}

.status-badge {
    padding: 0.25rem 0.625rem;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.status-badge.active {
    background: #E8F5E9;
    color: #2E7D32;
}

.status-badge.partially-used {
    background: #FFF3E0;
    color: #E65100;
}

.status-badge.used {
    background: #FFEBEE;
    color: #C62828;
}

.status-badge.expired {
    background: #F5F5F5;
    color: #616161;
}

.gift-card-amount {
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1rem;
    letter-spacing: -0.5px;
}

.gift-card-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-label {
    font-size: 0.75rem;
    color: var(--text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.info-value {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
}

.info-value.positive {
    color: var(--success);
}

.info-value.negative {
    color: var(--error);
}

.usage-section {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.usage-section-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.usage-section-header svg {
    width: 16px;
    height: 16px;
    color: var(--text-secondary);
}

.usage-section-title {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--text-primary);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.usage-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.625rem 0;
    border-bottom: 1px solid #F5F5F7;
    font-size: 0.8125rem;
}

.usage-item:last-child {
    border-bottom: none;
}

.usage-amount {
    font-weight: 600;
    color: var(--text-primary);
}

.usage-details {
    text-align: right;
    color: var(--text-secondary);
    font-size: 0.75rem;
}

.child-gift-cards {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.child-gift-cards-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.child-gift-cards-header svg {
    width: 16px;
    height: 16px;
    color: var(--text-secondary);
}

.child-gift-cards-title {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--text-primary);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}

.child-card {
    background: #F0F9FF;
    border: 1px solid #BAE6FD;
    border-radius: 8px;
    padding: 0.75rem;
    margin-bottom: 0.5rem;
}

.child-card-code {
    font-family: 'SF Mono', 'Monaco', 'Courier New', monospace;
    font-weight: 600;
    color: var(--info);
    font-size: 0.8125rem;
    margin-bottom: 0.25rem;
}

.child-card-info {
    font-size: 0.75rem;
    color: var(--text-secondary);
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--bg-card);
    border-radius: 12px;
    border: 1px solid var(--border);
}

.empty-state-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 1.5rem;
    color: var(--text-secondary);
}

.empty-state h2 {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: var(--text-secondary);
    margin-bottom: 2rem;
}

.btn-primary {
    display: inline-block;
    background: var(--gold);
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}

.btn-primary:hover {
    background: var(--gold-light);
    transform: translateY(-1px);
}

.btn-download-pdf {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    background: var(--gold);
    color: white;
    padding: 0.75rem 1rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.875rem;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.btn-download-pdf:hover {
    background: var(--gold-light);
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(201, 169, 97, 0.3);
}

.btn-download-pdf svg {
    flex-shrink: 0;
}

@media (max-width: 768px) {
    .gift-cards-grid {
        grid-template-columns: 1fr;
    }
    
    .gift-card-info {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="gift-cards-container">
    <div class="page-header" style="margin-top: 10rem; text-align: center;">
        <h1>Le Mie Gift Card</h1>
        <p>Gestisci tutte le tue gift card, visualizza il credito disponibile e gli utilizzi</p>
    </div>

    <?php if (empty($enriched_gift_cards)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7h-4m0 0V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2m0 0H4m0 0a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"></path>
                </svg>
            </div>
            <h2>Nessuna Gift Card</h2>
            <p>Non hai ancora acquistato nessuna gift card.</p>
            <a href="gift-card.php" class="btn-primary">Acquista una Gift Card</a>
        </div>
    <?php else: ?>
        <div class="gift-cards-grid">
            <?php foreach ($enriched_gift_cards as $gc): ?>
                <div class="gift-card-card <?php echo !$gc['is_usable'] ? 'unusable' : ''; ?>">
                    <div class="gift-card-header">
                        <div class="gift-card-code-wrapper">
                            <div class="gift-card-code">
                                <?php echo htmlspecialchars($gc['code']); ?>
                                <?php if ($gc['is_replacement']): ?>
                                    <span class="replacement-badge">Residuo</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="status-badge <?php echo $gc['status_class']; ?>">
                            <?php echo htmlspecialchars($gc['status_label']); ?>
                        </span>
                    </div>

                    <div class="gift-card-amount">
                        €<?php echo number_format($gc['amount'], 2, ',', '.'); ?>
                    </div>

                    <div class="gift-card-info">
                        <div class="info-item">
                            <span class="info-label">Credito Residuo</span>
                            <span class="info-value <?php echo $gc['remaining_balance'] > 0 ? 'positive' : 'negative'; ?>">
                                €<?php echo number_format($gc['remaining_balance'], 2, ',', '.'); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Utilizzato</span>
                            <span class="info-value">
                                €<?php echo number_format($gc['used_amount'], 2, ',', '.'); ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Scadenza</span>
                            <span class="info-value">
                                <?php echo htmlspecialchars($gc['expiry_date_formatted']); ?>
                            </span>
                        </div>
                        <?php if ($gc['usage_count'] > 0): ?>
                            <div class="info-item">
                                <span class="info-label">Utilizzi</span>
                                <span class="info-value">
                                    <?php echo $gc['usage_count']; ?> <?php echo $gc['usage_count'] == 1 ? 'volta' : 'volte'; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($gc['usage'])): ?>
                        <div class="usage-section">
                            <div class="usage-section-header">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"></path>
                                </svg>
                                <span class="usage-section-title">Storico Utilizzi</span>
                            </div>
                            <?php foreach ($gc['usage'] as $usage): ?>
                                <div class="usage-item">
                                    <span class="usage-amount">€<?php echo number_format($usage['amount_used'], 2, ',', '.'); ?></span>
                                    <div class="usage-details">
                                        <?php if ($usage['booking_number']): ?>
                                            <div><?php echo htmlspecialchars($usage['booking_number']); ?></div>
                                        <?php endif; ?>
                                        <?php if ($usage['experience_title']): ?>
                                            <div style="font-size: 0.7rem; margin-top: 0.125rem;"><?php echo htmlspecialchars($usage['experience_title']); ?></div>
                                        <?php endif; ?>
                                        <div style="font-size: 0.7rem; margin-top: 0.125rem;"><?php echo date('d/m/Y H:i', strtotime($usage['used_at'])); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($gc['remaining_balance'] > 0 && $gc['used_amount'] > 0): ?>
                        <div class="child-gift-cards" style="background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 8px; padding: 1rem; margin-top: 1rem;">
                            <div class="child-gift-cards-header">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span class="child-gift-cards-title">Credito Residuo Disponibile</span>
                            </div>
                            <div style="margin-top: 0.75rem; font-size: 0.875rem; color: var(--text-primary);">
                                <strong style="color: var(--success); font-size: 1.1rem;">€<?php echo number_format($gc['remaining_balance'], 2, ',', '.'); ?></strong>
                                <div style="margin-top: 0.5rem; color: var(--text-secondary); font-size: 0.8125rem;">
                                    Puoi utilizzare questo codice per future prenotazioni. Il credito residuo rimane sulla stessa gift card.
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Download PDF Button - Always visible -->
                    <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border);">
                        <a href="api/download-gift-card-pdf.php?id=<?php echo $gc['id']; ?>" 
                           class="btn-download-pdf" 
                           download>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 16px; height: 16px;">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Scarica Coupon</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include BASEPATH . '/public/templates/footer.php'; ?>

