<?php
/**
 * Modifica Prenotazione - Richieste di Cancellazione/Spostamento
 * Gli utenti possono inviare richieste che verranno gestite dalla cantina
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';
require_once BASEPATH . '/src/navigation.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

require_login('login.php');
$current_user = get_current_user_data();
$user_id = $current_user['id'];

$booking_id = (int)($_GET['id'] ?? 0);
$booking = get_user_experience_booking($booking_id, $user_id);

if (!$booking) {
    header('Location: my-experiences.php');
    exit;
}

$message = '';
$error = '';

// Controlla se esiste già una richiesta pendente per questa prenotazione
$existing_request = null;

// Verifica se la tabella esiste, altrimenti creala
$table_check_sql = "SHOW TABLES LIKE 'booking_modification_requests'";
$table_exists = db_query($table_check_sql);

if ($table_exists && $table_exists->num_rows > 0) {
    // Tabella esiste, cerca richieste esistenti
    $existing_request_sql = "SELECT * FROM booking_modification_requests 
                            WHERE booking_id = $booking_id AND user_id = $user_id AND status IN ('pending', 'approved') 
                            ORDER BY created_at DESC LIMIT 1";
    $existing_request_result = db_query($existing_request_sql);
    if ($existing_request_result && $existing_request_result->num_rows > 0) {
        $existing_request = $existing_request_result->fetch_assoc();
    }
} else {
    // Tabella non esiste, creala automaticamente
    $create_table_sql = "
    CREATE TABLE IF NOT EXISTS booking_modification_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,
        user_id INT DEFAULT NULL,
        request_type ENUM('cancel_booking', 'modify_date', 'modify_guests', 'other') NOT NULL,
        current_booking_date DATE NOT NULL,
        current_booking_time TIME NOT NULL,
        current_guests_count INT NOT NULL,
        requested_booking_date DATE DEFAULT NULL,
        requested_booking_time TIME DEFAULT NULL,
        requested_guests_count INT DEFAULT NULL,
        user_message TEXT NOT NULL,
        admin_notes TEXT DEFAULT NULL,
        status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
        priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_booking_user (booking_id, user_id),
        INDEX idx_status (status)
    )";
    
    if (db_query($create_table_sql)) {
        // Tabella creata, ora cerca richieste (sarà vuota)
        $existing_request = null;
    } else {
        // Errore nella creazione della tabella
        error_log("Errore creazione tabella booking_modification_requests: " . db_last_error());
        $existing_request = null;
    }
}

// Gestione form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_type = $_POST['request_type'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $new_date = $_POST['new_date'] ?? '';
    $new_time = $_POST['new_time'] ?? '';
    
    if (empty($reason)) {
        $error = 'La motivazione è obbligatoria';
    } elseif ($request_type === 'reschedule' && (empty($new_date) || empty($new_time))) {
        $error = 'Per lo spostamento, specificare nuova data e orario';
    } else {
        // Determina il tipo di richiesta per la nuova struttura
        $db_request_type = match($request_type) {
            'cancel' => 'cancel_booking',
            'reschedule' => 'modify_date',
            default => 'other'
        };
        
        // Salva richiesta nel database con la nuova struttura
        $request_data = [
            'booking_id' => $booking_id,
            'user_id' => $user_id,
            'request_type' => $db_request_type,
            'current_booking_date' => $booking['booking_date'],
            'current_booking_time' => $booking['booking_time'],
            'current_guests_count' => $booking['guests_count'],
            'requested_booking_date' => $request_type === 'reschedule' ? $new_date : null,
            'requested_booking_time' => $request_type === 'reschedule' ? $new_time : null,
            'user_message' => $reason,
            'status' => 'pending',
            'priority' => 'medium',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
                   // Inserisci la richiesta nel database
           $insert_sql = "INSERT INTO booking_modification_requests (
               booking_id, user_id, request_type, current_booking_date, current_booking_time, 
               current_guests_count, requested_booking_date, requested_booking_time, 
               user_message, status, priority, created_at
           ) VALUES (
               $booking_id, $user_id, '$db_request_type', '$request_data[current_booking_date]', 
               '$request_data[current_booking_time]', $request_data[current_guests_count], 
               " . ($request_data['requested_booking_date'] ? "'$request_data[requested_booking_date]'" : "NULL") . ", 
               " . ($request_data['requested_booking_time'] ? "'$request_data[requested_booking_time]'" : "NULL") . ", 
               '$request_data[user_message]', 'pending', 'medium', NOW()
           )";
           
           $insert_result = db_query($insert_sql);
           
           if ($insert_result) {
               $request_id = db_last_insert_id();
               
               // Invia email di conferma al cliente
               sendRequestConfirmationEmail($user_email, $user_name, $experience_title, $db_request_type, $reason);
               
               $_SESSION['modification_request_sent'] = $booking_id;
               header('Location: modify-booking.php?id=' . $booking_id . '&request_sent=1');
               exit;
           } else {
               $error = 'Errore nell\'invio della richiesta. Riprova.';
           }
    }
}

$page_title = 'Modifica Prenotazione - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<link rel="stylesheet" href="css/dashboard-styles.css?v=<?php echo time(); ?>">

<style>
/* Apple-style Modern Form Design - Responsive & Intuitive */
:root {
    --spacing-xs: 0.5rem;
    --spacing-sm: 1rem;
    --spacing-md: 1.5rem;
    --spacing-lg: 2rem;
    --spacing-xl: 3rem;
    
    --radius-sm: 8px;
    --radius-md: 12px;
    --radius-lg: 16px;
    
    --color-bg: #f5f5f7;
    --color-surface: #ffffff;
    --color-text: #1d1d1f;
    --color-text-secondary: #86868b;
    --color-border: #d2d2d7;
    --color-border-light: #e9ecef;
    --color-accent: #C9A961;
    --color-accent-hover: #A39067;
    
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
    
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.modify-booking-container {
    max-width: 800px;
    margin: 0 auto;
    padding: var(--spacing-lg) var(--spacing-sm);
}

.page-header {
    text-align: center;
    margin-bottom: var(--spacing-xl);
    padding-bottom: var(--spacing-md);
    border-bottom: 1px solid var(--color-border);
}

.page-header h1 {
    font-size: 2rem;
    font-weight: 700;
    color: var(--color-text);
    margin-bottom: var(--spacing-xs);
    letter-spacing: -0.02em;
}

.page-subtitle {
    font-size: 1rem;
    color: var(--color-text-secondary);
    font-weight: 400;
}

.dashboard-card {
    background: var(--color-surface);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    margin-bottom: var(--spacing-lg);
    overflow: hidden;
    border: 1px solid var(--color-border);
    transition: var(--transition);
}

.dashboard-card:hover {
    box-shadow: var(--shadow-md);
}

.card-header {
    background: var(--color-bg);
    padding: var(--spacing-md) var(--spacing-lg);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: var(--spacing-sm);
}

.card-header h2 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--color-text);
    margin: 0;
    letter-spacing: -0.01em;
}

