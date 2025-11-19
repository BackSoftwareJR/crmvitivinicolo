<div class="calendar-month">
    <div class="month-grid">
        <!-- Header giorni settimana -->
        <div class="month-header">
            <div class="day-name">Lun</div>
            <div class="day-name">Mar</div>
            <div class="day-name">Mer</div>
            <div class="day-name">Gio</div>
            <div class="day-name">Ven</div>
            <div class="day-name">Sab</div>
            <div class="day-name">Dom</div>
        </div>
        
        <!-- Griglia giorni -->
        <div class="month-body">
            <?php
            // Calcola primo giorno del mese
            $first_day = new DateTime($current_date->format('Y-m-01'));
            $last_day = new DateTime($current_date->format('Y-m-t'));
            
            // Calcola primo lunedì della settimana che contiene il primo giorno
            $start_date = clone $first_day;
            $start_date->modify('monday this week');
            
            // Calcola ultima domenica della settimana che contiene l'ultimo giorno
            $end_date = clone $last_day;
            $end_date->modify('sunday this week');
            
            $current_week_date = clone $start_date;
            ?>
            
            <?php while ($current_week_date <= $end_date): ?>
                <div class="month-week">
                    <?php for ($day = 0; $day < 7; $day++): ?>
                        <?php 
                        $day_date = clone $current_week_date;
                        $day_date->modify("+$day days");
                        
                        $is_current_month = $day_date->format('Y-m') === $current_date->format('Y-m');
                        $is_today = $day_date->format('Y-m-d') === date('Y-m-d');
                        
                        // Trova eventi per questo giorno
                        $day_events = [];
                        foreach ($calendar_data['events'] as $event) {
                            if ($event['date'] === $day_date->format('Y-m-d')) {
                                $day_events[] = $event;
                            }
                        }
                        
                        // Calcola statistiche giorno
                        $total_capacity = 0;
                        $total_booked = 0;
                        $total_available = 0;
                        $hidden_events = 0;
                        
                        foreach ($day_events as $event) {
                            $capacity = $event['capacity'] ?? 0;
                            $booked = $event['booked_count'] ?? 0;
                            $available = $capacity - $booked;
                            
                            $total_capacity += $capacity;
                            $total_booked += $booked;
                            $total_available += $available;
                            
                            if ($event['is_hidden']) {
                                $hidden_events++;
                            }
                        }
                        
                        // Determina stato giorno
                        $day_status = 'empty';
                        $day_class = 'day-empty';
                        
                        if (!empty($day_events)) {
                            if ($hidden_events === count($day_events)) {
                                $day_status = 'hidden';
                                $day_class = 'day-hidden';
                            } elseif ($total_available <= 0) {
                                $day_status = 'full';
                                $day_class = 'day-full';
                            } elseif ($total_available <= 5) {
                                $day_status = 'few';
                                $day_class = 'day-few';
                            } else {
                                $day_status = 'available';
                                $day_class = 'day-available';
                            }
                        }
                        ?>
                        
                        <div class="month-day <?= $day_class ?> <?= $is_current_month ? '' : 'other-month' ?> <?= $is_today ? 'today' : '' ?>"
                             data-date="<?= $day_date->format('Y-m-d') ?>"
                             onclick="goToDay('<?= $day_date->format('Y-m-d') ?>')">
                            
                            <div class="day-header">
                                <span class="day-number"><?= $day_date->format('j') ?></span>
                                <?php if ($is_today): ?>
                                    <span class="today-indicator"></span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($day_events)): ?>
                                <div class="day-content">
                                    <div class="day-stats">
                                        <div class="stat-item">
                                            <span class="stat-label">Eventi:</span>
                                            <span class="stat-value"><?= count($day_events) ?></span>
                                        </div>
                                        
                                        <?php if ($total_capacity > 0): ?>
                                            <div class="stat-item">
                                                <span class="stat-label">Disponibili:</span>
                                                <span class="stat-value <?= $total_available <= 5 ? 'warning' : '' ?>">
                                                    <?= $total_available ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($hidden_events > 0): ?>
                                            <div class="stat-item">
                                                <span class="stat-label">Nascosti:</span>
                                                <span class="stat-value hidden"><?= $hidden_events ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="day-events">
                                        <?php 
                                        // Mostra primi 3 eventi
                                        $shown_events = array_slice($day_events, 0, 3);
                                        foreach ($shown_events as $event): 
                                            $capacity = $event['capacity'] ?? 0;
                                            $booked = $event['booked_count'] ?? 0;
                                            $available = $capacity - $booked;
                                            
                                            $event_status = 'available';
                                            if ($event['is_hidden']) {
                                                $event_status = 'hidden';
                                            } elseif ($available <= 0) {
                                                $event_status = 'full';
                                            } elseif ($available <= 2) {
                                                $event_status = 'few';
                                            }
                                        ?>
                                            <div class="event-indicator <?= $event_status ?>" 
                                                 title="<?= htmlspecialchars($event['title_it']) ?> - <?= $available ?>/<?= $capacity ?> posti">
                                                <span class="event-dot"></span>
                                                <span class="event-title"><?= htmlspecialchars(substr($event['title_it'], 0, 15)) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if (count($day_events) > 3): ?>
                                            <div class="more-events">
                                                +<?= count($day_events) - 3 ?> altri
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="day-empty-content">
                                    <i class="fas fa-plus"></i>
                                    <span>Vuoto</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>
                <?php $current_week_date->modify('+1 week'); ?>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<style>
