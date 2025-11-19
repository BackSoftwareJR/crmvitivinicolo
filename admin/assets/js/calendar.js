/**
 * Calendar.js - Gestione calendario admin
 * Funzionalità: navigazione, filtri, interazioni slot
 */

class AdminCalendar {
    constructor() {
        this.currentView = 'week';
        this.currentDate = new Date();
        this.filters = {
            tags: [],
            event_types: [],
            visibility: 'all',
            languages: []
        };
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.initializeDragAndDrop();
        this.setupKeyboardShortcuts();
        
        // Inizializza l'indicatore della vista corrente
        setTimeout(() => this.updateViewIndicator(), 200);
    }
    
    bindEvents() {
        // Filtri
        document.addEventListener('change', (e) => {
            if (e.target.matches('.filter-select')) {
                this.updateFilters();
            }
        });
        
        // Navigazione tastiera
        document.addEventListener('keydown', (e) => {
            this.handleKeyboardNavigation(e);
        });
        
        // Click su slot
        document.addEventListener('click', (e) => {
            if (e.target.closest('.calendar-slot, .timeline-slot, .month-day')) {
                const element = e.target.closest('.calendar-slot, .timeline-slot, .month-day');
                const date = element.dataset.date;
                const time = element.dataset.time;
                
                if (date && time) {
                    this.openSlotDetail(date, time);
                } else if (date) {
                    this.goToDay(date);
                }
            }
        });
    }
    
