<?php
/**
 * Gestione Gift Card Cantina - Visualizza e gestisci gift card
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/GiftCardManager.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

$user_id = $_SESSION['cantina_user_id'];
$user_name = $_SESSION['cantina_user_name'];
$user_role = $_SESSION['cantina_user_role'];

// Filtri
$status_filter = $_GET['status'] ?? 'all';
$payment_status_filter = $_GET['payment_status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Costruisci filtri
$filters = [];
if ($status_filter !== 'all') {
    $filters['status'] = $status_filter;
}
if ($payment_status_filter !== 'all') {
    $filters['payment_status'] = $payment_status_filter;
}
if (!empty($search)) {
    if (strpos($search, '@') !== false) {
        $filters['buyer_email'] = $search;
    } else {
        $filters['code'] = $search;
    }
}

// Ottieni gift card
$gift_cards = GiftCardManager::getGiftCards($filters);

// Categorizza le gift card
$gift_cards_by_status = [
    'active' => [],
    'used' => [],
    'expired' => []
];

$today = new DateTime();
foreach ($gift_cards as $card) {
    $expiry_date = new DateTime($card['expiry_date'] ?? '2099-12-31');
    
    if ($card['status'] === 'active' && $card['remaining_balance'] > 0 && $expiry_date >= $today) {
        $gift_cards_by_status['active'][] = $card;
    } elseif ($card['status'] === 'used' || $card['remaining_balance'] <= 0) {
        $gift_cards_by_status['used'][] = $card;
    } elseif ($expiry_date < $today) {
        $gift_cards_by_status['expired'][] = $card;
    } else {
        $gift_cards_by_status['active'][] = $card;
    }
}

// Statistiche
$stats = [
    'total' => count($gift_cards),
    'active' => count($gift_cards_by_status['active']),
    'used' => count($gift_cards_by_status['used']),
    'expired' => count($gift_cards_by_status['expired']),
    'total_value' => 0,
    'remaining_value' => 0
];

foreach ($gift_cards as $card) {
    $stats['total_value'] += $card['amount'] ?? 0;
    $stats['remaining_value'] += $card['remaining_balance'] ?? 0;
}

// Conteggi per badge menu navigazione
// Prenotazioni pending da approvare
$pending_bookings_count = db_fetch_assoc("SELECT COUNT(*) as count FROM experience_bookings WHERE status = 'pending'")['count'] ?? 0;

// Richieste di modifica pending
$pending_modifications_count = db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'pending'")['count'] ?? 0;

// Gift card pending payment
$pending_gift_cards_count = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE payment_status = 'pending'")['count'] ?? 0;
?>

<?php
$page_title = 'Gestione Gift Card';
?>
<?php include 'views/layouts/cantina-header.php'; ?>

<style>
:root {
    --spacing-xs: 0.5rem;
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --spacing-xl: 3rem;
    --spacing-2xl: 4rem;
    
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-accent: #C9A961;
    --color-accent-hover: #A39067;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    box-sizing: border-box;
}

body {
    background: var(--color-bg);
    color: var(--color-text);
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.cantina-container {
    max-width: 1400px;
    margin: 0 auto;
    padding: var(--spacing-lg);
}

.page-header {
    margin-bottom: var(--spacing-xl);
}

.page-title {
    font-size: 2.5rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    margin-bottom: var(--spacing-xs);
    color: var(--color-text);
}

.page-subtitle {
    font-size: 1.125rem;
    color: var(--color-text-secondary);
    font-weight: 400;
}

/* Tab Navigation */
.tab-navigation {
    display: flex;
    gap: var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
    margin-bottom: var(--spacing-xl);
    flex-wrap: wrap;
}

.tab-link {
    padding: var(--spacing-sm) var(--spacing-md);
    text-decoration: none;
    color: var(--color-text-secondary);
    font-weight: 500;
    font-size: 0.9375rem;
    border-bottom: 2px solid transparent;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    margin-bottom: -1px;
}

.tab-link:hover {
    color: var(--color-text);
}

.tab-link.active {
    color: var(--color-accent);
    border-bottom-color: var(--color-accent);
}

.tab-badge {
    background: var(--color-bg);
    color: var(--color-text-secondary);
    padding: 0.125rem 0.5rem;
    border-radius: 12px;
    font-size: 0.8125rem;
    font-weight: 600;
}

