<?php
// =================================================================
// MINING SQUAD PAGE (Matching Dashboard UI)
// =================================================================
session_start();
session_write_close();
require_once '../config.php';
 $conn = require_once '../db.php';

// Get user_id from URL
 $user_id = intval($_GET['user_id'] ?? 0);

// Fetch user data
 $stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
 $stmt->bind_param('i', $user_id);
 $stmt->execute();
 $user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    die("User not found");
}

// Default mining squad texts
 $default_texts = [
    'title' => 'Build Your Mining Squad',
    'referral_code_label' => 'YOUR NODE INVITE CODE',
    'step1_title' => 'Share Node Link',
    'step1_desc' => 'Invite fellow miners using your node link.',
    'step2_title' => 'Expand Squad Hashrate',
    'step2_desc' => 'When new miners join, your squad power increases.',
    'step3_title' => '10 Squad Miners',
    'step3_desc' => 'Unlock special cluster hash milestones.',
    'step4_title' => 'Squad Commission',
    'step4_desc' => 'Receive hash bonuses from every block your squad mines.',
    'share_btn' => 'Share',
    'telegram_share_btn' => 'Share on Telegram',
    'share_text' => 'Join my Cloud Mining Squad!',
];

// Load texts from database
 $texts = $default_texts; 
 $stmt_texts = $conn->prepare("SELECT text_key, text_content FROM refer_texts");
 $stmt_texts->execute();
 $result_texts = $stmt_texts->get_result();

if ($result_texts->num_rows > 0) {
    $db_texts = [];
    while ($row = $result_texts->fetch_assoc()) {
        $db_texts[$row['text_key']] = $row['text_content'];
    }
    $texts = array_merge($default_texts, $db_texts);
}

// Load colors from database
 $color_settings = [];
 $color_query = $conn->query("SELECT setting_name, setting_value FROM refercolor");
if ($color_query && $color_query->num_rows > 0) {
    while ($row = $color_query->fetch_assoc()) {
        $color_settings[$row['setting_name']] = $row['setting_value'];
    }
}

// Fetch bot username
 $bot_username = "WatchHamBot";
 $bot_username_query = $conn->query("SELECT bot_username FROM referlink ORDER BY id DESC LIMIT 1");
