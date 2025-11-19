<?php
/**
 * Dashboard Cantina - Gestione esperienze e prenotazioni
 * Design completamente rifatto in stile Apple
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once 'models/EventModel.php';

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

// Statistiche Prenotazioni Esperienze
$sql_today_bookings = "SELECT COUNT(*) as count FROM experience_bookings WHERE DATE(booking_date) = CURDATE() AND status = 'confirmed'";
$today_bookings = db_fetch_assoc($sql_today_bookings)['count'];

$sql_tomorrow_bookings = "SELECT COUNT(*) as count FROM experience_bookings WHERE DATE(booking_date) = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND status = 'confirmed'";
$tomorrow_bookings = db_fetch_assoc($sql_tomorrow_bookings)['count'];

$sql_pending_bookings = "SELECT COUNT(*) as count FROM experience_bookings WHERE status = 'pending'";
$pending_bookings = db_fetch_assoc($sql_pending_bookings)['count'];

$sql_total_bookings = "SELECT COUNT(*) as count FROM experience_bookings WHERE status = 'confirmed'";
$total_bookings = db_fetch_assoc($sql_total_bookings)['count'];

// Richieste di modifica pending
$sql_pending_modifications = "SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'pending'";
$pending_modifications = db_fetch_assoc($sql_pending_modifications)['count'];

// Totale azioni da fare (prenotazioni pending + richieste di modifica pending)
$total_actions_needed = $pending_bookings + $pending_modifications;

// Statistiche Wine Club
$sql_wine_club_members = "SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND wine_club_status = 'attivo'";
$wine_club_members = db_fetch_assoc($sql_wine_club_members)['count'];

$sql_pending_approvals = "SELECT COUNT(*) as count FROM users WHERE wine_club = 'iscritto' AND (wine_club_status IS NULL OR wine_club_status = '')";
$pending_approvals = db_fetch_assoc($sql_pending_approvals)['count'];

// Statistiche Adotta un Filare
$sql_active_adoptions = "SELECT COUNT(*) as count FROM adopters WHERE status = 'active' AND end_date >= CURDATE()";
$active_adoptions = db_fetch_assoc($sql_active_adoptions)['count'];

$sql_total_adoptions = "SELECT COUNT(*) as count FROM adopters";
$total_adoptions = db_fetch_assoc($sql_total_adoptions)['count'];
?>

<?php
$page_title = 'Dashboard Cantina';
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

.main-box-icon.experiences {
    background: rgba(59, 130, 246, 0.1);
    color: #3b82f6;
}

.main-box-icon.wine-club {
    background: rgba(163, 144, 103, 0.1);
    color: var(--color-accent);
}

.main-box-icon.adopt {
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

.main-box-header {
    position: relative;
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

/* Quick Actions Section */
.quick-actions-section {
    margin-bottom: var(--spacing-2xl);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: -0.01em;
    margin-bottom: var(--spacing-lg);
    color: var(--color-text);
}

.quick-actions-grid {
    display: flex;
    gap: var(--spacing-md);
    overflow-x: auto;
    overflow-y: hidden;
    padding-bottom: var(--spacing-sm);
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
}

.quick-actions-grid::-webkit-scrollbar {
    height: 8px;
}

.quick-actions-grid::-webkit-scrollbar-track {
    background: var(--color-bg);
    border-radius: 4px;
}

.quick-actions-grid::-webkit-scrollbar-thumb {
    background: var(--color-border);
    border-radius: 4px;
}

.quick-actions-grid::-webkit-scrollbar-thumb:hover {
    background: var(--color-text-secondary);
}

.quick-action {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-md);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    transition: var(--transition);
    cursor: pointer;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: var(--spacing-sm);
    flex-shrink: 0;
    min-width: 140px;
    width: 140px;
}

.quick-action:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
    border-color: var(--color-accent);
}

.quick-action-icon {
    width: 40px;
    height: 40px;
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    background: var(--color-bg);
    color: var(--color-text);
}

.quick-action:hover .quick-action-icon {
    background: var(--color-accent);
    color: white;
}

.quick-action-label {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--color-text);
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
    
    .quick-action {
        min-width: 120px;
        width: 120px;
    }
}

