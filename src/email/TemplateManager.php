<?php
/**
 * TemplateManager - Gestione template email
 */

require_once __DIR__ . '/config.php';

class TemplateManager {
    
    private $templatesPath;
    private $defaultLanguage;
    
    public function __construct() {
        $this->templatesPath = EMAIL_TEMPLATES_PATH;
        $this->defaultLanguage = EMAIL_DEFAULT_LANGUAGE;
        
        // Crea directory template se non esiste
        if (!is_dir($this->templatesPath)) {
            mkdir($this->templatesPath, 0755, true);
        }
    }
    
    /**
     * Renderizza un template HTML
     */
    public function render($templateName, $data = []) {
        $templateFile = $this->getTemplatePath($templateName, 'html');
        
        if (!file_exists($templateFile)) {
            // Crea template di default se non esiste
            $this->createDefaultTemplate($templateName);
        }
        
        $content = $this->loadTemplate($templateFile, $data);
        return $this->wrapInLayout($content, $data);
    }
    
    /**
     * Renderizza un template di testo
     */
    public function renderText($templateName, $data = []) {
        $templateFile = $this->getTemplatePath($templateName, 'txt');
        
        if (!file_exists($templateFile)) {
            // Crea template di testo di default se non esiste
            $this->createDefaultTextTemplate($templateName);
        }
        
        return $this->loadTemplate($templateFile, $data);
    }
    
    /**
     * Ottiene il percorso del template
     */
    private function getTemplatePath($templateName, $extension) {
        return $this->templatesPath . $templateName . '.' . $extension;
    }
    
    /**
     * Carica e processa un template
     */
    private function loadTemplate($templateFile, $data) {
        if (!file_exists($templateFile)) {
            throw new Exception("Template non trovato: $templateFile");
        }
        
        $content = file_get_contents($templateFile);
        
        // Sostituisce le variabili nel template
        $content = $this->replaceVariables($content, $data);
        
        return $content;
    }
    
    /**
     * Sostituisce le variabili nel template
     */
    private function replaceVariables($content, $data) {
        // Prima gestisce i blocchi condizionali
        $content = $this->processConditionalBlocks($content, $data);
        
        // Sostituisce {{variable}} con il valore
        foreach ($data as $key => $value) {
            if (!is_array($value) && !is_object($value)) {
                // Converti null in stringa vuota per evitare warning deprecation in PHP 8.1+
                $replaceValue = $value !== null ? $value : '';
                $content = str_replace('{{' . $key . '}}', $replaceValue, $content);
            }
        }
        
        // Sostituisce variabili globali
        $globalVars = [
            '{{site_name}}' => 'Josetta Saffirio',
            '{{site_url}}' => BASE_URL,
            '{{current_date}}' => date('d/m/Y'),
            '{{current_time}}' => date('H:i'),
            '{{year}}' => date('Y'),
            '{{brand_color}}' => EMAIL_BRAND_COLOR,
            '{{brand_color_secondary}}' => EMAIL_BRAND_COLOR_SECONDARY,
            '{{logo_url}}' => EMAIL_LOGO_URL,
            '{{footer_text}}' => EMAIL_FOOTER_TEXT,
            '{{privacy_url}}' => EMAIL_FOOTER_LINKS['Privacy Policy'],
            '{{terms_url}}' => EMAIL_FOOTER_LINKS['Termini e Condizioni'],
            '{{contact_url}}' => EMAIL_FOOTER_LINKS['Contattaci'],
            '{{facebook_url}}' => EMAIL_SOCIAL_LINKS['facebook'],
            '{{instagram_url}}' => EMAIL_SOCIAL_LINKS['instagram'],
            '{{twitter_url}}' => EMAIL_SOCIAL_LINKS['twitter']
        ];
        
        foreach ($globalVars as $placeholder => $value) {
            $content = str_replace($placeholder, $value, $content);
        }
        
        return $content;
    }
    
