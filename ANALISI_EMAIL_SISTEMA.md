# Analisi Completa Sistema Email - Josetta Saffirio CRM

## 📧 Lista Completa Email Presenti nel Sistema

### 1. **EMAIL DI BENVENUTO / ISCRIZIONE**

#### 1.1 Email di Benvenuto Generale
- **Template**: `welcome`
- **Metodo**: `sendWelcome()` / `sendWelcomeEmail()`
- **Quando viene inviata**: 
  - Dopo registrazione nuovo utente
  - Creazione account cantina
- **File template**: 
  - `src/email/templates/welcome.html`
  - `src/email/templates/welcome.txt`
- **Dove viene inviata**:
  - `src/email/send_welcome_email.php`
  - `src/email/send_welcome_web.php`
  - `admin/wine-club-users.php` (per utenti cantina)

#### 1.2 Email di Richiesta Iscrizione Wine Club (NUOVA)
- **Template**: `wine_club_request`
- **Metodo**: `sendWineClubRequestEmail()`
- **Quando viene inviata**: 
  - Subito dopo che un utente richiede l'iscrizione al Wine Club
  - Prima dell'approvazione dell'admin
- **File template**: 
  - `src/email/templates/wine_club_request.html`
  - `src/email/templates/wine_club_request.txt`
- **Dove viene inviata**:
  - `public/wine-club.php` (dopo registrazione/richiesta)
  - `public/api/create-magnum-gift-order.php` (se richiesta wine club)
  - `public/api/create-barolo-docg-gift-order.php` (se richiesta wine club)

#### 1.3 Email di Benvenuto Wine Club
- **Template**: `wine_club_welcome`
- **Metodo**: `send()` con template `wine_club_welcome`
- **Quando viene inviata**: 
  - Dopo approvazione iscrizione Wine Club
- **File template**: 
  - `src/email/templates/wine_club_welcome.html`
  - `src/email/templates/wine_club_welcome.txt`
- **Dove viene inviata**:
  - `admin/wine-club-users.php` (funzione `send_wine_club_welcome_email()`)

---

### 2. **EMAIL PRENOTAZIONI**

#### 2.1 Email di Richiesta Prenotazione (Booking Request)
- **Template**: 
  - `booking_request_classic` (template classico)
  - `booking_request_authentic` (template authentic experience)
- **Metodo**: `sendBookingRequestEmail()`
- **Quando viene inviata**: 
  - Quando una prenotazione richiede approvazione (`requires_approval = true`)
  - Subito dopo la creazione della prenotazione in stato "pending"
- **File template**: 
  - `src/email/templates/booking_request_classic.html`
  - `src/email/templates/booking_request_classic.txt`
  - `src/email/templates/booking_request_authentic.html`
  - `src/email/templates/booking_request_authentic.txt`
- **Dove viene inviata**:
  - `public/send_booking_email.php` (se `requires_approval = true`)
  - `public/conferma-prenotazione.php` (se status = 'pending')

#### 2.2 Email di Conferma Prenotazione
- **Template**: `booking_confirmation`
- **Metodo**: `sendBookingConfirmationEmail()`
- **Quando viene inviata**: 
  - Quando una prenotazione viene confermata (`status = 'confirmed'`)
  - Dopo approvazione di una richiesta di prenotazione
  - Prenotazioni che non richiedono approvazione
- **File template**: 
  - `src/email/templates/booking_confirmation.html`
  - `src/email/templates/booking_confirmation.txt`
- **Dove viene inviata**:
  - `public/conferma-prenotazione.php` (se status = 'confirmed')
  - `public/send_booking_email.php` (se `requires_approval = false`)
  - `admin/api/booking_actions.php` (azione `send_confirmation_email`)
  - `public/api/process-gift-card-booking.php` (prenotazione con gift card)

#### 2.3 Email di Promemoria Prenotazione (Reminder)
- **Template**: 
  - `booking_reminder` (italiano)
  - `booking_reminder_en` (inglese)
