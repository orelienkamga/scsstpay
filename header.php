<?php
// header.php - En-tête commun pour toutes les pages

// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté (pour l'admin)
$is_admin = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'COSST 2026 - 5e Congrès International' ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="https://scsst.cm/wp-content/uploads/2026/05/favicon.png">
    
    <!-- Font Awesome pour les icônes -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #0b7a3b;
            --primary-dark: #085c2c;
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
            --transition: all 0.3s ease;
            --border-radius: 8px;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* ===== HEADER ===== */
        .navbar {
            background: var(--white);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--primary);
        }
        
        .navbar-container {
            max-width: 1440px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        
        .navbar-brand img {
            height: 45px;
            width: auto;
        }
        
        .navbar-brand span {
            font-weight: 700;
            font-size: 18px;
            color: var(--secondary);
            letter-spacing: -0.5px;
        }
        
        .navbar-brand .highlight {
            color: var(--primary);
        }
        
        /* Navigation Links */
        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
            list-style: none;
        }
        
        .nav-links li {
            position: relative;
        }
        
        .nav-links a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            color: var(--secondary);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .nav-links a:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .nav-links a.active {
            background: var(--primary);
            color: var(--white);
        }
        
        .nav-links a i {
            font-size: 16px;
        }
        
        /* Dropdown */
        .dropdown {
            position: relative;
        }
        
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            min-width: 220px;
            box-shadow: var(--shadow);
            border-radius: var(--border-radius);
            padding: 8px 0;
            margin-top: 4px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .dropdown-menu.show {
            display: block;
            animation: fadeIn 0.2s ease;
        }
        
        .dropdown-menu a {
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--secondary);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
        }
        
        .dropdown-menu a:hover {
            background: var(--primary-light);
            color: var(--primary);
        }
        
        .dropdown-menu .divider {
            height: 1px;
            background: #e9ecef;
            margin: 4px 0;
        }
        
        /* Notification badge */
        .badge-notification {
            position: relative;
        }
        
        .badge-notification .count {
            position: absolute;
            top: -6px;
            right: -6px;
            background: var(--danger);
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 50%;
            min-width: 18px;
            text-align: center;
        }
        
        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--secondary);
            cursor: pointer;
            padding: 8px;
        }
        
        /* ===== FOOTER ===== */
        .footer {
            background: var(--secondary);
            color: rgba(255,255,255,0.8);
            padding: 40px 24px 20px;
            margin-top: auto;
        }
        
        .footer-container {
            max-width: 1440px;
            margin: 0 auto;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
            margin-bottom: 30px;
        }
        
        .footer-brand h3 {
            color: var(--white);
            font-size: 20px;
            margin-bottom: 10px;
        }
        
        .footer-brand p {
            font-size: 14px;
            line-height: 1.8;
            max-width: 350px;
        }
        
        .footer-links h4 {
            color: var(--white);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }
        
        .footer-links ul {
            list-style: none;
        }
        
        .footer-links ul li {
            margin-bottom: 8px;
        }
        
        .footer-links ul a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 14px;
            transition: var(--transition);
        }
        
        .footer-links ul a:hover {
            color: var(--white);
        }
        
        .footer-social {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }
        
        .footer-social a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            color: var(--white);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-social a:hover {
            background: var(--primary);
            transform: translateY(-2px);
        }
        
        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        
        /* ===== ANIMATIONS ===== */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 70px;
                left: 0;
                right: 0;
                background: var(--white);
                padding: 16px 24px;
                box-shadow: var(--shadow);
                border-top: 1px solid #e9ecef;
            }
            
            .nav-links.mobile-open {
                display: flex;
            }
            
            .nav-links li {
                width: 100%;
            }
            
            .nav-links a {
                width: 100%;
                padding: 12px 16px;
            }
            
            .dropdown-menu {
                position: static;
                box-shadow: none;
                border: none;
                padding-left: 20px;
            }
            
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
            
            .footer-bottom {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<!-- ===== HEADER ===== -->
<header class="navbar">
    <div class="navbar-container">
        <a href="index.php" class="navbar-brand">
            <img src="https://scsst.cm/wp-content/uploads/2026/05/ChatGPT-Image-20-mai-2026-09_17_13.png" alt="COSST 2026">
            <span>COSST <span class="highlight">2026</span></span>
        </a>
        
        <button class="menu-toggle" onclick="toggleMenu()" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>
        
        <ul class="nav-links" id="navLinks">
            <li>
                <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i> Tableau de bord
                </a>
            </li>
            <li>
                <a href="admin.php" class="<?= $current_page == 'admin.php' ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> Participants
                </a>
            </li>
            <li>
                <a href="checkin.php" class="<?= $current_page == 'checkin.php' ? 'active' : '' ?>">
                    <i class="fas fa-qrcode"></i> Contrôle d'accès
                </a>
            </li>
            <li>
                <a href="admin_emails.php" class="<?= $current_page == 'admin_emails.php' ? 'active' : '' ?>">
                    <i class="fas fa-envelope"></i> Emails
                    <?php
                    // Compter les emails en attente
                    if (isset($pdo)) {
                        $stmt = $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'");
                        $pending = $stmt->fetchColumn();
                        if ($pending > 0) {
                            echo '<span class="badge-notification"><span class="count">' . $pending . '</span></span>';
                        }
                    }
                    ?>
                </a>
            </li>
            <?php if ($is_admin): ?>
            <li class="dropdown">
                <a href="#" onclick="toggleDropdown(event)" style="cursor:pointer;">
                    <i class="fas fa-user-circle"></i> Admin <i class="fas fa-chevron-down" style="font-size:12px;"></i>
                </a>
                <div class="dropdown-menu" id="adminDropdown">
                    <a href="admin_emails.php?tab=smtp"><i class="fas fa-cog"></i> Configuration SMTP</a>
                    <a href="admin_emails.php?tab=templates"><i class="fas fa-file-alt"></i> Modèles d'emails</a>
                    <a href="admin_emails.php?tab=badges"><i class="fas fa-id-card"></i> Gestion des badges</a>
                    <div class="divider"></div>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                </div>
            </li>
            <?php else: ?>
            <li>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a>
            </li>
            <?php endif; ?>
        </ul>
    </div>
</header>

<script>
// Toggle mobile menu
function toggleMenu() {
    const nav = document.getElementById('navLinks');
    nav.classList.toggle('mobile-open');
}

// Toggle dropdown
function toggleDropdown(e) {
    e.preventDefault();
    e.stopPropagation();
    const dropdown = e.currentTarget.nextElementSibling;
    dropdown.classList.toggle('show');
}

// Close dropdown on outside click
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu').forEach(d => d.classList.remove('show'));
    }
});

// Close mobile menu on resize
window.addEventListener('resize', function() {
    if (window.innerWidth > 768) {
        document.getElementById('navLinks').classList.remove('mobile-open');
    }
});
</script>

<!-- ===== MAIN CONTENT ===== -->
<main style="flex:1; padding: 20px 24px; max-width:1440px; margin:0 auto; width:100%;">