<?php
/**
 * Personal Sommelier - Servizio di Consulenza
 * 
 * Pagina dedicata al servizio Personal Sommelier
 * Accesso differenziato per membri Wine Club e utenti generici
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/logger.php';
require_once BASEPATH . '/src/email/EmailManager.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è autenticato
$is_logged_in = is_logged_in();
$current_user = $is_logged_in ? get_current_user_data() : null;

// Verifica se l'utente è membro attivo del wine club
$is_wine_club_member = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'attivo';

// Verifica se l'utente è in attesa di approvazione
$is_pending_approval = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && (($current_user['wine_club_status'] ?? '') === '' || ($current_user['wine_club_status'] ?? '') === null);

// Verifica se l'utente è in pausa
$is_paused = $is_logged_in && isset($current_user['wine_club']) && $current_user['wine_club'] === 'iscritto' && ($current_user['wine_club_status'] ?? '') === 'sospeso';

// Gestisce le richieste Personal Sommelier
$request_error = '';
$request_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'personal_sommelier_request') {
    $request_type = $_POST['request_type'] ?? '';
    $message = trim($_POST['message'] ?? '');
    
    if (empty($message)) {
        $request_error = 'Inserisci il tuo messaggio.';
    } elseif (!$is_logged_in || !$is_wine_club_member) {
        $request_error = 'Accesso non autorizzato.';
    } else {
        // Salva la richiesta nel database
        $insert_data = [
            'user_id' => $current_user['id'],
            'user_email' => $current_user['email'],
            'user_name' => $current_user['first_name'] . ' ' . $current_user['last_name'],
            'request_type' => $request_type,
            'message' => $message,
            'status' => 'in_attesa'
        ];
        
        $result = db_insert('personal_sommelier_requests', $insert_data);
        
        if ($result) {
            // Invia notifica admin per nuova richiesta personal sommelier
            try {
                $emailManager = new EmailManager();
                
                $request_type_labels = [
                    'consulenza_generale' => 'Consulenza Generale',
                    'abbinamenti' => 'Abbinamenti',
                    'selezione_vini' => 'Selezione Vini',
                    'gestione_cantina' => 'Gestione Cantina',
                    'altro' => 'Altro'
                ];
                $request_type_label = $request_type_labels[$request_type] ?? $request_type;
                
                $notificationContent = "
                    <p>È stata ricevuta una nuova <strong>richiesta di Personal Sommelier</strong>.</p>
                    <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d; width:40%;'>Cliente:</td>
                            <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($insert_data['user_name']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                            <td style='padding:8px 0;'>" . htmlspecialchars($insert_data['user_email']) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Tipo richiesta:</td>
                            <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($request_type_label) . "</td>
                        </tr>
                        <tr style='border-bottom:1px solid #dee2e6;'>
                            <td style='padding:8px 0; color:#6c757d;'>Data richiesta:</td>
                            <td style='padding:8px 0;'>" . date('d/m/Y H:i') . "</td>
                        </tr>
                    </table>
                    
                    <h3 style='font-size:15px; margin:20px 0 10px 0; color:#2c2c2c;'>Messaggio del cliente</h3>
                    <div style='padding:16px; background:#f8f9fa; border-left:4px solid #C9A961; border-radius:4px; margin:10px 0;'>
                        <p style='margin:0; white-space:pre-wrap; line-height:1.6;'>" . nl2br(htmlspecialchars($message)) . "</p>
                    </div>
                    
                    <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                        <strong>⚠️ Azione richiesta:</strong> Rispondi alla richiesta del cliente via email o telefono.
                    </p>
                ";
                
                $notificationText = "Nuova richiesta Personal Sommelier\n\n" .
                    "Cliente: " . $insert_data['user_name'] . "\n" .
                    "Email: " . $insert_data['user_email'] . "\n" .
                    "Tipo richiesta: " . $request_type_label . "\n" .
                    "Data: " . date('d/m/Y H:i') . "\n\n" .
                    "MESSAGGIO:\n" . $message . "\n\n" .
                    "Azione richiesta: Rispondi alla richiesta del cliente via email o telefono.";
                
                $emailManager->sendAdminNotificationEmail(
                    'Nuova Richiesta Personal Sommelier - ' . $insert_data['user_name'],
                    $notificationContent,
                    $notificationText
                );
            } catch (Exception $e) {
                error_log("Errore invio notifica admin personal sommelier: " . $e->getMessage());
                // Non bloccare il flusso se la notifica fallisce
            }
            
            // Reindirizza alla pagina di conferma
            header('Location: personal-sommelier-confirmation.php?type=' . urlencode($request_type));
            exit;
        } else {
            $request_error = 'Errore durante l\'invio della richiesta. Riprova più tardi.';
        }
    }
}

// Titolo della pagina
$page_title = 'Personal Sommelier - ' . APP_NAME;

// Include l'header
include BASEPATH . '/public/templates/header.php';
?>

<style>
/* Mobile hero adjustments - Personal Sommelier */
@media (max-width: 768px) {
    .personal-sommelier-hero .hero-title h1 {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .personal-sommelier-hero .hero-title h1 span {
        font-size: 2.4rem !important;
        line-height: 1.2 !important;
    }
    
    .personal-sommelier-hero .hero-description {
        font-size: 0.95rem !important;
        line-height: 1.5 !important;
    }
    
    /* CTA buttons mobile */
    .cta-button {
        padding: 0.75rem 1.25rem !important;
        font-size: 0.85rem !important;
    }
    
    .cta-button span {
        font-size: 0.85rem !important;
    }
}

@media (max-width: 480px) {
    .personal-sommelier-hero .hero-title h1 {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .personal-sommelier-hero .hero-title h1 span {
        font-size: 1.9rem !important;
        line-height: 1.2 !important;
    }
    
    .personal-sommelier-hero .hero-description {
        font-size: 0.85rem !important;
        line-height: 1.4 !important;
    }
    
    /* CTA buttons mobile small */
    .cta-button {
        padding: 0.65rem 1rem !important;
        font-size: 0.8rem !important;
    }
    
    .cta-button span {
        font-size: 0.8rem !important;
    }
}
</style>

<!-- Personal Sommelier Hero Section -->
<section class="hero personal-sommelier-hero">
    <div class="hero-content">
        <div class="hero-title">
            <h1>
                <span data-text="A volte una bottiglia">A volte una bottiglia</span>
                <span data-text="ha bisogno di una voce che l'accompagni.">ha bisogno di una voce che l'accompagni.</span>
            </h1>
        </div>
        <div class="hero-description">
            <p>Il servizio Personal Sommelier nasce per chi vuole fare scelte consapevoli,<br>ricevere abbinamenti su misura, o semplicemente approfondire ciò che sta bevendo.</p>
        </div>
    </div>
</section>

<!-- Personal Sommelier Content Section -->
<section class="personal-sommelier-content">
    <div class="container">
        <!-- Cosa offre il servizio -->
        <div class="service-offerings">
            <h2>Cosa offre il servizio</h2>
            <div class="offerings-grid">
                <div class="offering-item" data-aos="fade-up" data-aos-delay="100">
                    <div class="offering-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                            <path d="M2 17l10 5 10-5"></path>
                            <path d="M2 12l10 5 10-5"></path>
                        </svg>
                    </div>
                    <h3>Consulenze personalizzate</h3>
                    <p>Per scegliere i vini giusti per ogni occasione</p>
                </div>
                
                <div class="offering-item" data-aos="fade-up" data-aos-delay="200">
                    <div class="offering-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                    </div>
                    <h3>Abbinamenti cibo-vino</h3>
                    <p>Suggerimenti su misura, anche su menu specifici</p>
                </div>
                
                <div class="offering-item" data-aos="fade-up" data-aos-delay="300">
                    <div class="offering-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                    </div>
                    <h3>Selezioni regalo</h3>
                    <p>Supporto alla creazione di selezioni regalo o ordini periodici</p>
                </div>
                
                <div class="offering-item" data-aos="fade-up" data-aos-delay="400">
                    <div class="offering-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12,6 12,12 16,14"></polyline>
                        </svg>
                    </div>
                    <h3>Annate storiche</h3>
                    <p>Consulenza sulle annate storiche e formati speciali</p>
                </div>
            </div>
        </div>

        <!-- Chi ti seguirà -->
        <div class="who-will-guide">
            <h2>Chi ti seguirà</h2>
            <div class="guide-content">
                <div class="guide-text">
                    <p>Il servizio è offerto direttamente dal team di cantina, con il supporto di una figura esperta in degustazione e abbinamento.</p>
                    <p>Ogni appuntamento è pensato per essere un dialogo, non una lezione.</p>
                    <p class="highlight">I consigli non arrivano da un algoritmo, ma da chi conosce ogni etichetta per nome.</p>
                </div>
            </div>
        </div>

        <!-- Disponibilità e Modalità -->
        <div class="availability-section">
            <h2>Disponibilità e Modalità</h2>
            <div class="availability-grid">
                <div class="availability-item">
                    <h3>Orari</h3>
                    <ul>
                        <li>Lunedì e Venerdì dalle 9:00 alle 16:00</li>
                        <li>Sabato mattina su richiesta</li>
                    </ul>
                </div>
                <div class="availability-item">
                    <h3>Modalità</h3>
                    <ul>
                        <li>Online o telefonica</li>
                        <li>Su tua preferenza</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- CTA Section basata sullo stato dell'utente -->
        <?php if ($is_wine_club_member): ?>
        <!-- CTA per membri attivi del Wine Club -->
        <div class="cta-section wine-club-member">
            <div class="cta-content">
                <h2>Prenota la tua consulenza</h2>
                
                <div class="availability-info">
                    <h3>Disponibilità:</h3>
                    <ul>
                        <li>Lunedì e Venerdì dalle 9:00 alle 16:00</li>
                        <li>Sabato mattina su richiesta</li>
                    </ul>
                    
                    <h3>Modalità:</h3>
                    <p>Online o telefonica (su preferenza)</p>
                </div>
                
                <div class="cta-buttons">
                    <button class="cta-button primary" onclick="openRequestModal('consulenza')">
                        <span>Richiedi la tua consulenza via email</span>
                    </button>
                    <button class="cta-button secondary" id="call-now-btn" onclick="handleCallNow()">
                        <span id="call-now-text">Chiama ora</span>
                    </button>
                </div>
            </div>
        </div>
        
        <?php elseif ($is_pending_approval): ?>
        <!-- CTA per utenti in attesa di approvazione -->
        <div class="cta-section pending-approval">
            <div class="cta-content">
                <h2>Servizio riservato ai membri</h2>
                <p>Il servizio Personal Sommelier è riservato ai membri attivi del Wine Club. La tua richiesta di iscrizione è in fase di valutazione.</p>
                <div class="cta-buttons">
                    <a href="wine-club.php" class="cta-button primary">
                        <span>Vai al Wine Club</span>
                    </a>
                </div>
            </div>
        </div>
        
        <?php elseif ($is_paused): ?>
        <!-- CTA per utenti sospesi -->
        <div class="cta-section paused">
            <div class="cta-content">
                <h2>Servizio temporaneamente non disponibile</h2>
                <p>Il tuo accesso al Wine Club è stato sospeso. Contattaci per maggiori informazioni.</p>
                <div class="cta-buttons">
                    <a href="contatti.php" class="cta-button primary">
                        <span>Contattaci</span>
                    </a>
                </div>
            </div>
        </div>
        
        <?php else: ?>
        <!-- CTA per utenti non iscritti -->
        <div class="cta-section not-member">
            <div class="cta-content">
                <h2>Unisciti al Wine Club</h2>
                <p>Il servizio Personal Sommelier è riservato ai membri del Wine Club. Iscriviti gratuitamente per accedere a questo e altri servizi esclusivi.</p>
                <div class="cta-buttons">
                    <a href="wine-club.php" class="cta-button primary">
                        <span>Unisciti al Wine Club</span>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Nota finale rassicurante -->
        <div class="reassuring-note">
            <div class="note-content">
                <h3>Non serve essere esperti. Basta la curiosità.</h3>
                <p>Ogni domanda è benvenuta. Il nostro team è qui per accompagnarti nel tuo percorso di scoperta del vino.</p>
            </div>
        </div>
    </div>
</section>

<!-- Modal per richieste Personal Sommelier -->
<div id="requestModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Richiedi Consulenza</h3>
            <span class="close" onclick="closeRequestModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="requestForm" method="POST">
                <input type="hidden" name="action" value="personal_sommelier_request">
                <input type="hidden" name="request_type" id="requestType" value="">
                
                <div class="form-group">
                    <label for="requestMessage">Descrivi la tua richiesta *</label>
                    <textarea id="requestMessage" name="message" rows="6" placeholder="Descrivi la tua richiesta, le tue preferenze, la data preferita, la modalità (online/telefonica) e qualsiasi altra informazione utile..." required></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Invia Richiesta</button>
                    <button type="button" class="btn-secondary" onclick="closeRequestModal()">Annulla</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Personal Sommelier Specific Styles */
.personal-sommelier-hero {
    background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.5) 100%), 
                url('../images/hero_sommelier.webp') center/cover;
    min-height: 70vh;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: white;
}

