<?php
/**
 * CRM Viti - Pagina Esperienza (Step Organization)
 * 
 * Esperienza immersiva e narrativa per la prenotazione delle esperienze
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/experiences.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Recupera l'ID o slug dell'esperienza
$experience_id = $_GET['id'] ?? $_GET['slug'] ?? null;

if (!$experience_id) {
    header('Location: index_esperienze.php');
    exit;
}

// Recupera i dati dell'esperienza
$experience = get_experience_by_id_or_slug($experience_id);

if (!$experience) {
    header('Location: index_esperienze.php?error=not_found');
    exit;
}

// AGGIORNATO: Carica time slots dinamici dal calendario admin
// Ottiene gli orari realmente programmati per questa esperienza
$time_slots = get_experience_time_slots($experience_id);

// Se non ci sono slot programmati, reindirizza all'index con messaggio
if (empty($time_slots)) {
    $_SESSION['experience_error'] = 'Questa esperienza non è attualmente disponibile per la prenotazione.';
    header('Location: index_esperienze.php?error=not_available');
    exit;
}

// Gestione multilingua
$available_languages = [];
if (!empty($experience['languages'])) {
    $available_languages = is_array($experience['languages']) ? $experience['languages'] : json_decode($experience['languages'], true);
}
if (empty($available_languages)) {
    $available_languages = ['it']; // Default italiano
}

// Determina la lingua corrente dalla query string o default
$current_language = $_GET['lang'] ?? 'it';
if (!in_array($current_language, $available_languages)) {
    $current_language = 'it';
}

// Carica i contenuti nella lingua corrente
$display_title = $experience['title'];
$display_description = $experience['description'];
$display_short_description = $experience['short_description'] ?? '';

if ($current_language !== 'it') {
    $title_field = 'title_' . $current_language;
    $desc_field = 'description_' . $current_language;
    $short_desc_field = 'short_description_' . $current_language;
    
    if (!empty($experience[$title_field])) {
        $display_title = $experience[$title_field];
    }
    if (!empty($experience[$desc_field])) {
        $display_description = $experience[$desc_field];
    }
    if (!empty($experience[$short_desc_field])) {
        $display_short_description = $experience[$short_desc_field];
    }
}

// Flag per mostrare il toggle bilingue
$show_language_toggle = count($available_languages) > 1;

$page_title = $experience['title'] . ' - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<link rel="stylesheet" href="css/luxury-experience.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/light.css">

<style>
/**
 * Luxury Experience CSS
 */
:root {
    --luxury-gold: #C9A961;
    --luxury-dark: #0D0D0D;
    --luxury-cream: #F8F6F0;
    --luxury-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    --luxury-text: #2C2C2C;
    --luxury-light: rgba(255, 255, 255, 0.95);
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.luxury-experience {
    background: linear-gradient(to bottom, var(--luxury-dark), #1a1a1a);
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

.luxury-experience::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
        radial-gradient(circle at 20% 50%, var(--luxury-gold) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, var(--luxury-gold) 0%, transparent 50%),
        radial-gradient(circle at 40% 80%, var(--luxury-gold) 0%, transparent 50%);
    opacity: 0.03;
    pointer-events: none;
}

/* Hero Section */
.experience-hero {
    height: 100vh;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(
        rgba(0, 0, 0, 0.4), 
        rgba(0, 0, 0, 0.6)
    ), url('images/esperienze.avif');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
}

.hero-content {
    text-align: center;
    max-width: 800px;
    padding: 2rem;
    position: relative;
    z-index: 2;
}

.experience-category {
    color: var(--luxury-gold);
    font-size: 0.9rem;
    font-weight: 600;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 1rem;
    opacity: 0;
    animation: fadeInUp 1s ease 0.2s forwards;
}

.hero-title {
    font-family: 'Playfair Display', serif;
    font-size: 4rem;
    font-weight: 300;
    color: white;
    margin-bottom: 1.5rem;
    line-height: 1.2;
    opacity: 0;
    animation: fadeInUp 1s ease 0.4s forwards;
}

.hero-subtitle {
    font-size: 1.3rem;
    color: rgba(255, 255, 255, 0.9);
    line-height: 1.6;
    margin-bottom: 3rem;
    font-weight: 300;
    opacity: 0;
    animation: fadeInUp 1s ease 0.6s forwards;
}

.hero-details {
    display: flex;
    justify-content: center;
    gap: 3rem;
    margin-bottom: 3rem;
    opacity: 0;
    animation: fadeInUp 1s ease 0.8s forwards;
}

.detail-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    color: white;
}

.detail-icon {
    width: 24px;
    height: 24px;
    color: var(--luxury-gold);
    margin-bottom: 0.5rem;
}

.detail-text {
    font-size: 0.9rem;
    font-weight: 500;
}

.cta-primary {
    display: inline-flex;
    align-items: center;
    gap: 1rem;
    background: var(--luxury-gold);
    color: var(--luxury-dark);
    padding: 1.2rem 2.5rem;
    border-radius: 0;
    border: none;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    transition: all 0.4s ease;
    position: relative;
    overflow: hidden;
    text-decoration: none;
    box-shadow: 0 8px 25px rgba(201, 169, 97, 0.3);
    opacity: 0;
    animation: fadeInUp 1s ease 1s forwards;
}

.cta-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s ease;
}

