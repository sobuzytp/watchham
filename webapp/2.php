<?php
session_start();
// English comments and variable names used.

// Page Constants
define('IS_VALID_PAGE', true);
$page_title = 'Ad Task';

// === Database Connection ===
require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

// Check database connection.
if (!$conn) {
    die("Error: Database connection failed. Please check the db.php file.");
}

// ==========================================================
// Load settings from database
// ==========================================================
$monetag_settings = [];
$gigapub_settings = [];

$stmt = $conn->prepare("SELECT ad_id, ad_amount, ad_limit FROM olladsid WHERE network_name = ?");

// Load MoneTag data
$network = 'monetag';
$stmt->bind_param("s", $network);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $monetag_settings = $result->fetch_assoc();
} else {
    die("Error: MoneTag settings not found in the database.");
}

// Load GigaPub data
$network = 'gigapub';
$stmt->bind_param("s", $network);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $gigapub_settings = $result->fetch_assoc();
} else {
    die("Error: GigaPub settings not found in the database.");
}
$stmt->close();

$monetag_zone_id = $monetag_settings['ad_id'];
$monetag_reward_amount = (float)$monetag_settings['ad_amount'];
$gigapub_project_id = $gigapub_settings['ad_id'];
$gigapub_reward_amount = (float)$gigapub_settings['ad_amount'];

$ads_limit = (int)$monetag_settings['ad_limit']; 
$ads_limit_gigapub = (int)$gigapub_settings['ad_limit'];


// Update 'users' table: adding columns for two ad networks.
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS total_balance DECIMAL(10, 4) NOT NULL DEFAULT 0.0000;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS today_monetag_ads INT NOT NULL DEFAULT 0;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS today_gigapub_ads INT NOT NULL DEFAULT 0;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_ad_date DATE;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS total_ads_watched INT NOT NULL DEFAULT 0;");


// ==========================================================
// User information and POST request handling
// ==========================================================

