# PROMPT PER RISOLVERE IL PROBLEMA DEL DOPPIO UTILIZZO DELLE GIFT CARD

## CONTESTO DEL PROBLEMA

Il sistema di gestione gift card presenta un bug critico: quando una gift card viene utilizzata per una prenotazione, il sistema la debita **due volte** invece di una sola volta. Questo causa:

- `used_amount` raddoppiato (es. se uso 220€, viene segnato 440€)
- `remaining_balance` che diventa negativo (es. gift card da 400€ con utilizzo di 220€ diventa -40€ invece di 180€)
- `usage_count` raddoppiato (es. 1 utilizzo diventa 2)

## STRUTTURA DATABASE

### Tabella `gift_cards`
- `id` (PK)
- `code` (es. "GC2025728212")
- `amount` (valore originale, es. 400.00)
- `remaining_balance` (credito residuo, dovrebbe essere `amount - used_amount`)
- `used_amount` (totale utilizzato, dovrebbe essere la somma di tutti gli utilizzi)
- `usage_count` (numero di utilizzi)
- `status` (active, used, expired)

### Tabella `gift_card_usage`
- `id` (PK)
- `gift_card_id` (FK a `gift_cards.id`)
- `booking_id` (FK a `experience_bookings.id`, può essere NULL se la prenotazione è ancora provvisoria)
- `amount_used` (importo utilizzato per questa prenotazione)
- `usage_type` (es. 'booking')
- `usage_description` (es. "Utilizzo per prenotazione #JS202511074240")
- `used_at` (timestamp)

### Tabella `experience_bookings`
- `id` (PK)
- `booking_number` (es. "JS202511074240")
- `gift_card_code` (codice gift card utilizzata)
- `gift_card_used_amount` (importo utilizzato della gift card)
- `final_amount` (importo finale da pagare dopo sconto gift card)

### Tabella `failed_experience_bookings`
- Tabella provvisoria per prenotazioni in attesa di pagamento Stripe
- Stessa struttura di `experience_bookings`
- Le prenotazioni vengono spostate qui quando `final_amount > 0` e poi in `experience_bookings` quando il pagamento è confermato

## FLUSSO ATTUALE DEL SISTEMA

### Scenario 1: Prenotazione con pagamento Stripe (final_amount > 0)

1. **`public/api/create-booking.php`**:
   - Crea prenotazione provvisoria in `failed_experience_bookings`
   - Calcola `final_amount = total_amount - gift_card_used_amount`
   - **NON** utilizza la gift card ancora (la utilizza solo quando il pagamento è confermato)
   - Reindirizza a Stripe checkout

2. **`public/stripe-webhook.php`** (evento `checkout.session.completed` o `payment_intent.succeeded`):
   - Quando il pagamento è confermato, sposta la prenotazione da `failed_experience_bookings` a `experience_bookings`
   - **QUI** dovrebbe utilizzare la gift card (debitare `remaining_balance` e creare record in `gift_card_usage`)
   - **PROBLEMA**: La gift card viene utilizzata due volte (una volta qui e una volta da qualche altra parte)

### Scenario 2: Prenotazione completamente coperta da gift card (final_amount == 0)

1. **`public/api/create-booking.php`**:
   - Crea prenotazione provvisoria in `failed_experience_bookings`
   - Calcola `final_amount = 0` (gift card copre tutto)
   - **QUI** sposta immediatamente la prenotazione in `experience_bookings`
   - **QUI** utilizza la gift card (debitare `remaining_balance` e creare record in `gift_card_usage`)
   - Reindirizza a `conferma-prenotazione.php`

2. **`public/stripe-webhook.php`** (evento `checkout.session.completed` o `payment_intent.succeeded`):
   - **PROBLEMA**: Anche se la prenotazione è già in `experience_bookings` e la gift card è già stata utilizzata, il webhook cerca di utilizzarla di nuovo

## ESEMPIO CONCRETO DEL PROBLEMA

### Dati iniziali:
- Gift card: `GC2025728212`
- `amount`: 400.00€
- `remaining_balance`: 400.00€
- `used_amount`: 0.00€
- `usage_count`: 0

### Prenotazione:
- Totale: 220.00€
- Gift card utilizzata: 220.00€
- `final_amount`: 0.00€ (gift card copre tutto)

### Risultato ERRATO nel database:
- `remaining_balance`: -40.00€ (dovrebbe essere 180.00€)
- `used_amount`: 440.00€ (dovrebbe essere 220.00€)
- `usage_count`: 2 (dovrebbe essere 1)

### Record in `gift_card_usage`:
- **SOLO 1 record** con `amount_used = 220.00€` (corretto)
- Ma la gift card è stata debita **due volte**

## FILE COINVOLTI

1. **`public/api/create-booking.php`** (linee ~530-630):
   - Gestisce il caso `final_amount == 0`
   - Utilizza la gift card quando la prenotazione viene spostata in `experience_bookings`

2. **`public/stripe-webhook.php`** (linee ~195-285 e ~306-440):
   - Gestisce gli eventi `checkout.session.completed` e `payment_intent.succeeded`
   - Utilizza la gift card quando il pagamento è confermato
   - **PROBLEMA**: Non verifica se la gift card è già stata utilizzata

