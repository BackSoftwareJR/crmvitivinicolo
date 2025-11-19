/**
 * Experience Booking JavaScript - Apple Style
 */

class ExperienceBooking {
    constructor() {
        this.currentStep = 1;
        this.totalSteps = 4;
        this.selectedDate = null;
        this.selectedTime = null;
        this.guestCount = 2;
        
        this.init();
    }
    
    init() {
        this.setupStepNavigation();
        this.setupCalendar();
        this.setupGuestSelector();
        this.setupTimeSlots();
        this.setupFormValidation();
        this.updateProgressBar();
        this.updateGuestDisplay();
    }
    
    setupStepNavigation() {
        const prevBtn = document.getElementById('prev-step');
        const nextBtn = document.getElementById('next-step');
        const submitBtn = document.getElementById('submit-booking');
        
        if (prevBtn) {
            prevBtn.addEventListener('click', () => this.goToPreviousStep());
        }
        
        if (nextBtn) {
            nextBtn.addEventListener('click', () => this.goToNextStep());
        }
        
        if (submitBtn) {
            submitBtn.addEventListener('click', () => this.submitBooking());
        }
        
        this.updateNavigationButtons();
    }
    
    setupCalendar() {
        const dateInput = document.getElementById('date-picker');
        if (!dateInput) return;
        
        this.flatpickr = flatpickr(dateInput, {
            locale: 'it',
            dateFormat: 'd/m/Y',
            minDate: 'today',
            maxDate: new Date().fp_incr(90),
            inline: false,
            theme: 'confetti',
            onChange: (selectedDates, dateStr) => {
                this.selectedDate = dateStr;
                this.loadTimeSlots(dateStr);
                this.validateCurrentStep();
            }
        });
    }
    
    setupGuestSelector() {
        const minusBtn = document.getElementById('guests-minus');
        const plusBtn = document.getElementById('guests-plus');
        
        if (minusBtn && plusBtn) {
            minusBtn.addEventListener('click', () => {
                if (this.guestCount > 1) {
                    this.guestCount--;
                    this.updateGuestDisplay();
                }
            });
            
            plusBtn.addEventListener('click', () => {
                const maxGuests = parseInt(document.getElementById('max-guests')?.value || 20);
                if (this.guestCount < maxGuests) {
                    this.guestCount++;
                    this.updateGuestDisplay();
                }
            });
        }
    }
    
    updateGuestDisplay() {
        const countDisplay = document.getElementById('guest-count');
        const minusBtn = document.getElementById('guests-minus');
        const plusBtn = document.getElementById('guests-plus');
        const maxGuests = parseInt(document.getElementById('max-guests')?.value || 20);
        
        if (countDisplay) {
            countDisplay.textContent = this.guestCount;
        }
        
        if (minusBtn) {
            minusBtn.disabled = this.guestCount <= 1;
        }
        
        if (plusBtn) {
            plusBtn.disabled = this.guestCount >= maxGuests;
        }
        
        const guestInput = document.getElementById('guests');
        if (guestInput) {
            guestInput.value = this.guestCount;
        }
        
        this.updateSummary();
    }
    
    setupTimeSlots() {
        const timeSlotsContainer = document.getElementById('time-slots');
        if (!timeSlotsContainer) return;
        
        timeSlotsContainer.addEventListener('click', (e) => {
            const timeSlot = e.target.closest('.time-slot');
            if (!timeSlot || timeSlot.classList.contains('disabled')) return;
            
            document.querySelectorAll('.time-slot').forEach(slot => {
                slot.classList.remove('selected');
            });
            
            timeSlot.classList.add('selected');
            this.selectedTime = timeSlot.dataset.time;
            
            const timeInput = document.getElementById('booking-time');
            if (timeInput) {
                timeInput.value = this.selectedTime;
            }
            
            this.validateCurrentStep();
            this.updateSummary();
        });
    }
    
