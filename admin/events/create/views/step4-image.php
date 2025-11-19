<!-- Step 4: Immagine - Upload, SEO e finalizzazione -->
<div class="bg-white min-h-screen">
    <!-- Progress bar arancione -->
    <div class="bg-gray-200 h-1">
        <div class="bg-orange-400 h-1" style="width: 100%"></div>
    </div>
    
    <div class="max-w-4xl mx-auto px-6 py-8">
        <!-- Testo descrittivo -->
        <div class="mb-8">
            <p class="text-gray-700 text-base">
                Completa la creazione dell'evento
            </p>
        </div>
        
        <!-- Form upload e SEO -->
        <form id="image-form" class="space-y-8">
            
            <!-- Upload Immagini -->
            <div class="space-y-8">
                <!-- Immagine principale - Nascosta -->
                <div style="display: none;">
                    <label class="block text-sm font-medium text-gray-700 mb-4">
                        Immagine principale dell'evento
                    </label>
                    
                    <!-- Area di upload principale -->
                    <div id="upload-area" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-orange-400 transition-colors cursor-pointer">
                        <input type="file" id="image-upload" name="event_image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="hidden">
                        
                        <div id="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600 mb-2">Clicca qui per caricare l'immagine principale</p>
                            <p class="text-sm text-gray-500">Formati supportati: JPG, PNG, GIF, WebP (max 5MB)</p>
                        </div>
                        
                        <div id="upload-preview" class="hidden">
                            <img id="preview-image" src="" alt="Preview" class="max-w-xs mx-auto rounded-lg shadow-md mb-4">
                            <p id="image-name" class="text-gray-700 font-medium"></p>
                            <button type="button" id="remove-image" class="text-red-500 hover:text-red-700 text-sm mt-2">
                                <i class="fas fa-trash mr-1"></i> Rimuovi immagine
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Immagine hero -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-4">
                        Immagine hero (sfondo pagina)
                        <span class="text-xs text-gray-500 ml-2">(opzionale)</span>
                    </label>
                    
                    <!-- Area di upload hero -->
                    <div id="upload-area-hero" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-orange-400 transition-colors cursor-pointer">
                        <input type="file" id="hero-image-upload" name="hero_image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="hidden">
                        
                        <div id="upload-placeholder-hero">
                            <i class="fas fa-image text-4xl text-gray-400 mb-4"></i>
                            <p class="text-gray-600 mb-2">Clicca qui per caricare l'immagine di sfondo</p>
                            <p class="text-sm text-gray-500">Consigliata immagine panoramica (1920x1080)</p>
                        </div>
                        
                        <div id="upload-preview-hero" class="hidden">
                            <img id="preview-image-hero" src="" alt="Hero Preview" class="max-w-xs mx-auto rounded-lg shadow-md mb-4">
                            <p id="image-name-hero" class="text-gray-700 font-medium"></p>
                            <button type="button" id="remove-image-hero" class="text-red-500 hover:text-red-700 text-sm mt-2">
                                <i class="fas fa-trash mr-1"></i> Rimuovi immagine hero
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- SEO Information - Nascosta -->
            <div class="bg-gray-50 p-6 rounded-lg" style="display: none;">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    <i class="fas fa-search mr-2"></i>
                    Informazioni SEO (opzionale)
                </h3>
                
                <div class="space-y-4">
                    <!-- SEO Title -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Titolo SEO
                            <span class="text-xs text-gray-500">(se diverso dal titolo principale)</span>
                        </label>
                        <input type="text" 
                               name="seo_title" 
                               maxlength="60"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                               placeholder="Inserisci un titolo ottimizzato per i motori di ricerca"
                               value="<?php echo htmlspecialchars($imageData['seo_title'] ?? ''); ?>">
                        <div class="text-xs text-gray-500 mt-1">
                            <span id="seo-title-count">0</span>/60 caratteri
                        </div>
                    </div>
                    
                    <!-- SEO Description -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Descrizione SEO
                        </label>
                        <textarea name="seo_description" 
                                  rows="3"
                                  maxlength="160"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                                  placeholder="Descrizione breve che apparirà nei risultati di ricerca"><?php echo htmlspecialchars($imageData['seo_description'] ?? ''); ?></textarea>
                        <div class="text-xs text-gray-500 mt-1">
                            <span id="seo-desc-count">0</span>/160 caratteri
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Riepilogo finale - Nascosto -->
            <div class="bg-blue-50 p-6 rounded-lg" style="display: none;">
                <h3 class="text-lg font-medium text-blue-900 mb-4">
                    <i class="fas fa-check-circle mr-2"></i>
                    Riepilogo evento
                </h3>
                
                <div id="event-summary" class="space-y-2 text-sm">
                    <!-- Sarà popolato dinamicamente -->
                </div>
            </div>
        </form>
        
        <!-- Bottoni navigazione -->
        <div class="flex justify-between mt-12">
            <button type="button" 
                    id="prev-btn"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-8 py-3 rounded font-medium flex items-center">
                <i class="fas fa-chevron-left mr-2"></i>
                Indietro
            </button>
            
            <button type="button" 
                    id="finish-btn"
                    class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded font-medium flex items-center">
                <i class="fas fa-save mr-2"></i>
                Crea Evento
            </button>
        </div>
        
        <!-- Modal di successo -->
        <div id="success-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
            <div class="bg-white p-8 rounded-lg shadow-xl max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="text-green-500 text-6xl mb-4">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Evento Creato!</h2>
                    <p class="text-gray-600 mb-6">L'evento è stato creato con successo.</p>
                    
                    <!-- Link alla pagina pubblica -->
                    <div class="bg-gray-50 p-4 rounded-lg mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Link anteprima evento:</label>
                        <div class="flex">
                            <input type="text" 
                                   id="public-link" 
                                   readonly 
                                   class="flex-1 px-3 py-2 bg-white border border-gray-300 rounded-l-md text-sm font-mono">
                            <button type="button" 
                                    id="copy-link-btn"
                                    class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-r-md text-sm">
                                <i class="fas fa-copy"></i>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Link di anteprima (visibile anche se evento non attivo)</p>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" 
                                id="view-event-btn"
                                class="flex-1 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded">
                            Visualizza Evento
                        </button>
                        <button type="button" 
                                id="back-calendar-btn"
                                class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded">
                            Torna al Calendario
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elementi immagine principale
    const uploadArea = document.getElementById('upload-area');
    const imageUpload = document.getElementById('image-upload');
    const uploadPlaceholder = document.getElementById('upload-placeholder');
    const uploadPreview = document.getElementById('upload-preview');
    const previewImage = document.getElementById('preview-image');
    const imageName = document.getElementById('image-name');
    const removeImageBtn = document.getElementById('remove-image');
    
    // Elementi immagine hero
    const uploadAreaHero = document.getElementById('upload-area-hero');
    const heroImageUpload = document.getElementById('hero-image-upload');
    const uploadPlaceholderHero = document.getElementById('upload-placeholder-hero');
    const uploadPreviewHero = document.getElementById('upload-preview-hero');
    const previewImageHero = document.getElementById('preview-image-hero');
    const imageNameHero = document.getElementById('image-name-hero');
    const removeImageHeroBtn = document.getElementById('remove-image-hero');
    
    const seoTitleInput = document.querySelector('input[name="seo_title"]');
    const seoDescInput = document.querySelector('textarea[name="seo_description"]');
    const seoTitleCount = document.getElementById('seo-title-count');
    const seoDescCount = document.getElementById('seo-desc-count');
    
    const eventSummary = document.getElementById('event-summary');
    const prevBtn = document.getElementById('prev-btn');
    const finishBtn = document.getElementById('finish-btn');
    
    const successModal = document.getElementById('success-modal');
    const publicLinkInput = document.getElementById('public-link');
    const copyLinkBtn = document.getElementById('copy-link-btn');
    const viewEventBtn = document.getElementById('view-event-btn');
    const backCalendarBtn = document.getElementById('back-calendar-btn');
    
    let selectedFile = null;
    let selectedHeroFile = null;
    let eventData = null;
    
    // Inizializza
    loadEventSummary();
    updateCharacterCounts();
    
    // Gestione upload area principale
    uploadArea.addEventListener('click', function() {
        imageUpload.click();
    });
    
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('border-orange-400');
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('border-orange-400');
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('border-orange-400');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelect(files[0]);
        }
    });
    
    imageUpload.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });
    
    // Gestione upload area hero
    uploadAreaHero.addEventListener('click', function() {
        heroImageUpload.click();
    });
    
    uploadAreaHero.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('border-orange-400');
    });
    
    uploadAreaHero.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('border-orange-400');
    });
    
    uploadAreaHero.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('border-orange-400');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleHeroFileSelect(files[0]);
        }
    });
    
    heroImageUpload.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleHeroFileSelect(this.files[0]);
        }
    });
    
    // Gestione selezione file
    function handleFileSelect(file) {
        // Validazione
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Formato file non supportato. Usa JPG, PNG, GIF o WebP');
            return;
        }
        
        if (file.size > 5 * 1024 * 1024) { // 5MB
            alert('Il file è troppo grande. Massimo 5MB');
            return;
        }
        
        selectedFile = file;
        
        // Mostra preview
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            imageName.textContent = file.name;
            
            uploadPlaceholder.classList.add('hidden');
            uploadPreview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
    
    // Rimozione immagine principale
    removeImageBtn.addEventListener('click', function() {
        selectedFile = null;
        imageUpload.value = '';
        
        uploadPlaceholder.classList.remove('hidden');
        uploadPreview.classList.add('hidden');
    });
    
    // Funzione per gestire la selezione dell'immagine hero
    function handleHeroFileSelect(file) {
        // Validazione
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            alert('Formato file non supportato. Usa JPG, PNG, GIF o WebP');
            return;
        }
        
        if (file.size > 5 * 1024 * 1024) { // 5MB
            alert('Il file è troppo grande. Massimo 5MB');
            return;
        }
        
        selectedHeroFile = file;
        
        // Mostra preview
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImageHero.src = e.target.result;
            imageNameHero.textContent = file.name;
            
            uploadPlaceholderHero.classList.add('hidden');
            uploadPreviewHero.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
    
    // Rimozione immagine hero
    removeImageHeroBtn.addEventListener('click', function() {
        selectedHeroFile = null;
        heroImageUpload.value = '';
        
        uploadPlaceholderHero.classList.remove('hidden');
        uploadPreviewHero.classList.add('hidden');
    });
    
    // Contatori caratteri
    function updateCharacterCounts() {
        seoTitleInput.addEventListener('input', function() {
            seoTitleCount.textContent = this.value.length;
        });
        
        seoDescInput.addEventListener('input', function() {
            seoDescCount.textContent = this.value.length;
        });
        
        // Inizializza contatori
        seoTitleCount.textContent = seoTitleInput.value.length;
        seoDescCount.textContent = seoDescInput.value.length;
    }
    
    // Carica riepilogo evento
    function loadEventSummary() {
        // Carica dati salvati via AJAX
        fetch(window.location.href + '&action=get_draft', {
            method: 'GET'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const draft = data.draft;
                const languages = draft.languages || ['it'];
                const texts = draft.texts || {};
                const params = draft.parameters || {};
                
                // Formatta lingue
                const languageNames = {
                    'it': 'Italiano',
                    'en': 'English', 
                    'fr': 'Français',
                    'de': 'Deutsch'
                };
                const languageList = languages.map(lang => languageNames[lang] || lang).join(', ');
                
                // Formatta prezzo
                const price = params.price ? `€${parseFloat(params.price).toFixed(2)}` : 'Non specificato';
                
                // Formatta durata
                const duration = params.duration_hours ? `${params.duration_hours} ore` : 'Non specificata';
                
                const summary = `
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <strong>Lingue:</strong> <span class="text-gray-600">${languageList}</span>
                        </div>
                        <div>
                            <strong>Prezzo:</strong> <span class="text-gray-600">${price}</span>
                        </div>
                        <div>
                            <strong>Posti:</strong> <span class="text-gray-600">${params.capacity || 'Non specificato'} persone</span>
                        </div>
                        <div>
                            <strong>Durata:</strong> <span class="text-gray-600">${duration}</span>
                        </div>
                        <div class="md:col-span-2">
                            <strong>Titolo:</strong> <span class="text-gray-600">${texts.title_it || 'Non specificato'}</span>
                        </div>
                        ${texts.description_it ? `<div class="md:col-span-2"><strong>Descrizione:</strong> <span class="text-gray-600">${texts.description_it.substring(0, 100)}${texts.description_it.length > 100 ? '...' : ''}</span></div>` : ''}
                    </div>
                `;
                eventSummary.innerHTML = summary;
            } else {
                // Fallback se non ci sono dati
                eventSummary.innerHTML = '<p class="text-gray-500">Nessun dato disponibile. Completa gli step precedenti.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading summary:', error);
            eventSummary.innerHTML = '<p class="text-gray-500">Errore nel caricamento del riepilogo.</p>';
        });
    }
    
    // Navigazione
    prevBtn.addEventListener('click', function() {
        window.location.href = '?step=3';
    });
    
    // Finalizzazione evento
    finishBtn.addEventListener('click', function() {
        finishBtn.disabled = true;
        finishBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creazione...';
        
        // Prepara dati
        const formData = new FormData();
        formData.append('action', 'finalize_event');
        
        // Aggiungi dati SEO
        formData.append('seo_title', seoTitleInput.value);
        formData.append('seo_description', seoDescInput.value);
        
        // Aggiungi immagine principale se selezionata
        if (selectedFile) {
            formData.append('event_image', selectedFile);
        }
        
        // Aggiungi immagine hero se selezionata
        if (selectedHeroFile) {
            formData.append('hero_image', selectedHeroFile);
        }
        
        // Invia richiesta
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            finishBtn.disabled = false;
            finishBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Crea Evento';
            
            if (result.success) {
                eventData = result;
                showSuccessModal(result);
            } else {
                alert('Errore nella creazione: ' + (result.error || 'Errore sconosciuto'));
            }
        })
        .catch(error => {
            finishBtn.disabled = false;
            finishBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Crea Evento';
            console.error('Error:', error);
            alert('Errore di connessione');
        });
    });
    
    // Mostra modal di successo
    function showSuccessModal(data) {
        // Usa l'URL restituito dal server o costruiscilo con parametro preview
        let publicUrl = data.public_url;
        if (!publicUrl) {
            const baseUrl = 'https://josettasaffirio.backsoftware.it';
            publicUrl = `${baseUrl}/esperienza.php?id=${data.event_id}`;
        }
        
        // Aggiungi parametro preview=1 per permettere la visualizzazione anche se non attivo
        const previewUrl = publicUrl.includes('?') 
            ? `${publicUrl}&preview=1` 
            : `${publicUrl}?preview=1`;
        
        publicLinkInput.value = previewUrl;
        successModal.classList.remove('hidden');
    }
    
    // Copia link
    copyLinkBtn.addEventListener('click', function() {
        publicLinkInput.select();
        document.execCommand('copy');
        
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="fas fa-check"></i>';
        this.classList.add('bg-green-500');
        this.classList.remove('bg-orange-500');
        
        setTimeout(() => {
            this.innerHTML = originalText;
            this.classList.remove('bg-green-500');
            this.classList.add('bg-orange-500');
        }, 2000);
    });
    
    // Visualizza evento (con preview)
    viewEventBtn.addEventListener('click', function() {
        if (eventData) {
            // Assicurati che l'URL abbia il parametro preview=1
            let previewUrl = publicLinkInput.value;
            if (!previewUrl.includes('preview=1')) {
                previewUrl = previewUrl.includes('?') 
                    ? `${previewUrl}&preview=1` 
                    : `${previewUrl}?preview=1`;
            }
            window.open(previewUrl, '_blank');
        }
    });
    
    // Torna al calendario
    backCalendarBtn.addEventListener('click', function() {
        window.location.href = '../../calendar.php';
    });
});
</script> 