.card-body {
    padding: var(--spacing-lg);
}

.booking-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-sm);
}

.summary-item {
    text-align: center;
    padding: var(--spacing-md);
    background: var(--color-bg);
    border-radius: var(--radius-md);
    border: 1px solid var(--color-border);
    transition: var(--transition);
}

.summary-item:hover {
    background: var(--color-surface);
    border-color: var(--color-accent);
    transform: translateY(-1px);
}

.summary-item strong {
    display: block;
    font-size: 0.8125rem;
    color: var(--color-text-secondary);
    font-weight: 500;
    margin-bottom: var(--spacing-xs);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.summary-item > span {
    display: block;
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-text);
    margin-top: var(--spacing-xs);
}

.modify-form {
    padding: 0;
}

.form-group {
    margin-bottom: var(--spacing-xl);
}

.form-group:last-child {
    margin-bottom: 0;
}

.form-label {
    display: block;
    font-size: 1rem;
    font-weight: 600;
    color: var(--color-text);
    margin-bottom: var(--spacing-md);
    letter-spacing: -0.01em;
}

/* Modern Radio Buttons */
.radio-group {
    display: grid;
    gap: 1rem;
}

.radio-option {
    position: relative;
    display: flex;
    align-items: center;
    padding: var(--spacing-md) var(--spacing-lg);
    background: var(--color-surface);
    border: 2px solid var(--color-border);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: var(--transition);
}

