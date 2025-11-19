# Analisi Viste Gestione Abbonamenti

## Panoramica Sistema

Il sistema di gestione abbonamenti è organizzato in 6 viste principali nell'area admin (`/admin/`):

1. **gestione-abbonamenti.php** - Dashboard principale
2. **richieste-abbonamenti.php** - Gestione richieste di abbonamento
3. **gestisci-abbonamenti-dettaglio.php** - Lista abbonamenti attivi
4. **subscription-details.php** - Dettaglio singolo abbonamento
5. **subscription-boxes-management.php** - Gestione box abbonamenti
6. **subscription-box-details.php** - Dettaglio singola box

---

## 1. Dashboard Principale (`gestione-abbonamenti.php`)

### Scopo
Pagina principale che fornisce una panoramica delle richieste e degli abbonamenti attivi.

### Funzionalità

#### Box 1: Richieste Abbonamento
- **Statistiche rapide**: 
  - In attesa (pending)
  - Approvate (approved)
  - Rifiutate (rejected)
- **Lista ultime 5 richieste** con:
  - Nome completo cliente
  - Email
  - Numero abbonamento
  - Data richiesta
  - Azioni rapide: Approva / Elimina
- **Link "Vedi tutte"** → `richieste-abbonamenti.php`

#### Box 2: Abbonamenti Attivi
- **Statistiche**:
  - Totale abbonamenti attivi
  - Valore totale (somma prezzi)
- **Preview tipi box**:
  - Box 12 bottiglie (count)
  - Box 6 bottiglie (count)
- **Link "Gestisci Abbonamenti"** → `gestisci-abbonamenti-dettaglio.php`
- **Link "Gestisci Box"** → `subscription-boxes-management.php`

### Query Database
```php
// Statistiche richieste
- COUNT(*) WHERE approval_status = 'pending'
- COUNT(*) WHERE approval_status = 'approved'
- COUNT(*) WHERE approval_status = 'rejected'

// Ultime 5 richieste pending
SELECT s.*, u.email, u.first_name, u.last_name 
FROM subscriptions s 
JOIN users u ON s.user_id = u.id 
WHERE s.approval_status = 'pending' 
ORDER BY s.created_at DESC LIMIT 5

// Statistiche abbonamenti attivi
- COUNT(*) WHERE status = 'active' AND approval_status = 'approved'
- SUM(price) WHERE status = 'active' AND approval_status = 'approved'
```

---

## 2. Richieste Abbonamento (`richieste-abbonamenti.php`)

### Scopo
Vista completa per gestire tutte le richieste di abbonamento con filtri e ricerca avanzata.

### Funzionalità

#### Statistiche Header
- Totale richieste
- In attesa
- Approvate
- Rifiutate

#### Filtri e Ricerca
- **Ricerca testuale**: Numero abbonamento, nome, cognome, email
- **Filtro stato**: Tutti / In attesa / Approvate / Rifiutate
- Pulsante "Pulisci" per reset filtri

#### Tabella Richieste
Colonne:
- N. Abbonamento
- Utente (nome + email)
- Tipo (Box 12/6 bottiglie)
- Stato Approvazione (badge colorato)
- Data Richiesta
- Azioni:
  - **Dettagli** → `gestisci-abbonamenti-dettaglio.php?id={id}`
  - **Approva** (solo se pending) → API `subscription_actions.php`
  - **Elimina** (solo se pending) → API `subscription_actions.php`

### Query Database
```php
// Query principale con JOIN
SELECT s.*, u.email, u.first_name, u.last_name, u.phone,
       cu.name as approved_by_name
FROM subscriptions s 
LEFT JOIN users u ON s.user_id = u.id 
LEFT JOIN cantina_users cu ON s.approved_by = cu.id
WHERE [filtri dinamici]
ORDER BY s.created_at DESC
```

### Gestione Compatibilità
- Verifica esistenza colonna `approval_status` con fallback
- Se colonna non esiste, considera tutto come "pending"

---

## 3. Gestisci Abbonamenti (`gestisci-abbonamenti-dettaglio.php`)

### Scopo
Lista completa degli abbonamenti attivi con ricerca AJAX in tempo reale.

### Funzionalità

#### Statistiche
- Contatore abbonamenti attivi (aggiornato dinamicamente)

#### Ricerca AJAX
- **Input ricerca**: Numero abbonamento, email, nome utente
- **Debounce**: 300ms prima di eseguire ricerca
- **API**: `api/search-subscriptions.php`
- Ricarica pagina se ricerca vuota

#### Tabella Abbonamenti
Colonne:
- **Abbonamento**: Icona + numero abbonamento + ID
- **Cliente**: Nome completo + email
- **Tipo**: Box 12/6 bottiglie
- **Prossimo Rinnovo**: Data rinnovo o "Non programmato"
- **Prezzo**: Formattato in €
- **Azioni**:
  - **Dettagli** → `subscription-details.php?id={id}`
  - **Invia Reminder** (se rinnovo entro 30 giorni) → API `send-subscription-reminder.php`

