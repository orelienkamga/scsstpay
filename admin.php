<?php
// admin.php - Panneau d'administration complet COSST 2026

require_once 'db.php';
require_once 'header.php';

// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = 'Administration - COSST 2026';

// 1. Calculs Comptables Généraux
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_inscrits,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN 1 ELSE 0 END) as payes,
        SUM(CASE WHEN statut_paiement = 'En attente' THEN 1 ELSE 0 END) as en_attente,
        SUM(CASE WHEN statut_paiement = 'Échec' THEN 1 ELSE 0 END) as echecs,
        SUM(CASE WHEN badge_generated = 1 THEN 1 ELSE 0 END) as badges_generes,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN montant ELSE 0 END) as total_encaisse,
        SUM(CASE WHEN statut_paiement = 'En attente' THEN montant ELSE 0 END) as total_attente
    FROM inscriptions
")->fetch();

// 2. Gestion des filtres et recherche
$search = $_GET['search'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$filter_qualite = $_GET['qualite'] ?? '';
$filter_paiement = $_GET['paiement'] ?? '';

$query = "SELECT * FROM inscriptions WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (nom LIKE ? OR prenom LIKE ? OR reference_unique LIKE ? OR telephone LIKE ? OR email LIKE ?)";
    $search_param = "%$search%";
    array_push($params, $search_param, $search_param, $search_param, $search_param, $search_param);
}
if (!empty($filter_statut)) {
    $query .= " AND statut_paiement = ?";
    $params[] = $filter_statut;
}
if (!empty($filter_qualite)) {
    $query .= " AND qualite = ?";
    $params[] = $filter_qualite;
}
if (!empty($filter_paiement)) {
    if ($filter_paiement === 'paye') {
        $query .= " AND statut_paiement = 'Succès'";
    } elseif ($filter_paiement === 'non_paye') {
        $query .= " AND statut_paiement != 'Succès'";
    }
}

$query .= " ORDER BY date_inscription DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$participants = $stmt->fetchAll();