    async loadTimeSlots(date) {
        const timeSlotsContainer = document.getElementById('time-slots');
        const experienceId = document.getElementById('experience-id')?.value;
        
        if (!timeSlotsContainer || !experienceId) return;
        
        this.showLoading(true);
        
        try {
            const response = await fetch('get-time-slots.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `experience_id=${experienceId}&date=${encodeURIComponent(date)}`
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.renderTimeSlots(data.timeSlots);
            }
        } catch (error) {
            console.error('Error loading time slots:', error);
        } finally {
            this.showLoading(false);
        }
    }
    
    renderTimeSlots(timeSlots) {
        const container = document.getElementById('time-slots');
        if (!container) return;
        
        container.innerHTML = '';
        
        timeSlots.forEach(slot => {
            const timeSlotElement = document.createElement('div');
            timeSlotElement.className = `time-slot ${slot.available ? '' : 'disabled'}`;
            timeSlotElement.dataset.time = slot.time;
            
            timeSlotElement.innerHTML = `
                <div class="time-slot-time">${slot.time}</div>
                <div class="time-slot-available">
                    ${slot.available ? `${slot.available_spots} posti` : 'Completo'}
                </div>
            `;
            
            container.appendChild(timeSlotElement);
        });
    }
    
    setupFormValidation() {
        const form = document.getElementById('booking-form');
        if (!form) return;
        
        const inputs = form.querySelectorAll('input[required]');
        inputs.forEach(input => {
            input.addEventListener('blur', () => this.validateField(input));
            input.addEventListener('input', () => this.clearFieldError(input));
        });
    }
    
    validateField(field) {
        const value = field.value.trim();
        let isValid = true;
        let errorMessage = '';
        
        if (field.hasAttribute('required') && !value) {
            isValid = false;
            errorMessage = 'Questo campo è obbligatorio';
        }
        
        if (field.type === 'email' && value && !this.isValidEmail(value)) {
            isValid = false;
            errorMessage = 'Inserisci un indirizzo email valido';
        }
        
        this.showFieldError(field, isValid ? '' : errorMessage);
        return isValid;
    }
    
    clearFieldError(field) {
        field.classList.remove('error');
        const errorElement = field.parentNode.querySelector('.error-message');
        if (errorElement) {
            errorElement.remove();
        }
    }
    
    showFieldError(field, message) {
        this.clearFieldError(field);
        
        if (message) {
            field.classList.add('error');
            const errorElement = document.createElement('div');
            errorElement.className = 'error-message';
            errorElement.textContent = message;
            field.parentNode.appendChild(errorElement);
        }
    }
    
    isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    goToNextStep() {
        if (!this.validateCurrentStep()) {
            this.showError('Completa tutti i campi richiesti');
            return;
        }
        
        if (this.currentStep < this.totalSteps) {
            this.hideStep(this.currentStep);
            this.currentStep++;
            this.showStep(this.currentStep);
            this.updateProgressBar();
            this.updateNavigationButtons();
            this.updateSummary();
        }
    }
    
    goToPreviousStep() {
        if (this.currentStep > 1) {
            this.hideStep(this.currentStep);
            this.currentStep--;
            this.showStep(this.currentStep);
            this.updateProgressBar();
            this.updateNavigationButtons();
        }
    }
    
    showStep(stepNumber) {
        const stepPanel = document.getElementById(`step-${stepNumber}`);
        const stepItem = document.querySelector(`.step-item:nth-child(${stepNumber})`);
        
        if (stepPanel) {
            stepPanel.classList.add('active');
        }
        
        if (stepItem) {
            stepItem.classList.add('active');
        }
    }
    
    hideStep(stepNumber) {
        const stepPanel = document.getElementById(`step-${stepNumber}`);
        const stepItem = document.querySelector(`.step-item:nth-child(${stepNumber})`);
        
        if (stepPanel) {
            stepPanel.classList.remove('active');
        }
        
        if (stepItem) {
            stepItem.classList.remove('active');
            stepItem.classList.add('completed');
        }
    }
    
