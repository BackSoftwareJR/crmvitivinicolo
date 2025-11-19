<?php
/**
 * Config Module - Hostinger Production
 * 
 * Configurazione per il server di produzione Hostinger
 * 
 * @version 1.0
 */

// Impedisce l'accesso diretto al file
if (!defined('BASEPATH')) {
    exit('Accesso diretto al file non consentito');
}

// Configurazione di base
define('APP_NAME', 'CRM Viti');
define('APP_VERSION', '1.0.0');
define('DEBUG_MODE', true); // PRODUZIONE
define('ENVIRONMENT', 'Production');

// Configurazione del database Hostinger
define('DB_HOST', 'localhost');
define('DB_NAME', 'u589701076_js');
define('DB_USER', 'u589701076_saffirio');
define('DB_PASS', 'cukP-NJ*2amw*HJ');
define('DB_CHARSET', 'utf8mb4');

// Configurazione URL (DA AGGIORNARE CON IL TUO DOMINIO)
define('BASE_URL', 'https://josettasaffirio.backsoftware.it');
define('ASSETS_URL', BASE_URL . '/assets');

// Configurazione email (da configurare successivamente)
define('MAIL_FROM', 'noreply@josettasaffirio.it');
define('MAIL_FROM_NAME', 'CRM Josetta Saffirio');
define('MAIL_HOST', 'smtp.hostinger.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', ''); // DA CONFIGURARE
define('MAIL_PASSWORD', ''); // DA CONFIGURARE
define('MAIL_ENCRYPTION', 'tls');

// Configurazione sessione
define('SESSION_LIFETIME', 7200); // 2 ore in secondi
define('SESSION_NAME', 'crm_viti_session');

// Configurazione sicurezza
define('HASH_COST', 12);

// Configurazione pagine per modulo
define('ITEMS_PER_PAGE', 10);

// Impostazioni del sito
define('COMPANY_NAME', 'Azienda Vitivinicola');
define('COMPANY_ADDRESS', 'Via dei Vigneti, 1');
define('COMPANY_CITY', 'Alba');
define('COMPANY_ZIP', '12051');
define('COMPANY_PROVINCE', 'CN');
define('COMPANY_COUNTRY', 'Italia');
define('COMPANY_VAT', 'IT12345678901');
define('COMPANY_EMAIL', 'info@tuodominio.it');
define('COMPANY_PHONE', '+39 0123 456789');

// Configurazione dei percorsi
define('UPLOADS_DIR', BASEPATH . '/public/uploads');
define('LOGS_DIR', BASEPATH . '/logs');

// Configurazione timezone
date_default_timezone_set('Europe/Rome');

// Configurazione errori per debug temporaneo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', LOGS_DIR . '/php_errors.log');
error_reporting(E_ALL);

// Configurazione delle variabili globali per il template
$config = [
    'site_title' => APP_NAME,
    'site_description' => 'Sistema di gestione per aziende vitivinicole',
    'site_keywords' => 'vino, gestione, crm, azienda vitivinicola',
    'footer_text' => '&copy; ' . date('Y') . ' ' . COMPANY_NAME . '. Tutti i diritti riservati.',
    'theme_color' => '#000000',
    'accent_color' => '#D4AF37',
    'background_color' => '#FFFFFF',
];

// Sicurezza aggiuntiva per produzione
if (!DEBUG_MODE) {
    // Disabilita output degli errori
    ini_set('display_errors', 0);
    
    // Headers di sicurezza
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
}
?> 