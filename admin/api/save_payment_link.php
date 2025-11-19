<?php
/**
 * API Save Payment Link - Salva link di pagamento e invia email
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__, 2));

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
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit;
}

// Disabilita completamente la visualizzazione degli errori per non inquinare il JSON
ini_set('display_errors', 0);
ini_set('log_errors', 1);
// Riduce i warning deprecation (ma li logga comunque)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

// Imposta header JSON PRIMA di qualsiasi output
header('Content-Type: application/json; charset=UTF-8');

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

try {
    // Leggi input JSON o POST data
    $raw_input = file_get_contents('php://input');
    $input = json_decode($raw_input, true);
    
    // Log per debug
    error_log("Payment Link API - Raw input: " . substr($raw_input, 0, 500));
    
    if (!$input || json_last_error() !== JSON_ERROR_NONE) {
        // Se non è JSON valido, prova POST
        if (!empty($_POST)) {
            $input = $_POST;
            error_log("Payment Link API - Using POST data instead");
        } else {
            error_log("Payment Link API - JSON Error: " . json_last_error_msg());
            throw new Exception('Nessun dato ricevuto o formato non valido: ' . json_last_error_msg());
        }
    }
    
    error_log("Payment Link API - Parsed input: " . print_r($input, true));
    
    if (!$input || !isset($input['action'])) {
        // Se non c'è action, assume salvataggio nuovo link
        $input['action'] = 'save_link';
    }
    
    $action = $input['action'];
    $subscription_id = isset($input['subscription_id']) ? (int)$input['subscription_id'] : 0;
    
    if ($subscription_id <= 0) {
        throw new Exception('ID abbonamento non valido');
    }
    
    // Ottiene i dettagli dell'abbonamento
    $subscription = get_subscription($subscription_id);
    if (!$subscription) {
        throw new Exception('Abbonamento non trovato');
    }
    
    // Ottiene i dettagli utente
    $user = db_fetch_assoc("SELECT * FROM users WHERE id = " . (int)$subscription['user_id']);
    if (!$user) {
        throw new Exception('Utente non trovato');
    }
    
    $email_sent = false;
    
    switch ($action) {
        case 'save_link':
            // Validazione input
            if (!isset($input['payment_link_url']) || empty($input['payment_link_url'])) {
                throw new Exception('Link di pagamento richiesto');
            }
            
            $payment_link_url = filter_var($input['payment_link_url'], FILTER_SANITIZE_URL);
            if (!filter_var($payment_link_url, FILTER_VALIDATE_URL)) {
                throw new Exception('Link di pagamento non valido');
            }
            
            // Prepara i dati per l'update
            $update_data = [
                'payment_link_url' => $payment_link_url,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Data scadenza (opzionale)
            if (isset($input['payment_link_expires_at']) && !empty($input['payment_link_expires_at'])) {
                $expires_at = date('Y-m-d H:i:s', strtotime($input['payment_link_expires_at']));
                $update_data['payment_link_expires_at'] = $expires_at;
            }
            
            // Salva il link
            error_log("Payment Link API - Update data: " . print_r($update_data, true));
            $update_result = update_subscription($subscription_id, $update_data);
            error_log("Payment Link API - Update result: " . var_export($update_result, true));
            
            if (!$update_result) {
                // Verifica se esiste l'abbonamento
                $check_sub = get_subscription($subscription_id);
                if (!$check_sub) {
                    throw new Exception('Abbonamento non trovato durante l\'aggiornamento');
                }
                
                // Verifica se le colonne esistono nella tabella
                global $db;
                $columns_check = db_fetch_all("SHOW COLUMNS FROM subscriptions WHERE Field IN ('payment_link_url', 'payment_link_expires_at')");
                if (empty($columns_check)) {
                    throw new Exception('Le colonne payment_link_url e payment_link_expires_at non esistono nella tabella. Esegui prima lo script SQL di migrazione.');
                }
                
                throw new Exception('Errore durante il salvataggio del link. Controlla i log per dettagli.');
            }
            
            // Invia email se richiesto
            if (isset($input['send_email']) && $input['send_email'] != '0' && $input['send_email'] != false) {
                $email_sent = send_payment_link_email($user['email'], $user['first_name'], $subscription, $payment_link_url);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Link di pagamento salvato con successo',
                'email_sent' => $email_sent
            ]);
            break;
            
        case 'resend_email':
            // Re-invia email con il link esistente
            if (empty($subscription['payment_link_url'])) {
                throw new Exception('Nessun link di pagamento presente per questo abbonamento');
            }
            
            $email_sent = send_payment_link_email(
                $user['email'], 
                $user['first_name'], 
                $subscription, 
                $subscription['payment_link_url']
            );
            
            echo json_encode([
                'success' => true,
                'message' => 'Email inviata con successo',
                'email_sent' => $email_sent
            ]);
            break;
            
        case 'remove_link':
            // Rimuove il link di pagamento
            $update_data = [
                'payment_link_url' => NULL,
                'payment_link_expires_at' => NULL,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if (!update_subscription($subscription_id, $update_data)) {
                throw new Exception('Errore durante la rimozione del link');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Link di pagamento rimosso con successo'
            ]);
            break;
            
        default:
            throw new Exception('Azione non valida');
    }

} catch (Exception $e) {
    error_log("Payment Link Error: " . $e->getMessage());
    error_log("Payment Link Error Trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    // Assicurati che l'output sia JSON valido
    $error_response = [
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ];
    
    // In modalità debug, aggiungi più dettagli
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        $error_response['trace'] = $e->getTraceAsString();
    }
    
    echo json_encode($error_response);
    exit;
} catch (Error $e) {
    // Cattura anche Error (fatal errors in PHP 7+)
    error_log("Payment Link Fatal Error: " . $e->getMessage());
    error_log("Payment Link Fatal Error Trace: " . $e->getTraceAsString());
    http_response_code(500);
    
    echo json_encode([
        'success' => false,
        'message' => 'Errore interno del server: ' . $e->getMessage()
    ]);
    exit;
}

/**
 * Invia email con link di pagamento
 */
