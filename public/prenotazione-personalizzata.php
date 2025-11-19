<?php
/**
 * Pagina Prenotazione Personalizzata
 * Per richieste speciali e gruppi numerosi
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';

// Include header
include 'templates/header.php';

// Gestione lingua
$current_language = isset($_GET['lang']) ? $_GET['lang'] : 'it';
if (!in_array($current_language, ['it', 'en'])) {
    $current_language = 'it';
}

// Recupera ID esperienza se presente
$experience_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$experience_name = '';

if ($experience_id) {
    try {
        $sql = "SELECT title_it, title_en FROM events WHERE id = " . (int)$experience_id . " AND is_active = 1";
        $exp = db_fetch_assoc($sql);
        if ($exp) {
            $experience_name = $current_language === 'en' ? $exp['title_en'] : $exp['title_it'];
        }
    } catch (Exception $e) {
        // Ignora errori
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $current_language; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $current_language === 'en' ? 'Custom Booking Request' : 'Prenotazione Personalizzata'; ?> - Josetta Saffirio</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="images/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="css/josetta-design-system.css?v=1.0.2">
    <link rel="stylesheet" href="css/luxury-experience.css?v=1.0.2">
    
    <style>
        :root {
            --luxury-gold: #A39067;
            --luxury-dark: #2C2C2C;
            --luxury-light: #F8F6F3;
            --luxury-text: #4A4A4A;
            --luxury-accent: #8A7A58;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--luxury-light);
            color: var(--luxury-text);
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Main Content */
        .main-content {
            padding: 6rem 0 4rem 0;
            max-width: 800px;
            margin: 0 auto;
        }
        
        /* Images */
        .main-content img {
            margin-top: 2rem;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 8rem 0 1rem 0;
            letter-spacing: 1px;
            text-align: center;
            color: var(--luxury-dark);
            text-shadow: none;
        }

        .page-subtitle {
            font-size: 1.2rem;
            font-weight: 400;
            color: var(--luxury-text);
            margin: 0 0 3rem 0;
            text-align: center;
            text-shadow: none;
        }

        /* Email Section */
        .email-section {
            background: white;
            padding: 3rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .email-title {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--luxury-dark);
            margin: 0 0 1.5rem 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-shadow: none;
        }

        .email-address {
            background: var(--luxury-light);
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            margin: 2rem 0;
            border: 2px solid var(--luxury-gold);
        }

        .email-link {
            font-size: 1.3rem;
            font-weight: 600;
            color: white;
            text-decoration: none;
            display: inline-block;
            padding: 1.2rem 3rem;
            background: linear-gradient(135deg, var(--luxury-gold) 0%, var(--luxury-accent) 100%);
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(163, 144, 103, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .email-link:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(163, 144, 103, 0.4);
            background: linear-gradient(135deg, var(--luxury-accent) 0%, var(--luxury-gold) 100%);
        }

        .email-instructions {
            background: #F0F8FF;
            padding: 2rem;
            border-radius: 8px;
            border-left: 4px solid var(--luxury-gold);
            margin: 2rem 0;
        }

        .email-instructions h4 {
            color: var(--luxury-dark);
            margin: 0 0 1rem 0;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .email-instructions ul {
            margin: 0;
            padding-left: 1.5rem;
        }

        .email-instructions li {
            margin: 0.5rem 0;
            color: var(--luxury-text);
        }

        /* Back Button */
        .back-section {
            text-align: center;
            margin-top: 3rem;
        }

        .back-button {
            display: inline-block;
            padding: 1rem 2rem;
            background: var(--luxury-dark);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: var(--luxury-accent);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .container {
                padding: 0 1.5rem;
            }
            
            .main-content {
                max-width: 90%;
            }
        }

        @media (max-width: 992px) {
            .page-title {
                font-size: 2.2rem;
                margin-top: 7rem;
            }
            
            .email-title {
                font-size: 1.6rem;
            }
            
            .email-link {
                font-size: 1.2rem;
                padding: 1.1rem 2.5rem;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 4rem 0 2rem 0;
                max-width: 95%;
            }
            
            .page-title {
                font-size: 2rem;
                margin-top: 6rem;
                margin-bottom: 0.8rem;
            }
            
            .page-subtitle {
                font-size: 1.1rem;
                margin-bottom: 2.5rem;
            }
            
            .email-section {
                padding: 2rem;
                margin: 0 0.5rem;
            }
            
            .email-title {
                font-size: 1.4rem;
                margin-bottom: 1.2rem;
            }
            
            .email-address {
                padding: 1.5rem;
                margin: 1.5rem 0;
            }
            
            .email-link {
                font-size: 1.1rem;
                padding: 1rem 2rem;
            }
            
            .email-instructions {
                padding: 1.5rem;
            }
            
            .email-instructions h4 {
                font-size: 1rem;
            }
            
            .email-instructions li {
                font-size: 0.9rem;
            }
        }

        @media (max-width: 576px) {
            .container {
                padding: 0 1rem;
            }
            
            .main-content {
                padding: 3rem 0 2rem 0;
                max-width: 100%;
            }
            
            .page-title {
                font-size: 1.8rem;
                margin-top: 5rem;
                margin-bottom: 0.6rem;
                letter-spacing: 0.5px;
            }
            
            .page-subtitle {
                font-size: 1rem;
                margin-bottom: 2rem;
            }
            
            .email-section {
                padding: 1.5rem;
                margin: 0;
                border-radius: 8px;
            }
            
            .email-title {
                font-size: 1.3rem;
                margin-bottom: 1rem;
            }
            
            .email-address {
                padding: 1.2rem;
                margin: 1.2rem 0;
            }
            
            .email-link {
                font-size: 1rem;
                padding: 0.9rem 1.8rem;
                letter-spacing: 0.5px;
            }
            
            .email-instructions {
                padding: 1.2rem;
            }
            
            .email-instructions h4 {
                font-size: 0.95rem;
                margin-bottom: 0.8rem;
            }
            
            .email-instructions li {
                font-size: 0.85rem;
                margin: 0.4rem 0;
            }
            
            .back-button {
                padding: 0.8rem 1.5rem;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 1.6rem;
                margin-top: 4.5rem;
            }
            
            .page-subtitle {
                font-size: 0.95rem;
            }
            
            .email-title {
                font-size: 1.2rem;
            }
            
            .email-link {
                font-size: 0.95rem;
                padding: 0.8rem 1.5rem;
            }
            
            .email-instructions li {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <h1 class="page-title">
                <?php echo $current_language === 'en' ? 'CUSTOM BOOKING REQUEST' : 'PRENOTAZIONE PERSONALIZZATA'; ?>
            </h1>
            <p class="page-subtitle">
                <?php echo $current_language === 'en' 
                    ? 'For special requests, large groups, or unique needs' 
                    : 'Per richieste speciali, gruppi numerosi o esigenze particolari'; ?>
            </p>

            <!-- Email Section -->
            <div class="email-section">
                <h2 class="email-title">
                    <?php echo $current_language === 'en' ? 'SEND YOUR REQUEST' : 'INVIA LA TUA RICHIESTA'; ?>
                </h2>
                    
                    <div class="email-address">
                        <?php
                        // Crea il corpo dell'email precompilato
                        $email_subject = ($current_language === 'en' ? 'Custom Booking Request' : 'Richiesta Prenotazione Personalizzata');
                        if ($experience_name) {
                            $email_subject .= ' - ' . $experience_name;
                        }
                        
                        $email_body = $current_language === 'en' ? 
                            "Dear Josetta Saffirio Team,\n\nI would like to request a personalized booking for the following:\n\n" .
                            "Experience: " . ($experience_name ?: 'Please specify which experience') . "\n" .
                            "Number of guests: \n" .
                            "Preferred date: \n" .
                            "Preferred time: \n" .
                            "Language preference: \n" .
                            "Special requests: \n" .
                            "Group details: \n" .
                            "Contact information: \n\n" .
                            "Thank you for your attention.\n\nBest regards," :
                            "Gentile Team Josetta Saffirio,\n\nVorrei richiedere una prenotazione personalizzata per quanto segue:\n\n" .
                            "Esperienza: " . ($experience_name ?: 'Si prega di specificare quale esperienza') . "\n" .
                            "Numero di ospiti: \n" .
                            "Data preferita: \n" .
                            "Orario preferito: \n" .
                            "Preferenza lingua: \n" .
                            "Richieste speciali: \n" .
                            "Dettagli gruppo: \n" .
                            "Informazioni di contatto: \n\n" .
                            "Grazie per l'attenzione.\n\nCordiali saluti,";
                        ?>
                        <a href="mailto:info@josettasaffirio.com?subject=<?php echo urlencode($email_subject); ?>&body=<?php echo urlencode($email_body); ?>" class="email-link">
                            info@josettasaffirio.com
                        </a>
                    </div>

                    <div class="email-instructions">
                        <h4>
                            <?php echo $current_language === 'en' ? 'Please include in your email:' : 'Includi nella tua email:'; ?>
                        </h4>
                        <ul>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Experience:' : 'Esperienza:'; ?></strong> 
                                <?php echo $experience_name ? $experience_name : ($current_language === 'en' ? 'Which experience you are interested in' : 'Quale esperienza ti interessa'); ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Number of guests:' : 'Numero di ospiti:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Total number of people (adults, children, teenagers)' : 'Numero totale di persone (adulti, bambini, ragazzi)'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Preferred date:' : 'Data preferita:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'When would you like to visit (flexible dates if possible)' : 'Quando vorresti visitarci (date flessibili se possibile)'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Preferred time:' : 'Orario preferito:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Morning, afternoon, or specific time' : 'Mattina, pomeriggio o orario specifico'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Language preference:' : 'Preferenza lingua:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Italian, English, French, or German' : 'Italiano, Inglese, Francese o Tedesco'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Special requests:' : 'Richieste speciali:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Dietary requirements, accessibility needs, celebrations, or other requests' : 'Esigenze alimentari, accessibilità, celebrazioni o altre richieste'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Group details:' : 'Dettagli gruppo:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Company event, family gathering, special occasion, etc.' : 'Evento aziendale, riunione di famiglia, occasione speciale, ecc.'; ?>
                            </li>
                            <li>
                                <strong><?php echo $current_language === 'en' ? 'Contact information:' : 'Informazioni di contatto:'; ?></strong> 
                                <?php echo $current_language === 'en' ? 'Your phone number and preferred contact method' : 'Il tuo numero di telefono e metodo di contatto preferito'; ?>
                            </li>
                        </ul>
                    </div>

                <div style="background: linear-gradient(135deg, #f8f6f0 0%, #e8e0d0 100%); padding: 2rem; border-radius: 12px; margin-top: 2rem; border: 1px solid var(--luxury-gold);">
                    <h4 style="color: var(--luxury-dark); margin: 0 0 1rem 0; font-size: 1.1rem; font-weight: 600; text-align: center;">
                        <?php echo $current_language === 'en' ? '📧 What happens next?' : '📧 Cosa succede dopo?'; ?>
                    </h4>
                    <ul style="margin: 0; padding-left: 1.5rem; color: var(--luxury-text);">
                        <li style="margin: 0.5rem 0;">
                            <?php echo $current_language === 'en' 
                                ? 'We will respond within 24 hours with availability and pricing information' 
                                : 'Risponderemo entro 24 ore con informazioni su disponibilità e prezzi'; ?>
                        </li>
                        <li style="margin: 0.5rem 0;">
                            <?php echo $current_language === 'en' 
                                ? 'We will propose alternative dates if your preferred time is not available' 
                                : 'Ti proporremo date alternative se il tuo orario preferito non è disponibile'; ?>
                        </li>
                        <li style="margin: 0.5rem 0;">
                            <?php echo $current_language === 'en' 
                                ? 'We will customize the experience based on your specific needs' 
                                : 'Personalizzeremo l\'esperienza in base alle tue esigenze specifiche'; ?>
                        </li>
                        <li style="margin: 0.5rem 0;">
                            <?php echo $current_language === 'en' 
                                ? 'We will provide detailed information about what to expect' 
                                : 'Ti forniremo informazioni dettagliate su cosa aspettarti'; ?>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Back Button -->
            <div class="back-section">
                <?php if ($experience_id): ?>
                    <a href="esperienza.php?id=<?php echo $experience_id; ?>&lang=<?php echo $current_language; ?>" class="back-button">
                        <?php echo $current_language === 'en' ? '← Back to Experience' : '← Torna all\'Esperienza'; ?>
                    </a>
                <?php else: ?>
                    <a href="index_esperienze.php?lang=<?php echo $current_language; ?>" class="back-button">
                        <?php echo $current_language === 'en' ? '← Back to Experiences' : '← Torna alle Esperienze'; ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <?php include 'templates/footer.php'; ?>
</body>
</html>
