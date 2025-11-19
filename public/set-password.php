<?php
/**
 * CRM Viti - Imposta Password
 * 
 * Permette ai nuovi utenti di impostare una password dopo la prenotazione
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index_esperienze.php');
    exit;
}

try {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $booking_number = trim($_POST['booking_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validazione
    if (!$user_id || !$booking_number || !$password || !$confirm_password) {
        $_SESSION['error'] = 'Tutti i campi sono obbligatori.';
        header('Location: conferma-prenotazione.php');
        exit;
    }
    
    if ($password !== $confirm_password) {
        $_SESSION['error'] = 'Le password non coincidono.';
        header('Location: conferma-prenotazione.php');
        exit;
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error'] = 'La password deve essere di almeno 6 caratteri.';
        header('Location: conferma-prenotazione.php');
        exit;
    }
    
    // Verifica che l'utente esista e non abbia già una password
    $user_sql = "SELECT id, email, password FROM users WHERE id = " . (int)$user_id;
    $user = db_fetch_assoc($user_sql);
    
    if (!$user) {
        $_SESSION['error'] = 'Utente non trovato.';
        header('Location: index_esperienze.php');
        exit;
    }
    
    if (!empty($user['password'])) {
        $_SESSION['error'] = 'L\'utente ha già una password impostata.';
        header('Location: login.php');
        exit;
    }
    
    // Verifica che esista una prenotazione con quel numero per questo utente
    $booking_sql = "SELECT id FROM experience_bookings WHERE booking_number = '" . db_escape($booking_number) . "' AND user_id = " . (int)$user_id;
    $booking = db_fetch_assoc($booking_sql);
    
    if (!$booking) {
        $_SESSION['error'] = 'Prenotazione non trovata.';
        header('Location: index_esperienze.php');
        exit;
    }
    
    // Hash della password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Aggiorna la password dell'utente
    $update_data = [
        'password' => $hashed_password
    ];
    
    $result = db_update('users', $update_data, 'id = ?', 'i', [$user_id]);
    
    if (!$result) {
        $_SESSION['error'] = 'Errore nell\'aggiornamento della password.';
        header('Location: conferma-prenotazione.php');
        exit;
    }
    
    // Login automatico
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['logged_in'] = true;
    $_SESSION['success'] = 'Password impostata con successo! Benvenuto nella tua area personale.';
    
    error_log("Password impostata per utente ID: $user_id");
    
    // Redirect alla dashboard
    header('Location: dashboard.php');
    exit;
    
} catch (Exception $e) {
    error_log('Errore impostazione password: ' . $e->getMessage());
    $_SESSION['error'] = 'Si è verificato un errore. Riprova più tardi.';
    header('Location: index_esperienze.php');
    exit;
}
?> 