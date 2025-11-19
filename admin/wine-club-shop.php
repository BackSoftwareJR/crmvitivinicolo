<?php
/**
 * Wine Club Shop - Gestione E-commerce Cantina
 * Design Apple-style pulito ed elegante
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


/**
 * Funzione per gestire l'upload delle immagini dei prodotti
 */
function uploadProductImage($file, $type = 'main') {
    $upload_dir = BASEPATH . '/uploads/wine-club-shop/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $max_size = 5 * 1024 * 1024;
    
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $max_size) {
        return '';
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return '';
    }
    
    $filename = $type . '_' . time() . '_' . uniqid() . '.' . $file_extension;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'uploads/wine-club-shop/' . $filename;
    }
    
    return '';
}

// Gestisce le azioni
$action = $_GET['action'] ?? 'dashboard';
$message = '';
$error = '';

// Gestisce le azioni POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($_POST['action']) {
        case 'add_product':
            // Log iniziale
            error_log('[WINE_CLUB_SHOP] Inizio aggiunta prodotto - POST data: ' . json_encode($_POST));
            
            $name = trim($_POST['name']);
            $description = trim($_POST['description'] ?? '');
            $short_description = trim($_POST['short_description'] ?? '');
            $member_price = (float)$_POST['member_price'];
            $original_price = 0; // Rimosso dal form, sempre 0
            $wine_type = $_POST['wine_type'] ?? 'rosso';
            $vintage_year = (int)($_POST['vintage_year'] ?? date('Y'));
            $format = trim($_POST['format'] ?? '0.75L');
            $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
            $is_featured = 0; // Rimosso dal form, sempre 0
            $is_visible = isset($_POST['is_visible']) ? 1 : 0;
            $sort_order = 0; // Rimosso dal form, sempre 0
            $tipologia = trim($_POST['tipologia'] ?? '');
            $vigna = trim($_POST['vigna'] ?? '');
            $limited_availability = isset($_POST['limited_availability']) ? 1 : 0;
            
            $main_image = '';
            $hero_image = ''; // Rimosso dal form, sempre vuoto
            
            if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                $main_image = uploadProductImage($_FILES['main_image'], 'main');
                error_log('[WINE_CLUB_SHOP] Immagine principale caricata: ' . $main_image);
            }
            
            if ($name && $member_price > 0) {
                // Usa wine_club_shop_products senza SKU
                $sql = "INSERT INTO wine_club_shop_products 
                        (name, description, short_description, member_price, original_price, 
                         wine_type, tipologia, vigna, limited_availability, vintage_year, format, stock_quantity, is_featured, is_visible, sort_order,
                         main_image, hero_image, is_active, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
                
                // Parametri nell'ordine: name(s), description(s), short_description(s), member_price(d), original_price(d),
                // wine_type(s), tipologia(s), vigna(s), limited_availability(i), vintage_year(i), format(s), stock_quantity(i), is_featured(i), is_visible(i), sort_order(i),
                // main_image(s), hero_image(s)
                // Stringa tipo: sssddsssissisiiiss = 17 caratteri (rimosso sku)
                
                $params = [
                    (string)$name,
                    (string)$description,
                    (string)$short_description,
                    (float)$member_price,
                    (float)$original_price,
                    (string)$wine_type,
                    (string)$tipologia,
                    (string)$vigna,
                    (int)$limited_availability,
                    (int)$vintage_year,
                    (string)$format,
                    (int)$stock_quantity,
                    (int)$is_featured,
                    (int)$is_visible,
                    (int)$sort_order,
                    (string)$main_image,
                    (string)$hero_image
                ];
                
                // Stringa tipo corretta: sssddsssiisiiiiss (17 caratteri, senza sku)
                // Parametri: name(s), description(s), short_description(s), member_price(d), original_price(d),
                // wine_type(s), tipologia(s), vigna(s), limited_availability(i), vintage_year(i), format(s), 
                // stock_quantity(i), is_featured(i), is_visible(i), sort_order(i), main_image(s), hero_image(s)
                $type_string = 'sssddsssiisiiiiss';
                
                $result = db_prepared_query($sql, $type_string, $params);
                
                // Verifica errori del database
                if (!empty($GLOBALS['DB_LAST_ERROR_CODE'])) {
                    error_log('[WINE_CLUB_SHOP] Errore database - Codice: ' . $GLOBALS['DB_LAST_ERROR_CODE'] . ', Messaggio: ' . $GLOBALS['DB_LAST_ERROR_MSG']);
                }
                
                if ($result) {
                    $message = 'Prodotto aggiunto con successo';
                    error_log('[WINE_CLUB_SHOP] Prodotto aggiunto con successo - ID: ' . db_last_insert_id());
                } else {
                    $error = 'Errore nell\'aggiunta del prodotto';
                    $db_error = !empty($GLOBALS['DB_LAST_ERROR_MSG']) ? ' - ' . $GLOBALS['DB_LAST_ERROR_MSG'] : '';
                    error_log('[WINE_CLUB_SHOP] ERRORE nell\'aggiunta del prodotto' . $db_error);
                }
            } else {
                $error = 'Nome e prezzo sono obbligatori';
                error_log('[WINE_CLUB_SHOP] Validazione fallita - name: "' . $name . '", member_price: ' . $member_price);
            }
            break;
            
        case 'update_product':
            $product_id = (int)$_POST['product_id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description'] ?? '');
            $short_description = trim($_POST['short_description'] ?? '');
            $member_price = (float)$_POST['member_price'];
            $original_price = 0; // Rimosso dal form, sempre 0
            $wine_type = $_POST['wine_type'] ?? 'rosso';
            $vintage_year = (int)($_POST['vintage_year'] ?? date('Y'));
            $format = trim($_POST['format'] ?? '0.75L');
            $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);
            $is_featured = 0; // Rimosso dal form, sempre 0
            $is_visible = isset($_POST['is_visible']) ? 1 : 0;
            $sort_order = 0; // Rimosso dal form, sempre 0
            $tipologia = trim($_POST['tipologia'] ?? '');
            $vigna = trim($_POST['vigna'] ?? '');
            $limited_availability = isset($_POST['limited_availability']) ? 1 : 0;
            
            $main_image = $_POST['current_main_image'] ?? '';
            $hero_image = ''; // Rimosso dal form, sempre vuoto
            
            if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
                $main_image = uploadProductImage($_FILES['main_image'], 'main');
            }
            
            if ($name && $member_price > 0) {
                // Usa wine_club_shop_products senza SKU
                $sql = "UPDATE wine_club_shop_products SET 
                        name = ?, description = ?, short_description = ?, member_price = ?, original_price = ?,
                        wine_type = ?, tipologia = ?, vigna = ?, limited_availability = ?, vintage_year = ?, format = ?, stock_quantity = ?, 
                        is_featured = ?, is_visible = ?, sort_order = ?, main_image = ?, hero_image = ?, updated_at = NOW()
                        WHERE id = ?";
                
                // Parametri nell'ordine: name(s), description(s), short_description(s), member_price(d), original_price(d),
                // wine_type(s), tipologia(s), vigna(s), limited_availability(i), vintage_year(i), format(s), 
                // stock_quantity(i), is_featured(i), is_visible(i), sort_order(i), main_image(s), hero_image(s), id(i)
                // Stringa tipo: sssddsssiisiiiissi = 18 caratteri (rimosso sku)
                $params = [
                    (string)$name,
                    (string)$description,
                    (string)$short_description,
                    (float)$member_price,
                    (float)$original_price,
                    (string)$wine_type,
                    (string)$tipologia,
                    (string)$vigna,
                    (int)$limited_availability,
                    (int)$vintage_year,
                    (string)$format,
                    (int)$stock_quantity,
                    (int)$is_featured,
                    (int)$is_visible,
                    (int)$sort_order,
                    (string)$main_image,
                    (string)$hero_image,
                    (int)$product_id
                ];
                $result = db_prepared_query($sql, 'sssddsssiisiiiissi', $params);
                
                if ($result) {
                    $message = 'Prodotto aggiornato con successo';
                } else {
                    $error = 'Errore nell\'aggiornamento del prodotto';
                }
            } else {
                $error = 'Nome e prezzo sono obbligatori';
            }
            break;
            
        case 'delete_product':
            $product_id = (int)$_POST['product_id'];
            $sql = "UPDATE wine_club_shop_products SET is_active = 0, updated_at = NOW() WHERE id = ?";
            $result = db_prepared_query($sql, 'i', [$product_id]);
            
            if ($result) {
                $message = 'Prodotto eliminato con successo';
            } else {
                $error = 'Errore nell\'eliminazione del prodotto';
            }
            break;
            
        case 'update_order_status':
            $order_id = (int)$_POST['order_id'];
            $status = $_POST['status'];
            $sql = "UPDATE wine_club_orders SET status = ?, updated_at = NOW() WHERE id = ?";
            $result = db_prepared_query($sql, 'si', [$status, $order_id]);
            
            if ($result) {
                $message = 'Stato ordine aggiornato con successo';
            } else {
                $error = 'Errore nell\'aggiornamento dello stato ordine';
            }
            break;
    }
}

