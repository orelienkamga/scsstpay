<?php
/**
 * Panneau d'administration - SCSST 2026
 */
require_once 'db.php';

// 1. Calculs Comptables Généraux
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_inscrits,
        SUM(CASE WHEN statut_paiement = 'Succès' THEN montant ELSE 0 END) as total_encaisse,
        SUM(CASE WHEN statut_paiement = 'En attente' THEN montant ELSE 0 END) as total_attente
    FROM inscriptions
")->fetch();

// 2. Gestion des filtres et recherche
$search = $_GET['search'] ?? '';
$filter_statut = $_GET['statut'] ?? '';
$filter_qualite = $_GET['qualite'] ?? '';

$query = "SELECT * FROM inscriptions WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (nom LIKE ? OR prenom LIKE ? OR reference_unique LIKE ? OR telephone LIKE ?)";
    $search_param = "%$search%";
    array_push($params, $search_param, $search_param, $search_param, $search_param);
}
if (!empty($filter_statut)) {
    $query .= " AND statut_paiement = ?";
    $params[] = $filter_statut;
}
if (!empty($filter_qualite)) {
    $query .= " AND qualite = ?";
    $params[] = $filter_qualite;
}

$query .= " ORDER BY date_inscription DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$membres = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration -  COSST 2026</title>
    <style>
        :root { --bg: #f4f6f9; --primary: #0b7a3b; --dark: #2c3e50; --border: #dee2e6; }
        body { font-family: system-ui, sans-serif; background: var(--bg); margin: 0; padding: 25px; color: #333; }
        h2 { color: var(--dark); margin-top: 0; }
        
        /* Dashboard KPI Cards */
        .kpi-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); border-left: 5px solid; }
        .card.total { border-left-color: var(--dark); }
        .card.success { border-left-color: var(--primary); }
        .card.pending { border-left-color: #e67e22; }
        .card h3 { margin: 0; font-size: 14px; color: #6c757d; text-transform: uppercase; }
        .card .value { font-size: 24px; font-weight: bold; margin-top: 10px; color: #222; }

        /* Filtres & Recherche */
        .filter-bar { background: #fff; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; gap: 15px; align-items: center; wrap: flex-wrap; }
        .filter-bar input, .filter-bar select { padding: 8px 12px; border: 1px solid var(--border); border-radius: 4px; font-size: 14px; }
        .filter-bar input[type="text"] { flex-grow: 1; }
        .btn-filter { background: var(--primary); color: white; border: none; padding: 9px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; text-decoration: none; font-size: 14px; }
        .btn-clear { background: #6c757d; color: white; border: none; padding: 9px 15px; border-radius: 4px; text-decoration: none; font-size: 14px; }

        /* Table des données */
        .table-responsive { background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; }
        th, td { padding: 12px 15px; border-bottom: 1px solid var(--border); }
        th { background: #f8f9fa; font-weight: 600; color: var(--dark); }
        tr:hover { background: #fdfdfd; }
        
        /* Badges Statuts */
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .badge.succes { background: #d4edda; color: #155724; }
        .badge.en_attente { background: #fff3cd; color: #856404; }
        .badge.echec { background: #f8d7da; color: #721c24; }

        .btn-view { background: #007bff; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; }

        /* Modal Structure */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: #fff; padding: 25px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 85vh; overflow-y: auto; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 10px; margin-bottom: 15px; }
        .modal-header h3 { margin: 0; color: var(--primary); }
        .close-modal { font-size: 24px; cursor: pointer; color: #aaa; border: none; background: none; }
        .close-modal:hover { color: #000; }
        .grid-details { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 14px; line-height: 1.6; }
        .grid-details div { border-bottom: 1px solid #f1f1f1; padding: 5px 0; }
    </style>
</head>
<body>

    <h2>Gestion administrative & Comptabilité — COSST 2026</h2>

    <div class="kpi-container">
        <div class="card total">
            <h3>Total Inscriptions</h3>
            <div class="value"><?= number_format($stats['total_inscrits'] ?? 0, 0, ',', ' '); ?> Personnes</div>
        </div>
        <div class="card success">
            <h3>Montant Total Encaissé</h3>
            <div class="value" style="color: var(--primary);"><?= number_format($stats['total_encaisse'] ?? 0, 0, ',', ' '); ?> XAF</div>
        </div>
        <div class="card pending">
            <h3>Fonds En Attente (Créances)</h3>
            <div class="value" style="color: #e67e22;"><?= number_format($stats['total_attente'] ?? 0, 0, ',', ' '); ?> XAF</div>
        </div>
    </div>

    <form method="GET" action="" class="filter-bar">
        <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Recherche par Nom, Référence ou Téléphone...">
        
        <select name="statut">
            <option value="">-- Tous les Paiements --</option>
            <option value="En attente" <?= $filter_statut === 'En attente' ? 'selected' : ''; ?>>En attente</option>
            <option value="Succès" <?= $filter_statut === 'Succès' ? 'selected' : ''; ?>>Succès</option>
            <option value="Échec" <?= $filter_statut === 'Échec' ? 'selected' : ''; ?>>Échec</option>
        </select>

        <select name="qualite">
            <option value="">-- Toutes les Catégories --</option>
            <option value="membre_scsst" <?= $filter_qualite === 'membre_scsst' ? 'selected' : ''; ?>>Membre SCSST</option>
            <option value="medecin_specialisation" <?= $filter_qualite === 'medecin_specialisation' ? 'selected' : ''; ?>>Médecin Spécialisation</option>
            <option value="non_membre" <?= $filter_qualite === 'non_membre' ? 'selected' : ''; ?>>Non membre</option>
            <option value="etudiant_medecine" <?= $filter_qualite === 'etudiant_medecine' ? 'selected' : ''; ?>>Étudiant en médecine</option>
        </select>

        <button type="submit" class="btn-filter">Filtrer</button>
        <a href="admin.php" class="btn-clear">Réinitialiser</a>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Nom & Prénom</th>
                    <th>Catégorie</th>
                    <th>Téléphone</th>
                    <th>Montant</th>
                    <th>Paiement</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($membres)): ?>
                    <tr><td colspan="8" style="text-align: center; color: #888;">Aucun inscrit trouvé selon vos critères.</td></tr>
                <?php else: ?>
                    <?php foreach ($membres as $m): ?>
                        <tr>
                            <td><strong><?= $m['reference_unique']; ?></strong></td>
                            <td><?= $m['titre'] . ' ' . $m['nom'] . ' ' . $m['prenom']; ?></td>
                            <td><?= strtoupper(str_replace('_', ' ', $m['qualite'])); ?></td>
                            <td><?= $m['telephone']; ?></td>
                            <td><strong><?= number_format($m['montant'], 0, ',', ' '); ?> XAF</strong></td>
                            <td>
                                <span class="badge <?= $m['statut_paiement'] === 'Succès' ? 'succes' : ($m['statut_paiement'] === 'En attente' ? 'en_attente' : 'echec'); ?>">
                                    <?= $m['statut_paiement']; ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($m['date_inscription'])); ?></td>
                            <td>
                                <button class="btn-view" onclick='showDetails(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Voir Fiche</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="modal" id="detailsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Fiche Participant</h3>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <div class="grid-details" id="modalBody">
                </div>
        </div>
    </div>

    <script>
        function showDetails(data) {
            document.getElementById('modalTitle').innerText = "Dossier : " + data.reference_unique;
            
            let docHtml = data.justificatif_path 
                ? `<a href="${data.justificatif_path}" target="_blank" style="color: #007bff; font-weight:bold;">Ouvrir la pièce jointe ↗</a>` 
                : "Aucun justificatif requis";

            let details = `
                <div><strong>Nom Complet :</strong></div><div>${data.titre} ${data.nom} ${data.prenom}</div>
                <div><strong>Profession :</strong></div><div>${data.profession}</div>
                <div><strong>Mode d'exercice :</strong></div><div>${data.mode_exercice}</div>
                <div><strong>Email :</strong></div><div>${data.email} ${data.email_cc ? '<br><small>CC: '+data.email_cc+'</small>' : ''}</div>
                <div><strong>Téléphone :</strong></div><div>${data.telephone}</div>
                <div><strong>Institution :</strong></div><div>${data.institution} (${data.service})</div>
                <div><strong>Adresse Légale :</strong></div><div>${data.adresse}, ${data.ville} - ${data.pays}</div>
                <div><strong>Région :</strong></div><div>${data.region}</div>
                <div><strong>Montant Requis :</strong></div><div><strong>${Number(data.montant).toLocaleString('fr-FR')} XAF</strong></div>
                <div><strong>Statut Transaction :</strong></div><div>${data.statut_paiement}</div>
                <div><strong>ID Paiement Tara :</strong></div><div>${data.tara_payment_id || 'N/A'}</div>
                <div><strong>Notes Internes :</strong></div><div>${data.notes || 'Aucune note.'}</div>
                <div style="grid-column: span 2; background: #f8f9fa; padding: 10px; margin-top: 10px; text-align:center; border-radius:4px;">
                    <strong>Justificatif importé :</strong> ${docHtml}
                </div>
            `;
            
            document.getElementById('modalBody').innerHTML = details;
            document.getElementById('detailsModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }

        // Fermer la modale si clic à l'extérieur de la boîte blanche
        window.onclick = function(event) {
            let modal = document.getElementById('detailsModal');
            if (event.target == modal) { closeModal(); }
        }
    </script>
</body>
</html>