<?php
/**
 * Wizard Modifica Evento - Entry Point
 * Gestisce la modifica degli eventi esistenti
 */

// Inizializzazione
session_start();
require_once 'EditController.php';

try {
    // Verifica che l'ID evento sia presente
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception('ID evento non specificato');
    }
    
    $event_id = (int)$_GET['id'];
    $controller = new EditController($event_id);
    
    // Gestione richieste AJAX
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Disabilita visualizzazione errori per evitare HTML nella risposta JSON
        ini_set('display_errors', 0);
        ini_set('display_startup_errors', 0);
        error_reporting(E_ALL);
        
        // Avvia output buffering
        ob_start();
        
        try {
            $result = $controller->handleAjaxRequest();
            
            // Pulisci qualsiasi output non desiderato
            $output = ob_get_clean();
            
            // Se c'è output non desiderato, loggalo
            if (!empty($output)) {
                error_log("WIZARD: Output non desiderato prima della risposta JSON: " . substr($output, 0, 500));
            }
            
            // Invia risposta JSON
            header('Content-Type: application/json; charset=utf-8');
            $json_response = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            
            if ($json_response === false) {
                error_log("WIZARD: Errore JSON encoding: " . json_last_error_msg());
                error_log("WIZARD: Dati da encodare: " . print_r($result, true));
                throw new Exception('Errore nella codifica JSON: ' . json_last_error_msg());
            }
            
            echo $json_response;
            exit;
            
        } catch (Exception $e) {
            // Pulisci output buffer in caso di errore
            ob_end_clean();
            
            // Log dell'errore
            error_log("WIZARD AJAX ERROR: " . $e->getMessage());
            error_log("WIZARD AJAX TRACE: " . $e->getTraceAsString());
            
            // Risposta di errore JSON
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false, 
                'error' => 'Errore interno del server: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    
    // Renderizza pagina di modifica
    $controller->renderEditPage();
    
} catch (Exception $e) {
    // Log errore
    error_log('Edit Wizard Error: ' . $e->getMessage());
    
    // Mostra errore user-friendly
    echo '<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Errore - Modifica Evento</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md max-w-md w-full">
        <div class="text-center">
            <div class="text-red-500 text-6xl mb-4">⚠️</div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Errore del Sistema</h1>
            <p class="text-gray-600 mb-4">
                ' . htmlspecialchars($e->getMessage()) . '
            </p>
            <a href="../calendar.php" class="bg-purple-700 hover:bg-purple-800 text-white px-6 py-2 rounded">
                Torna al Calendario
            </a>
        </div>
    </div>
</body>
</html>';
} 