    initializeDragAndDrop() {
        // Drag & drop template
        const templateItems = document.querySelectorAll('.template-item');
        const calendarSlots = document.querySelectorAll('.calendar-slot, .timeline-slot');
        
        templateItems.forEach(item => {
            item.addEventListener('dragstart', (e) => {
                e.dataTransfer.setData('text/plain', item.dataset.templateId);
                item.classList.add('dragging');
            });
            
            item.addEventListener('dragend', () => {
                item.classList.remove('dragging');
            });
        });
        
        calendarSlots.forEach(slot => {
            slot.addEventListener('dragover', (e) => {
                e.preventDefault();
                slot.classList.add('drag-over');
            });
            
            slot.addEventListener('dragleave', () => {
                slot.classList.remove('drag-over');
            });
            
            slot.addEventListener('drop', (e) => {
                e.preventDefault();
                slot.classList.remove('drag-over');
                
                const templateId = e.dataTransfer.getData('text/plain');
                const date = slot.dataset.date;
                const time = slot.dataset.time;
                
                this.createEventFromTemplate(templateId, date, time);
            });
        });
    }
    
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + N: Nuovo evento
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                this.openEventWizard();
            }
            
            // Ctrl/Cmd + F: Focus filtri
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                document.getElementById('filter-tags').focus();
            }
            
            // Freccia sinistra: settimana precedente
            if (e.key === 'ArrowLeft' && e.altKey) {
                e.preventDefault();
                this.navigateCalendar('prev');
            }
            
            // Freccia destra: settimana successiva
            if (e.key === 'ArrowRight' && e.altKey) {
                e.preventDefault();
                this.navigateCalendar('next');
            }
        });
    }
    
    handleKeyboardNavigation(e) {
        // Navigazione con frecce
        if (e.key === 'ArrowLeft' && !e.altKey) {
            e.preventDefault();
            this.navigateCalendar('prev');
        }
        
        if (e.key === 'ArrowRight' && !e.altKey) {
            e.preventDefault();
            this.navigateCalendar('next');
        }
        
        // Cambio vista
        if (e.key === '1') {
            this.changeView('week');
        } else if (e.key === '2') {
            this.changeView('day');
        } else if (e.key === '3') {
            this.changeView('month');
        }
    }
    
    updateFilters() {
        const tags = Array.from(document.getElementById('filter-tags').selectedOptions).map(opt => opt.value);
        const eventTypes = Array.from(document.getElementById('filter-event-types').selectedOptions).map(opt => opt.value);
        const visibility = document.getElementById('filter-visibility').value;
        const languages = Array.from(document.getElementById('filter-languages').selectedOptions).map(opt => opt.value);
        
        this.filters = { tags, eventTypes, visibility, languages };
        this.applyFilters();
    }
    
    applyFilters() {
        const params = new URLSearchParams({
            view: this.currentView,
            date: this.currentDate.toISOString().split('T')[0],
            tags: this.filters.tags.join(','),
            event_types: this.filters.eventTypes.join(','),
            visibility: this.filters.visibility,
            languages: this.filters.languages.join(',')
        });
        
        window.location.href = `calendar.php?${params.toString()}`;
    }
    
    navigateCalendar(direction) {
        let newDate = new Date(this.currentDate);
        
        if (this.currentView === 'week') {
            newDate.setDate(newDate.getDate() + (direction === 'next' ? 7 : -7));
        } else if (this.currentView === 'day') {
            newDate.setDate(newDate.getDate() + (direction === 'next' ? 1 : -1));
        } else if (this.currentView === 'month') {
            newDate.setMonth(newDate.getMonth() + (direction === 'next' ? 1 : -1));
        }
        
        this.currentDate = newDate;
        this.updateURL();
    }
    
    changeView(view) {
        this.currentView = view;
        this.updateURL();
        
        // Aggiorna l'indicatore di vista nel pulsante del calendario
        this.updateViewIndicator();
    }
    
    // Aggiorna l'indicatore di vista nel pulsante del calendario
    updateViewIndicator() {
        // Trova il pulsante del calendario
        const calendarButton = Array.from(document.querySelectorAll('.flex.justify-end.gap-2 button'))
            .find(btn => btn.getAttribute('aria-label') === 'Icon 3');
            
        if (!calendarButton) return;
        
        // Aggiungi badge con indicatore della vista corrente (o aggiornalo se esiste)
        let viewIndicator = calendarButton.querySelector('.view-indicator');
        
        if (!viewIndicator) {
            viewIndicator = document.createElement('span');
            viewIndicator.className = 'view-indicator absolute -bottom-1 -right-1 bg-[#f7d86a] text-[#4a3a5a] rounded-full text-xs font-medium w-5 h-5 flex items-center justify-center';
            calendarButton.style.position = 'relative';  // Necessario per posizionare correttamente il badge
            calendarButton.appendChild(viewIndicator);
        }
        
        // Aggiorna l'indicatore con la vista corrente
        let viewText = '';
        switch (this.currentView) {
            case 'day': 
                viewText = 'G';
                break;
            case 'week': 
                viewText = 'S';
                break;
            case 'month': 
                viewText = 'M';
                break;
        }
        
        viewIndicator.textContent = viewText;
    }
    
    updateURL() {
        const params = new URLSearchParams({
            view: this.currentView,
            date: this.currentDate.toISOString().split('T')[0]
        });
        
        // Mantieni filtri esistenti
        if (this.filters.tags.length > 0) params.set('tags', this.filters.tags.join(','));
        if (this.filters.eventTypes.length > 0) params.set('event_types', this.filters.eventTypes.join(','));
        if (this.filters.visibility !== 'all') params.set('visibility', this.filters.visibility);
        if (this.filters.languages.length > 0) params.set('languages', this.filters.languages.join(','));
        
        window.location.href = `calendar.php?${params.toString()}`;
    }
    
    openSlotDetail(date, time) {
        // Carica contenuto popup via AJAX
        fetch(`api/calendar.php?action=get_slot_detail&date=${date}&time=${time}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('slot-title').textContent = data.title;
                    document.getElementById('slot-detail-content').innerHTML = data.html;
                    document.getElementById('slot-detail-modal').classList.add('show');
                } else {
                    this.showError('Errore nel caricamento dettagli slot');
                }
            })
            .catch(error => {
                console.error('Errore AJAX:', error);
                this.showError('Errore di connessione');
            });
    }
    
    closeSlotModal() {
        document.getElementById('slot-detail-modal').classList.remove('show');
    }
    
    openEventWizard() {
        window.location.href = 'events/create.php';
    }
    
    goToDay(date) {
        window.location.href = `calendar.php?view=day&date=${date}`;
    }
    
    createEventFromTemplate(templateId, date, time) {
        // Conferma creazione evento
        if (confirm('Creare un nuovo evento da questo template?')) {
            const params = new URLSearchParams({
                template_id: templateId,
                date: date,
                time: time
            });
            
            window.location.href = `events/create.php?${params.toString()}`;
        }
    }
    
    editEvent(eventId) {
        window.location.href = `events/edit.php?id=${eventId}`;
    }
    
    viewBookings(eventId) {
        window.location.href = `bookings/list.php?event_id=${eventId}`;
    }
    
    createOverride(eventId) {
        window.location.href = `overrides/create.php?event_id=${eventId}`;
    }
    
    editOverride(overrideId) {
        window.location.href = `overrides/edit.php?id=${overrideId}`;
    }
    
    deleteOverride(overrideId) {
        if (confirm('Eliminare questo override?')) {
            fetch(`api/overrides.php?action=delete&id=${overrideId}`, {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    this.showError('Errore nell\'eliminazione override');
                }
            })
            .catch(error => {
                console.error('Errore AJAX:', error);
                this.showError('Errore di connessione');
            });
        }
    }
    
    createEvent(date, time) {
        const params = new URLSearchParams({
            date: date,
            time: time
        });
        
        window.location.href = `events/create.php?${params.toString()}`;
    }
    
    showError(message) {
        // Mostra notifica errore
        const notification = document.createElement('div');
        notification.className = 'notification error';
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
    
    showSuccess(message) {
        // Mostra notifica successo
        const notification = document.createElement('div');
        notification.className = 'notification success';
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.remove();
        }, 3000);
    }
}

// Inizializzazione quando DOM è pronto
document.addEventListener('DOMContentLoaded', function() {
    window.adminCalendar = new AdminCalendar();
    loadCalendarWeek();
});

// Funzioni globali per compatibilità
function navigateCalendar(direction) {
    window.adminCalendar.navigateCalendar(direction);
}

function changeView(view) {
    window.adminCalendar.changeView(view);
}

function applyFilters() {
    window.adminCalendar.applyFilters();
}

function openEventWizard() {
    window.adminCalendar.openEventWizard();
}

function openSlotDetail(date, time) {
    window.adminCalendar.openSlotDetail(date, time);
}

function closeSlotModal() {
    window.adminCalendar.closeSlotModal();
}

function editEvent(eventId) {
    window.adminCalendar.editEvent(eventId);
}

function viewBookings(eventId) {
    window.adminCalendar.viewBookings(eventId);
}

function createOverride(eventId) {
    window.adminCalendar.createOverride(eventId);
}

function editOverride(overrideId) {
    window.adminCalendar.editOverride(overrideId);
}

function deleteOverride(overrideId) {
    window.adminCalendar.deleteOverride(overrideId);
}

function createEvent(date, time) {
    window.adminCalendar.createEvent(date, time);
}

// calendar.js - Caricamento dinamico calendario settimana

function loadCalendarWeek(startDate) {
    const params = startDate ? '?start_date=' + encodeURIComponent(startDate) : '';
    fetch('api/calendar_api.php' + params)
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            renderCalendarWeek(data);
        });
}

function renderCalendarWeek(data) {
    const days = data.days;
    const calendar = data.calendar;
    const grid = document.querySelector('.calendar-week-grid');
    if (!grid) return;
    grid.innerHTML = '';
    days.forEach(day => {
        const col = document.createElement('div');
        col.className = 'calendar-day-col';
        // Header giorno
        const head = document.createElement('div');
        head.style.background = 'var(--wa-purple-light)';
        head.style.color = '#fff';
        head.style.padding = '8px 0';
        head.style.textAlign = 'center';
        head.style.fontWeight = '600';
        head.textContent = formatDateIT(day);
        col.appendChild(head);
        // Slot
        (calendar[day] || []).forEach(slot => {
            if (slot.status === 'hidden') return;
            const slotDiv = document.createElement('div');
            slotDiv.className = 'calendar-slot ' + (slot.status === 'full' ? 'booked' : 'free');
            slotDiv.innerHTML = `<span style="font-weight:700;">${slot.time}${slot.language ? ' ('+slot.language+')' : ''}</span> ${slot.title}`;
            if (slot.status === 'full') slotDiv.title = 'Slot pieno';
            else slotDiv.title = 'Posti disponibili';
            slotDiv.onclick = () => showSlotPopup(slot);
            col.appendChild(slotDiv);
        });
        grid.appendChild(col);
    });
}

function formatDateIT(dateStr) {
    const d = new Date(dateStr);
    const giorni = ['Dom','Lun','Mar','Mer','Gio','Ven','Sab'];
    return giorni[d.getDay()] + ' ' + d.getDate() + '/' + (d.getMonth()+1);
}

function showSlotPopup(slot) {
    // Popup base (puoi migliorare con modale custom)
    alert(`${slot.title}\n${slot.date} ${slot.time} (${slot.language})\nPrenotati: ${slot.booked_count} / ${slot.capacity}`);
}

// Calendar functionality for admin interface
document.addEventListener('DOMContentLoaded', function() {
    
    // Stato globale del calendario
    let calendarData = {
        events: [],
        bookings: [],
        overrides: [],
        tags: [],
        calendar_slots: [],
        sidebar_events: [],
        stats: {}
    };
    
    let currentWeek = {
        start: new Date(),
        end: new Date()
    };
    
    // Inizializza il calendario
    initCalendar();
    
    function initCalendar() {
        // Calcola la settimana corrente (lunedì - domenica)
        const today = new Date();
        const monday = new Date(today);
        monday.setDate(today.getDate() - today.getDay() + 1);
        
        currentWeek.start = monday;
        currentWeek.end = new Date(monday);
        currentWeek.end.setDate(monday.getDate() + 6);
        
        // Carica i dati del calendario
        loadCalendarData();
        
        // Aggiorna la visualizzazione della data
        updateDateDisplay();
    }
    
    async function loadCalendarData() {
        return new Promise(async (resolve, reject) => {
            try {
                const startDate = currentWeek.start.toISOString().split('T')[0];
                const endDate = currentWeek.end.toISOString().split('T')[0];
                
                const response = await fetch(`api/calendar_api.php?start_date=${startDate}&end_date=${endDate}`);
                const result = await response.json();
                
                if (result.success) {
                    calendarData = result.data;
                    renderCalendar();
                    renderSidebar();
                    updateStats();
                    resolve();
                } else {
                    console.error('Errore nel caricamento dati:', result.error);
                    showError('Errore nel caricamento dei dati del calendario');
                    reject(result.error);
                }
            } catch (error) {
                console.error('Errore di rete:', error);
                showError('Errore di connessione al server');
                reject(error);
            }
        });
    }
    
    function renderCalendar() {
        renderLegend();
        const calendarGrid = document.querySelector('.grid.grid-cols-7');
        if (!calendarGrid) return;
        calendarGrid.innerHTML = '';
        for (let i = 0; i < 7; i++) {
            const currentDate = new Date(currentWeek.start);
            currentDate.setDate(currentWeek.start.getDate() + i);
            const dayColumn = createDayColumn(currentDate, i);
            calendarGrid.appendChild(dayColumn);
        }
    }
    
    function createDayColumn(date, dayIndex) {
        const dayDiv = document.createElement('div');
        dayDiv.className = 'border border-[#5a406f] border-r-0 border-b-0 flex flex-col';
        if (dayIndex === 6) dayDiv.classList.remove('border-r-0');
        
        // Header del giorno
        const dayHeader = document.createElement('div');
        dayHeader.className = 'text-center text-xs sm:text-sm border-b border-[#5a406f] py-1';
        dayHeader.textContent = formatDayHeader(date);
        dayDiv.appendChild(dayHeader);
        
        // Contenitore slot
        const slotsContainer = document.createElement('div');
        slotsContainer.className = 'flex flex-col gap-[2px] p-1 bg-[#9a8db0] flex-1';
        
        // Trova slot per questo giorno
        const dateStr = date.toISOString().split('T')[0];
        const daySlots = calendarData.calendar_slots.filter(slot => slot.date === dateStr);
        
        // Raggruppa slot per orario
        const slotsByTime = groupSlotsByTime(daySlots);
        
        // Crea bottoni per ogni slot
        Object.keys(slotsByTime).forEach(time => {
            const slots = slotsByTime[time];
            slots.forEach(slot => {
                const slotButton = createSlotButton(slot);
                slotsContainer.appendChild(slotButton);
            });
        });
        
        dayDiv.appendChild(slotsContainer);
        return dayDiv;
    }
    
    function createSlotButton(slot) {
        const button = document.createElement('button');
        button.className = 'w-full text-[11px] sm:text-xs font-semibold text-left rounded-lg px-3 py-2 mb-[8px] shadow-sm border border-white transition-all duration-150 hover:shadow-md';
        button.type = 'button';
        button.style.boxSizing = 'border-box';

        // Colore dinamico in base allo stato
        if (slot.status === 'full') {
            button.style.backgroundColor = '#f7d86a'; // Giallo
            button.style.color = '#4a3a5a';
        } else if (slot.status === 'available') {
            button.style.backgroundColor = '#9a8db0'; // Viola
            button.style.color = '#fff';
        } else if (slot.status === 'partial') {
            button.style.backgroundColor = '#fce9d9'; // Arancione chiaro
            button.style.color = '#f26a4d';
        } else if (slot.status === 'hidden') {
            button.style.display = 'none'; // Nascondi slot
        }

        // Testo del pulsante
        let buttonText = slot.time + ' ' + slot.title;
        if (slot.booked > 0) {
            buttonText += ` (${slot.booked}/${slot.capacity})`;
        }
        button.textContent = buttonText;

        // Event listener per dettagli
        button.addEventListener('click', () => {
            showSlotDetails(slot);
        });

        return button;
    }
    
    function renderSidebar() {
        const sidebarContainer = document.querySelector('aside .flex.flex-col.gap-2');
        if (!sidebarContainer) return;
        
        // Mantieni il pulsante "Crea evento"
        const createButton = sidebarContainer.querySelector('button.bg-[#f26a4d]');
        sidebarContainer.innerHTML = '';
        if (createButton) sidebarContainer.appendChild(createButton);
        
        // Aggiungi eventi dalla sidebar
        calendarData.sidebar_events.forEach(event => {
            const eventButton = createSidebarEventButton(event);
            sidebarContainer.appendChild(eventButton);
        });
    }
    
    function createSidebarEventButton(event) {
        const button = document.createElement('button');
        button.className = 'flex justify-between items-center bg-white rounded shadow-sm px-4 py-2 text-xs sm:text-sm font-semibold text-[#4a3a5a] hover:shadow-md';
        button.type = 'button';
        
        const iconClass = event.is_visible ? 'fas fa-eye text-[#5a406f]' : 'fas fa-eye-slash text-[#9a8db0]';
        const fontWeight = event.is_visible ? 'font-bold' : 'font-semibold';
        
        button.innerHTML = `
            <span class="flex items-center gap-2 ${fontWeight}">
                <i class="${iconClass}"></i> ${event.title}
            </span>
            <i class="fas fa-chevron-right text-[#4a3a5a]"></i>
        `;
        
        button.addEventListener('click', () => {
            toggleEventVisibility(event);
        });
        
        return button;
    }
    
    function updateStats() {
        // Aggiorna statistiche se necessario
        console.log('Statistiche aggiornate:', calendarData.stats);
    }
    
    function updateDateDisplay() {
        const dateSpan = document.querySelector('.bg-[#5a406f] span');
        if (dateSpan) {
            const startStr = formatDateForDisplay(currentWeek.start);
            const endStr = formatDateForDisplay(currentWeek.end);
            dateSpan.textContent = `${startStr} – ${endStr}`;
        }
    }
    
    // Utility functions
    function formatDayHeader(date) {
        const days = ['Dom', 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab'];
        const dayName = days[date.getDay()];
        const dayNumber = date.getDate();
        const month = date.getMonth() + 1;
        return `${dayName} ${dayNumber}/${month}`;
    }
    
    function formatDateForDisplay(date) {
        const day = date.getDate();
        const month = date.getMonth() + 1;
        const year = date.getFullYear();
        return `${day} – ${month} ${getMonthName(date.getMonth())} ${year}`;
    }
    
    function getMonthName(monthIndex) {
        const months = [
            'GEN', 'FEB', 'MAR', 'APR', 'MAG', 'GIU',
            'LUG', 'AGO', 'SET', 'OTT', 'NOV', 'DIC'
        ];
        return months[monthIndex];
    }
    
    function groupSlotsByTime(slots) {
        const grouped = {};
        slots.forEach(slot => {
            if (!grouped[slot.time]) {
                grouped[slot.time] = [];
            }
            grouped[slot.time].push(slot);
        });
        return grouped;
    }
    
    function showSlotDetails(slot) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
        
        const statusText = slot.status === 'available' ? 'Disponibile' : 
                          slot.status === 'partial' ? 'Prenotazioni parziali' : 
                          slot.status === 'full' ? 'Completo' : 'Nascosto';
        
        const statusColor = slot.status === 'available' ? 'text-green-600' : 
                           slot.status === 'partial' ? 'text-orange-600' : 
                           slot.status === 'full' ? 'text-red-600' : 'text-gray-600';
        
        // Funzione per formattare gli extra
        function formatExtras(extraData) {
            if (!extraData) return '';
            
            try {
                const parsed = JSON.parse(extraData);
                if (parsed.extras && Array.isArray(parsed.extras) && parsed.extras.length > 0) {
                    return `
                        <div class="bg-blue-50 p-3 rounded-lg mt-2">
                            <p class="font-semibold text-blue-800 mb-2">📋 Extra inclusi:</p>
                            ${parsed.extras.map(extra => `
                                <div class="flex justify-between items-center text-sm mb-1">
                                    <span class="text-blue-700">${extra.name || 'Extra'}</span>
                                    <span class="text-blue-800 font-medium">
                                        ${extra.quantity || 1}x €${(extra.price || 0).toFixed(2)}
                                    </span>
                                </div>
                            `).join('')}
                            <div class="border-t border-blue-200 pt-2 mt-2">
                                <div class="flex justify-between font-semibold text-blue-800">
                                    <span>Totale Extra:</span>
                                    <span>€${(parsed.extras_total || 0).toFixed(2)}</span>
                                </div>
                            </div>
                        </div>
                    `;
                }
            } catch (e) {
                console.log('Errore parsing extra_data:', e);
            }
            return '';
        }
        
        // Funzione per formattare breakdown ospiti
        function formatGuestBreakdown(booking) {
            const adults = booking.adults || 0;
            const teens = booking.teens_9_17 || booking.teens_11_16 || 0;
            const children = booking.children_5_8 || booking.children_0_11 || 0;
            const babies = booking.babies_0_4 || 0;
            
            if (adults === 0 && teens === 0 && children === 0 && babies === 0) {
                return `<span class="text-gray-600">${booking.guests_count} persone</span>`;
            }
            
            const breakdown = [];
            if (adults > 0) breakdown.push(`${adults} adulti`);
            if (teens > 0) breakdown.push(`${teens} ragazzi (9-17 anni)`);
            if (children > 0) breakdown.push(`${children} bambini (5-8 anni)`);
            if (babies > 0) breakdown.push(`${babies} neonati (0-4 anni)`);
            
            return `<span class="text-gray-600">${breakdown.join(', ')}</span>`;
        }
        
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-xl font-semibold text-[#4a3a5a]">${slot.title}</h3>
                    <button class="text-[#4a3a5a] hover:text-red-500 text-2xl font-bold" onclick="this.closest('.fixed').remove()">&times;</button>
                </div>
                
                <div class="px-6 py-4">
                    <!-- Info evento -->
                    <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
                        <div>
                            <p class="text-gray-600">Data</p>
                            <p class="font-semibold text-[#4a3a5a]">${formatDateForDisplay(new Date(slot.date))}</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Orario</p>
                            <p class="font-semibold text-[#4a3a5a]">${slot.time}</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Stato</p>
                            <p class="${statusColor} font-semibold">${statusText}</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Disponibilità</p>
                            <p class="font-semibold text-[#4a3a5a]">${slot.available}/${slot.capacity} posti</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Prezzo</p>
                            <p class="font-semibold text-[#4a3a5a]">€${slot.price}</p>
                        </div>
                        <div>
                            <p class="text-gray-600">Lingue</p>
                            <p class="font-semibold text-[#4a3a5a]">${slot.languages}</p>
                        </div>
                    </div>
                    
                    <!-- Prenotazioni -->
                    ${slot.bookings.length > 0 ? `
                        <div class="border-t border-gray-200 pt-4">
                            <div class="flex justify-between items-center mb-4">
                                <h4 class="text-lg font-semibold text-[#4a3a5a]">Prenotazioni (${slot.bookings.length})</h4>
                                <span class="text-sm text-gray-500">Totale: €${slot.bookings.reduce((sum, b) => sum + parseFloat(b.total_amount || 0), 0).toFixed(2)}</span>
                            </div>
                            
                            <div class="space-y-3">
                                ${slot.bookings.map(booking => `
                                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                        <div class="flex justify-between items-start mb-3">
                                            <div>
                                                <h5 class="font-semibold text-[#4a3a5a]">${booking.guest_name} ${booking.guest_surname}</h5>
                                                <p class="text-sm text-gray-600">${booking.guest_email || ''}</p>
                                                <p class="text-sm text-gray-600">${booking.guest_phone || ''}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="font-semibold text-[#4a3a5a]">€${parseFloat(booking.total_amount || 0).toFixed(2)}</p>
                                                <p class="text-xs text-gray-500">#${booking.booking_number || booking.id}</p>
                                            </div>
                                        </div>
                                        
                                        <div class="grid grid-cols-2 gap-4 text-sm mb-3">
                                            <div>
                                                <p class="text-gray-600">Ospiti</p>
                                                <p>${formatGuestBreakdown(booking)}</p>
                                            </div>
                                            <div>
                                                <p class="text-gray-600">Lingua</p>
                                                <p class="text-gray-800">${booking.language || booking.selected_language || 'Non specificata'}</p>
                                            </div>
                                            ${booking.payment_status ? `
                                                <div>
                                                    <p class="text-gray-600">Pagamento</p>
                                                    <p class="text-gray-800 capitalize">${booking.payment_status}</p>
                                                </div>
                                            ` : ''}
                                            <div>
                                                <p class="text-gray-600">Stato</p>
                                                <p class="text-gray-800 capitalize">${booking.status}</p>
                                            </div>
                                        </div>
                                        
                                        ${formatExtras(booking.extra_data)}
                                        
                                        ${booking.notes ? `
                                            <div class="mt-3 text-sm">
                                                <p class="text-gray-600">Note:</p>
                                                <p class="text-gray-800 italic">${booking.notes}</p>
                                            </div>
                                        ` : ''}
                                        
                                        <div class="flex gap-2 mt-3">
                                            <button onclick="showBookingDetails(${booking.id})" 
                                                    class="bg-[#5a406f] text-white px-3 py-1 rounded text-xs hover:bg-[#4a3a5a] transition-colors">
                                                📄 Dettagli Completi
                                            </button>
                                            <button onclick="editBooking(${booking.id})" 
                                                    class="bg-[#f26a4d] text-white px-3 py-1 rounded text-xs hover:bg-[#e05940] transition-colors">
                                                ✏️ Modifica
                                            </button>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    ` : `
                        <div class="border-t border-gray-200 pt-4">
                            <div class="text-center py-8 text-gray-500">
                                <p class="text-lg">📭 Nessuna prenotazione</p>
                                <p class="text-sm mt-2">Questo slot è ancora disponibile per le prenotazioni</p>
                            </div>
                        </div>
                    `}
                    
                    <!-- Pulsanti azioni -->
                    <div class="border-t border-gray-200 pt-4 mt-6">
                        <div class="flex gap-3 justify-end">
                            <button onclick="this.closest('.fixed').remove()" 
                                    class="bg-gray-300 text-[#4a3a5a] px-4 py-2 rounded hover:bg-gray-400 transition-colors">
                                Chiudi
                            </button>
                            <button onclick="createManualBooking('${slot.date}', '${slot.time}', ${slot.id})" 
                                    class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition-colors">
                                ➕ Nuova Prenotazione
                            </button>
                            <button onclick="editSlot('${slot.date}', '${slot.time}', ${slot.id})" 
                                    class="bg-[#f26a4d] text-white px-4 py-2 rounded hover:bg-[#e05940] transition-colors">
                                ⚙️ Modifica Slot
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }
    
    function toggleEventVisibility(event) {
        console.log('Toggle visibilità evento:', event.title);
        // TODO: Implementare toggle visibilità via API
    }
    
    // Funzione per mostrare dettagli completi di una prenotazione
    function showBookingDetails(bookingId) {
        fetch(`api/booking_details.php?id=${bookingId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showBookingDetailsModal(data.booking);
                } else {
                    showError('Errore nel caricamento dettagli prenotazione: ' + (data.error || 'Errore sconosciuto'));
                }
            })
            .catch(error => {
                console.error('Errore AJAX:', error);
                showError('Errore di connessione nel caricamento dettagli');
            });
    }
    
    // Modal per dettagli completi prenotazione
    function showBookingDetailsModal(booking) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60]';
        
        // Formatta extra da JSON
        function formatExtrasDetailed(extraData) {
            if (!extraData) return '<p class="text-gray-500">Nessun extra selezionato</p>';
            
            try {
                const parsed = JSON.parse(extraData);
                if (parsed.extras && Array.isArray(parsed.extras) && parsed.extras.length > 0) {
                    return `
                        <div class="space-y-2">
                            ${parsed.extras.map(extra => `
                                <div class="flex justify-between items-center bg-blue-50 p-2 rounded">
                                    <div>
                                        <span class="font-medium text-blue-800">${extra.name || 'Extra'}</span>
                                        <span class="text-blue-600 text-sm"> (${extra.extra_id || 'N/A'})</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-blue-800">${extra.quantity || 1}x €${(extra.price || 0).toFixed(2)}</span>
                                        <div class="text-xs text-blue-600">= €${((extra.quantity || 1) * (extra.price || 0)).toFixed(2)}</div>
                                    </div>
                                </div>
                            `).join('')}
                            <div class="border-t border-blue-200 pt-2 mt-3">
                                <div class="flex justify-between font-bold text-blue-800">
                                    <span>Totale Extra:</span>
                                    <span>€${(parsed.extras_total || 0).toFixed(2)}</span>
                                </div>
                            </div>
                        </div>
                    `;
                }
            } catch (e) {
                console.log('Errore parsing extra_data:', e);
                return '<p class="text-red-500">Errore nel caricamento extra</p>';
            }
            return '<p class="text-gray-500">Nessun extra selezionato</p>';
        }
        
        // Formatta breakdown prezzo
        function formatPriceBreakdown(booking) {
            const adults = booking.adults || 0;
            const teens = booking.teens_9_17 || booking.teens_11_16 || 0;
            const children = booking.children_5_8 || booking.children_0_11 || 0;
            const babies = booking.babies_0_4 || 0;
            const adultPrice = parseFloat(booking.adult_price_used || 0);
            const teenPrice = parseFloat(booking.teen_price_used || 0);
            const childPrice = parseFloat(booking.child_price_used || 0);
            const babyPrice = parseFloat(booking.baby_price_used || 0);
            
            let breakdown = [];
            if (adults > 0) breakdown.push(`${adults} adulti × €${adultPrice.toFixed(2)} = €${(adults * adultPrice).toFixed(2)}`);
            if (teens > 0) breakdown.push(`${teens} ragazzi (9-17) × €${teenPrice.toFixed(2)} = €${(teens * teenPrice).toFixed(2)}`);
            if (children > 0) breakdown.push(`${children} bambini (5-8) × €${childPrice.toFixed(2)} = €${(children * childPrice).toFixed(2)}`);
            if (babies > 0) breakdown.push(`${babies} neonati (0-4) × €${babyPrice.toFixed(2)} = €${(babies * babyPrice).toFixed(2)}`);
            
            if (breakdown.length === 0) {
                return `<p class="text-gray-600">${booking.guests_count} persone × €${(parseFloat(booking.total_amount || 0) / booking.guests_count).toFixed(2)} = €${parseFloat(booking.total_amount || 0).toFixed(2)}</p>`;
            }
            
            return breakdown.map(item => `<p class="text-gray-600">${item}</p>`).join('');
        }
        
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full mx-4 max-h-[95vh] overflow-y-auto">
                <div class="sticky top-0 bg-gradient-to-r from-[#5a406f] to-[#4a3a5a] text-white px-6 py-4 flex justify-between items-center">
                    <div>
                        <h3 class="text-xl font-bold">📋 Dettagli Prenotazione</h3>
                        <p class="text-sm opacity-90">#${booking.booking_number || booking.id} • ${booking.event_title}</p>
                    </div>
                    <button class="text-white hover:text-red-300 text-2xl font-bold transition-colors" onclick="this.closest('.fixed').remove()">&times;</button>
                </div>
                
                <div class="p-6 space-y-6">
                    <!-- Info principale -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">👤 Informazioni Cliente</h4>
                                <div class="space-y-2 text-sm">
                                    <p><span class="font-medium text-gray-600">Nome:</span> ${booking.guest_name} ${booking.guest_surname}</p>
                                    <p><span class="font-medium text-gray-600">Email:</span> <a href="mailto:${booking.guest_email}" class="text-blue-600 hover:underline">${booking.guest_email}</a></p>
                                    <p><span class="font-medium text-gray-600">Telefono:</span> <a href="tel:${booking.guest_phone}" class="text-blue-600 hover:underline">${booking.guest_phone || 'Non fornito'}</a></p>
                                    ${booking.shipping_address ? `<p><span class="font-medium text-gray-600">Indirizzo:</span> ${booking.shipping_address}</p>` : ''}
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">📅 Dettagli Prenotazione</h4>
                                <div class="space-y-2 text-sm">
                                    <p><span class="font-medium text-gray-600">Data:</span> ${booking.booking_date}</p>
                                    <p><span class="font-medium text-gray-600">Orario:</span> ${booking.booking_time}</p>
                                    <p><span class="font-medium text-gray-600">Durata:</span> ${booking.duration_hours || 'N/A'} ore</p>
                                    <p><span class="font-medium text-gray-600">Località:</span> ${booking.location || 'Non specificata'}</p>
                                    <p><span class="font-medium text-gray-600">Lingua:</span> ${booking.language || booking.selected_language || 'Non specificata'}</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">👥 Ospiti</h4>
                                <div class="space-y-2 text-sm">
                                    <p><span class="font-medium text-gray-600">Totale:</span> ${booking.guests_count} persone</p>
                                    ${booking.adults ? `<p><span class="font-medium text-gray-600">Adulti:</span> ${booking.adults}</p>` : ''}
                                    ${(booking.teens_9_17 || booking.teens_11_16) ? `<p><span class="font-medium text-gray-600">Ragazzi (9-17 anni):</span> ${booking.teens_9_17 || booking.teens_11_16}</p>` : ''}
                                    ${(booking.children_5_8 || booking.children_0_11) ? `<p><span class="font-medium text-gray-600">Bambini (5-8 anni):</span> ${booking.children_5_8 || booking.children_0_11}</p>` : ''}
                                    ${booking.babies_0_4 ? `<p><span class="font-medium text-gray-600">Neonati (0-4 anni):</span> ${booking.babies_0_4}</p>` : ''}
                                </div>
                            </div>
                            
                            <div>
                                <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">💳 Stato & Pagamento</h4>
                                <div class="space-y-2 text-sm">
                                    <p><span class="font-medium text-gray-600">Stato:</span> 
                                        <span class="px-2 py-1 rounded text-xs font-medium ${booking.status === 'confirmed' ? 'bg-green-100 text-green-800' : booking.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'}">${booking.status}</span>
                                    </p>
                                    <p><span class="font-medium text-gray-600">Pagamento:</span> 
                                        <span class="px-2 py-1 rounded text-xs font-medium ${booking.payment_status === 'paid' ? 'bg-green-100 text-green-800' : booking.payment_status === 'unpaid' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'}">${booking.payment_status || 'N/A'}</span>
                                    </p>
                                    ${booking.payment_method ? `<p><span class="font-medium text-gray-600">Metodo:</span> ${booking.payment_method}</p>` : ''}
                                    ${booking.payment_date ? `<p><span class="font-medium text-gray-600">Data pagamento:</span> ${booking.payment_date}</p>` : ''}
                                    ${booking.stripe_session_id ? `<p class="text-xs text-gray-500">Stripe Session: ${booking.stripe_session_id}</p>` : ''}
                                    ${booking.coupon_code || booking.gift_card_code ? `
                                        <div class="pt-2 border-t border-gray-200 mt-2">
                                            ${booking.coupon_code ? `
                                                <p class="flex justify-between items-center">
                                                    <span class="font-medium text-gray-600 flex items-center">
                                                        <span class="mr-1">🎟️</span> Coupon:
                                                    </span>
                                                    <span class="font-medium text-green-700">${booking.coupon_code}${booking.coupon_discount_amount > 0 ? ` <span class="text-xs text-gray-500">(-€${parseFloat(booking.coupon_discount_amount).toFixed(2)})</span>` : ''}</span>
                                                </p>
                                            ` : ''}
                                            ${booking.gift_card_code ? `
                                                <p class="flex justify-between items-center">
                                                    <span class="font-medium text-gray-600 flex items-center">
                                                        <span class="mr-1">🎁</span> Gift Card:
                                                    </span>
                                                    <span class="font-medium text-purple-700">${booking.gift_card_code}${booking.gift_card_used_amount > 0 ? ` <span class="text-xs text-gray-500">(-€${parseFloat(booking.gift_card_used_amount).toFixed(2)})</span>` : ''}</span>
                                                </p>
                                            ` : ''}
                                        </div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dettaglio prezzi -->
                    <div>
                        <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">💰 Dettaglio Prezzi</h4>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="space-y-1 text-sm mb-3">
                                ${formatPriceBreakdown(booking)}
                            </div>
                            ${booking.coupon_code ? `
                                <div class="border-t border-gray-200 pt-2 mb-2">
                                    <p class="text-sm text-green-700">🎟️ Coupon applicato: <strong>${booking.coupon_code}</strong></p>
                                </div>
                            ` : ''}
                            <div class="border-t border-gray-300 pt-2">
                                <p class="font-bold text-lg text-[#4a3a5a]">Totale: €${parseFloat(booking.total_amount || 0).toFixed(2)}</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Extra -->
                    <div>
                        <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">🎁 Extra Selezionati</h4>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            ${formatExtrasDetailed(booking.extra_data)}
                        </div>
                    </div>
                    
                    <!-- Note -->
                    ${booking.notes || booking.admin_note ? `
                        <div>
                            <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 border-b border-gray-200 pb-1">📝 Note</h4>
                            <div class="space-y-3">
                                ${booking.notes ? `
                                    <div class="bg-blue-50 p-3 rounded-lg">
                                        <p class="text-sm font-medium text-blue-800 mb-1">Note Cliente:</p>
                                        <p class="text-sm text-blue-700">${booking.notes}</p>
                                    </div>
                                ` : ''}
                                ${booking.admin_note ? `
                                    <div class="bg-orange-50 p-3 rounded-lg">
                                        <p class="text-sm font-medium text-orange-800 mb-1">Note Admin:</p>
                                        <p class="text-sm text-orange-700">${booking.admin_note}</p>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    ` : ''}
                    
                    <!-- Timestamp -->
                    <div class="text-xs text-gray-500 border-t border-gray-200 pt-3">
                        <p>Prenotazione creata: ${booking.created_at}</p>
                        ${booking.updated_at && booking.updated_at !== booking.created_at ? `<p>Ultima modifica: ${booking.updated_at}</p>` : ''}
                    </div>
                    
                    <!-- Azioni -->
                    <div class="border-t border-gray-200 pt-4">
                        <div class="flex gap-3 justify-end flex-wrap">
                            <button onclick="this.closest('.fixed').remove()" 
                                    class="bg-gray-300 text-[#4a3a5a] px-4 py-2 rounded hover:bg-gray-400 transition-colors">
                                Chiudi
                            </button>
                            <button onclick="printBooking(${booking.id})" 
                                    class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition-colors">
                                🖨️ Stampa
                            </button>
                            <button onclick="sendBookingEmail(${booking.id})" 
                                    class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition-colors">
                                📧 Invia Email
                            </button>
                            <button onclick="editBooking(${booking.id})" 
                                    class="bg-[#f26a4d] text-white px-4 py-2 rounded hover:bg-[#e05940] transition-colors">
                                ✏️ Modifica
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }
    
    // Funzioni helper per le azioni
    function editBooking(bookingId) {
        window.location.href = `bookings/edit.php?id=${bookingId}`;
    }
    
    function createManualBooking(date, time, eventId) {
        const params = new URLSearchParams({
            event_id: eventId,
            date: date,
            time: time
        });
        window.location.href = `bookings/create.php?${params.toString()}`;
    }
    
    function editSlot(date, time, eventId) {
        const params = new URLSearchParams({
            event_id: eventId,
            date: date,
            time: time
        });
        window.location.href = `overrides/create.php?${params.toString()}`;
    }
    
    function printBooking(bookingId) {
        window.open(`bookings/print.php?id=${bookingId}`, '_blank');
    }
    
    function sendBookingEmail(bookingId) {
        if (confirm('Inviare una email di conferma al cliente?')) {
            fetch(`api/send_booking_email.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ booking_id: bookingId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess('Email inviata con successo!');
                } else {
                    showError('Errore nell\'invio email: ' + (data.error || 'Errore sconosciuto'));
                }
            })
            .catch(error => {
                console.error('Errore AJAX:', error);
                showError('Errore di connessione nell\'invio email');
            });
        }
    }
    
    // Navigation buttons
    const prevButton = document.querySelector('[aria-label="Previous"]');
    const nextButton = document.querySelector('[aria-label="Next"]');
    
    if (prevButton) {
        prevButton.addEventListener('click', function() {
            currentWeek.start.setDate(currentWeek.start.getDate() - 7);
            currentWeek.end.setDate(currentWeek.end.getDate() - 7);
            loadCalendarData();
            updateDateDisplay();
        });
    }
    
    if (nextButton) {
        nextButton.addEventListener('click', function() {
            currentWeek.start.setDate(currentWeek.start.getDate() + 7);
            currentWeek.end.setDate(currentWeek.end.getDate() + 7);
            loadCalendarData();
            updateDateDisplay();
        });
    }
    
    // View type buttons
    const viewButtons = document.querySelectorAll('.flex.flex-wrap.gap-2 button');
    viewButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remove active state from all buttons
            viewButtons.forEach(btn => {
                btn.classList.remove('bg-[#f7d86a]');
                btn.classList.add('bg-white', 'border', 'border-[#4a3a5a]');
            });
            
            // Add active state to clicked button
            this.classList.remove('bg-white', 'border', 'border-[#4a3a5a]');
            this.classList.add('bg-[#f7d86a]');
            
            console.log('View changed to:', this.textContent.trim());
            // TODO: Implement view change
        });
    });
    
    // Inizializza i pulsanti della toolbar
    function initToolbarButtons() {
        console.log('Inizializzazione toolbar buttons');
        
        // Trova tutti i pulsanti nella toolbar
        const toolbarButtons = document.querySelectorAll('[aria-label^="Icon"]');
        console.log('Trovati toolbar buttons:', toolbarButtons.length);
        
        // Per ogni pulsante, aggiungi il gestore eventi
        toolbarButtons.forEach(button => {
            // Rimuovi eventuali handler esistenti
            button.removeEventListener('click', handleToolbarClick);
            
            // Aggiungi il nuovo handler
            button.addEventListener('click', handleToolbarClick);
            
            console.log('Event listener aggiunto a:', button.getAttribute('aria-label'));
        });
    }
    
    // Funzione per gestire il click sui pulsanti della toolbar
    function handleToolbarClick(event) {
        const button = event.currentTarget;
        const action = button.getAttribute('aria-label');
        
        console.log('Toolbar action:', action);
        
        // Handle different toolbar actions
        switch(action) {
            case 'Icon 1': // Users
                console.log('Show users management');
                break;
            case 'Icon 2': // File
                console.log('Show reports');
                break;
            case 'Icon 3': // Calendar
                console.log('Show calendar view selector');
                showViewSelector(button);
                break;
            case 'Icon 4': // Clock
                console.log('Show time settings');
                break;
            case 'Icon 5': // Filter
                console.log('Show filters');
                break;
            case 'Icon 6': // Wrench
                console.log('Show settings');
                break;
            case 'Icon 7': // Sync
                console.log('Refresh data');
                refreshCalendar();
                break;
        }
    }
    
    // Inizializza i pulsanti della toolbar
    initToolbarButtons();
    
    // Assicurati che i pulsanti siano inizializzati anche dopo il caricamento completo del DOM
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(initToolbarButtons, 500);
    });
    
    // Create event button
    const createEventButton = document.querySelector('aside button.bg-[#f26a4d]');
    if (createEventButton) {
        createEventButton.addEventListener('click', function() {
            console.log('Create new event');
            // TODO: Show event creation modal
        });
    }
    
    // Help chat button
    const chatButton = document.querySelector('button[aria-label="Chat"]');
    if (chatButton) {
        chatButton.addEventListener('click', function() {
            console.log('Open help chat');
            // TODO: Implement chat functionality
        });
    }
    
    // Close help button
    const closeHelpButton = document.querySelector('button[aria-label="Close"]');
    if (closeHelpButton) {
        closeHelpButton.addEventListener('click', function() {
            const helpContainer = this.closest('.fixed.bottom-6.left-6');
            if (helpContainer) {
                helpContainer.style.display = 'none';
            }
        });
    }
    
    // Initialize current date display
    updateCurrentDate();
    
    function updateCurrentDate() {
        const today = new Date();
        const options = { 
            weekday: 'short', 
            day: 'numeric', 
            month: 'short' 
        };
        const todayFormatted = today.toLocaleDateString('it-IT', options);
        
        // Update "Oggi" button if it exists
        const oggiButton = Array.from(viewButtons).find(btn => btn.textContent.trim().includes('Oggi'));
        if (oggiButton) {
            oggiButton.textContent = `Oggi (${todayFormatted})`;
        }
    }
    
    // Funzione per mostrare il selettore di vista del calendario
    function showViewSelector(buttonElement) {
        // Debug per verificare che la funzione venga chiamata
        console.log('showViewSelector chiamata', buttonElement);
        
        // Rimuovi eventuali popover precedenti
        const existingPopover = document.getElementById('view-selector-popover');
        if (existingPopover) {
            existingPopover.remove();
            return; // Se era già aperto, lo chiudiamo semplicemente
        }
        
        // Ottieni la posizione del pulsante
        const buttonRect = buttonElement.getBoundingClientRect();
        console.log('Posizione pulsante:', buttonRect);
        
        // Crea il popover
        const popover = document.createElement('div');
        popover.id = 'view-selector-popover';
        popover.className = 'fixed bg-white shadow-lg rounded-lg border border-gray-200 z-[999] w-48';
        
        // Imposta la posizione
        popover.style.top = (buttonRect.bottom + window.scrollY + 5) + 'px';
        popover.style.left = (buttonRect.left + window.scrollX) + 'px';
        
        // Contenuto popover con stili più forti e migliore visibilità
        popover.innerHTML = `
            <div class="p-3 bg-white rounded-lg border-2 border-gray-300 shadow-lg" style="min-width: 200px;">
                <h3 class="text-[#4a3a5a] font-bold text-sm mb-3 border-b border-gray-300 pb-2">Seleziona Vista</h3>
                <div class="space-y-2">
                    <button id="view-day" class="w-full text-left px-4 py-2 text-sm rounded-md hover:bg-[#f7d86a] flex items-center gap-3 transition-colors ${window.adminCalendar?.currentView === 'day' ? 'bg-[#f7d86a] font-bold' : 'bg-gray-50'}">
                        <i class="fas fa-calendar-day text-lg text-[#5a406f]"></i> <span>Giorno</span>
                    </button>
                    <button id="view-week" class="w-full text-left px-4 py-2 text-sm rounded-md hover:bg-[#f7d86a] flex items-center gap-3 transition-colors ${window.adminCalendar?.currentView === 'week' ? 'bg-[#f7d86a] font-bold' : 'bg-gray-50'}">
                        <i class="fas fa-calendar-week text-lg text-[#5a406f]"></i> <span>Settimana</span>
                    </button>
                    <button id="view-month" class="w-full text-left px-4 py-2 text-sm rounded-md hover:bg-[#f7d86a] flex items-center gap-3 transition-colors ${window.adminCalendar?.currentView === 'month' ? 'bg-[#f7d86a] font-bold' : 'bg-gray-50'}">
                        <i class="fas fa-calendar-alt text-lg text-[#5a406f]"></i> <span>Mese</span>
                    </button>
                </div>
            </div>
        `;
        
        // Aggiungi il popover al body
        document.body.appendChild(popover);
        
        // Event listeners per le opzioni
        const viewDayBtn = document.getElementById('view-day');
        const viewWeekBtn = document.getElementById('view-week');
        const viewMonthBtn = document.getElementById('view-month');
        
        if (viewDayBtn) {
            viewDayBtn.addEventListener('click', function() {
                console.log('Cambio vista a: day');
                popover.remove();
                
                try {
                    if (window.adminCalendar && typeof window.adminCalendar.changeView === 'function') {
                        window.adminCalendar.changeView('day');
                    } else {
                        // Fallback se l'oggetto adminCalendar non è disponibile
                        window.location.href = 'calendar.php?view=day';
                    }
                } catch (error) {
                    console.error('Errore nel cambio vista:', error);
                    // Fallback
                    window.location.href = 'calendar.php?view=day';
                }
            });
        }
        
        if (viewWeekBtn) {
            viewWeekBtn.addEventListener('click', function() {
                console.log('Cambio vista a: week');
                popover.remove();
                
                try {
                    if (window.adminCalendar && typeof window.adminCalendar.changeView === 'function') {
                        window.adminCalendar.changeView('week');
                    } else {
                        // Fallback se l'oggetto adminCalendar non è disponibile
                        window.location.href = 'calendar.php?view=week';
                    }
                } catch (error) {
                    console.error('Errore nel cambio vista:', error);
                    // Fallback
                    window.location.href = 'calendar.php?view=week';
                }
            });
        }
        
        if (viewMonthBtn) {
            viewMonthBtn.addEventListener('click', function() {
                console.log('Cambio vista a: month');
                popover.remove();
                
                try {
                    if (window.adminCalendar && typeof window.adminCalendar.changeView === 'function') {
                        window.adminCalendar.changeView('month');
                    } else {
                        // Fallback se l'oggetto adminCalendar non è disponibile
                        window.location.href = 'calendar.php?view=month';
                    }
                } catch (error) {
                    console.error('Errore nel cambio vista:', error);
                    // Fallback
                    window.location.href = 'calendar.php?view=month';
                }
            });
        }
        
        // Chiudi popover quando si clicca altrove
        setTimeout(() => {
            const closePopoverHandler = function(e) {
                if (!popover.contains(e.target) && e.target !== buttonElement) {
                    popover.remove();
                    document.removeEventListener('click', closePopoverHandler);
                }
            };
            
            document.addEventListener('click', closePopoverHandler);
        }, 100); // Piccolo ritardo per evitare che il click corrente chiuda immediatamente il popover
    }
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey || e.metaKey) {
            switch(e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    if (prevButton) prevButton.click();
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    if (nextButton) nextButton.click();
                    break;
                case 'n':
                    e.preventDefault();
                    if (createEventButton) createEventButton.click();
                    break;
            }
        }
    });
    
    console.log('Calendar interface initialized with real data');
    
    // Funzione di refresh calendario
    function refreshCalendar() {
        // Trova il pulsante refresh e aggiungi animazione
        const refreshButton = Array.from(document.querySelectorAll('.flex.justify-end.gap-2 button'))
            .find(btn => btn.getAttribute('aria-label') === 'Icon 7');
            
        if (refreshButton) {
            // Salva l'HTML originale
            const originalContent = refreshButton.innerHTML;
            
            // Sostituisci con l'icona di caricamento
            refreshButton.innerHTML = '<i class="fas fa-sync fa-spin"></i>';
            refreshButton.disabled = true;
        }
        
        // Crea e mostra indicatore di caricamento
        const loadingIndicator = document.createElement('div');
        loadingIndicator.id = 'calendar-loading';
        loadingIndicator.className = 'fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white rounded-lg shadow-xl p-4 z-50 flex items-center gap-3';
        loadingIndicator.innerHTML = `
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-[#5a406f]"></div>
            <span class="font-medium text-[#5a406f]">Aggiornamento calendario...</span>
        `;
        document.body.appendChild(loadingIndicator);
        
        // Ricarica i dati del calendario mantenendo la settimana corrente
        loadCalendarData().then(() => {
            // Rimuovi l'indicatore di caricamento dopo che i dati sono stati caricati
            const indicator = document.getElementById('calendar-loading');
            if (indicator) {
                indicator.remove();
            }
            
            // Ripristina il pulsante refresh
            if (refreshButton) {
                refreshButton.innerHTML = originalContent;
                refreshButton.disabled = false;
            }
            
            // Mostra notifica di successo
            showSuccess('Calendario aggiornato con successo!');
        }).catch(error => {
            console.error('Errore durante l\'aggiornamento del calendario:', error);
            
            // Rimuovi l'indicatore di caricamento in caso di errore
            const indicator = document.getElementById('calendar-loading');
            if (indicator) {
                indicator.remove();
            }
            
            // Ripristina il pulsante refresh anche in caso di errore
            if (refreshButton) {
                refreshButton.innerHTML = originalContent;
                refreshButton.disabled = false;
            }
            
            // Mostra notifica di errore
            showError('Errore durante l\'aggiornamento del calendario');
        });
    }

    // Inserisci la legenda sopra la griglia calendario
    function renderLegend() {
        let legend = document.getElementById('calendar-legend');
        if (!legend) {
            legend = document.createElement('div');
            legend.id = 'calendar-legend';
            legend.className = 'flex gap-4 items-center mb-2';
            legend.innerHTML = `
                <span class="flex items-center gap-1"><span style="display:inline-block;width:18px;height:18px;background:#9a8db0;border-radius:4px;"></span> <span class="text-xs">Disponibile</span></span>
                <span class="flex items-center gap-1"><span style="display:inline-block;width:18px;height:18px;background:#f7d86a;border-radius:4px;"></span> <span class="text-xs">Occupato</span></span>
                <span class="flex items-center gap-1"><span style="display:inline-block;width:18px;height:18px;background:#fce9d9;border-radius:4px;"></span> <span class="text-xs">Parziale</span></span>
            `;
            const mainSection = document.querySelector('section.flex-1');
            if (mainSection) {
                mainSection.insertBefore(legend, mainSection.firstChild);
            }
        }
    }

    // Sovrascrivo la funzione renderCalendar per includere la legenda
    function renderCalendar() {
        renderLegend();
        const calendarGrid = document.querySelector('.grid.grid-cols-7');
        if (!calendarGrid) return;
        calendarGrid.innerHTML = '';
        for (let i = 0; i < 7; i++) {
            const currentDate = new Date(currentWeek.start);
            currentDate.setDate(currentWeek.start.getDate() + i);
            const dayColumn = createDayColumn(currentDate, i);
            calendarGrid.appendChild(dayColumn);
        }
    }

    // Aggiorno la funzione createSlotButton per la colorazione dinamica
    function createSlotButton(slot) {
        const button = document.createElement('button');
        button.className = 'w-full text-[11px] sm:text-xs font-semibold text-left rounded-lg px-3 py-2 mb-[8px] shadow-sm border border-white transition-all duration-150 hover:shadow-md';
        button.type = 'button';
        button.style.boxSizing = 'border-box';

        // Colore dinamico in base allo stato
        if (slot.status === 'full') {
            button.style.backgroundColor = '#f7d86a'; // Giallo
            button.style.color = '#4a3a5a';
        } else if (slot.status === 'available') {
            button.style.backgroundColor = '#9a8db0'; // Viola
            button.style.color = '#fff';
        } else if (slot.status === 'partial') {
            button.style.backgroundColor = '#fce9d9'; // Arancione chiaro
            button.style.color = '#f26a4d';
        } else if (slot.status === 'hidden') {
            button.style.display = 'none'; // Nascondi slot
        }

        // Testo del pulsante
        let buttonText = slot.time + ' ' + slot.title;
        if (slot.booked > 0) {
            buttonText += ` (${slot.booked}/${slot.capacity})`;
        }
        button.textContent = buttonText;

        // Event listener per dettagli
        button.addEventListener('click', () => {
            showSlotDetails(slot);
        });

        return button;
    }

    // Sovrascrivo la funzione renderCalendar globale
    window.renderCalendar = renderCalendar;
}); 