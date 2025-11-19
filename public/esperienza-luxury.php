<?php
/**
 * CRM Viti - Pagina Esperienza (Luxury Design)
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

// Decodifica i time slots dal JSON
$time_slots = json_decode($experience['time_slots'], true) ?: [];

$page_title = $experience['title'] . ' - ' . APP_NAME;
include BASEPATH . '/public/templates/header.php';
?>

<!-- Luxury Experience CSS -->
<style>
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
    ), url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTkyMCIgaGVpZ2h0PSIxMDgwIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiIGZpbGw9IiMyNDNhNTMiLz48dGV4dCB4PSI1MCUiIHk9IjUwJSIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjQwIiBmaWxsPSIjZmZmIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBkeT0iLjNlbSI+VmlnbmV0aSBkZWxsZSBMYW5naGU8L3RleHQ+PC9zdmc+');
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

/* Booking Section */
.experience-booking {
    padding: 6rem 0;
    background: var(--luxury-dark);
    position: relative;
}

.booking-container {
    max-width: 1000px;
    margin: 0 auto;
    padding: 0 2rem;
}

.booking-header {
    text-align: center;
    margin-bottom: 4rem;
}

.booking-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    color: white;
    margin-bottom: 1rem;
    font-weight: 300;
}

.booking-subtitle {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.6;
}

.booking-card {
    background: var(--luxury-light);
    backdrop-filter: blur(20px);
    border-radius: 16px;
    padding: 3rem;
    box-shadow: var(--luxury-shadow);
    border: 1px solid rgba(201, 169, 97, 0.2);
    position: relative;
}

.simple-booking {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3rem;
}

.booking-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    position: relative;
}

.form-label {
    display: block;
    margin-bottom: 0.75rem;
    font-weight: 600;
    color: var(--luxury-text);
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.form-control {
    width: 100%;
    padding: 1rem 1.5rem;
    border: 1px solid rgba(201, 169, 97, 0.3);
    border-radius: 8px;
    background: rgba(248, 246, 240, 0.8);
    font-size: 1rem;
    transition: all 0.3s ease;
    color: var(--luxury-text);
    font-family: inherit;
}

.form-control:focus {
    outline: none;
    border-color: var(--luxury-gold);
    background: white;
    box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
}

.experience-summary {
    background: var(--luxury-dark);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    height: fit-content;
}

.summary-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    font-weight: 300;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.summary-item:last-child {
    border-bottom: 2px solid var(--luxury-gold);
    font-weight: 600;
    font-size: 1.1rem;
}

.btn-luxury {
    background: var(--luxury-gold);
    color: var(--luxury-dark);
    border: none;
    padding: 1rem 2rem;
    font-size: 0.9rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    cursor: pointer;
    transition: all 0.3s ease;
    border-radius: 8px;
    width: 100%;
    margin-top: 2rem;
    position: relative;
    overflow: hidden;
}

.btn-luxury::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s ease;
}

.btn-luxury:hover::before {
    left: 100%;
}

.btn-luxury:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(201, 169, 97, 0.4);
}

.scroll-indicator {
    position: absolute;
    bottom: 2rem;
    left: 50%;
    transform: translateX(-50%);
    color: white;
    text-align: center;
    animation: bounce 2s infinite;
}

.scroll-indicator svg {
    width: 24px;
    height: 24px;
    color: var(--luxury-gold);
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateX(-50%) translateY(0);
    }
    40% {
        transform: translateX(-50%) translateY(-10px);
    }
    60% {
        transform: translateX(-50%) translateY(-5px);
    }
}

