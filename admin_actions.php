<?php
// admin_actions.php - Gestion des actions pour les participants

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once 'db.php';
require_once 'qr_badge_manager.php';
require_once 'email_config.php';

// Utiliser directement $pdo (défini dans db.php)
if (!isset($pdo)) {
    die("Erreur: Connexion à la base de données non établie");
}

// Initialisation des gestionnaires
$qrManager = new QRBadgeManager($pdo);
$emailManager = new EmailManager($pdo);

// Traitement des actions
$action = $_GET['action'] ?? '';
$participant_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

if ($participant_id > 0) {
    // Récupérer les infos du participant
    $stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
    $stmt->execute([$participant_id]);
    $participant = $stmt->fetch();
    
    if (!$participant) {
        $error = "Participant non trouvé";
        header('Location: admin.php?error=' . urlencode($error));
        exit;
    }
}

switch ($action) {
    // ============================================
    // GESTION DES BADGES
    // ============================================
    case 'generate_badge':
        if ($participant) {
            $badge_path = $qrManager->generateBadge($participant_id);
            if ($badge_path) {
                $message = "Badge généré avec succès";
                sendBadgeEmail($participant, $badge_path);
            } else {
                $error = "Erreur lors de la génération du badge";
            }
        }
        break;
    
    // ============================================
    // LETTRE D'INVITATION OFFICIELLE
    // ============================================
    case 'send_invitation_officielle':
        if ($participant) {
            // Rediriger vers la page d'invitation officielle avec action email
            header("Location: invitation_officielle.php?id=" . $participant['id'] . "&action=email");
            exit;
        }
        break;
    
    case 'generate_invitation_officielle':
        if ($participant) {
            // Rediriger vers la version imprimable
            header("Location: invitation_officielle.php?id=" . $participant['id'] . "&action=print");
            exit;
        }
        break;
    
    // ============================================
    // ANCIENNE INVITATION (conservée pour compatibilité)
    // ============================================
    case 'send_invitation':
        if ($participant) {
            $result = sendInvitationLetter($participant);
            if ($result['success']) {
                $message = "Lettre d'invitation envoyée avec succès";
            } else {
                $error = $result['message'];
            }
        }
        break;
    
    case 'generate_invitation_pdf':
        if ($participant) {
            $pdf_path = generateInvitationPDF($participant);
            if ($pdf_path) {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="invitation_' . $participant['reference_unique'] . '.pdf"');
                readfile($pdf_path);
                exit;
            } else {
                $error = "Erreur lors de la génération de la lettre";
            }
        }
        break;
    
    // ============================================
    // GESTION DES PAIEMENTS
    // ============================================
    case 'send_payment_link':
        if ($participant && !empty($participant['payment_url'])) {
            $result = sendPaymentLink($participant);
            if ($result) {
                $message = "Lien de paiement renvoyé avec succès";
            } else {
                $error = "Erreur lors de l'envoi du lien";
            }
        } else {
            $error = "Aucun lien de paiement disponible";
        }
        break;
    
    case 'mark_paid':
        if ($participant) {
            $stmt = $pdo->prepare("UPDATE inscriptions SET statut_paiement = 'Succès' WHERE id = ?");
            $stmt->execute([$participant_id]);
            
            // Générer le badge automatiquement
            $qrManager->generateBadge($participant_id);
            
            // Envoyer l'email de confirmation de paiement
            sendPaymentConfirmation($participant);
            
            $message = "Paiement validé, badge généré et email envoyé";
        }
        break;
    
    // ============================================
    // GESTION DES EMAILS
    // ============================================
    case 'resend_confirmation':
        if ($participant) {
            $result = sendConfirmationEmail($participant);
            if ($result) {
                $message = "Email de confirmation renvoyé avec succès";
            } else {
                $error = "Erreur lors de l'envoi de la confirmation";
            }
        }
        break;
    
    // ============================================
    // SUPPRESSION
    // ============================================
    case 'delete_participant':
        if ($participant) {
            // Supprimer les fichiers associés
            if (!empty($participant['badge_path']) && file_exists($participant['badge_path'])) {
                unlink($participant['badge_path']);
            }
            if (!empty($participant['qr_code']) && file_exists('uploads/badges/' . $participant['qr_code'])) {
                unlink('uploads/badges/' . $participant['qr_code']);
            }
            
            $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id = ?");
            $stmt->execute([$participant_id]);
            $message = "Participant supprimé avec succès";
            
            header('Location: admin.php?message=' . urlencode($message));
            exit;
        }
        break;
    
    default:
        // Rediriger vers admin.php si action inconnue
        header('Location: admin.php');
        exit;
}

