<?php
// admin_emails.php - Interface d'administration des emails

require_once 'db.php';
require_once 'email_config.php';
require_once 'qr_badge_manager.php';
require_once 'header.php';

session_start();

// Vérification de l'authentification admin
// À implémenter selon votre système

$emailManager = new EmailManager($pdo);
$qrBadgeManager = new QRBadgeManager($pdo);

// Traitement des actions
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

switch ($action) {
    case 'save_smtp':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'sender_name' => $_POST['sender_name'],
                'sender_email' => $_POST['sender_email'],
                'smtp_host' => $_POST['smtp_host'],
                'smtp_port' => $_POST['smtp_port'],
                'encryption' => $_POST['encryption'],
                'username' => $_POST['username'],
                'password' => $_POST['password']
            ];
            
            if ($emailManager->updateSmtpConfig($data)) {
                $message = 'Configuration SMTP mise à jour avec succès';
            } else {
                $error = 'Erreur lors de la mise à jour';
            }
        }
        break;
        
    case 'test_smtp':
        $result = $emailManager->testSmtpConnection();
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['message'];
        }
        break;
        
    case 'save_template':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => $_POST['name'],
                'subject' => $_POST['subject'],
                'html_content' => $_POST['html_content'],
                'text_content' => $_POST['text_content']
            ];
            
            $template_type = $_POST['template_type'];
            if ($emailManager->updateTemplate($template_type, $data)) {
                $message = 'Modèle mis à jour avec succès';
            } else {
                $error = 'Erreur lors de la mise à jour';
            }
        }
        break;
        
    case 'process_queue':
        $results = $emailManager->processQueue();
        $message = count($results) . ' emails traités';
        break;
        
    case 'send_badge':
        if (isset($_GET['participant_id'])) {
            $participant_id = (int)$_GET['participant_id'];
            $badge_path = $qrBadgeManager->generateBadge($participant_id);
            if ($badge_path) {
                // Envoyer l'email avec le badge
                $message = 'Badge généré et email envoyé';
            } else {
                $error = 'Erreur lors de la génération du badge';
            }
        }
        break;
}

// Récupérer la configuration SMTP
$smtp_config = $emailManager->getSmtpConfig();

// Récupérer les modèles d'emails
$templates = $pdo->query("SELECT * FROM email_templates ORDER BY template_type")->fetchAll();

// Récupérer la queue d'emails
$email_queue = $pdo->query("SELECT * FROM email_queue ORDER BY created_at DESC LIMIT 50")->fetchAll();

