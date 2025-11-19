<?php
/**
 * CRM Viti - Cancella Prenotazione Esperienza
 * 
 * Gestisce la cancellazione delle prenotazioni di esperienze
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';
require_once BASEPATH . '/src/experiences.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione
require_login('login.php');
$current_user = get_current_user_data();
$user_id = $current_user['id'];

// Verifica se è stata richiesta una cancellazione
if (isset($_POST['cancel_booking']) && isset($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    
    // Ottieni i dettagli della prenotazione
    $booking = get_user_experience_booking($booking_id, $user_id);
    
    if (!$booking) {
        $_SESSION['error'] = 'Prenotazione non trovata o non autorizzata.';
        header('Location: my-experiences.php');
        exit;
    }
    
    // Verifica se la data è futura
    $booking_datetime = $booking['booking_date'] . ' ' . $booking['booking_time'];
    $booking_timestamp = strtotime($booking_datetime);
    $current_time = time();
    $min_cancel_time = $current_time + (24 * 60 * 60); // 24 ore da ora
    
    // Determina il tipo di cancellazione
    $is_full_refund = $booking_timestamp > $min_cancel_time;
    $refund_percentage = $is_full_refund ? 100 : 50;
    
    // Aggiorna lo stato a cancelled
    $update_data = [
        'status' => 'cancelled',
        'updated_at' => date('Y-m-d H:i:s'),
        'notes' => ($booking['notes'] ? $booking['notes'] . "\n\n" : '') . 
                  "Cancellazione richiesta il " . date('d/m/Y H:i') . 
                  ". Rimborso del " . $refund_percentage . "% approvato."
    ];
    
    $result = db_update('experience_bookings', $update_data, 'id = ? AND user_id = ?', 'ii', [$booking_id, $user_id]);
    
    if ($result) {
        $_SESSION['success'] = 'Prenotazione cancellata con successo. ' . 
                              ($is_full_refund ? 
                               'Il rimborso completo sarà elaborato entro 5-7 giorni lavorativi.' : 
                               'Il rimborso del 50% sarà elaborato entro 5-7 giorni lavorativi.');
    } else {
        $_SESSION['error'] = 'Impossibile cancellare la prenotazione. Si prega di contattare il supporto.';
    }
    
    header('Location: my-experiences.php');
    exit;
} else {
    // Accesso diretto non consentito
    header('Location: dashboard.php');
    exit;
}
?>