<?php
require_once 'ads.php';
// =================================================================
// TELEGRAM SUPPORT / LINK PAGE (Premium Dark UI)
// =================================================================
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';

if (!$conn) {
    die("Database connection failed.");
}

/**
 * Sets up database by creating `tg` table if it doesn't exist.
 */
function setup_database($conn) {
    $create_table = "
    CREATE TABLE IF NOT EXISTS tg (
        id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        link VARCHAR(255) NOT NULL UNIQUE
    );
    ";
    if (!$conn->query($create_table)) {
        die("Error creating tg table: " . $conn->error);
    }

    // Check if table is empty
    $check_empty = $conn->query("SELECT COUNT(*) as count FROM tg");
    $row = $check_empty->fetch_assoc();
    if ($row['count'] == 0) {
        // If empty, insert a placeholder link.
        $default_link = "https://t.me/your_telegram_channel";
        $insert_link = $conn->prepare("INSERT INTO tg (link) VALUES (?)");
        if ($insert_link) {
            $insert_link->bind_param("s", $default_link);
            $insert_link->execute();
            $insert_link->close();
        } else {
            die("Error inserting default link: " . $conn->error);
        }
    }
}

setup_database($conn);

 $user_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$user_id) {
    $user_id = 0; 
}

// Retrieve Telegram link
 $telegram_link = '#';
 $result = $conn->query("SELECT link FROM tg LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $telegram_link = htmlspecialchars($row['link']);
}

 $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Support</title>
    
    <!-- Premium Fonts: Syne & DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    
    <!-- Telegram WebApp -->
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    
    
    
    
    
    <!-- Ad Script (Preserved) -->
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>







    <style>
        /* --- Dark Theme Variables & Setup --- */
        :root {
            --bg-dark: #0b0b14;
            --card-bg: rgba(255, 255, 255, 0.03);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-main: #ffffff;
            --text-muted: #a0a0b0;
            --accent-glow: rgba(0, 136, 204, 0.5);
            --telegram-blue: #0088cc;
            --telegram-glow: #00aaff;
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Ambient Glow Blobs */
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(60, 40, 255, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(0, 168, 255, 0.1) 0%, transparent 40%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: var(--text-main);
            overflow-x: hidden;
        }

        /* --- App Container (Dark Glass) --- */
        .app-wrapper {
            width: 100%;
            max-width: 400px;
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--card-border);
            border-radius: 32px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            min-height: 500px;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        /* --- Header --- */
        .header {
            padding: 25px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--card-border);
        }

        .back-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--card-border);
            color: var(--text-main);
            font-size: 1.1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(-3px);
        }

        .page-title {
            font-family: var(--font-heading);
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: 0.5px;
        }

        /* --- Content Area --- */
        .content {
            padding: 40px 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            flex: 1;
        }

        /* --- Support Icon --- */
        .icon-wrapper {
            position: relative;
            margin-bottom: 30px;
        }

        .support-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(0, 136, 204, 0.2), rgba(0, 168, 255, 0.1));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            color: var(--telegram-glow);
            position: relative;
            z-index: 2;
            box-shadow: 0 0 30px rgba(0, 136, 204, 0.3);
            animation: float 6s ease-in-out infinite;
        }

        /* Pulsing effect behind icon */
        .support-icon::before {
            content: '';
            position: absolute;
            top: -10px; left: -10px; right: -10px; bottom: -10px;
            border-radius: 50%;
            border: 2px solid rgba(0, 168, 255, 0.3);
            animation: pulse-ring 3s infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            100% { transform: scale(1.5); opacity: 0; }
        }

        /* --- Typography --- */
        .title {
            font-family: var(--font-heading);
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .description {
            font-family: var(--font-body);
            font-size: 0.95rem;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 40px;
            max-width: 85%;
        }

        /* --- Join Button --- */
        .join-btn {
            background: linear-gradient(90deg, #0088cc, #005f8f);
            color: white;
            border: none;
            width: 100%;
            padding: 18px;
            border-radius: 16px;
            font-family: var(--font-body);
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-decoration: none;
            box-shadow: 0 10px 25px rgba(0, 136, 204, 0.4);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .join-btn:active {
            transform: scale(0.97);
        }

        /* Button shine effect */
        .join-btn::after {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.5s;
        }

        .join-btn:hover::after {
            left: 100%;
        }

        /* --- Info List (Glass Cards) --- */
        .info-list {
            margin-top: 40px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            width: 100%;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255, 255, 255, 0.03);
            padding: 16px;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            transition: transform 0.2s;
        }

        .info-item:hover {
            background: rgba(255, 255, 255, 0.06);
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--telegram-glow);
            font-size: 1.1rem;
        }

        .info-text {
            font-family: var(--font-body);
            font-size: 0.9rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Scrollbar hide */
        ::-webkit-scrollbar { display: none; }

    </style>
    <script src="assets/auth-client.js"></script>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <!-- Header -->
    <div class="header">
        <a href="index.php?user_id=<?php echo $user_id; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="page-title">Support</div>
        <!-- Empty div to balance flex -->
        <div style="width: 44px;"></div> 
    </div>

    <div class="content">
        <!-- Pulsing Icon Wrapper -->
        <div class="icon-wrapper">
            <div class="support-icon">
                <i class="fab fa-telegram-plane"></i>
            </div>
        </div>
        
        <!-- Text Content -->
        <h2 class="title">Join Node Community</h2>
        <p class="description">
            Get 24/7 node support, pool updates, and network announcements directly in our official Telegram channel.
        </p>

        <!-- Action Button -->
        <a href="<?php echo $telegram_link; ?>" target="_blank" class="join-btn">
            <i class="fab fa-telegram"></i> Join Channel
        </a>

        <!-- Info Grid -->
        <div class="info-list">
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-clock"></i></div>
                <div class="info-text">24/7 Node Support</div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="info-text">Official & Verified</div>
            </div>
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-gift"></i></div>
                <div class="info-text">Exclusive Bonuses</div>
            </div>
        </div>
    </div>
</div>
    
<script>
    // Telegram WebApp Integration for Dark Theme
    const tg = window.Telegram.WebApp;
    if(tg) {
        tg.ready();
        tg.expand();
        // Set Telegram Header color to match our dark theme
        tg.setHeaderColor('#0b0b14'); 
        tg.setBackgroundColor('#0b0b14');
        
        // Enable Haptic Feedback
        const btn = document.querySelector('.join-btn');
        if(btn) {
            btn.addEventListener('click', () => {
                if(tg.HapticFeedback) {
                    tg.HapticFeedback.impactOccurred('medium');
                }
            });
        }
    }
</script>
<?php $active_nav = ''; $user_id = $chat_id ?? 0; include 'includes/mine_nav.php'; ?>
</body>
</html>