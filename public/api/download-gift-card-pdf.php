<?php
/**
 * Download Gift Card PDF
 * 
 * Endpoint per scaricare il PDF della gift card.
 * Se il PDF non esiste o è un file HTML, lo rigenera usando VoucherPdfService.
 */

define('BASEPATH', dirname(__DIR__, 2));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/Services/VoucherPdfService.php';

if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione
require_login('login.php');
$current_user = get_current_user_data();
$user_email = $current_user['email'];

// Ottieni ID gift card
$gift_card_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$gift_card_id) {
    http_response_code(400);
    die('ID gift card non valido');
}

// Recupera gift card
$gift_card = db_fetch_assoc("SELECT * FROM gift_cards WHERE id = " . (int)$gift_card_id);

if (!$gift_card) {
    http_response_code(404);
    die('Gift card non trovata');
}

// Verifica che la gift card appartenga all'utente
if ($gift_card['buyer_email'] !== $user_email) {
    http_response_code(403);
    die('Non autorizzato');
}

// Funzione per trovare il file fisico
function findPdfFile($pdf_path_relative) {
    if (empty($pdf_path_relative)) {
        return null;
    }
    
    $pdf_path_relative = ltrim($pdf_path_relative, '/');
    
    $possible_paths = [
        BASEPATH . '/' . $pdf_path_relative,
        BASEPATH . '/public/' . $pdf_path_relative,
        BASEPATH . '/uploads/gift-cards/' . basename($pdf_path_relative),
        BASEPATH . '/public/gift-cards/uploads/' . basename($pdf_path_relative),
    ];
    
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            return $path;
        }
    }
    
    return null;
}

// Verifica se il PDF esiste ed è valido
$pdf_path = null;
$needs_regeneration = false;

if (!empty($gift_card['pdf_path'])) {
    $pdf_path = findPdfFile($gift_card['pdf_path']);
    
    // Se il file esiste ma è HTML, dobbiamo rigenerarlo
    if ($pdf_path) {
        $extension = strtolower(pathinfo($pdf_path, PATHINFO_EXTENSION));
        if ($extension === 'html' || $extension === 'htm') {
            $needs_regeneration = true;
            error_log("Gift card {$gift_card['code']}: PDF è HTML, rigenerazione necessaria");
        }
    } else {
        $needs_regeneration = true;
        error_log("Gift card {$gift_card['code']}: PDF non trovato, rigenerazione necessaria");
    }
} else {
    $needs_regeneration = true;
    error_log("Gift card {$gift_card['code']}: pdf_path vuoto, rigenerazione necessaria");
}

// Se necessario, rigenera il PDF usando VoucherPdfService
if ($needs_regeneration) {
    try {
        // Formatta importo SENZA € e con ,00 finale (es. "50,00")
        $amountLabel = number_format($gift_card['amount'], 2, ',', '.');
        
        // Formatta data scadenza (es. "31/12/2025")
        $expiresLabel = date('d/m/Y', strtotime($gift_card['expiry_date']));
        
        // Codice voucher
        $code = $gift_card['code'];
        
        // Genera PDF usando VoucherPdfService
        $voucherService = new VoucherPdfService();
        $pdfPathRelative = $voucherService->generate($amountLabel, $expiresLabel, $code);
        
        // Aggiorna database con nuovo path
        db_update('gift_cards', [
            'pdf_path' => $pdfPathRelative,
            'pdf_generated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$gift_card_id]);
        
        // Trova il file appena generato
        $pdf_path = findPdfFile($pdfPathRelative);
        
        if (!$pdf_path) {
            throw new Exception('PDF generato ma non trovato: ' . $pdfPathRelative);
        }
        
        error_log("Gift card {$gift_card['code']}: PDF rigenerato con successo in {$pdfPathRelative}");
        
    } catch (Exception $e) {
        error_log("Errore rigenerazione PDF gift card {$gift_card['code']}: " . $e->getMessage());
        http_response_code(500);
        die('Errore durante la generazione del PDF: ' . $e->getMessage());
    }
}

// A questo punto, pdf_path deve esistere e deve essere un PDF valido
if (!$pdf_path || !file_exists($pdf_path)) {
    http_response_code(404);
    die('File PDF non trovato');
}

// Verifica che sia effettivamente un PDF
$extension = strtolower(pathinfo($pdf_path, PATHINFO_EXTENSION));
if ($extension !== 'pdf') {
    http_response_code(500);
    die('Il file non è un PDF valido');
}

// Imposta gli header per il download
$filename = 'GiftCard_' . $gift_card['code'] . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($pdf_path));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Leggi e invia il file
readfile($pdf_path);
exit;
?>