.personal-sommelier-content {
    padding: 80px 0;
    background: #fafafa;
}

.service-offerings {
    margin-bottom: 80px;
}

.service-offerings h2 {
    text-align: center;
    margin-bottom: 60px;
    font-size: 2.5rem;
    color: #2c2c2c;
    font-weight: 300;
}

.offerings-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 40px;
    max-width: 1200px;
    margin: 0 auto;
}

.offering-item {
    text-align: center;
    padding: 40px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.offering-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.offering-icon {
    width: 60px;
    height: 60px;
    margin: 0 auto 20px;
    background: #A39067;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.offering-item h3 {
    font-size: 1.3rem;
    margin-bottom: 15px;
    color: #2c2c2c;
    font-weight: 500;
}

.offering-item p {
    color: #666;
    line-height: 1.6;
}

.who-will-guide {
    margin-bottom: 80px;
    text-align: center;
}

.who-will-guide h2 {
    font-size: 2.5rem;
    margin-bottom: 40px;
    color: #2c2c2c;
    font-weight: 300;
}

.guide-content {
    max-width: 800px;
    margin: 0 auto;
}

.guide-text p {
    font-size: 1.1rem;
    line-height: 1.8;
    color: #555;
    margin-bottom: 20px;
}

.guide-text .highlight {
    font-weight: 500;
    color: #A39067;
    font-style: italic;
}

.availability-section {
    margin-bottom: 80px;
}

.availability-section h2 {
    text-align: center;
    font-size: 2.5rem;
    margin-bottom: 60px;
    color: #2c2c2c;
    font-weight: 300;
}

.availability-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 40px;
    max-width: 800px;
    margin: 0 auto;
}

