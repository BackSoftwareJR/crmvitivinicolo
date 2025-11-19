<?php
/**
 * Wine Club Shop - Index Gestione
 * Pagina principale per la gestione dello shop Wine Club
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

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

// Statistiche Magazzino
$total_wines = 0;
$low_stock_wines = 0;
$out_of_stock_wines = 0;
try {
    $total_wines = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_collection WHERE is_active = 1 AND is_shop_product = 1")['count'];
    $low_stock_wines = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_collection WHERE is_active = 1 AND is_shop_product = 1 AND is_low_stock = 1")['count'];
    $out_of_stock_wines = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_collection WHERE is_active = 1 AND is_shop_product = 1 AND (stock_quantity = 0 OR stock_quantity IS NULL)")['count'];
} catch (Exception $e) {
    // Se le tabelle non esistono ancora
}

// Statistiche Ordini
$total_orders = 0;
$pending_orders = 0;
$processing_orders = 0;
try {
    $total_orders = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders")['count'];
    $pending_orders = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'pending'")['count'];
    $processing_orders = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'processing'")['count'];
} catch (Exception $e) {
    // Se le tabelle non esistono ancora
}

// Statistiche Spedizioni
$total_shipments = 0;
$pending_shipments = 0;
$shipped_orders = 0;
try {
    $total_shipments = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status IN ('processing', 'shipped', 'delivered')")['count'];
    $pending_shipments = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'processing' AND shipping_status = 'pending'")['count'];
    $shipped_orders = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE shipping_status = 'shipped'")['count'];
} catch (Exception $e) {
    // Se le tabelle non esistono ancora
}

$page_title = 'Wine Club Shop - Gestione';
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
    --color-accent: #8B7355;
    --color-accent-hover: #6B5B47;
    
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

.dashboard-header {
    margin-bottom: var(--spacing-2xl);
}

.dashboard-title {
    font-size: 2.5rem;
    font-weight: 600;
    letter-spacing: -0.02em;
    margin-bottom: var(--spacing-xs);
    color: var(--color-text);
}

.dashboard-subtitle {
    font-size: 1.125rem;
    color: var(--color-text-secondary);
    font-weight: 400;
}

/* Main Boxes Section */
.main-boxes {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: var(--spacing-lg);
    margin-bottom: var(--spacing-2xl);
}

.main-box {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    transition: var(--transition);
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    display: block;
}

.main-box:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--color-accent);
}

.main-box-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--spacing-md);
    position: relative;
}

.main-box-title {
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: -0.01em;
    color: var(--color-text);
}

.main-box-icon {
    width: 48px;
    height: 48px;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
    position: relative;
}

.main-box-icon.warehouse {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
}

.main-box-icon.orders {
    background: rgba(163, 144, 103, 0.1);
    color: var(--color-accent);
}

.main-box-icon.shipping {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}

/* Badge per azioni da fare */
.action-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #f97316;
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    box-shadow: 0 2px 8px rgba(249, 115, 22, 0.4);
    z-index: 10;
}

.main-box-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--spacing-md);
    margin-top: var(--spacing-md);
}

.main-box-stat {
    padding: var(--spacing-sm);
    background: var(--color-bg);
    border-radius: var(--radius-md);
}

.main-box-stat-label {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-xs);
}

.main-box-stat-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
}

