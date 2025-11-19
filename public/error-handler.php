<?php
/**
 * Error Handler - Gestisce le richieste non trovate
 * 
 * Questo file viene chiamato quando una pagina non viene trovata
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';

// Determina il tipo di errore
$error_code = http_response_code();
if ($error_code === false || $error_code === 200) {
    $error_code = 404;
}

// Reindirizza alla pagina di errore appropriata
if ($error_code === 404) {
    header('Location: /public/404.php', true, 302);
    exit;
} elseif ($error_code >= 500) {
    header('Location: /public/500.php', true, 302);
    exit;
} else {
    header('Location: /public/404.php', true, 302);
    exit;
}

