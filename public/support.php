<?php
/**
 * CRM Viti - Supporto e Contatti
 * 
 * Pagina di supporto e contatti per Josetta Saffirio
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

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Titolo della pagina
$page_title = 'Contatti - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<!-- Contact Section -->
<section class="contact-section">
    <div class="container">
        <div class="contact-info-centered">
            <h2 class="section-title">Informazioni di Contatto</h2>
            <p class="section-subtitle">Siamo sempre disponibili per rispondere alle tue domande e aiutarti a scoprire i nostri vini.</p>
            
            <div class="contact-items">
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </div>
                    <div class="contact-details">
                        <h3>Indirizzo</h3>
                        <p>Località Castelletto, 39<br>12065 Monforte D'Alba (CN)<br>Italia</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </div>
                    <div class="contact-details">
                        <h3>Telefono</h3>
                        <p>+39 0173787278</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                    </div>
                    <div class="contact-details">
                        <h3>Email</h3>
                        <p>info@josettasaffirio.com</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="map-section">
    <div class="container">
        <h2 class="section-title">Dove Siamo</h2>
        <p class="section-subtitle">Vieni a trovarci nelle nostre cantine nelle Langhe</p>
        
        <div class="map-container">
            <div class="map-placeholder">
                <div class="map-content">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    <h3>Josetta Saffirio</h3>
                    <p id="address-text">Località Castelletto, 39, 12065 Monforte D'Alba (CN), Italia</p>
                    <button onclick="copyAddress()" class="btn-copy">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        <span id="copy-text">Copia Indirizzo</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function copyAddress() {
    const addressText = "Località Castelletto, 39, 12065 Monforte D'Alba (CN), Italia";
    const button = document.getElementById('copy-text');
    
    // Copia negli appunti
    navigator.clipboard.writeText(addressText).then(function() {
        // Cambia il testo del bottone
        button.textContent = 'Copiato!';
        
        // Ripristina il testo dopo 2 secondi
        setTimeout(function() {
            button.textContent = 'Copia Indirizzo';
        }, 2000);
    }).catch(function(err) {
        console.error('Errore nella copia: ', err);
    });
}
</script>

<style>
/* Contact Page Styles - Josetta Saffirio */
.contact-section {
    padding: 4rem 0;
    margin-top: 140px;
}

.contact-info-centered {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
}

.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1rem;
}

.section-subtitle {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--text-light);
    margin-bottom: 2rem;
    line-height: 1.6;
}

.contact-items {
    display: flex;
    flex-direction: column;
    gap: 2.5rem;
    margin-top: 3rem;
}

.contact-item {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1.5rem;
    text-align: left;
}

.contact-icon {
    width: 56px;
    height: 56px;
    background: var(--accent-gold);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    flex-shrink: 0;
}

.contact-details h3 {
    font-family: 'Inter', sans-serif;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
}

.contact-details p {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--text-light);
    line-height: 1.6;
}

.map-section {
    background: var(--primary-beige);
    padding: 4rem 0;
    text-align: center;
}

.map-container {
    max-width: 800px;
    margin: 2rem auto 0;
}

.map-placeholder {
    background: var(--white);
    border-radius: 16px;
    padding: 3rem;
    box-shadow: var(--shadow-elegant);
    border: 1px solid var(--border-light);
}

.map-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1rem;
}

.map-content svg {
    color: var(--accent-gold);
}

.map-content h3 {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin: 0;
}

.map-content p {
    font-family: 'Inter', sans-serif;
    font-size: 1rem;
    color: var(--text-light);
    margin: 0;
    line-height: 1.6;
}

.btn-copy {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background: var(--accent-gold);
    color: var(--white);
    border: none;
    border-radius: 8px;
    font-family: 'Inter', sans-serif;
    font-size: 0.875rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-top: 1rem;
}

.btn-copy:hover {
    background: #8b7355;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.btn-copy:active {
    transform: translateY(0);
}

@media (max-width: 768px) {
    .contact-section {
        padding: 2rem 0;
        margin-top: 80px;
    }
    
    .section-title {
        font-size: 1.5rem;
    }
    
    .contact-items {
        gap: 2rem;
        margin-top: 2rem;
    }
    
    .contact-item {
        flex-direction: column;
        text-align: center;
    }
    
    .map-placeholder {
        padding: 2rem;
    }
}
</style>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?> 