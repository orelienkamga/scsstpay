<?php
// invitation_print.php - Page d'invitation imprimable (sans authentification)
require_once 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once 'db.php';

// Pas de vérification d'authentification pour permettre l'accès direct
// Les invitations peuvent être consultées par les participants eux-mêmes via le lien

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? 'view'; // view ou email
$print_mode = isset($_GET['print']) ? true : false;

// Récupérer le participant
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
    $stmt->execute([$id]);
    $participant = $stmt->fetch();
    
    if (!$participant) {
        // Si le participant n'existe pas, afficher un message d'erreur
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Erreur - Invitation</title>
            <style>
                body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f4f6f9; }
                .error-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; max-width: 500px; }
                .error-box h1 { color: #dc3545; }
                .error-box p { color: #666; }
                .btn { display: inline-block; padding: 10px 20px; background: #0b7a3b; color: white; text-decoration: none; border-radius: 4px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class="error-box">
                <h1>❌ Participant non trouvé</h1>
                <p>L'invitation que vous recherchez n'existe pas ou a été supprimée.</p>
                <a href="admin.php" class="btn">Retour à l'administration</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
} else {
    die("ID participant manquant");
}

// Si action = email, envoyer par email
$email_sent = false;
if ($action === 'email') {
    $email_sent = sendInvitationByEmail($participant);
}

// Fonction pour envoyer l'invitation par email
function sendInvitationByEmail($participant) {
    // Construire le lien vers l'invitation
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $domain = $_SERVER['HTTP_HOST'];
    $invitation_url = $protocol . $domain . "/invitation_print.php?id=" . $participant['id'] . "&action=view";
    
    // Construire l'email
    $subject = "Lettre d'invitation officielle - COSST 2026";
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { text-align: center; border-bottom: 3px solid #0b7a3b; padding-bottom: 15px; }
            .header img { max-width: 120px; }
            .content { padding: 20px 0; }
            .btn { display: inline-block; padding: 12px 24px; background: #0b7a3b; color: white; text-decoration: none; border-radius: 4px; }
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
                
                <p>Cher(e) <strong>' . htmlspecialchars($participant['prenom']) . ' ' . htmlspecialchars($participant['nom']) . '</strong>,</p>
                
                <p>Nous avons le plaisir de vous adresser ci-dessous le lien pour consulter et imprimer votre lettre d\'invitation officielle pour le 5e Congrès International de la SCSST.</p>
                
                <div class="info-box">
                    <p style="margin: 0;">
                        <strong>Participant :</strong> ' . htmlspecialchars($participant['titre'] . ' ' . $participant['prenom'] . ' ' . $participant['nom']) . '<br>
                        <strong>Référence :</strong> ' . htmlspecialchars($participant['reference_unique']) . '<br>
                        <strong>Catégorie :</strong> ' . strtoupper(str_replace('_', ' ', htmlspecialchars($participant['qualite']))) . '<br>
                        <strong>Statut :</strong> ' . htmlspecialchars($participant['statut_paiement']) . '
                    </p>
                </div>
                
                <div style="text-align: center; margin: 25px 0;">
                    <a href="' . $invitation_url . '" class="btn" target="_blank">
                        📄 Consulter / Télécharger ma lettre d\'invitation
                    </a>
                </div>
                
                <p>Cette lettre est officielle et peut être utilisée pour :</p>
                <ul>
                    <li>Justifier votre participation au Congrès</li>
                    <li>Faciliter vos démarches de visa (si nécessaire)</li>
                    <li>Attester de votre statut de participant</li>
                </ul>
                
                <p style="font-size: 14px; color: #666; background: #fff3cd; padding: 10px; border-radius: 4px;">
                    <strong>💡 Astuce :</strong> Vous pouvez imprimer cette lettre ou la sauvegarder en PDF via le menu d\'impression de votre navigateur.
                </p>
            </div>
            
            <div class="footer">
                <p>
                    <strong>Société Camerounaise de Chirurgie Thoracique et Cardio-Vasculaire</strong><br>
                    Tél: +237 699 999 999 | Email: contact@scsst.cm
                </p>
                <p style="font-size: 11px; color: #999;">
                    Cet email a été généré automatiquement par le système d\'inscription COSST 2026.
                </p>
            </div>
        </div>
    </body>
    </html>';
    
    $text = "Lettre d'invitation officielle - COSST 2026\n\n"
          . "Cher(e) " . $participant['prenom'] . " " . $participant['nom'] . ",\n\n"
          . "Voici votre lettre d'invitation officielle pour le 5e Congrès International de la SCSST.\n\n"
          . "Consultez-la ici : " . $invitation_url . "\n\n"
          . "Référence : " . $participant['reference_unique'] . "\n"
          . "Statut : " . $participant['statut_paiement'] . "\n\n"
          . "Cette lettre peut être utilisée pour faciliter vos démarches de visa.\n\n"
          . "---\n"
          . "SCSST - Société Camerounaise de Chirurgie Thoracique et Cardio-Vasculaire\n"
          . "Tél: +237 699 999 999 | Email: contact@scsst.cm";
    
    // Envoi direct avec PHPMailer si disponible
    try {
        if (file_exists('vendor/autoload.php')) {
          
            
            $mail = new PHPMailer(true);
            
            // Configuration SMTP (à adapter selon votre configuration)
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com'; // Votre serveur SMTP
            $mail->SMTPAuth = true;
            $mail->Username = 'contact@scsst.cm'; // Votre email
            $mail->Password = ''; // Votre mot de passe
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;
            
            $mail->setFrom('contact@scsst.cm', 'COSST 2026');
            $mail->addAddress($participant['email']);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;
            $mail->isHTML(true);
            
            $mail->send();
            return true;
        } else {
            // Fallback: utiliser mail() PHP
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: COSST 2026 <contact@scsst.cm>\r\n";
            $headers .= "Reply-To: contact@scsst.cm\r\n";
            
            return mail($participant['email'], $subject, $html, $headers);
        }
    } catch (Exception $e) {
        error_log("Erreur envoi invitation: " . $e->getMessage());
        return false;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lettre d'invitation - <?= htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']) ?></title>
    <style>
        /* Styles spécifiques pour l'impression */
        @media print {
            body { 
                margin: 0; 
                padding: 20px; 
                background: white; 
            }
            .no-print { 
                display: none !important; 
            }
            .invitation-container {
                box-shadow: none !important;
                border: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
            }
            .signature-line {
                border-bottom: 1px solid #333;
                margin: 20px 0;
            }
            .page-break {
                page-break-after: always;
            }
            .watermark::after {
                display: none !important;
            }
        }
        
        @media screen {
            body {
                background: #f4f6f9;
                padding: 20px;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                margin: 0;
            }
            .invitation-container {
                max-width: 800px;
                margin: 0 auto;
                background: white;
                padding: 40px;
                border-radius: 8px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            }
            .toolbar {
                max-width: 800px;
                margin: 0 auto 20px auto;
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                background: white;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            }
            .btn {
                padding: 10px 20px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-weight: 600;
                font-size: 14px;
                transition: all 0.3s ease;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                font-family: inherit;
            }
            .btn-primary { background: #0b7a3b; color: white; }
            .btn-primary:hover { background: #085a2b; }
            .btn-success { background: #28a745; color: white; }
            .btn-success:hover { background: #1e7e34; }
            .btn-secondary { background: #6c757d; color: white; }
            .btn-secondary:hover { background: #5a6268; }
            .btn-danger { background: #dc3545; color: white; }
            .btn-danger:hover { background: #c82333; }
            .btn-warning { background: #ffc107; color: #212529; }
            .btn-warning:hover { background: #e0a800; }
            .btn-info { background: #17a2b8; color: white; }
            .btn-info:hover { background: #117a8b; }
        }
        
        /* Styles communs */
        .invitation-container {
            font-family: 'Times New Roman', 'Georgia', serif;
            line-height: 1.6;
            color: #333;
            position: relative;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #0b7a3b;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header img {
            max-width: 150px;
            height: auto;
        }
        
        .header h1 {
            color: #0b7a3b;
            font-size: 22px;
            margin: 10px 0 5px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        
        .header h2 {
            color: #2c3e50;
            font-size: 18px;
            font-weight: 300;
            margin: 0;
        }
        
        .header h3 {
            color: #e67e22;
            font-size: 16px;
            margin: 5px 0 0;
            font-weight: 600;
        }
        
        .content {
            font-size: 14px;
            line-height: 1.8;
        }
        
        .content .title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            color: #0b7a3b;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .participant-info {
            background: #f8f9fa;
            padding: 20px 25px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #0b7a3b;
        }
        
        .participant-info table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .participant-info td {
            padding: 6px 10px;
            border-bottom: 1px dashed #dee2e6;
            font-size: 14px;
        }
        
        .participant-info tr:last-child td {
            border-bottom: none;
        }
        
        .participant-info .label {
            font-weight: 600;
            color: #2c3e50;
            width: 40%;
        }
        
        .participant-info .value {
            color: #333;
        }
        
        .signature {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }
        
        .signature .signature-line {
            width: 250px;
            border-bottom: 2px solid #333;
            margin: 10px 0 5px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            border-top: 2px solid #0b7a3b;
            padding-top: 20px;
            font-size: 12px;
            color: #666;
        }
        
        .footer .org {
            font-weight: bold;
            color: #0b7a3b;
        }
        
        .watermark {
            position: relative;
        }
        
        .watermark::after {
            content: "COSST 2026";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 80px;
            color: rgba(11, 122, 59, 0.04);
            font-weight: bold;
            pointer-events: none;
            z-index: 0;
        }
        
        .status-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-badge.confirmed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .alert-msg {
            padding: 15px 20px;
            border-radius: 4px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert i {
            font-size: 20px;
        }
        
        /* Responsive */
        @media (max-width: 600px) {
            .invitation-container { padding: 20px; }
            .participant-info td { display: block; padding: 4px 0; }
            .participant-info .label { width: 100%; }
            .header h1 { font-size: 18px; }
            .header h2 { font-size: 15px; }
            .toolbar { flex-direction: column; }
            .btn { justify-content: center; width: 100%; }
            .watermark::after { font-size: 40px; }
        }
        
        @media print and (max-width: 600px) {
            .invitation-container { padding: 10px; }
            .participant-info { padding: 10px; }
        }
    </style>
</head>
<body>

<?php if ($action === 'email'): ?>
    <div class="toolbar no-print">
        <div class="alert alert-<?= $email_sent ? 'success' : 'error' ?>" style="width:100%; margin:0;">
            <i class="fas fa-<?= $email_sent ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?php if ($email_sent): ?>
                ✅ Email envoyé avec succès à <?= htmlspecialchars($participant['email']) ?>
            <?php else: ?>
                ❌ Erreur lors de l'envoi de l'email. Vérifiez la configuration SMTP.
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Barre d'outils -->
<div class="toolbar no-print">
    <button onclick="window.print()" class="btn btn-primary">
        <i class="fas fa-print"></i> Imprimer / PDF
    </button>
    <button onclick="downloadPDF()" class="btn btn-success">
        <i class="fas fa-file-pdf"></i> Télécharger PDF
    </button>
    <a href="admin_actions.php?action=send_invitation&id=<?= $id ?>" class="btn btn-warning">
        <i class="fas fa-envelope"></i> Envoyer par email
    </a>
    <a href="admin.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Retour
    </a>
</div>

<!-- Contenu de l'invitation -->
<div class="invitation-container watermark" id="invitationContent">
    <div class="header">
        <img src="https://scsst.cm/wp-content/uploads/2026/05/ChatGPT-Image-20-mai-2026-09_17_13.png" alt="SCSST Logo">
        <h1>SOCIÉTÉ CAMEROUNAISE DE CHIRURGIE</h1>
        <h2>THORACIQUE ET CARDIO-VASCULAIRE</h2>
        <h3>5<sup>e</sup> Congrès International - Douala 2026</h3>
    </div>
    
    <div class="content">
        <div class="title">
            LETTRE D'INVITATION OFFICIELLE
        </div>
        
        <p style="text-align:justify;">
            Le Président du Comité d'Organisation du 5<sup>e</sup> Congrès International de la 
            Société Camerounaise de Chirurgie Thoracique et Cardio-Vasculaire,
        </p>
        
        <p style="text-align:justify; font-weight:bold; font-size:16px; margin:20px 0; text-align:center;">
            Atteste par la présente que
        </p>
        
        <div class="participant-info">
            <table>
                <tr>
                    <td class="label">Nom complet :</td>
                    <td class="value"><strong><?= htmlspecialchars($participant['titre'] . ' ' . $participant['prenom'] . ' ' . $participant['nom']) ?></strong></td>
                </tr>
                <tr>
                    <td class="label">Profession :</td>
                    <td class="value"><?= htmlspecialchars($participant['profession']) ?></td>
                </tr>
                <tr>
                    <td class="label">Institution / Entreprise :</td>
                    <td class="value"><?= htmlspecialchars($participant['institution']) ?></td>
                </tr>
                <tr>
                    <td class="label">Service :</td>
                    <td class="value"><?= htmlspecialchars($participant['service']) ?></td>
                </tr>
                <tr>
                    <td class="label">Adresse :</td>
                    <td class="value"><?= htmlspecialchars($participant['adresse'] . ', ' . $participant['ville'] . ' - ' . $participant['pays']) ?></td>
                </tr>
                <tr>
                    <td class="label">Téléphone :</td>
                    <td class="value"><?= htmlspecialchars($participant['telephone']) ?></td>
                </tr>
                <tr>
                    <td class="label">Email :</td>
                    <td class="value"><?= htmlspecialchars($participant['email']) ?></td>
                </tr>
                <tr>
                    <td class="label">Référence :</td>
                    <td class="value"><strong><?= htmlspecialchars($participant['reference_unique']) ?></strong></td>
                </tr>
                <tr>
                    <td class="label">Catégorie :</td>
                    <td class="value"><?= strtoupper(str_replace('_', ' ', htmlspecialchars($participant['qualite']))) ?></td>
                </tr>
                <tr>
                    <td class="label">Statut :</td>
                    <td class="value">
                        <span class="status-badge <?= $participant['statut_paiement'] === 'Succès' ? 'confirmed' : 'pending' ?>">
                            <?= $participant['statut_paiement'] === 'Succès' ? '✅ Inscription confirmée' : '⏳ En attente de validation' ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td class="label">Date du Congrès :</td>
                    <td class="value"><strong>15 - 17 Octobre 2026</strong></td>
                </tr>
                <tr>
                    <td class="label">Lieu :</td>
                    <td class="value"><strong>Douala, Cameroun</strong></td>
                </tr>
            </table>
        </div>
        
        <p style="text-align:justify; margin-top:20px;">
            Est officiellement invité(e) à participer en qualité de <strong><?= strtoupper(str_replace('_', ' ', htmlspecialchars($participant['qualite']))) ?></strong> 
            au 5<sup>e</sup> Congrès International de la Société Camerounaise de Chirurgie Thoracique et Cardio-Vasculaire (SCSST).
        </p>
        
        <div style="background:#f8f9fa; padding:15px 20px; border-radius:4px; border-left:4px solid #e67e22; margin:20px 0;">
            <p style="margin:0; font-weight:600; color:#e67e22;">
                📌 Objectif de cette invitation :
            </p>
            <p style="margin:5px 0 0; text-align:justify;">
                Cette lettre d'invitation est délivrée pour faciliter les démarches administratives 
                et consulaires nécessaires à l'obtention d'un visa d'entrée au Cameroun. 
                Elle atteste de la participation officielle du concerné à cet événement scientifique 
                d'envergure internationale.
            </p>
        </div>
        
        <?php if ($participant['statut_paiement'] === 'Succès'): ?>
            <div style="background:#d4edda; padding:12px 20px; border-radius:4px; border:1px solid #c3e6cb; margin:15px 0; text-align:center;">
                <strong>✅ Inscription confirmée</strong> - Badge électronique disponible
            </div>
        <?php else: ?>
            <div style="background:#fff3cd; padding:12px 20px; border-radius:4px; border:1px solid #ffeaa7; margin:15px 0; text-align:center;">
                <strong>⏳ En attente de confirmation</strong> - Veuillez finaliser votre paiement
            </div>
        <?php endif; ?>
        
        <div class="signature">
            <p style="margin-bottom:30px;">Fait à Douala, le <strong><?= date('d/m/Y') ?></strong></p>
            
            <div style="margin-top:30px;">
                <div class="signature-line"></div>
                <p style="margin:5px 0 0;">
                    <strong>Dr. NGUYEN Armand</strong><br>
                    <em>Président du Comité d'Organisation</em><br>
                    <span style="font-size:12px; color:#666;">COSST 2026</span>
                </p>
            </div>
            
            <div style="margin-top:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                <div style="font-size:12px; color:#666;">
                    <div>Cachet de l'organisation</div>
                    <div style="width:80px; height:80px; border:2px dashed #ddd; border-radius:50%; margin-top:5px; display:flex; align-items:center; justify-content:center; color:#ccc;">
                        <span style="font-size:10px;">SCSST</span>
                    </div>
                </div>
                <div style="text-align:right; font-size:12px; color:#666;">
                    <div>Référence : <strong><?= $participant['reference_unique'] ?></strong></div>
                    <div>Date d'émission : <?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <div class="org">SOCIÉTÉ CAMEROUNAISE DE CHIRURGIE THORACIQUE ET CARDIO-VASCULAIRE</div>
        <div style="margin:5px 0;">
            Tél: +237 699 999 999 | Email: <a href="mailto:contact@scsst.cm" style="color:#0b7a3b; text-decoration:none;">contact@scsst.cm</a> | 
            Site: <a href="https://scsst.cm" style="color:#0b7a3b; text-decoration:none;">www.scsst.cm</a>
        </div>
        <div style="font-size:11px; margin-top:10px; color:#999;">
            Cette lettre est délivrée automatiquement par le système d'inscription du COSST 2026.<br>
            Elle est valable uniquement pour les démarches administratives liées à la participation au Congrès.
        </div>
    </div>
</div>

<script>
// Fonction pour télécharger en PDF via l'impression
function downloadPDF() {
    alert("📄 Pour télécharger en PDF :\n\n1. Cliquez sur 'Imprimer' ou utilisez Ctrl+P\n2. Dans la boîte de dialogue, choisissez 'Enregistrer au format PDF' ou 'Microsoft Print to PDF'\n3. Cliquez sur 'Enregistrer'\n\n📧 Vous pouvez aussi utiliser le bouton 'Envoyer par email' pour l'envoyer directement au participant.");
    window.print();
}

// Fonction pour envoyer par email
function sendEmail() {
    window.location.href = 'admin_actions.php?action=send_invitation&id=<?= $id ?>';
}

// Auto-impression si paramètre print=1
<?php if ($print_mode): ?>
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 500);
    };
<?php endif; ?>

// Gestion des messages d'erreur
<?php if ($action === 'email' && isset($email_sent)): ?>
    setTimeout(function() {
        const alert = document.querySelector('.alert');
        if (alert) {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(function() {
                alert.remove();
            }, 500);
        }
    }, 5000);
<?php endif; ?>

// Raccourci clavier Ctrl+P pour imprimer
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        // Laisser le comportement par défaut de l'impression
        return true;
    }
});
</script>

</body>
</html>