.main-box-action {
    margin-top: var(--spacing-md);
    padding-top: var(--spacing-md);
    border-top: 1px solid var(--color-border);
    font-size: 0.875rem;
    color: var(--color-accent);
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.main-box:hover .main-box-action {
    color: var(--color-accent-hover);
}

.main-box.disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.main-box.disabled:hover {
    transform: none;
    box-shadow: var(--shadow-sm);
    border-color: var(--color-border);
}

.main-box.disabled .main-box-action {
    color: var(--color-text-secondary);
}

/* Responsive */
@media (max-width: 768px) {
    .cantina-container {
        padding: var(--spacing-md);
    }
    
    .dashboard-title {
        font-size: 2rem;
    }
    
    .main-boxes {
        grid-template-columns: 1fr;
        gap: var(--spacing-md);
    }
}

@media (max-width: 480px) {
    .cantina-container {
        padding: var(--spacing-sm);
    }
    
    .dashboard-title {
        font-size: 1.75rem;
    }
    
    .main-box-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">Wine Club Shop</h1>
        <p class="dashboard-subtitle">Gestione completa dell'e-commerce riservato ai membri</p>
    </div>

    <!-- Main Boxes: Magazzino, Ordini, Spedizioni -->
    <div class="main-boxes">
        <!-- Magazzino Vini Shop Box -->
        <a href="wine-club-shop.php" class="main-box">
            <div class="main-box-header">
                <h2 class="main-box-title">Magazzino Vini Shop</h2>
                <div class="main-box-icon warehouse">
                    <i class="fas fa-warehouse"></i>
                    <?php if ($low_stock_wines > 0 || $out_of_stock_wines > 0): ?>
                        <span class="action-badge"><?php echo $low_stock_wines + $out_of_stock_wines; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Gestisci il catalogo prodotti, stock e disponibilità per lo shop
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Prodotti totali</div>
                    <div class="main-box-stat-value"><?php echo $total_wines; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Scorte basse</div>
                    <div class="main-box-stat-value" style="color: <?php echo $low_stock_wines > 0 ? '#f97316' : 'inherit'; ?>">
                        <?php echo $low_stock_wines; ?>
                    </div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Esauriti</div>
                    <div class="main-box-stat-value" style="color: <?php echo $out_of_stock_wines > 0 ? '#ef4444' : 'inherit'; ?>">
                        <?php echo $out_of_stock_wines; ?>
                    </div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Disponibili</div>
                    <div class="main-box-stat-value" style="color: #10b981;">
                        <?php echo max(0, $total_wines - $out_of_stock_wines); ?>
                    </div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci magazzino</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- Gestisci Ordini Box -->
        <a href="wine-club-orders-management.php" class="main-box">
            <div class="main-box-header">
                <h2 class="main-box-title">Gestisci Ordini</h2>
                <div class="main-box-icon orders">
                    <i class="fas fa-shopping-bag"></i>
                    <?php if ($pending_orders > 0): ?>
                        <span class="action-badge"><?php echo $pending_orders; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Visualizza, gestisci e traccia tutti gli ordini dello shop
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Ordini totali</div>
                    <div class="main-box-stat-value"><?php echo $total_orders; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">In attesa</div>
                    <div class="main-box-stat-value" style="color: <?php echo $pending_orders > 0 ? '#f97316' : 'inherit'; ?>">
                        <?php echo $pending_orders; ?>
                    </div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">In elaborazione</div>
                    <div class="main-box-stat-value"><?php echo $processing_orders; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Completati</div>
                    <div class="main-box-stat-value" style="color: #10b981;">
                        <?php echo max(0, $total_orders - $pending_orders - $processing_orders); ?>
                    </div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci ordini</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- Gestisci Spedizioni Box -->
        <a href="wine-club-shop-shipping.php" class="main-box">
            <div class="main-box-header">
                <h2 class="main-box-title">Gestisci Spedizioni</h2>
                <div class="main-box-icon shipping">
                    <i class="fas fa-truck"></i>
                    <?php if ($pending_shipments > 0): ?>
                        <span class="action-badge"><?php echo $pending_shipments; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Gestisci le spedizioni, tracciamento e aggiornamenti stato
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Spedizioni totali</div>
                    <div class="main-box-stat-value"><?php echo $total_shipments; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">In attesa</div>
                    <div class="main-box-stat-value" style="color: <?php echo $pending_shipments > 0 ? '#f97316' : 'inherit'; ?>">
                        <?php echo $pending_shipments; ?>
                    </div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Spediti</div>
                    <div class="main-box-stat-value" style="color: #10b981;">
                        <?php echo $shipped_orders; ?>
                    </div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">In transito</div>
                    <div class="main-box-stat-value">
                        <?php echo max(0, $total_shipments - $pending_shipments - $shipped_orders); ?>
                    </div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci spedizioni</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
    </div>
</div>

<script>
    // Remove loading spinner when page is loaded
    window.addEventListener('load', function() {
        document.body.classList.add('page-loaded');
    });
</script>
</body>
</html>

