<?php
// Mock dati settimana (da sostituire con dati reali/API)
$giorni = [
  'Lun 30/6', 'Mar 1/7', 'Mer 2/7', 'Gio 3/7', 'Ven 4/7', 'Sab 5/7', 'Dom 6/7'
];
$slots = [
  [
    ['10', 'Caccia al tartufo', 'free'],
    ['10', 'Gold Experiece', 'free'],
    ['10', 'Percorso degli gnomi', 'free'],
    ['10', 'Barolo Experience', 'free'],
    ['10', 'Degustazione semplic', 'free'],
    ['10', 'Pic Nic nelle Vigne', 'free'],
    ['11:30 (en - 6)', 'Degustazione', 'booked'],
    ['12', 'Barolo Experience', 'free'],
    ['12', 'Degustazione semplic', 'free'],
    ['14', 'Barolo Experience', 'free'],
    ['14', 'Degustazione semplic', 'free'],
    ['16', 'Barolo Experience', 'free'],
    ['16', 'Degustazione semplic', 'free'],
  ],
  // ... ripeti per ogni giorno (mock)
];
?>
<div class="admin-calendar-header">
  <div class="calendar-toolbar">
    <button class="btn active">Oggi</button>
    <button class="btn">Giorno A</button>
    <button class="btn">Giorno B</button>
    <button class="btn">Settimana A</button>
    <button class="btn">Settimana B</button>
    <button class="btn">Mese</button>
  </div>
  <div style="display:flex;align-items:center;justify-content:space-between;">
    <div style="font-size:1.5rem;font-weight:700;">Settimana</div>
    <div>
      <button class="btn" style="margin-right:8px;">&lt;</button>
      <button class="btn">&gt;</button>
    </div>
  </div>
</div>
<div style="display:flex;gap:24px;margin-top:24px;">
  <div style="flex:1;">
    <div class="calendar-week-grid"><!-- Popolata via JS --></div>
  </div>
  <aside class="wa-sidebar">
    <button class="wa-create-event-btn">Crea evento</button>
    <div class="wa-sidebar-title">Template/Eventi rapidi</div>
    <ul class="wa-sidebar-list">
      <li>Potatura sabato 27</li>
      <li>Masterclass</li>
      <li>EVENTO POTATURA</li>
      <li>Evento 22/06 ado</li>
      <li>Vendemmia 5/6</li>
      <li>Gold Experiece</li>
      <li>Brunch in the cellar</li>
      <li>Percorso degli gnomi</li>
      <li>Yoga in Langa</li>
      <li>Wine&Food Experience</li>
      <li>Caccia al tartufo</li>
      <li>Pic Nic nelle Vigne</li>
      <li>Barolo Experience</li>
    </ul>
  </aside>
</div>
<script src="assets/js/calendar.js"></script>

<style>
.calendar-week {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.calendar-grid {
    display: flex;
    flex-direction: column;
}

.calendar-header-row {
    display: flex;
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.time-column-header {
    width: 80px;
    min-width: 80px;
    padding: 12px;
    font-weight: 600;
    color: #495057;
    border-right: 1px solid #e9ecef;
}

.day-header {
    flex: 1;
    padding: 12px;
    text-align: center;
    border-right: 1px solid #e9ecef;
}

.day-header:last-child {
    border-right: none;
}

.day-name {
    font-weight: 600;
    color: #495057;
    font-size: 14px;
}

.day-date {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 4px 0;
}

.day-month {
    font-size: 12px;
    color: #6c757d;
}

.calendar-body {
    display: flex;
    flex-direction: column;
}

.time-row {
    display: flex;
    border-bottom: 1px solid #e9ecef;
    min-height: 60px;
}

.time-row:last-child {
    border-bottom: none;
}

.time-label {
    width: 80px;
    min-width: 80px;
    padding: 8px 12px;
    font-size: 12px;
    color: #6c757d;
    background: #f8f9fa;
    border-right: 1px solid #e9ecef;
    display: flex;
    align-items: center;
}

.calendar-slot {
    flex: 1;
    border-right: 1px solid #e9ecef;
    padding: 4px;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
}

.calendar-slot:last-child {
    border-right: none;
}

.calendar-slot:hover {
    background: #f8f9fa;
    transform: scale(1.02);
    z-index: 10;
}

/* Stati slot */
.slot-available {
    background: #d4edda;
    border-left: 4px solid #28a745;
}

.slot-few {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
}

.slot-full {
    background: #f8d7da;
    border-left: 4px solid #dc3545;
}

.slot-hidden {
    background: #e9ecef;
    border-left: 4px solid #6c757d;
}

.slot-override {
    background: #cce5ff;
    border-left: 4px solid #007bff;
}

.slot-content {
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 4px;
}

.event-title {
    font-size: 12px;
    font-weight: 600;
    color: #212529;
    margin-bottom: 2px;
    line-height: 1.2;
}

.event-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 10px;
}

.event-capacity {
    color: #6c757d;
    font-weight: 500;
}

.event-tags {
    display: flex;
    gap: 2px;
}

.tag {
    padding: 1px 4px;
    border-radius: 2px;
    font-size: 8px;
    color: white;
    font-weight: 500;
}

.override-icon {
    text-align: center;
    color: #007bff;
    margin-bottom: 2px;
}

.override-note {
    font-size: 10px;
    color: #007bff;
    text-align: center;
    line-height: 1.2;
}
</style> 