<?php
// view_badge.php - Visualisation du badge

require_once 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM inscriptions WHERE id = ?");
    $stmt->execute([$id]);
    $participant = $stmt->fetch();
    
    if (!$participant || empty($participant['badge_path'])) {
        die("Badge non trouvé ou non généré");
    }
    
    $badge_path = $participant['badge_path'];
    $badge_filename = basename($badge_path);
    $badge_url = $badge_path;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Badge - <?= htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']) ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .container {
            max-width: 600px;
            width: 100%;
        }
        
        .toolbar {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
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
        }
        
        .btn-primary { background: #0b7a3b; color: white; }
        .btn-primary:hover { background: #085a2b; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #1e7e34; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        
        .badge-container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .badge-container iframe,
        .badge-container object {
            width: 100%;
            height: 500px;
            border: none;
            border-radius: 4px;
        }
        
        .badge-container img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .info-participant {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            text-align: left;
        }
        
        .info-participant table {
            width: 100%;
        }
        
        .info-participant td {
            padding: 5px 10px;
            font-size: 14px;
        }
        
        .info-participant .label {
            font-weight: 600;
            color: #2c3e50;
            width: 40%;
        }
        
        .badge-preview {
            border: 2px dashed #ddd;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            min-height: 300px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fafafa;
        }
        
        .badge-preview .placeholder {
            color: #999;
            font-size: 16px;
        }
        
        @media (max-width: 600px) {
            body { padding: 10px; }
            .badge-container { padding: 15px; }
            .toolbar { flex-direction: column; }
            .btn { justify-content: center; }
            .badge-container iframe { height: 400px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="toolbar">
        <a href="<?= htmlspecialchars($badge_url) ?>" class="btn btn-primary" target="_blank">
            <i class="fas fa-external-link-alt"></i> Ouvrir le badge
        </a>
        <a href="<?= htmlspecialchars($badge_url) ?>" class="btn btn-success" download>
            <i class="fas fa-download"></i> Télécharger
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Imprimer
        </button>
        <a href="admin.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
    </div>
    
    <div class="badge-container">
        <h2 style="color: #0b7a3b; margin-top: 0;">
            <i class="fas fa-id-card"></i> Badge
        </h2>
        
        <div class="info-participant">
            <table>
                <tr>
                    <td class="label">Participant :</td>
                    <td><strong><?= htmlspecialchars($participant['titre'] . ' ' . $participant['prenom'] . ' ' . $participant['nom']) ?></strong></td>
                </tr>
                <tr>
                    <td class="label">Référence :</td>
                    <td><?= htmlspecialchars($participant['reference_unique']) ?></td>
                </tr>
                <tr>
                    <td class="label">Catégorie :</td>
                    <td><?= strtoupper(str_replace('_', ' ', htmlspecialchars($participant['qualite']))) ?></td>
                </tr>
                <tr>
                    <td class="label">Statut :</td>
                    <td>
                        <span class="badge-status <?= strtolower($participant['statut_paiement']) ?>">
                            <?= htmlspecialchars($participant['statut_paiement']) ?>
                        </span>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="badge-preview">
            <?php 
            $extension = strtolower(pathinfo($badge_path, PATHINFO_EXTENSION));
            if ($extension === 'pdf'): 
            ?>
                <object data="<?= htmlspecialchars($badge_path) ?>" type="application/pdf" width="100%" height="500px">
                    <p>Votre navigateur ne supporte pas l'affichage des PDF. 
                       <a href="<?= htmlspecialchars($badge_path) ?>" target="_blank">Cliquez ici pour le télécharger</a>
                    </p>
                </object>
            <?php elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                <img src="<?= htmlspecialchars($badge_path) ?>" alt="Badge">
            <?php else: ?>
                <div class="placeholder">
                    <i class="fas fa-file-pdf" style="font-size: 48px; color: #dc3545;"></i>
                    <p>Le badge est disponible en format PDF</p>
                    <a href="<?= htmlspecialchars($badge_path) ?>" target="_blank" class="btn btn-primary">
                        <i class="fas fa-file-pdf"></i> Ouvrir le PDF
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 20px; font-size: 13px; color: #999;">
            <i class="fas fa-info-circle"></i> 
            Le badge est au format <?= strtoupper($extension) ?>. 
            Vous pouvez le télécharger, l'imprimer ou le partager.
        </div>
    </div>
</div>

<style>
.badge-status {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}
.badge-status.succes {
    background: #d4edda;
    color: #155724;
}
.badge-status.en_attente {
    background: #fff3cd;
    color: #856404;
}
.badge-status.echec {
    background: #f8d7da;
    color: #721c24;
}
</style>
</body>
</html>