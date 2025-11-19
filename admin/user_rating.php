<?php
// Pagina Valutazione Utente
require_once 'config.php';
require_once '../src/db.php';

// Avvia sessione admin
if (session_status() == PHP_SESSION_NONE) {
  session_name(SESSION_NAME);
  session_start();
}
if (!isset($_SESSION['cantina_user_id'])) {
  header('Location: cantina_login.php');
  exit;
}

$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$eventIdPref = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Valutazione Utente<?= $email ? ' - ' . htmlspecialchars($email) : '' ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-[#4a3a5a] min-h-screen">
  <?php include 'views/layouts/cantina-header.php'; ?>
  <main class="max-w-5xl mx-auto px-4 py-6">
    <div class="bg-white rounded-xl shadow p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">Valutazione Utente</h1>
        <a href="calendar.php" class="text-sm text-purple-700 hover:underline">← Torna al calendario</a>
      </div>

      <form id="rating-form" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email (chiave CRM)</label>
            <input type="email" id="user-email" name="email" value="<?= htmlspecialchars($email) ?>" required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500"/>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Valutazione (0-100)</label>
            <input type="range" id="user-score" name="score" min="0" max="100" value="0" class="w-full"/>
            <div class="text-xs text-gray-600 mt-1">Punteggio: <span id="score-value">0</span>/100</div>
          </div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">Note generali sull'utente (admin)</label>
          <textarea id="user-notes" name="notes" rows="4"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500"></textarea>
        </div>
        <div id="event-note-wrapper" class="hidden">
          <label class="block text-sm font-medium text-gray-700 mb-1">Note personali per l'evento selezionato</label>
          <div class="flex items-start gap-2">
            <textarea id="event-admin-note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-purple-500" placeholder="Note per questo evento"></textarea>
            <button type="button" id="save-event-note" class="px-3 py-2 text-xs bg-purple-600 text-white rounded">Salva</button>
          </div>
          <div id="save-event-status" class="text-xs text-green-600 mt-1 hidden">Nota evento salvata</div>
        </div>
        <div class="flex items-center gap-3">
          <button type="button" id="save-rating" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded">
            <i class="fas fa-save mr-2"></i>Salva valutazione
          </button>
          <span id="save-status" class="text-sm text-green-600 hidden">Valutazione salvata</span>
        </div>
      </form>
    </div>

    <div class="bg-white rounded-xl shadow p-6 mt-6">
      <h2 class="text-xl font-semibold mb-4">Storico e Attività</h2>
      <div id="user-summary" class="space-y-3 text-sm text-gray-700">
        <div id="user-profile"></div>
        <div id="user-reviews"></div>
        <div id="user-orders"></div>
        <div id="user-experiences" class="space-y-3"></div>
      </div>
    </div>
  </main>

  <script>
    async function api(method, url, body) {
      const init = { method, headers: { 'Content-Type': 'application/json' } };
      if (body) init.body = JSON.stringify(body);
      const res = await fetch(url, init);
      return res.json();
    }

    async function loadUserSummary() {
      const email = document.getElementById('user-email').value.trim();
      if (!email) return;
      try {
        const data = await api('GET', `./api/user_rating.php?action=summary&email=${encodeURIComponent(email)}&event_id=${encodeURIComponent(<?= $eventIdPref ?>)}&t=${Date.now()}`);
        if (data.success) {
          document.getElementById('user-profile').textContent = data.profile ?
            `Utente: ${data.profile.first_name || ''} ${data.profile.last_name || ''} (${data.profile.email})` : 'Utente non registrato';
          document.getElementById('user-reviews').textContent = data.rating ?
            `Valutazione attuale: ${data.rating.score}/100 - Note: ${data.rating.notes || ''}` : 'Nessuna valutazione salvata';
          document.getElementById('user-orders').textContent = `Acquisti: ${data.orders_count}`;
          const expContainer = document.getElementById('user-experiences');
          expContainer.innerHTML = '';
          if (data.experiences && data.experiences.length) {
            data.experiences.forEach(exp => {
              const bid = exp.booking_id || exp.id || '';
              const status = exp.status || '';
              const guests = (typeof exp.guests_count !== 'undefined') ? exp.guests_count : (exp.guests || 0);
              const card = document.createElement('div');
              card.className = 'border rounded-lg p-3';
              card.innerHTML = `
                <div class="flex items-center justify-between">
                  <div class="font-medium text-gray-900">${exp.title}</div>
                  <div class="text-xs text-gray-500">${exp.booking_date} ${exp.booking_time}</div>
                </div>
                <div class="text-xs text-gray-600 mb-2">Prenotazione #${bid} — Stato: ${status} — Ospiti: ${guests} — <span class="${exp.activity_status==='upcoming'?'text-blue-600':'text-gray-500'}">${exp.activity_status==='upcoming'?'DA SVOLGERE':'SVOLTO'}</span></div>
                <div class="mt-2">
                  <label class="block text-xs text-gray-700 mb-1">Note personali (per questo evento)</label>
                  ${exp.slot_note ? `<div class=\"text-[11px] text-gray-500 mb-1\"><span class=\"font-medium\">Nota slot:</span> ${exp.slot_note}</div>` : ''}
                  <div class="flex items-start gap-2">
                    <textarea data-bid="${bid}" class="exp-admin-note w-full px-2 py-1 border border-gray-300 rounded" rows="2" placeholder="Aggiungi nota">${exp.admin_note || ''}</textarea>
                    <button data-bid="${bid}" class="exp-save-note px-2 py-1 text-xs bg-purple-600 text-white rounded">Salva</button>
                  </div>
                  <div data-bid="${bid}" class="exp-save-status text-xs text-green-600 mt-1 hidden">Nota salvata</div>
                </div>
              `;
              expContainer.appendChild(card);
            });
            // bind salva
            document.querySelectorAll('.exp-save-note').forEach(btn => {
              btn.addEventListener('click', async function(){
                const bid = this.getAttribute('data-bid');
                const textarea = document.querySelector(`textarea.exp-admin-note[data-bid="${bid}"]`);
                const status = document.querySelector(`.exp-save-status[data-bid="${bid}"]`);
                try {
                  const res = await api('POST', './api/user_rating.php', { action: 'save_booking_note', booking_id: parseInt(bid,10), admin_note: textarea.value || '' });
                  if (res.success) { status.classList.remove('hidden'); setTimeout(()=>status.classList.add('hidden'), 1200); }
                  else { alert(res.error || 'Errore salvataggio nota'); }
                } catch(e) { console.error('Errore salvataggio nota', e); alert('Errore di connessione'); }
              });
            });
          } else {
            expContainer.textContent = 'Nessuna esperienza acquistata';
          }
          if (data.rating) {
            document.getElementById('user-score').value = data.rating.score;
            document.getElementById('score-value').textContent = data.rating.score;
            document.getElementById('user-notes').value = data.rating.notes || '';
          }
          const wrapper = document.getElementById('event-note-wrapper');
          if (data.event_id && data.event_id > 0) {
            wrapper.classList.remove('hidden');
            document.getElementById('event-admin-note').value = data.event_note || '';
          } else {
            wrapper.classList.add('hidden');
          }
        }
      } catch (e) {
        console.error('Errore caricamento summary', e);
      }
    }

    async function saveRating() {
      const email = document.getElementById('user-email').value.trim();
      const score = parseInt(document.getElementById('user-score').value || '0', 10);
      const notes = document.getElementById('user-notes').value || '';
      const status = document.getElementById('save-status');
      try {
        const res = await api('POST', './api/user_rating.php', { action: 'save', email, score, notes });
        if (res.success) {
          status.classList.remove('hidden');
          setTimeout(() => status.classList.add('hidden'), 1500);
          loadUserSummary();
        } else {
          alert(res.error || 'Errore salvataggio');
        }
      } catch (e) {
        console.error('Errore salvataggio rating', e);
        alert('Errore di connessione');
      }
    }

    document.getElementById('save-rating').addEventListener('click', saveRating);
    document.getElementById('user-score').addEventListener('input', function(){ document.getElementById('score-value').textContent = this.value;});
    const saveEventBtn = document.getElementById('save-event-note');
    if (saveEventBtn) {
      saveEventBtn.addEventListener('click', async function(){
        const email = document.getElementById('user-email').value.trim();
        const note = document.getElementById('event-admin-note').value || '';
        try {
          const res = await api('POST', './api/user_rating.php', { action: 'save_event_note', email, event_id: <?= $eventIdPref ?>, admin_note: note });
          const st = document.getElementById('save-event-status');
          if (res.success) { st.classList.remove('hidden'); setTimeout(()=>st.classList.add('hidden'), 1200); }
          else { alert(res.error || 'Errore salvataggio nota evento'); }
        } catch(e) { console.error('Errore salvataggio nota evento', e); alert('Errore di connessione'); }
      });
    }
    document.getElementById('user-email').addEventListener('blur', loadUserSummary);
    window.addEventListener('DOMContentLoaded', loadUserSummary);
  </script>
</body>
</html>