.cta-primary:hover::before {
    left: 100%;
}

.cta-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(201, 169, 97, 0.4);
    color: var(--luxury-dark);
    text-decoration: none;
}

/* Language Toggle - Apple Style */
.language-toggle {
    position: absolute;
    top: 2rem;
    right: 2rem;
    display: flex;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 25px;
    padding: 4px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
}

.lang-btn {
    padding: 8px 16px;
    border-radius: 20px;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    position: relative;
    overflow: hidden;
}

.lang-btn:hover {
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
}

.lang-btn.active {
    background: rgba(255, 255, 255, 0.2);
    color: white;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.lang-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
    transition: left 0.6s ease;
}

.lang-btn:hover::before {
    left: 100%;
}

@media (max-width: 768px) {
    .language-toggle {
        position: static;
        margin-bottom: 2rem;
        justify-content: center;
    }
}

/* Story Section */
.experience-story {
    padding: 8rem 0;
    background: var(--luxury-cream);
    position: relative;
}

.story-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.story-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6rem;
    align-items: center;
}

.story-content h2 {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    color: var(--luxury-text);
    margin-bottom: 2rem;
    font-weight: 300;
    line-height: 1.3;
}

.story-description {
    font-size: 1.1rem;
    line-height: 1.8;
    color: var(--luxury-text);
    margin-bottom: 2rem;
    opacity: 0.9;
}

.story-highlights {
    list-style: none;
    padding: 0;
}

.story-highlights li {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
    font-size: 1rem;
    color: var(--luxury-text);
}

.story-highlights li::before {
    content: '✦';
    color: var(--luxury-gold);
    font-size: 1.2rem;
    margin-right: 1rem;
}

.story-image {
    position: relative;
    border-radius: 0;
    overflow: hidden;
    box-shadow: var(--luxury-shadow);
}

.story-image img {
    width: 100%;
    height: 500px;
    object-fit: cover;
}

/* Step-specific enhancements */
.step-booking {
    background: var(--luxury-dark);
    padding: 4rem 0;
    position: relative;
}

.step-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 2rem;
}

.step-progress {
    display: flex;
    justify-content: center;
    margin-bottom: 3rem;
    position: relative;
}

.step-progress::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 10%;
    right: 10%;
    height: 2px;
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-50%);
}

.progress-line {
    position: absolute;
    top: 50%;
    left: 10%;
    height: 2px;
    background: var(--luxury-gold);
    transform: translateY(-50%);
    transition: width 0.6s ease;
}

.step-item {
    background: var(--luxury-dark);
    color: white;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    border: 2px solid rgba(255, 255, 255, 0.2);
    position: relative;
    z-index: 2;
    transition: all 0.3s ease;
}

.step-item.active {
    border-color: var(--luxury-gold);
    background: var(--luxury-gold);
    color: var(--luxury-dark);
}

.step-item.completed {
    border-color: var(--luxury-gold);
    background: var(--luxury-gold);
    color: var(--luxury-dark);
}

.step-panel {
    display: none;
    background: var(--luxury-light);
    border-radius: 16px;
    padding: 3rem;
    box-shadow: var(--luxury-shadow);
    min-height: 500px;
}

.step-panel.active {
    display: block;
    animation: fadeInUp 0.5s ease;
}

.step-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    font-weight: 300;
    text-align: center;
}

.step-subtitle {
    text-align: center;
    color: #666;
    margin-bottom: 2rem;
    font-size: 1.1rem;
}

.step-content {
    max-width: 500px;
    margin: 0 auto;
}

.step-navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 1px solid #eee;
}

.btn-step {
    padding: 1rem 2rem;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.9rem;
}

.btn-primary {
    background: var(--luxury-gold);
    color: var(--luxury-dark);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(201, 169, 97, 0.4);
}

.btn-primary:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.btn-secondary {
    background: transparent;
    color: #666;
    border: 2px solid #e0e0e0;
}

.btn-secondary:hover {
    border-color: var(--luxury-gold);
    color: var(--luxury-text);
}

