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
require_once BASEPATH . '/src/events.php';
require_once BASEPATH . '/admin/models/EventModel.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è loggato e recupera i suoi dati
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Recupera l'ID o slug dell'esperienza
$experience_id = $_GET['id'] ?? $_GET['slug'] ?? null;

if (!$experience_id) {
    header('Location: index_esperienze.php');
    exit;
}

// Verifica se è una preview dall'admin
$is_preview = isset($_GET['preview']) && $_GET['preview'] == '1';

// Recupera i dati dell'esperienza
// Se è una preview, non controllare is_active per permettere la visualizzazione
if ($is_preview) {
    // Query diretta senza filtro is_active per la preview
    if (is_numeric($experience_id)) {
        $experience_id = (int)$experience_id;
        $sql = "SELECT * FROM events WHERE id = $experience_id";
        $experience = db_fetch_assoc($sql);
    } else {
        $slug = db_escape($experience_id);
        $sql = "SELECT * FROM events WHERE slug = '$slug'";
        $experience = db_fetch_assoc($sql);
    }
} else {
    $experience = get_experience_by_id_or_slug($experience_id);
}

if (!$experience) {
    header('Location: index_esperienze.php?error=not_found');
    exit;
}

// Ottieni le immagini dell'esperienza usando le nuove funzioni helper
$experience_images = get_event_images($experience['id']);
$main_image = $experience_images['main'] ?? null;
$hero_image = $experience_images['hero'] ?? null;
$gallery_images = $experience_images['gallery'] ?? [];

// Debug immagini
error_log('📸 esperienza.php - ID esperienza: ' . $experience['id']);
error_log('📸 esperienza.php - hero_image_path dal DB: ' . ($experience['hero_image_path'] ?? 'NON_PRESENTE'));
error_log('📸 esperienza.php - hero_image restituita: ' . ($hero_image ?? 'NULL'));

// Debug dei valori dell'esperienza
error_log('DEBUG EXPERIENCE ID: ' . $experience['id']);
error_log('DEBUG CHILD PRICE: ' . ($experience['child_price'] ?? 'NULL'));
error_log('DEBUG TEEN PRICE: ' . ($experience['teen_price'] ?? 'NULL'));
error_log('DEBUG CHILD PRICE TYPE: ' . gettype($experience['child_price']));
error_log('DEBUG TEEN PRICE TYPE: ' . gettype($experience['teen_price']));

// AGGIORNATO: Carica time slots dinamici dal calendario admin
// Ottiene gli orari realmente programmati per questa esperienza
$time_slots = get_experience_time_slots($experience_id);

// Se non ci sono slot programmati, reindirizza all'index con messaggio
// MA: se è una preview dall'admin, mostra comunque la pagina
if (empty($time_slots) && !$is_preview) {
    $_SESSION['experience_error'] = 'Questa esperienza non è attualmente disponibile per la prenotazione.';
    header('Location: index_esperienze.php?error=not_available');
    exit;
}

// Se è una preview, crea slot fittizi per permettere la visualizzazione
if ($is_preview && empty($time_slots)) {
    $time_slots = [
        [
            'date' => date('Y-m-d', strtotime('+7 days')),
            'time' => '10:00',
            'available_slots' => 1,
            'is_preview' => true
        ]
    ];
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
$display_subtitle = $experience['subtitle'] ?? '';
$display_slogan = $experience['slogan'] ?? '';
$display_description = $experience['description'];
$display_short_description = $experience['short_description'] ?? '';

if ($current_language !== 'it') {
    $title_field = 'title_' . $current_language;
    $subtitle_field = 'subtitle_' . $current_language;
    $slogan_field = 'slogan_' . $current_language;
    $desc_field = 'description_' . $current_language;
    $short_desc_field = 'short_description_' . $current_language;
    
    if (!empty($experience[$title_field])) {
        $display_title = $experience[$title_field];
    }
    if (!empty($experience[$subtitle_field])) {
        $display_subtitle = $experience[$subtitle_field];
    }
    if (!empty($experience[$slogan_field])) {
        $display_slogan = $experience[$slogan_field];
    }
    if (!empty($experience[$desc_field])) {
        $display_description = $experience[$desc_field];
    }
    if (!empty($experience[$short_desc_field])) {
        $display_short_description = $experience[$short_desc_field];
    }
}

// Pulisci il contenuto HTML non renderizzato
function clean_html_content($content, $preserve_newlines = false) {
    if (empty($content)) {
        return '';
    }
    
    // Prima rimuovi tutto il contenuto SVG che contiene il testo disordinato
    $content = preg_replace('/<svg[^>]*>.*?<\/svg>/s', '', $content);
    $content = preg_replace('/<text[^>]*>.*?<\/text>/s', '', $content);
    $content = preg_replace('/<div[^>]*>.*?<\/div>/s', '', $content);
    $content = preg_replace('/<g[^>]*>.*?<\/g>/s', '', $content);
    $content = preg_replace('/<path[^>]*>/s', '', $content);
    $content = preg_replace('/<rect[^>]*>/s', '', $content);
    $content = preg_replace('/<circle[^>]*>/s', '', $content);
    $content = preg_replace('/<polygon[^>]*>/s', '', $content);
    $content = preg_replace('/<line[^>]*>/s', '', $content);
    $content = preg_replace('/<ellipse[^>]*>/s', '', $content);
    
    // Rimuovi attributi SVG specifici che potrebbero contenere testo
    $content = preg_replace('/\s*direction="[^"]*"/', '', $content);
    $content = preg_replace('/\s*height="[^"]*"/', '', $content);
    $content = preg_replace('/\s*lengthadjust="[^"]*"/', '', $content);
    $content = preg_replace('/\s*textlength="[^"]*"/', '', $content);
    $content = preg_replace('/\s*x="[^"]*"/', '', $content);
    $content = preg_replace('/\s*y="[^"]*"/', '', $content);
    $content = preg_replace('/\s*data-test="[^"]*"/', '', $content);
    
    // Rimuovi stili inline che potrebbero contenere testo
    $content = preg_replace('/\s*style="[^"]*"/', '', $content);
    
    // Rimuovi qualsiasi contenuto che sembra essere HTML non renderizzato
    $content = preg_replace('/<[^>]*>/', '', $content);
    
    // Rimuovi caratteri di controllo e simboli strani (ma preserva newline se richiesto)
    if ($preserve_newlines) {
        $content = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', $content); // Mantiene \n (0x0A)
    } else {
        $content = preg_replace('/[\x00-\x1F\x7F]/', '', $content);
    }
    
    // Rimuovi testo specifico che appare disordinato (basato sull'immagine)
    $content = preg_replace('/Attimi che restano.*?BAROLO.*?Saffirio.*?/s', '', $content);
    $content = preg_replace('/esperienza.*?esclusiva.*?che percorre.*?/s', '', $content);
    $content = preg_replace('/per comprendere.*?come il tempo.*?/s', '', $content);
    
    if ($preserve_newlines) {
        // Per i campi che devono preservare i newline, rimuovi solo spazi multipli ma mantieni i newline
        $content = preg_replace('/[ \t]+/', ' ', $content); // Rimuovi solo spazi e tab, non newline
        $content = preg_replace('/\n\s*\n/', "\n", $content); // Rimuovi righe vuote multiple
    } else {
        // Rimuovi spazi multipli e newline
        $content = preg_replace('/\s+/', ' ', $content);
    }
    
    $content = trim($content);
    
    // Se il contenuto è vuoto dopo la pulizia, usa un testo di fallback
    if (empty($content)) {
        return 'Descrizione dell\'esperienza non disponibile.';
    }
    
    return $content;
}

// Applica la pulizia ai contenuti
$display_title = clean_html_content($display_title);
$display_subtitle = clean_html_content($display_subtitle);
$display_slogan = clean_html_content($display_slogan);
$display_description = clean_html_content($display_description);
$display_short_description = clean_html_content($display_short_description);

// Flag per mostrare il toggle bilingue
$show_language_toggle = count($available_languages) > 1;

$page_title = $experience['title'] . ' - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Google Fonts per Josetta Saffirio Design System -->
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">

<link rel="stylesheet" href="css/josetta-design-system.css?v=1.0.1">
<link rel="stylesheet" href="css/luxury-experience.css">
<link rel="stylesheet" href="css/robust-booking-additions.css?v=<?php echo filemtime('css/robust-booking-additions.css'); ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/light.css">
<style>
/* Fix posizionamento calendario Flatpickr */
.flatpickr-calendar {
    position: absolute !important;
    z-index: 9999 !important;
}

.dropdown-container {
    position: relative !important;
}

.dropdown-container .flatpickr-calendar {
    top: calc(100% + 2px) !important;
    left: 0 !important;
    right: auto !important;
    bottom: auto !important;
}

/* Override per mobile - centra sempre il calendario */
@media (max-width: 768px) {
    .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 320px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
    
    .dropdown-container .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 320px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
}

/* Stili per i nuovi campi */
.form-help {
    display: block;
    margin-top: 5px;
    color: #666;
    font-size: 0.85rem;
    line-height: 1.4;
}

.form-group textarea[name="shipping_address"] {
    resize: vertical;
    min-height: 60px;
}

/* Custom Booking Section */
.custom-booking-section {
    background: linear-gradient(135deg, var(--luxury-light) 0%, #F0F0F0 100%);
    padding: 3rem 0;
    border-top: 1px solid #E5E5E5;
}

/* Mobile: Allarga il background beige del form */
@media (max-width: 768px) {
    .custom-booking-section {
        padding: 2rem 0;
        margin: 0 -2rem;
        padding-left: 2rem;
        padding-right: 2rem;
        width: calc(100% + 4rem);
        position: relative;
        left: 0;
        right: 0;
    }
    
    /* Assicura che il contenitore padre non limiti l'espansione */
    .luxury-experience {
        overflow-x: hidden;
    }
}

.custom-booking-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
    max-width: 800px;
    margin: 0 auto;
}

.custom-booking-text h3 { 
    font-size: 1.4rem;
    font-weight: 600;
    color: var(--luxury-dark);
    margin: 0 0 0.5rem 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.custom-booking-text p {
    font-size: 1rem;
    color: var(--luxury-text);
    margin: 0;
    line-height: 1.5;
}

.custom-booking-link {
    display: inline-block;
    padding: 1rem 2rem;
    background: var(--luxury-gold);
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.custom-booking-link:hover {
    background: var(--luxury-accent);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(163, 144, 103, 0.3);
    color: white;
}

/* Responsive */
@media (max-width: 768px) {
    .custom-booking-content {
        flex-direction: column;
        text-align: center;
        gap: 1.5rem;
    }
    
    .custom-booking-text h3 {
        font-size: 1.2rem;
    }
    
    .custom-booking-link {
        padding: 0.8rem 1.5rem;
        font-size: 0.9rem;
    }
}

#coupon-message {
    font-weight: 500;
    padding: 6px 12px;
    border-radius: 6px;
    display: none;
}

#coupon-message.success {
    color: #155724;
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    display: block;
}

#coupon-message.error {
    color: #721c24;
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    display: block;
}

#apply-discount-btn {
    padding: 8px 16px;
    min-width: 80px;
}

/* Miglioramento checkbox newsletter */
.checkbox-container input[name="newsletter_consent"] + .checkmark::after {
    background-color: #c9a96e;
}
</style>
<link rel="stylesheet" href="css/esperienza-josetta-style.css?v=1.0.6">
<link rel="stylesheet" href="css/esperienza-fixes.css?v=1.0.2">
    <link rel="stylesheet" href="css/experience-booking-enhanced.css?v=1.0.1">
    <link rel="stylesheet" href="css/booking-photo-style.css?v=1.0.1">

<style>
/**
 * Josetta Saffirio Design System - Esperienza Page Inline CSS
 * Version: 1.0.3
 */

/* Hero Section - Josetta Saffirio Design System */
.experience-hero {
    background-color: var(--luxury-cream) !important;
    padding: 3rem 0 !important;
    margin-top: 2rem !important;
    position: relative !important;
    min-height: 900px !important;
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    background-image: none !important;
    background: var(--luxury-cream) !important;
}

/* Header top right */
.hero-header {
    position: absolute;
    top: 2rem;
    right: 2rem;
    z-index: 10;
}

/* Language selector under header */
.header-language-selector {
    position: absolute;
    top: 140px;
    right: 2rem;
    z-index: 10;
    text-align: center;
    background: rgba(255, 255, 255, 0.9);
    padding: 0.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.hero-header-text {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--luxury-text);
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

/* Main content container */
.hero-container {
    width: 100% !important;
    max-width: 1400px !important;
    margin: 0 auto !important;
    padding: 0 2rem !important;
    margin-top: 1rem !important;
}

.hero-content-grid {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 2.5rem;
    align-items: center;
}

/* Left side - Image with white box */
.hero-image-section {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-top: 6rem;
}

.hero-image-box {
    width: 80%;
    max-width: 400px;
    background-color: var(--luxury-light);
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(163, 144, 103, 0.15);
    border: 1px solid rgba(163, 144, 103, 0.1);
    padding: 1rem;
    text-align: center;
}

.hero-image {
    width: 100%;
    height: 500px;
    object-fit: cover;
    object-position: center;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.hero-brand {
    font-family: 'Montserrat', sans-serif;
    
    font-size: 1rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-top: 1rem;
    letter-spacing: 1px;
}


.language-buttons {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
}

.language-btn {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--luxury-text);
    background-color: transparent;
    border: 1px solid var(--luxury-gold);
    padding: 0.5rem 1rem;
    border-radius: 4px;
    text-decoration: none;
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
}

.language-btn:hover {
    background-color: var(--luxury-gold);
    color: white;
    text-decoration: none;
}

.language-btn.active {
    background-color: var(--luxury-gold);
    color: white;
}

/* Right side - Content */
.hero-text-section {
    text-align: center;
    padding: 0;
    margin-right: 3.5rem;
}

.hero-image-mobile-anchor {
    display: none;
    width: 100%;
}

@media (max-width: 768px) {
    .hero-image-mobile-anchor {
        display: flex;
        justify-content: center;
        width: 100%;
        margin-top: 0;
    }
}

/* Useful Information Section - Josetta Saffirio Design System */
.useful-info-section {
    background-color: var(--luxury-light);
    padding: 4rem 0;
    position: relative;
}

.useful-info-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.useful-info-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 400;
    color: var(--luxury-gold);
    text-align: center;
    margin-bottom: 1.5rem;
    letter-spacing: -0.02em;
}

.useful-info-divider {
    width: 80%;
    height: 1px;
    background-color: var(--luxury-gold);
    margin: 0 auto 3rem auto;
    opacity: 0.6;
}

.useful-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
    align-items: start;
}

.useful-info-left {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.info-block {
    background-color: var(--luxury-light);
    padding: 0;
}

.info-block-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-bottom: 0.75rem;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.info-block-text {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    font-weight: 400;
    color: var(--luxury-text);
    line-height: 1.6;
    margin: 0;
}

.useful-info-right {
    display: flex;
    justify-content: center;
}

.cancellation-policy {
    background-color: var(--luxury-cream);
    padding: 2rem;
    border-radius: 8px;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.1);
    border: 1px solid rgba(163, 144, 103, 0.1);
}

.cancellation-policy .info-block-title {
    margin-bottom: 1rem;
}

.cancellation-policy .info-block-text {
    margin-bottom: 0.5rem;
}

.cancellation-policy .info-block-text:last-child {
    margin-bottom: 0;
}

/* Experience Information Section */
.experience-info-section {
    padding: 4rem 0;
    background-color: var(--luxury-light);
}

.experience-info-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.experience-info-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 400;
    color: var(--luxury-gold);
    text-align: center;
    margin-bottom: 1rem;
}

.experience-info-divider {
    width: 80px;
    height: 2px;
    background-color: var(--luxury-gold);
    margin: 0 auto 3rem auto;
}

.experience-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    align-items: start;
}

/* Left Column - What to Expect */
.what-to-expect-column {
    padding-right: 2rem;
}

.what-to-expect-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 400;
    color: var(--luxury-gold);
    margin-bottom: 2rem;
}

.what-to-expect-content {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    line-height: 1.7;
    color: var(--luxury-text);
}

.what-to-expect-content p {
    margin-bottom: 1.5rem;
}

.what-to-expect-content ul {
    list-style: none;
    padding: 0;
}

.what-to-expect-content li {
    margin-bottom: 1rem;
    padding-left: 1.5rem;
    position: relative;
}

.what-to-expect-content li::before {
    content: '•';
    color: var(--luxury-gold);
    font-weight: bold;
    position: absolute;
    left: 0;
}

/* Expect List specific styles */
.expect-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.expect-list li {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    padding-left: 1.5rem;
    position: relative;
    line-height: 1.6;
}

.expect-list li::before {
    content: '•';
    color: var(--luxury-gold);
    font-weight: bold;
    position: absolute;
    left: 0;
    top: 0;
}

/* Right Column - Information Boxes */
.info-boxes-column {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.info-box {
    background-color: var(--luxury-cream);
    border-radius: 8px;
    padding: 1.25rem 1rem;
    border: 1px solid rgba(163, 144, 103, 0.1);
    box-shadow: 0 2px 8px rgba(163, 144, 103, 0.08);
}

/* Primo box (durata/prezzo/lingue) ancora più compatto */
.info-box.experience-details {
    padding: 1rem 1rem;
}

.info-box-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-box-text {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: var(--luxury-text);
    margin-bottom: 1rem;
}

/* Lista dettagli compatta (stile Bambini) */
.detail-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.detail-list li {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: var(--luxury-text);
    margin-bottom: 0.5rem;
    padding-left: 1rem;
    position: relative;
    line-height: 1.4;
}

.detail-list li::before {
    content: '•';
    color: var(--luxury-gold);
    position: absolute;
    left: 0;
}

/* Experience Details Box */
.experience-details .detail-item {
    display: flex;
    align-items: center;
    margin-bottom: 0.5rem;
    padding: 0.5rem 0.25rem;
}

.detail-icon {
    margin-right: 0.75rem;
    width: 18px;
    height: 18px;
    color: var(--luxury-gold);
    flex-shrink: 0;
}

.detail-icon svg {
    width: 100%;
    height: 100%;
}

.detail-text {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: var(--luxury-text);
    line-height: 1.2;
}

.detail-text strong {
    font-weight: 600;
}

/* Children Info Box */
.children-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.children-list li {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: var(--luxury-text);
    margin-bottom: 0.5rem;
    padding-left: 1rem;
    position: relative;
}

.children-list li::before {
    content: '•';
    color: var(--luxury-gold);
    position: absolute;
    left: 0;
}

/* What's Included Box */
.whats-included-content {
    font-family: 'Inter', sans-serif;
    font-size: 0.9rem;
    color: var(--luxury-text);
    line-height: 1.6;
}

.included-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.included-list li {
    margin-bottom: 0.5rem;
    padding-left: 1rem;
    position: relative;
}

.included-list li::before {
    content: '•';
    color: var(--luxury-gold);
    position: absolute;
    left: 0;
}

/* Expect List specific styles */
.expect-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.expect-list li {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    padding-left: 1.5rem;
    position: relative;
    line-height: 1.6;
}

.expect-list li::before {
    content: '•';
    color: var(--luxury-gold);
    font-weight: bold;
    position: absolute;
    left: 0;
    top: 0;
}

/* FAQ Section */
.faq-section {
    padding: 3rem 0;
    background-color: #fff;
}

.faq-content {
    max-width: 800px;
    margin: 0 auto;
    padding: 0 2rem;
}

.faq-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--luxury-text);
    text-align: center;
    margin-bottom: 0.8rem;
}

.faq-divider {
    width: 100%;
    height: 1px;
    background-color: var(--luxury-gold);
    opacity: 0.6;
    margin: 1.5rem 0 2rem 0;
}

.faq-intro {
    text-align: center;
    margin-bottom: 2rem;
}

.faq-intro p {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    line-height: 1.6;
    margin-bottom: 0.5rem;
}

.faq-email {
    color: var(--luxury-gold);
    font-weight: 600;
    text-decoration: none;
    transition: color 0.3s ease;
}

.faq-email:hover {
    color: var(--luxury-dark);
}

.faq-accordion {
    display: flex;
    flex-direction: column;
    gap: 0;
    border-top: 1px solid rgba(163, 144, 103, 0.3);
}

.faq-item {
    background: transparent;
    border: none;
    border-bottom: 1px solid rgba(163, 144, 103, 0.3);
    overflow: hidden;
    transition: none;
    border-radius: 0;
}

