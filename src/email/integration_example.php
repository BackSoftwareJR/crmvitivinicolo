<?php
/**
 * Esempio Integrazione Sistema Email - Josetta Saffirio CRM
 * 
 * Questo file mostra come integrare il sistema email nelle diverse parti del CRM
 */

// Includi il sistema email
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/EmailManager.php';

// Inizializza il gestore email
$emailManager = new EmailManager();

// Simula dati utente (in produzione verrebbero dal database)
$userData = [
    'email' => 'jrovera05@gmail.com',
    'name' => 'Utente Test',
    'id' => 123
];

// Simula dati prenotazione (in produzione verrebbero dal database)
$bookingData = [
    'id' => 'BOOK-' . date('Ymd') . '-' . rand(1000, 9999),
    'event_title' => 'Degustazione Vini Premium',
    'booking_date' => date('Y-m-d', strtotime('+7 days')),
    'guests_count' => 4,
    'total_amount' => '240.00',
    'event_location' => 'Cantina Josetta Saffirio',
    'event_time' => '19:00',
    'user_name' => $userData['name']
];

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Esempio Integrazione Email - Josetta Saffirio</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #17a2b8; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; border: none; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        h1, h2, h3 { color: #333; }
        hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
        .code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Esempio Integrazione Sistema Email</h1>
        <div class="info">
            <strong>Destinatario di test:</strong> <?php echo $userData['email']; ?><br>
            <strong>Utente:</strong> <?php echo $userData['name']; ?><br>
            <strong>Data:</strong> <?php echo date('Y-m-d H:i:s'); ?>
        </div>

        <hr>

        <h2>📧 Test Invio Email</h2>
        
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <?php
            $action = $_POST['action'] ?? '';
            $result = null;
            
            switch ($action) {
                case 'welcome':
                    // Simula registrazione utente
                    $result = $emailManager->sendWelcomeEmail(
                        $userData['email'],
                        $userData['name'],
                        ['registration_date' => date('Y-m-d')]
                    );
                    break;
                    
                case 'booking':
                    // Simula conferma prenotazione
                    $result = $emailManager->sendBookingConfirmationEmail(
                        $userData['email'],
                        $bookingData
                    );
                    break;
                    
                case 'password_reset':
                    // Simula reset password
                    $resetToken = 'reset_' . uniqid();
                    $result = $emailManager->sendPasswordReset(
                        $userData['email'],
                        $resetToken,
                        $userData['name']
                    );
                    break;
                    
                case 'admin_notification':
                    // Simula notifica amministratore
                    $notificationData = [
                        'type' => 'Nuova Prenotazione',
                        'message' => 'È stata effettuata una nuova prenotazione',
                        'details' => [
                            'booking_id' => $bookingData['id'],
                            'user_name' => $userData['name'],
                            'amount' => $bookingData['total_amount']
                        ]
                    ];
                    
                    $result = $emailManager->sendAdminNotification(
                        'admin@josettasaffirio.com',
                        $notificationData
                    );
                    break;
            }
            
            if ($result): ?>
                <div class="<?php echo $result['success'] ? 'success' : 'error'; ?>">
                    <h3><?php echo $result['success'] ? '✅ Email Inviata' : '❌ Errore Invio'; ?></h3>
                    <p><strong>ID Email:</strong> <?php echo $result['email_id']; ?></p>
                    <p><strong>Tempo di invio:</strong> <?php echo $result['send_time']; ?> secondi</p>
                    <?php if (!$result['success']): ?>
                        <p><strong>Errore:</strong> <?php echo $result['error']; ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <h3>🎯 Test Email di Benvenuto</h3>
        <p>Simula l'invio di email di benvenuto dopo la registrazione di un utente.</p>
        <form method="POST">
            <input type="hidden" name="action" value="welcome">
            <button type="submit" class="btn btn-success">📧 Invia Email Benvenuto</button>
        </form>

        <hr>

        <h3>📅 Test Conferma Prenotazione</h3>
        <p>Simula l'invio di conferma prenotazione quando un utente prenota un evento.</p>
        <div class="code">
            <strong>Dettagli Prenotazione:</strong><br>
            ID: <?php echo $bookingData['id']; ?><br>
            Evento: <?php echo $bookingData['event_title']; ?><br>
            Data: <?php echo $bookingData['booking_date']; ?><br>
            Ospiti: <?php echo $bookingData['guests_count']; ?><br>
            Importo: €<?php echo $bookingData['total_amount']; ?>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="booking">
            <button type="submit" class="btn btn-success">📅 Invia Conferma Prenotazione</button>
        </form>

        <hr>

        <h3>🔐 Test Reset Password</h3>
        <p>Simula l'invio di email per il reset della password.</p>
        <form method="POST">
            <input type="hidden" name="action" value="password_reset">
            <button type="submit" class="btn btn-warning">🔐 Invia Reset Password</button>
        </form>

        <hr>

        <h3>📢 Test Notifica Amministratore</h3>
        <p>Simula l'invio di notifica all'amministratore per nuove prenotazioni.</p>
        <form method="POST">
            <input type="hidden" name="action" value="admin_notification">
            <button type="submit" class="btn btn-warning">📢 Invia Notifica Admin</button>
        </form>

        <hr>

        <h2>💻 Codice di Integrazione</h2>
        
        <h3>1. Includi il Sistema Email</h3>
        <div class="code">