// Récupérer les messages de session
$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['message'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - COSST 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0b7a3b;
            --primary-dark: #085a2b;
            --primary-light: #e8f5e9;
            --secondary: #2c3e50;
            --accent: #e67e22;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
            --info: #17a2b8;
            --bg: #f4f6f9;
            --white: #ffffff;
            --gray: #6c757d;
            --dark: #1a1a2e;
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

        .admin-container {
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

        .page-header h2 {
            color: var(--secondary);
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-header h2 i { color: var(--primary); }

        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 18px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .btn i { font-size: 14px; }

        .btn-primary { background: var(--primary); color: var(--white); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }

        .btn-success { background: var(--success); color: var(--white); }
        .btn-success:hover { background: #1e7e34; transform: translateY(-1px); }

        .btn-warning { background: var(--warning); color: #212529; }
        .btn-warning:hover { background: #e0a800; transform: translateY(-1px); }

        .btn-danger { background: var(--danger); color: var(--white); }
        .btn-danger:hover { background: #c82333; transform: translateY(-1px); }

        .btn-info { background: var(--info); color: var(--white); }
        .btn-info:hover { background: #117a8b; transform: translateY(-1px); }

        .btn-secondary { background: var(--gray); color: var(--white); }
        .btn-secondary:hover { background: #5a6268; transform: translateY(-1px); }

        .btn-sm { padding: 4px 10px; font-size: 12px; }

        /* KPI Cards */
        .kpi-container {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .kpi-card {
            background: var(--white);
            padding: 18px 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary);
            transition: var(--transition);
        }

        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .kpi-card .value {
            font-size: 26px;
            font-weight: 700;
            color: var(--dark);
            line-height: 1.2;
        }

        .kpi-card .label {
            font-size: 12px;
            color: var(--gray);
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .kpi-card .icon {
            float: right;
            font-size: 28px;
            opacity: 0.2;
        }

        .kpi-card.success { border-left-color: var(--success); }
        .kpi-card.warning { border-left-color: var(--warning); }
        .kpi-card.danger { border-left-color: var(--danger); }
        .kpi-card.info { border-left-color: var(--info); }
        .kpi-card.accent { border-left-color: var(--accent); }

        .kpi-card .value.success { color: var(--success); }
        .kpi-card .value.warning { color: var(--warning); }
        .kpi-card .value.danger { color: var(--danger); }
        .kpi-card .value.info { color: var(--info); }
        .kpi-card .value.accent { color: var(--accent); }

        /* Filter Bar */
        .filter-bar {
            background: var(--white);
            padding: 15px 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-bar input,
        .filter-bar select {
            padding: 8px 14px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-size: 14px;
            transition: var(--transition);
            background: var(--white);
        }

        .filter-bar input:focus,
        .filter-bar select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(11, 122, 59, 0.15);
        }

        .filter-bar input[type="text"] {
            flex: 1;
            min-width: 200px;
        }

        /* Table */
        .table-container {
            background: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: var(--secondary);
            position: sticky;
            top: 0;
            z-index: 10;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        tr:hover { background: #f8f9fa; }
        tr:last-child td { border-bottom: none; }

        .empty-row td {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
            font-size: 16px;
        }

        .empty-row i {
            font-size: 48px;
            display: block;
            margin-bottom: 15px;
            opacity: 0.3;
        }

        /* Badges */
        .badge-status {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-status.succes { background: #d4edda; color: #155724; }
        .badge-status.en_attente { background: #fff3cd; color: #856404; }
        .badge-status.echec { background: #f8d7da; color: #721c24; }

        .badge-category {
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            background: #e9ecef;
            color: var(--secondary);
        }

        /* Actions Group */
        .btn-group {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            align-items: center;
        }

        .btn-group .btn {
            padding: 4px 8px;
            font-size: 11px;
            white-space: nowrap;
        }

        .btn-group .btn i { font-size: 12px; }

        /* Tooltip */
        .tooltip {
            position: relative;
            display: inline-block;
        }

        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background: #333;
            color: var(--white);
            text-align: center;
            border-radius: 6px;
            padding: 6px 10px;
            position: absolute;
            z-index: 100;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%);
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 11px;
            font-weight: normal;
            pointer-events: none;
        }

        .tooltip .tooltiptext::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            margin-left: -5px;
            border-width: 5px;
            border-style: solid;
            border-color: #333 transparent transparent transparent;
        }

        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }

        /* Alert messages */
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active { display: flex; }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: var(--white);
            border-radius: var(--border-radius);
            max-width: 650px;
            width: 92%;
            max-height: 85vh;
            overflow-y: auto;
            padding: 30px;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: var(--primary);
            margin: 0;
            font-size: 20px;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            transition: var(--transition);
            padding: 0 5px;
        }

        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }

        .modal-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 20px;
            font-size: 14px;
        }

        .modal-body .item {
            padding: 8px 0;
            border-bottom: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
        }

        .modal-body .item .label {
            font-weight: 600;
            color: var(--secondary);
        }

        .modal-body .item .value {
            color: #333;
            text-align: right;
            max-width: 60%;
            word-break: break-all;
        }

        .modal-body .full-width {
            grid-column: span 2;
        }

        .modal-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 8px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }

        .modal-actions .btn {
            justify-content: center;
            padding: 10px;
            font-size: 13px;
        }

        /* Table footer */
        .table-footer {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }

        .table-footer .info {
            font-size: 13px;
            color: var(--gray);
        }

        /* Badge indicator */
        .badge-indicator {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
        }

        .badge-indicator .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .badge-indicator .dot.green { background: var(--success); }
        .badge-indicator .dot.red { background: var(--gray); }

        /* Responsive */
        @media (max-width: 1400px) {
            .kpi-container { grid-template-columns: repeat(4, 1fr); }
        }

        @media (max-width: 1024px) {
            .kpi-container { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .header-actions { justify-content: stretch; }
            .header-actions .btn { flex: 1; justify-content: center; }
            .kpi-container { grid-template-columns: repeat(2, 1fr); }
            .filter-bar { flex-direction: column; }
            .filter-bar input[type="text"] { width: 100%; }
            .filter-bar select { width: 100%; }
            .filter-bar .btn { width: 100%; justify-content: center; }
            .modal-body { grid-template-columns: 1fr; }
            .modal-body .full-width { grid-column: span 1; }
            .modal-actions { grid-template-columns: 1fr 1fr; }
            .btn-group { flex-direction: column; width: 100%; }
            .btn-group .btn { width: 100%; justify-content: center; }
        }

        @media (max-width: 480px) {
            .kpi-container { grid-template-columns: 1fr 1fr; gap: 10px; }
            .kpi-card { padding: 12px 15px; }
            .kpi-card .value { font-size: 20px; }
            .admin-container { padding: 10px; }
            .modal-content { padding: 20px; width: 95%; }
        }
    </style>
</head>
<body>

<div class="admin-container">
    <!-- Page Header -->
    <div class="page-header">
        <h2>
            <i class="fas fa-user-cog"></i>
            Gestion des Participants
            <span style="font-size:14px; font-weight:400; color:var(--gray); margin-left:10px;">
                (<?= count($participants) ?> inscrits)
            </span>
        </h2>
        <div class="header-actions">
            <a href="dashboard.php" class="btn btn-info">
                <i class="fas fa-chart-pie"></i> Tableau de bord
            </a>
            <a href="checkin.php" class="btn btn-success">
                <i class="fas fa-qrcode"></i> Contrôle d'accès
            </a>
            <a href="export_participants.php" class="btn btn-primary">
                <i class="fas fa-file-excel"></i> Exporter
            </a>
            <a href="send_invitations_batch.php" class="btn btn-warning">
                <i class="fas fa-envelope"></i> Envoi groupé
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if ($message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="kpi-container">
        <div class="kpi-card">
            <div class="icon"><i class="fas fa-users"></i></div>
            <div class="value"><?= number_format($stats['total_inscrits'] ?? 0) ?></div>
            <div class="label">Total Inscrits</div>
        </div>
        <div class="kpi-card success">
            <div class="icon"><i class="fas fa-check-circle"></i></div>
            <div class="value success"><?= number_format($stats['payes'] ?? 0) ?></div>
            <div class="label">Paiements confirmés</div>
        </div>
        <div class="kpi-card warning">
            <div class="icon"><i class="fas fa-clock"></i></div>
            <div class="value warning"><?= number_format($stats['en_attente'] ?? 0) ?></div>
            <div class="label">En attente</div>
        </div>
        <div class="kpi-card danger">
            <div class="icon"><i class="fas fa-times-circle"></i></div>
            <div class="value danger"><?= number_format($stats['echecs'] ?? 0) ?></div>
            <div class="label">Échecs</div>
        </div>
        <div class="kpi-card info">
            <div class="icon"><i class="fas fa-id-card"></i></div>
            <div class="value info"><?= number_format($stats['badges_generes'] ?? 0) ?></div>
            <div class="label">Badges générés</div>
        </div>
        <div class="kpi-card accent">
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="value accent"><?= number_format($stats['total_encaisse'] ?? 0, 0, ',', ' ') ?></div>
            <div class="label">Total encaissé (XAF)</div>
        </div>
        <div class="kpi-card warning">
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="value warning"><?= number_format($stats['total_attente'] ?? 0, 0, ',', ' ') ?></div>
            <div class="label">En attente (XAF)</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="" class="filter-bar" id="filterForm">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
               placeholder="🔍 Rechercher (nom, prénom, référence, téléphone, email...)" 
               id="searchInput">
        
        <select name="statut" id="filterStatut">
            <option value="">Tous les statuts</option>
            <option value="Succès" <?= $filter_statut === 'Succès' ? 'selected' : '' ?>>✅ Succès</option>
            <option value="En attente" <?= $filter_statut === 'En attente' ? 'selected' : '' ?>>⏳ En attente</option>
            <option value="Échec" <?= $filter_statut === 'Échec' ? 'selected' : '' ?>>❌ Échec</option>
        </select>

        <select name="paiement" id="filterPaiement">
            <option value="">Tous les paiements</option>
            <option value="paye" <?= $filter_paiement === 'paye' ? 'selected' : '' ?>>✅ Payé</option>
            <option value="non_paye" <?= $filter_paiement === 'non_paye' ? 'selected' : '' ?>>⏳ Non payé</option>
        </select>

        <select name="qualite" id="filterQualite">
            <option value="">Toutes les catégories</option>
            <option value="membre_scsst" <?= $filter_qualite === 'membre_scsst' ? 'selected' : '' ?>>Membre SCSST</option>
            <option value="medecin_specialisation" <?= $filter_qualite === 'medecin_specialisation' ? 'selected' : '' ?>>Médecin spécialisation</option>
            <option value="institution_partenaire" <?= $filter_qualite === 'institution_partenaire' ? 'selected' : '' ?>>Institution partenaire</option>
            <option value="non_membre" <?= $filter_qualite === 'non_membre' ? 'selected' : '' ?>>Non membre</option>
            <option value="etudiant_medecine" <?= $filter_qualite === 'etudiant_medecine' ? 'selected' : '' ?>>Étudiant médecine</option>
            <option value="membre_sopsast" <?= $filter_qualite === 'membre_sopsast' ? 'selected' : '' ?>>Membre SOPSAST</option>
            <option value="cours_pre_congres" <?= $filter_qualite === 'cours_pre_congres' ? 'selected' : '' ?>>Cours pré-congrès</option>
            <option value="groupe" <?= $filter_qualite === 'groupe' ? 'selected' : '' ?>>Inscription groupe</option>
            <option value="exposant" <?= $filter_qualite === 'exposant' ? 'selected' : '' ?>>Exposant</option>
        </select>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-filter"></i> Filtrer
        </button>
        <a href="admin.php" class="btn btn-secondary">
            <i class="fas fa-undo"></i> Réinitialiser
        </a>
    </form>

    <!-- Table -->
    <div class="table-container">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="min-width:120px;">Référence</th>
                        <th style="min-width:180px;">Participant</th>
                        <th style="min-width:120px;">Catégorie</th>
                        <th style="min-width:150px;">Contact</th>
                        <th style="min-width:100px;">Montant</th>
                        <th style="min-width:100px;">Statut</th>
                        <th style="min-width:80px;">Badge</th>
                        <th style="min-width:400px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr class="empty-row">
                            <td colspan="8">
                                <i class="fas fa-users"></i>
                                <div>Aucun participant trouvé selon vos critères</div>
                                <small style="color:#999;">Modifiez vos filtres ou réinitialisez la recherche</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($participants as $p): ?>
                            <tr>
                                <td>
                                    <span class="ref-number"><?= htmlspecialchars($p['reference_unique']) ?></span>
                                    <small class="participant-detail">
                                        <?= date('d/m/Y H:i', strtotime($p['date_inscription'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="participant-name">
                                        <?= htmlspecialchars($p['titre'] . ' ' . $p['prenom'] . ' ' . $p['nom']) ?>
                                    </div>
                                    <small class="participant-detail">
                                        <?= htmlspecialchars($p['profession']) ?>
                                    </small>
                                    <small class="participant-detail">
                                        <?= htmlspecialchars($p['institution']) ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge-category">
                                        <?= strtoupper(str_replace('_', ' ', htmlspecialchars($p['qualite']))) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <span class="phone">
                                            <i class="fas fa-phone" style="font-size:10px; color:var(--gray);"></i>
                                            <?= htmlspecialchars($p['telephone']) ?>
                                        </span>
                                        <span class="email">
                                            <i class="fas fa-envelope" style="font-size:10px; color:var(--gray);"></i>
                                            <?= htmlspecialchars($p['email']) ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= number_format($p['montant'], 0, ',', ' ') ?> XAF</strong>
                                </td>
                                <td>
                                    <span class="badge-status <?= strtolower($p['statut_paiement']) ?>">
                                        <?= $p['statut_paiement'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($p['badge_generated']): ?>
                                        <span class="badge-indicator">
                                            <span class="dot green"></span>
                                            <span style="color:var(--success);">Généré</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge-indicator">
                                            <span class="dot red"></span>
                                            <span style="color:var(--gray);">Non généré</span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <!-- Voir détails -->
                                        <button class="btn btn-primary btn-sm tooltip" 
                                                onclick='showDetails(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <i class="fas fa-eye"></i>
                                            <span class="tooltiptext">Voir les détails</span>
                                        </button>

                                        <?php if ($p['statut_paiement'] === 'Succès'): ?>
                                            <!-- Générer badge -->
                                            <a href="admin_actions.php?action=generate_badge&id=<?= $p['id'] ?>" 
                                               class="btn btn-success btn-sm tooltip"
                                               onclick="return confirm('Générer le badge pour ce participant ?')">
                                                <i class="fas fa-id-card"></i>
                                                <span class="tooltiptext">Générer le badge</span>
                                            </a>
                                            
                                            <!-- Voir badge -->
                                            <?php if ($p['badge_generated'] && !empty($p['badge_path'])): ?>
                                                <a href="view_badge.php?id=<?= $p['id'] ?>" 
                                                   class="btn btn-info btn-sm tooltip" target="_blank">
                                                    <i class="fas fa-eye"></i>
                                                    <span class="tooltiptext">Voir le badge</span>
                                                </a>
                                                <a href="<?= htmlspecialchars($p['badge_path']) ?>" 
                                                   class="btn btn-secondary btn-sm tooltip" download>
                                                    <i class="fas fa-download"></i>
                                                    <span class="tooltiptext">Télécharger le badge</span>
                                                </a>
                                            <?php endif; ?>

                                            <!-- Lettre d'invitation officielle -->
                                            <a href="invitation_officielle.php?id=<?= $p['id'] ?>" 
                                               class="btn btn-info btn-sm tooltip" target="_blank">
                                                <i class="fas fa-envelope-open-text"></i>
                                                <span class="tooltiptext">Voir la lettre d'invitation officielle</span>
                                            </a>

                                            <a href="admin_actions.php?action=send_invitation_officielle&id=<?= $p['id'] ?>" 
                                               class="btn btn-warning btn-sm tooltip">
                                                <i class="fas fa-envelope"></i>
                                                <span class="tooltiptext">Envoyer la lettre d'invitation par email</span>
                                            </a>

                                            <a href="admin_actions.php?action=generate_invitation_officielle&id=<?= $p['id'] ?>" 
                                               class="btn btn-secondary btn-sm tooltip" target="_blank">
                                                <i class="fas fa-print"></i>
                                                <span class="tooltiptext">Version imprimable</span>
                                            </a>

                                            <!-- Ancienne invitation (conservée pour compatibilité) -->
                                            <a href="invitation_print.php?id=<?= $p['id'] ?>" 
                                               class="btn btn-light btn-sm tooltip" target="_blank">
                                                <i class="fas fa-file-alt"></i>
                                                <span class="tooltiptext">Ancienne invitation</span>
                                            </a>
                                        <?php else: ?>
                                            <!-- Renvoyer lien paiement -->
                                            <a href="admin_actions.php?action=send_payment_link&id=<?= $p['id'] ?>" 
                                               class="btn btn-primary btn-sm tooltip">
                                                <i class="fas fa-credit-card"></i>
                                                <span class="tooltiptext">Renvoyer lien de paiement</span>
                                            </a>

                                            <!-- Valider paiement manuellement -->
                                            <a href="admin_actions.php?action=mark_paid&id=<?= $p['id'] ?>" 
                                               class="btn btn-success btn-sm tooltip"
                                               onclick="return confirm('Valider le paiement pour ce participant ? Le badge sera généré automatiquement.')">
                                                <i class="fas fa-check"></i>
                                                <span class="tooltiptext">Valider le paiement</span>
                                            </a>

                                            <!-- Lettre d'invitation (même en attente) -->
                                            <a href="invitation_officielle.php?id=<?= $p['id'] ?>" 
                                               class="btn btn-info btn-sm tooltip" target="_blank">
                                                <i class="fas fa-envelope-open-text"></i>
                                                <span class="tooltiptext">Voir la lettre d'invitation</span>
                                            </a>
                                        <?php endif; ?>

                                        <!-- Renvoyer confirmation -->
                                        <a href="admin_actions.php?action=resend_confirmation&id=<?= $p['id'] ?>" 
                                           class="btn btn-secondary btn-sm tooltip">
                                            <i class="fas fa-redo"></i>
                                            <span class="tooltiptext">Renvoyer email de confirmation</span>
                                        </a>

                                        <!-- Supprimer -->
                                        <a href="admin_actions.php?action=delete_participant&id=<?= $p['id'] ?>" 
                                           class="btn btn-danger btn-sm tooltip"
                                           onclick="return confirm('⚠️ Supprimer définitivement ce participant ?\n\nCette action est irréversible et supprimera :\n- Toutes les données du participant\n- Son badge (s\'il existe)\n- Son QR Code\n- Son historique\n\nConfirmer ?')">
                                            <i class="fas fa-trash"></i>
                                            <span class="tooltiptext">Supprimer le participant</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="table-footer">
            <span class="info">
                <i class="fas fa-users"></i> 
                <?= count($participants) ?> participant(s) affiché(s)
                <?php if (!empty($search) || !empty($filter_statut) || !empty($filter_qualite) || !empty($filter_paiement)): ?>
                    <span style="color:var(--gray);">(filtres actifs)</span>
                <?php endif; ?>
            </span>
            <span class="info" style="font-size:12px; color:#999;">
                Dernière mise à jour : <?= date('d/m/Y H:i:s') ?>
            </span>
        </div>
    </div>
</div>

<!-- Modal Détails -->
<div class="modal-overlay" id="detailsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">
                <i class="fas fa-user"></i> Détails du participant
            </h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Rempli par JavaScript -->
        </div>
        <div class="modal-actions" id="modalActions">
            <!-- Actions rapides -->
        </div>
    </div>
</div>

<script>
    function showDetails(data) {
        document.getElementById('modalTitle').innerHTML = 
            '<i class="fas fa-user"></i> ' + data.titre + ' ' + data.prenom + ' ' + data.nom;

        let html = `
            <div class="item"><span class="label">Référence</span><span class="value">${data.reference_unique}</span></div>
            <div class="item"><span class="label">Nom complet</span><span class="value">${data.titre} ${data.prenom} ${data.nom}</span></div>
            <div class="item"><span class="label">Email</span><span class="value">${data.email}</span></div>
            <div class="item"><span class="label">Téléphone</span><span class="value">${data.telephone}</span></div>
            <div class="item"><span class="label">Catégorie</span><span class="value">${data.qualite.replace('_', ' ').toUpperCase()}</span></div>
            <div class="item"><span class="label">Profession</span><span class="value">${data.profession}</span></div>
            <div class="item"><span class="label">Mode d'exercice</span><span class="value">${data.mode_exercice}</span></div>
            <div class="item"><span class="label">Institution</span><span class="value">${data.institution}</span></div>
            <div class="item"><span class="label">Service</span><span class="value">${data.service}</span></div>
            <div class="item"><span class="label">Adresse</span><span class="value">${data.adresse}</span></div>
            <div class="item"><span class="label">Ville</span><span class="value">${data.ville}</span></div>
            <div class="item"><span class="label">Pays</span><span class="value">${data.pays}</span></div>
            <div class="item"><span class="label">Région</span><span class="value">${data.region}</span></div>
            <div class="item"><span class="label">Montant</span><span class="value"><strong>${Number(data.montant).toLocaleString('fr-FR')} XAF</strong></span></div>
            <div class="item"><span class="label">Statut paiement</span><span class="value"><span class="badge-status ${data.statut_paiement.toLowerCase()}">${data.statut_paiement}</span></span></div>
            <div class="item"><span class="label">Badge généré</span><span class="value">${data.badge_generated ? '✅ Oui' : '❌ Non'}</span></div>
            <div class="item"><span class="label">Date inscription</span><span class="value">${new Date(data.date_inscription).toLocaleString('fr-FR')}</span></div>
            ${data.notes ? `<div class="item full-width"><span class="label">Notes</span><span class="value">${data.notes}</span></div>` : ''}
            ${data.justificatif_path ? `<div class="item full-width"><span class="label">Justificatif</span><span class="value"><a href="${data.justificatif_path}" target="_blank" style="color:var(--primary);">📎 Voir le fichier</a></span></div>` : ''}
            ${data.payment_url ? `<div class="item full-width"><span class="label">Lien paiement</span><span class="value"><a href="${data.payment_url}" target="_blank" style="color:var(--primary);">🔗 Accéder au paiement</a></span></div>` : ''}
            ${data.tara_payment_id ? `<div class="item"><span class="label">ID Paiement Tara</span><span class="value">${data.tara_payment_id}</span></div>` : ''}
        `;

        document.getElementById('modalBody').innerHTML = html;

        // Actions rapides
        let actionsHtml = '';

        if (data.statut_paiement === 'Succès') {
            actionsHtml += `
                <a href="admin_actions.php?action=generate_badge&id=${data.id}" class="btn btn-success">🆔 Générer badge</a>
            `;
            
            if (data.badge_generated && data.badge_path) {
                actionsHtml += `
                    <a href="view_badge.php?id=${data.id}" class="btn btn-info" target="_blank">👁️ Voir badge</a>
                    <a href="${data.badge_path}" class="btn btn-secondary" download>📥 Télécharger</a>
                `;
            }
            
            actionsHtml += `
                <a href="invitation_officielle.php?id=${data.id}" class="btn btn-info" target="_blank">📄 Lettre officielle</a>
                <a href="admin_actions.php?action=send_invitation_officielle&id=${data.id}" class="btn btn-warning">📧 Envoyer lettre</a>
            `;
        } else {
            actionsHtml += `
                <a href="admin_actions.php?action=send_payment_link&id=${data.id}" class="btn btn-primary">💳 Renvoyer lien paiement</a>
                <a href="admin_actions.php?action=mark_paid&id=${data.id}" class="btn btn-success" onclick="return confirm('Valider le paiement ?')">✅ Valider paiement</a>
                <a href="invitation_officielle.php?id=${data.id}" class="btn btn-info" target="_blank">📄 Voir invitation</a>
            `;
        }

        actionsHtml += `
            <a href="admin_actions.php?action=resend_confirmation&id=${data.id}" class="btn btn-secondary">📧 Renvoyer confirmation</a>
            <a href="admin_actions.php?action=delete_participant&id=${data.id}" class="btn btn-danger" onclick="return confirm('Supprimer ce participant ?')">🗑️ Supprimer</a>
            <button class="btn btn-secondary" onclick="closeModal()">✖️ Fermer</button>
        `;

        document.getElementById('modalActions').innerHTML = actionsHtml;
        document.getElementById('detailsModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        document.getElementById('detailsModal').classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    document.getElementById('detailsModal').addEventListener('click', function(e) {
        if (e.target === this) { closeModal(); }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeModal(); }
    });

    // Auto-recherche avec délai
    let searchTimeout;
    document.getElementById('searchInput').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.getElementById('filterForm').submit();
        }, 500);
    });

    document.querySelectorAll('#filterStatut, #filterPaiement, #filterQualite').forEach(select => {
        select.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    });
</script>

</body>
</html>