# 📧 Gestione Newsletter - Documentazione

## 🎯 Panoramica

Sistema completo per la gestione degli iscritti alla newsletter con tracking della provenienza e stato di gestione.

## 📊 Database - Modifiche Necessarie

### SQL da eseguire

Esegui questo SQL per aggiungere le nuove colonne:

```sql
-- Aggiungi le nuove colonne alla tabella users
ALTER TABLE users 
ADD COLUMN newsletter_source VARCHAR(255) DEFAULT NULL COMMENT 'Provenienza iscrizione (esperienza, home, wine-club, etc.)' AFTER newsletter_consent_date,
ADD COLUMN newsletter_managed TINYINT(1) DEFAULT 0 COMMENT '0=nuovo utente, 1=gestito' AFTER newsletter_source;

-- Aggiungi indici per migliorare le performance
ALTER TABLE users
ADD INDEX idx_newsletter_managed (newsletter_managed),
ADD INDEX idx_newsletter_source (newsletter_source);

-- Popola newsletter_source per iscritti esistenti
UPDATE users 
SET newsletter_source = 'legacy'
WHERE newsletter_consent = 1 
AND newsletter_source IS NULL;
```

**File SQL completo:** `/admin/database/add_newsletter_management_columns.sql`

### Nuove Colonne

| Colonna | Tipo | Descrizione |
|---------|------|-------------|
| `newsletter_source` | VARCHAR(255) | Traccia da dove si è iscritto l'utente (esperienza, home, wine-club, legacy, etc.) |
| `newsletter_managed` | TINYINT(1) | 0 = nuovo iscritto (da gestire), 1 = già gestito |

## 🎨 Nuova Pagina Admin

### URL
`/admin/newsletter_management.php`

### Caratteristiche

1. **Box Nuovi Iscritti** (sinistra)
   - Mostra tutti gli iscritti con `newsletter_managed = 0`
   - Per ogni iscritto: Nome, Cognome, Email, Provenienza, Data iscrizione
   - **Pulsante "Copia Email"**: copia negli appunti tutti i nomi e le email dei nuovi iscritti
   - **Pulsante "Segna come Gestiti"**: sposta tutti i nuovi iscritti nel box "Gestiti"

2. **Box Gestiti** (destra)
   - Mostra tutti gli iscritti con `newsletter_managed = 1`
   - Per ogni iscritto: Nome, Cognome, Email, Provenienza, Data iscrizione

3. **Statistiche in alto**
   - Conteggio nuovi iscritti
   - Conteggio gestiti
   - Totale iscritti

### Design
- Stile Apple minimalistico
- Responsive e mobile-friendly
- Toast notifications per feedback
- Empty states per box vuoti

## 🔗 Menu

La nuova voce "Newsletter" è stata aggiunta al **menu tab-navigation** che appare nelle pagine:
- Prenotazioni (`cantina_bookings.php`)
- Richieste di Modifica (`cantina_bookings.php?tab=requests`)
- Gestione Gift Card (`cantina_gift_cards.php`)
- Modifica Esperienze (`cantina_experiences.php`)
- A Calendario (`calendar.php`)
- **Newsletter** (`newsletter_management.php`) ← NUOVA

Il link appare dopo "A Calendario" in tutte queste pagine.

**File modificati:** 
- `/admin/cantina_bookings.php`
- `/admin/cantina_gift_cards.php`
- `/admin/cantina_experiences.php`
- `/admin/newsletter_management.php`

## 🛠️ API

### Endpoint: `/admin/api/mark_subscribers_managed.php`

**Metodo:** POST  
**Autenticazione:** Sessione cantina richiesta

**Request Body:**
```json
{
  "subscriber_ids": [1, 2, 3, 4]
}
```

**Response:**
```json
{
  "success": true,
  "message": "4 iscritti segnati come gestiti",
  "affected_rows": 4
}
```

## 📝 Tracking Automatico

### Dove viene tracciata la newsletter_source

1. **Prenotazioni Esperienze** (`/public/api/create-booking.php`)
   - Source: `'esperienza'`
   - Traccia automaticamente quando un utente si iscrive durante la prenotazione

2. **Registrazione Utenti** (`/src/auth.php`)
   - Funzione `register_user()` aggiornata con parametri:
     - `$newsletter_consent` (bool)
     - `$newsletter_source` (string)
   - Tutte le nuove registrazioni possono specificare la source