.faq-question {
    display: flex;
    align-items: center;
    padding: 0.7rem 0;
    cursor: pointer;
    user-select: none;
}

.faq-icon { display: none; }

.faq-text {
    font-family: 'Montserrat', sans-serif;
    font-size: 1.05rem;
    font-weight: 700;
    text-transform: none;
    color: var(--luxury-dark);
    flex: 1;
    line-height: 1.4;
}

.faq-arrow {
    color: var(--luxury-gold);
    font-size: 1rem;
    transition: transform 0.3s ease;
    margin-left: 0.8rem;
}

.faq-item.active .faq-arrow {
    transform: rotate(180deg);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease, padding 0.3s ease;
    background: transparent;
}

.faq-item.active .faq-answer {
    max-height: 400px;
    padding: 0 0 0.7rem 0;
}

.faq-answer p {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    line-height: 1.7;
    margin: 0;
}

/* Responsive Design */
@media (max-width: 768px) {
    .useful-info-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .useful-info-title {
        font-size: 2rem;
    }
    
    .useful-info-content {
        padding: 0 1rem;
    }
    
    .cancellation-policy {
        max-width: 100%;
    }
}

@media (max-width: 480px) {
    .useful-info-section {
        padding: 3rem 0;
    }
    
    .useful-info-title {
        font-size: 1.8rem;
    }
    
    .info-block-title {
        font-size: 0.9rem;
    }
    
    .info-block-text {
        font-size: 0.95rem;
    }
}

/* Location Experience Section - Josetta Saffirio Design System */
.location-experience-section {
    background-color: var(--luxury-light);
    padding: 4rem 0;
    position: relative;
}

.location-experience-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.location-experience-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 400;
    color: var(--luxury-gold);
    text-align: center;
    margin-bottom: 1.5rem;
    letter-spacing: -0.02em;
}

.location-experience-divider {
    width: 80%;
    height: 1px;
    background-color: var(--luxury-gold);
    margin: 0 auto 3rem auto;
    opacity: 0.6;
}

.location-experience-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4rem;
    align-items: start;
}

/* Mappa delle Langhe */
.location-map-container {
    display: flex;
    justify-content: center;
    align-items: center;
}

.location-map {
    width: 100%;
    max-width: 500px;
    height: 400px;
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(163, 144, 103, 0.15);
}

.map-background {
    width: 100%;
    height: 100%;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.map-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
}

.map-pin {
    position: absolute;
    transform: translate(-50%, -100%);
    z-index: 3;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.3));
}

.map-pin svg {
    width: 24px;
    height: 32px;
}

/* Informazioni sulla destra */
.location-info-container {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.address-box {
    background-color: var(--luxury-cream);
    padding: 2rem;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.1);
    border: 1px solid rgba(163, 144, 103, 0.1);
}

.address-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--luxury-text);
    margin-bottom: 1rem;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.address-text {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    font-weight: 400;
    color: var(--luxury-text);
    line-height: 1.6;
    margin: 0.25rem 0;
}

.location-description {
    padding: 0;
}

.location-description p {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    font-weight: 400;
    color: var(--luxury-text);
    line-height: 1.7;
    margin: 0;
}

.directions-button {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--luxury-light);
    background-color: var(--luxury-gold);
    padding: 1rem 2rem;
    border-radius: 6px;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: inline-block;
    align-self: flex-start;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.2);
}

.directions-button:hover {
    background-color: var(--luxury-dark);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(163, 144, 103, 0.3);
    color: var(--luxury-light);
}

/* Responsive Design per Location Section */
@media (max-width: 768px) {
    .location-experience-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .location-experience-title {
        font-size: 2rem;
    }
    
    .location-experience-content {
        padding: 0 1rem;
    }
    
    .location-map {
        height: 300px;
    }
    
    .map-label {
        font-size: 0.65rem;
    }
    
    .experience-info-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    .what-to-expect-column {
        padding-right: 0;
    }
    
    .experience-info-content {
        padding: 0 1rem;
    }
    
    .experience-info-title {
        font-size: 1.7rem;
    }
    
    .what-to-expect-title {
        font-size: 1.7rem;
        font-weight: 400;
    }
    
    .faq-section {
        padding: 2rem 0;
    }
    
    .faq-title {
        font-size: 1.6rem;
    }
    
    .faq-accordion {
        gap: 0.6rem;
    }
    
    .faq-question {
        padding: 0.8rem 1rem;
    }
    
    .faq-answer {
        padding: 0 1rem 0.8rem 1rem;
    }
}

@media (max-width: 480px) {
    .location-experience-section {
        padding: 3rem 0;
    }
    
    .location-experience-title {
        font-size: 1.8rem;
    }
    
    .location-map {
        height: 250px;
    }
    
    .address-box {
        padding: 1.5rem;
    }
    
    .directions-button {
        padding: 0.8rem 1.5rem;
        font-size: 0.8rem;
    }
}

/* Titolo Hero */
.hero-title {
    font-family: 'Playfair Display', serif !important;
    font-size: 2.8rem !important;
    font-weight: 400 !important;
    color: var(--luxury-text) !important;
    margin-top: 8rem !important;
    margin-bottom: 1.5rem !important;
    line-height: 1.2 !important;
    letter-spacing: -0.02em !important;
    text-align: center !important;
}

/* Sottotitolo Hero */
.hero-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 1.2rem;
    color: var(--luxury-text);
    line-height: 1.6;
    margin-bottom: 2rem;
    font-weight: 400;
    text-align: center;
}

/* Slogan */
.hero-slogan {
    margin: 2rem 0;
    text-align: center;
}

.slogan-text {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.9rem;
    font-weight: 500;
    color: var(--luxury-gold);
    letter-spacing: 1px;
    text-transform: uppercase;
}


/* Descrizione */
.hero-description {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    line-height: 1.7;
    margin-bottom: 2.5rem;
    text-align: center;
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

/* Description Toggle */
.description-content {
    margin-bottom: 1rem;
}

.description-short,
.description-full {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--luxury-text);
    line-height: 1.7;
}

.description-toggle {
    text-align: center;
    margin-top: 1rem;
}

