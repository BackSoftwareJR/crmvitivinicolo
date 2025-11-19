<!-- Step 1: Lingue - Replica esatta dello screenshot -->
<div class="bg-white min-h-screen">
    <!-- Progress bar arancione -->
    <div class="bg-gray-200 h-1">
        <div class="bg-orange-400 h-1" style="width: 25%"></div>
    </div>
    
    <div class="max-w-4xl mx-auto px-6 py-8">
        <!-- Testo descrittivo -->
        <div class="mb-8">
            <p class="text-gray-700 text-base">
                Scegli le lingue in cui svolgerai questo evento (visita, degustazione, ecc)
            </p>
        </div>
        
        <!-- Form selezione lingue -->
        <form id="languages-form" class="space-y-6">
            <div class="flex flex-wrap gap-4">
                <!-- English Button -->
                <button type="button" 
                        class="language-btn bg-purple-700 text-white px-6 py-3 rounded font-medium hover:bg-purple-800 transition-colors"
                        data-lang="en"
                        <?php echo in_array('en', $selectedLanguages) ? 'data-selected="true"' : 'data-selected="false"'; ?>>
                    English
                    <span class="ml-2">✓</span>
                </button>
                
                <!-- Italian Button -->
                <button type="button" 
                        class="language-btn bg-purple-700 text-white px-6 py-3 rounded font-medium hover:bg-purple-800 transition-colors"
                        data-lang="it"
                        <?php echo in_array('it', $selectedLanguages) ? 'data-selected="true"' : 'data-selected="false"'; ?>
                        data-required="true">
                    Italian
                    <span class="ml-2">✓</span>
                </button>
                
                <!-- French Button (nascosto inizialmente, si può aggiungere) -->
                <button type="button" 
                        class="language-btn bg-gray-300 text-gray-700 px-6 py-3 rounded font-medium hover:bg-gray-400 transition-colors"
                        data-lang="fr"
                        style="display: none;"
                        <?php echo in_array('fr', $selectedLanguages) ? 'data-selected="true"' : 'data-selected="false"'; ?>>
                    Français
                    <span class="ml-2">✓</span>
                </button>
                
                <!-- German Button (nascosto inizialmente) -->
                <button type="button" 
                        class="language-btn bg-gray-300 text-gray-700 px-6 py-3 rounded font-medium hover:bg-gray-400 transition-colors"
                        data-lang="de"
                        style="display: none;"
                        <?php echo in_array('de', $selectedLanguages) ? 'data-selected="true"' : 'data-selected="false"'; ?>>
                    Deutsch
                    <span class="ml-2">✓</span>
                </button>
            </div>
            
            <!-- Hidden input per lingue selezionate -->
            <input type="hidden" id="selected-languages" name="languages" value="<?php echo implode(',', $selectedLanguages); ?>">
        </form>
        
        <!-- Bottoni navigazione -->
        <div class="flex justify-end mt-12">
            <button type="button" 
                    id="next-btn"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-8 py-3 rounded font-medium flex items-center">
                Avanti
                <i class="fas fa-chevron-right ml-2"></i>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elementi
    const languageBtns = document.querySelectorAll('.language-btn');
    const hiddenInput = document.getElementById('selected-languages');
    const nextBtn = document.getElementById('next-btn');
    
    // Inizializza stato pulsanti
    updateButtonStates();
    updateHiddenInput();
    
    // Gestione click su pulsanti lingua
    languageBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const lang = this.dataset.lang;
            const isRequired = this.dataset.required === 'true';
            const isSelected = this.dataset.selected === 'true';
            
            // Non permettere di deselezionare lingue obbligatorie
            if (isRequired && isSelected) {
                return;
            }
            
            // Toggle selezione
            if (isSelected) {
                this.dataset.selected = 'false';
            } else {
                this.dataset.selected = 'true';
            }
            
            updateButtonStates();
            updateHiddenInput();
        });
    });
    
    // Aggiorna aspetto pulsanti
    function updateButtonStates() {
        languageBtns.forEach(btn => {
            const isSelected = btn.dataset.selected === 'true';
            const isRequired = btn.dataset.required === 'true';
            
            if (isSelected) {
                btn.classList.remove('bg-gray-300', 'text-gray-700');
                btn.classList.add('bg-purple-700', 'text-white');
                btn.querySelector('span').style.display = 'inline';
            } else {
                btn.classList.remove('bg-purple-700', 'text-white');
                btn.classList.add('bg-gray-300', 'text-gray-700');
                btn.querySelector('span').style.display = 'none';
            }
            
            // Stile diverso per pulsanti obbligatori
            if (isRequired) {
                btn.style.opacity = '1';
                btn.style.cursor = 'default';
            }
        });
    }
    
    // Aggiorna input nascosto
    function updateHiddenInput() {
        const selectedLangs = [];
        languageBtns.forEach(btn => {
            if (btn.dataset.selected === 'true') {
                selectedLangs.push(btn.dataset.lang);
            }
        });
        hiddenInput.value = selectedLangs.join(',');
    }
    
    // Gestione pulsante Avanti
    nextBtn.addEventListener('click', function() {
        const selectedLangs = hiddenInput.value.split(',').filter(lang => lang);
        
        if (selectedLangs.length === 0 || !selectedLangs.includes('it')) {
            alert('Devi selezionare almeno la lingua italiana');
            return;
        }
        
        // Salva dati via AJAX
        saveStepData(1, { languages: selectedLangs }, function(success) {
            if (success) {
                window.location.href = '?step=2';
            } else {
                alert('Errore nel salvataggio. Riprova.');
            }
        });
    });
    
    // Funzione salvataggio AJAX
    function saveStepData(step, data, callback) {
        fetch(window.location.href, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'save_step',
                step: step,
                data: JSON.stringify(data)
            })
        })
        .then(response => response.json())
        .then(result => {
            callback(result.success);
        })
        .catch(error => {
            console.error('Error:', error);
            callback(false);
        });
    }
});
</script> 