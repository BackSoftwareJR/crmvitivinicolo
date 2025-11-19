<?php
/**
 * PHPMailerManager - Gestione email tramite PHPMailer con SMTP
 * Versione alternativa per Hostinger
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';

class PHPMailerManager {
    
    private $logger;
    private $mailer;
    
    public function __construct() {
        $this->logger = new Logger();
        $this->initMailer();
    }
    
    /**
     * Inizializza PHPMailer
     */
    private function initMailer() {
        // Se PHPMailer non è disponibile, usa fallback
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $this->logger->warning("PHPMailer non disponibile, usando fallback");
            return;
        }
        
        $this->mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            // Configurazione SMTP
            $this->mailer->isSMTP();
            $this->mailer->Host = SMTP_HOST;
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = SMTP_USERNAME;
            $this->mailer->Password = SMTP_PASSWORD;
            $this->mailer->SMTPSecure = SMTP_ENCRYPTION;
            $this->mailer->Port = SMTP_PORT;
            $this->mailer->CharSet = EMAIL_CHARSET;
            
            // Configurazione generale
            $this->mailer->setFrom(EMAIL_FROM_ADDRESS, EMAIL_FROM_NAME);
            $this->mailer->addReplyTo(EMAIL_REPLY_TO);
            
            // Debug se abilitato
            if (EMAIL_DEBUG) {
                $this->mailer->SMTPDebug = 2;
            }
            
        } catch (Exception $e) {
            $this->logger->error("Errore inizializzazione PHPMailer", ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Invia email tramite PHPMailer
     */
    public function sendEmail($to, $subject, $htmlContent, $textContent = '', $options = []) {
        try {
            if (!$this->mailer) {
                throw new Exception("PHPMailer non inizializzato");
            }
            
            // Reset per nuovo invio
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            
            // Destinatario
            $this->mailer->addAddress($to);
            
            // Oggetto
            $this->mailer->Subject = $subject;
            
            // Contenuto
            $this->mailer->isHTML(true);
            $this->mailer->Body = $htmlContent;
            $this->mailer->AltBody = $textContent;
            
            // Priorità
            if (isset($options['priority'])) {
                $this->mailer->Priority = $options['priority'];
            }
            
            // Headers personalizzati
            if (EMAIL_ANTI_SPAM_HEADERS) {
                $this->mailer->addCustomHeader('X-Auto-Response-Suppress', 'All');
                $this->mailer->addCustomHeader('Precedence', 'bulk');
                $this->mailer->addCustomHeader('X-MS-Exchange-Transport-FromDomain', 'josettasaffirio.backsoftware.it');
            }
            
            // Invio
            $result = $this->mailer->send();
            
            if ($result) {
                $this->logger->info("Email inviata con successo via PHPMailer", [
                    'to' => $to,
                    'subject' => $subject
                ]);
                return true;
            } else {
                throw new Exception("Errore nell'invio via PHPMailer");
            }
            
        } catch (Exception $e) {
            $this->logger->error("Errore invio email via PHPMailer", [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    /**
     * Test connessione SMTP
     */
    public function testConnection() {
        try {
            if (!$this->mailer) {
                return false;
            }
            
            // Test connessione SMTP
            $this->mailer->smtpConnect();
            $this->mailer->smtpClose();
            
            $this->logger->info("Test connessione SMTP PHPMailer riuscito");
            return true;
            
        } catch (Exception $e) {
            $this->logger->error("Errore test connessione SMTP PHPMailer", ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Invia email di benvenuto
     */
    public function sendWelcomeEmail($userEmail, $userName, $data = []) {
        try {
            $startTime = microtime(true);
            
            // Template di benvenuto semplice
            $htmlContent = $this->getWelcomeTemplate($userName, $data);
            $textContent = $this->getWelcomeTextTemplate($userName, $data);
            
            $subject = 'Benvenuto su Josetta Saffirio - ' . $userName;
            
            $result = $this->sendEmail($userEmail, $subject, $htmlContent, $textContent, [
                'priority' => EMAIL_PRIORITY_HIGH
            ]);
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail,
                    'method' => 'PHPMailer'
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Errore invio via PHPMailer',
                    'email_id' => $emailId,
                    'send_time' => $sendTime
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'email_id' => uniqid('email_'),
                'send_time' => 0
            ];
        }
    }
    
    /**
     * Template HTML di benvenuto
     */
    private function getWelcomeTemplate($userName, $data) {
        return '
        <!DOCTYPE html>
        <html lang="it">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Benvenuto su Josetta Saffirio</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #C9A961; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { background: #4A3A5A; color: white; padding: 15px; text-align: center; font-size: 12px; }
                .btn { display: inline-block; padding: 12px 24px; background: #C9A961; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                .btn:hover { background: #B89A51; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🍷 Josetta Saffirio</h1>
                    <p>Benvenuto nella nostra cantina</p>
                </div>
                
                <div class="content">
                    <h2>Ciao ' . htmlspecialchars($userName) . '!</h2>
                    <p>Grazie per esserti registrato alla nostra piattaforma. Siamo felici di averti con noi!</p>
                    
                    <p>Con il tuo account potrai:</p>
                    <ul>
                        <li>Prenotare degustazioni e tour della cantina</li>
                        <li>Acquistare i nostri vini direttamente online</li>
                        <li>Ricevere offerte esclusive e novità</li>
                        <li>Partecipare a eventi speciali</li>
                    </ul>
                    
                    <p><strong>Data di registrazione:</strong> ' . date('d/m/Y') . '</p>
                    
                    <div style="text-align: center; margin: 30px 0;">
                        <a href="' . BASE_URL . '/admin/cantina_login.php" class="btn">Accedi al tuo Account</a>
                    </div>
                    
                    <p>Se hai domande, non esitare a contattarci:</p>
                    <p><strong>Email:</strong> ' . EMAIL_REPLY_TO . '<br>
                    <strong>Sito web:</strong> <a href="' . BASE_URL . '">' . BASE_URL . '</a></p>
                </div>
                
                <div class="footer">
                    <p>© ' . date('Y') . ' Josetta Saffirio. Tutti i diritti riservati.</p>
                    <p>Questa email è stata inviata a ' . htmlspecialchars($userName) . '</p>
                </div>
            </div>
        </body>
        </html>';
    }
    
    /**
     * Template testo di benvenuto
     */
    private function getWelcomeTextTemplate($userName, $data) {
        return "Ciao " . $userName . "!

Grazie per esserti registrato alla nostra piattaforma Josetta Saffirio. Siamo felici di averti con noi!

Con il tuo account potrai:
- Prenotare degustazioni e tour della cantina
- Acquistare i nostri vini direttamente online
- Ricevere offerte esclusive e novità
- Partecipare a eventi speciali

Data di registrazione: " . date('d/m/Y') . "

Per accedere al tuo account: " . BASE_URL . "/admin/cantina_login.php

Se hai domande, contattaci:
Email: " . EMAIL_REPLY_TO . "
Sito web: " . BASE_URL . "

© " . date('Y') . " Josetta Saffirio. Tutti i diritti riservati.";
    }
}
?> 