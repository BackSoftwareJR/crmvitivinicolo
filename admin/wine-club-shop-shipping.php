<?php
/**
 * Wine Club Shop Shipping - Gestione Spedizioni
 * Gestione costi e tempistiche di spedizione per paese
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

// Gestione azioni POST
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_shipping':
        case 'update_shipping':
            $id = isset($_POST['shipping_id']) ? (int)$_POST['shipping_id'] : 0;
            $country_code = strtoupper(trim($_POST['country_code'] ?? ''));
            $country_name = trim($_POST['country_name'] ?? '');
            $zone = $_POST['zone'] ?? 'national';
            $base_price = (float)($_POST['base_price'] ?? 0);
            $price_per_item = (float)($_POST['price_per_item'] ?? 0);
            $free_shipping_threshold = !empty($_POST['free_shipping_threshold']) ? (float)$_POST['free_shipping_threshold'] : null;
            $estimated_days_min = (int)($_POST['estimated_days_min'] ?? 3);
            $estimated_days_max = (int)($_POST['estimated_days_max'] ?? 7);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $sort_order = (int)($_POST['sort_order'] ?? 0);
            
            if (empty($country_code) || empty($country_name)) {
                $error = 'Codice paese e nome sono obbligatori';
            } elseif (strlen($country_code) !== 2) {
                $error = 'Il codice paese deve essere di 2 caratteri (es: IT, FR, DE)';
            } else {
                if ($action === 'add_shipping') {
                    $sql = "INSERT INTO wine_club_shipping_rates 
                            (country_code, country_name, zone, base_price, price_per_item, free_shipping_threshold, 
                             estimated_days_min, estimated_days_max, is_active, sort_order, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                    $params = [
                        $country_code,
                        $country_name,
                        $zone,
                        $base_price,
                        $price_per_item,
                        $free_shipping_threshold,
                        $estimated_days_min,
                        $estimated_days_max,
                        $is_active,
                        $sort_order
                    ];
                    // Stringa tipo: s(country_code), s(country_name), s(zone), d(base_price), d(price_per_item), d(free_shipping_threshold), i(estimated_days_min), i(estimated_days_max), i(is_active), i(sort_order)
                    // 10 parametri: sssdddiisii (corretto: is_active è 'i', non 's')
                    // Parametri: 1.s(country_code), 2.s(country_name), 3.s(zone), 4.d(base_price), 5.d(price_per_item), 6.d(free_shipping_threshold), 7.i(estimated_days_min), 8.i(estimated_days_max), 9.i(is_active), 10.i(sort_order)
                    // Stringa tipo corretta: sssdddiisii (10 caratteri: 3s + 3d + 4i)
                    // Corretto: rimosso la 's' extra alla posizione 9 (is_active è 'i', non 's')
                    // Stringa corretta: sssdddiisii (10 caratteri: 3s + 3d + 4i)
                    // Parametri: s(country_code) s(country_name) s(zone) d(base_price) d(price_per_item) d(free_shipping_threshold) i(estimated_days_min) i(estimated_days_max) i(is_active) i(sort_order)
                    // Stringa corretta: sssdddiiii (10 caratteri) - rimosso la 's' extra alla posizione 9
                    $type_string = 'sssdddiiii';
                } else {
                    $sql = "UPDATE wine_club_shipping_rates SET 
                            country_code = ?, country_name = ?, zone = ?, base_price = ?, price_per_item = ?, 
                            free_shipping_threshold = ?, estimated_days_min = ?, estimated_days_max = ?, 
                            is_active = ?, sort_order = ?, updated_at = NOW()
                            WHERE id = ?";
                    $params = [
                        $country_code,
                        $country_name,
                        $zone,
                        $base_price,
                        $price_per_item,
                        $free_shipping_threshold,
                        $estimated_days_min,
                        $estimated_days_max,
                        $is_active,
                        $sort_order,
                        $id
                    ];
                    // Stringa tipo: s(country_code), s(country_name), s(zone), d(base_price), d(price_per_item), d(free_shipping_threshold), i(estimated_days_min), i(estimated_days_max), i(is_active), i(sort_order), i(id)
                    // Stringa corretta: sssdddiiiii (11 caratteri) - rimosso la 's' extra alla posizione 9
                    $type_string = 'sssdddiiiii';
                }
                
                $result = db_prepared_query($sql, $type_string, $params);
                
                if ($result) {
                    $message = $action === 'add_shipping' ? 'Spedizione aggiunta con successo' : 'Spedizione aggiornata con successo';
                } else {
                    $error = $action === 'add_shipping' ? 'Errore nell\'aggiunta della spedizione' : 'Errore nell\'aggiornamento della spedizione';
                }
            }
            break;
            
        case 'delete_shipping':
            $id = (int)$_POST['shipping_id'];
            $sql = "DELETE FROM wine_club_shipping_rates WHERE id = ?";
            $result = db_prepared_query($sql, 'i', [$id]);
            
            if ($result) {
                $message = 'Spedizione eliminata con successo';
            } else {
                $error = 'Errore nell\'eliminazione della spedizione';
            }
            break;
    }
}

// Verifica se la tabella esiste
$table_exists = false;
try {
    db_fetch_assoc("SELECT 1 FROM wine_club_shipping_rates LIMIT 1");
    $table_exists = true;
} catch (Exception $e) {
    $table_exists = false;
}

// Recupera tutte le spedizioni
$shipping_rates = [];
$stats = [
    'total' => 0,
    'national' => 0,
    'international' => 0,
    'active' => 0
];

if ($table_exists) {
    try {
        $shipping_rates = db_fetch_all("SELECT * FROM wine_club_shipping_rates ORDER BY sort_order ASC, country_name ASC");
        
        $stats['total'] = count($shipping_rates);
        foreach ($shipping_rates as $rate) {
            if ($rate['zone'] === 'national') {
                $stats['national']++;
            } else {
                $stats['international']++;
            }
            if ($rate['is_active'] == 1) {
                $stats['active']++;
            }
        }
    } catch (Exception $e) {
        $error = 'Errore nel caricamento delle spedizioni: ' . $e->getMessage();
    }
}

$page_title = 'Wine Club Shop';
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

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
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

/* Messages */
.message {
    padding: var(--spacing-sm) var(--spacing-md);
    border-radius: var(--radius-md);
    margin-bottom: var(--spacing-md);
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.message-success {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.2);
}

