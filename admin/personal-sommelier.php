<?php
/**
 * Personal Sommelier - Gestione Richieste
 * Area cantina per gestire le richieste Personal Sommelier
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

// Gestisce l'aggiornamento dello stato delle richieste
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $request_id = (int)$_POST['request_id'];
    $new_status = $_POST['status'];
    
    if (in_array($new_status, ['in_attesa', 'gestito'])) {
        $result = db_update('personal_sommelier_requests', 
            ['status' => $new_status, 'updated_at' => date('Y-m-d H:i:s')], 
            'id = ?', 'i', [$request_id]
        );
        
        if ($result) {
            $success_message = 'Stato della richiesta aggiornato con successo.';
        } else {
            $error_message = 'Errore durante l\'aggiornamento dello stato.';
        }
    }
}

// Recupera le richieste Personal Sommelier
$requests = db_fetch_all("
    SELECT psr.*, u.first_name, u.last_name, u.email as user_email
    FROM personal_sommelier_requests psr
    LEFT JOIN users u ON psr.user_id = u.id
    ORDER BY psr.created_at DESC
");

// Conta le richieste per stato
$stats = [
    'total' => count($requests),
    'pending' => count(array_filter($requests, function($r) { return $r['status'] === 'in_attesa'; })),
    'handled' => count(array_filter($requests, function($r) { return $r['status'] === 'gestito'; }))
];

$page_title = 'Personal Sommelier - Gestione Richieste';
?>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com"></script>
<!-- CSS area cantina -->
<link rel="stylesheet" href="assets/css/cantina-style.css?v=<?php echo time(); ?>">

<?php include 'views/layouts/cantina-header.php'; ?>

<div class="cantina-container">
    <div class="max-w-6xl mx-auto">
        <!-- Header -->
        <div class="glass-card rounded-xl p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="shrink-0 w-12 h-12 rounded-full bg-[#C9A961]/10 flex items-center justify-center text-[#C9A961]">
                        <i class="fas fa-user-tie text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-[#4a3a5a]">Personal Sommelier</h1>
                        <p class="text-gray-600">Gestione richieste consulenze</p>
                    </div>
                </div>
                
                <!-- Statistiche -->
                <div class="flex gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-[#C9A961]"><?php echo $stats['total']; ?></div>
                        <div class="text-xs text-gray-600">Totali</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-orange-500"><?php echo $stats['pending']; ?></div>
                        <div class="text-xs text-gray-600">In Attesa</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-500"><?php echo $stats['handled']; ?></div>
                        <div class="text-xs text-gray-600">Gestite</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messaggi di successo/errore -->
        <?php if (isset($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <!-- Lista Richieste -->
        <div class="glass-card rounded-xl p-6">
            <h2 class="text-xl font-semibold text-[#4a3a5a] mb-6">Richieste Personal Sommelier</h2>
            
            <?php if (empty($requests)): ?>
            <div class="text-center py-12">
                <div class="text-gray-400 text-6xl mb-4">
                    <i class="fas fa-inbox"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-600 mb-2">Nessuna richiesta</h3>
                <p class="text-gray-500">Non ci sono ancora richieste Personal Sommelier.</p>
            </div>
            <?php else: ?>
            
            <div class="space-y-4">
                <?php foreach ($requests as $request): ?>
                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <h3 class="font-semibold text-[#4a3a5a]">
                                    <?php echo htmlspecialchars($request['user_name']); ?>
                                </h3>
                                <span class="text-sm text-gray-500">
                                    <?php echo htmlspecialchars($request['user_email']); ?>
                                </span>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $request['status'] === 'in_attesa' ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800'; ?>">
                                    <?php echo $request['status'] === 'in_attesa' ? 'In Attesa' : 'Gestito'; ?>
                                </span>
                            </div>
                            
                            <div class="text-sm text-gray-600 mb-2">
                                <strong>Tipo:</strong> 
                                <?php echo $request['request_type'] === 'consulenza' ? 'Consulenza' : 'Incontro Personalizzato'; ?>
                                | 
                                <strong>Data:</strong> 
                                <?php echo date('d/m/Y H:i', strtotime($request['created_at'])); ?>
                            </div>
                            
                            <div class="bg-gray-50 rounded p-3 mb-3">
                                <p class="text-sm text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($request['message']); ?></p>
                            </div>
                        </div>
                        
                        <div class="ml-4">
                            <?php if ($request['status'] === 'in_attesa'): ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                <input type="hidden" name="status" value="gestito">
                                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm font-medium transition-colors">
                                    <i class="fas fa-check mr-1"></i>Gestito
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="text-green-600 text-sm font-medium">
                                <i class="fas fa-check-circle mr-1"></i>Completato
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'views/layouts/footer.php'; ?>
