<?php
// dashboard.php - Tableau de bord en temps réel avec visualisation des badges

require_once 'db.php';
require_once 'header.php';

$page_title = 'Tableau de bord - COSST 2026';

// Statistiques générales
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_inscrits,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN 1 ELSE 0 END) as paiements_ok,
        SUM(CASE WHEN badge_generated = 1 THEN 1 ELSE 0 END) as badges_generes,
        SUM(CASE WHEN statut_paiement = 'En attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN montant ELSE 0 END) as total_encaisse
    FROM inscriptions
")->fetch();

// Présences du jour
$presences_today = $pdo->query("
    SELECT 
        COUNT(DISTINCT participant_id) as total_presents,
        SUM(CASE WHEN exit_time IS NULL THEN 1 ELSE 0 END) as actuellement_presents
    FROM attendances 
    WHERE DATE(entry_time) = CURDATE()
")->fetch();

// Taux de présence
$taux_presence = $stats['total_inscrits'] > 0 
    ? round(($presences_today['total_presents'] / $stats['total_inscrits']) * 100, 1) 
    : 0;

// Activités récentes
$recent_activities = $pdo->query("
    SELECT * FROM activity_logs 
    ORDER BY created_at DESC 
    LIMIT 15
")->fetchAll();

// Emails en attente
$emails_pending = $pdo->query("SELECT COUNT(*) as count FROM email_queue WHERE status = 'pending'")->fetchColumn();

// Derniers badges générés
$recent_badges = $pdo->query("
    SELECT i.id, i.nom, i.prenom, i.reference_unique, i.badge_path, i.badge_generated,
           i.statut_paiement, i.qualite, i.date_inscription
    FROM inscriptions i 
    WHERE i.badge_generated = 1 
    ORDER BY i.date_inscription DESC 
    LIMIT 10
")->fetchAll();

// Participants par catégorie
$categories = $pdo->query("
    SELECT qualite, COUNT(*) as total 
    FROM inscriptions 
    GROUP BY qualite 
    ORDER BY total DESC
")->fetchAll();

// Paiements par jour (derniers 7 jours)
$payments_weekly = $pdo->query("
    SELECT 
        DATE(date_inscription) as date,
        COUNT(*) as total,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN 1 ELSE 0 END) as payes
    FROM inscriptions 
    WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(date_inscription)
    ORDER BY date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - COSST 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0b7a3b;
            --secondary: #2c3e50;
            --bg: #f4f6f9;
            --white: #ffffff;
            --gray: #6c757d;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --info: #17a2b8;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: #333;
            line-height: 1.6;
        }

        .dashboard-container {
            max-width: 1440px;
            margin: 0 auto;
            padding: 20px 24px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header h1 {
            color: var(--secondary);
            font-size: 28px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h1 i { color: var(--primary); }
        .page-header .date { font-size: 14px; color: var(--gray); font-weight: 400; }

        .header-actions {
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
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary { background: var(--primary); color: var(--white); }
        .btn-primary:hover { background: #085a2b; transform: translateY(-1px); }
        .btn-success { background: var(--success); color: var(--white); }
        .btn-success:hover { background: #1e7e34; transform: translateY(-1px); }
        .btn-info { background: var(--info); color: var(--white); }
        .btn-info:hover { background: #117a8b; transform: translateY(-1px); }
        .btn-secondary { background: var(--gray); color: var(--white); }
        .btn-secondary:hover { background: #5a6268; transform: translateY(-1px); }
        .btn-warning { background: var(--warning); color: #212529; }
        .btn-warning:hover { background: #e0a800; transform: translateY(-1px); }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .stat-card .label {
            font-size: 13px;
            color: var(--gray);
            margin-top: 5px;
        }

        .stat-card .icon {
            float: right;
            font-size: 32px;
            opacity: 0.2;
        }

        .stat-card .number.success { color: var(--success); }
        .stat-card .number.warning { color: var(--warning); }
        .stat-card .number.info { color: var(--info); }
        .stat-card .number.danger { color: var(--danger); }

        /* Row Layout */
        .row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: var(--white);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }

        .card h3 {
            color: var(--secondary);
            border-bottom: 2px solid var(--bg);
            padding-bottom: 12px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h3 i { color: var(--primary); }

        /* Activity */
        .activity-item {
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .activity-item:last-child { border-bottom: none; }

        .activity-item .time {
            font-size: 12px;
            color: var(--gray);
        }

        .activity-item .action {
            font-weight: 600;
            color: var(--secondary);
        }

        .activity-item .description {
            color: #666;
            font-size: 13px;
        }

        .activity-item .badge-action {
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-action.scan { background: #d1ecf1; color: #0c5460; }
        .badge-action.payment { background: #d4edda; color: #155724; }
        .badge-action.email { background: #fff3cd; color: #856404; }
        .badge-action.badge { background: #cce5ff; color: #004085; }

        /* Presence Bar */
        .presence-bar {
            width: 100%;
            height: 30px;
            background: #e9ecef;
            border-radius: 15px;
            overflow: hidden;
            margin: 10px 0;
        }

        .presence-bar .fill {
            height: 100%;
            background: var(--primary);
            transition: width 0.8s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: 600;
        }

        /* Badges List */
        .badge-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .badge-item:last-child { border-bottom: none; }

        .badge-item .info {
            display: flex;
            flex-direction: column;
        }

        .badge-item .name {
            font-weight: 600;
            color: var(--secondary);
        }

        .badge-item .ref {
            font-size: 12px;
            color: var(--gray);
        }

        .badge-item .actions {
            display: flex;
            gap: 5px;
        }

        .badge-item .btn-sm {
            padding: 3px 8px;
            font-size: 11px;
        }

        /* Categories */
        .category-item {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #f1f1f1;
        }

        .category-item:last-child { border-bottom: none; }

        .category-item .name {
            font-size: 13px;
            color: var(--secondary);
        }

        .category-item .count {
            font-weight: 600;
            color: var(--primary);
        }

        .category-bar {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            margin-top: 3px;
            overflow: hidden;
        }

        .category-bar .fill {
            height: 100%;
            background: var(--primary);
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 10px;
        }

        .quick-actions .btn {
            justify-content: center;
            padding: 15px;
        }

        /* Responsive */
        @media (max-width: 1400px) {
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 1024px) {
            .row { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .header-actions { justify-content: stretch; }
            .header-actions .btn { flex: 1; justify-content: center; }
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
            .stat-card { padding: 15px; }
            .stat-card .number { font-size: 24px; }
            .quick-actions { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
            .dashboard-container { padding: 10px; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <!-- Page Header -->
    <div class="page-header">
        <h1>
            <i class="fas fa-chart-pie"></i>
            Tableau de bord
            <span class="date">- <?= date('d/m/Y H:i') ?></span>
        </h1>
        <div class="header-actions">
            <a href="admin.php" class="btn btn-primary">
                <i class="fas fa-users"></i> Administration
            </a>
            <a href="checkin.php" class="btn btn-success">
                <i class="fas fa-qrcode"></i> Contrôle d'accès
            </a>
            <a href="admin_emails.php" class="btn btn-info">
                <i class="fas fa-envelope"></i> Emails
                <?php if ($emails_pending > 0): ?>
                    <span style="background:#dc3545; color:white; padding:1px 8px; border-radius:50%; font-size:11px;">
                        <?= $emails_pending ?>
                    </span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="icon"><i class="fas fa-users"></i></div>
            <div class="number"><?= number_format($stats['total_inscrits'] ?? 0) ?></div>
            <div class="label">👥 Participants inscrits</div>
        </div>
        <div class="stat-card">
            <div class="icon"><i class="fas fa-check-circle"></i></div>
            <div class="number success"><?= number_format($stats['paiements_ok'] ?? 0) ?></div>
            <div class="label">✅ Paiements confirmés</div>
        </div>
        <div class="stat-card">
            <div class="icon"><i class="fas fa-id-card"></i></div>
            <div class="number info"><?= number_format($stats['badges_generes'] ?? 0) ?></div>
            <div class="label">🎫 Badges générés</div>
        </div>
        <div class="stat-card">
            <div class="icon"><i class="fas fa-clock"></i></div>
            <div class="number warning"><?= number_format($stats['en_attente'] ?? 0) ?></div>
            <div class="label">⏳ En attente de paiement</div>
        </div>
        <div class="stat-card">
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="number success"><?= number_format($stats['total_encaisse'] ?? 0, 0, ',', ' ') ?> XAF</div>
            <div class="label">💰 Total encaissé</div>
        </div>
    </div>

    <!-- Main Row -->
    <div class="row">
        <!-- Left Column -->
        <div>
            <!-- Présence -->
            <div class="card" style="margin-bottom:20px;">
                <h3><i class="fas fa-user-check"></i> Présence aujourd'hui</h3>
                <div style="font-size:14px; color:var(--gray);">
                    <span><?= $presences_today['total_presents'] ?? 0 ?> participants présents</span>
                    <span style="float:right;">Taux : <?= $taux_presence ?>%</span>
                </div>
                <div class="presence-bar">
                    <div class="fill" style="width: <?= $taux_presence ?>%;">
                        <?= $taux_presence > 30 ? $taux_presence . '%' : '' ?>
                    </div>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:13px; color:var(--gray); margin-top:5px;">
                    <span>0%</span>
                    <span><?= $presences_today['total_presents'] ?? 0 ?> / <?= $stats['total_inscrits'] ?? 0 ?></span>
                    <span>100%</span>
                </div>
            </div>

            <!-- Derniers badges générés -->
            <div class="card">
                <h3>
                    <i class="fas fa-id-card"></i> 
                    Derniers badges générés
                    <span style="font-size:12px; font-weight:400; color:var(--gray); margin-left:auto;">
                        Total : <?= count($recent_badges) ?>
                    </span>
                </h3>
                <?php if (empty($recent_badges)): ?>
                    <div style="text-align:center; padding:20px; color:var(--gray);">
                        <i class="fas fa-id-card" style="font-size:32px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                        Aucun badge généré pour le moment
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_badges as $badge): ?>
                        <div class="badge-item">
                            <div class="info">
                                <span class="name">
                                    <?= htmlspecialchars($badge['prenom'] . ' ' . $badge['nom']) ?>
                                    <span style="font-weight:400; color:var(--gray); font-size:12px;">
                                        (<?= strtoupper(str_replace('_', ' ', htmlspecialchars($badge['qualite']))) ?>)
                                    </span>
                                </span>
                                <span class="ref">Réf: <?= htmlspecialchars($badge['reference_unique']) ?></span>
                            </div>
                            <div class="actions">
                                <?php if (!empty($badge['badge_path'])): ?>
                                    <a href="view_badge.php?id=<?= $badge['id'] ?>" 
                                       class="btn btn-info btn-sm" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?= htmlspecialchars($badge['badge_path']) ?>" 
                                       class="btn btn-secondary btn-sm" download>
                                        <i class="fas fa-download"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (count($recent_badges) > 0): ?>
                    <div style="text-align:center; margin-top:10px;">
                        <a href="admin.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-list"></i> Voir tous les badges
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Activités récentes -->
            <div class="card" style="margin-bottom:20px;">
                <h3><i class="fas fa-history"></i> Activités récentes</h3>
                <?php if (empty($recent_activities)): ?>
                    <div style="text-align:center; padding:20px; color:var(--gray);">
                        Aucune activité récente
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div>
                                <span class="action">
                                    <?php
                                    $action_icons = [
                                        'scan_entry' => '📥',
                                        'scan_exit' => '📤',
                                        'badge_generated' => '🆔',
                                        'qr_generated' => '📱',
                                        'payment_confirm' => '💳',
                                        'email_sent' => '📧',
                                        'participant_created' => '👤'
                                    ];
                                    echo $action_icons[$activity['action']] ?? '•';
                                    ?>
                                    <?= ucfirst(str_replace('_', ' ', $activity['action'])) ?>
                                </span>
                                <div class="description">
                                    <?= htmlspecialchars($activity['description'] ?? '') ?>
                                </div>
                            </div>
                            <span class="time">
                                <?= date('H:i', strtotime($activity['created_at'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Catégories -->
            <div class="card" style="margin-bottom:20px;">
                <h3><i class="fas fa-tags"></i> Participants par catégorie</h3>
                <?php 
                $max_count = !empty($categories) ? max(array_column($categories, 'total')) : 1;
                foreach ($categories as $cat): 
                    $percentage = ($cat['total'] / $max_count) * 100;
                ?>
                    <div class="category-item">
                        <span class="name">
                            <?= strtoupper(str_replace('_', ' ', htmlspecialchars($cat['qualite']))) ?>
                        </span>
                        <span class="count"><?= $cat['total'] ?></span>
                    </div>
                    <div class="category-bar">
                        <div class="fill" style="width: <?= $percentage ?>%;"></div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                    <div style="text-align:center; padding:15px; color:var(--gray);">
                        Aucune catégorie enregistrée
                    </div>
                <?php endif; ?>
            </div>

            <!-- Actions rapides -->
            <div class="card">
                <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
                <div class="quick-actions">
                    <a href="admin.php" class="btn btn-primary">
                        <i class="fas fa-users"></i> Gérer participants
                    </a>
                    <a href="admin_emails.php?tab=queue" class="btn btn-info">
                        <i class="fas fa-envelope"></i> Queue emails
                        <?php if ($emails_pending > 0): ?>
                            <span style="background:#dc3545; color:white; padding:1px 8px; border-radius:50%; font-size:11px;">
                                <?= $emails_pending ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <a href="checkin.php" class="btn btn-success">
                        <i class="fas fa-qrcode"></i> Scanner QR
                    </a>
                    <a href="send_invitations_batch.php" class="btn btn-warning">
                        <i class="fas fa-envelope"></i> Envoi groupé
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Animation du taux de présence
    document.addEventListener('DOMContentLoaded', function() {
        const bar = document.querySelector('.presence-bar .fill');
        if (bar) {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width;
            }, 300);
        }
    });

    // Auto-refresh toutes les 60 secondes (optionnel)
    // setTimeout(() => { location.reload(); }, 60000);
</script>

</body>
</html>