.message-error {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.2);
}

/* Table */
.table-container {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: var(--color-bg);
}

.data-table th {
    padding: var(--spacing-sm) var(--spacing-md);
    text-align: left;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text);
    border-bottom: 1px solid var(--color-border);
}

.data-table td {
    padding: var(--spacing-sm) var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
    font-size: 0.9375rem;
}

.data-table tbody tr:hover {
    background: var(--color-bg);
}

/* Buttons */
.btn {
    padding: 0.5rem 0.75rem;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
}

.btn-primary {
    background: var(--color-accent);
    color: white;
    padding: var(--spacing-sm) var(--spacing-lg);
    font-size: 0.9375rem;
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

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

.btn-secondary {
    background: var(--color-bg);
    color: var(--color-text);
    border: 1px solid var(--color-border);
}

.btn-secondary:hover {
    background: var(--color-border);
}

.btn-sm {
    padding: 0.5rem 0.75rem;
    font-size: 0.75rem;
}

/* Badges */
.badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: var(--radius-sm);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge.national {
    background: #dbeafe;
    color: #1e40af;
}

.badge.international {
    background: #fef3c7;
    color: #92400e;
}

.badge.active {
    background: #dcfce7;
    color: #166534;
}

.badge.inactive {
    background: #fee2e2;
    color: #991b1b;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: var(--spacing-2xl);
    color: var(--color-text-secondary);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: var(--spacing-md);
    opacity: 0.5;
}

.empty-state h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
}

.empty-state p {
    color: var(--color-text-secondary);
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s, visibility 0.3s;
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 1;
    visibility: visible;
}

.modal-content {
    background-color: var(--color-surface);
    margin: auto;
    padding: 0;
    border-radius: var(--radius-lg);
    width: 90%;
    max-width: 600px;
    box-shadow: var(--shadow-lg);
    animation: modalFadeIn 0.3s;
}

@keyframes modalFadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    padding: var(--spacing-lg);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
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
    padding: var(--spacing-xs);
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-sm);
    transition: var(--transition);
}

.modal-close:hover {
    background-color: var(--color-bg);
    color: var(--color-text);
}

.modal-body {
    padding: var(--spacing-lg);
}

.modal-footer {
    padding: var(--spacing-lg);
    border-top: 1px solid var(--color-border);
    display: flex;
    justify-content: flex-end;
    gap: var(--spacing-sm);
}

/* Form */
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
.form-select {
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

.form-input:focus,
.form-select:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-md);
}

