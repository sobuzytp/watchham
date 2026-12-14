<?php
require_once 'ads.php';
require_once 'momitagu.php';
// =================================================================
// REFER & EARN PAGE (Inspired by your design - V3)
// =================================================================
session_start();
require_once '../config.php';
$conn = require_once '../db.php';

// URL থেকে user_id গ্রহণ করা
$user_id = intval($_GET['user_id'] ?? 0);

// ডাটাবেস থেকে ব্যবহারকারীর তথ্য আনা
$stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) {
    die("ব্যবহারকারীকে খুঁজে পাওয়া যায়নি।");
}

// ডাটাবেস থেকে বটের ইউজারনেম আনা হচ্ছে
$bot_username_query = $conn->query("SELECT bot_username FROM referlink ORDER BY id DESC LIMIT 1");
if ($bot_username_query && $bot_username_query->num_rows > 0) {
    $bot_data = $bot_username_query->fetch_assoc();
    $bot_username = $bot_data['bot_username'];
} else {
    $bot_username = "default_bot_username";
}

$referral_link = "https://t.me/{$bot_username}?start={$user['chat_id']}";

// লোড অল টেক্সট ফ্রম ডাটাবেস
$default_texts = [
    'title' => 'Invite your friend',
    'referral_code_label' => 'YOUR REFERRAL CODE',
    'step1_title' => 'How to Refer?',
    'step1_desc' => 'নিচের বাটনে চাপ দিয়ে লিঙ্ক শেয়ার করতে হবে।',
    'step2_title' => 'Link Share to Get 100 Tokens',
    'step2_desc' => 'আপনার রেফার লিঙ্ক শেয়ার করার পর নতুন ব্যবহারকারী যোগ হলে আপনি 100 টোকেন পাবেন। 🏆',
    'step3_title' => '10 কাজ সম্পন্ন করে 35 টোকেন পান',
    'step3_desc' => 'যদি আপনার রেফার করা ব্যক্তি ১০ টি কাজ সম্পন্ন করে, আপনি ৩৫ টোকেন পাবেন! 💰',
    'step4_title' => '50% বোনাস শুধুমাত্র রেফার ডিপোজিটে!',
    'step4_desc' => 'যদি আপনার রেফার করা ব্যক্তি ডিপোজিট করে, আপনি পাবেন 50% বোনাস! 💸 একদম ফ্রি ইনকাম সুযোগ।',
    'share_btn' => 'Share',
    'telegram_share_btn' => 'Share on Telegram',
    'share_text' => '💰 দারুণ সুযোগ! আমার সাথে যোগ দিন এবং আয় করুন। আমার রেফারেল লিঙ্ক ব্যবহার করুন:',
];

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

$shareText = "{$texts['share_text']} {$referral_link}";