- **Metodo**: `sendBookingReminderEmail()`
- **Quando viene inviata**: 
  - 24 ore prima dell'esperienza (configurabile tramite `reminder_hours_before` nell'evento)
  - Solo se l'evento ha `send_reminder_email = 1`
  - Tramite cron job: `src/email/send_reminders.php`
- **File template**: 
  - `src/email/templates/booking_reminder.html`
  - `src/email/templates/booking_reminder.txt`
  - `src/email/templates/booking_reminder_en.html`
  - `src/email/templates/booking_reminder_en.txt`
- **Dove viene inviata**:
  - `src/email/send_reminders.php` (cron job automatico)
  - `admin/api/booking_actions.php` (azione `send_reminder_email` - manuale)

#### 2.4 Email di Follow-Up Post Esperienza
- **Template**: 
  - `booking_followup` (italiano)
  - `booking_followup_en` (inglese)
- **Metodo**: `sendBookingFollowUpEmail()`
- **Quando viene inviata**: 
  - 48 ore dopo l'esperienza (configurabile tramite `followup_hours_after` nell'evento)
  - Solo se l'evento ha `send_followup_email = 1`
  - Tramite cron job: `src/email/send_followups.php`
- **File template**: 
  - `src/email/templates/booking_followup.html`
  - `src/email/templates/booking_followup.txt`
  - `src/email/templates/booking_followup_en.html`
  - `src/email/templates/booking_followup_en.txt`
- **Dove viene inviata**:
  - `src/email/send_followups.php` (cron job automatico)

#### 2.5 Email di Cancellazione Prenotazione
- **Template**: `booking_cancellation`
- **Metodo**: `sendBookingCancellationEmail()`
- **Quando viene inviata**: 
  - Quando una prenotazione viene cancellata
  - Include informazioni su rimborso (se applicabile)
- **File template**: 
  - `src/email/templates/booking_cancellation.html`
  - `src/email/templates/booking_cancellation.txt`
- **Traduzioni i18n**: 
  - `src/email/i18n/booking_cancelled_it.php`
  - `src/email/i18n/booking_cancelled_en.php`
- **Dove viene inviata**:
  - `admin/api/booking_actions.php` (azione `cancel_booking`)

#### 2.6 Email di Prenotazione Spostata (Moved)
- **Template**: `booking_moved`
- **Metodo**: `sendBookingMoved()`
- **Quando viene inviata**: 
  - Quando la cantina sposta una prenotazione a una nuova data/orario
- **File template**: 
  - `src/email/templates/booking_moved.html`
  - `src/email/templates/booking_moved.txt`
- **Traduzioni i18n**: 
  - `src/email/i18n/booking_moved_it.php`
  - `src/email/i18n/booking_moved_en.php`
- **Dove viene inviata**:
  - `admin/calendar.php` (quando si sposta una prenotazione)

---

### 3. **EMAIL MODIFICHE PRENOTAZIONI**

#### 3.1 Email di Conferma Richiesta Modifica
- **Template**: Email personalizzata (non usa template standard)
- **Metodo**: `sendCustomEmail()` tramite `sendRequestConfirmationEmail()`
- **Quando viene inviata**: 
  - Quando un cliente invia una richiesta di modifica prenotazione
  - Conferma ricezione della richiesta
- **Dove viene inviata**:
  - `public/modify-booking.php` (funzione `sendRequestConfirmationEmail()`)

#### 3.2 Email di Approvazione Modifica Prenotazione
- **Template**: `booking_modification_approved`
- **Metodo**: `sendBookingModificationApproved()`
- **Quando viene inviata**: 
  - Quando una richiesta di modifica viene approvata dall'admin
- **File template**: 
  - `src/email/templates/booking_modification_approved.html`
  - `src/email/templates/booking_modification_approved.txt`
  - `src/email/templates/modification_approved.html` (alternativo)
  - `src/email/templates/modification_approved.txt` (alternativo)
