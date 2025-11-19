<!-- Modal per creare/modificare vino -->
<div id="wineModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-[#4a3a5a]" id="wineModalTitle">Nuovo Vino</h3>
                    <button onclick="closeWineModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="wineForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="form_action" id="wineFormAction" value="create_wine">
                    <input type="hidden" name="wine_id" id="wineId" value="">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Nome vino -->
                        <div class="md:col-span-2">
                            <label for="wineName" class="block text-sm font-medium text-gray-700 mb-2">Nome Completo *</label>
                            <input type="text" id="wineName" name="name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="es. Barolo Riserva">
                        </div>
                        
                        <!-- Annata -->
                        <div>
                            <label for="wineVintage" class="block text-sm font-medium text-gray-700 mb-2">Annata *</label>
                            <input type="number" id="wineVintage" name="vintage" required min="1900" max="2030"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="2020">
                        </div>
                        
                        <!-- Formato -->
                        <div>
                            <label for="wineFormat" class="block text-sm font-medium text-gray-700 mb-2">Formato *</label>
                            <select id="wineFormat" name="format" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent">
                                <option value="">Seleziona formato</option>
                                <option value="0.75L">0.75L</option>
                                <option value="1.5L">Magnum (1.5L)</option>
                                <option value="3L">Jeroboam (3L)</option>
                                <option value="6L">Imperial (6L)</option>
                            </select>
                        </div>
                        
                        <!-- Prezzo -->
                        <div>
                            <label for="winePrice" class="block text-sm font-medium text-gray-700 mb-2">Prezzo Membro (€) *</label>
                            <input type="number" id="winePrice" name="member_price" required step="0.01" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="85.00">
                        </div>
                        
                        <!-- Bottiglie disponibili -->
                        <div>
                            <label for="wineBottles" class="block text-sm font-medium text-gray-700 mb-2">Bottiglie Disponibili *</label>
                            <input type="number" id="wineBottles" name="available_bottles" required min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="18">
                        </div>
                        
                        <!-- Soglia scorte basse -->
                        <div>
                            <label for="wineLowStock" class="block text-sm font-medium text-gray-700 mb-2">Soglia Scorte Basse</label>
                            <input type="number" id="wineLowStock" name="low_stock_threshold" min="1" value="5"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="5">
                        </div>
                        
                        <!-- Descrizione -->
                        <div class="md:col-span-2">
                            <label for="wineDescription" class="block text-sm font-medium text-gray-700 mb-2">Note Sintetiche *</label>
                            <textarea id="wineDescription" name="description" required rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                      placeholder="Note su profilo olfattivo e gustativo (max 3 righe)"></textarea>
                        </div>
                        
                        <!-- Caratteristiche -->
                        <div class="md:col-span-2">
                            <label for="wineCharacteristics" class="block text-sm font-medium text-gray-700 mb-2">Caratteristiche Distintive *</label>
                            <textarea id="wineCharacteristics" name="characteristics" required rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                      placeholder="Fermentazione, legno, riposo, etc."></textarea>
                        </div>
                        
                        <!-- Upload Foto -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Foto del Vino</label>
                            
                            <!-- Immagine Attuale (solo in modifica) -->
                            <div id="currentImageContainer" class="mb-4 hidden">
                                <label class="block text-xs font-medium text-gray-600 mb-2">Immagine Attuale</label>
                                <div class="border border-gray-300 rounded-lg p-3 bg-gray-50 flex items-center justify-center">
                                    <div class="text-center">
                                        <img id="currentImageDisplay" src="" alt="Immagine attuale" class="mx-auto h-32 w-32 object-cover rounded-lg shadow-sm">
                                        <button type="button" onclick="deleteCurrentImage()" class="mt-2 text-red-600 hover:text-red-800 text-sm">
                                            <i class="fas fa-trash mr-1"></i>Elimina Immagine
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Sezione Caricamento Nuova Immagine -->
                            <div class="border-t border-gray-200 pt-4">
                                <label for="wineImage" class="block text-sm font-medium text-gray-700 mb-2">Carica Nuova Immagine</label>
                                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-gray-400 transition-colors">
                                    <div class="space-y-1 text-center">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <div class="flex text-sm text-gray-600">
                                            <label for="wineImage" class="relative cursor-pointer bg-white rounded-md font-medium text-[#C9A961] hover:text-[#A39067] focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-[#C9A961]">
                                                <span>Carica una foto</span>
                                                <input id="wineImage" name="image" type="file" class="sr-only" accept="image/jpeg,image/jpg,image/png,image/webp" onchange="previewNewImage(this)">
                                            </label>
                                            <p class="pl-1">o trascina qui</p>
                                        </div>
                                        <p class="text-xs text-gray-500">PNG, JPG, WEBP fino a 10MB</p>
                                    </div>
                                </div>
                                
                                <!-- Preview Nuova Immagine -->
                                <div id="newImagePreview" class="mt-4 hidden">
                                    <label class="block text-xs font-medium text-gray-600 mb-2">Anteprima Nuova Immagine</label>
                                    <div class="border border-gray-300 rounded-lg p-3 bg-gray-50">
                                        <img id="previewImg" src="" alt="Anteprima" class="mx-auto h-32 w-32 object-cover rounded-lg">
                                    </div>
                                    <div id="imageActionButtons" class="flex gap-2 mt-2">
                                        <!-- Pulsanti per modifica vino esistente -->
                                        <button type="button" id="saveImageBtn" onclick="saveWineImage()" class="flex-1 px-4 py-2 bg-[#C9A961] text-white rounded-lg hover:bg-[#A39067] transition-colors text-sm hidden">
                                            <i class="fas fa-save mr-1"></i>Salva Immagine
                                        </button>
                                        <button type="button" onclick="cancelNewImage()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors text-sm">
                                            Annulla
                                        </button>
                                    </div>
                                    <p id="newWineImageNote" class="text-xs text-gray-500 mt-2 hidden">
                                        L'immagine verrà salvata insieme al vino quando salverai il form.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="closeWineModal()" 
                                class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Annulla
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-[#C9A961] text-white rounded-lg hover:bg-[#A39067] transition-colors">
                            Salva Vino
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
let selectedWineImageFile = null;
let currentWineId = null;

function showWineModal(wineData = null) {
    const modal = document.getElementById('wineModal');
    const form = document.getElementById('wineForm');
    const title = document.getElementById('wineModalTitle');
    const actionInput = document.getElementById('wineFormAction');
    const wineIdInput = document.getElementById('wineId');
    
    // Reset immagine selezionata
    selectedWineImageFile = null;
    
    if (wineData) {
        // Modifica vino esistente
        title.textContent = 'Modifica Vino';
        actionInput.value = 'update_wine';
        wineIdInput.value = wineData.id;
        currentWineId = wineData.id;
        
        // Popola i campi
        document.getElementById('wineName').value = wineData.name || '';
        document.getElementById('wineVintage').value = wineData.vintage || '';
        document.getElementById('wineFormat').value = wineData.format || '';
        document.getElementById('winePrice').value = wineData.member_price || '';
        document.getElementById('wineBottles').value = wineData.available_bottles || '';
        document.getElementById('wineLowStock').value = wineData.low_stock_threshold || 5;
        document.getElementById('wineDescription').value = wineData.description || '';
        document.getElementById('wineCharacteristics').value = wineData.characteristics || '';
        
        // Mostra immagine corrente se presente
        if (wineData.image_path) {
            const currentImageContainer = document.getElementById('currentImageContainer');
            const currentImageDisplay = document.getElementById('currentImageDisplay');
            const imageUrl = '<?php echo BASE_URL; ?>/' + wineData.image_path;
            // Aggiungi cache busting
            const cacheBuster = '?v=' + Date.now();
            currentImageDisplay.src = imageUrl + cacheBuster;
            currentImageContainer.classList.remove('hidden');
        } else {
            document.getElementById('currentImageContainer').classList.add('hidden');
        }
        
        // Nascondi preview nuova immagine
        document.getElementById('newImagePreview').classList.add('hidden');
        
        // Mostra pulsante "Salva Immagine" per vino esistente
        document.getElementById('saveImageBtn').classList.remove('hidden');
        document.getElementById('newWineImageNote').classList.add('hidden');
    } else {
        // Nuovo vino
        title.textContent = 'Nuovo Vino';
        actionInput.value = 'create_wine';
        wineIdInput.value = '';
        currentWineId = null;
        form.reset();
        
        // Nascondi immagine corrente e preview
        document.getElementById('currentImageContainer').classList.add('hidden');
        document.getElementById('newImagePreview').classList.add('hidden');
        
        // Nascondi pulsante "Salva Immagine" per nuovo vino
        document.getElementById('saveImageBtn').classList.add('hidden');
        document.getElementById('newWineImageNote').classList.remove('hidden');
    }
    
    modal.classList.remove('hidden');
}

function closeWineModal() {
    document.getElementById('wineModal').classList.add('hidden');
}

// Chiudi modal cliccando fuori
document.getElementById('wineModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeWineModal();
    }
});

