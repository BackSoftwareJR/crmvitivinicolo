<?php
/**
 * EmailManager - Sistema centralizzato di email per Josetta Saffirio CRM
 * 
 * Gestisce l'invio di email tramite SMTP Hostinger con supporto per:
 * - Template HTML personalizzati
 * - Allegati
 * - Rate limiting
 * - Logging
 * - Retry automatico
 * - Anti-spam headers
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/TemplateManager.php';
require_once __DIR__ . '/RateLimiter.php';

class EmailManager {
    
    private $logger;
    private $templateManager;
    private $rateLimiter;
    private $lastError;
    private $connection;
    
    public function __construct() {
        $this->logger = new Logger();
        $this->templateManager = new TemplateManager();
        $this->rateLimiter = new RateLimiter();
        $this->lastError = null;
        $this->connection = null;
    }
    
    /**
     * Invia una email
     * 
     * @param string $to Destinatario
     * @param string $subject Oggetto
     * @param string $template Nome del template
     * @param array $data Dati per il template
     * @param array $options Opzioni aggiuntive
     * @return bool
     */
    public function send($to, $subject, $template, $data = [], $options = []) {
        try {
            // Validazione input
            if (!$this->validateEmail($to)) {
                throw new Exception("Indirizzo email destinatario non valido: $to");
            }
            
            if (empty($subject)) {
                throw new Exception("Oggetto email non può essere vuoto");
            }
            
            // Rate limiting
            if (!$this->rateLimiter->checkLimit($to)) {
                throw new Exception("Rate limit superato per: $to");
            }
            
            // Preparazione email
            $emailData = $this->prepareEmail($to, $subject, $template, $data, $options);
            
            // Invio email
            $result = $this->sendEmail($emailData);
            
            if ($result) {
                $this->logger->info("Email inviata con successo", [
                    'to' => $to,
                    'subject' => $subject,
                    'template' => $template
                ]);
                
                // Backup email se abilitato
                if (EMAIL_BACKUP_ENABLED) {
                    $this->backupEmail($emailData);
                }
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            $this->logger->error("Errore invio email", [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage()
            ]);
            
            // Retry automatico
            if (isset($options['retry']) && $options['retry'] < EMAIL_MAX_RETRIES) {
                sleep(EMAIL_RETRY_DELAY);
                $options['retry'] = ($options['retry'] ?? 0) + 1;
                return $this->send($to, $subject, $template, $data, $options);
            }
            
            return false;
        }
    }
    
    /**
     * Invia email di benvenuto
     */
    public function sendWelcome($userEmail, $userName, $data = []) {
        $templateData = array_merge([
            'user_name' => $userName,
            'welcome_date' => date('d/m/Y'),
            'login_url' => BASE_URL . '/login.php'
        ], $data);
        
        return $this->send(
            $userEmail,
            'Benvenuto su Josetta Saffirio',
            'welcome',
            $templateData,
            ['priority' => EMAIL_PRIORITY_HIGH]
        );
    }
    
    /**
     * Invia conferma prenotazione
     */
    public function sendBookingConfirmation($userEmail, $bookingData) {
        $templateData = [
            'booking_id' => $bookingData['id'],
            'event_title' => $bookingData['event_title'],
            'booking_date' => $bookingData['booking_date'],
            'guests_count' => $bookingData['guests_count'],
            'total_amount' => $bookingData['total_amount'],
            'event_location' => $bookingData['event_location'],
            'event_time' => $bookingData['event_time'],
            'user_name' => $bookingData['user_name']
        ];
        
        return $this->send(
            $userEmail,
            'Conferma Prenotazione - ' . $bookingData['event_title'],
            'booking_confirmation',
            $templateData,
            ['priority' => EMAIL_PRIORITY_HIGH]
        );
    }
    
    /**
     * Invia promemoria prenotazione
     */
    public function sendBookingReminder($userEmail, $bookingData) {
        $templateData = [
            'booking_id' => $bookingData['id'],
            'event_title' => $bookingData['event_title'],
            'booking_date' => $bookingData['booking_date'],
            'event_location' => $bookingData['event_location'],
            'event_time' => $bookingData['event_time'],
            'user_name' => $bookingData['user_name'],
            'days_until_event' => $bookingData['days_until_event']
        ];
        
        return $this->send(
            $userEmail,
            'Promemoria Prenotazione - ' . $bookingData['event_title'],
            'booking_reminder',
            $templateData,
            ['priority' => EMAIL_PRIORITY_NORMAL]
        );
    }
    
    /**
     * Invia notifica cancellazione
     */
    public function sendBookingCancellation($userEmail, $bookingData) {
        $templateData = [
            'booking_id' => $bookingData['id'],
            'event_title' => $bookingData['event_title'],
            'booking_date' => $bookingData['booking_date'],
            'user_name' => $bookingData['user_name'],
            'cancellation_reason' => $bookingData['cancellation_reason'] ?? 'Richiesta utente'
        ];
        
        return $this->send(
            $userEmail,
            'Cancellazione Prenotazione - ' . $bookingData['event_title'],
            'booking_cancellation',
            $templateData,
            ['priority' => EMAIL_PRIORITY_HIGH]
        );
    }
    
    /**
     * Invia reset password
     */
    public function sendPasswordReset($userEmail, $resetToken, $userName = '') {
        $templateData = [
            'user_name' => $userName,
            'reset_token' => $resetToken,
            'reset_url' => BASE_URL . '/reset-password.php?token=' . $resetToken,
            'expiry_time' => date('d/m/Y H:i', strtotime('+1 hour'))
        ];
        
        return $this->send(
            $userEmail,
            'Reset Password - Josetta Saffirio',
            'password_reset',
            $templateData,
            ['priority' => EMAIL_PRIORITY_HIGH]
        );
    }
    
    /**
     * Invia notifica amministratore
     */
    public function sendAdminNotification($adminEmail, $notificationData) {
        $templateData = [
            'notification_type' => $notificationData['type'],
            'notification_message' => $notificationData['message'],
            'timestamp' => date('d/m/Y H:i:s'),
            'details' => $notificationData['details'] ?? []
        ];
        
        return $this->send(
            $adminEmail,
            'Notifica Sistema - ' . $notificationData['type'],
            'admin_notification',
            $templateData,
            ['priority' => EMAIL_PRIORITY_HIGH]
        );
    }
    
    /**
     * Invia email di contatto
     */
    public function sendContactForm($adminEmail, $contactData) {
        $templateData = [
            'contact_name' => $contactData['name'],
            'contact_email' => $contactData['email'],
            'contact_subject' => $contactData['subject'],
            'contact_message' => $contactData['message'],
            'contact_date' => date('d/m/Y H:i:s')
        ];
        
        return $this->send(
            $adminEmail,
            'Nuovo Messaggio Contatto - ' . $contactData['subject'],
            'contact_form',
            $templateData,
            ['priority' => EMAIL_PRIORITY_NORMAL]
        );
    }
    
    /**
     * Prepara i dati dell'email
     */
    private function prepareEmail($to, $subject, $template, $data, $options) {
        // Dati di base
        $emailData = [
            'to' => $to,
            'subject' => $subject,
            'template' => $template,
            'data' => $data,
            'options' => $options,
            'from_name' => EMAIL_FROM_NAME,
            'from_address' => EMAIL_FROM_ADDRESS,
            'reply_to' => EMAIL_REPLY_TO,
            'charset' => EMAIL_CHARSET,
            'priority' => $options['priority'] ?? EMAIL_PRIORITY_NORMAL
        ];
        
        // Genera contenuto HTML
        $emailData['html_content'] = $this->templateManager->render($template, $data + $this->getLayoutI18n($data));
        
        // Genera contenuto testo
        $emailData['text_content'] = $this->templateManager->renderText($template, $data + $this->getLayoutI18n($data));
        
        // Aggiungi allegati se presenti
        if (isset($options['attachments'])) {
            $emailData['attachments'] = $this->validateAttachments($options['attachments']);
        }
        
        // Aggiungi headers anti-spam
        if (EMAIL_ANTI_SPAM_HEADERS) {
            $emailData['headers'] = $this->getAntiSpamHeaders();
        }
        
        return $emailData;
    }

    private function getLayoutI18n(array $data): array {
        $lang = strtolower(trim($data['language'] ?? 'it'));
        $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);
        return $isEn ? [
            'i18n_contact' => 'For any question write us at'
        ] : [
            'i18n_contact' => 'Per qualsiasi domanda scrivici a'
        ];
    }
    
    /**
     * Invia email personalizzata con contenuto HTML e testo
     * 
     * @param string $to Destinatario
     * @param string $subject Oggetto
     * @param string $htmlContent Contenuto HTML
     * @param string $textContent Contenuto testo (opzionale)
     * @param array $options Opzioni aggiuntive
     * @return bool
     */
    public function sendCustomEmail($to, $subject, $htmlContent, $textContent = '', $options = []) {
        try {
            // Validazione input
            if (!$this->validateEmail($to)) {
                throw new Exception("Indirizzo email destinatario non valido: $to");
            }
            
            if (empty($subject)) {
                throw new Exception("Oggetto email non può essere vuoto");
            }
            
            if (empty($htmlContent)) {
                throw new Exception("Contenuto HTML non può essere vuoto");
            }
            
            // Rate limiting
            if (!$this->rateLimiter->checkLimit($to)) {
                throw new Exception("Rate limit superato per: $to");
            }
            
            // Prepara i dati per l'email
            $emailData = [
                'to' => $to,
                'subject' => $subject,
                'html_content' => $htmlContent,
                'text_content' => $textContent,
                'from_name' => EMAIL_FROM_NAME,
                'from_address' => EMAIL_FROM_ADDRESS,
                'reply_to' => EMAIL_REPLY_TO,
                'priority' => $options['priority'] ?? EMAIL_PRIORITY_NORMAL,
                'charset' => EMAIL_CHARSET
            ];
            
            // Invio email
            $result = $this->sendEmail($emailData);
            
            if ($result) {
                $this->logger->info("Email personalizzata inviata con successo", [
                    'to' => $to,
                    'subject' => $subject
                ]);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            $this->logger->error("Errore invio email personalizzata", [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }
    
    /**
     * Invia l'email tramite SMTP
     */
    private function sendEmail($emailData) {
        // Tenta invio con mail(), poi fallback a PHPMailer se disponibile
        $headers = $this->buildHeaders($emailData);

        // In modalità test, reindirizza a email di test
        if (EMAIL_TEST_MODE) {
            $emailData['to'] = EMAIL_TEST_RECIPIENT;
        }

        $result = @mail(
            $emailData['to'],
            $emailData['subject'],
            $emailData['html_content'],
            $headers
        );

        if ($result) {
            return true;
        }

        // Fallback: PHPMailer via SMTP
        if (!class_exists('PHPMailerManager')) {
            require_once __DIR__ . '/PHPMailerManager.php';
        }
        if (class_exists('PHPMailerManager')) {
            $pm = new PHPMailerManager();
            $pmResult = $pm->sendEmail(
                $emailData['to'],
                $emailData['subject'],
                $emailData['html_content'],
                $emailData['text_content'] ?? '',
                ['priority' => $emailData['priority'] ?? EMAIL_PRIORITY_NORMAL]
            );
            if ($pmResult) {
                return true;
            }
        }

        throw new Exception("Errore nell'invio dell'email (mail() e PHPMailer fallback falliti)");
    }
    
    /**
     * Costruisce gli headers dell'email
     */
    private function buildHeaders($emailData) {
        $headers = [];
        
        $headers[] = 'From: ' . $emailData['from_name'] . ' <' . $emailData['from_address'] . '>';
        $headers[] = 'Reply-To: ' . $emailData['reply_to'];
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=' . $emailData['charset'];
        $headers[] = 'X-Mailer: Josetta Saffirio CRM Email System';
        $headers[] = 'X-Priority: ' . $emailData['priority'];
        
        // Headers anti-spam
        if (isset($emailData['headers'])) {
            $headers = array_merge($headers, $emailData['headers']);
        }
        
        return implode("\r\n", $headers);
    }
    
    /**
     * Valida indirizzo email
     */
    private function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Valida allegati
     */
    private function validateAttachments($attachments) {
        $validAttachments = [];
        
        foreach ($attachments as $attachment) {
            if (!file_exists($attachment['path'])) {
                $this->logger->warning("Allegato non trovato", ['path' => $attachment['path']]);
                continue;
            }
            
            $fileSize = filesize($attachment['path']);
            if ($fileSize > EMAIL_MAX_ATTACHMENT_SIZE) {
                $this->logger->warning("Allegato troppo grande", [
                    'path' => $attachment['path'],
                    'size' => $fileSize
                ]);
                continue;
            }
            
            $extension = strtolower(pathinfo($attachment['path'], PATHINFO_EXTENSION));
            if (!in_array($extension, EMAIL_ALLOWED_ATTACHMENTS)) {
                $this->logger->warning("Tipo di allegato non consentito", [
                    'path' => $attachment['path'],
                    'extension' => $extension
                ]);
                continue;
            }
            
            $validAttachments[] = $attachment;
        }
        
        return $validAttachments;
    }
    
    /**
     * Headers anti-spam
     */
    private function getAntiSpamHeaders() {
        return [
            'X-Auto-Response-Suppress: All',
            'Precedence: bulk',
            'X-MS-Exchange-Transport-FromDomain: josettasaffirio.backsoftware.it',
            'List-Unsubscribe: <mailto:unsubscribe@josettasaffirio.backsoftware.it>',
            'List-Unsubscribe-Post: List-Unsubscribe=One-Click'
        ];
    }
    
    /**
     * Backup email
     */
    private function backupEmail($emailData) {
        $backupFile = EMAIL_BACKUP_PATH . 'email_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.json';
        
        $backupData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $emailData['to'],
            'subject' => $emailData['subject'],
            'template' => $emailData['template'],
            'data' => $emailData['data'],
            'html_content' => $emailData['html_content']
        ];
        
        file_put_contents($backupFile, json_encode($backupData, JSON_PRETTY_PRINT));
    }
    
    /**
     * Ottiene l'ultimo errore
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Test connessione SMTP
     */
    public function testConnection() {
        try {
            // Test base con mail()
            $testResult = mail(
                EMAIL_TEST_RECIPIENT,
                'Test Connessione SMTP - ' . date('Y-m-d H:i:s'),
                'Test email dal sistema Josetta Saffirio CRM',
                'From: ' . EMAIL_FROM_NAME . ' <' . EMAIL_FROM_ADDRESS . '>'
            );
            
            if ($testResult) {
                $this->logger->info("Test connessione SMTP riuscito");
                return true;
            } else {
                throw new Exception("Test connessione SMTP fallito");
            }
            
        } catch (Exception $e) {
            $this->logger->error("Errore test connessione SMTP", ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Pulisce i backup vecchi
     */
    public function cleanupOldBackups() {
        if (!EMAIL_BACKUP_ENABLED) {
            return;
        }
        
        $backupFiles = glob(EMAIL_BACKUP_PATH . 'email_*.json');
        $cutoffTime = time() - (EMAIL_BACKUP_RETENTION_DAYS * 24 * 60 * 60);
        
        foreach ($backupFiles as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                $this->logger->info("Backup email rimosso", ['file' => $file]);
            }
        }
    }
    
    /**
     * Invia email di benvenuto (versione migliorata)
     */
    public function sendWelcomeEmail($userEmail, $userName, $data = []) {
        try {
            $startTime = microtime(true);
            
            $templateData = array_merge([
                'user_name' => $userName,
                'welcome_date' => date('d/m/Y'),
                'login_url' => BASE_URL . '/admin/cantina_login.php',
                'support_email' => EMAIL_REPLY_TO,
                'website_url' => BASE_URL
            ], $data);
            
            $result = $this->send(
                $userEmail,
                'Benvenuto su Josetta Saffirio - ' . $userName,
                'welcome',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di conferma ricezione richiesta Wine Club
     */
    public function sendWineClubRequestEmail($userEmail, $userName) {
        try {
            $startTime = microtime(true);
            
            $templateData = [
                'user_name' => $userName,
                'wine_club_url' => BASE_URL . '/public/wine-club.php',
                'support_email' => EMAIL_REPLY_TO,
                'website_url' => BASE_URL
            ];
            
            $result = $this->send(
                $userEmail,
                'Abbiamo ricevuto la tua richiesta di iscrizione | Saffirio Wine Club',
                'wine_club_request',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di conferma ricezione richiesta abbonamento
     */
    public function sendSubscriptionRequestEmail($userEmail, $userName, $subscriptionData) {
        try {
            $startTime = microtime(true);
            
            // Determina i dettagli dell'abbonamento
            $subscriptionName = $subscriptionData['type'] === 'box_12' ? 'Abbonamento Cru (12 bottiglie)' : 'Abbonamento Radici (6 bottiglie)';
            $duration = '4 mesi';
            $amount = $subscriptionData['type'] === 'box_12' ? '290,00' : '150,00';
            $description = $subscriptionData['type'] === 'box_12' 
                ? 'Box con 12 bottiglie selezionate dalla cantina ogni mese, con etichette esclusive e rarità della nostra produzione.'
                : 'Box con 6 bottiglie selezionate dalla cantina ogni mese, perfette per scoprire i nostri vini più rappresentativi.';
            
            $templateData = [
                'user_name' => $userName,
                'subscription_name' => $subscriptionName,
                'duration' => $duration,
                'amount' => $amount,
                'subscription_description' => $description,
                'faq_url' => BASE_URL . '/public/wine-club.php#faq'
            ];
            
            $result = $this->send(
                $userEmail,
                'Abbiamo ricevuto la tua richiesta di abbonamento | Saffirio Wine Club',
                'subscription_request',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di pagamento abbonamento
     */
    public function sendSubscriptionPaymentEmail($userEmail, $userName, $subscriptionData, $paymentLink) {
        try {
            $startTime = microtime(true);
            
            // Determina i dettagli dell'abbonamento
            $subscriptionName = $subscriptionData['type'] === 'box_12' ? 'Abbonamento Cru (12 bottiglie)' : 'Abbonamento Radici (6 bottiglie)';
            $duration = '4 mesi';
            $amount = number_format($subscriptionData['price'], 2, ',', '.');
            $description = $subscriptionData['type'] === 'box_12' 
                ? 'Box con 12 bottiglie selezionate dalla cantina ogni mese, con etichette esclusive e rarità della nostra produzione.'
                : 'Box con 6 bottiglie selezionate dalla cantina ogni mese, perfette per scoprire i nostri vini più rappresentativi.';
            
            $templateData = [
                'user_name' => $userName,
                'subscription_name' => $subscriptionName,
                'duration' => $duration,
                'amount' => $amount,
                'subscription_description' => $description,
                'payment_link' => $paymentLink,
                'faq_url' => BASE_URL . '/public/wine-club.php#faq'
            ];
            
            $result = $this->send(
                $userEmail,
                'Conferma il tuo abbonamento | Saffirio Wine Club',
                'subscription_payment',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia notifica admin per eventi del sistema
     */
    public function sendAdminNotificationEmail($notificationTitle, $notificationContent, $notificationContentText = '') {
        try {
            $startTime = microtime(true);
            
            // Se non è stato fornito il contenuto testo, usa quello HTML senza tag
            if (empty($notificationContentText)) {
                $notificationContentText = strip_tags($notificationContent);
            }
            
            $templateData = [
                'notification_title' => $notificationTitle,
                'notification_content' => $notificationContent,
                'notification_content_text' => $notificationContentText
            ];
            
            $result = $this->send(
                ADMIN_NOTIFICATION_EMAIL,
                '[Sistema] ' . $notificationTitle,
                'admin_notification',
                $templateData,
                ['priority' => EMAIL_PRIORITY_NORMAL]
            );
            
            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');
            
            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => ADMIN_NOTIFICATION_EMAIL
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di conferma prenotazione (versione migliorata)
     */
    public function sendBookingConfirmationEmail($userEmail, $bookingData) {
        try {
            $startTime = microtime(true);

            // Language and totals
            $langValue = $bookingData['language'] ?? '';
            if (empty($langValue) && !empty($bookingData['selected_language'])) {
                $langValue = $bookingData['selected_language'];
            }
            $lang = strtolower(trim($langValue ?: 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            $amount = (float)($bookingData['final_amount'] ?? $bookingData['total_amount'] ?? 0);
            $formattedTotal = number_format($amount, 2, ',', '.');

            // i18n strings
            $i18n = $isEn ? [
                'i18n_subject' => 'We are pleased to confirm your experience | Cantina Saffirio',
                'i18n_hi' => 'Hi',
                'i18n_opening' => 'we are pleased to inform you that your experience has been confirmed.',
                'i18n_details_title' => 'Your booking details',
                'i18n_experience' => 'Experience',
                'i18n_date' => 'Date',
                'i18n_time' => 'Time',
                'i18n_people' => 'Visitors',
                'i18n_total' => 'Total',
                'i18n_info_title' => 'Some essential information',
                'i18n_info_1' => 'Please be punctual to enjoy the experience to the fullest. In case of a delay of over 30 minutes, we may not be able to guarantee the experience as planned.',
                'i18n_info_2' => 'Pets are welcome, but for health and hygiene reasons they are not allowed into the cellar.',
                'i18n_info_3' => 'If your experience is outdoors, remember to bring spare shoes and wear comfortable clothing.',
                'i18n_info_4' => 'In case of bad weather, you can cancel within the indicated terms or come to the winery and we will arrange an alternative indoor experience.',
                'i18n_payment' => 'Paying for the experience at the winery: we accept cash, credit cards (not American Express) and Satispay.',
                'i18n_directions' => 'Directions:',
                'i18n_map_cta' => 'Click here for the map and discover the route',
                'i18n_manage' => 'You can manage, change or cancel your booking from your personal area:',
                'i18n_manage_cta' => 'Manage your booking',
                'i18n_closing' => 'We look forward to welcoming you to the winery!',
                'i18n_soon' => 'See you soon,',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'The Saffirio team'
            ] : [
                'i18n_subject' => 'Ti confermiamo la tua esperienza | Cantina Saffirio',
                'i18n_subject_heading' => 'TI CONFERMIAMO LA TUA ESPERIENZA',
                'i18n_hi' => 'Ciao',
                'i18n_opening' => 'siamo felici di comunicarti che la tua esperienza è confermata.',
                'i18n_details_title' => 'I DETTAGLI DELLA TUA PRENOTAZIONE',
                'i18n_experience' => 'Esperienza',
                'i18n_date' => 'Data',
                'i18n_time' => 'Orario',
                'i18n_people' => 'Numero di persone',
                'i18n_total' => 'Totale',
                'i18n_info_title' => 'ALCUNE INFORMAZIONI CHE DEVI SAPERE',
                'i18n_info_1' => 'Ti invitiamo a rispettare l\'orario concordato per permetterti di vivere a pieno l\'esperienza dedicandoti il tempo e la cura che meriti.',
                'i18n_info_2' => 'Ti ricordiamo che, in caso di ritardo superiore ai 30 minuti, potremmo non riuscire a garantire lo svolgimento dell\'esperienza come previsto.',
                'i18n_info_3' => 'Se dovessi avere imprevisti, puoi scriverci a info@josettasaffirio.it o chiamarci al numero +39 0173 787278.',
                'i18n_info_4' => 'Ti ricordiamo che gli animali sono i benvenuti, ma per motivi igienico-sanitari non possono accedere alla cantina.',
                'i18n_info_5' => 'Se la tua esperienza sarà in esterna ricordati le scarpe di ricambio. Ti consigliamo anche un abbigliamento comodo.',
                'i18n_info_6' => 'In caso di maltempo per le esperienze in esterna potrai cancellare la prenotazione entro i termini indicati oppure puoi recarti in cantina dove penseremo ad un\'esperienza alternativa al riparo.',
                'i18n_payment' => 'Per il pagamento in cantina: accettiamo contanti, carte di credito (no American Express) e Satispay.',
                'i18n_directions' => 'Come raggiungerci:',
                'i18n_map_cta' => 'Clicca qui per la mappa e scopri il percorso',
                'i18n_manage' => 'Puoi gestire in autonomia la tua prenotazione:',
                'i18n_manage_autonomy' => 'Gestisci in autonomia la tua prenotazione: puoi modificarla o cancellarla dalla tua area personale.',
                'i18n_cancellation_free' => 'Cancellazione gratuita fino a 24 ore prima',
                'i18n_cancellation_50' => 'Oltre le 24h: rimborso del 50%',
                'i18n_manage_cta' => 'Gestisci la tua prenotazione',
                'i18n_how_to_reach' => 'Come raggiungerci: clicca qui per la mappa e scopri il percorso.',
                'i18n_doubts' => 'Hai qualche dubbio? Scrivici a info@josettasaffirio.com oppure consulta sezione FAQ nella pagina dell\'esperienza che hai scelto.',
                'i18n_closing' => 'Ti aspettiamo in cantina!',
                'i18n_soon' => 'A presto',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'Il team Saffirio'
            ];

            $templateData = [
                'user_name' => $bookingData['user_name'] ?? '',
                'event_title' => $bookingData['event_title'] ?? $bookingData['experience_title'] ?? '',
                'booking_date' => $bookingData['booking_date'] ?? '',
                'event_time' => $bookingData['event_time'] ?? ($bookingData['booking_time'] ?? ''),
                'guests_count' => $bookingData['guests_count'] ?? 0,
                'event_location' => $bookingData['event_location'] ?? '',
                'total_amount' => $formattedTotal,
                'manage_url' => BASE_URL . '/dashboard.php',
                'login_url' => BASE_URL . '/login.php',
                'map_url' => 'https://maps.google.com/?q=Josetta+Saffirio+Localit%C3%A0+Castelletto+39+Monforte+d%27Alba'
            ] + $i18n;

            $result = $this->send(
                $userEmail,
                $i18n['i18n_subject'],
                'booking_confirmation',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            }
            return [
                'success' => false,
                'error' => $this->getLastError(),
                'email_id' => $emailId,
                'send_time' => $sendTime
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'emailId' => uniqid('email_'),
                'send_time' => 0
            ];
        }
    }

    /**
     * Invia email di conferma ordine Wine Club
     */
    public function sendWineClubOrderConfirmationEmail($userEmail, $orderData) {
        try {
            $startTime = microtime(true);

            // Prepara i dati per il template
            $templateData = [
                'user_name' => $orderData['user_name'] ?? 'Cliente',
                'order_number' => $orderData['order_number'] ?? '',
                'order_date' => $orderData['order_date'] ?? date('d/m/Y H:i'),
                'order_status' => $orderData['order_status'] ?? 'Confermato',
                'payment_method' => $orderData['payment_method'] ?? 'Carta di credito',
                'total_amount' => $orderData['total_amount'] ?? '0.00',
                'subtotal' => $orderData['subtotal'] ?? '0.00',
                'order_items' => $orderData['order_items'] ?? '',
                'order_items_text' => $orderData['order_items_text'] ?? '',
                'shipping_row' => $orderData['shipping_row'] ?? '',
                'shipping_text' => $orderData['shipping_text'] ?? '',
                'discount_row' => $orderData['discount_row'] ?? '',
                'discount_text' => $orderData['discount_text'] ?? '',
                'shipping_address' => $orderData['shipping_address'] ?? '',
                'my_orders_url' => $orderData['my_orders_url'] ?? (BASE_URL . '/wine-club-myorders.php'),
                'site_url' => BASE_URL,
                'brand_color' => '#C9A961',
                'site_name' => 'Josetta Saffirio',
                'terms_url' => $orderData['terms_url'] ?? (BASE_URL . '/privacy-policy.php'),
                'privacy_url' => $orderData['privacy_url'] ?? (BASE_URL . '/privacy-policy.php')
            ];

            $subject = 'Conferma ordine ' . ($orderData['order_number'] ?? '') . ' - Josetta Saffirio Wine Club';

            $result = $this->send(
                $userEmail,
                $subject,
                'wine_club_order_confirmation',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            }
            return [
                'success' => false,
                'error' => $this->getLastError(),
                'email_id' => $emailId,
                'send_time' => $sendTime
            ];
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
     * Invia email di promemoria (24h prima) per una prenotazione confermata
     */
    public function sendBookingReminderEmail($userEmail, $bookingData) {
        try {
            $startTime = microtime(true);

            if (empty($userEmail)) {
                return [ 'success' => false, 'error' => 'Email destinatario mancante', 'send_time' => 0 ];
            }

            // Normalizzazione lingua (fallback IT)
            $langValue = $bookingData['language'] ?? '';
            if (empty($langValue) && !empty($bookingData['selected_language'])) {
                $langValue = $bookingData['selected_language'];
            }
            $lang = strtolower(trim($langValue ?: 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            // Soggetto
            $subject = $isEn ? 'See you tomorrow – Cantina Saffirio' : 'Ci vediamo domani – Cantina Saffirio';

            // Dati template
            $templateData = [
                'user_name' => $bookingData['user_name'] ?? '',
                'event_title' => $bookingData['event_title'] ?? $bookingData['experience_title'] ?? '',
                'booking_date' => $bookingData['booking_date'] ?? '',
                'event_time' => $bookingData['event_time'] ?? ($bookingData['booking_time'] ?? ''),
                'guests_count' => $bookingData['guests_count'] ?? 0,
                'contact_email' => 'info@josettasaffirio.it',
                'contact_phone' => '+39 0173 787278',
                'manage_url' => defined('BASE_URL') ? (BASE_URL . '/dashboard.php') : '/dashboard.php',
                'map_url' => 'https://maps.google.com/?q=Josetta+Saffirio+Localit%C3%A0+Castelletto+39+Monforte+d%27Alba'
            ];

            // Template per lingua
            $templateName = $isEn ? 'booking_reminder_en' : 'booking_reminder';

            $result = $this->send(
                $userEmail,
                $subject,
                $templateName,
                $templateData,
                ['priority' => EMAIL_PRIORITY_NORMAL]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            }
            return [
                'success' => false,
                'error' => $this->getLastError(),
                'email_id' => $emailId,
                'send_time' => $sendTime
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'emailId' => uniqid('email_'),
                'send_time' => 0
            ];
        }
    }

    /**
     * Invia email di follow-up 48h dopo l'esperienza
     * - Contenuto multilingua IT/EN
     * - Scegli template in base a wine club membership:
     *   * Non membri: booking_followup / booking_followup_en (con invito Wine Club)
     *   * Membri: booking_followup_member / booking_followup_member_en (senza invito)
     */
    public function sendBookingFollowUpEmail($userEmail, $bookingData) {
        try {
            $startTime = microtime(true);

            if (empty($userEmail)) {
                return [ 'success' => false, 'error' => 'Email destinatario mancante', 'send_time' => 0 ];
            }

            // Normalizza lingua (fallback IT)
            $langValue = $bookingData['language'] ?? '';
            if (empty($langValue) && !empty($bookingData['selected_language'])) {
                $langValue = $bookingData['selected_language'];
            }
            $lang = strtolower(trim($langValue ?: 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            // Verifica se l'utente è membro attivo del Wine Club
            $isWineClubMember = !empty($bookingData['is_wine_club_member']);

            // Soggetto e CTA
            $subject = $isEn
                ? 'Thank you for taking part in an experience with us – Cantina Saffirio'
                : 'Grazie per la tua esperienza trascorsa con noi – Cantina Saffirio';

            // Dati template condivisi
            $templateData = [
                'user_name' => $bookingData['user_name'] ?? '',
                'experience_title' => $bookingData['experience_title'] ?? ($bookingData['event_title'] ?? ''),
                'wine_club_url' => $bookingData['wine_club_url'] ?? 'https://josettasaffirio.com/wine-club',
                'cta_text' => $isEn ? 'Discover the Saffirio Wine Club' : 'Scopri il Saffirio Wine Club',
                'language' => $lang
            ];

            // Scelta template in base a membership Wine Club
            if ($isWineClubMember) {
                // Template per membri Wine Club (senza invito al club)
                $templateName = $isEn ? 'booking_followup_member_en' : 'booking_followup_member';
            } else {
                // Template standard con invito al Wine Club
                $templateName = $isEn ? 'booking_followup_en' : 'booking_followup';
            }

            $result = $this->send(
                $userEmail,
                $subject,
                $templateName,
                $templateData,
                ['priority' => EMAIL_PRIORITY_NORMAL]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail,
                    'template_used' => $templateName,
                    'is_wine_club_member' => $isWineClubMember
                ];
            }
            return [
                'success' => false,
                'error' => $this->getLastError(),
                'email_id' => $emailId,
                'send_time' => $sendTime
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'emailId' => uniqid('email_'),
                'send_time' => 0
            ];
        }
    }

    /**
     * Invia email di approvazione modifica prenotazione
     */
    public function sendBookingModificationApproved($userEmail, $requestData) {
        try {
            $startTime = microtime(true);

            // Determina lingua
            $lang = strtolower(trim($requestData['language'] ?? 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            // i18n strings
            $i18n = $isEn ? [
                'i18n_subject_heading' => 'MODIFICATION REQUEST APPROVED',
                'i18n_subject' => 'Modification request approved',
                'i18n_hi' => 'Hi',
                'i18n_opening' => 'We are pleased to inform you that your booking has been updated according to your requests.',
                'i18n_current_details' => 'ORIGINAL BOOKING DETAILS',
                'i18n_experience' => 'Experience',
                'i18n_current_date' => 'Original Date',
                'i18n_current_guests' => 'Original Guests',
                'i18n_request_type' => 'Request Type',
                'i18n_closing' => 'Kind regards',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'The Saffirio team'
            ] : [
                'i18n_subject_heading' => 'RICHIESTA DI MODIFICA APPROVATA',
                'i18n_subject' => 'Richiesta di modifica approvata',
                'i18n_hi' => 'Ciao',
                'i18n_opening' => 'siamo lieti di informarti che la tua prenotazione è stata aggiornata secondo le tue richieste.',
                'i18n_current_details' => 'DETTAGLI PRENOTAZIONE ORGINALE',
                'i18n_experience' => 'Esperienza',
                'i18n_current_date' => 'Data Originale',
                'i18n_current_guests' => 'Ospiti Originali',
                'i18n_request_type' => 'Tipo Richiesta',
                'i18n_closing' => 'Un caro saluto',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'Il team Saffirio'
            ];

            // Mappa tipo richiesta
            $requestTypeMap = [
                'cancel_booking' => $isEn ? 'Booking Cancellation' : 'Cancellazione Prenotazione',
                'modify_date' => $isEn ? 'Date/Time Modification' : 'Modifica Data/Orario',
                'modify_guests' => $isEn ? 'Guest Count Modification' : 'Modifica Numero Ospiti',
            ];

            $templateData = [
                'user_name' => $requestData['user_name'] ?? '',
                'experience_title' => $requestData['experience_title'] ?? '',
                'current_booking_date' => date('d/m/Y', strtotime($requestData['current_booking_date'])),
                'current_booking_time' => $requestData['current_booking_time'],
                'current_guests_count' => $requestData['current_guests_count'],
                'request_type_label' => $requestTypeMap[$requestData['request_type']] ?? ($requestData['request_type'] ?? ''),
                'has_changes' => !empty($requestData['requested_booking_date']) || !empty($requestData['requested_guests_count']),
                'new_booking_date' => $requestData['requested_booking_date'] ? date('d/m/Y', strtotime($requestData['requested_booking_date'])) : null,
                'new_booking_time' => $requestData['requested_booking_time'] ?? null,
                'new_guests_count' => $requestData['requested_guests_count'] ?? null,
                'manage_url' => BASE_URL . '/dashboard.php',
                'language' => $lang
            ];

            // Merge i18n strings
            $templateData = array_merge($templateData, $i18n);

            $result = $this->send(
                $userEmail,
                $i18n['i18n_subject'],
                'booking_modification_approved',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di rifiuto modifica prenotazione
     */
    public function sendBookingModificationRejected($userEmail, $requestData, $rejectionReason = '') {
        try {
            $startTime = microtime(true);

            // Determina lingua
            $lang = strtolower(trim($requestData['language'] ?? 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            // i18n strings
            $i18n = $isEn ? [
                'i18n_subject' => 'UPDATE ON YOUR MODIFICATION REQUEST',
                'i18n_hi' => 'Hi',
                'i18n_opening' => 'Regarding your booking modification request for the experience ' . $requestData['experience_title'] . ', unfortunately we were unable to accommodate your request.',
                'i18n_reason_title' => 'REASON',
                'i18n_original_booking' => 'YOUR ORIGINAL BOOKING',
                'i18n_experience' => 'Experience',
                'i18n_date' => 'Date',
                'i18n_guests' => 'Guests',
                'i18n_status' => 'Status',
                'i18n_confirmed' => 'Confirmed',
                'i18n_original_confirmed' => 'Your original booking remains confirmed with the original details. If you wish to make a new request or have questions, please don\'t hesitate to contact us.',
                'i18n_manage_autonomy' => 'Manage your booking independently: you can modify or cancel it from your personal area.',
                'i18n_cancellation_free' => 'Free cancellation up to 24 hours before',
                'i18n_cancellation_50' => 'After 24h: 50% refund',
                'i18n_manage_cta' => 'Manage your booking',
                'i18n_contact_us' => 'Contact Us',
                'i18n_closing' => 'If you have any questions, please don\'t hesitate to contact us.',
                'i18n_contact' => 'For any questions, contact us at',
                'i18n_doubts' => 'Do you have any questions? Write to us at info@josettasaffirio.com or consult the FAQ section on the experience page you chose.',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'The Saffirio team'
            ] : [
                'i18n_subject' => 'AGGIORNAMENTO SULLA TUA RICHIESTA DI MODIFICA',
                'i18n_hi' => 'Ciao',
                'i18n_opening' => 'Riguardo alla tua richiesta di modifica per l\'esperienza ' . $requestData['experience_title'] . ', purtroppo non siamo riusciti ad accogliere la tua richiesta.',
                'i18n_reason_title' => 'MOTIVO',
                'i18n_original_booking' => 'LA TUA PRENOTAZIONE ORIGINALE',
                'i18n_experience' => 'Esperienza',
                'i18n_date' => 'Data',
                'i18n_guests' => 'Ospiti',
                'i18n_status' => 'Stato',
                'i18n_confirmed' => 'Confermata',
                'i18n_original_confirmed' => 'La tua prenotazione originale rimane confermata con i dettagli originali. Se desideri fare una nuova richiesta o hai domande, non esitare a contattarci.',
                'i18n_manage_autonomy' => 'Gestisci in autonomia la tua prenotazione: puoi modificarla o cancellarla dalla tua area personale.',
                'i18n_cancellation_free' => 'Cancellazione gratuita fino a 24 ore prima',
                'i18n_cancellation_50' => 'Oltre le 24h: rimborso del 50%',
                'i18n_manage_cta' => 'Gestisci la tua prenotazione',
                'i18n_contact_us' => 'Contattaci',
                'i18n_closing' => 'Se hai domande, non esitare a contattarci.',
                'i18n_contact' => 'Per qualsiasi domanda scrivici a',
                'i18n_doubts' => 'Hai qualche dubbio? Scrivici a info@josettasaffirio.com oppure consulta sezione FAQ nella pagina dell\'esperienza che hai scelto.',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'Il team Saffirio'
            ];

            $templateData = [
                'user_name' => $requestData['user_name'] ?? '',
                'experience_title' => $requestData['experience_title'] ?? '',
                'current_booking_date' => date('d/m/Y', strtotime($requestData['current_booking_date'])),
                'current_booking_time' => $requestData['current_booking_time'],
                'current_guests_count' => $requestData['current_guests_count'],
                'rejection_reason' => $rejectionReason,
                'contact_url' => BASE_URL . '/contact.php',
                'manage_url' => BASE_URL . '/dashboard.php',
                'login_url' => BASE_URL . '/login.php',
                'language' => $lang
            ];

            // Merge i18n strings
            $templateData = array_merge($templateData, $i18n);

            $result = $this->send(
                $userEmail,
                $i18n['i18n_subject'],
                'booking_modification_rejected',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email RICHIESTA di prenotazione con template selezionabile
     * $templateKey: 'classico' | 'authentic_experience'
     */
    public function sendBookingRequestEmail($userEmail, $bookingData, $templateKey = 'classico') {
        try {
            $startTime = microtime(true);

            $templateMap = [
                'classico' => 'booking_request_classic',
                'authentic_experience' => 'booking_request_authentic'
            ];
            $templateName = $templateMap[$templateKey] ?? $templateMap['classico'];

            // i18n strings (IT/EN) based on language
            $lang = strtolower(trim($bookingData['language'] ?? 'it'));
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            $i18n = $isEn ? [
                'i18n_subject_heading' => 'BOOKING REQUEST',
                'i18n_subject' => 'We have received your booking request – Cantina Saffirio',
                'i18n_hi' => 'Hi',
                'i18n_thanks' => 'thank you for deciding to share your experience in the Langhe with us.',
                'i18n_body_1' => 'We have received your request and are checking our availability to ensure you receive the best possible welcome, with the patience and dedication that we are renowned for, ensuring that your experience is unhurried, giving you the chance to appreciate the beauty of time.',
                'i18n_body_2' => 'Please wait for our second email, which will officially confirm your experience. You won’t be billed for anything until then.',
                'i18n_details_title' => 'The details of your request',
                'i18n_location' => 'Location',
                'i18n_experience' => 'Experience',
                'i18n_date' => 'Date',
                'i18n_time' => 'Time',
                'i18n_people' => 'Number of visitors',
                'i18n_language' => 'Language',
                'i18n_messages' => 'Messages',
                'i18n_manage_text' => 'You can manage, change or cancel your request from your personal area.',
                'i18n_manage_cta' => 'Manage your booking',
                'i18n_closing' => 'We look forward to welcoming you and sharing together the infinite beauty of the Langhe and the story of our wines, enjoying the slow pace of nature.',
                'i18n_closing_auth' => 'We look forward to welcoming you and sharing together the infinite beauty of the Langhe and the story of extraordinary wines, enjoying the slow pace of nature.',
                'i18n_soon' => 'See you soon,',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'The Saffirio team',
                'i18n_pay_at_cellar' => 'Pay directly at the winery on the day of your experience.'
            ] : [
                'i18n_subject_heading' => 'RICHIESTA DI PRENOTAZIONE',
                'i18n_subject' => 'Abbiamo ricevuto la tua richiesta di prenotazione – Cantina Saffirio',
                'i18n_hi' => 'Ciao',
                'i18n_thanks' => 'grazie per aver scelto di vivere con noi la tua esperienza nelle Langhe.',
                'i18n_body_1' => 'Abbiamo ricevuto la tua richiesta e stiamo <strong>verificando la disponibilità</strong> per garantirti la miglior accoglienza con la pazienza e la dedizione necessarie a farti vivere un\'esperienza autentica, assaporando la bellezza del tempo senza fretta.',
                'i18n_body_2' => '<strong>Attendi la nostra seconda email di conferma</strong>, Solo con quella la tua esperienza sarà confermata ufficialmente. Fino a quel momento, nessun importo ti verrà addebitato.',
                'i18n_details_title' => 'I DETTAGLI DELLA TUA RICHIESTA',
                'i18n_location' => 'Luogo',
                'i18n_experience' => 'Esperienza',
                'i18n_date' => 'Data',
                'i18n_time' => 'Orario',
                'i18n_people' => 'Numero di persone',
                'i18n_language' => 'Lingua',
                'i18n_messages' => 'Messaggi',
                'i18n_manage_text' => 'Puoi gestire in autonomia la tua richiesta, modificarla o cancellarla dalla tua area personale.',
                'i18n_manage_autonomy' => 'Gestisci in autonomia la tua prenotazione: puoi modificarla o cancellarla dalla tua area personale.',
                'i18n_cancellation_free' => 'Cancellazione gratuita fino a 24 ore prima',
                'i18n_cancellation_50' => 'Oltre le 24h: rimborso del 50%',
                'i18n_manage_cta' => 'Gestisci la tua prenotazione',
                'i18n_how_to_reach' => 'Come raggiungerci: clicca qui per la mappa e scopri il percorso.',
                'i18n_doubts' => 'Hai qualche dubbio? Scrivici a info@josettasaffirio.com oppure consulta sezione FAQ nella pagina dell\'esperienza che hai scelto.',
                'i18n_closing' => 'Non vediamo l\'ora di accoglierti per condividere insieme l\'infinita bellezza delle Langhe e la storia dei nostri vini, immersi nel ritmo lento della natura.',
                'i18n_closing_new' => 'Non vediamo l\'ora di accoglierti in cantina per condividere un\'esperienza indimenticabile.',
                'i18n_closing_auth' => 'Non vediamo l\'ora di accoglierti per condividere insieme l\'infinita bellezza delle Langhe e la storia di vini straordinari, immersi nel ritmo lento della natura.',
                'i18n_soon' => 'A presto',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'Il team Saffirio',
                'i18n_pay_at_cellar' => 'Procederai al pagamento in cantina il giorno stesso dell\'esperienza.'
            ];

            // Normalizza lingua mostrabile
            $langValue = $bookingData['language'] ?? '';
            if (empty($langValue) && !empty($bookingData['selected_language'])) {
                $langValue = $bookingData['selected_language'];
            }
            $langDisplay = $langValue;
            $map = ['it' => 'italiano', 'en' => 'inglese', 'de' => 'tedesco', 'fr' => 'francese'];
            if (isset($map[strtolower($langDisplay)])) {
                $langDisplay = $map[strtolower($langDisplay)];
            }

            $amount = (float)($bookingData['final_amount'] ?? $bookingData['total_amount'] ?? 0);
            $formattedTotal = number_format($amount, 2, ',', '.');

            $templateData = [
                'user_name' => $bookingData['user_name'] ?? '',
                'experience_title' => $bookingData['experience_title'] ?? ($bookingData['event_title'] ?? ''),
                'booking_date' => $bookingData['booking_date'] ?? '',
                'booking_time' => $bookingData['booking_time'] ?? '',
                'guests_count' => $bookingData['guests_count'] ?? '',
                'language' => $langDisplay,
                'special_requests' => $bookingData['special_requests'] ?? '',
                'event_location' => $bookingData['event_location'] ?? 'Località Manzoni Soprani, Monforte d’Alba (CN)',
                'manage_url' => BASE_URL . '/dashboard.php',
                'login_url' => BASE_URL . '/login.php',
                'map_url' => 'https://maps.google.com/?q=Josetta+Saffirio+Localit%C3%A0+Castelletto+39+Monforte+d%27Alba',
                'total_amount' => $formattedTotal,
                'formatted_total' => $formattedTotal
            ];
            // Merge i18n strings
            $templateData = array_merge($templateData, $i18n);

            $result = $this->send(
                $userEmail,
                'Abbiamo ricevuto la tua richiesta di prenotazione – Cantina Saffirio',
                $templateName,
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di notifica spostamento prenotazione
     */
    public function sendBookingMoved($userEmail, $moveData) {
        try {
            $startTime = microtime(true);

            // Determina lingua
            $lang = strtolower(trim($moveData['language'] ?? 'it'));
            if (!in_array($lang, ['it', 'en', 'de', 'fr'])) {
                $lang = 'it';
            }
            
            $isEn = in_array($lang, ['en', 'english', 'inglese', 'eng']);

            // i18n strings
            $i18n = $isEn ? [
                'i18n_subject' => 'BOOKING MOVED',
                'i18n_hi' => 'Hello',
                'i18n_opening' => 'We inform you that your booking has been moved to a new date and time.',
                'i18n_experience_details' => 'EXPERIENCE DETAILS',
                'i18n_experience' => 'Experience',
                'i18n_guests' => 'Guests',
                'i18n_booking_id' => 'Booking ID',
                'i18n_old_date_title' => 'PREVIOUS DATE (CANCELLED)',
                'i18n_old_date' => 'Previous Date',
                'i18n_new_date_title' => 'NEW CONFIRMED DATE',
                'i18n_new_date' => 'New Date',
                'i18n_reason_title' => 'REASON FOR CHANGE',
                'i18n_confirmation_message' => 'Your booking is now confirmed for the new date. No action is required on your part.',
                'i18n_manage_autonomy' => 'Manage your booking independently: you can modify or cancel it from your personal area.',
                'i18n_cancellation_free' => 'Free cancellation up to 24 hours before',
                'i18n_cancellation_50' => 'After 24h: 50% refund',
                'i18n_manage_cta' => 'Manage your booking',
                'i18n_how_to_reach_label' => 'How to reach us',
                'i18n_map_cta' => 'Click here for the map and discover the route',
                'i18n_doubts' => 'Do you have any questions? Write to us at info@josettasaffirio.com or consult the FAQ section on the experience page you chose.',
                'i18n_closing' => 'We look forward to welcoming you to our winery!',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'The Saffirio team'
            ] : [
                'i18n_subject' => 'PRENOTAZIONE SPOSTATA',
                'i18n_hi' => 'Ciao',
                'i18n_opening' => 'Ti informiamo che la tua prenotazione è stata spostata a una nuova data e orario.',
                'i18n_experience_details' => 'DETTAGLI ESPERIENZA',
                'i18n_experience' => 'Esperienza',
                'i18n_guests' => 'Ospiti',
                'i18n_booking_id' => 'ID Prenotazione',
                'i18n_old_date_title' => 'DATA PRECEDENTE (CANCELLATA)',
                'i18n_old_date' => 'Data Precedente',
                'i18n_new_date_title' => 'NUOVA DATA CONFERMATA',
                'i18n_new_date' => 'Nuova Data',
                'i18n_reason_title' => 'MOTIVO DELLO SPOSTAMENTO',
                'i18n_confirmation_message' => 'La tua prenotazione è ora confermata per la nuova data. Non è richiesta alcuna azione da parte tua.',
                'i18n_manage_autonomy' => 'Gestisci in autonomia la tua prenotazione: puoi modificarla o cancellarla dalla tua area personale.',
                'i18n_cancellation_free' => 'Cancellazione gratuita fino a 24 ore prima',
                'i18n_cancellation_50' => 'Oltre le 24h: rimborso del 50%',
                'i18n_manage_cta' => 'Gestisci la tua prenotazione',
                'i18n_how_to_reach_label' => 'Come raggiungerci',
                'i18n_map_cta' => 'Clicca qui per la mappa e scopri il percorso',
                'i18n_doubts' => 'Hai qualche dubbio? Scrivici a info@josettasaffirio.com oppure consulta sezione FAQ nella pagina dell\'esperienza che hai scelto.',
                'i18n_closing' => 'Ti aspettiamo in cantina!',
                'i18n_tagline' => 'Taste the time',
                'i18n_team' => 'Il team Saffirio'
            ];

            $templateData = [
                'user_name' => $moveData['user_name'] ?? '',
                'experience_title' => $moveData['experience_title'] ?? '',
                'original_date' => $moveData['original_date'] ?? '',
                'original_time' => $moveData['original_time'] ?? '',
                'new_date' => $moveData['new_date'] ?? '',
                'new_time' => $moveData['new_time'] ?? '',
                'guests_count' => $moveData['guests_count'] ?? '',
                'reason' => $moveData['reason'] ?? 'Spostamento richiesto dalla cantina',
                'booking_id' => $moveData['booking_id'] ?? '',
                'manage_url' => BASE_URL . '/dashboard.php',
                'login_url' => BASE_URL . '/login.php',
                'map_url' => 'https://maps.google.com/?q=Josetta+Saffirio+Localit%C3%A0+Castelletto+39+Monforte+d%27Alba',
                'language' => $lang
            ];

            // Merge i18n strings
            $templateData = array_merge($templateData, $i18n);

            $result = $this->send(
                $userEmail,
                $i18n['i18n_subject'],
                'booking_moved',
                $templateData,
                ['priority' => EMAIL_PRIORITY_HIGH]
            );

            $sendTime = round(microtime(true) - $startTime, 3);
            $emailId = uniqid('email_');

            if ($result) {
                return [
                    'success' => true,
                    'email_id' => $emailId,
                    'send_time' => $sendTime,
                    'recipient' => $userEmail
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $this->getLastError(),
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
     * Invia email di notifica annullamento prenotazione
     * 
     * @param array $bookingData Dati della prenotazione annullata
     * @param string $language Lingua dell'email (it/en)
     * @return bool
     */
    public function sendBookingCancellationEmail($bookingData, $language = 'it') {
        try {
            $startTime = microtime(true);
            
            $this->logger->info('Sending booking cancellation email', [
                'email' => $bookingData['guest_email'],
                'booking_number' => $bookingData['booking_number'],
                'event' => $bookingData['event_title'],
                'language' => $language
            ]);
            
            // Carica le traduzioni
            $translationsFile = __DIR__ . "/i18n/booking_cancelled_{$language}.php";
            if (!file_exists($translationsFile)) {
                $language = 'it'; // Fallback to Italian
                $translationsFile = __DIR__ . "/i18n/booking_cancelled_{$language}.php";
                
                // Se ancora non esiste, crea file di traduzione di base
                if (!file_exists($translationsFile)) {
                    $this->createBasicCancellationTranslations($language);
                }
            }
            
            if (!file_exists($translationsFile)) {
                throw new Exception("Translation file not found for language: {$language}");
            }
            
            $translations = require $translationsFile;
            
            // Formatta la data
            $dateTime = new DateTime($bookingData['booking_date']);
            $formatter = new IntlDateFormatter(
                $language === 'it' ? 'it_IT' : 'en_US',
                IntlDateFormatter::FULL,
                IntlDateFormatter::NONE
            );
            $formattedDate = $formatter->format($dateTime);
            
            // Determina il messaggio di rimborso
            $refundMessage = '';
            $showRefundInfo = false;
            
            switch ($bookingData['refund_status']) {
                case 'pending':
                    $refundMessage = $translations['refund_message_pending'];
                    $showRefundInfo = true;
                    break;
                case 'completed':
                    $refundMessage = $translations['refund_message_completed'];
                    $showRefundInfo = true;
                    break;
                case 'not_required':
                default:
                    $refundMessage = $translations['refund_message_not_required'];
                    $showRefundInfo = false;
                    break;
            }
            
            // Prepara i dati per il template
            $templateData = array_merge($translations, [
                'language' => $language,
                'guest_name' => $bookingData['guest_name'],
                'guest_surname' => $bookingData['guest_surname'],
                'booking_number' => $bookingData['booking_number'],
                'event_title' => $bookingData['event_title'],
                'booking_date' => $bookingData['booking_date'],
                'formatted_date' => $formattedDate,
                'booking_time' => substr($bookingData['booking_time'], 0, 5), // Format HH:MM
                'location' => $bookingData['location'] ?? 'Cantina Josetta Saffirio',
                'guests_count' => $bookingData['guests_count'],
                'total_amount' => number_format($bookingData['total_amount'], 2, ',', '.'),
                'cancellation_reason' => $bookingData['cancellation_reason'],
                'cancelled_at' => $bookingData['cancelled_at'],
                'refund_status' => $bookingData['refund_status'],
                'refund_message' => $refundMessage,
                'refund_amount' => isset($bookingData['refund_amount']) && $bookingData['refund_amount'] > 0 
                    ? number_format($bookingData['refund_amount'], 2, ',', '.') 
                    : null,
                'show_refund_info' => $showRefundInfo
            ]);
            
            // Genera il contenuto dell'email
            $htmlContent = $this->templateManager->render('booking_cancellation', $templateData);
            $textContent = $this->templateManager->renderText('booking_cancellation', $templateData);
            
            // Invia l'email
            $result = $this->sendCustomEmail(
                $bookingData['guest_email'],
                $translations['email_subject'],
                $htmlContent,
                $textContent,
                [
                    'from_name' => 'Cantina Josetta Saffirio',
                    'reply_to' => 'info@josettasaffirio.com',
                    'priority' => 'high',
                    'category' => 'booking_cancellation'
                ]
            );
            
            $endTime = microtime(true);
            $sendTime = round(($endTime - $startTime) * 1000, 2);
            
            if ($result['success']) {
                $this->logger->info('Booking cancellation email sent successfully', [
                    'email' => $bookingData['guest_email'],
                    'booking_number' => $bookingData['booking_number'],
                    'language' => $language,
                    'send_time_ms' => $sendTime,
                    'email_id' => $result['email_id']
                ]);
                
                return true;
            } else {
                throw new Exception($result['error']);
            }
            
        } catch (Exception $e) {
            $this->logger->error('Failed to send booking cancellation email', [
                'email' => $bookingData['guest_email'] ?? 'unknown',
                'error' => $e->getMessage(),
                'booking_number' => $bookingData['booking_number'] ?? 'unknown'
            ]);
            
            return false;
        }
    }
    
    /**
     * Crea file di traduzione di base per l'email di annullamento
     * 
     * @param string $language Lingua (it/en)
     * @return bool
     */
    private function createBasicCancellationTranslations($language = 'it') {
        $dir = __DIR__ . '/i18n';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        $filename = $dir . "/booking_cancelled_{$language}.php";
        
                    if ($language === 'en') {
            $translations = [
                'email_subject' => 'Booking Cancellation Notice - Cantina Josetta Saffirio',
                'greeting' => 'Dear',
                'cancellation_message' => 'This is a notification that your booking has been cancelled. Below are the details of the cancelled booking.',
                'booking_details_title' => 'Booking Details',
                'booking_number_label' => 'Booking Number',
                'event_label' => 'Experience',
                'date_label' => 'Date',
                'time_label' => 'Time',
                'location_label' => 'Location',
                'guests_label' => 'Guests',
                'guests_text' => 'people',
                'amount_label' => 'Amount',
                'cancellation_reason_title' => 'Cancellation Information',
                'refund_info_title' => 'Refund Information',
                'refund_message_not_required' => 'No refund is required for this booking.',
                'refund_message_pending' => 'The refund is being processed and will be completed within the next business days.',
                'refund_message_completed' => 'The refund has been completed and should appear on your payment method within 5-10 business days.',
                'refund_amount_label' => 'Refund Amount',
                'contact_title' => 'Need Assistance?',
                'contact_message' => 'For any questions regarding this cancellation, please contact us:',
                'phone_label' => 'Phone',
                'closing_message' => 'We look forward to welcoming you to our winery on another occasion.',
                'signature' => 'The Saffirio team',
                'footer_message' => 'Thank you for choosing Cantina Josetta Saffirio',
                'automatic_email_notice' => 'This is an automated email, please do not reply directly to this message.',
                'i18n_contact' => 'Contact us:',
            ];
        } else {
            // Default italiano
            $translations = [
                'email_subject' => 'Notifica di Annullamento Prenotazione - Cantina Josetta Saffirio',
                'greeting' => 'Gentile',
                'cancellation_message' => 'Con la presente ti informiamo che la tua prenotazione è stata annullata. Di seguito trovi i dettagli della prenotazione annullata.',
                'booking_details_title' => 'Dettagli Prenotazione',
                'booking_number_label' => 'Numero Prenotazione',
                'event_label' => 'Esperienza',
                'date_label' => 'Data',
                'time_label' => 'Orario',
                'location_label' => 'Luogo',
                'guests_label' => 'Ospiti',
                'guests_text' => 'persone',
                'amount_label' => 'Importo',
                'cancellation_reason_title' => 'Informazioni sull\'Annullamento',
                'refund_info_title' => 'Informazioni sul Rimborso',
                'refund_message_not_required' => 'Non è previsto alcun rimborso per questa prenotazione.',
                'refund_message_pending' => 'Il rimborso è in elaborazione e sarà processato nei prossimi giorni lavorativi.',
                'refund_message_completed' => 'Il rimborso è stato completato e dovrebbe apparire sul tuo metodo di pagamento entro 5-10 giorni lavorativi.',
                'refund_amount_label' => 'Importo Rimborso',
                'contact_title' => 'Hai bisogno di assistenza?',
                'contact_message' => 'Per qualsiasi domanda riguardo questo annullamento, contattaci:',
                'phone_label' => 'Telefono',
                'closing_message' => 'Ti aspettiamo in cantina in un\'altra occasione.',
                'signature' => 'Il team Saffirio',
                'footer_message' => 'Grazie per aver scelto Cantina Josetta Saffirio',
                'automatic_email_notice' => 'Questa è un\'email automatica, si prega di non rispondere direttamente a questo messaggio.',
                'i18n_contact' => 'Contattaci:',
            ];
        }
        
        // Crea il file PHP
        $content = "<?php\nreturn " . var_export($translations, true) . ";\n?>";
        
        return file_put_contents($filename, $content) !== false;
    }
}