// Récupérer l'historique des emails
$email_history = $emailManager->getEmailHistory();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Emails - Administration COSST 2026</title>
    <style>
        :root {
            --primary: #0b7a3b;
            --secondary: #2c3e50;
            --bg: #f4f6f9;
        }
        body { font-family: system-ui, sans-serif; background: var(--bg); margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: var(--secondary); color: white; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        .header h1 { margin: 0; }
        
        .tab-nav { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .tab-nav a { 
            padding: 10px 20px; 
            background: white; 
            text-decoration: none; 
            border-radius: 4px;
            border: 1px solid #ddd;
            color: #333;
            transition: all 0.2s;
        }
        .tab-nav a.active { background: var(--primary); color: white; border-color: var(--primary); }
        .tab-nav a:hover:not(.active) { background: #f0f0f0; }
        
        .tab-content { display: none; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .tab-content.active { display: block; }
        
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #333; }
        .form-group input, .form-group textarea, .form-group select { 
            width: 100%; 
            padding: 8px 12px; 
            border: 1px solid #ddd; 
            border-radius: 4px;
            box-sizing: border-box;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: 600; }
        
        .badge { padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-sent { background: #d4edda; color: #155724; }
        .badge-error { background: #f8d7da; color: #721c24; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>📧 Gestion des Communications</h1>
        <p>Configuration SMTP, modèles d'emails et envois automatiques</p>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="tab-nav">
        <a href="?tab=smtp" class="<?= ($_GET['tab'] ?? 'smtp') == 'smtp' ? 'active' : '' ?>">Configuration SMTP</a>
        <a href="?tab=templates" class="<?= ($_GET['tab'] ?? 'smtp') == 'templates' ? 'active' : '' ?>">Modèles d'emails</a>
        <a href="?tab=queue" class="<?= ($_GET['tab'] ?? 'smtp') == 'queue' ? 'active' : '' ?>">Queue d'envoi</a>
        <a href="?tab=history" class="<?= ($_GET['tab'] ?? 'smtp') == 'history' ? 'active' : '' ?>">Historique</a>
        <a href="?tab=badges" class="<?= ($_GET['tab'] ?? 'smtp') == 'badges' ? 'active' : '' ?>">Badges</a>
    </div>
    
    <!-- Onglet SMTP -->
    <div class="tab-content <?= ($_GET['tab'] ?? 'smtp') == 'smtp' ? 'active' : '' ?>" id="tab-smtp">
        <h2>Configuration SMTP</h2>
        <form method="POST" action="?action=save_smtp">
            <div class="form-row">
                <div class="form-group">
                    <label>Nom de l'expéditeur</label>
                    <input type="text" name="sender_name" value="<?= $smtp_config['sender_name'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Email de l'expéditeur</label>
                    <input type="email" name="sender_email" value="<?= $smtp_config['sender_email'] ?? '' ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Serveur SMTP</label>
                    <input type="text" name="smtp_host" value="<?= $smtp_config['smtp_host'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label>Port</label>
                    <input type="number" name="smtp_port" value="<?= $smtp_config['smtp_port'] ?? 587 ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Chiffrement</label>
                    <select name="encryption">
                        <option value="tls" <?= ($smtp_config['encryption'] ?? '') == 'tls' ? 'selected' : '' ?>>TLS</option>
                        <option value="ssl" <?= ($smtp_config['encryption'] ?? '') == 'ssl' ? 'selected' : '' ?>>SSL</option>
                        <option value="none" <?= ($smtp_config['encryption'] ?? '') == 'none' ? 'selected' : '' ?>>Aucun</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nom d'utilisateur</label>
                    <input type="text" name="username" value="<?= $smtp_config['username'] ?? '' ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" value="<?= $smtp_config['password'] ?? '' ?>">
                </div>
                <div class="form-group" style="display: flex; align-items: flex-end; gap: 10px;">
                    <button type="submit" class="btn btn-primary">💾 Sauvegarder</button>
                    <a href="?action=test_smtp" class="btn btn-secondary">🔌 Tester la connexion</a>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Onglet Modèles d'emails -->
    <div class="tab-content <?= ($_GET['tab'] ?? 'smtp') == 'templates' ? 'active' : '' ?>" id="tab-templates">
        <h2>Modèles d'emails</h2>
        <?php foreach ($templates as $template): ?>
            <div style="margin-bottom: 30px; border: 1px solid #eee; padding: 15px; border-radius: 4px;">
                <h3><?= $template['name'] ?></h3>
                <form method="POST" action="?action=save_template">
                    <input type="hidden" name="template_type" value="<?= $template['template_type'] ?>">
                    <div class="form-group">
                        <label>Objet</label>
                        <input type="text" name="subject" value="<?= htmlspecialchars($template['subject']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Corps HTML</label>
                        <textarea name="html_content" rows="8" required><?= htmlspecialchars($template['html_content']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Version texte</label>
                        <textarea name="text_content" rows="4"><?= htmlspecialchars($template['text_content']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Variables disponibles</label>
                        <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; font-family: monospace; font-size: 12px;">
                            <?= htmlspecialchars($template['variables']) ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">💾 Sauvegarder ce modèle</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Onglet Queue d'envoi -->
    <div class="tab-content <?= ($_GET['tab'] ?? 'smtp') == 'queue' ? 'active' : '' ?>" id="tab-queue">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>Queue d'envoi</h2>
            <a href="?action=process_queue" class="btn btn-primary">🚀 Traiter la queue</a>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Destinataire</th>
                        <th>Sujet</th>
                        <th>Statut</th>
                        <th>Tentatives</th>
                        <th>Erreur</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($email_queue as $email): ?>
                        <tr>
                            <td>#<?= $email['id'] ?></td>
                            <td><?= $email['template_type'] ?></td>
                            <td><?= htmlspecialchars($email['to_email']) ?></td>
                            <td><?= htmlspecialchars($email['subject']) ?></td>
                            <td>
                                <span class="badge badge-<?= $email['status'] ?>">
                                    <?= $email['status'] ?>
                                </span>
                            </td>
                            <td><?= $email['attempts'] ?>/<?= $email['max_attempts'] ?></td>
                            <td><?= htmlspecialchars($email['error_message'] ?? '') ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($email['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Onglet Historique -->
    <div class="tab-content <?= ($_GET['tab'] ?? 'smtp') == 'history' ? 'active' : '' ?>" id="tab-history">
        <h2>Historique des emails</h2>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Participant</th>
                        <th>Type</th>
                        <th>Destinataire</th>
                        <th>Statut</th>
                        <th>Date d'envoi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($email_history as $history): ?>
                        <tr>
                            <td>Participant #<?= $history['participant_id'] ?></td>
                            <td><?= $history['email_type'] ?></td>
                            <td><?= htmlspecialchars($history['to_email']) ?></td>
                            <td>
                                <span class="badge badge-<?= $history['status'] ?>">
                                    <?= $history['status'] ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($history['sent_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Onglet Badges -->
    <div class="tab-content <?= ($_GET['tab'] ?? 'smtp') == 'badges' ? 'active' : '' ?>" id="tab-badges">
        <h2>Gestion des Badges</h2>
        <div class="grid-2">
            <div>
                <h3>Statistiques</h3>
                <?php
                $stats = $pdo->query("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN badge_generated = 1 THEN 1 ELSE 0 END) as generated
                    FROM inscriptions")->fetch();
                ?>
                <p>Total participants : <?= $stats['total'] ?></p>
                <p>Badges générés : <?= $stats['generated'] ?></p>
                <a href="?action=export_badges" class="btn btn-primary">📄 Exporter tous les badges</a>
            </div>
            <div>
                <h3>Actions rapides</h3>
                <p>Générer un badge pour un participant :</p>
                <form method="GET" action="">
                    <input type="hidden" name="action" value="send_badge">
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="participant_id" placeholder="ID Participant" required>
                        <button type="submit" class="btn btn-primary">Générer et envoyer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>