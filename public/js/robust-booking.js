/**
 * Robust Booking JavaScript - LOGICA SEMPLICE E ROBUSTA
 * Gestisce il processo di prenotazione usando le API robuste
 * 
 * Version: 1.2.4-final
 * Last Update: 2025-01-23 12:30:00
 */

class RobustBooking {
    constructor() {
        console.log('🚀 Inizializzazione RobustBooking');
        
        this.currentStep = 1;
        this.experienceId = null;
        this.selectedDate = null;
        this.selectedTime = null;
        this.selectedGuests = 2;
        this.bookingData = {};
        
        this.init();
    }
    
    init() {
        try {
            // Ottieni ID esperienza dalla pagina
            const experienceIdInput = document.querySelector('input[name="experience_id"]');
            if (!experienceIdInput) {
                throw new Error('ID esperienza non trovato nella pagina');
            }
            this.experienceId = parseInt(experienceIdInput.value);
            console.log('📊 Experience ID:', this.experienceId);
            
            // Inizializza componenti
            this.initDatePicker();
            this.initGuestSelector();
            this.initStepNavigation();
            this.bindEvents();
            
            // Esponi globalmente per debug
        window.robustBooking = this;
        
        console.log('✅ RobustBooking inizializzato correttamente');
        console.log('🔧 Versione: 1.2.4-final | Timestamp:', new Date().toISOString());
        } catch (error) {
            console.error('❌ Errore nell\'inizializzazione:', error);
            this.showError('Errore nell\'inizializzazione del sistema di prenotazione');
        }
    }
    
    initDatePicker() {
        console.log('🗓️ Inizializzazione date picker');
        
        const datePickerElement = document.getElementById('date-picker');
        if (!datePickerElement) {
            console.error('❌ Date picker element non trovato');
            return;
        }
        
        if (typeof flatpickr === 'undefined') {
            console.error('❌ Flatpickr non caricato');
            return;
        }
        
        this.datePicker = flatpickr('#date-picker', {
            locale: 'it',
            dateFormat: 'd/m/Y',
            minDate: 'today',
            maxDate: new Date().fp_incr(90),
            onChange: (selectedDates, dateStr) => {
                console.log('📅 Data selezionata:', dateStr, selectedDates);
                this.handleDateChange(selectedDates[0], dateStr);
            }
        });
        
        console.log('✅ Date picker inizializzato');
    }
    
    initGuestSelector() {
        console.log('👥 Inizializzazione guest selector');
        
        const guestCountElement = document.getElementById('guest-count');
        const minusBtn = document.querySelector('.guest-minus');
        const plusBtn = document.querySelector('.guest-plus');
        
        if (guestCountElement && minusBtn && plusBtn) {
            minusBtn.addEventListener('click', () => this.changeGuests(-1));
            plusBtn.addEventListener('click', () => this.changeGuests(1));
            console.log('✅ Guest selector inizializzato');
        } else {
            console.warn('⚠️ Guest selector elements non trovati');
        }
    }
    