- **Dove viene inviata**:
  - `admin/api/request_actions.php` (funzione `sendApprovalEmailNew()`)

#### 3.3 Email di Rifiuto Modifica Prenotazione
- **Template**: `booking_modification_rejected`
- **Metodo**: `sendBookingModificationRejected()`
- **Quando viene inviata**: 
  - Quando una richiesta di modifica viene rifiutata dall'admin
- **File template**: 
  - `src/email/templates/booking_modification_rejected.html`
  - `src/email/templates/booking_modification_rejected.txt`
- **Dove viene inviata**:
  - `admin/api/request_actions.php` (quando si rifiuta una richiesta)

---

### 4. **EMAIL GIFT CARD**

#### 4.1 Email di Conferma Gift Card
- **Template**: `gift_card_confirmation`
- **Metodo**: `send()` con template `gift_card_confirmation`
- **Quando viene inviata**: 
  - Dopo creazione di una nuova gift card
  - Include allegato PDF/HTML della gift card
- **File template**: 
  - `src/email/templates/gift_card_confirmation.html`
  - `src/email/templates/gift_card_confirmation.txt`
- **Dove viene inviata**:
  - `admin/api/create-gift-card.php` (quando viene creata una gift card con email)
  - `public/gift-card-success.php` (funzione `generateAndSendGiftCard()`)

#### 4.2 Email di Credito Rimanente Gift Card
- **Template**: `gift_card_remaining_balance`
- **Metodo**: `send()` con template `gift_card_remaining_balance`
- **Quando viene inviata**: 
  - Quando una gift card viene utilizzata parzialmente
  - Quando viene generata una nuova gift card con il credito residuo
- **File template**: 
  - `src/email/templates/gift_card_remaining_balance.html`
  - `src/email/templates/gift_card_remaining_balance.txt`
- **Dove viene inviata**:
  - `public/api/process-gift-card-booking.php` (quando rimane credito residuo)

---

### 5. **EMAIL AUTENTICAZIONE**

#### 5.1 Email di Login Code (OTP)
- **Template**: `login_code`
- **Metodo**: `send()` con template `login_code`
- **Quando viene inviata**: 
  - Quando un utente richiede il codice di accesso OTP
  - Sistema di autenticazione senza password
- **File template**: 
  - `src/email/templates/login_code.html`
  - `src/email/templates/login_code.txt`
- **Dove viene inviata**:
  - `public/api/request-login-code.php` (quando si richiede il codice OTP)

#### 5.2 Email di Reset Password
- **Template**: `password_reset` (definito in `EMAIL_TYPES` ma template non trovato)
- **Metodo**: `sendPasswordReset()`
- **Quando viene inviata**: 
  - Quando un utente richiede il reset della password
- **Dove viene inviata**:
  - Sistema di reset password (da verificare implementazione)

---

### 6. **EMAIL ABBONAMENTI / PAGAMENTI**

#### 6.1 Email di Conferma Ricezione Richiesta Abbonamento (NUOVA)
- **Template**: `subscription_request`
- **Metodo**: `sendSubscriptionRequestEmail()`
- **Quando viene inviata**: 
  - Subito dopo che un utente crea un nuovo abbonamento
  - Prima del pagamento
- **File template**: 
  - `src/email/templates/subscription_request.html`
  - `src/email/templates/subscription_request.txt`
- **Dove viene inviata**:
  - `public/api/create-subscription.php` (dopo creazione abbonamento)

#### 6.2 Email di Link Pagamento Abbonamento (AGGIORNATA)
- **Template**: `subscription_payment`
- **Metodo**: `sendSubscriptionPaymentEmail()`
- **Quando viene inviata**: 
  - Quando viene creato/aggiornato un link di pagamento per abbonamento
  - Include link di pagamento e dettagli abbonamento
- **File template**: 
  - `src/email/templates/subscription_payment.html`
  - `src/email/templates/subscription_payment.txt`