if ($bot_username_query && $bot_username_query->num_rows > 0) {
    $bot_data = $bot_username_query->fetch_assoc();
    $bot_username = $bot_data['bot_username'];
}

 $referral_link = "https://t.me/{$bot_username}?start={$user['chat_id']}";
 $shareText = "{$texts['share_text']} {$referral_link}";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Mining Squad</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    
    
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js" defer></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    <style>
        :root {
            /* --- Dashboard Color Palette --- */
            --primary-color: #4A90E2;
            --secondary-color: #50E3C2;
            --accent-color: #FFD700;
            
            --bg-dark: #161922;
            --bg-card: #252836;
            --text-light: #FFFFFF;
            --text-muted: #9A9A9A;

            /* Database Color Injection */
            --bg-dark: <?= htmlspecialchars($color_settings['bg_dark'] ?? '#161922') ?>;
            --primary-purple: <?= htmlspecialchars($color_settings['primary_purple'] ?? '#4A90E2') ?>;
            --active-green: <?= htmlspecialchars($color_settings['active_green'] ?? '#37C978') ?>;
            --text-light: <?= htmlspecialchars($color_settings['text_light'] ?? '#FFFFFF') ?>;
            --text-muted: <?= htmlspecialchars($color_settings['text_muted'] ?? '#9A9A9A') ?>;
            --text-highlight: <?= htmlspecialchars($color_settings['text_highlight'] ?? '#FFC700') ?>;
            --btn-telegram: <?= htmlspecialchars($color_settings['btn_telegram'] ?? '#50E3C2') ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-light);
            background-image: 
                linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 20px 20px;
            min-height: 100vh;
            padding: 20px 20px 110px 20px; /* Bottom padding adjusted for new nav */
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        a { text-decoration: none; color: inherit; }

        /* --- Container --- */
        .container {
            width: 100%;
            max-width: 480px;
            text-align: center;
            animation: fadeIn 0.8s ease-out;
        }

        /* --- Header --- */
        .top-header {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            animation: fadeIn 0.8s ease-out;
        }

        .back-btn {
            width: 40px;
            height: 40px;
            background: var(--bg-card);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: 0.2s;
        }
        .back-btn:hover { background: rgba(255,255,255,0.1); transform: translateX(-3px); }

        /* --- Illustration --- */
        .referral-image {
            width: 70%;
            max-width: 280px;
            margin-bottom: 20px;
            filter: drop-shadow(0 10px 20px rgba(0,0,0,0.3));
        }

        .title {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .referral-code-label {
            color: var(--text-highlight);
            font-size: 13px;
            font-weight: 600;
            margin-top: 20px;
            letter-spacing: 1px;
        }

        /* --- Referral Input --- */
        .referral-link-container {
            position: relative;
            margin: 10px auto;
            max-width: 340px;
            width: 100%;
        }

        #referralLinkInput {
            width: 100%;
            background: rgba(0,0,0,0.2);
            border: 2px solid var(--bg-card);
            border-radius: 25px;
            padding: 12px 50px 12px 20px;
            font-size: 15px;
            color: var(--text-light);
            text-align: center;
            font-family: 'Poppins', sans-serif;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
            outline: none;
            box-sizing: border-box;
        }
        #referralLinkInput:focus {
            border-color: var(--primary-color);
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3), 0 0 0 4px rgba(74, 144, 226, 0.2);
        }

        .copy-button {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--bg-card);
            color: var(--text-muted);
            border: none;
            font-size: 20px;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .copy-button:hover { color: var(--text-light); background: var(--primary-color); }

        /* --- Steps List --- */
        .steps-container {
            margin-top: 35px;
            text-align: left;
            width: 100%;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        .step-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--bg-card);
            border-radius: 15px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: transform 0.2s;
        }
        .step-item:hover { transform: translateY(-3px); border-color: var(--primary-color); }

        .step-number {
            background: var(--primary-color);
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
            margin-right: 15px;
            box-shadow: 0 4px 10px rgba(74, 144, 226, 0.3);
        }

        .step-content { width: 100%; }
        
        .step-content .step-title {
            font-weight: 700;
            font-size: 16px;
            margin: 0 0 4px 0;
            color: var(--text-light);
        }
        .step-content .step-description {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0;
            line-height: 1.5;
        }

        /* --- Action Buttons --- */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 40px;
            justify-content: center;
            width: 100%;
        }

        .btn {
            flex: 1;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
        .btn:active { transform: scale(0.95); }

        .btn-share { background: linear-gradient(135deg, #4A90E2, #3a7bc5); color: white; }
        .btn-share:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(74, 144, 226, 0.4); }

        .btn-telegram { background: linear-gradient(135deg, #50E3C2, #40b0a8); color: white; }
        .btn-telegram:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(80, 227, 194, 0.4); }

        /* ── Bottom Nav ── */
        .bottom-nav {
            position: fixed; bottom: 0; left: 0; width: 100%;
            background: rgba(11,11,20,0.97);
            backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255,255,255,0.08);
            display: flex; justify-content: space-around; align-items: flex-end;
            padding: 8px 0 18px; z-index: 200;
        }
        .bnav-item {
            display: flex; flex-direction: column; align-items: center; gap: 4px;
            color: #8b9bb4; font-size: 10px; font-weight: 700;
            text-decoration: none; flex: 1; cursor: pointer; transition: color 0.2s;
        }
        .bnav-item.active, .bnav-item:active { color: #fff; }
        .bnav-icon { font-size: 20px; }
        .bnav-label { font-size: 10px; }

        .bnav-fab {
            display: flex; flex-direction: column; align-items: center; gap: 4px;
            text-decoration: none; flex: 1; margin-top: -28px;
        }
        .bnav-fab-btn {
            width: 54px; height: 54px; border-radius: 50%;
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: #fff;
            box-shadow: 0 4px 20px rgba(139,92,246,0.5);
            transition: transform 0.2s;
        }
        .bnav-fab:active .bnav-fab-btn { transform: scale(0.92); }
        .bnav-fab-label { font-size: 10px; font-weight: 700; color: #a78bfa; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

    <!-- Top Header -->
    <div class="top-header">
        <a href="index.php?user_id=<?= $user_id ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
    </div>

    <div class="container">
        <!-- Illustration -->
        <img src="R.png" alt="Invite Friends Illustration" class="referral-image">
        
        <h1 class="title"><?php echo htmlspecialchars($texts['title']); ?></h1>
        
        <p class="referral-code-label"><?php echo htmlspecialchars($texts['referral_code_label']); ?></p>

        <!-- Referral Input -->
        <div class="referral-link-container">
            <input type="text" id="referralLinkInput" value="<?php echo htmlspecialchars($referral_link); ?>" readonly>
            <button class="copy-button" onclick="copyLink()">
                <i class="far fa-copy"></i>
            </button>
        </div>
        
        <!-- Steps -->
        <div class="steps-container">
             <div class="step-item">
                <div class="step-number">1</div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step1_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step1_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-number">2</div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step2_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step2_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-number">3</div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step3_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step3_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-number">4</div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step4_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step4_desc']); ?></p>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn btn-share" onclick="shareGeneral()">
                <i class="fas fa-share-alt"></i> <?php echo htmlspecialchars($texts['share_btn']); ?>
            </button>
            <button class="btn btn-telegram" onclick="shareOnTelegram()">
                <i class="fab fa-telegram-plane"></i> <?php echo htmlspecialchars($texts['telegram_share_btn']); ?>
            </button>
        </div>
    </div>

    <!-- Bottom Navigation (Updated Style) -->
    <nav class="bottom-nav">
        <a href="index.php?user_id=<?= $user_id ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-home"></i></div>
            <div class="bnav-label">Home</div>
        </a>
        <a href="job1.php?user_id=<?= $user_id ?>" class="bnav-item active">
            <div class="bnav-icon"><i class="fas fa-play-circle"></i></div>
            <div class="bnav-label">Activities</div>
        </a>
        <a href="job1.php?user_id=<?= $user_id ?>" class="bnav-fab">
            <div class="bnav-fab-btn"><i class="fas fa-bolt"></i></div>
            <div class="bnav-fab-label">Go</div>
        </a>
        <a href="withdraw.php?user_id=<?= $user_id ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-wallet"></i></div>
            <div class="bnav-label">Redeem</div>
        </a>
        <a href="profile.php?user_id=<?= $user_id ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-user"></i></div>
            <div class="bnav-label">Profile</div>
        </a>
    </nav>

    <script>
        const tg = window.Telegram.WebApp;
        tg.ready();
        
        // Set Telegram Theme
        tg.setHeaderColor('<?= htmlspecialchars($color_settings['bg_dark'] ?? '#161922') ?>');
        tg.setBackgroundColor('<?= htmlspecialchars($color_settings['bg_dark'] ?? '#161922') ?>');

        const referralLink = document.getElementById('referralLinkInput').value;
        const shareText = `<?php echo htmlspecialchars($shareText); ?>`;

        function copyLink() {
            const input = document.getElementById('referralLinkInput');
            input.select();
            input.setSelectionRange(0, 99999);
            
            navigator.clipboard.writeText(input.value).then(() => {
                tg.showAlert('Referral link copied!');
                const btn = document.querySelector('.copy-button');
                btn.style.background = 'var(--active-green)';
                btn.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(() => {
                    btn.style.background = '';
                    btn.innerHTML = '<i class="far fa-copy"></i>';
                }, 2000);
            }).catch(err => {
                tg.showAlert('Failed to copy link.');
            });
        }

        async function shareGeneral() {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Join Cloud Mining Squad!',
                        text: shareText,
                        url: referralLink,
                    });
                } catch (error) {
                    shareOnTelegram();
                }
            } else {
                shareOnTelegram();
            }
        }
        
        function shareOnTelegram() {
            tg.openTelegramLink(`https://t.me/share/url?url=${encodeURIComponent(referralLink)}&text=${encodeURIComponent(shareText.replace(referralLink, ''))}`);
        }
    </script>
</body>
</html>
<?php
 $conn->close();
?>