<?php
/**
 * CRM Viti - Le Mie Esperienze
 * 
 * Pagina per gestire le esperienze prenotate dall'utente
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

// Verifica autenticazione
require_login('login.php');
$current_user = get_current_user_data();
$user_id = $current_user['id'];

// Gestione cancellazione rimossa - ora gestita tramite richieste di modifica

// Filtri
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

// Ottiene le esperienze dell'utente
$upcoming_experiences = get_user_upcoming_experiences($user_id);
$all_experiences = get_user_experience_bookings($user_id);

// Ottiene le richieste di modifica attive dell'utente e le mappa per booking_id
$active_modification_requests = [];
$requests_sql = "SELECT bmr.*, e.title as experience_title, eb.booking_date, eb.booking_time, eb.booking_number 
                 FROM booking_modification_requests bmr
                 JOIN experience_bookings eb ON bmr.booking_id = eb.id
                 JOIN events e ON eb.event_id = e.id
                 WHERE bmr.user_id = $user_id 
                 AND bmr.status IN ('pending', 'approved')
                 ORDER BY bmr.created_at DESC";
$requests_result = db_query($requests_sql);
if ($requests_result && $requests_result->num_rows > 0) {
    while ($request = $requests_result->fetch_assoc()) {
        $active_modification_requests[$request['booking_id']] = $request;
    }
}

// Funzione per ottenere i dati aggiornati di una prenotazione
function get_updated_booking_data($booking_id, $active_modification_requests) {
    // Se c'è una richiesta approvata, usa i dati richiesti
    if (isset($active_modification_requests[$booking_id]) && 
        $active_modification_requests[$booking_id]['status'] === 'approved') {
        
        $request = $active_modification_requests[$booking_id];
        
        // Se la richiesta ha nuovi dati, usali
        if ($request['requested_booking_date'] || $request['requested_booking_time'] || $request['requested_guests_count']) {
            return [
                'booking_date' => $request['requested_booking_date'] ?: $request['current_booking_date'],
                'booking_time' => $request['requested_booking_time'] ?: $request['current_booking_time'],
                'guests_count' => $request['requested_guests_count'] ?: $request['current_guests_count'],
                'has_modification' => true,
                'modification_status' => 'approved'
            ];
        }
    }
    
    // Altrimenti usa i dati originali
    return [
        'has_modification' => false,
        'modification_status' => null
    ];
}

// Filtra per tipo se specificato
if (!empty($type_filter)) {
    $all_experiences = array_filter($all_experiences, function($exp) use ($type_filter) {
        return $exp['experience_type'] === $type_filter;
    });
}

$page_title = 'Le Mie Esperienze - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Luxury CSS -->
<link rel="stylesheet" href="css/luxury-experiences.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="css/my-experiences-optimized.css?v=<?php echo time(); ?>" data-priority="high">

<!-- CSS ottimizzato per layout pulito -->
<style>
/* Layout pulito: solo hero + griglia */
.experiences-luxury-section {
    background: linear-gradient(180deg, #F8F6F0 0%, white 100%) !important;
}

/* Hero Desktop - Più alta e con margin-top */
.experiences-hero {
    min-height: 700px !important;
    padding-top: 8rem !important;
}

.hero-title {
    color: white !important;
}

.hero-subtitle {
    color: white !important;
}

/* Media Query Potente per Hero Title Mobile */
@media (max-width: 768px) {
    .experiences-hero .hero-title {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
        margin-bottom: 1.5rem !important;
    }
    
    .experiences-hero .hero-subtitle {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
        margin-bottom: 2rem !important;
    }
    
    .hero-cta-group {
        margin-top: 2rem !important;
    }
    
    .hero-content {
        padding: 0 1.5rem !important;
    }
}

@media (max-width: 480px) {
    .experiences-hero .hero-title {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
        margin-bottom: 1.25rem !important;
    }
    
    .experiences-hero .hero-subtitle {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
        margin-bottom: 1.75rem !important;
    }
    
    .hero-cta-group {
        margin-top: 1.75rem !important;
    }
    
    .hero-content {
        padding: 0 1.25rem !important;
    }
}

/* Hero più compatto su mobile */
@media (max-width: 768px) {
    .experiences-hero {
        min-height: 450px !important;
        padding-top: 9rem !important;
        display: flex !important;
        align-items: flex-start !important;
    }
    
    .hero-luxury-content {
        margin-top: 2rem !important;
    }
    
    .hero-title {
        font-size: 1.8rem !important;
        margin-bottom: 0.5rem !important;
        color: white !important;
    }
    
    .hero-subtitle {
        font-size: 0.9rem !important;
        margin-bottom: 1.25rem !important;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.4;
        color: white !important;
    }
    
    .hero-cta {
        padding: 0.65rem 1.25rem !important;
        font-size: 0.85rem !important;
    }
    
    .hero-cta svg {
        width: 16px !important;
        height: 16px !important;
    }
}

/* Container con padding ottimizzato */
.container {
    padding: 0 1rem !important;
}

@media (max-width: 768px) {
    .container {
        padding: 0 0.75rem !important;
    }
}

/* Stili per pulsanti azioni multiple */
.luxury-card-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.luxury-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    font-size: 0.9rem;
    font-weight: 500;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    flex: 1;
    min-width: 120px;
}