- **Dove viene inviata**:
  - `admin/api/save_payment_link.php` (funzione `send_payment_link_email()`)
  - `admin/api/send-subscription-box.php` (creazione box rinnovo)
  - `admin/api/send-subscription-reminder.php` (reminder box)
  - Fallback: `send_simple_payment_email()` (email testuale semplice)

#### 6.3 Email di Conferma Ordine Wine Club Shop (AGGIORNATA)
- **Template**: `wine_club_order_confirmation`
- **Metodo**: `sendWineClubOrderConfirmationEmail()`
- **Quando viene inviata**: 
  - Dopo che un utente completa un acquisto nel Wine Club Shop
  - Include riepilogo completo dell'ordine e prodotti
- **File template**: 
  - `src/email/templates/wine_club_order_confirmation.html`
  - `src/email/templates/wine_club_order_confirmation.txt`
- **Dove viene inviata**:
  - `public/wine-club-payment-success.php` (dopo pagamento confermato)

---

### 7. **EMAIL AMMINISTRATIVE**

#### 7.1 Email di Notifica Amministratore
- **Template**: `admin_notification` (definito in `EMAIL_TYPES` ma template non trovato)
- **Metodo**: `sendAdminNotification()`
- **Quando viene inviata**: 
  - Notifiche di sistema per amministratori
  - Alert e avvisi importanti
- **Dove viene inviata**:
  - Sistema di notifiche admin (da verificare implementazione)

#### 7.2 Email di Form Contatto
- **Template**: `contact_form` (definito in `EMAIL_TYPES` ma template non trovato)
- **Metodo**: `sendContactForm()`
- **Quando viene inviata**: 
  - Quando viene inviato un form di contatto
  - Inviata all'amministratore
- **Dove viene inviata**:
  - Sistema form contatto (da verificare implementazione)

---

## 🔄 Flussi Email Principali

### Flusso Prenotazione Standard (Senza Approvazione)
1. Cliente crea prenotazione → **Email Conferma** (`booking_confirmation`)
2. 24h prima → **Email Promemoria** (`booking_reminder`) [se abilitato]
3. Dopo esperienza → **Email Follow-Up** (`booking_followup`) [se abilitato]

### Flusso Prenotazione con Approvazione
1. Cliente crea prenotazione → **Email Richiesta** (`booking_request_classic` o `booking_request_authentic`)
2. Admin approva → **Email Conferma** (`booking_confirmation`)
3. 24h prima → **Email Promemoria** (`booking_reminder`) [se abilitato]
4. Dopo esperienza → **Email Follow-Up** (`booking_followup`) [se abilitato]

### Flusso Modifica Prenotazione
1. Cliente richiede modifica → **Email Conferma Richiesta** (email personalizzata)
2. Admin approva → **Email Approvazione Modifica** (`booking_modification_approved`)
3. Admin rifiuta → **Email Rifiuto Modifica** (`booking_modification_rejected`)

### Flusso Cancellazione Prenotazione
1. Prenotazione cancellata → **Email Cancellazione** (`booking_cancellation`)
   - Include informazioni su rimborso (se applicabile)

### Flusso Gift Card
1. Gift Card creata → **Email Conferma Gift Card** (`gift_card_confirmation`) + PDF allegato
2. Gift Card utilizzata parzialmente → **Email Credito Rimanente** (`gift_card_remaining_balance`)

### Flusso Iscrizione Wine Club
1. Utente richiede iscrizione → **Email Conferma Ricezione Richiesta** (`wine_club_request`)
2. Admin approva → **Email Benvenuto Wine Club** (`wine_club_welcome`)

### Flusso Abbonamenti
1. Utente crea abbonamento → **Email Conferma Ricezione Richiesta Abbonamento** (`subscription_request`)
2. Admin/Sistema crea link pagamento → **Email Link Pagamento Abbonamento** (`subscription_payment`)
3. Utente paga → Email conferma pagamento (gestita da Stripe)