### Query Database
```php
// Abbonamenti attivi iniziali
SELECT s.*, u.email, u.first_name, u.last_name, u.phone
FROM subscriptions s 
LEFT JOIN users u ON s.user_id = u.id 
WHERE s.status = 'active' 
  AND s.approval_status = 'approved'
ORDER BY s.created_at DESC
```

### JavaScript Features
- Ricerca AJAX con debounce
- Aggiornamento dinamico tabella
- Gestione stati vuoti/risultati
- Funzione `sendReminder()` per email reminder

---

## 4. Dettaglio Abbonamento (`subscription-details.php`)

### Scopo
Vista dettagliata di un singolo abbonamento con elenco box, azioni di gestione e reminder.

### Layout
Due colonne responsive:

#### Colonna Sinistra

**Info Abbonamento**
- Cliente (nome + email)
- Tipo (Radici 6 / Cru 12)
- Stato (Attivo/Cancellato/Pausa/Scaduto)
- Data Inizio
- Prossimo Rinnovo (calcolato dinamicamente)

**Azioni** (solo se attivo)
- **Invia Box**: Crea nuova box e invia email con link pagamento Stripe
- **Invia Reminder**: Invia email reminder per box non pagata

#### Colonna Destra

**Elenco Box** (ordinato per numero box, più recente prima)
Per ogni box mostra:
- Box numero + numero ordine
- Tipo (Radici/Cru)
- Prezzo
- Badge stato (pending/preauthorized/processing/shipped/delivered/cancelled)
- Info pagamento
- Data spedizione (se presente)
- Link tracking (se presente)
- Azioni:
  - **Dettagli** → `subscription-box-details.php?id={box_id}`
  - **Approva** (solo se preauthorized senza spedizione)
  - **Rifiuta** (solo se preauthorized senza spedizione)

### Calcolo Prossimo Rinnovo
```php
// Logica:
1. Se esistono box → ultima box + 4 mesi
2. Altrimenti se renewal_date → renewal_date
3. Altrimenti → start_date + 4 mesi
```

### Modali JavaScript

**Modal Approva Box**
- Selezione tipo spedizione (con/senza tracciamento)
- Input URL tracking (se con tracciamento)
- Workflow: Aggiungi spedizione → Riscuoti pagamento

**Modal Rifiuta Box**
- Campo motivo (opzionale)
- Rilascia pagamento preautorizzato Stripe

**Modal Annulla Abbonamento**
- Campo motivo (opzionale)
- Aggiorna status a "cancelled"

### API Chiamate
- `send-subscription-box.php` - Crea nuova box
- `send-subscription-reminder.php` - Invia reminder
- `subscription-box-actions.php` - Azioni box (approva/rifiuta)
- `capture-subscription-payment.php` - Riscuoti pagamento
- `subscription_actions.php` - Annulla abbonamento

---

## 5. Gestione Box (`subscription-boxes-management.php`)

### Scopo
Vista centralizzata per gestire tutte le box degli abbonamenti con filtri avanzati.

### Funzionalità

#### Statistiche Header
- Totale Box
- Pre-autorizzate
- Pagate
- In attesa
- Spedite

#### Filtri
- **Stato Pagamento**: Pre-autorizzate / Pagate / In attesa / Tutte
- **Ricerca**: Numero box, email cliente
- **Filtro subscription_id**: Opzionale (se passato via GET)

#### Tabella Box
Colonne:
- Numero Box (box_order_number)
- Abbonamento (subscription_number)
- Cliente (nome + email)
- Tipo (Radici 6 / Cru 12)
- Importo
- Stato Pagamento (badge colorato)
- Stato Box (badge colorato)
- Data Creazione
- Azioni:
  - **Visualizza** → `subscription-box-details.php?id={id}`
  - **Approva** (solo se preauthorized senza spedizione)
  - **Rifiuta** (solo se preauthorized senza spedizione)

### Query Database
```php
// Usa SubscriptionBoxModel::searchBoxes($filters)
SELECT sb.*, s.user_id, s.type as subscription_type,
       u.email, u.first_name, u.last_name
FROM subscription_boxes sb
JOIN subscriptions s ON sb.subscription_id = s.id
JOIN users u ON s.user_id = u.id
WHERE [filtri dinamici]
ORDER BY sb.created_at DESC
```

### Modali JavaScript

**Modal Approva Box**
- Tipo spedizione (con/senza tracciamento)
- URL tracking (validazione URL)
- Workflow: Aggiungi spedizione → Riscuoti pagamento

**Modal Rifiuta Box**
- Motivo rifiuto (opzionale)
- Rilascia pagamento preautorizzato

### Filtro Default
- Mostra solo box **preauthorized** di default
- Opzione "Mostra anche in attesa" per espandere

---

## 6. Dettaglio Box (`subscription-box-details.php`)

### Scopo
Vista dettagliata di una singola box con tutte le informazioni e azioni disponibili.

