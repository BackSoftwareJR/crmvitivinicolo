<?php
/**
 * CRM Viti - Handler AJAX per la registrazione a step
 * 
 * Gestisce le richieste AJAX per salvare i dati di registrazione in sessione
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Inizializza l'array di risposta
$response = [
    'success' => false,
    'message' => ''
];

// Gestisce solo richieste POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifica che l'azione sia corretta
    if (isset($_POST['action']) && $_POST['action'] === 'save_register_data') {
        
        // Inizializza l'array in sessione se non esiste
        if (!isset($_SESSION['register_data'])) {
            $_SESSION['register_data'] = [];
        }
        
        // Salva tutti i dati del form in sessione
        foreach ($_POST as $key => $value) {
            // Ignora campi speciali
            if ($key !== 'action' && $key !== 'current_step') {
                $_SESSION['register_data'][$key] = trim($value);
            }
        }
        
        // Salva anche l'ultimo step visitato
        if (isset($_POST['current_step'])) {
            $_SESSION['register_current_step'] = (int)$_POST['current_step'];
        }
        
        $response['success'] = true;
        $response['message'] = 'Dati salvati con successo';
    } else {
        $response['message'] = 'Azione non valida';
    }
} else {
    $response['message'] = 'Metodo di richiesta non valido';
}

// Imposta l'header per JSON e invia la risposta
header('Content-Type: application/json');
echo json_encode($response);
exit;