.toggle-btn {
    background: none;
    border: none;
    color: var(--luxury-gold);
    font-family: 'Montserrat', sans-serif;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.toggle-btn:hover {
    color: var(--luxury-accent);
    transform: translateX(2px);
}

.toggle-arrow {
    font-size: 0.8rem;
    transition: transform 0.3s ease;
}

.toggle-btn.expanded .toggle-arrow {
    transform: rotate(180deg);
}

/* Responsive Design per Hero Section */
@media (max-width: 768px) {
    .experience-hero {
        padding: 2.5rem 0;
        margin-top: 1rem;
        min-height: 700px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
    }
    /* Metti selettore lingua sotto la foto su mobile */
    .hero-image-section { flex-direction: column; }
    
    .hero-header {
        position: relative;
        top: auto;
        right: auto;
        text-align: center;
        margin-bottom: 0.5rem; /* Ridotto da 1rem */
        width: 100%;
    }
    
    .header-language-selector {
        position: relative !important;
        top: auto !important;
        right: auto !important;
        text-align: center !important;
        margin-bottom: 1rem !important; /* Ridotto da 2rem */
        margin-top: 0.5rem !important; /* Ridotto spazio sopra */
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: none !important;
        width: auto;
        display: inline-flex;
        justify-content: center;
        align-items: center;
        padding: 0.5rem 0.75rem;
        border-radius: 999px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    
    .header-language-selector .language-buttons {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 0.3rem;
    }
    
    .hero-container {
        padding: 0 1rem !important;
        margin-top: 0.5rem !important;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
    }
    
    .hero-content-grid {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 100%;
    }
    
    .hero-image-box {
        padding: 1rem;
        max-width: 350px;
        width: 85%;
    }
    
    .hero-image {
        height: 400px;
    }
    
    
    .language-buttons {
        gap: 0.3rem;
    }
    
    .language-btn {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }
    
    .hero-content-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    
    /* Ordine: immagine prima del testo su mobile */
    .hero-image-section {
        order: 1;
        margin-top: 1.5rem;
    }
    
    .hero-text-section {
        order: 2;
        text-align: center !important;
        margin-right: 0 !important;
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    
    .hero-title {
        font-size: 2.2rem;
        margin-top: 1.5rem !important; /* Ridotto da 5rem */
        margin-bottom: 1rem !important; /* Aggiunto per ridurre spazio con selettore lingua */
        text-align: center;
        width: 100%;
    }
    
    .hero-image-section {
        margin-top: 2rem; /* Ridotto da 4rem */
    }
    
    .hero-subtitle {
        font-size: 1.1rem;
    }
    
    .hero-description {
        font-size: 0.95rem;
    }
    
    .hero-image-container {
        max-width: 400px;
    }
    
    /* Centra dropdown e calendario su tablet */
    .dropdown-options {
        left: 50% !important;
        transform: translateX(-50%) !important;
        max-width: 450px !important;
    }
    
    .guests-panel {
        left: 50% !important;
        transform: translateX(-50%) !important;
        max-width: 400px !important;
    }
    
    .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        max-width: 350px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
    
    .dropdown-container .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        max-width: 350px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
}

@media (max-width: 480px) {
    .experience-hero {
        padding: 2rem 0;
        margin-top: 0.5rem;
        min-height: 600px;
    }
    
    /* Mobile piccolo: Allarga ancora di più il background beige */
    .custom-booking-section {
        margin: 0 -1rem;
        padding-left: 1rem;
        padding-right: 1rem;
        width: calc(100% + 2rem);
        position: relative;
        left: 0;
        right: 0;
    }
    
    /* Assicura che il contenitore padre non limiti l'espansione su mobile piccolo */
    .luxury-experience {
        overflow-x: hidden;
    }
    
    .hero-container {
        padding: 0 0.5rem !important;
    }
    
    .hero-image-box {
        padding: 0.8rem;
        max-width: 320px;
        width: 90%;
    }
    
    .hero-image {
        height: 350px;
    }
    
    
    .language-buttons {
        gap: 0.2rem;
    }
    
    .language-btn {
        font-size: 0.7rem;
        padding: 0.3rem 0.6rem;
    }
    
    .hero-title {
        font-size: 1.8rem;
        margin-top: 4rem;
    }
    
    .hero-image-section {
        margin-top: 3rem;
    }
    
    .hero-subtitle {
        font-size: 1rem;
    }
    
    .hero-description {
        font-size: 0.9rem;
    }
    
    .hero-cta-button {
        padding: 0.8rem 1.5rem;
        font-size: 0.8rem;
    }
    
    /* Centra dropdown e calendario su mobile */
    .dropdown-container {
        position: relative !important;
    }
    
    .dropdown-options {
        position: absolute !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 400px !important;
        z-index: 1000 !important;
    }
    
    .guests-panel {
        left: 50% !important;
        transform: translateX(-50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 350px !important;
    }
    
    /* Centra calendario Flatpickr */
    .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 320px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
    
    /* Assicura che il container del calendario sia centrato */
    .dropdown-container .flatpickr-calendar {
        position: fixed !important;
        left: 50% !important;
        top: 50% !important;
        transform: translate(-50%, -50%) !important;
        width: calc(100vw - 2rem) !important;
        max-width: 320px !important;
        z-index: 10000 !important;
        margin: 0 !important;
    }
    
    /* Migliora formattazione guest controls */
    .guest-controls {
        padding: 1rem !important;
    }
    
    .guest-row {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-bottom: 1rem !important;
        padding: 0.5rem 0 !important;
    }
    
    .guest-label {
        font-size: 0.9rem !important;
        font-weight: 500 !important;
        flex: 1 !important;
        margin-right: 1rem !important;
    }
    
    .quantity-controls {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
        margin-right: 1rem !important;
    }
    
    .qty-btn {
        width: 28px !important;
        height: 28px !important;
        border-radius: 50% !important;
        border: 1px solid var(--luxury-gold) !important;
        background: white !important;
        color: var(--luxury-gold) !important;
        font-weight: bold !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    
    .qty-count {
        font-weight: 600 !important;
        min-width: 20px !important;
        text-align: center !important;
    }
    
    .guest-price {
        font-weight: 600 !important;
        color: var(--luxury-gold) !important;
        min-width: 60px !important;
        text-align: right !important;
    }
    
    .guest-summary {
        border-top: 1px solid rgba(163, 144, 103, 0.2) !important;
        padding-top: 1rem !important;
        margin-top: 1rem !important;
    }
    
    .summary-row {
        display: flex !important;
        justify-content: space-between !important;
        margin-bottom: 0.5rem !important;
        font-weight: 600 !important;
    }
}

/* Hero Actions */
.hero-actions {
    text-align: center;
    margin-top: 2rem;
}

.hero-cta-button {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.9rem;
    font-weight: 600;
    color: white;
    background-color: var(--luxury-gold);
    padding: 1rem 2rem;
    border-radius: 6px;
    text-decoration: none;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: inline-block;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(163, 144, 103, 0.2);
    border: none;
}

    .hero-cta-button:hover {
        background-color: #8A7A58 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 20px rgba(163, 144, 103, 0.3) !important;
        color: white !important;
    }
    
    /* Override per rimuovere qualsiasi background image */
    .experience-hero,
    .experience-hero::before,
    .experience-hero::after {
        background-image: none !important;
        background: var(--luxury-cream) !important;
    }
    
    /* Override per rimuovere effetti modal */
    .experience-hero {
        position: relative !important;
        z-index: 1 !important;
        backdrop-filter: none !important;
        filter: none !important;
    }
</style>

<style>
/* Miglioramenti per la selezione ospiti */
.guests-panel {
    width: 350px;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    background: white;
}

.guest-controls {
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 8px;
    margin: 0.5rem 0;
    display: flex;
    flex-direction: column;
    gap: 1.2rem;
}

.guest-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 0;
    border-bottom: 1px solid #e9ecef;
}

.guest-row:last-child {
    border-bottom: none;
}

.guest-label {
    font-weight: 500;
    color: #495057;
    flex: 1;
    font-size: 15px;
}

.guest-price {
    font-size: 15px;
    font-weight: 500;
    color: #0066cc;
    width: 60px;
    text-align: right;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 1rem;
}

.qty-btn {
    width: 32px;
    height: 32px;
    border: 1px solid #dee2e6;
    background: white;
    border-radius: 50%;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.qty-btn:hover {
    background: #f8f8f8;
    border-color: #ccc;
}

.qty-btn.plus:hover {
    background: #f0f7ff;
    color: #0066cc;
    border-color: #0066cc;
}

.qty-btn.minus:hover {
    background: #fff0f0;
    color: #cc0000;
    border-color: #cc0000;
}

.qty-btn:active {
    transform: scale(0.95);
}

.qty-count {
    min-width: 30px;
    text-align: center;
    font-weight: 600;
    font-size: 16px;
    color: #495057;
}

.guest-price {
    font-weight: 600;
    color: #28a745;
    font-size: 14px;
    min-width: 60px;
    text-align: right;
}

.guest-summary {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 2px solid #dee2e6;
    background: white;
    border-radius: 6px;
    padding: 1rem;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.summary-row:last-child {
    margin-bottom: 0;
    font-weight: 600;
    font-size: 16px;
    color: #495057;
    border-top: 1px solid #e9ecef;
    padding-top: 0.5rem;
}

#total-price {
    color: #28a745;
    font-size: 18px;
}

/* Animazioni per i cambiamenti */
.qty-count.updated {
    animation: pulse 0.3s ease;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}
</style>

<?php
// Debug info
$debug = true;
if ($debug) {
    echo "<!-- DEBUG INFO: -->";
    echo "<!-- Main Image: " . ($main_image ?? 'None') . " -->";
    echo "<!-- Hero Image: " . ($hero_image ?? 'None') . " -->";
    echo "<!-- Experience ID: " . $experience['id'] . " -->";
    echo "<!-- Hero Image Path in DB: " . ($experience['hero_image_path'] ?? 'None') . " -->";
}
?>





<div class="luxury-experience">
    <!-- Hero Section -->
    <section class="experience-hero">
        <!-- Header top right -->
        <div class="hero-header">
            <div class="hero-header-text">
                <?php echo $current_language === 'en' ? 'JOSETTA SAFFIRIO - EXPERIENCES' : 'JOSETTA SAFFIRIO - ESPERIENZE'; ?>
            </div>
        </div>
        
        <!-- Language selector under header -->
        <?php if (count($available_languages) > 1): ?>
            <div class="header-language-selector">
                <div class="language-buttons">
                    <?php foreach ($available_languages as $lang): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['lang' => $lang])); ?>" 
                           class="language-btn <?php echo $current_language === $lang ? 'active' : ''; ?>">
                            <?php echo strtoupper($lang); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Main content -->
        <div class="hero-container">
            <div class="hero-content-grid">
                <!-- Left side - Image with white box -->
                    <div class="hero-image-section">
                        <div class="hero-image-box">
                            <?php if ($hero_image): ?>
                                <?php 
                                // Aggiungi cache busting se non presente
                                $hero_image_url = $hero_image;
                                if (strpos($hero_image_url, '?v=') === false) {
                                    $fullPath = BASEPATH . '/' . ltrim($hero_image, '/');
                                    if (file_exists($fullPath)) {
                                        $hero_image_url = $hero_image . '?v=' . filemtime($fullPath);
                                    } else {
                                        $hero_image_url = $hero_image . '?v=' . time();
                                    }
                                }
                                ?>
                                <img src="<?php echo htmlspecialchars($hero_image_url); ?>" alt="<?php echo htmlspecialchars($display_title); ?>" class="hero-image">
                            <?php else: ?>
                                <img src="images/hero-index.jpg" alt="Cantina Josetta Saffirio" class="hero-image">
                            <?php endif; ?>
                        </div>
                    
                    </div>
                
                <!-- Right side - Content directly on beige background -->
                <div class="hero-text-section">
                    <h1 class="hero-title"><?php echo htmlspecialchars($display_title); ?></h1>
                    
                    <?php if (!empty($display_subtitle)): ?>
                        <p class="hero-subtitle"><?php echo htmlspecialchars($display_subtitle); ?></p>
                    <?php endif; ?>

                    <div class="hero-image-mobile-anchor"></div>
                    
                    <?php if (!empty($display_slogan)): ?>
                        <div class="hero-slogan">
                            <span class="slogan-text"><?php echo htmlspecialchars($display_slogan); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="hero-description">
                        <?php 
                        // Determina se mostrare il toggle (solo se la descrizione è lunga)
                        $show_toggle = strlen($display_description) > 200;
                        $short_desc = $display_short_description ?: substr($display_description, 0, 200);
                        if (strlen($display_description) > 200 && !$display_short_description) {
                            $short_desc = substr($display_description, 0, 200) . '...';
                        }
                        ?>
                        
                        <?php if ($show_toggle): ?>
                        <div class="description-content">
                            <div class="description-short">
                                <?php echo htmlspecialchars($short_desc); ?>
                            </div>
                            <div class="description-full" style="display: none;">
                                <?php echo htmlspecialchars($display_description); ?>
                            </div>
                        </div>
                        <div class="description-toggle">
                            <button type="button" class="toggle-btn" onclick="toggleDescription()">
                                <span class="toggle-text"><?php echo $current_language === 'en' ? 'Read more' : 'Scopri di più'; ?></span>
                                <span class="toggle-arrow">▼</span>
                            </button>
                        </div>
                        <?php else: ?>
                        <div class="description-content">
                            <?php echo htmlspecialchars($display_description); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="hero-actions">
                        <a href="#booking" class="hero-cta-button">
                            <?php echo $current_language === 'en' ? 'DISCOVER THE EXPERIENCE' : 'SCOPRI L\'ESPERIENZA'; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Experience Information Section -->
    <section class="experience-info-section">
        <div class="container">
            <div class="experience-info-content">
                <h2 class="experience-info-title">
                    <?php echo $current_language === 'en' ? 'INFORMATION ABOUT THE EXPERIENCE' : 'INFORMAZIONI SULL\'ESPERIENZA'; ?>
                </h2>
                <div class="experience-info-divider"></div>
                
                <div class="experience-info-grid">
                    <!-- Left Column - What to Expect -->
                    <div class="what-to-expect-column">
                        <h3 class="what-to-expect-title">
                            <?php echo $current_language === 'en' ? 'WHAT TO EXPECT' : 'COSA TI ASPETTA'; ?>
                        </h3>
                        
                        <?php 
                        // Get what_to_expect content
                        $what_to_expect = $experience['what_to_expect'] ?? '';
                        if ($current_language !== 'it') {
                            $what_to_expect_field = 'what_to_expect_' . $current_language;
                            if (!empty($experience[$what_to_expect_field])) {
                                $what_to_expect = $experience[$what_to_expect_field];
                            }
                        }
                        $what_to_expect = clean_html_content($what_to_expect, true);
                        
                        if (!empty($what_to_expect)): 
                            // Convert to array and filter empty items
                            $what_to_expect_items = array_filter(
                                array_map('trim', explode("\n", $what_to_expect)),
                                function($item) { return !empty($item); }
                            );
                        ?>
                            <div class="what-to-expect-content">
                                <?php if (!empty($what_to_expect_items)): ?>
                                    <ul class="expect-list">
                                        <?php foreach ($what_to_expect_items as $item): ?>
                                            <li><?php echo htmlspecialchars($item); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p><?php echo htmlspecialchars($what_to_expect); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="what-to-expect-content">
                                <p><?php echo $current_language === 'en' ? 'Experience details will be provided during the tour.' : 'I dettagli dell\'esperienza saranno forniti durante il tour.'; ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Right Column - Information Boxes -->
                    <div class="info-boxes-column">
                        <!-- Experience Details Box (stile semplice come Bambini) -->
                        <div class="info-box experience-details">
                            <h4 class="info-box-title"><?php echo $current_language === 'en' ? 'DETAILS' : 'DETTAGLI'; ?></h4>
                            <?php 
                                $languages = $available_languages;
                                $language_names = [];
                                foreach ($languages as $lang) {
                                    $language_names[] = $lang === 'it' ? 'ITALIANO' : ($lang === 'en' ? 'ENGLISH' : strtoupper($lang));
                                }
                                $languages_str = implode(' / ', $language_names);
                            ?>
                            <ul class="detail-list">
                                <li>
                                    <?php echo $current_language === 'en' ? 'Duration' : 'Durata'; ?>: 
                                    <?php echo $experience['duration_hours']; ?> <?php echo $current_language === 'en' ? 'hours' : 'ore'; ?>
                                </li>
                                <li>
                                    <?php echo $current_language === 'en' ? 'Price' : 'Prezzo'; ?>: 
                                    €<?php echo number_format($experience['price'], 0); ?> <?php echo $current_language === 'en' ? 'per person' : 'a persona'; ?>
                                </li>
                                <li>
                                    <?php echo $current_language === 'en' ? 'Available languages' : 'Lingue disponibili'; ?>: 
                                    <?php echo $languages_str; ?>
                                </li>
                            </ul>
                        </div>
                        
                        <!-- Children Information Box -->
                        <div class="info-box children-info">
                            <h4 class="info-box-title"><?php echo $current_language === 'en' ? 'CHILDREN' : 'BAMBINI'; ?></h4>
                            <p class="info-box-text">
                                <?php echo $current_language === 'en' ? 'During booking you can add children:' : 'Durante la prenotazione puoi aggiungere bambini:'; ?>
                            </p>
                            <ul class="children-list">
                                <?php 
                                $baby_price = $experience['baby_price'] ?? null;
                                $child_price = $experience['child_price'] ?? null;
                                $teen_price = $experience['teen_price'] ?? null;
                                
                                // Neonati 0-4 anni
                                if ($baby_price !== null && $baby_price > 0): ?>
                                    <li>
                                        <?php echo $current_language === 'en' ? 'From 0 to 4 years:' : 'Da 0 a 4 anni:'; ?> 
                                        €<?php echo number_format($baby_price, 0); ?> <?php echo $current_language === 'en' ? 'per person' : 'a testa'; ?>
                                    </li>
                                <?php else: ?>
                                    <li><?php echo $current_language === 'en' ? 'From 0 to 4 years: do not pay.' : 'Da 0 a 4 anni: non pagano.'; ?></li>
                                <?php endif; ?>
                                
                                <?php 
                                // Bambini 5-8 anni
                                    if ($child_price !== null && $child_price > 0): ?>
                                        <li>
                                        <?php echo $current_language === 'en' ? 'From 5 to 8 years:' : 'Da 5 a 8 anni:'; ?> 
                                            €<?php echo number_format($child_price, 0); ?> <?php echo $current_language === 'en' ? 'per person' : 'a testa'; ?>
                                        </li>
                                <?php else: ?>
                                    <li><?php echo $current_language === 'en' ? 'From 5 to 8 years: do not pay.' : 'Da 5 a 8 anni: non pagano.'; ?></li>
                                    <?php endif; ?>
                                    
                                <?php 
                                // Ragazzi 9-17 anni
                                if ($teen_price !== null && $teen_price > 0): ?>
                                        <li>
                                        <?php echo $current_language === 'en' ? 'From 9 to 17 years:' : 'Da 9 a 17 anni:'; ?> 
                                            €<?php echo number_format($teen_price, 0); ?> <?php echo $current_language === 'en' ? 'per person' : 'a testa'; ?>
                                        </li>
                                <?php else: ?>
                                    <li><?php echo $current_language === 'en' ? 'From 9 to 17 years: do not pay.' : 'Da 9 a 17 anni: non pagano.'; ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <!-- What's Included Box -->
                        <div class="info-box whats-included">
                            <h4 class="info-box-title">
                                <?php echo $current_language === 'en' ? 'WHAT IS INCLUDED' : 'COSA È INCLUSO'; ?>
                            </h4>
                            
                            <?php 
                            // Get what's included content
                            $whats_included = $experience['whats_included'] ?? '';
                            if ($current_language !== 'it') {
                                $whats_included_field = 'whats_included_' . $current_language;
                                if (!empty($experience[$whats_included_field])) {
                                    $whats_included = $experience[$whats_included_field];
                                }
                            }
                            $whats_included = clean_html_content($whats_included, true);
                            
                            if (!empty($whats_included)): 
                                // Convert to array and filter empty items
                                $whats_included_items = array_filter(
                                    array_map('trim', explode("\n", $whats_included)),
                                    function($item) { return !empty($item); }
                                );
                            ?>
                                <div class="whats-included-content">
                                    <?php if (!empty($whats_included_items)): ?>
                                        <ul class="included-list">
                                            <?php foreach ($whats_included_items as $item): ?>
                                                <li><?php echo htmlspecialchars($item); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p><?php echo htmlspecialchars($whats_included); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="whats-included-content">
                                    <ul class="included-list">
                                        <li><?php echo $current_language === 'en' ? 'Guided tour' : 'Visita guidata'; ?></li>
                                        <li><?php echo $current_language === 'en' ? 'Wine tasting' : 'Degustazione vini'; ?></li>
                                        <li><?php echo $current_language === 'en' ? 'Local products' : 'Prodotti locali'; ?></li>
                                        <li><?php echo $current_language === 'en' ? 'Expert guide' : 'Guida esperta'; ?></li>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Useful Information Section -->
    <section class="useful-info-section">
        <div class="container">
            <div class="useful-info-content">
                <h2 class="useful-info-title">
                    <?php echo $current_language === 'en' ? 'USEFUL THINGS TO KNOW' : 'COSE UTILI DA SAPERE'; ?>
                </h2>
                <div class="useful-info-divider"></div>
                
                <?php 
                // Recupera extra_info per la lingua corrente
                $extra_info = $experience['extra_info'] ?? '';
                if ($current_language !== 'it') {
                    $extra_info_field = 'extra_info_' . $current_language;
                    if (!empty($experience[$extra_info_field])) {
                        $extra_info = $experience[$extra_info_field];
                    }
                }
                
                // Il box è visibile automaticamente se c'è contenuto (ignora extra_info_visible)
                $extra_info_visible = !empty(trim($extra_info));
                
                // DEBUG TEMPORANEO
                echo "<!-- DEBUG: extra_info='" . ($extra_info ?: 'EMPTY') . "', lang=" . $current_language . ", visible=" . ($extra_info_visible ? 'YES' : 'NO') . " -->";
                ?>
                
                <div class="useful-info-grid">
                    <div class="useful-info-left">
                        <div class="info-block">
                            <h3 class="info-block-title">
                                <?php echo $current_language === 'en' ? 'VISIT CONFIRMATION' : 'CONFERMA VISITA'; ?>
                            </h3>
                            <p class="info-block-text">
                                <?php echo $current_language === 'en' 
                                    ? 'You will receive an email confirming the date and time chosen. In case of unavailability, we will propose alternatives.' 
                                    : 'Riceverai una mail con la conferma della data e dell\'orario scelti. In caso di indisponibilità ti proporremo alternative.'; ?>
                            </p>
                        </div>
                        
                        <div class="info-block">
                            <h3 class="info-block-title">
                                <?php echo $current_language === 'en' ? 'PAYMENT' : 'PAGAMENTO'; ?>
                            </h3>
                            <p class="info-block-text">
                                <?php echo $current_language === 'en' 
                                    ? 'We accept credit cards for booking.' 
                                    : 'Accettiamo carta di credito per la prenotazione.'; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="useful-info-right">
                        <div class="cancellation-policy">
                            <h3 class="info-block-title">
                                <?php echo $current_language === 'en' ? 'CANCELLATION POLICIES' : 'POLITICHE DI CANCELLAZIONE'; ?>
                            </h3>
                            <p class="info-block-text">
                                <?php echo $current_language === 'en' ? 'Free cancellation up to 24h before' : 'Cancellazione gratuita fino a 24h prima'; ?>
                            </p>
                            <p class="info-block-text">
                                <?php echo $current_language === 'en' ? 'After 24h: 50% refund' : 'Oltre le 24h: rimborso del 50%'; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <?php if ($extra_info_visible): ?>
                <!-- Note Importanti Box -->
                <div class="important-notes-section">
                    <div class="important-notes-box">
                        <h3 class="important-notes-title">
                            <?php echo $current_language === 'en' ? 'IMPORTANT NOTES' : 'NOTE IMPORTANTI'; ?>
                        </h3>
                        <div class="important-notes-content">
                            <?php echo nl2br(htmlspecialchars($extra_info)); ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Location Experience Section -->
    <section class="location-experience-section">
        <div class="container">
            <div class="location-experience-content">
                <h2 class="location-experience-title">
                    <?php echo $current_language === 'en' ? 'WHERE YOU WILL LIVE THE EXPERIENCE' : 'DOVE VIVRAI L\'ESPERIENZA'; ?>
                </h2>
                <div class="location-experience-divider"></div>
                
                <div class="location-experience-grid">
                    <div class="location-map-container">
                        <div class="location-map">
                            <!-- Mappa delle Langhe con immagine reale -->
                            <div class="map-background">
                                <img src="images/mappa.png" alt="<?php echo $current_language === 'en' ? 'Langhe Map' : 'Mappa delle Langhe'; ?>" class="map-image">
                                <!-- Pin dorato per la posizione della cantina -->
                                <div class="map-pin" style="top: 60%; left: 45%;">
                                    <svg width="24" height="32" viewBox="0 0 24 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12 0C5.373 0 0 5.373 0 12c0 9 12 20 12 20s12-11 12-20c0-6.627-5.373-12-12-12zm0 16c-2.209 0-4-1.791-4-4s1.791-4 4-4 4 1.791 4 4-1.791 4-4 4z" fill="#A39067"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="location-info-container">
                        <div class="address-box">
                            <h3 class="address-title">CANTINA SAFFIRIO</h3>
                            <p class="address-text">Località Castelletto, 39</p>
                            <p class="address-text">12065 - Monforte d'Alba</p>
                            <p class="address-text">(CN) ITALIA</p>
                        </div>
                        
                        <div class="location-description">
                            <p>
                                <?php echo $current_language === 'en' 
                                    ? 'In Monforte, one of the 11 exclusive Barolo Municipalities, our family has been producing wine with pride for five generations. We combine a deep passion with a constant commitment to quality and immense respect for our vineyards.' 
                                    : 'A Monforte, uno degli 11 esclusivi Comuni del Barolo, la nostra famiglia produce vino con orgoglio da cinque generazioni. Uniamo una profonda passione a un impegno costante per la qualità e un immenso rispetto per i nostri vigneti.'; ?>
                            </p>
                        </div>
                        
                        <a href="https://www.google.it/maps/place/Castelletto,+39,+12065+Monforte+d'Alba+CN/@44.6105172,7.9834161,17z/data=!3m1!4b1!4m6!3m5!1s0x12d2b1b49acfc4fb:0x1506c4f3b471efa8!8m2!3d44.6105134!4d7.985991!16s%2Fg%2F11w7q1f6tw?hl=it&entry=ttu&g_ep=EgoyMDI1MDgwNC4wIKXMDSoASAFQAw%3D%3D" class="directions-button" target="_blank" rel="noopener noreferrer">
                            <?php echo $current_language === 'en' ? 'HOW TO GET THERE' : 'COME ARRIVARE'; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>


        <!-- How It Works Section -->
        <?php $how_steps = get_event_how_it_works($experience['id'], $current_language); ?>
    <?php if (!empty($how_steps)): ?>
    <section class="how-it-works-section">
        <div class="container">
            <div class="how-it-works-content">
                <h2 class="how-title"><?php echo $current_language === 'en' ? 'HOW IT WORKS' : 'COME FUNZIONA'; ?></h2>
                <div class="how-divider"></div>

                <div class="how-grid">
                    <?php foreach ($how_steps as $idx => $step): ?>
                        <div class="how-card">
                            <div class="how-number"><?php echo str_pad($idx + 1, 2, '0', STR_PAD_LEFT); ?></div>
                            <h3 class="how-step-title"><?php echo htmlspecialchars($step['title']); ?></h3>
                            <p class="how-step-text"><?php echo nl2br(htmlspecialchars($step['description'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>


    <!-- Step Booking Section -->
    <section class="step-booking" id="booking">
        <div class="step-container">
            <!-- Step Progress -->
            <div class="step-progress">
                <div class="progress-line" style="width: 0%"></div>
                <div class="step-item step-indicator active" data-step="1">1</div>
                <div class="step-item step-indicator" data-step="2">2</div>
                <div class="step-item step-indicator" data-step="3">3</div>
            </div>

            <form id="step-form" method="POST" action="#" onsubmit="return false;">
                <!-- Hidden Fields -->
                <input type="hidden" name="experience_id" value="<?php echo $experience['id']; ?>">
                <input type="hidden" name="experience_price" value="<?php echo $experience['price']; ?>">
                <input type="hidden" name="min_guests" value="<?php echo $experience['min_guests']; ?>">
                <input type="hidden" name="max_guests" value="<?php echo $experience['max_guests']; ?>">
                <input type="hidden" name="guests" value="<?php echo $experience['min_guests']; ?>">
                <input type="hidden" name="booking_date" value="">
                <input type="hidden" name="booking_time" value="">

                <!-- Step 1: Booking Form (come nella foto) -->
                <div id="step-1" class="step-panel booking-step active">
                    <?php 
                    // Parsing corretto del campo languages dal database (formato JSON) - fatto prima per essere disponibile ovunque
                    $languages_json = $experience['languages'] ?? '["it"]';
                    $available_languages_booking = json_decode($languages_json, true);
                    
                    // Fallback se il JSON decode fallisce
                    if (!is_array($available_languages_booking)) {
                        $available_languages_booking = ['it'];
                        error_log("LANGUAGES DEBUG: Fallback a ['it'] per esperienza " . $experience['id'] . ". Valore originale: " . $languages_json);
                    } else {
                        error_log("LANGUAGES DEBUG: Lingue disponibili per esperienza " . $experience['id'] . ": " . json_encode($available_languages_booking));
                    }
                    
                    $language_names = [
                        'it' => 'ITALIANO',
                        'en' => 'ENGLISH', 
                        'fr' => 'FRANÇAIS',
                        'de' => 'DEUTSCH'
                    ];
                    
                    // Determina la lingua di default: usa la lingua corrente se disponibile, altrimenti italiano
                    $default_booking_language = 'it';
                    if (in_array($current_language, $available_languages_booking)) {
                        $default_booking_language = $current_language;
                    }
                    $default_language_display = $language_names[$default_booking_language] ?? 'ITALIANO';
                    ?>
                    <div class="booking-form-grid">
                        
                        <!-- Language Selection -->
                        <div class="form-field">
                            <label class="field-label">LINGUA EVENTO</label>
                            <div class="dropdown-container">
                                <div class="dropdown-selected" id="language-dropdown">
                                    <span class="dropdown-text"><?php echo $default_language_display; ?></span>
                                    <span class="dropdown-arrow">▾</span>
                                </div>
                                <div class="dropdown-options" id="language-options" style="display: none;">
                                    <?php 
                                    foreach ($available_languages_booking as $lang_code) {
                                        $lang_code = trim($lang_code);
                                        if (isset($language_names[$lang_code])) {
                                            echo '<div class="dropdown-option" data-value="' . $lang_code . '">' . $language_names[$lang_code] . '</div>';
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>

                        <!-- Guests Selection -->
                        <div class="form-field">
                            <label class="field-label">OSPITI</label>
                            <div class="dropdown-container">
                                <div class="dropdown-selected" id="guests-dropdown">
                                    <span class="dropdown-text" id="guests-display">4</span>
                                    <span class="dropdown-arrow">▾</span>
                                </div>
                                <div class="dropdown-options guests-panel" id="guests-options" style="display: none;">
                                    <div class="guest-controls">
                                        <!-- Adulti (sempre disponibili) -->
                                        <div class="guest-row">
                                            <span class="guest-label">Adulti (18+ anni)</span>
                                            <div class="quantity-controls">
                                                <button type="button" class="qty-btn minus" data-target="adults">−</button>
                                                <span class="qty-count" id="adults-count">4</span>
                                                <button type="button" class="qty-btn plus" data-target="adults">+</button>
                                            </div>
                                            <div class="guest-price">€<?php echo number_format($experience['price'], 0); ?></div>
                                        </div>
                                        
                                        <!-- Ragazzi (9-17 anni) - sempre disponibili -->
                                        <div class="guest-row">
                                            <span class="guest-label">(9-17 anni)</span>
                                            <div class="quantity-controls">
                                                <button type="button" class="qty-btn minus" data-target="teens_9_17">−</button>
                                                <span class="qty-count" id="teens_9_17-count">0</span>
                                                <button type="button" class="qty-btn plus" data-target="teens_9_17">+</button>
                                            </div>
                                            <div class="guest-price">
                                                <?php if (!isset($experience['teen_price']) || $experience['teen_price'] === null || $experience['teen_price'] == 0): ?>
                                                    Gratis
                                                <?php else: ?>
                                                    €<?php echo number_format($experience['teen_price'], 0); ?>
                                        <?php endif; ?>
                                            </div>
                                        </div>

                                        <!-- Bambini (5-8 anni) - sempre disponibili -->
                                        <div class="guest-row">
                                            <span class="guest-label">(5-8 anni)</span>
                                            <div class="quantity-controls">
                                                <button type="button" class="qty-btn minus" data-target="children_5_8">−</button>
                                                <span class="qty-count" id="children_5_8-count">0</span>
                                                <button type="button" class="qty-btn plus" data-target="children_5_8">+</button>
                                            </div>
                                            <div class="guest-price">
                                                <?php if (!isset($experience['child_price']) || $experience['child_price'] === null || $experience['child_price'] == 0): ?>
                                                    Gratis
                                                <?php else: ?>
                                                    €<?php echo number_format($experience['child_price'], 0); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                        
                                        <!-- Neonati (0-4 anni) - sempre disponibili -->
                                        <div class="guest-row">
                                            <span class="guest-label">(0-4 anni)</span>
                                            <div class="quantity-controls">
                                                <button type="button" class="qty-btn minus" data-target="babies_0_4">−</button>
                                                <span class="qty-count" id="babies_0_4-count">0</span>
                                                <button type="button" class="qty-btn plus" data-target="babies_0_4">+</button>
                                            </div>
                                            <div class="guest-price">
                                                <?php if (!isset($experience['baby_price']) || $experience['baby_price'] === null || $experience['baby_price'] == 0): ?>
                                                    Gratis
                                                <?php else: ?>
                                                    €<?php echo number_format($experience['baby_price'], 0); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                        
                                        <!-- Riepilogo totale -->
                                        <div class="guest-summary">
                                            <div class="summary-row">
                                                <span>Totale ospiti:</span>
                                                <span id="total-guests">4</span>
                                            </div>
                                            <div class="summary-row">
                                                <span>Totale prezzo:</span>
                                                <span id="total-price">€<?php echo number_format($experience['price'] * 4, 0); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Extras Selection -->
                        <?php 
                            // Caricamento extras con fallback se i metodi del modello non sono disponibili in produzione
                            $event_extras = [];
                            try {
                                if (class_exists('EventModel') && method_exists('EventModel', 'getEventExtras')) {
                                    $event_extras = EventModel::getEventExtras((int)$experience['id']);
                                } else {
                                    $eid = (int)$experience['id'];
                                    // Prova a leggere direttamente dal DB; se le tabelle non esistono, ignora
                                    try {
                                        $event_extras = db_fetch_all("SELECT ee.*, ex.name_it, ex.slug FROM event_extras ee JOIN extras ex ON ex.id = ee.extra_id WHERE ee.event_id = $eid AND ee.is_active = 1 ORDER BY ex.name_it ASC") ?: [];
                                    } catch (Exception $e2) {
                                        $event_extras = [];
                                    }
                                }
                            } catch (Throwable $t) { $event_extras = []; }
                            $has_extras = !empty($event_extras);
                        ?>
                        <?php if ($has_extras): ?>
                        <div class="form-field">
                            <label class="field-label">EXTRA</label>
                            <div class="dropdown-container">
                                <div class="dropdown-selected" id="extras-dropdown">
                                    <span class="dropdown-text" id="extras-summary-text">Nessun extra selezionato</span>
                                    <span class="dropdown-arrow">▾</span>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Extras -->
                        <div id="extras-modal" class="extras-modal" style="display:none;position:fixed;inset:0;z-index:9999;">
                            <div class="extras-backdrop" style="position:fixed;inset:0;background:rgba(0,0,0,.45);"></div>
                            <div class="extras-dialog" style="position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);background:#fff;border-radius:12px;max-width:720px;width:92%;max-height:80vh;overflow:auto;box-shadow:0 10px 30px rgba(0,0,0,.25);z-index:10000;">
                                <div style="padding:16px 18px;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;">
                                    <div style="font-weight:700;color:#444;">Seleziona extra</div>
                                    <button type="button" id="extras-close" style="background:transparent;border:0;font-size:20px;line-height:1;cursor:pointer;color:#666">×</button>
                                </div>
                                <div style="padding:14px 18px;">
                                    <div class="extras-chips" id="extras-chips" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                                        <?php foreach ($event_extras as $ex): ?>
                                            <button type="button" class="extra-chip" data-extra-id="<?= (int)$ex['extra_id'] ?>" data-name="<?= htmlspecialchars($ex['name_it']) ?>" data-price="<?= number_format((float)$ex['price'],2,'.','') ?>" data-max="<?= (int)$ex['max_quantity'] ?>" style="padding:6px 10px;border-radius:999px;background:#f3f3f5;border:1px solid #ddd;color:#444;font-size:13px;"><?= htmlspecialchars($ex['name_it']) ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                    <div id="extras-list" class="extras-list" style="display:grid;gap:8px;"></div>
                                </div>
                                <div style="padding:12px 18px;border-top:1px solid #eee;display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
                                    <button type="button" id="extras-cancel" class="btn-step btn-secondary">Chiudi</button>
                                    <button type="button" id="extras-save" class="btn-step btn-primary">Salva</button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Date Selection -->
                        <div class="form-field">
                            <label class="field-label">DATA</label>
                            <div class="dropdown-container">
                                <div class="dropdown-selected" id="date-dropdown">
                                    <span class="dropdown-text">Seleziona data</span>
                                    <span class="dropdown-arrow">▾</span>
                                </div>
                                <input type="text" id="date-picker" style="display: none;">
                            </div>
                        </div>

                        <!-- Time Selection -->
                        <div class="form-field">
                            <label class="field-label">ORA</label>
                            <div class="dropdown-container">
                                <div class="dropdown-selected" id="time-dropdown">
                                    <span class="dropdown-text">Seleziona orario</span>
                                    <span class="dropdown-arrow">▾</span>
                                </div>
                                <div class="dropdown-options" id="time-options" style="display: none;">
                                    <!-- Time slots populated by JavaScript -->
                                </div>
                            </div>
                            <!-- Avviso capacità insufficiente -->
                            <div id="capacity-warning" style="display:none;margin-top:8px;font-size:0.95rem;color:#b00020;"></div>
                        </div>

                    </div>

                    <!-- Book Now Button -->
                    <div class="booking-action">
                        <button type="button" id="continue-btn-1" class="btn-book-now" disabled>PRENOTA ORA</button>
                    </div>

                    <!-- Hidden Inputs -->
                    <input type="hidden" name="selected_language" value="<?php echo $default_booking_language; ?>">
                    <input type="hidden" name="adults" value="4">
                    <input type="hidden" name="teens_9_17" value="0">
                    <input type="hidden" name="children_5_8" value="0">
                    <input type="hidden" name="babies_0_4" value="0">
                    <input type="hidden" name="guests" value="4">
                    <input type="hidden" name="date" value="">
                    <input type="hidden" name="time" value="">
                    <!-- Compatibility con robust-booking.js -->
                    <input type="hidden" name="booking_date" value="">
                    <input type="hidden" name="booking_time" value="">
                    <!-- Campi per il calcolo del prezzo -->
                    <input type="hidden" name="adult_price_used" value="<?php echo $experience['price']; ?>">
                    <input type="hidden" name="teen_price_used" value="<?php echo isset($experience['teen_price']) && $experience['teen_price'] !== null ? $experience['teen_price'] : 0; ?>">
                    <input type="hidden" name="child_price_used" value="<?php echo isset($experience['child_price']) && $experience['child_price'] !== null ? $experience['child_price'] : 0; ?>">
                </div>

                <!-- Step 2: Dati Anagrafici -->
                <div id="step-2" class="step-panel booking-step">
                    <h2 class="step-title">RICHIESTA DI PRENOTAZIONE</h2>
                    <p class="step-subtitle">*Riceverai una mail di conferma per la tua prenotazione.
In caso contrario ti forniremo altre date alternative. Il costo della prenotazione ti sarà
addebitato solo dopo la conferma della prenotazione.</p>
                    
                    <div class="step-content">
                        <div class="form-group">
                            <label class="form-label">Nome</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Il tuo nome" value="<?php echo $is_logged_in && isset($current_user['first_name']) ? htmlspecialchars($current_user['first_name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Cognome</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Il tuo cognome" value="<?php echo $is_logged_in && isset($current_user['last_name']) ? htmlspecialchars($current_user['last_name']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@esempio.it" value="<?php echo $is_logged_in && isset($current_user['email']) ? htmlspecialchars($current_user['email']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Telefono</label>
                            <input type="tel" name="phone" class="form-control" placeholder="+39 123 456 7890" value="<?php echo $is_logged_in && isset($current_user['phone']) ? htmlspecialchars($current_user['phone']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Indirizzo</label>
                            <textarea name="shipping_address" class="form-control" rows="2" placeholder="Via/Piazza, Numero civico, CAP, Città, Provincia"><?php 
                                if ($is_logged_in && $current_user) {
                                    $address_parts = [];
                                    if (!empty($current_user['address'])) {
                                        $address_parts[] = $current_user['address'];
                                    }
                                    if (!empty($current_user['postal_code'])) {
                                        $address_parts[] = $current_user['postal_code'];
                                    }
                                    if (!empty($current_user['city'])) {
                                        $address_parts[] = $current_user['city'];
                                    }
                                    if (!empty($current_user['country'])) {
                                        $address_parts[] = $current_user['country'];
                                    }
                                    echo htmlspecialchars(implode(', ', $address_parts));
                                }
                            ?></textarea>
                            <small class="form-help">Inserisci l'indirizzo</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Codice regalo/coupon/Gift Card</label>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <input type="text" name="discount_code" class="form-control" placeholder="Inserisci codice sconto, coupon o Gift Card (es: GC2024123456)" style="flex: 1;">
                                <button type="button" id="apply-discount-btn" class="btn-step btn-secondary" style="white-space: nowrap;">Applica</button>
                            </div>
                            <div id="discount-message" style="margin-top: 8px; font-size: 0.9rem;"></div>
                            <div id="discount-info" style="margin-top: 8px; padding: 10px; background: #f8f6f0; border-radius: 8px; display: none;">
                                <div id="discount-details"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Note (scrivi qui le tue richieste o dettagli importanti)</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Eventuali richieste speciali o allergie..."></textarea>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-container">
                                <input type="checkbox" name="privacy_accepted" required>
                                <span class="checkmark"></span>
                                Accetto il trattamento dei dati personali secondo la <a href="https://www.iubenda.com/privacy-policy/10481114" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="form-group" id="newsletter-consent-group" <?php 
                            // Nascondi il checkbox se l'utente è loggato e già iscritto alla newsletter
                            if ($is_logged_in && $current_user && isset($current_user['newsletter_consent']) && (int)$current_user['newsletter_consent'] === 1) {
                                echo 'style="display: none;"';
                            }
                        ?>>
                            <label class="checkbox-container">
                                <input type="checkbox" name="newsletter_consent" value="1">
                                <span class="checkmark"></span>
                                Acconsento a ricevere comunicazioni su degustazioni e sul Saffirio Wine Club
                            </label>
                        </div>
                    </div>
                    
                    <div class="step-navigation">
                        <button type="button" id="back-btn-2" class="btn-step btn-secondary">Indietro</button>
                        <button type="button" id="continue-btn-2" class="btn-step btn-primary" disabled>INVIA LA RICHIESTA DI PRENOTAZIONE</button>
                    </div>
                </div>

                <!-- Step 3: Conferma Prenotazione -->
                <div id="step-3" class="step-panel booking-step">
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
                            <div id="summary-breakdown" style="padding: .5rem 0; border-bottom: 1px solid #eee; color:#555; font-size:.95rem; line-height:1.6;"></div>
                            <div id="summary-subtotal-row" class="summary-item" style="display:none; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee;">
                                <span>Subtotale</span>
                                <span id="summary-subtotal">€0</span>
                            </div>
                            <div id="summary-discount-row" class="summary-item" style="display:none; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee; color:#7a1;">
                                <span id="summary-discount-label">Sconto coupon</span>
                                <span id="summary-discount">-€0</span>
                            </div>
                            <div id="summary-giftcard-row" class="summary-item" style="display:none; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px solid #eee; color:#C9A961;">
                                <span id="summary-giftcard-label">Gift Card</span>
                                <span id="summary-giftcard">-€0</span>
                            </div>
                            
                            <div class="summary-item" style="display: flex; justify-content: space-between; padding: 1rem 0; font-weight: 600; font-size: 1.1rem; color: var(--luxury-text);">
                                <span>Totale:</span>
                                <span id="summary-total">€<?php echo number_format($experience['price'] * $experience['min_guests'], 0); ?></span>
                            </div>
                        </div>
                        
                        <div style="text-align: center; color: #666; margin-bottom: 2rem;">
                            <p><strong>Pagamento sicuro</strong></p>
                            <p>Il pagamento verrà elaborato al momento della conferma della prenotazione</p>
                        </div>
                    </div>
                    
                    <div class="step-navigation">
                        <button type="button" id="back-btn-3" class="btn-step btn-secondary">Indietro</button>
                        <button type="button" id="confirm-btn" class="btn-step btn-primary">Conferma Prenotazione</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Custom Booking Link Section -->
    <section class="custom-booking-section">
        <div class="container">
            <div class="custom-booking-content">
                <div class="custom-booking-text">
                    <h3><?php echo $current_language === 'en' ? 'Need a custom booking?' : 'Hai bisogno di una prenotazione personalizzata?'; ?></h3>
                    <p><?php echo $current_language === 'en' 
                        ? 'For larger groups, special dates, or unique requirements, contact us directly.' 
                        : 'Per gruppi numerosi, date speciali o esigenze particolari, contattaci direttamente.'; ?></p>
                </div>
                <div class="custom-booking-action">
                    <a href="prenotazione-personalizzata.php?id=<?php echo $experience['id']; ?>&lang=<?php echo $current_language; ?>" class="custom-booking-link">
                        <?php echo $current_language === 'en' ? 'Custom Booking Request' : 'Richiesta Prenotazione Personalizzata'; ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <div class="faq-content">
                <h2 class="faq-title">
                    <?php echo $current_language === 'en' ? 'FREQUENTLY ASKED QUESTIONS' : 'DOMANDE FREQUENTI'; ?>
                </h2>
                <div class="faq-divider"></div>
                
                <div class="faq-intro">
                    <p>
                        <?php echo $current_language === 'en' ? 'CONSULT OUR LIST OF ANSWERS.' : 'CONSULTA IL NOSTRO ELENCO DI RISPOSTE.'; ?>
                    </p>
                    <p>
                        <?php echo $current_language === 'en' ? 'IF YOU DON\'T FIND THE ANSWER YOU\'RE LOOKING FOR YOU CAN WRITE TO US AT' : 'SE NON TROVI LA RISPOSTA CERCATA PUOI SCRIVERCI A'; ?> 
                        <a href="mailto:info@josettasaffirio.it" class="faq-email">INFO@JOSETTASAFFIRIO.IT</a>
                    </p>
                </div>
                
                <?php 
                    // Carica FAQ dinamiche dal DB in base alla lingua selezionata
                    $faqs = get_event_faqs($experience['id'], $current_language);
                ?>
                <div class="faq-accordion">
                    <?php if (!empty($faqs)): ?>
                        <?php foreach ($faqs as $faq): ?>
                            <div class="faq-item">
                                <div class="faq-question" onclick="toggleFAQ(this)">
                                    <span class="faq-text"><?php echo htmlspecialchars($faq['question']); ?></span>
                                    <div class="faq-arrow">▾</div>
                                </div>
                                <div class="faq-answer">
                                    <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFAQ(this)">
                                <span class="faq-text"><?php echo $current_language === 'en' ? 'No FAQs available yet.' : 'Nessuna FAQ disponibile al momento.'; ?></span>
                                <div class="faq-arrow">▾</div>
                            </div>
                            <div class="faq-answer"><p></p></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Other Experiences Section -->
    <section class="other-experiences-section">
        <div class="container">
            <div class="other-experiences-content">
                <h2 class="other-experiences-title">
                    <?php echo $current_language === 'en' ? 'OTHER EXPERIENCES' : 'ALTRE ESPERIENZE'; ?>
                </h2>
                <div class="other-experiences-divider"></div>
                
                <div class="experiences-grid">
                    <?php 
                    // Ottieni altre esperienze (escludendo quella corrente)
                    $other_experiences = get_available_experiences_with_schedules(10, 0);
                    $current_experience_id = $experience['id'];
                    
                    // Filtra per escludere l'esperienza corrente
                    $other_experiences = array_filter($other_experiences, function($exp) use ($current_experience_id) {
                        return $exp['id'] != $current_experience_id;
                    });
                    
                    // Limita a 6 esperienze per mostrare più opzioni
                    $other_experiences = array_slice($other_experiences, 0, 6);
                    ?>
                    
                    <?php if (!empty($other_experiences)): ?>
                        <?php foreach ($other_experiences as $other_exp): ?>
                            <div class="experience-card">
                                <div class="experience-image">
                                    <?php if (!empty($other_exp['hero_image_path'])): ?>
                                        <?php 
                                        // Aggiungi cache busting se non presente
                                        $other_hero_url = $other_exp['hero_image_path'];
                                        if (strpos($other_hero_url, '?v=') === false) {
                                            $other_fullPath = BASEPATH . '/' . ltrim($other_exp['hero_image_path'], '/');
                                            if (file_exists($other_fullPath)) {
                                                $other_hero_url = $other_exp['hero_image_path'] . '?v=' . filemtime($other_fullPath);
                                            } else {
                                                $other_hero_url = $other_exp['hero_image_path'] . '?v=' . time();
                                            }
                                        }
                                        ?>
                                        <img src="<?php echo htmlspecialchars($other_hero_url); ?>" 
                                             alt="<?php echo htmlspecialchars($other_exp['title']); ?>"
                                             loading="lazy">
                                    <?php else: ?>
                                        <div class="experience-placeholder">
                                            <span><?php echo $current_language === 'en' ? 'Experience' : 'Esperienza'; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="experience-content">
                                    <div class="experience-brand">JOSETTA SAFFIRIO - ESPERIENZE</div>
                                    <h3 class="experience-title"><?php echo htmlspecialchars($other_exp['title']); ?></h3>
                                    <a href="esperienza.php?id=<?php echo $other_exp['id']; ?>&lang=<?php echo $current_language; ?>" 
                                       class="experience-link">
                                        <?php echo $current_language === 'en' ? 'DISCOVER EXPERIENCE' : 'SCOPRI L\'ESPERIENZA'; ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Wine Club Section -->
    <section class="wine-club-section">
        <div class="container">
            <div class="wine-club-content">
                <div class="wine-club-text">
                    <h2 class="wine-club-title">WINE CLUB</h2>
                    <p class="wine-club-description">
                        <?php echo $current_language === 'en' 
                            ? 'An invitation to discover, taste, share.' 
                            : 'Un invito a scoprire, degustare, condividere.'; ?>
                    </p>
                </div>
                <div class="wine-club-cta">
                    <a href="wine-club.php" class="wine-club-button">
                        <?php echo $current_language === 'en' ? 'DISCOVER MORE' : 'SCOPRI DI PIÙ'; ?>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/it.js"></script>
<script>
// Photo Style Booking Handler
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎯 Photo style booking initialized');
    
    const heroImageSection = document.querySelector('.hero-image-section');
    const heroTextSection = document.querySelector('.hero-text-section');
    const heroMobileAnchor = document.querySelector('.hero-image-mobile-anchor');
    const heroContentGrid = document.querySelector('.hero-content-grid');

    if (heroImageSection && heroTextSection && heroMobileAnchor && heroContentGrid) {
        const heroMediaQuery = window.matchMedia('(max-width: 768px)');

        const relocateHeroImage = () => {
            if (heroMediaQuery.matches) {
                if (heroImageSection.parentElement !== heroMobileAnchor) {
                    heroMobileAnchor.appendChild(heroImageSection);
                }
            } else if (heroImageSection.parentElement !== heroContentGrid) {
                heroContentGrid.insertBefore(heroImageSection, heroTextSection);
            }
        };

        relocateHeroImage();

        if (typeof heroMediaQuery.addEventListener === 'function') {
            heroMediaQuery.addEventListener('change', relocateHeroImage);
        } else if (typeof heroMediaQuery.addListener === 'function') {
            heroMediaQuery.addListener(relocateHeroImage);
        } else {
            window.addEventListener('resize', relocateHeroImage);
        }
    }
    
    // Definizione delle variabili globali
    const guestsDropdown = document.getElementById('guests-dropdown');
    const guestsOptions = document.getElementById('guests-options');
    const guestsDisplay = document.getElementById('guests-display');
    
    // Sistema di traduzione dinamica
    const translations = {
        it: {
            // Labels form
            'LINGUA EVENTO': 'LINGUA EVENTO',
            'OSPITI': 'OSPITI',
            'DATA': 'DATA',
            'ORA': 'ORA',
            'EXTRA': 'EXTRA',
            // Placeholders
            'Seleziona data': 'Seleziona data',
            'Seleziona orario': 'Seleziona orario',
            'Nessun extra selezionato': 'Nessun extra selezionato',
            'Nessun orario disponibile per questa data': 'Nessun orario disponibile per questa data',
            'Nessun orario disponibile': 'Nessun orario disponibile',
            // Bottoni
            'PRENOTA ORA': 'PRENOTA ORA',
            'Conferma Prenotazione': 'Conferma Prenotazione',
            'Indietro': 'Indietro',
            // Guest labels
            'Adulti (18+ anni)': 'Adulti (18+ anni)',
            '(9-17 anni)': '(9-17 anni)',
            '(5-8 anni)': '(5-8 anni)',
            '(0-4 anni)': '(0-4 anni)',
            'Totale ospiti:': 'Totale ospiti:',
            'Totale prezzo:': 'Totale prezzo:',
            'Gratis': 'Gratis',
            // Messaggi validazione
            'Minimum number of participants required: ': 'Numero minimo di partecipanti richiesto: ',
            'Not enough seats for the selected time. Available: ': "Posti insufficienti per l' orario selezionato. Disponibili: ",
            'Maximum number of participants allowed: ': 'Numero massimo di partecipanti consentito: ',
            // Altri testi
            'Caricamento orari...': 'Caricamento orari...',
            'Errore nel caricamento degli orari.': 'Errore nel caricamento degli orari.',
            'Riprova': 'Riprova',
            'posti disponibili': 'posti disponibili',
            'Esaurito': 'Esaurito',
            'ospiti': 'ospiti',
            // Step 2
            'RICHIESTA DI PRENOTAZIONE': 'RICHIESTA DI PRENOTAZIONE',
            'Nome': 'Nome',
            'Cognome': 'Cognome',
            'Email': 'Email',
            'Telefono': 'Telefono',
            'Indirizzo': 'Indirizzo',
            'Il tuo nome': 'Il tuo nome',
            'Il tuo cognome': 'Il tuo cognome',
            'email@esempio.it': 'email@esempio.it',
            '+39 123 456 7890': '+39 123 456 7890',
            'Via/Piazza, Numero civico, CAP, Città, Provincia': 'Via/Piazza, Numero civico, CAP, Città, Provincia',
            'Inserisci l\'indirizzo': 'Inserisci l\'indirizzo',
            // Step 3
            'Esperienza:': 'Esperienza:',
            'Data:': 'Data:',
            'Orario:': 'Orario:',
            'Ospiti:': 'Ospiti:',
            'Totale:': 'Totale:',
            'Subtotale': 'Subtotale',
            'Sconto coupon': 'Sconto coupon',
            'Gift Card': 'Gift Card',
            'Pagamento sicuro': 'Pagamento sicuro',
            'Il pagamento verrà elaborato al momento della conferma della prenotazione': 'Il pagamento verrà elaborato al momento della conferma della prenotazione',
            // Extras modal
            'Seleziona extra': 'Seleziona extra',
            'Chiudi': 'Chiudi',
            'Salva': 'Salva'
        },
        en: {
            // Labels form
            'LINGUA EVENTO': 'EVENT LANGUAGE',
            'OSPITI': 'GUESTS',
            'DATA': 'DATE',
            'ORA': 'TIME',
            'EXTRA': 'EXTRAS',
            // Placeholders
            'Seleziona data': 'Select date',
            'Seleziona orario': 'Select time',
            'Nessun extra selezionato': 'No extras selected',
            'Nessun orario disponibile per questa data': 'No time slots available for this date',
            'Nessun orario disponibile': 'No time slots available',
            // Bottoni
            'PRENOTA ORA': 'BOOK NOW',
            'Conferma Prenotazione': 'Confirm Booking',
            'Indietro': 'Back',
            // Guest labels
            'Adulti (18+ anni)': 'Adults (18+ years)',
            '(9-17 anni)': '(9-17 years)',
            '(5-8 anni)': '(5-8 years)',
            '(0-4 anni)': '(0-4 years)',
            'Totale ospiti:': 'Total guests:',
            'Totale prezzo:': 'Total price:',
            'Gratis': 'Free',
            // Messaggi validazione
            'Minimum number of participants required: ': 'Minimum number of participants required: ',
            'Not enough seats for the selected time. Available: ': 'Not enough seats for the selected time. Available: ',
            'Maximum number of participants allowed: ': 'Maximum number of participants allowed: ',
            // Altri testi
            'Caricamento orari...': 'Loading time slots...',
            'Errore nel caricamento degli orari.': 'Error loading time slots.',
            'Riprova': 'Retry',
            'posti disponibili': 'seats available',
            'Esaurito': 'Sold out',
            'ospiti': 'guests',
            // Step 2
            'RICHIESTA DI PRENOTAZIONE': 'BOOKING REQUEST',
            'Nome': 'First Name',
            'Cognome': 'Last Name',
            'Email': 'Email',
            'Telefono': 'Phone',
            'Indirizzo': 'Address',
            'Il tuo nome': 'Your first name',
            'Il tuo cognome': 'Your last name',
            'email@esempio.it': 'email@example.com',
            '+39 123 456 7890': '+1 123 456 7890',
            'Via/Piazza, Numero civico, CAP, Città, Provincia': 'Street/Plaza, Number, ZIP, City, State',
            'Inserisci l\'indirizzo': 'Enter your address',
            // Step 3
            'Esperienza:': 'Experience:',
            'Data:': 'Date:',
            'Orario:': 'Time:',
            'Ospiti:': 'Guests:',
            'Totale:': 'Total:',
            'Subtotale': 'Subtotal',
            'Sconto coupon': 'Coupon discount',
            'Gift Card': 'Gift Card',
            'Pagamento sicuro': 'Secure payment',
            'Il pagamento verrà elaborato al momento della conferma della prenotazione': 'Payment will be processed at the time of booking confirmation',
            // Extras modal
            'Seleziona extra': 'Select extras',
            'Chiudi': 'Close',
            'Salva': 'Save'
        }
    };
    
    // Funzione per aggiornare tutte le traduzioni
    function updateTranslations(lang) {
        const langCode = lang || 'it';
        const t = translations[langCode] || translations.it;
        
        // Crea mappa inversa per trovare il testo originale da quello tradotto
        const reverseMap = {};
        Object.keys(translations.it).forEach(key => {
            if (translations.en[key] && translations.en[key] !== translations.it[key]) {
                reverseMap[translations.en[key]] = key;
                reverseMap[translations.it[key]] = key;
            }
        });
        
        // Funzione helper per ottenere il testo tradotto
        function getTranslatedText(currentText) {
            // Se il testo corrente è già nella lingua target, non fare nulla
            if (t[currentText]) {
                return t[currentText];
            }
            // Se il testo corrente è nella lingua opposta, trova la chiave originale
            if (reverseMap[currentText]) {
                return t[reverseMap[currentText]];
            }
            // Altrimenti prova a trovare direttamente
            return t[currentText] || currentText;
        }
        
        // Aggiorna labels
        const labels = document.querySelectorAll('.field-label');
        labels.forEach(label => {
            const currentText = label.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                label.textContent = translated;
            }
        });
        
        // Aggiorna placeholders dropdown
        const datePlaceholder = document.querySelector('#date-dropdown .dropdown-text');
        if (datePlaceholder) {
            const currentText = datePlaceholder.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText || currentText === 'Seleziona data' || currentText === 'Select date') {
                datePlaceholder.textContent = t['Seleziona data'];
            }
        }
        
        const timePlaceholder = document.querySelector('#time-dropdown .dropdown-text');
        if (timePlaceholder) {
            const currentText = timePlaceholder.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText || currentText === 'Seleziona orario' || currentText === 'Select time' || currentText === 'Nessun orario disponibile' || currentText === 'No time slots available') {
                // Solo se è un placeholder, non se è un orario selezionato
                if (currentText === 'Seleziona orario' || currentText === 'Select time' || currentText === 'Nessun orario disponibile' || currentText === 'No time slots available') {
                    timePlaceholder.textContent = t['Seleziona orario'];
                }
            }
        }
        
        // Aggiorna bottoni
        const bookNowBtn = document.getElementById('continue-btn-1');
        if (bookNowBtn) {
            const currentText = bookNowBtn.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                bookNowBtn.textContent = translated;
            }
        }
        
        const confirmBtn = document.getElementById('confirm-btn');
        if (confirmBtn) {
            const currentText = confirmBtn.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                confirmBtn.textContent = translated;
            }
        }
        
        const backBtns = document.querySelectorAll('.btn-secondary');
        backBtns.forEach(btn => {
            const currentText = btn.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                btn.textContent = translated;
            }
        });
        
        // Aggiorna guest labels
        const guestLabels = document.querySelectorAll('.guest-label');
        guestLabels.forEach(label => {
            const currentText = label.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                label.textContent = translated;
            }
        });
        
        // Aggiorna summary labels
        const summaryLabels = document.querySelectorAll('.summary-item span');
        summaryLabels.forEach(span => {
            const currentText = span.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                span.textContent = translated;
            }
        });
        
        // Aggiorna "Gratis" nei prezzi
        const freeLabels = document.querySelectorAll('.guest-price');
        freeLabels.forEach(price => {
            const currentText = price.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                price.textContent = translated;
            }
        });
        
        // Aggiorna "Totale ospiti:" e "Totale prezzo:"
        const totalGuestsLabel = document.querySelector('.guest-summary .summary-row span');
        if (totalGuestsLabel) {
            const currentText = totalGuestsLabel.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                totalGuestsLabel.textContent = translated;
            }
        }
        
        const totalPriceLabel = document.querySelectorAll('.guest-summary .summary-row span')[1];
        if (totalPriceLabel) {
            const currentText = totalPriceLabel.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                totalPriceLabel.textContent = translated;
            }
        }
        
        // Aggiorna step 2 labels
        const step2Title = document.querySelector('.step-title');
        if (step2Title) {
            const currentText = step2Title.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                step2Title.textContent = translated;
            }
        }
        
        const formLabels = document.querySelectorAll('.form-label');
        formLabels.forEach(label => {
            const currentText = label.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                label.textContent = translated;
            }
        });
        
        const placeholders = document.querySelectorAll('input[placeholder], textarea[placeholder]');
        placeholders.forEach(input => {
            const placeholder = input.getAttribute('placeholder');
            const translated = getTranslatedText(placeholder);
            if (translated !== placeholder) {
                input.setAttribute('placeholder', translated);
            }
        });
        
        // Aggiorna extras modal
        const extrasModalTitle = document.querySelector('#extras-modal .extras-dialog > div:first-child > div:first-child');
        if (extrasModalTitle) {
            const currentText = extrasModalTitle.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                extrasModalTitle.textContent = translated;
            }
        }
        
        const extrasCancelBtn = document.getElementById('extras-cancel');
        if (extrasCancelBtn) {
            const currentText = extrasCancelBtn.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                extrasCancelBtn.textContent = translated;
            }
        }
        
        const extrasSaveBtn = document.getElementById('extras-save');
        if (extrasSaveBtn) {
            const currentText = extrasSaveBtn.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                extrasSaveBtn.textContent = translated;
            }
        }
        
        // Aggiorna "Nessun extra selezionato"
        const extrasSummary = document.getElementById('extras-summary-text');
        if (extrasSummary) {
            const currentText = extrasSummary.textContent.trim();
            const translated = getTranslatedText(currentText);
            if (translated !== currentText) {
                extrasSummary.textContent = translated;
            }
        }
        
        console.log('🌍 Translations updated to:', langCode);
    }
    
    // Helper Functions
    function toggleDropdown(dropdown) {
        if (dropdown && (dropdown.style.display === 'none' || !dropdown.style.display)) {
            hideAllDropdowns();
            dropdown.style.display = 'block';
            if (dropdown.parentElement) {
                dropdown.parentElement.classList.add('open');
            }
        } else {
            hideDropdown(dropdown);
        }
    }
    
    function hideDropdown(dropdown) {
        if (dropdown) {
            dropdown.style.display = 'none';
            if (dropdown.parentElement) {
                dropdown.parentElement.classList.remove('open');
            }
        }
    }
    
    function hideAllDropdowns() {
        document.querySelectorAll('.dropdown-options').forEach(dropdown => {
            hideDropdown(dropdown);
        });
    }
        
    function updateGuestTotal() {
        const adultsElement = document.getElementById('adults-count');
        const teensElement = document.getElementById('teens_9_17-count');
        const childrenElement = document.getElementById('children_5_8-count');
        const babiesElement = document.getElementById('babies_0_4-count');
        const guestsInput = document.querySelector('input[name="guests"]');
        const totalGuestsElement = document.getElementById('total-guests');
        const totalPriceElement = document.getElementById('total-price');
        
        if (!adultsElement || !guestsDisplay || !guestsInput) {
            console.warn('⚠️ Elementi per il conteggio ospiti non trovati');
            return;
        }
        
        const adults = parseInt(adultsElement.textContent) || 0;
        const teens = parseInt(teensElement ? teensElement.textContent : '0') || 0;
        const children = parseInt(childrenElement ? childrenElement.textContent : '0') || 0;
        const babies = parseInt(babiesElement ? babiesElement.textContent : '0') || 0;
        
        const total = adults + teens + children + babies;
        
        // Aggiorna display principale
        guestsDisplay.textContent = total;
        guestsInput.value = total;
        
        // Aggiorna riepilogo
        if (totalGuestsElement) {
            totalGuestsElement.textContent = total;
        }
        
        // Calcola prezzo totale
        const basePrice = <?php echo $experience['price']; ?>;
        
        // Recupera i prezzi dal database
        let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
        let childPrice = <?php echo json_encode($experience['child_price']); ?>;
        let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
        
        // Debug dei valori originali
        console.log('🔍 DEBUG - Valori originali dal database:', {
            experience_id: <?php echo $experience['id']; ?>,
            basePrice: basePrice,
            teen_price_db_raw: <?php echo json_encode($experience['teen_price']); ?>,
            child_price_db_raw: <?php echo json_encode($experience['child_price']); ?>,
            baby_price_db_raw: <?php echo json_encode($experience['baby_price'] ?? null); ?>,
            teen_price_js: teenPrice,
            child_price_js: childPrice,
            baby_price_js: babyPrice
        });
        
        // Converti i valori in numeri e gestisci i casi null/undefined/NaN
        const originalTeenPrice = teenPrice;
        const originalChildPrice = childPrice;
        const originalBabyPrice = babyPrice;
        
        teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
        childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
        babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
        
        // Log dei valori finali
        console.log('🔍 PREZZI FINALI dopo conversione:', {
            basePrice: basePrice,
            originalTeenPrice: originalTeenPrice,
            originalChildPrice: originalChildPrice,
            originalBabyPrice: originalBabyPrice,
            teenPrice: teenPrice,
            childPrice: childPrice,
            babyPrice: babyPrice
        });
        
        // Extras total
        let extrasTotal = 0;
        document.querySelectorAll('.extra-row').forEach(row => {
            const price = parseFloat(row.dataset.price || '0');
            const qtyInput = row.querySelector('.extra-qty');
            const qty = parseInt(qtyInput ? qtyInput.value : '0') || 0;
            extrasTotal += price * qty;
            const line = row.querySelector('.extra-line-total');
            if (line) { line.textContent = '€' + (price * qty).toLocaleString('it-IT'); }
        });

        const totalPrice = (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice) + extrasTotal;
        
        if (totalPriceElement) {
            totalPriceElement.textContent = '€' + totalPrice.toLocaleString('it-IT');
        }
        
        console.log('👥 Guest total updated:', total, 'Price:', totalPrice, 'Base Price:', basePrice, 'Teen Price:', teenPrice, 'Child Price:', childPrice, 'Baby Price:', babyPrice, 'Calcolo:', `(${adults} × ${basePrice}) + (${teens} × ${teenPrice}) + (${children} × ${childPrice}) + (${babies} × ${babyPrice}) = ${totalPrice}`);
    }
    
    function saveGuestSelection() {
        const adultsElement = document.getElementById('adults-count');
        const teensElement = document.getElementById('teens_9_17-count');
        const childrenElement = document.getElementById('children_5_8-count');
        const babiesElement = document.getElementById('babies_0_4-count');
        
        if (!adultsElement) {
            console.warn('⚠️ Elemento adults-count non trovato');
            return;
        }
        
        const adults = parseInt(adultsElement.textContent) || 0;
        const teens = parseInt(teensElement ? teensElement.textContent : '0') || 0;
        const children = parseInt(childrenElement ? childrenElement.textContent : '0') || 0;
        const babies = parseInt(babiesElement ? babiesElement.textContent : '0') || 0;
        const total = adults + teens + children + babies;
        
        // Calcola prezzi
        const basePrice = <?php echo $experience['price']; ?>;
        
        // Recupera i prezzi dal database
        let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
        let childPrice = <?php echo json_encode($experience['child_price']); ?>;
        let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
        
        // Converti i valori in numeri e gestisci i casi null/undefined/NaN
        teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
        childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
        babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
        
        const totalPrice = (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice);
        
        const selection = {
            adults: adults,
            teens_9_17: teens,
            children_5_8: children,
            babies_0_4: babies,
            total: total,
            totalPrice: totalPrice,
            timestamp: Date.now()
        };
        
        localStorage.setItem('guestSelection', JSON.stringify(selection));
        
        const adultsInput = document.querySelector('input[name="adults"]');
        const teensInput = document.querySelector('input[name="teens_9_17"]');
        const childrenInput = document.querySelector('input[name="children_5_8"]');
        const babiesInput = document.querySelector('input[name="babies_0_4"]');
        const guestsInput = document.querySelector('input[name="guests"]');
        
        if (adultsInput) adultsInput.value = adults;
        if (teensInput) teensInput.value = teens;
        if (childrenInput) childrenInput.value = children;
        if (babiesInput) babiesInput.value = babies;
        if (guestsInput) guestsInput.value = total;
        
        console.log('💾 Guest selection saved:', selection);
    }
    
    function loadSavedGuestSelection() {
        const saved = localStorage.getItem('guestSelection');
        if (saved) {
            try {
                const selection = JSON.parse(saved);
                const now = Date.now();
                
                if (now - selection.timestamp < 24 * 60 * 60 * 1000) {
                    const adultsElement = document.getElementById('adults-count');
                    const teensElement = document.getElementById('teens_9_17-count');
                    const childrenElement = document.getElementById('children_5_8-count');
                    const babiesElement = document.getElementById('babies_0_4-count');
                    
                    if (adultsElement) adultsElement.textContent = selection.adults;
                    if (teensElement) teensElement.textContent = selection.teens_9_17 || selection.teens || 0;
                    if (childrenElement) childrenElement.textContent = selection.children_5_8 || selection.children || 0;
                    if (babiesElement) babiesElement.textContent = selection.babies_0_4 || 0;
                    
                    const adultsInput = document.querySelector('input[name="adults"]');
                    const teensInput = document.querySelector('input[name="teens_9_17"]');
                    const childrenInput = document.querySelector('input[name="children_5_8"]');
                    const babiesInput = document.querySelector('input[name="babies_0_4"]');
                    const guestsInput = document.querySelector('input[name="guests"]');
                    
                    if (adultsInput) adultsInput.value = selection.adults;
                    if (teensInput) teensInput.value = selection.teens_9_17 || selection.teens || 0;
                    if (childrenInput) childrenInput.value = selection.children_5_8 || selection.children || 0;
                    if (babiesInput) babiesInput.value = selection.babies_0_4 || 0;
                    if (guestsInput) guestsInput.value = selection.total;
                    
                    updateGuestTotal();
                    console.log('📂 Loaded saved guest selection:', selection);
                }
            } catch (error) {
                console.error('❌ Error loading saved guest selection:', error);
            }
        }
    }
    
    // Carica selezione ospiti salvata
    loadSavedGuestSelection();
    
    // Language Dropdown
    const languageDropdown = document.getElementById('language-dropdown');
    const languageOptions = document.getElementById('language-options');
    const languageInput = document.querySelector('input[name="selected_language"]');
    
    if (languageDropdown && languageOptions) {
    languageDropdown.addEventListener('click', function() {
        toggleDropdown(languageOptions);
    });
    }
    
    if (languageOptions) {
        languageOptions.addEventListener('click', function(e) {
            // Usa closest per catturare sempre il click sull'opzione
            const option = e.target.closest('.dropdown-option');
            if (!option) return;
            const value = option.dataset.value;
            const text = option.textContent.trim();

            if (languageDropdown) {
                const textElement = languageDropdown.querySelector('.dropdown-text');
                if (textElement) textElement.textContent = text;
            }
            if (languageInput) languageInput.value = value;
            hideDropdown(languageOptions);

            console.log('🌍 Language selected (fixed):', value, text);
            
            // Aggiorna tutte le traduzioni quando cambia la lingua
            updateTranslations(value);
            
            // Aggiorna anche i messaggi di validazione se necessario
            validateCapacityAndShowWarning();
        });
    }
    
    // Inizializza traduzioni con la lingua corrente (dal form, che è già impostata in base alla lingua della pagina)
    const initialLanguage = languageInput ? languageInput.value : '<?php echo $default_booking_language; ?>';
    if (languageInput) {
        languageInput.value = initialLanguage;
    }
    updateTranslations(initialLanguage);
    
    // Guests Dropdown - Già definiti globalmente all'inizio
    
    if (guestsDropdown && guestsOptions) {
    guestsDropdown.addEventListener('click', function() {
        toggleDropdown(guestsOptions);
    });
        
        // Chiudi dropdown quando si clicca fuori
        document.addEventListener('click', function(e) {
            if (guestsDropdown && guestsOptions && !guestsDropdown.contains(e.target) && !guestsOptions.contains(e.target)) {
                hideDropdown(guestsOptions);
            }
        });
    }
    
    // Quantity Controls
    const qtyButtons = document.querySelectorAll('.qty-btn');
    
    if (qtyButtons.length > 0) {
    qtyButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            const target = this.dataset.target;
            const isPlus = this.classList.contains('plus');
            const countElement = document.getElementById(target + '-count');
            const hiddenInput = document.querySelector(`input[name="${target}"]`);
            
                if (!countElement) {
                    console.warn(`⚠️ Elemento ${target}-count non trovato`);
                    return;
                }
                
                let currentValue = parseInt(countElement.textContent) || 0;
            
            if (isPlus) {
                currentValue++;
            } else {
                currentValue = Math.max(0, currentValue - 1);
            }
            
            if (target === 'adults' && currentValue < 1) {
                currentValue = 1;
            }
            
            countElement.textContent = currentValue;
            if (hiddenInput) hiddenInput.value = currentValue;
            
            // Aggiungi animazione
            countElement.classList.add('updated');
            setTimeout(() => {
                countElement.classList.remove('updated');
            }, 300);
            
            updateGuestTotal();
                saveGuestSelection();
                
                // Non chiudiamo più automaticamente il dropdown
                // setTimeout(() => {
                //     if (guestsOptions) hideDropdown(guestsOptions);
                // }, 300);
        });
    });
    }
    
    // Date Dropdown (usando la logica originale)
    const dateDropdown = document.getElementById('date-dropdown');
    const datePicker = document.getElementById('date-picker');
    
    if (dateDropdown && datePicker) {
    dateDropdown.addEventListener('click', function() {
        datePicker.click();
    });
    }
    
    // Initialize Flatpickr (logica originale che funzionava)
    if (datePicker) {
    const datePickerInstance = flatpickr(datePicker, {
        locale: 'it',
        dateFormat: 'd/m/Y',
        minDate: 'today',
        maxDate: new Date().fp_incr(90),
        static: true,
        onChange: function(selectedDates, dateStr) {
            console.log('📅 Data selezionata:', dateStr, selectedDates);
            if (dateStr && selectedDates[0]) {
                // Aggiorna dropdown
                dateDropdown.querySelector('.dropdown-text').textContent = dateStr;
                
                // Debug completo della data
                const selectedDate = selectedDates[0];
                console.log('🔍 Debug data completo:');
                console.log('  - selectedDate:', selectedDate);
                console.log('  - getFullYear():', selectedDate.getFullYear());
                console.log('  - getMonth():', selectedDate.getMonth());
                console.log('  - getDate():', selectedDate.getDate());
                console.log('  - toString():', selectedDate.toString());
                console.log('  - toISOString():', selectedDate.toISOString());
                
                // Funzione ROBUSTA per ottenere data locale senza problemi di fuso orario
                function getLocalDateString(date) {
                    // Crea una nuova data compensando il fuso orario
                    const localDate = new Date(date.getTime() - (date.getTimezoneOffset() * 60000));
                    const year = localDate.getFullYear();
                    const month = String(localDate.getMonth() + 1).padStart(2, '0');
                    const day = String(localDate.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                }
                
                // METODO ALTERNATIVO: Usa dateStr da Flatpickr e convertilo
                const dateParts = dateStr.split('/'); // "16/08/2025" → ["16", "08", "2025"]
                const alternativeDate = `${dateParts[2]}-${dateParts[1]}-${dateParts[0]}`; // "2025-08-16"
                
                const localDateString = getLocalDateString(selectedDate);
                
                console.log('🔄 Confronto metodi conversione:');
                console.log('  - Metodo 1 (getLocalDateString):', localDateString);
                console.log('  - Metodo 2 (da dateStr):', alternativeDate);
                
                // Usa il metodo che da il risultato corretto
                const finalDate = alternativeDate;
                console.log('🗓️ Data finale usata per API:', finalDate);
                
                // Aggiorna campo hidden per booking_date
                const hiddenDateInput = document.querySelector('input[name="booking_date"]');
                if (hiddenDateInput) {
                    hiddenDateInput.value = finalDate;
                }
                
                // Aggiorna anche il campo date
                document.querySelector('input[name="date"]').value = finalDate;
                
                // Carica time slots con la logica originale
                loadTimeSlots(finalDate);
                validateForm();
            }
        }
    });
    }
    
    // Time Dropdown (mostrerà gli slot caricati automaticamente)
    const timeDropdown = document.getElementById('time-dropdown');
    const timeOptions = document.getElementById('time-options');
    
    // Capacità slot selezionato (per validazione immediata)
    let selectedSlotAvailable = null;
    
    // Funzioni helper per ottenere messaggi tradotti dinamicamente
    function getCapacityMessage(lang) {
        const t = translations[lang] || translations.it;
        return t['Not enough seats for the selected time. Available: '];
    }
    
    function getMinGuestsMessage(lang) {
        const t = translations[lang] || translations.it;
        return t['Minimum number of participants required: '];
    }
    
    function getMaxGuestsMessage(lang) {
        const t = translations[lang] || translations.it;
        return t['Maximum number of participants allowed: '] || 'Maximum number of participants allowed: ';
    }

    if (timeDropdown && timeOptions) {
    timeDropdown.addEventListener('click', function() {
        if (timeOptions.children.length > 0) {
            toggleDropdown(timeOptions);
        }
    });
    }
    
    if (timeOptions) {
    timeOptions.addEventListener('click', function(e) {
        // Cerca il dropdown-option più vicino (perché potrebbe essere cliccato su time-info)
        const option = e.target.closest('.dropdown-option');
        if (option && !option.classList.contains('disabled') && !option.classList.contains('loading') && !option.classList.contains('error')) {
            const timeValue = option.dataset.value;
            const timeElement = option.querySelector('.time');
            const timeText = timeElement ? timeElement.textContent : timeValue;
            // Salva la capacità disponibile dello slot selezionato
            selectedSlotAvailable = parseInt(option.dataset.available, 10);
            
            timeDropdown.querySelector('.dropdown-text').textContent = timeText;
            document.querySelector('input[name="time"]').value = timeValue;
            document.querySelector('input[name="booking_time"]').value = timeValue;
            hideDropdown(timeOptions);
            
            console.log('⏰ Time selected:', timeValue, 'Display:', timeText);
            validateCapacityAndShowWarning();
            validateForm();
        }
    });
    }
    
    // Step Navigation
    const continueBtn1 = document.getElementById('continue-btn-1');
    const backBtn2 = document.getElementById('back-btn-2');
    const continueBtn2 = document.getElementById('continue-btn-2');
    const backBtn3 = document.getElementById('back-btn-3');
    const confirmBtn = document.getElementById('confirm-btn');
    
    // Step 1 -> Step 2
    if (continueBtn1) {
    continueBtn1.addEventListener('click', function() {
        if (!continueBtn1.disabled) {
            showStep(2);
        }
    });
    }
    
    // Step 2 -> Step 1
    if (backBtn2) {
    backBtn2.addEventListener('click', function() {
        showStep(1);
    });
    }
    
    // Step 2 -> Step 3
    if (continueBtn2) {
    continueBtn2.addEventListener('click', function() {
        if (validateStep2()) {
            updateSummary();
            showStep(3);
        }
    });
    }
    
    // Step 3 -> Step 2
    if (backBtn3) {
        backBtn3.addEventListener('click', function() {
            showStep(2);
        });
    }
    
    // Confirm Booking
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            submitBooking();
        });
    }
    
    // Helper Functions
    function toggleDropdown(dropdown) {
        if (dropdown.style.display === 'none' || !dropdown.style.display) {
            hideAllDropdowns();
            dropdown.style.display = 'block';
            dropdown.parentElement.classList.add('open');
        } else {
            hideDropdown(dropdown);
        }
    }
    
    function hideDropdown(dropdown) {
        dropdown.style.display = 'none';
        dropdown.parentElement.classList.remove('open');
    }
    
    function hideAllDropdowns() {
        document.querySelectorAll('.dropdown-options').forEach(dropdown => {
            hideDropdown(dropdown);
        });
    }
    
    function updateGuestTotal() {
        const adultsElement = document.getElementById('adults-count');
        const teensElement = document.getElementById('teens_9_17-count');
        const childrenElement = document.getElementById('children_5_8-count');
        const guestsInput = document.querySelector('input[name="guests"]');
        const totalGuestsElement = document.getElementById('total-guests');
        const totalPriceElement = document.getElementById('total-price');
        
        // Verifica che tutti gli elementi esistano
        if (!adultsElement || !guestsDisplay || !guestsInput) {
            console.warn('⚠️ Elementi per il conteggio ospiti non trovati');
            return;
        }
        
        const adults = parseInt(adultsElement.textContent) || 0;
        const teens = parseInt(teensElement ? teensElement.textContent : '0') || 0;
        const children = parseInt(childrenElement ? childrenElement.textContent : '0') || 0;
        const babies = parseInt(document.getElementById('babies_0_4-count') ? document.getElementById('babies_0_4-count').textContent : '0') || 0;
        
        const total = adults + teens + children + babies;
        
        // Aggiorna display principale
        guestsDisplay.textContent = total;
        guestsInput.value = total;
        
        // Aggiungi animazione per evidenziare il cambio
        guestsDisplay.style.transform = 'scale(1.2)';
        guestsDisplay.style.color = '#4CAF50';
        setTimeout(() => {
            guestsDisplay.style.transform = 'scale(1)';
            guestsDisplay.style.color = '';
        }, 200);
        
        // Aggiorna riepilogo
        if (totalGuestsElement) {
            totalGuestsElement.textContent = total;
        }
        
        // Calcola prezzo totale
        const basePrice = <?php echo $experience['price']; ?>;
        
        // Recupera i prezzi dal database
        let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
        let childPrice = <?php echo json_encode($experience['child_price']); ?>;
        let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
        
        // Converti i valori in numeri e gestisci i casi null/undefined/NaN
        teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
        childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
        babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
        
        const totalPrice = (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice);
        
        if (totalPriceElement) {
            totalPriceElement.textContent = '€' + totalPrice.toLocaleString('it-IT');
        }
        
        // Aggiorna campi hidden per il database
        const adultsInput = document.querySelector('input[name="adults"]');
        const teensInput = document.querySelector('input[name="teens_9_17"]');
        const childrenInput = document.querySelector('input[name="children_5_8"]');
        const babiesInput = document.querySelector('input[name="babies_0_4"]');
        
        if (adultsInput) adultsInput.value = adults;
        if (teensInput) teensInput.value = teens;
        if (childrenInput) childrenInput.value = children;
        if (babiesInput) babiesInput.value = babies;
        
        console.log('👥 Guest total updated:', total, 'Price:', totalPrice);
        // Validazione capacità immediata
        validateCapacityAndShowWarning();
    }
    
    function saveGuestSelection() {
        const adultsElement = document.getElementById('adults-count');
        const teensElement = document.getElementById('teens_9_17-count');
        const childrenElement = document.getElementById('children_5_8-count');
        const babiesElement = document.getElementById('babies_0_4-count');
        
        // Verifica che gli elementi esistano
        if (!adultsElement) {
            console.warn('⚠️ Elemento adults-count non trovato');
            return;
        }
        
        const adults = parseInt(adultsElement.textContent) || 0;
        const teens = parseInt(teensElement ? teensElement.textContent : '0') || 0;
        const children = parseInt(childrenElement ? childrenElement.textContent : '0') || 0;
        const babies = parseInt(babiesElement ? babiesElement.textContent : '0') || 0;
        const total = adults + teens + children + babies;
        
        // Calcola prezzi
        const basePrice = <?php echo $experience['price']; ?>;
        
        // Recupera i prezzi dal database
        let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
        let childPrice = <?php echo json_encode($experience['child_price']); ?>;
        let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
        
        // Converti i valori in numeri e gestisci i casi null/undefined/NaN
        teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
        childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
        babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
        const totalPrice = (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice);
        
        const selection = {
            adults: adults,
            teens_9_17: teens,
            children_5_8: children,
            babies_0_4: babies,
            total: total,
            totalPrice: totalPrice,
            timestamp: Date.now()
        };
        
        localStorage.setItem('guestSelection', JSON.stringify(selection));
        
        // Aggiorna tutti i campi hidden
        const adultsInput = document.querySelector('input[name="adults"]');
        const teensInput = document.querySelector('input[name="teens_9_17"]');
        const childrenInput = document.querySelector('input[name="children_5_8"]');
        const babiesInput = document.querySelector('input[name="babies_0_4"]');
        const guestsInput = document.querySelector('input[name="guests"]');
        
        if (adultsInput) adultsInput.value = adults;
        if (teensInput) teensInput.value = teens;
        if (childrenInput) childrenInput.value = children;
        if (babiesInput) babiesInput.value = babies;
        if (guestsInput) guestsInput.value = total;
        
        console.log('💾 Guest selection saved:', selection);
        
        // Mostra feedback visivo
        showGuestSelectionFeedback(total);
    }
    
    function showGuestSelectionFeedback(total) {
        // Crea o aggiorna un elemento di feedback temporaneo
        let feedback = document.getElementById('guest-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.id = 'guest-feedback';
            feedback.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #4CAF50;
                color: white;
                padding: 10px 20px;
                border-radius: 5px;
                font-size: 14px;
                z-index: 10000;
                opacity: 0;
                transform: translateY(-20px);
                transition: all 0.3s ease;
            `;
            document.body.appendChild(feedback);
        }
        
        feedback.textContent = `${total} ospiti selezionati`;
        feedback.style.opacity = '1';
        feedback.style.transform = 'translateY(0)';
        
        // Nascondi dopo 2 secondi
        setTimeout(() => {
            feedback.style.opacity = '0';
            feedback.style.transform = 'translateY(-20px)';
        }, 2000);
    }
    
    function loadSavedGuestSelection() {
        const saved = localStorage.getItem('guestSelection');
        if (saved) {
            try {
                const selection = JSON.parse(saved);
                const now = Date.now();
                
                // Carica solo se la selezione è recente (ultime 24 ore)
                if (now - selection.timestamp < 24 * 60 * 60 * 1000) {
                    const adultsElement = document.getElementById('adults-count');
                    const teensElement = document.getElementById('teens_9_17-count');
                    const childrenElement = document.getElementById('children_5_8-count');
                    
                    if (adultsElement) adultsElement.textContent = selection.adults;
                    if (teensElement) teensElement.textContent = selection.teens_9_17 || selection.teens || 0;
                    if (childrenElement) childrenElement.textContent = selection.children_5_8 || selection.children || 0;
                    
                    // Aggiorna i campi hidden
                    const adultsInput = document.querySelector('input[name="adults"]');
                    const teensInput = document.querySelector('input[name="teens_9_17"]');
                    const childrenInput = document.querySelector('input[name="children_5_8"]');
                    const guestsInput = document.querySelector('input[name="guests"]');
                    
                    if (adultsInput) adultsInput.value = selection.adults;
                    if (teensInput) teensInput.value = selection.teens_9_17 || selection.teens || 0;
                    if (childrenInput) childrenInput.value = selection.children_5_8 || selection.children || 0;
                    if (guestsInput) guestsInput.value = selection.total;
                    
                    // Aggiorna display e riepilogo
                    updateGuestTotal();
                    
                    console.log('📂 Loaded saved guest selection:', selection);
                }
            } catch (error) {
                console.error('❌ Error loading saved guest selection:', error);
            }
        }
    }

    // ===== Extras UI handlers (if present) =====
    const extrasChips = document.getElementById('extras-chips');
    const extrasList = document.getElementById('extras-list');
    const extrasDropdown = document.getElementById('extras-dropdown');
    const extrasModal = document.getElementById('extras-modal');
    const extrasBackdrop = extrasModal ? extrasModal.querySelector('.extras-backdrop') : null;
    const extrasClose = document.getElementById('extras-close');
    const extrasCancel = document.getElementById('extras-cancel');
    const extrasSave = document.getElementById('extras-save');
    const extrasSummaryText = document.getElementById('extras-summary-text');
    function syncExtrasSummary() { updateGuestTotal(); }
    function addExtraRow(extra) {
        if (!extrasList) return;
        if (extrasList.querySelector(`.extra-row[data-extra-id="${extra.id}"]`)) return;
        const div = document.createElement('div');
        div.className = 'extra-row';
        div.dataset.extraId = String(extra.id);
        div.dataset.price = String(extra.price);
        div.innerHTML = `
            <div style="display:flex;align-items:center;gap:10px;background:#fafafa;border:1px solid #eee;padding:10px;border-radius:10px;">
                <div style="flex:1;">
                    <div class=\"extra-name\" style=\"font-weight:600;color:#444;\">${extra.name}</div>
                    <div style=\"font-size:12px;color:#777;\">Prezzo: €${(parseFloat(extra.price)||0).toLocaleString('it-IT')} • Max: ${extra.max}</div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <button type="button" class="qty-btn minus" aria-label="meno">−</button>
                    <input type="number" class="extra-qty" value="1" min="0" max="${extra.max}" style="width:60px;text-align:center;" />
                    <button type="button" class="qty-btn plus" aria-label="piu">+</button>
                </div>
                <div class="extra-line-total" style="width:100px;text-align:right;font-weight:600;">€${(parseFloat(extra.price)||0).toLocaleString('it-IT')}</div>
                <button type="button" class="btn-step btn-secondary remove-extra" style="margin-left:8px;">Rimuovi</button>
            </div>`;
        extrasList.appendChild(div);
        syncExtrasSummary();
        updateExtrasSummaryLabel();
    }
    function openExtrasModal(){ if (extrasModal) extrasModal.style.display = 'block'; }
    function closeExtrasModal(){ if (extrasModal) extrasModal.style.display = 'none'; updateExtrasSummaryLabel(); }
    function updateExtrasSummaryLabel(){
        const items = Array.from(document.querySelectorAll('.extra-row'));
        if (!extrasSummaryText) return;
        if (items.length === 0) { extrasSummaryText.textContent = 'Nessun extra selezionato'; return; }
        const labels = items.map(row => {
            const name = row.querySelector('.extra-name')?.textContent?.trim() || 'Extra';
            const qty = parseInt(row.querySelector('.extra-qty')?.value || '0') || 0;
            return qty > 1 ? `${name} ×${qty}` : name;
        });
        extrasSummaryText.textContent = labels.join(', ');
    }

    extrasDropdown?.addEventListener('click', openExtrasModal);
    extrasBackdrop?.addEventListener('click', closeExtrasModal);
    extrasClose?.addEventListener('click', closeExtrasModal);
    extrasCancel?.addEventListener('click', closeExtrasModal);
    extrasSave?.addEventListener('click', closeExtrasModal);

    extrasChips?.addEventListener('click', (e)=>{
        const btn = e.target.closest('.extra-chip');
        if (!btn) return;
        btn.classList.toggle('active');
        const extra = {
            id: parseInt(btn.dataset.extraId),
            name: btn.dataset.name,
            price: parseFloat(btn.dataset.price||'0'),
            max: parseInt(btn.dataset.max||'0')
        };
        if (btn.classList.contains('active')) {
            btn.style.background = '#ede9fe';
            btn.style.borderColor = '#c4b5fd';
            btn.style.color = '#5b21b6';
            addExtraRow(extra);
        } else {
            btn.style.background = '#f1f1f1';
            btn.style.borderColor = '#ddd';
            btn.style.color = '#555';
            const row = extrasList?.querySelector(`.extra-row[data-extra-id="${extra.id}"]`);
            if (row) row.remove();
            syncExtrasSummary();
            updateExtrasSummaryLabel();
        }
    });
    extrasList?.addEventListener('click', (e)=>{
        const row = e.target.closest('.extra-row');
        if (!row) return;
        const qtyInput = row.querySelector('.extra-qty');
        if (e.target.classList.contains('plus')) { qtyInput.stepUp(); }
        if (e.target.classList.contains('minus')) { qtyInput.stepDown(); }
        if (e.target.classList.contains('remove-extra')) {
            const id = row.dataset.extraId;
            row.remove();
            const chip = extrasChips?.querySelector(`.extra-chip[data-extra-id="${id}"]`);
            if (chip) { chip.classList.remove('active'); chip.style.background='#f1f1f1'; chip.style.borderColor='#ddd'; chip.style.color='#555'; }
        }
        syncExtrasSummary();
        updateExtrasSummaryLabel();
    });
    
    // Logica originale loadTimeSlots che funzionava
    async function loadTimeSlots(date) {
        try {
            console.log('⏰ Caricamento time slots per:', date);
            
            const timeOptions = document.getElementById('time-options');
            const timeDropdown = document.getElementById('time-dropdown');
            
            if (!timeOptions) {
                console.error('❌ Time options container non trovato');
                return;
            }
            
            // Ottieni la lingua corrente per le traduzioni
            const currentLang = languageInput ? languageInput.value : 'it';
            const t = translations[currentLang] || translations.it;
            
            // Mostra loading
            timeOptions.innerHTML = `<div class="dropdown-option loading">${t['Caricamento orari...']}</div>`;
            
            // Chiamata API robusta (logica originale)
            const experienceId = <?php echo $experience_id; ?>;
            const url = `api/experience-slots.php?experience_id=${experienceId}&date=${date}`;
            console.log('🌐 Chiamata API:', url);
            
            const response = await fetch(url);
            const data = await response.json();
            
            console.log('📊 Risposta API slots:', data);
            
            if (!data.success) {
                throw new Error(data.error || t['Errore nel caricamento degli orari.']);
            }
            
            // Render time slots (logica originale adattata)
            renderTimeSlots(data.slots);
            
        } catch (error) {
            console.error('❌ Errore caricamento time slots:', error);
            const timeOptions = document.getElementById('time-options');
            if (timeOptions) {
                // Ottieni la lingua corrente per le traduzioni
                const currentLang = languageInput ? languageInput.value : 'it';
                const t = translations[currentLang] || translations.it;
                
                timeOptions.innerHTML = `
                    <div class="dropdown-option error">
                        ${t['Errore nel caricamento degli orari.']} 
                        <button onclick="loadTimeSlots('${date}')">${t['Riprova']}</button>
                    </div>
                `;
            }
        }
    }
    
    function renderTimeSlots(slots) {
        console.log('🎨 Rendering time slots:', slots);
        
        const timeOptions = document.getElementById('time-options');
        const timeDropdown = document.getElementById('time-dropdown');
        
        if (!timeOptions) return;
        
        // Ottieni la lingua corrente per le traduzioni
        const currentLang = languageInput ? languageInput.value : 'it';
        const t = translations[currentLang] || translations.it;
        
        if (!slots || slots.length === 0) {
            timeOptions.innerHTML = `<div class="dropdown-option">${t['Nessun orario disponibile per questa data']}</div>`;
            timeDropdown.querySelector('.dropdown-text').textContent = t['Nessun orario disponibile'];
            return;
        }
        
        // Pulisci container
        timeOptions.innerHTML = '';
        
        // Crea opzioni per ogni slot
        slots.forEach(slot => {
            const availableText = slot.available > 0 ? 
                `${slot.available} ${t['posti disponibili']}` : 
                t['Esaurito'];
                
            const isDisabled = slot.available === 0;
            
            const option = document.createElement('div');
            option.className = `dropdown-option ${isDisabled ? 'disabled' : ''}`;
            option.dataset.value = slot.time;
            option.dataset.available = slot.available;
            if (slot.override_id) {
                option.dataset.overrideId = slot.override_id;
            }
            
            option.innerHTML = `
                <div class="time-info">
                    <span class="time">${slot.display_time || slot.time}</span>
                    <small class="availability">${availableText}</small>
                </div>
            `;
            
            if (!isDisabled) {
                timeOptions.appendChild(option);
            }
        });
        
        // Reset dropdown text
        timeDropdown.querySelector('.dropdown-text').textContent = t['Seleziona orario'];
        document.querySelector('input[name="time"]').value = '';
        document.querySelector('input[name="booking_time"]').value = '';
        selectedSlotAvailable = null;
        const capacityWarning = document.getElementById('capacity-warning');
        if (capacityWarning) capacityWarning.style.display = 'none';
        
        console.log('✅ Time slots renderizzati');
    }
    
    function validateForm() {
        const language = languageInput.value;
        const date = document.querySelector('input[name="date"]').value;
        const time = document.querySelector('input[name="time"]').value;
        const bookingTime = document.querySelector('input[name="booking_time"]').value;
        const guests = parseInt(document.querySelector('input[name="guests"]').value) || 0;
        const minGuests = parseInt(document.querySelector('input[name="min_guests"]').value) || 1;
        
        const baseValid = language && date && time && guests > 0;
        const minGuestsOk = guests >= minGuests;
        const capacityOk = (selectedSlotAvailable === null || isNaN(selectedSlotAvailable)) ? true : guests <= selectedSlotAvailable;
        const isValid = baseValid && minGuestsOk && capacityOk;
        
        continueBtn1.disabled = !isValid;
        
        // Debug dettagliato
        console.log('✅ Form validation:', { 
            language, 
            date, 
            time, 
            bookingTime,
            guests,
            minGuests,
            minGuestsOk,
            isValid,
            capacityOk,
            selectedSlotAvailable,
            button_disabled: continueBtn1.disabled,
            dropdown_date_text: dateDropdown.querySelector('.dropdown-text').textContent,
            dropdown_time_text: timeDropdown.querySelector('.dropdown-text').textContent
        });
    }

    // Mostra/Nasconde l'avviso di capacità e aggiorna il bottone continua
    function validateCapacityAndShowWarning() {
        const capacityWarning = document.getElementById('capacity-warning');
        if (!capacityWarning) return;
        const guests = parseInt(document.querySelector('input[name="guests"]').value) || 0;
        const minGuests = parseInt(document.querySelector('input[name="min_guests"]').value) || 1;
        
        // Ottieni la lingua corrente
        const currentLang = languageInput ? languageInput.value : 'it';
        
        // Controlla prima il minimo (più importante)
        if (guests < minGuests) {
            capacityWarning.textContent = getMinGuestsMessage(currentLang) + minGuests;
            capacityWarning.style.display = 'block';
            validateForm();
            return;
        }
        
        // Poi controlla il massimo disponibile nello slot
        if (selectedSlotAvailable !== null && !isNaN(selectedSlotAvailable)) {
            if (guests > selectedSlotAvailable) {
                capacityWarning.textContent = getCapacityMessage(currentLang) + selectedSlotAvailable;
                capacityWarning.style.display = 'block';
                validateForm();
                return;
            }
        }
        
        // Se tutto è ok, nascondi l'avviso
        capacityWarning.style.display = 'none';
        validateForm();
    }
    
    function showStep(stepNumber) {
        // Hide all steps
        document.querySelectorAll('.booking-step').forEach(step => {
            step.classList.remove('active');
        });
        
        // Show target step
        const targetStep = document.getElementById(`step-${stepNumber}`);
        if (targetStep) {
            targetStep.classList.add('active');
        }
        
        console.log('📋 Showing step:', stepNumber);

        // Keep the booking form centered in view when switching steps
        // Small timeout to allow layout to settle before scrolling
        setTimeout(() => {
            const bookingSection = document.getElementById('booking') || document.getElementById('step-form');
            if (bookingSection && typeof bookingSection.scrollIntoView === 'function') {
                bookingSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 50);
    }
    
    function validateStep2() {
        const firstName = document.querySelector('input[name="first_name"]').value.trim();
        const lastName = document.querySelector('input[name="last_name"]').value.trim();
        const email = document.querySelector('input[name="email"]').value.trim();
        const phone = document.querySelector('input[name="phone"]').value.trim();
        const privacyAccepted = document.querySelector('input[name="privacy_accepted"]').checked;
        
        const isValid = firstName && lastName && email && phone && privacyAccepted;
        
        console.log('✅ Step 2 validation:', { firstName, lastName, email, phone, privacyAccepted, isValid });
        
        continueBtn2.disabled = !isValid;
        return isValid;
    }
    
    function updateSummary() {
        // Aggiorna il riepilogo nello step 3
        const summaryDate = document.getElementById('summary-date');
        const summaryTime = document.getElementById('summary-time');
        const summaryGuests = document.getElementById('summary-guests');
        const summaryTotal = document.getElementById('summary-total');
        const summaryLanguage = document.getElementById('summary-language');
        const summaryName = document.getElementById('summary-name');
        const summaryEmail = document.getElementById('summary-email');
        
        // Ottieni la lingua corrente per le traduzioni
        const currentLang = languageInput ? languageInput.value : 'it';
        const t = translations[currentLang] || translations.it;
        
        if (summaryDate) summaryDate.textContent = dateDropdown.querySelector('.dropdown-text').textContent;
        if (summaryTime) summaryTime.textContent = timeDropdown.querySelector('.dropdown-text').textContent;
        if (summaryGuests) summaryGuests.textContent = guestsDisplay.textContent + ' ' + t['ospiti'];
        if (summaryLanguage) summaryLanguage.textContent = languageDropdown.querySelector('.dropdown-text').textContent;
        if (summaryName) summaryName.textContent = document.querySelector('input[name="first_name"]').value + ' ' + document.querySelector('input[name="last_name"]').value;
        if (summaryEmail) summaryEmail.textContent = document.querySelector('input[name="email"]').value;
        
        // Ricalcola il prezzo totale e breakdown
        if (summaryTotal) {
            const adults = parseInt(document.getElementById('adults-count').textContent) || 0;
            const teens = parseInt(document.getElementById('teens_9_17-count').textContent) || 0;
            const children = parseInt(document.getElementById('children_5_8-count').textContent) || 0;
            const babies = parseInt(document.getElementById('babies_0_4-count').textContent) || 0;
            
            const basePrice = <?php echo $experience['price']; ?>;
            let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
            let childPrice = <?php echo json_encode($experience['child_price']); ?>;
            let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
            
            // Converti i valori in numeri e gestisci i casi null/undefined/NaN
            teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
            childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
            babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
            
            // Extras
            let extrasTotal = 0; 
            const extrasLines = [];
            document.querySelectorAll('.extra-row').forEach(row => {
                const price = parseFloat(row.dataset.price || '0');
                const qty = parseInt(row.querySelector('.extra-qty')?.value || '0') || 0;
                const name = row.querySelector('.extra-name')?.textContent?.trim() || 'Extra';
                const line = price * qty;
                if (qty > 0) { extrasTotal += line; extrasLines.push(`${name} ×${qty} (€${line.toLocaleString('it-IT')})`); }
            });
            const totalPrice = (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice) + extrasTotal;
            
            // Calcola sconti e totale finale
                const subtotalRow = document.getElementById('summary-subtotal-row');
                const subtotalVal = document.getElementById('summary-subtotal');
                const discountRow = document.getElementById('summary-discount-row');
                const discountLabel = document.getElementById('summary-discount-label');
                const discountVal = document.getElementById('summary-discount');
            const giftCardRow = document.getElementById('summary-giftcard-row');
            const giftCardLabel = document.getElementById('summary-giftcard-label');
            const giftCardVal = document.getElementById('summary-giftcard');
            
            let currentTotal = totalPrice;
            let showBreakdown = false;
            
            // Applica sconto unificato
            let totalDiscount = 0;
            
            if (typeof appliedDiscount !== 'undefined' && appliedDiscount && discountType) {
                showBreakdown = true;
                
                if (discountType === 'coupon') {
                    // Logica coupon
                    if (appliedDiscount.discount_type === 'percentage') {
                        totalDiscount = currentTotal * (appliedDiscount.discount_value / 100);
                } else {
                        totalDiscount = parseFloat(appliedDiscount.discount_value || 0);
                }
                    
                if (discountRow && discountLabel && discountVal) {
                    discountRow.style.display = 'flex';
                        discountLabel.textContent = appliedDiscount.discount_type === 'percentage' 
                            ? `Sconto coupon (${appliedDiscount.code} − ${appliedDiscount.discount_value}%)`
                            : `Sconto coupon (${appliedDiscount.code})`;
                        discountVal.textContent = '-€' + totalDiscount.toLocaleString('it-IT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    }
                    if (giftCardRow) giftCardRow.style.display = 'none';
                    
                } else if (discountType === 'gift_card') {
                            // Logica gift card - usa available_balance invece di remaining_balance
        if (discountType === 'gift_card') {
            const availableBalance = appliedDiscount.available_balance || 0;
            totalDiscount = Math.min(currentTotal, availableBalance);
            
            // Aggiorna il messaggio per mostrare lo sconto effettivo
            if (totalDiscount > 0) {
                showDiscountMessage(`Gift Card applicata! Sconto: €${totalDiscount.toFixed(2)}`, 'success');
            } else {
                showDiscountMessage(`Gift Card non utilizzabile - credito esaurito`, 'error');
            }
        } else {
            // Logica coupon esistente
            if (appliedDiscount.discount_type === 'percentage') {
                totalDiscount = currentTotal * (appliedDiscount.discount_value / 100);
            } else {
                totalDiscount = parseFloat(appliedDiscount.discount_value || 0);
            }
        }
                    
                    if (giftCardRow && giftCardLabel && giftCardVal) {
                        giftCardRow.style.display = 'flex';
                        if (discountType === 'gift_card') {
                            giftCardLabel.textContent = `Gift Card (${appliedDiscount.code})`;
                        } else {
                            giftCardLabel.textContent = `Sconto (${appliedDiscount.code})`;
                        }
                        giftCardVal.textContent = '-€' + totalDiscount.toLocaleString('it-IT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    }
                    if (discountRow) discountRow.style.display = 'none';
                }
                
                currentTotal = Math.max(0, currentTotal - totalDiscount);
            } else {
                // Nessuno sconto applicato
                if (discountRow) discountRow.style.display = 'none';
                if (giftCardRow) giftCardRow.style.display = 'none';
            }
            
            // Mostra/nascondi subtotale
            if (showBreakdown) {
                if (subtotalRow && subtotalVal) {
                    subtotalRow.style.display = 'flex';
                    subtotalVal.textContent = '€' + totalPrice.toLocaleString('it-IT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }
            } else {
                if (subtotalRow) subtotalRow.style.display = 'none';
            }
            
            summaryTotal.textContent = '€' + currentTotal.toLocaleString('it-IT', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            const breakdown = document.getElementById('summary-breakdown');
            if (breakdown) {
                const parts = [];
                if (adults > 0) { parts.push(`Adulti: ${adults} × €${basePrice.toLocaleString('it-IT')} = €${(adults*basePrice).toLocaleString('it-IT')}`); }
                if (teens > 0) { parts.push(`(9-17 anni): ${teens} × €${teenPrice.toLocaleString('it-IT')} = €${(teens*teenPrice).toLocaleString('it-IT')}`); }
                if (children > 0) { parts.push(`(5-8 anni): ${children} × €${childPrice.toLocaleString('it-IT')} = €${(children*childPrice).toLocaleString('it-IT')}`); }
                if (babies > 0) { parts.push(`(0-4 anni): ${babies} × €${babyPrice.toLocaleString('it-IT')} = €${(babies*babyPrice).toLocaleString('it-IT')}`); }
                if (extrasLines.length > 0) { parts.push(`Extra: ${extrasLines.join(', ')}`); }
                breakdown.innerHTML = parts.length ? parts.map(p=>`<div>${p}</div>`).join('') : '';
            }
            
            console.log('💰 Summary price updated:', {
                adults: adults, 
                teens: teens, 
                children: children,
                babies: babies,
                basePrice: basePrice,
                teenPrice: teenPrice,
                childPrice: childPrice,
                babyPrice: babyPrice,
                totalPrice: totalPrice
            });
        }
        
        console.log('📋 Summary updated');
    }
    
    async function submitBooking() {
        try {
            console.log('🚀 Invio prenotazione');
            
            // Raccogli tutti i dati
            const formData = new FormData();
            formData.append('experience_id', <?php echo $experience_id; ?>);
            formData.append('selected_language', languageInput.value);
            // Alias per massima compatibilità lato API
            formData.append('language', languageInput.value);
            formData.append('adults', document.querySelector('input[name="adults"]').value);
            formData.append('teens_9_17', document.querySelector('input[name="teens_9_17"]').value);
            formData.append('children_5_8', document.querySelector('input[name="children_5_8"]').value);
            formData.append('babies_0_4', document.querySelector('input[name="babies_0_4"]').value);
            formData.append('guests', document.querySelector('input[name="guests"]').value);
            formData.append('booking_date', document.querySelector('input[name="booking_date"]').value);
            formData.append('booking_time', document.querySelector('input[name="booking_time"]').value);
            formData.append('adult_price_used', document.querySelector('input[name="adult_price_used"]').value);
            formData.append('teen_price_used', document.querySelector('input[name="teen_price_used"]').value);
            formData.append('child_price_used', document.querySelector('input[name="child_price_used"]').value);
            formData.append('first_name', document.querySelector('input[name="first_name"]').value);
            formData.append('last_name', document.querySelector('input[name="last_name"]').value);
            formData.append('email', document.querySelector('input[name="email"]').value);
            formData.append('phone', document.querySelector('input[name="phone"]').value);
            formData.append('shipping_address', document.querySelector('textarea[name="shipping_address"]').value || '');
            formData.append('notes', document.querySelector('textarea[name="notes"]').value);
            // Invia dati sconto unificati
            if (appliedDiscount && discountType === 'coupon') {
                formData.append('coupon_code', appliedDiscount.code);
                formData.append('gift_card_code', '');
            } else if (appliedDiscount && discountType === 'gift_card') {
                formData.append('coupon_code', '');
                formData.append('gift_card_code', appliedDiscount.code);
            } else {
                formData.append('coupon_code', '');
                formData.append('gift_card_code', '');
            }
            formData.append('newsletter_consent', document.querySelector('input[name="newsletter_consent"]') ? (document.querySelector('input[name="newsletter_consent"]').checked ? '1' : '0') : '0');
            formData.append('privacy_accepted', document.querySelector('input[name="privacy_accepted"]').checked ? '1' : '0');
            
            // Extras payload
            const extraItems = [];
            document.querySelectorAll('.extra-row').forEach(row => {
                const id = parseInt(row.dataset.extraId);
                const price = parseFloat(row.dataset.price || '0');
                const qty = parseInt(row.querySelector('.extra-qty')?.value || '0');
                const name = row.querySelector('.extra-name')?.textContent?.trim() || '';
                if (qty > 0) { extraItems.push({ extra_id: id, name, price, quantity: qty }); }
            });
            if (extraItems.length > 0) {
                formData.append('extras', JSON.stringify(extraItems));
            }

            // Debug: Log di tutti i dati che stiamo inviando
            console.log('📤 Dati FormData che stiamo inviando:');
            for (let [key, value] of formData.entries()) {
                console.log(`  ${key}: ${value}`);
            }
            
            const response = await fetch('api/create-booking.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            console.log('📊 Risposta booking completa:', data);
            console.log('🔍 Booking ID check:', {
                booking_id: data.booking_id,
                booking_number: data.booking_number,
                booking_object: data.booking,
                booking_object_id: data.booking?.id,
                booking_object_number: data.booking?.booking_number,
                data_keys: Object.keys(data),
                success: data.success
            });
            
            if (data.success) {
                // Debug: verifica cosa stiamo salvando
                console.log('💾 Salvando nel sessionStorage:', {
                    data_completa: data,
                    booking_object: data.booking,
                    booking_id: data.booking?.id,
                    booking_number: data.booking?.booking_number
                });
                
                // 8.3. VERIFICA SE GIFT CARD COPRE TUTTO IL COSTO
                if (data.gift_card_used && data.redirect_url) {
                    console.log('🎁 GIFT CARD COPRE TUTTO IL COSTO - Redirect diretto alla conferma');
                    console.log('📋 Dettagli gift card:', {
                        amount_covered: data.amount_covered,
                        new_gift_card: data.new_gift_card,
                        redirect_url: data.redirect_url
                    });
                    
                    // Redirect diretto alla pagina conferma (gift card copre tutto)
                    window.location.href = data.redirect_url;
                    return;
                }
                
                // Salva i dati nel sessionStorage per la pagina di conferma (chiave corretta)
                sessionStorage.setItem('booking_success', JSON.stringify(data));
                
                // Verifica che sia stato salvato
                const savedData = sessionStorage.getItem('booking_success');
                console.log('✅ Dati salvati nel sessionStorage:', savedData);
                
                // Avvia Stripe Checkout (sandbox) per pagamento immediato
                const bookingId = data.booking?.id || data.booking_id || 'unknown';
                const bookingNumber = data.booking?.booking_number || data.booking_number;
                console.log('🔗 Preparazione pagamento Stripe, booking:', { bookingId, bookingNumber });

                try {
                    const csResponse = await fetch('api/create-checkout-session.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ booking_number: bookingNumber })
                    });

                    const csData = await csResponse.json();
                    console.log('💳 Stripe Checkout session:', csData);

                    if (csData.success && csData.checkout_url) {
                        window.location.href = csData.checkout_url; // Redirect a Stripe
                        return;
                    }

                    // Fallback: se non riesce a creare la sessione, vai alla conferma classica
                    console.warn('⚠️ Stripe session non creata, fallback conferma:', csData);
                    window.location.href = `conferma-prenotazione.php?booking_id=${bookingId}`;
                } catch (e) {
                    console.error('❌ Errore creazione sessione Stripe:', e);
                    window.location.href = `conferma-prenotazione.php?booking_id=${bookingId}`;
                }
            } else {
                throw new Error(data.error || 'Errore durante la prenotazione');
            }
            
        } catch (error) {
            console.error('❌ Errore invio prenotazione:', error);
            alert('Errore durante la prenotazione: ' + error.message);
        }
    }
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown-container')) {
            hideAllDropdowns();
        }
    });
    
    // Step 2 real-time validation
    const step2Inputs = document.querySelectorAll('#step-2 input, #step-2 textarea');
    step2Inputs.forEach(input => {
        input.addEventListener('input', validateStep2);
        input.addEventListener('change', validateStep2);
    });
    
    // ============== CONTROLLO NEWSLETTER STATUS MIGLIORATO ==============
    // Sistema intelligente per mostrare/nascondere checkbox newsletter
    
    const emailInput = document.querySelector('input[name="email"]');
    const newsletterGroup = document.getElementById('newsletter-consent-group');
    const newsletterCheckbox = document.querySelector('input[name="newsletter_consent"]');
    
    // Verifica se l'utente è loggato e già iscritto (lato server)
    const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    const userNewsletterStatus = <?php echo ($is_logged_in && $current_user && isset($current_user['newsletter_consent'])) ? (int)$current_user['newsletter_consent'] : 0; ?>;
    
    // Variabili di stato
    let newsletterCheckTimeout = null;
    let lastCheckedEmail = '';
    let isCheckingNewsletter = false;
    
    // Funzione per controllare lo stato newsletter
    async function checkNewsletterStatus(email) {
        // Evita chiamate duplicate per la stessa email
        if (isCheckingNewsletter || email === lastCheckedEmail) {
            console.log('📧 Newsletter: check già effettuato per', email);
            return;
        }
        
        // Valida formato email
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            // Email non valida, mostra il checkbox per sicurezza
            newsletterGroup.style.display = 'block';
            return;
        }
        
        isCheckingNewsletter = true;
        lastCheckedEmail = email;
        
        try {
            console.log('📧 Newsletter: verifico stato per', email);
            const response = await fetch('api/check-newsletter-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email: email })
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.is_subscribed) {
                    // Utente già iscritto, nascondi il checkbox
                    newsletterGroup.style.display = 'none';
                    // Deseleziona il checkbox se era selezionato
                    if (newsletterCheckbox) {
                        newsletterCheckbox.checked = false;
                    }
                    console.log('✅ Newsletter: utente già iscritto, checkbox nascosto');
                } else {
                    // Utente non iscritto, mostra il checkbox
                    newsletterGroup.style.display = 'block';
                    console.log('✅ Newsletter: utente non iscritto, checkbox visibile');
                }
            } else {
                // Errore nella risposta, mostra il checkbox per sicurezza
                newsletterGroup.style.display = 'block';
                console.log('⚠️ Newsletter: errore risposta, mostro checkbox');
            }
        } catch (error) {
            console.error('❌ Errore controllo newsletter:', error);
            // In caso di errore, mostra il checkbox per sicurezza
            newsletterGroup.style.display = 'block';
        } finally {
            isCheckingNewsletter = false;
        }
    }
    
    // Inizializzazione: controlla lo stato iniziale
    if (emailInput && newsletterGroup) {
        // Caso 1: Utente loggato e già iscritto → nascondi subito
        if (isLoggedIn && userNewsletterStatus === 1) {
            newsletterGroup.style.display = 'none';
            if (newsletterCheckbox) {
                newsletterCheckbox.checked = false;
            }
            console.log('📧 Newsletter: utente loggato già iscritto, checkbox nascosto');
        } 
        // Caso 2: Utente loggato ma NON iscritto → mostra il checkbox
        else if (isLoggedIn && userNewsletterStatus === 0) {
            newsletterGroup.style.display = 'block';
            console.log('📧 Newsletter: utente loggato NON iscritto, checkbox visibile');
        } 
        // Caso 3: Utente non loggato
        else {
            // Se c'è già un'email nel campo (autofill del browser), controllala
            const initialEmail = emailInput.value.trim();
            if (initialEmail) {
                console.log('📧 Newsletter: rilevata email iniziale, verifico stato');
                checkNewsletterStatus(initialEmail);
            } else {
                // Nessuna email, mostra il checkbox per default
                newsletterGroup.style.display = 'block';
                console.log('📧 Newsletter: nessuna email, checkbox visibile');
            }
            
            // Listener per input in tempo reale (con debouncing)
            emailInput.addEventListener('input', function() {
                const email = this.value.trim();
                
                // Cancella il timeout precedente
                if (newsletterCheckTimeout) {
                    clearTimeout(newsletterCheckTimeout);
                }
                
                // Se l'email è vuota o cancellata, mostra il checkbox e resetta
                if (!email) {
                    newsletterGroup.style.display = 'block';
                    lastCheckedEmail = '';
                    console.log('📧 Newsletter: email vuota, mostro checkbox');
                    return;
                }
                
                // Attendi 800ms dopo che l'utente smette di digitare
                newsletterCheckTimeout = setTimeout(() => {
                    checkNewsletterStatus(email);
                }, 800);
            });
            
            // Listener per blur (controllo immediato quando esce dal campo)
            emailInput.addEventListener('blur', function() {
                const email = this.value.trim();
                
                // Cancella timeout pendente
                if (newsletterCheckTimeout) {
                    clearTimeout(newsletterCheckTimeout);
                    newsletterCheckTimeout = null;
                }
                
                // Esegui controllo immediato se l'email è valida e diversa dall'ultima
                if (email && email !== lastCheckedEmail) {
                    checkNewsletterStatus(email);
                }
            });
            
            console.log('📧 Newsletter: sistema di controllo inizializzato per utente non loggato');
        }
    } else {
        console.warn('⚠️ Newsletter: elementi non trovati nel DOM');
    }
    
    // Initialize
    updateGuestTotal();
    validateForm();
    
    // Esponi funzioni globalmente per compatibilità
    window.loadTimeSlots = loadTimeSlots;
    window.renderTimeSlots = renderTimeSlots;
    window.validateStep2 = validateStep2;
    
    // ============== GESTIONE CODICI SCONTO UNIFICATA ==============
    
    let appliedDiscount = null; // Può essere coupon o gift card
    let discountType = null; // 'coupon' o 'gift_card'
    let originalPrice = 0;
    
    // Gestione click bottone applica sconto
    const applyDiscountBtn = document.getElementById('apply-discount-btn');
    const discountInput = document.querySelector('input[name="discount_code"]');
    const discountMessage = document.getElementById('discount-message');
    const discountInfo = document.getElementById('discount-info');
    
    if (applyDiscountBtn && discountInput) {
        applyDiscountBtn.addEventListener('click', async function() {
            const code = discountInput.value.trim().toUpperCase();
            
            if (!code) {
                showDiscountMessage('Inserisci un codice sconto o Gift Card', 'error');
                return;
            }
            
            // Disabilita bottone durante la verifica
            applyDiscountBtn.disabled = true;
            applyDiscountBtn.textContent = 'Verifica...';
            
            try {
                // Determina se è una gift card o un coupon dal formato
                // Gift card: GC seguito da almeno 10 cifre (es. GC202511077423)
                const isGiftCard = /^GC\d{10,}$/.test(code);
                
                let response, data;
                
                if (isGiftCard) {
                    // Valida gift card e prenota credito
                    const currentTotal = getCurrentTotalPrice();
                    const formData = new FormData();
                    formData.append('gift_card_code', code);
                    formData.append('amount_to_reserve', currentTotal);
                    
                    response = await fetch('api/validate-gift-card.php', {
                        method: 'POST',
                        body: formData
                    });
                } else {
                    // Valida coupon
                const requestData = {
                        coupon_code: code,
                    experience_id: <?php echo $experience['id']; ?>,
                    total_amount: getCurrentTotalPrice()
                };
                
                    response = await fetch('api/validate-coupon.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(requestData)
                });
                }
                
                const responseText = await response.text();
                console.log('Discount validation response:', responseText);
                
                data = JSON.parse(responseText);
                
                if (data.success) {
                            if (isGiftCard) {
            const availableBalance = data.gift_card.available_balance || 0;
            
            // Controlla se la gift card ha credito disponibile
            if (availableBalance <= 0) {
                showDiscountMessage(`Gift Card non utilizzabile - credito esaurito`, 'error');
                return;
            }
            
            appliedDiscount = data.gift_card;
            discountType = 'gift_card';
            
            showDiscountMessage(`Gift Card valida! Credito disponibile: €${availableBalance.toFixed(2)}`, 'success');
            
            // Show gift card details
            document.getElementById('discount-details').innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span><strong>Gift Card:</strong> ${data.gift_card.code}</span>
                    <span><strong>Credito disponibile:</strong> €${availableBalance.toFixed(2)}</span>
                </div>
                <div style="margin-top: 8px; font-size: 0.85rem; color: #666;">
                    Scadenza: ${data.gift_card.expiry_date} | Credito utilizzabile per questa prenotazione
                </div>
            `;
        } else {
                        appliedDiscount = data.coupon;
                        discountType = 'coupon';
                        showDiscountMessage(`Coupon applicato! Sconto: ${data.coupon.discount_text}`, 'success');
                        
                        // Show coupon details
                        document.getElementById('discount-details').innerHTML = `
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span><strong>Coupon:</strong> ${data.coupon.code}</span>
                                <span><strong>Sconto:</strong> ${data.coupon.discount_text}</span>
                            </div>
                        `;
                    }
                    
                    applyDiscountBtn.textContent = 'Applicato';
                    applyDiscountBtn.disabled = true;
                    discountInput.disabled = true;
                    discountInfo.style.display = 'block';
                    
                    // Update summary
                    updateSummary();
                } else {
                    showDiscountMessage(data.error || data.message || 'Codice non valido', 'error');
                    applyDiscountBtn.textContent = 'Applica';
                    applyDiscountBtn.disabled = false;
                }
            } catch (error) {
                console.error('Discount validation error:', error);
                showDiscountMessage('Errore durante la verifica. Riprova.', 'error');
                applyDiscountBtn.textContent = 'Applica';
                applyDiscountBtn.disabled = false;
            }
        });
        
        // Reset discount quando cambia il codice
        discountInput.addEventListener('input', function() {
            if (appliedDiscount) {
                resetDiscount();
            }
        });
    }
    
    function showDiscountMessage(message, type) {
        discountMessage.textContent = message;
        discountMessage.className = type;
        discountMessage.style.display = 'block';
    }
    
    function resetDiscount() {
        appliedDiscount = null;
        discountType = null;
        applyDiscountBtn.textContent = 'Applica';
        applyDiscountBtn.disabled = false;
        discountInput.disabled = false;
        discountMessage.style.display = 'none';
        discountInfo.style.display = 'none';
        updateSummary(); // Ripristina prezzo originale
    }
    
    function getCurrentTotalPrice() {
        const adults = parseInt(document.getElementById('adults-count').textContent) || 0;
        const teens = parseInt(document.getElementById('teens_9_17-count').textContent) || 0;
        const children = parseInt(document.getElementById('children_5_8-count').textContent) || 0;
        const babies = parseInt(document.getElementById('babies_0_4-count').textContent) || 0;
        
        const basePrice = <?php echo $experience['price']; ?>;
        let teenPrice = <?php echo json_encode($experience['teen_price']); ?>;
        let childPrice = <?php echo json_encode($experience['child_price']); ?>;
        let babyPrice = <?php echo json_encode($experience['baby_price'] ?? null); ?>;
        
        teenPrice = teenPrice === null || teenPrice === undefined || isNaN(parseFloat(teenPrice)) ? 0 : parseFloat(teenPrice);
        childPrice = childPrice === null || childPrice === undefined || isNaN(parseFloat(childPrice)) ? 0 : parseFloat(childPrice);
        babyPrice = babyPrice === null || babyPrice === undefined || isNaN(parseFloat(babyPrice)) ? 0 : parseFloat(babyPrice);
        
        // Somma extras visualizzati nella lista
        let extrasTotal = 0;
        document.querySelectorAll('.extra-row').forEach(row => {
            const p = parseFloat(row.dataset.price || '0') || 0;
            const q = parseInt(row.querySelector('.extra-qty')?.value || '0') || 0;
            extrasTotal += p * q;
        });
        return (adults * basePrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice) + extrasTotal;
    }
    
    function updateSummaryWithCoupon(coupon) {
        const summaryTotal = document.getElementById('summary-total');
        const discountRow = document.getElementById('summary-discount-row');
        const discountLabel = document.getElementById('summary-discount-label');
        const discountVal = document.getElementById('summary-discount');
        const subtotalRow = document.getElementById('summary-subtotal-row');
        const subtotalVal = document.getElementById('summary-subtotal');
        if (!summaryTotal || !coupon) return;

        const originalTotal = getCurrentTotalPrice();
        let discountAmount = 0;
        let discountText = '';
        
        if (coupon.discount_type === 'percentage') {
            discountAmount = originalTotal * (coupon.discount_value / 100);
            discountText = `Sconto coupon (${coupon.code} − ${coupon.discount_value}%)`;
        } else {
            discountAmount = parseFloat(coupon.discount_value);
            discountText = `Sconto coupon (${coupon.code})`;
        }
        
        const finalTotal = Math.max(0, originalTotal - discountAmount);
        
        // Mostra righe subtotale e sconto
        if (subtotalRow && subtotalVal) {
            subtotalRow.style.display = 'flex';
            subtotalVal.textContent = '€' + originalTotal.toLocaleString('it-IT');
        }
        if (discountRow && discountLabel && discountVal) {
            discountRow.style.display = 'flex';
            discountLabel.textContent = discountText;
            discountVal.textContent = '-€' + discountAmount.toLocaleString('it-IT');
        }

        // Totale finale evidenziato
        summaryTotal.textContent = '€' + finalTotal.toLocaleString('it-IT');
    }
    
    // ============== FINE GESTIONE COUPON ==============
    
    // ============== GESTIONE FAQ ACCORDION ==============
    
    // Funzione per gestire l'apertura/chiusura delle FAQ
    window.toggleFAQ = function(element) {
        const faqItem = element.closest('.faq-item');
        const isActive = faqItem.classList.contains('active');
        
        // Chiudi tutte le altre FAQ
        document.querySelectorAll('.faq-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Apri/chiudi la FAQ cliccata
        if (!isActive) {
            faqItem.classList.add('active');
        }
        
        console.log('📋 FAQ toggled:', {
            question: element.querySelector('.faq-text').textContent,
            isActive: !isActive
        });
    };
    
    // ============== FINE GESTIONE FAQ ACCORDION ==============
});

