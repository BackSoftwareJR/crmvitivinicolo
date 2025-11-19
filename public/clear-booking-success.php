<?php
/**
 * Clear Booking Success
 * 
 * Rimuove i dati di successo della prenotazione dalla sessione
 */

define('BASEPATH', dirname(__DIR__));
require_once BASEPATH . '/src/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Rimuovi i dati di successo dalla sessione
if (isset($_SESSION['booking_success'])) {
    unset($_SESSION['booking_success']);
}

// Risposta JSON
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?> 