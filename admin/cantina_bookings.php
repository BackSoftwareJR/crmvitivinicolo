<?php
/**
 * Gestione Prenotazioni Cantina - Approva, rifiuta o sposta prenotazioni
 * + Gestione Richieste di Modifica e Sistema Email Automatiche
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

// Tab attivo
$active_tab = $_GET['tab'] ?? 'bookings';

// Filtri per prenotazioni
$status_filter = $_GET['status'] ?? 'all';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Filtri per richieste di modifica
$request_status_filter = $_GET['request_status'] ?? 'all';
$request_type_filter = $_GET['request_type'] ?? 'all';

// Costruisci query prenotazioni con filtri
$where_conditions = ['1=1'];
$params = [];
$types = '';

if ($status_filter !== 'all') {
    $where_conditions[] = "eb.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(eb.booking_date) = ?";
    $params[] = $date_filter;
    $types .= 's';
}

if (!empty($search)) {
    $where_conditions[] = "(e.title LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$where_clause = implode(' AND ', $where_conditions);

// Query principale prenotazioni (senza ORDER BY, ordineremo in PHP)
$sql = "SELECT eb.*, e.title as event_title, e.experience_type, 
               CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
               u.email as customer_email, u.phone as customer_phone
        FROM experience_bookings eb
        LEFT JOIN events e ON eb.event_id = e.id
        LEFT JOIN users u ON eb.user_id = u.id
         WHERE $where_clause";

$bookings = [];
if (!empty($params)) {
    $stmt = db_prepared_query($sql, $types, $params);
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
} else {
    $bookings = db_fetch_all($sql);
}

// Categorizza e ordina le prenotazioni
$today = new DateTime();
$today->setTime(0, 0, 0);

$bookings_by_category = [
    'pending' => [],
    'confirmed' => [],
    'rejected' => [],
    'past' => []
];

foreach ($bookings as &$booking) {
    $booking_date = new DateTime($booking['booking_date']);
    $booking_date->setTime(0, 0, 0);
    
    if ($booking['status'] === 'pending') {
        $booking['status_category'] = 'pending';
        $bookings_by_category['pending'][] = $booking;
    } elseif ($booking['status'] === 'confirmed') {
        if ($booking_date < $today) {
            $booking['status_category'] = 'past';
            $bookings_by_category['past'][] = $booking;
        } else {
            $booking['status_category'] = 'confirmed';
            $bookings_by_category['confirmed'][] = $booking;
        }
    } elseif ($booking['status'] === 'rejected') {
        $booking['status_category'] = 'rejected';
        $bookings_by_category['rejected'][] = $booking;
    } elseif ($booking['status'] === 'cancelled') {
        $booking['status_category'] = 'past';
        $bookings_by_category['past'][] = $booking;
    } else {
        $booking['status_category'] = 'past';
        $bookings_by_category['past'][] = $booking;
    }
}
unset($booking);

// Ordina ogni categoria per data (crescente per pending/confirmed, decrescente per rejected/past)
usort($bookings_by_category['pending'], function($a, $b) {
    return strtotime($a['booking_date']) - strtotime($b['booking_date']);
});
usort($bookings_by_category['confirmed'], function($a, $b) {
    return strtotime($a['booking_date']) - strtotime($b['booking_date']);
});
usort($bookings_by_category['rejected'], function($a, $b) {
    return strtotime($b['booking_date']) - strtotime($a['booking_date']);
});
usort($bookings_by_category['past'], function($a, $b) {
    return strtotime($b['booking_date']) - strtotime($a['booking_date']);
});

// Query richieste di modifica
$request_where_conditions = ['1=1'];
$request_params = [];
$request_types = '';

if ($request_status_filter !== 'all') {
    $request_where_conditions[] = "bmr.status = ?";
    $request_params[] = $request_status_filter;
    $request_types .= 's';
}

if ($request_type_filter !== 'all') {
    $request_where_conditions[] = "bmr.request_type = ?";
    $request_params[] = $request_type_filter;
    $request_types .= 's';
}

$request_where_clause = implode(' AND ', $request_where_conditions);

$requests_sql = "SELECT bmr.*, e.title as experience_title, eb.booking_date, eb.booking_time, 
                        eb.guests_count, eb.booking_number,
                        CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
                        u.email as customer_email
                 FROM booking_modification_requests bmr
                 JOIN experience_bookings eb ON bmr.booking_id = eb.id
                 JOIN events e ON eb.event_id = e.id
                 JOIN users u ON eb.user_id = u.id
                 WHERE $request_where_clause";

$modification_requests = [];
if (!empty($request_params)) {
    $stmt = db_prepared_query($requests_sql, $request_types, $request_params);
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $modification_requests[] = $row;
    }
} else {
    $modification_requests = db_fetch_all($requests_sql);
}

// Categorizza le richieste di modifica per status
$requests_by_category = [
    'pending' => [],
    'approved' => [],
    'rejected' => [],
    'completed' => []
];

foreach ($modification_requests as $request) {
    $status = $request['status'] ?? 'pending';
    if (isset($requests_by_category[$status])) {
        $requests_by_category[$status][] = $request;
    }
}

// Ordina ogni categoria per data (decrescente per tutte)
foreach ($requests_by_category as &$category) {
    usort($category, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
}
unset($category);

// Statistiche prenotazioni
$stats = [
    'total' => count($bookings),
    'pending' => 0,
    'confirmed' => 0,
    'cancelled' => 0,
    'rejected' => 0
];

foreach ($bookings as $booking) {
    $stats[$booking['status']] = ($stats[$booking['status']] ?? 0) + 1;
}

// Statistiche richieste di modifica
$request_stats = [
    'total' => count($modification_requests),
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'completed' => 0
];

foreach ($modification_requests as $request) {
    $request_stats[$request['status']] = ($request_stats[$request['status']] ?? 0) + 1;
}

// Conteggi per badge menu navigazione
// Prenotazioni pending da approvare (già calcolato in $stats['pending'])
$pending_bookings_count = $stats['pending'] ?? 0;

// Richieste di modifica pending (già calcolato in $request_stats['pending'])
$pending_modifications_count = $request_stats['pending'] ?? 0;

// Gift card pending payment
$pending_gift_cards_count = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE payment_status = 'pending'")['count'] ?? 0;

// Ottiene le richieste di modifica approvate per mostrare badge di spostamento nelle prenotazioni
$approved_modifications = [];
$approved_sql = "SELECT bmr.*, e.title as experience_title, eb.booking_date, eb.booking_time, eb.booking_number 
                 FROM booking_modification_requests bmr
                 JOIN experience_bookings eb ON bmr.booking_id = eb.id
                 JOIN events e ON eb.event_id = e.id
                 WHERE bmr.status = 'approved'
                 ORDER BY bmr.updated_at DESC";
$approved_result = db_query($approved_sql);
if ($approved_result && $approved_result->num_rows > 0) {
    while ($request = $approved_result->fetch_assoc()) {
        $approved_modifications[$request['booking_id']] = $request;
    }
}

// Funzione per ottenere i dati aggiornati di una prenotazione
function get_updated_booking_data($booking_id, $approved_modifications) {
    if (isset($approved_modifications[$booking_id]) && $approved_modifications[$booking_id]['status'] === 'approved') {
        $request = $approved_modifications[$booking_id];
        if ($request['requested_booking_date'] || $request['requested_booking_time'] || $request['requested_guests_count']) {
            return [
                // Nuovi dati confermati/chiesti
                'booking_date' => $request['requested_booking_date'] ?: $request['current_booking_date'],
                'booking_time' => $request['requested_booking_time'] ?: $request['current_booking_time'],
                'guests_count' => $request['requested_guests_count'] ?: $request['current_guests_count'],
                // Dati originali prima della modifica
                'original_booking_date' => $request['current_booking_date'] ?? null,
                'original_booking_time' => $request['current_booking_time'] ?? null,
                'original_guests_count' => $request['current_guests_count'] ?? null,
                'has_modification' => true,
                'modification_status' => 'approved',
                'request_type' => $request['request_type']
            ];
        }
    }
    
    return [
        'has_modification' => false,
        'modification_status' => null
    ];
}
?>

<?php
$page_title = 'Gestione Prenotazioni e Richieste';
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

/* Booking Sections */
.bookings-section {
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

/* Booking Cards Grid - 4 colonne */
.bookings-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-xl);
}

