<?php
/**
 * Gift Card PDF Generator
 * 
 * Genera PDF per le gift card utilizzando HTML/CSS
 */

class GiftCardPDFGenerator {
    
    private $gift_card;
    private $upload_path;
    
    public function __construct($gift_card_data) {
        $this->gift_card = $gift_card_data;
        $this->upload_path = BASEPATH . '/uploads/gift-cards/';
        
        // Crea directory se non esiste
        if (!is_dir($this->upload_path)) {
            mkdir($this->upload_path, 0755, true);
        }
    }
    
    /**
     * Genera il PDF della gift card
     */
    public function generatePDF() {
        $filename = 'gift_card_' . $this->gift_card['code'] . '_' . date('Y-m-d_H-i-s') . '.html';
        $filepath = $this->upload_path . $filename;
        
        $html_content = $this->generateHTML();
        
        // Salva l'HTML (perfetto per la stampa e visualizzazione)
        if (file_put_contents($filepath, $html_content) === false) {
            throw new Exception('Impossibile salvare il file PDF');
        }
        
        return 'uploads/gift-cards/' . $filename;
    }
    
    /**
     * Genera il contenuto HTML della gift card
     */
    private function generateHTML() {
        $code = htmlspecialchars($this->gift_card['code']);
        $amount = number_format($this->gift_card['amount'], 2, ',', '.');
        $expiry_date = date('d/m/Y', strtotime($this->gift_card['expiry_date']));
        $custom_message = htmlspecialchars($this->gift_card['custom_message'] ?: '');
        $buyer_name = htmlspecialchars($this->gift_card['buyer_name']);
        $recipient_name = htmlspecialchars($this->gift_card['recipient_name'] ?: $this->gift_card['buyer_name']);
        
        return <<<HTML
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gift Card Josetta Saffirio - {$code}</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: #f8f6f0;
            padding: 40px 20px;
            min-height: 100vh;
        }
        
        .gift-card-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .gift-card-header {
            background: linear-gradient(135deg, #2c2c2c 0%, #1a1a1a 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .gift-card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(201, 169, 97, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(201, 169, 97, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .header-content {
            position: relative;
            z-index: 2;
        }
        
        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            color: #C9A961;
            margin-bottom: 10px;
        }
        
        .brand-name {
            font-family: 'Inter', sans-serif;
            font-size: 1.2rem;
            font-weight: 600;
            letter-spacing: 3px;
            color: #C9A961;
            margin-bottom: 20px;
        }
        
