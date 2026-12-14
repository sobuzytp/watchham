<?php
// =================================================================
// ALL-IN-ONE TELEGRAM WEB APP (Final Version with Exact Design)
// IDs, amounts, and limits are loaded from a single 'olladsid' SQL table
// =================================================================
session_start();
require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

// === Database Table Creation and Initial Data Insertion ===
// Only one table 'olladsid' will be used for all ad settings.
$conn->query("
CREATE TABLE IF NOT EXISTS `olladsid` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `network_name` VARCHAR(50) NOT NULL,
    `ad_id` VARCHAR(255) NOT NULL,
    `ad_amount` DECIMAL(10,4) NOT NULL,
    `ad_limit` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `network_name` (`network_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Insert initial data if the table is empty. No hardcoded defaults will be used in the PHP logic.
$result_check = $conn->query("SELECT COUNT(*) as count FROM `olladsid`");
if ($result_check && $result_check->num_rows > 0) {
    $row_check = $result_check->fetch_assoc();
    if ($row_check['count'] == 0) {
        $conn->query("
        INSERT INTO `olladsid` (`network_name`, `ad_id`, `ad_amount`, `ad_limit`) VALUES
        ('monetag', '9669999', 0.004, 10),
        ('gigapub', '2126', 0.008, 10)
        ");
    }
}

// === User and Site Settings Table Creation (Unchanged from your original code) ===
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS points INT NOT NULL DEFAULT 0;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS today_monetag_ads INT NOT NULL DEFAULT 0;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS today_gigapub_ads INT NOT NULL DEFAULT 0;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_ad_date DATE;");

$site_settings = [];
$stmt_settings = $conn->query("SELECT setting_name, setting_value FROM `monitagcolor`");
if ($stmt_settings) {
    while ($row = $stmt_settings->fetch_assoc()) {
        $site_settings[$row['setting_name']] = $row['setting_value'];
    }
}

// Define setting variables
$ads_limit = $site_settings['ads_limit'] ?? 10;
$body_bg_color = $site_settings['body_bg_color'] ?? '#0d1b2a';
$card_bg_color = $site_settings['card_bg_color'] ?? '#1e3a8a';
$stat_box_color = $site_settings['stat_box_color'] ?? '#1c2a4a';
$accent_color = $site_settings['accent_color'] ?? '#00aaff';
$gradient_color_1 = $site_settings['gradient_color_1'] ?? '#ffc300';
$gradient_color_2 = $site_settings['gradient_color_2'] ?? '#39ff14';
$gradient_color_3 = $site_settings['gradient_color_3'] ?? '#ff2dff';
$gradient_color_4 = $site_settings['gradient_color_4'] ?? '#00aaff';

// === Load MoneTag and GigaPub settings and limits from the 'olladsid' table ===
$monetag_zone_id = '';
$monetag_reward_amount = 0.004;
$monetag_limit = 10;
$gigapub_project_id = '';
$gigapub_reward_amount = 0.008;
$gigapub_limit = 10;

$result_ads = $conn->query("SELECT network_name, ad_id, ad_amount, ad_limit FROM `olladsid`");
if ($result_ads && $result_ads->num_rows > 0) {
    while ($row = $result_ads->fetch_assoc()) {
        if ($row['network_name'] === 'monetag') {
            $monetag_zone_id = $row['ad_id'];
            $monetag_reward_amount = (float)$row['ad_amount'];
            $monetag_limit = (int)$row['ad_limit'];
        } elseif ($row['network_name'] === 'gigapub') {
            $gigapub_project_id = $row['ad_id'];
            $gigapub_reward_amount = (float)$row['ad_amount'];
            $gigapub_limit = (int)$row['ad_limit'];
        }
    }
}

// === API Request Handling ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    // Validate JWT token for API requests
    $chat_id = requireAuth();
    $input = json_decode(file_get_contents("php://input"), true);
    $action = $input['action'] ?? '';
    
    $response = ['success' => false, 'message' => 'Invalid action.'];
    
    if (!$chat_id) {
        exit(json_encode(['success' => false, 'message' => 'User ID is missing.']));
    }
    
    $stmt_user = $conn->prepare("SELECT points, total_balance, today_monetag_ads, today_gigapub_ads FROM users WHERE chat_id = ?");
    $stmt_user->bind_param("i", $chat_id);
    $stmt_user->execute();
    $user_data_post = $stmt_user->get_result()->fetch_assoc();
    $stmt_user->close();
    
    if (!$user_data_post) {
        exit(json_encode(['success' => false, 'message' => 'User not found.']));
    }

    if ($action === 'ad_view') {
        $network = $input['network'] ?? '';
        
        if (!$network) {
            exit(json_encode(['success' => false, 'message' => 'Network is missing.']));
        }

        $earned_amount = 0;
        $update_query = "";
        
        if ($network === 'monetag') {
            if ($user_data_post['today_monetag_ads'] >= $monetag_limit) {
                exit(json_encode(['success' => false, 'message' => 'MoneTag daily ad limit reached.']));
            }
            $earned_amount = $monetag_reward_amount;
            $update_query = "UPDATE users SET total_balance = total_balance + ?, today_monetag_ads = today_monetag_ads + 1 WHERE chat_id = ?";
        } elseif ($network === 'gigapub') {
            if ($user_data_post['today_gigapub_ads'] >= $gigapub_limit) {
                exit(json_encode(['success' => false, 'message' => 'GigaPub daily ad limit reached.']));
            }
            $earned_amount = $gigapub_reward_amount;
            $update_query = "UPDATE users SET total_balance = total_balance + ?, today_gigapub_ads = today_gigapub_ads + 1 WHERE chat_id = ?";
        } else {
            exit(json_encode(['success' => false, 'message' => 'Invalid ad network.']));
        }
        
        $stmt_update = $conn->prepare($update_query);
        if (!$stmt_update) {
            exit(json_encode(['success' => false, 'message' => 'Statement preparation failed.']));
        }
        $stmt_update->bind_param("di", $earned_amount, $chat_id);
        
        if ($stmt_update->execute()) {
            $stmt_final_data = $conn->prepare("SELECT total_balance, today_monetag_ads, today_gigapub_ads FROM users WHERE chat_id = ?");
            $stmt_final_data->bind_param("i", $chat_id);
            $stmt_final_data->execute();
            $final_data = $stmt_final_data->get_result()->fetch_assoc();
            
            echo json_encode([
                'success' => true,
                'amount' => $earned_amount,
                'new_total_balance' => $final_data['total_balance'],
                'new_today_monetag_ads' => $final_data['today_monetag_ads'],
                'new_today_gigapub_ads' => $final_data['today_gigapub_ads']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed.']);
        }
        $stmt_update->close();
    } elseif ($action === 'tap_point') {
        $update_query = "UPDATE users SET points = points + 1 WHERE chat_id = ?";
        $stmt_update = $conn->prepare($update_query);
        if (!$stmt_update) {
            exit(json_encode(['success' => false, 'message' => 'Statement preparation failed.']));
        }
        $stmt_update->bind_param("i", $chat_id);
        
        if ($stmt_update->execute()) {
             $stmt_final_data = $conn->prepare("SELECT points FROM users WHERE chat_id = ?");
            $stmt_final_data->bind_param("i", $chat_id);
            $stmt_final_data->execute();
            $final_data = $stmt_final_data->get_result()->fetch_assoc();
            
            echo json_encode([
                'success' => true,
                'new_points' => $final_data['points']
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed.']);
        }
        $stmt_update->close();
    }
    
    $conn->close();
    exit();
}

// --- Main Web App Section ---
$user_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$user_id) die("সঠিক ব্যবহারকারী আইডি পাওয়া যায়নি।");

$stmt = $conn->prepare("SELECT username, first_name, total_balance, points, profile_photo_url, today_monetag_ads, today_gigapub_ads, last_ad_date FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) die("ব্যবহারকারীকে খুঁজে পাওয়া যায়নি।");
$stmt->close();

$current_date = date('Y-m-d');
if ($user['last_ad_date'] !== $current_date) {
    $user['today_monetag_ads'] = 0;
    $user['today_gigapub_ads'] = 0;
    $stmt_reset = $conn->prepare("UPDATE users SET today_monetag_ads = 0, today_gigapub_ads = 0, last_ad_date = ? WHERE chat_id = ?");
    if ($stmt_reset) {
        $stmt_reset->bind_param('si', $current_date, $user_id);
        $stmt_reset->execute();
        $stmt_reset->close();
    }
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>WinterWuff</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script src="assets/auth-client.js"></script>
    <script src="//libtl.com/sdk.js" data-zone="<?php echo htmlspecialchars($monetag_zone_id); ?>" data-sdk="show_<?php echo htmlspecialchars($monetag_zone_id); ?>"></script>
    <script src="https://ad.gigapub.tech/script?id=<?= htmlspecialchars($gigapub_project_id) ?>"></script>
    <style>
        :root {
            --bg-dark: #1f0a4f;
            --secondary-bg: #271253;
            --accent-pink: #d946ef;
            --accent-purple: #8b5cf6;
            --text-light: #fff;
            --text-gray: #a9a9a9;
            --gradient-1: linear-gradient(90deg, var(--accent-pink), var(--accent-purple));
        }
        
        body {
            background: linear-gradient(to bottom, #100b41, #2d1066);
            color: var(--text-light);
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        .container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 20px;
            position: relative;
            z-index: 1;
            padding-bottom: 90px;
            text-align: center;
        }
        
        /* Snowfall effect */
        .snow {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        .snow-dot {
            position: absolute;
            background-color: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            animation: snowfall linear infinite;
        }
        @keyframes snowfall {
            to { transform: translateY(100vh); }
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 15px;
            color: #fff;
            background: rgba(45, 16, 102, 0.4);
            border-radius: 20px;
            backdrop-filter: blur(5px);
            width: 100%;
            box-sizing: border-box;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-profile .profile-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        
        .user-profile .profile-text .first-name {
            font-weight: 600;
        }
        
        .user-profile .profile-text .username {
            font-size: 0.8em;
            color: var(--text-gray);
            font-weight: 500;
        }

        .user-profile .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.5);
            object-fit: cover;
        }
        
        .balance-container {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .balance-container .balance-display {
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 1.1em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .balance-container i.fa-coins {
            color: gold;
        }

        .balance-container .add-button {
            background: var(--gradient-1);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 1.2em;
            cursor: pointer;
        }

        /* Main Game Area */
        .game-area {
            position: relative;
            width: 100%;
            padding: 20px 0;
        }
        
        /* Total Points display on top of the image */
        .main-balance-display {
            font-size: 2.5em;
            font-weight: 700;
            color: #fff;
            text-shadow: 0 0 10px rgba(255,255,255,0.5);
            margin-bottom: 20px;
            z-index: 5;
        }
        
        .main-balance-display .points-label {
            font-size: 0.4em;
            font-weight: 400;
            display: block;
        }

        .cat-container {
            position: relative;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            padding-bottom: 20px;
            margin-top: 10px;
            flex-direction: column;
        }

        .cat-image-container {
            position: relative;
            display: inline-block;
            cursor: pointer;
            z-index: 2; /* To ensure floating points appear on top */
        }

        .cat-image-main {
            width: 250px;
            height: 150px;
            object-fit: contain;
            position: relative;
            z-index: 2;
        }
        
        .coin-icon-on-image {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 3em;
            color: gold;
            text-shadow: 0 0 5px rgba(0,0,0,0.5);
            z-index: 3;
            pointer-events: none;
        }

        /* Floating points animation */
        .floating-point {
            position: absolute;
            font-size: 1.5em;
            font-weight: 700;
            color: #fff;
            pointer-events: none;
            text-shadow: 1px 1px 2px #000;
            animation: float-up 1s ease-out forwards;
            z-index: 10; /* Make sure it's on top of everything */
        }
        @keyframes float-up {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-50px);
            }
        }
        
        .upgrade-btn {
            background: linear-gradient(to right, #e81d8c, #8b5cf6);
            color: #fff;
            padding: 15px 30px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 1.2em;
            cursor: pointer;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.4);
            text-decoration: none;
            margin-top: 10px;
        }
        .upgrade-btn:disabled {
            background: #555;
            cursor: not-allowed;
        }
        
        /* Two cards side-by-side layout */
        .ads-container {
            display: flex;
            justify-content: space-between;
            gap: 15px;
        
        }
        
        .ad-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex: 1 1 45%; 
            gap: 5px;
            font-size: 1.1em;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.1);
            padding: 15px; 
            border-radius: 20px;
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            min-width: 150px;
        }

        .ad-card .points-display {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9em;
        }

        .ad-card .reward-display {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8em;
            color: #00ffaa;
            font-weight: normal;
        }
        
        .ad-limit-message {
            text-align: center;
            color: #ff5722;
            font-weight: 600;
            margin-top: 20px;
            display: none;
        }
        
        .toast { 
            position: fixed; 
            bottom: 100px;
            left: 50%; 
            transform: translateX(-50%); 
            background: #4caf50; 
            color: white; 
            padding: 10px 20px; 
            border-radius: 8px; 
            font-weight: 600; 
            display: none; 
            z-index: 1000; 
            transition: opacity 0.5s ease-in-out;
        }
        
        /* Footer Nav */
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
        
        .nav-item.active {
            color: var(--text-light);
            font-weight: 600;
            opacity: 1;
        }
    </style>
</head>
<body>
    <div class="snow"></div>

    <div class="container">
        <div class="header">
            <div class="user-profile">
                <img class="profile-pic" src="<?php echo htmlspecialchars($user['profile_photo_url'] ?: 'https://placehold.co/40x40/1e0750/ffffff?text=U'); ?>" alt="User Profile">
                <div class="profile-text">
                    <span class="first-name"><?php echo htmlspecialchars($user['first_name']); ?></span>
                    <span class="username">@<?php echo htmlspecialchars($user['username']); ?></span>
                </div>
            </div>
            <div class="balance-container">
                <span class="balance-display">
                    <i class="fas fa-coins"></i>
                    <span id="user-balance"><?php echo number_format($user['total_balance'], 0, '.', ','); ?></span>
                </span>
                <span class="add-button"><i class="fas fa-plus"></i></span>
            </div>
        </div>

        <div class="game-area">
             <div class="ads-container">
                 <div class="ad-card">
                    <span>MoneTag</span>
                    <div class="points-display">
                        <i class="fas fa-desktop"></i>
                        <span id="monetag-ads-display"><?php echo htmlspecialchars($user['today_monetag_ads']); ?> / <?php echo htmlspecialchars($monetag_limit); ?></span>
                    </div>
                    <div class="reward-display">
                        ads: $<span><?php echo number_format($monetag_reward_amount, 3); ?></span>
                    </div>
                 </div>
                 <div class="ad-card">
                    <span>GigaPub</span>
                    <div class="points-display">
                        <i class="fas fa-coins"></i>
                        <span id="gigapub-ads-display"><?php echo htmlspecialchars($user['today_gigapub_ads']); ?> / <?php echo htmlspecialchars($gigapub_limit); ?></span>
                    </div>
                    <div class="reward-display">
                        ads: $<span><?php echo number_format($gigapub_reward_amount, 3); ?></span>
                    </div>
                 </div>
             </div>
             
             <div class="main-balance-display">
                 <span class="points-label">Total Points</span>
                 <span id="main-points-display"><?php echo number_format($user['points'], 0, '.', ','); ?></span>
             </div>

             <div class="cat-container">
                 <div class="cat-image-container" id="clickable-cat">
                     <img src="1000056067-removebg-preview.png" alt="Cat" class="cat-image-main">
                 </div>
             </div>

             <button class="upgrade-btn" id="ad-button">
                 <i class="fas fa-arrow-up"></i> Task Ads
             </button>
             <div id="ad-limit-message" class="ad-limit-message" style="display:none;">
                 আজকের জন্য আপনার বিজ্ঞাপনের সীমা অতিক্রম করা হয়েছে। আবার চেষ্টা করুন কালকে।
             </div>
        </div>
    </div>
    <div id="toast" class="toast"></div>

    <div class="bottom-nav">
        <a href="index.php?user_id=<?php echo $user_id; ?>" class="nav-item active">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="wallet.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-wallet"></i>
            <span>Wallet</span>
        </a>
        <a href="friends.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-user-friends"></i>
            <span>Refer</span>
        </a>
        <a href="tasks.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-tasks"></i>
            <span>Task</span>
        </a>
        <a href="settings.php?user_id=<?php echo $user_id; ?>" class="nav-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </div>

    <script>
        // Telegram Web App API initialization
        const tg = window.Telegram.WebApp;
        tg.ready();
        tg.expand();
        tg.setHeaderColor('#1f0a4f');
        tg.setBackgroundColor('#1f0a4f');
        
        // Snowfall effect creation
        const snowContainer = document.querySelector('.snow');
        function createSnowflake() {
            const snowflake = document.createElement('div');
            snowflake.classList.add('snow-dot');
            snowflake.style.left = `${Math.random() * 100}vw`;
            snowflake.style.animationDuration = `${Math.random() * 3 + 2}s`;
            snowflake.style.animationDelay = `-${Math.random() * 2}s`;
            snowflake.style.width = `${Math.random() * 5 + 2}px`;
            snowflake.style.height = snowflake.style.width;
            snowContainer.appendChild(snowflake);
        }
        setInterval(createSnowflake, 200);

        // Clicking logic and floating points
        const clickableCat = document.getElementById('clickable-cat');
        const catContainer = document.querySelector('.cat-image-container'); 
        const userId = "<?php echo $user_id; ?>";
        const mainPointsDisplay = document.getElementById('main-points-display');
        const userBalanceDisplay = document.getElementById('user-balance');

        clickableCat.addEventListener('click', (event) => {
            const pointValue = 1; 
            
            // Create the floating point element
            const floatingPoint = document.createElement('span');
            floatingPoint.textContent = `+${pointValue}`;
            floatingPoint.classList.add('floating-point');

            // Set the position of the floating point relative to the click location on the image
            const rect = clickableCat.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;
            
            floatingPoint.style.left = `${x}px`;
            floatingPoint.style.top = `${y}px`;
            
            // Append the floating point to the image container
            catContainer.appendChild(floatingPoint);

            // Remove the element after the animation ends
            floatingPoint.addEventListener('animationend', () => {
                floatingPoint.remove();
            });

            // Send tap point to the server
            fetch('index.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
                },
                body: JSON.stringify({ user_id: userId, action: 'tap_point' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    mainPointsDisplay.textContent = parseFloat(data.new_points).toFixed(0);
                } else {
                    console.error('Failed to update tap points:', data.message);
                }
            })
            .catch(error => {
                console.error('Tap point update failed:', error);
            });
        });

        // ==========================================================
        // Ad display logic
        // ==========================================================
        
        // Select DOM elements
        const monetagAdsDisplay = document.getElementById('monetag-ads-display');
        const gigapubAdsDisplay = document.getElementById('gigapub-ads-display');
        const adButton = document.getElementById('ad-button');
        const adLimitMessageEl = document.getElementById('ad-limit-message');
        const toastEl = document.getElementById('toast');
        
        // Get values from PHP into JavaScript variables
        let currentTotalBalance = <?php echo json_encode((float)$user['total_balance']); ?>;
        let todayMonetagAds = <?php echo json_encode((int)$user['today_monetag_ads']); ?>;
        let todayGigapubAds = <?php echo json_encode((int)$user['today_gigapub_ads']); ?>;
        const monetagLimit = <?php echo json_encode((int)$monetag_limit); ?>;
        const gigapubLimit = <?php echo json_encode((int)$gigapub_limit); ?>;
        const monetagZoneId = '<?php echo htmlspecialchars($monetag_zone_id); ?>';
        const gigapubProjectId = '<?php echo htmlspecialchars($gigapub_project_id); ?>';

        // Function to update the UI
        function updateUI() {
            userBalanceDisplay.textContent = parseFloat(currentTotalBalance).toFixed(0);
            monetagAdsDisplay.textContent = `${todayMonetagAds} / ${monetagLimit}`;
            gigapubAdsDisplay.textContent = `${todayGigapubAds} / ${gigapubLimit}`;
            
            if (todayMonetagAds >= monetagLimit && todayGigapubAds >= gigapubLimit) {
                adButton.disabled = true;
                adButton.textContent = 'বিজ্ঞাপন সীমা পৌঁছেছে';
                adLimitMessageEl.style.display = 'block';
            } else {
                adButton.disabled = false;
                adButton.innerHTML = '<i class="fas fa-arrow-up"></i> Task Ads';
                adLimitMessageEl.style.display = 'none';
            }
        }

        // Function to show a toast message
        function showToast(msg) {
            toastEl.innerText = msg;
            toastEl.style.display = 'block';
            setTimeout(() => toastEl.style.display = 'none', 2500);
        }

        // Inform server to update balance
        function updateBalanceOnServer(network) {
            adButton.disabled = true;
            adButton.innerHTML = `<i class="fas fa-spinner fa-spin"></i> লোড হচ্ছে...`;
            return fetch('index.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
                },
                body: JSON.stringify({ user_id: userId, network: network, action: 'ad_view' })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    currentTotalBalance = parseFloat(data.new_total_balance);
                    // Update counts based on the server response
                    if (data.new_today_monetag_ads !== undefined) {
                       todayMonetagAds = parseInt(data.new_today_monetag_ads);
                    }
                    if (data.new_today_gigapub_ads !== undefined) {
                       todayGigapubAds = parseInt(data.new_today_gigapub_ads);
                    }
                    updateUI();
                    showToast('ব্যালেন্স আপডেট হয়েছে!');
                } else {
                    console.error('ব্যালেন্স আপডেট করতে সমস্যা হয়েছে:', data.message);
                    showToast('ব্যালেন্স আপডেট করতে সমস্যা হয়েছে');
                }
            })
            .catch(error => {
                console.error('Balance update failed:', error);
                showToast('সার্ভার যোগাযোগে সমস্যা।');
            })
            .finally(() => {
                adButton.disabled = false;
                updateUI();
            });
        }

        // Function to show MoneTag ad
        function showMoneTagAd() {
            const adFunctionName = `show_${monetagZoneId}`;
            if (typeof window[adFunctionName] === 'function') {
                window[adFunctionName]().then(() => {
                    updateBalanceOnServer('monetag');
                }).catch(error => {
                    console.error('MoneTag বিজ্ঞাপন দেখাতে সমস্যা হয়েছে:', error);
                    updateUI();
                });
            } else {
                showToast(`MoneTag স্ক্রিপ্ট (ID: ${monetagZoneId}) পাওয়া যায়নি।`);
                updateUI();
            }
        }

        // Function to show GigaPub ad
        function showGigaPubAd() {
            if (typeof window.showGiga === 'function') {
                window.showGiga(gigapubProjectId).then(() => {
                    updateBalanceOnServer('gigapub');
                }).catch(error => {
                    console.error('GigaPub বিজ্ঞাপন দেখাতে সমস্যা হয়েছে:', error);
                    updateUI();
                });
            } else {
                showToast(`GigaPub স্ক্রিপ্ট (ID: ${gigapubProjectId}) পাওয়া যায়নি।`);
                updateUI();
            }
        }

        // Button click logic to alternate ads
        let adCounter = 0;
        adButton.addEventListener('click', () => {
            if (adCounter % 2 === 0) {
                if (todayMonetagAds < monetagLimit) {
                    showMoneTagAd();
                } else if (todayGigapubAds < gigapubLimit) {
                    showGigaPubAd();
                } else {
                    showToast('আজকের জন্য সব বিজ্ঞাপন সীমা পৌঁছেছে।');
                }
            } else {
                if (todayGigapubAds < gigapubLimit) {
                    showGigaPubAd();
                } else if (todayMonetagAds < monetagLimit) {
                    showMoneTagAd();
                } else {
                    showToast('আজকের জন্য সব বিজ্ঞাপন সীমা পৌঁছেছে।');
                }
            }
            adCounter++;
        });

        updateUI();
    </script>
</body>
</html>