    /**
     * Processa i blocchi condizionali nel template
     */
    private function processConditionalBlocks($content, $data) {
        // Pattern per trovare blocchi condizionali {{#variable}}...{{/variable}}
        $pattern = '/\{\{#(\w+)\}\}(.*?)\{\{\/\1\}\}/s';
        
        $content = preg_replace_callback($pattern, function($matches) use ($data) {
            $varName = $matches[1];
            $blockContent = $matches[2];
            
            // Controlla se la variabile esiste ed è truthy
            if (isset($data[$varName]) && $data[$varName] !== null && $data[$varName] !== false && $data[$varName] !== '') {
                // Se è un array o oggetto, non mostrare il blocco (gestione semplificata)
                if (is_array($data[$varName]) || is_object($data[$varName])) {
                    return '';
                }
                // Sostituisce le variabili nel blocco e ritorna il contenuto
                return $this->replaceVariablesInBlock($blockContent, $data);
            }
            
            // Se la variabile è falsy o non esiste, rimuove il blocco
            return '';
        }, $content);
        
        return $content;
    }
    
    /**
     * Sostituisce le variabili in un blocco specifico
     */
    private function replaceVariablesInBlock($content, $data) {
        foreach ($data as $key => $value) {
            if (!is_array($value) && !is_object($value)) {
                $content = str_replace('{{' . $key . '}}', $value, $content);
            }
        }
        return $content;
    }
    
    /**
     * Wrappa il contenuto nel layout
     */
    private function wrapInLayout($content, $data) {
        $layoutFile = $this->getTemplatePath(EMAIL_TEMPLATE_LAYOUT, 'html');
        
        if (!file_exists($layoutFile)) {
            $this->createDefaultLayout();
        }
        
        $layout = file_get_contents($layoutFile);
        
        // Sostituisce {{content}} con il contenuto del template
        $layout = str_replace('{{content}}', $content, $layout);
        
        // Sostituisce le variabili nel layout
        $layout = $this->replaceVariables($layout, $data);
        
        return $layout;
    }
    
    /**
     * Crea un template di default
     */
    private function createDefaultTemplate($templateName) {
        $templateFile = $this->getTemplatePath($templateName, 'html');
        
        $defaultContent = $this->getDefaultTemplateContent($templateName);
        
        file_put_contents($templateFile, $defaultContent);
    }
    
    /**
     * Crea un template di testo di default
     */
    private function createDefaultTextTemplate($templateName) {
        $templateFile = $this->getTemplatePath($templateName, 'txt');
        
        $defaultContent = $this->getDefaultTextTemplateContent($templateName);
        
        file_put_contents($templateFile, $defaultContent);
    }
    
    /**
     * Crea il layout di default
     */
    private function createDefaultLayout() {
        $layoutFile = $this->getTemplatePath(EMAIL_TEMPLATE_LAYOUT, 'html');
        
        $layoutContent = $this->getDefaultLayoutContent();
        
        file_put_contents($layoutFile, $layoutContent);
    }
    
