# SOLUZIONE: TRIGGER vs PHP per Gift Card

## ANALISI REQUISITI

1. **Inserimento manuale lato admin** (es. cliente ha acquistato vino in cantina)
2. **Prenotazioni multiple** (es. prima prenotazione usa 200€, seconda usa 180€ lasciando 20€ residui)
3. **Gestione precisa del credito residuo**

## RACCOMANDAZIONE: MANTENERE IL TRIGGER

### Vantaggi del TRIGGER:
- ✅ **Atomicità**: Aggiorna tutto in un'unica operazione
- ✅ **Consistenza**: Ogni INSERT in `gift_card_usage` aggiorna automaticamente `gift_cards`
- ✅ **Sicurezza**: Evita race conditions e doppi aggiornamenti
- ✅ **Flessibilità**: Funziona sia da PHP che da inserimenti manuali admin
- ✅ **Semplicità**: Un solo punto di verifica (il trigger)

### Svantaggi del TRIGGER:
- ⚠️ Meno visibile nel codice PHP
- ⚠️ Debug più difficile

### Vantaggi del PHP:
- ✅ Più visibile nel codice
- ✅ Debug più facile

### Svantaggi del PHP:
- ❌ Richiede UPDATE manuale in ogni punto
- ❌ Facile dimenticare l'UPDATE in qualche punto
- ❌ Race conditions se non gestite correttamente
- ❌ Inserimenti manuali admin non aggiornano automaticamente

## SOLUZIONE PROPOSTA

### 1. MANTENERE IL TRIGGER
Il trigger `update_gift_card_balance_after_usage` deve:
- Aggiornare `remaining_balance = remaining_balance - NEW.amount_used`
- Aggiornare `used_amount = used_amount + NEW.amount_used`
- Aggiornare `usage_count = usage_count + 1`
- Aggiornare `last_used_date = NOW()`

### 2. RIMUOVERE L'UPDATE MANUALE DAL PHP
Rimuovere tutti gli UPDATE manuali su `gift_cards` e lasciare solo l'INSERT in `gift_card_usage`.

Il trigger si occuperà automaticamente dell'aggiornamento.

### 3. VERIFICARE IL TRIGGER
Prima di procedere, verificare che il trigger funzioni correttamente per tutti i casi:
- Inserimento da PHP
- Inserimento manuale da admin
- Prenotazioni multiple
- Gestione credito residuo

## FILE DA MODIFICARE

1. `public/stripe-webhook.php` - Rimuovere UPDATE manuale (righe 293-302, 444-453)
2. `public/api/create-booking.php` - Rimuovere UPDATE manuale (righe 602-608)
3. `public/api/update-gift-card-credit.php` - Rimuovere UPDATE manuale (righe 158-164)
4. `public/api/process-gift-card-booking.php` - Rimuovere UPDATE manuale (righe 186-192)

Mantenere solo:
- Verifica credito sufficiente
- INSERT in `gift_card_usage`
- Il trigger aggiornerà automaticamente `gift_cards`

## VERIFICA TRIGGER

Prima di procedere, eseguire questo comando SQL per vedere cosa fa esattamente il trigger:

```sql
SELECT 
    TRIGGER_NAME,
    EVENT_MANIPULATION,
    EVENT_OBJECT_TABLE,
    ACTION_TIMING,
    ACTION_STATEMENT
FROM 
    INFORMATION_SCHEMA.TRIGGERS
WHERE 
    TRIGGER_SCHEMA = DATABASE()
    AND TRIGGER_NAME = 'update_gift_card_balance_after_usage';
```

## CASI D'USO

### Caso 1: Prenotazione da 200€
1. INSERT in `gift_card_usage` con `amount_used = 200`
2. Trigger aggiorna: `remaining_balance = remaining_balance - 200`, `used_amount = used_amount + 200`, `usage_count = usage_count + 1`
3. ✅ Funziona

### Caso 2: Seconda prenotazione da 180€ (con 200€ residui)
1. Verifica: `remaining_balance >= 180` ✅
2. INSERT in `gift_card_usage` con `amount_used = 180`
3. Trigger aggiorna: `remaining_balance = remaining_balance - 180` (da 200 a 20), `used_amount = used_amount + 180`, `usage_count = usage_count + 1`
4. ✅ Funziona

### Caso 3: Inserimento manuale admin (vino in cantina)
1. Admin inserisce manualmente in `gift_card_usage` con `amount_used = 50`
2. Trigger aggiorna automaticamente: `remaining_balance = remaining_balance - 50`, `used_amount = used_amount + 50`, `usage_count = usage_count + 1`
3. ✅ Funziona automaticamente!

## CONCLUSIONE

**MANTENERE IL TRIGGER** è la soluzione migliore perché:
- Garantisce atomicità e consistenza
- Funziona per tutti i casi (PHP, admin, manuale)
- Evita race conditions
- È più sicuro e robusto

