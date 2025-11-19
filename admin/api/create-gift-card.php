<?php
/**
 * API per creare una nuova gift card manualmente dall'admin
 */

define('BASEPATH', dirname(__DIR__, 2));
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/GiftCardManager.php';
require_once BASEPATH . '/src/GiftCardPDFGenerator.php';
require_once BASEPATH . '/src/Services/VoucherPdfService.php';
require_once BASEPATH . '/src/email/EmailManager.php';

// Headers JSON
header('Content-Type: application/json');

// Verifica autenticazione admin
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

if (!isset($_SESSION['cantina_user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Non autorizzato']);
    exit;
}

// Verifica metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo non consentito']);
    exit;
}

try {
    // Recupera dati dal form
    $amount = floatval($_POST['amount'] ?? 0);
    $email = trim($_POST['email'] ?? '');
    $buyer_name = trim($_POST['buyer_name'] ?? '');
    $custom_message = trim($_POST['custom_message'] ?? '');
    $expiry_months = intval($_POST['expiry_months'] ?? 12);
    
    // Validazioni
    if ($amount <= 0) {
        throw new Exception('L\'importo deve essere maggiore di 0');
    }
    
    if ($expiry_months < 1 || $expiry_months > 24) {
        throw new Exception('La validità deve essere tra 1 e 24 mesi');
    }
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Email non valida');
    }
    
    // Genera codice univoco
    $gift_card_code = generateGiftCardCode();
    
    // Calcola data di scadenza
    $expiry_date = date('Y-m-d', strtotime("+{$expiry_months} months"));
    
    // Gestione utente (se email fornita)
    $user_id = null;
    $buyer_email = $email;
    $recipient_email = $email;
    $recipient_name = $buyer_name;
    
    if (!empty($email)) {
        // Cerca utente esistente
        $existing_user = db_fetch_assoc("
            SELECT id, first_name, last_name FROM users 
            WHERE email = '" . db_escape($email) . "' 
            LIMIT 1
        ");
        
        if ($existing_user) {
            $user_id = (int)$existing_user['id'];
            // Aggiorna nome se fornito e diverso
            if (!empty($buyer_name)) {
                $name_parts = explode(' ', $buyer_name, 2);
                $first_name = $name_parts[0] ?? '';
                $last_name = $name_parts[1] ?? '';
                
                db_update('users', [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'updated_at' => date('Y-m-d H:i:s')
                ], 'id = ?', 'i', [$user_id]);
            }
        } else {
            // Crea nuovo utente
            $name_parts = explode(' ', $buyer_name, 2);
            $first_name = $name_parts[0] ?? '';
            $last_name = $name_parts[1] ?? '';
            
            $user_id = db_insert('users', [
                'email' => $email,
                'password' => null,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => null,
                'role' => 'customer',
                'is_active' => 1,
                'can_access_admin' => 0,
                'privacy_accepted' => 0,
                'newsletter_consent' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        // Se nome non fornito, usa nome utente
        if (empty($buyer_name) && $existing_user) {
            $buyer_name = trim(($existing_user['first_name'] ?? '') . ' ' . ($existing_user['last_name'] ?? ''));
        }
    }
    
    // Se nome non fornito, usa email o "Cliente"
    if (empty($buyer_name)) {
        $buyer_name = !empty($email) ? $email : 'Cliente';
    }
    
    if (empty($recipient_name)) {
        $recipient_name = $buyer_name;
    }
    
    // Inizia transazione
    db_query("START TRANSACTION");
    
    try {
        // Inserisci gift card nel database
        $gift_card_data = [
            'code' => $gift_card_code,
            'amount' => $amount,
            'remaining_balance' => $amount,
            'custom_message' => $custom_message,
            'buyer_name' => $buyer_name,
            'buyer_email' => $buyer_email,
            'buyer_phone' => null,
            'recipient_name' => $recipient_name,
            'recipient_email' => $recipient_email,
            'expiry_date' => $expiry_date,
            'payment_status' => 'paid', // Creata manualmente dall'admin, quindi pagata
            'status' => 'active',
            'purchase_date' => date('Y-m-d H:i:s'),
            'used_amount' => 0,
            'usage_count' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $gift_card_id = db_insert('gift_cards', $gift_card_data);
        
        if (!$gift_card_id) {
            throw new Exception('Errore durante il salvataggio della gift card');
        }
        
        // Recupera gift card completa
        $gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . (int)$gift_card_id);
        
        // Genera PDF sempre
        $pdf_generator = new GiftCardPDFGenerator($gift_card);
        $pdf_path = $pdf_generator->generatePDF();
        
        // Aggiorna gift card con path PDF
        db_update('gift_cards', [
            'pdf_path' => $pdf_path,
            'pdf_generated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$gift_card_id]);
        
        // Se email fornita, invia email con PDF
        if (!empty($email)) {
            try {
                $emailManager = new EmailManager();
                
                $email_data = [
                    'buyer_name' => $buyer_name,
                    'gift_card_code' => $gift_card_code,
                    'gift_card_amount' => number_format($amount, 2, ',', '.'),
                    'expiry_date' => date('d/m/Y', strtotime($expiry_date)),
                    'custom_message' => $custom_message,
                    'recipient_name' => $recipient_name
                ];
                
                $options = [];
                
                // Aggiungi allegato PDF
                $full_pdf_path = BASEPATH . '/' . $pdf_path;
                
                if (file_exists($full_pdf_path)) {
                    $options['attachments'] = [
                        [
                            'path' => $full_pdf_path,
                            'name' => 'GiftCard_' . $gift_card_code . '.html',
                            'type' => 'text/html'
                        ]
                    ];
                }
                
                $email_sent = $emailManager->send(
                    $email,
                    'La tua Gift Card Josetta Saffirio è pronta!',
                    'gift_card_confirmation',
                    $email_data,
                    $options
                );
                
                if (!$email_sent) {
                    error_log("Failed to send gift card email for code: $gift_card_code");
                }
            } catch (Exception $e) {
                error_log("Error sending gift card email: " . $e->getMessage());
                // Non bloccare la creazione se l'email fallisce
            }
        }
        
        // Commit transazione
        db_query("COMMIT");
        
        // Risposta di successo
        echo json_encode([
            'success' => true,
            'code' => $gift_card_code,
            'amount' => $amount,
            'email_sent' => !empty($email),
            'message' => !empty($email) 
                ? "Gift Card creata e inviata via email a $email" 
                : "Gift Card creata. Verrà associata al primo utente che la utilizza."
        ]);
        
    } catch (Exception $e) {
        // Rollback in caso di errore
        db_query("ROLLBACK");
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

/**
 * Genera un codice gift card univoco
 */
function generateGiftCardCode() {
    $max_attempts = 10;
    $attempts = 0;
    
    do {
        $code = 'GC' . date('Y') . str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Verifica se il codice esiste già
        $result = db_fetch_assoc("SELECT COUNT(*) as count FROM gift_cards WHERE code = '" . db_escape($code) . "'");
        
        if ($result['count'] == 0) {
            return $code;
        }
        
        $attempts++;
    } while ($attempts < $max_attempts);
    
    throw new Exception('Impossibile generare un codice gift card unico');
}
?>