.availability-item {
    background: white;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.availability-item h3 {
    font-size: 1.5rem;
    margin-bottom: 20px;
    color: #2c2c2c;
    font-weight: 500;
}

.availability-item ul {
    list-style: none;
    padding: 0;
}

.availability-item li {
    padding: 8px 0;
    color: #555;
    position: relative;
    padding-left: 20px;
}

.availability-item li:before {
    content: "•";
    color: #A39067;
    font-weight: bold;
    position: absolute;
    left: 0;
}

.cta-section {
    margin-bottom: 80px;
    text-align: center;
}

.cta-content {
    max-width: 600px;
    margin: 0 auto;
}

.cta-content h2 {
    font-size: 2.2rem;
    margin-bottom: 20px;
    color: #2c2c2c;
    font-weight: 300;
}

.cta-content p {
    font-size: 1.1rem;
    line-height: 1.6;
    color: #555;
    margin-bottom: 40px;
}

.availability-info {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 8px;
    margin-bottom: 40px;
    text-align: left;
}

.availability-info h3 {
    font-size: 1.2rem;
    margin-bottom: 15px;
    color: #2c2c2c;
    font-weight: 500;
}

.availability-info ul {
    list-style: none;
    padding: 0;
    margin-bottom: 25px;
}

.availability-info li {
    padding: 5px 0;
    color: #555;
    position: relative;
    padding-left: 20px;
}

.availability-info li:before {
    content: "•";
    color: #A39067;
    font-weight: bold;
    position: absolute;
    left: 0;
}

.availability-info p {
    margin: 0;
    color: #555;
}


/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: modalSlideIn 0.3s ease;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    padding: 25px 30px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.5rem;
    color: #2c2c2c;
    font-weight: 500;
}

