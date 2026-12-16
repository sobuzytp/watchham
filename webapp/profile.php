<?php
// =================================================================
// PROFILE PAGE (Dark Premium UI)
// =================================================================
require_once 'momitagu.php';
session_start();
session_write_close();
require_once '../config.php';
 $conn = require_once '../db.php';

// Check database connection.
if (!$conn) {
    die("Error: Database connection failed.");
}

// --- Page display logic ---
 $chat_id = intval($_GET['user_id'] ?? 0);

// --- Fetch Currency from 'LN' Table ---
 $currency = 'BDT'; 
 $stmt_currency = $conn->prepare("SELECT currency FROM LN LIMIT 1");
if ($stmt_currency) {
    $stmt_currency->execute();
    $result_currency = $stmt_currency->get_result();
    if ($result_currency && $row_currency = $result_currency->fetch_assoc()) {
        $currency = htmlspecialchars($row_currency['currency']);
    }
    $stmt_currency->close();
}

 $stmt_user = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
 $stmt_user->bind_param('i', $chat_id);
 $stmt_user->execute();
 $user = $stmt_user->get_result()->fetch_assoc();
if (!$user) {
    die("Miner profile not found.");
}
 $stmt_user->close();
 $conn->close();

 $first_name = htmlspecialchars($user['first_name'] ?? 'User');
 $username = htmlspecialchars($user['username'] ?? 'username');
 $profile_photo_url = htmlspecialchars($user['profile_photo_url'] ?? 'https://i.ibb.co/6bs2wVq/images.png');
 $total_balance = number_format($user['total_balance'] ?? 0, 2);
 $user_id_display = htmlspecialchars($user['user_id'] ?? 'N/A');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>User Profile</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    
    
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    
    
    
    <script src="assets/auth-client.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        /* --- Dark Theme Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-card-hover: rgba(255, 255, 255, 0.07);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #ffffff;
            --text-secondary: #9ca3af;
            --accent-color: #f44336;
            --accent-gradient: linear-gradient(135deg, #f44336, #d32f2f);
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Ambient Glow Blobs */
            background-image: 
                radial-gradient(circle at 0% 0%, rgba(244, 67, 54, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 100% 100%, rgba(79, 70, 229, 0.15) 0%, transparent 40%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center; /* Center vertically */
            padding: 20px;
            color: var(--text-primary);
        }

        /* --- App Container --- */
        .app-wrapper {
            width: 100%;
            max-width: 450px;
            background: rgba(11, 11, 20, 0.5); /* Semi-transparent wrapper */
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 30px;
            min-height: auto;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
            padding-bottom: 20px;
        }

        /* --- Header --- */
        .header {
            padding: 25px 25px 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .back-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:active { transform: scale(0.95); background: rgba(255,255,255,0.1); }

        .header-title {
            font-family: var(--font-heading);
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-right: auto;
            margin-left: 15px;
        }

        /* --- Profile Section --- */
        .profile-section {
            text-align: center;
            padding: 20px 25px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .avatar-container {
            position: relative;
            margin-bottom: 20px;
        }

        /* Glow effect behind avatar */
        .avatar-glow {
            position: absolute;
            top: -10px; left: -10px; right: -10px; bottom: -10px;
            background: var(--accent-gradient);
            border-radius: 50%;
            opacity: 0.3;
            filter: blur(15px);
            z-index: 0;
        }

        .profile-img {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--bg-dark);
            position: relative;
            z-index: 1;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        .verified-badge {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: #10b981;
            color: white;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            border: 3px solid var(--bg-dark);
            z-index: 2;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
        }

        .user-name {
            font-family: var(--font-heading);
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .user-username {
            font-size: 0.95rem;
            color: var(--text-secondary);
            margin-bottom: 25px;
            background: rgba(255,255,255,0.05);
            padding: 4px 12px;
            border-radius: 20px;
        }

        /* --- Stats / Info Cards --- */
        .stats-container {
            padding: 0 25px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.2s ease;
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
            transform: translateY(10px);
        }

        .stat-card:active { transform: scale(0.98); background: var(--bg-card-hover); }

        @keyframes fadeInUp {
            to { opacity: 1; transform: translateY(0); }
        }

        /* Staggered Animations */
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .stat-icon.wallet {
            background: var(--accent-gradient);
            box-shadow: 0 5px 15px rgba(244, 67, 54, 0.3);
        }

        .stat-icon.id {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon.chat {
            background: linear-gradient(135deg, #36d1dc, #5b86e5);
        }

        .stat-icon.energy {
            background: linear-gradient(135deg, #f1c40f, #f39c12);
        }

        .stat-details {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-top: 2px;
        }

        .stat-value.balance {
            color: #f44336;
            text-shadow: 0 0 15px rgba(244, 67, 54, 0.3);
        }

    </style>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <div class="header">
        <a href="index.php?user_id=<?php echo $chat_id; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="header-title">My Profile</div>
        <!-- Right placeholder -->
        <div style="width: 44px;"></div>
    </div>

    <div class="profile-section">
        <div class="avatar-container">
            <div class="avatar-glow"></div>
            <img src="<?php echo $profile_photo_url; ?>" alt="Profile" class="profile-img">
            <div class="verified-badge"><i class="fa-solid fa-check"></i></div>
        </div>
        <h1 class="user-name"><?php echo $first_name; ?></h1>
        <p class="user-username">@<?php echo $username; ?></p>
    </div>

    <div class="stats-container">
        <!-- Balance -->
        <div class="stat-card">
            <div class="stat-icon wallet">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="stat-details">
                <div class="stat-label">Total Balance</div>
                <div class="stat-value balance"><?php echo $total_balance . ' ' . $currency; ?></div>
            </div>
        </div>

        <!-- User ID -->
        <div class="stat-card">
            <div class="stat-icon id">
                <i class="fas fa-fingerprint"></i>
            </div>
            <div class="stat-details">
                <div class="stat-label">User ID</div>
                <div class="stat-value"><?php echo $user_id_display; ?></div>
            </div>
        </div>

        <!-- Chat ID -->
        <div class="stat-card">
            <div class="stat-icon chat">
                <i class="fas fa-id-card"></i>
            </div>
            <div class="stat-details">
                <div class="stat-label">Chat ID</div>
                <div class="stat-value"><?php echo $chat_id; ?></div>
            </div>
        </div>

        <!-- Energy/Status -->
        <div class="stat-card">
            <div class="stat-icon energy">
                <i class="fas fa-bolt"></i>
            </div>
            <div class="stat-details">
                <div class="stat-label">Status</div>
                <div class="stat-value" style="color: #f39c12;">Active</div>
            </div>
        </div>
    </div>
</div>
    
<script>
    const tg = window.Telegram.WebApp;
    if(tg) {
        tg.ready();
        tg.expand();
        // Dark Theme Match
        tg.setHeaderColor('#0b0b14'); 
        tg.setBackgroundColor('#0b0b14');
    }
</script>
</body>
</html>