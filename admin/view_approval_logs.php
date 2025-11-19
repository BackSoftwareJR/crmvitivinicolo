<?php
/**
 * Visualizza i log del processo di approvazione modifica
 * 
 * Questo file permette di vedere i log senza accesso al terminale
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';

$log_file = BASEPATH . '/admin/logs/approval_process.log';
$log_content = '';
$log_exists = false;

if (file_exists($log_file)) {
    $log_exists = true;
    $log_content = file_get_contents($log_file);
    $log_lines = explode(PHP_EOL, $log_content);
    $log_lines = array_filter($log_lines); // Rimuove righe vuote
    $log_lines = array_reverse($log_lines); // Mostra le ultime righe prima
}

$page_title = 'Log Processo Approvazione Modifica - ' . APP_NAME;
include BASEPATH . '/admin/views/layouts/cantina-header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-6xl mx-auto">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">📋 Log Processo Approvazione Modifica</h1>
            <p class="text-gray-600">Visualizza i log dettagliati del processo di approvazione modifica prenotazione</p>
        </div>

        <!-- Controlli -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <span class="text-sm font-medium text-gray-700">Stato Log:</span>
                    <?php if ($log_exists): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            ✅ File log trovato
                        </span>
                        <span class="text-sm text-gray-500">
                            (<?php echo count($log_lines); ?> righe, <?php echo number_format(filesize($log_file) / 1024, 2); ?> KB)
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            ❌ File log non trovato
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="flex gap-2">
                    <a href="?refresh=1" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        🔄 Aggiorna
                    </a>
                    <?php if ($log_exists): ?>
                        <a href="?clear=1" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500" onclick="return confirm('Sei sicuro di voler cancellare tutti i log?')">
                            🗑️ Cancella Log
                        </a>
                        <a href="?download=1" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                            📥 Scarica
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Gestione azioni -->
        <?php
        if (isset($_GET['clear']) && $_GET['clear'] == 1) {
            if (file_exists($log_file)) {
                file_put_contents($log_file, '');
                echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">✅ Log cancellati con successo</div>';
                header('Location: view_approval_logs.php');
                exit;
            }
        }
        
        if (isset($_GET['download']) && $_GET['download'] == 1) {
            if (file_exists($log_file)) {
                header('Content-Type: text/plain');
                header('Content-Disposition: attachment; filename="approval_process_' . date('Y-m-d_H-i-s') . '.log"');
                header('Content-Length: ' . filesize($log_file));
                readfile($log_file);
                exit;
            }
        }
        ?>

        <!-- Visualizzazione Log -->
        <?php if ($log_exists && !empty($log_lines)): ?>
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">📊 Log Dettagliati</h3>
                    <p class="text-sm text-gray-500">Ultime righe del log (più recenti in alto)</p>
                </div>
                
                <div class="overflow-x-auto">
                    <div class="bg-gray-50 p-4 font-mono text-sm" style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($log_lines as $line): ?>
                            <?php
                            $line_class = 'text-gray-700';
                            if (strpos($line, 'ERROR') !== false || strpos($line, 'ERRORE') !== false) {
                                $line_class = 'text-red-600 font-semibold';
                            } elseif (strpos($line, 'SUCCESS') !== false || strpos($line, '✅') !== false) {
                                $line_class = 'text-green-600 font-semibold';
                            } elseif (strpos($line, 'WARNING') !== false || strpos($line, '⚠️') !== false) {
                                $line_class = 'text-yellow-600 font-semibold';
                            } elseif (strpos($line, '=== INIZIO') !== false || strpos($line, '=== FINE') !== false) {
                                $line_class = 'text-blue-600 font-bold';
                            }
                            ?>
                            <div class="<?php echo $line_class; ?> mb-1"><?php echo htmlspecialchars($line); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php elseif ($log_exists): ?>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-center">
                    <div class="text-gray-400 text-6xl mb-4">📝</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">File Log Vuoto</h3>
                    <p class="text-gray-500">Il file log esiste ma è vuoto. Prova ad approvare una modifica per generare i log.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="text-center">
                    <div class="text-gray-400 text-6xl mb-4">❌</div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">File Log Non Trovato</h3>
                    <p class="text-gray-500">Il file log non esiste ancora. Prova ad approvare una modifica per crearlo.</p>
                    <div class="mt-4 text-sm text-gray-400">
                        <p>Percorso atteso: <code><?php echo $log_file; ?></code></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Istruzioni -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mt-6">
            <h3 class="text-lg font-medium text-blue-900 mb-3">📋 Come Usare Questo Tool</h3>
            <div class="text-blue-800 space-y-2">
                <p><strong>1. Genera Log:</strong> Vai su <a href="cantina_bookings.php" class="underline font-medium">Gestione Prenotazioni</a> e approva una modifica</p>
                <p><strong>2. Visualizza Log:</strong> Torna qui e clicca "Aggiorna" per vedere i nuovi log</p>
                <p><strong>3. Analizza:</strong> Cerca errori, eccezioni o punti dove il processo si blocca</p>
                <p><strong>4. Debug:</strong> I log mostrano ogni step del processo di approvazione</p>
            </div>
        </div>

        <!-- Struttura Log -->
        <div class="bg-gray-50 border border-gray-200 rounded-lg p-6 mt-6">
            <h3 class="text-lg font-medium text-gray-900 mb-3">🔍 Struttura dei Log</h3>
            <div class="text-gray-700 space-y-2 text-sm">
                <p><strong>=== INIZIO PROCESSO:</strong> Inizio della richiesta API</p>
                <p><strong>=== INIZIO APPROVAZIONE:</strong> Inizio del processo di approvazione</p>
                <p><strong>=== INIZIO INVIO EMAIL:</strong> Inizio dell'invio email</p>
                <p><strong>✅ SUCCESSO:</strong> Operazione completata con successo</p>
                <p><strong>❌ ERRORE:</strong> Operazione fallita</p>
                <p><strong>💥 ECCEZIONE:</strong> Errore PHP/eccezione</p>
                <p><strong>=== FINE:</strong> Fine di una sezione</p>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh ogni 5 secondi se ci sono log
<?php if ($log_exists && !empty($log_lines)): ?>
setInterval(function() {
    // Controlla se la pagina è attiva
    if (!document.hidden) {
        location.reload();
    }
}, 5000);
<?php endif; ?>

// Scroll automatico in fondo ai log
document.addEventListener('DOMContentLoaded', function() {
    const logContainer = document.querySelector('.bg-gray-50.p-4.font-mono');
    if (logContainer) {
        logContainer.scrollTop = logContainer.scrollHeight;
    }
});
</script>

<?php include BASEPATH . '/admin/views/layouts/footer.php'; ?>
