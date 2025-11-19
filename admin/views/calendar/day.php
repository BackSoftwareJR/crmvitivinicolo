<div class="calendar-day">
    <div class="day-timeline">
        <?php 
        $start_hour = 8; // 8:00
        $end_hour = 22;  // 22:00
        $time_slots = [];
        
        for ($hour = $start_hour; $hour < $end_hour; $hour++) {
            for ($minute = 0; $minute < 60; $minute += 30) {
                $time_slots[] = sprintf('%02d:%02d', $hour, $minute);
            }
        }
        ?>
        
        <?php foreach ($time_slots as $time): ?>
            <?php 
            $slot_datetime = $current_date->format('Y-m-d') . ' ' . $time . ':00';
            
            // Trova eventi per questo slot
            $slot_events = [];
            foreach ($calendar_data['events'] as $event) {
                if ($event['date'] === $current_date->format('Y-m-d') && 
                    $event['time'] === $time) {
                    $slot_events[] = $event;
                }
            }
            
            // Override
            $override = null;
            foreach ($calendar_data['overrides'] as $ovr) {
                if ($ovr['date'] === $current_date->format('Y-m-d') && 
                    $ovr['time'] === $time) {
                    $override = $ovr;
                    break;
                }
            }
            ?>
            
            <div class="timeline-slot" 
                 data-date="<?= $current_date->format('Y-m-d') ?>"
                 data-time="<?= $time ?>"
                 onclick="openSlotDetail('<?= $current_date->format('Y-m-d') ?>', '<?= $time ?>')">
                
                <div class="slot-time">
                    <span class="time-label"><?= $time ?></span>
                </div>
                
                <div class="slot-content">
                    <?php if (!empty($slot_events)): ?>
                        <?php foreach ($slot_events as $event): ?>
                            <?php
                            $capacity = $event['capacity'] ?? 0;
                            $booked = $event['booked_count'] ?? 0;
                            $available = $capacity - $booked;
                            
                            // Determina stato
                            if ($event['is_hidden']) {
                                $status_class = 'event-hidden';
                                $status_text = 'Nascosto';
                            } elseif ($available <= 0) {
                                $status_class = 'event-full';
                                $status_text = 'Completo';
                            } elseif ($available <= 2) {
                                $status_class = 'event-few';
                                $status_text = "Pochi posti ($available)";
                            } else {
                                $status_class = 'event-available';
                                $status_text = "Disponibile ($available posti)";
                            }
                            ?>
                            
                            <div class="event-card <?= $status_class ?>">
                                <div class="event-header">
                                    <h3 class="event-title"><?= htmlspecialchars($event['title_it']) ?></h3>
                                    <div class="event-status"><?= $status_text ?></div>
                                </div>
                                
                                <div class="event-details">
                                    <div class="event-info-row">
                                        <span class="info-label">Capacità:</span>
                                        <span class="info-value"><?= $available ?>/<?= $capacity ?></span>
                                    </div>
                                    
                                    <div class="event-info-row">
                                        <span class="info-label">Durata:</span>
                                        <span class="info-value"><?= $event['duration'] ?? '2h' ?></span>
                                    </div>
                                    
                                    <?php if (!empty($event['languages'])): ?>
                                        <div class="event-info-row">
                                            <span class="info-label">Lingue:</span>
                                            <span class="info-value">
                                                <?php 
                                                $langs = json_decode($event['languages'], true);
                                                echo implode(', ', array_map(function($lang) {
                                                    $lang_names = ['it' => 'IT', 'en' => 'EN', 'fr' => 'FR', 'de' => 'DE'];
                                                    return $lang_names[$lang] ?? $lang;
                                                }, $langs));
                                                ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($event['tags'])): ?>
                                        <div class="event-tags">
                                            <?php foreach ($event['tags'] as $tag): ?>
                                                <span class="tag" style="background-color: <?= $tag['color'] ?>">
                                                    <?= htmlspecialchars($tag['name_it']) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="event-actions">
                                    <button class="btn-action" onclick="editEvent(<?= $event['id'] ?>)">
                                        <i class="fas fa-edit"></i> Modifica
                                    </button>
                                    <button class="btn-action" onclick="viewBookings(<?= $event['id'] ?>)">
                                        <i class="fas fa-users"></i> Prenotazioni
                                    </button>
                                    <button class="btn-action" onclick="createOverride(<?= $event['id'] ?>)">
                                        <i class="fas fa-edit"></i> Override
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php elseif ($override): ?>
                        <div class="override-card">
                            <div class="override-header">
                                <i class="fas fa-edit"></i>
                                <span class="override-title">Override Manuale</span>
                            </div>
                            <div class="override-content">
                                <p><?= htmlspecialchars($override['note']) ?></p>
                                <div class="override-type">Tipo: <?= ucfirst($override['override_type']) ?></div>
                            </div>
                            <div class="override-actions">
                                <button class="btn-action" onclick="editOverride(<?= $override['id'] ?>)">
                                    <i class="fas fa-edit"></i> Modifica
                                </button>
                                <button class="btn-action" onclick="deleteOverride(<?= $override['id'] ?>)">
                                    <i class="fas fa-trash"></i> Elimina
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-slot">
                            <div class="empty-content">
                                <i class="fas fa-plus"></i>
                                <span>Slot vuoto</span>
                            </div>
                            <button class="btn-action" onclick="createEvent('<?= $current_date->format('Y-m-d') ?>', '<?= $time ?>')">
                                <i class="fas fa-plus"></i> Crea Evento
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.calendar-day {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.day-timeline {
    display: flex;
    flex-direction: column;
}

.timeline-slot {
    display: flex;
    border-bottom: 1px solid #e9ecef;
    min-height: 120px;
    transition: background-color 0.2s ease;
}

.timeline-slot:hover {
    background: #f8f9fa;
}

.timeline-slot:last-child {
    border-bottom: none;
}

.slot-time {
    width: 100px;
    min-width: 100px;
    padding: 16px;
    background: #f8f9fa;
    border-right: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
}

.time-label {
    font-size: 16px;
    font-weight: 600;
    color: #495057;
}

.slot-content {
    flex: 1;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Eventi */
.event-card {
    border-radius: 8px;
    padding: 16px;
    border-left: 4px solid;
    background: white;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.event-available {
    border-left-color: #28a745;
    background: #d4edda;
}

.event-few {
    border-left-color: #ffc107;
    background: #fff3cd;
}

.event-full {
    border-left-color: #dc3545;
    background: #f8d7da;
}

.event-hidden {
    border-left-color: #6c757d;
    background: #e9ecef;
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.event-title {
    font-size: 18px;
    font-weight: 700;
    color: #212529;
    margin: 0;
}

.event-status {
    font-size: 12px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(0,0,0,0.1);
}

.event-details {
    margin-bottom: 12px;
}

.event-info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
    font-size: 14px;
}

.info-label {
    font-weight: 600;
    color: #495057;
}

.info-value {
    color: #212529;
}

.event-tags {
    display: flex;
    gap: 4px;
    margin-top: 8px;
}

.tag {
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 10px;
    color: white;
    font-weight: 500;
}

.event-actions {
    display: flex;
    gap: 8px;
}

.btn-action {
    padding: 6px 12px;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    background: white;
    color: #495057;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-action:hover {
    background: #f8f9fa;
    border-color: #adb5bd;
}

/* Override */
.override-card {
    border-radius: 8px;
    padding: 16px;
    border-left: 4px solid #007bff;
    background: #cce5ff;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.override-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    color: #007bff;
    font-weight: 600;
}

.override-content {
    margin-bottom: 12px;
}

.override-content p {
    margin: 0 0 8px 0;
    color: #0056b3;
}

.override-type {
    font-size: 12px;
    color: #0056b3;
    font-weight: 500;
}

.override-actions {
    display: flex;
    gap: 8px;
}

/* Slot vuoto */
.empty-slot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px;
    background: #f8f9fa;
    border-radius: 8px;
    border: 2px dashed #dee2e6;
}

.empty-content {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #6c757d;
    font-size: 14px;
}

.empty-content i {
    font-size: 16px;
}
</style> 