    initStepNavigation() {
        console.log('🔄 Inizializzazione step navigation');
        
        // DEBUG: Verifica esistenza elementi DOM
        console.log('🔍 Ricerca elementi DOM...');
        
        // Bottoni di navigazione per tutti gli step
        const continueBtn1 = document.getElementById('continue-btn');
        const continueBtn2 = document.getElementById('continue-btn-2');
        const backBtn2 = document.getElementById('back-btn-2');
        const backBtn3 = document.getElementById('back-btn-3');
        const confirmBtn = document.getElementById('confirm-btn');
        
        // DEBUG: Log immediato elementi trovati
        console.log('🎯 Elementi DOM trovati:', {
            'continue-btn': continueBtn1,
            'continue-btn-2': continueBtn2,
            'back-btn-2': backBtn2,
            'back-btn-3': backBtn3,
            'confirm-btn': confirmBtn
        });
        
        // Step 1 -> Step 2
        if (continueBtn1) {
            continueBtn1.addEventListener('click', () => {
                console.log('🔄 Click continua step 1');
                this.nextStep();
            });
        }
        
        // Step 2 -> Step 3  
        if (continueBtn2) {
            console.log('🔗 Binding evento continueBtn2...');
            
            // Aggiungi event listener diretto
            continueBtn2.addEventListener('click', (e) => {
                console.log('🔄 Click continua step 2 - Event:', e);
                console.log('🔄 Target button:', e.target);
                console.log('🔄 Button disabled:', e.target.disabled);
                
                // Previeni comportamento default e propagazione
                e.preventDefault();
                e.stopPropagation();
                
                // Controlla se il bottone è abilitato
                if (!e.target.disabled) {
                    console.log('✅ Bottone abilitato, chiamo nextStep()');
                    this.nextStep();
                } else {
                    console.log('❌ Bottone disabilitato, click ignorato');
                }
            });
            
            // Aggiungi anche listener onclick per backup
            continueBtn2.onclick = (e) => {
                console.log('🔄 ONCLICK continua step 2');
                if (!e.target.disabled) {
                    this.nextStep();
                }
            };
            
            console.log('✅ Event listener aggiunto a continueBtn2');
            
            // DEBUG: Test diretto del bottone
            console.log('🧪 Test diretto continueBtn2:', {
                element: continueBtn2,
                id: continueBtn2.id,
                className: continueBtn2.className,
                disabled: continueBtn2.disabled,
                style: continueBtn2.style.display,
                eventListeners: {
                    click: !!continueBtn2.onclick,
                    addEventListener: true
                }
            });
        } else {
            console.error('❌ continueBtn2 NON TROVATO! Elementi con ID simili:');
            const similarElements = document.querySelectorAll('[id*="continue"]');
            similarElements.forEach(el => {
                console.log('   - ', el.id, el);
            });
        }
        
        // Bottoni indietro
        if (backBtn2) {
            backBtn2.addEventListener('click', () => {
                console.log('🔄 Click indietro step 2');
                this.previousStep();
            });
        }
        if (backBtn3) {
            backBtn3.addEventListener('click', () => {
                console.log('🔄 Click indietro step 3');
                this.previousStep();
            });
        }
        
        // Bottone conferma finale
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                console.log('🔄 Click conferma prenotazione');
                this.submitBooking();
            });
        }
        
        // FALLBACK: Event delegation per sicurezza
        console.log('🔄 Aggiunta event delegation di backup...');
        document.addEventListener('click', (e) => {
            if (e.target && e.target.id === 'continue-btn-2') {
                console.log('🔄 FALLBACK: Click continua step 2 via delegation');
                console.log('🔄 FALLBACK: Target details:', {
                    disabled: e.target.disabled,
                    className: e.target.className,
                    currentStep: this.currentStep
                });
                
                e.preventDefault();
                e.stopPropagation();
                
                if (!e.target.disabled && this.currentStep === 2) {
                    console.log('✅ FALLBACK: Condizioni OK, chiamo nextStep');
                    this.nextStep();
                } else {
                    console.log('❌ FALLBACK: Condizioni non soddisfatte');
                }
            }
            
            // Debug: intercepta tutti i click nell'area dello step 2
            if (e.target && e.target.closest && e.target.closest('#step-2')) {
                console.log('🔍 Click in step 2 area:', {
                    target: e.target,
                    tagName: e.target.tagName,
                    id: e.target.id,
                    className: e.target.className
                });
            }
        });
        
        // AGGIUNTA FUNZIONE DEBUG GLOBALE
        window.debugContinueBtn2 = () => {
            const btn = document.getElementById('continue-btn-2');
            if (btn) {
                console.log('🧪 DEBUG MANUALE continue-btn-2:', {
                    element: btn,
                    disabled: btn.disabled,
                    className: btn.className,
                    currentStep: this.currentStep,
                    onclick: !!btn.onclick
                });
                
                // Test click manuale
                console.log('🧪 Simulazione click...');
                btn.click();
            } else {
                console.error('❌ Bottone continue-btn-2 non trovato');
            }
        };
        
        console.log('✅ Step navigation inizializzato:', {
            continueBtn1: !!continueBtn1,
            continueBtn2: !!continueBtn2,
            backBtn2: !!backBtn2,
            backBtn3: !!backBtn3,
            confirmBtn: !!confirmBtn
        });
        
        console.log('🔧 Funzione debug aggiunta: window.debugContinueBtn2()');
    }
    
    bindEvents() {
        console.log('🔗 Binding eventi aggiuntivi');
        
        // EMERGENCY FIX: Event listener diretto document.ready  
        document.addEventListener('DOMContentLoaded', () => {
            console.log('🚨 EMERGENCY: Binding diretto continue-btn-2');
            const btn = document.getElementById('continue-btn-2');
            if (btn) {
                btn.addEventListener('click', (e) => {
                    console.log('🚨 EMERGENCY CLICK: continue-btn-2');
                    e.preventDefault();
                    if (!btn.disabled) {
                        window.robustBooking?.nextStep();
                    }
                });
                console.log('🚨 EMERGENCY: Event listener aggiunto');
            }
        });
        
        // Gestione form step 2 (dati utente)
        const formInputs = document.querySelectorAll('#step-2 input, #step-2 textarea');
        formInputs.forEach(input => {
            input.addEventListener('input', () => this.validateStep2());
        });
        
        // EMERGENCY DEBUG GLOBALE
        window.forceNextStep = () => {
            console.log('🚨 FORCE NEXT STEP');
            if (window.robustBooking) {
                window.robustBooking.nextStep();
            } else {
                console.error('❌ robustBooking non disponibile');
            }
        };
        
        // UTILITY PER FORZARE REFRESH CACHE
        window.forceRefreshBooking = () => {
            console.log('🔄 Forzato refresh cache...');
            const timestamp = Date.now();
            window.location.href = window.location.href.split('?')[0] + '?nocache=' + timestamp + '#booking';
        };
        
        // EMERGENCY FIX: Intercetta TUTTI i click
        document.addEventListener('click', (e) => {
            if (e.target && e.target.id === 'continue-btn-2') {
                console.log('🚨 EMERGENCY DELEGATION: Click continue-btn-2');
                e.preventDefault();
                e.stopPropagation();
                if (!e.target.disabled && window.robustBooking) {
                    console.log('🚨 EMERGENCY: Chiamata nextStep');
                    window.robustBooking.nextStep();
                }
                return false;
            }
        }, true); // useCapture = true per intercettare prima
        
        console.log('✅ Eventi bindati + EMERGENCY fixes');
    }
    
    async handleDateChange(dateObj, dateStr) {
        try {
            console.log('📅 Gestione cambio data:', dateObj, dateStr);
            
            if (!dateObj) {
                this.clearTimeSlots();
                return;
            }
            
            this.selectedDate = dateObj;
            // Fix timezone issue: use local date components
            const year = dateObj.getFullYear();
            const month = String(dateObj.getMonth() + 1).padStart(2, '0');
            const day = String(dateObj.getDate()).padStart(2, '0');
            const isoDate = `${year}-${month}-${day}`;
            
            console.log('📅 Data convertita:', {
                original: dateObj,
                formatted: dateStr,
                isoDate: isoDate,
                components: { year, month, day },
                debug: {
                    originalString: dateObj.toString(),
                    toISOString: dateObj.toISOString(),
                    timezoneOffset: dateObj.getTimezoneOffset()
                }
            });
            
            // Aggiorna campo hidden
            const hiddenDateInput = document.querySelector('input[name="booking_date"]');
            if (hiddenDateInput) {
                hiddenDateInput.value = isoDate;
            }
            
            console.log('🔄 Caricamento time slots per data:', isoDate);
            await this.loadTimeSlots(isoDate);
            
            this.validateStep1();
            
        } catch (error) {
            console.error('❌ Errore nel cambio data:', error);
            this.showError('Errore nel caricamento degli orari disponibili');
        }
    }
    
    async loadTimeSlots(date) {
        try {
            console.log('⏰ Caricamento time slots per:', date);
            
            const timeSlotsContainer = document.getElementById('time-slots');
            if (!timeSlotsContainer) {
                console.error('❌ Time slots container non trovato');
                return;
            }
            
            // Mostra loading
            timeSlotsContainer.innerHTML = '<div class="loading">Caricamento orari...</div>';
            
            // Chiamata API robusta
            const url = `api/experience-slots.php?experience_id=${this.experienceId}&date=${date}`;
            console.log('🌐 Chiamata API:', url);
            
            const response = await fetch(url);
            const data = await response.json();
            
            console.log('📊 Risposta API slots:', data);
            
            if (!data.success) {
                throw new Error(data.error || 'Errore nel caricamento degli orari');
            }
            
            this.renderTimeSlots(data.slots);
            
        } catch (error) {
            console.error('❌ Errore caricamento time slots:', error);
            const timeSlotsContainer = document.getElementById('time-slots');
            if (timeSlotsContainer) {
                timeSlotsContainer.innerHTML = `
                    <div class="error-message">
                        Errore nel caricamento degli orari. 
                        <button onclick="robustBooking.loadTimeSlots('${date}')">Riprova</button>
                    </div>
                `;
            }
        }
    }
    
    renderTimeSlots(slots) {
        console.log('🎨 Rendering time slots:', slots);
        
        const timeSlotsContainer = document.getElementById('time-slots');
        if (!timeSlotsContainer) return;
        
        if (!slots || slots.length === 0) {
            timeSlotsContainer.innerHTML = '<div class="no-slots">Nessun orario disponibile per questa data</div>';
            return;
        }
        
        const slotsHtml = slots.map(slot => {
            const availableText = slot.available > 0 ? 
                `${slot.available} posti disponibili` : 
                'Esaurito';
                
            const isDisabled = slot.available === 0 ? 'disabled' : '';
            
            return `
                <button class="time-slot ${isDisabled}" 
                        data-time="${slot.time}" 
                        data-override-id="${slot.override_id}"
                        data-available="${slot.available}"
                        ${isDisabled ? 'disabled' : ''}>
                    <div class="time">${slot.display_time}</div>
                    <div class="availability">${availableText}</div>
                </button>
            `;
        }).join('');
        
        timeSlotsContainer.innerHTML = slotsHtml;
        
        // Bind eventi click
        const timeSlotButtons = timeSlotsContainer.querySelectorAll('.time-slot:not(.disabled)');
        timeSlotButtons.forEach(button => {
            button.addEventListener('click', () => {
                // Rimuovi selezione precedente
                timeSlotButtons.forEach(btn => btn.classList.remove('selected'));
                // Aggiungi selezione
                button.classList.add('selected');
                
                this.selectedTime = button.dataset.time;
                
                // Aggiorna tutti i campi hidden booking_time presenti
                document.querySelectorAll('input[name="booking_time"]').forEach(function(input){
                    input.value = (typeof button.dataset.time === 'string') ? button.dataset.time : '';
                });
                
                console.log('⏰ Orario selezionato:', this.selectedTime);
                this.validateStep1();
            });
        });
        
        console.log('✅ Time slots renderizzati');
    }
    
    clearTimeSlots() {
        const timeSlotsContainer = document.getElementById('time-slots');
        if (timeSlotsContainer) {
            timeSlotsContainer.innerHTML = '<div class="time-placeholder">Seleziona prima una data per vedere gli orari disponibili</div>';
        }
        this.selectedTime = null;
        // Pulisci tutti i campi hidden booking_time
        document.querySelectorAll('input[name="booking_time"]').forEach(function(input){ input.value = ''; });
        this.validateStep1();
    }
    
    changeGuests(delta) {
        const newCount = this.selectedGuests + delta;
        if (newCount >= 1 && newCount <= 20) { // Limiti ragionevoli
            this.selectedGuests = newCount;
            
            // Aggiorna UI
            const guestCountElement = document.getElementById('guest-count');
            if (guestCountElement) {
                guestCountElement.textContent = this.selectedGuests;
            }
            
            // Aggiorna campo hidden
            const hiddenGuestsInput = document.querySelector('input[name="guests"]');
            if (hiddenGuestsInput) {
                hiddenGuestsInput.value = this.selectedGuests;
            }
            
            console.log('👥 Ospiti aggiornati:', this.selectedGuests);
            this.validateStep1();
        }
    }
    
    validateStep1() {
        const isValid = this.selectedDate && this.selectedTime && this.selectedGuests > 0;
        
        const continueBtn = document.getElementById('continue-btn');
        if (continueBtn) {
            continueBtn.disabled = !isValid;
            continueBtn.classList.toggle('enabled', isValid);
        }
        
        console.log('🔍 Step 1 validazione:', { 
            valid: isValid, 
            date: !!this.selectedDate, 
            time: !!this.selectedTime, 
            guests: this.selectedGuests 
        });
        
        return isValid;
    }
    
    validateStep2() {
        const firstNameInput = document.querySelector('input[name="first_name"]');
        const emailInput = document.querySelector('input[name="email"]');
        const phoneInput = document.querySelector('input[name="phone"]');
        
        const firstName = firstNameInput?.value?.trim();
        const email = emailInput?.value?.trim();
        const phone = phoneInput?.value?.trim();
        
        // Validazione individuale con feedback visivo
        const validations = {
            firstName: firstName && firstName.length >= 2,
            email: email && this.isValidEmail(email),
            phone: phone && this.isValidPhone(phone)
        };
        
        // Aggiorna classi CSS per feedback visivo
        this.updateFieldValidation(firstNameInput, validations.firstName);
        this.updateFieldValidation(emailInput, validations.email);
        this.updateFieldValidation(phoneInput, validations.phone);
        
        const isValid = validations.firstName && validations.email && validations.phone;
        
        const continueBtn = document.getElementById('continue-btn-2');
        if (continueBtn) {
            const wasDisabled = continueBtn.disabled;
            continueBtn.disabled = !isValid;
            continueBtn.classList.toggle('enabled', isValid);
            
            console.log('🔄 Bottone continue-btn-2 aggiornato:', {
                wasDisabled: wasDisabled,
                nowDisabled: continueBtn.disabled,
                isValid: isValid,
                className: continueBtn.className,
                hasEventListener: continueBtn.onclick !== null,
                canClick: !continueBtn.disabled && isValid
            });
            
            // Test diretto del click se abilitato
            if (!continueBtn.disabled && isValid && wasDisabled) {
                console.log('✅ Bottone ora abilitato! Click dovrebbe funzionare');
                
                // Test diretto se il bottone è clickabile
                setTimeout(() => {
                    const rect = continueBtn.getBoundingClientRect();
                    console.log('🎯 Posizione bottone:', {
                        visible: rect.width > 0 && rect.height > 0,
                        top: rect.top,
                        left: rect.left,
                        width: rect.width,
                        height: rect.height
                    });
                }, 100);
            }
        } else {
            console.error('❌ Bottone continue-btn-2 non trovato durante validazione!');
        }
        
        console.log('🔍 Step 2 validazione:', { 
            valid: isValid, 
            validations: validations
        });
        
        return isValid;
    }
    
    updateFieldValidation(input, isValid) {
        if (!input) return;
        
        input.classList.remove('field-valid', 'field-invalid');
        if (input.value.trim()) {
            input.classList.add(isValid ? 'field-valid' : 'field-invalid');
        }
    }
    
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    isValidPhone(phone) {
        return /^[\+]?[0-9\s\-\(\)]{8,}$/.test(phone);
    }
    
    nextStep() {
        console.log('🚀 nextStep chiamato - Step corrente:', this.currentStep);
        
        if (this.currentStep === 1) {
            const isValid = this.validateStep1();
            console.log('🔍 Validazione step 1:', isValid);
            if (isValid) {
                console.log('✅ Step 1 valido, passaggio a step 2');
                this.showStep(2);
            } else {
                console.log('❌ Step 1 non valido, impossibile procedere');
            }
        } else if (this.currentStep === 2) {
            const isValid = this.validateStep2();
            console.log('🔍 Validazione step 2:', isValid);
            if (isValid) {
                console.log('✅ Step 2 valido, passaggio a step 3');
                this.showStep(3);
                this.updateSummary();
            } else {
                console.log('❌ Step 2 non valido, impossibile procedere');
            }
        } else {
            console.log('⚠️ nextStep chiamato da step non gestito:', this.currentStep);
        }
    }
    
    previousStep() {
        if (this.currentStep > 1) {
            this.showStep(this.currentStep - 1);
        }
    }
    
    showStep(stepNumber) {
        console.log('🔄 Cambio step:', this.currentStep, '->', stepNumber);
        
        // Nascondi tutti gli step
        const allSteps = document.querySelectorAll('.booking-step');
        console.log('📋 Step trovati:', allSteps.length);
        allSteps.forEach((step, index) => {
            console.log(`   Step ${index + 1}:`, step.id, step.classList.contains('active') ? 'ATTIVO' : 'nascosto');
            step.classList.remove('active');
        });
        
        // Mostra step richiesto
        const targetStep = document.getElementById(`step-${stepNumber}`);
        console.log('🎯 Target step:', `step-${stepNumber}`, targetStep ? 'TROVATO' : 'NON TROVATO');
        
        if (targetStep) {
            targetStep.classList.add('active');
            this.currentStep = stepNumber;
            console.log('✅ Step attivato:', stepNumber);
        } else {
            console.error('❌ Step non trovato:', `step-${stepNumber}`);
        }
        
        // Aggiorna indicatori step se presenti
        this.updateStepIndicators();
        
        console.log('🔄 Cambio step completato. Step corrente:', this.currentStep);
    }
    
    updateStepIndicators() {
        document.querySelectorAll('.step-indicator').forEach((indicator, index) => {
            indicator.classList.toggle('active', index + 1 === this.currentStep);
            indicator.classList.toggle('completed', index + 1 < this.currentStep);
        });
    }
    
    updateSummary() {
        console.log('📋 Aggiornamento riepilogo');
        
        // Raccogli dati
        // Fix timezone: usa componenti locali invece di toISOString()
        let booking_date = null;
        if (this.selectedDate) {
            const year = this.selectedDate.getFullYear();
            const month = String(this.selectedDate.getMonth() + 1).padStart(2, '0');
            const day = String(this.selectedDate.getDate()).padStart(2, '0');
            booking_date = `${year}-${month}-${day}`;
        }
        
        this.bookingData = {
            experience_id: this.experienceId,
            guests: this.selectedGuests,
            booking_date: booking_date,
            booking_time: this.selectedTime,
            first_name: document.querySelector('input[name="first_name"]')?.value?.trim(),
            email: document.querySelector('input[name="email"]')?.value?.trim(),
            phone: document.querySelector('input[name="phone"]')?.value?.trim(),
            notes: document.querySelector('textarea[name="notes"]')?.value?.trim() || ''
        };
        
        // Aggiorna UI riepilogo
        const summaryElements = {
            'summary-date': this.selectedDate?.toLocaleDateString('it-IT'),
            'summary-time': this.selectedTime?.substring(0, 5),
            'summary-guests': `${this.selectedGuests} ${this.selectedGuests === 1 ? 'persona' : 'persone'}`,
            'summary-name': this.bookingData.first_name,
            'summary-email': this.bookingData.email,
            'summary-phone': this.bookingData.phone
        };
        
        Object.entries(summaryElements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element && value) {
                element.textContent = value;
            }
        });
        
        console.log('📊 Dati booking raccolti:', this.bookingData);
        console.log('🎯 Data finale inviata:', {
            selectedDate: this.selectedDate,
            bookingDateSent: booking_date,
            timezoneOffset: this.selectedDate?.getTimezoneOffset()
        });
    }
    
    async submitBooking() {
        try {
            console.log('🚀 Invio prenotazione');
            
            const confirmBtn = document.getElementById('confirm-btn');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Invio in corso...';
            }
            
            // Blocco difensivo: assicurati che booking_time sia presente
            if (!this.bookingData || !this.bookingData.booking_time || String(this.bookingData.booking_time).trim() === '') {
                throw new Error('Seleziona un orario prima di procedere');
            }
            // Chiamata API robusta
            const response = await fetch('api/create-booking.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(this.bookingData)
            });
            
            const result = await response.json();
            console.log('📊 Risposta booking:', result);
            
            if (result.success) {
                console.log('✅ Prenotazione completata con successo');
                this.handleBookingSuccess(result.booking);
            } else {
                throw new Error(result.error || 'Errore sconosciuto');
            }
            
        } catch (error) {
            console.error('❌ Errore invio prenotazione:', error);
            this.showError(error.message || 'Errore durante la prenotazione');
            
            // Riabilita bottone
            const confirmBtn = document.getElementById('confirm-btn');
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Conferma Prenotazione';
            }
        }
    }
    
    handleBookingSuccess(booking) {
        console.log('🎉 Successo prenotazione:', booking);
        
        // Salva SEMPRE i dati in sessionStorage per la pagina di conferma
        sessionStorage.setItem('booking_success', JSON.stringify({
            ...booking,
            experience_id: this.experienceId,
            booking_date: this.bookingData.booking_date,
            booking_time: this.bookingData.booking_time,
            guests: this.bookingData.guests,
            guest_name: this.bookingData.first_name,
            guest_email: this.bookingData.email,
            guest_phone: this.bookingData.phone,
            timestamp: new Date().toISOString()
        }));
        
        console.log('🔄 Redirect verso conferma-prenotazione.php');
        
        // Redirect SEMPRE alla pagina di conferma
        setTimeout(() => {
            window.location.href = 'conferma-prenotazione.php';
        }, 1000); // Piccolo delay per far vedere il successo
        
        // Mostra messaggio temporaneo
        this.showSuccess('✅ Prenotazione completata! Reindirizzamento...');
    }
    
    showError(message) {
        console.error('❌ Errore mostrato:', message);
        
        // Rimuovi messaggi precedenti
        document.querySelectorAll('.booking-error').forEach(el => el.remove());
        
        // Crea nuovo messaggio di errore
        const errorDiv = document.createElement('div');
        errorDiv.className = 'booking-error error-message';
        errorDiv.innerHTML = `
            <div class="error-content">
                <strong>Errore:</strong> ${message}
                <button onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;
        
        // Inserisci all'inizio del corpo
        document.body.insertBefore(errorDiv, document.body.firstChild);
        
        // Auto-rimuovi dopo 5 secondi
        setTimeout(() => {
            if (errorDiv.parentNode) {
                errorDiv.remove();
            }
        }, 5000);
    }
    
    showSuccess(message) {
        console.log('✅ Successo mostrato:', message);
        
        const successDiv = document.createElement('div');
        successDiv.className = 'booking-success success-message';
        successDiv.innerHTML = `
            <div class="success-content">
                <strong>Successo:</strong> ${message}
            </div>
        `;
        
        document.body.insertBefore(successDiv, document.body.firstChild);
    }
}

// Inizializzazione globale
let robustBooking;

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM loaded - Inizializzazione RobustBooking');
    robustBooking = new RobustBooking();
});

// Export per debugging
window.robustBooking = robustBooking; 