<?php
 $current_page = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
require_once '../config.php';
 $conn_header = require_once '../db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Atlaslab</title>
    
    <link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    
    <style>
        :root { 
            /* --- DARK THEME VARIABLES (Matching Dashboard) --- */
            --bg-body: #0f172a;       /* Deep Slate (Dark) */
            --bg-sidebar: #0f172a;    /* Sidebar Match */
            --bg-topbar: #0f172a;     /* Transparent/Match */
            
            --text-main: #f1f5f9;     /* White Text */
            --text-muted: #94a3b8;    /* Muted Gray Text */
            
            --primary: #6366f1;       /* Indigo 500 */
            --primary-light: rgba(99, 102, 241, 0.1); /* Subtle glow */
            --primary-dark: #818cf8;
            
            --danger: #ef4444;         /* Red */
            --danger-light: rgba(239, 68, 68, 0.1);
            
            --border: rgba(255, 255, 255, 0.08); /* Subtle Border */
            --sidebar-width: 260px;
        }

        body { 
            margin: 0; 
            font-family: 'General Sans', sans-serif; 
            background-color: var(--bg-body);
            color: var(--text-main);
            overflow-x: hidden;
        }

        /* --- Sidebar (Dark & Clean) --- */
        .side-nav {
            height: 100vh;
            width: var(--sidebar-width);
            position: fixed;
            z-index: 1001;
            top: 0;
            left: 0;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border);
            transition: transform 0.3s ease;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 24px rgba(0,0,0,0.3);
        }

        .side-nav::-webkit-scrollbar { width: 6px; }
        .side-nav::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; } /* Darker scrollbar thumb */

        .side-nav .dashboard-title {
            color: var(--text-main);
            padding: 30px 24px;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Logo Icon Color */
        .side-nav .dashboard-title i { color: var(--primary); }

        .side-nav a {
            padding: 12px 24px;
            text-decoration: none;
            font-size: 0.95rem;
            color: var(--text-muted); /* Light Gray text */
            display: flex;
            align-items: center;
            margin: 2px 12px;
            border-radius: 10px;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        /* Active Link Style */
        .side-nav a.active {
            color: #fff;
            background: var(--primary-light);
            border-left: 3px solid var(--primary);
        }
        
        /* Hover Style */
        .side-nav a:hover:not(.active) {
            color: #fff;
            background: rgba(255,255,255,0.03);
        }

        .side-nav a i { 
            margin-right: 12px; 
            width: 20px; 
            text-align: center;
            font-size: 1rem;
        }

        .side-nav .section-header {
            padding: 24px 24px 8px;
            color: #64748b; /* Darker Gray for sections */
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* --- Content Area --- */
        .content { 
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--bg-body);
        }

        /* --- Top Bar (Dark & Floating) --- */
        .top-bar { 
            width: 100%;
            padding: 15px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-sizing: border-box;
            background: var(--bg-topbar); /* Matches body */
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .menu-toggle { 
            font-size: 1.4em; 
            cursor: pointer; 
            color: var(--text-main);
            display: none; 
            background: none;
            border: none;
        }

        .user-menu { 
            display: flex; 
            align-items: center; 
            gap: 20px; 
            margin-left: auto; 
        }

        /* Admin Name Style */
        .user-info {
            font-size: 0.9em; 
            color: var(--text-muted); 
            font-weight: 500;
        }
        .user-info strong {
            color: #fff;
            font-weight: 700;
        }

        /* Logout Button Style (Red Outline for Dark Mode) */
        .logout-link {
            text-decoration: none;
            color: #fca5a5; /* Light red text */
            background: var(--danger-light);
            border: 1px solid rgba(239, 68, 68, 0.2);
            padding: 8px 20px;
            border-radius: 8px;
            font-size: 0.85em;
            font-weight: 600;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-link:hover {
            background: var(--danger);
            color: white;
            border-color: var(--danger);
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.4);
        }

        /* --- Responsive --- */
        @media (max-width: 992px) {
            .side-nav { 
                transform: translateX(-100%); 
                width: 280px; 
                box-shadow: 10px 0 30px rgba(0,0,0,0.5);
                background: #0f172a;
            }
            .side-nav.open { transform: translateX(0); }
            .content { margin-left: 0; }
            .menu-toggle { display: block; }
            
            /* Overlay when menu open */
            .overlay {
                display: none;
                position: fixed;
                top: 0; left: 0; width: 100%; height: 100%;
                background: rgba(0,0,0,0.7);
                z-index: 1000;
                backdrop-filter: blur(4px);
            }
            .overlay.active { display: block; }
        }
    </style>
</head>
<body>
    
    <!-- Overlay for mobile -->
    <div class="overlay" id="overlay" onclick="toggleNav()"></div>

    <div id="mySidenav" class="side-nav">
        <div class="dashboard-title">
            <i class="fas fa-layer-group"></i> Altaslab
        </div>
        
        <a href="index.php" class="<?= ($current_page == 'index.php') ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        <a href="users.php" class="<?= ($current_page == 'users.php') ? 'active' : '' ?>">
            <i class="fas fa-users"></i> Users Hub
        </a>
        <a href="withdrawals.php" class="<?= ($current_page == 'withdrawals.php') ? 'active' : '' ?>">
            <i class="fas fa-wallet"></i> Withdrawals
        </a>
        
        <div class="section-header">Network</div>
        <a href="telegram_tasks.php" class="<?= ($current_page == 'telegram_tasks.php') ? 'active' : '' ?>">
            <i class="fab fa-telegram-plane"></i> Telegram
        </a>
        <a href="monitag_settings.php" class="<?= ($current_page == 'monitag_settings.php') ? 'active' : '' ?>">
            <i class="fas fa-ad"></i> Ad Networks
        </a>
        <a href="webvisit_admin.php" class="<?= ($current_page == 'webvisit_admin.php') ? 'active' : '' ?>">
            <i class="fas fa-globe"></i> Web Visits
        </a>
       
        <div class="section-header">Operations</div>
        <a href="notifications.php" class="<?= ($current_page == 'notifications.php') ? 'active' : '' ?>">
            <i class="fas fa-bell"></i> Broadcast
        </a>
        <a href="settings.php" class="<?= ($current_page == 'settings.php') ? 'active' : '' ?>">
            <i class="fas fa-cog"></i> Settings
        </a>
    </div>

    <div id="main" class="content">
        <div class="top-bar">
            <button class="menu-toggle" onclick="toggleNav()">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="user-menu">
                <span class="user-info">
                    Admin: <strong><?= htmlspecialchars($_SESSION['admin_username']); ?></strong>
                </span>
                <a href="logout.php" class="logout-link">
                    <i class="fas fa-sign-out-alt"></i> Disconnect
                </a>
            </div>
        </div>
        
        <div class="main-content">
            <script>
                function toggleNav() {
                    document.getElementById("mySidenav").classList.toggle('open');
                    document.getElementById("overlay").classList.toggle('active');
                }
            </script>