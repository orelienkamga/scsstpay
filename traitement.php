<?php

// Activer le rapport de toutes les erreurs PHP
error_reporting(E_ALL);

// Forcer l'affichage des erreurs à l'écran
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

/**
 * Script de traitement des inscriptions avec génération de lien de paiement Tara Money — SCSST 2026
 */
require_once 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    $qualite       = htmlspecialchars(strip_tags(trim($_POST['qualite'] ?? '')));
    $titre         = htmlspecialchars(strip_tags(trim($_POST['titre'] ?? '')));
    $profession    = htmlspecialchars(strip_tags(trim($_POST['profession'] ?? '')));
    $nom           = htmlspecialchars(strip_tags(trim($_POST['nom'] ?? '')));
    $prenom        = htmlspecialchars(strip_tags(trim($_POST['prenom'] ?? '')));
    $mode_exercice = htmlspecialchars(strip_tags(trim($_POST['mode_exercice'] ?? '')));
    $telephone     = htmlspecialchars(strip_tags(trim($_POST['telephone'] ?? '')));
    $email         = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $email_cc      = filter_var(trim($_POST['email_cc'] ?? ''), FILTER_SANITIZE_EMAIL);
    $institution   = htmlspecialchars(strip_tags(trim($_POST['institution'] ?? '')));
    $service       = htmlspecialchars(strip_tags(trim($_POST['service'] ?? '')));
    $adresse       = htmlspecialchars(strip_tags(trim($_POST['adresse'] ?? '')));
    $code_postal   = htmlspecialchars(strip_tags(trim($_POST['code_postal'] ?? '')));
    $ville         = htmlspecialchars(strip_tags(trim($_POST['ville'] ?? '')));
    $pays          = htmlspecialchars(strip_tags(trim($_POST['pays'] ?? '')));
    $region        = htmlspecialchars(strip_tags(trim($_POST['region'] ?? '')));
    $notes         = htmlspecialchars(strip_tags(trim($_POST['notes'] ?? '')));
    
    // Ligne du montant principal commentée pour les tests
    // $final_price   = intval($_POST['final_price'] ?? 0);
    
    // Montant de test fixé à 10 XAF
    $final_price   = 10; 

    // Récupération ou génération de la référence unique
    $unique_order_id = $_POST['reference_unique'] ?? ('SCSST-' . time() . '-' . rand(100, 999));

    if (empty($qualite) || empty($nom) || empty($prenom) || empty($email) || empty($telephone) || empty($final_price)) {
        die("Erreur de validation : Veuillez compléter l'ensemble des champs requis.");
    }

    $saved_file_destination = $_POST['existing_file'] ?? "";
    $needs_upload = in_array($qualite, ['etudiant_medecine', 'medecin_specialisation', 'membre_scsst', 'membre_sopsast']);
    
    // Traitement du fichier justificatif
    if ($needs_upload && isset($_FILES['justificatif']) && $_FILES['justificatif']['error'] === 0) {
        $file = $_FILES['justificatif'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (in_array($extension, $allowed)) {
            $dir = 'uploads/congres2026/';
            if (!is_dir($dir)) { mkdir($dir, 0755, true); }
            $new_name = 'doc_' . md5(time() . uniqid()) . '.' . $extension;
            $saved_file_destination = $dir . $new_name;
            
            if (!move_uploaded_file($file['tmp_name'], $saved_file_destination)) {
                die("Une erreur technique est survenue durant le transfert de votre pièce justificative.");
            }
        } else {
            die("Extension refusée.");
        }
    }

    // Sauvegarde initiale en Base de Données (Si ce n'est pas une tentative de re-clic)
    if (!isset($_POST['trigger_payment'])) {
        $stmt = $pdo->prepare("INSERT INTO inscriptions (reference_unique, qualite, titre, profession, nom, prenom, mode_exercice, telephone, email, email_cc, institution, service, adresse, code_postal, ville, pays, region, justificatif_path, notes, montant, statut_paiement) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'En attente')");
        $stmt->execute([$unique_order_id, $qualite, $titre, $profession, $nom, $prenom, $mode_exercice, $telephone, $email, $email_cc, $institution, $service, $adresse, $code_postal, $ville, $pays, $region, $saved_file_destination, $notes, $final_price]);
    }

    // Gestion de la génération du lien de paiement au clic sur le bouton
    $api_error = "";
    if (isset($_POST['trigger_payment'])) {
        
        // Protocoles de redirection dynamiques
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
        $domain = $_SERVER['HTTP_HOST'];

        // Payload structuré selon la documentation Payment Links API
        $tara_payload = [
            "apiKey"             => "ioUnKyKMQ4a8Vphl9avyxcR3",
            "businessId"         => "JMrYJQieuU",
            "productId"          => $unique_order_id,
            "productName"        => "TEST Congres SCSST 2026 - " . strtoupper($qualite),
            "productPrice"       => $final_price,
            "productDescription" => "Frais d'inscription (TEST 10 XAF) pour " . $titre . " " . $nom . " " . $prenom,
            "productPictureUrl"  => "", 
            "returnUrl"          => $protocol . $domain . "/confirmation.php?ref=" . $unique_order_id,
            "webHookUrl"         => $protocol . $domain . "/webhook_tara.php" 
        ];

        // Initialisation de l'appel cURL vers le endpoint Payment Links
        $ch = curl_init("https://www.dklo.co/api/tara/paymentlinks");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($tara_payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200 || $http_code === 201) {
            $res_data = json_decode($response, true);
            
            if (isset($res_data['status']) && (strtoupper($res_data['status']) === 'SUCCESS')) {
                $payment_url = $res_data['generalLink'] ?? '';
                
                if (!empty($payment_url)) {
                    // Redirection immédiate vers la plateforme de paiement Tara Money
                    header("Location: " . $payment_url);
                    exit;
                } else {
                    $api_error = "Le lien général de paiement n'a pas pu être généré.";
                }
            } else {
                $api_error = "Échec API : " . ($res_data['message'] ?? 'Impossible de générer la passerelle.');
            }
        } else {
            $api_error = "Erreur réseau avec la passerelle financière (Code HTTP : $http_code).";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Mode Test - Facture Provisoire SCSST</title>
        <style>
            body { font-family: sans-serif; background-color: #f4f6f8; padding: 20px; color: #333; }
            .invoice-box { max-width: 600px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-top: 5px solid #d35400; }
            .title { color: #d35400; border-bottom: 1px solid #eee; padding-bottom: 10px; font-size: 20px; }
            .row-data { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #f1f1f1; font-size: 14px; }
            .total-row { font-size: 18px; font-weight: bold; color: #d35400; background: #fff5ee; padding: 12px; margin-top: 15px; border-radius: 4px; }
            .btn-pay { display: block; width: 100%; text-align: center; background: #d35400; color: #fff; text-decoration: none; padding: 14px 0; font-weight: bold; border-radius: 4px; border: none; margin-top: 25px; cursor: pointer; font-size: 16px; transition: background 0.2s; }
            .btn-pay:hover { background: #b33900; }
            .alert { padding: 15px; border-radius: 4px; margin-bottom: 15px; font-size: 14px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
            .badge-test { background: #e67e22; color: white; padding: 3px 8px; font-size: 11px; font-weight: bold; border-radius: 3px; text-transform: uppercase; vertical-align: middle; }
        </style>
    </head>
    <body>
    <div class="invoice-box">
        <h3 class="title">Fiche de Pré-enregistrement <span class="badge-test">Mode Test (10 XAF)</span></h3>
        
        <?php if (!empty($api_error)): ?>
            <div class="alert"><?= $api_error; ?></div>
        <?php endif; ?>

        <p>Référence Commande : <strong><?= $unique_order_id; ?></strong></p>
        <p>Participant : <strong><?= $titre . ' ' . $nom . ' ' . $prenom; ?></strong></p>
        <div class="row-data"><strong>Téléphone :</strong> <span><?= $telephone; ?></span></div>
        <div class="row-data"><strong>Email :</strong> <span><?= $email; ?></span></div>
        <div class="row-data total-row"><span>TOTAL À PAYER (TEST) :</span><span><?= number_format($final_price, 0, ',', ' '); ?> XAF</span></div>

        <form method="POST" action="">
            <input type="hidden" name="reference_unique" value="<?= $unique_order_id; ?>">
            <input type="hidden" name="existing_file" value="<?= $saved_file_destination; ?>">
            <input type="hidden" name="qualite" value="<?= $qualite; ?>"><input type="hidden" name="titre" value="<?= $titre; ?>"><input type="hidden" name="profession" value="<?= $profession; ?>"><input type="hidden" name="nom" value="<?= $nom; ?>"><input type="hidden" name="prenom" value="<?= $prenom; ?>"><input type="hidden" name="telephone" value="<?= $telephone; ?>"><input type="hidden" name="email" value="<?= $email; ?>"><input type="hidden" name="final_price" value="<?= $final_price; ?>"><input type="hidden" name="institution" value="<?= $institution; ?>"><input type="hidden" name="service" value="<?= $service; ?>"><input type="hidden" name="adresse" value="<?= $adresse; ?>"><input type="hidden" name="ville" value="<?= $ville; ?>"><input type="hidden" name="pays" value="<?= $pays; ?>"><input type="hidden" name="region" value="<?= $region; ?>">
            <input type="hidden" name="trigger_payment" value="1">
            
            <button type="submit" class="btn-pay">Tester le Paiement Réduit (10 XAF)</button>
        </form>
    </div>
    </body>
    </html>
    <?php
}


// traitement.php - Ajout des nouvelles fonctionnalités

// Après l'enregistrement en base de données, ajouter :

// 1. Enregistrer l'URL de paiement
if (!empty($payment_url)) {
    $stmt = $pdo->prepare("UPDATE inscriptions SET payment_url = ? WHERE reference_unique = ?");
    $stmt->execute([$payment_url, $unique_order_id]);
}

// 2. Ajouter à la queue d'email de confirmation
$emailManager = new EmailManager($pdo);

// Récupérer les données du participant
$stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE reference_unique = ?");
$stmt->execute([$unique_order_id]);
$participant = $stmt->fetch();

if ($participant) {
    // Variables pour le template
    $template_data = [
        'nom' => $participant['nom'],
        'prenom' => $participant['prenom'],
        'email' => $participant['email'],
        'telephone' => $participant['telephone'],
        'entreprise' => $participant['institution'],
        'fonction' => $participant['profession'],
        'numero_inscription' => $participant['reference_unique'],
        'date_evenement' => '15-17 Octobre 2026',
        'heure_evenement' => '08:00',
        'lieu' => 'Douala, Cameroun',
        'montant' => number_format($participant['montant'], 0, ',', ' ') . ' XAF',
        'reference_paiement' => $participant['reference_unique'],
        'qr_code' => '',
        'badge_url' => ''
    ];
    
    // Récupérer le modèle de confirmation
    $template = $emailManager->getTemplate('confirmation');
    if ($template) {
        $processed = $emailManager->processTemplate($template, $template_data);
        $emailManager->addToQueue(
            $participant['id'],
            'confirmation',
            $participant['email'],
            $processed['subject'],
            $processed['html'],
            $processed['text']
        );
    }
}

// 3. Générer le QR Code
$qrBadgeManager = new QRBadgeManager($pdo);
$qrBadgeManager->generateQRCode($participant['id']);