.form-checkbox {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.form-checkbox input {
    width: auto;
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
    
    .table-container {
        overflow-x: auto;
    }
    
    .form-row {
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
        <h1 class="page-title">Wine Club Shop</h1>
        <p class="page-subtitle">Gestione e-commerce riservato ai membri del Wine Club</p>
    </div>

    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <a href="wine-club-shop.php" class="tab-link">
            <i class="fas fa-warehouse"></i>
            <span>Gestione Magazzino</span>
        </a>
        <a href="wine-club-orders-management.php" class="tab-link">
            <i class="fas fa-shopping-bag"></i>
            <span>Gestione Ordini</span>
        </a>
        <a href="wine-club-shop-shipping.php" class="tab-link active">
            <i class="fas fa-truck"></i>
            <span>Gestione Spedizioni</span>
        </a>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="message message-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message message-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!$table_exists): ?>
        <!-- Setup Database -->
        <div class="empty-state">
            <i class="fas fa-database empty-icon"></i>
            <h3 class="empty-title">Setup Database Richiesto</h3>
            <p class="empty-text">La tabella delle spedizioni non è stata creata. Esegui il file SQL: <code>admin/database/create_wine_club_shipping_rates.sql</code></p>
        </div>
    <?php else: ?>
        <!-- Statistiche -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Paesi Totali</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #3b82f6;"><?php echo $stats['national']; ?></div>
                <div class="stat-label">Nazionali</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['international']; ?></div>
                <div class="stat-label">Internazionali</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" style="color: #10b981;"><?php echo $stats['active']; ?></div>
                <div class="stat-label">Attive</div>
            </div>
        </div>

        <!-- Azioni -->
        <div style="display: flex; justify-content: flex-end; margin-bottom: var(--spacing-lg);">
            <button class="btn btn-primary" onclick="showAddShippingModal()">
                <i class="fas fa-plus"></i>
                <span>Aggiungi Spedizione</span>
            </button>
        </div>

        <!-- Tabella Spedizioni -->
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Paese</th>
                        <th>Zona</th>
                        <th>Prezzo Base</th>
                        <th>Prezzo/Articolo</th>
                        <th>Spedizione Gratuita</th>
                        <th>Tempistiche</th>
                        <th>Stato</th>
                        <th>Azioni</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($shipping_rates)): ?>
                    <tr>
                        <td colspan="8" class="empty-state">
                            <i class="fas fa-truck"></i>
                            <h3>Nessuna spedizione configurata</h3>
                            <p>Aggiungi la prima spedizione per iniziare</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($shipping_rates as $rate): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($rate['country_name']); ?></strong><br>
                            <small style="color: var(--color-text-secondary);"><?php echo htmlspecialchars($rate['country_code']); ?></small>
                        </td>
                        <td>
                            <span class="badge <?php echo $rate['zone']; ?>">
                                <?php echo $rate['zone'] === 'national' ? 'Nazionale' : 'Internazionale'; ?>
                            </span>
                        </td>
                        <td>€<?php echo number_format($rate['base_price'], 2); ?></td>
                        <td>€<?php echo number_format($rate['price_per_item'], 2); ?></td>
                        <td>
                            <?php if ($rate['free_shipping_threshold']): ?>
                                €<?php echo number_format($rate['free_shipping_threshold'], 2); ?>
                            <?php else: ?>
                                <span style="color: var(--color-text-secondary);">Non disponibile</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo $rate['estimated_days_min']; ?>-<?php echo $rate['estimated_days_max']; ?> giorni
                        </td>
                        <td>
                            <span class="badge <?php echo $rate['is_active'] ? 'active' : 'inactive'; ?>">
                                <?php echo $rate['is_active'] ? 'Attiva' : 'Inattiva'; ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.5rem;">
                                <button class="btn btn-edit btn-sm" onclick="editShipping(<?php echo $rate['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                    <span>Modifica</span>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteShipping(<?php echo $rate['id']; ?>, '<?php echo htmlspecialchars($rate['country_name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                    <span>Elimina</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Aggiungi/Modifica Spedizione -->
<div id="shippingModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Aggiungi Spedizione</h3>
            <button class="modal-close" onclick="closeShippingModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="shippingForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="add_shipping">
                <input type="hidden" name="shipping_id" id="shippingId">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="country_code">Codice Paese * (ISO 2 lettere)</label>
                        <input type="text" name="country_code" id="country_code" class="form-input" 
                               maxlength="2" pattern="[A-Z]{2}" required 
                               placeholder="IT, FR, DE, etc." style="text-transform: uppercase;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="country_name">Nome Paese *</label>
                        <input type="text" name="country_name" id="country_name" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="zone">Zona *</label>
                    <select name="zone" id="zone" class="form-select" required>
                        <option value="national">Nazionale</option>
                        <option value="international">Internazionale</option>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="base_price">Prezzo Base (€) *</label>
                        <input type="number" name="base_price" id="base_price" class="form-input" 
                               step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="price_per_item">Prezzo per Articolo (€) *</label>
                        <input type="number" name="price_per_item" id="price_per_item" class="form-input" 
                               step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="free_shipping_threshold">Soglia Spedizione Gratuita (€)</label>
                    <input type="number" name="free_shipping_threshold" id="free_shipping_threshold" 
                           class="form-input" step="0.01" min="0" 
                           placeholder="Lascia vuoto se non disponibile">
                    <small style="color: var(--color-text-secondary); font-size: 0.875rem; margin-top: 0.25rem; display: block;">
                        Se impostato, la spedizione sarà gratuita per ordini superiori a questo importo
                    </small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="estimated_days_min">Giorni Minimi *</label>
                        <input type="number" name="estimated_days_min" id="estimated_days_min" 
                               class="form-input" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="estimated_days_max">Giorni Massimi *</label>
                        <input type="number" name="estimated_days_max" id="estimated_days_max" 
                               class="form-input" min="1" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="sort_order">Ordine Visualizzazione</label>
                        <input type="number" name="sort_order" id="sort_order" class="form-input" 
                               min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Opzioni</label>
                        <div class="form-checkbox">
                            <input type="checkbox" name="is_active" id="is_active" checked>
                            <label for="is_active">Attiva</label>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeShippingModal()">Annulla</button>
            <button type="button" class="btn btn-primary" onclick="submitShippingForm()">Salva</button>
        </div>
    </div>
</div>

<!-- Modal Conferma Eliminazione -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Conferma Eliminazione</h3>
            <button class="modal-close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Sei sicuro di voler eliminare la spedizione per <strong id="deleteCountryName"></strong>?</p>
            <p style="color: #ef4444; font-weight: 600; margin-top: var(--spacing-sm);">Questa azione non può essere annullata.</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete_shipping">
                <input type="hidden" name="shipping_id" id="deleteShippingId">
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Annulla</button>
            <button type="submit" form="deleteForm" class="btn btn-danger">Elimina</button>
        </div>
    </div>
</div>

<script>
function showAddShippingModal() {
    document.getElementById('modalTitle').textContent = 'Aggiungi Spedizione';
    document.getElementById('formAction').value = 'add_shipping';
    document.getElementById('shippingId').value = '';
    document.getElementById('shippingForm').reset();
    document.getElementById('is_active').checked = true;
    document.getElementById('shippingModal').classList.add('show');
}

function editShipping(shippingId) {
    // Carica dati via AJAX
    fetch(`api/get-shipping-rate.php?id=${shippingId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const rate = data.rate;
                document.getElementById('modalTitle').textContent = 'Modifica Spedizione';
                document.getElementById('formAction').value = 'update_shipping';
                document.getElementById('shippingId').value = rate.id;
                document.getElementById('country_code').value = rate.country_code || '';
                document.getElementById('country_name').value = rate.country_name || '';
                document.getElementById('zone').value = rate.zone || 'national';
                document.getElementById('base_price').value = rate.base_price || '';
                document.getElementById('price_per_item').value = rate.price_per_item || '';
                document.getElementById('free_shipping_threshold').value = rate.free_shipping_threshold || '';
                document.getElementById('estimated_days_min').value = rate.estimated_days_min || '';
                document.getElementById('estimated_days_max').value = rate.estimated_days_max || '';
                document.getElementById('sort_order').value = rate.sort_order || 0;
                document.getElementById('is_active').checked = rate.is_active == 1;
                document.getElementById('shippingModal').classList.add('show');
            } else {
                alert('Errore nel caricamento della spedizione');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nel caricamento della spedizione');
        });
}

function deleteShipping(shippingId, countryName) {
    document.getElementById('deleteShippingId').value = shippingId;
    document.getElementById('deleteCountryName').textContent = countryName;
    document.getElementById('deleteModal').classList.add('show');
}

function closeShippingModal() {
    document.getElementById('shippingModal').classList.remove('show');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('show');
}

function submitShippingForm() {
    document.getElementById('shippingForm').submit();
}

// Auto-uppercase country code
document.addEventListener('DOMContentLoaded', function() {
    const countryCodeInput = document.getElementById('country_code');
    if (countryCodeInput) {
        countryCodeInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.toUpperCase();
        });
    }
});

// Chiudi modal cliccando fuori
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('show');
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>