.tab-link.active .tab-badge {
    background: var(--color-accent);
    color: white;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: var(--spacing-sm);
    margin-bottom: var(--spacing-lg);
}

.stat-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-sm) var(--spacing-md);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    text-align: center;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
    line-height: 1.2;
}

.stat-label {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    font-weight: 500;
}

/* Filters */
.filters-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    margin-bottom: var(--spacing-xl);
}

.filters-form {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--spacing-md);
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.filter-input,
.filter-select {
    padding: var(--spacing-sm) var(--spacing-md);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    background: var(--color-surface);
    color: var(--color-text);
    transition: var(--transition);
    font-family: inherit;
}

.filter-input:focus,
.filter-select:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.btn-filter {
    background: var(--color-accent);
    color: white;
    border: none;
    padding: var(--spacing-sm) var(--spacing-lg);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-xs);
}

.btn-filter:hover {
    background: var(--color-accent-hover);
}

/* Gift Card Sections */
.gift-cards-section {
    margin-bottom: var(--spacing-xl);
}

.section-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-md);
    padding-bottom: var(--spacing-xs);
    border-bottom: 2px solid var(--color-border);
}

/* Gift Cards Grid - 4 colonne */
.gift-cards-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-xl);
}

@media (max-width: 1200px) {
    .gift-cards-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 900px) {
    .gift-cards-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .gift-cards-grid {
        grid-template-columns: 1fr;
    }
}

.gift-card-item {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-sm);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    border-left: 4px solid var(--color-border);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.gift-card-item:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

/* Status-based card colors */
.gift-card-item.status-active {
    border-left-color: #10b981;
    background: linear-gradient(to right, rgba(16, 185, 129, 0.08), var(--color-surface));
}

.gift-card-item.status-used {
    border-left-color: #9ca3af;
    background: linear-gradient(to right, rgba(156, 163, 175, 0.05), var(--color-surface));
    opacity: 0.85;
}

.gift-card-item.status-expired {
    border-left-color: #ef4444;
    background: linear-gradient(to right, rgba(239, 68, 68, 0.08), var(--color-surface));
    opacity: 0.85;
}

.gift-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-sm);
    gap: var(--spacing-xs);
}

.gift-card-code {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
    line-height: 1.3;
    font-family: 'Courier New', monospace;
}

.gift-card-buyer {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    line-height: 1.4;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
}

.status-active {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}

.status-used {
    background: rgba(107, 114, 128, 0.1);
    color: #6b7280;
}

.status-expired {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
}

.gift-card-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    margin-bottom: var(--spacing-sm);
    font-size: 0.75rem;
}

.gift-card-detail {
    display: flex;
    flex-direction: column;
    padding: 0.375rem;
    background: var(--color-bg);
    border-radius: var(--radius-sm);
}

.detail-label {
    font-size: 0.625rem;
    color: var(--color-text-secondary);
    margin-bottom: 0.125rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    font-weight: 600;
    color: var(--color-text);
    font-size: 0.75rem;
    line-height: 1.2;
}

/* Empty State */
.empty-state {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-2xl);
    text-align: center;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
}

.empty-icon {
    font-size: 3rem;
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-md);
    opacity: 0.5;
}

.empty-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.empty-text {
    color: var(--color-text-secondary);
}

/* Gift Card Actions */
.gift-card-actions {
    margin-top: var(--spacing-sm);
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

.btn-details {
    width: 100%;
    padding: var(--spacing-xs) var(--spacing-sm);
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-xs);
}

.btn-details:hover {
    background: var(--color-accent);
    color: white;
    border-color: var(--color-accent);
}

