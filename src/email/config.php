<?php
/**
 * Configurazione Sistema Email - Josetta Saffirio CRM
 * SMTP Hostinger Configuration
 */

// Configurazione SMTP Hostinger
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_ENCRYPTION', 'ssl');
define('SMTP_USERNAME', 'noreply@josettasaffirio.backsoftware.it');
define('SMTP_PASSWORD', '8tChhWSQW2B~');

// Configurazione email generale
define('EMAIL_FROM_NAME', 'Josetta Saffirio');
define('EMAIL_FROM_ADDRESS', 'noreply@josettasaffirio.backsoftware.it');
define('EMAIL_REPLY_TO', 'noreply@josettasaffirio.backsoftware.it');

// Email amministratore per notifiche di sistema
define('ADMIN_NOTIFICATION_EMAIL', 'gestionalejs@gmail.com');
define('ADMIN_NOTIFICATION_NAME', 'Admin Josetta Saffirio');

// Evita re-definizione se BASE_URL è già definita a livello applicativo
if (!defined('BASE_URL')) {
    define('BASE_URL', 'https://josettasaffirio.backsoftware.it');
}

// Configurazione debug
define('EMAIL_DEBUG', false); // Impostare a true per debug
define('EMAIL_LOG_ENABLED', true);

// Template email paths
define('EMAIL_TEMPLATES_PATH', __DIR__ . '/templates/');

// Configurazione timeout
define('SMTP_TIMEOUT', 30);
define('SMTP_AUTH_MODE', 'login');

// Configurazione charset
define('EMAIL_CHARSET', 'UTF-8');

// Configurazione priorità email
define('EMAIL_PRIORITY_HIGH', 1);
define('EMAIL_PRIORITY_NORMAL', 3);
define('EMAIL_PRIORITY_LOW', 5);

// Tipi di email supportati
define('EMAIL_TYPES', [
    'welcome' => 'Email di benvenuto',
    'booking_confirmation' => 'Conferma prenotazione',
    'booking_reminder' => 'Promemoria prenotazione',
    'booking_followup' => 'Follow-up post esperienza',
    'booking_cancellation' => 'Cancellazione prenotazione',
    'password_reset' => 'Reset password',
    'admin_notification' => 'Notifica amministratore',
    'experience_update' => 'Aggiornamento esperienza',
    'newsletter' => 'Newsletter',
    'contact_form' => 'Form di contatto',
    'system_alert' => 'Allerta sistema',
    'gift_card_confirmation' => 'Conferma Gift Card',
    'gift_card_remaining_balance' => 'Credito rimanente Gift Card'
]);

// Configurazione rate limiting
define('EMAIL_RATE_LIMIT_PER_HOUR', 100);
define('EMAIL_RATE_LIMIT_PER_DAY', 1000);

// Configurazione retry
define('EMAIL_MAX_RETRIES', 3);
define('EMAIL_RETRY_DELAY', 5); // secondi

// Configurazione logging
define('EMAIL_LOG_PATH', __DIR__ . '/logs/');
define('EMAIL_LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR

// Configurazione template default
define('EMAIL_TEMPLATE_DEFAULT', 'default');
define('EMAIL_TEMPLATE_LAYOUT', 'layout');

// Configurazione footer
define('EMAIL_FOOTER_TEXT', '© ' . date('Y') . ' Josetta Saffirio. Tutti i diritti riservati.');
define('EMAIL_FOOTER_LINKS', [
    'Privacy Policy' => 'https://www.iubenda.com/privacy-policy/7990344',
    'Termini e Condizioni' => 'https://josettasaffirio.com/terms',
    'Contattaci' => 'https://josettasaffirio.com/contact'
]);

// Configurazione social media
define('EMAIL_SOCIAL_LINKS', [
    'facebook' => 'https://facebook.com/josettasaffirio',
    'instagram' => 'https://instagram.com/josettasaffirio',
    'twitter' => 'https://twitter.com/josettasaffirio'
]);

// Configurazione branding
define('EMAIL_BRAND_COLOR', '#C9A961');
define('EMAIL_BRAND_COLOR_SECONDARY', '#4A3A5A');
// Assicurati che l'URL punti a un file realmente esistente nella root pubblica
define('EMAIL_LOGO_URL', 'https://josettasaffirio.backsoftware.it/public/images/JS_logo.png');
define('EMAIL_LOGO_WIDTH', 200);

// Configurazione localizzazione
define('EMAIL_DEFAULT_LANGUAGE', 'it');
define('EMAIL_SUPPORTED_LANGUAGES', ['it', 'en', 'de', 'fr']);

// Configurazione sicurezza
define('EMAIL_ALLOWED_ATTACHMENTS', ['pdf', 'jpg', 'jpeg', 'png', 'gif']);
define('EMAIL_MAX_ATTACHMENT_SIZE', 5 * 1024 * 1024); // 5MB
define('EMAIL_ANTI_SPAM_HEADERS', true);

// Configurazione tracking (opzionale)
define('EMAIL_TRACKING_ENABLED', false);
define('EMAIL_TRACKING_PIXEL', false);
define('EMAIL_LINK_TRACKING', false);

// Configurazione backup
define('EMAIL_BACKUP_ENABLED', true);
define('EMAIL_BACKUP_PATH', __DIR__ . '/backup/');
define('EMAIL_BACKUP_RETENTION_DAYS', 30);

// Configurazione test
define('EMAIL_TEST_MODE', false);
define('EMAIL_TEST_RECIPIENT', 'test@josettasaffirio.backsoftware.it');

// Funzione per verificare la configurazione
function validateEmailConfig() {
    $errors = [];
    
    if (!filter_var(SMTP_USERNAME, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'SMTP_USERNAME non è un indirizzo email valido';
    }
    
    if (empty(SMTP_PASSWORD)) {
        $errors[] = 'SMTP_PASSWORD non può essere vuoto';
    }
    
    if (!is_numeric(SMTP_PORT) || SMTP_PORT <= 0) {
        $errors[] = 'SMTP_PORT deve essere un numero positivo';
    }
    
    if (!in_array(SMTP_ENCRYPTION, ['ssl', 'tls'])) {
        $errors[] = 'SMTP_ENCRYPTION deve essere ssl o tls';
    }
    
    if (!is_dir(EMAIL_TEMPLATES_PATH)) {
        $errors[] = 'EMAIL_TEMPLATES_PATH non esiste';
    }
    
    return $errors;
}

// Funzione per log della configurazione
function logEmailConfig() {
    if (EMAIL_LOG_ENABLED) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'smtp_host' => SMTP_HOST,
            'smtp_port' => SMTP_PORT,
            'smtp_encryption' => SMTP_ENCRYPTION,
            'smtp_username' => SMTP_USERNAME,
            'from_name' => EMAIL_FROM_NAME,
            'from_address' => EMAIL_FROM_ADDRESS,
            'debug_mode' => EMAIL_DEBUG
        ];
        
        $logFile = EMAIL_LOG_PATH . 'config_' . date('Y-m-d') . '.log';
        $logEntry = json_encode($logData) . PHP_EOL;
        
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Inizializzazione
if (EMAIL_LOG_ENABLED) {
    logEmailConfig();
}

// Validazione configurazione in modalità debug
if (EMAIL_DEBUG) {
    $configErrors = validateEmailConfig();
    if (!empty($configErrors)) {
        error_log('Email Config Errors: ' . implode(', ', $configErrors));
    }
}
?> 