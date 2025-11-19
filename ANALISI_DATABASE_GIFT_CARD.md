# ANALISI DATABASE - GIFT CARD DOPPIO UTILIZZO

## COMANDI SQL PER VERIFICARE TRIGGER, STORED PROCEDURES, FUNZIONI

### 1. Verifica TRIGGER sulla tabella `gift_cards`
```sql
SHOW TRIGGERS WHERE `Table` = 'gift_cards';
```

### 2. Verifica TRIGGER sulla tabella `gift_card_usage`
```sql
SHOW TRIGGERS WHERE `Table` = 'gift_card_usage';
```

### 3. Verifica TUTTI i trigger nel database
```sql
SHOW TRIGGERS;
```

### 4. Verifica definizione completa di un trigger specifico
```sql
SHOW CREATE TRIGGER nome_trigger;
```

### 5. Verifica STORED PROCEDURES
```sql
SHOW PROCEDURE STATUS WHERE Db = DATABASE();
```

### 6. Verifica FUNZIONI
```sql
SHOW FUNCTION STATUS WHERE Db = DATABASE();
```

### 7. Verifica EVENTI schedulati
```sql
SHOW EVENTS;
```

### 8. Verifica struttura tabella `gift_cards` (per vedere se ci sono trigger impliciti)
```sql
SHOW CREATE TABLE gift_cards;
```

### 9. Verifica struttura tabella `gift_card_usage`
```sql
SHOW CREATE TABLE gift_card_usage;
```

### 10. Verifica se ci sono FOREIGN KEY con ON UPDATE/ON DELETE che potrebbero aggiornare i campi
```sql
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE
    REFERENCED_TABLE_SCHEMA = DATABASE()
    AND REFERENCED_TABLE_NAME = 'gift_cards';
```

### 11. Verifica tutti gli UPDATE sulla tabella gift_cards nelle ultime 24 ore (se hai query log abilitato)
```sql
-- Solo se hai il general log abilitato
SELECT * FROM mysql.general_log 
WHERE argument LIKE '%UPDATE gift_cards%' 
AND event_time > DATE_SUB(NOW(), INTERVAL 24 HOUR)
ORDER BY event_time DESC;
```

### 12. Verifica se ci sono AUTO_INCREMENT o DEFAULT VALUES che potrebbero causare problemi
```sql
SELECT 
    COLUMN_NAME,
    COLUMN_DEFAULT,
    EXTRA,
    COLUMN_TYPE
FROM 
    INFORMATION_SCHEMA.COLUMNS
WHERE 
    TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'gift_cards'
    AND COLUMN_NAME IN ('remaining_balance', 'used_amount', 'usage_count');
```

### 13. Verifica se ci sono VIEW che potrebbero mascherare trigger
```sql
SHOW FULL TABLES WHERE Table_type = 'VIEW';
```

### 14. Verifica se ci sono REPLICATION o BINLOG che potrebbero duplicare operazioni
```sql
SHOW MASTER STATUS;
SHOW SLAVE STATUS;
```

## PUNTI DOVE VIENE MODIFICATA LA GIFT CARD (da codice PHP)

### File che modificano `gift_cards`:
1. `public/stripe-webhook.php` - righe 293-302, 444-453
2. `public/api/create-booking.php` - righe 602-608
3. `public/api/update-gift-card-credit.php` - righe 158-164
4. `public/api/process-gift-card-booking.php` - righe 186-192
5. `public/my-gift-cards.php` - riga 60 (correzione manuale)
6. `src/GiftCardManager.php` - riga 62 (inserisce in gift_card_usage, ma commento dice che un trigger aggiorna il balance)

### File che inseriscono in `gift_card_usage`:
1. `public/stripe-webhook.php` - righe 305, 456
2. `public/api/create-booking.php` - righe 612-618
3. `public/api/update-gift-card-credit.php` - righe 172-187
4. `public/api/process-gift-card-booking.php` - righe 200-215
5. `src/GiftCardManager.php` - riga 62

## PROBLEMA POTENZIALE IDENTIFICATO

Nel file `src/GiftCardManager.php` alla riga 68 c'è questo commento:
```php
// Get updated gift card data (trigger will have updated the balance)
```

Questo suggerisce che c'è un **TRIGGER sul database** che aggiorna automaticamente:
- `remaining_balance`
- `used_amount` 
- `usage_count`

quando viene inserito un record in `gift_card_usage`.

Se questo trigger esiste E il codice PHP fa anche un UPDATE manuale, questo causerebbe il **DOPPIO UTILIZZO**!

## ANALISI FLUSSO

### Scenario 1: Se c'è un TRIGGER
1. Codice PHP inserisce record in `gift_card_usage`
2. **TRIGGER aggiorna automaticamente** `gift_cards` (remaining_balance, used_amount, usage_count)
3. Codice PHP fa anche un UPDATE manuale su `gift_cards`
4. **RISULTATO: DOPPIO UTILIZZO!**

### Scenario 2: Se NON c'è un TRIGGER
1. Codice PHP fa UPDATE su `gift_cards`
2. Codice PHP inserisce record in `gift_card_usage`
3. Ma se il codice viene chiamato DUE VOLTE (es. da webhook multipli), avremo comunque doppio utilizzo

## PROSSIMI STEP

1. Eseguire i comandi SQL sopra per verificare se ci sono trigger
2. Se ci sono trigger, vedere cosa fanno esattamente
3. Verificare se `GiftCardManager::useGiftCard()` viene chiamato da qualche parte
4. Verificare se ci sono chiamate multiple agli stessi endpoint

