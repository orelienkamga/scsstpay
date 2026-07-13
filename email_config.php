<?php
// email_config.php - Configuration et gestion des emails

require_once 'db.php';

class EmailManager {
    private $pdo;
    private $smtp_config;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->loadSmtpConfig();
    }
    
    private function loadSmtpConfig() {
        $stmt = $this->pdo->query("SELECT * FROM smtp_config WHERE is_active = 1 LIMIT 1");
        $this->smtp_config = $stmt->fetch();
        return $this->smtp_config;
    }
    
    public function getSmtpConfig() {
        return $this->smtp_config;
    }
    
    public function updateSmtpConfig($data) {
        $stmt = $this->pdo->prepare("UPDATE smtp_config SET 
            sender_name = ?, sender_email = ?, smtp_host = ?, 
            smtp_port = ?, encryption = ?, username = ?, password = ?
            WHERE id = 1");
        return $stmt->execute([
            $data['sender_name'],
            $data['sender_email'],
            $data['smtp_host'],
            $data['smtp_port'],
            $data['encryption'],
            $data['username'],
            $data['password']
        ]);
    }
    
    public function testSmtpConnection() {
        // Test de connexion SMTP
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->smtp_config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtp_config['username'];
            $mail->Password = $this->smtp_config['password'];
            $mail->SMTPSecure = $this->smtp_config['encryption'];
            $mail->Port = $this->smtp_config['smtp_port'];
            $mail->setFrom($this->smtp_config['sender_email'], $this->smtp_config['sender_name']);
            $mail->addAddress($this->smtp_config['sender_email']);
            $mail->Subject = 'Test de connexion SMTP';
            $mail->Body = 'Ceci est un test de connexion SMTP.';
            $mail->send();
            return ['success' => true, 'message' => 'Connexion SMTP réussie'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function getTemplate($type) {
        $stmt = $this->pdo->prepare("SELECT * FROM email_templates WHERE template_type = ?");
        $stmt->execute([$type]);
        return $stmt->fetch();
    }
    
    public function updateTemplate($type, $data) {
        $stmt = $this->pdo->prepare("UPDATE email_templates SET 
            name = ?, subject = ?, html_content = ?, text_content = ?
            WHERE template_type = ?");
        return $stmt->execute([
            $data['name'],
            $data['subject'],
            $data['html_content'],
            $data['text_content'],
            $type
        ]);
    }
    
    public function processTemplate($template, $participant_data) {
        // Remplacer les variables dans le template
        $variables = explode(',', $template['variables']);
        $search = [];
        $replace = [];
        
        foreach ($variables as $var) {
            $var = trim($var);
            $search[] = '{{' . $var . '}}';
            $replace[] = $participant_data[$var] ?? '';
        }
        
        $html = str_replace($search, $replace, $template['html_content']);
        $text = str_replace($search, $replace, $template['text_content']);
        
        return ['html' => $html, 'text' => $text];
    }
    
    public function addToQueue($participant_id, $template_type, $to_email, $subject, $body_html, $body_text) {
        $stmt = $this->pdo->prepare("INSERT INTO email_queue 
            (participant_id, template_type, to_email, subject, body_html, body_text) 
            VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$participant_id, $template_type, $to_email, $subject, $body_html, $body_text]);
    }
    
    public function processQueue() {
        $stmt = $this->pdo->query("SELECT * FROM email_queue 
            WHERE status = 'pending' AND attempts < max_attempts 
            ORDER BY created_at ASC LIMIT 10");
        $emails = $stmt->fetchAll();
        
        $results = [];
        foreach ($emails as $email) {
            $result = $this->sendEmail($email);
            $results[] = $result;
            
            // Mettre à jour le statut
            $new_status = $result['success'] ? 'sent' : 'error';
            $error_msg = $result['success'] ? null : $result['message'];
            
            $stmt = $this->pdo->prepare("UPDATE email_queue SET 
                status = ?, attempts = attempts + 1, error_message = ?, sent_at = ? 
                WHERE id = ?");
            $stmt->execute([
                $new_status,
                $error_msg,
                $result['success'] ? date('Y-m-d H:i:s') : null,
                $email['id']
            ]);
            
            // Enregistrer dans l'historique
            $this->logEmailHistory(
                $email['participant_id'],
                $email['template_type'],
                $email['to_email'],
                $email['subject'],
                $new_status,
                $error_msg
            );
        }
        
        return $results;
    }
    
    private function sendEmail($email_data) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->smtp_config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->smtp_config['username'];
            $mail->Password = $this->smtp_config['password'];
            $mail->SMTPSecure = $this->smtp_config['encryption'];
            $mail->Port = $this->smtp_config['smtp_port'];
            $mail->setFrom($this->smtp_config['sender_email'], $this->smtp_config['sender_name']);
            $mail->addAddress($email_data['to_email']);
            $mail->Subject = $email_data['subject'];
            $mail->Body = $email_data['body_html'];
            $mail->AltBody = $email_data['body_text'];
            $mail->isHTML(true);
            
            $mail->send();
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function logEmailHistory($participant_id, $email_type, $to_email, $subject, $status, $error_msg = null) {
        $stmt = $this->pdo->prepare("INSERT INTO email_history 
            (participant_id, email_type, to_email, subject, status, error_message) 
            VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$participant_id, $email_type, $to_email, $subject, $status, $error_msg]);
    }
    
    public function getEmailHistory($participant_id = null) {
        $query = "SELECT * FROM email_history ORDER BY sent_at DESC";
        if ($participant_id) {
            $query = "SELECT * FROM email_history WHERE participant_id = ? ORDER BY sent_at DESC";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([$participant_id]);
        } else {
            $stmt = $this->pdo->query($query);
        }
        return $stmt->fetchAll();
    }
}
?>