.radio-option:hover {
    border-color: var(--color-accent);
    background: var(--color-bg);
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

.radio-option input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.radio-option input[type="radio"]:checked + .radio-label {
    color: var(--color-accent);
}

.radio-option input[type="radio"]:checked ~ * {
    border-color: var(--color-accent);
}

.radio-option:has(input:checked) {
    border-color: var(--color-accent);
    background: var(--color-bg);
    box-shadow: var(--shadow-md);
}

.radio-label {
    display: flex;
    align-items: center;
    font-size: 1rem;
    font-weight: 500;
    color: var(--color-text);
    transition: var(--transition);
    flex: 1;
}

.radio-label svg {
    margin-right: var(--spacing-md);
    width: 20px;
    height: 20px;
    color: var(--color-text-secondary);
    transition: var(--transition);
    flex-shrink: 0;
}

.radio-option:has(input:checked) .radio-label svg {
    color: var(--color-accent);
}

/* Custom Radio Indicator */
.radio-option::before {
    content: '';
    position: absolute;
    right: var(--spacing-lg);
    width: 20px;
    height: 20px;
    border: 2px solid var(--color-border);
    border-radius: 50%;
    background: var(--color-surface);
    transition: var(--transition);
    flex-shrink: 0;
}

.radio-option:has(input:checked)::before {
    border-color: var(--color-accent);
    background: var(--color-accent);
    box-shadow: inset 0 0 0 4px var(--color-surface);
}

/* Date Time Group */
.date-time-group {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-sm);
}

.date-input-container,
.time-input-container {
    position: relative;
}

.availability-indicator {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    padding: 0.5rem;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-top: none;
    border-radius: 0 0 8px 8px;
    font-size: 0.85rem;
    z-index: 10;
}

.availability-indicator.available {
    background: #d1fae5;
    border-color: #a7f3d0;
    color: #065f46;
}

.availability-indicator.unavailable {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #991b1b;
}

.loading-spinner {
    position: absolute;
    top: 50%;
    right: 1rem;
    transform: translateY(-50%);
    color: #B8860B;
}

.loading-spinner svg {
    animation: spin 1s linear infinite;
}

.form-input:disabled {
    background: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
}

.availability-info {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 1rem;
}

.availability-details {
    margin: 0;
    font-size: 0.9rem;
    color: #495057;
}

/* Time slot options styling */
#new_time option:disabled {
    color: #6c757d;
    font-style: italic;
}

.form-input {
    width: 100%;
    padding: var(--spacing-md);
    border: 2px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 1rem;
    background: var(--color-surface);
    transition: var(--transition);
    font-family: inherit;
    color: var(--color-text);
}

.form-input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 4px rgba(201, 169, 97, 0.1);
    background: var(--color-bg);
}

.form-textarea {
    width: 100%;
    padding: var(--spacing-md);
    border: 2px solid var(--color-border);
    border-radius: var(--radius-md);
    font-size: 1rem;
    background: var(--color-surface);
    transition: var(--transition);
    font-family: inherit;
    resize: vertical;
    min-height: 120px;
    color: var(--color-text);
}

.form-textarea:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 4px rgba(201, 169, 97, 0.1);
    background: var(--color-bg);
}

.form-help {
    font-size: 0.9rem;
    color: #86868b;
    margin-top: 0.5rem;
    font-style: italic;
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: var(--spacing-md);
    justify-content: center;
    margin-top: var(--spacing-xl);
    padding-top: var(--spacing-lg);
    border-top: 1px solid var(--color-border);
    flex-wrap: wrap;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: var(--spacing-md) var(--spacing-lg);
    border-radius: var(--radius-md);
    font-size: 1rem;
    font-weight: 600;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: var(--transition);
    min-width: 140px;
    letter-spacing: -0.01em;
}