// Verifica se la tabella wine_collection esiste
$tables_exist = false;
try {
    db_fetch_assoc("SELECT 1 FROM wine_collection LIMIT 1");
    $tables_exist = true;
} catch (Exception $e) {
    $tables_exist = false;
}

// Ottiene i dati in base all'azione
$wines = [];
$orders = [];
$stats = [
    'total_products' => 0,
    'featured_products' => 0,
    'visible_products' => 0,
    'low_stock' => 0,
    'total_orders' => 0,
    'total_revenue' => 0,
    'pending_orders' => 0
];

// Filtri
$status_filter = $_GET['status'] ?? 'all';
$type_filter = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

if ($tables_exist) {
    try {
        switch ($action) {
            case 'products':
                $where_conditions = ['is_active = 1'];
                $params = [];
                $types = '';
                
                if ($status_filter === 'low_stock') {
                    $where_conditions[] = "stock_quantity <= 5";
                } elseif ($status_filter === 'out_of_stock') {
                    $where_conditions[] = "stock_quantity = 0";
                } elseif ($status_filter === 'featured') {
                    $where_conditions[] = "is_featured = 1";
                }
                
                if ($type_filter !== 'all') {
                    $where_conditions[] = "wine_type = ?";
                    $params[] = $type_filter;
                    $types .= 's';
                }
                
                if (!empty($search)) {
                    $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
                    $search_param = "%$search%";
                    $params[] = $search_param;
                    $params[] = $search_param;
                    $types .= 'ss';
                }
                
                $where_clause = implode(' AND ', $where_conditions);
                $sql = "SELECT * FROM wine_club_shop_products WHERE $where_clause ORDER BY sort_order ASC, name ASC";
                
                if (!empty($params)) {
                    $stmt = db_prepared_query($sql, $types, $params);
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $wines[] = $row;
                    }
                } else {
                    $wines = db_fetch_all($sql);
                }
                break;
                
            case 'orders':
                $orders = db_fetch_all("SELECT o.*, u.email as user_email 
                                       FROM wine_club_orders o 
                                       LEFT JOIN users u ON o.user_id = u.id 
                                       ORDER BY o.created_at DESC");
                break;
                
            case 'stats':
                $stats['total_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_active = 1")['count'];
                $stats['featured_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_featured = 1 AND is_active = 1")['count'];
                $stats['visible_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_visible = 1 AND is_active = 1")['count'];
                $stats['low_stock'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE stock_quantity <= 5 AND is_active = 1")['count'];
                $stats['total_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders")['count'];
                $stats['total_revenue'] = db_fetch_assoc("SELECT SUM(final_amount) as total FROM wine_club_orders WHERE status != 'cancelled'")['total'] ?: 0;
                $stats['pending_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'pending'")['count'];
                break;
                
            default: // dashboard
                $wines = db_fetch_all("SELECT * FROM wine_club_shop_products WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
                $stats['total_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_active = 1")['count'];
                $stats['featured_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_featured = 1 AND is_active = 1")['count'];
                $stats['visible_products'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE is_visible = 1 AND is_active = 1")['count'];
                $stats['low_stock'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_shop_products WHERE stock_quantity <= 5 AND is_active = 1")['count'];
                $stats['total_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders")['count'];
                $stats['total_revenue'] = db_fetch_assoc("SELECT SUM(final_amount) as total FROM wine_club_orders WHERE status != 'cancelled'")['total'] ?: 0;
                $stats['pending_orders'] = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'pending'")['count'];
                break;
        }
        
    } catch (Exception $e) {
        $error = 'Errore nel caricamento dei dati: ' . $e->getMessage();
    }
}

// Conteggi per badge menu navigazione
$pending_bookings_count = db_fetch_assoc("SELECT COUNT(*) as count FROM experience_bookings WHERE status = 'pending'")['count'] ?? 0;
$pending_modifications_count = db_fetch_assoc("SELECT COUNT(*) as count FROM booking_modification_requests WHERE status = 'pending'")['count'] ?? 0;
$pending_gift_cards_count = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE payment_status = 'pending'")['count'] ?? 0;

// Inizializza $pending_orders per evitare errori se usato in altri file o include
$pending_orders = $stats['pending_orders'] ?? 0;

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

/* Products Section */
.products-section {
    margin-top: var(--spacing-xl);
}

.products-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--spacing-lg);
    flex-wrap: wrap;
    gap: var(--spacing-md);
}

.products-actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
    flex-wrap: wrap;
}

/* Search Box */
.search-box {
    position: relative;
    display: flex;
    align-items: center;
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: var(--spacing-xs) var(--spacing-sm);
    transition: var(--transition);
    min-width: 280px;
}

.search-box:focus-within {
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(139, 115, 85, 0.1);
}

.search-icon {
    color: var(--color-text-secondary);
    font-size: 0.875rem;
    margin-right: var(--spacing-xs);
    flex-shrink: 0;
}

.search-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    color: var(--color-text);
    font-size: 0.9375rem;
    padding: var(--spacing-xs) var(--spacing-xs);
    font-family: inherit;
}

.search-input::placeholder {
    color: var(--color-text-secondary);
}

.search-clear {
    background: none;
    border: none;
    color: var(--color-text-secondary);
    cursor: pointer;
    padding: var(--spacing-xs);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-sm);
    transition: var(--transition);
    flex-shrink: 0;
}

.search-clear:hover {
    background: var(--color-bg);
    color: var(--color-text);
}

/* Button Add Wine */
.btn-add-wine {
    background: var(--color-accent);
    border: 2px solid var(--color-accent);
    color: white;
    padding: var(--spacing-sm) var(--spacing-lg);
    border-radius: var(--radius-md);
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(139, 115, 85, 0.25);
    position: relative;
    overflow: hidden;
}

.btn-add-wine::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.btn-add-wine:hover::before {
    left: 100%;
}

.btn-add-wine:hover {
    background: var(--color-accent-hover);
    border-color: var(--color-accent-hover);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(139, 115, 85, 0.35);
}

.btn-add-wine:active {
    transform: translateY(0);
    box-shadow: 0 2px 6px rgba(139, 115, 85, 0.3);
}

.btn-add-wine i {
    font-size: 1rem;
    font-weight: 600;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: var(--spacing-md);
}

@media (max-width: 1200px) {
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    }
}

@media (max-width: 768px) {
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    }
}

@media (max-width: 600px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .products-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .products-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .search-box {
        min-width: 100%;
        width: 100%;
    }
    
    .btn-add-wine {
        width: 100%;
        justify-content: center;
    }
}

.product-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.product-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

.product-image-container {
    position: relative;
    width: 100%;
    padding-top: 45%; /* Immagine più grande */
    background: var(--color-bg);
    overflow: hidden;
    cursor: pointer;
}

.product-image {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 75%;
    height: 75%;
    object-fit: contain;
    transition: var(--transition);
}

.product-image-container:hover .product-image {
    transform: translate(-50%, -50%) scale(1.05);
}

.product-image-zoom-icon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 40px;
    height: 40px;
    background: rgba(0, 0, 0, 0.6);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
    opacity: 0;
    transition: var(--transition);
    pointer-events: none;
    z-index: 10;
}

.product-image-container:hover .product-image-zoom-icon {
    opacity: 0.8;
}

/* Immagine ingrandita al hover */
.product-image-zoom-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    opacity: 0;
    transition: opacity 0.2s ease;
    pointer-events: none;
}

.product-image-zoom-overlay.show {
    display: flex;
    opacity: 1;
    pointer-events: auto;
}

.product-image-zoom-content {
    max-width: 80%;
    max-height: 85%;
    position: relative;
    padding: var(--spacing-xl);
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    box-shadow: 0 12px 48px rgba(0, 0, 0, 0.4);
}

.product-image-zoom-content img {
    max-width: 100%;
    max-height: 75vh;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: var(--radius-md);
    display: block;
}

.product-image-zoom-close {
    position: absolute;
    top: var(--spacing-sm);
    right: var(--spacing-sm);
    width: 44px;
    height: 44px;
    background: rgba(255, 255, 255, 1);
    border: 2px solid var(--color-border);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-text);
    font-size: 1.5rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    z-index: 10;
}

.product-image-zoom-close:hover {
    background: #ef4444;
    border-color: #ef4444;
    color: white;
    transform: scale(1.1);
    box-shadow: 0 6px 16px rgba(239, 68, 68, 0.3);
}

.product-image-placeholder {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-text-secondary);
    font-size: 3rem;
    opacity: 0.3;
}

.product-badges {
    position: absolute;
    top: var(--spacing-xs);
    right: var(--spacing-xs);
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.product-badge {
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 600;
    white-space: nowrap;
}

.product-badge.featured {
    background: var(--color-accent);
    color: white;
}

.product-badge.low-stock {
    background: #f59e0b;
    color: white;
}

.product-badge.out-of-stock {
    background: #ef4444;
    color: white;
}

.product-content {
    padding: var(--spacing-sm);
    display: flex;
    flex-direction: column;
    flex: 1;
}

.product-header {
    margin-bottom: var(--spacing-xs);
}

.product-title {
    font-size: 0.9375rem;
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

.product-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: var(--spacing-xs);
    font-size: 0.75rem;
    flex-wrap: wrap;
}

.product-type {
    background: var(--color-bg);
    color: var(--color-accent);
    padding: 0.25rem 0.5rem;
    border-radius: var(--radius-sm);
    font-size: 0.625rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.product-vintage {
    color: var(--color-text-secondary);
    font-size: 0.75rem;
}

.product-description {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-bottom: var(--spacing-sm);
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    flex: 1;
}

.product-price-section {
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
    margin-top: auto;
}

.product-price {
    display: flex;
    align-items: baseline;
    gap: var(--spacing-xs);
    margin-bottom: 0.25rem;
}

.price-current {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--color-accent);
}

.price-original {
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    text-decoration: line-through;
}

.price-label {
    font-size: 0.625rem;
    color: var(--color-text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.product-stock {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    margin-top: 0.25rem;
}

.product-actions {
    display: flex;
    gap: 0.375rem;
    margin-top: var(--spacing-sm);
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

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
    flex: 1;
    justify-content: center;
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

.btn-danger {
    background: #ef4444;
    color: white;
}

.btn-danger:hover {
    background: #dc2626;
}

/* Section Header */
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--spacing-lg);
}

.section-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--color-text);
}

/* Orders List */
.orders-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.order-card {
    background: var(--color-surface);
    border-radius: var(--radius-md);
    padding: var(--spacing-md);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--color-border);
    transition: var(--transition);
}

