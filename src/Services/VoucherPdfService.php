<?php
/**
 * Voucher PDF Service
 * 
 * Genera PDF gift card compilando template PDF esistente con FPDI
 * Supporta UTF-8 tramite TFPDF per simbolo € e caratteri speciali
 */

// Verifica che BASEPATH sia definito
if (!defined('BASEPATH')) {
    throw new Exception('BASEPATH non definito');
}

// Carica le dipendenze FPDI/FPDF
// IMPORTANTE: Usa sempre autoload se disponibile (gestisce tutte le dipendenze automaticamente)
$autoloadPath = BASEPATH . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    // Se autoload non esiste, è necessario installare Composer o caricare vendor/ sul server
    throw new Exception('File vendor/autoload.php non trovato. Eseguire "composer install" o caricare la cartella vendor/ sul server.');
    
    // NOTA: Il caricamento manuale è complesso perché FPDI ha molte dipendenze interne
    // È fortemente consigliato usare autoload Composer
    // Caricamento manuale delle classi FPDI se Composer non è disponibile
    // Cerca in diversi path possibili
    $fpdfPaths = [
        // Path standard Composer (versione 1.8.6+)
        BASEPATH . '/vendor/setasign/fpdf/fpdf.php',
        BASEPATH . '/vendor/setasign/fpdf/src/Fpdf.php',
        BASEPATH . '/vendor/setasign/fpdf/Fpdf.php',
        // Path alternativi
        BASEPATH . '/src/vendor/setasign/fpdf/fpdf.php',
        BASEPATH . '/src/vendor/setasign/fpdf/src/Fpdf.php',
    ];
    
    $fpdiPaths = [
        // Path standard Composer
        BASEPATH . '/vendor/setasign/fpdi/src/Fpdi.php',
        BASEPATH . '/vendor/setasign/fpdi/Fpdi.php',
        // Path alternativi
        BASEPATH . '/src/vendor/setasign/fpdi/src/Fpdi.php',
    ];
    
    $fpdfPath = null;
    $fpdiPath = null;
    
    // Cerca FPDF
    foreach ($fpdfPaths as $path) {
        if (file_exists($path)) {
            $fpdfPath = $path;
            break;
        }
    }
    
    // Cerca FPDI
    foreach ($fpdiPaths as $path) {
        if (file_exists($path)) {
            $fpdiPath = $path;
            break;
        }
    }
    
    if ($fpdfPath && $fpdiPath) {
        // Carica prima FPDF (FPDI dipende da FPDF)
        require_once $fpdfPath;
        
        // Carica i trait necessari per FPDI (devono essere caricati prima di FPDI)
        $fpdiDir = dirname($fpdiPath);
        $traitFiles = [
            $fpdiDir . '/FpdfTrait.php',
            $fpdiDir . '/FpdiTrait.php',
            $fpdiDir . '/FpdfTpl.php'
        ];
        
        foreach ($traitFiles as $traitFile) {
            if (file_exists($traitFile)) {
                require_once $traitFile;
            }
        }
        
        // Carica FPDI (deve essere caricato dopo i trait)
        require_once $fpdiPath;
    } else {
        // Se non trova le librerie, fornisce istruzioni chiare
        $errorMsg = 'Librerie FPDI/FPDF non trovate. ';
        $errorMsg .= 'Per installare: ';
        $errorMsg .= '1) Eseguire "composer install" nella root del progetto, oppure ';
        $errorMsg .= '2) Caricare la cartella vendor/ sul server';
        throw new Exception($errorMsg);
    }
}

// Verifica che la classe Fpdi (versione TFPDF) sia disponibile
if (!class_exists('setasign\Fpdi\Tfpdf\Fpdi')) {
    throw new Exception('Classe Fpdi (TFPDF) non trovata dopo il caricamento. Verificare che le librerie FPDI/TFPDF siano installate correttamente.');
}

class VoucherPdfService {
    
    private $templatePath;
    private $outputDir;
    private $fontPath;
    private $coords;
    
    public function __construct() {
        // Path template PDF (nota: il file ha uno spazio nel nome)
        $this->templatePath = BASEPATH . '/public/gift-cards/SV_JS_gift voucher_compilabile_25_lr.pdf';
        
        // Directory output
        $this->outputDir = BASEPATH . '/public/gift-cards/uploads/';
        
        // Path font UTF-8 (DejaVuSans)
        $this->fontPath = BASEPATH . '/public/gift-cards/DejaVuSans.ttf';
        
        // Carica configurazione coordinate
        $coordsFile = BASEPATH . '/src/config/voucher_coords.php';
        if (!file_exists($coordsFile)) {
            throw new Exception('File configurazione coordinate non trovato: ' . $coordsFile);
        }
        $this->coords = require $coordsFile;
        
        // Crea directory output se non esiste
        if (!is_dir($this->outputDir)) {
            if (!mkdir($this->outputDir, 0755, true)) {
                throw new Exception('Impossibile creare directory output: ' . $this->outputDir);
            }
        }
        
        // Verifica che il template esista
        if (!file_exists($this->templatePath)) {
            throw new Exception('Template PDF non trovato: ' . $this->templatePath);
        }
    }
    
