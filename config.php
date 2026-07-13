<?php
// config.php - Configuration de l'application

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'cosst2026');
define('DB_USER', 'root');
define('DB_PASS', '');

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