### Valori comuni di newsletter_source

- `esperienza` - Iscrizione da form prenotazione esperienza
- `home` - Iscrizione da homepage
- `wine-club` - Iscrizione da pagina Wine Club
- `gift-card` - Iscrizione durante acquisto gift card
- `legacy` - Iscritti prima dell'implementazione del tracking

## 🚀 Workflow

### Flusso Tipico

1. **Utente si iscrive** alla newsletter (da qualsiasi form del sito)
   - Viene creato con `newsletter_managed = 0`
   - Viene tracciata la `newsletter_source`

2. **Admin accede** a `/admin/newsletter_management.php`
   - Vede i nuovi iscritti nel box di sinistra
   - Può vedere nome, email e provenienza

3. **Admin copia le email** con il pulsante "Copia Email"
   - Le email vengono copiate in formato: `Nome Cognome <email@example.com>`
   - Può incollarle nel client email preferito

4. **Admin segna come gestiti** con il pulsante "Segna come Gestiti"
   - Tutti gli utenti nel box nuovi vengono spostati in gestiti
   - `newsletter_managed` passa da 0 a 1
   - La pagina si ricarica automaticamente

5. **Prossimi nuovi iscritti** appariranno automaticamente nel box nuovi

## 📋 Checklist Implementazione

- [x] Aggiungere colonne `newsletter_source` e `newsletter_managed` al database
- [x] Creare pagina `/admin/newsletter_management.php`
- [x] Creare API `/admin/api/mark_subscribers_managed.php`
- [x] Aggiungere voce menu "Newsletter" in cantina-header.php
- [x] Aggiornare `/public/api/create-booking.php` per tracciare source
- [x] Aggiornare `/src/auth.php` per supportare parametri newsletter
- [x] Creare file SQL `/admin/database/add_newsletter_management_columns.sql`
- [ ] **ESEGUIRE SQL SUL DATABASE DI PRODUZIONE**
- [ ] Testare la pagina newsletter_management.php
- [ ] Testare il pulsante "Copia Email"
- [ ] Testare il pulsante "Segna come Gestiti"
- [ ] Aggiornare altri form che permettono iscrizione newsletter (se presenti)

## 🎨 Design

Il design segue le linee guida Apple-style del progetto:
- Colori minimali con oro della cantina (#C9A961)
- Font Inter e Playfair Display
- Shadow subtili
- Transizioni smooth
- Icone SVG inline
- Responsive design

## 🔧 Futuri Miglioramenti

Possibili estensioni future:

1. **Filtri per Source**: Filtrare gli iscritti per provenienza
2. **Export CSV**: Esportare lista iscritti in CSV
3. **Ricerca**: Cercare iscritti per nome o email
4. **Segmentazione**: Creare gruppi di iscritti
5. **Statistiche avanzate**: Grafici con iscrizioni nel tempo
6. **Integrazione Email Service**: Connessione diretta con MailChimp/SendGrid
7. **Undo "Gestiti"**: Possibilità di riportare utenti gestiti in nuovi
8. **Note per iscritto**: Aggiungere note personalizzate

## 📞 Supporto

In caso di problemi:
1. Verificare che SQL sia stato eseguito correttamente
2. Verificare che la sessione cantina sia attiva
3. Controllare i log PHP per eventuali errori
4. Verificare permessi file API

## 🗂️ File Modificati/Creati

### Nuovi File
- `/admin/newsletter_management.php` - Pagina principale gestione newsletter
- `/admin/api/mark_subscribers_managed.php` - API per segnare come gestiti
- `/admin/database/add_newsletter_management_columns.sql` - SQL per aggiungere colonne
- `/GESTIONE_NEWSLETTER_README.md` - Questa documentazione

### File Modificati
- `/admin/cantina_bookings.php` - Aggiunto link Newsletter nel menu tab
- `/admin/cantina_gift_cards.php` - Aggiunto link Newsletter nel menu tab
- `/admin/cantina_experiences.php` - Aggiunto link Newsletter nel menu tab
- `/admin/newsletter_management.php` - Aggiunto menu tab-navigation
- `/public/api/create-booking.php` - Aggiunto tracking source per esperienza
- `/src/auth.php` - Aggiornata funzione register_user con parametri newsletter

---

**Versione:** 1.0  
**Data:** Novembre 2025  
**Autore:** Sistema Gestionale Josetta Saffirio