    /**
     * Disegna testo sul PDF con configurazione personalizzata
     * 
     * @param \setasign\Fpdi\Tfpdf\Fpdi $pdf Istanza PDF
     * @param array $cfg Configurazione (x, y, font_size, bold, rgb, center, w, line_height)
     * @param string $text Testo da scrivere
     */
    private function drawText(\setasign\Fpdi\Tfpdf\Fpdi $pdf, array $cfg, string $text): void {
        // Imposta colore RGB
        [$r, $g, $b] = $cfg['rgb'];
        $pdf->SetTextColor($r, $g, $b);
        
        // Imposta font (DejaVu per UTF-8, con bold se necessario)
        $fontStyle = !empty($cfg['bold']) ? 'B' : '';
        $pdf->SetFont('DejaVu', $fontStyle, $cfg['font_size']);
        
        // Posiziona il testo
        $pdf->SetXY($cfg['x'], $cfg['y']);
        
        if (!empty($cfg['center'])) {
            // Testo centrato su tutta la pagina (per l'importo)
            $pdf->Cell($cfg['w'], $cfg['line_height'], $text, 0, 1, 'C');
        } else {
            // Testo normale
            $pdf->Write($cfg['line_height'], $text);
        }
    }
    
    /**
     * Genera PDF gift card compilando il template
     * 
     * @param string $amountLabel Importo formattato SENZA € (es. "50,00")
     * @param string $expiresLabel Data scadenza formattata (es. "31/12/2025")
     * @param string $code Codice voucher (es. "GC2024123456")
     * @return string Path relativo pubblico del PDF generato (es. "/gift-cards/uploads/GC2024123456.pdf")
     * @throws Exception
     */
    public function generate(string $amountLabel, string $expiresLabel, string $code): string {
        try {
            // Crea istanza FPDI con supporto TFPDF (UTF-8)
            $pdf = new \setasign\Fpdi\Tfpdf\Fpdi();
            
            // Aggiungi pagina
            $pdf->AddPage();
            
            // Importa il template PDF
            $pageCount = $pdf->setSourceFile($this->templatePath);
            if ($pageCount < 1) {
                throw new Exception('Template PDF non valido o vuoto');
            }
            
            // Importa la pagina template
            $templateId = $pdf->importPage(1);
            
            // Usa il template come sfondo (larghezza da configurazione)
            $pageWidth = $this->coords['page_width_mm'] ?? 210;
            $pdf->useTemplate($templateId, 0, 0, $pageWidth);
            
            // Carica font UTF-8 DejaVu (TFPDF supporta TrueType nativamente)
            // TFPDF cerca i font nella cartella font/unifont/ relativa alla sua posizione
            $dejaVuPath = BASEPATH . '/vendor/setasign/tfpdf/font/unifont/DejaVuSans.ttf';
            $dejaVuBoldPath = BASEPATH . '/vendor/setasign/tfpdf/font/unifont/DejaVuSans-Bold.ttf';
            
            // Carica font DejaVu (il quarto parametro true indica TrueType/UTF-8)
            // TFPDF cerca automaticamente nella cartella font/unifont/, quindi passiamo solo il nome del file
            if (file_exists($dejaVuPath)) {
                $pdf->AddFont('DejaVu', '', 'DejaVuSans.ttf', true);
            } else {
                // Fallback: usa font standard (potrebbe non supportare €)
                $pdf->SetFont('Arial', '', 12);
            }
            
            if (file_exists($dejaVuBoldPath)) {
                $pdf->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.ttf', true);
            }
            
            // 1) VALORE #1 (grande, bold)
            $this->drawText($pdf, $this->coords['amount_big'], $amountLabel);
            
            // 2) VALORE #2 (piccolo)
            $this->drawText($pdf, $this->coords['amount_small'], $amountLabel);
            
            // 3) SCADENZA #1 (prima posizione)
            $this->drawText($pdf, $this->coords['expires_top'], $expiresLabel);
            
            // 4) SCADENZA #2 (seconda posizione)
            $this->drawText($pdf, $this->coords['expires_bottom'], $expiresLabel);
            
            // 5) CODICE (una volta)
            $this->drawText($pdf, $this->coords['code'], $code);
            
            // Nome file output
            $filename = $code . '.pdf';
            $outputPath = $this->outputDir . $filename;
            
            // Salva PDF
            $pdf->Output('F', $outputPath);
            
            // Verifica che il file sia stato creato
            if (!file_exists($outputPath)) {
                throw new Exception('Errore durante il salvataggio del PDF');
            }
            
            // Ritorna path relativo pubblico
            return '/gift-cards/uploads/' . $filename;
            
        } catch (Exception $e) {
            error_log("VoucherPdfService Error: " . $e->getMessage());
            throw new Exception('Errore generazione PDF: ' . $e->getMessage());
        }
    }
}

