<?php
/**
 * Gestione Esperienze Cantina - Visualizza e modifica esperienze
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

// Filtri
$status_filter = $_GET['status'] ?? 'all';
$type_filter = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

// Costruisci query con filtri
$where_conditions = ['1=1'];
$params = [];
$types = '';

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $where_conditions[] = "e.is_active = 1 AND e.is_hidden = 0";
    } elseif ($status_filter === 'hidden') {
        $where_conditions[] = "e.is_hidden = 1";
    } elseif ($status_filter === 'inactive') {
        $where_conditions[] = "e.is_active = 0";
    }
}

if ($type_filter !== 'all') {
    $where_conditions[] = "e.experience_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(e.title LIKE ? OR e.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$where_clause = implode(' AND ', $where_conditions);

// Query principale
$sql = "SELECT e.*, 
               COUNT(eb.id) as bookings_count,
               SUM(CASE WHEN eb.status = 'confirmed' THEN eb.guests_count ELSE 0 END) as confirmed_guests,
               SUM(CASE WHEN eb.status = 'confirmed' THEN eb.total_amount ELSE 0 END) as total_revenue
        FROM events e
        LEFT JOIN experience_bookings eb ON e.id = eb.event_id
        WHERE $where_clause
        GROUP BY e.id
        ORDER BY e.created_at DESC";

$events = [];
if (!empty($params)) {
    $stmt = db_prepared_query($sql, $types, $params);
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
} else {
    $events = db_fetch_all($sql);
}

// Statistiche
$stats = [
    'total' => count($events),
    'active' => 0,
    'hidden' => 0,
    'inactive' => 0
];

foreach ($events as $event) {
    if ($event['is_active'] && !$event['is_hidden']) {
        $stats['active']++;
    } elseif ($event['is_hidden']) {
        $stats['hidden']++;
    } else {
        $stats['inactive']++;
    }
}

// Conteggi per badge menu navigazione
// Prenotazioni pending da approvare
$pending_bookings_count = db_fetch_assoc("SELECT COUNT(*) as count FROM experience_bookings WHERE status = 'pending'")['count'] ?? 0;

// Richieste di modifica pending
$pending_modifications_count = db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'pending'")['count'] ?? 0;

// Gift card pending payment
$pending_gift_cards_count = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE payment_status = 'pending'")['count'] ?? 0;

// Tipi di esperienza
$experience_types = ['degustazione', 'visita', 'cena', 'evento', 'workshop'];
?>

<?php
$page_title = 'Gestione Esperienze';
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
    min-width: 20px;
    text-align: center;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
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
        
/* Experiences Grid - 4 colonne */
.experiences-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--spacing-md);
}

@media (max-width: 1200px) {
    .experiences-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 900px) {
    .experiences-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .experiences-grid {
        grid-template-columns: 1fr;
    }
}

.experience-card {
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

.experience-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

/* Status-based card colors */
.experience-card.status-active {
    border-left-color: #10b981;
    background: linear-gradient(to right, rgba(16, 185, 129, 0.08), var(--color-surface));
}

.experience-card.status-hidden {
    border-left-color: #f59e0b;
    background: linear-gradient(to right, rgba(245, 158, 11, 0.08), var(--color-surface));
}

.experience-card.status-inactive {
    border-left-color: #ef4444;
    background: linear-gradient(to right, rgba(239, 68, 68, 0.08), var(--color-surface));
}

.experience-content {
    padding: 0;
    position: relative;
}

.experience-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-sm);
    gap: var(--spacing-xs);
}

.experience-title {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
    line-height: 1.3;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.experience-status {
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
    flex-shrink: 0;
}

.experience-status.active {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}

.experience-status.hidden {
    background: rgba(245, 158, 11, 0.1);
    color: #f59e0b;
}

.experience-status.inactive {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
}

.experience-description {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-sm);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.experience-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: var(--spacing-sm);
    font-size: 0.75rem;
    flex-wrap: wrap;
}