// Description Toggle Function
function toggleDescription() {
    const shortDesc = document.querySelector('.description-short');
    const fullDesc = document.querySelector('.description-full');
    const toggleBtn = document.querySelector('.toggle-btn');
    const toggleText = toggleBtn.querySelector('.toggle-text');
    const toggleArrow = toggleBtn.querySelector('.toggle-arrow');
    
    if (fullDesc.style.display === 'none') {
        // Show full description
        shortDesc.style.display = 'none';
        fullDesc.style.display = 'block';
        toggleText.textContent = '<?php echo $current_language === 'en' ? 'Show less' : 'Mostra meno'; ?>';
        toggleBtn.classList.add('expanded');
    } else {
        // Show short description
        shortDesc.style.display = 'block';
        fullDesc.style.display = 'none';
        toggleText.textContent = '<?php echo $current_language === 'en' ? 'Read more' : 'Scopri di più'; ?>';
        toggleBtn.classList.remove('expanded');
    }
}
</script>

<style>
/* How it works */
.how-it-works-section { padding: 4rem 0; background: var(--luxury-light); }
.how-title { font-family: 'Playfair Display', serif; font-size: 2.2rem; font-weight: 700; color: var(--luxury-text); text-align: center; margin-bottom: .8rem; }
.how-divider { width: 100%; height: 1px; background: var(--luxury-gold); opacity: .6; margin: 1.5rem 0 2rem 0; }
.how-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
.how-card { background: #fff; border: 1px solid rgba(163,144,103,.15); border-radius: 10px; padding: 1.25rem 1.25rem 1rem; box-shadow: 0 4px 20px rgba(0,0,0,.06); }
.how-number { color: var(--luxury-gold); font-family: 'Montserrat', sans-serif; font-weight: 700; letter-spacing: 1px; margin-bottom: .5rem; }
.how-step-title { font-family: 'Montserrat', sans-serif; font-weight: 700; font-size: 1.05rem; color: var(--luxury-dark); margin: 0 0 .4rem; }
.how-step-text { font-family: 'Inter', sans-serif; color: var(--luxury-text); line-height: 1.6; margin: 0; }

@media (max-width: 768px) {
  .how-grid { grid-template-columns: 1fr; }
  .how-it-works-section { padding: 3rem 0; }
}

/* Other Experiences Section */
.other-experiences-section {
    padding: 4rem 0;
    background-color: #f8f6f0;
}

.other-experiences-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.other-experiences-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: #2c2c2c;
    text-align: center;
    margin-bottom: 1rem;
    letter-spacing: 1px;
}

