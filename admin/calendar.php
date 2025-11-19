<?php
// Nuovo calendario admin - UI WineAround

// Inizializza connessione e carica eventi
require_once 'config.php';
require_once '../src/db.php';
require_once 'models/EventModel.php';

// Inizializza la sessione
if (session_status() == PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Verifica se l'utente cantina è loggato
if (!isset($_SESSION['cantina_user_id'])) {
    header('Location: cantina_login.php');
    exit;
}

// Carica eventi non programmati (non hanno date assegnate al calendario)
$available_events = EventModel::getUnscheduledEvents();

// Imposta il titolo della pagina per l'header
$page_title = 'Calendario Cantina';
?><!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo isset($page_title) ? $page_title : 'Calendario Cantina'; ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
  />
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css"
  />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <!-- Cantina CSS -->
  <link rel="stylesheet" href="assets/css/cantina-style.css">
  <style>
    body {
      font-family: "Montserrat", sans-serif;
    }
    
    /* Dropdown animations */
    .dropdown-arrow {
      transition: transform 0.2s ease;
    }
    
    .rotate-180 {
      transform: rotate(180deg);
    }
    
    /* Dropdown positioning */
    .event-dropdown {
      max-height: 400px;
      overflow-y: auto;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }
    
    /* Smooth hover transitions */
    .action-btn {
      transition: all 0.15s ease;
    }
    
    .action-btn:hover {
      transform: translateY(-1px);
    }
    
    /* Modal styles */
    .day-toggle {
      background-color: #f9fafb;
      color: #6b7280;
      border-color: #d1d5db;
    }
    
    .day-toggle:hover {
      border-color: #8b5cf6;
      transform: translateY(-1px);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .day-toggle[data-selected="true"] {
      background-color: #8b5cf6;
      color: white;
      border-color: #7c3aed;
      box-shadow: 0 4px 6px rgba(139, 92, 246, 0.25);
    }
    
    .day-toggle[data-selected="true"]:hover {
      background-color: #7c3aed;
    }
    
    .day-toggle[data-selected="true"] .day-status {
      color: #ddd6fe;
    }
    
    .day-toggle[data-selected="false"] .day-status {
      color: #9ca3af;
    }
    
    /* Time slot styles */
    .time-slot-item {
      background: #f3f4f6;
      border: 1px solid #d1d5db;
      border-radius: 0.5rem;
      padding: 0.75rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .time-slot-item .remove-slot {
      color: #ef4444;
      cursor: pointer;
      padding: 0.25rem;
    }
    
    .time-slot-item .remove-slot:hover {
      background: #fee2e2;
      border-radius: 0.25rem;
    }
    
    /* Stili navigazione calendario */
    .view-btn.active {
      background-color: #f7d86a !important;
      color: #4a3a5a !important;
      border-color: #f7d86a !important;
    }
    
    .calendar-nav-btn:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }
    
    /* Evidenziazione giorno corrente */
    .today-highlight {
      background: linear-gradient(135deg, #f7d86a 0%, #f5d456 100%);
      color: #4a3a5a;
      font-weight: bold;
      border-radius: 0.25rem;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    /* Vista mese - giorni più compatti */
    .month-view .day-column {
      min-height: 80px;
      font-size: 0.75rem;
    }
    
    /* Vista giorno - layout espanso */
    .day-view {
      background: #fff;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
    }
    
    /* Vista timeline - stili specifici */
    .timeline-view {
      background: #fff;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      min-height: 600px;
    }
    
    .timeline-header {
      border-bottom: 2px solid #5a406f;
    }
    
    .timeline-body {
      max-height: calc(100vh - 300px);
    }
    
    .timeline-event {
      font-size: 0.75rem;
      line-height: 1.3;
      overflow: hidden;
      transition: all 0.2s ease;
      min-height: 36px;
      padding: 0.25rem 0.25rem;
      box-sizing: border-box;
    }
    
    .timeline-event:hover {
      z-index: 25 !important;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    
    /* Stili per eventi affiancati */
    .timeline-event.side-by-side {
      border-left-width: 3px;
      font-size: 0.7rem;
      padding: 0.2rem 0.3rem;
    }
    
    /* Indicatori stato eventi */
    .timeline-event .status-indicator {
      font-size: 0.875rem;
      margin-right: 0.25rem;
    }
    
    /* Migliore leggibilità per testi piccoli */
    .timeline-event .booking-status {
      font-weight: 600;
      white-space: nowrap;
    }
    
    .hour-slot {
      border-color: #e5e7eb;
    }
    
    .hour-slot:hover {
      background-color: #f9fafb;
    }
    
    /* Responsive timeline */
    @media (max-width: 640px) {
      .timeline-view .time-column {
        width: 3rem;
      }
      
      .timeline-event {
        font-size: 0.625rem;
        padding: 0.25rem;
      }
      
      .timeline-header .day-header {
        padding: 0.5rem 0.25rem;
        font-size: 0.75rem;
      }
    }
    
    /* Animazioni transizioni vista */
    .calendar-transition {
      transition: all 0.3s ease-in-out;
    }
    
    /* Loading spinner */
    .loading {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 9999;
    }
    
    .spinner {
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #C9A961;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    /* Hide loading after page load */
    .page-loaded .loading {
        display: none;
    }
  </style>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/it.js"></script>
  <!-- Plugin per selezionare solo mesi con Flatpickr -->
  <script>
  // Definizione plugin per selettore di mese in Flatpickr
  const monthSelectPlugin = function(config) {
    return function(fp) {
      function clearNodeChildren(node) {
        while (node.firstChild) node.removeChild(node.firstChild);
      }
      
      const buildMonthNavigation = function() {
        if (!fp.monthNav) return;
        
        clearNodeChildren(fp.monthNav);
        
        // Anno precedente
        const prevYearButton = document.createElement("span");
        prevYearButton.textContent = "«";
        prevYearButton.className = "flatpickr-prev-year";
        prevYearButton.onclick = function() {
          const currentYear = fp.currentYear;
          fp.currentYear = currentYear - 1;
          fp.redraw();
        };
        
        // Display dell'anno corrente
        const yearInput = document.createElement("span");
        yearInput.textContent = fp.currentYear;
        yearInput.className = "cur-year";
        
        // Anno successivo
        const nextYearButton = document.createElement("span");
        nextYearButton.textContent = "»";
        nextYearButton.className = "flatpickr-next-year";
        nextYearButton.onclick = function() {
          const currentYear = fp.currentYear;
          fp.currentYear = currentYear + 1;
          fp.redraw();
        };
        
        fp.monthNav.appendChild(prevYearButton);
        fp.monthNav.appendChild(yearInput);
        fp.monthNav.appendChild(nextYearButton);
      };
      
      const buildMonths = function() {
        if (!fp.rContainer) return;
        
        clearNodeChildren(fp.rContainer);
        
        const monthsContainer = document.createElement("div");
        monthsContainer.className = "flatpickr-monthselect-months";
        monthsContainer.style.display = "grid";
        monthsContainer.style.gridTemplateColumns = "repeat(3, 1fr)";
        monthsContainer.style.gap = "10px";
        monthsContainer.style.padding = "10px";
        
        for (let i = 0; i < 12; i++) {
          const month = document.createElement("span");
          month.textContent = fp.l10n.months.shorthand[i];
          month.className = "flatpickr-monthselect-month";
          month.style.padding = "8px";
          month.style.textAlign = "center";
          month.style.cursor = "pointer";
          month.style.borderRadius = "4px";
          
          if (fp.currentMonth === i) {
            month.style.background = "#f7d86a";
            month.style.color = "#4a3a5a";
            month.style.fontWeight = "bold";
          } else {
            month.style.background = "#f0f0f0";
            month.style.color = "#4a3a5a";
          }
          
          month.onmouseover = function() {
            if (fp.currentMonth !== i)
              month.style.background = "#e0e0e0";
          };
          
          month.onmouseout = function() {
            if (fp.currentMonth !== i)
              month.style.background = "#f0f0f0";
          };
          
          month.onclick = function() {
            fp.currentMonth = i;
            fp.setDate(new Date(fp.currentYear, i, 1));
            fp.redraw();
          };
          
          monthsContainer.appendChild(month);
        }
        
        fp.rContainer.appendChild(monthsContainer);
      };
      
      const onReady = function() {
        if (fp.daysContainer) {
          fp.daysContainer.style.display = "none";
          if (fp.weekdayContainer) fp.weekdayContainer.style.display = "none";
        }
        
        buildMonthNavigation();
        buildMonths();
      };
      
      const onYearChange = function() {
        buildMonths();
      };
      
      const onMonthChange = function() {
        buildMonths();
      };
      
      return {
        onReady,
        onYearChange,
        onMonthChange
      };
    };
  };
  </script>
  <!-- Calendario JavaScript disabilitato per nuova logica programmazione -->
  <!-- <script src="assets/js/calendar.js" defer></script> -->
</head>
<body class="bg-[#f0ecf6] text-[#4a3a5a] min-h-screen flex flex-col">
    <!-- Loading spinner -->
    <div class="loading">
        <div class="spinner"></div>
    </div>

<?php include 'views/layouts/cantina-header.php'; ?>

  <main class="flex-1 flex flex-col md:flex-row p-4 md:p-6 gap-4 md:gap-6">
    <section class="flex-1 flex flex-col gap-3">
      <div class="flex flex-wrap gap-2 mb-2">
        <button
          id="view-today"
          class="view-btn bg-[#f7d86a] text-[#4a3a5a] text-xs sm:text-sm font-semibold rounded px-3 py-1 hover:bg-[#f5d456] transition-colors"
          type="button"
          data-view="today"
        >
          Oggi
        </button>
        <button
          id="view-day"
          class="view-btn bg-white border border-[#4a3a5a] text-[#4a3a5a] text-xs sm:text-sm font-semibold rounded px-3 py-1 hover:bg-[#e0d9e9] transition-colors"
          type="button"
          data-view="day"
        >
          Giorno
        </button>
        <button
          id="view-week"
          class="view-btn bg-white border border-[#4a3a5a] text-[#4a3a5a] text-xs sm:text-sm font-semibold rounded px-3 py-1 hover:bg-[#e0d9e9] transition-colors"
          type="button"
          data-view="week"
        >
          Settimana
        </button>
        <button
          id="view-month"
          class="view-btn bg-white border border-[#4a3a5a] text-[#4a3a5a] text-xs sm:text-sm font-semibold rounded px-3 py-1 hover:bg-[#e0d9e9] transition-colors"
          type="button"
          data-view="month"
        >
          Mese
        </button>
        <button
          id="view-timeline"
          class="view-btn bg-white border border-[#4a3a5a] text-[#4a3a5a] text-xs sm:text-sm font-semibold rounded px-3 py-1 hover:bg-[#e0d9e9] transition-colors"
          type="button"
          data-view="timeline"
          title="Vista a fasce orarie (solo giorno/settimana)"
        >
          🕒 Vista Speciale
        </button>
      </div>

      <div class="flex justify-end gap-2 mb-2">

        <button
          type="button"
          class="bg-white border border-[#4a3a5a] rounded p-2 text-[#4a3a5a] hover:bg-[#e0d9e9]"
          aria-label="Icon 3"
        >
          <i class="far fa-calendar-alt"></i>
        </button>
        <button
          type="button"
          class="bg-white border border-[#4a3a5a] rounded p-2 text-[#4a3a5a] hover:bg-[#e0d9e9]"
          aria-label="Icon 5"
        >
          <i class="fas fa-filter"></i>
        </button>
        <button
          type="button"
          class="bg-white border border-[#4a3a5a] rounded p-2 text-[#4a3a5a] hover:bg-[#e0d9e9]"
          aria-label="Icon 7"
        >
          <i class="fas fa-sync-alt"></i>
        </button>
      </div>

      <div class="bg-[#5a406f] text-white text-center text-sm sm:text-base font-semibold py-3 flex items-center justify-between px-4">
        <button id="prev-period" aria-label="Previous" class="text-white text-xl font-bold hover:bg-[#6b507f] px-2 py-1 rounded transition-colors">
          &lt;
        </button>
        <span id="period-title" class="min-w-[200px]">7 – 13 LUG 2025</span>
        <button id="next-period" aria-label="Next" class="text-white text-xl font-bold hover:bg-[#6b507f] px-2 py-1 rounded transition-colors">
          &gt;
        </button>
      </div>

      <div class="grid grid-cols-7 border border-[#5a406f] border-t-0 border-l-0" id="calendar-grid">
        <!-- La griglia del calendario - Eventi non mostrati fino a programmazione -->
        <div class="text-center py-8 col-span-7 text-gray-500">
          <i class="fas fa-calendar-check text-3xl mb-2"></i>
          <p class="text-sm font-medium">Calendario pronto per la programmazione</p>
          <p class="text-xs">Seleziona un evento dalla sidebar per programmare le date</p>
        </div>
      </div>
    </section>

    <aside class="w-full md:w-72 flex flex-col gap-3">
      <button
        type="button"
        class="bg-[#f26a4d] text-white font-semibold rounded px-4 py-2"
        onclick="window.location.href='events/create/wizard.php'"
      >
        Crea evento
      </button>

      <!-- Eventi Disponibili - Caricati Dinamicamente -->
      <div class="flex flex-col gap-2" id="events-sidebar">
        <?php if (empty($available_events)): ?>
          <div class="text-center py-8 text-gray-500">
            <i class="fas fa-calendar-plus text-3xl mb-2"></i>
            <p class="text-sm">Nessun evento disponibile</p>
            <p class="text-xs">Crea il tuo primo evento!</p>
          </div>
        <?php else: ?>
          <?php foreach ($available_events as $event): ?>
            <div class="relative event-dropdown-container">
              <button
                type="button"
                class="w-full flex justify-between items-center bg-white rounded shadow-sm px-4 py-2 text-xs sm:text-sm font-semibold text-[#4a3a5a] hover:shadow-md transition-shadow event-item"
                data-event-id="<?php echo $event['id']; ?>"
                data-event-title="<?php echo htmlspecialchars($event['title']); ?>"
                data-event-scheduled="<?php echo $event['is_scheduled'] ? 'true' : 'false'; ?>"
              >
                <span class="flex items-center gap-2">
                  <i class="<?php echo $event['status_icon']; ?>" style="color: <?php echo $event['status_color']; ?>"></i>
                  <span class="truncate"><?php echo htmlspecialchars($event['title']); ?></span>
                  <?php if (count(json_decode($event['languages'], true) ?? []) > 1): ?>
                    <span class="text-xs bg-blue-100 text-blue-600 px-1 rounded">🌐</span>
                  <?php endif; ?>
                </span>
                <div class="flex items-center gap-1">
                  <span class="text-xs text-gray-500">€<?php echo number_format($event['price'], 0); ?></span>
                  <i class="fas fa-chevron-down text-[#4a3a5a] transition-transform dropdown-arrow"></i>
                </div>
              </button>
              
              <!-- Dropdown Menu -->
              <div class="absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-lg border border-gray-200 z-50 hidden event-dropdown">
                <div class="p-2">
                  <!-- Header con titolo evento -->
                  <div class="px-3 py-2 border-b border-gray-100 mb-1">
                    <div class="flex items-center gap-2">
                      <i class="fas fa-eye text-gray-400"></i>
                      <span class="font-medium text-sm text-gray-700 truncate"><?php echo htmlspecialchars($event['title']); ?></span>
                    </div>
                  </div>
                  
                  <!-- Azioni -->
                  <div class="space-y-1">
                    <button 
                      type="button" 
                      class="w-full flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded transition-colors action-btn"
                      data-action="schedule"
                      data-event-id="<?php echo $event['id']; ?>"
                    >
                      <div class="w-8 h-8 flex items-center justify-center bg-blue-50 rounded">
                        <i class="fas fa-calendar text-blue-600"></i>
                      </div>
                      <span>Programma nel calendario</span>
                    </button>
                    
                    <button 
                      type="button" 
                      class="w-full flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded transition-colors action-btn"
                      data-action="edit"
                      data-event-id="<?php echo $event['id']; ?>"
                    >
                      <div class="w-8 h-8 flex items-center justify-center bg-green-50 rounded">
                        <i class="fas fa-edit text-green-600"></i>
                      </div>
                      <span>Modifica evento</span>
                    </button>
                    
                    <button 
                      type="button" 
                      class="w-full flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded transition-colors action-btn"
                      data-action="duplicate"
                      data-event-id="<?php echo $event['id']; ?>"
                    >
                      <div class="w-8 h-8 flex items-center justify-center bg-orange-50 rounded">
                        <i class="fas fa-copy text-orange-600"></i>
                      </div>
                      <span>Duplica evento</span>
                    </button>
                    
                    <button 
                      type="button" 
                      class="w-full flex items-center gap-3 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50 rounded transition-colors action-btn"
                      data-action="view"
                      data-event-id="<?php echo $event['id']; ?>"
                    >
                      <div class="w-8 h-8 flex items-center justify-center bg-purple-50 rounded">
                        <i class="fas fa-eye text-purple-600"></i>
                      </div>
                      <span>Visualizza pagina pubblica</span>
                    </button>
                    
                    <button 
                      type="button" 
                      class="w-full flex items-center gap-3 px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded transition-colors action-btn"
                      data-action="delete"
                      data-event-id="<?php echo $event['id']; ?>"
                    >
                      <div class="w-8 h-8 flex items-center justify-center bg-red-50 rounded">
                        <i class="fas fa-trash text-red-600"></i>
                      </div>
                      <span>Elimina evento</span>
                    </button>
                  </div>
                  

                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>
  </main>



  <!-- Modal Pianifica Evento -->
  <div id="schedule-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
      <!-- Header Modal -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-900">
          Pianifica evento: <span id="modal-event-title" class="text-purple-600"></span>
        </h2>
        <button type="button" id="close-modal" class="text-gray-400 hover:text-gray-600 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Content Modal -->
      <div class="p-6">
        <form id="schedule-form">
          <input type="hidden" id="schedule-event-id" name="event_id">
          
          <!-- Grid Layout: Date Range + Languages -->
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            
            <!-- Selezione Range Date -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Scegli un range di date</h3>
              <div class="space-y-4">
                <input
                  type="text"
                  id="date-range-picker"
                  placeholder="Clicca qui"
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                  readonly
                >
                <p class="text-sm text-gray-600">
                  Scegli come verranno inseriti gli eventi in calendario, questo parametro potrà comunque essere modificato singolarmente per ogni evento oppure in modo intensivo utilizzando l'editor
                </p>
              </div>
            </div>

            <!-- Selezione Lingue -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Selezione lingue</h3>
              <div class="space-y-4">
                <select 
                  id="language-select" 
                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                >
                  <option value="en,it">Lingue: en, it</option>
                  <option value="it">Solo Italiano</option>
                  <option value="en">Solo English</option>
                  <option value="fr,it">Français, Italiano</option>
                  <option value="de,it">Deutsch, Italiano</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Modalità Prenotazione -->
          <div class="mb-8">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Modalità prenotazione</h3>
            <div class="space-y-3">
              <label class="flex items-start space-x-3">
                <input 
                  type="radio" 
                  name="booking_mode" 
                  value="realtime" 
                  class="mt-1 text-purple-600 focus:ring-purple-500"
                >
                <div>
                  <div class="font-medium text-gray-900">Prenotazione real-time:</div>
                  <div class="text-sm text-gray-600">Gli utenti potranno prenotare questo evento senza che sia necessaria una tua conferma.</div>
                </div>
              </label>
              
              <label class="flex items-start space-x-3">
                <input 
                  type="radio" 
                  name="booking_mode" 
                  value="confirm" 
                  class="mt-1 text-purple-600 focus:ring-purple-500"
                  checked
                >
                <div>
                  <div class="font-medium text-gray-900">Prenotazioni su conferma:</div>
                  <div class="text-sm text-gray-600">Una volta scelto l'evento gli utenti dovranno comunque attendere una tua conferma, potrai quindi spostare la loro prenotazione in un altro orario o rifiutarla.</div>
                </div>
              </label>
            </div>
          </div>

          <!-- Configurazione Orari e Giorni -->
          <div class="mb-8">
            <div class="flex items-center gap-3 mb-4">
              <h3 class="text-lg font-medium text-gray-900">Configurazione disponibilità</h3>
              <button type="button" id="help-tooltip-trigger" class="text-blue-500 hover:text-blue-600">
                <i class="fas fa-question-circle text-lg"></i>
              </button>
            </div>
            
            <!-- Tooltip Esplicativo -->
            <div id="help-tooltip" class="hidden mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
              <div class="flex items-start gap-3">
                <i class="fas fa-info-circle text-blue-500 mt-1"></i>
                <div class="text-sm text-blue-800">
                  <h4 class="font-semibold mb-2">Come funziona la programmazione eventi:</h4>
                  <div class="space-y-2">
                    <div><strong>1. Scegli un orario:</strong> Seleziona ora e minuti dai menu a tendina</div>
                    <div><strong>2. Seleziona i giorni:</strong> 
                      <ul class="mt-1 ml-4 space-y-1">
                        <li>• Clicca sui giorni della settimana per attivarli (diventano <span class="bg-purple-200 px-1 rounded">viola con ✓</span>)</li>
                        <li>• I giorni non selezionati sono <span class="bg-gray-200 px-1 rounded">grigi con ✗</span></li>
                        <li>• Scegli la durata: quanti giorni consecutivi l'evento si ripete</li>
                      </ul>
                    </div>
                    <div><strong>3. Aggiungi slot:</strong> Premi il pulsante <span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs">+ Aggiungi</span></div>
                    <div><strong>4. Gestisci slot:</strong> Gli orari aggiunti appaiono sotto con un pulsante <span class="text-red-500">✗</span> per rimuoverli</div>
                  </div>
                  <div class="mt-3 p-3 bg-white rounded border border-blue-100">
                    <h5 class="font-semibold text-blue-900 mb-1">Risultato per gli utenti:</h5>
                    <p class="text-blue-700">Gli utenti vedranno solo le date e orari che programmi qui. Non potranno prenotare in altri momenti.</p>
                  </div>
                </div>
              </div>
            </div>
            
            <p class="text-sm text-gray-600 mb-6">
              Programma quando l'evento sarà disponibile per le prenotazioni. Solo le combinazioni data/ora che crei qui saranno visibili agli utenti.
            </p>

            <!-- Selettore Orario -->
            <div class="flex items-center space-x-4 mb-6 p-4 bg-gray-50 rounded-lg">
              <span class="text-sm font-medium text-gray-700 min-w-[50px]">Orario:</span>
              <select id="hour-select" class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 bg-white">
                <?php for($h = 8; $h <= 20; $h++): ?>
                  <option value="<?php echo sprintf('%02d', $h); ?>"><?php echo sprintf('%02d', $h); ?></option>
                <?php endfor; ?>
              </select>
              <span class="text-gray-500">:</span>
              <select id="minute-select" class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 bg-white">
                <option value="00">00</option>
                <option value="15">15</option>
                <option value="30">30</option>
                <option value="45">45</option>
              </select>
              <span class="text-sm font-medium text-gray-700 ml-4 min-w-[60px]">Capacità:</span>
              <input 
                type="number" 
                id="capacity-input" 
                min="1" 
                max="100" 
                value="10"
                class="px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 bg-white w-20"
                title="Numero massimo di partecipanti per questo orario"
              >
              <button type="button" id="add-time-slot" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-md flex items-center gap-2 font-medium">
                <i class="fas fa-plus"></i>
                Aggiungi Orario
              </button>
            </div>

            <!-- Giorni della Settimana -->
            <div class="mb-6">
              <h4 class="text-sm font-medium text-gray-700 mb-3">Seleziona i giorni della settimana:</h4>
              <div class="grid grid-cols-7 gap-2">
                <?php 
                $days = [
                  'lun' => 'Lun',
                  'mar' => 'Mar', 
                  'mer' => 'Mer',
                  'gio' => 'Gio',
                  'ven' => 'Ven',
                  'sab' => 'Sab',
                  'dom' => 'Dom'
                ];
                $dayValues = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
                ?>
                <?php foreach($days as $key => $label): ?>
                  <div class="text-center">
                    <label class="text-xs text-gray-500 mb-1 block">Durata</label>
                    <select class="w-full mb-2 px-1 py-1 text-xs border border-gray-300 rounded day-duration bg-white" data-day="<?php echo $dayValues[array_search($key, array_keys($days))]; ?>">
                      <option value="1">1 giorno</option>
                      <option value="2" selected>2 giorni</option>
                      <option value="3">3 giorni</option>
                      <option value="4">4 giorni</option>
                      <option value="5">5 giorni</option>
                    </select>
                    <button 
                      type="button" 
                      class="w-full py-3 rounded-md text-sm font-medium transition-all day-toggle border-2"
                      data-day="<?php echo $dayValues[array_search($key, array_keys($days))]; ?>"
                      data-selected="false"
                      title="Clicca per attivare/disattivare questo giorno"
                    >
                      <div><?php echo $label; ?></div>
                      <div class="text-xs mt-1">
                        <span class="day-status">Non attivo</span>
                      </div>
                    </button>
                  </div>
                <?php endforeach; ?>
              </div>
              <p class="text-xs text-gray-500 mt-2">
                💡 <strong>Suggerimento:</strong> I giorni <span class="bg-purple-100 text-purple-700 px-1 rounded">viola</span> sono attivi, quelli <span class="bg-gray-100 text-gray-600 px-1 rounded">grigi</span> non verranno utilizzati.
              </p>
            </div>

            <!-- Time Slots Aggiunti -->
            <div class="mb-6">
              <h4 class="text-sm font-medium text-gray-700 mb-3">Orari programmati:</h4>
              <div id="time-slots-list" class="space-y-2 min-h-[60px] p-4 border-2 border-dashed border-gray-200 rounded-lg bg-gray-50">
                <div class="text-center text-gray-500 text-sm" id="no-slots-message">
                  <i class="fas fa-clock text-2xl mb-2 block text-gray-300"></i>
                  Nessun orario programmato.<br>
                  Aggiungi il primo orario usando i controlli sopra.
                </div>
              </div>
            </div>
          </div>

          <!-- Pulsanti Footer -->
          <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
            <button type="button" id="cancel-schedule" class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
              Annulla
            </button>
            <button type="button" id="save-schedule" class="px-6 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-md flex items-center">
              <i class="fas fa-plus mr-2"></i>
              Inserisci
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Inserisci Prenotazione -->
  <div id="insert-booking-modal" class="fixed inset-0 bg-black bg-opacity-50 z-60 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
      <!-- Header Modal -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-900">
          Inserisci Nuova Prenotazione
        </h2>
        <button type="button" id="close-insert-booking" class="text-gray-400 hover:text-gray-600 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Content Modal -->
      <div class="p-6">
        <form id="insert-booking-form">
          <input type="hidden" id="insert-booking-override-id" name="override_id">
          
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Nome *</label>
              <input type="text" id="insert-customer-name" name="customer_name" required 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Cognome *</label>
              <input type="text" id="insert-customer-surname" name="customer_surname" required 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
              <input type="email" id="insert-customer-email" name="customer_email"
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Telefono</label>
              <input type="tel" id="insert-customer-phone" name="customer_phone"
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Lingua</label>
              <select id="insert-language" name="language" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <option value="italiano" selected>Italiano</option>
                <option value="inglese">Inglese</option>
                <option value="francese">Francese</option>
                <option value="tedesco">Tedesco</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Numero Ospiti *</label>
              <input type="number" id="insert-guests-count" name="guests_count" min="1" required 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Indirizzo</label>
              <input type="text" id="insert-address" name="address" 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Città</label>
              <input type="text" id="insert-city" name="city" 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">CAP</label>
              <input type="text" id="insert-postal-code" name="postal_code" 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Paese</label>
              <input type="text" id="insert-country" name="country" 
                     class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Adulti</label>
              <input type="number" id="insert-adults" name="adults" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Ragazzi (9-17 anni)</label>
              <input type="number" id="insert-teens" name="teens_9_17" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Bambini (5-8 anni)</label>
              <input type="number" id="insert-children" name="children_5_8" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Neonati (0-4 anni)</label>
              <input type="number" id="insert-babies" name="babies_0_4" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Pagamento</label>
              <select id="insert-payment" name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <option value="paid_at_cellar">Pagato in cantina</option>
                <option value="pay_on_confirmation" selected>Da pagare alla conferma</option>
                <option value="send_payment_link">Invia link di pagamento</option>
              </select>
            </div>
          </div>
          
          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">Stato</label>
            <select id="insert-booking-status" name="status" 
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
              <option value="confirmed">Confermata</option>
              <option value="pending">In Attesa</option>
            </select>
          </div>
          
          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">Note</label>
            <textarea id="insert-booking-notes" name="notes" rows="3" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
          </div>
          
          <!-- Pulsanti Footer -->
          <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
            <button type="button" id="cancel-insert-booking" class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
              Annulla
            </button>
            <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md flex items-center">
              <i class="fas fa-plus mr-2"></i>Inserisci Prenotazione
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Dettagli Slot Prenotazioni -->
  <div id="slot-details-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
      <!-- Header Modal -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-900">
          <span id="slot-event-title"></span> - <span id="slot-datetime"></span>
        </h2>
        <button type="button" id="close-slot-details" class="text-gray-400 hover:text-gray-600 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Content Modal -->
      <div class="p-6">
        <!-- Statistiche Slot -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
          <div class="bg-blue-50 p-4 rounded-lg">
            <div class="text-blue-600 text-2xl font-bold" id="total-guests">0</div>
            <div class="text-blue-800 text-sm">Ospiti Totali</div>
          </div>
          <div class="bg-green-50 p-4 rounded-lg">
            <div class="text-green-600 text-2xl font-bold" id="confirmed-guests">0</div>
            <div class="text-green-800 text-sm">Confermati</div>
          </div>
          <div class="bg-yellow-50 p-4 rounded-lg">
            <div class="text-yellow-600 text-2xl font-bold" id="pending-guests">0</div>
            <div class="text-yellow-800 text-sm">In Attesa</div>
          </div>
          <div class="bg-purple-50 p-4 rounded-lg">
            <div class="text-purple-600 text-2xl font-bold" id="available-seats">0</div>
            <div class="text-purple-800 text-sm">Posti Liberi</div>
          </div>
        </div>

        <!-- Azioni Slot -->
        <div class="flex flex-wrap items-center gap-3 mb-6 p-4 bg-gray-50 rounded-lg">
          <div id="realtime-status" class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-700">
            Stato prenotazione: su conferma
          </div>
          <button type="button" id="slot-accept-realtime" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition-colors">
            <i class="fas fa-check mr-2"></i>Attiva real-time
          </button>
          <button type="button" id="slot-hide-winearound" class="px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600 transition-colors">
            <i class="fas fa-eye-slash mr-2"></i>Nascondi slot
          </button>
          <button type="button" id="slot-insert-booking" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition-colors">
            <i class="fas fa-plus mr-2"></i>Inserisci prenotazione
          </button>
        </div>

        <!-- Campi per Tag e Note -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Add a tag</label>
            <input type="text" id="slot-tags" placeholder="Add a tag" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
          </div>
          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="block text-sm font-medium text-gray-700">Note</label>
              <span id="slot-notes-status" class="text-xs text-green-600 hidden">Note salvate</span>
            </div>
            <textarea id="slot-notes" placeholder="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none"></textarea>
          </div>
        </div>

        <!-- Lista Prenotazioni -->
        <div id="bookings-container">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Prenotazioni</h3>
          <div id="bookings-list" class="space-y-4">
            <!-- Le prenotazioni verranno inserite qui dinamicamente -->
          </div>
          <div id="no-bookings-message" class="text-center py-8 text-gray-500">
            <i class="fas fa-calendar-times text-3xl mb-2 block text-gray-300"></i>
            <p>Nessuna prenotazione per questo slot</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Sposta Prenotazione -->
  <div id="move-booking-modal" class="fixed inset-0 bg-black bg-opacity-50 z-[70] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
      <!-- Header Modal -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">
          📅 Sposta Prenotazione
        </h2>
        <button type="button" id="close-move-booking" class="text-gray-400 hover:text-gray-600 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Content Modal -->
      <form id="move-booking-form" class="p-6">
        <input type="hidden" id="move-booking-id" name="booking_id">
        
        <!-- Info Cliente -->
        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
          <div class="text-sm font-medium text-gray-700">Cliente</div>
          <div id="move-customer-info" class="text-sm text-gray-600"></div>
        </div>

        <!-- Selezione Data -->
        <div class="mb-4">
          <label for="move-new-date" class="block text-sm font-medium text-gray-700 mb-2">
            Nuova Data *
          </label>
          <input type="date" id="move-new-date" name="new_date" required
                 class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 focus:border-transparent">
        </div>

        <!-- Selezione Orario -->
        <div class="mb-4">
          <label for="move-new-time" class="block text-sm font-medium text-gray-700 mb-2">
            Nuovo Orario *
          </label>
          <select id="move-new-time" name="new_time" required
                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 focus:border-transparent">
            <option value="">Seleziona prima la data</option>
          </select>
        </div>

        <!-- Motivo dello spostamento -->
        <div class="mb-6">
          <label for="move-reason" class="block text-sm font-medium text-gray-700 mb-2">
            Motivo dello spostamento
          </label>
          <textarea id="move-reason" name="reason" rows="3" placeholder="Motivo dello spostamento (opzionale)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none"></textarea>
        </div>

        <!-- Pulsanti Footer -->
        <div class="flex justify-end space-x-4">
          <button type="button" id="cancel-move-booking" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
            Annulla
          </button>
          <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-md flex items-center">
            <i class="fas fa-calendar-alt mr-2"></i>Sposta Prenotazione
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Annulla Prenotazione -->
  <div id="cancel-booking-modal" class="fixed inset-0 bg-black bg-opacity-50 z-[70] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
      <!-- Header Modal -->
      <div class="flex items-center justify-between p-6 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">
          ❌ Annulla Prenotazione
        </h2>
        <button type="button" id="close-cancel-booking" class="text-gray-400 hover:text-gray-600 text-2xl">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Content Modal -->
      <form id="cancel-booking-form" class="p-6">
        <input type="hidden" id="cancel-booking-id" name="booking_id">
        
        <!-- Info Cliente -->
        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
          <div class="text-sm font-medium text-gray-700">Cliente</div>
          <div id="cancel-customer-info" class="text-sm text-gray-600"></div>
        </div>

        <!-- Avviso -->
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg">
          <div class="flex items-start">
            <div class="flex-shrink-0">
              <i class="fas fa-exclamation-triangle text-red-500"></i>
            </div>
            <div class="ml-3">
              <h4 class="text-sm font-medium text-red-800">Attenzione</h4>
              <p class="text-sm text-red-700 mt-1">
                Questa azione annullerà definitivamente la prenotazione. Il cliente riceverà un'email di notifica dell'annullamento.
              </p>
            </div>
          </div>
        </div>

        <!-- Motivo dell'annullamento -->
        <div class="mb-6">
          <label for="cancel-reason" class="block text-sm font-medium text-gray-700 mb-2">
            Motivo dell'annullamento <span class="text-red-500">*</span>
          </label>
          <textarea id="cancel-reason" name="reason" rows="3" placeholder="Specifica il motivo dell'annullamento (sarà incluso nell'email al cliente)" required
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none"></textarea>
        </div>

        <!-- Opzioni rimborso -->
        <div class="mb-6">
          <label class="block text-sm font-medium text-gray-700 mb-2">Stato rimborso</label>
          <select id="refund-status" name="refund_status" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-red-500 focus:border-transparent">
            <option value="not_required">Rimborso non necessario</option>
            <option value="pending">Rimborso in elaborazione</option>
            <option value="completed">Rimborso completato</option>
          </select>
        </div>

        <!-- Pulsanti Footer -->
        <div class="flex justify-end space-x-4">
          <button type="button" id="cancel-cancel-booking" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
            Annulla
          </button>
          <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md flex items-center">
            <i class="fas fa-trash-alt mr-2"></i>Conferma Annullamento
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
  // Funzione globale per formattare data e ora
  function formatDateTime(datetime) {
    if (!(datetime instanceof Date)) {
      datetime = new Date(datetime);
    }
    
    return datetime.toLocaleString('it-IT', {
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  // Invia promemoria ora (globale)
  window.sendReminderNow = function(bookingId){
    // Chiudi il popup corrente se esiste
    closeAllBookingDetailsModals();
    
    fetch('api/booking_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'send_reminder_email', booking_id: bookingId })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showNotification('Promemoria inviato', 'success');
        // Riapri il dettaglio per aggiornare stato
        showBookingDetailsComplete(bookingId);
      } else {
        showNotification('Errore: ' + (data.message || 'Impossibile inviare il promemoria'), 'error');
      }
    })
    .catch(err => {
      console.error('Errore invio promemoria', err);
      showNotification('Errore di connessione', 'error');
    });
  }
  
  // Invia follow-up ora (globale)
  window.sendFollowUpNow = function(bookingId){
    // Chiudi il popup corrente se esiste
    closeAllBookingDetailsModals();
    
    fetch('api/booking_actions.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'send_followup_email', booking_id: bookingId })
    })
    .then(async r => {
      const text = await r.text();
      try { return JSON.parse(text); } catch (e) { throw new Error(text || ('HTTP ' + r.status)); }
    })
    .then(data => {
      if (data && data.success) {
        showNotification('Follow-up inviato', 'success');
        showBookingDetailsComplete(bookingId);
      } else {
        const msg = (data && (data.message || data.error)) ? (data.message || data.error) : 'Impossibile inviare il follow-up';
        showNotification('Errore: ' + msg, 'error');
      }
    })
    .catch(err => {
      console.error('Errore invio follow-up', err);
      showNotification('Errore: ' + (err && err.message ? err.message : 'di connessione'), 'error');
    });
  }
  
  // Funzione globale per formattare il prezzo con sconto
  function formatBookingPrice(booking) {
    const totalAmount = parseFloat(booking.total_amount || 0);
    const finalAmount = parseFloat(booking.final_amount || booking.total_amount || 0);
    const couponDiscount = parseFloat(booking.coupon_discount_amount || 0);
    const couponCode = booking.coupon_code || '';
    
    if (finalAmount !== totalAmount && couponDiscount > 0 && couponCode) {
      // Mostra prezzo scontato con informazioni coupon
      return `<span class="text-gray-400 line-through">€${totalAmount.toFixed(2)}</span> <span class="text-green-600 font-medium">€${finalAmount.toFixed(2)}</span> <span class="text-xs text-blue-600">(${couponCode}: -€${couponDiscount.toFixed(2)})</span>`;
    } else {
      // Prezzo normale senza sconto
      return `€${totalAmount.toFixed(2)}`;
    }
  }
  
  // Funzione globale per aggiornare i pulsanti azioni
  function updateSlotActionButtons(slot) {
    const realtimeBtn = document.getElementById('slot-accept-realtime');
    const hideBtn = document.getElementById('slot-hide-winearound');
    const realtimeStatus = document.getElementById('realtime-status');
    
    if (!realtimeBtn || !hideBtn) {
      console.warn('Pulsanti azioni non trovati nel DOM');
      return;
    }
    
    // Coercizione robusta valore realtime
    const isRealtime = (String(slot.accepts_realtime) === '1') || (slot.accepts_realtime === true);

    // Aggiorna badge e pulsante real-time
    if (isRealtime) {
      if (realtimeStatus) {
        realtimeStatus.textContent = 'Stato prenotazione: real-time attivo';
        realtimeStatus.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700';
      }
      realtimeBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Disattiva real-time';
      realtimeBtn.className = 'px-4 py-2 bg-red-500 text-white rounded hover:bg-red-600 transition-colors';
    } else {
      if (realtimeStatus) {
        realtimeStatus.textContent = 'Stato prenotazione: su conferma';
        realtimeStatus.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 text-gray-700';
      }
      realtimeBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Attiva real-time';
      realtimeBtn.className = 'px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition-colors';
    }
    
    // Aggiorna pulsante visibilità
    if (slot.is_visible) {
      hideBtn.innerHTML = '<i class="fas fa-eye-slash mr-2"></i>Nascondi slot';
      hideBtn.className = 'px-4 py-2 bg-orange-500 text-white rounded hover:bg-orange-600 transition-colors';
    } else {
      hideBtn.innerHTML = '<i class="fas fa-eye mr-2"></i>Mostra slot';
      hideBtn.className = 'px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition-colors';
    }
  }
  
  // Funzione globale per popolare la lista prenotazioni
  function populateBookingsList(bookings) {
    const container = document.getElementById('bookings-list');
    const noBookingsMessage = document.getElementById('no-bookings-message');
    
    if (!container) {
      console.warn('Container prenotazioni non trovato');
      return;
    }
    
    container.innerHTML = '';
    
    if (bookings.length === 0) {
      if (noBookingsMessage) {
        noBookingsMessage.style.display = 'block';
      }
      return;
    }
    
    if (noBookingsMessage) {
      noBookingsMessage.style.display = 'none';
    }
    
    bookings.forEach(booking => {
      const bookingDiv = document.createElement('div');
      bookingDiv.className = 'bg-white border border-gray-200 rounded-lg p-4';
      
      // Determina se mostrare i bottoni di azione
      const showActions = booking.status === 'pending';
      const actionButtons = showActions ? `
        <div class="flex items-center gap-2 mt-3 pt-3 border-t border-gray-100">
          <button class="btn-approve-booking px-3 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600 transition-colors" data-booking-id="${booking.id}">
            ✅ Approva
          </button>
          <button class="btn-reject-booking px-3 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600 transition-colors" data-booking-id="${booking.id}">
            ❌ Rifiuta
          </button>
        </div>
      ` : '';
      
      const ratingBadge = (function(){
        if (!booking.guest_email) return '';
        if (booking.rating_score === null || booking.rating_score === undefined) {
          return `<span class=\"ml-2 text-[10px] text-gray-500\">ancora nessuna valutazione</span>`;
        }
        return `<span class=\"ml-2 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] bg-green-100 text-green-700\">${booking.rating_score}/100</span>`;
      })();

      const ratingLink = booking.guest_email ? `
        <a href="./user_rating.php?email=${encodeURIComponent(booking.guest_email)}&event_id=${encodeURIComponent(booking.event_id || '')}" target="_blank"
           class="ml-2 inline-flex items-center px-2 py-1 text-xs rounded bg-purple-100 text-purple-700 hover:bg-purple-200">
          Valutazione <span class="ml-1">→</span>
        </a>` : '';

      // Formatta informazioni extra se presenti
      let extraInfo = '';
      if (booking.extra_data) {
        try {
          const extraData = JSON.parse(booking.extra_data);
          if (extraData.extras && extraData.extras.length > 0) {
            const extraNames = extraData.extras.map(e => e.name || 'Extra').join(', ');
            extraInfo = `<div class="text-xs text-blue-600 mt-1">🎁 Extra: ${extraNames} (+€${(extraData.extras_total || 0).toFixed(2)})</div>`;
          }
        } catch (e) {
          console.log('Errore parsing extra_data:', e);
        }
      }
      
      // Formatta breakdown ospiti
      let guestBreakdown = `${booking.guests_count} persone`;
      const teens = booking.teens_9_17 || booking.teens_11_16 || 0;
      const children = booking.children_5_8 || booking.children_0_11 || 0;
      const babies = booking.babies_0_4 || 0;
      if (booking.adults || teens || children || babies) {
        const parts = [];
        if (booking.adults) parts.push(`${booking.adults} adulti`);
        if (teens) parts.push(`${teens} ragazzi`);
        if (children) parts.push(`${children} bambini`);
        if (babies) parts.push(`${babies} neonati`);
        if (parts.length > 0) {
          guestBreakdown = parts.join(', ');
        }
      }

      bookingDiv.innerHTML = `
        <div class="flex items-center justify-between">
          <div class="flex-1">
            <div class="font-medium text-gray-900 flex items-center flex-wrap">
              <span>${booking.guest_name} ${booking.guest_surname || ''}</span>
              ${ratingLink}
              ${ratingBadge}
            </div>
            <div class="text-sm text-gray-600">${booking.guest_email || ''}</div>
            <div class="text-xs text-gray-500">
              Ospiti: ${guestBreakdown} | 
              ${formatBookingPrice(booking)} | 
              ${formatDateTime(booking.created_at)}
            </div>
            ${booking.notes ? `<div class="text-xs text-gray-500 mt-1">📝 Note: ${booking.notes}</div>` : ''}
            ${extraInfo}
            ${booking.coupon_code ? `<div class="text-xs text-green-600 mt-1">🎟️ Coupon: ${booking.coupon_code}</div>` : ''}
          </div>
          <div class="flex items-center gap-2">
            <button onclick="showBookingDetailsComplete(${booking.id})" 
                    class="px-2 py-1 text-xs bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition-colors">
              📋 Dettagli
            </button>
            <button onclick="openMoveBookingModal(${booking.id}, '${booking.guest_name}', '${booking.guest_surname || ''}', '${booking.guest_email}', ${booking.event_id || 'null'})" 
                    class="px-2 py-1 text-xs bg-purple-100 text-purple-700 rounded hover:bg-purple-200 transition-colors">
              📅 Sposta
            </button>
            <button onclick="openCancelBookingModal(${booking.id}, '${booking.guest_name}', '${booking.guest_surname || ''}', '${booking.guest_email}', ${booking.event_id || 'null'})" 
                    class="px-2 py-1 text-xs bg-red-100 text-red-700 rounded hover:bg-red-200 transition-colors">
              ❌ Annulla
            </button>
            <span class="px-2 py-1 text-xs rounded-full ${getStatusBadgeClass(booking.status)}">
              ${getStatusText(booking.status)}
            </span>
          </div>
        </div>
        ${actionButtons}
      `;
      
      container.appendChild(bookingDiv);
      
      // Aggiungi event listeners per i bottoni di azione
      if (showActions) {
        const approveBtn = bookingDiv.querySelector('.btn-approve-booking');
        const rejectBtn = bookingDiv.querySelector('.btn-reject-booking');
        
        if (approveBtn) {
          approveBtn.addEventListener('click', function() {
            const bookingId = this.dataset.bookingId;
            if (confirm('Confermi di voler approvare questa prenotazione?')) {
              approveBookingFromCalendar(bookingId, bookingDiv);
            }
          });
        }
        
        if (rejectBtn) {
          rejectBtn.addEventListener('click', function() {
            const bookingId = this.dataset.bookingId;
            const reason = prompt('Motivo del rifiuto (opzionale):');
            if (reason !== null) {
              rejectBookingFromCalendar(bookingId, reason, bookingDiv);
            }
          });
        }
      }
    });
  }
  
  // Funzione globale per ottenere classe badge stato
  function getStatusBadgeClass(status) {
    switch (status) {
      case 'confirmed': return 'bg-green-100 text-green-800';
      case 'pending': return 'bg-yellow-100 text-yellow-800';
      case 'cancelled': return 'bg-red-100 text-red-800';
      default: return 'bg-gray-100 text-gray-800';
    }
  }
  
  // Funzione globale per ottenere testo stato
  function getStatusText(status) {
    switch (status) {
      case 'confirmed': return 'Confermata';
      case 'pending': return 'In Attesa';
      case 'cancelled': return 'Cancellata';
      default: return status;
    }
  }
  
  // Funzione per approvare prenotazione dal calendario
  async function approveBookingFromCalendar(bookingId, bookingElement) {
    try {
      const response = await fetch('./api/booking_actions.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          action: 'approve',
          booking_id: bookingId
        })
      });
      
      const raw = await response.text();
      let result = null;
      try { result = raw ? JSON.parse(raw) : null; } catch (e) { /* se non JSON gestiamo sotto */ }
      
      if ((result && result.success) || (response.ok && !result)) {
        const emailMsg = result && result.email && result.email.success ? ' Email inviata.' : (result && result.email && result.email.error ? ' Email non inviata: ' + result.email.error : '');
        showNotification('Prenotazione approvata con successo!' + emailMsg, 'success');
        
        // Aggiorna l'elemento della prenotazione
        const statusBadge = bookingElement.querySelector('.px-2.py-1');
        if (statusBadge) {
          statusBadge.className = 'px-2 py-1 text-xs rounded-full bg-green-100 text-green-800';
          statusBadge.textContent = 'Confermata';
        }
        
        // Rimuovi i bottoni di azione
        const actionButtons = bookingElement.querySelector('.flex.items-center.gap-2.mt-3');
        if (actionButtons) {
          actionButtons.remove();
        }
        
        // Aggiorna le statistiche del modal
        updateSlotStatistics();
        
      } else {
        const msg = (result && (result.message || result.error)) || raw || 'Errore sconosciuto';
        showNotification('Errore: ' + msg, 'error');
      }
    } catch (error) {
      console.error('Errore approvazione:', error);
      showNotification('Errore di connessione', 'error');
    }
  }
  
  // Funzione per rifiutare prenotazione dal calendario
  async function rejectBookingFromCalendar(bookingId, reason, bookingElement) {
    try {
      const response = await fetch('./api/booking_actions.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          action: 'reject',
          booking_id: bookingId,
          reason: reason
        })
      });
      
      const result = await response.json();
      
      if (result.success) {
        showNotification('Prenotazione rifiutata', 'warning');
        
        // Aggiorna l'elemento della prenotazione
        const statusBadge = bookingElement.querySelector('.px-2.py-1');
        if (statusBadge) {
          statusBadge.className = 'px-2 py-1 text-xs rounded-full bg-red-100 text-red-800';
          statusBadge.textContent = 'Cancellata';
        }
        
        // Rimuovi i bottoni di azione
        const actionButtons = bookingElement.querySelector('.flex.items-center.gap-2.mt-3');
        if (actionButtons) {
          actionButtons.remove();
        }
        
        // Aggiorna le statistiche del modal
        updateSlotStatistics();
        
      } else {
        showNotification('Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
      }
    } catch (error) {
      console.error('Errore rifiuto:', error);
      showNotification('Errore di connessione', 'error');
    }
  }
  
  // Funzione per aggiornare le statistiche del modal
  async function updateSlotStatistics() {
    const currentOverrideId = document.getElementById('slot-details-modal').dataset.overrideId;
    if (!currentOverrideId) return;
    
    try {
      const response = await fetch(`./api/get_slot_details.php?override_id=${currentOverrideId}`);
      const data = await response.json();
      
      if (data.success) {
        // Aggiorna le statistiche
        document.getElementById('total-guests').textContent = data.statistics.total_guests;
        document.getElementById('confirmed-guests').textContent = data.statistics.confirmed_guests;
        document.getElementById('pending-guests').textContent = data.statistics.pending_guests;
        document.getElementById('available-seats').textContent = data.statistics.available_seats;
        
        // Ricarica la lista prenotazioni
        populateBookingsList(data.bookings);
      }
    } catch (error) {
      console.error('Errore aggiornamento statistiche:', error);
    }
  }
  
  // Funzione per mostrare notifiche
  function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 1rem 1.5rem;
      border-radius: 8px;
      color: white;
      font-weight: 500;
      z-index: 9999;
      animation: slideIn 0.3s ease;
    `;
    
    // Colori per tipo
    switch(type) {
      case 'success':
        notification.style.background = '#10B981';
        break;
      case 'error':
        notification.style.background = '#EF4444';
        break;
      case 'warning':
        notification.style.background = '#F59E0B';
        break;
      default:
        notification.style.background = '#3B82F6';
    }
    
    document.body.appendChild(notification);
    
    // Rimuovi dopo 3 secondi
    setTimeout(() => {
      notification.style.animation = 'slideOut 0.3s ease';
      setTimeout(() => notification.remove(), 300);
    }, 3000);
  }
  
  // Gestione eventi sidebar e dropdown
  document.addEventListener('DOMContentLoaded', function() {
    let activeDropdown = null;
    
    // Toggle dropdown sui click degli eventi
    document.querySelectorAll('.event-item').forEach(button => {
      button.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const container = this.closest('.event-dropdown-container');
        const dropdown = container.querySelector('.event-dropdown');
        const arrow = this.querySelector('.dropdown-arrow');
        
        // Chiudi altri dropdown aperti
        if (activeDropdown && activeDropdown !== dropdown) {
          activeDropdown.classList.add('hidden');
          activeDropdown.closest('.event-dropdown-container')
            .querySelector('.dropdown-arrow')
            .classList.remove('rotate-180');
        }
        
        // Toggle dropdown corrente
        if (dropdown.classList.contains('hidden')) {
          dropdown.classList.remove('hidden');
          arrow.classList.add('rotate-180');
          activeDropdown = dropdown;
        } else {
          dropdown.classList.add('hidden');
          arrow.classList.remove('rotate-180');
          activeDropdown = null;
        }
      });
    });
    
    // Gestione azioni dropdown
    document.querySelectorAll('.action-btn').forEach(button => {
      button.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const action = this.dataset.action;
        const eventId = this.dataset.eventId;
        
        // Chiudi dropdown
        if (activeDropdown) {
          activeDropdown.classList.add('hidden');
          activeDropdown.closest('.event-dropdown-container')
            .querySelector('.dropdown-arrow')
            .classList.remove('rotate-180');
          activeDropdown = null;
        }
        
        // Esegui azione
        handleEventAction(action, eventId);
      });
    });
    
    // Chiudi dropdown cliccando fuori
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.event-dropdown-container')) {
        if (activeDropdown) {
          activeDropdown.classList.add('hidden');
          activeDropdown.closest('.event-dropdown-container')
            .querySelector('.dropdown-arrow')
            .classList.remove('rotate-180');
          activeDropdown = null;
        }
      }
    });
    
    // Funzione per gestire le azioni
    function handleEventAction(action, eventId) {
      switch (action) {
        case 'schedule':
          // Controlla se l'evento ha già programmazioni esistenti
          checkAndOpenScheduleModal(eventId);
          break;
          
        case 'edit':
          // Reindirizza al wizard in modalità edit
          window.location.href = `events/edit/wizard.php?id=${eventId}`;
          break;
          
        case 'view':
          // Apri pagina pubblica in nuova tab
          window.open(`../esperienza.php?id=${eventId}`, '_blank');
          break;
          
        case 'duplicate':
          if (confirm(`Duplicare questo evento?\n\nL'evento duplicato sarà creato come bozza nascosta.`)) {
            duplicateEvent(eventId);
          }
          break;
          
        case 'delete':
          if (confirm(`Sei sicuro di voler eliminare questo evento?\n\nQuesta azione non può essere annullata.`)) {
            deleteEvent(eventId);
          }
          break;
          

          
        default:
          console.warn('Azione non riconosciuta:', action);
      }
    }
    
    // Funzione per eliminare evento
    async function deleteEvent(eventId) {
      try {
        const formData = new FormData();
        formData.append('action', 'delete_event');
        formData.append('event_id', eventId);
        
        const response = await fetch('./api/delete_event.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showSuccessMessage(result.message);
          // Ricarica la pagina per aggiornare la lista eventi
          setTimeout(() => location.reload(), 1500);
        } else {
          alert('Errore: ' + (result.error || 'Errore sconosciuto'));
        }
      } catch (error) {
        console.error('Error:', error);
        alert('Errore di connessione durante l\'eliminazione');
      }
    }
    
    // Funzione per duplicare evento
    async function duplicateEvent(eventId) {
      try {
        // Disabilita il pulsante per evitare doppi click
        const button = document.querySelector(`[data-action="duplicate"][data-event-id="${eventId}"]`);
        if (button) {
          button.disabled = true;
          button.innerHTML = '<div class="w-8 h-8 flex items-center justify-center bg-orange-50 rounded"><i class="fas fa-spinner fa-spin text-orange-600"></i></div><span>Duplicando...</span>';
        }
        
        const formData = new FormData();
        formData.append('action', 'duplicate_event');
        formData.append('event_id', eventId);
        
        const response = await fetch('./api/duplicate_event.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        // Ripristina il pulsante
        if (button) {
          button.disabled = false;
          button.innerHTML = '<div class="w-8 h-8 flex items-center justify-center bg-orange-50 rounded"><i class="fas fa-copy text-orange-600"></i></div><span>Duplica evento</span>';
        }
        
        if (result.success) {
          // Usa showSuccessMessage se disponibile, altrimenti alert
          const message = `✅ Evento duplicato con successo!\n\nID nuovo evento: ${result.new_event_id}\nTitolo: ${result.new_title}`;
          if (typeof showSuccessMessage === 'function') {
            showSuccessMessage(message);
          } else {
            alert(message);
          }
          
          // Chiedi se aprire l'editor del nuovo evento
          if (confirm('Vuoi modificare subito l\'evento duplicato?')) {
            window.location.href = `events/edit/wizard.php?id=${result.new_event_id}`;
          } else {
            // Ricarica la pagina per aggiornare la lista eventi
            setTimeout(() => location.reload(), 2000);
          }
        } else {
          alert('❌ Errore durante la duplicazione: ' + (result.error || 'Errore sconosciuto'));
          console.error('Dettagli errore:', result);
        }
      } catch (error) {
        console.error('Errore durante la duplicazione:', error);
        alert('❌ Errore durante la duplicazione dell\'evento');
      }
    }

    
    // Controlla se l'evento ha programmazioni esistenti e apre il modal appropriato
    async function checkAndOpenScheduleModal(eventId) {
      try {
        console.log('Checking if event has existing schedules:', eventId);
        
        const response = await fetch(`./api/get_event_schedule.php?event_id=${eventId}`);
        const result = await response.json();
        
        if (!response.ok || !result.success) {
          throw new Error(result.error || 'Errore nel controllo programmazioni');
        }
        
        if (result.event.is_scheduled && result.schedule) {
          // L'evento ha già programmazioni → apri in modalità edit
          console.log('Event has existing schedules, opening in edit mode');
          window.openScheduleModal(eventId, true, result.schedule);
        } else {
          // L'evento non ha programmazioni → apri modal vuoto per creare
          console.log('Event has no schedules, opening empty modal');
          window.openScheduleModal(eventId, false);
        }
        
      } catch (error) {
        console.error('Errore controllo programmazioni:', error);
        // In caso di errore, apri comunque il modal vuoto
        window.openScheduleModal(eventId, false);
      }
    }

    // Gestione Modal Programmazione - usa versione globale
    function openScheduleModal(eventId, isEditMode = false, existingSchedule = null, options = {}) {
      window.openScheduleModal(eventId, isEditMode, existingSchedule, options);
    }
    
    function closeScheduleModal() {
      window.closeScheduleModal();
    }
    
    function resetScheduleForm() {
      window.resetScheduleForm();
    }
    
    // Funzione per caricare dati esistenti nel form - usa versione globale
    function loadExistingSchedule(schedule, options = {}) {
      window.loadExistingSchedule(schedule, options);
    }
    
    // Funzione per aggiungere slot da dati esistenti - usa versione globale
    function addTimeSlotFromData(slotData, options = {}) {
      window.addTimeSlotFromData(slotData, options);
    }
    
    // Funzioni locali che chiamano versioni globali
    function editTimeSlot(slotDiv) {
      window.editTimeSlot(slotDiv);
    }
    
    function toggleSlotVisibility(slotDiv) {
      window.toggleSlotVisibility(slotDiv);
    }
    
    function updateSlotVisibilityUI(slotDiv, status) {
      window.updateSlotVisibilityUI(slotDiv, status);
    }
    
    function removeTimeSlotWithAPI(slotDiv) {
      window.removeTimeSlotWithAPI(slotDiv);
    }
    
    function checkEmptySlots() {
      window.checkEmptySlots();
    }
    
    function showSuccessMessage(message) {
      window.showSuccessMessage(message);
    }

    function loadEventLanguages(eventId) {
      // TODO: Caricare lingue dell'evento dal server
      // Per ora usa lingue di default
    }
    
    // Variabili globali per il popup slot (usa spazio dei nomi globale)
    window.currentSlotData = null;
    
    // Funzione per aprire il popup dettagli slot
    async function openSlotDetailsModal(overrideId) {
      try {
        console.log('Loading slot details:', overrideId);
        
        const response = await fetch(`./api/get_slot_details.php?override_id=${overrideId}`);
        const result = await response.json();
        
        if (!result.success) {
          throw new Error(result.error || 'Errore nel caricamento dettagli slot');
        }
        
        console.log('Slot details loaded:', result);
        window.currentSlotData = result.slot;
        
        // Popola i dati del modal
        document.getElementById('slot-event-title').textContent = result.slot.event_title;
        document.getElementById('slot-datetime').textContent = formatDateTime(result.slot.datetime);
        
        // Aggiorna statistiche
        document.getElementById('total-guests').textContent = result.statistics.total_guests;
        document.getElementById('confirmed-guests').textContent = result.statistics.confirmed_guests;
        document.getElementById('pending-guests').textContent = result.statistics.pending_guests;
        document.getElementById('available-seats').textContent = result.statistics.available_seats;
        
        // Popola tag e note
        document.getElementById('slot-tags').value = result.slot.tags || '';
        document.getElementById('slot-notes').value = result.slot.notes || '';
        
        // Aggiorna stato pulsanti
        updateSlotActionButtons(result.slot);
        
        // Popola lista prenotazioni
        populateBookingsList(result.bookings);
        
        // Imposta l'override_id nel modal per le funzioni di aggiornamento
        document.getElementById('slot-details-modal').dataset.overrideId = overrideId;
        
        // Mostra modal
        document.getElementById('slot-details-modal').classList.remove('hidden');
        
      } catch (error) {
        console.error('Errore apertura modal slot:', error);
        alert('Errore nel caricamento dei dettagli dello slot');
      }
    }
    

    

    
    // Funzione per ottenere l'ID evento corrente
    function getCurrentSlotEventId() {
      return window.currentSlotData ? window.currentSlotData.event_id : null;
    }
    

    

    
    // Funzione per attivare/disattivare accettazione real-time
    async function toggleRealtimeAcceptance() {
      if (!window.currentSlotData) {
        console.warn('[CAL][realtime] currentSlotData assente');
        return;
      }
      try {
        const newStatus = !window.currentSlotData.accepts_realtime;
        console.log('[CAL][realtime] click', {
          override_id: window.currentSlotData.id,
          before: window.currentSlotData.accepts_realtime,
          next: newStatus
        });

        const formData = new FormData();
        formData.append('override_id', window.currentSlotData.id);
        formData.append('accepts_realtime', newStatus);

        const req = { method: 'POST', body: formData };
        console.log('[CAL][realtime] request', './api/toggle_realtime_acceptance.php', req);
        const response = await fetch('./api/toggle_realtime_acceptance.php', req);
        console.log('[CAL][realtime] response status', response.status);
        const result = await response.json().catch(() => ({ success: false, error: 'JSON parse error' }));
        console.log('[CAL][realtime] response json', result);

        if (result.success) {
          window.currentSlotData.accepts_realtime = newStatus;
          updateSlotActionButtons(window.currentSlotData);
          showSuccessMessage(result.message);
        } else {
          alert('Errore: ' + (result.error || 'Errore sconosciuto'));
        }
      } catch (error) {
        console.error('[CAL][realtime] errore', error);
        alert('Errore di connessione');
      }
    }
    
    // Funzione per nascondere/mostrare da WineAround
    async function toggleSlotVisibility() {
      if (!window.currentSlotData) {
        console.warn('[CAL][visibility] currentSlotData assente');
        return;
      }
      try {
        const newStatus = !window.currentSlotData.is_visible;
        const statusValue = newStatus ? 'active' : 'hidden';
        const payload = { override_id: parseInt(window.currentSlotData.id), status: statusValue };
        console.log('[CAL][visibility] click', { before: window.currentSlotData.is_visible, next: newStatus, payload });

        const req = {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        };
        console.log('[CAL][visibility] request', './api/toggle_slot_visibility.php', req);
        const response = await fetch('./api/toggle_slot_visibility.php', req);
        console.log('[CAL][visibility] response status', response.status);
        const result = await response.json().catch(() => ({ success: false, error: 'JSON parse error' }));
        console.log('[CAL][visibility] response json', result);

        if (result.success) {
          window.currentSlotData.is_visible = (statusValue === 'active');
          updateSlotActionButtons(window.currentSlotData);
          showSuccessMessage(result.message);
          reloadCalendar();
        } else {
          alert('Errore: ' + (result.error || 'Errore sconosciuto'));
        }
      } catch (error) {
        console.error('[CAL][visibility] errore', error);
        alert('Errore di connessione');
      }
    }
    
    // Funzione per aprire modal inserimento prenotazione
    function openInsertBookingModal() {
      if (!window.currentSlotData) {
        console.warn('[CAL][insert] currentSlotData assente');
        return;
      }
      console.log('[CAL][insert] open modal', { override_id: window.currentSlotData.id });
      document.getElementById('insert-booking-override-id').value = window.currentSlotData.id;
      document.getElementById('insert-booking-form').reset();
      // Porta davanti il modal di inserimento
      const insertModal = document.getElementById('insert-booking-modal');
      const slotModal = document.getElementById('slot-details-modal');
      if (slotModal) slotModal.style.zIndex = '50';
      if (insertModal) {
        insertModal.style.zIndex = '70';
        insertModal.classList.remove('hidden');
      }
      // Pre-carica prezzi e condizioni evento
      preloadEventPrices(window.currentSlotData.event_id);
    }
    
    // Funzione per chiudere modal inserimento prenotazione
    function closeInsertBookingModal() {
      const insertModal = document.getElementById('insert-booking-modal');
      if (insertModal) insertModal.classList.add('hidden');
      // Ripristina z-index default
      const slotModal = document.getElementById('slot-details-modal');
      if (slotModal) slotModal.style.zIndex = '50';
    }
    
    // Funzione per inserire prenotazione
    async function insertBooking() {
      try {
        const form = document.getElementById('insert-booking-form');
        const formData = new FormData(form);
        // Passa anche il totale calcolato e prezzi per trasparenza (server ricalcola comunque)
        const totalAmount = form.dataset.totalAmount || '';
        if (totalAmount) formData.append('total_amount', totalAmount);
        
        const response = await fetch('./api/insert_booking.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          showSuccessMessage(result.message);
          closeInsertBookingModal();
          
          // Ricarica i dettagli dello slot per aggiornare statistiche e prenotazioni
          await openSlotDetailsModal(window.currentSlotData.id);
        } else {
          alert('Errore: ' + (result.error || 'Errore sconosciuto'));
        }
      } catch (error) {
        console.error('Errore inserimento prenotazione:', error);
        alert('Errore di connessione durante l\'inserimento');
      }
    }
    
    // Funzione per salvare tag e note
    async function saveSlotMetadata() {
      if (!currentSlotData) return;
      
      try {
        const tags = document.getElementById('slot-tags').value;
        const notes = document.getElementById('slot-notes').value;
        const notesEl = document.getElementById('slot-notes');
        const statusEl = document.getElementById('slot-notes-status');
        
        const formData = new FormData();
        formData.append('override_id', currentSlotData.id);
        formData.append('tags', tags);
        formData.append('notes', notes);
        
        const response = await fetch('./api/save_slot_metadata.php', {
          method: 'POST',
          body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
          // Feedback visivo sul campo note
          if (statusEl) {
            statusEl.textContent = 'Note salvate';
            statusEl.classList.remove('hidden');
          }
          if (notesEl) {
            const originalClasses = notesEl.className;
            notesEl.classList.remove('border-gray-300');
            notesEl.classList.add('border-green-500', 'ring-1', 'ring-green-300');
            setTimeout(() => {
              if (statusEl) statusEl.classList.add('hidden');
              notesEl.classList.remove('border-green-500', 'ring-1', 'ring-green-300');
              notesEl.classList.add('border-gray-300');
            }, 1500);
          }
        } else {
          alert('Errore: ' + (result.error || 'Errore sconosciuto'));
        }
      } catch (error) {
        console.error('Errore salvataggio metadati:', error);
        alert('Errore di connessione');
      }
    }
    
    // Event listener per salvare tag e note quando cambiano
    document.getElementById('slot-tags').addEventListener('blur', saveSlotMetadata);
    document.getElementById('slot-notes').addEventListener('blur', saveSlotMetadata);
    

    

    

    
    // Event listeners per il modal programmazione
    document.getElementById('close-modal').addEventListener('click', closeScheduleModal);
    document.getElementById('cancel-schedule').addEventListener('click', closeScheduleModal);
    
    // Event listeners per il modal dettagli slot
    document.getElementById('close-slot-details').addEventListener('click', closeSlotDetailsModal);
    
    // Funzione per chiudere modal dettagli slot
    function closeSlotDetailsModal() {
      document.getElementById('slot-details-modal').classList.add('hidden');
      window.currentSlotData = null;
    }
    
    // Chiudi modal dettagli slot cliccando fuori
    document.getElementById('slot-details-modal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeSlotDetailsModal();
      }
    });
    
    // Event listeners per il modal inserimento prenotazione
    document.getElementById('close-insert-booking').addEventListener('click', closeInsertBookingModal);
    document.getElementById('cancel-insert-booking').addEventListener('click', closeInsertBookingModal);
    
    // Chiudi modal inserimento prenotazione cliccando fuori
    document.getElementById('insert-booking-modal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeInsertBookingModal();
      }
    });
    
    // Autocomplete utente su email
    document.getElementById('insert-customer-email').addEventListener('blur', async function() {
      const email = this.value.trim();
      if (!email) return;
      try {
        const res = await fetch(`./api/get_user_by_email.php?email=${encodeURIComponent(email)}`);
        const data = await res.json();
        if (data.success && data.user) {
          if (data.user.first_name) document.getElementById('insert-customer-name').value = data.user.first_name;
          if (data.user.last_name) document.getElementById('insert-customer-surname').value = data.user.last_name;
          if (data.user.phone) document.getElementById('insert-customer-phone').value = data.user.phone;
          if (data.user.address) document.getElementById('insert-address').value = data.user.address;
          if (data.user.city) document.getElementById('insert-city').value = data.user.city;
          if (data.user.postal_code) document.getElementById('insert-postal-code').value = data.user.postal_code;
          if (data.user.country) document.getElementById('insert-country').value = data.user.country;
        }
      } catch (e) { console.warn('Autocomplete utente fallito', e); }
    });

    // Gestione form inserimento prenotazione
    document.getElementById('insert-booking-form').addEventListener('submit', function(e) {
      e.preventDefault();
      insertBooking();
    });
    
    // Event listeners per i bottoni azioni slot
    document.getElementById('slot-accept-realtime').addEventListener('click', async function() {
      console.log('[CAL][realtime] button clicked');
      await toggleRealtimeAcceptance();
      // Coerenza: ricarica i dettagli dello slot corrente e refresh eventi del calendario
      try {
        if (window.currentSlotData && window.currentSlotData.id) {
          await openSlotDetailsModal(window.currentSlotData.id);
        }
      } catch (e) { console.warn('[CAL][realtime] reload current slot failed', e); }
      try { reloadCalendar(); } catch (e) { console.warn('[CAL][realtime] reload calendar failed', e); }
    });
    
    document.getElementById('slot-hide-winearound').addEventListener('click', function() {
      console.log('[CAL][visibility] button clicked');
      toggleSlotVisibility();
    });
    
    document.getElementById('slot-insert-booking').addEventListener('click', function() {
      console.log('[CAL][insert] button clicked');
      openInsertBookingModal();
    });
    // RIMOSSI: listeners modifica/elimina evento dal popup slot

    // Autosave note/tags con debounce
    function debounce(fn, delay) {
      let t = null;
      return function(...args) {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), delay);
      };
    }
    const debouncedSave = debounce(saveSlotMetadata, 600);
    document.getElementById('slot-tags').addEventListener('input', debouncedSave);
    document.getElementById('slot-notes').addEventListener('input', debouncedSave);

    // Precarica prezzi/condizioni evento
    async function preloadEventPrices(eventId) {
      try {
        const res = await fetch(`./api/get_event_prices.php?event_id=${eventId}`);
        const data = await res.json();
        if (data.success) {
          // imposta prezzi evento (rispetta 0 come valore valido!)
          const base = data.event.price != null ? parseFloat(data.event.price) : 0;
          const teenRaw = (data.event.teen_price !== null && data.event.teen_price !== undefined) ? data.event.teen_price : null;
          const childRaw = (data.event.child_price !== null && data.event.child_price !== undefined) ? data.event.child_price : null;
          const babyRaw = (data.event.baby_price !== null && data.event.baby_price !== undefined) ? data.event.baby_price : null;
          window._eventPriceBase = base;
          window._eventPriceTeen = teenRaw !== null ? parseFloat(teenRaw) : null; // null => fallback a base
          window._eventPriceChild = childRaw !== null ? parseFloat(childRaw) : null; // null => fallback a 0
          window._eventPriceBaby = babyRaw !== null ? parseFloat(babyRaw) : null; // null => fallback a 0
          recalcTotalAmount();
        }
      } catch(e) { console.warn('preloadEventPrices failed', e); }
    }

    function recalcTotalAmount() {
      const adults = parseInt(document.getElementById('insert-adults').value || '0', 10);
      const teens = parseInt(document.getElementById('insert-teens').value || '0', 10);
      const children = parseInt(document.getElementById('insert-children').value || '0', 10);
      const babies = parseInt(document.getElementById('insert-babies').value || '0', 10);
      const base = window._eventPriceBase || 0;
      const teen = (window._eventPriceTeen === null) ? base : (window._eventPriceTeen || 0);
      const child = (window._eventPriceChild === null) ? 0 : (window._eventPriceChild || 0);
      const baby = (window._eventPriceBaby === null) ? 0 : (window._eventPriceBaby || 0);
      const total = (adults * base) + (teens * teen) + (children * child) + (babies * baby);
      // aggiorna campo ospiti totale coerente
      const guestsCount = adults + teens + children + babies; if (guestsCount > 0) document.getElementById('insert-guests-count').value = guestsCount;
      // mostra il totale (aggiungi badge in footer pulsante)
      const submitBtn = document.querySelector('#insert-booking-form button[type="submit"]');
      if (submitBtn) submitBtn.innerHTML = `<i class=\"fas fa-plus mr-2\"></i>Inserisci Prenotazione <span class=\"ml-2 text-xs bg-gray-100 text-gray-700 px-2 py-0.5 rounded\">€${total.toFixed(2)}</span>`;
      // salva su dataset per invio eventuale
      document.getElementById('insert-booking-form').dataset.totalAmount = String(total.toFixed(2));
    }

    ['insert-adults','insert-teens','insert-children','insert-babies'].forEach(id => {
      const el = document.getElementById(id); if (el) el.addEventListener('input', recalcTotalAmount);
    });
    
    // Tooltip help
    document.getElementById('help-tooltip-trigger').addEventListener('click', function() {
      const tooltip = document.getElementById('help-tooltip');
      tooltip.classList.toggle('hidden');
    });
    
    // Chiudi modal cliccando fuori
    document.getElementById('schedule-modal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeScheduleModal();
      }
    });
    
    // Toggle giorni della settimana
    document.querySelectorAll('.day-toggle').forEach(button => {
      button.addEventListener('click', function() {
        const isSelected = this.dataset.selected === 'true';
        this.dataset.selected = isSelected ? 'false' : 'true';
        
        // Aggiorna testo stato
        const statusSpan = this.querySelector('.day-status');
        if (isSelected) {
          statusSpan.textContent = 'Non attivo';
        } else {
          statusSpan.textContent = 'Attivo ✓';
        }
      });
    });
    
    // Aggiungi slot orario
    document.getElementById('add-time-slot').addEventListener('click', function() {
      const hour = document.getElementById('hour-select').value;
      const minute = document.getElementById('minute-select').value;
      const time = `${hour}:${minute}`;
      const capacity = document.getElementById('capacity-input').value || '10';
      
      // Controlla se lo slot esiste già
      const existing = document.querySelector(`[data-time="${time}"]`);
      if (existing) {
        alert('Questo orario è già stato aggiunto');
        return;
      }
      
      // Ottieni giorni selezionati
      const selectedDays = [];
      document.querySelectorAll('.day-toggle[data-selected="true"]').forEach(btn => {
        selectedDays.push({
          day: btn.dataset.day,
          duration: btn.closest('div').querySelector('.day-duration').value
        });
      });
      
      if (selectedDays.length === 0) {
        alert('Seleziona almeno un giorno della settimana');
        return;
      }
      
      // Crea slot
      addTimeSlot(time, selectedDays, capacity);
    });
    
    function addTimeSlot(time, days, capacity = '10') {
      const container = document.getElementById('time-slots-list');
      const noSlotsMessage = document.getElementById('no-slots-message');
      
      // Nascondi messaggio vuoto se presente
      if (noSlotsMessage) {
        noSlotsMessage.style.display = 'none';
      }
      
      const slotDiv = document.createElement('div');
      slotDiv.className = 'time-slot-item bg-white border border-gray-200 rounded-lg p-4 flex items-center justify-between';
      slotDiv.dataset.time = time;
      slotDiv.dataset.capacity = capacity;
      
      // IMPORTANTE: Salva i giorni specifici per questo slot
      slotDiv.dataset.days = JSON.stringify(days);
      
      const daysText = days.map(d => {
        const dayNames = {
          'mon': 'Lun', 'tue': 'Mar', 'wed': 'Mer', 'thu': 'Gio',
          'fri': 'Ven', 'sat': 'Sab', 'sun': 'Dom'
        };
        return `${dayNames[d.day]} (${d.duration}g)`;
      }).join(', ');
      
      slotDiv.innerHTML = `
        <div class="flex items-center gap-3 flex-1">
          <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
            <i class="fas fa-clock text-purple-600 text-sm"></i>
          </div>
          <div class="flex-1">
            <div class="font-medium text-gray-900">${time}</div>
            <div class="text-sm text-gray-600">${daysText}</div>
            <div class="text-xs text-gray-500">Capacità: ${capacity} persone</div>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <button type="button" class="edit-slot text-blue-600 hover:bg-blue-100 rounded-full w-8 h-8 flex items-center justify-center" title="Modifica orario">
            <i class="fas fa-edit text-sm"></i>
          </button>
          <button type="button" class="remove-slot text-red-600 hover:bg-red-100 rounded-full w-8 h-8 flex items-center justify-center" title="Rimuovi orario">
            <i class="fas fa-times text-sm"></i>
          </button>
        </div>
      `;
      
      // Event listeners per i bottoni
      const editBtn = slotDiv.querySelector('.edit-slot');
      const removeBtn = slotDiv.querySelector('.remove-slot');
      
      // Modifica slot
      editBtn.addEventListener('click', function() {
        editTimeSlot(slotDiv);
      });
      
      // Rimuovi slot
      removeBtn.addEventListener('click', function() {
        if (confirm('Sei sicuro di voler rimuovere questo orario?')) {
          slotDiv.remove();
          checkEmptySlots();
        }
      });
      
      container.appendChild(slotDiv);
    }
    
    window.removeTimeSlot = function(time) {
      const slot = document.querySelector(`[data-time="${time}"]`);
      if (slot) {
        slot.remove();
        
        // Mostra messaggio vuoto se non ci sono più slot
        const container = document.getElementById('time-slots-list');
        const remainingSlots = container.querySelectorAll('.time-slot-item');
        const noSlotsMessage = document.getElementById('no-slots-message');
        
        if (remainingSlots.length === 0 && noSlotsMessage) {
          noSlotsMessage.style.display = 'block';
        }
      }
    };
    
    // Salva programmazione
    document.getElementById('save-schedule').addEventListener('click', function() {
      const saveButton = this;
      const eventId = document.getElementById('schedule-event-id').value;
      const dateRange = document.getElementById('date-range-picker').value;
      const languages = document.getElementById('language-select').value;
      const bookingMode = document.querySelector('input[name="booking_mode"]:checked').value;
      
      // Raccogli tutti gli slot orari con i giorni salvati specifici
      const timeSlots = [];
      document.querySelectorAll('.time-slot-item').forEach(slot => {
        // Usa i giorni salvati specifici per questo slot
        const savedDays = JSON.parse(slot.dataset.days || '[]');
        const capacity = slot.dataset.capacity || '10';
        
        console.log(`Time slot ${slot.dataset.time} - Days:`, savedDays, `- Capacity:`, capacity);
        
        timeSlots.push({
          time: slot.dataset.time,
          days: savedDays,
          capacity: parseInt(capacity)
        });
      });
      
      if (!dateRange) {
        alert('Seleziona un range di date');
        return;
      }
      
      if (timeSlots.length === 0) {
        alert('Aggiungi almeno un orario');
        return;
      }
      
      // Debug: mostra il formato della data
      console.log('Date range dal picker:', dateRange);
      
      // Prepara dati
      const scheduleData = {
        event_id: parseInt(eventId),
        date_range: dateRange,
        languages: languages,
        booking_mode: bookingMode,
        time_slots: timeSlots
      };
      
      console.log('Dati inviati al server:', scheduleData);
      
      // Disabilita pulsante durante il salvataggio
      saveButton.disabled = true;
      saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Salvando...';
      
      // Invia al server
      saveEventSchedule(scheduleData)
        .then(response => {
          if (response.success) {
            // Successo: ricarica calendario e chiudi modal
            showSuccessMessage(`Programmazione salvata! ${response.inserted_slots} slot inseriti.`);
            reloadCalendar();
            closeScheduleModal();
          } else {
            throw new Error(response.error || 'Errore sconosciuto');
          }
        })
        .catch(error => {
          console.error('Errore salvataggio:', error);
          alert('Errore nel salvataggio: ' + error.message);
        })
        .finally(() => {
          // Riabilita pulsante
          saveButton.disabled = false;
          saveButton.innerHTML = '<i class="fas fa-plus mr-2"></i>Inserisci';
        });
    });
    
    // Funzione per salvare programmazione evento
    async function saveEventSchedule(scheduleData) {
      try {
        const response = await fetch('./api/schedule_event.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(scheduleData)
        });
        
        const result = await response.json();
        
        if (!response.ok) {
          throw new Error(result.error || 'Errore HTTP ' + response.status);
        }
        
        return result;
      } catch (error) {
        console.error('Errore API:', error);
        throw error;
      }
    }


    
    // Funzione per mostrare dettagli evento
    function showEventDetails(event) {
      alert(`Evento: ${event.title}\nData: ${event.date} ${event.time}\nPrenotazioni: ${event.booked}/${event.capacity}\nStato: ${event.status}`);
    }
    
    // Rimossa chiamata duplicata - gestita dal sistema navigazione
  });

  // ========================================
  // SISTEMA NAVIGAZIONE CALENDARIO
  // ========================================
  
  // Stato globale del calendario
  window.calendarState = {
    currentDate: new Date(),
    currentView: 'week', // today, day, week, month
    startDate: null,
    endDate: null,
    // Filtri attivi
    filters: {
      selectedEventIds: []
    },
    // Cache ultimo caricamento eventi e lista esperienze
    lastEventsByDate: null,
    availableExperiences: []
  };

  // Funzione per ricaricare il calendario - definita prima dell'uso
  function reloadCalendar() {
    loadCalendarEvents()
      .then(events => {
        // Salva in stato per ri-render con filtri senza fare refetch
        window.calendarState.lastEventsByDate = events;
        window.calendarState.availableExperiences = computeAvailableExperiences(events);
        renderCalendarEvents(events);
      })
      .catch(error => {
        console.error('Errore ricaricamento calendario:', error);
      });
  }

  // Funzione per caricare eventi dal server - definita prima dell'uso
  async function loadCalendarEvents() {
    try {
      const startDate = window.calendarState.startDate;
      const endDate = window.calendarState.endDate;
      const view = window.calendarState.currentView;
      
      if (!startDate || !endDate) {
        calculatePeriodDates();
      }
      
      const startStr = window.calendarState.startDate.toISOString().split('T')[0];
      const endStr = window.calendarState.endDate.toISOString().split('T')[0];
      
      console.log('Loading calendar events:', { startStr, endStr, view });
      
      // Passa eventuali filtri di esperienza all'API (lista di id separati da virgola)
      const selectedIds = (window.calendarState.filters && Array.isArray(window.calendarState.filters.selectedEventIds))
        ? window.calendarState.filters.selectedEventIds.join(',')
        : '';
      const filterParam = selectedIds ? `&event_ids=${encodeURIComponent(selectedIds)}` : '';
      const response = await fetch(`./api/calendar_events.php?start=${startStr}&end=${endStr}&view=${view}${filterParam}`);
      const result = await response.json();
      
      if (!response.ok) {
        throw new Error(result.error || 'Errore HTTP ' + response.status);
      }
      
      console.log('Calendar events loaded:', result);
      return result.events_by_date || {};
    } catch (error) {
      console.error('Errore caricamento eventi:', error);
      throw error;
    }
  }

  // Funzione per renderizzare eventi nel calendario - definita prima dell'uso
  function renderCalendarEvents(eventsData) {
    console.log('Rendering events:', eventsData);
    
    // Reset tutti i container eventi
    document.querySelectorAll('.events-container').forEach(container => {
      container.innerHTML = '';
    });
    
    // Reset eventi timeline se in vista timeline
    if (window.calendarState.currentView === 'timeline') {
      document.querySelectorAll('.timeline-event').forEach(event => {
        event.remove();
      });
    }
    
    // Se eventsData è già raggruppato per data (oggetto), usa direttamente
    // Se è un array, raggruppa per data
    let eventsByDate = {};
    
    if (Array.isArray(eventsData)) {
      // È un array, raggruppa per data
      eventsData.forEach(event => {
        const date = event.date;
        if (!eventsByDate[date]) {
          eventsByDate[date] = [];
        }
        eventsByDate[date].push(event);
      });
    } else if (eventsData && typeof eventsData === 'object') {
      // È già un oggetto raggruppato per data
      eventsByDate = eventsData;
    } else {
      console.warn('Eventi non nel formato atteso:', eventsData);
      return;
    }
    
    // Applica filtro esperienze se selezionato
    const selectedIds = (window.calendarState.filters && Array.isArray(window.calendarState.filters.selectedEventIds))
      ? window.calendarState.filters.selectedEventIds.map(String)
      : [];
    if (selectedIds.length > 0) {
      Object.keys(eventsByDate).forEach(date => {
        eventsByDate[date] = (eventsByDate[date] || []).filter(ev => selectedIds.includes(String(ev.event_id)));
      });
    }

    // Inserisci eventi nelle rispettive date
    Object.keys(eventsByDate).forEach(date => {
      // Per vista timeline, usa logica diversa
      if (window.calendarState.currentView === 'timeline') {
        renderTimelineEventsForDate(date, eventsByDate[date]);
        return;
      }
      
      const container = document.querySelector(`[data-date="${date}"] .events-container`);
      if (!container) return;
      
      eventsByDate[date].forEach(event => {
        const eventElement = document.createElement('div');
        eventElement.className = 'calendar-event bg-purple-100 border-l-4 border-purple-500 p-2 rounded-r text-xs cursor-pointer hover:bg-purple-200 transition-colors';
        eventElement.dataset.eventId = event.event_id;
        eventElement.dataset.date = event.date;
        eventElement.dataset.time = event.time;
        eventElement.dataset.overrideId = event.override_id || '';
        
        // Determina colore stato
        let statusColor = 'purple';
        let statusIcon = 'calendar';
        
        if (event.status === 'hidden') {
          statusColor = 'gray';
          statusIcon = 'eye-slash';
          eventElement.className = 'calendar-event bg-gray-100 border-l-4 border-gray-400 p-2 rounded-r text-xs cursor-pointer hover:bg-gray-200 transition-colors opacity-60';
        } else if (event.status === 'full') {
          statusColor = 'red';
          statusIcon = 'users';
          eventElement.className = 'calendar-event bg-red-100 border-l-4 border-red-500 p-2 rounded-r text-xs cursor-pointer hover:bg-red-200 transition-colors';
        } else if (event.booked > 0) {
          statusColor = 'green';
          statusIcon = 'check';
          eventElement.className = 'calendar-event bg-green-100 border-l-4 border-green-500 p-2 rounded-r text-xs cursor-pointer hover:bg-green-200 transition-colors';
        }
        
        eventElement.innerHTML = `
          <div class="flex items-center justify-between">
            <div class="min-w-0 flex-1">
              <div class="font-medium text-gray-900 truncate">${event.title}</div>
              <div class="text-gray-600">${event.time}</div>
              <div class="text-gray-500">${event.booked}/${event.capacity} prenotazioni</div>
            </div>
            <div class="flex-shrink-0 ml-2">
              <i class="fas fa-${statusIcon} text-${statusColor}-600"></i>
            </div>
          </div>
        `;
        
        // Aggiungi event listener per click su evento
        eventElement.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          const eventId = this.dataset.eventId;
          const date = this.dataset.date;
          const time = this.dataset.time;
          
          console.log('Clicked on calendar event:', {eventId, date, time});
          
          // Apri modal dettagli slot con prenotazioni
          window.openSlotDetailsModal(eventId, date, time);
        });
        
        container.appendChild(eventElement);
      });
    });
  }

  // ========================================
  // FUNZIONI GLOBALI PER MODAL DETTAGLI SLOT
  // ========================================
  
  // Funzione per aprire il modal dei dettagli slot
  window.openSlotDetailsModal = async function(eventId, date, time) {
    try {
      console.log('Loading slot details:', {eventId, date, time});
      
      // Prima trova l'override_id per questo evento/date/time
      const overrideResponse = await fetch(`./api/get_override_id.php?event_id=${eventId}&date=${date}&time=${time}`);
      const overrideResult = await overrideResponse.json();
      
      if (!overrideResult.success) {
        throw new Error('Override non trovato per questo slot');
      }
      
      const overrideId = overrideResult.override_id;
      
      // Ora carica i dettagli dello slot
      const response = await fetch(`./api/get_slot_details.php?override_id=${overrideId}`);
      const result = await response.json();
      
      if (!response.ok || !result.success) {
        throw new Error(result.error || 'Errore nel caricamento dei dettagli');
      }
      
      console.log('Slot details loaded:', result);
      
      // Imposta i dati globali per le funzioni del popup
      currentSlotData = result.slot;
      
      // Popola il modal con i dati
      populateSlotDetailsModal(result);
      
      // Mostra il modal
      const modal = document.getElementById('slot-details-modal');
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      
    } catch (error) {
      console.error('Errore caricamento dettagli slot:', error);
      alert('Errore nel caricamento dei dettagli: ' + error.message);
    }
  };
  
  // Funzione per popolare il modal con i dati
  function populateSlotDetailsModal(data) {
    // Header
    document.getElementById('slot-event-title').textContent = data.slot.event_title;
    document.getElementById('slot-datetime').textContent = formatDateTime(data.slot.datetime);
    
    // Statistiche
    document.getElementById('total-guests').textContent = data.statistics.total_guests;
    document.getElementById('confirmed-guests').textContent = data.statistics.confirmed_guests;
    document.getElementById('pending-guests').textContent = data.statistics.pending_guests;
    document.getElementById('available-seats').textContent = data.statistics.available_seats;
    
            // Popola note (tag non disponibili nella tabella attuale)
        document.getElementById('slot-notes').value = data.slot.notes || '';
        
        // Nascondi campo tag se non disponibile
        const tagsField = document.getElementById('slot-tags');
        if (tagsField) {
            tagsField.parentElement.style.display = 'none';
        }
    
    // Aggiorna stato pulsanti
    updateSlotActionButtons(data.slot);
    
    // Lista prenotazioni
    populateBookingsList(data.bookings);
  }
  
  // Funzione per chiudere modal dettagli slot (globale)
  window.closeSlotDetailsModal = function() {
    document.getElementById('slot-details-modal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    currentSlotData = null;
  };
    

  
  // Funzione per chiudere il modal dettagli slot
  window.closeSlotDetailsModal = function() {
    const modal = document.getElementById('slot-details-modal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
  };

  // ========================================
  // FUNZIONI GLOBALI PER MODAL PROGRAMMAZIONE
  // ========================================
  
  // Gestione Modal Programmazione - funzione globale
  window.openScheduleModal = function(eventId, isEditMode = false, existingSchedule = null, options = {}) {
    const modal = document.getElementById('schedule-modal');
    let eventTitle = '';
    
    // Ottieni titolo evento
    if (isEditMode && existingSchedule) {
      eventTitle = existingSchedule.event?.title || `Evento ${eventId}`;
    } else {
      // Cerca prima nell'elemento principale del sidebar (che ha data-event-title)
      const eventElement = document.querySelector(`.event-item[data-event-id="${eventId}"]`);
      eventTitle = eventElement ? eventElement.dataset.eventTitle : `Evento ${eventId}`;
    }
    
    // Imposta titolo e ID evento
    const modalTitle = document.getElementById('modal-event-title');
    modalTitle.textContent = eventTitle;
    modalTitle.style.color = isEditMode ? '#f59e0b' : '#8b5cf6'; // Giallo per edit, viola per nuovo
    
    document.getElementById('schedule-event-id').value = eventId;
    
    // Aggiorna titolo modal per indicare modalità
    const modalHeader = modal.querySelector('h2');
    modalHeader.innerHTML = `
      ${isEditMode ? 'Modifica programmazione' : 'Pianifica evento'}: 
      <span id="modal-event-title" style="color: ${isEditMode ? '#f59e0b' : '#8b5cf6'}">${eventTitle}</span>
    `;
    
    // Reset form prima di caricare dati
    window.resetScheduleForm();
    
    // Se modalità edit, carica configurazione esistente
    if (isEditMode && existingSchedule) {
      window.loadExistingSchedule(existingSchedule, options);
    }
    
    // Mostra modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Inizializza date picker se non già fatto
    if (!window.dateRangePicker) {
      window.dateRangePicker = flatpickr("#date-range-picker", {
        mode: "range",
        locale: "it",
        dateFormat: "d/m/Y",
        minDate: "today",
        maxDate: new Date().fp_incr(365), // 1 anno nel futuro
        placeholder: "Seleziona range di date...",
        onChange: function(selectedDates, dateStr, instance) {
          console.log('Flatpickr onChange - Selected dates:', selectedDates);
          console.log('Flatpickr onChange - Date string:', dateStr);
          
          // Forza formato corretto per il range
          if (selectedDates.length === 2) {
            const start = selectedDates[0];
            const end = selectedDates[1];
            const formatDate = (date) => {
              const day = String(date.getDate()).padStart(2, '0');
              const month = String(date.getMonth() + 1).padStart(2, '0');
              const year = date.getFullYear();
              return `${day}/${month}/${year}`;
            };
            
            const formattedRange = `${formatDate(start)} to ${formatDate(end)}`;
            console.log('Formatted range:', formattedRange);
            
            // Aggiorna il valore del campo
            document.getElementById('date-range-picker').value = formattedRange;
          }
        }
      });
    }
  };
  
  window.closeScheduleModal = function() {
    const modal = document.getElementById('schedule-modal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
    
    // Reset form
    window.resetScheduleForm();
  };
  
  window.resetScheduleForm = function() {
    document.getElementById('schedule-form').reset();
    document.getElementById('time-slots-list').innerHTML = '';
    
    // Reset giorni
    document.querySelectorAll('.day-toggle').forEach(btn => {
      btn.dataset.selected = 'false';
    });
  };
  
  // Funzione per caricare dati esistenti nel form - globale
  window.loadExistingSchedule = function(schedule, options = {}) {
    console.log('Loading existing schedule:', schedule);
    
    if (!schedule || !schedule.slots) {
      console.warn('Nessuno slot trovato nella configurazione');
      return;
    }
    
    // Carica configurazione base
    if (schedule.configuration) {
      const config = schedule.configuration;
      
      // Date range
      if (config.date_range) {
        document.getElementById('date-range-picker').value = config.date_range;
        if (window.dateRangePicker) {
          // Converte il range per Flatpickr
          const [start, end] = config.date_range.split(' to ');
          if (start && end) {
            const parseDate = (dateStr) => {
              const [day, month, year] = dateStr.split('/');
              return new Date(year, month - 1, day);
            };
            window.dateRangePicker.setDate([parseDate(start), parseDate(end)]);
          }
        }
      }
      
      // Lingue
      if (config.languages) {
        document.getElementById('language-select').value = config.languages;
      }
      
      // Modalità prenotazione
      if (config.booking_mode) {
        const radioButton = document.querySelector(`input[name="booking_mode"][value="${config.booking_mode}"]`);
        if (radioButton) {
          radioButton.checked = true;
        }
      }
    }
    
    // Carica slot orari esistenti
    const slotsContainer = document.getElementById('time-slots-list');
    const noSlotsMessage = document.getElementById('no-slots-message');
    
    slotsContainer.innerHTML = '';
    
    schedule.slots.forEach(slot => {
      window.addTimeSlotFromData(slot, options);
    });
    
    // Nasconde messaggio "nessuno slot" se ci sono slot
    if (schedule.slots.length > 0 && noSlotsMessage) {
      noSlotsMessage.style.display = 'none';
    }
  };
  
  // Funzione per aggiungere slot da dati esistenti - globale
  window.addTimeSlotFromData = function(slotData, options = {}) {
    const time = slotData.time;
    const days = slotData.days || [];
    const capacity = slotData.capacity || 10;
    const isHidden = slotData.status === 'hidden';
    const overrideId = slotData.override_id;
    
    const container = document.getElementById('time-slots-list');
    const slotDiv = document.createElement('div');
    slotDiv.className = `time-slot-item bg-white border border-gray-200 rounded-lg p-4 flex items-center justify-between ${isHidden ? 'opacity-50 bg-gray-50' : ''}`;
    slotDiv.dataset.time = time;
    slotDiv.dataset.days = JSON.stringify(days);
    slotDiv.dataset.capacity = capacity;
    slotDiv.dataset.overrideId = overrideId || '';
    slotDiv.dataset.status = isHidden ? 'hidden' : 'active';
    
    // Evidenzia se questo è lo slot cliccato
    const isFocused = options.focusTime && options.focusTime === time;
    if (isFocused) {
      slotDiv.classList.add('ring-2', 'ring-yellow-400', 'bg-yellow-50');
    }
    
    const daysText = days.map(d => {
      const dayNames = {
        'mon': 'Lun', 'tue': 'Mar', 'wed': 'Mer', 'thu': 'Gio',
        'fri': 'Ven', 'sat': 'Sab', 'sun': 'Dom'
      };
      return `${dayNames[d.day]} (${d.duration}g)`;
    }).join(', ');
    
    slotDiv.innerHTML = `
      <div class="flex items-center gap-3 flex-1">
        <div class="w-8 h-8 ${isHidden ? 'bg-gray-100' : 'bg-purple-100'} rounded-full flex items-center justify-center">
          <i class="fas fa-${isHidden ? 'eye-slash' : 'clock'} text-${isHidden ? 'gray' : 'purple'}-600 text-sm"></i>
        </div>
        <div class="flex-1">
          <div class="font-medium text-gray-900">${time}</div>
          <div class="text-sm text-gray-600">${daysText}</div>
          <div class="text-xs text-gray-500">Capacità: ${capacity} persone ${isHidden ? '(NASCOSTO)' : ''}</div>
        </div>
      </div>
      <div class="flex items-center gap-2">
        <button type="button" class="edit-slot text-blue-600 hover:bg-blue-100 rounded-full w-8 h-8 flex items-center justify-center" title="Modifica orario">
          <i class="fas fa-edit text-sm"></i>
        </button>
        <button type="button" class="toggle-visibility ${isHidden ? 'text-green-600' : 'text-orange-600'} hover:bg-${isHidden ? 'green' : 'orange'}-100 rounded-full w-8 h-8 flex items-center justify-center" title="${isHidden ? 'Mostra evento' : 'Nascondi evento'}">
          <i class="fas fa-${isHidden ? 'eye' : 'eye-slash'} text-sm"></i>
        </button>
        <button type="button" class="remove-slot text-red-600 hover:bg-red-100 rounded-full w-8 h-8 flex items-center justify-center" title="Rimuovi orario">
          <i class="fas fa-times text-sm"></i>
        </button>
      </div>
    `;
    
    // Event listeners per i bottoni
    const editBtn = slotDiv.querySelector('.edit-slot');
    const toggleBtn = slotDiv.querySelector('.toggle-visibility');
    const removeBtn = slotDiv.querySelector('.remove-slot');
    
    // Modifica slot
    editBtn.addEventListener('click', function() {
      window.editTimeSlot(slotDiv);
    });
    
    // Toggle visibilità
    toggleBtn.addEventListener('click', function() {
      window.toggleSlotVisibility(slotDiv);
    });
    
    // Rimuovi slot
    removeBtn.addEventListener('click', function() {
      if (confirm('Sei sicuro di voler rimuovere questo orario?\n\nQuesta azione eliminerà definitivamente lo slot dal calendario per tutto il periodo selezionato.')) {
        // Se abbiamo un overrideId singolo usiamo la rimozione estesa per sicurezza
        const dateRange = document.getElementById('date-range-picker').value;
        const eventId = parseInt(document.getElementById('schedule-event-id').value || '0');
        const time = slotDiv.dataset.time;
        if (dateRange && eventId && time) {
          fetch('./api/remove_slot.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              delete_all_for_time: true,
              event_id: eventId,
              time: time,
              date_range: dateRange
            })
          })
          .then(r => r.json())
          .then(result => {
            if (result.success) {
              slotDiv.remove();
              window.checkEmptySlots();
              window.showSuccessMessage('Orario rimosso per tutto il periodo selezionato');
              reloadCalendar();
            } else {
              throw new Error(result.error || 'Errore sconosciuto');
            }
          })
          .catch(err => {
            console.error('Errore rimozione slot:', err);
            alert('Errore nella rimozione: ' + err.message);
          });
        } else {
          window.removeTimeSlotWithAPI(slotDiv);
        }
      }
    });
    
    container.appendChild(slotDiv);
  };
  
  // Altre funzioni globali necessarie
  window.editTimeSlot = function(slotDiv) {
    const time = slotDiv.dataset.time;
    const days = JSON.parse(slotDiv.dataset.days || '[]');
    const capacity = slotDiv.dataset.capacity || '10';
    
    // Popola il form con i dati esistenti
    const [hour, minute] = time.split(':');
    document.getElementById('hour-select').value = hour;
    document.getElementById('minute-select').value = minute;
    document.getElementById('capacity-input').value = capacity;
    
    // Seleziona i giorni esistenti
    document.querySelectorAll('.day-toggle').forEach(btn => {
      btn.dataset.selected = 'false';
      btn.classList.remove('bg-purple-600', 'text-white');
      btn.classList.add('bg-white', 'text-purple-600');
    });
    
    days.forEach(dayData => {
      const dayBtn = document.querySelector(`[data-day="${dayData.day}"]`);
      if (dayBtn) {
        dayBtn.dataset.selected = 'true';
        dayBtn.classList.add('bg-purple-600', 'text-white');
        dayBtn.classList.remove('bg-white', 'text-purple-600');
      }
    });
    
    // Rimuovi lo slot temporaneamente (verrà ri-aggiunto quando si clicca "Aggiungi orario")
    slotDiv.remove();
    
    // Mostra messaggio vuoto se necessario
    const container = document.getElementById('time-slots-list');
    const noSlotsMessage = document.getElementById('no-slots-message');
    if (container.children.length === 0 && noSlotsMessage) {
      noSlotsMessage.style.display = 'block';
    }
    
    // Scroll alla sezione orari
    document.getElementById('hour-select').scrollIntoView({ behavior: 'smooth', block: 'center' });
    document.getElementById('hour-select').focus();
  };
  
  window.toggleSlotVisibility = function(slotDiv) {
    const overrideId = slotDiv.dataset.overrideId;
    const currentStatus = slotDiv.dataset.status;
    const newStatus = currentStatus === 'hidden' ? 'active' : 'hidden';
    
    if (!overrideId) {
      alert('Impossibile modificare la visibilità: slot non ancora salvato nel database');
      return;
    }
    
    // Chiama API per aggiornare stato
    fetch('./api/toggle_slot_visibility.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        override_id: parseInt(overrideId),
        status: newStatus
      })
    })
    .then(response => response.json())
    .then(result => {
      if (result.success) {
        // Aggiorna UI
        window.updateSlotVisibilityUI(slotDiv, newStatus);
        
        // Mostra messaggio di conferma
        const actionText = newStatus === 'hidden' ? 'nascosto' : 'reso visibile';
        window.showSuccessMessage(`Slot ${actionText} con successo`);
        
        // Ricarica calendario per mostrare cambiamenti
        reloadCalendar();
      } else {
        throw new Error(result.error || 'Errore sconosciuto');
      }
    })
    .catch(error => {
      console.error('Errore toggle visibilità:', error);
      alert('Errore nel modificare la visibilità: ' + error.message);
    });
  };
  
  window.updateSlotVisibilityUI = function(slotDiv, status) {
    const isHidden = status === 'hidden';
    const icon = slotDiv.querySelector('.toggle-visibility i');
    const toggleBtn = slotDiv.querySelector('.toggle-visibility');
    const statusText = slotDiv.querySelector('.text-xs');
    
    // Aggiorna dataset
    slotDiv.dataset.status = status;
    
    // Aggiorna stili
    if (isHidden) {
      slotDiv.classList.add('opacity-50', 'bg-gray-50');
      slotDiv.classList.remove('bg-white');
      toggleBtn.className = 'toggle-visibility text-green-600 hover:bg-green-100 rounded-full w-8 h-8 flex items-center justify-center';
      toggleBtn.title = 'Mostra evento';
      icon.className = 'fas fa-eye text-sm';
    } else {
      slotDiv.classList.remove('opacity-50', 'bg-gray-50');
      slotDiv.classList.add('bg-white');
      toggleBtn.className = 'toggle-visibility text-orange-600 hover:bg-orange-100 rounded-full w-8 h-8 flex items-center justify-center';
      toggleBtn.title = 'Nascondi evento';
      icon.className = 'fas fa-eye-slash text-sm';
    }
    
    // Aggiorna testo capacità
    if (statusText) {
      const capacity = slotDiv.dataset.capacity;
      statusText.textContent = `Capacità: ${capacity} persone ${isHidden ? '(NASCOSTO)' : ''}`;
    }
  };
  
  window.removeTimeSlotWithAPI = function(slotDiv) {
    const overrideId = slotDiv.dataset.overrideId;
    
    if (!overrideId) {
      // Slot non ancora salvato, rimuovi solo dall'UI
      slotDiv.remove();
      window.checkEmptySlots();
      return;
    }
    
    // Chiama API per eliminare dal database
    fetch('./api/remove_slot.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        override_id: parseInt(overrideId)
      })
    })
    .then(response => response.json())
    .then(result => {
      if (result.success) {
        // Rimuovi dall'UI
        slotDiv.remove();
        window.checkEmptySlots();
        
        window.showSuccessMessage('Slot rimosso con successo');
        
        // Ricarica calendario
        reloadCalendar();
      } else {
        throw new Error(result.error || 'Errore sconosciuto');
      }
    })
    .catch(error => {
      console.error('Errore rimozione slot:', error);
      alert('Errore nella rimozione: ' + error.message);
    });
  };
  
  window.checkEmptySlots = function() {
    const container = document.getElementById('time-slots-list');
    const noSlotsMessage = document.getElementById('no-slots-message');
    
    if (container.children.length === 0 && noSlotsMessage) {
      noSlotsMessage.style.display = 'block';
    }
  };
  
  window.showSuccessMessage = function(message) {
    const successDiv = document.createElement('div');
    successDiv.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50';
    successDiv.innerHTML = `
      <div class="flex items-center gap-2">
        <i class="fas fa-check-circle"></i>
        <span>${message}</span>
      </div>
    `;
    
    document.body.appendChild(successDiv);
    
    setTimeout(() => {
      successDiv.remove();
    }, 3000);
  };

  // Funzione per caricare configurazione esistente di un evento cliccato
  async function loadExistingEventConfiguration(eventId, date = null, time = null) {
    try {
      console.log('Loading existing configuration for event:', eventId);
      
      const response = await fetch(`./api/get_event_schedule.php?event_id=${eventId}`);
      const result = await response.json();
      
      if (!response.ok || !result.success) {
        throw new Error(result.error || 'Errore nel caricamento');
      }
      
      console.log('Loaded schedule:', result.schedule);
      
      // Apri modal in modalità edit con focus sulla data/ora specifica se fornita
      window.openScheduleModal(eventId, true, result.schedule, {focusDate: date, focusTime: time});
      
    } catch (error) {
      console.error('Errore caricamento configurazione:', error);
      alert('Errore nel caricamento della configurazione: ' + error.message);
    }
  }

  // Funzione per mostrare dettagli evento (per debug)
  function showEventDetails(event) {
    alert(`Evento: ${event.title}\nData: ${event.date} ${event.time}\nPrenotazioni: ${event.booked}/${event.capacity}\nStato: ${event.status}`);
  }

  // Inizializza sistema navigazione
  document.addEventListener('DOMContentLoaded', function() {
    initCalendarNavigation();
  });

  function initCalendarNavigation() {
    // Event listeners per i pulsanti vista
    document.querySelectorAll('.view-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const view = this.dataset.view;
        changeCalendarView(view);
      });
    });

    // Event listeners per navigazione
    document.getElementById('prev-period').addEventListener('click', () => navigatePeriod(-1));
    document.getElementById('next-period').addEventListener('click', () => navigatePeriod(1));
    
    // Inizializza i pulsanti della toolbar
    initToolbarButtons();

    // Imposta vista iniziale
    changeCalendarView('week');
  }
  
  // Funzione per inizializzare i pulsanti della toolbar
  function initToolbarButtons() {
    console.log('Inizializzazione toolbar buttons');
    
    // Trova tutti i pulsanti della toolbar con attributo aria-label
    const toolbarButtons = document.querySelectorAll('[aria-label^="Icon"]');
    console.log('Trovati toolbar buttons:', toolbarButtons.length);
    
    // Per ogni pulsante, aggiungi il gestore eventi
    toolbarButtons.forEach(button => {
      const action = button.getAttribute('aria-label');
      
      // Rimuovi eventuali handler esistenti
      button.removeEventListener('click', handleToolbarClick);
      
      // Aggiungi il nuovo handler
      button.addEventListener('click', handleToolbarClick);
      
      console.log('Event listener aggiunto a:', action);
    });
  }
  
  // Funzione per gestire il click sui pulsanti della toolbar
  function handleToolbarClick(event) {
    const button = event.currentTarget;
    const action = button.getAttribute('aria-label');
    
    console.log('Toolbar action:', action);
    
    // Gestione delle diverse azioni della toolbar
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
        showFiltersPopover(button);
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
  
  // Funzione per mostrare il selettore mese/anno del calendario
  function showViewSelector(buttonElement) {
    // Debug per verificare che la funzione venga chiamata
    console.log('showMonthYearSelector chiamata', buttonElement);
    
    // Rimuovi eventuali popover precedenti
    const existingPopover = document.getElementById('date-selector-popover');
    if (existingPopover) {
      existingPopover.remove();
      return; // Se era già aperto, lo chiudiamo semplicemente
    }
    
    // Ottieni la posizione del pulsante
    const buttonRect = buttonElement.getBoundingClientRect();
    console.log('Posizione pulsante:', buttonRect);
    
    // Crea il popover
    const popover = document.createElement('div');
    popover.id = 'date-selector-popover';
    popover.className = 'fixed bg-white shadow-lg rounded-lg border-2 border-gray-300 z-[999]';
    
    // Imposta la posizione
    popover.style.top = (buttonRect.bottom + window.scrollY + 5) + 'px';
    popover.style.left = (buttonRect.left + window.scrollX) + 'px';
    
    // Contenuto popover con solo selettore mese/anno
    popover.innerHTML = `
      <div class="p-4 bg-white rounded-lg shadow-lg" style="min-width: 280px;">
        <div class="flex justify-between items-center mb-3">
          <h3 class="text-[#4a3a5a] font-bold text-sm">Seleziona Mese e Anno</h3>
        </div>
        
        <div id="month-year-container" class="mb-4">
          <div id="month-year-picker"></div>
        </div>
        
        <div class="flex justify-between pt-2 border-t border-gray-200">
          <div class="flex space-x-2">
            <button id="go-today" class="px-3 py-1.5 bg-[#9a8db0] text-white text-xs rounded hover:bg-[#5a406f]">
              <i class="fas fa-calendar-day mr-1"></i> Oggi
            </button>
          </div>
          
          <div class="flex space-x-2">
            <button id="cancel-date" class="px-3 py-1.5 border border-gray-300 text-[#4a3a5a] text-xs rounded hover:bg-gray-100">
              Annulla
            </button>
            <button id="apply-date" class="px-3 py-1.5 bg-[#5a406f] text-white text-xs rounded hover:bg-[#4a3a5a]">
              Vai
            </button>
          </div>
        </div>
      </div>
    `;
    
    // Aggiungi il popover al body
    document.body.appendChild(popover);
    
    // Evita che i click all'interno del popover propaghino fino al document
    // e facciano scattare il listener di chiusura globale
    popover.addEventListener('click', function(e) {
      e.stopPropagation();
    });
    
    let selectedDate = null;
    
    // Ottieni la data corrente dal calendario
    const currentDate = window.calendarState && window.calendarState.currentDate 
      ? new Date(window.calendarState.currentDate) 
      : new Date();
    
    // Crea direttamente un selettore di mese/anno
    const monthYearPicker = createMonthYearPicker('month-year-picker', currentDate, (date) => {
      selectedDate = date;
      console.log('Mese/anno selezionato:', date);
    });
    
    // Gestione dei pulsanti
    document.getElementById('go-today').addEventListener('click', function() {
      popover.remove();
      
      // Vai alla data odierna
      const today = new Date();
      navigateToMonthYear(today);
    });
    
    document.getElementById('cancel-date').addEventListener('click', function() {
      popover.remove();
    });
    
    document.getElementById('apply-date').addEventListener('click', function() {
      if (selectedDate) {
        popover.remove();
        navigateToMonthYear(selectedDate);
      } else {
        // Se non è stato selezionato un mese, usa il mese/anno corrente visualizzato
        popover.remove();
        navigateToMonthYear(monthYearPicker.currentDate);
      }
    });
    
    // Chiudi popover quando si clicca altrove
    setTimeout(() => {
      const closePopoverHandler = function(e) {
        // Usa composedPath per gestire correttamente i casi in cui il contenuto
        // del popover viene rerenderizzato (il target originale può essere rimosso)
        const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
        const clickInside = popover.contains(e.target) || (Array.isArray(path) && path.includes(popover));
        
        if (!clickInside && e.target !== buttonElement) {
          popover.remove();
          document.removeEventListener('click', closePopoverHandler);
        }
      };
      
      document.addEventListener('click', closePopoverHandler);
    }, 100); // Piccolo ritardo per evitare che il click corrente chiuda immediatamente il popover
  }

  // ==============================
  // POPUP FILTRI ESPERIENZE
  // ==============================
  function computeAvailableExperiences(eventsByDate) {
    const map = new Map();
    if (!eventsByDate || typeof eventsByDate !== 'object') return [];
    Object.keys(eventsByDate).forEach(date => {
      (eventsByDate[date] || []).forEach(ev => {
        if (!map.has(ev.event_id)) {
          map.set(ev.event_id, { id: String(ev.event_id), title: ev.title });
        }
      });
    });
    // Ordina per titolo
    return Array.from(map.values()).sort((a, b) => a.title.localeCompare(b.title));
  }

  function showFiltersPopover(buttonElement) {
    // Se esiste già, toggla/chiudi
    const existing = document.getElementById('filters-popover');
    if (existing) { existing.remove(); return; }

    const rect = buttonElement.getBoundingClientRect();
    const pop = document.createElement('div');
    pop.id = 'filters-popover';
    pop.className = 'fixed bg-white shadow-lg rounded-lg border-2 border-gray-300 z-[999]';
    pop.style.top = (rect.bottom + window.scrollY + 5) + 'px';
    pop.style.left = (rect.left + window.scrollX) + 'px';

    const experiences = window.calendarState.availableExperiences || [];
    const selected = new Set((window.calendarState.filters?.selectedEventIds || []).map(String));

    const itemsHtml = experiences.length === 0
      ? '<div class="text-xs text-gray-500">Nessuna esperienza nel periodo corrente</div>'
      : experiences.map(exp => `
          <label class="flex items-center gap-2 text-sm py-1">
            <input type="checkbox" class="exp-filter" value="${exp.id}" ${selected.has(String(exp.id)) ? 'checked' : ''} />
            <span>${exp.title}</span>
          </label>
        `).join('');

    pop.innerHTML = `
      <div class="p-4 bg-white rounded-lg shadow-lg" style="min-width: 280px; max-height: 320px; overflow:auto;">
        <div class="mb-2 font-bold text-[#4a3a5a] text-sm">Filtra per Esperienza</div>
        <div class="space-y-1 mb-3">${itemsHtml}</div>
        <div class="flex justify-between pt-2 border-t border-gray-200">
          <button id="clear-filters" class="px-3 py-1.5 border border-gray-300 text-[#4a3a5a] text-xs rounded hover:bg-gray-100">Pulisci</button>
          <div class="flex gap-2">
            <button id="cancel-filters" class="px-3 py-1.5 border border-gray-300 text-[#4a3a5a] text-xs rounded hover:bg-gray-100">Annulla</button>
            <button id="apply-filters" class="px-3 py-1.5 bg-[#5a406f] text-white text-xs rounded hover:bg-[#4a3a5a]">Applica</button>
          </div>
        </div>
      </div>
    `;

    document.body.appendChild(pop);
    pop.addEventListener('click', e => e.stopPropagation());

    document.getElementById('clear-filters').addEventListener('click', function() {
      document.querySelectorAll('#filters-popover .exp-filter').forEach(cb => { cb.checked = false; });
    });

    document.getElementById('cancel-filters').addEventListener('click', function() {
      pop.remove();
    });

    document.getElementById('apply-filters').addEventListener('click', function() {
      const selectedIds = Array.from(document.querySelectorAll('#filters-popover .exp-filter:checked')).map(cb => cb.value);
      window.calendarState.filters.selectedEventIds = selectedIds;
      pop.remove();
      // Ri-render senza refetch usando la cache, poi eventualmente ricarica per sicurezza
      if (window.calendarState.lastEventsByDate) {
        renderCalendarEvents(window.calendarState.lastEventsByDate);
      }
      // Manteniamo coerenti anche gli eventi lato server (query filtrata)
      reloadCalendar();
    });

    // Chiusura al click esterno
    setTimeout(() => {
      const closeHandler = function(e) {
        const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
        const inside = pop.contains(e.target) || (Array.isArray(path) && path.includes(pop));
        if (!inside && e.target !== buttonElement) {
          pop.remove();
          document.removeEventListener('click', closeHandler);
        }
      };
      document.addEventListener('click', closeHandler);
    }, 100);
  }
  
  // Funzione di navigazione al mese/anno selezionato
  function navigateToMonthYear(date) {
    // Imposta il primo giorno del mese come data corrente
    const firstDayOfMonth = new Date(date.getFullYear(), date.getMonth(), 1);
    window.calendarState.currentDate = firstDayOfMonth;
    window.calendarState.startDate = null; // Resetta così viene ricalcolata
    window.calendarState.endDate = null; // Resetta così viene ricalcolata
    
    // Ricalcola le date e aggiorna immediatamente la UI
    calculatePeriodDates();
    updatePeriodTitle();
    updateCalendarGrid();
    reloadCalendar();
    
    // Mostra notifica di successo
    showNotification(`Calendario aggiornato: ${date.toLocaleDateString('it-IT', {month: 'long', year: 'numeric'})}`, 'success');
  }
  
  // Funzione per creare un selettore personalizzato di mese/anno
  function createMonthYearPicker(containerId, defaultDate, onChangeCallback) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    // Stato interno del picker
    const picker = {
      currentDate: defaultDate || new Date(),
      onChangeCallback: onChangeCallback || function() {},
      months: ['Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre']
    };
    
    // Funzione di rendering
    function render() {
      // Crea struttura HTML
      container.innerHTML = `
        <div class="month-year-picker">
          <div class="flex justify-between items-center mb-3 px-1">
            <button id="${containerId}-prev-year" class="text-lg text-[#5a406f] hover:text-[#4a3a5a]">«</button>
            <span id="${containerId}-year" class="font-bold text-[#4a3a5a]">${picker.currentDate.getFullYear()}</span>
            <button id="${containerId}-next-year" class="text-lg text-[#5a406f] hover:text-[#4a3a5a]">»</button>
          </div>
          <div class="grid grid-cols-3 gap-2" id="${containerId}-months"></div>
        </div>
      `;
      
      // Aggiungi i mesi
      const monthsContainer = document.getElementById(`${containerId}-months`);
      picker.months.forEach((month, index) => {
        const monthBtn = document.createElement('button');
        monthBtn.type = 'button';
        monthBtn.className = `text-xs py-2 rounded-md ${
          index === picker.currentDate.getMonth() 
          ? 'bg-[#f7d86a] text-[#4a3a5a] font-bold' 
          : 'bg-gray-100 text-[#4a3a5a] hover:bg-gray-200'
        }`;
        monthBtn.textContent = month.substring(0, 3);
        monthBtn.dataset.month = index;
        
        monthBtn.addEventListener('click', () => {
          const newDate = new Date(picker.currentDate);
          newDate.setMonth(index);
          picker.currentDate = newDate;
          picker.onChangeCallback(newDate);
          render(); // Aggiorna la UI
        });
        
        monthsContainer.appendChild(monthBtn);
      });
      
      // Aggiungi event listeners per i pulsanti anno
      document.getElementById(`${containerId}-prev-year`).addEventListener('click', () => {
        const newDate = new Date(picker.currentDate);
        newDate.setFullYear(picker.currentDate.getFullYear() - 1);
        picker.currentDate = newDate;
        picker.onChangeCallback(newDate);
        render(); // Aggiorna la UI
      });
      
      document.getElementById(`${containerId}-next-year`).addEventListener('click', () => {
        const newDate = new Date(picker.currentDate);
        newDate.setFullYear(picker.currentDate.getFullYear() + 1);
        picker.currentDate = newDate;
        picker.onChangeCallback(newDate);
        render(); // Aggiorna la UI
      });
    }
    
    // Inizializza il picker
    render();
    
    // Ritorna l'oggetto picker per accedervi dall'esterno
    return picker;
  }
  
  // Funzione per aggiornare i dati del calendario
  function refreshCalendar() {
    // Trova il pulsante refresh e aggiungi animazione
    const refreshButton = document.querySelector('[aria-label="Icon 7"]');
    let originalContent = '';
    
    if (refreshButton) {
      // Salva l'HTML originale
      originalContent = refreshButton.innerHTML;
      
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
    
    // Ricarica i dati del calendario mantenendo la visualizzazione corrente
    loadCalendarEvents().then(() => {
      // Rimuovi l'indicatore di caricamento dopo che i dati sono stati caricati
      const indicator = document.getElementById('calendar-loading');
      if (indicator) {
        indicator.remove();
      }
      
      // Ripristina il pulsante refresh
      if (refreshButton && originalContent) {
        refreshButton.innerHTML = originalContent;
        refreshButton.disabled = false;
      }
      
      // Mostra notifica di successo
      showNotification('Calendario aggiornato con successo!', 'success');
    }).catch(error => {
      console.error('Errore durante l\'aggiornamento del calendario:', error);
      
      // Rimuovi l'indicatore di caricamento in caso di errore
      const indicator = document.getElementById('calendar-loading');
      if (indicator) {
        indicator.remove();
      }
      
      // Ripristina il pulsante refresh anche in caso di errore
      if (refreshButton && originalContent) {
        refreshButton.innerHTML = originalContent;
        refreshButton.disabled = false;
      }
      
      // Mostra notifica di errore
      showNotification('Errore durante l\'aggiornamento del calendario', 'error');
    });
  }
  
  // Funzione per mostrare notifiche
  function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-6 py-3 rounded shadow-lg z-[1000] ${
      type === 'success' ? 'bg-green-500 text-white' : 
      type === 'error' ? 'bg-red-500 text-white' : 
      'bg-blue-500 text-white'
    }`;
    
    notification.textContent = message;
    notification.style.animation = 'slideIn 0.3s ease-out forwards';
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
      notification.style.animation = 'slideOut 0.3s ease-in forwards';
      setTimeout(() => notification.remove(), 300);
    }, 3000);
  }

  function changeCalendarView(view) {
    // Salva vista precedente per la logica timeline
    window.calendarState.previousView = window.calendarState.currentView;
    
    // Aggiorna stato
    window.calendarState.currentView = view;
    
    // Aggiorna UI pulsanti
    document.querySelectorAll('.view-btn').forEach(btn => {
      btn.classList.remove('bg-[#f7d86a]');
      btn.classList.add('bg-white', 'border', 'border-[#4a3a5a]');
    });
    
    const activeBtn = document.querySelector(`[data-view="${view}"]`);
    if (activeBtn) {
      activeBtn.classList.add('bg-[#f7d86a]');
      activeBtn.classList.remove('bg-white', 'border', 'border-[#4a3a5a]');
    }

    // Calcola periodo basato sulla vista
    calculatePeriodDates();
    
    // Aggiorna interfaccia
    updatePeriodTitle();
    updateCalendarGrid();
    
    // Ricarica eventi per il nuovo periodo
    reloadCalendar();
  }

  function calculatePeriodDates() {
    const currentDate = window.calendarState.currentDate;
    const view = window.calendarState.currentView;
    
    switch (view) {
      case 'today':
        window.calendarState.startDate = new Date(currentDate);
        window.calendarState.endDate = new Date(currentDate);
        break;
        
      case 'day':
        window.calendarState.startDate = new Date(currentDate);
        window.calendarState.endDate = new Date(currentDate);
        break;
        
      case 'week':
        // Settimana: da lunedì a domenica
        const startOfWeek = new Date(currentDate);
        const day = startOfWeek.getDay();
        const diff = startOfWeek.getDate() - day + (day === 0 ? -6 : 1); // Lunedì
        startOfWeek.setDate(diff);
        
        const endOfWeek = new Date(startOfWeek);
        endOfWeek.setDate(startOfWeek.getDate() + 6); // Domenica
        
        window.calendarState.startDate = startOfWeek;
        window.calendarState.endDate = endOfWeek;
        break;
        
      case 'month':
        // Mese: primo e ultimo giorno del mese
        const startOfMonth = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1);
        const endOfMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0);
        
        window.calendarState.startDate = startOfMonth;
        window.calendarState.endDate = endOfMonth;
        break;
        
      case 'timeline':
        // Vista timeline: usa la stessa logica della vista corrente ma con rendering diverso
        // Se era in vista giorno/today, mantieni giorno
        // Se era in vista settimana, mantieni settimana
        // Se era in vista mese, passa a settimana
        const previousView = window.calendarState.previousView || 'week';
        if (previousView === 'month') {
          // Da mese passa a settimana
          const tlStartOfWeek = new Date(currentDate);
          const tlDay = tlStartOfWeek.getDay();
          const tlDiff = tlStartOfWeek.getDate() - tlDay + (tlDay === 0 ? -6 : 1);
          tlStartOfWeek.setDate(tlDiff);
          
          const tlEndOfWeek = new Date(tlStartOfWeek);
          tlEndOfWeek.setDate(tlStartOfWeek.getDate() + 6);
          
          window.calendarState.startDate = tlStartOfWeek;
          window.calendarState.endDate = tlEndOfWeek;
          window.calendarState.timelineMode = 'week';
        } else if (previousView === 'today' || previousView === 'day') {
          // Mantieni vista giorno
          window.calendarState.startDate = new Date(currentDate);
          window.calendarState.endDate = new Date(currentDate);
          window.calendarState.timelineMode = 'day';
        } else {
          // Default: vista settimana
          const tlStartOfWeek2 = new Date(currentDate);
          const tlDay2 = tlStartOfWeek2.getDay();
          const tlDiff2 = tlStartOfWeek2.getDate() - tlDay2 + (tlDay2 === 0 ? -6 : 1);
          tlStartOfWeek2.setDate(tlDiff2);
          
          const tlEndOfWeek2 = new Date(tlStartOfWeek2);
          tlEndOfWeek2.setDate(tlStartOfWeek2.getDate() + 6);
          
          window.calendarState.startDate = tlStartOfWeek2;
          window.calendarState.endDate = tlEndOfWeek2;
          window.calendarState.timelineMode = 'week';
        }
        break;
    }
  }

  function navigatePeriod(direction) {
    const view = window.calendarState.currentView;
    const currentDate = window.calendarState.currentDate;
    
    switch (view) {
      case 'today':
      case 'day':
        currentDate.setDate(currentDate.getDate() + direction);
        break;
        
      case 'week':
        currentDate.setDate(currentDate.getDate() + (direction * 7));
        break;
        
      case 'month':
        currentDate.setMonth(currentDate.getMonth() + direction);
        break;
        
      case 'timeline':
        // Navigazione basata sulla modalità timeline (giorno o settimana)
        const timelineMode = window.calendarState.timelineMode || 'week';
        if (timelineMode === 'day') {
          currentDate.setDate(currentDate.getDate() + direction);
        } else {
          currentDate.setDate(currentDate.getDate() + (direction * 7));
        }
        break;
    }
    
    // Ricalcola periodo e aggiorna
    calculatePeriodDates();
    updatePeriodTitle();
    updateCalendarGrid();
    reloadCalendar();
  }

  function updatePeriodTitle() {
    const startDate = window.calendarState.startDate;
    const endDate = window.calendarState.endDate;
    const view = window.calendarState.currentView;
    
    let title = '';
    
    // Nomi mesi in italiano
    const monthNames = [
      'GEN', 'FEB', 'MAR', 'APR', 'MAG', 'GIU',
      'LUG', 'AGO', 'SET', 'OTT', 'NOV', 'DIC'
    ];
    
    switch (view) {
      case 'today':
        title = `OGGI - ${startDate.getDate()} ${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
        break;
        
      case 'day':
        title = `${startDate.getDate()} ${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
        break;
        
      case 'week':
        if (startDate.getMonth() === endDate.getMonth()) {
          // Stessa settimana
          title = `${startDate.getDate()} – ${endDate.getDate()} ${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
        } else {
          // Settimana a cavallo di due mesi
          title = `${startDate.getDate()} ${monthNames[startDate.getMonth()]} – ${endDate.getDate()} ${monthNames[endDate.getMonth()]} ${startDate.getFullYear()}`;
        }
        break;
        
      case 'month':
        title = `${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
        break;
        
      case 'timeline':
        const timelineMode = window.calendarState.timelineMode || 'week';
        if (timelineMode === 'day') {
          title = `🕒 TIMELINE - ${startDate.getDate()} ${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
        } else {
          if (startDate.getMonth() === endDate.getMonth()) {
            title = `🕒 TIMELINE - ${startDate.getDate()} – ${endDate.getDate()} ${monthNames[startDate.getMonth()]} ${startDate.getFullYear()}`;
          } else {
            title = `🕒 TIMELINE - ${startDate.getDate()} ${monthNames[startDate.getMonth()]} – ${endDate.getDate()} ${monthNames[endDate.getMonth()]} ${startDate.getFullYear()}`;
          }
        }
        break;
    }
    
    document.getElementById('period-title').textContent = title;
  }

  function updateCalendarGrid() {
    const view = window.calendarState.currentView;
    const calendarGrid = document.getElementById('calendar-grid');
    
    // Rimuovi contenuto esistente
    calendarGrid.innerHTML = '';
    
    switch (view) {
      case 'today':
      case 'day':
        createDayGrid(calendarGrid);
        break;
        
      case 'week':
        createWeekGrid(calendarGrid);
        break;
        
      case 'month':
        createMonthGrid(calendarGrid);
        break;
        
      case 'timeline':
        createTimelineGrid(calendarGrid);
        break;
    }
  }

  function createDayGrid(container) {
    const currentDate = window.calendarState.startDate;
    const dayNames = ['Dom', 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab'];
    
    container.className = 'border border-[#5a406f] day-view';
    container.innerHTML = `
      <div class="bg-[#6b507f] text-white p-4 text-center">
        <h3 class="text-lg font-semibold">
          ${dayNames[currentDate.getDay()]} ${currentDate.getDate()}/${currentDate.getMonth() + 1}/${currentDate.getFullYear()}
        </h3>
      </div>
      <div class="min-h-[400px] p-4" data-date="${currentDate.toISOString().split('T')[0]}">
        <div class="events-container space-y-2">
          <!-- Eventi del giorno verranno inseriti qui -->
        </div>
      </div>
    `;
  }

  function createWeekGrid(container) {
    container.className = 'grid grid-cols-7 gap-1 border border-[#5a406f]';
    
    const daysOfWeek = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'];
    const startDate = window.calendarState.startDate;
    
    daysOfWeek.forEach((dayName, index) => {
      const dayDate = new Date(startDate);
      dayDate.setDate(startDate.getDate() + index);
      const dateStr = dayDate.toISOString().split('T')[0];
      
      const dayColumn = document.createElement('div');
      dayColumn.className = 'day-column min-h-[200px] border-r border-b border-[#5a406f] p-2';
      dayColumn.dataset.date = dateStr;
      
      // Evidenzia oggi
      const today = new Date();
      const isToday = dayDate.toDateString() === today.toDateString();
      
      dayColumn.innerHTML = `
        <div class="font-semibold text-sm text-[#5a406f] mb-2 ${isToday ? 'bg-[#f7d86a] text-[#4a3a5a] px-2 py-1 rounded' : ''}">
          ${dayName} ${dayDate.getDate()}/${dayDate.getMonth() + 1}
        </div>
        <div class="events-container space-y-1">
          <!-- Eventi del giorno -->
        </div>
      `;
      
      container.appendChild(dayColumn);
    });
  }

  function createMonthGrid(container) {
    const startDate = window.calendarState.startDate;
    const endDate = window.calendarState.endDate;
    
    container.className = 'grid grid-cols-7 gap-1 border border-[#5a406f] month-view';
    
    // Header giorni settimana
    const weekDays = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'];
    weekDays.forEach(day => {
      const header = document.createElement('div');
      header.className = 'bg-[#6b507f] text-white text-center py-2 text-sm font-semibold';
      header.textContent = day;
      container.appendChild(header);
    });
    
    // Calcola primo giorno del mese (lunedì = 0)
    const firstDay = new Date(startDate);
    const firstDayOfWeek = (firstDay.getDay() + 6) % 7; // Converti domenica=0 a lunedì=0
    
    // Giorni del mese precedente (se necessario)
    for (let i = 0; i < firstDayOfWeek; i++) {
      const emptyDay = document.createElement('div');
      emptyDay.className = 'min-h-[100px] border border-gray-200 bg-gray-50';
      container.appendChild(emptyDay);
    }
    
    // Giorni del mese corrente
    const daysInMonth = endDate.getDate();
    for (let day = 1; day <= daysInMonth; day++) {
      const dayDate = new Date(startDate.getFullYear(), startDate.getMonth(), day);
      const dateStr = dayDate.toISOString().split('T')[0];
      
      const dayCell = document.createElement('div');
      dayCell.className = 'day-column min-h-[100px] border border-[#5a406f] p-1';
      dayCell.dataset.date = dateStr;
      
      // Evidenzia oggi
      const today = new Date();
      const isToday = dayDate.toDateString() === today.toDateString();
      
      dayCell.innerHTML = `
        <div class="text-sm font-semibold mb-1 ${isToday ? 'bg-[#f7d86a] text-[#4a3a5a] px-1 rounded text-center' : 'text-[#4a3a5a]'}">
          ${day}
        </div>
        <div class="events-container space-y-1">
          <!-- Eventi del giorno -->
        </div>
      `;
      
      container.appendChild(dayCell);
    }
  }

  // Funzione per creare la vista timeline (Google Calendar style)
  function createTimelineGrid(container) {
    const timelineMode = window.calendarState.timelineMode || 'week';
    const startDate = window.calendarState.startDate;
    const endDate = window.calendarState.endDate;
    
    // Setup container principale
    container.className = 'timeline-view flex flex-col h-full overflow-hidden';
    
    // Crea struttura HTML per timeline
    container.innerHTML = `
      <div class="timeline-container flex flex-col h-full">
        <!-- Header con giorni -->
        <div class="timeline-header flex bg-[#6b507f] text-white sticky top-0 z-20">
          <div class="time-column w-16 sm:w-20 flex-shrink-0 border-r border-[#5a406f] p-2 text-center text-xs font-semibold">
            Ora
          </div>
          <div class="days-header flex flex-1" id="timeline-days-header">
            <!-- Giorni della settimana/giorno -->
          </div>
        </div>
        
        <!-- Griglia oraria -->
        <div class="timeline-body flex-1 overflow-auto">
          <div class="timeline-grid flex">
            <!-- Colonna ore -->
            <div class="time-column w-16 sm:w-20 flex-shrink-0 border-r border-[#5a406f] bg-gray-50" id="timeline-hours">
              <!-- Ore del giorno -->
            </div>
            
            <!-- Colonne giorni -->
            <div class="days-grid flex flex-1" id="timeline-days-grid">
              <!-- Colonne per ogni giorno -->
            </div>
          </div>
        </div>
      </div>
    `;
    
    // Popola header giorni
    populateTimelineDaysHeader(timelineMode, startDate, endDate);
    
    // Popola colonna ore (dalle 8:00 alle 20:00)
    populateTimelineHours();
    
    // Popola griglia giorni
    populateTimelineDaysGrid(timelineMode, startDate, endDate);
    
    // Aggiungi eventi alla timeline
    setTimeout(() => {
      positionTimelineEvents();
    }, 100);
  }
  
  function populateTimelineDaysHeader(mode, startDate, endDate) {
    const header = document.getElementById('timeline-days-header');
    const dayNames = ['Dom', 'Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab'];
    const monthNames = ['Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'];
    
    if (mode === 'day') {
      // Vista giorno singolo
      const dayName = dayNames[startDate.getDay()];
      const dayNum = startDate.getDate();
      const monthName = monthNames[startDate.getMonth()];
      
      header.innerHTML = `
        <div class="day-header flex-1 text-center p-2 border-r border-[#5a406f] text-sm font-semibold">
          <div>${dayName}</div>
          <div class="text-xs opacity-90">${dayNum} ${monthName}</div>
        </div>
      `;
    } else {
      // Vista settimana
      header.innerHTML = '';
      for (let i = 0; i < 7; i++) {
        const dayDate = new Date(startDate);
        dayDate.setDate(startDate.getDate() + i);
        
        const dayName = dayNames[dayDate.getDay()];
        const dayNum = dayDate.getDate();
        const monthName = monthNames[dayDate.getMonth()];
        
        // Evidenzia oggi
        const today = new Date();
        const isToday = dayDate.toDateString() === today.toDateString();
        
        const dayHeader = document.createElement('div');
        dayHeader.className = `day-header flex-1 text-center p-2 border-r border-[#5a406f] text-sm font-semibold ${isToday ? 'bg-[#f7d86a] text-[#4a3a5a]' : ''}`;
        dayHeader.innerHTML = `
          <div>${dayName}</div>
          <div class="text-xs opacity-90">${dayNum} ${monthName}</div>
        `;
        
        header.appendChild(dayHeader);
      }
    }
  }
  
  function populateTimelineHours() {
    const hoursContainer = document.getElementById('timeline-hours');
    hoursContainer.innerHTML = '';
    
    // Ore dalle 8:00 alle 20:00 (orari tipici delle esperienze)
    for (let hour = 8; hour <= 20; hour++) {
      const hourDiv = document.createElement('div');
      hourDiv.className = 'hour-slot h-12 border-b border-gray-200 flex items-center justify-center text-xs text-gray-600';
      hourDiv.textContent = `${hour.toString().padStart(2, '0')}:00`;
      hoursContainer.appendChild(hourDiv);
    }
  }
  
  function populateTimelineDaysGrid(mode, startDate, endDate) {
    const grid = document.getElementById('timeline-days-grid');
    grid.innerHTML = '';
    
    const numDays = mode === 'day' ? 1 : 7;
    
    for (let i = 0; i < numDays; i++) {
      const dayDate = new Date(startDate);
      if (mode !== 'day') {
        dayDate.setDate(startDate.getDate() + i);
      }
      
      const dayColumn = document.createElement('div');
      dayColumn.className = 'day-column flex-1 border-r border-gray-200 relative';
      dayColumn.dataset.date = dayDate.toISOString().split('T')[0];
      
      // Crea slot orari per questo giorno
      for (let hour = 8; hour <= 20; hour++) {
        const hourSlot = document.createElement('div');
        hourSlot.className = 'hour-slot h-12 border-b border-gray-100 relative';
        hourSlot.dataset.hour = hour;
        dayColumn.appendChild(hourSlot);
      }
      
      grid.appendChild(dayColumn);
    }
  }
  
  function positionTimelineEvents() {
    // Questa funzione è chiamata dalla createTimelineGrid per il setup iniziale
    console.log('Timeline grid setup complete');
  }
  
  function renderTimelineEventsForDate(date, events) {
    const dayColumn = document.querySelector(`.timeline-view .day-column[data-date="${date}"]`);
    if (!dayColumn) return;
    
    console.log(`Rendering ${events.length} events for date ${date}`);
    
    // Converti eventi in formato con orari numerici
    const eventsWithTimes = events.map(event => {
      const timeStr = event.time || '10:00';
      const [hours, minutes] = timeStr.split(':').map(Number);
      const startTime = hours + (minutes / 60);
      
      let durationHours = 2;
      if (event.duration_hours) {
        durationHours = parseFloat(event.duration_hours);
      } else if (event.duration_minutes) {
        durationHours = parseFloat(event.duration_minutes) / 60;
      } else if (event.duration) {
        durationHours = parseFloat(event.duration) / 60;
      }
      
      return {
        ...event,
        startTime: startTime,
        endTime: startTime + durationHours,
        durationHours: durationHours
      };
    });
    
    // Trova gruppi di eventi sovrapposti
    const overlappingGroups = findOverlappingGroups(eventsWithTimes);
    
    // Renderizza ogni gruppo
    overlappingGroups.forEach(group => {
      renderOverlappingGroup(dayColumn, group);
    });
  }
  
  function findOverlappingGroups(events) {
    const groups = [];
    const processed = new Set();
    
    events.forEach((event, index) => {
      if (processed.has(index)) return;
      
      // Trova tutti gli eventi che si sovrappongono con questo
      const overlappingEvents = [event];
      const overlappingIndices = [index];
      
      events.forEach((otherEvent, otherIndex) => {
        if (otherIndex === index || processed.has(otherIndex)) return;
        
        // Controlla se gli eventi si sovrappongono temporalmente
        if (eventsOverlap(event, otherEvent)) {
          overlappingEvents.push(otherEvent);
          overlappingIndices.push(otherIndex);
        }
      });
      
      // Marca tutti gli eventi di questo gruppo come processati
      overlappingIndices.forEach(idx => processed.add(idx));
      
      groups.push(overlappingEvents);
    });
    
    return groups;
  }
  
  function eventsOverlap(event1, event2) {
    // Due eventi si sovrappongono se:
    // - l'inizio di uno è prima della fine dell'altro E
    // - l'inizio dell'altro è prima della fine del primo
    return event1.startTime < event2.endTime && event2.startTime < event1.endTime;
  }
  
  function renderOverlappingGroup(dayColumn, events) {
    const numEvents = events.length;
    
    console.log(`Rendering overlapping group of ${numEvents} events:`, events.map(e => e.title));
    
    events.forEach((event, index) => {
      const eventElement = createTimelineEventElement(event, index, numEvents, index);
      if (eventElement) {
        dayColumn.appendChild(eventElement);
      }
    });
  }
  
  function createTimelineEventElement(event, index, totalEvents = 1, columnIndex = 0) {
    // Parsing ora e durata
    const timeStr = event.time || '10:00';
    const [hours, minutes] = timeStr.split(':').map(Number);
    
    // Durata in ore
    let durationHours = 2;
    if (event.duration_hours) {
      durationHours = parseFloat(event.duration_hours);
    } else if (event.duration_minutes) {
      durationHours = parseFloat(event.duration_minutes) / 60;
    } else if (event.duration) {
      durationHours = parseFloat(event.duration) / 60;
    }
    
    // Calcola posizione
    const startHour = hours + (minutes / 60);
    const topPosition = (startHour - 8) * 48;
    const eventHeight = durationHours * 48;
    
    // Verifica orario visibile
    if (startHour < 8 || startHour > 20) {
      return null;
    }
    
    // Crea elemento
    const eventElement = document.createElement('div');
    let baseClasses = 'timeline-event absolute rounded text-xs shadow-sm cursor-pointer hover:shadow-lg transition-all';
    
    // Aggiungi classe per eventi affiancati
    if (totalEvents > 1) {
      baseClasses += ' side-by-side';
    }
    
    eventElement.className = baseClasses;
    
    // Determina stato e colori
    let bgColor, textColor;
    const bookedCount = parseInt(event.booked) || 0;
    const capacity = parseInt(event.capacity) || 0;
    const isBooked = bookedCount > 0;
    const isFull = bookedCount >= capacity;
    
    if (event.status === 'hidden') {
      bgColor = 'bg-gray-100 border-l-4 border-gray-400';
      textColor = 'text-gray-600';
      eventElement.classList.add('opacity-60');
    } else if (isFull) {
      bgColor = 'bg-red-100 border-l-4 border-red-500';
      textColor = 'text-red-800';
    } else if (isBooked) {
      bgColor = 'bg-green-100 border-l-4 border-green-500';
      textColor = 'text-green-800';
    } else {
      bgColor = 'bg-purple-100 border-l-4 border-purple-500';
      textColor = 'text-purple-800';
    }
    
    eventElement.classList.add(...bgColor.split(' '));
    
    // Posizionamento Google Calendar style
    eventElement.style.top = `${topPosition}px`;
    eventElement.style.height = `${Math.max(eventHeight, 36)}px`;
    eventElement.style.zIndex = `${10 + index}`;
    
    if (totalEvents === 1) {
      // Evento singolo - larghezza piena con margini
      eventElement.style.left = '2px';
      eventElement.style.right = '2px';
    } else {
      // Eventi simultanei - dividi la larghezza disponibile
      const columnWidth = 100 / totalEvents; // Percentuale per colonna
      const leftPosition = columnIndex * columnWidth;
      
      eventElement.style.left = `${leftPosition}%`;
      eventElement.style.width = `calc(${columnWidth}% - 3px)`; // Sottrai margine
      eventElement.style.right = 'auto';
      
      console.log(`Event ${event.title}: column ${columnIndex}/${totalEvents}, left: ${leftPosition}%, width: ${columnWidth}%`);
    }
    
    // Contenuto con indicatori chiari
    const endHour = startHour + durationHours;
    const endTimeStr = `${Math.floor(endHour).toString().padStart(2, '0')}:${Math.round((endHour % 1) * 60).toString().padStart(2, '0')}`;
    
    // Contenuto semplificato: solo titolo, orario e stato prenotazione
    const titleToShow = totalEvents === 1 ? 
      (event.title || 'Evento') : 
      ((event.title || 'Evento').substring(0, 12) + ((event.title && event.title.length > 12) ? '...' : ''));
    
    // Indicatore prenotazione semplice
    let bookingIndicator = '';
    if (isBooked || isFull) {
      bookingIndicator = '<div class="absolute top-1 right-1 w-2 h-2 bg-green-500 rounded-full"></div>';
    }
    
    const content = `
      ${bookingIndicator}
      <div class="font-semibold ${textColor} text-xs mb-1" title="${event.title || 'Evento'}" style="line-height: 1.2;">
        ${titleToShow}
      </div>
      <div class="${textColor.replace('800', '600')} text-xs">${timeStr} - ${endTimeStr}</div>
    `;
    
    eventElement.innerHTML = content;
    
    // Event listeners
    eventElement.dataset.eventId = event.event_id;
    eventElement.dataset.date = event.date;
    eventElement.dataset.time = event.time;
    eventElement.dataset.overrideId = event.override_id || '';
    
    eventElement.addEventListener('click', function() {
      // Usa la stessa logica degli eventi del calendario normale
      if (event.override_id) {
        window.openSlotDetailsModal(event.event_id, event.date, event.time);
      } else {
        console.log('Opening event details for:', event);
      }
    });
    
    return eventElement;
  }

  // Funzione helper per rimuovere tutti i modal dei dettagli prenotazione
  window.closeAllBookingDetailsModals = function() {
    const modals = document.querySelectorAll('.fixed');
    modals.forEach(modal => {
      if (modal.innerHTML.includes('Dettagli Prenotazione Completi')) {
        modal.remove();
      }
    });
  }

  // Funzione per mostrare dettagli completi prenotazione
  async function showBookingDetailsComplete(bookingId) {
    try {
      // Rimuovi tutti i modal dei dettagli esistenti prima di crearne uno nuovo
      closeAllBookingDetailsModals();
      
      // Mostra loading
      const loadingModal = document.createElement('div');
      loadingModal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[70]';
      loadingModal.innerHTML = `
        <div class="bg-white rounded-lg p-6">
          <div class="flex items-center gap-3">
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            <span class="text-gray-700">Caricamento dettagli...</span>
          </div>
        </div>
      `;
      document.body.appendChild(loadingModal);

      // Carica dettagli via API
      const response = await fetch(`api/booking_details.php?id=${bookingId}`);
      const result = await response.json();
      
      // Rimuovi loading
      loadingModal.remove();
      
      if (!result.success) {
        alert('Errore nel caricamento dettagli: ' + (result.error || 'Errore sconosciuto'));
        return;
      }
      
      const booking = result.booking;
      
      // Crea modal dettagli
      const modal = document.createElement('div');
      modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[60] p-4';
      
      // Formatta extra dettagliati
      function formatExtrasDetailed(extraData) {
        if (!extraData) return '<p class="text-gray-500 italic">Nessun extra selezionato</p>';
        
        try {
          const parsed = JSON.parse(extraData);
          if (parsed.extras && Array.isArray(parsed.extras) && parsed.extras.length > 0) {
            return `
              <div class="space-y-2">
                ${parsed.extras.map(extra => `
                  <div class="flex justify-between items-center bg-blue-50 p-3 rounded-lg border border-blue-100">
                    <div>
                      <span class="font-medium text-blue-800">${extra.name || 'Extra'}</span>
                      <span class="text-blue-600 text-sm ml-2">(ID: ${extra.extra_id || 'N/A'})</span>
                    </div>
                    <div class="text-right">
                      <span class="text-blue-800 font-medium">${extra.quantity || 1}x €${(extra.price || 0).toFixed(2)}</span>
                      <div class="text-xs text-blue-600">= €${((extra.quantity || 1) * (extra.price || 0)).toFixed(2)}</div>
                    </div>
                  </div>
                `).join('')}
                <div class="border-t border-blue-200 pt-3 mt-3">
                  <div class="flex justify-between font-bold text-blue-800 text-lg">
                    <span>Totale Extra:</span>
                    <span>€${(parsed.extras_total || 0).toFixed(2)}</span>
                  </div>
                </div>
              </div>
            `;
          }
        } catch (e) {
          console.log('Errore parsing extra_data:', e);
          return '<p class="text-red-500">❌ Errore nel caricamento extra</p>';
        }
        return '<p class="text-gray-500 italic">Nessun extra selezionato</p>';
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
        if (adults > 0) breakdown.push(`<div class="flex justify-between"><span>${adults} adulti × €${adultPrice.toFixed(2)}</span><span>€${(adults * adultPrice).toFixed(2)}</span></div>`);
        if (teens > 0) breakdown.push(`<div class="flex justify-between"><span>${teens} ragazzi (9-17 anni) × €${teenPrice.toFixed(2)}</span><span>€${(teens * teenPrice).toFixed(2)}</span></div>`);
        if (children > 0) breakdown.push(`<div class="flex justify-between"><span>${children} bambini (5-8 anni) × €${childPrice.toFixed(2)}</span><span>€${(children * childPrice).toFixed(2)}</span></div>`);
        if (babies > 0) breakdown.push(`<div class="flex justify-between"><span>${babies} neonati (0-4 anni) × €${babyPrice.toFixed(2)}</span><span>€${(babies * babyPrice).toFixed(2)}</span></div>`);
        
        if (breakdown.length === 0) {
          const unitPrice = (parseFloat(booking.total_amount || 0) / (booking.guests_count || 1));
          return `<div class="flex justify-between"><span>${booking.guests_count} persone × €${unitPrice.toFixed(2)}</span><span>€${parseFloat(booking.total_amount || 0).toFixed(2)}</span></div>`;
        }
        
        // Aggiungi subtotal base
        const baseSubtotal = (adults * adultPrice) + (teens * teenPrice) + (children * childPrice) + (babies * babyPrice);
        breakdown.push(`<div class="flex justify-between border-t border-gray-200 pt-2 mt-2 font-medium"><span>Subtotal Esperienza:</span><span>€${baseSubtotal.toFixed(2)}</span></div>`);
        
        return breakdown.join('');
      }
      
      modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-2xl max-w-4xl w-full max-h-[95vh] overflow-y-auto mt-20">
          <!-- Header elegante -->
          <div class="sticky top-0 bg-gradient-to-r from-[#5a406f] to-[#4a3a5a] text-white px-6 py-4 rounded-t-lg">
            <div class="flex justify-between items-center">
              <div>
                <h3 class="text-xl font-bold">📋 Dettagli Prenotazione Completi</h3>
                <p class="text-sm opacity-90">#${booking.booking_number || booking.id} • ${booking.event_title || 'Evento'}</p>
              </div>
              <button onclick="closeAllBookingDetailsModals()" 
                      class="text-white hover:text-red-300 text-2xl font-bold transition-colors">
                &times;
              </button>
            </div>
          </div>
          
          <div class="p-6 space-y-6">
            <!-- Grid informazioni principali -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <!-- Colonna sinistra -->
              <div class="space-y-4">
                <!-- Info Cliente -->
                <div class="bg-gray-50 p-4 rounded-lg">
                  <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                    👤 Informazioni Cliente
                  </h4>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Nome:</span>
                      <span class="text-gray-800">${booking.guest_name} ${booking.guest_surname || ''}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Email:</span>
                      <a href="mailto:${booking.guest_email}" class="text-blue-600 hover:underline">${booking.guest_email}</a>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Telefono:</span>
                      <a href="tel:${booking.guest_phone}" class="text-blue-600 hover:underline">${booking.guest_phone || 'Non fornito'}</a>
                    </div>
                    ${booking.shipping_address ? `
                      <div class="pt-2 border-t border-gray-200">
                        <span class="font-medium text-gray-600">Indirizzo:</span>
                        <p class="text-gray-800 mt-1">${booking.shipping_address}</p>
                      </div>
                    ` : ''}
                  </div>
                </div>
                
                <!-- Info Prenotazione -->
                <div class="bg-gray-50 p-4 rounded-lg">
                  <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                    📅 Dettagli Esperienza
                  </h4>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Data:</span>
                      <span class="text-gray-800">${booking.booking_date_formatted || booking.booking_date}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Orario:</span>
                      <span class="text-gray-800">${booking.booking_time}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Durata:</span>
                      <span class="text-gray-800">${booking.duration_hours || 'N/A'} ore</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Località:</span>
                      <span class="text-gray-800">${booking.location || 'Non specificata'}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Lingua:</span>
                      <span class="text-gray-800">${booking.language || booking.selected_language || 'Non specificata'}</span>
                    </div>
                    <div class="mt-3 p-3 rounded ${booking.reminder_sent_at ? 'bg-green-50 border border-green-200' : 'bg-yellow-50 border border-yellow-200'}">
                      <div class="flex justify-between items-center">
                        <div class="text-sm">
                          <span class="font-medium">Promemoria:</span>
                          <span>${booking.reminder_sent_at ? `Inviato il ${new Date(booking.reminder_sent_at).toLocaleString('it-IT')}` : 'Non inviato'}</span>
                        </div>
                        <div class="flex gap-2">
                          <button ${booking.reminder_sent_at ? 'disabled' : ''} onclick="sendReminderNow(${booking.id})" class="px-3 py-1 rounded text-xs ${booking.reminder_sent_at ? 'bg-gray-300 text-gray-600 cursor-not-allowed' : 'bg-blue-600 text-white hover:bg-blue-700'}">
                            ${booking.reminder_sent_at ? 'Promemoria già inviato' : 'Invia promemoria adesso'}
                          </button>
                          <button ${booking.followup_sent_at ? 'disabled' : ''} onclick="sendFollowUpNow(${booking.id})" class="px-3 py-1 rounded text-xs ${booking.followup_sent_at ? 'bg-gray-300 text-gray-600 cursor-not-allowed' : 'bg-purple-600 text-white hover:bg-purple-700'}">
                            ${booking.followup_sent_at ? 'Follow-up già inviato' : 'Invia follow-up'}
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Colonna destra -->
              <div class="space-y-4">
                <!-- Info Ospiti -->
                <div class="bg-gray-50 p-4 rounded-lg">
                  <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                    👥 Composizione Gruppo
                  </h4>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between font-medium">
                      <span class="text-gray-600">Totale persone:</span>
                      <span class="text-gray-800">${booking.guests_count}</span>
                    </div>
                    ${booking.adults ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Adulti:</span>
                        <span class="text-gray-800">${booking.adults}</span>
                      </div>
                    ` : ''}
                    ${(booking.teens_9_17 || booking.teens_11_16) ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Ragazzi (9-17 anni):</span>
                        <span class="text-gray-800">${booking.teens_9_17 || booking.teens_11_16}</span>
                      </div>
                    ` : ''}
                    ${(booking.children_5_8 || booking.children_0_11) ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Bambini (5-8 anni):</span>
                        <span class="text-gray-800">${booking.children_5_8 || booking.children_0_11}</span>
                      </div>
                    ` : ''}
                    ${booking.babies_0_4 ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Neonati (0-4 anni):</span>
                        <span class="text-gray-800">${booking.babies_0_4}</span>
                      </div>
                    ` : ''}
                  </div>
                </div>
                
                <!-- Info Pagamento -->
                <div class="bg-gray-50 p-4 rounded-lg">
                  <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                    💳 Stato & Pagamento
                  </h4>
                  <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Stato:</span>
                      <span class="px-2 py-1 rounded text-xs font-medium ${booking.status === 'confirmed' ? 'bg-green-100 text-green-800' : booking.status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'}">
                        ${booking.status_translated || booking.status}
                      </span>
                    </div>
                    <div class="flex justify-between">
                      <span class="font-medium text-gray-600">Pagamento:</span>
                      <span class="px-2 py-1 rounded text-xs font-medium ${booking.payment_status === 'paid' ? 'bg-green-100 text-green-800' : booking.payment_status === 'unpaid' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'}">
                        ${booking.payment_status_translated || booking.payment_status || 'N/A'}
                      </span>
                    </div>
                    ${booking.payment_method ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Metodo:</span>
                        <span class="text-gray-800 capitalize">${booking.payment_method}</span>
                      </div>
                    ` : ''}
                    ${booking.payment_date_formatted ? `
                      <div class="flex justify-between">
                        <span class="text-gray-600">Data pagamento:</span>
                        <span class="text-gray-800">${booking.payment_date_formatted}</span>
                      </div>
                    ` : ''}
                    ${booking.stripe_session_id ? `
                      <div class="pt-2 border-t border-gray-200">
                        <span class="text-xs text-gray-500">Stripe Session: ${booking.stripe_session_id}</span>
                      </div>
                    ` : ''}
                    ${booking.coupon_code || booking.gift_card_code ? `
                      <div class="pt-2 border-t border-gray-200 mt-2">
                        ${booking.coupon_code ? `
                          <div class="flex justify-between items-center mb-1">
                            <span class="text-gray-600 flex items-center">
                              <span class="mr-1">🎟️</span> Coupon:
                            </span>
                            <div class="text-right">
                              <span class="font-medium text-green-700">${booking.coupon_code}</span>
                              ${booking.coupon_discount_amount > 0 ? `
                                <span class="text-xs text-gray-500 ml-1">(-€${parseFloat(booking.coupon_discount_amount).toFixed(2)})</span>
                              ` : ''}
                            </div>
                          </div>
                        ` : ''}
                        ${booking.gift_card_code ? `
                          <div class="flex justify-between items-center">
                            <span class="text-gray-600 flex items-center">
                              <span class="mr-1">🎁</span> Gift Card:
                            </span>
                            <div class="text-right">
                              <span class="font-medium text-purple-700">${booking.gift_card_code}</span>
                              ${booking.gift_card_used_amount > 0 ? `
                                <span class="text-xs text-gray-500 ml-1">(-€${parseFloat(booking.gift_card_used_amount).toFixed(2)})</span>
                              ` : ''}
                            </div>
                          </div>
                        ` : ''}
                      </div>
                    ` : ''}
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Dettaglio Prezzi -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                💰 Dettaglio Prezzi
              </h4>
              <div class="space-y-2 text-sm mb-4">
                ${formatPriceBreakdown(booking)}
                
                <!-- Extra se presenti -->
                ${booking.price_breakdown && booking.price_breakdown.extras_total > 0 ? `
                  <div class="flex justify-between border-t border-gray-200 pt-2 mt-2">
                    <span>Extra selezionati:</span>
                    <span>€${booking.price_breakdown.extras_total.toFixed(2)}</span>
                  </div>
                ` : ''}
                
                <!-- Totale teorico prima del coupon -->
                ${booking.price_breakdown && booking.price_breakdown.theoretical_total ? `
                  <div class="flex justify-between border-t border-gray-200 pt-2 mt-2 font-medium">
                    <span>Totale prima sconto:</span>
                    <span>€${booking.price_breakdown.theoretical_total.toFixed(2)}</span>
                  </div>
                ` : ''}
              </div>
              
              <!-- Coupon discount se presente -->
              ${booking.coupon_code && booking.price_breakdown && booking.price_breakdown.coupon_discount > 0 ? `
                <div class="border-t border-gray-200 pt-3 mb-3">
                  <div class="bg-green-50 border border-green-200 p-3 rounded-lg">
                    <div class="flex justify-between items-center mb-2">
                      <span class="text-green-700 font-medium">🎟️ Coupon applicato:</span>
                      <span class="text-green-800 font-bold">${booking.coupon_code}</span>
                    </div>
                    <div class="flex justify-between items-center">
                      <span class="text-green-700">Sconto:</span>
                      <span class="text-green-800 font-bold">-€${booking.price_breakdown.coupon_discount.toFixed(2)}</span>
                    </div>
                  </div>
                </div>
              ` : booking.coupon_code ? `
                <div class="border-t border-gray-200 pt-3 mb-3">
                  <div class="flex justify-between items-center bg-green-50 p-2 rounded">
                    <span class="text-green-700 font-medium">🎟️ Coupon applicato:</span>
                    <span class="text-green-800 font-bold">${booking.coupon_code}</span>
                  </div>
                </div>
              ` : ''}
              
              <div class="border-t border-gray-300 pt-3">
                <div class="flex justify-between items-center">
                  <span class="font-bold text-lg text-[#4a3a5a]">Totale Finale:</span>
                  <span class="font-bold text-xl text-[#4a3a5a]">€${parseFloat(booking.final_amount || booking.total_amount || 0).toFixed(2)}</span>
                </div>
              </div>
            </div>
            
            <!-- Extra Selezionati -->
            <div class="bg-gray-50 p-4 rounded-lg">
              <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                🎁 Extra Selezionati
              </h4>
              ${formatExtrasDetailed(booking.extra_data)}
            </div>
            
            <!-- Note -->
            ${booking.notes || booking.admin_note ? `
              <div class="bg-gray-50 p-4 rounded-lg">
                <h4 class="text-lg font-semibold text-[#4a3a5a] mb-3 flex items-center">
                  📝 Note
                </h4>
                <div class="space-y-3">
                  ${booking.notes ? `
                    <div class="bg-blue-50 border border-blue-200 p-3 rounded-lg">
                      <p class="text-sm font-medium text-blue-800 mb-1">💬 Note Cliente:</p>
                      <p class="text-sm text-blue-700">${booking.notes}</p>
                    </div>
                  ` : ''}
                  ${booking.admin_note ? `
                    <div class="bg-orange-50 border border-orange-200 p-3 rounded-lg">
                      <p class="text-sm font-medium text-orange-800 mb-1">🔧 Note Admin:</p>
                      <p class="text-sm text-orange-700">${booking.admin_note}</p>
                    </div>
                  ` : ''}
                </div>
              </div>
            ` : ''}
            
            <!-- Timestamp -->
            <div class="text-xs text-gray-500 bg-gray-50 p-3 rounded-lg">
              <div class="flex justify-between">
                <span>Prenotazione creata:</span>
                <span>${booking.created_at_formatted || booking.created_at}</span>
              </div>
              ${booking.updated_at_formatted && booking.updated_at_formatted !== booking.created_at_formatted ? `
                <div class="flex justify-between mt-1">
                  <span>Ultima modifica:</span>
                  <span>${booking.updated_at_formatted}</span>
                </div>
              ` : ''}
            </div>
            
            <!-- Pulsanti azioni -->
            <div class="border-t border-gray-200 pt-4">
              <div class="flex gap-3 justify-end flex-wrap">
                <button onclick="closeAllBookingDetailsModals()" 
                        class="px-4 py-2 bg-gray-300 text-[#4a3a5a] rounded hover:bg-gray-400 transition-colors">
                  Chiudi
                </button>
              </div>
            </div>
          </div>
        </div>
      `;
      
      document.body.appendChild(modal);
      
      // Click fuori dal modal per chiuderlo
      modal.addEventListener('click', function(e) {
        if (e.target === modal) {
          closeAllBookingDetailsModals();
        }
      });
      
    } catch (error) {
      console.error('Errore nel caricamento dettagli:', error);
      alert('Errore nel caricamento dettagli prenotazione');
    }
  }
  
  // Funzione helper per inviare email di conferma
  async function sendBookingConfirmationEmail(bookingId) {
    if (!confirm('Inviare una email di conferma al cliente?')) {
      return;
    }
    
    try {
      const response = await fetch('api/send_booking_email.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ booking_id: bookingId })
      });
      
      const result = await response.json();
      
      if (result.success) {
        alert('✅ Email inviata con successo!');
      } else {
        alert('❌ Errore nell\'invio email: ' + (result.error || 'Errore sconosciuto'));
      }
    } catch (error) {
      console.error('Errore invio email:', error);
      alert('❌ Errore di connessione nell\'invio email');
    }
  }

  // ========================================
  // FUNZIONI PER SPOSTAMENTO PRENOTAZIONI
  // ========================================
  
  // Funzione per aprire modal spostamento prenotazione
  window.openMoveBookingModal = function(bookingId, guestName, guestSurname, guestEmail, eventId) {
    console.log('Opening move booking modal for:', bookingId, guestName, guestSurname, guestEmail, 'eventId:', eventId);
    
    // Usa l'event_id passato come parametro, altrimenti prova a ottenerlo dal slot data
    let currentEventId = eventId;
    if (!currentEventId && window.currentSlotData) {
      currentEventId = window.currentSlotData.event_id;
    }
    
    console.log('Final event ID:', currentEventId);
    
    if (!currentEventId) {
      console.error('currentSlotData:', window.currentSlotData);
      console.error('eventId parameter:', eventId);
      alert('Errore: impossibile determinare il tipo di evento. Controlla la console per dettagli.');
      return;
    }
    
    // Imposta i dati del modal
    document.getElementById('move-booking-id').value = bookingId;
    document.getElementById('move-customer-info').textContent = `${guestName} ${guestSurname} (${guestEmail})`;
    
    // Salva event_id per uso successivo
    document.getElementById('move-booking-modal').dataset.eventId = currentEventId;
    
    // Reset form
    document.getElementById('move-booking-form').reset();
    document.getElementById('move-booking-id').value = bookingId; // Ripristina dopo reset
    
    // Imposta data minima (oggi)
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    document.getElementById('move-new-date').min = todayStr;
    
    // Reset orari
    const timeSelect = document.getElementById('move-new-time');
    timeSelect.innerHTML = '<option value="">Seleziona prima la data</option>';
    
    // Assicurati che il modal principale rimanga visibile ma in background
    const slotModal = document.getElementById('slot-details-modal');
    if (slotModal) {
      slotModal.style.zIndex = '50';
    }
    
    // Mostra modal spostamento con z-index più alto
    const moveModal = document.getElementById('move-booking-modal');
    moveModal.style.zIndex = '70';
    moveModal.classList.remove('hidden');
    
    // Non modificare body overflow per mantenere il popup principale visibile
  };
  
  // Funzione per chiudere modal spostamento
  function closeMoveBookingModal() {
    document.getElementById('move-booking-modal').classList.add('hidden');
    
    // Ripristina z-index del modal principale se ancora aperto
    const slotModal = document.getElementById('slot-details-modal');
    if (slotModal && !slotModal.classList.contains('hidden')) {
      slotModal.style.zIndex = '50';
      document.body.style.overflow = 'hidden'; // Mantieni scroll bloccato per il modal principale
    } else {
      document.body.style.overflow = 'auto'; // Ripristina scroll solo se tutti i modal sono chiusi
    }
  }
  
  // Event listeners per modal spostamento
  document.getElementById('close-move-booking').addEventListener('click', closeMoveBookingModal);
  document.getElementById('cancel-move-booking').addEventListener('click', closeMoveBookingModal);
  
  // Chiudi modal cliccando fuori
  document.getElementById('move-booking-modal').addEventListener('click', function(e) {
    if (e.target === this) {
      closeMoveBookingModal();
    }
  });
  
  // Gestione cambio data per caricare slot disponibili
  document.getElementById('move-new-date').addEventListener('change', async function() {
    const selectedDate = this.value;
    const timeSelect = document.getElementById('move-new-time');
    
    if (!selectedDate) {
      timeSelect.innerHTML = '<option value="">Seleziona prima la data</option>';
      return;
    }
    
    // Mostra loading
    timeSelect.innerHTML = '<option value="">Caricamento slot...</option>';
    timeSelect.disabled = true;
    
    try {
      // Ottieni event_id dal modal
      const eventId = document.getElementById('move-booking-modal').dataset.eventId;
      console.log('Event ID from modal dataset:', eventId);
      
      if (!eventId) {
        console.error('Modal dataset:', document.getElementById('move-booking-modal').dataset);
        throw new Error('Event ID non trovato nel dataset del modal');
      }
      
      // Carica slot disponibili per la data selezionata e l'evento specifico
      console.log('Fetching slots for date:', selectedDate, 'event:', eventId);
      const response = await fetch(`./api/get_available_slots.php?date=${selectedDate}&event_id=${eventId}`);
      console.log('Response status:', response.status);
      
      const responseText = await response.text();
      console.log('Raw response:', responseText);
      
      let result;
      try {
        result = JSON.parse(responseText);
      } catch (parseError) {
        console.error('JSON parse error:', parseError);
        throw new Error('Risposta non valida dal server: ' + responseText.substring(0, 100));
      }
      
      if (result.success && result.slots.length > 0) {
        timeSelect.innerHTML = '<option value="">Seleziona orario</option>';
        result.slots.forEach(slot => {
          const option = document.createElement('option');
          option.value = slot.time;
          option.textContent = `${slot.time} - ${slot.event_title} (${slot.available_seats} posti liberi)`;
          timeSelect.appendChild(option);
        });
      } else {
        timeSelect.innerHTML = '<option value="">Nessuno slot disponibile</option>';
      }
    } catch (error) {
      console.error('Errore caricamento slot:', error);
      timeSelect.innerHTML = '<option value="">Errore caricamento slot</option>';
    } finally {
      timeSelect.disabled = false;
    }
  });
  
  // Gestione submit form spostamento
  document.getElementById('move-booking-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const bookingId = formData.get('booking_id');
    const newDate = formData.get('new_date');
    const newTime = formData.get('new_time');
    const reason = formData.get('reason') || 'Spostata dalla cantina';
    
    if (!newDate || !newTime) {
      alert('Seleziona data e orario per lo spostamento');
      return;
    }
    
    if (!confirm('Confermi di voler spostare questa prenotazione? Verrà inviata automaticamente un\'email al cliente.')) {
      return;
    }
    
    // Disabilita submit button
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Spostamento...';
    
    try {
      const response = await fetch('./api/move_booking.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          booking_id: bookingId,
          new_date: newDate,
          new_time: newTime,
          reason: reason
        })
      });
      
      const responseText = await response.text();
      console.log('Move booking raw response:', responseText);
      
      let result;
      try {
        result = JSON.parse(responseText);
      } catch (parseError) {
        console.error('JSON parse error:', parseError);
        throw new Error('Risposta non valida dal server: ' + responseText.substring(0, 200));
      }
      
      if (result.success) {
        showNotification('✅ Prenotazione spostata con successo! Email inviata al cliente.', 'success');
        closeMoveBookingModal();
        
        // Aggiorna le statistiche e la lista prenotazioni
        updateSlotStatistics();
        
        // Ricarica la pagina dopo un breve delay per mostrare i cambiamenti
        setTimeout(() => {
          window.location.reload();
        }, 2000);
        
      } else {
        showNotification('❌ Errore: ' + (result.error || 'Errore sconosciuto'), 'error');
      }
    } catch (error) {
      console.error('Errore spostamento prenotazione:', error);
      showNotification('❌ Errore di connessione', 'error');
    } finally {
      // Ripristina submit button
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
    }
  });


  </script>
  
  <style>
    /* Animazioni per le notifiche */
    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }
    
    @keyframes slideOut {
      from {
        transform: translateX(0);
        opacity: 1;
      }
      to {
        transform: translateX(100%);
        opacity: 0;
      }
    }
  </style>

  <script>
  // ========================================
  // FUNZIONI PER ANNULLAMENTO PRENOTAZIONI
  // ========================================
  
  // Funzione per aprire modal annullamento prenotazione
  window.openCancelBookingModal = function(bookingId, guestName, guestSurname, guestEmail, eventId) {
    console.log('Opening cancel booking modal for:', bookingId, guestName, guestSurname, guestEmail, 'eventId:', eventId);
    
    // Usa l'event_id passato come parametro, altrimenti prova a ottenerlo dal slot data
    let currentEventId = eventId;
    if (!currentEventId && window.currentSlotData) {
      currentEventId = window.currentSlotData.event_id;
    }
    
    console.log('Final event ID:', currentEventId);
    
    if (!currentEventId) {
      console.error('Event ID not found. Slot data:', window.currentSlotData);
      alert('Errore: impossibile determinare il tipo di evento. Controlla la console per dettagli.');
      return;
    }
    
    // Imposta i dati del modal
    document.getElementById('cancel-booking-id').value = bookingId;
    document.getElementById('cancel-customer-info').textContent = `${guestName} ${guestSurname} (${guestEmail})`;
    
    // Salva event_id per uso successivo
    document.getElementById('cancel-booking-modal').dataset.eventId = currentEventId;
    
    // Reset form
    document.getElementById('cancel-booking-form').reset();
    document.getElementById('cancel-booking-id').value = bookingId; // Ripristina dopo reset
    
    // Nascondi il modal slot principale temporaneamente
    const slotModal = document.getElementById('slot-details-modal');
    if (slotModal) {
      slotModal.style.zIndex = '50';
    }
    
    // Mostra modal annullamento con z-index più alto
    const cancelModal = document.getElementById('cancel-booking-modal');
    cancelModal.style.zIndex = '70';
    cancelModal.classList.remove('hidden');
    
    // Non modificare body overflow per mantenere il popup principale visibile
  };
  
  // Funzione per chiudere modal annullamento
  function closeCancelBookingModal() {
    document.getElementById('cancel-booking-modal').classList.add('hidden');
    
    // Ripristina z-index del modal principale se ancora aperto
    const slotModal = document.getElementById('slot-details-modal');
    if (slotModal && !slotModal.classList.contains('hidden')) {
      slotModal.style.zIndex = '50';
      document.body.style.overflow = 'hidden'; // Mantieni scroll bloccato per il modal principale
    } else {
      document.body.style.overflow = 'auto'; // Ripristina scroll solo se tutti i modal sono chiusi
    }
  }
  
  // Event listeners per modal annullamento
  document.getElementById('close-cancel-booking').addEventListener('click', closeCancelBookingModal);
  document.getElementById('cancel-cancel-booking').addEventListener('click', closeCancelBookingModal);
  
  // Chiudi modal cliccando fuori
  document.getElementById('cancel-booking-modal').addEventListener('click', function(e) {
    if (e.target === this) {
      closeCancelBookingModal();
    }
  });
  
  // Gestione submit form annullamento
  document.getElementById('cancel-booking-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const bookingId = formData.get('booking_id');
    const reason = formData.get('reason');
    const refundStatus = formData.get('refund_status');
    
    if (!reason.trim()) {
      alert('Per favore, specifica il motivo dell\'annullamento.');
      return;
    }
    
    try {
      console.log('Submitting cancellation for booking:', bookingId);
      
      // Disabilita il pulsante submit per evitare doppi click
      const submitBtn = this.querySelector('button[type="submit"]');
      const originalText = submitBtn.innerHTML;
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Annullamento in corso...';
      
      const response = await fetch('./api/cancel_booking.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          booking_id: bookingId,
          reason: reason,
          refund_status: refundStatus,
          cancelled_by: 'admin' // TODO: sostituire con username admin reale
        })
      });
      
      // Debug: log della risposta raw
      const responseText = await response.text();
      console.log('Raw response:', responseText);
      
      let result;
      try {
        result = JSON.parse(responseText);
      } catch (parseError) {
        console.error('JSON parse error:', parseError);
        console.error('Response text:', responseText);
        throw new Error('Risposta del server non valida: ' + responseText.substring(0, 100));
      }
      
      if (result.success) {
        alert('✅ Prenotazione annullata con successo! Email di notifica inviata al cliente.');
        
        // Chiudi modal
        closeCancelBookingModal();
        
        // Ricarica il calendario per riflettere le modifiche
        if (typeof loadCalendarEvents === 'function') {
          await loadCalendarEvents();
        }
        
        // Ricarica i dettagli dello slot se il modal è ancora aperto
        if (window.currentSlotData && window.currentSlotData.override_id) {
          await openSlotDetailsModal(window.currentSlotData.override_id);
        }
        
      } else {
        // Gestisci errori specifici
        if (result.code === 'TABLE_MISSING') {
          const createTable = confirm(`❌ ${result.error}\n\nVuoi creare automaticamente la tabella mancante?`);
          if (createTable) {
            window.open(result.fix_url, '_blank');
            throw new Error('Crea prima la tabella, poi riprova l\'annullamento.');
          }
        }
        throw new Error(result.error || 'Errore durante l\'annullamento');
      }
      
    } catch (error) {
      console.error('Errore durante l\'annullamento:', error);
      alert('❌ Errore durante l\'annullamento: ' + error.message);
    } finally {
      // Riabilita il pulsante submit
      const submitBtn = this.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = false;
        if (typeof originalText !== 'undefined') {
          submitBtn.innerHTML = originalText;
        } else {
          submitBtn.innerHTML = '<i class="fas fa-trash-alt mr-2"></i>Conferma Annullamento';
        }
      }
    }
  });
  
    // Remove loading spinner when page is loaded
    window.addEventListener('load', function() {
        document.body.classList.add('page-loaded');
    });
  </script>
</body>
</html> 