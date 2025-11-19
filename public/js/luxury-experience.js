/**
 * Luxury Experience JavaScript
 * Gestisce le interazioni eleganti per il booking delle esperienze
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeDatePicker();
    initializeFormInteractions();
    initializeSmoothScrolling();
    initializeAnimations();
});

/**
 * Inizializza il date picker con stile luxury
 */
function initializeDatePicker() {
    const dateInput = document.getElementById('booking-date');
    if (!dateInput) return;
    
    flatpickr(dateInput, {
        locale: 'it',
        dateFormat: 'd/m/Y',
        minDate: 'today',
        maxDate: new Date().fp_incr(90),
        theme: 'light',
        inline: false,
        onChange: function(selectedDates, dateStr) {
            updateSummaryField('summary-date', dateStr);
            validateForm();
        },
        onReady: function() {
            // Personalizza l'aspetto del calendar
            const calendar = document.querySelector('.flatpickr-calendar');
            if (calendar) {
                calendar.style.fontFamily = 'Inter, -apple-system, BlinkMacSystemFont, sans-serif';
            }
        }
    });
}

/**
 * Inizializza le interazioni del form
 */
function initializeFormInteractions() {
    // Time selection
    const timeSelect = document.getElementById('booking-time');
    if (timeSelect) {
        timeSelect.addEventListener('change', function() {
            const selectedTime = this.value || 'Da selezionare';
            updateSummaryField('summary-time', selectedTime);
            validateForm();
        });
    }
    
    // Guest count update
    const guestSelect = document.getElementById('guest-select');
    if (guestSelect) {
        guestSelect.addEventListener('change', function() {
            updateGuestSummary();
            validateForm();
        });
        
        // Initialize with default value
        updateGuestSummary();
    }
    
    // Form validation on input
    const formInputs = document.querySelectorAll('.form-control[required]');
    formInputs.forEach(input => {
        input.addEventListener('blur', () => validateField(input));
        input.addEventListener('input', () => clearFieldError(input));
    });
}

/**
 * Aggiorna il riepilogo degli ospiti
 */
function updateGuestSummary() {
    const guestSelect = document.getElementById('guest-select');
    if (!guestSelect) return;
    
    const guests = parseInt(guestSelect.value);
    const priceElement = document.querySelector('input[name="experience_price"]');
    
    if (!priceElement) return;
    
    const price = parseFloat(priceElement.value);
    const total = guests * price;
    
    // Update guest count
    const guestText = guests + (guests === 1 ? ' persona' : ' persone');
    updateSummaryField('summary-guests', guestText);
    
    // Update total
    const totalText = '€' + total.toLocaleString('it-IT', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
    updateSummaryField('summary-total', totalText);
}

/**
 * Aggiorna un campo del riepilogo
 */
function updateSummaryField(fieldId, value) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.textContent = value;
        
        // Animazione subtile
        field.style.opacity = '0.7';
        setTimeout(() => {
            field.style.opacity = '1';
        }, 150);
    }
}

/**
 * Inizializza lo smooth scrolling
 */
function initializeSmoothScrolling() {
    const ctaButton = document.querySelector('.cta-primary');
    if (ctaButton) {
        ctaButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingSection = document.querySelector('#booking');
            if (bookingSection) {
                bookingSection.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    }
}

/**
 * Inizializza le animazioni on scroll
 */
function initializeAnimations() {
    // Intersection Observer per animazioni scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate');
            }
        });
    }, observerOptions);
    
    // Osserva elementi animabili
    const animatableElements = document.querySelectorAll('.story-content, .booking-card');
    animatableElements.forEach(el => observer.observe(el));
}

/**
 * Valida un singolo campo
 */
function validateField(field) {
    const value = field.value.trim();
    let isValid = true;
    let errorMessage = '';
    
    // Required field validation
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        errorMessage = 'Campo obbligatorio';
    }
    
    // Email validation
    if (field.type === 'email' && value && !isValidEmail(value)) {
        isValid = false;
        errorMessage = 'Email non valida';
    }
    
    // Phone validation
    if (field.type === 'tel' && value && !isValidPhone(value)) {
        isValid = false;
        errorMessage = 'Numero non valido';
    }
    
    if (isValid) {
        clearFieldError(field);
    } else {
        showFieldError(field, errorMessage);
    }
    
    return isValid;
}

/**
 * Mostra errore su un campo
 */
function showFieldError(field, message) {
    clearFieldError(field);
    
    field.classList.add('error');
    field.style.borderColor = '#dc3545';
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.style.cssText = `
        color: #dc3545;
        font-size: 0.75rem;
        margin-top: 0.25rem;
        opacity: 0;
        transition: opacity 0.3s ease;
    `;
    errorElement.textContent = message;
    
    field.parentNode.appendChild(errorElement);
    
    // Fade in animation
    setTimeout(() => {
        errorElement.style.opacity = '1';
    }, 10);
}

/**
 * Rimuove errore da un campo
 */
function clearFieldError(field) {
    field.classList.remove('error');
    field.style.borderColor = '';
    
    const errorElement = field.parentNode.querySelector('.field-error');
    if (errorElement) {
        errorElement.style.opacity = '0';
        setTimeout(() => {
            errorElement.remove();
        }, 300);
    }
}

/**
 * Valida l'intero form
 */
function validateForm() {
    const requiredFields = document.querySelectorAll('.form-control[required]');
    let allValid = true;
    
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            allValid = false;
        }
    });
    
    // Check date and time selection
    const dateInput = document.getElementById('booking-date');
    const timeSelect = document.getElementById('booking-time');
    
    if (!dateInput?.value || !timeSelect?.value) {
        allValid = false;
    }
    
    // Update submit button state
    const submitButton = document.querySelector('.btn-luxury');
    if (submitButton) {
        submitButton.disabled = !allValid;
        submitButton.style.opacity = allValid ? '1' : '0.6';
    }
    
    return allValid;
}

/**
 * Valida email
 */
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Valida telefono
 */
function isValidPhone(phone) {
    const phoneRegex = /^[\+]?[\d\s\-\(\)]{8,}$/;
    return phoneRegex.test(phone);
}

/**
 * Aggiunge effetti hover luxury ai pulsanti
 */
function addLuxuryHoverEffects() {
    const luxuryButtons = document.querySelectorAll('.btn-luxury, .cta-primary');
    
    luxuryButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-1px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

// Initialize luxury hover effects
addLuxuryHoverEffects();

// Form submission handling
document.addEventListener('submit', function(e) {
    const form = e.target;
    if (form.method === 'POST' && form.action.includes('prenota.php')) {
        if (!validateForm()) {
            e.preventDefault();
            showNotification('Completa tutti i campi richiesti', 'error');
            return;
        }
        
        // Show loading state
        const submitButton = form.querySelector('.btn-luxury');
        if (submitButton) {
            submitButton.textContent = 'Elaborazione...';
            submitButton.disabled = true;
        }
    }
});

/**
 * Mostra notifiche eleganti
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'error' ? '#dc3545' : '#28a745'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 4px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 1000;
        font-size: 0.9rem;
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.style.opacity = '1';
        notification.style.transform = 'translateX(0)';
    }, 10);
    
    // Remove after 4 seconds
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 4000);
} 