/* Guest selector enhanced */
.guest-selector {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 2rem;
    margin: 2rem 0;
    padding: 2rem;
    background: #f8f8f8;
    border-radius: 12px;
}

.guest-controls {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.guest-btn {
    width: 50px;
    height: 50px;
    border: none;
    border-radius: 50%;
    background: var(--luxury-gold);
    color: var(--luxury-dark);
    font-size: 1.5rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.guest-btn:hover {
    transform: scale(1.1);
}

.guest-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.guest-count {
    font-size: 2rem;
    font-weight: 600;
    color: var(--luxury-text);
    min-width: 60px;
    text-align: center;
}

/* Date/Time styling */
.datetime-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin: 2rem 0;
}

.time-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.time-option {
    padding: 1rem;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
}

.time-option:hover {
    border-color: var(--luxury-gold);
}

.time-option.selected {
    border-color: var(--luxury-gold);
    background: var(--luxury-gold);
    color: var(--luxury-dark);
}

@media (max-width: 768px) {
    .datetime-grid {
        grid-template-columns: 1fr;
    }
    
    .step-progress {
        margin: 0 1rem 3rem;
    }
    
    .guest-selector {
        flex-direction: column;
        gap: 1rem;
    }
}
</style>

<div class="luxury-experience">
    <!-- Hero Section -->
    <section class="experience-hero">
        <div class="hero-content">
            <?php if ($show_language_toggle): ?>
            <!-- Language Toggle -->
            <div class="language-toggle">
                <?php foreach ($available_languages as $lang): ?>
                    <?php 
                    $lang_names = [
                        'it' => 'Italiano',
                        'en' => 'English',
                        'fr' => 'Français',
                        'de' => 'Deutsch'
                    ];
                    $lang_name = $lang_names[$lang] ?? strtoupper($lang);
                    $is_active = $lang === $current_language;
                    $toggle_url = '?id=' . $experience['id'] . '&lang=' . $lang;
                    ?>
                    <a href="<?php echo $toggle_url; ?>" 
                       class="lang-btn <?php echo $is_active ? 'active' : ''; ?>"
                       data-lang="<?php echo $lang; ?>">
                        <?php echo $lang_name; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <div class="experience-category"><?php echo ucfirst($experience['experience_type']); ?></div>
            <h1 class="hero-title"><?php echo htmlspecialchars($display_title); ?></h1>
            <p class="hero-subtitle"><?php echo htmlspecialchars($display_description); ?></p>
            
            <div class="hero-details">
                <div class="detail-item">
                    <svg class="detail-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="detail-text"><?php echo ($experience['duration_hours'] * 60); ?> minuti</div>
                </div>
                
                <div class="detail-item">
                    <svg class="detail-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <div class="detail-text"><?php echo $experience['min_guests']; ?>-<?php echo $experience['max_guests']; ?> ospiti</div>
                </div>
                
                <div class="detail-item">
                    <svg class="detail-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                    </svg>
                    <div class="detail-text">€<?php echo number_format($experience['price'], 0); ?> a persona</div>
                </div>
            </div>
            
            <a href="#booking" class="cta-primary">
                <span>Prenota Ora</span>
            </a>
        </div>
    </section>

    <!-- Story Section -->
    <section class="experience-story">
        <div class="story-container">
            <div class="story-grid">
                <div class="story-content">
                    <h2>Un Viaggio nei Sapori delle Langhe</h2>
                    <p class="story-description">
                        Ogni sorso racconta una storia. La nostra cantina, immersa nel cuore delle Langhe UNESCO, 
                        custodisce tradizioni secolari che si tramandano di generazione in generazione.
                    </p>
                    
                    <ul class="story-highlights">
                        <li>Degustazione guidata da sommelier esperti</li>
                        <li>Visita esclusiva alle cantine sotterranee</li>
                        <li>Abbinamenti con prodotti tipici</li>
                        <li>Vista panoramica sui vigneti UNESCO</li>
                    </ul>
                </div>
                
                <div class="story-image">
                    <img src="images/terre.avif" alt="Cantina">
                </div>
            </div>
        </div>
    </section>

    <!-- Step Booking Section -->
    <section class="step-booking" id="booking">
        <div class="step-container">
            <!-- Step Progress -->
            <div class="step-progress">
                <div class="progress-line" style="width: 0%"></div>
                <div class="step-item active" data-step="1">1</div>
                <div class="step-item" data-step="2">2</div>
                <div class="step-item" data-step="3">3</div>
            </div>

            <form id="step-form" method="POST" action="prenota-steps.php">
                <!-- Hidden Fields -->
                <input type="hidden" name="experience_id" value="<?php echo $experience['id']; ?>">
                <input type="hidden" name="experience_price" value="<?php echo $experience['price']; ?>">
                <input type="hidden" name="min_guests" value="<?php echo $experience['min_guests']; ?>">
                <input type="hidden" name="max_guests" value="<?php echo $experience['max_guests']; ?>">
                <input type="hidden" id="hidden-guests" name="guests" value="<?php echo $experience['min_guests']; ?>">
                <input type="hidden" id="hidden-date" name="booking_date" value="">
                <input type="hidden" id="hidden-time" name="booking_time" value="">

                <!-- Step 1: Ospiti, Data e Ora -->
                <div id="step-1" class="step-panel active">
                    <h2 class="step-title">Seleziona Ospiti e Data</h2>
                    <p class="step-subtitle">Quante persone parteciperanno e quando?</p>
                    
                    <div class="step-content">
                        <!-- Guest Selector -->
                        <div class="guest-selector">
                            <span style="font-weight: 600; color: var(--luxury-text);">Numero di ospiti:</span>
                            <div class="guest-controls">
                                <button type="button" id="guest-minus" class="guest-btn">−</button>
                                <span id="guest-display" class="guest-count"><?php echo $experience['min_guests']; ?></span>
                                <button type="button" id="guest-plus" class="guest-btn">+</button>
                            </div>
                        </div>

                        <!-- Date and Time -->
                        <div class="datetime-grid">
                            <div class="form-group">
                                <label class="form-label">Data</label>
                                <input type="text" id="date-picker" class="form-control" placeholder="Seleziona data" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Orario</label>
                                <div class="time-grid" id="time-slots">
                                    <div class="time-placeholder">
                                        Seleziona prima una data per vedere gli orari disponibili
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="step-navigation">
                        <div></div>
                        <button type="button" id="next-1" class="btn-step btn-primary" disabled>Continua</button>
                    </div>
                </div>

                <!-- Step 2: Dati Anagrafici -->
                <div id="step-2" class="step-panel">
                    <h2 class="step-title">I Tuoi Dati</h2>
                    <p class="step-subtitle">Inserisci le informazioni per la prenotazione</p>
                    
                    <div class="step-content">
                        <div class="form-group">
                            <label class="form-label">Nome e Cognome</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Il tuo nome completo" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@esempio.it" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Telefono</label>
                            <input type="tel" name="phone" class="form-control" placeholder="+39 123 456 7890" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Note aggiuntive (opzionale)</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Eventuali richieste speciali..."></textarea>
                        </div>
                    </div>
                    
                    <div class="step-navigation">
                        <button type="button" id="prev-2" class="btn-step btn-secondary">Indietro</button>
                        <button type="button" id="next-2" class="btn-step btn-primary" disabled>Continua</button>
                    </div>
                </div>

                <!-- Step 3: Conferma e "Pagamento" -->
                <div id="step-3" class="step-panel">
                    <h2 class="step-title">Conferma Prenotazione</h2>
                    <p class="step-subtitle">Verifica i dettagli e conferma</p>
                    
                    <div class="step-content">
                        <div class="booking-summary" style="background: #f8f8f8; padding: 2rem; border-radius: 12px; margin-bottom: 2rem;">
                            <h3 style="margin-bottom: 1rem; color: var(--luxury-text);">Riepilogo</h3>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                <span>Esperienza:</span>
                                <span><?php echo htmlspecialchars($experience['title']); ?></span>
                            </div>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                <span>Data:</span>
                                <span id="summary-date">-</span>
                            </div>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                <span>Orario:</span>
                                <span id="summary-time">-</span>
                            </div>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                <span>Ospiti:</span>
                                <span id="summary-guests"><?php echo $experience['min_guests']; ?> person<?php echo $experience['min_guests'] > 1 ? 'e' : 'a'; ?></span>
                            </div>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 1rem 0; font-weight: 600; font-size: 1.1rem; color: var(--luxury-text);">
                                <span>Totale:</span>
                                <span id="summary-total">€<?php echo number_format($experience['price'] * $experience['min_guests'], 0); ?></span>
                            </div>
                        </div>
                        
                        <div style="text-align: center; color: #666; margin-bottom: 2rem;">
                            <p>💳 <strong>Pagamento sicuro</strong></p>
                            <p>Il pagamento verrà elaborato al momento della visita</p>
                        </div>
                    </div>
                    
                    <div class="step-navigation">
                        <button type="button" id="prev-3" class="btn-step btn-secondary">Indietro</button>
                        <button type="submit" class="btn-step btn-primary">Conferma Prenotazione</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/it.js"></script>
<script src="js/step-booking.js"></script>

<?php include BASEPATH . '/public/templates/footer.php'; ?> 