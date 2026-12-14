<?php
// =================================================================
// PROFILE PAGE (Fully Dynamic & Resilient - Updated & Fixed)
// =================================================================
// এরর রিপোর্টিং (শুধুমাত্র ডিবাগিং এর জন্য)
require_once 'momitagu.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../config.php';
$conn = require_once '../db.php';

// === লগআউট কার্যকারিতা (১০০% কার্যকর) ===
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    session_destroy();
    die("You have been logged out. Please close this window.");
}

// URL থেকে user_id গ্রহণ করা
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$user_id) {
    die("A valid user ID was not provided.");
}

// =================================================================
// === ডাটাবেস থেকে সকল তথ্য আনা ===
// =================================================================

// --- ব্যবহারকারীর মূল তথ্য (users টেবিল থেকে) ---
$stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if ($user_result->num_rows === 0) {
    die("User not found.");
}
$user = $user_result->fetch_assoc();
$stmt->close();

// === নতুন সংশোধিত: shakilvi টেবিল থেকে ডেভেলপারের তথ্য আনা (অনেক বেশি নিরাপদ) ===
$developer = [
    'name' => 'SHAKIL',
    'photo_url' => 'https://i.ibb.co/mCb51kG/Pics-Art-07-28-02-12-14.jpg', // একটি ডিফল্ট ছবি
    'youtube_url' => 'https://www.youtube.com/@shakilofficial3m',
    'whatsapp_url' => 'https://wa.me/8801705603248',
    'telegram_url' => 'https://t.me/shakilvai3m'
];