require_once __DIR__ . '/src/email/config.php';
require_once __DIR__ . '/src/email/EmailManager.php';

$emailManager = new EmailManager();
        </div>

        <h3>2. Email di Benvenuto (Registrazione)</h3>
        <div class="code">
// Dopo registrazione utente
$result = $emailManager->sendWelcomeEmail(
    $userEmail,
    $userName,
    ['registration_date' => date('Y-m-d')]
);

if ($result['success']) {
    // Utente registrato con successo
    $_SESSION['message'] = 'Registrazione completata! Controlla la tua email.';
} else {
    // Errore invio email
    error_log('Errore invio email benvenuto: ' . $result['error']);
}
        </div>

        <h3>3. Conferma Prenotazione (Calendario)</h3>
        <div class="code">
// Dopo creazione prenotazione nel calendario
$bookingData = [
    'id' => $bookingId,
    'event_title' => $eventTitle,
    'booking_date' => $bookingDate,
    'guests_count' => $guestsCount,
    'total_amount' => $totalAmount,
    'event_location' => $eventLocation,
    'event_time' => $eventTime,
    'user_name' => $userName
];

$result = $emailManager->sendBookingConfirmationEmail(
    $userEmail,
    $bookingData
);
        </div>

        <h3>4. Reset Password (Login)</h3>
        <div class="code">
// Quando utente richiede reset password
$resetToken = generateResetToken(); // Funzione per generare token
$result = $emailManager->sendPasswordReset(
    $userEmail,
    $resetToken,
    $userName
);
        </div>

        <hr>

        <div class="info">
            <h3>📋 Prossimi Passi</h3>
            <ol>
                <li><strong>Integra nel login:</strong> Aggiungi email di benvenuto al primo accesso</li>
                <li><strong>Integra nel calendario:</strong> Aggiungi conferma prenotazione</li>
                <li><strong>Integra nel reset password:</strong> Aggiungi email reset</li>
                <li><strong>Monitora i log:</strong> Controlla <code>src/email/logs/</code></li>
                <li><strong>Configura cron job:</strong> Per pulizia automatica</li>
            </ol>
        </div>

        <hr>

        <div style="text-align: center; margin-top: 20px;">
            <a href="test_simple.php" class="btn">🧪 Test Sistema</a>
            <a href="integration_guide.md" class="btn">📖 Guida Completa</a>
            <a href="../" class="btn">🏠 Torna al CRM</a>
        </div>
    </div>
</body>
</html> 