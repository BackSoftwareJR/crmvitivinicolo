# Logica Checkbox Newsletter - Pagina Esperienza

## 📋 Panoramica

È stata implementata una logica intelligente per il checkbox "Acconsento a ricevere comunicazioni su degustazioni e sul Saffirio Wine Club" nella pagina `esperienza.php`.

## ✨ Funzionalità

### 1. **Utente Loggato e Già Iscritto**
- Se l'utente è loggato e risulta già iscritto alla newsletter (`newsletter_consent = 1` nel database)
- Il checkbox **NON viene mostrato** (nascosto lato server con PHP)
- L'utente non vede nessuna opzione di iscrizione newsletter

### 2. **Utente Loggato ma NON Iscritto**
- Se l'utente è loggato ma NON iscritto alla newsletter
- Il checkbox viene mostrato
- Se l'utente modifica l'email nel form, viene attivato il controllo real-time (vedi punto 3)

### 3. **Utente NON Loggato**
- Quando l'utente inserisce un'email nel campo email del form
- Viene attivato un controllo **silenzioso in background** (senza feedback visivo)
- Dopo 500ms dall'ultima digitazione, viene fatta una chiamata AJAX all'endpoint API
- Se l'email è già iscritta alla newsletter → il checkbox viene **nascosto**
- Se l'email NON è iscritta → il checkbox viene **mostrato**
- Il controllo viene eseguito anche quando l'utente esce dal campo email (blur event)

## 🔧 Implementazione Tecnica

### File Modificati/Creati

#### 1. `/public/api/check-newsletter-status.php` (NUOVO)
Endpoint API che:
- Riceve un'email via POST (JSON)
- Controlla nel database se l'email esiste e se è iscritta alla newsletter
- Restituisce `{ success: true, is_subscribed: true/false }`

#### 2. `/public/esperienza.php`
**Modifiche PHP (linee ~2794-2805):**
```php
<div class="form-group" id="newsletter-consent-group" <?php 
    // Nascondi il checkbox se l'utente è loggato e già iscritto alla newsletter
    if ($is_logged_in && $current_user && isset($current_user['newsletter_consent']) && (int)$current_user['newsletter_consent'] === 1) {
        echo 'style="display: none;"';
    }
?>>
```

**Modifiche JavaScript (linee ~4787-4886):**
- Event listener su campo email con debounce (500ms)
- Validazione formato email con regex
- Chiamata AJAX silenziosa a `api/check-newsletter-status.php`
- Gestione visibilità checkbox basata sulla risposta
- Event listener anche su blur per controllo immediato all'uscita dal campo

## 🎯 Comportamento UX

### Scenario 1: Utente Già Registrato e Iscritto
1. Utente fa login
2. Apre pagina esperienza
3. Compila il form → **checkbox newsletter NON compare**
4. Completa la prenotazione senza vedere l'opzione newsletter

### Scenario 2: Utente Nuovo
1. Utente apre pagina esperienza (NON loggato)
2. Compila nome, cognome
3. Inizia a digitare email: `mario.rossi@example.com`
4. Dopo 500ms dall'ultima digitazione:
   - Se `mario.rossi@example.com` è già iscritto → checkbox scompare
   - Se NON è iscritto → checkbox rimane visibile
5. **Nessun feedback visivo** all'utente (controllo silenzioso)

### Scenario 3: Utente Registrato ma NON Iscritto
1. Utente loggato con email `test@example.com` (NON iscritto a newsletter)
2. Apre pagina esperienza
3. Checkbox è **visibile** (può iscriversi)
4. Se modifica l'email nel form, parte il controllo real-time come Scenario 2

## 🔍 Dettagli Tecnici

### Database
Campo utilizzato nella tabella `users`:
- `newsletter_consent` (INT/TINYINT): 1 = iscritto, 0 = non iscritto

