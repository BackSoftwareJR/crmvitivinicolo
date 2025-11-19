<?php
/**
 * Configurazione coordinate e font per compilazione PDF Gift Card
 * 
 * Coordinate in millimetri (mm) per posizionamento testo sul template PDF
 * Facilmente modificabili per regolare posizione e dimensione font
 * 
 * A4: 210 x 297 mm – origine (0,0) in alto a sinistra
 */

return [
    'page_width_mm' => 210,
    
    // VALORE #1 (senza € e con ",00")
    // Range richiesto: X 145–155, Y 120 -> uso X=150, Y=120
    'amount_big' => [
        'x' => 145.0,
        'y' => 122.0,
        'font_size' => 14,
        'bold' => true,
        'rgb' => [25, 25, 25],
        'line_height' => 8,
    ],
    
    // VALORE #2
    // Range: X 92–105, Y 126 -> uso X=98, Y=126
    'amount_small' => [
        'x' => 92.0,
        'y' => 160.0,
        'font_size' => 14,
        'bold' => false,
        'rgb' => [25, 25, 25],
        'line_height' => 6,
    ],
    
    // SCADENZA #1
    // Range: X 115–135, Y 195 -> uso X=125, Y=195
    'expires_top' => [
        'x' => 113.0,
        'y' => 192.0,
        'font_size' => 12,
        'bold' => false,
        'rgb' => [25, 25, 25],
        'line_height' => 6,
    ],
    
    // SCADENZA #2
    // Range: X 110–130, Y 208 -> uso X=120, Y=208
    'expires_bottom' => [
        'x' => 108.0,
        'y' => 205.0,
        'font_size' => 12,
        'bold' => false,
        'rgb' => [25, 25, 25],
        'line_height' => 6,
    ],
    
    // CODICE
    // Range: X 90–130, Y 240 -> uso X=110, Y=240
    'code' => [
        'x' => 80.0,
        'y' => 235.0,
        'font_size' => 14,
        'bold' => true,
        'rgb' => [25, 25, 25],
        'line_height' => 7,
    ],
];