function send_payment_link_email($user_email, $user_name, $subscription, $payment_link) {
    try {
        // Carica EmailManager se disponibile
        if (file_exists(BASEPATH . '/src/email/EmailManager.php')) {
            require_once BASEPATH . '/src/email/EmailManager.php';
            
            $emailManager = new EmailManager();
            
            // Usa il nuovo metodo dedicato agli abbonamenti
            $emailResult = $emailManager->sendSubscriptionPaymentEmail(
                $user_email,
                $user_name,
                $subscription,
                $payment_link
            );
            
            if (!$emailResult['success']) {
                // Fallback: invia email semplice via mail()
                return send_simple_payment_email($user_email, $user_name, $subscription, $payment_link);
            }
            
            return true;
            
        } else {
            // Fallback: invia email semplice
            return send_simple_payment_email($user_email, $user_name, $subscription, $payment_link);
        }
        
    } catch (Exception $e) {
        error_log("Email Payment Link Error: " . $e->getMessage());
        // Fallback: invia email semplice
        return send_simple_payment_email($user_email, $user_name, $subscription, $payment_link);
    }
}

/**
 * Invia email semplice via mail() come fallback
 */
function send_simple_payment_email($user_email, $user_name, $subscription, $payment_link) {
    try {
        $subject = 'Link di Pagamento - Abbonamento ' . $subscription['subscription_number'];
        
        $message = "Ciao {$user_name},\n\n";
        $message .= "Ti inviamo il link per completare il pagamento del tuo abbonamento.\n\n";
        $message .= "Numero Abbonamento: {$subscription['subscription_number']}\n";
        $message .= "Tipo: " . ($subscription['type'] === 'box_12' ? 'Box 12 bottiglie' : 'Box 6 bottiglie') . "\n";
        $message .= "Importo: €" . number_format($subscription['price'], 2, ',', '.') . "\n\n";
        $message .= "Link di Pagamento:\n{$payment_link}\n\n";
        
        if (!empty($subscription['payment_link_expires_at'])) {
            $expiry = date('d/m/Y H:i', strtotime($subscription['payment_link_expires_at']));
            $message .= "Il link scadrà il: {$expiry}\n\n";
        }
        
        $message .= "Puoi gestire il tuo abbonamento qui: " . BASE_URL . "/my-subscription.php\n\n";
        $message .= "Grazie,\nIl team Josetta Saffirio";
        
        $headers = "From: " . APP_NAME . " <" . (defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'noreply@josettasaffirio.it') . ">\r\n";
        $headers .= "Reply-To: " . (defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'info@josettasaffirio.it') . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        return mail($user_email, $subject, $message, $headers);
        
    } catch (Exception $e) {
        error_log("Simple Email Error: " . $e->getMessage());
        return false;
    }
}
?>

