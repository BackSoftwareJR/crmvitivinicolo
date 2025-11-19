# PIANO DI MIGRAZIONE FASCE DI ETÀ

## ✅ STEP 1: Esegui lo script SQL

Esegui il file `admin/database/migrate_age_ranges.sql` nel tuo database.

Questo script:
- ✅ Aggiunge le colonne: `teens_9_17`, `children_5_8`, `babies_0_4`, `baby_price_used`
- ✅ Migra i dati esistenti dalle vecchie colonne alle nuove
- ✅ Rimuove le vecchie colonne: `teens_11_16`, `children_0_11`
- ✅ Applica le stesse modifiche anche a `failed_experience_bookings` (se esiste)

## ✅ STEP 2: Aggiorna il codice

Dopo aver eseguito lo script SQL, aggiorna questi file per rimuovere i riferimenti ai vecchi nomi:

### File da modificare:

1. **public/api/create-booking.php**
   - Rimuovi `'teens_11_16' => $teens` dalla riga 400
   - Rimuovi `'children_0_11' => $children` dalla riga 402
   - Aggiorna query SQL UPDATE (riga 477-478) per usare i nuovi nomi
   - Aggiorna query SQL INSERT (riga 523, 540-541) per usare i nuovi nomi
   - Aggiorna query SQL UPDATE (riga 586-587) per usare i nuovi nomi

2. **admin/api/insert_booking.php**
   - Rimuovi `'teens_11_16' => $teens` dalla riga 136
   - Rimuovi `'children_0_11' => $children` dalla riga 138

3. **admin/models/BookingModel.php**
   - Rimuovi i blocchi `if (isset($data['teens_11_16']))` e `if (isset($data['children_0_11']))` (righe 159-163)

4. **Altri file** (già aggiornati con fallback, ma verifica):
   - `public/conferma-prenotazione.php` ✅ (usa fallback)
   - `admin/calendar.php` ✅ (usa fallback)
   - `admin/api/booking_details.php` ✅ (usa fallback)
   - `admin/api/calendar_api.php` ✅ (già aggiornato)

## ⚠️ IMPORTANTE

- **NON eseguire lo script SQL finché non hai fatto backup del database**
- **Esegui lo script SQL PRIMA di aggiornare il codice**
- Dopo aver eseguito lo script SQL, il codice che usa i vecchi nomi causerà errori

## 📋 Checklist

- [ ] Backup database
- [ ] Esegui script SQL `admin/database/migrate_age_ranges.sql`
- [ ] Verifica che le colonne siano state create/rimosse correttamente
- [ ] Aggiorna `public/api/create-booking.php`
- [ ] Aggiorna `admin/api/insert_booking.php`
- [ ] Aggiorna `admin/models/BookingModel.php`
- [ ] Testa creazione nuova prenotazione
- [ ] Testa visualizzazione prenotazione esistente
- [ ] Verifica che i neonati vengano salvati e visualizzati correttamente