.close {
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    line-height: 1;
}

.close:hover {
    color: #000;
}

.modal-body {
    padding: 30px;
}

.modal-body .form-group {
    margin-bottom: 25px;
}

.modal-body label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #2c2c2c;
}

.modal-body textarea {
    width: 100%;
    padding: 15px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 16px;
    font-family: inherit;
    resize: vertical;
    min-height: 120px;
    transition: border-color 0.3s ease;
}

.modal-body textarea:focus {
    outline: none;
    border-color: #A39067;
    box-shadow: 0 0 0 3px rgba(163, 144, 103, 0.1);
}

.form-actions {
    display: flex;
    flex-direction: column;
    gap: 15px;
    align-items: stretch;
    margin-top: 30px;
}

.btn-primary, .btn-secondary {
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    border: none;
    font-size: 16px;
}

.btn-primary {
    background: #A39067;
    color: white;
}

.btn-primary:hover {
    background: #8a7a5a;
    transform: translateY(-1px);
}

.btn-secondary {
    background: #f8f9fa;
    color: #6c757d;
    border: 1px solid #dee2e6;
}

.btn-secondary:hover {
    background: #e9ecef;
    color: #495057;
}

.cta-buttons {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap;
}

.cta-button {
    display: inline-block;
    padding: 15px 30px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.cta-button.primary {
    background: #A39067;
    color: white;
    border-color: #A39067;
}

.cta-button.primary:hover {
    background: #8a7a5a;
    border-color: #8a7a5a;
    transform: translateY(-2px);
}

.cta-button.secondary {
    background: transparent;
    color: #A39067;
    border-color: #A39067;
}

.cta-button.secondary:hover {
    background: #A39067;
    color: white;
    transform: translateY(-2px);
}

.cta-button.show-phone {
    background: #A39067;
    color: white;
    border-color: #A39067;
    font-weight: 600;
    font-size: 1.1rem;
    cursor: pointer;
}

.cta-button.show-phone:hover {
    background: #8a7a5a;
    border-color: #8a7a5a;
}

.reassuring-note {
    background: #f8f9fa;
    padding: 60px 40px;
    border-radius: 12px;
    text-align: center;
    max-width: 800px;
    margin: 0 auto;
}

.note-content h3 {
    font-size: 1.8rem;
    margin-bottom: 20px;
    color: #2c2c2c;
    font-weight: 400;
}

.note-content p {
    font-size: 1.1rem;
    color: #666;
    line-height: 1.6;
}

/* Responsive */
@media (max-width: 768px) {
    .personal-sommelier-hero {
        min-height: 50vh;
        padding: 40px 20px;
    }
    
    .personal-sommelier-content {
        padding: 60px 0;
    }
    
    .service-offerings h2,
    .who-will-guide h2,
    .availability-section h2 {
        font-size: 2rem;
    }
    
    .offerings-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .availability-grid {
        grid-template-columns: 1fr;
    }
    
    .cta-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .cta-button {
        width: 100%;
        max-width: 300px;
    }
}
</style>

<script>
// Funzioni per gestire il modal delle richieste
function openRequestModal(requestType) {
    const modal = document.getElementById('requestModal');
    const modalTitle = document.getElementById('modalTitle');
    const requestTypeInput = document.getElementById('requestType');
    
    // Imposta il tipo di richiesta
    requestTypeInput.value = requestType;
    
    // Imposta il titolo del modal
    if (requestType === 'consulenza') {
        modalTitle.textContent = 'Richiedi Consulenza Personal Sommelier';
    } else {
        modalTitle.textContent = 'Organizza Incontro Personalizzato';
    }
    
    // Mostra il modal
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeRequestModal() {
    const modal = document.getElementById('requestModal');
    const form = document.getElementById('requestForm');
    
    // Nascondi il modal
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
    
    // Reset del form
    form.reset();
}

// Chiudi il modal cliccando fuori da esso
window.onclick = function(event) {
    const modal = document.getElementById('requestModal');
    if (event.target === modal) {
        closeRequestModal();
    }
}

// Chiudi il modal con il tasto ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeRequestModal();
    }
});

