<?php
/**
 * Create Subscription API
 * Crea un nuovo abbonamento nel database
 * Input: POST { type: 'box_6'|'box_12', shipping_address, shipping_city, shipping_postal_code, shipping_country, notes }
 * Output: JSON { success, subscription_id, error }
 */

ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__)));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/auth.php';
    require_once BASEPATH . '/src/subscriptions.php';
    require_once BASEPATH . '/src/email/EmailManager.php';
    
    // Verifica autenticazione
    if (session_status() == PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    
    if (!is_logged_in()) {
        throw new Exception('Utente non autenticato');
    }
    
    $current_user = get_current_user_data();
    if (!$current_user) {
        throw new Exception('Dati utente non trovati');
    }
    
    // Verifica membro Wine Club attivo
    if (!isset($current_user['wine_club']) || $current_user['wine_club'] !== 'iscritto' || ($current_user['wine_club_status'] ?? '') !== 'attivo') {
        throw new Exception('Accesso riservato ai membri attivi del Wine Club');
    }
    
    // Verifica se ha già un abbonamento attivo
    if (has_active_subscription($current_user['id'])) {
        throw new Exception('Hai già un abbonamento attivo');
    }
    
    $payload = file_get_contents('php://input');
    $data = json_decode($payload, true) ?: $_POST;
    
    $type = isset($data['type']) ? trim($data['type']) : '';
    if ($type !== 'box_6' && $type !== 'box_12') {
        throw new Exception('Tipo di abbonamento non valido');
    }
    
    // Prepara i dati per la creazione dell'abbonamento
    $subscription_request = [
        'type' => $type,
        'status' => 'active',
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+4 months')),
        'renewal_date' => date('Y-m-d', strtotime('+4 months')),
        'price' => $type === 'box_6' ? 150.00 : 290.00,
        'payment_status' => 'pending',
        'shipping_address' => isset($data['shipping_address']) ? trim($data['shipping_address']) : '',
        'shipping_city' => isset($data['shipping_city']) ? trim($data['shipping_city']) : '',
        'shipping_postal_code' => isset($data['shipping_postal_code']) ? trim($data['shipping_postal_code']) : '',
        'shipping_country' => isset($data['shipping_country']) ? trim($data['shipping_country']) : 'Italia',
        'notes' => isset($data['notes']) ? trim($data['notes']) : ''
    ];
    
    // Crea l'abbonamento
    $subscription_id = create_subscription($current_user['id'], $subscription_request);
    
    if (!$subscription_id) {
        throw new Exception('Errore nella creazione dell\'abbonamento');
    }
    
    // Invia email di conferma ricezione richiesta
    try {
        $emailManager = new EmailManager();
        $userName = $current_user['first_name'] ?? 'Cliente';
        $emailResult = $emailManager->sendSubscriptionRequestEmail(
            $current_user['email'],
            $userName,
            $subscription_request
        );
        
        if ($emailResult['success']) {
            error_log("Subscription request email sent: subscription_id $subscription_id, email: {$current_user['email']}");
        } else {
            error_log("Failed to send subscription request email: subscription_id $subscription_id, error: " . ($emailResult['error'] ?? 'Unknown'));
        }
    } catch (Exception $e) {
        error_log("Exception sending subscription request email: subscription_id $subscription_id, exception: " . $e->getMessage());
    }
    
    // Invia notifica admin per nuovo abbonamento
    try {
        $emailManager = new EmailManager();
        $userName = trim(($current_user['first_name'] ?? '') . ' ' . ($current_user['last_name'] ?? ''));
        if (empty($userName)) $userName = 'Cliente';
        
        // Recupera le informazioni del tipo di abbonamento
        $subscription_type = $subscription_request['subscription_type'] ?? 'N/D';
        $subscription_type_labels = [
            'Dolcetto Monthly' => 'Dolcetto Monthly (Mensile)',
            'Dolcetto Quarterly' => 'Dolcetto Quarterly (Trimestrale)',
            'Barolo Monthly' => 'Barolo Monthly (Mensile)',
            'Barolo Quarterly' => 'Barolo Quarterly (Trimestrale)'
        ];
        $subscription_type_label = $subscription_type_labels[$subscription_type] ?? $subscription_type;
        
        $duration_labels = [
            '1 month' => '1 mese',
            '3 months' => '3 mesi',
            '6 months' => '6 mesi',
            '12 months' => '12 mesi'
        ];
        $duration = $duration_labels[$subscription_request['duration']] ?? $subscription_request['duration'];
        
        $notificationContent = "
            <p>È stata ricevuta una nuova <strong>richiesta di abbonamento</strong> al Wine Club.</p>
            <table style='width:100%; border-collapse:collapse; margin:16px 0;'>
                <tr style='border-bottom:1px solid #dee2e6;'>
                    <td style='padding:8px 0; color:#6c757d; width:40%;'>Cliente:</td>
                    <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($userName) . "</td>
                </tr>
                <tr style='border-bottom:1px solid #dee2e6;'>
                    <td style='padding:8px 0; color:#6c757d;'>Email:</td>
                    <td style='padding:8px 0;'>" . htmlspecialchars($current_user['email']) . "</td>
                </tr>
                <tr style='border-bottom:1px solid #dee2e6;'>
                    <td style='padding:8px 0; color:#6c757d;'>Tipo abbonamento:</td>
                    <td style='padding:8px 0; font-weight:600;'>" . htmlspecialchars($subscription_type_label) . "</td>
                </tr>
                <tr style='border-bottom:1px solid #dee2e6;'>
                    <td style='padding:8px 0; color:#6c757d;'>Durata:</td>
                    <td style='padding:8px 0;'>" . htmlspecialchars($duration) . "</td>
                </tr>
                <tr style='border-bottom:1px solid #dee2e6;'>
                    <td style='padding:8px 0; color:#6c757d;'>Importo:</td>
                    <td style='padding:8px 0; font-weight:700; color:#27ae60; font-size:16px;'>€ " . number_format($subscription_request['amount'], 2, ',', '.') . "</td>
                </tr>
                <tr>
                    <td style='padding:8px 0; color:#6c757d;'>Data richiesta:</td>
                    <td style='padding:8px 0;'>" . date('d/m/Y H:i') . "</td>
                </tr>
            </table>
            
            " . (!empty($subscription_request['description']) ? "
            <h3 style='font-size:15px; margin:20px 0 10px 0; color:#2c2c2c;'>Descrizione abbonamento</h3>
            <div style='padding:16px; background:#f8f9fa; border-left:4px solid #C9A961; border-radius:4px; margin:10px 0;'>
                <p style='margin:0; line-height:1.6;'>" . nl2br(htmlspecialchars($subscription_request['description'])) . "</p>
            </div>" : "") . "
            
            <p style='margin:16px 0 0 0; padding:12px; background:#fff3cd; border-left:4px solid #ffc107; border-radius:4px;'>
                <strong>⚠️ Azione richiesta:</strong> Genera e invia il link di pagamento al cliente tramite l'area admin.
            </p>
        ";
        
        $notificationText = "Nuova richiesta abbonamento Wine Club\n\n" .
            "Cliente: " . $userName . "\n" .
            "Email: " . $current_user['email'] . "\n" .
            "Tipo abbonamento: " . $subscription_type_label . "\n" .
            "Durata: " . $duration . "\n" .
            "Importo: €" . number_format($subscription_request['amount'], 2, ',', '.') . "\n" .
            "Data: " . date('d/m/Y H:i') . "\n" .
            (!empty($subscription_request['description']) ? "\nDescrizione:\n" . $subscription_request['description'] . "\n" : "") .
            "\nAzione richiesta: Genera e invia il link di pagamento al cliente tramite l'area admin.";
        
        $emailManager->sendAdminNotificationEmail(
            'Nuova Richiesta Abbonamento - ' . $userName,
            $notificationContent,
            $notificationText
        );
    } catch (Exception $e) {
        error_log("Errore invio notifica admin abbonamento: " . $e->getMessage());
        // Non bloccare il flusso se la notifica fallisce
    }
    
    if (ob_get_length()) { ob_clean(); }
    echo json_encode([
        'success' => true,
        'subscription_id' => $subscription_id
    ]);
} catch (Throwable $e) {
    if (ob_get_length()) { ob_clean(); }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