### Layout
Due colonne responsive:

#### Colonna Principale

**Informazioni Box**
- Numero Box
- Abbonamento
- Box Numero (progressivo)
- Tipo (Radici/Cru)
- Importo
- Data Creazione
- Stato Box (badge)
- Stato Pagamento (badge)
- Data Pagamento (se presente)
- Payment Intent ID Stripe (se presente)

#### Colonna Laterale

**Informazioni Cliente**
- Nome completo
- Email

**Informazioni Spedizione** (se presente)
- Link tracking (se con tracciamento)
- Corriere
- Data Spedizione
- Data Consegna (se presente)

### Azioni Disponibili
- **Aggiungi Spedizione** (solo se preauthorized senza spedizione)
  - Modal con tipo spedizione
  - Workflow: Aggiungi spedizione → Riscuoti pagamento

### Query Database
```php
// Usa SubscriptionBoxModel::getBoxById($box_id)
SELECT sb.*, s.user_id, s.type as subscription_type, s.status as subscription_status,
       u.email, u.first_name, u.last_name
FROM subscription_boxes sb
JOIN subscriptions s ON sb.subscription_id = s.id
JOIN users u ON s.user_id = u.id
WHERE sb.id = ?
```

---

## Modelli e API

### SubscriptionBoxModel (`admin/models/SubscriptionBoxModel.php`)

**Metodi Principali**:
- `createBox()` - Crea nuova box
- `getBoxById()` - Ottiene box per ID
- `getBoxByOrderNumber()` - Ottiene box per numero ordine
- `getBoxesBySubscriptionId()` - Ottiene tutte le box di un abbonamento
- `updatePaymentStatus()` - Aggiorna stato pagamento
- `updateStatus()` - Aggiorna stato box
- `addShippingInfo()` - Aggiunge info spedizione
- `searchBoxes()` - Ricerca box con filtri

### API Endpoints

**`api/subscription_actions.php`**
- `action=approve` - Approva richiesta abbonamento
- `action=reject` - Rifiuta richiesta abbonamento
- `action=delete` - Elimina richiesta abbonamento
- `action=cancel` - Annulla abbonamento attivo

**`api/subscription-box-actions.php`**
- `action=add_shipping` - Aggiunge spedizione a box
- `action=reject` - Rifiuta box e rilascia pagamento

**`api/capture-subscription-payment.php`**
- Riscuote pagamento preautorizzato Stripe

**`api/send-subscription-box.php`**
- Crea nuova box e invia email con link pagamento

**`api/send-subscription-reminder.php`**
- Invia email reminder per pagamento box

---

## Workflow Completo

### 1. Richiesta Abbonamento
```
Utente → Richiede abbonamento → Status: pending
Admin → Approva → Status: approved, active
Admin → Rifiuta → Status: rejected, cancelled
```

### 2. Creazione Box
```
Admin → Invia Box → Crea subscription_box → Status: pending
Stripe → Preautorizza pagamento → Status: preauthorized
```

### 3. Approvazione e Spedizione Box
```
Admin → Approva Box → Aggiunge spedizione → Status: shipped
Admin → Riscuote pagamento → Status: paid
```

### 4. Rifiuto Box
```
Admin → Rifiuta Box → Rilascia pagamento Stripe → Status: cancelled
```

---

## Design e UX

### Stile Apple-like
- Design minimalista con colori sobri
- Colore accent: `#C9A961` (oro)
- Colore testo: `#4a3a5a` (viola scuro)
- Card con glass-effect (`glass-card`)
- Badge colorati per stati
- Transizioni smooth su hover

### Responsive
- Grid layout che si adatta a schermi piccoli
- Tabelle con scroll orizzontale su mobile
- Modali centrate e responsive

### Interattività
- Ricerca AJAX in tempo reale
- Debounce per performance
- Loading states durante operazioni
- Conferme per azioni critiche
- Feedback visivo immediato

---

## Note Tecniche

### Compatibilità Database
- Gestione retrocompatibilità colonna `approval_status`
- Fallback se colonna non esiste
- Query dinamiche basate su struttura DB

### Sicurezza
- Verifica autenticazione cantina su tutte le pagine
- Sanitizzazione input utente
- Prepared statements per query SQL
- Validazione lato server e client

### Performance
- Query ottimizzate con JOIN
- Limit su liste lunghe
- Debounce su ricerca AJAX
- Indici database su campi ricercati

---

## Miglioramenti Suggeriti

1. **Paginazione**: Aggiungere paginazione alle liste lunghe
2. **Export**: Funzionalità export CSV/PDF per report
3. **Filtri avanzati**: Aggiungere filtri per data, importo, tipo
4. **Notifiche**: Sistema notifiche per nuove richieste
5. **Log attività**: Tracciamento modifiche e azioni admin
6. **Bulk actions**: Azioni multiple su più abbonamenti/box
7. **Dashboard analytics**: Grafici e statistiche avanzate
8. **Email templates**: Gestione template email personalizzabili

