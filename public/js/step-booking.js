/**
 * Step Booking JavaScript
 * Gestisce la logica per il processo di prenotazione a step
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM Content Loaded - Initializing step booking...');
    
    // Recupera i dati dall'HTML
    const minGuestsElement = document.querySelector('input[name="min_guests"]');
    const maxGuestsElement = document.querySelector('input[name="max_guests"]');
    const basePriceElement = document.querySelector('input[name="experience_price"]');
    
    console.log('📊 Form elements found:', {
        minGuestsElement: !!minGuestsElement,
        maxGuestsElement: !!maxGuestsElement,
        basePriceElement: !!basePriceElement
    });
    
    const minGuests = minGuestsElement ? parseInt(minGuestsElement.value) : 2;
    const maxGuests = maxGuestsElement ? parseInt(maxGuestsElement.value) : 8;
    const basePrice = basePriceElement ? parseFloat(basePriceElement.value) : 50;
    
    console.log('📊 Parsed values:', { minGuests, maxGuests, basePrice });
    
    let currentStep = 1;
    let currentGuests = minGuests;
    let selectedDate = null;
    let selectedTime = null;
    
    // Initialize Flatpickr
    const datePickerElement = document.getElementById('date-picker');
    console.log('🔍 Date picker element found:', !!datePickerElement);
    console.log('🔍 Flatpickr available:', typeof flatpickr !== 'undefined');
    
    if (!datePickerElement) {
        console.error('❌ Date picker element not found!');
        return;
    }
    
    if (typeof flatpickr === 'undefined') {
        console.error('❌ Flatpickr library not loaded!');
        return;
    }
    
    console.log('🚀 Initializing Flatpickr...');
        
        const datePicker = flatpickr('#date-picker', {
            locale: 'it',
            dateFormat: 'd/m/Y',
            minDate: 'today',
            maxDate: new Date().fp_incr(90),
            
            // Usiamo sia onChange che onValueUpdate per essere sicuri
            onChange: function(selectedDates, dateStr) {
                console.log('📅 Date picker onChange triggered:', { selectedDates, dateStr });
                handleDateChange(selectedDates, dateStr);
            },
            
            onValueUpdate: function(selectedDates, dateStr) {
                console.log('🔄 Date picker onValueUpdate triggered:', { selectedDates, dateStr });
                handleDateChange(selectedDates, dateStr);
            },
            
            onReady: function() {
                console.log('✅ Flatpickr ready');
            }
        });
        
        // Funzione unificata per gestire il cambio di data
        function handleDateChange(selectedDates, dateStr) {
            console.log('📊 handleDateChange called:', { selectedDates, dateStr });
            
            if (selectedDates.length > 0) {
                selectedDate = selectedDates[0];
                const hiddenDateElement = document.getElementById('hidden-date');
                if (hiddenDateElement) {
                    hiddenDateElement.value = selectedDate.toISOString().split('T')[0];
                    console.log('💾 Hidden date field updated:', hiddenDateElement.value);
                }
                
                // AGGIORNATO: Carica dinamicamente i time slots per la data selezionata
                console.log('🚀 About to call loadTimeSlots with:', dateStr);
                loadTimeSlots(dateStr);
                
                checkStep1Complete();
            } else {
                console.log('⚠️ No dates selected, clearing time slots');
                const timeSlotsContainer = document.getElementById('time-slots');
                if (timeSlotsContainer) {
                    timeSlotsContainer.innerHTML = '<div class="time-placeholder">Seleziona prima una data per vedere gli orari disponibili</div>';
                }
            }
        }
        
    // Aggiungiamo anche un listener diretto al campo input come fallback
    datePickerElement.addEventListener('change', function() {
        console.log('📅 Direct input change event:', this.value);
        if (this.value) {
            console.log('🔄 Triggering loadTimeSlots from direct change with:', this.value);
            loadTimeSlots(this.value);
        }
    });
    
    // Guest controls
    const guestMinusBtn = document.getElementById('guest-minus');
    const guestPlusBtn = document.getElementById('guest-plus');
    
    if (guestMinusBtn) {
        guestMinusBtn.addEventListener('click', function() {
            if (currentGuests > minGuests) {
                currentGuests--;
                updateGuestDisplay();
            }
        });
    }
    
    if (guestPlusBtn) {
        guestPlusBtn.addEventListener('click', function() {
            if (currentGuests < maxGuests) {
                currentGuests++;
                updateGuestDisplay();
            }
        });
    }
    
    function updateGuestDisplay() {
        const guestDisplayElement = document.getElementById('guest-display');
        const hiddenGuestsElement = document.getElementById('hidden-guests');
        const summaryGuestsElement = document.getElementById('summary-guests');
        const summaryTotalElement = document.getElementById('summary-total');
        
        if (guestDisplayElement) {
            guestDisplayElement.textContent = currentGuests;
        }
        
        if (hiddenGuestsElement) {
            hiddenGuestsElement.value = currentGuests;
        }
        
        if (summaryGuestsElement) {
            summaryGuestsElement.textContent = currentGuests + ' person' + (currentGuests > 1 ? 'e' : 'a');
        }
        
        if (summaryTotalElement) {
            const total = basePrice * currentGuests;
            summaryTotalElement.textContent = '€' + total.toLocaleString('it-IT');
        }
        
        // Update button states
        if (guestMinusBtn) {
            guestMinusBtn.disabled = currentGuests <= minGuests;
        }
        if (guestPlusBtn) {
            guestPlusBtn.disabled = currentGuests >= maxGuests;
        }
        
        checkStep1Complete();
    }
    
    // AGGIORNATO: Funzione per caricare dinamicamente i time slots
    async function loadTimeSlots(date) {
        console.log('🔄 loadTimeSlots called with date:', date);
        
        const timeSlotsContainer = document.getElementById('time-slots');
        const experienceIdElement = document.querySelector('input[name="experience_id"]');
        
        console.log('📦 Elements found:', {
            timeSlotsContainer: !!timeSlotsContainer,
            experienceIdElement: !!experienceIdElement
        });
        
        if (!timeSlotsContainer) {
            console.error('❌ time-slots container not found!');
            return;
        }
        
        if (!experienceIdElement) {
            console.error('❌ experience_id input not found!');
            return;
        }
        
        const experienceId = experienceIdElement.value;
        console.log('🎯 Experience ID:', experienceId);
        
        // Mostra loading
        timeSlotsContainer.innerHTML = '<div class="time-placeholder">Caricamento orari disponibili...</div>';
        
        try {
            const url = 'get-time-slots.php';
            const requestBody = `experience_id=${experienceId}&date=${encodeURIComponent(date)}`;
            
            console.log('🚀 Making API request:', { url, requestBody });
            
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: requestBody
            });
            
            console.log('📡 Response status:', response.status);
            
            const data = await response.json();
            console.log('📄 Response data:', data);
            
            if (data.success) {
                console.log('✅ API success, rendering', data.timeSlots.length, 'time slots');
                renderTimeSlots(data.timeSlots);
            } else {
                console.log('⚠️ API returned success=false:', data.error);
                timeSlotsContainer.innerHTML = `<div class="time-placeholder">Nessun orario disponibile per questa data<br><small>${data.error || ''}</small></div>`;
            }
        } catch (error) {
            console.error('❌ Error loading time slots:', error);
            timeSlotsContainer.innerHTML = `<div class="time-placeholder">Errore nel caricamento degli orari<br><small>${error.message}</small></div>`;
        }
    }
    
    // Funzione per renderizzare i time slots
    function renderTimeSlots(timeSlots) {
        console.log('🎨 renderTimeSlots called with:', timeSlots);
        
        const container = document.getElementById('time-slots');
        if (!container) {
            console.error('❌ Container not found in renderTimeSlots');
            return;
        }
        
        container.innerHTML = '';
        
        if (timeSlots.length === 0) {
            console.log('📝 No time slots to render');
            container.innerHTML = '<div class="time-placeholder">Nessun orario disponibile per questa data</div>';
            return;
        }
        
        console.log('🏗️ Rendering', timeSlots.length, 'time slots');
        
        timeSlots.forEach((slot, index) => {
            console.log(`  📌 Slot ${index + 1}:`, slot);
            
            const timeSlotElement = document.createElement('div');
            timeSlotElement.className = `time-option ${slot.available ? '' : 'disabled'}`;
            timeSlotElement.dataset.time = slot.time;
            
            timeSlotElement.innerHTML = `
                <div class="time-display">${slot.time}</div>
                <div class="time-availability">
                    ${slot.available ? `${slot.available_spots} posti` : 'Completo'}
                </div>
            `;
            
            // Aggiungi event listener solo se disponibile
            if (slot.available) {
                timeSlotElement.addEventListener('click', function() {
                    console.log('🖱️ Time slot clicked:', slot.time);
                    document.querySelectorAll('.time-option').forEach(o => o.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedTime = this.dataset.time;
                    
                    const hiddenTimeElement = document.getElementById('hidden-time');
                    if (hiddenTimeElement) {
                        hiddenTimeElement.value = selectedTime;
                    }
                    
                    checkStep1Complete();
                });
            }
            
            container.appendChild(timeSlotElement);
        });
        
        console.log('✅ Time slots rendered successfully');
    }
    
    function checkStep1Complete() {
        const step1Complete = selectedDate && selectedTime;
        const nextBtn1 = document.getElementById('next-1');
        if (nextBtn1) {
            nextBtn1.disabled = !step1Complete;
        }
    }
    
    // Step navigation
    const nextBtn1 = document.getElementById('next-1');
    if (nextBtn1) {
        nextBtn1.addEventListener('click', function() {
            if (selectedDate && selectedTime) {
                const summaryDateElement = document.getElementById('summary-date');
                const summaryTimeElement = document.getElementById('summary-time');
                
                if (summaryDateElement && selectedDate) {
                    summaryDateElement.textContent = selectedDate.toLocaleDateString('it-IT');
                }
                
                if (summaryTimeElement && selectedTime) {
                    summaryTimeElement.textContent = selectedTime;
                }
                
                goToStep(2);
            }
        });
    }
    
    const prevBtn2 = document.getElementById('prev-2');
    if (prevBtn2) {
        prevBtn2.addEventListener('click', () => goToStep(1));
    }
    
    const nextBtn2 = document.getElementById('next-2');
    if (nextBtn2) {
        nextBtn2.addEventListener('click', function() {
            if (validateStep2()) {
                goToStep(3);
            }
        });
    }
    
    const prevBtn3 = document.getElementById('prev-3');
    if (prevBtn3) {
        prevBtn3.addEventListener('click', () => goToStep(2));
    }
    
    // Step 2 validation
    function validateStep2() {
        const requiredFields = ['first_name', 'email', 'phone'];
        let valid = true;
        
        requiredFields.forEach(field => {
            const input = document.querySelector(`[name="${field}"]`);
            if (input) {
                if (!input.value.trim()) {
                    valid = false;
                    input.style.borderColor = '#ff4444';
                } else {
                    input.style.borderColor = '#e0e0e0';
                }
            }
        });
        
        // Email validation
        const emailInput = document.querySelector('[name="email"]');
        if (emailInput && emailInput.value.trim()) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailInput.value)) {
                valid = false;
                emailInput.style.borderColor = '#ff4444';
            }
        }
        
        return valid;
    }
    
    // Listen for input changes in step 2
    document.querySelectorAll('#step-2 input[required]').forEach(input => {
        input.addEventListener('input', function() {
            const step2Valid = validateStep2();
            const nextBtn2 = document.getElementById('next-2');
            if (nextBtn2) {
                nextBtn2.disabled = !step2Valid;
            }
        });
    });
    
    function goToStep(step) {
        // Hide all panels
        document.querySelectorAll('.step-panel').forEach(panel => {
            panel.classList.remove('active');
        });
        
        // Show target panel
        const targetPanel = document.getElementById(`step-${step}`);
        if (targetPanel) {
            targetPanel.classList.add('active');
        }
        
        // Update progress
        document.querySelectorAll('.step-item').forEach((item, index) => {
            item.classList.remove('active', 'completed');
            if (index + 1 < step) {
                item.classList.add('completed');
            } else if (index + 1 === step) {
                item.classList.add('active');
            }
        });
        
        // Update progress line
        const progressLine = document.querySelector('.progress-line');
        if (progressLine) {
            const progressPercentage = (step - 1) * 50;
            progressLine.style.width = progressPercentage + '%';
        }
        
        currentStep = step;
        
        // Scroll to booking section
        const bookingSection = document.querySelector('.step-booking');
        if (bookingSection) {
            bookingSection.scrollIntoView({ behavior: 'smooth' });
        }
    }
    
    // Form validation on submit - FUNZIONANTE
    const stepForm = document.getElementById('step-form');
    if (stepForm) {
        stepForm.addEventListener('submit', function(e) {
            console.log('🚀 FORM SUBMIT - Evento submit scatenato');
            
            // Solo valida se siamo nello step 3
            const isStep3 = document.getElementById('step-3').classList.contains('active');
            console.log('📋 FORM SUBMIT - È step 3?', isStep3);
            
            if (!isStep3) {
                console.log('❌ FORM SUBMIT - Non siamo nello step 3, prevengo submit');
                e.preventDefault();
                return false;
            }
            
            // ROBUSTNESS FIX: Leggi direttamente dai campi hidden invece delle variabili JS
            const hiddenDateValue = document.getElementById('hidden-date')?.value;
            const hiddenTimeValue = document.getElementById('hidden-time')?.value;
            const step2Valid = validateStep2();
            
            console.log('🔍 FORM SUBMIT - Validazione dati:', {
                selectedDate: selectedDate,
                selectedTime: selectedTime,
                hiddenDateValue: hiddenDateValue,
                hiddenTimeValue: hiddenTimeValue,
                step2Valid: step2Valid
            });
            
            // Usa i valori dei campi hidden come fonte di verità
            if (!hiddenDateValue || !hiddenTimeValue || !step2Valid) {
                console.log('❌ FORM SUBMIT - Validazione fallita');
                console.log('  Hidden date:', hiddenDateValue);
                console.log('  Hidden time:', hiddenTimeValue);
                console.log('  Step2 valid:', step2Valid);
                e.preventDefault();
                alert('Per favore completa tutti i campi richiesti.');
                return false;
            }
            
            console.log('✅ FORM SUBMIT - Validazione OK, invio form');
            checkAllFormData();
            
            // Form OK - invia
            return true;
        });
    }
    
    // Function to check all form data before submit
    function checkAllFormData() {
        console.log('=== CHECKING ALL FORM DATA ===');
        console.log('Experience ID:', document.querySelector('[name="experience_id"]')?.value);
        console.log('Guests:', document.querySelector('[name="guests"]')?.value);
        console.log('Booking Date:', document.querySelector('[name="booking_date"]')?.value);
        console.log('Booking Time:', document.querySelector('[name="booking_time"]')?.value);
        console.log('First Name:', document.querySelector('[name="first_name"]')?.value);
        console.log('Email:', document.querySelector('[name="email"]')?.value);
        console.log('Phone:', document.querySelector('[name="phone"]')?.value);
        console.log('Current Step:', currentStep);
        console.log('Selected Date Object:', selectedDate);
        console.log('Selected Time String:', selectedTime);
    }
    
    // Add click handler for final submit button
    const finalSubmitBtn = document.querySelector('#step-3 button[type="submit"]');
    if (finalSubmitBtn) {
        finalSubmitBtn.addEventListener('click', function(e) {
            console.log('Final submit button clicked');
            checkAllFormData();
        });
    }
    
    // Initialize
    updateGuestDisplay();
    
    // Check if we need to enable step 2 navigation initially
    setTimeout(() => {
        const step2Valid = validateStep2();
        const nextBtn2 = document.getElementById('next-2');
        if (nextBtn2) {
            nextBtn2.disabled = !step2Valid;
        }
    }, 100);
}); 