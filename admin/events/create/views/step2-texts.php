<!-- Step 2: Testi - Struttura Aggiornata -->
<div class="bg-white min-h-screen">
    <!-- Progress bar arancione -->
    <div class="bg-gray-200 h-1">
        <div class="bg-orange-400 h-1" style="width: 50%"></div>
    </div>
    
    <div class="max-w-4xl mx-auto px-6 py-8">
        <!-- Testo descrittivo -->
        <div class="mb-8">
            <p class="text-gray-700 text-base">
                Inserisci i testi dell'evento nelle lingue precedentemente selezionate.
                <br>Rispetta il numero di caratteri indicato per ogni campo.
            </p>
        </div>
        
        <!-- Tab Navigation per lingue -->
        <div class="border-b border-gray-200 mb-6">
            <nav class="flex space-x-8">
                <?php foreach ($languages as $index => $lang): ?>
                    <?php 
                    $langNames = [
                        'it' => 'Italian',
                        'en' => 'English', 
                        'fr' => 'Français',
                        'de' => 'Deutsch'
                    ];
                    $langName = $langNames[$lang] ?? ucfirst($lang);
                    $isActive = $index === 0; // Primo tab attivo
                    ?>
                    <button type="button" 
                            class="language-tab pb-3 px-4 font-medium text-sm border-b-2 transition-colors <?php echo $isActive ? 'text-orange-500 border-orange-500' : 'text-gray-500 border-transparent hover:text-gray-700'; ?>"
                            data-lang="<?php echo $lang; ?>"
                            data-active="<?php echo $isActive ? 'true' : 'false'; ?>">
                        <?php echo $langName; ?>
                    </button>
                <?php endforeach; ?>
            </nav>
        </div>
        
        <!-- Form contenuti per ogni lingua -->
        <form id="texts-form">
            <?php foreach ($languages as $index => $lang): ?>
                <div class="language-content" 
                     data-lang="<?php echo $lang; ?>" 
                     style="display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                     
                    <!-- SEZIONE 1: INFORMAZIONI BASE -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b border-gray-200 pb-2">
                            📝 Informazioni Base
                        </h3>
                        
                        <!-- Titolo -->
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">Titolo *</label>
                                <div class="flex items-center">
                                    <span class="text-green-500 mr-2">✓</span>
                                    <span class="character-count text-sm text-gray-500" data-field="title_<?php echo $lang; ?>">0</span>
                                    <span class="text-sm text-gray-400 ml-1">/ 255</span>
                                </div>
                            </div>
                            <input type="text" 
                                   name="title_<?php echo $lang; ?>" 
                                   id="title_<?php echo $lang; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Inserisci il titolo dell'evento..."
                                   maxlength="255"
                                   value="<?php echo htmlspecialchars($texts['title_' . $lang] ?? ''); ?>">
                        </div>
                        
                        <!-- Sottotitolo -->
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">Sottotitolo</label>
                                <div class="flex items-center">
                                    <span class="text-green-500 mr-2">✓</span>
                                    <span class="character-count text-sm text-gray-500" data-field="subtitle_<?php echo $lang; ?>">0</span>
                                    <span class="text-sm text-gray-400 ml-1">/ 255</span>
                                </div>
                            </div>
                            <input type="text" 
                                   name="subtitle_<?php echo $lang; ?>" 
                                   id="subtitle_<?php echo $lang; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Inserisci un sottotitolo accattivante..."
                                   maxlength="255"
                                   value="<?php echo htmlspecialchars($texts['subtitle_' . $lang] ?? ''); ?>">
                        </div>
                        
                        <!-- Slogan -->
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">Slogan</label>
                                <div class="flex items-center">
                                    <span class="text-green-500 mr-2">✓</span>
                                    <span class="character-count text-sm text-gray-500" data-field="slogan_<?php echo $lang; ?>">0</span>
                                    <span class="text-sm text-gray-400 ml-1">/ 500</span>
                                </div>
                            </div>
                            <input type="text" 
                                   name="slogan_<?php echo $lang; ?>" 
                                   id="slogan_<?php echo $lang; ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                   placeholder="Inserisci uno slogan memorabile..."
                                   maxlength="500"
                                   value="<?php echo htmlspecialchars($texts['slogan_' . $lang] ?? ''); ?>">
                        </div>
                        
                        <!-- Descrizione -->
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">Descrizione</label>
                                <div class="flex items-center">
                                    <span class="text-green-500 mr-2">✓</span>
                                </div>
                            </div>
                            <textarea name="description_<?php echo $lang; ?>" 
                                      id="description_<?php echo $lang; ?>"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                      placeholder="Inserisci la descrizione dell'evento..."
                                      rows="6"><?php echo htmlspecialchars($texts['description_' . $lang] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- SEZIONE 2: COSA TI ASPETTA -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b border-gray-200 pb-2">
                            🎯 Cosa ti aspetta
                        </h3>
                        
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-3">
                                <label class="block text-sm font-medium text-gray-700">Elementi dell'esperienza</label>
                                <button type="button" 
                                        class="add-list-item-btn bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded text-sm font-medium"
                                        data-list="what_to_expect_<?php echo $lang; ?>">
                                    <i class="fas fa-plus mr-1"></i>Aggiungi
                                </button>
                            </div>
                            
                            <!-- Lista dinamica -->
                            <div class="list-container" id="what_to_expect_<?php echo $lang; ?>_container">
                                <?php 
                                $whatToExpectItems = [];
                                if (!empty($texts['what_to_expect_' . $lang])) {
                                    $whatToExpectItems = explode("\n", trim($texts['what_to_expect_' . $lang]));
                                    $whatToExpectItems = array_filter($whatToExpectItems, function($item) {
                                        return !empty(trim($item));
                                    });
                                }
                                
                                if (empty($whatToExpectItems)) {
                                    $whatToExpectItems = [''];
                                }
                                
                                foreach ($whatToExpectItems as $index => $item): 
                                ?>
                                <div class="list-item flex items-center mb-2" data-index="<?php echo $index; ?>">
                                    <div class="flex-1 mr-2">
                                        <input type="text" 
                                               name="what_to_expect_<?php echo $lang; ?>[]" 
                                               value="<?php echo htmlspecialchars(trim($item)); ?>"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                               placeholder="Es. Degustazione guidata di 5 vini">
                                    </div>
                                    <button type="button" 
                                            class="remove-list-item-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm"
                                            title="Rimuovi elemento">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Hidden textarea per storage -->
                            <textarea name="what_to_expect_<?php echo $lang; ?>" 
                                      id="what_to_expect_<?php echo $lang; ?>" 
                                      style="display: none;"><?php echo htmlspecialchars($texts['what_to_expect_' . $lang] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <!-- SEZIONE 3: COSA È INCLUSO -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b border-gray-200 pb-2">
                            ✅ Cosa è incluso
                        </h3>
                        
                        <div class="mb-6">
                            <div class="flex items-center justify-between mb-3">
                                <label class="block text-sm font-medium text-gray-700">Servizi e inclusi</label>
                                <button type="button" 
                                        class="add-list-item-btn bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded text-sm font-medium"
                                        data-list="whats_included_<?php echo $lang; ?>">
                                    <i class="fas fa-plus mr-1"></i>Aggiungi
                                </button>
                            </div>
                            
                            <!-- Lista dinamica -->
                            <div class="list-container" id="whats_included_<?php echo $lang; ?>_container">
                                <?php 
                                $whatsIncludedItems = [];
                                if (!empty($texts['whats_included_' . $lang])) {
                                    $whatsIncludedItems = explode("\n", trim($texts['whats_included_' . $lang]));
                                    $whatsIncludedItems = array_filter($whatsIncludedItems, function($item) {
                                        return !empty(trim($item));
                                    });
                                }
                                
                                if (empty($whatsIncludedItems)) {
                                    $whatsIncludedItems = [''];
                                }
                                
                                foreach ($whatsIncludedItems as $index => $item): 
                                ?>
                                <div class="list-item flex items-center mb-2" data-index="<?php echo $index; ?>">
                                    <div class="flex-1 mr-2">
                                        <input type="text" 
                                               name="whats_included_<?php echo $lang; ?>[]" 
                                               value="<?php echo htmlspecialchars(trim($item)); ?>"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                               placeholder="Es. Degustazione di 5 vini">
                                    </div>
                                    <button type="button" 
                                            class="remove-list-item-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm"
                                            title="Rimuovi elemento">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Hidden textarea per storage -->
                            <textarea name="whats_included_<?php echo $lang; ?>" 
                                      id="whats_included_<?php echo $lang; ?>" 
                                      style="display: none;"><?php echo htmlspecialchars($texts['whats_included_' . $lang] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- SEZIONE 4: FAQ DINAMICHE -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b border-gray-200 pb-2">
                            ❓ Domande frequenti (FAQ)
                        </h3>

                        <div class="mb-4 text-sm text-gray-600">
                            Inserisci le FAQ come coppie Domanda/Risposta. Verranno salvate per lingua e mostrate nell'ordine impostato.
                        </div>

                        <div class="faq-list" id="faqs_<?php echo $lang; ?>_container">
                            <?php 
                            $faqsRaw = $texts['faqs_' . $lang] ?? '[]';
                            $faqsDecoded = json_decode($faqsRaw, true);
                            if (!is_array($faqsDecoded)) { $faqsDecoded = []; }
                            if (empty($faqsDecoded)) { $faqsDecoded = [['q' => '', 'a' => '']]; }
                            foreach ($faqsDecoded as $index => $item): ?>
                                <div class="faq-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3" data-index="<?php echo $index; ?>">
                                    <div class="flex-1 mb-2 md:mb-0">
                                        <input type="text" 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                                               name="faqs_<?php echo $lang; ?>[<?php echo $index; ?>][q]" 
                                               placeholder="Domanda"
                                               value="<?php echo htmlspecialchars($item['q'] ?? ''); ?>">
                                    </div>
                                    <div class="flex-1 md:mr-2">
                                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" 
                                                  rows="2"
                                                  name="faqs_<?php echo $lang; ?>[<?php echo $index; ?>][a]" 
                                                  placeholder="Risposta"><?php echo htmlspecialchars($item['a'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="button" class="remove-faq-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm" title="Rimuovi">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex items-center space-x-2">
                            <button type="button" 
                                    class="add-faq-btn bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded text-sm font-medium"
                                    data-list="faqs_<?php echo $lang; ?>">
                                <i class="fas fa-plus mr-1"></i>Aggiungi FAQ
                            </button>
                        </div>

                        <!-- Hidden input per storage JSON -->
                        <input type="hidden" id="faqs_<?php echo $lang; ?>" name="faqs_<?php echo $lang; ?>" value='<?php echo htmlspecialchars($faqsRaw, ENT_QUOTES); ?>'>
                    </div>

                    <!-- SEZIONE 5: COME FUNZIONA -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4 border-b border-gray-200 pb-2">
                            🧭 Come funziona
                        </h3>

                        <div class="mb-4 text-sm text-gray-600">
                            Aggiungi uno o più step (Titolo + Descrizione). Verranno mostrati in ordine.
                        </div>

                        <div class="hiw-list" id="how_it_works_<?php echo $lang; ?>_container">
                            <?php 
                            $hiwRaw = $texts['how_it_works_' . $lang] ?? '[]';
                            $hiwDecoded = json_decode($hiwRaw, true);
                            if (!is_array($hiwDecoded)) { $hiwDecoded = []; }
                            if (empty($hiwDecoded)) { $hiwDecoded = [['t' => '', 'd' => '']]; }
                            foreach ($hiwDecoded as $index => $item): ?>
                                <div class="hiw-item flex flex-col space-y-2 md:space-y-0 md:flex-row md:items-start md:space-x-2 mb-3" data-index="<?php echo $index; ?>">
                                    <div class="flex-1">
                                        <input type="text" 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500"
                                               name="how_it_works_<?php echo $lang; ?>[<?php echo $index; ?>][t]" 
                                               placeholder="Titolo dello step"
                                               value="<?php echo htmlspecialchars($item['t'] ?? ''); ?>">
                                    </div>
                                    <div class="flex-1 md:mr-2">
                                        <textarea class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" 
                                                  rows="2"
                                                  name="how_it_works_<?php echo $lang; ?>[<?php echo $index; ?>][d]" 
                                                  placeholder="Descrizione dello step"><?php echo htmlspecialchars($item['d'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="button" class="remove-hiw-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm" title="Rimuovi">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="flex items-center space-x-2">
                            <button type="button" 
                                    class="add-hiw-btn bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded text-sm font-medium"
                                    data-list="how_it_works_<?php echo $lang; ?>">
                                <i class="fas fa-plus mr-1"></i>Aggiungi step
                            </button>
                        </div>

                        <!-- Hidden input per storage JSON -->
                        <input type="hidden" id="how_it_works_<?php echo $lang; ?>" name="how_it_works_<?php echo $lang; ?>" value='<?php echo htmlspecialchars($hiwRaw, ENT_QUOTES); ?>'>
                    </div>
                </div>
            <?php endforeach; ?>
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
    const languageTabs = document.querySelectorAll('.language-tab');
    const languageContents = document.querySelectorAll('.language-content');
    const characterCounts = document.querySelectorAll('.character-count');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    
    // Inizializza contatori caratteri
    updateCharacterCounts();
    
    // Gestione tab lingue
    languageTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const lang = this.dataset.lang;
            
            // Aggiorna tab attivi
            languageTabs.forEach(t => {
                t.classList.remove('text-orange-500', 'border-orange-500');
                t.classList.add('text-gray-500', 'border-transparent');
                t.dataset.active = 'false';
            });
            
            this.classList.remove('text-gray-500', 'border-transparent');
            this.classList.add('text-orange-500', 'border-orange-500');
            this.dataset.active = 'true';
            
            // Mostra contenuto corrispondente
            languageContents.forEach(content => {
                content.style.display = content.dataset.lang === lang ? 'block' : 'none';
            });
        });
    });
    

    
    // Funzione per aggiornare contatori caratteri
    function updateCharacterCounts() {
        characterCounts.forEach(counter => {
            const fieldId = counter.dataset.field;
            const field = document.getElementById(fieldId);
            if (field) {
                const count = field.value.length;
                counter.textContent = count;
                
                // Aggiorna colore in base al limite
                const maxLength = parseInt(field.maxLength);
                if (count > maxLength * 0.9) {
                    counter.classList.add('text-red-500');
                    counter.classList.remove('text-gray-500');
                } else {
                    counter.classList.remove('text-red-500');
                    counter.classList.add('text-gray-500');
                }
            }
        });
    }
    
    // Event listeners per contatori caratteri
    document.querySelectorAll('input[type="text"]').forEach(input => {
        input.addEventListener('input', updateCharacterCounts);
    });
    
    // Event listeners per textarea
    document.querySelectorAll('textarea').forEach(textarea => {
        textarea.addEventListener('input', updateCharacterCounts);
    });
    
    // Gestione liste dinamiche
    const addListButtons = document.querySelectorAll('.add-list-item-btn');
    const removeListButtons = document.querySelectorAll('.remove-list-item-btn');

    // Gestione FAQ dinamiche
    document.querySelectorAll('.add-faq-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const listBase = this.dataset.list; // faqs_it
            const container = document.getElementById(listBase + '_container');
            const items = container.querySelectorAll('.faq-item');
            const index = items.length;

            const wrapper = document.createElement('div');
            wrapper.className = 'faq-item flex flex-col md:flex-row md:items-start md:space-x-2 mb-3';
            wrapper.dataset.index = index;
            wrapper.innerHTML = `
                <div class="flex-1 mb-2 md:mb-0">
                    <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" name="${listBase}[${index}][q]" placeholder="Domanda">
                </div>
                <div class="flex-1 md:mr-2">
                    <textarea class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500" rows="2" name="${listBase}[${index}][a]" placeholder="Risposta"></textarea>
                </div>
                <button type="button" class="remove-faq-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm" title="Rimuovi">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            container.appendChild(wrapper);
            updateFaqHidden(listBase);

            wrapper.querySelector('.remove-faq-btn').addEventListener('click', function(){
                wrapper.remove();
                updateFaqHidden(listBase);
            });
        });
    });

    document.querySelectorAll('.remove-faq-btn').forEach(btn => {
        btn.addEventListener('click', function(){
            const item = this.closest('.faq-item');
            const container = item.parentElement;
            const listBase = container.id.replace('_container','');
            item.remove();
            updateFaqHidden(listBase);
        });
    });

    // Aggiorna hidden JSON quando si digitano domande/risposte
    document.addEventListener('input', function(e){
        const name = e.target.name || '';
        if (name.startsWith('faqs_') && (name.endsWith('[q]') || name.endsWith('[a]'))) {
            const listBase = name.substring(0, name.indexOf('['));
            updateFaqHidden(listBase);
        }
        if (name.startsWith('how_it_works_') && (name.endsWith('[t]') || name.endsWith('[d]'))) {
            const listBase = name.substring(0, name.indexOf('['));
            updateHiwHidden(listBase);
        }
    });

    function updateFaqHidden(listBase) {
        const container = document.getElementById(listBase + '_container');
        const rows = container.querySelectorAll('.faq-item');
        const data = [];
        rows.forEach(row => {
            const q = row.querySelector(`input[name^="${listBase}"][name$="[q]"]`);
            const a = row.querySelector(`textarea[name^="${listBase}"][name$="[a]"]`);
            const qVal = (q && q.value) ? q.value.trim() : '';
            const aVal = (a && a.value) ? a.value.trim() : '';
            if (qVal !== '' || aVal !== '') {
                data.push({q: qVal, a: aVal});
            }
        });
        const hidden = document.getElementById(listBase);
        hidden.value = JSON.stringify(data);
    }

    // Gestione HOW IT WORKS dinamiche
    document.querySelectorAll('.add-hiw-btn').forEach(btn => {
        btn.addEventListener('click', function(){
            const listBase = this.dataset.list; // how_it_works_it
            const container = document.getElementById(listBase + '_container');
            const items = container.querySelectorAll('.hiw-item');
            const index = items.length;

            const wrapper = document.createElement('div');
            wrapper.className = 'hiw-item flex flex-col space-y-2 md:space-y-0 md:flex-row md:items-start md:space-x-2 mb-3';
            wrapper.dataset.index = index;
            wrapper.innerHTML = `
                <div class=\"flex-1\">\n                    <input type=\"text\" class=\"w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500\" name=\"${listBase}[${index}][t]\" placeholder=\"Titolo dello step\">\n                </div>\n                <div class=\"flex-1 md:mr-2\">\n                    <textarea class=\"w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500\" rows=\"2\" name=\"${listBase}[${index}][d]\" placeholder=\"Descrizione dello step\"></textarea>\n                </div>\n                <button type=\"button\" class=\"remove-hiw-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm\" title=\"Rimuovi\">\n                    <i class=\"fas fa-trash\"></i>\n                </button>`;
            container.appendChild(wrapper);
            updateHiwHidden(listBase);

            wrapper.querySelector('.remove-hiw-btn').addEventListener('click', function(){
                wrapper.remove();
                updateHiwHidden(listBase);
            });
        });
    });

    document.querySelectorAll('.remove-hiw-btn').forEach(btn => {
        btn.addEventListener('click', function(){
            const item = this.closest('.hiw-item');
            const container = item.parentElement;
            const listBase = container.id.replace('_container','');
            item.remove();
            updateHiwHidden(listBase);
        });
    });

    function updateHiwHidden(listBase) {
        const container = document.getElementById(listBase + '_container');
        const rows = container.querySelectorAll('.hiw-item');
        const data = [];
        rows.forEach(row => {
            const t = row.querySelector(`input[name^="${listBase}"][name$="[t]"]`);
            const d = row.querySelector(`textarea[name^="${listBase}"][name$="[d]"]`);
            const tVal = (t && t.value) ? t.value.trim() : '';
            const dVal = (d && d.value) ? d.value.trim() : '';
            if (tVal !== '' || dVal !== '') {
                data.push({t: tVal, d: dVal});
            }
        });
        const hidden = document.getElementById(listBase);
        hidden.value = JSON.stringify(data);
    }
    
    // Aggiungi elemento alla lista
    addListButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const listName = this.dataset.list;
            const container = document.getElementById(listName + '_container');
            const items = container.querySelectorAll('.list-item');
            const newIndex = items.length;
            
            // Crea nuovo elemento
            const newItem = document.createElement('div');
            newItem.className = 'list-item flex items-center mb-2';
            newItem.dataset.index = newIndex;
            
            const fieldName = listName.replace('_it', '').replace('_en', '').replace('_fr', '').replace('_de', '');
            const lang = listName.split('_').pop();
            
            newItem.innerHTML = `
                <div class="flex-1 mr-2">
                    <input type="text" 
                           name="${listName}[]" 
                           value=""
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                           placeholder="Es. ${fieldName === 'what_to_expect' ? 'Degustazione guidata di 5 vini' : 'Degustazione di 5 vini'}">
                </div>
                <button type="button" 
                        class="remove-list-item-btn bg-red-500 hover:bg-red-600 text-white px-2 py-2 rounded text-sm"
                        title="Rimuovi elemento">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            
            container.appendChild(newItem);
            
            // Aggiungi event listener al nuovo pulsante rimuovi
            const newRemoveBtn = newItem.querySelector('.remove-list-item-btn');
            newRemoveBtn.addEventListener('click', function() {
                removeListItem(this);
            });
            
            // Focus sul nuovo campo
            const newInput = newItem.querySelector('input');
            newInput.focus();
            
            // Aggiorna textarea nascosta
            updateHiddenTextarea(listName);
        });
    });
    
    // Rimuovi elemento dalla lista
    removeListButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            removeListItem(this);
        });
    });
    
    function removeListItem(btn) {
        const listItem = btn.closest('.list-item');
        const container = listItem.closest('.list-container');
        const listName = container.id.replace('_container', '');
        
        listItem.remove();
        
        // Rinumera gli indici
        const items = container.querySelectorAll('.list-item');
        items.forEach((item, index) => {
            item.dataset.index = index;
        });
        
        // Aggiorna textarea nascosta
        updateHiddenTextarea(listName);
    }
    
    // Aggiorna textarea nascosta quando cambiano i valori
    document.addEventListener('input', function(e) {
        if (e.target.name && e.target.name.includes('[]')) {
            const listName = e.target.name.replace('[]', '');
            updateHiddenTextarea(listName);
        }
    });
    
    function updateHiddenTextarea(listName) {
        const container = document.getElementById(listName + '_container');
        const textarea = document.getElementById(listName);
        const inputs = container.querySelectorAll('input[type="text"]');
        
        const values = Array.from(inputs)
            .map(input => input.value.trim())
            .filter(value => value !== '');
        
        textarea.value = values.join('\n');
    }
    
    // Gestione navigazione
    prevBtn.addEventListener('click', function() {
        window.location.href = 'wizard.php?step=1';
    });
    
    nextBtn.addEventListener('click', function() {
        // Raccogli tutti i dati del form
        const formData = {};
        
        // Dati per ogni lingua
        languageContents.forEach(content => {
            const lang = content.dataset.lang;
            
            // Campi di testo
            ['title', 'subtitle', 'slogan'].forEach(field => {
                const input = document.getElementById(field + '_' + lang);
                if (input) {
                    formData[field + '_' + lang] = input.value;
                }
            });
            
            // Campi textarea
            ['description'].forEach(field => {
                const textarea = document.getElementById(field + '_' + lang);
                if (textarea) {
                    formData[field + '_' + lang] = textarea.value;
                }
            });
            
            // Campi lista (what_to_expect, whats_included)
            ['what_to_expect', 'whats_included'].forEach(field => {
                const textarea = document.getElementById(field + '_' + lang);
                if (textarea) {
                    formData[field + '_' + lang] = textarea.value;
                }
            });

            // FAQ per lingua (JSON in hidden)
            const faqsHidden = document.getElementById('faqs_' + lang);
            if (faqsHidden) {
                formData['faqs_' + lang] = faqsHidden.value || '[]';
            }

            // How it works per lingua (JSON in hidden)
            const hiwHidden = document.getElementById('how_it_works_' + lang);
            if (hiwHidden) {
                formData['how_it_works_' + lang] = hiwHidden.value || '[]';
            }
        });
        
        // Salva e vai avanti
        saveStepData(2, formData, function() {
            window.location.href = 'wizard.php?step=3';
        });
    });
    
    // Funzione per salvare i dati dello step
    function saveStepData(step, data, callback) {
        fetch('wizard.php', {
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
            if (result.success) {
                if (callback) callback();
            } else {
                alert('Errore nel salvataggio: ' + (result.error || 'Errore sconosciuto'));
            }
        })
        .catch(error => {
            console.error('Errore:', error);
            alert('Errore di connessione');
        });
    }
});
</script> 