// === POST: Ad watched ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $chat_id = requireAuth();
    
    $input = json_decode(file_get_contents("php://input"), true);
    $network = $input['network'] ?? '';

    if (!$network) {
        exit(json_encode(['success' => false, 'message' => 'Network is missing.']));
    }

    $stmt_user = $conn->prepare("SELECT total_balance, today_monetag_ads, today_gigapub_ads FROM users WHERE chat_id = ?");
    $stmt_user->bind_param("i", $chat_id);
    $stmt_user->execute();
    $user_data = $stmt_user->get_result()->fetch_assoc();
    $stmt_user->close();

    if (!$user_data) {
        exit(json_encode(['success' => false, 'message' => 'User not found.']));
    }
    
    $earned_amount = 0;
    $update_query = "";

    if ($network === 'monetag') {
        if ($user_data['today_monetag_ads'] >= $ads_limit) {
            exit(json_encode(['success' => false, 'message' => 'MoneTag daily ad limit reached.']));
        }
        $earned_amount = $monetag_reward_amount;
        $update_query = "UPDATE users SET total_balance = total_balance + ?, today_monetag_ads = today_monetag_ads + 1, total_ads_watched = total_ads_watched + 1 WHERE chat_id = ?";
    } elseif ($network === 'gigapub') {
        if ($user_data['today_gigapub_ads'] >= $ads_limit_gigapub) {
            exit(json_encode(['success' => false, 'message' => 'GigaPub daily ad limit reached.']));
        }
        $earned_amount = $gigapub_reward_amount;
        $update_query = "UPDATE users SET total_balance = total_balance + ?, today_gigapub_ads = today_gigapub_ads + 1, total_ads_watched = total_ads_watched + 1 WHERE chat_id = ?";
    } else {
        exit(json_encode(['success' => false, 'message' => 'Invalid ad network.']));
    }
    
    $stmt_update = $conn->prepare($update_query);
    if (!$stmt_update) {
        exit(json_encode(['success' => false, 'message' => 'Statement preparation failed.']));
    }
    $stmt_update->bind_param("di", $earned_amount, $chat_id);

    if ($stmt_update->execute()) {
        // === New Code: Saving ad watch log ===
        $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, ?, ?)");
        if ($stmt_log) {
            $stmt_log->bind_param("isd", $chat_id, $network, $earned_amount);
            $stmt_log->execute();
            $stmt_log->close();
        }
        // === End new code ===

        $stmt_final_data = $conn->prepare("SELECT total_balance, today_monetag_ads, today_gigapub_ads FROM users WHERE chat_id = ?");
        $stmt_final_data->bind_param("i", $chat_id);
        $stmt_final_data->execute();
        $final_data = $stmt_final_data->get_result()->fetch_assoc();

        echo json_encode([
            'success' => true,
            'amount' => $earned_amount,
            'new_total_balance' => (float)$final_data['total_balance'],
            'new_today_monetag_ads' => (int)$final_data['today_monetag_ads'],
            'new_today_gigapub_ads' => (int)$final_data['today_gigapub_ads']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
    $stmt_update->close();
    exit;
}

// === GET: Show user info ===
$user_id = intval($_GET['user_id'] ?? 0);
if (!$user_id) {
    die("Error: User ID was not provided.");
}

$stmt_user = $conn->prepare("SELECT total_balance, today_monetag_ads, today_gigapub_ads, last_ad_date FROM users WHERE chat_id = ?");
if (!$stmt_user) {
    die("Statement Error: " . $conn->error);
}
$stmt_user->bind_param('i', $user_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if (!$user_data) {
    die("Error: User not found.");
}

$current_date = date('Y-m-d');
if ($user_data['last_ad_date'] !== $current_date) {
    $user_data['today_monetag_ads'] = 0;
    $user_data['today_gigapub_ads'] = 0;
    $stmt_reset = $conn->prepare("UPDATE users SET today_monetag_ads = 0, today_gigapub_ads = 0, last_ad_date = ? WHERE chat_id = ?");
    if ($stmt_reset) {
        $stmt_reset->bind_param('si', $current_date, $user_id);
        $stmt_reset->execute();
        $stmt_reset->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Watch Ads</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="//libtl.com/sdk.js" data-zone="<?php echo htmlspecialchars($monetag_zone_id); ?>" data-sdk="show_<?php echo htmlspecialchars($monetag_zone_id); ?>"></script>
    <script src="https://ad.gigapub.tech/script?id=<?= htmlspecialchars($gigapub_project_id) ?>"></script>
    <style>
        :root {
            --bg-dark: #100b41;
            --secondary-bg: #2d1066;
            --accent-pink: #d946ef;
            --accent-purple: #8b5cf6;
            --text-light: #fff;
            --text-gray: #a9a9a9;
            --gradient-1: linear-gradient(90deg, var(--accent-pink), var(--accent-purple));
            --completed-color: #00ffaa;
            --completed-bg: rgba(0, 255, 170, 0.1);
            --button-bg: #3e1b7a;
        }

        body {
            background: linear-gradient(to bottom, var(--bg-dark), var(--secondary-bg));
            font-family: 'Poppins', sans-serif;
            color: var(--text-light);
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            text-align: center;
        }

        .container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
            box-sizing: border-box;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(45, 16, 102, 0.4);
            border-radius: 20px;
            backdrop-filter: blur(5px);
            padding: 10px 15px;
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 20px;
        }

        .back-button {
            font-size: 1.5em; 
            color: var(--text-light); 
            background: none; 
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info .balance { 
            font-size: 1em; 
            color: var(--completed-color); 
            font-weight: 600;
        }

        .card {
            background: var(--secondary-bg);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .header-text {
            font-size: 1.4em;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-light);
        }

        .question-text {
            font-size: 1.1em;
            color: var(--text-gray);
            line-height: 1.5;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .next-button {
            background-color: var(--button-bg);
            color: var(--text-light);
            border: none;
            border-radius: 12px;
            padding: 15px 30px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }
        .next-button:hover {
            opacity: 0.8;
        }
        .next-button:disabled {
            background-color: #666;
            cursor: not-allowed;
            color: #bbb;
        }

        .toast {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--completed-color);
            color: var(--bg-dark);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            display: none;
            z-index: 1000;
        }
    </style>
    <script src="assets/auth-client.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="index.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="back-button">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="user-info">
                <div>
                    <div class="balance">Balance: <span id="total-balance"><?php echo number_format((float)$user_data['total_balance'], 4); ?></span> BDT</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div id="header-counter" class="header-text">
                Ads Watched: <?php
                $total_ads_watched = (int)$user_data['today_monetag_ads'] + (int)$user_data['today_gigapub_ads'];
                $ads_limit_per_user = (int)$ads_limit + (int)$ads_limit_gigapub;
                echo $total_ads_watched . ' / ' . $ads_limit_per_user;
                ?>
            </div>
            <div id="question-display" class="question-text">
                Ready to watch an ad? Press NEXT.
            </div>
        </div>
        <button id="ad-button" class="next-button">NEXT</button>
    </div>
    
    <div id="toast" class="toast"></div>

    <script>
        const adsLimitMonetag = <?php echo json_encode((int)$ads_limit); ?>;
        const adsLimitGigapub = <?php echo json_encode((int)$ads_limit_gigapub); ?>;
        const adsLimitPerUser = adsLimitMonetag + adsLimitGigapub;
        
        const headerCounter = document.getElementById('header-counter');
        const questionDisplay = document.getElementById('question-display');
        const adButton = document.getElementById('ad-button');
        const toastEl = document.getElementById('toast');
        const totalBalanceEl = document.getElementById('total-balance');
        
        let todayMonetagAds = <?php echo json_encode((int)$user_data['today_monetag_ads']); ?>;
        let todayGigapubAds = <?php echo json_encode((int)$user_data['today_gigapub_ads']); ?>;
        let totalBalance = <?php echo json_encode((float)$user_data['total_balance']); ?>;
        const userId = <?php echo json_encode((int)$user_id); ?>;
        const monetagZoneId = '<?php echo htmlspecialchars($monetag_zone_id); ?>';

        function updateUI() {
            const totalWatched = todayMonetagAds + todayGigapubAds;
            headerCounter.textContent = `Ads Watched: ${totalWatched} / ${adsLimitPerUser}`;
            totalBalanceEl.textContent = totalBalance.toFixed(4);
            
            if (totalWatched >= adsLimitPerUser) {
                adButton.disabled = true;
                adButton.textContent = 'Daily ad limit reached';
                questionDisplay.textContent = 'You have reached your daily ad limit. Please try again tomorrow.';
            } else {
                adButton.disabled = false;
                adButton.textContent = 'NEXT';
            }
        }

        function showToast(msg) {
            toastEl.innerText = msg;
            toastEl.style.display = 'block';
            setTimeout(() => toastEl.style.display = 'none', 2500);
        }

        function updateBalanceOnServer(network) {
            return fetch('job1.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
                },
                body: JSON.stringify({ user_id: userId, network: network })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if(data.success) {
                    todayMonetagAds = parseInt(data.new_today_monetag_ads);
                    todayGigapubAds = parseInt(data.new_today_gigapub_ads);
                    totalBalance = parseFloat(data.new_total_balance);
                    updateUI();
                    showToast('Balance updated!');
                } else {
                    console.error('Failed to update balance:', data.message);
                    showToast('Failed to update balance');
                }
            })
            .catch(error => {
                console.error('Balance update failed:', error);
                showToast('Server communication failed.');
            })
            .finally(() => {
                adButton.disabled = false;
                updateUI();
            });
        }
        
        adButton.addEventListener('click', () => {
            if (adButton.disabled) {
                return;
            }

            adButton.disabled = true;

            const totalWatched = todayMonetagAds + todayGigapubAds;
            if (totalWatched >= adsLimitPerUser) {
                 showToast('Daily ad limit reached.');
                 adButton.disabled = true;
                 updateUI();
                 return;
            }
            
            // First show Gigapub ads, then MoneTag ads.
            if (todayGigapubAds < adsLimitGigapub && todayGigapubAds - todayMonetagAds < 2) {
                 showGigaPubAd();
            } else if (todayMonetagAds < adsLimitMonetag) {
                showMoneTagAd();
            } else if (todayGigapubAds < adsLimitGigapub) {
                // If Monetag ads are finished, show Gigapub
                showGigaPubAd();
            } else {
                showToast('Daily ad limit reached.');
                adButton.disabled = true;
                updateUI();
            }
        });

        function showMoneTagAd() {
            const adFunctionName = `show_${monetagZoneId}`;
            if (typeof window[adFunctionName] === 'function') {
                questionDisplay.textContent = 'Loading MoneTag ad...';
                window[adFunctionName]().then(() => {
                    updateBalanceOnServer('monetag');
                }).catch(error => {
                    console.error('Failed to show MoneTag ad:', error);
                    showToast('Failed to show ad.');
                    adButton.disabled = false;
                    updateUI();
                });
            } else {
                showToast(`MoneTag script (ID: ${monetagZoneId}) not found.`);
                adButton.disabled = false;
                updateUI();
            }
        }

        function showGigaPubAd() {
            if (typeof window.showGiga !== 'function') {
                showToast("GigaPub ad not loaded. Please try again in a moment.");
                adButton.disabled = false;
                return;
            }
            questionDisplay.textContent = 'Loading GigaPub ad...';
            window.showGiga().then(() => {
                updateBalanceOnServer('gigapub');
            }).catch(error => {
                console.error('Failed to show GigaPub ad:', error);
                showToast('Failed to show ad.');
                adButton.disabled = false;
                updateUI();
            });
        }
        
        document.addEventListener('DOMContentLoaded', updateUI);
    </script>
</body>
</html>