@media (max-width: 1200px) {
    .bookings-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 900px) {
    .bookings-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .bookings-grid {
        grid-template-columns: 1fr;
    }
}

.booking-card {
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

.booking-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

/* Status-based card colors */
.booking-card.status-pending {
    border-left-color: #fbbf24;
    background: linear-gradient(to right, rgba(251, 191, 36, 0.08), var(--color-surface));
}

.booking-card.status-confirmed {
    border-left-color: #10b981;
    background: linear-gradient(to right, rgba(16, 185, 129, 0.08), var(--color-surface));
}

.booking-card.status-rejected {
    border-left-color: #ef4444;
    background: linear-gradient(to right, rgba(239, 68, 68, 0.08), var(--color-surface));
}

.booking-card.status-past {
    border-left-color: #9ca3af;
    background: linear-gradient(to right, rgba(156, 163, 175, 0.05), var(--color-surface));
    opacity: 0.85;
}

/* Request card status colors */
.booking-card.status-request-pending {
    border-left-color: #fbbf24;
    background: linear-gradient(to right, rgba(251, 191, 36, 0.08), var(--color-surface));
}

.booking-card.status-request-approved {
    border-left-color: #10b981;
    background: linear-gradient(to right, rgba(16, 185, 129, 0.08), var(--color-surface));
}

.booking-card.status-request-rejected {
    border-left-color: #ef4444;
    background: linear-gradient(to right, rgba(239, 68, 68, 0.08), var(--color-surface));
}

.booking-card.status-request-completed {
    border-left-color: #3b82f6;
    background: linear-gradient(to right, rgba(59, 130, 246, 0.08), var(--color-surface));
}

.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--spacing-sm);
    gap: var(--spacing-xs);
}

