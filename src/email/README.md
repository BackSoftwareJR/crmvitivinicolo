# Sistema Email Centralizzato - Josetta Saffirio CRM

## Panoramica

Il sistema email centralizzato per il CRM Josetta Saffirio è progettato per gestire l'invio di email in modo professionale e affidabile tramite SMTP Hostinger. Il sistema include template personalizzabili, rate limiting, logging, backup e retry automatico.

## Caratteristiche

- ✅ **SMTP Hostinger**: Configurazione completa per server SMTP Hostinger
- ✅ **Template HTML**: Template email professionali e responsive
- ✅ **Rate Limiting**: Protezione contro spam e abuso
- ✅ **Logging Completo**: Tracciamento di tutti gli invii e errori
- ✅ **Retry Automatico**: Tentativi automatici in caso di errore
- ✅ **Backup Email**: Salvataggio automatico delle email inviate
- ✅ **Anti-Spam Headers**: Headers per migliorare la deliverability
- ✅ **Template Personalizzabili**: Sistema di template con variabili
- ✅ **Gestione Errori**: Gestione robusta degli errori
- ✅ **Test Mode**: Modalità test per sviluppo

## Configurazione SMTP Hostinger

Il sistema è configurato per utilizzare i server SMTP di Hostinger:

- **Server SMTP**: `smtp.hostinger.com`
- **Porta**: `465`
- **Crittografia**: `SSL`
- **Username**: `noreply@josettasaffirio.backsoftware.it`
- **Password**: Configurata nel file `config.php`

## Struttura File

```
src/email/
├── config.php              # Configurazione principale
├── EmailManager.php        # Classe principale per l'invio
├── Logger.php              # Sistema di logging
├── TemplateManager.php     # Gestione template
├── RateLimiter.php         # Rate limiting
├── test_email.php          # Script di test
├── integration_example.php # Esempi di integrazione
├── README.md               # Documentazione
├── templates/              # Template email
├── logs/                   # File di log
└── backup/                 # Backup email
```

## Installazione

1. **Verifica Configurazione**: Assicurati che le credenziali SMTP siano corrette in `config.php`
2. **Crea Directory**: Le directory necessarie vengono create automaticamente
3. **Test Iniziale**: Esegui `test_email.php` per verificare il funzionamento
4. **Integrazione**: Usa `integration_example.php` come riferimento per l'integrazione

## Utilizzo Base

### Inizializzazione

```php
require_once 'src/email/EmailManager.php';
$emailManager = new EmailManager();
```

### Invio Email Semplice

```php
$result = $emailManager->send(
    'destinatario@example.com',
    'Oggetto Email',
    'welcome',
    ['user_name' => 'Mario Rossi']
);
```

### Email Predefinite

```php
// Email di benvenuto
$emailManager->sendWelcome('user@example.com', 'Nome Utente');

// Conferma prenotazione
$emailManager->sendBookingConfirmation('user@example.com', $bookingData);

// Reset password
$emailManager->sendPasswordReset('user@example.com', $resetToken);

// Notifica amministratore
$emailManager->sendAdminNotification('admin@example.com', $notificationData);
```

## Template Disponibili

### Template Predefiniti

1. **welcome** - Email di benvenuto per nuovi utenti
2. **booking_confirmation** - Conferma prenotazione
3. **booking_reminder** - Promemoria prenotazione
4. **booking_cancellation** - Cancellazione prenotazione
5. **password_reset** - Reset password
6. **admin_notification** - Notifica amministratore
7. **contact_form** - Form di contatto
8. **newsletter** - Newsletter

### Variabili Template

I template supportano variabili dinamiche:

```html
<h1>Benvenuto {{user_name}}!</h1>
<p>La tua prenotazione per {{event_title}} è confermata.</p>
<p>Data: {{booking_date}}</p>
<p>Ora: {{event_time}}</p>
```

### Variabili Globali

- `{{site_name}}` - Nome del sito
- `{{site_url}}` - URL del sito
- `{{current_date}}` - Data corrente
- `{{current_time}}` - Ora corrente
- `{{year}}` - Anno corrente
- `{{brand_color}}` - Colore brand
- `{{logo_url}}` - URL del logo

## Configurazione

### Configurazione Principale (`config.php`)

```php
// SMTP Hostinger
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_ENCRYPTION', 'ssl');
define('SMTP_USERNAME', 'noreply@josettasaffirio.backsoftware.it');
define('SMTP_PASSWORD', 'your_password');

// Configurazione generale
define('EMAIL_FROM_NAME', 'Josetta Saffirio');
define('EMAIL_FROM_ADDRESS', 'noreply@josettasaffirio.backsoftware.it');
define('EMAIL_DEBUG', false);
define('EMAIL_LOG_ENABLED', true);
```