.other-experiences-divider {
    width: 60px;
    height: 2px;
    background: #a39067;
    margin: 0 auto 3rem auto;
}

.experiences-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
    max-width: 1200px;
    margin-left: auto;
    margin-right: auto;
}

.experience-card {
    background: #f8f6f0;
    border-radius: 0;
    overflow: hidden;
    transition: transform 0.3s ease;
    border: none;
    box-shadow: none;
}

.experience-card:hover {
    transform: translateY(-2px);
}

.experience-image {
    height: 250px;
    overflow: hidden;
    position: relative;
}

.experience-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.experience-card:hover .experience-image img {
    transform: scale(1.02);
}

.experience-placeholder {
    width: 100%;
    height: 100%;
    background: linear-gradient(135deg, #f5f5f5 0%, #e8e8e8 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #999;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    font-size: 0.9rem;
}

.experience-content {
    padding: 1.5rem 0 0 0;
    background: #f8f6f0;
}

.experience-brand {
    font-family: 'Montserrat', sans-serif;
    font-size: 0.75rem;
    font-weight: 600;
    color: #2c2c2c;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin: 0 0 0.5rem 0;
}

.experience-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: #2c2c2c;
    margin: 0 0 1rem 0;
    line-height: 1.2;
    text-transform: uppercase;
}