.booking-title {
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

.booking-customer {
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

.status-pending {
    background: rgba(249, 115, 22, 0.1);
    color: #f97316;
}

.status-confirmed {
    background: rgba(16, 185, 129, 0.1);
    color: #10b981;
}

.status-cancelled {
    background: rgba(239, 68, 68, 0.1);
    color: #ef4444;
}

.status-rejected {
    background: rgba(107, 114, 128, 0.1);
    color: #6b7280;
}

.booking-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    margin-bottom: var(--spacing-sm);
    font-size: 0.75rem;
}

.booking-detail {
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

.booking-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.375rem;
    margin-top: auto;
    padding-top: var(--spacing-sm);
    border-top: 1px solid var(--color-border);
}

.btn-action {
    padding: 0.375rem 0.625rem;
    border: none;
    border-radius: var(--radius-sm);
    font-size: 0.6875rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    text-decoration: none;
    flex: 1;
    justify-content: center;
    min-width: 0;
}

.btn-approve {
    background: #10b981;
    color: white;
}

.btn-approve:hover {
    background: #059669;
}

.btn-reject {
    background: #ef4444;
    color: white;
}

.btn-reject:hover {
    background: #dc2626;
}

.btn-move {
    background: #3b82f6;
    color: white;
}

.btn-move:hover {
    background: #2563eb;
}

.btn-cancel {
    background: #ef4444;
    color: white;
}

.btn-cancel:hover {
    background: #dc2626;
}

.btn-email {
    background: var(--color-accent);
    color: white;
}

.btn-email:hover {
    background: var(--color-accent-hover);
}

.btn-details {
    background: #6b7280;
    color: white;
}

.btn-details:hover {
    background: #4b5563;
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

/* Modals */
.modal {
    position: fixed;
    inset: 0;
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
    padding: var(--spacing-lg);
    max-width: 500px;
    width: 100%;
    box-shadow: var(--shadow-lg);
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content.large {
    max-width: 800px;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-md);
}

.detail-item {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.detail-item-label {
    font-size: 0.75rem;
    color: var(--color-text-secondary);
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-item-value {
    font-size: 0.9375rem;
    color: var(--color-text);
    font-weight: 500;
}

.detail-section {
    margin-bottom: var(--spacing-lg);
    padding-bottom: var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
}

.detail-section:last-child {
    border-bottom: none;
}

.detail-section-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-md);
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
}

.modal-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: var(--spacing-md);
    color: var(--color-text);
}

.modal-actions {
    display: flex;
    gap: var(--spacing-sm);
    margin-top: var(--spacing-md);
}

.btn-modal {
    flex: 1;
    padding: var(--spacing-sm) var(--spacing-md);
    border: none;
    border-radius: var(--radius-md);
    font-size: 0.9375rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--transition);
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
    
    .booking-details {
        grid-template-columns: 1fr;
    }
    
    .booking-actions {
        flex-direction: column;
    }
    
    .btn-action {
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
        
        .details-grid {
            grid-template-columns: 1fr;
        }
        
        .modal-content.large {
            max-width: 100%;
            margin: var(--spacing-sm);
        }
    }
</style>

<div class="cantina-container">
    <!-- Header -->
    <div class="page-header">
        <h1 class="page-title">Prenotazioni</h1>
        <p class="page-subtitle">Gestisci prenotazioni e richieste di modifica</p>
    </div>
        
        <!-- Tab Navigation -->
    <div class="tab-navigation">
        <a href="?tab=bookings" class="tab-link <?php echo $active_tab === 'bookings' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Prenotazioni</span>
            <?php if ($pending_bookings_count > 0): ?>
                <span class="tab-badge" style="background: #f97316; color: white;"><?php echo $pending_bookings_count; ?></span>
            <?php endif; ?>
                </a>
        <a href="?tab=requests" class="tab-link <?php echo $active_tab === 'requests' ? 'active' : ''; ?>">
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

    <?php if ($active_tab === 'bookings'): ?>
        <!-- TAB PRENOTAZIONI -->
        <div>
            <!-- Statistiche Prenotazioni -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Totali</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #f97316;"><?php echo $stats['pending'] ?? 0; ?></div>
                    <div class="stat-label">In attesa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #10b981;"><?php echo $stats['confirmed'] ?? 0; ?></div>
                    <div class="stat-label">Confermate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #ef4444;"><?php echo $stats['cancelled'] ?? 0; ?></div>
                    <div class="stat-label">Cancellate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #6b7280;"><?php echo $stats['rejected'] ?? 0; ?></div>
                    <div class="stat-label">Rifiutate</div>
                </div>
            </div>

            <!-- Filtri Prenotazioni -->
            <div class="filters-card">
                <form method="GET" class="filters-form">
                    <input type="hidden" name="tab" value="bookings">
                    <div class="filter-group">
                        <label class="filter-label">Stato</label>
                        <select name="status" class="filter-select">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                            <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confermate</option>
                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancellate</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rifiutate</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Data</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>" class="filter-input">
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Cerca</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Esperienza, cliente..." class="filter-input">
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-search"></i>
                            <span>Filtra</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Lista prenotazioni per categoria -->
                <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times empty-icon"></i>
                    <h3 class="empty-title">Nessuna prenotazione trovata</h3>
                    <p class="empty-text">Prova a modificare i filtri di ricerca</p>
                    </div>
                <?php else: ?>
                <!-- Sezione Pending (In Attesa) -->
                <?php if (!empty($bookings_by_category['pending'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #fbbf24;">
                            <i class="fas fa-clock"></i> In Attesa (<?php echo count($bookings_by_category['pending']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($bookings_by_category['pending'] as $booking): ?>
                                <?php 
                                $updated_data = get_updated_booking_data($booking['id'], $approved_modifications);
                                $status_class = 'status-' . $booking['status'];
                                ?>
                                <div class="booking-card status-pending">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($booking['event_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($booking['customer_name'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <span class="status-badge <?php echo $status_class; ?>">In attesa</span>
                                        </div>
                                        
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($booking['booking_date'] ?? '') . ' ' . ($booking['booking_time'] ?? '00:00'))); ?>
                                            </span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $booking['guests_count']; ?></span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Totale</span>
                                            <span class="detail-value">€<?php echo number_format($booking['final_amount'] ?? $booking['total_amount'], 2); ?></span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Email</span>
                                            <span class="detail-value" style="font-size: 0.65rem; word-break: break-all;"><?php echo htmlspecialchars($booking['customer_email'] ?? ''); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="booking-actions">
                                        <button onclick="showBookingDetails(<?php echo $booking['id']; ?>)" class="btn-action btn-details">
                                            <i class="fas fa-info-circle"></i>
                                            <span>Dettagli</span>
                                        </button>
                                        <button onclick="approveBooking(<?php echo $booking['id']; ?>)" class="btn-action btn-approve">
                                            <i class="fas fa-check"></i>
                                            <span>Approva</span>
                                        </button>
                                        <button onclick="rejectBooking(<?php echo $booking['id']; ?>)" class="btn-action btn-reject">
                                            <i class="fas fa-times"></i>
                                            <span>Rifiuta</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Sezione Confirmed (Approvate) -->
                <?php if (!empty($bookings_by_category['confirmed'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #10b981;">
                            <i class="fas fa-check-circle"></i> Approvate (<?php echo count($bookings_by_category['confirmed']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($bookings_by_category['confirmed'] as $booking): ?>
                                    <?php 
                                    $updated_data = get_updated_booking_data($booking['id'], $approved_modifications);
                                $status_class = 'status-' . $booking['status'];
                                    ?>
                                <div class="booking-card status-confirmed">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($booking['event_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($booking['customer_name'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <span class="status-badge <?php echo $status_class; ?>">Confermata</span>
                                    </div>
                                    
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data</span>
                                            <span class="detail-value">
                                                <?php if ($updated_data['has_modification']): ?>
                                                    <span style="text-decoration: line-through; color: var(--color-text-secondary); font-size: 0.65rem;">
                                                        <?php echo date('d/m/Y H:i', strtotime((($updated_data['original_booking_date'] ?? $booking['booking_date'] ?? '')).' '.(($updated_data['original_booking_time'] ?? $booking['booking_time'] ?? '00:00')))); ?>
                                                    </span>
                                                    <br>
                                                    <span style="color: #10b981; font-weight: 600;">
                                                        <?php echo date('d/m/Y H:i', strtotime(($updated_data['booking_date'] ?? '') . ' ' . ($updated_data['booking_time'] ?? '00:00'))); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <?php echo date('d/m/Y H:i', strtotime(($booking['booking_date'] ?? '') . ' ' . ($booking['booking_time'] ?? '00:00'))); ?>
                                                <?php endif; ?>
                                            </span>
                                            </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $booking['guests_count']; ?></span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Totale</span>
                                            <span class="detail-value">€<?php echo number_format($booking['final_amount'] ?? $booking['total_amount'], 2); ?></span>
                                            </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Email</span>
                                            <span class="detail-value" style="font-size: 0.65rem; word-break: break-all;"><?php echo htmlspecialchars($booking['customer_email'] ?? ''); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="booking-actions">
                                        <button onclick="showBookingDetails(<?php echo $booking['id']; ?>)" class="btn-action btn-details">
                                            <i class="fas fa-info-circle"></i>
                                            <span>Dettagli</span>
                                        </button>
                                        <button onclick="moveBooking(<?php echo $booking['id']; ?>)" class="btn-action btn-move">
                                            <i class="fas fa-arrows-alt"></i>
                                            <span>Sposta</span>
                                        </button>
                                        <button onclick="sendConfirmationEmail(<?php echo $booking['id']; ?>)" class="btn-action btn-email">
                                            <i class="fas fa-envelope"></i>
                                            <span>Email</span>
                                        </button>
                                                    </div>
                                                    </div>
                            <?php endforeach; ?>
                                                    </div>
                    </div>
                                                <?php endif; ?>
                
                <!-- Sezione Rejected (Rifiutate) -->
                <?php if (!empty($bookings_by_category['rejected'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #ef4444;">
                            <i class="fas fa-times-circle"></i> Rifiutate (<?php echo count($bookings_by_category['rejected']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($bookings_by_category['rejected'] as $booking): ?>
                                <?php 
                                $updated_data = get_updated_booking_data($booking['id'], $approved_modifications);
                                $status_class = 'status-' . $booking['status'];
                                ?>
                                <div class="booking-card status-rejected">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($booking['event_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($booking['customer_name'] ?? ''); ?>
                                            </p>
                                            </div>
                                        <span class="status-badge <?php echo $status_class; ?>">Rifiutata</span>
                                        </div>
                                    
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($booking['booking_date'] ?? '') . ' ' . ($booking['booking_time'] ?? '00:00'))); ?>
                                            </span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $booking['guests_count']; ?></span>
                                    </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Totale</span>
                                            <span class="detail-value">€<?php echo number_format($booking['final_amount'] ?? $booking['total_amount'], 2); ?></span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Email</span>
                                            <span class="detail-value" style="font-size: 0.65rem; word-break: break-all;"><?php echo htmlspecialchars($booking['customer_email'] ?? ''); ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Sezione Past (Passate) -->
                <?php if (!empty($bookings_by_category['past'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #9ca3af;">
                            <i class="fas fa-history"></i> Passate (<?php echo count($bookings_by_category['past']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($bookings_by_category['past'] as $booking): ?>
                                                <?php 
                                $updated_data = get_updated_booking_data($booking['id'], $approved_modifications);
                                $status_class = 'status-' . $booking['status'];
                                ?>
                                <div class="booking-card status-past">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($booking['event_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($booking['customer_name'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php 
                                            switch($booking['status']) {
                                                case 'cancelled': echo 'Cancellata'; break;
                                                case 'confirmed': echo 'Passata'; break;
                                                default: echo ucfirst($booking['status']);
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($booking['booking_date'] ?? '') . ' ' . ($booking['booking_time'] ?? '00:00'))); ?>
                                            </span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $booking['guests_count']; ?></span>
                                </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Totale</span>
                                            <span class="detail-value">€<?php echo number_format($booking['final_amount'] ?? $booking['total_amount'], 2); ?></span>
                                    </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Email</span>
                                            <span class="detail-value" style="font-size: 0.65rem; word-break: break-all;"><?php echo htmlspecialchars($booking['customer_email'] ?? ''); ?></span>
                                    </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
            </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    <?php elseif ($active_tab === 'requests'): ?>
        <!-- TAB RICHIESTE DI MODIFICA -->
        <div>
            <!-- Statistiche Richieste -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $request_stats['total']; ?></div>
                    <div class="stat-label">Totali</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #f97316;"><?php echo $request_stats['pending'] ?? 0; ?></div>
                    <div class="stat-label">In Elaborazione</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #10b981;"><?php echo $request_stats['approved'] ?? 0; ?></div>
                    <div class="stat-label">Approvate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #ef4444;"><?php echo $request_stats['rejected'] ?? 0; ?></div>
                    <div class="stat-label">Rifiutate</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" style="color: #3b82f6;"><?php echo $request_stats['completed'] ?? 0; ?></div>
                    <div class="stat-label">Completate</div>
                </div>
            </div>

            <!-- Filtri Richieste -->
            <div class="filters-card">
                <form method="GET" class="filters-form">
                    <input type="hidden" name="tab" value="requests">
                    <div class="filter-group">
                        <label class="filter-label">Stato</label>
                        <select name="request_status" class="filter-select">
                            <option value="all" <?php echo $request_status_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                            <option value="pending" <?php echo $request_status_filter === 'pending' ? 'selected' : ''; ?>>In Elaborazione</option>
                            <option value="approved" <?php echo $request_status_filter === 'approved' ? 'selected' : ''; ?>>Approvate</option>
                            <option value="rejected" <?php echo $request_status_filter === 'rejected' ? 'selected' : ''; ?>>Rifiutate</option>
                            <option value="completed" <?php echo $request_status_filter === 'completed' ? 'selected' : ''; ?>>Completate</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label class="filter-label">Tipo Richiesta</label>
                        <select name="request_type" class="filter-select">
                            <option value="all" <?php echo $request_type_filter === 'all' ? 'selected' : ''; ?>>Tutti</option>
                            <option value="cancel_booking" <?php echo $request_type_filter === 'cancel_booking' ? 'selected' : ''; ?>>Cancellazione</option>
                            <option value="modify_date" <?php echo $request_type_filter === 'modify_date' ? 'selected' : ''; ?>>Modifica Data</option>
                            <option value="modify_guests" <?php echo $request_type_filter === 'modify_guests' ? 'selected' : ''; ?>>Modifica Ospiti</option>
                            <option value="other" <?php echo $request_type_filter === 'other' ? 'selected' : ''; ?>>Altro</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="btn-filter">
                            <i class="fas fa-filter"></i>
                            <span>Filtra</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Lista Richieste di Modifica per categoria -->
                <?php if (empty($modification_requests)): ?>
                <div class="empty-state">
                    <i class="fas fa-edit empty-icon"></i>
                    <h3 class="empty-title">Nessuna richiesta di modifica trovata</h3>
                    <p class="empty-text">Prova a modificare i filtri di ricerca</p>
                    </div>
                <?php else: ?>
                <!-- Sezione Pending (In Elaborazione) -->
                <?php if (!empty($requests_by_category['pending'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #fbbf24;">
                            <i class="fas fa-clock"></i> In Elaborazione (<?php echo count($requests_by_category['pending']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($requests_by_category['pending'] as $request): ?>
                                <div class="booking-card status-request-pending">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($request['experience_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($request['customer_name'] ?? ''); ?>
                                            </p>
                                            <p class="booking-customer" style="font-size: 0.65rem;">
                                                #<?php echo htmlspecialchars($request['booking_number'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                                            <span class="status-badge <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'status-cancelled'; break;
                                                    case 'modify_date': echo 'status-pending'; break;
                                                    case 'modify_guests': echo 'status-pending'; break;
                                                    default: echo 'status-pending';
                                                    }
                                                    ?>">
                                                    <?php 
                                                switch($request['request_type'] ?? '') {
                                                        case 'cancel_booking': echo 'Cancellazione'; break;
                                                        case 'modify_date': echo 'Modifica Data'; break;
                                                        case 'modify_guests': echo 'Modifica Ospiti'; break;
                                                        default: echo 'Modifica';
                                                    }
                                                    ?>
                                                </span>
                                            <span class="status-badge status-pending">In Elaborazione</span>
                                        </div>
                                            </div>
                                            
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data Attuale</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($request['current_booking_date'] ?? '') . ' ' . ($request['current_booking_time'] ?? '00:00'))); ?>
                                            </span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $request['current_guests_count'] ?? 0; ?></span>
                                        </div>
                                        <?php if ($request['requested_booking_date'] ?? ''): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Data Richiesta</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo date('d/m/Y H:i', strtotime(($request['requested_booking_date'] ?? '') . ' ' . ($request['requested_booking_time'] ?? '00:00'))); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($request['requested_guests_count'] ?? 0): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Ospiti Richiesti</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo $request['requested_guests_count']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($request['user_message'] ?? ''): ?>
                                        <div style="margin-top: var(--spacing-sm); padding: 0.5rem; background: rgba(59, 130, 246, 0.1); border-radius: var(--radius-sm); border-left: 2px solid #3b82f6;">
                                            <span style="font-size: 0.625rem; font-weight: 500; color: #2563eb;">Messaggio:</span>
                                            <p style="font-size: 0.6875rem; color: #1e40af; margin-top: 0.125rem; line-height: 1.3;"><?php echo htmlspecialchars(mb_substr($request['user_message'], 0, 50)) . (mb_strlen($request['user_message']) > 50 ? '...' : ''); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="booking-actions">
                                        <button onclick="showRequestDetails(<?php echo $request['id']; ?>, <?php echo $request['booking_id']; ?>)" class="btn-action btn-details">
                                            <i class="fas fa-info-circle"></i>
                                            <span>Dettagli</span>
                                        </button>
                                        <button onclick="approveRequest(<?php echo $request['id']; ?>)" class="btn-action btn-approve">
                                            <i class="fas fa-check"></i>
                                            <span>Approva</span>
                                        </button>
                                        <button onclick="rejectRequest(<?php echo $request['id']; ?>)" class="btn-action btn-reject">
                                            <i class="fas fa-times"></i>
                                            <span>Rifiuta</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Sezione Approved (Approvate) -->
                <?php if (!empty($requests_by_category['approved'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #10b981;">
                            <i class="fas fa-check-circle"></i> Approvate (<?php echo count($requests_by_category['approved']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($requests_by_category['approved'] as $request): ?>
                                <div class="booking-card status-request-approved">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($request['experience_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($request['customer_name'] ?? ''); ?>
                                            </p>
                                            <p class="booking-customer" style="font-size: 0.65rem;">
                                                #<?php echo htmlspecialchars($request['booking_number'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                                            <span class="status-badge <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'status-cancelled'; break;
                                                    case 'modify_date': echo 'status-pending'; break;
                                                    case 'modify_guests': echo 'status-pending'; break;
                                                    default: echo 'status-pending';
                                                }
                                                ?>">
                                                <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'Cancellazione'; break;
                                                    case 'modify_date': echo 'Modifica Data'; break;
                                                    case 'modify_guests': echo 'Modifica Ospiti'; break;
                                                    default: echo 'Modifica';
                                                }
                                                ?>
                                            </span>
                                            <span class="status-badge status-confirmed">Approvata</span>
                                        </div>
                                    </div>
                                    
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data Attuale</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($request['current_booking_date'] ?? '') . ' ' . ($request['current_booking_time'] ?? '00:00'))); ?>
                                            </span>
                                            </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $request['current_guests_count'] ?? 0; ?></span>
                                        </div>
                                        <?php if ($request['requested_booking_date'] ?? ''): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Data Richiesta</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo date('d/m/Y H:i', strtotime(($request['requested_booking_date'] ?? '') . ' ' . ($request['requested_booking_time'] ?? '00:00'))); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($request['requested_guests_count'] ?? 0): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Ospiti Richiesti</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo $request['requested_guests_count']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        </div>
                                        
                                    <div class="booking-actions">
                                        <button onclick="showRequestDetails(<?php echo $request['id']; ?>, <?php echo $request['booking_id']; ?>)" class="btn-action btn-details">
                                            <i class="fas fa-info-circle"></i>
                                            <span>Dettagli</span>
                                        </button>
                                        <button onclick="markCompleted(<?php echo $request['id']; ?>)" class="btn-action btn-move">
                                            <i class="fas fa-check-double"></i>
                                            <span>Completa</span>
                                        </button>
                                        <button onclick="addAdminNotes(<?php echo $request['id']; ?>)" class="btn-action btn-move">
                                            <i class="fas fa-comment"></i>
                                            <span>Note</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        
                <!-- Sezione Rejected (Rifiutate) -->
                <?php if (!empty($requests_by_category['rejected'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #ef4444;">
                            <i class="fas fa-times-circle"></i> Rifiutate (<?php echo count($requests_by_category['rejected']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($requests_by_category['rejected'] as $request): ?>
                                <div class="booking-card status-request-rejected">
                                    <div class="booking-header">
                                            <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($request['experience_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($request['customer_name'] ?? ''); ?>
                                            </p>
                                            <p class="booking-customer" style="font-size: 0.65rem;">
                                                #<?php echo htmlspecialchars($request['booking_number'] ?? ''); ?>
                                            </p>
                                            </div>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                                            <span class="status-badge <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'status-cancelled'; break;
                                                    case 'modify_date': echo 'status-pending'; break;
                                                    case 'modify_guests': echo 'status-pending'; break;
                                                    default: echo 'status-pending';
                                                }
                                            ?>">
                                                <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'Cancellazione'; break;
                                                    case 'modify_date': echo 'Modifica Data'; break;
                                                    case 'modify_guests': echo 'Modifica Ospiti'; break;
                                                    default: echo 'Modifica';
                                                }
                                                ?>
                                            </span>
                                            <span class="status-badge status-rejected">Rifiutata</span>
                                    </div>
                                    </div>
                                    
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data Attuale</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($request['current_booking_date'] ?? '') . ' ' . ($request['current_booking_time'] ?? '00:00'))); ?>
                                            </span>
                                        </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $request['current_guests_count'] ?? 0; ?></span>
                                        </div>
                                        <?php if ($request['requested_booking_date'] ?? ''): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Data Richiesta</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo date('d/m/Y H:i', strtotime(($request['requested_booking_date'] ?? '') . ' ' . ($request['requested_booking_time'] ?? '00:00'))); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($request['requested_guests_count'] ?? 0): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Ospiti Richiesti</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo $request['requested_guests_count']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                                        </div>
                                    <?php endif; ?>
                                    
                <!-- Sezione Completed (Completate) -->
                <?php if (!empty($requests_by_category['completed'])): ?>
                    <div class="bookings-section">
                        <h2 class="section-title" style="color: #3b82f6;">
                            <i class="fas fa-check-double"></i> Completate (<?php echo count($requests_by_category['completed']); ?>)
                        </h2>
                        <div class="bookings-grid">
                            <?php foreach ($requests_by_category['completed'] as $request): ?>
                                <div class="booking-card status-request-completed">
                                    <div class="booking-header">
                                        <div>
                                            <h3 class="booking-title"><?php echo htmlspecialchars($request['experience_title'] ?? ''); ?></h3>
                                            <p class="booking-customer">
                                                <?php echo htmlspecialchars($request['customer_name'] ?? ''); ?>
                                            </p>
                                            <p class="booking-customer" style="font-size: 0.65rem;">
                                                #<?php echo htmlspecialchars($request['booking_number'] ?? ''); ?>
                                            </p>
                                        </div>
                                        <div style="display: flex; flex-direction: column; gap: 0.25rem; align-items: flex-end;">
                                            <span class="status-badge <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'status-cancelled'; break;
                                                    case 'modify_date': echo 'status-pending'; break;
                                                    case 'modify_guests': echo 'status-pending'; break;
                                                    default: echo 'status-pending';
                                                }
                                            ?>">
                                                <?php 
                                                switch($request['request_type'] ?? '') {
                                                    case 'cancel_booking': echo 'Cancellazione'; break;
                                                    case 'modify_date': echo 'Modifica Data'; break;
                                                    case 'modify_guests': echo 'Modifica Ospiti'; break;
                                                    default: echo 'Modifica';
                                                }
                                                ?>
                                            </span>
                                            <span class="status-badge" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">Completata</span>
                                    </div>
                                </div>
                                
                                    <div class="booking-details">
                                        <div class="booking-detail">
                                            <span class="detail-label">Data Attuale</span>
                                            <span class="detail-value">
                                                <?php echo date('d/m/Y H:i', strtotime(($request['current_booking_date'] ?? '') . ' ' . ($request['current_booking_time'] ?? '00:00'))); ?>
                                            </span>
                                    </div>
                                        <div class="booking-detail">
                                            <span class="detail-label">Ospiti</span>
                                            <span class="detail-value"><?php echo $request['current_guests_count'] ?? 0; ?></span>
                                        </div>
                                        <?php if ($request['requested_booking_date'] ?? ''): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Data Richiesta</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo date('d/m/Y H:i', strtotime(($request['requested_booking_date'] ?? '') . ' ' . ($request['requested_booking_time'] ?? '00:00'))); ?>
                                                </span>
                                    </div>
                                <?php endif; ?>
                                        <?php if ($request['requested_guests_count'] ?? 0): ?>
                                            <div class="booking-detail">
                                                <span class="detail-label">Ospiti Richiesti</span>
                                                <span class="detail-value" style="color: #10b981; font-weight: 600;">
                                                    <?php echo $request['requested_guests_count']; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
            </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal per spostare prenotazione -->
<div id="moveModal" class="modal">
    <div class="modal-content">
        <h3 class="modal-title">Sposta Prenotazione</h3>
        <form id="moveForm">
            <input type="hidden" id="moveBookingId">
            <div class="filter-group" style="margin-bottom: var(--spacing-md);">
                <label class="filter-label">Nuova data</label>
                <input type="datetime-local" id="newDate" required class="filter-input">
            </div>
            <div class="filter-group" style="margin-bottom: var(--spacing-md);">
                <label class="filter-label">Motivo</label>
                <textarea id="moveReason" rows="3" class="filter-input" style="resize: vertical; min-height: 80px;" placeholder="Motivo dello spostamento..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn-modal btn-modal-primary">Sposta</button>
                <button type="button" onclick="closeMoveModal()" class="btn-modal btn-modal-secondary">Annulla</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal per note amministrative -->
<div id="notesModal" class="modal">
    <div class="modal-content">
        <h3 class="modal-title">Aggiungi Note Amministrative</h3>
        <form id="notesForm">
            <input type="hidden" id="notesRequestId">
            <div class="filter-group" style="margin-bottom: var(--spacing-md);">
                <label class="filter-label">Note</label>
                <textarea id="adminNotes" rows="4" required class="filter-input" style="resize: vertical; min-height: 100px;" placeholder="Inserisci le tue note amministrative..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="submit" class="btn-modal btn-modal-primary">Salva Note</button>
                <button type="button" onclick="closeNotesModal()" class="btn-modal btn-modal-secondary">Annulla</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal per dettagli prenotazione -->
<div id="detailsModal" class="modal">
    <div class="modal-content large">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--spacing-md);">
            <h3 class="modal-title" style="margin: 0;">Dettagli Prenotazione</h3>
            <button onclick="closeDetailsModal()" style="background: none; border: none; font-size: 1.5rem; color: var(--color-text-secondary); cursor: pointer; padding: 0; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); transition: var(--transition);">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="detailsContent">
            <div style="text-align: center; padding: var(--spacing-xl);">
                <div class="animate-spin" style="display: inline-block; width: 32px; height: 32px; border: 3px solid var(--color-border); border-top-color: var(--color-accent); border-radius: 50%; animation: spin 1s linear infinite;"></div>
                <p style="margin-top: var(--spacing-md); color: var(--color-text-secondary);">Caricamento dettagli...</p>
            </div>
        </div>
        <div class="modal-actions" style="margin-top: var(--spacing-md);">
            <button type="button" onclick="closeDetailsModal()" class="btn-modal btn-modal-secondary">Chiudi</button>
        </div>
    </div>
</div>

<style>
@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<script>
    // Funzioni per prenotazioni
    function approveBooking(bookingId) {
        if (confirm('Confermare questa prenotazione?')) {
            fetch('api/booking_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'approve',
                    booking_id: bookingId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function rejectBooking(bookingId) {
        const reason = prompt('Motivo del rifiuto:');
        if (reason !== null) {
            fetch('api/booking_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'reject',
                    booking_id: bookingId,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function cancelBooking(bookingId) {
        if (confirm('Cancellare questa prenotazione?')) {
            fetch('api/booking_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'cancel',
                    booking_id: bookingId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function moveBooking(bookingId) {
        document.getElementById('moveBookingId').value = bookingId;
        document.getElementById('moveModal').classList.add('show');
    }

    function sendConfirmationEmail(bookingId) {
        if (!confirm('Inviare l\'email di conferma al cliente?')) return;
        fetch('api/booking_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'send_confirmation_email', booking_id: bookingId })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert('Email inviata correttamente');
            } else {
                alert('Errore invio email: ' + (data.message || '')); 
            }
        })
        .catch(err => alert('Errore di rete: ' + err));
    }

    function closeMoveModal() {
        document.getElementById('moveModal').classList.remove('show');
    }

    // Funzioni per richieste di modifica
    function approveRequest(requestId) {
        if (confirm('Approvare questa richiesta di modifica?')) {
            fetch('api/request_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'approve',
                    request_id: requestId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function rejectRequest(requestId) {
        const reason = prompt('Motivo del rifiuto:');
        if (reason !== null) {
            fetch('api/request_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'reject',
                    request_id: requestId,
                    reason: reason
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function addAdminNotes(requestId) {
        document.getElementById('notesRequestId').value = requestId;
        document.getElementById('notesModal').classList.add('show');
    }

    function markCompleted(requestId) {
        if (confirm('Segnare questa richiesta come completata?')) {
            fetch('api/request_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'complete',
                    request_id: requestId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Errore: ' + data.message);
                }
            });
        }
    }

    function closeNotesModal() {
        document.getElementById('notesModal').classList.remove('show');
    }

    // Funzione per mostrare dettagli prenotazione
    async function showBookingDetails(bookingId) {
        const modal = document.getElementById('detailsModal');
        const content = document.getElementById('detailsContent');
        
        // Mostra modal con loading
        modal.classList.add('show');
        content.innerHTML = `
            <div style="text-align: center; padding: var(--spacing-xl);">
                <div class="animate-spin" style="display: inline-block; width: 32px; height: 32px; border: 3px solid var(--color-border); border-top-color: var(--color-accent); border-radius: 50%; animation: spin 1s linear infinite;"></div>
                <p style="margin-top: var(--spacing-md); color: var(--color-text-secondary);">Caricamento dettagli...</p>
            </div>
        `;
        
        try {
            const response = await fetch(`api/booking_details.php?id=${bookingId}`);
            const result = await response.json();
            
            if (!result.success) {
                content.innerHTML = `
                    <div style="text-align: center; padding: var(--spacing-xl);">
                        <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: var(--spacing-md);"></i>
                        <p style="color: var(--color-text-secondary);">Errore nel caricamento: ${result.error || 'Errore sconosciuto'}</p>
                    </div>
                `;
                return;
            }
            
            const booking = result.booking;
            
            // Formatta i dettagli
            let html = '';
            
            // Informazioni Generali
            html += `
                <div class="detail-section">
                    <h4 class="detail-section-title">
                        <i class="fas fa-info-circle"></i> Informazioni Generali
                    </h4>
                    <div class="details-grid">
                        <div class="detail-item">
                            <span class="detail-item-label">Numero Prenotazione</span>
                            <span class="detail-item-value">#${booking.booking_number || booking.id}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Stato</span>
                            <span class="detail-item-value">${booking.status_translated || booking.status}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Esperienza</span>
                            <span class="detail-item-value">${booking.event_title || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Tipo</span>
                            <span class="detail-item-value">${booking.experience_type || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Data e Ora</span>
                            <span class="detail-item-value">${booking.booking_date ? new Date(booking.booking_date + ' ' + (booking.booking_time || '00:00')).toLocaleString('it-IT') : 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Ospiti</span>
                            <span class="detail-item-value">${booking.guests_count || 0}</span>
                        </div>
                    </div>
                </div>
            `;
            
            // Dettagli Ospiti
            if (booking.adults || booking.teens_9_17 || booking.children_5_8 || booking.babies_0_4) {
                html += `
                    <div class="detail-section">
                        <h4 class="detail-section-title">
                            <i class="fas fa-users"></i> Dettagli Ospiti
                        </h4>
                        <div class="details-grid">
                            ${booking.adults ? `<div class="detail-item"><span class="detail-item-label">Adulti</span><span class="detail-item-value">${booking.adults}</span></div>` : ''}
                            ${booking.teens_9_17 ? `<div class="detail-item"><span class="detail-item-label">Ragazzi (9-17)</span><span class="detail-item-value">${booking.teens_9_17}</span></div>` : ''}
                            ${booking.children_5_8 ? `<div class="detail-item"><span class="detail-item-label">Bambini (5-8)</span><span class="detail-item-value">${booking.children_5_8}</span></div>` : ''}
                            ${booking.babies_0_4 ? `<div class="detail-item"><span class="detail-item-label">Neonati (0-4)</span><span class="detail-item-value">${booking.babies_0_4}</span></div>` : ''}
                        </div>
                    </div>
                `;
            }
            
            // Informazioni Cliente
            html += `
                <div class="detail-section">
                    <h4 class="detail-section-title">
                        <i class="fas fa-user"></i> Informazioni Cliente
                    </h4>
                    <div class="details-grid">
                        <div class="detail-item">
                            <span class="detail-item-label">Nome</span>
                            <span class="detail-item-value">${booking.guest_name || booking.user_first_name || 'N/A'} ${booking.guest_surname || booking.user_last_name || ''}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Email</span>
                            <span class="detail-item-value">${booking.guest_email || booking.user_email || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Telefono</span>
                            <span class="detail-item-value">${booking.guest_phone || booking.user_phone || 'N/A'}</span>
                        </div>
                        ${booking.shipping_address ? `
                        <div class="detail-item" style="grid-column: 1 / -1;">
                            <span class="detail-item-label">Indirizzo</span>
                            <span class="detail-item-value">${booking.shipping_address}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            // Informazioni Pagamento
            html += `
                <div class="detail-section">
                    <h4 class="detail-section-title">
                        <i class="fas fa-credit-card"></i> Informazioni Pagamento
                    </h4>
                    <div class="details-grid">
                        <div class="detail-item">
                            <span class="detail-item-label">Stato Pagamento</span>
                            <span class="detail-item-value">${booking.payment_status_translated || booking.payment_status || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Metodo Pagamento</span>
                            <span class="detail-item-value">${booking.payment_method || 'N/A'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Totale</span>
                            <span class="detail-item-value">€${parseFloat(booking.total_amount || 0).toFixed(2)}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-item-label">Importo Finale</span>
                            <span class="detail-item-value">€${parseFloat(booking.final_amount || booking.total_amount || 0).toFixed(2)}</span>
                        </div>
                        ${booking.coupon_code ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Coupon</span>
                            <span class="detail-item-value">${booking.coupon_code}</span>
                        </div>
                        ` : ''}
                        ${booking.coupon_discount_amount ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Sconto Coupon</span>
                            <span class="detail-item-value">€${parseFloat(booking.coupon_discount_amount).toFixed(2)}</span>
                        </div>
                        ` : ''}
                        ${booking.gift_card_code ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Gift Card</span>
                            <span class="detail-item-value">${booking.gift_card_code}</span>
                        </div>
                        ` : ''}
                        ${booking.gift_card_used_amount ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Importo Gift Card</span>
                            <span class="detail-item-value">€${parseFloat(booking.gift_card_used_amount).toFixed(2)}</span>
                        </div>
                        ` : ''}
                        ${booking.payment_date ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Data Pagamento</span>
                            <span class="detail-item-value">${new Date(booking.payment_date).toLocaleString('it-IT')}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            // Note e Informazioni Aggiuntive
            if (booking.notes || booking.admin_note || booking.language || booking.selected_language) {
                html += `
                    <div class="detail-section">
                        <h4 class="detail-section-title">
                            <i class="fas fa-sticky-note"></i> Note e Informazioni
                        </h4>
                        <div class="details-grid">
                            ${booking.notes ? `
                            <div class="detail-item" style="grid-column: 1 / -1;">
                                <span class="detail-item-label">Note Cliente</span>
                                <span class="detail-item-value">${booking.notes}</span>
                            </div>
                            ` : ''}
                            ${booking.admin_note ? `
                            <div class="detail-item" style="grid-column: 1 / -1;">
                                <span class="detail-item-label">Note Amministrative</span>
                                <span class="detail-item-value">${booking.admin_note}</span>
                            </div>
                            ` : ''}
                            ${booking.language || booking.selected_language ? `
                            <div class="detail-item">
                                <span class="detail-item-label">Lingua</span>
                                <span class="detail-item-value">${booking.selected_language || booking.language || 'N/A'}</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            }
            
            // Informazioni Sistema
            html += `
                <div class="detail-section">
                    <h4 class="detail-section-title">
                        <i class="fas fa-cog"></i> Informazioni Sistema
                    </h4>
                    <div class="details-grid">
                        <div class="detail-item">
                            <span class="detail-item-label">Data Creazione</span>
                            <span class="detail-item-value">${booking.created_at ? new Date(booking.created_at).toLocaleString('it-IT') : 'N/A'}</span>
                        </div>
                        ${booking.updated_at ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Ultima Modifica</span>
                            <span class="detail-item-value">${new Date(booking.updated_at).toLocaleString('it-IT')}</span>
                        </div>
                        ` : ''}
                        ${booking.source ? `
                        <div class="detail-item">
                            <span class="detail-item-label">Fonte</span>
                            <span class="detail-item-value">${booking.source}</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
            `;
            
            content.innerHTML = html;
            
        } catch (error) {
            content.innerHTML = `
                <div style="text-align: center; padding: var(--spacing-xl);">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #ef4444; margin-bottom: var(--spacing-md);"></i>
                    <p style="color: var(--color-text-secondary);">Errore nel caricamento: ${error.message}</p>
                </div>
            `;
        }
    }

    // Funzione per mostrare dettagli richiesta di modifica
    async function showRequestDetails(requestId, bookingId) {
        // Mostra prima i dettagli della prenotazione associata
        await showBookingDetails(bookingId);
        
        // Poi aggiungi le informazioni specifiche della richiesta
        // (potremmo anche creare un modal separato, ma per ora usiamo quello della prenotazione)
    }

    function closeDetailsModal() {
        document.getElementById('detailsModal').classList.remove('show');
    }
    
    // Chiudi modal cliccando fuori
    document.getElementById('detailsModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDetailsModal();
        }
    });

    // Event listeners
    document.getElementById('moveForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const bookingId = document.getElementById('moveBookingId').value;
        const newDate = document.getElementById('newDate').value;
        const reason = document.getElementById('moveReason').value;
        
        fetch('api/booking_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'move',
                booking_id: bookingId,
                new_date: newDate,
                reason: reason
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeMoveModal();
                location.reload();
            } else {
                alert('Errore: ' + data.message);
            }
        });
    });

    document.getElementById('notesForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const requestId = document.getElementById('notesRequestId').value;
        const notes = document.getElementById('adminNotes').value;
        
        fetch('api/request_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'add_notes',
                request_id: requestId,
                notes: notes
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeNotesModal();
                location.reload();
            } else {
                alert('Errore: ' + data.message);
            }
        });
    });
</script>
</body>
</html> 