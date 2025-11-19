<?php
/**
 * Check if email belongs to a wine club member
 * Input: GET/POST { email: string }
 * Output: JSON { is_member: bool, user_id: int|null }
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    define('BASEPATH', dirname(dirname(__DIR__)));
    require_once BASEPATH . '/src/config.php';
    require_once BASEPATH . '/src/db.php';
    require_once BASEPATH . '/src/logger.php';

    $email = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?: $_POST;
        $email = isset($data['email']) ? trim(strtolower($data['email'])) : '';
    } else {
        $email = isset($_GET['email']) ? trim(strtolower($_GET['email'])) : '';
    }

    if (empty($email)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Email mancante']);
        exit;
    }

    // Verifica se l'email appartiene a un membro del wine club attivo
    $conn = db_connect();
    $sql = "SELECT id, wine_club, wine_club_status FROM users WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $is_member = false;
    $user_id = null;
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user_id = (int)$user['id'];
        // Verifica se è membro attivo del wine club
        $is_member = ($user['wine_club'] === 'iscritto' && ($user['wine_club_status'] ?? '') === 'attivo');
    }
    
    $stmt->close();

    echo json_encode([
        'success' => true,
        'is_member' => $is_member,
        'user_id' => $user_id
    ]);
    
} catch (Throwable $e) {
    log_error('Check Wine Club Email - Errore', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