.btn svg {
    margin-right: var(--spacing-xs);
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.btn-outline {
    background: var(--color-surface);
    color: var(--color-text-secondary);
    border: 2px solid var(--color-border);
}

.btn-outline:hover {
    background: var(--color-bg);
    color: var(--color-text);
    border-color: var(--color-accent);
    transform: translateY(-1px);
    box-shadow: var(--shadow-sm);
}

.btn-primary {
    background: var(--color-accent);
    color: #ffffff;
    border: none;
    box-shadow: var(--shadow-md);
}

.btn-primary:hover {
    background: var(--color-accent-hover);
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.btn-primary:active {
    transform: translateY(0);
}

/* Status Badge */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge.pill {
    border-radius: 20px;
}

.status-confirmed {
    background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
    color: #166534;
    border: 1px solid #a7f3d0;
}

/* Alert Styles */
.alert {
    padding: 1.25rem 1.5rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    font-weight: 500;
}

.alert-error {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b;
    border: 1px solid #fca5a5;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modify-booking-container {
        padding: var(--spacing-md) var(--spacing-sm);
    }
    
    .page-header {
        margin-bottom: var(--spacing-lg);
        padding-bottom: var(--spacing-sm);
    }
    
    .page-header h1 {
        font-size: 1.75rem;
    }
    
    .page-subtitle {
        font-size: 0.9375rem;
    }
    
    .card-header {
        padding: var(--spacing-md);
        flex-direction: column;
        align-items: flex-start;
    }
    
    .card-header h2 {
        font-size: 1.125rem;
    }
    
    .card-body {
        padding: var(--spacing-md);
    }
    
    .booking-summary {
        grid-template-columns: 1fr;
        gap: var(--spacing-sm);
    }
    
    .summary-item {
        padding: var(--spacing-sm);
    }
    
    .date-time-group {
        grid-template-columns: 1fr;
        gap: var(--spacing-sm);
    }
    
    .form-group {
        margin-bottom: var(--spacing-lg);
    }
    
    .form-actions {
        flex-direction: column;
        gap: var(--spacing-sm);
        margin-top: var(--spacing-lg);
        padding-top: var(--spacing-md);
    }
    
    .btn {
        width: 100%;
        min-width: auto;
    }
    
    .radio-option {
        padding: var(--spacing-sm) var(--spacing-md);
    }
    
    .radio-label {
        font-size: 0.9375rem;
    }
    
    .radio-label svg {
        width: 18px;
        height: 18px;
        margin-right: var(--spacing-sm);
    }
    
    .radio-option::before {
        right: var(--spacing-md);
        width: 18px;
        height: 18px;
    }
}

@media (max-width: 480px) {
    .modify-booking-container {
        padding: var(--spacing-sm);
    }
    
    .page-header h1 {
        font-size: 1.5rem;
    }
    
    .card-header,
    .card-body {
        padding: var(--spacing-sm);
    }
    
    .form-input,
    .form-textarea {
        font-size: 16px; /* Previene zoom su iOS */
    }
}

/* Smooth Transitions */
* {
    transition: color 0.3s ease, background-color 0.3s ease, border-color 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
}
</style>

<?php echo generate_breadcrumb([
    ['title' => 'Le Mie Esperienze', 'url' => BASE_URL . '/my-experiences.php']
], 'Modifica Prenotazione'); ?>

<main class="modify-booking-container">
        <div class="page-header">
            <h1>Richiesta di Modifica</h1>
            <p class="page-subtitle"><?php echo htmlspecialchars($booking['booking_number']); ?></p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Dettagli esperienza -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2><?php echo htmlspecialchars($booking['title']); ?></h2>
                <span class="status-badge status-<?php echo strtolower($booking['status']); ?> pill">
                    <?php echo ucfirst($booking['status']); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="booking-summary">
                    <div class="summary-item">
                        <strong>Data</strong>
                        <span><?php echo date('d/m/Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Orario</strong>
                        <span><?php echo date('H:i', strtotime($booking['booking_time'])); ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Ospiti</strong>
                        <span><?php echo (int)$booking['guests_count']; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['request_sent']) && $_GET['request_sent'] == '1' && isset($_SESSION['modification_request_sent']) && $_SESSION['modification_request_sent'] == $booking_id): ?>
            <!-- Messaggio di successo -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2>✅ Richiesta Inviata con Successo</h2>
                </div>
                <div class="card-body">
                    <div class="success-message">
                        <p>La tua richiesta di modifica è stata inviata correttamente alla cantina.</p>
                        <p>Riceverai una notifica quando sarà processata.</p>
                        <a href="dashboard.php" class="btn btn-primary">Torna alla Dashboard</a>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['modification_request_sent']); ?>
        <?php elseif ($existing_request): ?>
            <!-- Richiesta già inviata -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2>La tua richiesta è in fase di elaborazione</h2>
                </div>
                <div class="card-body">
                    <div class="request-status-info">
                        <div class="status-icon">
                            <?php if ($existing_request['status'] === 'pending'): ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #f59e0b;">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12,6 12,12 16,14"></polyline>
                                </svg>
                            <?php elseif ($existing_request['status'] === 'approved'): ?>
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #10b981;">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22,4 12,14.01 9,11.01"></polyline>
                                </svg>
                            <?php endif; ?>
                        </div>
                        
                        <div class="request-details">
                            <h3>
                                <?php if ($existing_request['status'] === 'pending'): ?>
                                    La tua richiesta è in fase di elaborazione
                                <?php elseif ($existing_request['status'] === 'approved'): ?>
                                    La tua richiesta è stata approvata
                                <?php endif; ?>
                            </h3>
                            
                            <div class="request-summary">
                                <div class="request-item">
                                    <strong>Tipo richiesta:</strong>
                                    <?php 
                                    $request_type_labels = [
                                        'cancel_booking' => 'Cancellazione',
                                        'modify_date' => 'Modifica Data/Orario',
                                        'modify_guests' => 'Modifica Numero Ospiti',
                                        'other' => 'Altro'
                                    ];
                                    echo $request_type_labels[$existing_request['request_type']] ?? 'Modifica';
                                    ?>
                                </div>
                                
                                <div class="request-item">
                                    <strong>Data richiesta:</strong>
                                    <?php echo date('d/m/Y H:i', strtotime($existing_request['created_at'])); ?>
                                </div>
                                
                                <?php if ($existing_request['requested_booking_date']): ?>
                                    <div class="request-item">
                                        <strong>Nuova data richiesta:</strong>
                                        <?php echo date('d/m/Y', strtotime($existing_request['requested_booking_date'])); ?>
                                        <?php if ($existing_request['requested_booking_time']): ?>
                                            alle <?php echo date('H:i', strtotime($existing_request['requested_booking_time'])); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="request-item">
                                    <strong>Messaggio inviato:</strong>
                                    <div class="user-message">
                                        "<?php echo htmlspecialchars($existing_request['user_message']); ?>"
                                    </div>
                                </div>
                                
                                <?php if ($existing_request['admin_notes']): ?>
                                    <div class="request-item">
                                        <strong>Risposta della cantina:</strong>
                                        <div class="admin-response">
                                            <?php echo htmlspecialchars($existing_request['admin_notes']); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="request-actions">
                                <a href="dashboard.php" class="btn btn-outline">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                                    </svg>
                                    Torna alla Dashboard
                                </a>
                                
                                <?php if ($existing_request['status'] === 'pending'): ?>
                                    <div class="pending-note">
                                        <small>
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M21 12a9 9 0 11-6.219-8.56"/>
                                            </svg>
                                            La cantina sta esaminando la tua richiesta. Riceverai una notifica quando sarà processata.
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Form richiesta modifica -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h2>Richiesta di Modifica</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="modify-form">
                    <div class="form-group">
                        <label class="form-label">Tipo di richiesta:</label>
                        <div class="radio-group">
                            <label class="radio-option">
                                <input type="radio" name="request_type" value="cancel" required>
                                <span class="radio-label">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="15" y1="9" x2="9" y2="15"></line>
                                        <line x1="9" y1="9" x2="15" y2="15"></line>
                                    </svg>
                                    Cancellazione
                                </span>
                            </label>
                            <label class="radio-option">
                                <input type="radio" name="request_type" value="reschedule" required>
                                <span class="radio-label">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                    Spostamento Data/Orario
                                </span>
                            </label>
                        </div>
                    </div>

                    <div id="reschedule-fields" class="form-group" style="display: none;">
                        <label class="form-label">Nuova data preferita:</label>
                        <div class="date-time-group">
                            <div class="date-input-container">
                                <input type="date" id="new_date" name="new_date" class="form-input" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                                <div class="availability-indicator" id="date-availability" style="display: none;">
                                    <span class="availability-text"></span>
                                </div>
                            </div>
                            <div class="time-input-container">
                                <select id="new_time" name="new_time" class="form-input" disabled>
                                    <option value="">Seleziona prima una data</option>
                                </select>
                                <div class="loading-spinner" id="time-loading" style="display: none;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 12a9 9 0 11-6.219-8.56"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="availability-info" id="availability-info" style="display: none;">
                            <p class="form-help availability-details"></p>
                        </div>
                        

                    </div>

                    <div class="form-group">
                        <label for="reason" class="form-label">Motivazione della richiesta:</label>
                        <textarea id="reason" name="reason" class="form-textarea" rows="4" required 
                                  placeholder="Spiega il motivo della tua richiesta..."></textarea>
                    </div>

                    <div class="form-actions">
                        <a href="dashboard.php" class="btn btn-outline">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 12H5M12 19l-7-7 7-7"/>
                            </svg>
                            Annulla
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/>
                            </svg>
                            Invia Richiesta
                        </button>
                    </div>
                </form>
                            </div>
            </div>
        <?php endif; ?>
    </main>

