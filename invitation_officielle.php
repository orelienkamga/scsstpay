<?php
// invitation_officielle.php - Lettre d'invitation officielle COSST 2026
            require_once 'vendor/autoload.php';
            use PHPMailer\PHPMailer\PHPMailer;
            use PHPMailer\PHPMailer\Exception;
require_once 'db.php';

// Vérifier et ajouter les colonnes si elles n'existent pas
function checkAndAddColumns($pdo) {
    $columns = [
        'date_naissance' => "DATE NULL",
        'lieu_naissance' => "VARCHAR(200) NULL",
        'nationalite' => "VARCHAR(100) NULL",
        'numero_passeport' => "VARCHAR(50) NULL",
        'date_expiration_passeport' => "DATE NULL",
        'adresse_complete' => "VARCHAR(300) NULL",
        'boite_postale' => "VARCHAR(50) NULL",
        'invitation_data' => "JSON NULL"
    ];
    
    foreach ($columns as $column => $definition) {
        try {
            $pdo->exec("ALTER TABLE inscriptions ADD COLUMN IF NOT EXISTS $column $definition");
        } catch (PDOException $e) {
            // Ignorer les erreurs si la colonne existe déjà
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                // Essayer sans IF NOT EXISTS pour les versions plus anciennes
                try {
                    $pdo->exec("ALTER TABLE inscriptions ADD COLUMN $column $definition");
                } catch (PDOException $e2) {
                    // Ignorer si la colonne existe déjà
                }
            }
        }
    }
}

// Appeler la fonction pour vérifier/ajouter les colonnes
checkAndAddColumns($pdo);

// Récupérer l'ID du participant
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'view';

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
    $stmt->execute([$id]);
    $participant = $stmt->fetch();
    
    if (!$participant) {
        die("Participant non trouvé");
    }
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_invitation'])) {
    $update_data = [
        'date_naissance' => !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null,
        'lieu_naissance' => !empty($_POST['lieu_naissance']) ? $_POST['lieu_naissance'] : null,
        'nationalite' => !empty($_POST['nationalite']) ? $_POST['nationalite'] : null,
        'numero_passeport' => !empty($_POST['passeport']) ? $_POST['passeport'] : null,
        'date_expiration_passeport' => !empty($_POST['date_expiration']) ? $_POST['date_expiration'] : null,
        'adresse_complete' => !empty($_POST['adresse']) ? $_POST['adresse'] : null,
        'boite_postale' => !empty($_POST['bp']) ? $_POST['bp'] : null
    ];
    
    // Construire la requête dynamiquement
    $sql = "UPDATE inscriptions SET ";
    $fields = [];
    $params = [];
    
    foreach ($update_data as $key => $value) {
        $fields[] = "$key = ?";
        $params[] = $value;
    }
    
    $sql .= implode(', ', $fields);
    $sql .= " WHERE id = ?";
    $params[] = $id;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    // Recharger les données du participant
    $stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
    $stmt->execute([$id]);
    $participant = $stmt->fetch();
    
    $saved_message = "✅ Informations sauvegardées avec succès !";
}

// Si action = print, afficher directement la version imprimable
$is_print = ($action === 'print');

// Si action = email, envoyer par email
$email_sent = false;
if ($action === 'email' && $participant) {
    $email_sent = sendInvitationEmail($participant);
}

