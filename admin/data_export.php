<?php
/**
 * Data Export - Esportazione dati sistema cantina
 * Permette export in XLSX/JSON di prenotazioni, extra, eventi, utenti con filtri avanzati
 */

// Definisce il percorso base
define('BASEPATH', dirname(__DIR__));

// Carica le configurazioni
require_once BASEPATH . '/src/config.php';
require_once BASEPATH . '/src/db.php';
require_once BASEPATH . '/src/auth.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica login area cantina
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

// Gestione richiesta export
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'export') {
    require_once __DIR__ . '/controllers/DataExportController.php';
    $controller = new DataExportController();
    $controller->handleExport();
    exit;
}

$page_title = 'Data Export';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-2xl p-6 mb-6">
            <div class="flex items-start gap-4">
                <div class="shrink-0 w-12 h-12 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                    <i class="fas fa-download"></i>
                </div>
                <div>
                    <h1 class="text-2xl md:text-3xl font-semibold text-[#4a3a5a]">Data Export</h1>
                    <p class="text-gray-600 mt-2">Esporta i dati del sistema in formato Excel (XLSX) o JSON con filtri personalizzabili.</p>
                </div>
            </div>
        </div>

        <!-- Form Export -->
        <form method="POST" action="" class="space-y-8">
            <input type="hidden" name="action" value="export">
            
            <!-- Step 1: Cosa vuoi esportare? -->
            <div class="glass-card rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-[#4a3a5a] mb-2 flex items-center gap-2">
                    <span class="w-8 h-8 bg-[#C9A961] text-white rounded-full flex items-center justify-center text-sm font-bold">1</span>
                    Cosa vuoi esportare?
                </h2>
                <p class="text-gray-600 mb-4">Scegli il tipo di dati da scaricare</p>
                
                <div class="grid gap-3 md:grid-cols-3">
                    <label class="group relative p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-[#C9A961] transition-all">
                        <input type="radio" name="dataset" value="bookings" class="sr-only" checked>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600 group-hover:bg-[#C9A961] group-hover:text-white transition-all">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Prenotazioni</div>
                                <div class="text-sm text-gray-500">Tutte le prenotazioni con dettagli clienti ed eventi</div>
                            </div>
                        </div>
                        <div class="absolute top-2 right-2 w-5 h-5 border-2 border-gray-300 rounded-full group-hover:border-[#C9A961] transition-all">
                            <div class="hidden group-hover:block w-3 h-3 bg-[#C9A961] rounded-full m-0.5"></div>
                        </div>
                    </label>
                    
                    <label class="group relative p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-[#C9A961] transition-all">
                        <input type="radio" name="dataset" value="events" class="sr-only">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600 group-hover:bg-[#C9A961] group-hover:text-white transition-all">
                                <i class="fas fa-wine-glass-alt"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Esperienze</div>
                                <div class="text-sm text-gray-500">Catalogo delle esperienze e configurazioni</div>
                            </div>
                        </div>
                        <div class="absolute top-2 right-2 w-5 h-5 border-2 border-gray-300 rounded-full group-hover:border-[#C9A961] transition-all">
                            <div class="hidden group-hover:block w-3 h-3 bg-[#C9A961] rounded-full m-0.5"></div>
                        </div>
                    </label>
                    
                    <label class="group relative p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-[#C9A961] transition-all">
                        <input type="radio" name="dataset" value="users" class="sr-only">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center text-green-600 group-hover:bg-[#C9A961] group-hover:text-white transition-all">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900">Clienti</div>
                                <div class="text-sm text-gray-500">Anagrafica utenti registrati</div>
                            </div>
                        </div>
                        <div class="absolute top-2 right-2 w-5 h-5 border-2 border-gray-300 rounded-full group-hover:border-[#C9A961] transition-all">
                            <div class="hidden group-hover:block w-3 h-3 bg-[#C9A961] rounded-full m-0.5"></div>
                        </div>
                    </label>
                </div>
                
                <!-- Opzioni avanzate (collassabili) -->
                <details class="mt-4">
                    <summary class="cursor-pointer text-sm text-gray-600 hover:text-[#C9A961] flex items-center gap-1">
                        <i class="fas fa-chevron-right transform transition-transform"></i>
                        Altri dataset (cancellazioni, modifiche)
                    </summary>
                    <div class="mt-3 grid gap-3 md:grid-cols-2">
                        <label class="group relative p-3 border border-gray-200 rounded-lg cursor-pointer hover:border-[#C9A961] transition-all">
                            <input type="radio" name="dataset" value="cancellations" class="sr-only">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center text-red-600 text-sm">
                                    <i class="fas fa-times"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Cancellazioni</div>
                                    <div class="text-xs text-gray-500">Prenotazioni cancellate</div>
                                </div>
                            </div>
                        </label>
                        
                        <label class="group relative p-3 border border-gray-200 rounded-lg cursor-pointer hover:border-[#C9A961] transition-all">
                            <input type="radio" name="dataset" value="modifications" class="sr-only">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600 text-sm">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">Modifiche</div>
                                    <div class="text-xs text-gray-500">Richieste di modifica</div>
                                </div>
                            </div>
                        </label>
                    </div>
                </details>
            </div>

            <!-- Step 2: Filtri -->
            <div class="glass-card rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-[#4a3a5a] mb-2 flex items-center gap-2">
                    <span class="w-8 h-8 bg-[#C9A961] text-white rounded-full flex items-center justify-center text-sm font-bold">2</span>
                    Filtra i dati (opzionale)
                </h2>
                <p class="text-gray-600 mb-4">Imposta i filtri per limitare i dati da esportare</p>
                
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <!-- Date Range -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Data Inizio</label>
                        <input type="date" name="date_from" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Data Fine</label>
                        <input type="date" name="date_to" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]" value="<?php echo date('Y-m-t'); ?>">
                    </div>
                    
                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stato Prenotazione</label>
                        <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]">
                            <option value="">Tutti</option>
                            <option value="pending">In attesa</option>
                            <option value="confirmed">Confermata</option>
                            <option value="cancelled">Cancellata</option>
                            <option value="completed">Completata</option>
                        </select>
                    </div>
                    
                    <!-- Event -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Esperienza</label>
                        <select name="event_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]">
                            <option value="">Tutte</option>
                            <?php
                            $events = db_fetch_all("SELECT id, title FROM events ORDER BY title");
                            foreach ($events as $event) {
                                echo '<option value="' . $event['id'] . '">' . htmlspecialchars($event['title']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <!-- Language -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Lingua</label>
                        <select name="language" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]">
                            <option value="">Tutte</option>
                            <option value="it">Italiano</option>
                            <option value="en">Inglese</option>
                            <option value="fr">Francese</option>
                            <option value="de">Tedesco</option>
                        </select>
                    </div>
                    
                    <!-- Payment Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stato Pagamento</label>
                        <select name="payment_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#C9A961]">
                            <option value="">Tutti</option>
                            <option value="paid">Pagato</option>
                            <option value="unpaid">Non pagato</option>
                            <option value="refunded">Rimborsato</option>
                            <option value="failed">Fallito</option>
                        </select>
                    </div>
                </div>
                
                <!-- Advanced Filters -->
                <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <label class="flex items-center">
                        <input type="checkbox" name="has_extras" value="1" class="text-[#C9A961] focus:ring-[#C9A961]">
                        <span class="ml-2 text-sm text-gray-700">Solo con extra</span>
                    </label>
                    <label class="flex items-center">
                        <input type="checkbox" name="has_coupon" value="1" class="text-[#C9A961] focus:ring-[#C9A961]">
                        <span class="ml-2 text-sm text-gray-700">Solo con coupon</span>
                    </label>
                    <label class="flex items-center">
                        <input type="checkbox" name="reminder_sent" value="1" class="text-[#C9A961] focus:ring-[#C9A961]">
                        <span class="ml-2 text-sm text-gray-700">Promemoria inviato</span>
                    </label>
                    <label class="flex items-center">
                        <input type="checkbox" name="followup_sent" value="1" class="text-[#C9A961] focus:ring-[#C9A961]">
                        <span class="ml-2 text-sm text-gray-700">Follow-up inviato</span>
                    </label>
                </div>
            </div>

            <!-- Step 3: Formato e Opzioni -->
            <div class="glass-card rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-[#4a3a5a] mb-2 flex items-center gap-2">
                    <span class="w-8 h-8 bg-[#C9A961] text-white rounded-full flex items-center justify-center text-sm font-bold">3</span>
                    Come vuoi i dati?
                </h2>
                <p class="text-gray-600 mb-4">Scegli il formato e le opzioni di export</p>
                
                <!-- Formato -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Formato file</label>
                    <div class="grid gap-3 md:grid-cols-2">
                        <label class="group relative p-4 border-2 border-[#C9A961] rounded-xl cursor-pointer bg-[#C9A961]/5">
                            <input type="radio" name="format" value="xlsx" class="sr-only" checked>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center text-green-600">
                                    <i class="fas fa-file-excel"></i>
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-900">Excel (XLSX)</div>
                                    <div class="text-sm text-gray-500">Perfetto per analisi e grafici</div>
                                </div>
                            </div>
                            <div class="absolute top-2 right-2 w-5 h-5 bg-[#C9A961] border-2 border-[#C9A961] rounded-full">
                                <div class="w-3 h-3 bg-white rounded-full m-0.5"></div>
                            </div>
                        </label>
                        
                        <label class="group relative p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:border-[#C9A961] transition-all">
                            <input type="radio" name="format" value="json" class="sr-only">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600 group-hover:bg-[#C9A961] group-hover:text-white transition-all">
                                    <i class="fas fa-code"></i>
                                </div>
                                <div>
                                    <div class="font-semibold text-gray-900">JSON</div>
                                    <div class="text-sm text-gray-500">Per sviluppatori e integrazioni</div>
                                </div>
                            </div>
                            <div class="absolute top-2 right-2 w-5 h-5 border-2 border-gray-300 rounded-full group-hover:border-[#C9A961] transition-all">
                                <div class="hidden group-hover:block w-3 h-3 bg-[#C9A961] rounded-full m-0.5"></div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <!-- Include Options -->
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Includi nei dati</label>
                    <div class="grid gap-3 md:grid-cols-2">
                        <label class="flex items-center p-3 bg-gray-50 rounded-lg">
                            <input type="checkbox" name="include_event_details" value="1" class="text-[#C9A961] focus:ring-[#C9A961]" checked>
                            <span class="ml-3 text-sm text-gray-700">Dettagli evento (titolo, tipo, location)</span>
                        </label>
                        <label class="flex items-center p-3 bg-gray-50 rounded-lg">
                            <input type="checkbox" name="include_user_details" value="1" class="text-[#C9A961] focus:ring-[#C9A961]" checked>
                            <span class="ml-3 text-sm text-gray-700">Dettagli utente registrato</span>
                        </label>
                    </div>
                </div>
                
                <!-- Extra Handling (solo per dataset bookings) -->
                <div id="extras-options" class="mt-4 booking-only">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Gestione Extra</label>
                    <div class="grid gap-3 md:grid-cols-2">
                        <label class="flex items-center p-3 bg-blue-50 rounded-lg">
                            <input type="radio" name="extras_mode" value="aggregated" class="text-[#C9A961] focus:ring-[#C9A961]" checked>
                            <span class="ml-3 text-sm text-gray-700">Aggregati (colonna JSON)</span>
                        </label>
                        <label class="flex items-center p-3 bg-blue-50 rounded-lg">
                            <input type="radio" name="extras_mode" value="exploded" class="text-[#C9A961] focus:ring-[#C9A961]">
                            <span class="ml-3 text-sm text-gray-700">Esplosi (una riga per extra)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <div class="glass-card rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-semibold text-[#4a3a5a]">Pronto per l'export</h3>
                        <p class="text-sm text-gray-600 mt-1">Il file verrà scaricato automaticamente</p>
                        <div id="export-preview" class="mt-2 text-xs text-[#C9A961] font-medium">
                            Dataset: Prenotazioni | Periodo: questo mese
                        </div>
                    </div>
                    <button type="submit" class="px-8 py-4 bg-[#C9A961] text-white rounded-xl hover:bg-[#b9984f] transition flex items-center gap-3 text-lg font-semibold shadow-lg">
                        <i class="fas fa-download"></i>
                        Scarica Dati
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const datasetRadios = document.querySelectorAll('input[name="dataset"]');
    const formatRadios = document.querySelectorAll('input[name="format"]');
    const extrasOptions = document.getElementById('extras-options');
    const preview = document.getElementById('export-preview');
    
    // Gestione selezione visiva radio buttons
    function updateRadioSelection(name) {
        document.querySelectorAll(`input[name="${name}"]`).forEach(radio => {
            const label = radio.closest('label');
            if (radio.checked) {
                label.classList.add('border-[#C9A961]', 'bg-[#C9A961]/5');
                label.classList.remove('border-gray-200');
                const indicator = label.querySelector('.absolute div:last-child');
                if (indicator) {
                    indicator.classList.remove('hidden');
                    indicator.classList.add('bg-[#C9A961]');
                }
            } else {
                label.classList.remove('border-[#C9A961]', 'bg-[#C9A961]/5');
                label.classList.add('border-gray-200');
                const indicator = label.querySelector('.absolute div:last-child');
                if (indicator) {
                    indicator.classList.add('hidden');
                    indicator.classList.remove('bg-[#C9A961]');
                }
            }
        });
    }
    
    // Toggle extras options
    function toggleExtrasOptions() {
        const selectedDataset = document.querySelector('input[name="dataset"]:checked').value;
        if (selectedDataset === 'bookings') {
            extrasOptions.style.display = 'block';
        } else {
            extrasOptions.style.display = 'none';
        }
    }
    
    // Update preview
    function updatePreview() {
        const formData = new FormData(document.querySelector('form'));
        const dataset = formData.get('dataset');
        const dateFrom = formData.get('date_from');
        const dateTo = formData.get('date_to');
        const format = formData.get('format');
        
        const datasetNames = {
            'bookings': 'Prenotazioni',
            'events': 'Esperienze', 
            'users': 'Clienti',
            'cancellations': 'Cancellazioni',
            'modifications': 'Modifiche'
        };
        
        const formatNames = {
            'xlsx': 'Excel',
            'json': 'JSON'
        };
        
        const fromDate = new Date(dateFrom).toLocaleDateString('it-IT');
        const toDate = new Date(dateTo).toLocaleDateString('it-IT');
        
        preview.innerHTML = `<strong>${datasetNames[dataset]}</strong> in formato <strong>${formatNames[format]}</strong> dal <strong>${fromDate}</strong> al <strong>${toDate}</strong>`;
    }
    
    // Event listeners
    datasetRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            updateRadioSelection('dataset');
            toggleExtrasOptions();
            updatePreview();
        });
    });
    
    formatRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            updateRadioSelection('format');
            updatePreview();
        });
    });
    
    document.querySelector('form').addEventListener('change', updatePreview);
    
    // Initial state
    updateRadioSelection('dataset');
    updateRadioSelection('format');
    toggleExtrasOptions();
    updatePreview();
    
    // Details arrow animation
    document.querySelectorAll('details').forEach(details => {
        details.addEventListener('toggle', function() {
            const arrow = this.querySelector('i');
            if (this.open) {
                arrow.style.transform = 'rotate(90deg)';
            } else {
                arrow.style.transform = 'rotate(0deg)';
            }
        });
    });
});
</script>

<?php include 'views/layouts/footer.php'; ?>
