# 🚀 Guida Integrazione Sistema Email - Josetta Saffirio CRM

## 📋 Panoramica

Il sistema email è ora **completamente funzionante** e pronto per l'integrazione nel CRM. Ecco come utilizzarlo nelle diverse sezioni dell'applicazione.

## 🔧 Come Integrare

### 1. **Includi il Sistema Email**

```php
// Includi il sistema email nel tuo file PHP
require_once __DIR__ . '/src/email/config.php';
require_once __DIR__ . '/src/email/EmailManager.php';
```

### 2. **Inizializza EmailManager**

```php
// Crea un'istanza del gestore email
$emailManager = new EmailManager();
```

## 📧 Tipi di Email Disponibili

### **Email di Benvenuto**
```php
$result = $emailManager->sendWelcomeEmail(
    'utente@email.com',
    'Nome Utente',
    ['data_aggiuntiva' => 'valore']
);

if ($result['success']) {
    echo "Email inviata con successo!";
} else {
    echo "Errore: " . $result['error'];
}
```

### **Conferma Prenotazione**
```php
$bookingData = [
    'id' => 'BOOK-001',
    'event_title' => 'Degustazione Vini',
    'booking_date' => '2024-01-15',
    'guests_count' => 2,
    'total_amount' => '120.00',
    'event_location' => 'Cantina Josetta Saffirio',
    'event_time' => '18:00',
    'user_name' => 'Nome Utente'
];

$result = $emailManager->sendBookingConfirmationEmail(
    'utente@email.com',
    $bookingData
);
```

### **Reset Password**
```php
$result = $emailManager->sendPasswordReset(
    'utente@email.com',
    'token_reset_123',
    'Nome Utente'
);
```

### **Notifica Amministratore**
```php
$notificationData = [
    'type' => 'Nuova Prenotazione',
    'message' => 'È stata effettuata una nuova prenotazione',
    'details' => ['booking_id' => 'BOOK-001']
];

$result = $emailManager->sendAdminNotification(
    'admin@josettasaffirio.com',
    $notificationData
);
```

## 🎯 Punti di Integrazione Suggeriti

### **1. Registrazione Utente**
- **File**: `admin/cantina_register.php`
- **Azione**: Invia email di benvenuto dopo registrazione

### **2. Login Utente**
- **File**: `admin/cantina_login.php`
- **Azione**: Invia email di benvenuto al primo accesso

### **3. Creazione Prenotazione**
- **File**: `admin/calendar.php` (quando si programma un evento)
- **Azione**: Invia conferma prenotazione

### **4. Reset Password**
- **File**: `admin/forgot_password.php`
- **Azione**: Invia email con link reset

### **5. Notifiche Sistema**
- **File**: Vari controller
- **Azione**: Notifiche amministrative

## 🔒 Sicurezza

✅ **Modalità test disabilitata**  
✅ **Rate limiting attivo**  
✅ **Logging completo**  
✅ **Backup automatico**  
✅ **Protezione file sensibili**  

## 📊 Monitoraggio

### **Log Email**
- **Percorso**: `src/email/logs/email_YYYY-MM-DD.log`
- **Contiene**: Tutti gli invii, errori, statistiche

### **Backup Email**
- **Percorso**: `src/email/backup/`
- **Contiene**: Copie di tutte le email inviate

### **Rate Limiting**
- **Limite orario**: 100 email/ora
- **Limite giornaliero**: 1000 email/giorno

## 🛠️ Manutenzione

### **Pulizia Automatica**
```bash
# Esegui pulizia (cron job consigliato)
php src/email/cleanup.php
```

### **Test Sistema**
```bash
# Test completo
https://josettasaffirio.backsoftware.it/src/email/test_simple.php

# Test invio diretto
https://josettasaffirio.backsoftware.it/src/email/test_direct_email.php
```

## 📞 Supporto

Per problemi o modifiche:
1. Controlla i log in `src/email/logs/`
2. Verifica la configurazione in `src/email/config.php`
3. Testa con gli script di debug

---

**Sistema Email Josetta Saffirio CRM**  
✅ **Pronto per la produzione**  
✅ **Sicuro e monitorato**  
✅ **Facilmente integrabile** 