### Rate Limiting

```php
define('EMAIL_RATE_LIMIT_PER_HOUR', 100);  // Email per ora
define('EMAIL_RATE_LIMIT_PER_DAY', 1000);  // Email per giorno
```

### Modalità Test

```php
define('EMAIL_TEST_MODE', true);
define('EMAIL_TEST_RECIPIENT', 'test@example.com');
```

## Integrazione nelle Pagine Esistenti

### Esempio: Dopo Registrazione Utente

```php
// In registration.php
if ($registrationSuccess) {
    require_once 'src/email/EmailManager.php';
    $emailManager = new EmailManager();
    
    $emailManager->sendWelcome($userEmail, $userName);
}
```

### Esempio: Conferma Prenotazione

```php
// In booking_confirmation.php
if ($bookingCreated) {
    require_once 'src/email/EmailManager.php';
    $emailManager = new EmailManager();
    
    $bookingData = [
        'id' => $bookingId,
        'event_title' => $eventTitle,
        'booking_date' => $bookingDate,
        'guests_count' => $guestsCount,
        'total_amount' => $totalAmount,
        'event_location' => $eventLocation,
        'event_time' => $eventTime,
        'user_name' => $userName
    ];
    
    $emailManager->sendBookingConfirmation($userEmail, $bookingData);
}
```

### Esempio: Form di Contatto

```php
// In contact_form.php
if ($contactFormSubmitted) {
    require_once 'src/email/EmailManager.php';
    $emailManager = new EmailManager();
    
    $contactData = [
        'name' => $_POST['name'],
        'email' => $_POST['email'],
        'subject' => $_POST['subject'],
        'message' => $_POST['message']
    ];
    
    $emailManager->sendContactForm('admin@example.com', $contactData);
}
```

## Test e Debug

### Script di Test

Esegui `test_email.php` per verificare:

1. Configurazione SMTP
2. Connessione al server
3. Template disponibili
4. Rate limiting
5. Sistema di logging
6. Invio email di test

### Modalità Debug

Imposta `EMAIL_DEBUG = true` per abilitare:

- Log dettagliati degli errori
- Validazione configurazione
- Informazioni di debug

### Log

I log vengono salvati in `src/email/logs/`:

- `email_YYYY-MM-DD.log` - Log giornalieri
- `config_YYYY-MM-DD.log` - Log configurazione
- `rate_limit_hourly_YYYY-MM-DD-HH.json` - Rate limiting orario
- `rate_limit_daily_YYYY-MM-DD.json` - Rate limiting giornaliero

## Manutenzione

### Pulizia Automatica

Il sistema include funzioni di pulizia:

```php
$emailManager->cleanupOldBackups();  // Pulisce backup vecchi
$rateLimiter->cleanup();             // Pulisce rate limiting
$logger->cleanupOldLogs();           // Pulisce log vecchi
```

### Backup

Le email vengono automaticamente salvate in `src/email/backup/` se abilitato.

### Monitoraggio

Controlla regolarmente:

- File di log per errori
- Rate limiting per abusi
- Spazio disco per backup
- Deliverability delle email

## Sicurezza

### Rate Limiting

- Limite orario: 100 email per ora
- Limite giornaliero: 1000 email per giorno
- Protezione contro spam e abuso

### Validazione

- Validazione indirizzi email
- Controllo dimensioni allegati
- Verifica tipi file consentiti
- Sanitizzazione input

### Anti-Spam

- Headers anti-spam configurati
- List-Unsubscribe headers
- Precedence headers
- X-Auto-Response-Suppress

## Troubleshooting

### Errori Comuni

1. **Errore SMTP**: Verifica credenziali e configurazione
2. **Rate Limit**: Attendi il reset del limite
3. **Template non trovato**: Verifica esistenza template
4. **Errore logging**: Verifica permessi directory

### Debug

1. Abilita `EMAIL_DEBUG = true`
2. Controlla file di log
3. Esegui script di test
4. Verifica configurazione SMTP

## Supporto

Per problemi o domande:

1. Controlla la documentazione
2. Esegui script di test
3. Verifica file di log
4. Controlla configurazione SMTP

## Changelog

### v1.0.0
- Sistema email centralizzato
- Template HTML professionali
- Rate limiting e logging
- Integrazione SMTP Hostinger
- Sistema di backup
- Anti-spam headers 