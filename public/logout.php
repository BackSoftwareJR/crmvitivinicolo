<?php
/**
 * Logout Page
 * 
 * Effettua il logout dell'utente e reindirizza alla pagina di login
 */

// Definizione del percorso base
define('BASEPATH', dirname(__DIR__));

// Include i file necessari
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/auth.php';

// Effettua il logout
logout_user(true); // Reindirizza automaticamente alla pagina di login

// Nel caso in cui il reindirizzamento non funzioni
header('Location: ' . BASE_URL . '/login.php');
exit;