.calendar-month {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    overflow: hidden;
}

.month-grid {
    display: flex;
    flex-direction: column;
}

.month-header {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    background: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
}

.day-name {
    padding: 12px;
    text-align: center;
    font-weight: 600;
    color: #495057;
    font-size: 14px;
}

.month-body {
    display: flex;
    flex-direction: column;
}

.month-week {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    border-bottom: 1px solid #e9ecef;
}

.month-week:last-child {
    border-bottom: none;
}

.month-day {
    min-height: 120px;
    padding: 8px;
    border-right: 1px solid #e9ecef;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
}

.month-day:last-child {
    border-right: none;
}

.month-day:hover {
    background: #f8f9fa;
    transform: scale(1.02);
    z-index: 10;
}

.month-day.other-month {
    background: #f8f9fa;
    color: #6c757d;
}

.month-day.today {
    background: #e3f2fd;
}

.today-indicator {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 8px;
    height: 8px;
    background: #007bff;
    border-radius: 50%;
}

.day-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.day-number {
    font-size: 16px;
    font-weight: 600;
    color: #212529;
}

.day-content {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.day-stats {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    font-size: 10px;
}

.stat-label {
    color: #6c757d;
    font-weight: 500;
}

.stat-value {
    font-weight: 600;
    color: #212529;
}

.stat-value.warning {
    color: #ffc107;
}

.stat-value.hidden {
    color: #6c757d;
}

.day-events {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.event-indicator {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    padding: 2px 4px;
    border-radius: 2px;
    background: rgba(0,0,0,0.05);
}

.event-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

.event-indicator.available .event-dot {
    background: #28a745;
}

.event-indicator.few .event-dot {
    background: #ffc107;
}

.event-indicator.full .event-dot {
    background: #dc3545;
}

.event-indicator.hidden .event-dot {
    background: #6c757d;
}

.event-title {
    color: #495057;
    font-weight: 500;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.more-events {
    font-size: 9px;
    color: #6c757d;
    text-align: center;
    font-style: italic;
}

.day-empty-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #6c757d;
    font-size: 12px;
    gap: 4px;
}

.day-empty-content i {
    font-size: 16px;
}

/* Stati giorni */
.day-empty {
    background: #f8f9fa;
}

.day-available {
    background: #d4edda;
    border-left: 3px solid #28a745;
}

.day-few {
    background: #fff3cd;
    border-left: 3px solid #ffc107;
}

.day-full {
    background: #f8d7da;
    border-left: 3px solid #dc3545;
}

.day-hidden {
    background: #e9ecef;
    border-left: 3px solid #6c757d;
}
</style>

<script>
function goToDay(date) {
    window.location.href = `calendar.php?view=day&date=${date}`;
}
</script> 