// Redirection après les actions (sauf si déjà redirigé)
if (!headers_sent()) {
    if (!empty($message)) {
        header('Location: admin.php?message=' . urlencode($message));
    } elseif (!empty($error)) {
        header('Location: admin.php?error=' . urlencode($error));
    } else {
        header('Location: admin.php');
    }
}
exit;

// ============================================
// FONCTIONS
// ============================================

/**
 * Envoyer l'email du badge
 */
function sendBadgeEmail($participant, $badge_path) {
    global $emailManager, $pdo;
    
    $template = $emailManager->getTemplate('badge_ready');
    if (!$template) return false;
    
    $data = prepareParticipantData($participant);
    $data['badge_url'] = $badge_path;
    
    $processed = $emailManager->processTemplate($template, $data);
    return $emailManager->addToQueue(
        $participant['id'],
        'badge_ready',
        $participant['email'],
        $processed['subject'],
        $processed['html'],
        $processed['text']
    );
}

/**
 * Envoyer le lien de paiement
 */
function sendPaymentLink($participant) {
    global $emailManager;
    
    $subject = "Lien de paiement - COSST 2026";
    $html = "<h1>Bonjour " . $participant['prenom'] . " " . $participant['nom'] . ",</h1>
             <p>Voici votre lien de paiement pour le Congrès COSST 2026 :</p>
             <p><a href='" . $participant['payment_url'] . "' style='display:inline-block;padding:12px 24px;background:#0b7a3b;color:white;text-decoration:none;border-radius:4px;'>Cliquez ici pour payer</a></p>
             <p>Montant : " . number_format($participant['montant'], 0, ',', ' ') . " XAF</p>
             <p>Référence : " . $participant['reference_unique'] . "</p>";
    $text = "Bonjour " . $participant['prenom'] . " " . $participant['nom'] . ",\n\n"
           . "Voici votre lien de paiement : " . $participant['payment_url'] . "\n"
           . "Montant : " . number_format($participant['montant'], 0, ',', ' ') . " XAF\n"
           . "Référence : " . $participant['reference_unique'];
    
    return $emailManager->addToQueue(
        $participant['id'],
        'payment_link',
        $participant['email'],
        $subject,
        $html,
        $text
    );
}

/**
 * Envoyer l'email de confirmation
 */
function sendConfirmationEmail($participant) {
    global $emailManager;
    
    $template = $emailManager->getTemplate('confirmation');
    if (!$template) return false;
    
    $data = prepareParticipantData($participant);
    $processed = $emailManager->processTemplate($template, $data);
    return $emailManager->addToQueue(
        $participant['id'],
        'confirmation',
        $participant['email'],
        $processed['subject'],
        $processed['html'],
        $processed['text']
    );
}

/**
 * Envoyer la confirmation de paiement
 */
function sendPaymentConfirmation($participant) {
    global $emailManager;
    
    $template = $emailManager->getTemplate('payment_confirm');
    if (!$template) return false;
    
    $data = prepareParticipantData($participant);
    $data['badge_url'] = $participant['badge_path'] ?? '';
    
    $processed = $emailManager->processTemplate($template, $data);
    return $emailManager->addToQueue(
        $participant['id'],
        'payment_confirm',
        $participant['email'],
        $processed['subject'],
        $processed['html'],
        $processed['text']
    );
}

/**
 * Envoyer la lettre d'invitation (ancienne version)
 */
function sendInvitationLetter($participant) {
    global $emailManager, $pdo;
    
    $template = $emailManager->getTemplate('invitation');
    if (!$template) return ['success' => false, 'message' => 'Modèle non trouvé'];
    
    $data = prepareParticipantData($participant);
    $data['badge_url'] = $participant['badge_path'] ?? '';
    
    $processed = $emailManager->processTemplate($template, $data);
    $result = $emailManager->addToQueue(
        $participant['id'],
        'invitation',
        $participant['email'],
        $processed['subject'],
        $processed['html'],
        $processed['text']
    );
    
    return ['success' => $result, 'message' => $result ? 'Email ajouté à la queue' : 'Erreur d\'envoi'];
}

/**
 * Préparer les données du participant pour les templates
 */