3. **`public/api/update-gift-card-credit.php`**:
   - API endpoint chiamato dal webhook per aggiornare la gift card
   - **PROBLEMA**: Potrebbe essere chiamato più volte per la stessa prenotazione

4. **`public/my-gift-cards.php`** (linee ~40-75):
   - Calcola il credito residuo basandosi sui record di utilizzo reali
   - Corregge automaticamente i valori errati nel database
   - **SOLUZIONE PARZIALE**: Corregge i valori ma non previene il problema

## OBIETTIVO

Risolvere il problema del doppio utilizzo implementando:

1. **Controlli preventivi robusti**: Verificare PRIMA di utilizzare la gift card se esiste già un record di utilizzo per quella prenotazione
2. **UPDATE atomici**: Usare UPDATE atomici che verificano anche se esiste già un record di utilizzo (usando `NOT EXISTS`)
3. **Verifica `rows_affected`**: Verificare che l'UPDATE sia andato a buon fine prima di creare il record di utilizzo
4. **Verifica finale**: Verificare di nuovo prima di creare il record di utilizzo per evitare race conditions

## APPROCCIO CONSIGLIATO

1. **In `create-booking.php`** (quando `final_amount == 0`):
   - Verificare PRIMA se esiste già un record di utilizzo usando `booking_number` (più affidabile di `booking_id`)
   - Usare UPDATE atomico con condizione `NOT EXISTS` per verificare se esiste già un record di utilizzo
   - Creare il record di utilizzo SOLO se l'UPDATE è andato a buon fine (`rows_affected > 0`)
   - Verificare di nuovo prima di creare il record per evitare race conditions

2. **In `stripe-webhook.php`** (eventi `checkout.session.completed` e `payment_intent.succeeded`):
   - Verificare PRIMA se esiste già un record di utilizzo usando `booking_number` (più affidabile di `booking_id`)
   - Usare UPDATE atomico con condizione `NOT EXISTS` per verificare se esiste già un record di utilizzo
   - Creare il record di utilizzo SOLO se l'UPDATE è andato a buon fine (`rows_affected > 0`)
   - Verificare di nuovo prima di creare il record per evitare race conditions

3. **In `update-gift-card-credit.php`**:
   - Verificare PRIMA se esiste già un record di utilizzo
   - Usare UPDATE atomico con condizione `NOT EXISTS`
   - Creare il record di utilizzo SOLO se l'UPDATE è andato a buon fine

## ESEMPIO DI UPDATE ATOMICO CORRETTO

```sql
UPDATE gift_cards SET 
    remaining_balance = remaining_balance - 220.00,
    used_amount = used_amount + 220.00,
    usage_count = usage_count + 1,
    last_used_date = NOW(),
    updated_at = NOW()
WHERE id = 29
AND remaining_balance >= 220.00
AND NOT EXISTS (
    SELECT 1 FROM gift_card_usage 
    WHERE gift_card_id = 29 
    AND booking_id = 71
)
```

Questo UPDATE:
- È atomico (modifica direttamente i valori nel database)
- Verifica che ci sia credito sufficiente (`remaining_balance >= 220.00`)
- Verifica che NON esista già un record di utilizzo per questa prenotazione (`NOT EXISTS`)
- Se una delle condizioni fallisce, l'UPDATE non modifica nulla (`rows_affected = 0`)

## NOTE IMPORTANTI

- Il `booking_id` può cambiare quando la prenotazione viene spostata da `failed_experience_bookings` a `experience_bookings`, quindi è meglio usare `booking_number` per i controlli
- Il problema si verifica sia quando `final_amount == 0` che quando `final_amount > 0`
- Il problema si verifica anche quando il webhook arriva prima che `create-booking.php` finisca (race condition)
- La soluzione deve essere **robusta** e funzionare anche in caso di esecuzione simultanea di più processi

## TEST DA ESEGUIRE

1. Prenotazione con `final_amount == 0` (gift card copre tutto):
   - Verificare che la gift card venga utilizzata UNA SOLA VOLTA
   - Verificare che `remaining_balance` sia corretto
   - Verificare che `used_amount` sia corretto
   - Verificare che `usage_count` sia corretto
   - Verificare che ci sia UN SOLO record in `gift_card_usage`

2. Prenotazione con `final_amount > 0` (gift card copre parzialmente):
   - Verificare che la gift card venga utilizzata UNA SOLA VOLTA quando il pagamento Stripe è confermato
   - Verificare che `remaining_balance` sia corretto
   - Verificare che `used_amount` sia corretto
   - Verificare che `usage_count` sia corretto
   - Verificare che ci sia UN SOLO record in `gift_card_usage`

3. Race condition (webhook arriva prima che `create-booking.php` finisca):
   - Verificare che solo uno dei due processi utilizzi la gift card
   - Verificare che non ci siano record duplicati in `gift_card_usage`

## RISULTATO ATTESO

Dopo la correzione:
- La gift card viene utilizzata **UNA SOLA VOLTA** per prenotazione
- `remaining_balance` è sempre corretto
- `used_amount` è sempre corretto (somma di tutti gli utilizzi reali)
- `usage_count` è sempre corretto (numero di record in `gift_card_usage`)
- Non ci sono record duplicati in `gift_card_usage`
- Il sistema funziona correttamente anche in caso di race conditions

