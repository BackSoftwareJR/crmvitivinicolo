/**
 * Register Steps - Script per la gestione del form di registrazione multi-step
 * per Josetta Saffirio Wine Club
 */
document.addEventListener('DOMContentLoaded', function() {
    // Elementi DOM
    const form = document.getElementById('registration-form');
    const steps = document.querySelectorAll('.register-step');
    const progressBar = document.querySelector('.progress-bar-inner');
    const progressSteps = document.querySelectorAll('.progress-step');
    const btnNext = document.querySelectorAll('.btn-next');
    const btnPrev = document.querySelectorAll('.btn-prev');
    const btnSubmit = document.querySelector('.btn-submit');

    // Stato corrente - inizia dal primo step (che ha data-step="1")
    let currentStep = 1;
    const totalSteps = steps.length;
    
    // Aggiorna la visualizzazione della barra di progresso
    function updateProgressBar() {
        // Calcola la percentuale di completamento (step 1 = 0%, step totalSteps = 100%)
        const progressPercentage = ((currentStep - 1) / (totalSteps - 1)) * 100;
        progressBar.style.width = progressPercentage + '%';
        
        // Aggiorna lo stato delle icone di progresso
        progressSteps.forEach(step => {
            const stepNumber = parseInt(step.getAttribute('data-step'));
            if (stepNumber <= currentStep) {
                step.classList.add('active');
            } else {
                step.classList.remove('active');
            }
        });
    }

    // Mostra lo step corrente e nascondi gli altri
    function showStep(stepNumber) {
        // Converte sempre a numero intero
        stepNumber = parseInt(stepNumber);
        
        // Memorizza il passaggio precedente per le animazioni
        const previousStep = currentStep;
        
        steps.forEach(step => {
            const currentStepNumber = parseInt(step.getAttribute('data-step'));
            if (currentStepNumber === stepNumber) {
                step.classList.add('active');
                step.classList.remove('hidden');
                
                // Aggiorna classe per animazione di entrata/uscita
                if (stepNumber > previousStep) {
                    step.classList.add('slide-in-right');
                    step.classList.remove('slide-in-left');
                } else if (stepNumber < previousStep) {
                    step.classList.add('slide-in-left');
                    step.classList.remove('slide-in-right');
                }
            } else {
                step.classList.remove('active');
                step.classList.add('hidden');
            }
        });
        
        // Aggiorna stato e progresso
        currentStep = stepNumber;
        updateProgressBar();
        
        // Gestisci visibilità del pulsante di submit
        // Lo step 3 è l'ultimo (totalSteps = 3)
        if (currentStep === totalSteps) {
            if (btnSubmit) btnSubmit.style.display = 'inline-flex';
        } else {
            if (btnSubmit) btnSubmit.style.display = 'none';
        }
    }

    // Validazione dello step corrente
    function validateStep(stepNumber) {
        // Trova lo step corrente usando l'attributo data-step
        const currentStepElement = document.querySelector(`.register-step[data-step="${stepNumber}"]`);
        if (!currentStepElement) return true; // Se lo step non esiste, considera valido
        
        const inputs = currentStepElement.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!input.checkValidity()) {
                isValid = false;
                input.classList.add('is-invalid');
                
                // Mostra messaggio di errore personalizzato se presente
                const errorMessage = input.dataset.errorMessage || 'Questo campo è obbligatorio';
                let errorDiv = input.parentElement.querySelector('.error-message');
                
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'error-message';
                    input.parentElement.appendChild(errorDiv);
                }
                
                errorDiv.textContent = errorMessage;
                
                // Fai scroll all'elemento non valido
                input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                input.classList.remove('is-invalid');
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) errorDiv.remove();
            }
        });

        return isValid;
    }

    // Salva i dati in sessione tramite AJAX
    function saveToSession() {
        const formData = new FormData(form);
        formData.append('action', 'save_register_data');
        formData.append('current_step', currentStep);
        
        // Chiama l'endpoint AJAX
        fetch('register-ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Dati salvati in sessione');
            } else {
                console.error('Errore nel salvataggio dei dati:', data.message);
            }
        })
        .catch(error => {
            console.error('Errore nella richiesta AJAX:', error);
        });
    }

    // Event listeners per i pulsanti Avanti
    btnNext.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Recupera lo step corrente dal pulsante
            const currentStepNumber = parseInt(this.dataset.step);
            const nextStepNumber = currentStepNumber + 1;
            
            if (validateStep(currentStepNumber)) {
                // Prima di passare allo step successivo, salva i dati in sessione
                saveToSession();
                showStep(nextStepNumber);
            }
        });
    });

    // Event listeners per i pulsanti Indietro
    btnPrev.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Recupera lo step corrente dal pulsante
            const currentStepNumber = parseInt(this.dataset.step);
            const prevStepNumber = currentStepNumber - 1;
            
            // Salva comunque i dati inseriti prima di tornare indietro
            saveToSession(); 
            showStep(prevStepNumber);
        });
    });

    // Gestione dell'invio del form
    if (form) {
        form.addEventListener('submit', function(e) {
            // Validazione dell'ultimo step prima dell'invio
            if (!validateStep(currentStep)) {
                e.preventDefault();
                return false;
            }
            
            // Salva i dati una volta in più prima dell'invio finale
            saveToSession();
            return true;
        });
    }

    // Inizializzazione
    updateProgressBar();
    showStep(1); // Inizia dal primo step (step 1)
    
    // Mostra feedback in caso di errori di validazione dopo il submit
    if (document.querySelector('.alert-danger')) {
        // Se ci sono errori dopo l'invio, assicurati di mostrare lo step corretto
        showStep(totalSteps);
    }
});
