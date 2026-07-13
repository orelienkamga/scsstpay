<?php
// install_database.php - Script d'installation complet de la base de données

/**
 * Script d'installation de la base de données pour COSST 2026
 * Exécutez ce script une seule fois pour créer toutes les tables
 */

// Configuration de la base de données
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'cosst2026';

// Activer l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Couleurs pour l'affichage en console
$colors = [
    'green' => "\033[32m",
    'red' => "\033[31m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'reset' => "\033[0m"
];

// Fonction pour afficher les messages
function printMessage($message, $type = 'info') {
    global $colors;
    $prefix = [
        'success' => $colors['green'] . '✓' . $colors['reset'],
        'error' => $colors['red'] . '✗' . $colors['reset'],
        'warning' => $colors['yellow'] . '⚠' . $colors['reset'],
        'info' => $colors['blue'] . 'ℹ' . $colors['reset']
    ];
    echo $prefix[$type] . ' ' . $message . "\n";
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "  Installation de la base de données - COSST 2026\n";
echo str_repeat('=', 60) . "\n\n";

try {
    // 1. Connexion à MySQL
    printMessage("Connexion à MySQL...", 'info');
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    printMessage("Connexion établie avec succès", 'success');

    // 2. Création de la base de données
    printMessage("Création de la base de données '$db_name'...", 'info');
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db_name`");
    printMessage("Base de données créée ou existante", 'success');

    // 3. Création des tables
    printMessage("Création des tables...", 'info');
    
    // Désactiver les contraintes de clés étrangères temporairement
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 3.1 Table inscriptions (principale) - Version complète
    $sql = "CREATE TABLE IF NOT EXISTS inscriptions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        reference_unique VARCHAR(50) UNIQUE NOT NULL,
        qualite VARCHAR(50) NOT NULL,
        titre VARCHAR(10) NOT NULL,
        profession VARCHAR(100) NOT NULL,
        nom VARCHAR(100) NOT NULL,
        prenom VARCHAR(100) NOT NULL,
        mode_exercice VARCHAR(50) NOT NULL,
        telephone VARCHAR(20) NOT NULL,
        email VARCHAR(100) NOT NULL,
        email_cc VARCHAR(100) NULL,
        institution VARCHAR(200) NOT NULL,
        service VARCHAR(100) NOT NULL,
        adresse VARCHAR(200) NOT NULL,
        code_postal VARCHAR(20) NULL,
        ville VARCHAR(100) NOT NULL,
        pays VARCHAR(100) NOT NULL,
        region VARCHAR(100) NOT NULL,
        justificatif_path VARCHAR(500) NULL,
        notes TEXT NULL,
        montant INT NOT NULL,
        statut_paiement VARCHAR(20) DEFAULT 'En attente',
        tara_payment_id VARCHAR(100) NULL,
        date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        -- Nouvelles colonnes pour les badges et QR codes
        payment_url VARCHAR(500) NULL,
        qr_code VARCHAR(100) NULL,
        uuid_participant VARCHAR(36) NULL,
        badge_generated BOOLEAN DEFAULT FALSE,
        badge_path VARCHAR(500) NULL,
        photo_path VARCHAR(500) NULL,
        -- Nouvelles colonnes pour la lettre d'invitation officielle
        date_naissance DATE NULL,
        lieu_naissance VARCHAR(200) NULL,
        nationalite VARCHAR(100) NULL,
        numero_passeport VARCHAR(50) NULL,
        date_expiration_passeport DATE NULL,
        adresse_complete VARCHAR(300) NULL,
        boite_postale VARCHAR(50) NULL,
        invitation_data JSON NULL,
        -- Index
        INDEX idx_reference (reference_unique),
        INDEX idx_email (email),
        INDEX idx_telephone (telephone),
        INDEX idx_statut (statut_paiement),
        INDEX idx_qualite (qualite),
        UNIQUE INDEX idx_uuid (uuid_participant),
        UNIQUE INDEX idx_qr (qr_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'inscriptions' créée avec les colonnes pour la lettre d'invitation", 'success');

    // 3.2 Table smtp_config
    $sql = "CREATE TABLE IF NOT EXISTS smtp_config (
        id INT PRIMARY KEY AUTO_INCREMENT,
        sender_name VARCHAR(100) NOT NULL,
        sender_email VARCHAR(100) NOT NULL,
        smtp_host VARCHAR(100) NOT NULL,
        smtp_port INT NOT NULL,
        encryption VARCHAR(10) DEFAULT 'tls',
        username VARCHAR(100) NULL,
        password VARCHAR(255) NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'smtp_config' créée", 'success');

    // 3.3 Table email_templates
    $sql = "CREATE TABLE IF NOT EXISTS email_templates (
        id INT PRIMARY KEY AUTO_INCREMENT,
        template_type VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        html_content TEXT NOT NULL,
        text_content TEXT NULL,
        variables TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'email_templates' créée", 'success');

    // 3.4 Table email_queue
    $sql = "CREATE TABLE IF NOT EXISTS email_queue (
        id INT PRIMARY KEY AUTO_INCREMENT,
        participant_id INT NOT NULL,
        template_type VARCHAR(50) NOT NULL,
        to_email VARCHAR(100) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        body_html TEXT NOT NULL,
        body_text TEXT NULL,
        status VARCHAR(20) DEFAULT 'pending',
        attempts INT DEFAULT 0,
        max_attempts INT DEFAULT 3,
        error_message TEXT NULL,
        sent_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (participant_id) REFERENCES inscriptions(id) ON DELETE CASCADE,
        INDEX idx_status (status),
        INDEX idx_participant (participant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'email_queue' créée", 'success');

    // 3.5 Table email_history
    $sql = "CREATE TABLE IF NOT EXISTS email_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        participant_id INT NOT NULL,
        email_type VARCHAR(50) NOT NULL,
        to_email VARCHAR(100) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        status VARCHAR(20) NOT NULL,
        error_message TEXT NULL,
        opened_at TIMESTAMP NULL,
        clicked_at TIMESTAMP NULL,
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (participant_id) REFERENCES inscriptions(id) ON DELETE CASCADE,
        INDEX idx_participant (participant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'email_history' créée", 'success');

    // 3.6 Table activity_logs
    $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        participant_id INT NULL,
        action VARCHAR(50) NOT NULL,
        description TEXT NULL,
        user_ip VARCHAR(45) NULL,
        user_agent TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (participant_id) REFERENCES inscriptions(id) ON DELETE SET NULL,
        INDEX idx_participant (participant_id),
        INDEX idx_action (action),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'activity_logs' créée", 'success');

    // 3.7 Table attendances
    $sql = "CREATE TABLE IF NOT EXISTS attendances (
        id INT PRIMARY KEY AUTO_INCREMENT,
        participant_id INT NOT NULL,
        entry_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        exit_time TIMESTAMP NULL,
        operator_id INT NULL,
        device_info VARCHAR(100) NULL,
        scan_method VARCHAR(50) NULL,
        FOREIGN KEY (participant_id) REFERENCES inscriptions(id) ON DELETE CASCADE,
        INDEX idx_participant (participant_id),
        INDEX idx_entry_time (entry_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'attendances' créée", 'success');

    // 3.8 Table badges
    $sql = "CREATE TABLE IF NOT EXISTS badges (
        id INT PRIMARY KEY AUTO_INCREMENT,
        participant_id INT NOT NULL,
        badge_number VARCHAR(20) UNIQUE NOT NULL,
        template_type VARCHAR(20) DEFAULT 'standard',
        badge_path VARCHAR(500) NULL,
        generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        downloaded_at TIMESTAMP NULL,
        is_vip BOOLEAN DEFAULT FALSE,
        FOREIGN KEY (participant_id) REFERENCES inscriptions(id) ON DELETE CASCADE,
        UNIQUE INDEX idx_badge_number (badge_number),
        INDEX idx_participant (participant_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sql);
    printMessage("Table 'badges' créée", 'success');

    // Réactiver les contraintes
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 4. Insertion des données par défaut
    printMessage("\nInsertion des données par défaut...", 'info');

    // 4.1 Configuration SMTP par défaut
    $sql = "INSERT IGNORE INTO smtp_config (id, sender_name, sender_email, smtp_host, smtp_port, encryption) 
            VALUES (1, 'COSST 2026', 'contact@scsst.cm', 'smtp.gmail.com', 587, 'tls')";
    $pdo->exec($sql);
    printMessage("Configuration SMTP par défaut insérée", 'success');

    // 4.2 Modèles d'emails par défaut
    $templates = [
        [
            'type' => 'confirmation',
            'name' => 'Confirmation d\'inscription',
            'subject' => 'Confirmation d\'inscription - COSST 2026',
            'html' => '<h1>Merci pour votre inscription, {{prenom}} {{nom}} !</h1>
<p>Votre inscription au Congrès COSST 2026 a bien été enregistrée.</p>
<p><strong>Numéro d\'inscription :</strong> {{numero_inscription}}</p>
<p><strong>Montant :</strong> {{montant}}</p>
<p>Prochaines étapes :</p>
<ul>
    <li>Attendez la validation de votre paiement</li>
    <li>Vous recevrez votre badge électronique</li>
</ul>
<p>À bientôt !</p>',
            'text' => 'Merci pour votre inscription, {{prenom}} {{nom}} !\n\nVotre inscription au Congrès COSST 2026 a bien été enregistrée.\nNuméro d\'inscription : {{numero_inscription}}\nMontant : {{montant}}\n\nProchaines étapes :\n- Attendez la validation de votre paiement\n- Vous recevrez votre badge électronique\n\nÀ bientôt !',
            'variables' => 'nom,prenom,email,telephone,entreprise,fonction,numero_inscription,date_evenement,heure_evenement,lieu,montant,reference_paiement,qr_code,badge_url'
        ],
        [
            'type' => 'payment_confirm',
            'name' => 'Confirmation de paiement',
            'subject' => 'Paiement confirmé - COSST 2026',
            'html' => '<h1>Paiement confirmé, {{prenom}} {{nom}} !</h1>
<p>Votre paiement de <strong>{{montant}}</strong> a été confirmé.</p>
<p><strong>Référence :</strong> {{reference_paiement}}</p>
<p>Vous pouvez télécharger votre badge électronique : <a href="{{badge_url}}">Télécharger le badge</a></p>
<p>Nous vous attendons nombreux !</p>',
            'text' => 'Paiement confirmé, {{prenom}} {{nom}} !\n\nVotre paiement de {{montant}} a été confirmé.\nRéférence : {{reference_paiement}}\n\nTéléchargez votre badge : {{badge_url}}',
            'variables' => 'nom,prenom,email,telephone,entreprise,fonction,numero_inscription,date_evenement,heure_evenement,lieu,montant,reference_paiement,qr_code,badge_url'
        ],
        [
            'type' => 'invitation',
            'name' => 'Lettre d\'invitation officielle',
            'subject' => 'Invitation officielle - COSST 2026',
            'html' => '<h1>Lettre d\'invitation</h1>
<p>Cher(e) {{prenom}} {{nom}},</p>
<p>Nous avons le plaisir de vous inviter officiellement au Congrès COSST 2026.</p>
<p><strong>Date :</strong> {{date_evenement}} à {{heure_evenement}}</p>
<p><strong>Lieu :</strong> {{lieu}}</p>
<p>Votre badge électronique est disponible ici : <a href="{{badge_url}}">Télécharger le badge</a></p>
<p>Au plaisir de vous accueillir !</p>',
            'text' => 'Lettre d\'invitation\n\nCher(e) {{prenom}} {{nom}},\n\nNous avons le plaisir de vous inviter officiellement au Congrès COSST 2026.\nDate : {{date_evenement}} à {{heure_evenement}}\nLieu : {{lieu}}\n\nTéléchargez votre badge : {{badge_url}}',
            'variables' => 'nom,prenom,email,telephone,entreprise,fonction,numero_inscription,date_evenement,heure_evenement,lieu,montant,reference_paiement,qr_code,badge_url'
        ],
        [
            'type' => 'badge_ready',
            'name' => 'Badge électronique prêt',
            'subject' => 'Votre badge est prêt - COSST 2026',
            'html' => '<h1>Votre badge est prêt, {{prenom}} {{nom}} !</h1>
<p>Vous pouvez télécharger votre badge électronique :</p>
<p><a href="{{badge_url}}" style="display:inline-block;padding:10px 20px;background:#0b7a3b;color:#fff;text-decoration:none;border-radius:4px;">Télécharger le badge</a></p>
<p>QR Code : {{qr_code}}</p>
<p>À très bientôt !</p>',
            'text' => 'Votre badge est prêt, {{prenom}} {{nom}} !\n\nTéléchargez votre badge électronique : {{badge_url}}\nQR Code : {{qr_code}}',
            'variables' => 'nom,prenom,email,telephone,entreprise,fonction,numero_inscription,date_evenement,heure_evenement,lieu,montant,reference_paiement,qr_code,badge_url'
        ],
        [
            'type' => 'invitation_officielle',
            'name' => 'Lettre d\'invitation officielle avec formulaire',
            'subject' => 'Lettre d\'invitation officielle - COSST 2026',
            'html' => '<h1>Lettre d\'invitation officielle</h1>
<p>Cher(e) {{prenom}} {{nom}},</p>
<p>Nous avons le plaisir de vous inviter officiellement au 5ème Congrès Scientifique International sur la Sécurité et Santé au Travail (COSST5).</p>
<p><strong>Date :</strong> 13-15 Octobre 2026</p>
<p><strong>Lieu :</strong> Douala, Hôtel Best Western Plus-Soaho Douala Airport</p>
<p>Retrouvez votre lettre d\'invitation complète sur votre espace participant.</p>',
            'text' => 'Lettre d\'invitation officielle\n\nCher(e) {{prenom}} {{nom}},\n\nNous avons le plaisir de vous inviter officiellement au 5ème Congrès Scientifique International sur la Sécurité et Santé au Travail (COSST5).\nDate : 13-15 Octobre 2026\nLieu : Douala, Hôtel Best Western Plus-Soaho Douala Airport',
            'variables' => 'nom,prenom,email,telephone,entreprise,fonction,numero_inscription,date_evenement,heure_evenement,lieu,montant,reference_paiement,qr_code,badge_url'
        ]
    ];

    foreach ($templates as $template) {
        $sql = "INSERT IGNORE INTO email_templates 
                (template_type, name, subject, html_content, text_content, variables) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $template['type'],
            $template['name'],
            $template['subject'],
            $template['html'],
            $template['text'],
            $template['variables']
        ]);
    }
    printMessage("Modèles d'emails par défaut insérés", 'success');

    // 5. Création des dossiers nécessaires
    printMessage("\nCréation des dossiers...", 'info');
    
    $folders = [
        'uploads/',
        'uploads/congres2026/',
        'uploads/badges/',
        'uploads/invitations/',
        'images/',
        'logs/',
        'cache/'
    ];
    
    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
            printMessage("Dossier '$folder' créé", 'success');
        } else {
            printMessage("Dossier '$folder' existe déjà", 'warning');
        }
    }

    // 6. Création du fichier .htaccess pour la sécurité
    printMessage("\nConfiguration de la sécurité...", 'info');
    
    $htaccess_content = "
# Protection des dossiers sensibles
<FilesMatch \"\.(sql|log|ini|sh|bak)$\">
    Order allow,deny
    Deny from all
</FilesMatch>

# Protection des fichiers PHP sensibles
<FilesMatch \"(install|config|db)\.php$\">
    Order allow,deny
    Deny from all
</FilesMatch>

# Cache des images
<FilesMatch \"\.(jpg|jpeg|png|gif|ico)$\">
    Header set Cache-Control \"max-age=2592000, public\"
</FilesMatch>

# Compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/css text/javascript application/javascript application/json
</IfModule>
";
    
    file_put_contents('.htaccess', $htaccess_content);
    printMessage("Fichier .htaccess créé", 'success');

    // 7. Création du fichier de configuration
    printMessage("\nCréation du fichier de configuration...", 'info');
    
    $config_content = "<?php
// config.php - Configuration de l'application

// Configuration de la base de données
define('DB_HOST', '$db_host');
define('DB_NAME', '$db_name');
define('DB_USER', '$db_user');
define('DB_PASS', '$db_password');

// Configuration de l'application
define('SITE_NAME', 'COSST 2026');
define('SITE_URL', 'http://localhost');
define('ADMIN_EMAIL', 'admin@scsst.cm');

// Configuration des fichiers
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('BADGE_DIR', UPLOAD_DIR . 'badges/');
define('INVITATION_DIR', UPLOAD_DIR . 'invitations/');
define('LOG_DIR', __DIR__ . '/logs/');

// Configuration des emails
define('EMAIL_FROM', 'contact@scsst.cm');
define('EMAIL_FROM_NAME', 'COSST 2026');

// Configuration de Tara Money
define('TARA_API_KEY', 'ioUnKyKMQ4a8Vphl9avyxcR3');
define('TARA_BUSINESS_ID', 'JMrYJQieuU');
define('TARA_API_URL', 'https://www.dklo.co/api/tara/paymentlinks');
";
    
    file_put_contents('config.php', $config_content);
    printMessage("Fichier config.php créé", 'success');

    // 8. Création des fichiers d'images par défaut pour la lettre d'invitation
    printMessage("\nCréation des fichiers d'images par défaut...", 'info');
    
    // Créer un fichier header.jpg par défaut (si non existant)
    if (!file_exists('images/header.jpg')) {
        // Créer une image simple avec GD
        if (function_exists('imagecreate')) {
            $width = 800;
            $height = 150;
            $image = imagecreate($width, $height);
            
            // Couleurs
            $white = imagecolorallocate($image, 255, 255, 255);
            $green = imagecolorallocate($image, 11, 122, 59);
            $dark = imagecolorallocate($image, 44, 62, 80);
            
            // Fond blanc
            imagefilledrectangle($image, 0, 0, $width, $height, $white);
            
            // Bande verte en haut
            imagefilledrectangle($image, 0, 0, $width, 5, $green);
            
            // Texte
            $text = "SOCIETE CAMEROUNAISE DE CHIRURGIE";
            $font_size = 5;
            $text_width = imagefontwidth($font_size) * strlen($text);
            $x = ($width - $text_width) / 2;
            imagestring($image, $font_size, $x, 20, $text, $dark);
            
            $text2 = "THORACIQUE ET CARDIO-VASCULAIRE";
            $text_width2 = imagefontwidth($font_size) * strlen($text2);
            $x2 = ($width - $text_width2) / 2;
            imagestring($image, $font_size, $x2, 45, $text2, $dark);
            
            $text3 = "5e CONGRES INTERNATIONAL - DOUALA 2026";
            $text_width3 = imagefontwidth($font_size) * strlen($text3);
            $x3 = ($width - $text_width3) / 2;
            imagestring($image, $font_size, $x3, 70, $text3, $green);
            
            // Bande verte en bas
            imagefilledrectangle($image, 0, $height - 5, $width, $height, $green);
            
            // Sauvegarder
            imagejpeg($image, 'images/header.jpg', 90);
            imagedestroy($image);
            printMessage("Fichier images/header.jpg créé par défaut", 'success');
        } else {
            printMessage("GD non disponible, créez manuellement images/header.jpg", 'warning');
        }
    } else {
        printMessage("Fichier images/header.jpg existe déjà", 'warning');
    }
    
    // Créer un fichier footer.jpg par défaut
    if (!file_exists('images/footer.jpg')) {
        if (function_exists('imagecreate')) {
            $width = 800;
            $height = 80;
            $image = imagecreate($width, $height);
            
            $white = imagecolorallocate($image, 255, 255, 255);
            $dark = imagecolorallocate($image, 44, 62, 80);
            $green = imagecolorallocate($image, 11, 122, 59);
            
            imagefilledrectangle($image, 0, 0, $width, $height, $white);
            imagefilledrectangle($image, 0, 0, $width, 3, $green);
            
            $text = "N° CONTRIBUABLE: M1234567890 - RCCM: RC/DLA/2026/B123";
            $font_size = 3;
            $text_width = imagefontwidth($font_size) * strlen($text);
            $x = ($width - $text_width) / 2;
            imagestring($image, $font_size, $x, 30, $text, $dark);
            
            $text2 = "Tél: +237 699 999 999 | Email: contact@scsst.cm | Site: www.scsst.cm";
            $text_width2 = imagefontwidth($font_size) * strlen($text2);
            $x2 = ($width - $text_width2) / 2;
            imagestring($image, $font_size, $x2, 50, $text2, $green);
            
            imagejpeg($image, 'images/footer.jpg', 90);
            imagedestroy($image);
            printMessage("Fichier images/footer.jpg créé par défaut", 'success');
        } else {
            printMessage("GD non disponible, créez manuellement images/footer.jpg", 'warning');
        }
    } else {
        printMessage("Fichier images/footer.jpg existe déjà", 'warning');
    }
    
    // Créer un fichier signature.png par défaut
    if (!file_exists('images/signature.png')) {
        if (function_exists('imagecreate')) {
            $width = 200;
            $height = 80;
            $image = imagecreate($width, $height);
            
            $white = imagecolorallocate($image, 255, 255, 255);
            $dark = imagecolorallocate($image, 44, 62, 80);
            
            imagefilledrectangle($image, 0, 0, $width, $height, $white);
            
            // Simuler une signature
            $points = [
                10, 40, 20, 35, 30, 45, 40, 30, 50, 50, 
                60, 35, 70, 45, 80, 30, 90, 50, 100, 40,
                110, 45, 120, 35, 130, 50, 140, 40, 150, 45,
                160, 35, 170, 50, 180, 40, 190, 45
            ];
            
            imagepolygon($image, $points, count($points)/2, $dark);
            
            // Texte sous la signature
            imagestring($image, 2, 30, 60, "Dr. NGUYEN Armand", $dark);
            
            imagepng($image, 'images/signature.png');
            imagedestroy($image);
            printMessage("Fichier images/signature.png créé par défaut", 'success');
        } else {
            printMessage("GD non disponible, créez manuellement images/signature.png", 'warning');
        }
    } else {
        printMessage("Fichier images/signature.png existe déjà", 'warning');
    }

    // 9. Affichage du résumé
    echo "\n" . str_repeat('=', 60) . "\n";
    echo $colors['green'] . "✅ INSTALLATION TERMINÉE AVEC SUCCÈS !" . $colors['reset'] . "\n";
    echo str_repeat('=', 60) . "\n";
    echo "\n📊 Base de données : " . $colors['yellow'] . $db_name . $colors['reset'] . "\n";
    echo "📁 Tables créées : 8\n";
    echo "📧 Modèles d'emails : 5\n";
    echo "🖼️ Images par défaut : 3 (header.jpg, footer.jpg, signature.png)\n";
    echo "🔧 Configuration : OK\n";
    echo "\n" . $colors['blue'] . "👉 Prochaines étapes :" . $colors['reset'] . "\n";
    echo "  1. Modifiez config.php avec vos informations\n";
    echo "  2. Configurez votre serveur SMTP dans l'interface admin\n";
    echo "  3. Remplacez les images par défaut par vos images officielles:\n";
    echo "     - images/header.jpg (En-tête avec logo)\n";
    echo "     - images/footer.jpg (Pied de page avec numéro contribuable)\n";
    echo "     - images/signature.png (Signature du président)\n";
    echo "  4. Testez le système avec un compte de test\n";
    echo "  5. Mettez en place le cron job pour les emails\n";
    echo "\n" . str_repeat('=', 60) . "\n";

} catch (PDOException $e) {
    echo "\n" . $colors['red'] . "❌ ERREUR : " . $colors['reset'] . $e->getMessage() . "\n";
    echo "Ligne : " . $e->getLine() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n" . $colors['red'] . "❌ ERREUR : " . $colors['reset'] . $e->getMessage() . "\n";
    exit(1);
}
?>