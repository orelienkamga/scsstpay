<?php
// Activer le rapport d'erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

// Récupération de la référence depuis l'URL
$ref = htmlspecialchars(strip_tags(trim($_GET['ref'] ?? '')));

$inscription = null;

if (!empty($ref)) {
    // Recherche des informations du participant en BDD
    $stmt = $pdo->prepare("SELECT nom, prenom, email, statut_paiement, montant FROM inscriptions WHERE reference_unique = ?");
    $stmt->execute([$ref]);
    $inscription = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation d'Inscription — SCSST 2026</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background-color: #f4f6f8; margin: 0; padding: 40px 20px; color: #333; display: flex; justify-content: center; align-items: center; min-height: 80vh; }
        .confirm-box { max-width: 550px; width: 100%; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); text-align: center; }
        .icon { font-size: 50px; margin-bottom: 20px; }
        .icon.success { color: #27ae60; }
        .icon.pending { color: #f39c12; }
        .icon.error { color: #c0392b; }
        h1 { margin-bottom: 10px; font-size: 24px; color: #2c3e50; }
        p { font-size: 15px; color: #555; line-height: 1.6; margin: 10px 0; }
        .details { background: #f8f9fa; border: 1px solid #eef2f5; padding: 15px; border-radius: 6px; margin: 25px 0; text-align: left; font-size: 14px; }
        .details div { padding: 6px 0; display: flex; justify-content: space-between; border-bottom: 1px dashed #e8ecef; }
        .details div:last-child { border-bottom: none; }
        .btn-home { display: inline-block; background: #0b7a3b; color: #fff; text-decoration: none; padding: 12px 25px; font-weight: bold; border-radius: 4px; margin-top: 15px; transition: background 0.2s; }
        .btn-home:hover { background: #085a2b; }
        .badge { padding: 3px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge.succes { background: #d4edda; color: #155724; }
        .badge.en_attente { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>

<div class="confirm-box">
    <?php if ($inscription): ?>
        
        <?php if ($inscription['statut_paiement'] === 'Succès'): ?>
            <div class="icon success">✔</div>
            <h1>Inscription Confirmée !</h1>
            <p>Merci <strong><?= $inscription['titre'] ?? '' ?> <?= $inscription['nom'] ?> <?= $inscription['prenom'] ?></strong>, votre paiement a été validé avec succès. Votre place pour le Congrès SCSST 2026 est désormais réservée.</p>
        <?php else: ?>
            <div class="icon pending">⏳</div>
            <h1>Paiement en cours de traitement</h1>
            <p>Votre demande d'inscription a bien été enregistrée. Dès que l'opérateur aura validé la transaction, votre statut passera automatiquement à "Succès" sur votre espace administratif.</p>
        <?php endif; ?>

        <div class="details">
            <div><strong>Référence :</strong> <span><?= htmlspecialchars($ref) ?></span></div>
            <div><strong>Montant :</strong> <span><?= number_format($inscription['montant'], 0, ',', ' ') ?> XAF</span></div>
            <div><strong>Statut actuel :</strong> 
                <span class="badge <?= $inscription['statut_paiement'] === 'Succès' ? 'succes' : 'en_attente' ?>">
                    <?= $inscription['statut_paiement'] ?>
                </span>
            </td>
            </div>
            <div><strong>Email :</strong> <span><?= $inscription['email'] ?></span></div>
        </div>

    <?php else: ?>
        
        <div class="icon error">❌</div>
        <h1>Dossier Introuvable</h1>
        <p>La référence de transaction spécifiée est invalide ou n'existe pas dans notre système.</p>

    <?php endif; ?>

    <p style="font-size: 13px; color: #888; margin-top: 25px;">Un e-mail de suivi vous sera envoyé automatiquement.</p>
    <a href="https://scsst.cm/" class="btn-home">Retour à l'accueil</a>
</div>

</body>
</html>