.experience-type {
    background: var(--color-bg);
    color: var(--color-accent);
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.experience-duration {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    color: var(--color-text-secondary);
    font-size: 0.75rem;
}

.experience-price {
    margin-bottom: var(--spacing-sm);
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

.price {
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-accent);
}

.price-label {
    font-size: 0.625rem;
    color: var(--color-text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.experience-actions {
    display: flex;
    gap: 0.375rem;
    margin-top: auto;
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

.btn {
    padding: 0.375rem 0.625rem;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    flex: 1;
    justify-content: center;
    min-width: 0;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
}

.btn-primary:hover {
    background: var(--color-accent-hover);
}

.btn-edit {
    background: #3b82f6;
    color: white;
}

.btn-edit:hover {
    background: #2563eb;
}
        
/* Empty State */
.empty-state {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-2xl);
    text-align: center;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    grid-column: 1 / -1;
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
    
    .experience-meta {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .experience-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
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
        <h1 class="page-title">Modifica Esperienze</h1>
        <p class="page-subtitle">Visualizza e modifica le esperienze</p>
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
        <a href="cantina_gift_cards.php" class="tab-link">
            <i class="fas fa-gift"></i>
            <span>Gestione Gift Card</span>
            <?php if ($pending_gift_cards_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_gift_cards_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="cantina_experiences.php" class="tab-link active">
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
            <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['hidden']; ?></div>
            <div class="stat-label">Nascoste</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" style="color: #ef4444;"><?php echo $stats['inactive']; ?></div>
            <div class="stat-label">Inattive</div>
        </div>
    </div>

    <!-- Filtri -->
    <div class="filters-card">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label class="filter-label">Stato</label>
                <select name="status" class="filter-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Attive</option>
                    <option value="hidden" <?php echo $status_filter === 'hidden' ? 'selected' : ''; ?>>Nascoste</option>
                    <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inattive</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label">Tipo</label>
                <select name="type" class="filter-select">
                    <option value="all" <?php echo $type_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                    <?php foreach ($experience_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $type_filter === $type ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst($type)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label class="filter-label">Cerca</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Nome esperienza..." class="filter-input">
            </div>
            
            <div class="filter-group">
                <button type="submit" class="btn-filter">
                    <i class="fas fa-search"></i>
                    <span>Filtra</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Grid esperienze -->
    <div class="experiences-grid">
        <?php if (empty($events)): ?>
            <div class="empty-state">
                <i class="fas fa-wine-glass empty-icon"></i>
                <h3 class="empty-title">Nessuna esperienza trovata</h3>
                <p class="empty-text">Prova a modificare i filtri di ricerca</p>
            </div>
        <?php else: ?>
            <?php foreach ($events as $event): ?>
                <?php
                $status_class = '';
                if ($event['is_active'] && !$event['is_hidden']) {
                    $status_class = 'status-active';
                } elseif ($event['is_hidden']) {
                    $status_class = 'status-hidden';
                } else {
                    $status_class = 'status-inactive';
                }
                ?>
                <div class="experience-card <?php echo $status_class; ?>">
                    <div class="experience-content">
                        <div class="experience-header">
                            <h3 class="experience-title"><?php echo htmlspecialchars($event['title'] ?? ''); ?></h3>
                            <span class="experience-status 
                                <?php 
                                if ($event['is_active'] && !$event['is_hidden']) {
                                    echo 'active';
                                } elseif ($event['is_hidden']) {
                                    echo 'hidden';
                                } else {
                                    echo 'inactive';
                                }
                                ?>">
                                <?php 
                                if ($event['is_active'] && !$event['is_hidden']) {
                                    echo 'Attiva';
                                } elseif ($event['is_hidden']) {
                                    echo 'Nascosta';
                                } else {
                                    echo 'Inattiva';
                                }
                                ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($event['description'])): ?>
                            <p class="experience-description">
                                <?php echo htmlspecialchars($event['description']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="experience-meta">
                            <span class="experience-type"><?php echo htmlspecialchars(ucfirst($event['experience_type'] ?? '')); ?></span>
                            <?php if (!empty($event['duration'])): ?>
                                <span class="experience-duration">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $event['duration']; ?> min
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="experience-price">
                            <div class="price">€<?php echo number_format($event['price'] ?? 0, 2); ?></div>
                            <div class="price-label">per persona</div>
                        </div>
                        
                        <div class="experience-actions">
                            <a href="events/edit/wizard.php?id=<?php echo $event['id']; ?>" class="btn btn-edit">
                                <i class="fas fa-edit"></i>
                                <span>Modifica</span>
                            </a>
                            <a href="calendar.php?event_id=<?php echo $event['id']; ?>" class="btn btn-primary">
                                <i class="fas fa-calendar"></i>
                                <span>Calendario</span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html> 