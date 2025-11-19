<?php
/**
 * API Endpoint - Get Users
 * Restituisce la lista degli utenti con paginazione e ricerca
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/users.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente è admin
require_admin_login();

// Imposta header JSON
header('Content-Type: application/json');

try {
    // Ottieni parametri dalla query string
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Validazione parametri
    if ($page < 1) $page = 1;
    if ($limit < 1 || $limit > 100) $limit = 20;
    
    // Ottieni utenti
    $result = get_users_paginated($page, $limit, $search);
    
    // Log della richiesta
    log_performance('api_get_users', 'success', json_encode([
        'page' => $page,
        'limit' => $limit,
        'search' => $search,
        'total_results' => $result['total']
    ]));
    
    // Restituisci risposta
    echo json_encode([
        'success' => true,
        'users' => $result['users'],
        'total' => $result['total'],
        'current_page' => $result['current_page'],
        'total_pages' => $result['total_pages'],
        'limit' => $result['limit']
    ]);
    
} catch (Exception $e) {
    // Log dell'errore
    log_system_error('api_error', 'Errore API get_users: ' . $e->getMessage(), $e->getTraceAsString());
    
    // Restituisci errore
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server',
        'error' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ]);
} 