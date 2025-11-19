<?php
/**
 * Not Found Handler
 * 
 * Questo file viene incluso quando una pagina non viene trovata
 * Reindirizza alla pagina 404 personalizzata
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';

// Imposta il codice di stato HTTP 404
http_response_code(404);

// Reindirizza alla pagina 404
header('Location: 404.php', true, 302);
exit;

