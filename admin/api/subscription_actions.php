<?php
/**
 * API Subscription Actions - Gestisce le azioni sulle richieste di abbonamento
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/subscriptions.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    header('Location: ../cantina_login.php');
    exit;
}

// Gestisce azioni POST (approva/elimina)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subscription_id = isset($_POST['subscription_id']) ? (int)$_POST['subscription_id'] : 0;
    $action = $_POST['action'] ?? '';
    
    if (!$subscription_id) {
        header('Location: ../gestione-abbonamenti.php?error=ID abbonamento non valido');
        exit;
    }
    
    // Ottiene l'abbonamento
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        header('Location: ../gestione-abbonamenti.php?error=Abbonamento non trovato');
        exit;
    }
    
    $redirect_url = '../gestione-abbonamenti.php';
    
    try {
        switch ($action) {
            case 'approve':
                // Approva la richiesta
                $update_data = [
                    'approval_status' => 'approved',
                    'approved_by' => $_SESSION['cantina_user_id'],
                    'approved_at' => date('Y-m-d H:i:s'),
                    'status' => 'active', // Attiva automaticamente l'abbonamento
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                if (update_subscription($subscription_id, $update_data)) {
                    // TODO: Invia email di conferma all'utente
                    // send_subscription_approved_email($subscription);
                    
                    header('Location: ' . $redirect_url . '?message=Abbonamento approvato con successo');
                } else {
                    header('Location: ' . $redirect_url . '?error=Errore durante l\'approvazione');
                }
                exit;
                
            case 'reject':
                // Rifiuta la richiesta
                $rejection_reason = $_POST['rejection_reason'] ?? 'Rifiutato dall\'amministratore';
                
                $update_data = [
                    'approval_status' => 'rejected',
                    'rejected_at' => date('Y-m-d H:i:s'),
                    'rejection_reason' => $rejection_reason,
                    'status' => 'cancelled',
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                if (update_subscription($subscription_id, $update_data)) {
                    // TODO: Invia email di rifiuto all'utente
                    // send_subscription_rejected_email($subscription, $rejection_reason);
                    
                    header('Location: ' . $redirect_url . '?message=Abbonamento rifiutato');
                } else {
                    header('Location: ' . $redirect_url . '?error=Errore durante il rifiuto');
                }
                exit;
                
            case 'delete':
                // Elimina la richiesta
                if (delete_subscription($subscription_id)) {
                    header('Location: ' . $redirect_url . '?message=Abbonamento eliminato con successo');
                } else {
                    header('Location: ' . $redirect_url . '?error=Errore durante l\'eliminazione');
                }
                exit;
                
            case 'cancel':
                // Annulla abbonamento (mantiene storico ma lo rende non attivo)
                $reason = $_POST['reason'] ?? '';
                
                $update_data = [
                    'status' => 'cancelled',
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                if (!empty($reason)) {
                    $current_notes = $subscription['notes'] ?? '';
                    $update_data['notes'] = $current_notes . "\n\n[Annullato il " . date('d/m/Y H:i') . "] Motivo: " . $reason;
                }
                
                if (update_subscription($subscription_id, $update_data)) {
                    header('Location: ' . $redirect_url . '?message=Abbonamento annullato con successo');
                } else {
                    header('Location: ' . $redirect_url . '?error=Errore durante l\'annullamento');
                }
                exit;
                
            default:
                header('Location: ' . $redirect_url . '?error=Azione non valida');
                exit;
        }
    } catch (Exception $e) {
        header('Location: ' . $redirect_url . '?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Se non è POST, redirect
header('Location: ../gestione-abbonamenti.php');
exit;