.experience-link {
    display: inline-block;
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    color: #2c2c2c;
    text-decoration: underline;
    font-size: 0.75rem;
    letter-spacing: 1px;
    text-transform: uppercase;
    transition: color 0.3s ease;
}

.experience-link:hover {
    color: #a39067;
}

/* Wine Club Section */
.wine-club-section {
    padding: 3rem 0;
    background-color: #f8f6f0;
}

.wine-club-content {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 3rem;
}

.wine-club-text {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 2rem;
}

.wine-club-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    font-weight: 700;
    color: #2c2c2c;
    margin: 0;
    letter-spacing: 1px;
    text-transform: uppercase;
    white-space: nowrap;
}

.wine-club-description {
    font-family: 'Inter', sans-serif;
    color: #2c2c2c;
    font-size: 1.1rem;
    margin: 0;
    line-height: 1.5;
    font-weight: 400;
}

.wine-club-cta {
    flex-shrink: 0;
}

.wine-club-button {
    display: inline-block;
    background-color: #a39067;
    color: #fff;
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    letter-spacing: 1px;
    text-transform: uppercase;
    text-decoration: none;
    padding: 1rem 2rem;
    border-radius: 0;
    transition: background-color 0.3s ease, transform 0.2s ease;
    box-shadow: none;
}