<script>
// Enhanced form interactions with dynamic time slots
document.addEventListener('DOMContentLoaded', function() {
    const radioButtons = document.querySelectorAll('input[name="request_type"]');
    const rescheduleFields = document.getElementById('reschedule-fields');
    const dateInput = document.getElementById('new_date');
    const timeSelect = document.getElementById('new_time');
    const experienceId = <?php echo $booking['event_id']; ?>; // ID dell'esperienza dalla prenotazione
    
    // Smooth show/hide for reschedule fields
    function showRescheduleFields() {
        rescheduleFields.style.display = 'block';
        rescheduleFields.style.opacity = '0';
        rescheduleFields.style.transform = 'translateY(-10px)';
        
        requestAnimationFrame(() => {
            rescheduleFields.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            rescheduleFields.style.opacity = '1';
            rescheduleFields.style.transform = 'translateY(0)';
        });
        
        rescheduleFields.querySelectorAll('input').forEach(input => {
            input.required = true;
        });
    }
    
    function hideRescheduleFields() {
        rescheduleFields.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        rescheduleFields.style.opacity = '0';
        rescheduleFields.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            rescheduleFields.style.display = 'none';
        }, 300);
        
        rescheduleFields.querySelectorAll('input').forEach(input => {
            input.required = false;
            input.value = '';
        });
    }
    
    radioButtons.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'reschedule') {
                showRescheduleFields();
            } else {
                hideRescheduleFields();
            }
        });
    });
    
    // Dynamic time slots loading
    if (dateInput) {
        dateInput.addEventListener('change', function() {
            const selectedDate = this.value;
            if (selectedDate) {
                loadTimeSlots(selectedDate);
            } else {
                resetTimeSelect();
            }
        });
    }
    
    async function loadTimeSlots(date) {
        const timeLoading = document.getElementById('time-loading');
        const dateAvailability = document.getElementById('date-availability');
        const availabilityInfo = document.getElementById('availability-info');
        
        try {
            // Show loading
            if (timeLoading) timeLoading.style.display = 'block';
            timeSelect.disabled = true;
            timeSelect.innerHTML = '<option value="">Caricamento orari...</option>';
            
            // Hide previous availability info
            if (dateAvailability) dateAvailability.style.display = 'none';
            if (availabilityInfo) availabilityInfo.style.display = 'none';
            
            // L'API si aspetta il formato YYYY-MM-DD, quindi non convertire
            
            // Call API (usa direttamente il formato YYYY-MM-DD)
            const response = await fetch(`api/experience-slots.php?experience_id=${experienceId}&date=${date}`);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.error || 'Errore nel caricamento degli orari');
            }
            
            // Render time slots
            renderTimeSlots(data.slots, date);
            
            // Show availability info
            showAvailabilityInfo(data.slots, date);
            
        } catch (error) {
            let errorMessage = 'Errore nel caricamento degli orari disponibili';
            
            // Prova a ottenere più dettagli dall'errore
            if (error.message) {
                errorMessage += ': ' + error.message;
            }
            
            timeSelect.innerHTML = `
                <option value="">Errore caricamento orari</option>
                <option value="" disabled>Riprova selezionando un'altra data</option>
            `;
            
            if (dateAvailability) {
                dateAvailability.className = 'availability-indicator unavailable';
                dateAvailability.querySelector('.availability-text').textContent = errorMessage;
                dateAvailability.style.display = 'block';
            }
            
            // Mostra anche nell'info box per più dettagli
            const availabilityInfo = document.getElementById('availability-info');
            if (availabilityInfo) {
                const availabilityDetails = availabilityInfo.querySelector('.availability-details');
                if (availabilityDetails) {
                    availabilityDetails.innerHTML = `
                        <strong>⚠️ Errore nel caricamento:</strong><br>
                        ${errorMessage}<br>
                        <small>Controlla la console per più dettagli o contatta il supporto.</small>
                    `;
                }
                availabilityInfo.style.display = 'block';
            }
        } finally {
            if (timeLoading) timeLoading.style.display = 'none';
        }
    }
    
    function renderTimeSlots(slots, date) {
        timeSelect.innerHTML = '<option value="">Seleziona un orario</option>';
        
        if (!slots || slots.length === 0) {
            timeSelect.innerHTML += '<option value="" disabled>Nessun orario disponibile per questa data</option>';
            timeSelect.disabled = true;
            
            const dateAvailability = document.getElementById('date-availability');
            if (dateAvailability) {
                dateAvailability.className = 'availability-indicator unavailable';
                dateAvailability.querySelector('.availability-text').textContent = 
                    'Nessun orario disponibile per questa data';
                dateAvailability.style.display = 'block';
            }
            return;
        }
        
        // Add available time slots
        slots.forEach(slot => {
            const option = document.createElement('option');
            option.value = slot.time;
            option.textContent = `${slot.display_time} (${slot.available} posti disponibili)`;
            
            if (slot.available <= 0) {
                option.disabled = true;
                option.textContent += ' - Completo';
            }
            
            timeSelect.appendChild(option);
        });
        
        timeSelect.disabled = false;
        
        // Show positive availability indicator
        const dateAvailability = document.getElementById('date-availability');
        if (dateAvailability) {
            const availableSlots = slots.filter(slot => slot.available > 0);
            if (availableSlots.length > 0) {
                dateAvailability.className = 'availability-indicator available';
                dateAvailability.querySelector('.availability-text').textContent = 
                    `${availableSlots.length} orari disponibili`;
            } else {
                dateAvailability.className = 'availability-indicator unavailable';
                dateAvailability.querySelector('.availability-text').textContent = 
                    'Tutti gli orari sono completi';
            }
            dateAvailability.style.display = 'block';
        }
    }
    
    function showAvailabilityInfo(slots, date) {
        const availabilityInfo = document.getElementById('availability-info');
        const availabilityDetails = availabilityInfo.querySelector('.availability-details');
        
        if (!availabilityInfo || !availabilityDetails) return;
        
        if (!slots || slots.length === 0) {
            availabilityDetails.textContent = 
                'Non ci sono orari programmati per questa data. Prova con un\'altra data o contatta la cantina.';
        } else {
            const availableSlots = slots.filter(slot => slot.available > 0);
            const totalCapacity = slots.reduce((sum, slot) => sum + slot.capacity, 0);
            const totalAvailable = slots.reduce((sum, slot) => sum + slot.available, 0);
            
            availabilityDetails.innerHTML = `
                <strong>Disponibilità per ${new Date(date + 'T00:00:00').toLocaleDateString('it-IT')}:</strong><br>
                ${availableSlots.length} orari disponibili su ${slots.length} programmati<br>
                ${totalAvailable} posti disponibili su ${totalCapacity} totali
            `;
        }
        
        availabilityInfo.style.display = 'block';
    }
    
    function resetTimeSelect() {
        timeSelect.innerHTML = '<option value="">Seleziona prima una data</option>';
        timeSelect.disabled = true;
        
        const dateAvailability = document.getElementById('date-availability');
        const availabilityInfo = document.getElementById('availability-info');
        
        if (dateAvailability) dateAvailability.style.display = 'none';
        if (availabilityInfo) availabilityInfo.style.display = 'none';
    }
    
    
    
    // Enhanced form validation feedback
    const form = document.querySelector('.modify-form');
    const submitButton = document.querySelector('.btn-primary');
    
    form.addEventListener('submit', function(e) {
        // Validate reschedule fields if reschedule is selected
        const rescheduleRadio = document.querySelector('input[name="request_type"][value="reschedule"]');
        if (rescheduleRadio && rescheduleRadio.checked) {
            const newDate = document.getElementById('new_date').value;
            const newTime = document.getElementById('new_time').value;
            
            if (!newDate || !newTime) {
                e.preventDefault();
                alert('Per lo spostamento, devi selezionare sia una data che un orario disponibile.');
                return;
            }
        }
        
        // Show loading state
        submitButton.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 0.5rem; animation: spin 1s linear infinite;">
                <path d="M21 12a9 9 0 11-6.219-8.56"/>
            </svg>
            Invio in corso...
        `;
        submitButton.disabled = true;
    });
    
    // Add focus states for better accessibility
    const formInputs = document.querySelectorAll('.form-input, .form-textarea');
    formInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        input.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
    });
    
    // Smooth scroll to error if present
    const errorAlert = document.querySelector('.alert-error');
    if (errorAlert) {
        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
});
</script>

<style>
/* Spinning animation for loading */
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Focus state for form groups */
.form-group.focused {
    transform: scale(1.01);
}

/* Disabled button state */
.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Hidden state for reschedule fields */
#reschedule-fields {
    display: none;
    opacity: 0;
    transform: translateY(-10px);
}

/* Request Status Info Styles */
.request-status-info {
    text-align: center;
    padding: 2rem 0;
}

.status-icon {
    margin-bottom: 2rem;
}

.status-icon svg {
    width: 64px;
    height: 64px;
    margin: 0 auto;
}

.request-details h3 {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 2rem;
}

.request-summary {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    text-align: left;
}

.request-item {
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #e9ecef;
}

.request-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.request-item strong {
    display: block;
    color: #495057;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.5rem;
}

.user-message,
.admin-response {
    background: #ffffff;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 0.5rem;
    font-style: italic;
    color: #495057;
}

.admin-response {
    background: #e8f5e8;
    border-color: #a7f3d0;
    color: #065f46;
}

.request-actions {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}

.pending-note {
    background: #fef3c7;
    border: 1px solid #fbbf24;
    border-radius: 8px;
    padding: 1rem;
    color: #92400e;
    text-align: center;
    max-width: 400px;
}

.pending-note small {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.pending-note svg {
    animation: spin 1s linear infinite;
}

.success-message {
    text-align: center;
    padding: 2rem 0;
}

.success-message p {
    font-size: 1.1rem;
    color: #065f46;
    margin-bottom: 1rem;
}

.success-message .btn {
    margin-top: 1rem;
}
</style>

<?php
/**
 * Invia email di conferma quando viene inviata una richiesta di modifica
 */
function sendRequestConfirmationEmail($email, $customer_name, $experience_title, $request_type, $user_message) {
    $subject = "Richiesta di Modifica Inviata - Josetta Saffirio";
    
    $request_type_label = match($request_type) {
        'cancel_booking' => 'Cancellazione Prenotazione',
        'modify_date' => 'Modifica Data/Orario',
        'modify_guests' => 'Modifica Numero Ospiti',
        default => 'Modifica'
    };
    
    $html_content = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Richiesta Inviata</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #C9A961; color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #C9A961; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
            .message-box { background: #e3f2fd; border: 1px solid #bbdefb; padding: 15px; border-radius: 5px; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>📝 Richiesta Inviata</h1>
                <p>La tua richiesta di modifica è stata ricevuta</p>
            </div>
            <div class='content'>
                <h2>Ciao {$customer_name},</h2>
                <p>Abbiamo ricevuto la tua richiesta di modifica per l'esperienza <strong>{$experience_title}</strong>.</p>
                
                <div class='message-box'>
                    <h3>La tua richiesta:</h3>
                    <p><strong>Tipo:</strong> {$request_type_label}</p>
                    <p><strong>Messaggio:</strong> {$user_message}</p>
                </div>
                
                <h3>Prossimi passi:</h3>
                <ol>
                    <li>Il nostro team esaminerà la tua richiesta</li>
                    <li>Ti contatteremo entro 24-48 ore</li>
                    <li>Riceverai una conferma via email</li>
                </ol>
                
                <p>Nel frattempo, la tua prenotazione originale rimane confermata. Ti terremo aggiornato su ogni sviluppo.</p>
                
                <div style='text-align: center;'>
                    <a href='https://josettasaffirio.com' class='button'>Visita il Nostro Sito</a>
                </div>
            </div>
            <div class='footer'>
                <p>Josetta Saffirio - Località Castelletto, 39 - 12065 Monforte D'Alba (CN)</p>
                <p>Email: info@josettasaffirio.com | Tel: +39 0173787278</p>
            </div>
        </div>
    </body>
    </html>";
    
    $text_content = "
Richiesta Inviata - Josetta Saffirio

Ciao {$customer_name},

Abbiamo ricevuto la tua richiesta di modifica per l'esperienza {$experience_title}.

La tua richiesta:
- Tipo: {$request_type_label}
- Messaggio: {$user_message}

Prossimi passi:
1. Il nostro team esaminerà la tua richiesta
2. Ti contatteremo entro 24-48 ore
3. Riceverai una conferma via email

Nel frattempo, la tua prenotazione originale rimane confermata. Ti terremo aggiornato su ogni sviluppo.

Josetta Saffirio
Località Castelletto, 39 - 12065 Monforte D'Alba (CN)
Email: info@josettasaffirio.com
Tel: +39 0173787278";

    try {
        // Carica il sistema email esistente
        require_once BASEPATH . '/src/email/EmailManager.php';
        
        // Crea istanza EmailManager
        $emailManager = new EmailManager();
        
        // Invia email usando il nuovo metodo pubblico
        $result = $emailManager->sendCustomEmail(
            $email, 
            $subject, 
            $html_content, 
            $text_content, 
            ['priority' => 1]
        );
        
        if ($result) {
            error_log("Email di conferma richiesta inviata con successo a: {$email}");
        } else {
            error_log("Errore nell'invio dell'email di conferma a: {$email}");
        }
        
    } catch (Exception $e) {
        error_log("Errore nel sistema email per conferma richiesta: " . $e->getMessage());
    }
}
?>

<?php include BASEPATH . '/public/templates/footer.php'; ?>
