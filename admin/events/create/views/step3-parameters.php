<!-- Step 3: Parametri - Replica esatta dello screenshot -->
<div class="bg-white min-h-screen">
    <!-- Progress bar arancione -->
    <div class="bg-gray-200 h-1">
        <div class="bg-orange-400 h-1" style="width: 75%"></div>
    </div>
    
    <div class="max-w-4xl mx-auto px-6 py-8">
        <!-- Testo descrittivo -->
        <div class="mb-8">
            <p class="text-gray-700 text-base">
                Inserisci i parametri di questo evento. Clicca sulla "i" accanto al parametro per approfondirne il significato
            </p>
        </div>
        
        <!-- Form parametri -->
        <form id="parameters-form" class="space-y-8">
            
            <!-- Riga 1: Prezzo -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Prezzo -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Prezzo 
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Prezzo base dell'evento">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="price" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="20"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars($parameters['price'] ?? ''); ?>">
                </div>
            </div>
            
            <!-- Riga 1.5: Prezzi per fasce di età -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Prezzo 0-4 anni -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Prezzo 0-4 anni
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Prezzo per bambini da 0 a 4 anni (0 = gratuito)">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="baby_price" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="0"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars($parameters['baby_price'] ?? '0'); ?>">
                    <p class="text-xs text-gray-500 mt-1">0 = gratuito</p>
                </div>
                
                <!-- Prezzo 5-8 anni -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Prezzo 5-8 anni
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Prezzo per bambini da 5 a 8 anni (0 = gratuito)">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="child_price" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="0"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars($parameters['child_price'] ?? '0'); ?>">
                    <p class="text-xs text-gray-500 mt-1">0 = gratuito</p>
                </div>
                
                <!-- Prezzo 9-17 anni -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Prezzo 9-17 anni
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Prezzo per ragazzi da 9 a 17 anni">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="teen_price" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="10"
                           min="0"
                           step="0.01"
                           value="<?php echo htmlspecialchars($parameters['teen_price'] ?? '10'); ?>">
                    <p class="text-xs text-gray-500 mt-1">Prezzo ridotto per adolescenti</p>
                </div>
            </div>
            
            <!-- Riga 2: Posti disponibili e Minimo persone -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Posti disponibili -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Posti disponibili 
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Numero massimo di partecipanti">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="capacity" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="10"
                           min="1"
                           max="100"
                           value="<?php echo htmlspecialchars($parameters['capacity'] ?? '10'); ?>">
                </div>
                
                <!-- Minimo persone -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Minimo persone 
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Numero minimo per confermare l'evento">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="min_guests" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="1"
                           min="1"
                           value="<?php echo htmlspecialchars($parameters['min_guests'] ?? '1'); ?>">
                </div>
            </div>
            
            <!-- Riga 3: Massimo persone e Durata -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Massimo persone -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Massimo persone 
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Limite massimo partecipanti (0 = illimitato)">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <input type="number" 
                           name="max_guests" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="0"
                           min="0"
                           value="<?php echo htmlspecialchars($parameters['max_guests'] ?? '0'); ?>">
                </div>
                
                <!-- Durata -->
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Durata 
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Durata dell'evento in ore">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <select name="duration_hours" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="0.5" <?php echo ($parameters['duration_hours'] ?? '1') == '0.5' ? 'selected' : ''; ?>>30 minuti</option>
                        <option value="1" <?php echo ($parameters['duration_hours'] ?? '1') == '1' ? 'selected' : ''; ?>>1 ora</option>
                        <option value="1.5" <?php echo ($parameters['duration_hours'] ?? '1') == '1.5' ? 'selected' : ''; ?>>1.5 ore</option>
                        <option value="2" <?php echo ($parameters['duration_hours'] ?? '1') == '2' ? 'selected' : ''; ?>>2 ore</option>
                        <option value="2.5" <?php echo ($parameters['duration_hours'] ?? '1') == '2.5' ? 'selected' : ''; ?>>2.5 ore</option>
                        <option value="3" <?php echo ($parameters['duration_hours'] ?? '1') == '3' ? 'selected' : ''; ?>>3 ore</option>
                        <option value="4" <?php echo ($parameters['duration_hours'] ?? '1') == '4' ? 'selected' : ''; ?>>4 ore</option>
                    </select>
                </div>
            </div>

            <!-- Riga 4.1: Promemoria Email -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Promemoria via email (24h prima)
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Se attivo, il sistema invia un'email di reminder 24 ore prima della prenotazione.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="send_reminder_email" value="1" class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" <?php echo !empty($parameters['send_reminder_email']) ? 'checked' : ''; ?>>
                        <span class="ml-2 text-sm text-gray-700">Abilita invio promemoria</span>
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ore prima del promemoria</label>
                    <input type="number" name="reminder_hours_before" min="1" step="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" value="<?php echo htmlspecialchars($parameters['reminder_hours_before'] ?? '24'); ?>">
                </div>
            </div>

            <!-- Riga 4.2: Follow-up Email -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <label class="flex items-center text-sm font-medium text-gray-700 mb-2">
                        Follow-up via email (48h dopo)
                        <button type="button" class="ml-2 text-gray-400 hover:text-gray-600" title="Se attivo, il sistema invia un'email di follow-up 48 ore dopo l'esperienza.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="send_followup_email" value="1" class="rounded border-gray-300 text-orange-500 focus:ring-orange-500" <?php echo !empty($parameters['send_followup_email']) ? 'checked' : ''; ?>>
                        <span class="ml-2 text-sm text-gray-700">Abilita invio follow-up</span>
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Ore dopo l'esperienza</label>
                    <input type="number" name="followup_hours_after" min="1" step="1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" value="<?php echo htmlspecialchars($parameters['followup_hours_after'] ?? '48'); ?>">
                </div>
            </div>
            
            <!-- Etichette personalizzate - Nascosta -->
            <div style="display: none;">
                <label class="flex items-center">
                    <input type="checkbox" 
                           name="custom_labels_enabled" 
                           id="custom-labels-enabled"
                           class="rounded border-gray-300 text-orange-500 focus:ring-orange-500">
                    <span class="ml-2 text-sm text-gray-700">Voglio sostituire le diciture di default "Persona" e "Ospiti"</span>
                </label>
                
                <div id="custom-labels-form" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4" style="display: none;">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Etichetta singolare</label>
                        <input type="text" 
                               name="custom_label_singular" 
                               placeholder="Persona"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Etichetta plurale</label>
                        <input type="text" 
                               name="custom_label_plural" 
                               placeholder="Ospiti"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>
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
    const customLabelsEnabled = document.getElementById('custom-labels-enabled');
    const customLabelsForm = document.getElementById('custom-labels-form');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    // Gestione etichette personalizzate
    customLabelsEnabled.addEventListener('change', function() {
        customLabelsForm.style.display = this.checked ? 'grid' : 'none';
    });
    
    // Gestione navigazione
    prevBtn.addEventListener('click', function() {
        window.location.href = '?step=2';
    });
    
    nextBtn.addEventListener('click', function() {
        // Raccoglie tutti i dati del form
        const formData = new FormData(document.getElementById('parameters-form'));
        const data = {};
        
        // Converte FormData in oggetto
        for (let [key, value] of formData.entries()) {
            data[key] = value;
        }
        
        // Nessuna variazione di prezzo (campo rimosso dall'interfaccia)
        data.price_variations = [];
        
        // Gestisci etichette personalizzate
        if (data.custom_labels_enabled) {
            data.custom_labels = {
                singular: data.custom_label_singular || 'Persona',
                plural: data.custom_label_plural || 'Ospiti'
            };
        }
        
        // Validazione base
        if (!data.price || parseFloat(data.price) <= 0) {
            alert('Il prezzo deve essere maggiore di 0');
            return;
        }
        
        if (!data.capacity || parseInt(data.capacity) <= 0) {
            alert('I posti disponibili devono essere maggiori di 0');
            return;
        }
        
        if (data.min_guests && data.capacity && parseInt(data.min_guests) > parseInt(data.capacity)) {
            alert('Il minimo persone non può essere maggiore dei posti disponibili');
            return;
        }
        
        // Salva dati via AJAX
        saveStepData(3, data, function(success) {
            if (success) {
                window.location.href = '?step=4';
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