### Validazione Email
Regex utilizzata: `/^[^\s@]+@[^\s@]+\.[^\s@]+$/`
- Formato basilare ma efficace
- Evita chiamate API con email invalide

### Performance
- **Debounce**: 500ms per evitare chiamate eccessive durante la digitazione
- **Controllo blur**: Controllo immediato quando l'utente esce dal campo
- **Caching**: Non necessario (controllo rapido su singola query DB)

### Error Handling
In caso di errore nella chiamata API:
- Viene loggato errore nella console browser
- Il checkbox viene **mostrato** (fail-safe, meglio chiedere che perdere iscrizioni)

## 🧪 Test

### Come Testare

1. **Test Utente Loggato Iscritto:**
   - Fare login con utente che ha `newsletter_consent = 1`
   - Aprire pagina esperienza
   - Verificare che checkbox newsletter NON sia presente

2. **Test Utente NON Loggato - Email Già Iscritta:**
   - Aprire pagina esperienza (no login)
   - Inserire email di utente con `newsletter_consent = 1`
   - Attendere 500ms o uscire dal campo
   - Verificare che checkbox scompare

3. **Test Utente NON Loggato - Email Nuova:**
   - Aprire pagina esperienza (no login)
   - Inserire email mai vista nel database
   - Verificare che checkbox rimane visibile

4. **Test Real-time:**
   - Aprire console browser (F12)
   - Inserire email e osservare log:
     - "📧 Utente già iscritto alla newsletter" → checkbox nascosto
     - "📧 Utente non iscritto, mostra checkbox newsletter" → checkbox visibile

## 📊 Flusso Decisionale

```
┌─────────────────────────────┐
│  Utente accede al form      │
└──────────┬──────────────────┘
           │
           ▼
    ┌──────────────┐
    │ È loggato?   │
    └──┬───────┬───┘
       │ Sì    │ No
       ▼       ▼
  ┌─────────┐ ┌────────────────┐
  │newsletter│ │Attiva listener │
  │consent=1?│ │su campo email  │
  └─┬───┬───┘ └────────────────┘
    │Sì │No            │
    ▼   ▼              ▼
 Nascondi  ┌───────────────────┐
 checkbox  │Utente digita email│
           └─────────┬─────────┘
                     │
                     ▼
            ┌────────────────┐
            │Email valida?   │
            └──┬─────────┬───┘
               │ Sì      │ No
               ▼         ▼
        ┌─────────┐  Nessuna
        │Chiamata │  azione
        │API      │
        └────┬────┘
             │
             ▼
      ┌─────────────┐
      │Già iscritto?│
      └──┬──────┬───┘
         │ Sì   │ No
         ▼      ▼
    Nascondi  Mostra
    checkbox  checkbox
```

## 🎨 Esperienza Utente

✅ **Pro:**
- Nessuna richiesta duplicata di iscrizione
- UX pulita e senza distrazioni
- Controllo silenzioso (no loading spinner, no messaggi)
- Performance ottimizzata con debounce

✅ **Sicurezza:**
- Validazione email lato client E server
- Error handling con fail-safe
- Nessuna esposizione di dati sensibili

## 📝 Note per lo Sviluppo Futuro

1. **Estensione ad altre pagine**: La stessa logica può essere applicata ad altri form di prenotazione/registrazione
2. **Analytics**: Considerare di tracciare quante volte il checkbox viene nascosto per capire l'efficacia
3. **Cache**: Se il sito ha traffico molto elevato, considerare caching delle email controllate (Redis/Memcached)
4. **Newsletter Service**: Se in futuro si integra un servizio esterno (Mailchimp, Sendinblue), aggiornare l'API endpoint

## 🚀 Deployment

Nessuna modifica al database richiesta. I file modificati/creati sono:
1. `/public/api/check-newsletter-status.php` (NUOVO)
2. `/public/esperienza.php` (MODIFICATO)

Basta caricare questi file sul server per attivare la funzionalità.