// লোড অল কালার ফ্রম ডাটাবেস
$color_settings = [];
$color_query = $conn->query("SELECT setting_name, setting_value FROM refercolor");
if ($color_query && $color_query->num_rows > 0) {
    while ($row = $color_query->fetch_assoc()) {
        $color_settings[$row['setting_name']] = $row['setting_value'];
    }
} else {
    // If no colors are found, use the default theme colors from your previous code.
    $color_settings = [
        'bg_dark' => '#100b41',
        'secondary_bg' => '#2d1066',
        'accent_pink' => '#d946ef',
        'accent_purple' => '#8b5cf6',
        'text_light' => '#fff',
        'text_gray' => '#a9a9a9',
        'footer_bg' => 'rgba(45, 16, 102, 0.4)',
    ];
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Refer & Earn</title>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script src="assets/auth-client.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <style>
        :root {
            /* DataBase থেকে ডাইনামিকভাবে লোড করা কালার */
            --bg-dark: <?= htmlspecialchars($color_settings['bg_dark'] ?? '#100b41') ?>;
            --secondary-bg: <?= htmlspecialchars($color_settings['secondary_bg'] ?? '#2d1066') ?>;
            --accent-pink: <?= htmlspecialchars($color_settings['accent_pink'] ?? '#d946ef') ?>;
            --accent-purple: <?= htmlspecialchars($color_settings['accent_purple'] ?? '#8b5cf6') ?>;
            --text-light: <?= htmlspecialchars($color_settings['text_light'] ?? '#fff') ?>;
            --text-gray: <?= htmlspecialchars($color_settings['text_gray'] ?? '#a9a9a9') ?>;
            --gradient-1: linear-gradient(90deg, var(--accent-pink), var(--accent-purple));
            --footer-bg: <?= htmlspecialchars($color_settings['footer_bg'] ?? 'rgba(45, 16, 102, 0.4)') ?>;
        }

        body {
            margin: 0;
            font-family: 'Hind Siliguri', 'Poppins', sans-serif;
            background: linear-gradient(to bottom, var(--bg-dark), var(--secondary-bg));
            color: var(--text-light);
            padding: 20px;
            padding-bottom: 90px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .container {
            width: 100%;
            max-width: 400px;
            text-align: center;
            box-sizing: border-box;
            position: relative;
            z-index: 1;
        }

        /* নতুন আইকন এবং অ্যানিমেশন স্টাইল */
        .animated-icon-container {
            width: 150px;
            height: 150px;
            margin: 0 auto 15px;
            position: relative;
        }

        .animated-icon {
            font-size: 100px;
            color: var(--text-light);
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
            animation: pulse 2s infinite ease-in-out;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(1); opacity: 0.8; }
            50% { transform: translate(-50%, -50%) scale(1.1); opacity: 1; }
            100% { transform: translate(-50%, -50%) scale(1); opacity: 0.8; }
        }
        
        .title {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 700;
            margin: 0;
        }

        .referral-code-label {
            color: var(--text-light);
            font-size: 14px;
            font-weight: 600;
            margin-top: 20px;
            letter-spacing: 1px;
        }
        
        .referral-link-container {
            position: relative;
            margin: 10px auto;
            max-width: 320px;
        }

        #referralLinkInput {
            width: 100%;
            background-color: transparent;
            border: 2px solid var(--text-gray);
            border-radius: 30px;
            padding: 12px 50px 12px 20px;
            font-size: 16px;
            color: var(--text-light);
            box-sizing: border-box;
            font-family: monospace;
            text-align: center;
        }

        .copy-button {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 20px;
            cursor: pointer;
        }

        .steps-container {
            margin-top: 30px;
            text-align: left;
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .step-item {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 15px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }

        .step-icon-container {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            justify-content: center;
            align-items: center;
            flex-shrink: 0;
            font-size: 20px;
        }
        
        .step-content {
            flex-grow: 1;
        }

        .step-content .step-title {
            font-weight: 700;
            font-size: 16px;
            margin: 0;
            color: var(--text-light);
        }

        .step-content .step-description {
            font-size: 14px;
            color: var(--text-gray);
            margin: 5px 0 0 0;
            line-height: 1.5;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            transition: opacity 0.3s;
            color: var(--text-light);
        }

        .btn:active { opacity: 0.8; }
        .btn-share { background: var(--gradient-1); }
        .btn-telegram { background: rgba(0, 174, 239, 0.8); }

        /* --- Footer Nav styles matching index.php --- */
        .bottom-nav {
            display: flex;
            justify-content: space-around;
            align-items: center;
            width: 100%;
            max-width: 400px;
            position: fixed;
            bottom: 0;
            background: var(--footer-bg);
            backdrop-filter: blur(5px);
            padding: 15px 0;
            border-top-left-radius: 30px;
            border-top-right-radius: 30px;
            box-shadow: 0 -5px 20px rgba(0, 0, 0, 0.4);
            z-index: 100;
        }
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: var(--text-light);
            font-size: 0.8em;
            text-decoration: none;
            gap: 5px;
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        .nav-item:hover {
            opacity: 1;
        }
        .nav-item i {
            font-size: 1.5em;
        }
        .nav-item.active {
            color: var(--text-light);
            font-weight: 600;
            opacity: 1;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="animated-icon-container">
             <i class="fas fa-users animated-icon"></i>
        </div>
        
        <h1 class="title"><?php echo htmlspecialchars($texts['title']); ?></h1>
        
        <p class="referral-code-label"><?php echo htmlspecialchars($texts['referral_code_label']); ?></p>

        <div class="referral-link-container">
            <input type="text" id="referralLinkInput" value="<?php echo htmlspecialchars($referral_link); ?>" readonly>
            <button class="copy-button" onclick="copyLink()">
                <i class="far fa-copy"></i>
            </button>
        </div>
        
        <div class="steps-container">
             <div class="step-item">
                <div class="step-icon-container"><i class="fas fa-share-alt"></i></div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step1_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step1_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-icon-container"><i class="fas fa-users"></i></div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step2_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step2_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-icon-container"><i class="fas fa-check-circle"></i></div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step3_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step3_desc']); ?></p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-icon-container"><i class="fas fa-dollar-sign"></i></div>
                <div class="step-content">
                    <h3 class="step-title"><?php echo htmlspecialchars($texts['step4_title']); ?></h3>
                    <p class="step-description"><?php echo htmlspecialchars($texts['step4_desc']); ?></p>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <button class="btn btn-share" onclick="shareGeneral()">
                <i class="fas fa-share-alt"></i> <?php echo htmlspecialchars($texts['share_btn']); ?>
            </button>
            <button class="btn btn-telegram" onclick="shareOnTelegram()">
                <i class="fab fa-telegram-plane"></i> <?php echo htmlspecialchars($texts['telegram_share_btn']); ?>
            </button>
        </div>

    </div>

    <div class="bottom-nav">
        <a href="index.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="wallet.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-wallet"></i>
            <span>Wallet</span>
        </a>
        <a href="tasks.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-tasks"></i>
            <span>Task</span>
        </a>
        <a href="friends.php?user_id=<?php echo $user_id; ?>" class="nav-item active">
            <i class="fas fa-user-friends"></i>
            <span>Refer</span>
        </a>
        <a href="settings.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </div>

    <script>
        const tg = window.Telegram.WebApp;
        tg.ready();
        tg.expand();
        
        tg.setHeaderColor('<?= htmlspecialchars($color_settings['bg_dark'] ?? '#100b41') ?>');
        tg.setBackgroundColor('<?= htmlspecialchars($color_settings['bg_dark'] ?? '#100b41') ?>');

        const referralLink = document.getElementById('referralLinkInput').value;
        const shareText = `<?php echo htmlspecialchars($shareText); ?>`;

        function copyLink() {
            const input = document.getElementById('referralLinkInput');
            input.select();
            input.setSelectionRange(0, 99999);
            
            navigator.clipboard.writeText(input.value).then(() => {
                tg.showAlert('Referral link copied!');
            }).catch(err => {
                tg.showAlert('Failed to copy link.');
            });
        }

        async function shareGeneral() {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Join and Earn!',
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
        
        // Ensure correct footer item is active
        const currentPath = window.location.pathname.split('/').pop();
        document.querySelectorAll('.bottom-nav .nav-item').forEach(item => {
            const itemPath = item.getAttribute('href').split('?')[0].split('/').pop();
            if (itemPath === currentPath || (currentPath === '' && itemPath === 'index.php')) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });

    </script>
</body>
</html>
<?php
$conn->close();
?>