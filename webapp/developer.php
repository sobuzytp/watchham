<?php
// =================================================================
// DEVELOPER PAGE (Premium UI Integrated)
// =================================================================
require_once 'momitagu.php'; // Ensure this path is correct
session_start();
require_once '../config.php'; // Ensure this path is correct
$conn = require_once '../db.php'; // Ensure this path is correct

$chat_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$chat_id) {
    $chat_id = null;
}

// Get developer data from 'shakilvi' table
$stmt = $conn->prepare("SELECT * FROM shakilvi WHERE id = 1");
$stmt->execute();
$dev_result = $stmt->get_result();
$developer_data = $dev_result->fetch_assoc();

if (!$developer_data) {
    die("Developer data not found.");
}

$conn->close();

// Extract data from fetched row
$dev_name = htmlspecialchars($developer_data['dev_name']);
$dev_photo_url = htmlspecialchars($developer_data['dev_photo_url'] ?: 'https://i.ibb.co/6yT1W9d/default-avatar.png');
$whatsapp_url = htmlspecialchars($developer_data['whatsapp_url']);
$telegram_url = htmlspecialchars($developer_data['telegram_url']);
$phone_url = "https://t.me/altaslab"; 

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Developer Info</title>
    <!-- Premium Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: '6314a976-ce9c-45c7-bc3d-5802ccedb7b3', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        /* --- Premium CSS Variables --- */
        :root {
            --primary: #f44336;
            --secondary: #d32f2f;
            --accent: #ff0080;
            --bg-body: #eef2f3;
            --glass-bg: rgba(255, 255, 255, 0.75);
            --glass-border: rgba(255, 255, 255, 0.4);
            --text-main: #2d3436;
            --text-muted: #636e72;
            --shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: 'Outfit', sans-serif;
            /* Animated Gradient Background */
            background: linear-gradient(-45deg, #ee7752, #e73c7e, var(--primary), var(--secondary));
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 10px;
            color: var(--text-main);
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* --- App Container --- */
        .app-wrapper {
            width: 100%;
            max-width: 450px;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 30px;
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow);
            min-height: 500px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        /* --- Header --- */
        .header {
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .back-btn {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: white;
            border: none;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            color: var(--text-main);
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .page-title {
            font-size: 1.2rem;
            font-weight: 700;
        }

        /* --- Content --- */
        .content {
            padding: 10px 25px 30px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            flex: 1;
        }

        /* --- Developer Profile --- */
        .dev-avatar-wrapper {
            position: relative;
            margin-bottom: 20px;
        }

        .dev-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .code-badge {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--primary);
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            border: 3px solid white;
        }

        .dev-name {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 5px;
        }

        .dev-role {
            font-size: 0.95rem;
            color: var(--text-muted);
            margin-bottom: 30px;
            background: rgba(255,255,255,0.5);
            padding: 5px 15px;
            border-radius: 20px;
        }

        /* --- Contact Grid --- */
        .contact-grid {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* 3 items per row if space allows */
            gap: 15px;
        }

        .contact-card {
            background: white;
            padding: 20px 10px;
            border-radius: 20px;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.2s;
        }

        .contact-card:active {
            transform: scale(0.95);
        }

        .icon-box {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .contact-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-main);
        }

        /* Specific Colors */
        .whatsapp .icon-box { background: linear-gradient(135deg, #25D366, #128C7E); }
        .telegram .icon-box { background: linear-gradient(135deg, #0088cc, #005f8f); }
        .phone .icon-box { background: linear-gradient(135deg, #667eea, #764ba2); }

    </style>
    <script src="assets/auth-client.js"></script>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <div class="header">
        <a href="index.php?user_id=<?php echo $chat_id; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="page-title">Developer</div>
        <div style="width: 40px;"></div> <!-- Spacer -->
    </div>

    <div class="content">
        <div class="dev-avatar-wrapper">
            <img src="<?php echo $dev_photo_url; ?>" alt="<?php echo $dev_name; ?>" class="dev-avatar">
            <div class="code-badge"><i class="fas fa-code"></i></div>
        </div>
        
        <h2 class="dev-name"><?php echo $dev_name; ?></h2>
        <div class="dev-role">Lead Developer</div>

        <div class="contact-grid">
            <?php if (!empty($whatsapp_url)): ?>
            <a href="<?php echo $whatsapp_url; ?>" target="_blank" class="contact-card whatsapp">
                <div class="icon-box">
                    <i class="fab fa-whatsapp"></i>
                </div>
                <span class="contact-label">WhatsApp</span>
            </a>
            <?php endif; ?>

            <?php if (!empty($telegram_url)): ?>
            <a href="<?php echo $telegram_url; ?>" target="_blank" class="contact-card telegram">
                <div class="icon-box">
                    <i class="fab fa-telegram-plane"></i>
                </div>
                <span class="contact-label">Telegram</span>
            </a>
            <?php endif; ?>

            <?php if (!empty($phone_url)): ?>
            <a href="<?php echo $phone_url; ?>" class="contact-card phone">
                <div class="icon-box">
                    <i class="fas fa-phone-alt"></i>
                </div>
                <span class="contact-label">Phone</span>
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>
    
<script>
    const tg = window.Telegram.WebApp;
    tg.ready();
    tg.expand();
    // Glass theme colors
    tg.setHeaderColor('#ffffff'); 
    tg.setBackgroundColor('#ffffff');
</script>
</body>
</html>