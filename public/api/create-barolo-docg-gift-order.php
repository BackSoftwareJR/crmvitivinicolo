<?php
// Definisce BASEPATH prima di includere config.php
define('BASEPATH', dirname(dirname(__DIR__)));
require_once '../../src/config.php';
require_once BASEPATH . '/src/email/EmailManager.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit();
}

try {
    // Connessione PDO
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    
    // Leggi i dati JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Dati JSON non validi');
    }
    
    // Validazione campi obbligatori
    $required_fields = [
        'dedication', 'shipping_name', 'shipping_surname',
        'shipping_address', 'shipping_city', 'shipping_province', 'shipping_postal_code',
        'shipping_phone', 'privacy_consent', 'terms_consent',
        'user_first_name', 'user_last_name', 'user_email'
    ];
    // Nota: 'motivation' è opzionale
    // Nota: 'is_gift' viene validato separatamente perché può essere '0' o 'no' che empty() considera vuoto
    
    foreach ($required_fields as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            throw new Exception("Campo obbligatorio mancante: $field");
        }
    }
    
    // Validazione specifica per is_gift (può essere '0', '1', 'yes', 'no')
    if (!isset($input['is_gift'])) {
        throw new Exception("Campo obbligatorio mancante: is_gift");
    }
    // Verifica che is_gift abbia un valore valido (anche '0' o 'no' sono validi)
    $is_gift_value = $input['is_gift'];
    if ($is_gift_value === '' || $is_gift_value === null) {
        throw new Exception("Campo obbligatorio mancante: is_gift");
    }
    
    // Prezzo per Barolo DOCG
    $base_price = 49.00; // Prezzo base: bottiglia + scatola
    $personalization_price = 20.00; // Prezzo personalizzazione etichetta
    $subtotal = $base_price + $personalization_price; // Totale prodotti
    
    // Calcola costo di spedizione
    // IMPORTANTE: Usa array_key_exists per distinguere tra valore non fornito e valore esplicitamente 0
    $shipping_cost_provided = array_key_exists('shipping_cost', $input);
    $shipping_cost = $shipping_cost_provided ? (float)$input['shipping_cost'] : null;
    $shipping_country = isset($input['shipping_country']) ? strtoupper(trim($input['shipping_country'])) : 'IT';
    
    // Se il costo di spedizione NON è stato fornito dal frontend, calcolalo
    // IMPORTANTE: Se shipping_cost è esplicitamente 0 (spedizione gratuita), rispettalo e NON ricalcolarlo
    if (!$shipping_cost_provided && !empty($shipping_country)) {
        try {
            $sql = "SELECT * FROM wine_club_shipping_rates WHERE country_code = ? AND is_active = 1 LIMIT 1";
            $stmt = db_prepared_query($sql, 's', [$shipping_country]);
            if ($stmt) {
                $result = $stmt->get_result();
                $rate = $result->fetch_assoc();
                $stmt->close();
                
                if ($rate) {
                    $rate_base_price = (float)$rate['base_price'];
                    $free_shipping_threshold = $rate['free_shipping_threshold'] ? (float)$rate['free_shipping_threshold'] : null;
                    
                    // Per una bottiglia 0,75L è sempre 1 articolo, quindi solo base_price
                    $shipping_cost = $rate_base_price;
                    
                    // Verifica se la spedizione è gratuita
                    if ($free_shipping_threshold !== null && $subtotal >= $free_shipping_threshold) {
                        $shipping_cost = 0;
                    }
                } else {
                    // Se non trova il rate, usa costo di default
                    $shipping_cost = 15.00;
                }
            } else {
                // Se non trova il rate, usa costo di default
                $shipping_cost = 15.00;
            }
        } catch (Exception $e) {
            // Usa costo di default se errore
            $shipping_cost = 15.00;
        }
    } elseif (!$shipping_cost_provided) {
        // Se non è stato fornito né shipping_cost né shipping_country, usa default
        $shipping_cost = 15.00;
    }
    
    // Assicurati che shipping_cost sia sempre un numero (non null)
    // Se è stato fornito esplicitamente come 0, mantienilo come 0
    $shipping_cost = $shipping_cost !== null ? (float)$shipping_cost : 15.00;
    
    $total_price = $subtotal + $shipping_cost;
    
    // Gestione associazione utente e richiesta wine club
    $user_id = null;
    $wine_club_request = isset($input['wine_club_request']) && $input['wine_club_request'] === true;
    $user_email = strtolower(trim($input['user_email']));
    
    if ($wine_club_request || !empty($user_email)) {
        // Verifica se l'utente esiste nel database
        $stmt = $pdo->prepare("SELECT id, wine_club, wine_club_status FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$user_email]);
        $existing_user = $stmt->fetch();
        
        if ($existing_user) {
            // Utente esistente
            $is_wine_club_member = ($existing_user['wine_club'] === 'iscritto' && ($existing_user['wine_club_status'] ?? '') === 'attivo');
            
            if ($wine_club_request) {
                // Se è stata richiesta l'iscrizione al wine club
                if (!$is_wine_club_member) {
                    // Aggiorna l'utente per richiedere l'iscrizione al wine club
                    $update_stmt = $pdo->prepare("
                        UPDATE users 
                        SET wine_club = 'iscritto', 
                            wine_club_status = '', 
                            wine_club_join_date = NOW()
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$existing_user['id']]);
                    error_log("Richiesta wine club per utente esistente: ID {$existing_user['id']}, Email: $user_email");
                    
                    // Invia email di conferma ricezione richiesta
                    try {
                        $emailManager = new EmailManager();
                        $userName = $input['user_first_name'] ?? 'Cliente';
                        $emailResult = $emailManager->sendWineClubRequestEmail($user_email, $userName);
                        if ($emailResult['success']) {
                            error_log("Wine Club request email sent: ID {$existing_user['id']}, Email: $user_email");
                        } else {
                            error_log("Failed to send Wine Club request email: ID {$existing_user['id']}, Error: " . ($emailResult['error'] ?? 'Unknown'));
                        }
                    } catch (Exception $e) {
                        error_log("Exception sending Wine Club request email: ID {$existing_user['id']}, Exception: " . $e->getMessage());
                    }
                }
                // In ogni caso, associa l'ordine all'utente
                $user_id = $existing_user['id'];
            } else {
                // Se non è stata richiesta l'iscrizione, associa solo se è già membro attivo
                if ($is_wine_club_member) {
                    $user_id = $existing_user['id'];
                }
            }
        } else {
            // Utente non esistente
            if ($wine_club_request) {
                // Crea un nuovo utente con richiesta wine club
                // Genera una password temporanea casuale (l'utente potrà resettarla)
                $temp_password = bin2hex(random_bytes(16));
                $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                
                $insert_stmt = $pdo->prepare("
                    INSERT INTO users (
                        email, password, first_name, last_name, 
                        wine_club, wine_club_status, wine_club_join_date,
                        privacy_accepted, created_at
                    ) VALUES (
                        ?, ?, ?, ?,
                        'iscritto', '', NOW(),
                        1, NOW()
                    )
                ");
                $insert_stmt->execute([
                    $user_email,
                    $hashed_password,
                    $input['user_first_name'],
                    $input['user_last_name']
                ]);
                
                $user_id = $pdo->lastInsertId();
                error_log("Nuovo utente creato con richiesta wine club: ID $user_id, Email: $user_email");
                
                // Invia email di conferma ricezione richiesta
                try {
                    $emailManager = new EmailManager();
                    $userName = $input['user_first_name'] ?? 'Cliente';
                    $emailResult = $emailManager->sendWineClubRequestEmail($user_email, $userName);
                    if ($emailResult['success']) {
                        error_log("Wine Club request email sent: ID $user_id, Email: $user_email");
                    } else {
                        error_log("Failed to send Wine Club request email: ID $user_id, Error: " . ($emailResult['error'] ?? 'Unknown'));
                    }
                } catch (Exception $e) {
                    error_log("Exception sending Wine Club request email: ID $user_id, Exception: " . $e->getMessage());
                }
            }
        }
    }
    
    // Genera numero ordine unico per Barolo DOCG
    $order_number = 'BAR' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Verifica che il numero ordine sia unico
    $stmt = $pdo->prepare("SELECT id FROM magnum_gift_orders WHERE order_number = ?");
    $stmt->execute([$order_number]);
    while ($stmt->fetch()) {
        $order_number = 'BAR' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $stmt->execute([$order_number]);
    }
    
    // Annata di default per Barolo DOCG (non selezionabile)
    $default_vintage = '2020'; // Puoi cambiare questo valore con l'annata di default
    
    // Inserisci ordine nel database
    // Nota: usiamo la stessa tabella magnum_gift_orders ma con gift_type = 'barolo_docg'
    // Se la colonna gift_type non esiste, aggiungeremo NULL (verrà gestito dal backend)
    // base_price contiene il prezzo base (49€), il totale include anche la personalizzazione (20€)
    $stmt = $pdo->prepare("
        INSERT INTO magnum_gift_orders (
            order_number, user_id, user_first_name, user_last_name, user_email,
            dedication, vintage, vintage_price, is_gift, gift_recipient_name, gift_recipient_surname,
            shipping_name, shipping_surname, shipping_address, shipping_address2,
            shipping_city, shipping_province, shipping_postal_code, shipping_phone, shipping_country,
            base_price, shipping_cost, total_amount, motivation, privacy_consent, terms_consent, created_at
        ) VALUES (
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, NOW()
        )
    ");
    
    $stmt->execute([
        $order_number,
        $user_id, // user_id (associato se utente esistente/membro wine club o nuova richiesta)
        $input['user_first_name'],
        $input['user_last_name'],
        $input['user_email'],
        $input['dedication'],
        $default_vintage, // Annata di default
        0.00, // vintage_price = 0 perché il prezzo è fisso
        ($input['is_gift'] === 'yes' || $input['is_gift'] === '1' || $input['is_gift'] === 1) ? 1 : 0,
        // Salva gift_recipient_name solo se è un regalo, altrimenti stringa vuota
        (($input['is_gift'] === 'yes' || $input['is_gift'] === '1' || $input['is_gift'] === 1) && !empty($input['gift_recipient_name'])) 
            ? trim($input['gift_recipient_name']) 
            : '',
        // Salva gift_recipient_surname solo se è un regalo, altrimenti stringa vuota
        (($input['is_gift'] === 'yes' || $input['is_gift'] === '1' || $input['is_gift'] === 1) && !empty($input['gift_recipient_surname'])) 
            ? trim($input['gift_recipient_surname']) 
            : '',
        $input['shipping_name'],
        $input['shipping_surname'],
        $input['shipping_address'],
        $input['shipping_address2'] ?? '',
        $input['shipping_city'],
        $input['shipping_province'],
        $input['shipping_postal_code'],
        $input['shipping_phone'],
        $shipping_country,
        $base_price, // Prezzo base (49€) - la personalizzazione è inclusa nel totale
        $shipping_cost,
        $total_price, // Totale include base_price + personalization_price + shipping_cost
        (!empty($input['motivation'])) ? $input['motivation'] : '', // Motivazione opzionale (stringa vuota invece di null)
        $input['privacy_consent'] ? 1 : 0,
        $input['terms_consent'] ? 1 : 0
    ]);
    
    $order_id = $pdo->lastInsertId();
    
    // Se la tabella ha una colonna gift_type, aggiornala
    try {
        $update_stmt = $pdo->prepare("UPDATE magnum_gift_orders SET gift_type = 'barolo_docg' WHERE id = ?");
        $update_stmt->execute([$order_id]);
    } catch (PDOException $e) {
        // Se la colonna non esiste, ignora l'errore (verrà aggiunta successivamente)
        error_log("Colonna gift_type non trovata, verrà aggiunta successivamente: " . $e->getMessage());
    }
    
    // Log dell'ordine
    error_log("Nuovo ordine Barolo DOCG creato: ID $order_id, Numero: $order_number, Totale: €$total_price");
    
    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'order_number' => $order_number,
        'amount' => $total_price,
        'base_price' => $base_price,
        'message' => 'Ordine creato con successo'
    ]);
    
} catch (Exception $e) {
    error_log("Errore creazione ordine Barolo DOCG: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>