.wine-club-button:hover {
    background-color: #8b7a5a;
    transform: translateY(-1px);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .experiences-grid {
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
    }
}

@media (max-width: 768px) {
    .experiences-grid {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }
    
    .other-experiences-section {
        padding: 3rem 0;
    }
    
    .other-experiences-title {
        font-size: 1.8rem;
    }
    
    .wine-club-content {
        flex-direction: column;
        text-align: center;
        gap: 1.5rem;
    }
    
    .wine-club-text {
        flex-direction: column;
        gap: 1rem;
    }
    
    .wine-club-title {
        font-size: 2rem;
        white-space: normal;
    }
    
    .wine-club-description {
        font-size: 1rem;
    }
}

@media (max-width: 480px) {
    .experiences-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
}

@media (max-width: 480px) {
    .other-experiences-content,
    .wine-club-content {
        padding: 0 1rem;
    }
    
    .experience-content {
        padding: 1.2rem;
    }
    
    .wine-club-button {
        padding: 0.8rem 1.5rem;
        font-size: 0.8rem;
    }
}
</style>

<!-- Disabilitato perché ora usiamo il nuovo sistema photo-style
<script src="js/robust-booking.js?v=<?php echo filemtime('js/robust-booking.js'); ?>"></script>
-->

<?php include BASEPATH . '/public/templates/footer.php'; ?> 