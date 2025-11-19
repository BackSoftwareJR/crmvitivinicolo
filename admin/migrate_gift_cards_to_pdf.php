<?php
/**
 * Migrazione Gift Cards: Converti file HTML in PDF veri
 * 
 * Questo script converte tutte le gift card che hanno file HTML 
 * in PDF veri usando VoucherPdfService.
 * 
 * USAGE: Eseguire da browser o CLI
 */

define('BASEPATH', dirname(__DIR__));

require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';
require_once BASEPATH . '/src/Services/VoucherPdfService.php';

// Inizializza sessione per admin
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica autenticazione admin (commentare per test)
if (!isset($_SESSION['cantina_user_id'])) {
    die('Accesso negato. Solo amministratori possono eseguire questa migrazione.');
}

// CSS per output
echo "<style>
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial; padding: 20px; max-width: 1000px; margin: 0 auto; }
    h1 { color: #2c2c2c; }
    .success { color: #4CAF50; padding: 10px; background: #E8F5E9; border-radius: 5px; margin: 5px 0; }
    .error { color: #f44336; padding: 10px; background: #FFEBEE; border-radius: 5px; margin: 5px 0; }
    .info { color: #2196F3; padding: 10px; background: #E3F2FD; border-radius: 5px; margin: 5px 0; }
    .warning { color: #FF9800; padding: 10px; background: #FFF3E0; border-radius: 5px; margin: 5px 0; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
    th { background: #f5f5f5; font-weight: 600; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
    .stat-card { background: #f8f6f0; padding: 20px; border-radius: 10px; border-left: 4px solid #C9A961; }
    .stat-number { font-size: 2rem; font-weight: 700; color: #C9A961; }
    .stat-label { color: #666; font-size: 0.9rem; }
</style>";

echo "<h1>🔄 Migrazione Gift Cards: HTML → PDF</h1>";

// Recupera tutte le gift cards
$all_gift_cards = db_fetch_all("SELECT * FROM gift_cards ORDER BY created_at DESC");

if (empty($all_gift_cards)) {
    echo "<div class='warning'>Nessuna gift card trovata nel database.</div>";
    exit;
}

// Analizza lo stato attuale
$total_cards = count($all_gift_cards);
$cards_with_html = 0;
$cards_with_pdf = 0;
$cards_without_file = 0;
$cards_to_migrate = [];

foreach ($all_gift_cards as $gc) {
    $pdf_path_relative = $gc['pdf_path'] ?? '';
    
    if (empty($pdf_path_relative)) {
        $cards_without_file++;
        $cards_to_migrate[] = $gc;
        continue;
    }
    
    // Cerca il file
    $pdf_path_relative = ltrim($pdf_path_relative, '/');
    $possible_paths = [
        BASEPATH . '/' . $pdf_path_relative,
        BASEPATH . '/public/' . $pdf_path_relative,
        BASEPATH . '/uploads/gift-cards/' . basename($pdf_path_relative),
        BASEPATH . '/public/gift-cards/uploads/' . basename($pdf_path_relative),
    ];
    
    $found = false;
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($extension === 'html' || $extension === 'htm') {
                $cards_with_html++;
                $cards_to_migrate[] = $gc;
            } else if ($extension === 'pdf') {
                $cards_with_pdf++;
            }
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $cards_without_file++;
        $cards_to_migrate[] = $gc;
    }
}

// Mostra statistiche
echo "<div class='stats'>";
echo "<div class='stat-card'><div class='stat-number'>{$total_cards}</div><div class='stat-label'>Totale Gift Cards</div></div>";
echo "<div class='stat-card'><div class='stat-number'>{$cards_with_pdf}</div><div class='stat-label'>Con PDF Valido</div></div>";
echo "<div class='stat-card'><div class='stat-number'>{$cards_with_html}</div><div class='stat-label'>Con HTML (da convertire)</div></div>";
echo "<div class='stat-card'><div class='stat-number'>{$cards_without_file}</div><div class='stat-label'>Senza File</div></div>";
echo "</div>";

if (empty($cards_to_migrate)) {
    echo "<div class='success'>✅ Tutte le gift cards hanno già un PDF valido! Nessuna migrazione necessaria.</div>";
    exit;
}

echo "<div class='info'>📋 Trovate " . count($cards_to_migrate) . " gift card da migrare</div>";

// Chiedi conferma
if (!isset($_GET['confirm'])) {
    echo "<div class='warning'>";
    echo "<p><strong>⚠️ Attenzione:</strong> Questa operazione convertirà " . count($cards_to_migrate) . " gift card da HTML a PDF.</p>";
    echo "<p>I file PDF verranno generati usando VoucherPdfService e salvati in <code>public/gift-cards/uploads/</code></p>";
    echo "<p><a href='?confirm=1' style='display: inline-block; background: #C9A961; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none; font-weight: 600;'>▶️ Avvia Migrazione</a></p>";
    echo "</div>";
    
    // Mostra anteprima gift cards da migrare
    echo "<h3>Anteprima Gift Cards da Migrare:</h3>";
    echo "<table>";
    echo "<tr><th>ID</th><th>Codice</th><th>Importo</th><th>Stato Attuale</th><th>Creata il</th></tr>";
    foreach ($cards_to_migrate as $gc) {
        $status = empty($gc['pdf_path']) ? 'Nessun file' : 'File HTML';
        echo "<tr>";
        echo "<td>{$gc['id']}</td>";
        echo "<td><code>{$gc['code']}</code></td>";
        echo "<td>€" . number_format($gc['amount'], 2, ',', '.') . "</td>";
        echo "<td>{$status}</td>";
        echo "<td>" . date('d/m/Y H:i', strtotime($gc['created_at'])) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}

// Esegui la migrazione
echo "<h2>🚀 Avvio Migrazione...</h2>";

$success_count = 0;
$error_count = 0;
$errors = [];

foreach ($cards_to_migrate as $gc) {
    $code = $gc['code'];
    
    try {
        // Formatta importo
        $amountLabel = number_format($gc['amount'], 2, ',', '.');
        
        // Formatta data scadenza
        $expiresLabel = date('d/m/Y', strtotime($gc['expiry_date']));
        
        // Genera PDF usando VoucherPdfService
        $voucherService = new VoucherPdfService();
        $pdfPathRelative = $voucherService->generate($amountLabel, $expiresLabel, $code);
        
        // Verifica che il PDF sia stato creato
        $pdf_full_path = BASEPATH . '/public' . $pdfPathRelative;
        if (!file_exists($pdf_full_path)) {
            throw new Exception("PDF generato ma non trovato: {$pdfPathRelative}");
        }
        
        // Aggiorna database
        $update_result = db_update('gift_cards', [
            'pdf_path' => $pdfPathRelative,
            'pdf_generated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', 'i', [$gc['id']]);
        
        if (!$update_result) {
            throw new Exception("Errore aggiornamento database");
        }
        
        echo "<div class='success'>✅ <strong>{$code}</strong> - PDF generato: {$pdfPathRelative}</div>";
        $success_count++;
        
    } catch (Exception $e) {
        $error_msg = "Errore su {$code}: " . $e->getMessage();
        echo "<div class='error'>❌ {$error_msg}</div>";
        $errors[] = $error_msg;
        $error_count++;
        error_log("Migrazione gift card {$code}: " . $e->getMessage());
    }
}

// Riepilogo finale
echo "<hr>";
echo "<h2>📊 Riepilogo Migrazione</h2>";
echo "<div class='stats'>";
echo "<div class='stat-card'><div class='stat-number'>{$success_count}</div><div class='stat-label'>Migrate con successo</div></div>";
echo "<div class='stat-card'><div class='stat-number'>{$error_count}</div><div class='stat-label'>Errori</div></div>";
echo "</div>";

if ($success_count > 0) {
    echo "<div class='success'><strong>✅ Migrazione completata con successo!</strong><br>";
    echo "Tutte le gift card migrate ora hanno un PDF valido scaricabile dalla pagina my-gift-cards.php</div>";
}

if ($error_count > 0) {
    echo "<div class='error'><strong>⚠️ Alcuni errori durante la migrazione:</strong><br>";
    echo "<ul>";
    foreach ($errors as $err) {
        echo "<li>{$err}</li>";
    }
    echo "</ul></div>";
}

echo "<div class='info'><a href='my-gift-cards.php'>← Torna alla pagina Gift Cards</a></div>";
?>

