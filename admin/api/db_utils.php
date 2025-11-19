<?php
/**
 * Database Utilities - Admin API
 * 
 * Funzioni condivise per la gestione del database nelle API admin
 */

require_once '../config.php';
require_once '../../src/db.php';

/**
 * Ottiene connessione PDO
 */
function getPDOConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            error_log("Errore connessione PDO: " . $e->getMessage());
            throw new Exception('Errore connessione database: ' . $e->getMessage());
        }
    }
    
    return $pdo;
}

/**
 * Valida e sanitizza un ID numerico
 */
function validateId($id, $field_name = 'ID') {
    $id = (int)$id;
    if ($id <= 0) {
        throw new Exception("$field_name non valido");
    }
    return $id;
}

/**
 * Valida dati JSON di input
 */
function validateJsonInput() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati JSON non validi');
    }
    
    return $input;
}

/**
 * Log delle operazioni API
 */
function logApiOperation($operation, $data = []) {
    $log_data = [
        'timestamp' => date('Y-m-d H:i:s'),
        'operation' => $operation,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'data' => $data
    ];
    
    error_log("API Operation: " . json_encode($log_data));
}

/**
 * Risposta JSON standardizzata
 */
function sendJsonResponse($success, $data = [], $status_code = 200) {
    http_response_code($status_code);
    echo json_encode([
        'success' => $success,
        'timestamp' => date('Y-m-d H:i:s'),
        ...$data
    ]);
    exit;
}

/**
 * Gestione errori standardizzata
 */
function handleApiError($e, $operation = 'Unknown') {
    error_log("API Error [$operation]: " . $e->getMessage());
    
    sendJsonResponse(false, [
        'error' => $e->getMessage(),
        'operation' => $operation
    ], 400);
}
?> 