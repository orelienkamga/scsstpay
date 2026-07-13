<?php
// checkin.php - Interface de scan et contrôle d'accès

require_once 'db.php';
require_once 'qr_badge_manager.php';

$qrBadgeManager = new QRBadgeManager($pdo);

// Vérification de l'UUID
$uuid = $_GET['uuid'] ?? $_POST['uuid'] ?? '';

if ($uuid) {
    $result = $qrBadgeManager->scanQRCode($uuid);
    $scan_result = $result;
}

// Récupérer les participants pour l'affichage
$participants = $pdo->query("SELECT id, nom, prenom, telephone, email, uuid_participant, statut_paiement 
    FROM inscriptions 
    WHERE badge_generated = 1 
    ORDER BY nom, prenom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrôle d'Accès - COSST 2026</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 20px; background: #f4f6f9; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        
        .scanner-section { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .participant-info { 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px;
            border-left: 4px solid #0b7a3b;
        }
        .participant-info.success { border-left-color: #28a745; }
        .participant-info.error { border-left-color: #dc3545; }
        
        .grid-participants { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .participant-card { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .participant-card .name { font-weight: bold; font-size: 16px; }
        .participant-card .detail { font-size: 13px; color: #666; margin: 3px 0; }
        .participant-card .badge-status { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; }
        .badge-present { background: #d4edda; color: #155724; }
        .badge-absent { background: #f8d7da; color: #721c24; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-primary { background: #0b7a3b; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-success { background: #28a745; color: white; }
        
        .qr-input { width: 100%; padding: 15px; font-size: 18px; border: 2px solid #ddd; border-radius: 4px; }
        
        @media (max-width: 768px) {
            .grid-participants { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>🎫 Contrôle d'Accès - COSST 2026</h1>
        <p>Scan des QR Codes pour l'entrée et la sortie des participants</p>
    </div>
    
    <?php if (isset($scan_result)): ?>
        <div class="participant-info <?= $scan_result['success'] ? 'success' : 'error' ?>">
            <?php if ($scan_result['success']): ?>
                <h3>✅ Accès <?= $scan_result['action'] === 'entry' ? 'autorisé' : 'sortie enregistrée' ?></h3>
                <p><strong><?= $scan_result['participant']['prenom'] ?> <?= $scan_result['participant']['nom'] ?></strong></p>
                <p><?= $scan_result['participant']['profession'] ?> - <?= $scan_result['participant']['institution'] ?></p>
                <p>Heure : <?= date('H:i:s') ?></p>
            <?php else: ?>
                <h3>❌ <?= $scan_result['message'] ?></h3>
                <?php if (isset($scan_result['participant'])): ?>
                    <p><strong><?= $scan_result['participant']['prenom'] ?> <?= $scan_result['participant']['nom'] ?></strong></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <div class="scanner-section">
        <h2>Scanner un QR Code</h2>
        <form method="POST" action="">
            <input type="text" name="uuid" class="qr-input" placeholder="Scannez le QR Code ou entrez l'UUID..." autofocus>
            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">🔍 Scanner</button>
            <button type="button" class="btn btn-secondary" onclick="document.querySelector('.qr-input').value='';" style="margin-top: 10px; margin-left: 10px;">Effacer</button>
        </form>
    </div>
    
    <div style="background: white; padding: 20px; border-radius: 8px;">
        <h2>Liste des participants</h2>
        <div class="grid-participants">
            <?php foreach ($participants as $p): 
                // Vérifier si présent aujourd'hui
                $stmt = $pdo->prepare("SELECT * FROM attendances WHERE participant_id = ? AND DATE(entry_time) = CURDATE()");
                $stmt->execute([$p['id']]);
                $attendance = $stmt->fetch();
                $is_present = $attendance && $attendance['exit_time'] === null;
                $is_done = $attendance && $attendance['exit_time'] !== null;
            ?>
                <div class="participant-card">
                    <div class="name"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></div>
                    <div class="detail">📱 <?= htmlspecialchars($p['telephone']) ?></div>
                    <div class="detail">📧 <?= htmlspecialchars($p['email']) ?></div>
                    <div class="detail" style="margin-top: 5px;">
                        <?php if ($is_present): ?>
                            <span class="badge-status badge-present">✅ Présent</span>
                        <?php elseif ($is_done): ?>
                            <span class="badge-status badge-present" style="background: #d1ecf1; color: #0c5460;">↔️ Sorti</span>
                        <?php else: ?>
                            <span class="badge-status badge-absent">❌ Absent</span>
                        <?php endif; ?>
                        <span style="font-size: 11px; color: #999; margin-left: 5px;">#<?= $p['id'] ?></span>
                    </div>
                    <div style="margin-top: 5px; font-size: 11px; color: #999; word-break: break-all;">
                        UUID: <?= htmlspecialchars($p['uuid_participant']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    // Focus automatique sur le champ de scan
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelector('.qr-input').focus();
    });
    
    // Re-focus après soumission
    document.querySelector('form').addEventListener('submit', function() {
        setTimeout(function() {
            document.querySelector('.qr-input').focus();
        }, 100);
    });
</script>
</body>
</html>