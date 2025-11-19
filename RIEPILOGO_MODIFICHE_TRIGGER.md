# RIEPILOGO MODIFICHE: TRIGGER GIFT CARD

## PROBLEMA RISOLTO

Il doppio utilizzo delle gift card era causato da:
1. **UPDATE manuale** su `gift_cards` nel codice PHP
2. **INSERT** in `gift_card_usage`
3. **TRIGGER** `update_gift_card_balance_after_usage` che aggiornava automaticamente `gift_cards` dopo l'INSERT

Risultato: **DOPPIO UTILIZZO** (UPDATE manuale + trigger)

## SOLUZIONE IMPLEMENTATA

### Mantenere il TRIGGER e rimuovere UPDATE manuali

Il trigger `update_gift_card_balance_after_usage` aggiorna automaticamente:
- `remaining_balance = remaining_balance - NEW.amount_used`
- `used_amount = used_amount + NEW.amount_used`
- `usage_count = usage_count + 1`
- `last_used_date = NOW()`
- `updated_at = NOW()`

Quando viene inserito un record in `gift_card_usage`.

## MODIFICHE AI FILE

### 1. `public/stripe-webhook.php`
- ✅ **RIMOSSO**: UPDATE manuale su `gift_cards` (righe 293-302, 444-453)
- ✅ **MANTENUTO**: Verifica credito sufficiente
- ✅ **MANTENUTO**: Verifica duplicati (booking_number, booking_id)
- ✅ **MANTENUTO**: Lock per race conditions
- ✅ **MANTENUTO**: INSERT in `gift_card_usage`
- ✅ **MANTENUTO**: Recupero credito residuo dopo INSERT (per logging)

### 2. `public/api/create-booking.php`
- ✅ **RIMOSSO**: UPDATE manuale su `gift_cards` (righe 602-608)
- ✅ **MANTENUTO**: Verifica credito sufficiente
- ✅ **MANTENUTO**: Verifica duplicati (booking_number, booking_id)
- ✅ **MANTENUTO**: Lock per race conditions
- ✅ **MANTENUTO**: INSERT in `gift_card_usage`
- ✅ **MANTENUTO**: Recupero credito residuo dopo INSERT (per logging)

### 3. `public/api/update-gift-card-credit.php`
- ✅ **RIMOSSO**: UPDATE manuale su `gift_cards` (righe 158-164)
- ✅ **MANTENUTO**: Verifica credito sufficiente
- ✅ **MANTENUTO**: Verifica duplicati (booking_number, booking_id)
- ✅ **MANTENUTO**: Lock per race conditions
- ✅ **MANTENUTO**: INSERT in `gift_card_usage`
- ✅ **MANTENUTO**: Recupero credito residuo dopo INSERT (per logging)

### 4. `public/api/process-gift-card-booking.php`
- ✅ **RIMOSSO**: UPDATE manuale su `gift_cards` (righe 186-192)
- ✅ **MANTENUTO**: Verifica credito sufficiente
- ✅ **MANTENUTO**: Verifica duplicati (booking_number, booking_id)
- ✅ **MANTENUTO**: Lock per race conditions
- ✅ **MANTENUTO**: INSERT in `gift_card_usage`
- ✅ **MANTENUTO**: Recupero credito residuo dopo INSERT (per logging)

## FLUSSO ATTUALE

### Scenario 1: Prenotazione con gift card (final_amount > 0)
1. `create-booking.php` crea prenotazione in `failed_experience_bookings`
2. Stripe webhook (`payment_intent.succeeded`) riceve conferma pagamento
3. Verifica credito sufficiente con lock
4. Verifica duplicati (booking_number, booking_id)
5. **INSERT in `gift_card_usage`** ← Il trigger aggiorna automaticamente `gift_cards`
6. Commit transazione
7. Recupero credito residuo (per logging/risposta)

### Scenario 2: Prenotazione completamente coperta da gift card (final_amount == 0)
1. `create-booking.php` crea prenotazione e la sposta immediatamente in `experience_bookings`
2. Verifica credito sufficiente con lock
3. Verifica duplicati (booking_number, booking_id)
4. **INSERT in `gift_card_usage`** ← Il trigger aggiorna automaticamente `gift_cards`
5. Commit transazione
6. Recupero credito residuo (per logging/risposta)

### Scenario 3: Inserimento manuale admin (vino in cantina)
1. Admin inserisce manualmente in `gift_card_usage`
2. **Il trigger aggiorna automaticamente `gift_cards`** ← Funziona automaticamente!
3. ✅ Nessuna modifica al codice necessaria

### Scenario 4: Prenotazioni multiple
1. Prima prenotazione: INSERT in `gift_card_usage` con `amount_used = 200`
   - Trigger aggiorna: `remaining_balance = remaining_balance - 200`
2. Seconda prenotazione: Verifica `remaining_balance >= 180` ✅
   - INSERT in `gift_card_usage` con `amount_used = 180`
   - Trigger aggiorna: `remaining_balance = remaining_balance - 180` (da 200 a 20)
3. ✅ Funziona correttamente!

## VANTAGGI DELLA SOLUZIONE

1. ✅ **Atomicità**: Il trigger garantisce che ogni INSERT aggiorni automaticamente `gift_cards`
2. ✅ **Consistenza**: Un solo punto di verifica (il trigger)
3. ✅ **Sicurezza**: Evita race conditions e doppi aggiornamenti
4. ✅ **Flessibilità**: Funziona per tutti i casi (PHP, admin, manuale)
5. ✅ **Semplicità**: Meno codice da mantenere

## VERIFICHE MANTENUTE

Tutte le verifiche di sicurezza sono ancora presenti:
- ✅ Verifica credito sufficiente (prima dell'INSERT)
- ✅ Verifica duplicati con `booking_number` (più affidabile)
- ✅ Verifica duplicati con `booking_id` (per sicurezza)
- ✅ Lock esplicito (`FOR UPDATE`) per evitare race conditions
- ✅ Transazioni atomiche

## TEST CONSIGLIATI

1. **Test prenotazione singola**: Verificare che `remaining_balance`, `used_amount`, `usage_count` siano corretti
2. **Test prenotazioni multiple**: Verificare che il credito residuo sia calcolato correttamente
3. **Test inserimento manuale admin**: Verificare che funzioni automaticamente
4. **Test race conditions**: Verificare che non ci siano doppi utilizzi anche con chiamate simultanee

## NOTE IMPORTANTI

- Il trigger `update_gift_card_balance_after_usage` deve essere presente e funzionante nel database
- Se il trigger viene rimosso o modificato, il sistema non funzionerà correttamente
- Tutti gli INSERT in `gift_card_usage` devono includere `amount_used` corretto
- Il trigger aggiorna automaticamente anche `last_used_date` e `updated_at`