/* Responsive */
@media (max-width: 768px) {
    .cantina-container {
        padding: var(--spacing-md);
    }
    
    .page-title {
        font-size: 2rem;
    }
    
    .tab-navigation {
        flex-direction: column;
        gap: 0;
    }
    
    .tab-link {
        border-bottom: 1px solid var(--color-border);
        border-left: 2px solid transparent;
        margin-bottom: 0;
    }
    
    .tab-link.active {
        border-bottom-color: var(--color-border);
        border-left-color: var(--color-accent);
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filters-form {
        grid-template-columns: 1fr;
    }
    
    .gift-card-details {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .cantina-container {
        padding: var(--spacing-sm);
    }
    
    .page-title {
        font-size: 1.75rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="page-header">
        <h1 class="page-title">Gestione Gift Card</h1>
        <p class="page-subtitle">Visualizza e gestisci tutte le gift card</p>
    </div>

    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <a href="cantina_bookings.php?tab=bookings" class="tab-link">
            <i class="fas fa-calendar-check"></i>
            <span>Prenotazioni</span>
            <?php if ($pending_bookings_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_bookings_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_bookings.php?tab=requests" class="tab-link">
            <i class="fas fa-edit"></i>
            <span>Richieste di Modifica</span>
            <?php if ($pending_modifications_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_modifications_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_gift_cards.php" class="tab-link active">
            <i class="fas fa-gift"></i>
            <span>Gestione Gift Card</span>
            <?php if ($pending_gift_cards_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_gift_cards_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_experiences.php" class="tab-link">
            <i class="fas fa-wine-glass"></i>
            <span>Modifica Esperienze</span>
        </a>
        <a href="calendar.php" class="tab-link">
            <i class="fas fa-calendar-alt"></i>
            <span>A Calendario</span>
        </a>
        <a href="newsletter_management.php" class="tab-link">
            <i class="fas fa-envelope"></i>
            <span>Newsletter</span>
        </a>
    </div>

    <!-- Statistiche -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Totali</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;"><?php echo $stats['active']; ?></div>
            <div class="stat-label">Attive</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #6b7280;"><?php echo $stats['used']; ?></div>
            <div class="stat-label">Utilizzate</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #ef4444;"><?php echo $stats['expired']; ?></div>
            <div class="stat-label">Scadute</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: var(--color-accent);">€<?php echo number_format($stats['total_value'], 2); ?></div>
            <div class="stat-label">Valore Totale</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #10b981;">€<?php echo number_format($stats['remaining_value'], 2); ?></div>
            <div class="stat-label">Credito Residuo</div>
        </div>
    </div>

    <!-- Filtri e Azioni -->
    <div class="filters-card">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label class="filter-label">Stato</label>
                <select name="status" class="filter-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Attive</option>
                    <option value="used" <?php echo $status_filter === 'used' ? 'selected' : ''; ?>>Utilizzate</option>
                    <option value="expired" <?php echo $status_filter === 'expired' ? 'selected' : ''; ?>>Scadute</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label">Stato Pagamento</label>
                <select name="payment_status" class="filter-select">
                    <option value="all" <?php echo $payment_status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                    <option value="paid" <?php echo $payment_status_filter === 'paid' ? 'selected' : ''; ?>>Pagate</option>
                    <option value="pending" <?php echo $payment_status_filter === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label">Cerca</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Codice o email..." class="filter-input">
            </div>
            
            <div class="filter-group">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-search"></i>
                    <span>Filtra</span>
                </button>
            </div>
            
            <div class="filter-group">
                <button type="button" class="btn-filter" style="background: #10b981;" onclick="openCreateGiftCardModal()">
                    <i class="fas fa-plus"></i>
                    <span>Nuova Gift Card</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Lista Gift Card per categoria -->
    <?php if (empty($gift_cards)): ?>
        <div class="empty-state">
            <i class="fas fa-gift empty-icon"></i>
            <h3 class="empty-title">Nessuna gift card trovata</h3>
            <p class="empty-text">Prova a modificare i filtri di ricerca</p>
        </div>
    <?php else: ?>
        <!-- Sezione Active (Attive) -->
        <?php if (!empty($gift_cards_by_status['active'])): ?>
            <div class="gift-cards-section">
                <h2 class="section-title" style="color: #10b981;">
                    <i class="fas fa-check-circle"></i> Attive (<?php echo count($gift_cards_by_status['active']); ?>)
                </h2>
                <div class="gift-cards-grid">
                    <?php foreach ($gift_cards_by_status['active'] as $card): ?>
                        <div class="gift-card-item status-active">
                            <div class="gift-card-header">
                                <div>
                                    <div class="gift-card-code"><?php echo htmlspecialchars($card['code'] ?? ''); ?></div>
                                    <p class="gift-card-buyer">
                                        <?php echo htmlspecialchars($card['buyer_email'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                                <span class="status-badge status-active">Attiva</span>
                            </div>
                            
                            <div class="gift-card-details">
                                <div class="gift-card-detail">
                                    <span class="detail-label">Valore</span>
                                    <span class="detail-value">€<?php echo number_format($card['amount'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Residuo</span>
                                    <span class="detail-value" style="color: #10b981;">€<?php echo number_format($card['remaining_balance'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Utilizzato</span>
                                    <span class="detail-value">€<?php echo number_format($card['used_amount'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Scadenza</span>
                                    <span class="detail-value"><?php echo $card['expiry_date'] ? date('d/m/Y', strtotime($card['expiry_date'])) : 'N/A'; ?></span>
                                </div>
                            </div>
                            
                            <div class="gift-card-actions">
                                <button type="button" class="btn-details" onclick="openGiftCardDetails(<?php echo $card['id']; ?>)">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Dettagli</span>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Sezione Used (Utilizzate) -->
        <?php if (!empty($gift_cards_by_status['used'])): ?>
            <div class="gift-cards-section">
                <h2 class="section-title" style="color: #6b7280;">
                    <i class="fas fa-check-double"></i> Utilizzate (<?php echo count($gift_cards_by_status['used']); ?>)
                </h2>
                <div class="gift-cards-grid">
                    <?php foreach ($gift_cards_by_status['used'] as $card): ?>
                        <div class="gift-card-item status-used">
                            <div class="gift-card-header">
                                <div>
                                    <div class="gift-card-code"><?php echo htmlspecialchars($card['code'] ?? ''); ?></div>
                                    <p class="gift-card-buyer">
                                        <?php echo htmlspecialchars($card['buyer_email'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                                <span class="status-badge status-used">Utilizzata</span>
                            </div>
                            
                            <div class="gift-card-details">
                                <div class="gift-card-detail">
                                    <span class="detail-label">Valore</span>
                                    <span class="detail-value">€<?php echo number_format($card['amount'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Residuo</span>
                                    <span class="detail-value">€<?php echo number_format($card['remaining_balance'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Utilizzato</span>
                                    <span class="detail-value">€<?php echo number_format($card['used_amount'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Utilizzi</span>
                                    <span class="detail-value"><?php echo $card['usage_count'] ?? 0; ?></span>
                                </div>
                            </div>
                            
                            <div class="gift-card-actions">
                                <button type="button" class="btn-details" onclick="openGiftCardDetails(<?php echo $card['id']; ?>)">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Dettagli</span>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Sezione Expired (Scadute) -->
        <?php if (!empty($gift_cards_by_status['expired'])): ?>
            <div class="gift-cards-section">
                <h2 class="section-title" style="color: #ef4444;">
                    <i class="fas fa-exclamation-triangle"></i> Scadute (<?php echo count($gift_cards_by_status['expired']); ?>)
                </h2>
                <div class="gift-cards-grid">
                    <?php foreach ($gift_cards_by_status['expired'] as $card): ?>
                        <div class="gift-card-item status-expired">
                            <div class="gift-card-header">
                                <div>
                                    <div class="gift-card-code"><?php echo htmlspecialchars($card['code'] ?? ''); ?></div>
                                    <p class="gift-card-buyer">
                                        <?php echo htmlspecialchars($card['buyer_email'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                                <span class="status-badge status-expired">Scaduta</span>
                            </div>
                            
                            <div class="gift-card-details">
                                <div class="gift-card-detail">
                                    <span class="detail-label">Valore</span>
                                    <span class="detail-value">€<?php echo number_format($card['amount'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Residuo</span>
                                    <span class="detail-value">€<?php echo number_format($card['remaining_balance'] ?? 0, 2); ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Scadenza</span>
                                    <span class="detail-value"><?php echo $card['expiry_date'] ? date('d/m/Y', strtotime($card['expiry_date'])) : 'N/A'; ?></span>
                                </div>
                                <div class="gift-card-detail">
                                    <span class="detail-label">Utilizzi</span>
                                    <span class="detail-value"><?php echo $card['usage_count'] ?? 0; ?></span>
                                </div>
                            </div>
                            
                            <div class="gift-card-actions">
                                <button type="button" class="btn-details" onclick="openGiftCardDetails(<?php echo $card['id']; ?>)">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Dettagli</span>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modale Crea Gift Card -->
<div id="createGiftCardModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title">Crea Nuova Gift Card</h2>
            <button type="button" class="modal-close" onclick="closeCreateGiftCardModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="createGiftCardForm" onsubmit="createGiftCard(event)">
            <div class="modal-body">
                <div class="form-group">
                    <label for="gift_card_amount_euro" class="form-label">Importo (Euro) *</label>
                    <input type="number" id="gift_card_amount_euro" name="amount_euro" class="form-input" 
                           min="0" step="1" value="50" required>
                </div>
                
                <div class="form-group">
                    <label for="gift_card_amount_cents" class="form-label">Centesimi</label>
                    <input type="number" id="gift_card_amount_cents" name="amount_cents" class="form-input" 
                           min="0" max="99" step="1" value="0">
                </div>
                
                <div class="form-group">
                    <label for="gift_card_email" class="form-label">Email (Opzionale)</label>
                    <input type="email" id="gift_card_email" name="email" class="form-input" 
                           placeholder="email@esempio.com">
                    <small class="form-help">Se fornita, la gift card verrà associata a questo utente e inviata via email. 
                    Se non fornita, verrà associata al primo utente che la utilizza.</small>
                </div>
                
                <div class="form-group">
                    <label for="gift_card_buyer_name" class="form-label">Nome Acquirente (Opzionale)</label>
                    <input type="text" id="gift_card_buyer_name" name="buyer_name" class="form-input" 
                           placeholder="Nome completo">
                </div>
                
                <div class="form-group">
                    <label for="gift_card_custom_message" class="form-label">Messaggio Personalizzato (Opzionale)</label>
                    <textarea id="gift_card_custom_message" name="custom_message" class="form-textarea" 
                              rows="3" placeholder="Messaggio da includere nella gift card"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="gift_card_expiry_months" class="form-label">Validità (Mesi)</label>
                    <input type="number" id="gift_card_expiry_months" name="expiry_months" class="form-input" 
                           min="1" max="24" step="1" value="12">
                    <small class="form-help">Numero di mesi di validità dalla data di creazione (default: 12 mesi)</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="closeCreateGiftCardModal()">
                    Annulla
                </button>
                <button type="submit" class="btn-modal btn-modal-primary">
                    <i class="fas fa-gift"></i>
                    Crea Gift Card
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modale Dettagli Gift Card -->
<div id="giftCardDetailsModal" class="modal">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h2 class="modal-title">Dettagli Gift Card</h2>
            <button type="button" class="modal-close" onclick="closeGiftCardDetails()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <!-- Contenuto caricato dinamicamente -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-modal btn-modal-secondary" onclick="closeGiftCardDetails()">
                Chiudi
            </button>
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    padding: var(--spacing-md);
}

.modal.show {
    display: flex;
}

.modal-content {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--spacing-lg);
    border-bottom: 1px solid var(--color-border);
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--color-text-secondary);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-sm);
    transition: var(--transition);
}

.modal-close:hover {
    background: var(--color-bg);
    color: var(--color-text);
}

.modal-body {
    padding: var(--spacing-lg);
    flex: 1;
}

.modal-footer {
    padding: var(--spacing-lg);
    border-top: 1px solid var(--color-border);
    display: flex;
    gap: var(--spacing-sm);
    justify-content: flex-end;
}

.form-group {
    margin-bottom: var(--spacing-md);
}

.form-label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.form-input,
.form-textarea {
    width: 100%;
    padding: var(--spacing-sm) var(--spacing-md);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    background: var(--color-surface);
    color: var(--color-text);
    transition: var(--transition);
    font-family: inherit;
}

.form-textarea {
    resize: vertical;
    min-height: 80px;
}

.form-input:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.form-help {
    display: block;
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-top: var(--spacing-xs);
}

.btn-modal {
    padding: var(--spacing-sm) var(--spacing-lg);
    border: none;
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.btn-modal-primary {
    background: var(--color-accent);
    color: white;
}

.btn-modal-primary:hover {
    background: var(--color-accent-hover);
}

.btn-modal-secondary {
    background: var(--color-bg);
    color: var(--color-text);
}

.btn-modal-secondary:hover {
    background: var(--color-border);
}

.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Details Modal Styles */
.details-content {
    max-height: 60vh;
    overflow-y: auto;
}

.details-section {
    margin-bottom: var(--spacing-lg);
    padding-bottom: var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
}

.details-section:last-child {
    border-bottom: none;
}

.details-section-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-md);
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--spacing-sm);
}

.detail-row {
    display: flex;
    flex-direction: column;
    padding: var(--spacing-sm);
    background: var(--color-bg);
    border-radius: var(--radius-sm);
}

.detail-row .detail-label {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-bottom: 0.25rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-row .detail-value {
    font-size: 0.9375rem;
    font-weight: 600;
    color: var(--color-text);
}

.detail-row .detail-value.code {
    font-family: 'Courier New', monospace;
    font-size: 1rem;
    color: var(--color-accent);
}

.custom-message {
    padding: var(--spacing-md);
    background: var(--color-bg);
    border-radius: var(--radius-md);
    border-left: 3px solid var(--color-accent);
    font-style: italic;
    color: var(--color-text);
}

.usage-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.usage-item {
    padding: var(--spacing-sm);
    background: var(--color-bg);
    border-radius: var(--radius-sm);
    border-left: 3px solid var(--color-accent);
}

.usage-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--spacing-xs);
}

.usage-amount {
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-accent);
}

.usage-date {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
}

.usage-booking {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
    margin-top: 0.25rem;
}

.usage-experience {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    margin-top: 0.25rem;
}

.usage-description {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-top: 0.25rem;
    font-style: italic;
}

@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function openCreateGiftCardModal() {
    const modal = document.getElementById('createGiftCardModal');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeCreateGiftCardModal() {
    const modal = document.getElementById('createGiftCardModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
        const form = document.getElementById('createGiftCardForm');
        if (form) form.reset();
    }
}

function createGiftCard(event) {
    event.preventDefault();
    
    const form = event.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Calcola importo totale
    const euro = parseFloat(document.getElementById('gift_card_amount_euro').value) || 0;
    const cents = parseFloat(document.getElementById('gift_card_amount_cents').value) || 0;
    const totalAmount = euro + (cents / 100);
    
    if (totalAmount <= 0) {
        alert('L\'importo deve essere maggiore di 0');
        return;
    }
    
    // Prepara dati
    const formData = new FormData(form);
    formData.append('amount', totalAmount.toFixed(2));
    
    // Disabilita form durante il caricamento
    form.classList.add('loading');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creazione...';
    
    // Invia richiesta
    fetch('api/create-gift-card.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Gift Card creata con successo!\nCodice: ' + data.code);
            closeCreateGiftCardModal();
            // Ricarica la pagina per mostrare la nuova gift card
            window.location.reload();
        } else {
            alert('Errore: ' + (data.error || 'Errore sconosciuto'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Errore durante la creazione della gift card');
    })
    .finally(() => {
        form.classList.remove('loading');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

// Chiudi modale cliccando fuori
document.getElementById('createGiftCardModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeCreateGiftCardModal();
    }
});

// Funzione per aprire dettagli gift card
function openGiftCardDetails(giftCardId) {
    const modal = document.getElementById('giftCardDetailsModal');
    if (!modal) return;
    
    // Mostra loading
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
    const body = modal.querySelector('.modal-body');
    if (body) {
        body.innerHTML = '<div style="text-align: center; padding: 2rem;"><i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--color-accent);"></i><p style="margin-top: 1rem;">Caricamento dettagli...</p></div>';
    }
    
    // Carica dettagli via API
    fetch(`api/get-gift-card-details.php?id=${giftCardId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayGiftCardDetails(data.gift_card, data.usage);
            } else {
                body.innerHTML = `<div style="text-align: center; padding: 2rem;"><p style="color: #ef4444;">Errore: ${data.error || 'Errore sconosciuto'}</p></div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (body) {
                body.innerHTML = '<div style="text-align: center; padding: 2rem;"><p style="color: #ef4444;">Errore durante il caricamento dei dettagli</p></div>';
            }
        });
}

function closeGiftCardDetails() {
    const modal = document.getElementById('giftCardDetailsModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

function displayGiftCardDetails(giftCard, usage) {
    const modal = document.getElementById('giftCardDetailsModal');
    if (!modal) return;
    
    const body = modal.querySelector('.modal-body');
    if (!body) return;
    
    const expiryDate = giftCard.expiry_date ? new Date(giftCard.expiry_date).toLocaleDateString('it-IT') : 'N/A';
    const purchaseDate = giftCard.purchase_date ? new Date(giftCard.purchase_date).toLocaleDateString('it-IT') : 'N/A';
    const createdDate = giftCard.created_at ? new Date(giftCard.created_at).toLocaleDateString('it-IT') : 'N/A';
    
    let usageHtml = '';
    if (usage && usage.length > 0) {
        usageHtml = '<div class="details-section"><h3 class="details-section-title"><i class="fas fa-history"></i> Storico Utilizzi</h3><div class="usage-list">';
        usage.forEach(u => {
            const usedDate = u.used_at ? new Date(u.used_at).toLocaleString('it-IT') : 'N/A';
            usageHtml += `
                <div class="usage-item">
                    <div class="usage-header">
                        <span class="usage-amount">€${parseFloat(u.amount_used).toFixed(2)}</span>
                        <span class="usage-date">${usedDate}</span>
                    </div>
                    ${u.booking_number ? `<div class="usage-booking">Prenotazione: ${u.booking_number}</div>` : ''}
                    ${u.experience_title ? `<div class="usage-experience">${u.experience_title}</div>` : ''}
                    ${u.usage_description ? `<div class="usage-description">${u.usage_description}</div>` : ''}
                </div>
            `;
        });
        usageHtml += '</div></div>';
    } else {
        usageHtml = '<div class="details-section"><p style="color: var(--color-text-secondary); text-align: center; padding: 1rem;">Nessun utilizzo registrato</p></div>';
    }
    
    body.innerHTML = `
        <div class="details-content">
            <div class="details-section">
                <h3 class="details-section-title"><i class="fas fa-gift"></i> Informazioni Gift Card</h3>
                <div class="details-grid">
                    <div class="detail-row">
                        <span class="detail-label">Codice</span>
                        <span class="detail-value code">${giftCard.code}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Valore</span>
                        <span class="detail-value">€${parseFloat(giftCard.amount).toFixed(2)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Residuo</span>
                        <span class="detail-value" style="color: #10b981;">€${parseFloat(giftCard.remaining_balance).toFixed(2)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Utilizzato</span>
                        <span class="detail-value">€${parseFloat(giftCard.used_amount || 0).toFixed(2)}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Scadenza</span>
                        <span class="detail-value">${expiryDate}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Stato</span>
                        <span class="detail-value status-badge status-${giftCard.status}">${giftCard.status === 'active' ? 'Attiva' : giftCard.status === 'used' ? 'Utilizzata' : 'Scaduta'}</span>
                    </div>
                </div>
            </div>
            
            <div class="details-section">
                <h3 class="details-section-title"><i class="fas fa-user"></i> Informazioni Acquirente</h3>
                <div class="details-grid">
                    <div class="detail-row">
                        <span class="detail-label">Nome</span>
                        <span class="detail-value">${giftCard.buyer_name || 'N/A'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email</span>
                        <span class="detail-value">${giftCard.buyer_email || 'N/A'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Telefono</span>
                        <span class="detail-value">${giftCard.buyer_phone || 'N/A'}</span>
                    </div>
                </div>
            </div>
            
            <div class="details-section">
                <h3 class="details-section-title"><i class="fas fa-credit-card"></i> Informazioni Pagamento</h3>
                <div class="details-grid">
                    <div class="detail-row">
                        <span class="detail-label">Stato Pagamento</span>
                        <span class="detail-value status-badge status-${giftCard.payment_status}">${giftCard.payment_status === 'paid' ? 'Pagata' : 'In Attesa'}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Data Acquisto</span>
                        <span class="detail-value">${purchaseDate}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Data Creazione</span>
                        <span class="detail-value">${createdDate}</span>
                    </div>
                </div>
            </div>
            
            ${giftCard.custom_message ? `
            <div class="details-section">
                <h3 class="details-section-title"><i class="fas fa-comment"></i> Messaggio Personalizzato</h3>
                <div class="custom-message">${giftCard.custom_message}</div>
            </div>
            ` : ''}
            
            ${usageHtml}
        </div>
    `;
}

// Chiudi modale dettagli cliccando fuori
document.getElementById('giftCardDetailsModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeGiftCardDetails();
    }
});
</script>

</body>
</html>