function prepareParticipantData($participant) {
    return [
        'nom' => $participant['nom'] ?? '',
        'prenom' => $participant['prenom'] ?? '',
        'email' => $participant['email'] ?? '',
        'telephone' => $participant['telephone'] ?? '',
        'entreprise' => $participant['institution'] ?? '',
        'fonction' => $participant['profession'] ?? '',
        'numero_inscription' => $participant['reference_unique'] ?? '',
        'date_evenement' => '15-17 Octobre 2026',
        'heure_evenement' => '08:00',
        'lieu' => 'Douala, Cameroun',
        'montant' => isset($participant['montant']) ? number_format($participant['montant'], 0, ',', ' ') . ' XAF' : '0 XAF',
        'reference_paiement' => $participant['reference_unique'] ?? '',
        'qr_code' => $participant['qr_code'] ?? '',
        'badge_url' => $participant['badge_path'] ?? ''
    ];
}

/**
 * Envoyer l'invitation par email (nouvelle version)
 */
function sendInvitationByEmail($participant) {
    global $emailManager, $pdo;
    
    if (!$participant) {
        return false;
    }
    
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $domain = $_SERVER['HTTP_HOST'];
    $invitation_url = $protocol . $domain . "/invitation_officielle.php?id=" . $participant['id'] . "&action=view";
    
    $subject = "Lettre d'invitation officielle - COSST 2026";
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { text-align: center; border-bottom: 3px solid #0b7a3b; padding-bottom: 15px; margin-bottom: 20px; }
            .header img { max-width: 120px; }
            .content { padding: 15px 0; }
            .btn { display: inline-block; padding: 12px 24px; background: #0b7a3b; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; }
            .footer { text-align: center; border-top: 1px solid #ddd; padding-top: 20px; font-size: 12px; color: #666; }
            .info-box { background: #f8f9fa; padding: 15px; border-radius: 4px; margin: 15px 0; border-left: 4px solid #0b7a3b; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <img src="https://scsst.cm/wp-content/uploads/2026/05/ChatGPT-Image-20-mai-2026-09_17_13.png" alt="SCSST">
                <h2 style="color: #0b7a3b; margin: 5px 0;">COSST 2026</h2>
                <p style="color: #666; margin: 0;">5e Congrès International - Douala 2026</p>
            </div>
            
            <div class="content">
                <h3 style="color: #0b7a3b;">Lettre d\'invitation officielle</h3>
                
                <p>Cher(e) <strong>' . htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']) . '</strong>,</p>
                
                <p>Nous avons le plaisir de vous adresser votre lettre d\'invitation officielle pour le 5e Congrès Scientifique International sur la Sécurité et Santé au Travail (COSST5).</p>
                
                <div class="info-box">
                    <p style="margin: 0;">
                        <strong>Référence :</strong> ' . htmlspecialchars($participant['reference_unique']) . '<br>
                        <strong>Nom complet :</strong> ' . htmlspecialchars($participant['titre'] . ' ' . $participant['prenom'] . ' ' . $participant['nom']) . '<br>
                        <strong>Profession :</strong> ' . htmlspecialchars($participant['profession']) . '<br>
                        <strong>Institution :</strong> ' . htmlspecialchars($participant['institution']) . '<br>
                        <strong>Statut :</strong> ' . htmlspecialchars($participant['statut_paiement']) . '<br>
                        <strong>Date congrès :</strong> 13-15 Octobre 2026<br>
                        <strong>Lieu :</strong> Douala, Hôtel Best Western Plus-Soaho Douala Airport
                    </p>
                </div>
                
                <div style="text-align: center; margin: 25px 0;">
                    <a href="' . $invitation_url . '" class="btn" target="_blank">
                        📄 Consulter ma lettre d\'invitation
                    </a>
                </div>
                
                <p style="font-size: 14px; color: #666; background: #fff3cd; padding: 10px; border-radius: 4px;">
                    <strong>💡 Cette lettre est officielle</strong> - Elle peut être utilisée pour :
                    <br>• Justifier votre participation au Congrès
                    <br>• Faciliter vos démarches de visa (si nécessaire)
                </p>
            </div>
            
            <div class="footer">
                <p>
                    <strong>Société Camerounaise de Chirurgie Thoracique et Cardio-Vasculaire (SCSST)</strong><br>
                    Tél: +237 699 999 999 | Email: contact@scsst.cm
                </p>
            </div>
        </div>
    </body>
    </html>';
    
    $result = $emailManager->addToQueue(
        $participant['id'],
        'invitation_officielle',
        $participant['email'],
        $subject,
        $html,
        strip_tags($html)
    );
    
    return $result;
}
?>