try {
    // টেবিল বা কলাম না থাকলেও যেন কোনো এরর না হয়
    // *** এখানে dev_photo_url কলামটি যুক্ত করা হয়েছে ***
    $dev_result = $conn->query("SELECT dev_name, dev_photo_url, youtube_url, whatsapp_url, telegram_url FROM shakilvi LIMIT 1");
    if ($dev_result && $dev_result->num_rows > 0) {
        $db_developer = $dev_result->fetch_assoc();
        // ডাটাবেস থেকে পাওয়া মান দিয়ে ডিফল্ট মান ওভাররাইট করা
        // খালি (empty) না থাকলেই শুধুমাত্র ডেটাবেসের মান ব্যবহৃত হবে
        $developer['name'] = !empty($db_developer['dev_name']) ? $db_developer['dev_name'] : $developer['name'];
        $developer['photo_url'] = !empty($db_developer['dev_photo_url']) ? $db_developer['dev_photo_url'] : $developer['photo_url'];
        $developer['youtube_url'] = !empty($db_developer['youtube_url']) ? $db_developer['youtube_url'] : $developer['youtube_url'];
        $developer['whatsapp_url'] = !empty($db_developer['whatsapp_url']) ? $db_developer['whatsapp_url'] : $developer['whatsapp_url'];
        $developer['telegram_url'] = !empty($db_developer['telegram_url']) ? $db_developer['telegram_url'] : $developer['telegram_url'];
    }
} catch (mysqli_sql_exception $e) {
    // যদি shakilvi টেবিল বা কোনো কলাম না থাকে, কোনো সমস্যা নেই।
    // ডিফল্ট মানগুলোই ব্যবহৃত হবে। কোনো এরর দেখানো হবে না।
}
// =================================================================

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>User Profile</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    
    <!-- সংশোধিত CSS কোড -->
    <style>
        :root {
            --bg-dark: #1f0a4f;
            --secondary-bg: #271253;
            --accent-pink: #d946ef;
            --accent-purple: #8b5cf6;
            --text-light: #fff;
            --text-gray: #a9a9a9;
            --gradient-1: linear-gradient(90deg, var(--accent-pink), var(--accent-purple));
            --card-bg: #2d1066;
            --link-color: #d946ef;
            --footer-bg: #fff;
            --footer-border: #e0e0e0;
            --nav-text: #6c757d;
            --nav-active-text: #007bff;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to bottom, #100b41, #2d1066);
            color: var(--text-light);
            margin: 0;
            padding: 0 15px 100px 15px; /* Added padding for footer */
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .container {
            max-width: 480px;
            margin: 0 auto;
            width: 100%;
        }
        .profile-header {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            margin-top: 20px;
            position: relative;
        }
        .profile-header img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid var(--accent-purple);
            object-fit: cover;
        }
        .profile-header .info .name {
            font-size: 1.5em;
            font-weight: 600;
        }
        .profile-header .info .title {
            font-size: 0.9em;
            color: var(--text-gray);
        }
        .logout-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            color: var(--text-light);
            text-decoration: none;
            font-size: 1.2em;
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        .logout-btn:hover {
            opacity: 1;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }
        .stat-box {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            text-align: center;
        }
        .stat-box .label {
            font-size: 0.9em;
            color: var(--text-gray);
            margin-bottom: 5px;
        }
        .stat-box .value {
            font-size: 1.5em;
            font-weight: 700;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .promo-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            margin-top: 30px;
            background: var(--card-bg);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        .developer-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--accent-purple);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        .developer-info {
            text-align: center;
        }
        .developer-name {
            font-size: 1.2em;
            font-weight: 600;
            color: var(--accent-pink);
        }
        .contact-me {
            font-size: 0.9em;
            color: var(--text-gray);
            margin-top: 5px;
        }
        .social-icons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 10px;
            font-size: 1.8em;
        }
        .social-icons a {
            text-decoration: none;
            color: var(--link-color);
            transition: transform 0.3s ease;
        }
        .social-icons a:hover {
            transform: translateY(-4px);
        }
        .social-icons .fa-youtube { color: #FF0000; }
        .social-icons .fa-whatsapp { color: #25D366; }
        .social-icons .fa-telegram-plane { color: #0088CC; }
        
        /* --- Footer Nav styles matching index.php --- */
        .bottom-nav {
            display: flex;
            justify-content: space-around;
            align-items: center;
            width: 100%;
            max-width: 400px;
            position: fixed;
            bottom: 0;
            background: rgba(45, 16, 102, 0.4);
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
    <script src="assets/auth-client.js"></script>
</head>
<body>

<div class="container">
    <div class="profile-header">
        <img src="<?php echo htmlspecialchars($user['profile_photo_url'] ?? 'assets/default_avatar.png'); ?>" alt="Profile">
        <div class="info">
            <div class="name"><?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?></div>
            <div class="title">@<?php echo htmlspecialchars($user['username'] ?? 'username'); ?></div>
        </div>
        <a href="?user_id=<?php echo $user_id; ?>&logout=1" class="logout-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>

    <div class="stats-grid">
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">টোটাল ডিপোজিট</div>
            <div class="value"><?php echo number_format($user['calculated_total_deposit'] ?? 0, 2); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">Withdraw Wallet ($)</div>
            <div class="value"><?php echo number_format($user['withdraw_wallet'] ?? 0, 2); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">টোটাল task</div>
            <div class="value"><?php echo (int)($user['calculated_total_tasks'] ?? 0); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">টোটাল রেফার</div>
            <div class="value"><?php echo (int)($user['total_referrals'] ?? 0); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">টোটাল ভিজিটিং</div>
            <div class="value"><?php echo (int)($user['total_ads_watched'] ?? 0); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">telegram task</div>
            <div class="value"><?php echo (int)($user['telegram_tasks'] ?? 0); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">total send money</div>
            <div class="value"><?php echo number_format($user['calculated_total_send_money'] ?? 0, 2); ?></div>
        </div></div>
        <div class="stat-box"><div class="stat-box-content">
            <div class="label">total balance</div>
            <div class="value">$<?php echo number_format($user['total_balance'] ?? 0, 2); ?></div>
        </div></div>
    </div>

    <div class="promo-section">
        <img src="<?php echo htmlspecialchars($developer['photo_url']); ?>" alt="Developer Photo" class="developer-photo">
        <div class="developer-info">
            <div class="developer-name">Developer <?php echo htmlspecialchars(strtoupper($developer['name'])); ?></div>
            <p class="contact-me">Contact Me?</p>
            <div class="social-icons">
                <a href="<?php echo htmlspecialchars($developer['youtube_url']); ?>" target="_blank"><i class="fab fa-youtube"></i></a>
                <a href="<?php echo htmlspecialchars($developer['whatsapp_url']); ?>" target="_blank"><i class="fab fa-whatsapp"></i></a>
                <a href="<?php echo htmlspecialchars($developer['telegram_url']); ?>" target="_blank"><i class="fab fa-telegram-plane"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- নতুন ফুটার -->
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
    <a href="friends.php?user_id=<?php echo $user_id; ?>" class="nav-item">
        <i class="fas fa-user-friends"></i>
        <span>Refer</span>
    </a>
    <a href="settings.php?user_id=<?php echo $user_id; ?>" class="nav-item active">
        <i class="fas fa-cog"></i>
        <span>Settings</span>
    </a>
</div>

<script>
    const tg = window.Telegram.WebApp;
    tg.ready();
    tg.expand();
</script>

</body>
</html>
<?php
$conn->close();
?>
