<?php
/**
 * Wine Club Shop Orders - Gestione Ordini Wine Club Shop
 * Reindirizza alla pagina di gestione ordini
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

// Inizializza $pending_orders per evitare errori
$pending_orders = 0;
try {
    $pending_orders = db_fetch_assoc("SELECT COUNT(*) as count FROM wine_club_orders WHERE status = 'pending'")['count'] ?? 0;
} catch (Exception $e) {
    $pending_orders = 0;
}

// Reindirizza alla pagina di gestione ordini
header('Location: wine-club-orders-management.php');
exit;
?>

