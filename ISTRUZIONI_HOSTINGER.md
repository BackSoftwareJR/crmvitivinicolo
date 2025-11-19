# 🚀 Guida Pubblicazione CRM Viti su Hostinger

## 📋 Prerequisiti
- Account Hostinger attivo
- Database MySQL creato su Hostinger
- Accesso FTP/File Manager

## 🗃️ Configurazione Database

### Credenziali Database (GIÀ CONFIGURATE)
```
Host: localhost
Database: u589701076_js
Utente: u589701076_saffirio
Password: cukP-NJ*2amw*HJ
```

## 📂 Upload dei File

### 1. Carica tutti i file nella directory principale del tuo dominio
- Carica tutti i file e cartelle di questo progetto
- Mantieni la struttura delle cartelle

### 2. Struttura finale su Hostinger:
```
public_html/
├── .htaccess
├── index.php
├── src/
├── public/
└── ISTRUZIONI_HOSTINGER.md (puoi eliminare dopo)
```

## 🛠️ Configurazione

### 1. Aggiorna URL nel file di configurazione
Modifica il file `src/config-hostinger.php` e cambia:
```php
define('BASE_URL', 'https://tuodominio.hostinger.it');
```
con il tuo dominio effettivo, ad esempio:
```php
define('BASE_URL', 'https://iltuosito.com');
```

### 2. Importa il Database
1. Accedi al pannello di controllo Hostinger
2. Vai su Database → phpMyAdmin  
3. Seleziona il database `u589701076_js`
4. Importa il file SQL del database che hai esportato dal tuo XAMPP locale

### 3. Crea le cartelle necessarie
Assicurati che esistano queste cartelle con permessi di scrittura:
```
public_html/public/uploads/
public_html/logs/
```

### 4. Impostazioni permessi
Imposta i permessi delle cartelle:
- `public/uploads/` → 755 o 777
- `logs/` → 755 o 777

## 🔧 Configurazione Email (Opzionale)

Per configurare l'invio email, modifica in `src/config-hostinger.php`:
```php
define('MAIL_FROM', 'tuoemail@tuodominio.com');
define('MAIL_USERNAME', 'tuoemail@tuodominio.com');
define('MAIL_PASSWORD', 'tuaPasswordEmail');
```

## ✅ Test Finale

1. Visita il tuo sito: `https://tuodominio.com`
2. Verifica che il redirect a `/public/` funzioni
3. Testa il login e la registrazione
4. Verifica le prenotazioni

## 🔒 Sicurezza

Il progetto include:
- ✅ File di configurazione protetti da `.htaccess`
- ✅ Debug mode disabilitato in produzione  
- ✅ Headers di sicurezza configurati
- ✅ File SQL e di test rimossi
- ✅ Rilevamento automatico ambiente Hostinger

## 🆘 Risoluzione Problemi

### Errore di connessione database:
- Verifica le credenziali nel file `config-hostinger.php`
- Controlla che il database sia stato creato

### Errore 500:
- Controlla i log degli errori nel pannello Hostinger
- Verifica i permessi delle cartelle

### Pagina bianca:
- Abilita temporaneamente `DEBUG_MODE = true` in `config-hostinger.php`
- Controlla i log di PHP

## 📝 Note Importanti

1. **Backup**: Fai sempre un backup prima di modifiche importanti
2. **SSL**: Assicurati che il certificato SSL sia attivo su Hostinger
3. **Cache**: Potrebbe essere necessario svuotare la cache dopo le modifiche
4. **File rimossi**: Sono stati eliminati tutti i file di test e SQL dal progetto

## 📞 Supporto

In caso di problemi:
1. Controlla i log errori su Hostinger
2. Verifica la configurazione del database
3. Testa la connettività

---

**Configurazione completata automaticamente per Hostinger! ✨** 