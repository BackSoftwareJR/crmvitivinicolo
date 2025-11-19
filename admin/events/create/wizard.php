<?php
/**
 * Wizard Crea Evento - Entry Point
 * Replica esatta del gestionale esistente
 */

// Inizializzazione
session_start();
require_once 'WizardController.php';

try {
    $wizard = new WizardController();
    
    // Gestione richieste AJAX e GET per il draft
    if ($_SERVER['REQUEST_METHOD'] === 'POST' || (isset($_GET['action']) && $_GET['action'] === 'get_draft')) {
        // Pulisci output buffer per evitare interferenze
        ob_clean();
        
        $action = $_POST['action'] ?? '';
        
        // Aggiungi error reporting per debug ma non mostrare errori nell'output
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            error_reporting(E_ALL);
            ini_set('display_errors', 0); // Non mostrare nell'output per non compromettere JSON
            ini_set('log_errors', 1);
        }
        
        switch ($action) {
            case 'get_draft':
                // Restituisce il draft corrente
                $draft = $wizard->loadDraft();
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'draft' => $draft]);
                exit;
                
            case 'save_step':
                $step = (int)($_POST['step'] ?? 1);
                $dataJson = $_POST['data'] ?? '{}';
                $data = json_decode($dataJson, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Dati non validi: ' . json_last_error_msg()]);
                    exit;
                }
                
                $data = $data ?: [];
                $result = $wizard->saveDraft($step, $data);
                
                // Assicurati che non ci sia output precedente
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode($result);
                exit;
                
            case 'finalize_event':
                // Per finalizeEvent gestiamo anche file upload
                $result = $wizard->finalizeEvent();
                
                // Assicurati che non ci sia output precedente
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode($result);
                exit;
                
            default:
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Azione non riconosciuta']);
                exit;
        }
    }
    
    // Renderizza wizard
    $wizard->renderWizard();
    
} catch (Exception $e) {
    // Log errore
    error_log('Wizard Error: ' . $e->getMessage());
    
    // Mostra errore user-friendly
    echo '<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Errore - Wizard Eventi</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-md max-w-md w-full">
        <div class="text-center">
            <div class="text-red-500 text-6xl mb-4">⚠️</div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Errore del Sistema</h1>
            <p class="text-gray-600 mb-4">
                Si è verificato un errore imprevisto. Per favore riprova più tardi.
            </p>
            <a href="../calendar.php" class="bg-purple-700 hover:bg-purple-800 text-white px-6 py-2 rounded">
                Torna al Calendario
            </a>
        </div>
    </div>
</body>
</html>';
} 