        .gift-card-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 10px;
        }
        
        .gift-card-subtitle {
            font-size: 1.1rem;
            color: #cccccc;
            font-style: italic;
        }
        
        .gift-card-body {
            padding: 50px 40px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f6f0 100%);
        }
        
        .card-visual {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
        }
        
        .card-mockup {
            width: 400px;
            height: 250px;
            background: linear-gradient(135deg, #2c2c2c 0%, #1a1a1a 100%);
            border-radius: 20px;
            padding: 30px;
            color: white;
            position: relative;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }
        
        .card-pattern {
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: linear-gradient(45deg, rgba(201, 169, 97, 0.1) 0%, transparent 100%);
            border-radius: 50%;
        }
        
        .card-logo {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            font-weight: 700;
            color: #C9A961;
            margin-bottom: 15px;
            position: relative;
            z-index: 2;
        }
        
        .card-brand {
            font-family: 'Inter', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: 2px;
            color: #C9A961;
            margin-bottom: 8px;
            position: relative;
            z-index: 2;
        }
        
        .card-type {
            font-family: 'Inter', sans-serif;
            font-size: 0.8rem;
            color: #cccccc;
            margin-bottom: 25px;
            position: relative;
            z-index: 2;
        }
        
        .card-amount {
            font-family: 'Playfair Display', serif;
            font-size: 3rem;
            font-weight: 700;
            color: white;
            margin-bottom: 20px;
            position: relative;
            z-index: 2;
        }
        
        .card-code {
            font-family: 'Courier New', monospace;
            font-size: 1rem;
            color: #999;
            letter-spacing: 2px;
            position: relative;
            z-index: 2;
        }
        
        .gift-details {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 2px solid #C9A961;
        }
        
        .details-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 600;
            color: #2c2c2c;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(201, 169, 97, 0.2);
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
            font-size: 1rem;
        }
        
        .detail-value {
            font-weight: 600;
            color: #2c2c2c;
            font-size: 1rem;
        }
        
        .detail-value.code {
            font-family: 'Courier New', monospace;
            background: #C9A961;
            color: white;
            padding: 8px 15px;
            border-radius: 8px;
            letter-spacing: 1px;
        }
        
        .detail-value.amount {
            font-size: 1.4rem;
            color: #C9A961;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }
        
        .message-section {
            background: #f8f6f0;
            border-radius: 12px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #C9A961;
        }
        
        .message-title {
            font-weight: 600;
            color: #2c2c2c;
            margin-bottom: 12px;
        }
        
        .message-content {
            font-style: italic;
            color: #555;
            line-height: 1.6;
            font-size: 1.1rem;
        }
        
        .recipient-section {
            text-align: center;
            margin: 40px 0;
            padding: 30px;
            background: linear-gradient(135deg, #C9A961 0%, #e5c570 100%);
            border-radius: 15px;
            color: white;
        }
        
        .recipient-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .recipient-name {
            font-size: 1.8rem;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
        }
        
        .instructions {
            background: #fff9e6;
            border-radius: 12px;
            padding: 25px;
            margin: 30px 0;
        }
        
        .instructions-title {
            font-family: 'Inter', sans-serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c2c2c;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .instruction-step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .step-number {
            width: 30px;
            height: 30px;
            background: #C9A961;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-text {
            color: #666;
            line-height: 1.5;
        }
        
        .footer {
            background: #2c2c2c;
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .footer-logo {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #C9A961;
            margin-bottom: 15px;
        }
        
        .footer-info {
            color: #cccccc;
            line-height: 1.6;
            font-size: 0.9rem;
        }
        
        .footer-contact {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #444;
            color: #C9A961;
            font-weight: 500;
        }
        
        .validity-notice {
            background: #e8f5e8;
            border: 2px solid #4CAF50;
            border-radius: 10px;
            padding: 20px;
            margin: 30px 0;
            text-align: center;
        }
        
        .validity-icon {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .validity-text {
            font-weight: 600;
            color: #2c2c2c;
            font-size: 1.1rem;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .gift-card-container {
                box-shadow: none;
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="gift-card-container">
        <!-- Header -->
        <div class="gift-card-header">
            <div class="header-content">
                <div class="logo">JS</div>
                <div class="brand-name">JOSETTA SAFFIRIO</div>
                <h1 class="gift-card-title">Gift Card Esperienza</h1>
                <p class="gift-card-subtitle">Un viaggio autentico nelle Langhe</p>
            </div>
        </div>
        
        <!-- Body -->
        <div class="gift-card-body">
            <!-- Card Visual -->
            <div class="card-visual">
                <div class="card-mockup">
                    <div class="card-pattern"></div>
                    <div class="card-logo">JS</div>
                    <div class="card-brand">JOSETTA SAFFIRIO</div>
                    <div class="card-type">Gift Card Esperienza</div>
                    <div class="card-amount">€ {$amount}</div>
                    <div class="card-code">{$code}</div>
                </div>
            </div>
            
            <!-- Gift Details -->
            <div class="gift-details">
                <h2 class="details-title">Dettagli Gift Card</h2>
                
                <div class="detail-row">
                    <span class="detail-label">Codice Regalo:</span>
                    <span class="detail-value code">{$code}</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Valore:</span>
                    <span class="detail-value amount">€ {$amount}</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Valida fino al:</span>
                    <span class="detail-value">{$expiry_date}</span>
                </div>
                
                <div class="detail-row">
                    <span class="detail-label">Acquistata da:</span>
                    <span class="detail-value">{$buyer_name}</span>
                </div>
            </div>
            
            <!-- Custom Message -->
HTML;

        if (!empty($custom_message)) {
            $html .= <<<HTML
            <div class="message-section">
                <div class="message-title">Messaggio personalizzato:</div>
                <div class="message-content">"{$custom_message}"</div>
            </div>
HTML;
        }

        $html .= <<<HTML
            
            <!-- Recipient -->
            <div class="recipient-section">
                <div class="recipient-title">Questo regalo è per:</div>
                <div class="recipient-name">{$recipient_name}</div>
            </div>
            
            <!-- Instructions -->
            <div class="instructions">
                <h3 class="instructions-title">Come utilizzare la Gift Card</h3>
                
                <div class="instruction-step">
                    <div class="step-number">1</div>
                    <div class="step-text">
                        <strong>Scegli l'esperienza</strong> sul sito josettasaffirio.com tra tutte quelle disponibili
                    </div>
                </div>
                
                <div class="instruction-step">
                    <div class="step-number">2</div>
                    <div class="step-text">
                        <strong>Inserisci il codice</strong> durante la prenotazione per applicare il credito
                    </div>
                </div>
                
                <div class="instruction-step">
                    <div class="step-number">3</div>
                    <div class="step-text">
                        <strong>Credito rimanente</strong> può essere utilizzato per acquisti di vino in cantina
                    </div>
                </div>
            </div>
            
            <!-- Validity Notice -->
            <div class="validity-notice">
                <div class="validity-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12,6 12,12 16,14"></polyline>
                    </svg>
                </div>
                <div class="validity-text">
                    Validità: 12 mesi dalla data di acquisto
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <div class="footer-logo">JOSETTA SAFFIRIO</div>
            <div class="footer-info">
                Località Castelletto, 39 - 12065 Monforte d'Alba (CN)<br>
                Italia
            </div>
            <div class="footer-contact">
                Tel: +39 0173 787278 | info@josettasaffirio.com<br>
                www.josettasaffirio.com
            </div>
        </div>
    </div>
</body>
</html>
HTML;

        return $html;
    }
}
?>