### Flusso Wine Club Shop
1. Utente completa ordine → **Email Conferma Ordine Wine Club Shop** (`wine_club_order_confirmation`)
2. Ordine spedito → Email tracking spedizione (da implementare)

### Flusso Autenticazione
1. Utente richiede login → **Email Login Code** (`login_code`) con codice OTP

---

## 📁 Struttura File Email

```
src/email/
├── EmailManager.php              # Manager principale email
├── PHPMailerManager.php           # Manager PHPMailer (fallback)
├── TemplateManager.php           # Gestione template
├── Logger.php                     # Sistema di logging
├── RateLimiter.php               # Rate limiting
├── config.php                    # Configurazione SMTP
├── templates/                    # Template email
│   ├── welcome.html/txt
│   ├── booking_confirmation.html/txt
│   ├── booking_request_classic.html/txt
│   ├── booking_request_authentic.html/txt
│   ├── booking_reminder.html/txt
│   ├── booking_reminder_en.html/txt
│   ├── booking_followup.html/txt
│   ├── booking_followup_en.html/txt
│   ├── booking_cancellation.html/txt
│   ├── booking_modification_approved.html/txt
│   ├── booking_modification_rejected.html/txt
│   ├── booking_moved.html/txt
│   ├── wine_club_request.html/txt        # NUOVA
│   ├── wine_club_welcome.html/txt
│   ├── subscription_request.html/txt     # NUOVA
│   ├── subscription_payment.html/txt     # AGGIORNATA
│   ├── wine_club_order_confirmation.html/txt  # AGGIORNATA
│   ├── gift_card_confirmation.html/txt
│   ├── gift_card_remaining_balance.html/txt
│   ├── login_code.html/txt
│   ├── generic.html/txt
│   └── layout.html               # Layout base
├── i18n/                         # Traduzioni
│   ├── booking_cancelled_it.php
│   ├── booking_cancelled_en.php
│   ├── booking_moved_it.php
│   └── booking_moved_en.php
├── send_reminders.php            # Cron job reminder
├── send_followups.php            # Cron job follow-up
└── logs/                         # Log email

```

---

## ⚙️ Configurazione Email

### SMTP Settings (`src/email/config.php`)
- **Host**: `smtp.hostinger.com`
- **Port**: `465`
- **Encryption**: `SSL`
- **From**: `noreply@josettasaffirio.backsoftware.it`
- **Reply-To**: `info@josettasaffirio.com`

### Tipi Email Supportati (definiti in `config.php`)
- `welcome` - Email di benvenuto
- `booking_confirmation` - Conferma prenotazione
- `booking_reminder` - Promemoria prenotazione
- `booking_followup` - Follow-up post esperienza
- `booking_cancellation` - Cancellazione prenotazione
- `password_reset` - Reset password
- `admin_notification` - Notifica amministratore
- `experience_update` - Aggiornamento esperienza
- `newsletter` - Newsletter
- `contact_form` - Form di contatto
- `system_alert` - Allerta sistema
- `gift_card_confirmation` - Conferma Gift Card
- `gift_card_remaining_balance` - Credito rimanente Gift Card

---

## 📊 Statistiche Email

### Email Automatiche (Cron Jobs)
- ✅ **Reminder**: `send_reminders.php` - Eseguito periodicamente
- ✅ **Follow-Up**: `send_followups.php` - Eseguito periodicamente

### Email Manuali (Triggered)
- ✅ Conferma prenotazione
- ✅ Richiesta prenotazione
- ✅ Modifica prenotazione
- ✅ Cancellazione prenotazione
- ✅ Gift Card
- ✅ Wine Club welcome
- ✅ Login code

---

## 🔍 Note Importanti