.order-card:hover {
    box-shadow: var(--shadow-md);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-sm);
    gap: var(--spacing-md);
}

.order-info {
    flex: 1;
}

.order-number {
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: 0.25rem;
}

.order-details {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-md);
    font-size: 0.875rem;
    color: var(--color-text-secondary);
    margin-top: var(--spacing-xs);
}

.order-status-select {
    padding: var(--spacing-xs) var(--spacing-sm);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-size: 0.875rem;
    background: var(--color-surface);
    color: var(--color-text);
    cursor: pointer;
    transition: var(--transition);
}

.order-status-select:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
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

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    opacity: 0;
    visibility: hidden;
    transition: var(--transition);
}

.modal.show {
    display: flex;
    opacity: 1;
    visibility: visible;
}

.modal-content {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    max-width: 700px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    transform: translateY(-20px);
    transition: var(--transition);
}

.modal.show .modal-content {
    transform: translateY(0);
}

.modal-header {
    padding: var(--spacing-lg);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    color: var(--color-text-secondary);
    cursor: pointer;
    padding: var(--spacing-xs);
    border-radius: var(--radius-sm);
    transition: var(--transition);
}

.modal-close:hover {
    background: var(--color-bg);
    color: var(--color-text);
}

.modal-body {
    padding: var(--spacing-lg);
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
.form-select,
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

.form-input:focus,
.form-select:focus,
.form-textarea:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.form-textarea {
    resize: vertical;
    min-height: 100px;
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

.form-actions {
    display: flex;
    gap: var(--spacing-sm);
    justify-content: flex-end;
    margin-top: var(--spacing-lg);
    padding-top: var(--spacing-lg);
    border-top: 1px solid var(--color-border);
}

.image-preview {
    margin-top: var(--spacing-sm);
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.image-preview img {
    max-width: 100%;
    max-height: 300px;
    width: auto;
    height: auto;
    object-fit: contain;
    border-radius: var(--radius-md);
    border: 1px solid var(--color-border);
    box-shadow: var(--shadow-sm);
    display: block;
    padding: var(--spacing-xs);
    background: var(--color-bg);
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
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: var(--spacing-sm);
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
        <a href="wine-club-shop.php" class="tab-link active">
            <i class="fas fa-warehouse"></i>
            <span>Gestione Magazzino</span>
        </a>
        <a href="wine-club-orders-management.php" class="tab-link">
            <i class="fas fa-shopping-bag"></i>
            <span>Gestione Ordini</span>
        </a>
        <a href="wine-club-shop-shipping.php" class="tab-link">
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

    <?php if (!$tables_exist): ?>
        <!-- Setup Database -->
        <div class="empty-state">
            <i class="fas fa-database empty-icon"></i>
            <h3 class="empty-title">Setup Database Richiesto</h3>
            <p class="empty-text">Le tabelle del Wine Club Shop non sono state create. Esegui il file SQL nel database.</p>
        </div>
    <?php else: ?>
        
        <!-- Dashboard -->
        <?php if ($action === 'dashboard'): ?>
            <!-- Statistiche -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                    <div class="stat-label">Prodotti Totali</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--color-accent);"><?php echo $stats['featured_products']; ?></div>
                    <div class="stat-label">In Evidenza</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #10b981;"><?php echo $stats['visible_products']; ?></div>
                    <div class="stat-label">Visibili</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['low_stock']; ?></div>
                    <div class="stat-label">Stock Basso</div>
                </div>
            </div>

            <!-- Prodotti -->
            <div class="products-section">
                <div class="products-header">
                    <h2 class="section-title">Prodotti</h2>
                    <div class="products-actions">
                        <!-- Barra di ricerca -->
                        <div class="search-box">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" id="productSearch" class="search-input" placeholder="Cerca vino..." autocomplete="off">
                            <button type="button" class="search-clear" id="searchClear" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <!-- Pulsante Aggiungi Vino -->
                        <button class="btn-add-wine" onclick="showAddProductModal()">
                            <i class="fas fa-plus"></i>
                            <span>Aggiungi Vino</span>
                        </button>
                    </div>
                </div>

            <div class="products-grid" id="productsGrid">
                <?php if (empty($wines)): ?>
                    <div class="empty-state">
                        <i class="fas fa-wine-bottle empty-icon"></i>
                        <h3 class="empty-title">Nessun prodotto disponibile</h3>
                        <p class="empty-text">Aggiungi il primo prodotto per iniziare</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($wines as $wine): ?>
                        <?php 
                        // Passa $wine al componente
                        $wine_data = $wine;
                        include __DIR__ . '/views/wine-product-card.php'; 
                        ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            </div>

        <!-- Prodotti -->
        <?php elseif ($action === 'products'): ?>
            <div class="section-header">
                <h2 class="section-title">Gestione Prodotti</h2>
                <button class="btn btn-primary" onclick="showAddProductModal()">
                    <i class="fas fa-plus"></i>
                    <span>Aggiungi Prodotto</span>
                </button>
            </div>

            <!-- Filtri -->
            <div class="filters-card">
                <form method="GET" class="filters-form">
                    <input type="hidden" name="action" value="products">
                    <div class="filter-group">
                        <label class="filter-label">Cerca</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Nome, descrizione..." class="filter-input">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Stato</label>
                        <select name="status" class="filter-select">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                            <option value="low_stock" <?php echo $status_filter === 'low_stock' ? 'selected' : ''; ?>>Stock Basso</option>
                            <option value="out_of_stock" <?php echo $status_filter === 'out_of_stock' ? 'selected' : ''; ?>>Esauriti</option>
                            <option value="featured" <?php echo $status_filter === 'featured' ? 'selected' : ''; ?>>In Evidenza</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Tipo</label>
                        <select name="type" class="filter-select">
                            <option value="all" <?php echo $type_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                            <option value="rosso" <?php echo $type_filter === 'rosso' ? 'selected' : ''; ?>>Rosso</option>
                            <option value="bianco" <?php echo $type_filter === 'bianco' ? 'selected' : ''; ?>>Bianco</option>
                            <option value="rosato" <?php echo $type_filter === 'rosato' ? 'selected' : ''; ?>>Rosato</option>
                            <option value="spumante" <?php echo $type_filter === 'spumante' ? 'selected' : ''; ?>>Spumante</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i>
                            <span>Filtra</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Grid Prodotti -->
            <div class="products-grid">
                <?php if (empty($wines)): ?>
                    <div class="empty-state">
                        <i class="fas fa-wine-bottle empty-icon"></i>
                        <h3 class="empty-title">Nessun prodotto trovato</h3>
                        <p class="empty-text">Prova a modificare i filtri di ricerca</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($wines as $wine): ?>
                        <?php 
                        // Passa $wine al componente
                        $wine_data = $wine;
                        include __DIR__ . '/views/wine-product-card.php'; 
                        ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <!-- Ordini -->
        <?php elseif ($action === 'orders'): ?>
            <div class="section-header">
                <h2 class="section-title">Gestione Ordini</h2>
            </div>

            <div class="orders-list">
                <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart empty-icon"></i>
                        <h3 class="empty-title">Nessun ordine disponibile</h3>
                        <p class="empty-text">Gli ordini appariranno qui quando i clienti effettueranno acquisti</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-info">
                                    <div class="order-number">Ordine #<?php echo htmlspecialchars($order['order_number'] ?? $order['id']); ?></div>
                                    <div class="order-details">
                                        <span><strong>Cliente:</strong> <?php echo htmlspecialchars($order['user_email'] ?? 'N/A'); ?></span>
                                        <span><strong>Totale:</strong> €<?php echo number_format($order['final_amount'], 2); ?></span>
                                        <span><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                                    </div>
                                </div>
                                <select class="order-status-select" onchange="updateOrderStatus(<?php echo $order['id']; ?>, this.value)">
                                    <option value="pending" <?php echo ($order['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>In Attesa</option>
                                    <option value="confirmed" <?php echo ($order['status'] ?? '') === 'confirmed' ? 'selected' : ''; ?>>Confermato</option>
                                    <option value="processing" <?php echo ($order['status'] ?? '') === 'processing' ? 'selected' : ''; ?>>In Elaborazione</option>
                                    <option value="shipped" <?php echo ($order['status'] ?? '') === 'shipped' ? 'selected' : ''; ?>>Spedito</option>
                                    <option value="delivered" <?php echo ($order['status'] ?? '') === 'delivered' ? 'selected' : ''; ?>>Consegnato</option>
                                    <option value="cancelled" <?php echo ($order['status'] ?? '') === 'cancelled' ? 'selected' : ''; ?>>Annullato</option>
                                </select>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <!-- Statistiche -->
        <?php elseif ($action === 'stats'): ?>
            <div class="section-header">
                <h2 class="section-title">Statistiche Dettagliate</h2>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total_products']; ?></div>
                    <div class="stat-label">Prodotti Totali</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: var(--color-accent);"><?php echo $stats['featured_products']; ?></div>
                    <div class="stat-label">In Evidenza</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #10b981;"><?php echo $stats['visible_products']; ?></div>
                    <div class="stat-label">Visibili</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #f59e0b;"><?php echo $stats['low_stock']; ?></div>
                    <div class="stat-label">Stock Basso</div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal Aggiungi/Modifica Prodotto -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Aggiungi Prodotto</h3>
            <button class="modal-close" onclick="closeModal('productModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form id="productForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add_product">
                <input type="hidden" name="product_id" id="productId">
                <input type="hidden" name="current_main_image" id="currentMainImage">
                
                    <div class="form-group">
                        <label class="form-label" for="name">Nome Prodotto *</label>
                        <input type="text" name="name" id="name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="short_description">Descrizione Breve</label>
                    <input type="text" name="short_description" id="short_description" class="form-input">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="description">Descrizione Completa</label>
                    <textarea name="description" id="description" class="form-textarea" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="member_price">Prezzo Membri *</label>
                    <input type="number" name="member_price" id="member_price" class="form-input" step="0.01" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="wine_type">Tipo Vino</label>
                        <select name="wine_type" id="wine_type" class="form-select">
                            <option value="rosso">Rosso</option>
                            <option value="spumante">Spumante</option>
                            <option value="rosato">Rosato</option>
                            <option value="bianco">Bianco</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="vintage_year">Annata</label>
                        <input type="number" name="vintage_year" id="vintage_year" class="form-input" min="1900" max="2030" value="<?php echo date('Y'); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="tipologia">Tipologia</label>
                        <input type="text" name="tipologia" id="tipologia" class="form-input" placeholder="Es: Barolo, Chianti, etc.">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="vigna">Vigna</label>
                        <input type="text" name="vigna" id="vigna" class="form-input" placeholder="Es: Castelletto, etc.">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="format">Formato</label>
                        <select name="format" id="format" class="form-select">
                            <option value="0.75L" selected>0.75L</option>
                            <option value="1.5L">1.5L</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="stock_quantity">Quantità Stock</label>
                        <input type="number" name="stock_quantity" id="stock_quantity" class="form-input" min="0" value="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Opzioni</label>
                    <div class="form-checkbox">
                        <input type="checkbox" name="is_visible" id="is_visible" checked>
                        <label for="is_visible">Visibile nello Shop</label>
                    </div>
                    <div class="form-checkbox">
                        <input type="checkbox" name="limited_availability" id="limited_availability">
                        <label for="limited_availability">Disponibilità Limitata</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="main_image">Immagine Principale</label>
                    <input type="file" name="main_image" id="main_image" class="form-input" accept="image/*" onchange="previewImage(this, 'mainPreview')">
                    <div class="image-preview" id="mainPreview"></div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('productModal')">Annulla</button>
                    <button type="submit" class="btn btn-primary">Salva</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Overlay Immagine Ingrandita -->
<div id="imageZoomOverlay" class="product-image-zoom-overlay">
    <div class="product-image-zoom-content">
        <button class="product-image-zoom-close" onclick="closeImageZoom()">
            <i class="fas fa-times"></i>
        </button>
        <img id="zoomedImage" src="" alt="Immagine ingrandita">
    </div>
</div>

<!-- Modal Conferma Eliminazione -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Conferma Eliminazione</h3>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p>Sei sicuro di voler eliminare questo prodotto?</p>
            <p style="color: #ef4444; font-weight: 600; margin-top: var(--spacing-sm);">Questa azione non può essere annullata.</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="action" value="delete_product">
                <input type="hidden" name="product_id" id="deleteProductId">
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Annulla</button>
                    <button type="submit" class="btn btn-danger">Elimina</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Funzioni JavaScript
function showAddProductModal() {
    document.getElementById('modalTitle').textContent = 'Aggiungi Prodotto';
    document.getElementById('formAction').value = 'add_product';
    document.getElementById('productId').value = '';
    document.getElementById('currentMainImage').value = '';
    document.getElementById('productForm').reset();
    document.getElementById('format').value = '0.75L'; // Reset formato al default
    document.getElementById('mainPreview').innerHTML = '';
    document.getElementById('productModal').classList.add('show');
}

function editProduct(productId) {
    // Carica dati prodotto via AJAX
    fetch(`api/get-product.php?id=${productId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const wine = data.product;
    document.getElementById('modalTitle').textContent = 'Modifica Prodotto';
    document.getElementById('formAction').value = 'update_product';
                document.getElementById('productId').value = wine.id;
                document.getElementById('name').value = wine.name || '';
                document.getElementById('short_description').value = wine.short_description || '';
                document.getElementById('description').value = wine.description || '';
                document.getElementById('member_price').value = wine.member_price || '';
                document.getElementById('wine_type').value = wine.wine_type || 'rosso';
                document.getElementById('tipologia').value = wine.tipologia || '';
                document.getElementById('vigna').value = wine.vigna || '';
                document.getElementById('vintage_year').value = wine.vintage_year || '';
                // Imposta il formato nel select, con fallback a 0.75L se non valido
                const formatValue = wine.format || '0.75L';
                const formatSelect = document.getElementById('format');
                if (formatSelect) {
                    formatSelect.value = (formatValue === '0.75L' || formatValue === '1.5L') ? formatValue : '0.75L';
                }
                document.getElementById('stock_quantity').value = wine.stock_quantity || 0;
                document.getElementById('is_visible').checked = wine.is_visible == 1;
                document.getElementById('limited_availability').checked = wine.limited_availability == 1;
                document.getElementById('currentMainImage').value = wine.main_image || '';
                
                if (wine.main_image) {
                    document.getElementById('mainPreview').innerHTML = `<img src="${wine.main_image}" alt="Preview">`;
                }
                
                document.getElementById('productModal').classList.add('show');
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore nel caricamento del prodotto');
        });
}

function deleteProduct(productId) {
    document.getElementById('deleteProductId').value = productId;
    document.getElementById('deleteModal').classList.add('show');
}

// Gestisce il submit del form di eliminazione
document.addEventListener('DOMContentLoaded', function() {
    const deleteForm = document.getElementById('deleteForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Errore nell\'eliminazione del prodotto');
                }
            })
            .catch(error => {
                console.error('Errore:', error);
                alert('Errore nell\'eliminazione del prodotto');
            });
        });
    }
});

function updateOrderStatus(orderId, status) {
    if (confirm('Sei sicuro di voler aggiornare lo stato dell\'ordine?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_order_status">
            <input type="hidden" name="order_id" value="${orderId}">
            <input type="hidden" name="status" value="${status}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
        };
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.innerHTML = '';
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

// Chiudi modal cliccando fuori
window.onclick = function(event) {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        if (event.target == modal) {
            modal.classList.remove('show');
        }
    });
}

// Ricerca AJAX prodotti
let searchTimeout;
const productSearchInput = document.getElementById('productSearch');
const searchClearBtn = document.getElementById('searchClear');
const productsGrid = document.getElementById('productsGrid');

if (productSearchInput) {
    // Ricerca in tempo reale con debounce
    productSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        
        // Mostra/nascondi pulsante clear
        if (searchTerm.length > 0) {
            searchClearBtn.style.display = 'flex';
        } else {
            searchClearBtn.style.display = 'none';
        }
        
        // Debounce: aspetta 300ms prima di cercare
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            searchProducts(searchTerm);
        }, 300);
    });
    
    // Pulsante clear ricerca
    if (searchClearBtn) {
        searchClearBtn.addEventListener('click', function() {
            productSearchInput.value = '';
            this.style.display = 'none';
            searchProducts('');
        });
    }
}

function searchProducts(searchTerm) {
    // Mostra loading
    if (productsGrid) {
        productsGrid.style.opacity = '0.5';
        productsGrid.style.pointerEvents = 'none';
    }
    
    // Chiamata API
    const url = `api/search-wine-club-shop-products.php?search=${encodeURIComponent(searchTerm)}`;
    
    fetch(url)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('Risposta ricerca:', data); // Debug
            if (data.success) {
                updateProductsGrid(data.products || []);
            } else {
                console.error('Errore nella ricerca:', data.error);
                showSearchError();
            }
        })
        .catch(error => {
            console.error('Errore nella richiesta:', error);
            showSearchError();
        })
        .finally(() => {
            // Rimuovi loading
            if (productsGrid) {
                productsGrid.style.opacity = '1';
                productsGrid.style.pointerEvents = 'auto';
            }
        });
}

function updateProductsGrid(products) {
    if (!productsGrid) return;
    
    if (products.length === 0) {
        productsGrid.innerHTML = `
            <div class="empty-state" style="grid-column: 1 / -1;">
                <i class="fas fa-wine-bottle empty-icon"></i>
                <h3 class="empty-title">Nessun prodotto trovato</h3>
                <p class="empty-text">Prova con un altro termine di ricerca</p>
            </div>
        `;
        return;
    }
    
    // Genera HTML per ogni prodotto
    let html = '';
    products.forEach(wine => {
        const isLowStock = (wine.stock_quantity || 0) <= 5;
        const isOutOfStock = (wine.stock_quantity || 0) == 0;
        
        // Costruisce il percorso completo dell'immagine
        let imagePath = wine.main_image || '';
        if (imagePath) {
            if (imagePath.indexOf('http') !== 0 && imagePath.indexOf('/') !== 0) {
                imagePath = '<?php echo BASE_URL; ?>/' + imagePath.replace(/^\//, '');
            } else if (imagePath.indexOf('/') === 0) {
                imagePath = '<?php echo BASE_URL; ?>' + imagePath;
            }
        }
        
        html += `
            <div class="product-card">
                <div class="product-image-container" data-image="${escapeHtml(imagePath)}">
                    ${imagePath ? 
                        `<img src="${escapeHtml(imagePath)}" alt="${escapeHtml(wine.name || '')}" class="product-image" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\\'product-image-placeholder\\'><i class=\\'fas fa-wine-bottle\\'></i></div>';">
                        <div class="product-image-zoom-icon">
                            <i class="fas fa-search-plus"></i>
                        </div>` :
                        `<div class="product-image-placeholder"><i class="fas fa-wine-bottle"></i></div>`
                    }
                    <div class="product-badges">
                        ${wine.is_featured ? '<span class="product-badge featured">⭐ In Evidenza</span>' : ''}
                        ${isOutOfStock ? '<span class="product-badge out-of-stock">Esaurito</span>' : 
                          isLowStock ? '<span class="product-badge low-stock">Stock Basso</span>' : ''}
                    </div>
                </div>
                <div class="product-content">
                    <div class="product-header">
                        <h3 class="product-title">${escapeHtml(wine.name || '')}</h3>
                    </div>
                    <div class="product-meta">
                        <span class="product-type">${escapeHtml(capitalize(wine.wine_type || ''))}</span>
                        ${wine.vintage_year ? `<span class="product-vintage">${wine.vintage_year}</span>` : ''}
                        ${wine.format ? `<span class="product-vintage">${escapeHtml(wine.format)}</span>` : ''}
                    </div>
                    ${wine.short_description ? `<p class="product-description">${escapeHtml(wine.short_description)}</p>` : ''}
                    <div class="product-price-section">
                        <div class="product-price">
                            <span class="price-current">€${parseFloat(wine.member_price || 0).toFixed(2)}</span>
                            ${wine.original_price && parseFloat(wine.original_price) > parseFloat(wine.member_price) ? 
                                `<span class="price-original">€${parseFloat(wine.original_price).toFixed(2)}</span>` : ''}
                        </div>
                        <div class="price-label">prezzo membri</div>
                        <div class="product-stock">Stock: ${wine.stock_quantity || 0} bottiglie</div>
                    </div>
                    <div class="product-actions">
                        <button class="btn btn-edit" onclick="editProduct(${wine.id})">
                            <i class="fas fa-edit"></i>
                            <span>Modifica</span>
                        </button>
                        <button class="btn btn-danger" onclick="deleteProduct(${wine.id})">
                            <i class="fas fa-trash"></i>
                            <span>Elimina</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    
    productsGrid.innerHTML = html;
    
    // Aggiungi event listeners per lo zoom alle nuove card
    setupImageZoom();
}

function setupImageZoom() {
    const imageContainers = document.querySelectorAll('.product-image-container:not([data-zoom-initialized])');
    const zoomOverlay = document.getElementById('imageZoomOverlay');
    const zoomedImage = document.getElementById('zoomedImage');
    
    imageContainers.forEach(container => {
        // Marca come inizializzato per evitare duplicati
        container.setAttribute('data-zoom-initialized', 'true');
        
        const imagePath = container.getAttribute('data-image') || container.querySelector('.product-image')?.src;
        
        if (imagePath && zoomOverlay && zoomedImage) {
            // Mostra immagine ingrandita al click
            container.addEventListener('click', function(e) {
                // Evita di aprire se si clicca sui badge o altri elementi
                if (e.target.closest('.product-badges') || e.target.closest('.product-image-zoom-icon')) {
                    return;
                }
                
                zoomedImage.src = imagePath;
                zoomOverlay.classList.add('show');
            });
        }
    });
}

function showSearchError() {
    if (!productsGrid) return;
    
    productsGrid.innerHTML = `
        <div class="empty-state" style="grid-column: 1 / -1;">
            <i class="fas fa-exclamation-triangle empty-icon"></i>
            <h3 class="empty-title">Errore nella ricerca</h3>
            <p class="empty-text">Si è verificato un errore. Riprova più tardi.</p>
        </div>
    `;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function capitalize(str) {
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
}

// Gestione zoom immagine al click
document.addEventListener('DOMContentLoaded', function() {
    const imageContainers = document.querySelectorAll('.product-image-container');
    const zoomOverlay = document.getElementById('imageZoomOverlay');
    const zoomedImage = document.getElementById('zoomedImage');
    
    imageContainers.forEach(container => {
        const imagePath = container.getAttribute('data-image') || container.querySelector('.product-image')?.src;
        
        if (imagePath) {
            // Mostra immagine ingrandita al click
            container.addEventListener('click', function(e) {
                // Evita di aprire se si clicca sui badge o altri elementi
                if (e.target.closest('.product-badges') || e.target.closest('.product-image-zoom-icon')) {
                    return;
                }
                
                if (zoomOverlay && zoomedImage && imagePath) {
                    zoomedImage.src = imagePath;
                    zoomOverlay.classList.add('show');
                }
            });
        }
    });
    
    // Nasconde l'overlay quando si clicca fuori
    if (zoomOverlay) {
        zoomOverlay.addEventListener('click', function(e) {
            if (e.target === zoomOverlay || e.target.closest('.product-image-zoom-close')) {
                closeImageZoom();
            }
        });
    }
});

function closeImageZoom() {
    const zoomOverlay = document.getElementById('imageZoomOverlay');
    if (zoomOverlay) {
        zoomOverlay.classList.remove('show');
    }
}

// Chiudi con ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageZoom();
    }
});
</script>

<?php include 'views/layouts/footer.php'; ?>
