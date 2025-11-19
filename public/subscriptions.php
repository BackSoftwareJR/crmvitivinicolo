<?php
/**
 * CRM Viti - Wine Club Subscriptions
 * 
 * Redirect alla pagina corretta degli abbonamenti
 */

// Inizializza la sessione se necessario
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Costruisce l'URL di destinazione con eventuali parametri
$destination = 'wine-club-subscriptions.php';
if (isset($_GET['type'])) {
    $destination .= '?type=' . urlencode($_GET['type']);
}

// Reindirizza alla pagina corretta
header('Location: ' . $destination);
exit;
