<?php
/**
 * API - Delete User
 * Elimina un utente dal sistema
 */

// Definisce il percorso base
define('BASEPATH', dirname(dirname(__DIR__)));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione cantina
if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Non autorizzato. Devi essere autenticato per eliminare utenti.'
    ]);
    exit;
}

header('Content-Type: application/json');

// Leggi input JSON
$input = json_decode(file_get_contents('php://input'), true);
$user_id = (int)($input['user_id'] ?? 0);

if ($user_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID utente non valido'
    ]);
    exit;
}

$log_file = dirname(__DIR__) . '/logs/delete_user_debug.log';

try {
    error_log("=== DELETE USER START ===\n", 3, $log_file);
    error_log("User ID: $user_id\n", 3, $log_file);
    error_log("Requested by: " . ($_SESSION['cantina_user_name'] ?? 'Unknown') . " (ID: " . ($_SESSION['cantina_user_id'] ?? 0) . ")\n", 3, $log_file);
    
    $conn = db_connect();
    error_log("Database connected\n", 3, $log_file);
    
    // Verifica che l'utente esista
    error_log("Checking if user exists...\n", 3, $log_file);
    $check_sql = "SELECT id, email, first_name, last_name FROM users WHERE id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        error_log("ERROR: User not found\n", 3, $log_file);
        echo json_encode([
            'success' => false,
            'message' => 'Utente non trovato'
        ]);
        exit;
    }
    
    $user = $result->fetch_assoc();
    error_log("User found: {$user['email']} ({$user['first_name']} {$user['last_name']})\n", 3, $log_file);
    
    // Inizia una transazione per eliminare tutti i dati correlati
    error_log("Starting transaction...\n", 3, $log_file);
    $conn->begin_transaction();
    
    try {
        // Elimina le prenotazioni esperienze
        error_log("Step 1: Deleting experience_bookings...\n", 3, $log_file);
        try {
            $delete_bookings = "DELETE FROM experience_bookings WHERE user_id = ?";
            $stmt = $conn->prepare($delete_bookings);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected experience_bookings\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting experience_bookings: " . $e->getMessage() . "\n", 3, $log_file);
            throw $e;
        }
        
        // Elimina richieste di modifica prenotazioni
        error_log("Step 2: Deleting booking_modification_requests...\n", 3, $log_file);
        try {
            $delete_modifications = "DELETE FROM booking_modification_requests WHERE user_id = ?";
            $stmt = $conn->prepare($delete_modifications);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected booking_modification_requests\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting booking_modification_requests: " . $e->getMessage() . "\n", 3, $log_file);
            // Continua anche se questa tabella non esiste
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Elimina ordini wine club - prima gli items
        error_log("Step 3: Deleting wine_club_order_items...\n", 3, $log_file);
        try {
            // Usa una query più sicura per MySQL
            $get_order_ids = "SELECT id FROM wine_club_orders WHERE user_id = ?";
            $stmt = $conn->prepare($get_order_ids);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $order_ids_result = $stmt->get_result();
            $order_ids = [];
            while ($row = $order_ids_result->fetch_assoc()) {
                $order_ids[] = $row['id'];
            }
            
            if (!empty($order_ids)) {
                $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
                $delete_order_items = "DELETE FROM wine_club_order_items WHERE order_id IN ($placeholders)";
                $stmt = $conn->prepare($delete_order_items);
                $stmt->bind_param(str_repeat('i', count($order_ids)), ...$order_ids);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                error_log("  ✓ Deleted $affected wine_club_order_items\n", 3, $log_file);
            } else {
                error_log("  ✓ No order items to delete\n", 3, $log_file);
            }
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting wine_club_order_items: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Poi gli ordini
        error_log("Step 4: Deleting wine_club_orders...\n", 3, $log_file);
        try {
            $delete_orders = "DELETE FROM wine_club_orders WHERE user_id = ?";
            $stmt = $conn->prepare($delete_orders);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected wine_club_orders\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting wine_club_orders: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Elimina dal carrello wine club
        error_log("Step 5: Deleting wine_club_cart...\n", 3, $log_file);
        try {
            $delete_cart = "DELETE FROM wine_club_cart WHERE user_id = ?";
            $stmt = $conn->prepare($delete_cart);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected wine_club_cart items\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting wine_club_cart: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Elimina adozioni
        error_log("Step 6: Deleting adopters...\n", 3, $log_file);
        try {
            $delete_adopters = "DELETE FROM adopters WHERE user_id = ?";
            $stmt = $conn->prepare($delete_adopters);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected adopters\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting adopters: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Elimina sessioni di pagamento
        error_log("Step 7: Deleting payment_sessions...\n", 3, $log_file);
        try {
            $delete_sessions = "DELETE FROM payment_sessions WHERE user_id = ?";
            $stmt = $conn->prepare($delete_sessions);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected payment_sessions\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting payment_sessions: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Elimina valutazione utente
        error_log("Step 8: Deleting user_ratings...\n", 3, $log_file);
        try {
            $delete_rating = "DELETE FROM user_ratings WHERE email = ?";
            $stmt = $conn->prepare($delete_rating);
            $stmt->bind_param('s', $user['email']);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted $affected user_ratings\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting user_ratings: " . $e->getMessage() . "\n", 3, $log_file);
            if (strpos($e->getMessage(), "doesn't exist") === false) {
                throw $e;
            }
            error_log("  ⚠ Table might not exist, continuing...\n", 3, $log_file);
        }
        
        // Finalmente, elimina l'utente
        error_log("Step 9: Deleting user record...\n", 3, $log_file);
        try {
            $delete_user = "DELETE FROM users WHERE id = ?";
            $stmt = $conn->prepare($delete_user);
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            error_log("  ✓ Deleted user record (affected: $affected)\n", 3, $log_file);
        } catch (Exception $e) {
            error_log("  ✗ ERROR deleting user: " . $e->getMessage() . "\n", 3, $log_file);
            throw $e;
        }
        
        // Commit della transazione
        error_log("Committing transaction...\n", 3, $log_file);
        $conn->commit();
        error_log("✓ Transaction committed successfully\n", 3, $log_file);
        
        // Log dell'azione
        $log_message = sprintf(
            "[%s] %s (ID: %d) ha eliminato l'utente %s %s (ID: %d, Email: %s)",
            date('Y-m-d H:i:s'),
            $_SESSION['cantina_user_name'],
            $_SESSION['cantina_user_id'],
            $user['first_name'],
            $user['last_name'],
            $user_id,
            $user['email']
        );
        error_log($log_message . "\n", 3, dirname(__DIR__) . '/logs/user_deletions.log');
        error_log("=== DELETE USER SUCCESS ===\n\n", 3, $log_file);
        
        echo json_encode([
            'success' => true,
            'message' => 'Utente eliminato con successo'
        ]);
        
    } catch (Exception $e) {
        // Rollback in caso di errore
        error_log("✗ ERROR in transaction, rolling back...\n", 3, $log_file);
        error_log("Error message: " . $e->getMessage() . "\n", 3, $log_file);
        error_log("Error code: " . $e->getCode() . "\n", 3, $log_file);
        error_log("Stack trace:\n" . $e->getTraceAsString() . "\n", 3, $log_file);
        $conn->rollback();
        error_log("Transaction rolled back\n", 3, $log_file);
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("=== DELETE USER FAILED ===\n", 3, $log_file);
    error_log("Fatal error: " . $e->getMessage() . "\n", 3, $log_file);
    error_log("Error code: " . $e->getCode() . "\n", 3, $log_file);
    error_log("Stack trace:\n" . $e->getTraceAsString() . "\n", 3, $log_file);
    error_log("=== END DELETE USER ===\n\n", 3, $log_file);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Errore durante l\'eliminazione dell\'utente',
        'error' => $e->getMessage(),
        'log_file' => 'Controlla /admin/logs/delete_user_debug.log per dettagli'
    ]);
}
