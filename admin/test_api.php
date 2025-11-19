<?php
// Test file per verificare l'API del calendario
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test API Calendario - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Test API Calendario - <?php echo APP_NAME; ?></h1>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Configurazione -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h2 class="text-xl font-semibold mb-4">Configurazione</h2>
                <div class="space-y-2 text-sm">
                    <p><strong>Versione:</strong> <?php echo APP_VERSION; ?></p>
                    <p><strong>Database:</strong> <?php echo DB_NAME; ?></p>
                    <p><strong>Host:</strong> <?php echo DB_HOST; ?></p>
                    <p><strong>Debug:</strong> <?php echo DEBUG_MODE ? 'Attivo' : 'Disattivo'; ?></p>
                    <p><strong>Timezone:</strong> <?php echo date_default_timezone_get(); ?></p>
                </div>
            </div>
            
            <!-- Test API -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h2 class="text-xl font-semibold mb-4">Test API</h2>
                <button id="testApi" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                    Testa API Calendario
                </button>
                <div id="apiResult" class="mt-4 p-4 bg-gray-50 rounded text-sm"></div>
            </div>
            
            <!-- Statistiche -->
            <div class="bg-white p-6 rounded-lg shadow">
                <h2 class="text-xl font-semibold mb-4">Statistiche</h2>
                <div id="stats" class="space-y-2">
                    <p><strong>Eventi:</strong> <span id="eventCount">-</span></p>
                    <p><strong>Prenotazioni:</strong> <span id="bookingCount">-</span></p>
                    <p><strong>Revenue:</strong> <span id="totalRevenue">-</span></p>
                    <p><strong>Slot:</strong> <span id="slotCount">-</span></p>
                </div>
            </div>
        </div>
        
        <!-- Dati Eventi -->
        <div class="bg-white p-6 rounded-lg shadow mt-6">
            <h2 class="text-xl font-semibold mb-4">Eventi nel Database</h2>
            <div id="eventsList" class="space-y-2"></div>
        </div>
        
        <!-- Dati Prenotazioni -->
        <div class="bg-white p-6 rounded-lg shadow mt-6">
            <h2 class="text-xl font-semibold mb-4">Prenotazioni nel Database</h2>
            <div id="bookingsList" class="space-y-2"></div>
        </div>
        
        <!-- Log Debug -->
        <div class="bg-white p-6 rounded-lg shadow mt-6">
            <h2 class="text-xl font-semibold mb-4">Log Debug</h2>
            <div id="debugLog" class="bg-gray-900 text-green-400 p-4 rounded text-sm font-mono h-64 overflow-y-auto"></div>
        </div>
    </div>

    <script>
        function log(message, type = 'info') {
            const logDiv = document.getElementById('debugLog');
            const timestamp = new Date().toLocaleTimeString();
            const color = type === 'error' ? 'text-red-400' : type === 'success' ? 'text-green-400' : 'text-yellow-400';
            logDiv.innerHTML += `<div class="${color}">[${timestamp}] ${message}</div>`;
            logDiv.scrollTop = logDiv.scrollHeight;
        }
        
        document.getElementById('testApi').addEventListener('click', async function() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Caricamento...';
            log('Iniziando test API...');
            
            try {
                const response = await fetch('api/calendar_api.php');
                const data = await response.json();
                
                if (data.success) {
                    resultDiv.innerHTML = `
                        <div class="text-green-600 font-semibold">✅ API funzionante!</div>
                        <div class="mt-2">
                            <p><strong>Eventi:</strong> ${data.data.events.length}</p>
                            <p><strong>Prenotazioni:</strong> ${data.data.bookings.length}</p>
                            <p><strong>Slot calendario:</strong> ${data.data.calendar_slots.length}</p>
                            <p><strong>Periodo:</strong> ${data.meta.period.start} - ${data.meta.period.end}</p>
                            <p><strong>Versione:</strong> ${data.meta.app_version}</p>
                        </div>
                    `;
                    
                    log('API risposta ricevuta con successo', 'success');
                    
                    // Aggiorna statistiche
                    updateStats(data.data.stats);
                    updateEventsList(data.data.events);
                    updateBookingsList(data.data.bookings);
                    
                } else {
                    resultDiv.innerHTML = `<div class="text-red-600">❌ Errore: ${data.error}</div>`;
                    log(`Errore API: ${data.error}`, 'error');
                    if (data.details) {
                        log(`Dettagli: ${data.details}`, 'error');
                    }
                }
            } catch (error) {
                resultDiv.innerHTML = `<div class="text-red-600">❌ Errore di rete: ${error.message}</div>`;
                log(`Errore di rete: ${error.message}`, 'error');
            }
        });
        
        function updateStats(stats) {
            document.getElementById('eventCount').textContent = stats.total_events;
            document.getElementById('bookingCount').textContent = stats.total_bookings;
            document.getElementById('totalRevenue').textContent = `€${stats.total_revenue}`;
            document.getElementById('slotCount').textContent = stats.total_events * 7; // Approssimativo
            log(`Statistiche aggiornate: ${stats.total_events} eventi, ${stats.total_bookings} prenotazioni`);
        }
        
        function updateEventsList(events) {
            const container = document.getElementById('eventsList');
            container.innerHTML = events.map(event => `
                <div class="border-l-4 border-blue-500 pl-4 py-2">
                    <div class="font-semibold">${event.title}</div>
                    <div class="text-sm text-gray-600">
                        Prezzo: €${event.price} | Capacità: ${event.capacity} | 
                        Tipo: ${event.experience_type} | Lingue: ${event.languages}
                    </div>
                    <div class="text-xs text-gray-500">
                        ID: ${event.id} | Slug: ${event.slug}
                    </div>
                </div>
            `).join('');
            log(`Caricati ${events.length} eventi`);
        }
        
        function updateBookingsList(bookings) {
            const container = document.getElementById('bookingsList');
            container.innerHTML = bookings.map(booking => `
                <div class="border-l-4 border-green-500 pl-4 py-2">
                    <div class="font-semibold">${booking.guest_name} ${booking.guest_surname}</div>
                    <div class="text-sm text-gray-600">
                        Evento: ${booking.event_title} | Data: ${booking.booking_date} ${booking.booking_time} |
                        Ospiti: ${booking.guests_count} | Totale: €${booking.total_amount}
                    </div>
                    <div class="text-xs text-gray-500">
                        ID: ${booking.id} | Status: ${booking.status} | Lingua: ${booking.language}
                    </div>
                </div>
            `).join('');
            log(`Caricate ${bookings.length} prenotazioni`);
        }
        
        // Test automatico al caricamento
        window.addEventListener('load', function() {
            log('Pagina caricata, avvio test automatico...');
            setTimeout(() => {
                document.getElementById('testApi').click();
            }, 1000);
        });
        
        // Test connessione database
        async function testDatabaseConnection() {
            try {
                const response = await fetch('api/calendar_api.php?test=connection');
                const data = await response.json();
                if (data.success) {
                    log('Connessione database OK', 'success');
                } else {
                    log(`Errore connessione: ${data.error}`, 'error');
                }
            } catch (error) {
                log(`Errore test connessione: ${error.message}`, 'error');
            }
        }
        
        // Test connessione dopo 2 secondi
        setTimeout(testDatabaseConnection, 2000);
    </script>
</body>
</html> 