1. **Multilingua**: Le email supportano IT/EN (alcune anche DE/FR)
2. **Template Personalizzabili**: Ogni email ha template HTML e TXT
3. **Rate Limiting**: Sistema di limitazione invio email
4. **Logging**: Tutte le email vengono loggate
5. **Backup**: Sistema di backup email (se abilitato)
6. **Fallback**: Sistema PHPMailer come fallback se `mail()` fallisce

---

## 🔔 SISTEMA NOTIFICHE AMMINISTRATORE

### Configurazione Centralizzata
- **Email Admin**: `gestionalejs@gmail.com` (configurabile in `src/email/config.php`)
- **Costanti**: `ADMIN_NOTIFICATION_EMAIL`, `ADMIN_NOTIFICATION_NAME`
- **Template**: `admin_notification.html` / `admin_notification.txt`
- **Metodo**: `EmailManager::sendAdminNotificationEmail($title, $contentHtml, $contentText)`

### Caratteristiche Template Admin
- Design semplificato senza header elaborato
- Footer alleggerito con indicazione "Email di sistema"
- Badge "🔔 Notifica Sistema" per identificazione immediata
- Contenuto personalizzato per ogni tipo di notifica

### Notifiche Implementate
1. **Prenotazione Esperienza** → `public/payment-success.php` + `public/conferma-prenotazione.php`
   - Con pagamento Stripe → notifica da `payment-success.php`
   - Senza Stripe/gift card copre tutto → notifica da `conferma-prenotazione.php`
   - Sistema anti-duplicazione integrato
2. **Acquisto Gift Card** → `public/gift-card-success.php`
3. **Richiesta Iscrizione Wine Club** → `public/wine-club.php`
4. **Ordine Wine Club Shop** → `public/wine-club-payment-success.php`
5. **Ordine Collezione** → `public/success-collection-preauth.php`
6. **Ordine Idea Regalo** → `public/magnum-payment-success.php`
7. **Richiesta Personal Sommelier** → `public/personal-sommelier.php`
8. **Nuovo Abbonamento** → `public/api/create-subscription.php`

---

## ✅ Checklist Email Presenti

### Email Utenti
- [x] Email di benvenuto
- [x] Email di richiesta iscrizione Wine Club **[NUOVA]**
- [x] Email di benvenuto Wine Club **[AGGIORNATA]**
- [x] Email di richiesta abbonamento **[NUOVA]**
- [x] Email di link pagamento abbonamento **[AGGIORNATA]**
- [x] Email di conferma ordine Wine Club Shop **[AGGIORNATA]**
- [x] Email di richiesta prenotazione (2 template)
- [x] Email di conferma prenotazione
- [x] Email di promemoria prenotazione (IT/EN)
- [x] Email di follow-up post esperienza (IT/EN)
- [x] Email di cancellazione prenotazione
- [x] Email di prenotazione spostata
- [x] Email di conferma richiesta modifica
- [x] Email di approvazione modifica
- [x] Email di rifiuto modifica
- [x] Email di conferma Gift Card
- [x] Email di credito rimanente Gift Card
- [x] Email di login code (OTP)

### Email Amministratore **[NUOVO SISTEMA]**
- [x] Notifica prenotazione esperienza **[NUOVA]**
- [x] Notifica acquisto gift card **[NUOVA]**
- [x] Notifica richiesta iscrizione Wine Club **[NUOVA]**
- [x] Notifica ordine Wine Club Shop **[NUOVA]**
- [x] Notifica ordine collezione **[NUOVA]**
- [x] Notifica ordine idea regalo **[NUOVA]**
- [x] Notifica richiesta personal sommelier **[NUOVA]**
- [x] Notifica nuovo abbonamento **[NUOVA]**

### Da Implementare
- [ ] Email di reset password (definita ma template mancante)
- [ ] Email di form contatto (definita ma template mancante)

---

**Data Analisi**: Gennaio 2025  
**Versione Sistema**: Josetta Saffirio CRM  
**Ultimo Aggiornamento**: Novembre 2025 (Sistema notifiche admin integrato)