    updateProgressBar() {
        const progressLine = document.querySelector('.step-progress-line');
        if (!progressLine) return;
        
        const progressPercentage = ((this.currentStep - 1) / (this.totalSteps - 1)) * 100;
        progressLine.style.width = `${progressPercentage}%`;
    }
    
    updateNavigationButtons() {
        const prevBtn = document.getElementById('prev-step');
        const nextBtn = document.getElementById('next-step');
        const submitBtn = document.getElementById('submit-booking');
        
        if (prevBtn) {
            prevBtn.style.display = this.currentStep === 1 ? 'none' : 'block';
        }
        
        if (nextBtn) {
            nextBtn.style.display = this.currentStep === this.totalSteps ? 'none' : 'block';
            nextBtn.disabled = !this.validateCurrentStep();
        }
        
        if (submitBtn) {
            submitBtn.style.display = this.currentStep === this.totalSteps ? 'block' : 'none';
        }
    }
    
    validateCurrentStep() {
        switch (this.currentStep) {
            case 1:
                return this.selectedDate && this.selectedTime;
            case 2:
                return this.guestCount >= 1;
            case 3:
                return this.validatePersonalInfo();
            case 4:
                return this.validatePaymentInfo();
            default:
                return false;
        }
    }
    
    validatePersonalInfo() {
        const fields = ['first-name', 'last-name', 'email', 'phone'];
        return fields.every(fieldId => {
            const field = document.getElementById(fieldId);
            return field && field.value.trim() && this.validateField(field);
        });
    }
    
    validatePaymentInfo() {
        const fields = ['card-number', 'card-expiry', 'card-cvc'];
        return fields.every(fieldId => {
            const field = document.getElementById(fieldId);
            return field && field.value.trim();
        });
    }
    
    updateSummary() {
        const experienceName = document.getElementById('experience-name')?.textContent || '';
        const experiencePrice = parseFloat(document.getElementById('experience-price')?.value || 0);
        
        this.updateSummaryItem('summary-experience', experienceName);
        this.updateSummaryItem('summary-date', this.selectedDate || '-');
        this.updateSummaryItem('summary-time', this.selectedTime || '-');
        this.updateSummaryItem('summary-guests', `${this.guestCount} ${this.guestCount === 1 ? 'persona' : 'persone'}`);
        
        const total = experiencePrice * this.guestCount;
        this.updateSummaryItem('summary-total', `€${total.toFixed(2)}`);
        
        const totalInput = document.getElementById('total-amount');
        if (totalInput) {
            totalInput.value = total.toFixed(2);
        }
    }
    
    updateSummaryItem(elementId, value) {
        const element = document.getElementById(elementId);
        if (element) {
            element.textContent = value;
        }
    }
    
    async submitBooking() {
        if (!this.validateCurrentStep()) {
            this.showError('Completa tutti i campi richiesti');
            return;
        }
        
        const form = document.getElementById('booking-form');
        if (!form) return;
        
        this.showLoading(true);
        
        try {
            const formData = new FormData(form);
            const response = await fetch('prenota.php', {
                method: 'POST',
                body: formData
            });
            
            if (response.ok) {
                window.location.href = response.url;
            } else {
                throw new Error('Errore nella prenotazione');
            }
        } catch (error) {
            this.showError('Errore durante la prenotazione. Riprova.');
        } finally {
            this.showLoading(false);
        }
    }
    
    showLoading(show) {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.style.display = show ? 'flex' : 'none';
        }
    }
    
    showError(message) {
        console.error('Booking error:', message);
        alert(message); // Simplified for now
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    new ExperienceBooking();
});

// Card formatting functions
function formatCardNumber(input) {
    let value = input.value.replace(/\s/g, '').replace(/[^0-9]/gi, '');
    let parts = [];
    
    for (let i = 0; i < value.length; i += 4) {
        parts.push(value.substring(i, i + 4));
    }
    
    input.value = parts.join(' ');
}

function formatExpiryDate(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
    }
    input.value = value;
} 