    /**
     * Ottiene il contenuto di default per un template
     */
    private function getDefaultTemplateContent($templateName) {
        $templates = [
            'welcome' => '
                <div style="text-align: center; padding: 40px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Benvenuto su Josetta Saffirio!</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        Ciao {{user_name}},
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
                        Grazie per esserti registrato su {{site_name}}. Siamo entusiasti di averti con noi!
                    </p>
                    <a href="{{login_url}}" style="background-color: {{brand_color}}; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                        Accedi al tuo account
                    </a>
                    <p style="margin-top: 30px; font-size: 14px; color: #666;">
                        Data di registrazione: {{welcome_date}}
                    </p>
                </div>
            ',
            
            'booking_confirmation' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Conferma Prenotazione</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        Ciao {{user_name}},
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
                        La tua prenotazione è stata confermata con successo!
                    </p>
                    
                    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                        <h3 style="margin-top: 0; color: {{brand_color}};">Dettagli Prenotazione</h3>
                        <p><strong>ID Prenotazione:</strong> {{booking_id}}</p>
                        <p><strong>Esperienza:</strong> {{event_title}}</p>
                        <p><strong>Data:</strong> {{booking_date}}</p>
                        <p><strong>Ora:</strong> {{event_time}}</p>
                        <p><strong>Luogo:</strong> {{event_location}}</p>
                        <p><strong>Numero ospiti:</strong> {{guests_count}}</p>
                        <p><strong>Importo totale:</strong> €{{total_amount}}</p>
                    </div>
                    
                    <p style="font-size: 14px; color: #666;">
                        Grazie per aver scelto {{site_name}}!
                    </p>
                </div>
            ',
            
            'booking_reminder' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Promemoria Prenotazione</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        Ciao {{user_name}},
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
                        Ti ricordiamo la tua prenotazione per {{days_until_event}} giorni!
                    </p>
                    
                    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                        <h3 style="margin-top: 0; color: {{brand_color}};">Dettagli Prenotazione</h3>
                        <p><strong>ID Prenotazione:</strong> {{booking_id}}</p>
                        <p><strong>Esperienza:</strong> {{event_title}}</p>
                        <p><strong>Data:</strong> {{booking_date}}</p>
                        <p><strong>Ora:</strong> {{event_time}}</p>
                        <p><strong>Luogo:</strong> {{event_location}}</p>
                    </div>
                    
                    <p style="font-size: 14px; color: #666;">
                        Non vediamo l\'ora di vederti!
                    </p>
                </div>
            ',
            
            'password_reset' => '
                <div style="text-align: center; padding: 40px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Reset Password</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        Ciao {{user_name}},
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
                        Hai richiesto il reset della password per il tuo account {{site_name}}.
                    </p>
                    
                    <a href="{{reset_url}}" style="background-color: {{brand_color}}; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; margin-bottom: 20px;">
                        Reset Password
                    </a>
                    
                    <p style="font-size: 14px; color: #666; margin-bottom: 10px;">
                        Questo link scadrà il: {{expiry_time}}
                    </p>
                    
                    <p style="font-size: 14px; color: #666;">
                        Se non hai richiesto tu questo reset, ignora questa email.
                    </p>
                </div>
            ',

            'login_code' => '
                <div style="text-align: center; padding: 40px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Accedi con Codice</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 10px;">
                        Ciao {{user_name}},
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        Ecco il tuo codice di accesso temporaneo per {{site_name}}.
                    </p>
                    <div style="display: inline-block; padding: 14px 26px; font-size: 24px; letter-spacing: 6px; font-weight: 700; background: #f8f9fa; border: 2px dashed {{brand_color}}; border-radius: 10px; color: #111;">
                        {{login_code}}
                    </div>
                    <p style="font-size: 14px; color: #666; margin-top: 20px;">
                        Il codice scade tra <strong>{{code_expiry_minutes}}</strong> minuti.
                    </p>
                    <p style="font-size: 12px; color: #888; margin-top: 10px;">
                        Se non hai richiesto tu questo codice, puoi ignorare questa email.
                    </p>
                </div>
            ',
            
            'admin_notification' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Notifica Sistema</h1>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        <strong>Tipo:</strong> {{notification_type}}
                    </p>
                    <p style="font-size: 16px; line-height: 1.6; margin-bottom: 30px;">
                        {{notification_message}}
                    </p>
                    
                    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                        <h3 style="margin-top: 0; color: {{brand_color}};">Dettagli</h3>
                        <p><strong>Timestamp:</strong> {{timestamp}}</p>
                        {{#details}}
                        <p><strong>{{key}}:</strong> {{value}}</p>
                        {{/details}}
                    </div>
                </div>
            ',
            
            'contact_form' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 20px;">Nuovo Messaggio Contatto</h1>
                    
                    <div style="background-color: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                        <h3 style="margin-top: 0; color: {{brand_color}};">Dettagli Messaggio</h3>
                        <p><strong>Nome:</strong> {{contact_name}}</p>
                        <p><strong>Email:</strong> {{contact_email}}</p>
                        <p><strong>Oggetto:</strong> {{contact_subject}}</p>
                        <p><strong>Data:</strong> {{contact_date}}</p>
                        <p><strong>Messaggio:</strong></p>
                        <div style="background-color: white; padding: 15px; border-radius: 5px; margin-top: 10px;">
                            {{contact_message}}
                        </div>
                    </div>
                </div>
            '
            ,
            'booking_followup' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 14px;">Grazie per la tua esperienza – Cantina Saffirio</h1>
                    <p style="font-size: 16px; line-height: 1.7;">Ciao {{user_name}},</p>
                    <p style="font-size: 16px; line-height: 1.7;">è stato un piacere conoscerti e trascorrere del tempo insieme. Ti invitiamo a scoprire il Saffirio Wine Club.</p>
                    <div style="margin:18px 0; padding:14px 16px; background:#fbf9f4; border:1px solid #ece7db; border-radius:10px;">
                        <p style="margin:0;">Uno spazio esclusivo dedicato a chi ama i grandi vini nati dal rispetto per la terra e la storia. Un gesto che apre le porte a vini rari, esperienze dedicate e a un rapporto diretto con la cantina.</p>
                    </div>
                    <div style="margin:18px 0;">
                        <a href="{{wine_club_url}}" style="display:inline-block; padding:12px 18px; background: {{brand_color}}; color:#fff; border-radius:8px; text-decoration:none;">Scopri il Saffirio Wine Club</a>
                    </div>
                    <p style="font-size: 14px; color:#333;">Taste the time.</p>
                    <p style="font-size: 14px; color:#333;">A presto.<br/>Il team Saffirio</p>
                </div>
            ',
            'booking_followup_en' => '
                <div style="padding: 30px 20px;">
                    <h1 style="color: {{brand_color}}; margin-bottom: 14px;">Thank you for your experience – Cantina Saffirio</h1>
                    <p style="font-size: 16px; line-height: 1.7;">Hi {{user_name}},</p>
                    <p style="font-size: 16px; line-height: 1.7;">it was a pleasure to meet you and spend some time together. We invite you to discover the Saffirio Wine Club.</p>
                    <div style="margin:18px 0; padding:14px 16px; background:#fbf9f4; border:1px solid #ece7db; border-radius:10px;">
                        <p style="margin:0;">An exclusive space dedicated to those who enjoy great wines created with respect for the land and the heritage of history. A gesture that opens the doors to rare wines, dedicated experiences and a direct relationship with the winery.</p>
                    </div>
                    <div style="margin:18px 0;">
                        <a href="{{wine_club_url}}" style="display:inline-block; padding:12px 18px; background: {{brand_color}}; color:#fff; border-radius:8px; text-decoration:none;">Discover the Saffirio Wine Club</a>
                    </div>
                    <p style="font-size: 14px; color:#333;">Taste the time.</p>
                    <p style="font-size: 14px; color:#333;">See you soon.<br/>The Saffirio team</p>
                </div>
            '
        ];
        
        return $templates[$templateName] ?? '
            <div style="padding: 30px 20px;">
                <h1 style="color: {{brand_color}}; margin-bottom: 20px;">{{site_name}}</h1>
                <p style="font-size: 16px; line-height: 1.6;">
                    Template: {{template_name}}
                </p>
            </div>
        ';
    }
    
    /**
     * Ottiene il contenuto di testo di default per un template
     */
    private function getDefaultTextTemplateContent($templateName) {
        $templates = [
            'welcome' => '
Benvenuto su Josetta Saffirio!

Ciao {{user_name}},

Grazie per esserti registrato su {{site_name}}. Siamo entusiasti di averti con noi!

Per accedere al tuo account, visita: {{login_url}}

Data di registrazione: {{welcome_date}}

Cordiali saluti,
Il team di {{site_name}}
            ',
            
            'booking_confirmation' => '
Conferma Prenotazione

Ciao {{user_name}},

La tua prenotazione è stata confermata con successo!

DETTAGLI PRENOTAZIONE:
- ID Prenotazione: {{booking_id}}
- Esperienza: {{event_title}}
- Data: {{booking_date}}
- Ora: {{event_time}}
- Luogo: {{event_location}}
- Numero ospiti: {{guests_count}}
- Importo totale: €{{total_amount}}

Grazie per aver scelto {{site_name}}!

Cordiali saluti,
Il team di {{site_name}}
            ',
            
            'password_reset' => '
Reset Password

Ciao {{user_name}},

Hai richiesto il reset della password per il tuo account {{site_name}}.

Per resettare la password, clicca su questo link:
{{reset_url}}

Questo link scadrà il: {{expiry_time}}

Se non hai richiesto tu questo reset, ignora questa email.

Cordiali saluti,
Il team di {{site_name}}
            '
        ];
        
        // Aggiunge template testuale per login_code
        if ($templateName === 'login_code') {
            return '
Codice di accesso

Ciao {{user_name}},

Il tuo codice per accedere a {{site_name}} è: {{login_code}}

Il codice scade tra {{code_expiry_minutes}} minuti.

Se non hai richiesto tu questo codice, ignora questa email.

— {{site_name}}
            ';
        }

        return $templates[$templateName] ?? '
{{site_name}}

Template: {{template_name}}

Cordiali saluti,
Il team di {{site_name}}
        ';
    }
    
    /**
     * Ottiene il contenuto del layout di default
     */
    private function getDefaultLayoutContent() {
        return '
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{site_name}}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            background-color: {{brand_color}};
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .header img {
            max-width: 200px;
            height: auto;
        }
        .content {
            padding: 0;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .social-links {
            margin: 15px 0;
        }
        .social-links a {
            display: inline-block;
            margin: 0 10px;
            color: {{brand_color}};
            text-decoration: none;
        }
        @media only screen and (max-width: 600px) {
            .container {
                width: 100% !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{logo_url}}" alt="{{site_name}}" style="max-width: 200px;">
            <h1 style="margin: 10px 0 0 0;">{{site_name}}</h1>
        </div>
        
        <div class="content">
            {{content}}
        </div>
        
        <div class="footer">
            <p>{{footer_text}}</p>
            <div class="social-links">
                <a href="{{facebook_url}}">Facebook</a>
                <a href="{{instagram_url}}">Instagram</a>
                <a href="{{twitter_url}}">Twitter</a>
            </div>
            <p>
                <a href="{{privacy_url}}">Privacy Policy</a> | 
                <a href="{{terms_url}}">Termini e Condizioni</a> | 
                <a href="{{contact_url}}">Contattaci</a>
            </p>
        </div>
    </div>
</body>
</html>
        ';
    }
    
    /**
     * Lista tutti i template disponibili
     */
    public function listTemplates() {
        $templates = [];
        $files = glob($this->templatesPath . '*.html');
        
        foreach ($files as $file) {
            $name = basename($file, '.html');
            $templates[] = $name;
        }
        
        return $templates;
    }

    // Aggiunta per debug_email.php compatibilità
    public function getAvailableTemplates() {
        return $this->listTemplates();
    }
    
    /**
     * Verifica se un template esiste
     */
    public function templateExists($templateName) {
        $htmlFile = $this->getTemplatePath($templateName, 'html');
        $txtFile = $this->getTemplatePath($templateName, 'txt');
        
        return file_exists($htmlFile) || file_exists($txtFile);
    }
}