@media (max-width: 480px) {
    .cantina-container {
        padding: var(--spacing-sm);
    }
    
    .dashboard-title {
        font-size: 1.75rem;
    }
    
    .quick-action {
        min-width: 100px;
        width: 100px;
    }
    
    .main-box-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">Dashboard</h1>
        <p class="dashboard-subtitle">Gestione completa della cantina</p>
    </div>

    <!-- Main Boxes: Esperienze, Wine Club, Adotta un Filare -->
    <div class="main-boxes">
        <!-- Prenotazioni Esperienze Box -->
        <a href="cantina_bookings.php" class="main-box">
            <div class="main-box-header">
                <h2 class="main-box-title">Prenotazioni</h2>
                <div class="main-box-icon experiences">
                    <i class="fas fa-calendar-check"></i>
                    <?php if ($total_actions_needed > 0): ?>
                        <span class="action-badge"><?php echo $total_actions_needed; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Gestisci le prenotazioni delle esperienze, approvazioni e richieste di modifica
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Prenotazioni oggi</div>
                    <div class="main-box-stat-value"><?php echo $today_bookings; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Prenotazioni domani</div>
                    <div class="main-box-stat-value"><?php echo $tomorrow_bookings; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Da approvare</div>
                    <div class="main-box-stat-value"><?php echo $pending_bookings; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Richieste modifica</div>
                    <div class="main-box-stat-value"><?php echo $pending_modifications; ?></div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci prenotazioni</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- Wine Club Box -->
        <a href="wineclub.php" class="main-box">
            <div class="main-box-header">
                <h2 class="main-box-title">Wine Club</h2>
                <div class="main-box-icon wine-club">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Gestisci membri, abbonamenti, shop esclusivo e eventi dedicati
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Membri attivi</div>
                    <div class="main-box-stat-value"><?php echo $wine_club_members; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">In attesa</div>
                    <div class="main-box-stat-value"><?php echo $pending_approvals; ?></div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci Wine Club</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>

        <!-- Adotta un Filare Box -->
        <a href="#" class="main-box" onclick="alert('Pagina in sviluppo'); return false;">
            <div class="main-box-header">
                <h2 class="main-box-title">Adotta un Filare</h2>
                <div class="main-box-icon adopt">
                    <i class="fas fa-leaf"></i>
                </div>
            </div>
            <p style="color: var(--color-text-secondary); margin-bottom: var(--spacing-md);">
                Gestisci le adozioni dei filari e i benefici per gli adottanti
            </p>
            <div class="main-box-stats">
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Adozioni attive</div>
                    <div class="main-box-stat-value"><?php echo $active_adoptions; ?></div>
                </div>
                <div class="main-box-stat">
                    <div class="main-box-stat-label">Totale adozioni</div>
                    <div class="main-box-stat-value"><?php echo $total_adoptions; ?></div>
                </div>
            </div>
            <div class="main-box-action">
                <span>Gestisci adozioni</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions-section">
        <h2 class="section-title">Azioni Rapide</h2>
        <div class="quick-actions-grid">
            <a href="calendar.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="quick-action-label">Calendario</div>
            </a>
            
            <a href="cantina_bookings.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-list-check"></i>
                </div>
                <div class="quick-action-label">Prenotazioni</div>
            </a>
            
            <a href="users_management.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="quick-action-label">Gestione Utenti</div>
            </a>
            
            <a href="wine-club-users.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="quick-action-label">Membri Wine Club</div>
            </a>
            
            <a href="wine-club-shop-index.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="quick-action-label">Shop Wine Club</div>
            </a>
            
            <a href="wine-club-events-management.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-calendar-days"></i>
                </div>
                <div class="quick-action-label">Eventi Wine Club</div>
            </a>
            
            <a href="gestione-abbonamenti.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="quick-action-label">Abbonamenti</div>
            </a>
            
            <a href="data_export.php" class="quick-action">
                <div class="quick-action-icon">
                    <i class="fas fa-download"></i>
                </div>
                <div class="quick-action-label">Export Dati</div>
            </a>
        </div>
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