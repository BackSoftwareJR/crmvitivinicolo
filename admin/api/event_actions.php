<?php
/**
 * API Event Actions - Gestisce le azioni sugli eventi
 */

// Abilita errori per debug
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disabilita output errori HTML
ini_set('output_buffering', 0); // Disabilita output buffering

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Imposta header JSON immediatamente
header('Content-Type: application/json');

try {
    // Carica le configurazioni
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore di configurazione: ' . $e->getMessage()]);
    exit;
}

// Verifica che non ci siano output prima del JSON
if (ob_get_length()) {
    ob_clean();
}

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    if (defined('SESSION_NAME')) {
        session_name(SESSION_NAME);
    }
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato - Effettua il login nella cantina']);
    exit;
}

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit;
}

// Wrapper globale per gestire errori
try {
    // Leggi input da POST (FormData) o JSON
    $input = [];
    
    if ($_SERVER['CONTENT_TYPE'] && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
        // Input JSON
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            throw new Exception('Dati JSON non validi');
        }
    } else {
        // Input FormData
        $input = $_POST;
    }
    
    $action = $input['action'] ?? '';
    $event_id = (int)($input['event_id'] ?? 0);
    
    if (!$event_id) {
        throw new Exception('ID evento mancante');
    }
    
    // Verifica che l'evento esista
    $sql_check = "SELECT id, title, is_hidden FROM events WHERE id = ?";
    $stmt = db_prepared_query($sql_check, 'i', [$event_id]);
    $result = $stmt->get_result();
    $event = $result->fetch_assoc();
    
    if (!$event) {
        throw new Exception('Evento non trovato');
    }
    
    $user_id = $_SESSION['cantina_user_id'];
    $user_name = $_SESSION['cantina_user_name'];
    
    switch ($action) {
        case 'hide':
            // Nascondi evento
            if ($event['is_hidden']) {
                throw new Exception('Evento già nascosto');
            }
            
            $sql_update = "UPDATE events SET is_hidden = 1, updated_at = NOW() WHERE id = ?";
            db_prepared_query($sql_update, 'i', [$event_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'event_hidden', ?, ?, ?, ?)";
            
            $details = "Evento #$event_id nascosto - " . $event['title'];
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'isss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            echo json_encode(['success' => true, 'message' => 'Evento nascosto']);
            break;
            
        case 'show':
            // Mostra evento
            if (!$event['is_hidden']) {
                throw new Exception('Evento già visibile');
            }
            
            $sql_update = "UPDATE events SET is_hidden = 0, updated_at = NOW() WHERE id = ?";
            db_prepared_query($sql_update, 'i', [$event_id]);
            
            // Log dell'azione
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'event_shown', ?, ?, ?, ?)";
            
            $details = "Evento #$event_id mostrato - " . $event['title'];
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'isss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
            
            echo json_encode(['success' => true, 'message' => 'Evento mostrato']);
            break;
            
        case 'delete_event':
            // Elimina evento
            try {
                require_once BASEPATH . '/admin/models/EventModel.php';
                
                // Verifica se ci sono prenotazioni
                $bookings_sql = "SELECT COUNT(*) as count FROM experience_bookings WHERE event_id = ?";
                $stmt = db_prepared_query($bookings_sql, 'i', [$event_id]);
                $result = $stmt->get_result();
                $bookings = $result->fetch_assoc();
            
            if ($bookings['count'] > 0) {
                // Se ci sono prenotazioni, disattiva solo l'evento
                $sql_update = "UPDATE events SET is_active = 0, updated_at = NOW() WHERE id = ?";
                db_prepared_query($sql_update, 'i', [$event_id]);
                
                // Log dell'azione (se la tabella esiste)
                try {
                    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                                VALUES (?, 'event_deactivated', ?, ?, ?, ?)";
                    
                    $details = "Evento #$event_id disattivato (ha prenotazioni) - " . $event['title'];
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                    
                    db_prepared_query($log_sql, 'isss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
                } catch (Exception $e) {
                    // Ignora errori di logging
                }
                
                echo json_encode(['success' => true, 'message' => 'Evento disattivato (ha prenotazioni esistenti)']);
            } else {
                // Elimina completamente l'evento
                // Elimina tag relationships (se la tabella esiste)
                try {
                    $delete_tags = "DELETE FROM event_tag_relationships WHERE event_id = ?";
                    db_prepared_query($delete_tags, 'i', [$event_id]);
                } catch (Exception $e) {
                    // Ignora se la tabella non esiste
                }
                
                // Elimina override (se la tabella esiste)
                try {
                    $delete_overrides = "DELETE FROM calendar_overrides WHERE event_id = ?";
                    db_prepared_query($delete_overrides, 'i', [$event_id]);
                } catch (Exception $e) {
                    // Ignora se la tabella non esiste
                }
                
                // Elimina evento
                $delete_event = "DELETE FROM events WHERE id = ?";
                db_prepared_query($delete_event, 'i', [$event_id]);
                
                // Log dell'azione (se la tabella esiste)
                try {
                    $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                                VALUES (?, 'event_deleted', ?, ?, ?, ?)";
                    
                    $details = "Evento #$event_id eliminato - " . $event['title'];
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                    
                    db_prepared_query($log_sql, 'isss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
                } catch (Exception $e) {
                    // Ignora errori di logging
                }
                
                echo json_encode(['success' => true, 'message' => 'Evento eliminato con successo']);
            }
            } catch (Exception $e) {
                throw new Exception('Errore eliminazione evento: ' . $e->getMessage());
            }
            break;
            
        default:
            throw new Exception('Azione non valida');
    }
    
} catch (Exception $e) {
    // Log dell'errore
    if (isset($user_id)) {
        try {
            $log_sql = "INSERT INTO system_logs (user_id, action, details, ip_address, user_agent, created_at) 
                        VALUES (?, 'event_action_error', ?, ?, ?, ?)";
            
            $details = "Errore azione evento: " . $e->getMessage();
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            
            db_prepared_query($log_sql, 'isss', [$user_id, $details, $ip_address, $user_agent, date('Y-m-d H:i:s')]);
        } catch (Exception $log_error) {
            // Ignora errori di logging
        }
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Error $e) {
    // Cattura errori fatali PHP
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore interno del server: ' . $e->getMessage()]);
} 