// Fonction d'envoi d'email
function sendInvitationEmail($participant) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $domain = $_SERVER['HTTP_HOST'];
    $invitation_url = $protocol . $domain . "/invitation_officielle.php?id=" . $participant['id'] . "&action=view";
    $print_url = $protocol . $domain . "/invitation_officielle.php?id=" . $participant['id'] . "&action=print";
    
    $subject = "Lettre d'invitation officielle - COSST 2026";
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
            .container { max-width: 700px; margin: 0 auto; padding: 20px; }
            .header { text-align: center; border-bottom: 3px solid #0b7a3b; padding-bottom: 15px; margin-bottom: 20px; }
            .header img { max-width: 150px; }
            .content { padding: 15px 0; }
            .btn { display: inline-block; padding: 12px 24px; background: #0b7a3b; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; }
            .btn-print { background: #17a2b8; }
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
                        <strong>Date naissance :</strong> ' . (!empty($participant['date_naissance']) ? date('d/m/Y', strtotime($participant['date_naissance'])) : 'Non renseignée') . '<br>
                        <strong>Lieu naissance :</strong> ' . htmlspecialchars($participant['lieu_naissance'] ?? 'Non renseigné') . '<br>
                        <strong>Nationalité :</strong> ' . htmlspecialchars($participant['nationalite'] ?? 'Non renseignée') . '<br>
                        <strong>Passeport :</strong> ' . htmlspecialchars($participant['numero_passeport'] ?? 'Non renseigné') . '<br>
                        <strong>Date expiration :</strong> ' . (!empty($participant['date_expiration_passeport']) ? date('d/m/Y', strtotime($participant['date_expiration_passeport'])) : 'Non renseignée') . '<br>
                        <strong>Adresse :</strong> ' . htmlspecialchars($participant['adresse_complete'] ?? 'Non renseignée') . '<br>
                        <strong>BP :</strong> ' . htmlspecialchars($participant['boite_postale'] ?? 'Non renseigné') . '<br>
                        <strong>Statut :</strong> ' . htmlspecialchars($participant['statut_paiement']) . '<br>
                        <strong>Date congrès :</strong> 13-15 Octobre 2026<br>
                        <strong>Lieu :</strong> Douala, Hôtel Best Western Plus-Soaho Douala Airport
                    </p>
                </div>
                
                <div style="text-align: center; margin: 25px 0;">
                    <a href="' . $invitation_url . '" class="btn" target="_blank">
                        📄 Consulter ma lettre d\'invitation
                    </a>
                    <br><br>
                    <a href="' . $print_url . '" class="btn btn-print" target="_blank">
                        🖨️ Version imprimable
                    </a>
                </div>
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
    
    // Envoi direct
    try {
        if (file_exists('vendor/autoload.php')) {

            
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'contact@scsst.cm';
            $mail->Password = '';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;
            $mail->setFrom('contact@scsst.cm', 'COSST 2026');
            $mail->addAddress($participant['email']);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = strip_tags($html);
            $mail->isHTML(true);
            $mail->send();
            return true;
        } else {
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: COSST 2026 <contact@scsst.cm>\r\n";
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
    <title>Lettre d'invitation officielle - COSST 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Times New Roman', 'Georgia', serif;
            background: #f4f6f9;
            padding: 20px;
            display: flex;
            justify-content: center;
        }

        .container {
            max-width: 210mm;
            width: 100%;
            background: white;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        @media print {
            body { background: white; padding: 0; margin: 0; }
            .container { box-shadow: none; max-width: 100%; }
            .no-print { display: none !important; }
            .letter-content { padding: 20mm 20mm !important; }
            .form-section { display: none !important; }
            .toolbar { display: none !important; }
            .alert-msg { display: none !important; }
        }

        @media screen {
            .container { border-radius: 8px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        }

        /* Barre d'outils */
        .toolbar {
            background: #2c3e50;
            padding: 15px 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .toolbar .btn {
            padding: 10px 18px;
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
            color: white;
        }

        .btn-primary { background: #0b7a3b; }
        .btn-primary:hover { background: #085a2b; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        .btn-info { background: #17a2b8; }
        .btn-info:hover { background: #117a8b; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #5a6268; }

        /* Alert */
        .alert-msg {
            padding: 12px 20px;
            margin: 10px 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Formulaire */
        .form-section {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }

        .form-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-family: 'Segoe UI', sans-serif;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 4px;
            font-family: 'Segoe UI', sans-serif;
        }

        .form-group input {
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s;
            font-family: 'Segoe UI', sans-serif;
        }

        .form-group input:focus {
            border-color: #0b7a3b;
            outline: none;
            box-shadow: 0 0 0 3px rgba(11, 122, 59, 0.15);
        }

        .form-actions {
            grid-column: span 2;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 10px;
        }

        .btn-save {
            background: #0b7a3b;
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-save:hover { background: #085a2b; }

        /* Contenu de la lettre */
        .letter-content {
            padding: 15mm 20mm;
            font-size: 12pt;
            line-height: 1.6;
            color: #1a1a1a;
        }

        .letter-header { text-align: center; margin-bottom: 25px; }
        .letter-header img { max-width: 100%; height: auto; }

        .reference { text-align: right; margin-bottom: 20px; font-size: 11pt; }
        .date { text-align: right; margin-bottom: 25px; font-size: 12pt; }
        .objet { text-align: center; font-size: 14pt; font-weight: bold; text-transform: uppercase; margin-bottom: 20px; color: #0b7a3b; }
        .body-text { text-align: justify; margin-bottom: 15px; }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 11pt;
        }

        .info-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #dee2e6;
        }

        .info-table .label {
            font-weight: 600;
            width: 30%;
            color: #2c3e50;
        }

        .info-table .value {
            width: 70%;
            font-weight: 500;
        }

        .info-table .value-empty {
            color: #999;
            font-style: italic;
        }

        .info-table .value-filled {
            color: #1a1a1a;
        }

        .signature { margin-top: 40px; }
        .signature img { max-width: 200px; height: auto; display: block; margin-bottom: 10px; }
        .signature .title { font-weight: 600; margin: 5px 0; }
        .signature .subtitle { font-style: italic; color: #555; }

        .letter-footer { margin-top: 30px; text-align: center; border-top: 1px solid #dee2e6; padding-top: 15px; }
        .letter-footer img { max-width: 100%; height: auto; }

        /* Responsive */
        @media (max-width: 600px) {
            .letter-content { padding: 10mm 12mm; }
            .toolbar { flex-direction: column; }
            .toolbar .btn { width: 100%; justify-content: center; }
            .form-grid { grid-template-columns: 1fr; }
            .form-actions { grid-column: span 1; flex-direction: column; }
            .form-actions .btn { width: 100%; justify-content: center; }
            .info-table td { display: block; padding: 3px 0; }
            .info-table .label { width: 100%; }
            .info-table .value { width: 100%; padding-left: 10px; }
        }
    </style>
</head>
<body>

<div class="container" id="letterContainer">
    <!-- Barre d'outils -->
    <div class="toolbar no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Imprimer
        </button>
        <button onclick="generatePDF()" class="btn btn-success">
            <i class="fas fa-file-pdf"></i> Télécharger PDF
        </button>
        <a href="admin_actions.php?action=send_invitation_officielle&id=<?= $id ?>" class="btn btn-warning">
            <i class="fas fa-envelope"></i> Envoyer par email
        </a>
        <a href="admin.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
        <button onclick="toggleForm()" class="btn btn-info">
            <i class="fas fa-edit"></i> Modifier les infos
        </button>
    </div>

    <?php if (isset($saved_message)): ?>
        <div class="alert-msg alert-success no-print">
            <i class="fas fa-check-circle"></i> <?= $saved_message ?>
        </div>
    <?php endif; ?>

    <?php if ($action === 'email'): ?>
        <div class="alert-msg alert-<?= $email_sent ? 'success' : 'error' ?> no-print">
            <i class="fas fa-<?= $email_sent ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= $email_sent ? '✅ Email envoyé avec succès' : '❌ Erreur lors de l\'envoi de l\'email' ?>
        </div>
    <?php endif; ?>

    <!-- Formulaire de saisie -->
    <div class="form-section no-print" id="formSection">
        <h3><i class="fas fa-edit"></i> Informations complémentaires</h3>
        <p style="color: #6c757d; margin-bottom: 15px; font-family: 'Segoe UI', sans-serif; font-size: 14px;">
            Remplissez les champs ci-dessous pour compléter la lettre d'invitation. Ces informations sont sauvegardées en base de données.
        </p>
        
        <form method="POST" action="" id="invitationForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="date_naissance">Date de naissance</label>
                    <input type="date" id="date_naissance" name="date_naissance" 
                           value="<?= htmlspecialchars($participant['date_naissance'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="lieu_naissance">Lieu de naissance</label>
                    <input type="text" id="lieu_naissance" name="lieu_naissance" 
                           placeholder="Ex: Douala, Cameroun" 
                           value="<?= htmlspecialchars($participant['lieu_naissance'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="nationalite">Nationalité</label>
                    <input type="text" id="nationalite" name="nationalite" 
                           placeholder="Ex: Camerounaise" 
                           value="<?= htmlspecialchars($participant['nationalite'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="passeport">Numéro de passeport</label>
                    <input type="text" id="passeport" name="passeport" 
                           placeholder="Ex: PA123456" 
                           value="<?= htmlspecialchars($participant['numero_passeport'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="date_expiration">Date d'expiration du passeport</label>
                    <input type="date" id="date_expiration" name="date_expiration" 
                           value="<?= htmlspecialchars($participant['date_expiration_passeport'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse complète</label>
                    <input type="text" id="adresse" name="adresse" 
                           placeholder="Ex: Rue XYZ, Quartier..." 
                           value="<?= htmlspecialchars($participant['adresse_complete'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="bp">Boîte Postale (BP)</label>
                    <input type="text" id="bp" name="bp" 
                           placeholder="Ex: BP 4758" 
                           value="<?= htmlspecialchars($participant['boite_postale'] ?? '') ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" name="save_invitation" class="btn-save">
                        <i class="fas fa-save"></i> Sauvegarder les informations
                    </button>
                    <button type="button" class="btn-save" onclick="window.print()" style="background: #17a2b8;">
                        <i class="fas fa-print"></i> Imprimer la lettre
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Contenu de la lettre -->
    <div class="letter-content" id="letterContent">
        <!-- En-tête -->
        <div class="letter-header">
            <img src="images/header.jpg" alt="En-tête SCSST" onerror="this.style.display='none'">
        </div>

        <!-- Référence -->
        <div class="reference">
            <strong>Ref:</strong> <?= htmlspecialchars($participant['reference_unique'] ?? 'XXXX/YY/COSST5/LI/SCSST/2026') ?>
        </div>

        <!-- Date -->
        <div class="date">
            Douala, le <?= date('d/m/Y') ?>
        </div>

        <!-- Objet -->
        <div class="objet">
            LETTRE D'INVITATION OFFICIELLE
        </div>

        <!-- Corps -->
        <div class="body-text">
            Cher(e) M./Mme,
        </div>

        <div class="body-text">
            Nous serons heureux de vous accueillir au <strong>5ème Congrès Scientifique International sur la Sécurité et Santé au Travail (COSST5)</strong> qui se déroulera du <strong>13 au 15 Octobre 2026</strong> à <strong>Douala, Hôtel Best Western Plus-Soaho Douala Airport</strong>.
        </div>

        <div class="body-text">
            Cette lettre vaut pour invitation officielle de :
        </div>

        <!-- Tableau des informations -->
        <table class="info-table">
            <tr>
                <td class="label">Nom :</td>
                <td class="value value-filled"><strong><?= htmlspecialchars(strtoupper($participant['nom'] ?? '')) ?></strong></td>
            </tr>
            <tr>
                <td class="label">Prénom :</td>
                <td class="value value-filled"><strong><?= htmlspecialchars(ucfirst($participant['prenom'] ?? '')) ?></strong></td>
            </tr>
            <tr>
                <td class="label">Entreprise :</td>
                <td class="value value-filled"><strong><?= htmlspecialchars($participant['institution'] ?? '') ?></strong></td>
            </tr>
            <tr>
                <td class="label">Adresse :</td>
                <td class="value <?= !empty($participant['adresse_complete']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['adresse_complete'])): ?>
                        <strong><?= htmlspecialchars($participant['adresse_complete']) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">BP :</td>
                <td class="value <?= !empty($participant['boite_postale']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['boite_postale'])): ?>
                        <strong><?= htmlspecialchars($participant['boite_postale']) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Date de naissance :</td>
                <td class="value <?= !empty($participant['date_naissance']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['date_naissance'])): ?>
                        <strong><?= date('d/m/Y', strtotime($participant['date_naissance'])) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Lieu de naissance :</td>
                <td class="value <?= !empty($participant['lieu_naissance']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['lieu_naissance'])): ?>
                        <strong><?= htmlspecialchars($participant['lieu_naissance']) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Nationalité :</td>
                <td class="value <?= !empty($participant['nationalite']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['nationalite'])): ?>
                        <strong><?= htmlspecialchars($participant['nationalite']) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Numéro de passeport :</td>
                <td class="value <?= !empty($participant['numero_passeport']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['numero_passeport'])): ?>
                        <strong><?= htmlspecialchars($participant['numero_passeport']) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td class="label">Date d'expiration :</td>
                <td class="value <?= !empty($participant['date_expiration_passeport']) ? 'value-filled' : 'value-empty' ?>">
                    <?php if (!empty($participant['date_expiration_passeport'])): ?>
                        <strong><?= date('d/m/Y', strtotime($participant['date_expiration_passeport'])) ?></strong>
                    <?php else: ?>
                        <em>(À compléter dans le formulaire)</em>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="body-text">
            Cette lettre d'invitation doit être utilisée dans le cadre de votre démarche d'obtention de visa ou de mise en disponibilité pour participer au <strong>5ème Congrès Scientifique International sur la Sécurité et Santé au Travail COSST5</strong>.
        </div>

        <div class="body-text" style="font-style: italic; color: #666; background: #f8f9fa; padding: 10px; border-left: 3px solid #dc3545;">
            Veuillez noter que ce courrier ne vous dispense pas de vous inscrire au congrès. Le Comité d'Organisation décline toute responsabilité en cas de refus de visa ou d'utilisation frauduleuse ou abusive de cette lettre.
        </div>

        <div class="body-text" style="margin-top: 20px;">
            Dans l'attente de vous recevoir au congrès, nous restons à votre entière disposition pour tout complément d'information.
        </div>

        <div class="body-text" style="margin-top: 15px;">
            Sincères salutations,
        </div>

        <!-- Signature -->
        <div class="signature">
            <img src="images/signature.png" alt="Signature" onerror="this.style.display='none'">
            <div class="title">Dr. NGUYEN Armand</div>
            <div class="subtitle">Président Exécutif de la SCSST</div>
            <div style="font-size: 11px; color: #666;">Pour le comité d'organisation</div>
        </div>

        <!-- Pied de page -->
        <div class="letter-footer">
            <img src="images/footer.jpg" alt="Pied de page" onerror="this.style.display='none'">
        </div>
    </div>
</div>

<script>
// Fonction pour générer le PDF
function generatePDF() {
    alert('📄 Pour télécharger en PDF :\n\n1. Cliquez sur "Imprimer"\n2. Dans la boîte de dialogue, choisissez "Enregistrer au format PDF" ou "Microsoft Print to PDF"\n3. Cliquez sur "Enregistrer"');
    window.print();
}

// Fonction pour afficher/masquer le formulaire
function toggleForm() {
    const form = document.getElementById('formSection');
    if (form.style.display === 'none') {
        form.style.display = 'block';
    } else {
        form.style.display = 'none';
    }
}

// Si action=print, imprimer automatiquement
<?php if ($action === 'print'): ?>
    window.onload = function() {
        document.getElementById('formSection').style.display = 'none';
        setTimeout(function() {
            window.print();
        }, 1000);
    };
<?php endif; ?>

// Vérifier si toutes les informations sont remplies
function checkAllFilled() {
    const fields = ['date_naissance', 'lieu_naissance', 'nationalite', 'passeport', 'date_expiration', 'adresse', 'bp'];
    let allFilled = true;
    fields.forEach(id => {
        const el = document.getElementById(id);
        if (el && !el.value) {
            allFilled = false;
        }
    });
    return allFilled;
}

// Au chargement, masquer le formulaire si tout est rempli
window.onload = function() {
    <?php if ($action !== 'print'): ?>
        const allFilled = <?= (!empty($participant['date_naissance']) && !empty($participant['lieu_naissance']) && 
                             !empty($participant['nationalite']) && !empty($participant['numero_passeport']) && 
                             !empty($participant['date_expiration_passeport']) && !empty($participant['adresse_complete']) && 
                             !empty($participant['boite_postale'])) ? 'true' : 'false' ?>;
        if (allFilled) {
            document.getElementById('formSection').style.display = 'none';
        }
    <?php endif; ?>
};

// Raccourci clavier Ctrl+P pour imprimer
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        return true;
    }
});

// Auto-fermeture des messages d'alerte
<?php if ($action === 'email' || isset($saved_message)): ?>
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert-msg');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(function() {
                alert.remove();
            }, 500);
        });
    }, 5000);
<?php endif; ?>
</script>

</body>
</html>