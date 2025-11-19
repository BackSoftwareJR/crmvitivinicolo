<?php
/**
 * Debug versione con header originale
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

// Controlla autenticazione per header
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Recupera le esperienze
$experiences = get_available_experiences_with_schedules();
if (empty($experiences)) {
    $experiences = get_available_experiences();
}

$page_title = 'Esperienze Disponibili - ' . APP_NAME;

// Abilita error reporting per debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&family=Montserrat:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <!-- CSS Base -->
    <link rel="stylesheet" href="css/experiences-showcase.css">
    <link rel="stylesheet" href="css/josetta-design-system.css">
    <link rel="stylesheet" href="css/experiences-josetta-style.css">
    <link rel="stylesheet" href="css/experiences-fixes.css">
    
    <style>
        /* Debug styles */
        .debug-panel {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #ff6b6b;
            color: white;
            padding: 10px;
            z-index: 9999;
            font-family: monospace;
            font-size: 12px;
        }
        
        .debug-panel.success {
            background: #51cf66;
        }
        
        .debug-panel.error {
            background: #ff6b6b;
        }
    </style>
</head>
<body>
    <!-- Debug Panel -->
    <div class="debug-panel" id="debugPanel">
        🔍 Debug Header - Caricamento in corso...
    </div>

    <script>
    // Debug JavaScript
    console.log('🔍 Debug: Pagina caricata');
    
    // Monitora errori JavaScript
    window.addEventListener('error', function(e) {
        console.error('❌ Errore JavaScript:', e.error);
        document.getElementById('debugPanel').innerHTML = '❌ Errore JS: ' + e.error.message;
        document.getElementById('debugPanel').className = 'debug-panel error';
    });
    
    // Monitora quando il DOM è pronto
    document.addEventListener('DOMContentLoaded', function() {
        console.log('✅ DOM caricato');
        document.getElementById('debugPanel').innerHTML = '✅ DOM caricato - Header funziona';
        document.getElementById('debugPanel').className = 'debug-panel success';
        
        // Nascondi il debug panel dopo 3 secondi
        setTimeout(function() {
            document.getElementById('debugPanel').style.display = 'none';
        }, 3000);
    });
    </script>

    <?php
    // Prova a includere il header con error handling
    try {
        echo "<!-- Inizio inclusione header -->\n";
        include BASEPATH . '/public/templates/header.php';
        echo "<!-- Header incluso con successo -->\n";
    } catch (Exception $e) {
        echo "<!-- Errore header: " . $e->getMessage() . " -->\n";
        // Fallback header semplice
        ?>
        <header style="background: #C9A961; color: white; padding: 20px; text-align: center;">
            <h1>🍷 Josetta Saffirio - Header Fallback</h1>
            <p>Errore nel caricamento del header originale</p>
        </header>
        <?php
    }
    ?>

    <!-- Hero Section -->
    <section class="experiences-luxury-hero">
        <div class="floating-elements">
            <div class="floating-element"></div>
            <div class="floating-element"></div>
            <div class="floating-element"></div>
        </div>
        <div class="hero-luxury-content">
            <h1 class="hero-luxury-title">Esperienze Esclusive</h1>
            <p class="hero-luxury-subtitle">
                Immergiti nel mondo del vino attraverso degustazioni raffinate, visite private in cantina 
                e momenti unici nelle Langhe. Ogni esperienza è un viaggio sensoriale indimenticabile.
            </p>
            <div class="hero-cta-group">
                <a href="#esperienze" class="hero-cta-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="width: 20px; height: 20px;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                    </svg>
                    Scopri le Esperienze
                </a>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="experiences-luxury-main" id="esperienze">
        <div class="container">
            <!-- Debug Info -->
            <div style="background: #f8f9fa; padding: 15px; margin: 20px 0; border-radius: 8px; border-left: 4px solid #007bff;">
                <h4 style="margin: 0 0 10px 0; color: #007bff;">🔍 Debug Header Originale</h4>
                <p style="margin: 5px 0;"><strong>Esperienze trovate:</strong> <?php echo count($experiences); ?></p>
                <p style="margin: 5px 0;"><strong>Data/Ora:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
                <p style="margin: 5px 0;"><strong>Utente loggato:</strong> <?php echo $is_logged_in ? 'Sì' : 'No'; ?></p>
            </div>

            <?php if (empty($experiences)): ?>
                <div class="luxury-empty-state">
                    <div class="luxury-empty-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z" />
                        </svg>
                    </div>
                    <h3 class="luxury-empty-title">Nessuna Esperienza Disponibile</h3>
                    <p class="luxury-empty-text">
                        Al momento non ci sono esperienze disponibili.
                    </p>
                </div>
            <?php else: ?>
                <!-- Experiences Sections -->
                <div class="experiences-luxury-sections">
                    <?php foreach ($experiences as $index => $experience): ?>
                        <section class="experience-luxury-section <?php echo $index % 2 === 0 ? 'section-left' : 'section-right'; ?> scroll-fade-in">
                            
                            <div class="section-content-wrapper">
                                <!-- Content Side -->
                                <div class="section-content">
                                    <div class="section-number"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></div>
                                    
                                    <div class="section-badge">
                                        <?php if ($experience['is_active']): ?>
                                            <span class="badge-available">Disponibile</span>
                                        <?php else: ?>
                                            <span class="badge-unavailable">Non Disponibile</span>
                                        <?php endif; ?>
                                    </div>

                                    <h2 class="section-title"><?php echo htmlspecialchars($experience['title']); ?></h2>
                                    
                                    <p class="section-description"><?php echo htmlspecialchars(strip_tags($experience['description'])); ?></p>

                                    <div class="section-details">
                                        <div class="detail-item">
                                            <div class="detail-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                            </div>
                                            <div class="detail-content">
                                                <span class="detail-label">Durata</span>
                                                <span class="detail-value"><?php echo ($experience['duration_hours'] * 60); ?> minuti</span>
                                            </div>
                                        </div>

                                        <div class="detail-item">
                                            <div class="detail-icon">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z" />
                                                </svg>
                                            </div>
                                            <div class="detail-content">
                                                <span class="detail-label">Partecipanti</span>
                                                <span class="detail-value"><?php echo $experience['min_guests']; ?>-<?php echo $experience['max_guests']; ?> persone</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="section-price-action">
                                        <div class="section-price">
                                            <span class="price-label">A partire da</span>
                                            <div class="price-main">
                                                <span class="price-currency">€</span>
                                                <span class="price-amount"><?php echo number_format($experience['price'], 0); ?></span>
                                                <span class="price-unit">a persona</span>
                                            </div>
                                        </div>

                                        <div class="section-actions">
                                            <a href="esperienza.php?id=<?php echo $experience['id']; ?>" class="btn-luxury-section primary">
                                                <span>Prenota Esperienza</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                                </svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Visual Side -->
                                <div class="section-visual">
                                    <div class="visual-main">
                                        <div class="visual-overlay"></div>
                                        <div class="visual-content">
                                            <div class="visual-icon">🍷</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php
    // Prova a includere il footer con error handling
    try {
        include BASEPATH . '/public/templates/footer.php';
    } catch (Exception $e) {
        // Fallback footer semplice
        ?>
        <footer style="background: #0D0D0D; color: white; padding: 30px 0; text-align: center; margin-top: 50px;">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> Josetta Saffirio. Tutti i diritti riservati.</p>
            </div>
        </footer>
        <?php
    }
    ?>

    <script>
    // Scroll animations
    document.addEventListener('DOMContentLoaded', function() {
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.scroll-fade-in').forEach(el => {
            observer.observe(el);
        });
    });
    </script>
</body>
</html> 