// Funzioni per gestione immagini
function previewNewImage(input) {
    if (input.files && input.files[0]) {
        selectedWineImageFile = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('newImagePreview').classList.remove('hidden');
            
            // Mostra/nascondi pulsante "Salva Immagine" in base al contesto
            if (currentWineId) {
                // Vino esistente: mostra pulsante "Salva Immagine"
                document.getElementById('saveImageBtn').classList.remove('hidden');
                document.getElementById('newWineImageNote').classList.add('hidden');
            } else {
                // Nuovo vino: nascondi pulsante "Salva Immagine", mostra nota
                document.getElementById('saveImageBtn').classList.add('hidden');
                document.getElementById('newWineImageNote').classList.remove('hidden');
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function cancelNewImage() {
    selectedWineImageFile = null;
    document.getElementById('wineImage').value = '';
    document.getElementById('newImagePreview').classList.add('hidden');
    document.getElementById('previewImg').src = '';
}

async function saveWineImage() {
    if (!selectedWineImageFile) {
        alert('Nessuna immagine selezionata');
        return;
    }
    
    if (!currentWineId) {
        alert('ID vino non valido');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'upload_wine_image');
    formData.append('wine_id', currentWineId);
    formData.append('image', selectedWineImageFile);
    
    try {
        const response = await fetch('wine-collection.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Immagine caricata con successo!');
            
            // Aggiorna immagine corrente
            if (result.image_path) {
                const currentImageContainer = document.getElementById('currentImageContainer');
                const currentImageDisplay = document.getElementById('currentImageDisplay');
                const imageUrl = '<?php echo BASE_URL; ?>/' + result.image_path;
                const cacheBuster = '?v=' + Date.now();
                currentImageDisplay.src = imageUrl + cacheBuster;
                currentImageContainer.classList.remove('hidden');
            }
            
            // Reset preview e input
            cancelNewImage();
        } else {
            alert('Errore nel caricamento: ' + (result.error || 'Errore sconosciuto'));
        }
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore di connessione');
    }
}

async function deleteCurrentImage() {
    if (!currentWineId) {
        alert('ID vino non valido');
        return;
    }
    
    if (!confirm('Sei sicuro di voler eliminare l\'immagine?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_wine_image');
    formData.append('wine_id', currentWineId);
    
    try {
        const response = await fetch('wine-collection.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('Immagine eliminata con successo!');
            document.getElementById('currentImageContainer').classList.add('hidden');
        } else {
            alert('Errore nell\'eliminazione: ' + (result.error || 'Errore sconosciuto'));
        }
    } catch (error) {
        console.error('Errore:', error);
        alert('Errore di connessione');
    }
}
</script>