// Funzione per gestire "Chiama ora"
function handleCallNow() {
    const phoneNumber = '+39 0173787278';
    const telLink = 'tel:+390173787278';
    const callNowBtn = document.getElementById('call-now-btn');
    const callNowText = document.getElementById('call-now-text');
    
    // Rileva se è un dispositivo mobile
    const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || 
                     (window.innerWidth <= 768 && 'ontouchstart' in window);
    
    if (isMobile) {
        // Su mobile: reindirizza direttamente alla chiamata
        window.location.href = telLink;
    } else {
        // Su desktop: mostra il numero direttamente nella CTA
        if (callNowText.textContent === 'Chiama ora') {
            // Mostra il numero
            callNowText.textContent = phoneNumber;
            callNowBtn.classList.add('show-phone');
            // Rendi il pulsante cliccabile per copiare o chiamare
            callNowBtn.onclick = function() {
                // Copia il numero negli appunti
                navigator.clipboard.writeText(phoneNumber).then(function() {
                    const originalText = callNowText.textContent;
                    callNowText.textContent = 'Numero copiato!';
                    setTimeout(function() {
                        callNowText.textContent = originalText;
                    }, 2000);
                }).catch(function() {
                    // Fallback: apri il link tel
                    window.location.href = telLink;
                });
            };
        } else {
            // Se già mostra il numero, reimposta a "Chiama ora"
            callNowText.textContent = 'Chiama ora';
            callNowBtn.classList.remove('show-phone');
            callNowBtn.onclick = handleCallNow;
        }
    }
}
</script>

<?php
// Include il footer
include BASEPATH . '/public/templates/footer.php';
?>