.luxury-btn-primary {
    background: linear-gradient(135deg, #B8860B, #DAA520);
    color: white;
    box-shadow: 0 2px 4px rgba(184, 134, 11, 0.2);
}

.luxury-btn-primary:hover {
    background: linear-gradient(135deg, #DAA520, #B8860B);
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(184, 134, 11, 0.3);
}

.luxury-btn-secondary {
    background: #f8f9fa;
    color: #495057;
    border: 1px solid #dee2e6;
}

.luxury-btn-secondary:hover {
    background: #e9ecef;
    color: #343a40;
    transform: translateY(-1px);
}

/* Stili per Richieste di Modifica */
.modification-requests-section {
    margin: 2rem 0;
    padding: 2rem;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #f5f5f7;
}

.modification-requests-section h3 {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.requests-grid {
    display: grid;
    gap: 1.5rem;
}

.request-card {
    background: #fefefe;
    border: 1px solid #f1f3f4;
    border-radius: 12px;
    padding: 1.5rem;
    transition: all 0.2s ease;
}

.request-card:hover {
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #f1f3f4;
}

.request-type {
    font-weight: 600;
    color: #1d1d1f;
    font-size: 1rem;
}

.request-status .status-badge {
    padding: 0.5rem 1rem;
    border-radius: 8px;
    font-size: 0.85rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge.status-pending {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fbbf24;
}

.status-badge.status-approved {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #10b981;
}

.status-badge.status-rejected {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #ef4444;
}

.status-badge.status-completed {
    background: #dbeafe;
    color: #1e40af;
    border: 1px solid #3b82f6;
}

.request-body h4 {
    font-size: 1.2rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 1rem;
}

.request-details {
    margin-bottom: 1rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f1f3f4;
    font-size: 0.9rem;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row strong {
    color: #999999;
    font-weight: 500;
    min-width: 140px;
}

.admin-response {
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 1rem;
    font-size: 0.9rem;
}

.admin-response strong {
    color: #0369a1;
    display: block;
    margin-bottom: 0.5rem;
}

.request-actions {
    margin-top: 1.5rem;
    text-align: center;
}

.btn-view-request {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background: #C9A961;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.2s ease;
    font-size: 0.9rem;
}

.btn-view-request:hover {
    background: #B8955A;
    transform: translateY(-1px);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

/* Responsive per richieste di modifica */
@media (max-width: 768px) {
    .modification-requests-section {
        padding: 1.5rem;
    }
    
    .request-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    
    .detail-row strong {
        min-width: auto;
    }
}

/* Stili per Richieste di Modifica Integrate nelle Card */
.modification-request-indicator {
    margin-top: 1rem;
    padding: 0.75rem;
    background: #f8f9fa;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.request-status-compact {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.request-status-compact svg {
    color: #6c757d;
}

.request-type-text {
    font-size: 0.85rem;
    font-weight: 500;
    color: #495057;
}

.request-status-badge-compact {
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-badge-compact.status-pending {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fbbf24;
}

.status-badge-compact.status-approved {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #10b981;
}

.status-badge-compact.status-rejected {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #ef4444;
}

.status-badge-compact.status-completed {
    background: #dbeafe;
    color: #1e40af;
    border: 1px solid #3b82f6;
}

/* Stili per Sezione Richieste Compatta */
.modification-requests-section-compact {
    margin: 2rem 0;
    padding: 1.5rem;
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    border: 1px solid #f5f5f7;
}

.modification-requests-section-compact h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 1rem;
}

.requests-grid-compact {
    display: grid;
    gap: 1rem;
}

.request-card-compact {
    background: #fefefe;
    border: 1px solid #f1f3f4;
    border-radius: 12px;
    padding: 1rem;
    transition: all 0.2s ease;
}

.request-card-compact:hover {
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    transform: translateY(-1px);
}

.request-header-compact {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid #f1f3f4;
}

.request-type-compact {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 500;
    color: #1d1d1f;
    font-size: 0.9rem;
}

.request-type-compact svg {
    color: #999999;
}

.request-body-compact h4 {
    font-size: 1rem;
    font-weight: 600;
    color: #1d1d1f;
    margin-bottom: 0.5rem;
}

.request-details-compact {
    display: flex;
    gap: 1rem;
    font-size: 0.8rem;
    color: #999999;
    margin-bottom: 0.75rem;
}

.request-actions-compact {
    text-align: center;
}

.btn-view-request-compact {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: #C9A961;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.2s ease;
    font-size: 0.85rem;
}

.btn-view-request-compact:hover {
    background: #B8955A;
    transform: translateY(-1px);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

/* Responsive per richieste compatte */
@media (max-width: 768px) {
    .modification-requests-section-compact {
        padding: 1rem;
    }
    
    .request-header-compact {
        flex-direction: column;
        gap: 0.5rem;
        text-align: center;
    }
    
    .request-details-compact {
        flex-direction: column;
        gap: 0.25rem;
    }
}

@media (max-width: 480px) {
    .luxury-card-actions {
        flex-direction: column;
    }
    
    .luxury-btn {
        flex: none;
        width: 100%;
    }
}
</style>

<!-- Hero Section -->
<section class="experiences-hero">
    <div class="hero-content">
        <h1 class="hero-title">Le Tue Esperienze</h1>
        <p class="hero-subtitle">Rivivi i momenti speciali trascorsi nelle Langhe, tra degustazioni esclusive e sapori autentici della tradizione piemontese</p>
        <a href="<?php echo BASE_URL; ?>/index_esperienze.php" class="hero-cta">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Prenota Nuova Esperienza
        </a>
    </div>
</section>

<!-- KPI RIMOSSI PER LAYOUT COMPATTO -->

<!-- Main Content -->
<main class="experiences-luxury-section" style="padding-top: 1rem !important; padding-bottom: 2rem !important;">
    <div class="container">
        <!-- Messaggi -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success" style="background: #d1fae5; color: #065f46; padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; border: 1px solid #a7f3d0;">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error" style="background: #fee2e2; color: #991b1b; padding: 1rem 1.5rem; border-radius: 12px; margin-bottom: 2rem; border: 1px solid #fecaca;">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- FILTRI RIMOSSI PER LAYOUT COMPATTO -->

        <!-- HEADER RIMOSSO PER LAYOUT COMPATTO -->

        <?php if (empty($all_experiences)): ?>
            <!-- Luxury Empty State -->
            <div class="luxury-empty-state">
                <div class="luxury-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423L16.5 15.75l.394 1.183a2.25 2.25 0 001.423 1.423L19.5 18.75l-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                    </svg>
                </div>
                <h3 class="luxury-empty-title">Nessuna Esperienza Trovata</h3>
                <p class="luxury-empty-text">
                    Non hai ancora prenotato esperienze nelle Langhe, o non ci sono risultati per i filtri selezionati.<br>
                    Scopri le nostre esperienze uniche e prenota il tuo prossimo momento speciale.
                </p>
                <a href="index_esperienze.php" class="hero-cta">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Prenota la Tua Prima Esperienza
                </a>
            </div>
        <?php else: ?>
            <!-- Luxury Experiences Grid -->
            <div class="luxury-experiences-grid">
                <?php foreach ($all_experiences as $experience): ?>
                    <?php
                    $is_future = strtotime($experience['booking_date'] . ' ' . $experience['booking_time']) > time();
                    $can_cancel = $is_future && $experience['status'] === 'confirmed' && 
                                 strtotime($experience['booking_date'] . ' ' . $experience['booking_time']) > (time() + 24*60*60);
                    ?>
                    <div class="luxury-experience-card fade-in-up">
                        <!-- Card Image with Status Badge -->
                        <div class="luxury-card-image">
                            <span class="card-status-badge status-<?php echo strtolower($experience['status']); ?>">
                                <?php echo ucfirst($experience['status']); ?>
                            </span>
                        </div>

                        <!-- Card Content -->
                        <div class="luxury-card-content">
                            <div class="luxury-card-header">
                                <h3 class="luxury-experience-title"><?php echo htmlspecialchars($experience['title']); ?></h3>
                                <div class="luxury-experience-type"><?php echo htmlspecialchars($experience['experience_type']); ?></div>
                            </div>

                                                        <div class="luxury-experience-details">
                                <div class="luxury-detail-item">
                                    <div class="luxury-detail-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3a1 1 0 011-1h6a1 1 0 011 1v4m-6 0h6m-6 0v4h6V7M5 7h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V9a2 2 0 012-2z" />
                                        </svg>
                                    </div>
                                    <div class="luxury-detail-content">
                                        <div class="luxury-detail-label">Data</div>
                                        <?php 
                                        $updated_data = get_updated_booking_data($experience['id'], $active_modification_requests);
                                        if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved'): 
                                        ?>
                                            <div class="luxury-detail-value">
                                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                                    <?php echo date('d/m/Y', strtotime($experience['booking_date'])); ?>
                                                </span>
                                                <br>
                                                <span style="color: #10B981; font-weight: bold;">
                                                    <?php echo date('d/m/Y', strtotime($updated_data['booking_date'])); ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="luxury-detail-value"><?php echo date('d/m/Y', strtotime($experience['booking_date'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="luxury-detail-item">
                                    <div class="luxury-detail-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div class="luxury-detail-content">
                                        <div class="luxury-detail-label">Orario</div>
                                        <?php 
                                        $updated_data = get_updated_booking_data($experience['id'], $active_modification_requests);
                                        if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved' && $updated_data['booking_time']): 
                                        ?>
                                            <div class="luxury-detail-value">
                                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                                    <?php echo date('H:i', strtotime($experience['booking_time'])); ?>
                                                </span>
                                                <br>
                                                <span style="color: #10B981; font-weight: bold;">
                                                    <?php echo date('H:i', strtotime($updated_data['booking_time'])); ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="luxury-detail-value"><?php echo date('H:i', strtotime($experience['booking_time'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="luxury-detail-item">
                                    <div class="luxury-detail-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z" />
                                        </svg>
                                    </div>
                                    <div class="luxury-detail-content">
                                        <div class="luxury-detail-label">Ospiti</div>
                                        <?php 
                                        $updated_data = get_updated_booking_data($experience['id'], $active_modification_requests);
                                        if ($updated_data['has_modification'] && $updated_data['modification_status'] === 'approved' && $updated_data['guests_count']): 
                                        ?>
                                            <div class="luxury-detail-value">
                                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                                    <?php echo $experience['guests_count']; ?> <?php echo $experience['guests_count'] > 1 ? 'persone' : 'persona'; ?>
                                                </span>
                                                <br>
                                                <span style="color: #10B981; font-weight: bold;">
                                                    <?php echo $updated_data['guests_count']; ?> <?php echo $updated_data['guests_count'] > 1 ? 'persone' : 'persona'; ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="luxury-detail-value"><?php echo $experience['guests_count']; ?> <?php echo $experience['guests_count'] > 1 ? 'persone' : 'persona'; ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="luxury-detail-item">
                                    <div class="luxury-detail-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
                                        </svg>
                                    </div>
                                    <div class="luxury-detail-content">
                                        <div class="luxury-detail-label">Totale</div>
                                        <div class="luxury-detail-value">
                                            <?php if (!empty($experience['coupon_code']) && $experience['coupon_discount_amount'] > 0): ?>
                                                <span style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                                    €<?php echo number_format($experience['total_amount'], 2); ?>
                                                </span>
                                                <br>
                                                <span style="color: #10B981; font-weight: bold;">
                                                    €<?php echo number_format($experience['final_amount'], 2); ?>
                                                </span>
                                                <div style="font-size: 0.8em; color: #059669; margin-top: 2px;">
                                                    Sconto <?php echo $experience['coupon_code']; ?>
                                                </div>
                                            <?php else: ?>
                                                €<?php echo number_format($experience['total_amount'], 2); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="luxury-detail-item">
                                    <div class="luxury-detail-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                        </svg>
                                    </div>
                                    <div class="luxury-detail-content">
                                        <div class="luxury-detail-label">Prenotazione</div>
                                        <div class="luxury-detail-value"><?php echo htmlspecialchars($experience['booking_number']); ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="luxury-card-actions">
                                <a href="experience-booking-detail.php?id=<?php echo $experience['id']; ?>" 
                                   class="luxury-btn luxury-btn-secondary">Vedi Dettagli</a>
                                <?php if ($is_future && $experience['status'] === 'confirmed'): ?>
                                    <a href="modify-booking.php?id=<?php echo $experience['id']; ?>" 
                                       class="luxury-btn luxury-btn-primary">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 6px;">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                        Modifica Esperienza
                                    </a>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (isset($active_modification_requests[$experience['id']])): ?>
                                <?php $request = $active_modification_requests[$experience['id']]; ?>
                                <div class="modification-request-indicator">
                                    <div class="request-status-compact">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <?php if ($request['request_type'] === 'cancel_booking'): ?>
                                                <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                                            <?php elseif ($request['request_type'] === 'modify_date'): ?>
                                                <path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/>
                                            <?php elseif ($request['request_type'] === 'modify_guests'): ?>
                                                <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8z"/>
                                            <?php else: ?>
                                                <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            <?php endif; ?>
                                        </svg>
                                        <span class="request-type-text">
                                            <?php 
                                            $request_type_labels = [
                                                'cancel_booking' => 'Cancellazione',
                                                'modify_date' => 'Modifica Data',
                                                'modify_guests' => 'Modifica Ospiti',
                                                'other' => 'Modifica'
                                            ];
                                            echo $request_type_labels[$request['request_type']] ?? 'Modifica';
                                            ?>
                                        </span>
                                    </div>
                                    <div class="request-status-badge-compact status-<?php echo $request['status']; ?>">
                                        <?php 
                                        $status_labels = [
                                            'pending' => 'In Elaborazione',
                                            'approved' => 'Approvata',
                                            'rejected' => 'Rifiutata',
                                            'completed' => 'Completata'
                                        ];
                                        echo $status_labels[$request['status']] ?? 'In Elaborazione';
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Richieste di modifica attive (stile compatto) -->
            <?php if (!empty($active_modification_requests)): ?>
            <section class="modification-requests-section-compact">
                <h3>Richieste di Modifica Attive</h3>
                <div class="requests-grid-compact">
                    <?php foreach ($active_modification_requests as $request): ?>
                        <div class="request-card-compact">
                            <div class="request-header-compact">
                                <div class="request-type-compact">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <?php if ($request['request_type'] === 'cancel_booking'): ?>
                                            <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                                        <?php elseif ($request['request_type'] === 'modify_date'): ?>
                                            <path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/>
                                        <?php elseif ($request['request_type'] === 'modify_guests'): ?>
                                            <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8z"/>
                                        <?php else: ?>
                                            <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        <?php endif; ?>
                                    </svg>
                                    <span>
                                        <?php 
                                        $request_type_labels = [
                                            'cancel_booking' => 'Cancellazione',
                                            'modify_date' => 'Modifica Data/Orario',
                                            'modify_guests' => 'Modifica Ospiti',
                                            'other' => 'Modifica'
                                        ];
                                        echo $request_type_labels[$request['request_type']] ?? 'Modifica';
                                        ?>
                                    </span>
                                </div>
                                <div class="request-status-compact">
                                    <span class="status-badge-compact status-<?php echo $request['status']; ?>">
                                        <?php 
                                        $status_labels = [
                                            'pending' => 'In Elaborazione',
                                            'approved' => 'Approvata',
                                            'rejected' => 'Rifiutata',
                                            'completed' => 'Completata'
                                        ];
                                        echo $status_labels[$request['status']] ?? 'In Elaborazione';
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div class="request-body-compact">
                                <h4><?php echo htmlspecialchars($request['experience_title']); ?></h4>
                                <div class="request-details-compact">
                                    <span>Prenotazione #<?php echo htmlspecialchars($request['booking_number']); ?></span>
                                    <span>Richiesta: <?php echo date('d/m/Y', strtotime($request['created_at'])); ?></span>
                            </div>
                        </div>
                            <div class="request-actions-compact">
                                <a href="modify-booking.php?id=<?php echo $request['booking_id']; ?>" class="btn-view-request-compact">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    Dettagli
                                </a>
                            </div>
                    </div>
                <?php endforeach; ?>
            </div>
            </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php include BASEPATH . '/public/templates/footer.php'; ?> 