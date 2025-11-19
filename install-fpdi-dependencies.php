<?php
/**
 * Script di installazione automatica dipendenze FPDI/FPDF
 * 
 * Questo script scarica e installa automaticamente le librerie FPDI e FPDF
 * necessarie per la generazione PDF delle gift card.
 * 
 * Eseguire questo script una volta dalla root del progetto:
 * php install-fpdi-dependencies.php
 */

define('BASEPATH', __DIR__);

echo "=== Installazione dipendenze FPDI/FPDF ===\n\n";

// Crea directory vendor se non esiste
$vendorDir = BASEPATH . '/vendor';
if (!is_dir($vendorDir)) {
    if (!mkdir($vendorDir, 0755, true)) {
        die("Errore: impossibile creare directory vendor/\n");
    }
    echo "✓ Directory vendor/ creata\n";
}

// Crea directory setasign
$setasignDir = $vendorDir . '/setasign';
if (!is_dir($setasignDir)) {
    if (!mkdir($setasignDir, 0755, true)) {
        die("Errore: impossibile creare directory vendor/setasign/\n");
    }
    echo "✓ Directory vendor/setasign/ creata\n";
}

// URL delle librerie da GitHub (release ufficiali)
$libraries = [
    'fpdf' => [
        'url' => 'https://github.com/Setasign/FPDF/archive/refs/tags/1.8.2.zip',
        'dir' => $setasignDir . '/fpdf',
        'src' => 'FPDF-1.8.2/src'
    ],
    'fpdi' => [
        'url' => 'https://github.com/Setasign/FPDI/archive/refs/tags/v2.6.0.zip',
        'dir' => $setasignDir . '/fpdi',
        'src' => 'FPDI-2.6.0/src'
    ]
];

foreach ($libraries as $name => $lib) {
    echo "\n--- Installazione $name ---\n";
    
    // Verifica se già installata
    $checkFile = $lib['dir'] . '/src/' . ucfirst($name) . '.php';
    if (file_exists($checkFile)) {
        echo "✓ $name già installata\n";
        continue;
    }
    
    // Scarica il file ZIP
    echo "Scaricamento da GitHub...\n";
    $zipFile = sys_get_temp_dir() . '/' . $name . '.zip';
    
    $zipContent = @file_get_contents($lib['url']);
    if ($zipContent === false) {
        echo "⚠ Errore: impossibile scaricare $name. Tentativo con cURL...\n";
        
        // Prova con cURL
        $ch = curl_init($lib['url']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $zipContent = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200 || $zipContent === false) {
            echo "❌ Errore: impossibile scaricare $name (HTTP $httpCode)\n";
            echo "   Installa manualmente da: {$lib['url']}\n";
            continue;
        }
    }
    
    // Salva il file ZIP
    if (file_put_contents($zipFile, $zipContent) === false) {
        echo "❌ Errore: impossibile salvare file ZIP\n";
        continue;
    }
    
    // Estrai il file ZIP
    echo "Estrazione...\n";
    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) {
        echo "❌ Errore: impossibile aprire file ZIP\n";
        unlink($zipFile);
        continue;
    }
    
    // Crea directory di destinazione
    if (!is_dir($lib['dir'])) {
        mkdir($lib['dir'], 0755, true);
    }
    
    // Estrai solo la cartella src
    $extractPath = $lib['dir'];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $filename = $zip->getNameIndex($i);
        if (strpos($filename, $lib['src']) === 0) {
            $targetPath = $extractPath . '/' . substr($filename, strlen($lib['src']) + 1);
            $targetDir = dirname($targetPath);
            
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            
            if (substr($filename, -1) !== '/') {
                file_put_contents($targetPath, $zip->getFromIndex($i));
            }
        }
    }
    
    $zip->close();
    unlink($zipFile);
    
    // Verifica installazione
    if (file_exists($checkFile)) {
        echo "✓ $name installata con successo\n";
    } else {
        echo "⚠ $name installata ma file principale non trovato in $checkFile\n";
    }
}

echo "\n=== Installazione completata ===\n";
echo "\nProssimi passi:\n";
echo "1. Verifica che i file siano stati installati correttamente\n";
echo "2. Testa la generazione PDF di una gift card\n";
echo "3. Se ci sono errori, esegui 'composer install' per installazione completa\n";

