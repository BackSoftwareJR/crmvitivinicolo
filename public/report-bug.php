<?php
/**
 * Pagina per la segnalazione di bug ed errori
 * Design Apple-style minimalistico
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/TicketModel.php';

$message = '';
$messageType = '';

// Gestione del form di invio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $userName = trim($_POST['user_name'] ?? '');
    $userEmail = trim($_POST['user_email'] ?? '');
    $category = $_POST['category'] ?? 'bug';
    $priority = $_POST['priority'] ?? 'medium';
    $url = trim($_POST['url'] ?? '');
    
    // Validazione
    if (empty($title) || empty($description)) {
        $message = 'Titolo e descrizione sono obbligatori.';
        $messageType = 'error';
    } elseif (!empty($userEmail) && !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
        $message = 'Indirizzo email non valido.';
        $messageType = 'error';
    } else {
        // Creazione del ticket
        $ticketData = [
            'title' => $title,
            'description' => $description,
            'user_name' => $userName,
            'user_email' => $userEmail,
            'category' => $category,
            'priority' => $priority,
            'url' => $url
        ];
        
        $ticketId = TicketModel::createTicket($ticketData);
        
        if ($ticketId) {
            // Gestione degli allegati
            if (!empty($_FILES['attachments']['name'][0])) {
                foreach ($_FILES['attachments']['tmp_name'] as $key => $tmpName) {
                    if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                        $file = [
                            'name' => $_FILES['attachments']['name'][$key],
                            'type' => $_FILES['attachments']['type'][$key],
                            'tmp_name' => $tmpName,
                            'size' => $_FILES['attachments']['size'][$key]
                        ];
                        TicketModel::uploadAttachment($ticketId, $file);
                    }
                }
            }
            
            $ticket = TicketModel::getTicket($ticketId);
            $message = "Ticket creato con successo! Codice: <strong>{$ticket['ticket_code']}</strong>";
            $messageType = 'success';
        } else {
            $message = 'Errore durante la creazione del ticket. Riprova.';
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Segnala Bug - Josetta Saffirio</title>
    <link rel="stylesheet" href="css/josetta-design-system.css">
    <style>
        .bug-report-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        
        .bug-report-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .bug-report-header h1 {
            font-size: 2.5rem;
            font-weight: 300;
            color: #1d1d1f;
            margin-bottom: 0.5rem;
        }
        
        .bug-report-header p {
            font-size: 1.1rem;
            color: #86868b;
            line-height: 1.5;
        }
        
        .form-group {
            margin-bottom: 2rem;
        }
        
        .form-group label {
            display: block;
            font-size: 1rem;
            font-weight: 500;
            color: #1d1d1f;
            margin-bottom: 0.5rem;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e5e5e7;
            border-radius: 12px;
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: #fbfbfd;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #007aff;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(0, 122, 255, 0.1);
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .file-upload input[type=file] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            border: 2px dashed #e5e5e7;
            border-radius: 12px;
            background: #fbfbfd;
            cursor: pointer;
            transition: all 0.3s ease;
            min-height: 80px;
        }
        
        .file-upload-label:hover {
            border-color: #007aff;
            background: #f0f8ff;
        }
        
        .file-upload-label svg {
            width: 24px;
            height: 24px;
            margin-right: 0.5rem;
            color: #86868b;
        }
        
        .submit-btn {
            width: 100%;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #007aff, #5856d6);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 122, 255, 0.3);
        }
        
        .submit-btn:active {
            transform: translateY(0);
        }
        
        .message {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .device-info {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }
        
        .device-info h3 {
            margin: 0 0 1rem 0;
            color: #1d1d1f;
            font-size: 1.1rem;
        }
        
        .device-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .device-info-item {
            display: flex;
            align-items: center;
        }
        
        .device-info-item svg {
            width: 16px;
            height: 16px;
            margin-right: 0.5rem;
            color: #86868b;
        }
        
        @media (max-width: 768px) {
            .bug-report-container {
                margin: 1rem;
                padding: 1.5rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .device-info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="bug-report-container">
        <div class="bug-report-header">
            <h1>Segnala un Bug</h1>
            <p>Aiutaci a migliorare il sito segnalando problemi o errori che hai riscontrato</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="device-info">
                <h3>Informazioni del tuo dispositivo</h3>
                <div class="device-info-grid">
                    <div class="device-info-item">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span id="device-type">Rilevamento automatico...</span>
                    </div>
                    <div class="device-info-item">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                        </svg>
                        <span id="operating-system">Rilevamento automatico...</span>
                    </div>
                    <div class="device-info-item">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z"/>
                        </svg>
                        <span id="browser">Rilevamento automatico...</span>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="title">Titolo del problema *</label>
                <input type="text" id="title" name="title" required 
                       placeholder="Es: Errore nel form di prenotazione" 
                       value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="description">Descrizione dettagliata *</label>
                <textarea id="description" name="description" required 
                          placeholder="Descrivi il problema nel dettaglio. Cosa stavi facendo quando è successo? Quali passi hai seguito? Cosa ti aspettavi di vedere?"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category">Tipo di problema</label>
                    <select id="category" name="category">
                        <option value="bug" <?php echo ($_POST['category'] ?? '') === 'bug' ? 'selected' : ''; ?>>Bug</option>
                        <option value="error" <?php echo ($_POST['category'] ?? '') === 'error' ? 'selected' : ''; ?>>Errore</option>
                        <option value="ui_issue" <?php echo ($_POST['category'] ?? '') === 'ui_issue' ? 'selected' : ''; ?>>Problema di visualizzazione</option>
                        <option value="performance" <?php echo ($_POST['category'] ?? '') === 'performance' ? 'selected' : ''; ?>>Problema di prestazioni</option>
                        <option value="feature_request" <?php echo ($_POST['category'] ?? '') === 'feature_request' ? 'selected' : ''; ?>>Richiesta funzionalità</option>
                        <option value="other" <?php echo ($_POST['category'] ?? '') === 'other' ? 'selected' : ''; ?>>Altro</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="priority">Priorità</label>
                    <select id="priority" name="priority">
                        <option value="low" <?php echo ($_POST['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Bassa</option>
                        <option value="medium" <?php echo ($_POST['priority'] ?? '') === 'medium' ? 'selected' : ''; ?>>Media</option>
                        <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>Alta</option>
                        <option value="critical" <?php echo ($_POST['priority'] ?? '') === 'critical' ? 'selected' : ''; ?>>Critica</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="url">URL della pagina (se applicabile)</label>
                <input type="url" id="url" name="url" 
                       placeholder="https://example.com/pagina" 
                       value="<?php echo htmlspecialchars($_POST['url'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="user_name">Il tuo nome (opzionale)</label>
                <input type="text" id="user_name" name="user_name" 
                       placeholder="Nome e cognome" 
                       value="<?php echo htmlspecialchars($_POST['user_name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="user_email">La tua email (opzionale)</label>
                <input type="email" id="user_email" name="user_email" 
                       placeholder="email@example.com" 
                       value="<?php echo htmlspecialchars($_POST['user_email'] ?? ''); ?>">
                <small style="color: #86868b; margin-top: 0.5rem; display: block;">
                    Se fornisci la tua email, ti terremo aggiornato sullo stato del ticket
                </small>
            </div>
            
            <div class="form-group">
                <label>Screenshot o allegati (opzionale)</label>
                <div class="file-upload">
                    <input type="file" name="attachments[]" multiple accept="image/*,.pdf,.txt" id="attachments">
                    <label for="attachments" class="file-upload-label">
                        <svg fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span>Trascina qui i file o clicca per selezionare</span>
                    </label>
                </div>
                <small style="color: #86868b; margin-top: 0.5rem; display: block;">
                    Formati supportati: JPG, PNG, GIF, PDF, TXT (max 5MB per file)
                </small>
            </div>
            
            <button type="submit" class="submit-btn">
                Invia Segnalazione
            </button>
        </form>
    </div>
    
    <script>
        // Rilevamento automatico delle informazioni del dispositivo
        function detectDeviceInfo() {
            const userAgent = navigator.userAgent;
            
            // Tipo dispositivo
            let deviceType = 'PC';
            if (/iPad|Android.*Tablet/i.test(userAgent)) {
                deviceType = 'Tablet';
            } else if (/iPhone|Android.*Mobile|Mobile/i.test(userAgent)) {
                deviceType = 'Smartphone';
            }
            
            // Sistema operativo
            let os = 'Unknown';
            if (/Windows NT 10.0/.test(userAgent)) os = 'Windows 10';
            else if (/Windows NT 6.3/.test(userAgent)) os = 'Windows 8.1';
            else if (/Windows NT 6.2/.test(userAgent)) os = 'Windows 8';
            else if (/Windows NT 6.1/.test(userAgent)) os = 'Windows 7';
            else if (/Mac OS X/.test(userAgent)) os = 'macOS';
            else if (/Android/.test(userAgent)) os = 'Android';
            else if (/iPhone OS/.test(userAgent)) os = 'iOS';
            else if (/Linux/.test(userAgent)) os = 'Linux';
            
            // Browser
            let browser = 'Unknown';
            if (/Chrome\//.test(userAgent)) browser = 'Chrome';
            else if (/Firefox\//.test(userAgent)) browser = 'Firefox';
            else if (/Safari\//.test(userAgent)) browser = 'Safari';
            else if (/Edge\//.test(userAgent)) browser = 'Edge';
            
            // Aggiorna l'interfaccia
            document.getElementById('device-type').textContent = deviceType;
            document.getElementById('operating-system').textContent = os;
            document.getElementById('browser').textContent = browser;
        }
        
        // Gestione drag & drop per i file
        const fileUpload = document.querySelector('.file-upload');
        const fileInput = document.getElementById('attachments');
        const fileLabel = document.querySelector('.file-upload-label');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUpload.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            fileUpload.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            fileUpload.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight(e) {
            fileUpload.classList.add('highlight');
        }
        
        function unhighlight(e) {
            fileUpload.classList.remove('highlight');
        }
        
        fileUpload.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            updateFileLabel();
        }
        
        fileInput.addEventListener('change', updateFileLabel);
        
        function updateFileLabel() {
            const files = fileInput.files;
            if (files.length > 0) {
                const fileNames = Array.from(files).map(f => f.name).join(', ');
                fileLabel.innerHTML = `<svg fill="currentColor" viewBox="0 0 20 20"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span>${files.length} file selezionati</span>`;
            } else {
                fileLabel.innerHTML = `<svg fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg><span>Trascina qui i file o clicca per selezionare</span>`;
            }
        }
        
        // Inizializzazione
        document.addEventListener('DOMContentLoaded', function() {
            detectDeviceInfo();
        });
    </script>
</body>
</html> 