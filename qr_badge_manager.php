<?php
// qr_badge_manager.php - Gestion des QR Codes et Badges

require_once 'db.php';
require_once 'vendor/autoload.php'; // Pour les bibliothèques QR Code et PDF

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;

class QRBadgeManager {
    private $pdo;
    private $upload_dir = 'uploads/badges/';
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        if (!is_dir($this->upload_dir)) {
            mkdir($this->upload_dir, 0777, true);
        }
    }
    
    // Génération d'un QR Code unique
    public function generateQRCode($participant_id) {
        // Vérifier si un QR Code existe déjà
        $stmt = $this->pdo->prepare("SELECT qr_code, uuid_participant FROM inscriptions WHERE id = ?");
        $stmt->execute([$participant_id]);
        $participant = $stmt->fetch();
        
        if ($participant && !empty($participant['qr_code'])) {
            return $participant['qr_code'];
        }
        
        // Générer un UUID unique
        $uuid = $this->generateUUID();
        
        // Générer l'URL sécurisée
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $domain = $_SERVER['HTTP_HOST'];
        $qr_url = $protocol . $domain . "/checkin.php?uuid=" . $uuid;
        
        // Options pour le QR Code
        $options = new QROptions([
            'version' => 5,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_L,
            'imageBase64' => false,
        ]);
        
        // Génération du QR Code
        $qrCode = new QRCode($options);
        $qr_image = $qrCode->render($qr_url);
        
        // Sauvegarder l'image
        $filename = 'qr_' . $uuid . '.png';
        $filepath = $this->upload_dir . $filename;
        file_put_contents($filepath, $qr_image);
        
        // Mettre à jour la base de données
        $stmt = $this->pdo->prepare("UPDATE inscriptions SET 
            qr_code = ?, uuid_participant = ? 
            WHERE id = ?");
        $stmt->execute([$filename, $uuid, $participant_id]);
        
        // Journaliser l'activité
        $this->logActivity($participant_id, 'qr_generated', 'QR Code généré pour le participant');
        
        return $filename;
    }
    
    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    // Génération du badge PDF
    public function generateBadge($participant_id) {
        // Récupérer les informations du participant
        $stmt = $this->pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
        $stmt->execute([$participant_id]);
        $participant = $stmt->fetch();
        
        if (!$participant) {
            return false;
        }
        
        // Générer le QR Code si nécessaire
        $qr_filename = $this->generateQRCode($participant_id);
        
        // Générer le numéro de badge
        $badge_number = 'COSST-' . date('Y') . '-' . str_pad($participant_id, 6, '0', STR_PAD_LEFT);
        
        // Vérifier si le badge existe déjà
        $stmt = $this->pdo->prepare("SELECT * FROM badges WHERE participant_id = ?");
        $stmt->execute([$participant_id]);
        $existing_badge = $stmt->fetch();
        
        if ($existing_badge) {
            $badge_number = $existing_badge['badge_number'];
        }
        
        // Créer le PDF du badge
        $pdf_path = $this->createBadgePDF($participant, $qr_filename, $badge_number);
        
        if ($pdf_path) {
            // Sauvegarder dans la base de données
            if ($existing_badge) {
                $stmt = $this->pdo->prepare("UPDATE badges SET 
                    badge_path = ?, generated_at = NOW() 
                    WHERE participant_id = ?");
                $stmt->execute([$pdf_path, $participant_id]);
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO badges 
                    (participant_id, badge_number, badge_path) 
                    VALUES (?, ?, ?)");
                $stmt->execute([$participant_id, $badge_number, $pdf_path]);
            }
            
            // Mettre à jour la table inscriptions
            $stmt = $this->pdo->prepare("UPDATE inscriptions SET 
                badge_generated = TRUE, badge_path = ? 
                WHERE id = ?");
            $stmt->execute([$pdf_path, $participant_id]);
            
            // Journaliser l'activité
            $this->logActivity($participant_id, 'badge_generated', 'Badge généré pour le participant');
            
            return $pdf_path;
        }
        
        return false;
    }
    
    private function createBadgePDF($participant, $qr_filename, $badge_number) {
        try {
            // Configuration DomPDF
            $options = new Options();
            $options->set('defaultFont', 'Arial');
            $options->set('isRemoteEnabled', true);
            $dompdf = new Dompdf($options);
            
            // Charger l'image du logo
            $logo_path = 'https://scsst.cm/wp-content/uploads/2026/05/ChatGPT-Image-20-mai-2026-09_17_13.png';
            $qr_path = $this->upload_dir . $qr_filename;
            
            // Créer le HTML du badge
            $html = $this->generateBadgeHTML($participant, $qr_path, $badge_number, $logo_path);
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            
            // Sauvegarder le PDF
            $filename = 'badge_' . $participant['id'] . '_' . date('Ymd') . '.pdf';
            $filepath = $this->upload_dir . $filename;
            file_put_contents($filepath, $dompdf->output());
            
            return $filepath;
        } catch (Exception $e) {
            error_log('Erreur génération badge: ' . $e->getMessage());
            return false;
        }
    }
    
    private function generateBadgeHTML($participant, $qr_path, $badge_number, $logo_path) {
        // Template HTML pour le badge
        $badge_style = $this->getBadgeStyle($participant['qualite'] ?? 'standard');
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { margin: 0; padding: 20px; font-family: Arial, sans-serif; background: #f0f0f0; }
                .badge-container {
                    width: 85mm;
                    height: 54mm;
                    margin: 0 auto;
                    background: #ffffff;
                    border-radius: 10px;
                    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                    padding: 10px;
                    border: 2px solid ' . $badge_style['border_color'] . ';
                }
                .badge-content {
                    display: flex;
                    flex-direction: row;
                    height: 100%;
                    gap: 15px;
                }
                .badge-left {
                    flex: 1;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    padding: 5px 10px;
                }
                .badge-right {
                    width: 80px;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    border-left: 1px solid #eee;
                    padding-left: 10px;
                }
                .badge-logo {
                    max-width: 100px;
                    max-height: 40px;
                    margin-bottom: 5px;
                }
                .badge-name {
                    font-size: 16px;
                    font-weight: bold;
                    color: #333;
                    margin: 2px 0;
                }
                .badge-title {
                    font-size: 12px;
                    color: #666;
                    margin: 2px 0;
                }
                .badge-company {
                    font-size: 12px;
                    color: #888;
                    margin: 2px 0;
                }
                .badge-number {
                    font-size: 10px;
                    color: #999;
                    margin-top: 5px;
                }
                .badge-qr {
                    width: 70px;
                    height: 70px;
                }
                .badge-category {
                    display: inline-block;
                    background: ' . $badge_style['category_bg'] . ';
                    color: ' . $badge_style['category_color'] . ';
                    padding: 2px 10px;
                    border-radius: 12px;
                    font-size: 9px;
                    font-weight: bold;
                    margin-top: 3px;
                }
            </style>
        </head>
        <body>
            <div class="badge-container">
                <div class="badge-content">
                    <div class="badge-left">
                        <img src="' . $logo_path . '" alt="Logo" class="badge-logo">
                        <div class="badge-name">' . $participant['prenom'] . ' ' . $participant['nom'] . '</div>
                        <div class="badge-title">' . $participant['profession'] . '</div>
                        <div class="badge-company">' . $participant['institution'] . '</div>
                        <div>
                            <span class="badge-category">' . strtoupper(str_replace('_', ' ', $participant['qualite'])) . '</span>
                        </div>
                        <div class="badge-number">N° ' . $badge_number . '</div>
                    </div>
                    <div class="badge-right">
                        <img src="' . $qr_path . '" alt="QR Code" class="badge-qr">
                    </div>
                </div>
            </div>
        </body>
        </html>';
    }
    
    private function getBadgeStyle($qualite) {
        $styles = [
            'vip' => [
                'border_color' => '#ffd700',
                'category_bg' => '#ffd700',
                'category_color' => '#000000'
            ],
            'exposant' => [
                'border_color' => '#007bff',
                'category_bg' => '#007bff',
                'category_color' => '#ffffff'
            ],
            'organisateur' => [
                'border_color' => '#dc3545',
                'category_bg' => '#dc3545',
                'category_color' => '#ffffff'
            ],
            'standard' => [
                'border_color' => '#0b7a3b',
                'category_bg' => '#0b7a3b',
                'category_color' => '#ffffff'
            ]
        ];
        
        return $styles[$qualite] ?? $styles['standard'];
    }
    
    // Vérification des doublons
    public function checkDuplicates($email, $telephone) {
        $stmt = $this->pdo->prepare("SELECT id, nom, prenom, email, telephone 
            FROM inscriptions 
            WHERE email = ? OR telephone = ?");
        $stmt->execute([$email, $telephone]);
        return $stmt->fetchAll();
    }
    
    // Scan de QR Code
    public function scanQRCode($uuid) {
        // Rechercher le participant par UUID
        $stmt = $this->pdo->prepare("SELECT * FROM inscriptions WHERE uuid_participant = ?");
        $stmt->execute([$uuid]);
        $participant = $stmt->fetch();
        
        if (!$participant) {
            return ['success' => false, 'message' => 'Participant non trouvé'];
        }
        
        // Vérifier si déjà scanné aujourd'hui
        $stmt = $this->pdo->prepare("SELECT * FROM attendances 
            WHERE participant_id = ? AND DATE(entry_time) = CURDATE()");
        $stmt->execute([$participant['id']]);
        $attendance = $stmt->fetch();
        
        if ($attendance) {
            if ($attendance['exit_time'] === null) {
                // Enregistrer la sortie
                $stmt = $this->pdo->prepare("UPDATE attendances SET exit_time = NOW() WHERE id = ?");
                $stmt->execute([$attendance['id']]);
                return ['success' => true, 'action' => 'exit', 'participant' => $participant];
            } else {
                // Déjà scanné aujourd'hui
                return ['success' => false, 'message' => 'Participant déjà scanné aujourd\'hui', 'participant' => $participant];
            }
        }
        
        // Enregistrer l'entrée
        $stmt = $this->pdo->prepare("INSERT INTO attendances (participant_id) VALUES (?)");
        $stmt->execute([$participant['id']]);
        
        // Journaliser l'activité
        $this->logActivity($participant['id'], 'scan_entry', 'Scan d\'entrée effectué');
        
        return ['success' => true, 'action' => 'entry', 'participant' => $participant];
    }
    
    private function logActivity($participant_id, $action, $description) {
        $stmt = $this->pdo->prepare("INSERT INTO activity_logs 
            (participant_id, action, description, user_ip, user_agent) 
            VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $participant_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    // Export PDF de badges
    public function exportBadgesPDF($participant_ids = null) {
        $query = "SELECT * FROM inscriptions WHERE badge_generated = 1";
        $params = [];
        
        if ($participant_ids) {
            $placeholders = implode(',', array_fill(0, count($participant_ids), '?'));
            $query .= " AND id IN ($placeholders)";
            $params = $participant_ids;
        }
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $participants = $stmt->fetchAll();
        
        if (empty($participants)) {
            return false;
        }
        
        // Générer un PDF avec tous les badges
        $dompdf = new Dompdf();
        $html = '<html><body>';
        
        foreach ($participants as $participant) {
            $html .= $this->generateBadgeHTML($participant, $participant['qr_code'], $participant['badge_number'], '');
        }
        
        $html .= '</body></html>';
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $filename = 'badges_export_' . date('Ymd_His') . '.pdf';
        $filepath = $this->upload_dir . $filename;
        file_put_contents($filepath, $dompdf->output());
        
        return $filepath;
    }
}
?>