/* Responsive */
@media (max-width: 768px) {
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-details {
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .story-grid,
    .simple-booking {
        grid-template-columns: 1fr;
        gap: 3rem;
    }
    
    .booking-card {
        padding: 2rem;
    }
    
    .experience-hero {
        height: 80vh;
    }
}
</style>

<div class="luxury-experience">
    <!-- Hero Section -->
    <section class="experience-hero">
        <div class="hero-content">
            <div class="experience-category"><?php echo ucfirst($experience['experience_type']); ?></div>
            <h1 class="hero-title"><?php echo htmlspecialchars($experience['title']); ?></h1>
            <p class="hero-subtitle"><?php echo htmlspecialchars($experience['description']); ?></p>
            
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
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                </svg>
            </a>
        </div>
        
        <div class="scroll-indicator">
            <div style="font-size: 0.8rem; margin-bottom: 0.5rem;">Scopri di più</div>
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
            </svg>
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
                        Qui, dove i vigneti disegnano il paesaggio e il tempo sembra essersi fermato, 
                        ti invitiamo a vivere un'esperienza autentica e indimenticabile.
                    </p>
                    
                    <ul class="story-highlights">
                        <li>Degustazione guidata da sommelier esperti</li>
                        <li>Visita esclusiva alle storiche cantine sotterranee</li>
                        <li>Abbinamenti con prodotti tipici del territorio</li>
                        <li>Vista panoramica sui vigneti UNESCO</li>
                        <li>Racconto della storia familiare e delle tradizioni</li>
                    </ul>
                </div>
                
                <div class="story-image">
                    <img src="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAwIiBoZWlnaHQ9IjUwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjODA2NjQwIi8+PHRleHQgeD0iNTAlIiB5PSI0NSUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZmlsbD0iI2ZmZiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkNhbnRpbmU8L3RleHQ+PHRleHQgeD0iNTAlIiB5PSI1NSUiIGZvbnQtZmFtaWx5PSJBcmlhbCIgZm9udC1zaXplPSIxOCIgZmlsbD0iI2ZmZiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPlN0b3JpY2hlPC90ZXh0Pjwvc3ZnPg==" alt="Cantina Storica">
                </div>
            </div>
        </div>
    </section>

    <!-- Booking Section -->
    <section class="experience-booking" id="booking">
        <div class="booking-container">
            <div class="booking-header">
                <h2 class="booking-title">Prenota la Tua Esperienza</h2>
                <p class="booking-subtitle">Seleziona la data che preferisci e unisciti a noi per un momento indimenticabile</p>
            </div>
            
            <div class="booking-card">
                <form id="luxury-booking-form" method="POST" action="prenota.php">
                    <!-- Hidden Fields -->
                    <input type="hidden" name="experience_id" value="<?php echo $experience['id']; ?>">
                    <input type="hidden" name="experience_price" value="<?php echo $experience['price']; ?>">
                    <input type="hidden" name="min_guests" value="<?php echo $experience['min_guests']; ?>">
                    <input type="hidden" name="max_guests" value="<?php echo $experience['max_guests']; ?>">
                    
                    <div class="simple-booking">
                        <div class="booking-form">
                            <div class="form-group">
                                <label class="form-label">Data Preferita</label>
                                <input type="text" id="booking-date" name="booking_date" class="form-control" placeholder="Seleziona una data" required readonly>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Orario</label>
                                <select id="booking-time" name="booking_time" class="form-control" required>
                                    <option value="">Scegli un orario</option>
                                    <?php foreach ($time_slots as $time): ?>
                                        <option value="<?php echo $time; ?>"><?php echo $time; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Numero di Ospiti</label>
                                <select name="guests" id="guest-select" class="form-control" required>
                                    <?php for($i = $experience['min_guests']; $i <= $experience['max_guests']; $i++): ?>
                                        <option value="<?php echo $i; ?>" <?php echo $i == 2 ? 'selected' : ''; ?>>
                                            <?php echo $i; ?> <?php echo $i == 1 ? 'persona' : 'persone'; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Nome e Cognome</label>
                                <input type="text" name="first_name" class="form-control" placeholder="Il tuo nome completo" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="la-tua@email.it" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Telefono</label>
                                <input type="tel" name="phone" class="form-control" placeholder="+39 123 456 7890" required>
                            </div>
                        </div>
                        
                        <div class="experience-summary">
                            <h3 class="summary-title">Riepilogo</h3>
                            
                            <div class="summary-item">
                                <span>Esperienza</span>
                                <span><?php echo htmlspecialchars($experience['title']); ?></span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Data</span>
                                <span id="summary-date">Da selezionare</span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Orario</span>
                                <span id="summary-time">Da selezionare</span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Ospiti</span>
                                <span id="summary-guests">2 persone</span>
                            </div>
                            
                            <div class="summary-item">
                                <span>Totale</span>
                                <span id="summary-total">€<?php echo number_format($experience['price'] * 2, 0); ?></span>
                            </div>
                            
                            <button type="submit" class="btn-luxury">
                                Conferma Prenotazione
                            </button>
                            
                            <div style="margin-top: 1rem; font-size: 0.8rem; opacity: 0.7; text-align: center;">
                                Riceverai una conferma via email
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/it.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Luxury Date Picker
    flatpickr("#booking-date", {
        locale: 'it',
        dateFormat: 'd/m/Y',
        minDate: 'today',
        maxDate: new Date().fp_incr(90),
        theme: 'light',
        onChange: function(selectedDates, dateStr) {
            document.getElementById('summary-date').textContent = dateStr;
        }
    });
    
    // Time selection
    document.getElementById('booking-time').addEventListener('change', function() {
        document.getElementById('summary-time').textContent = this.value || 'Da selezionare';
    });
    
    // Guest count update
    document.getElementById('guest-select').addEventListener('change', function() {
        const guests = parseInt(this.value);
        const price = <?php echo $experience['price']; ?>;
        const total = guests * price;
        
        document.getElementById('summary-guests').textContent = guests + (guests === 1 ? ' persona' : ' persone');
        document.getElementById('summary-total').textContent = '€' + total.toLocaleString();
    });
    
    // Smooth scroll for CTA
    document.querySelector('.cta-primary').addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector('#booking').scrollIntoView({
            behavior: 'smooth'
        });
    });
});
</script>

<?php include BASEPATH . '/public/templates/footer.php'; ?> 