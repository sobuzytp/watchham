<?php
ob_start();
// =================================================================
// MINING VAULT PAGE (Dark Node Settlement UI)
// =================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_write_close();

require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

if (!$conn) {
    die("Error: Database connection failed.");
}

// --- cURL for Telegram notification with strict timeouts ---
function sendTelegramNotificationWithCurl($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return false;
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    $post_fields = ['chat_id' => $chat_id, 'text' => $message, 'parse_mode' => 'HTML'];
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_POSTFIELDS => http_build_query($post_fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 3,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

// --- One-time table creation guard ---
$vault_mig_flag = sys_get_temp_dir() . '/watchham_vault_migrated_v1.flag';
if (!is_file($vault_mig_flag)) {
    $sql_create_limit_table = "CREATE TABLE IF NOT EXISTS `udro_limit` (`id` int(11) NOT NULL AUTO_INCREMENT, `setting_key` varchar(255) NOT NULL, `setting_value` text NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `setting_key` (`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    if (!$conn->query($sql_create_limit_table)) die("Error creating udro_limit table: " . $conn->error);

    $sql_insert_limit = "INSERT IGNORE INTO `udro_limit` (`setting_key`, `setting_value`) VALUES ('min_withdrawal', '100')";
    if (!$conn->query($sql_insert_limit)) die("Error setting default settlement limit: " . $conn->error);

    $sql_create_history_table = "CREATE TABLE IF NOT EXISTS `udro_history` (`id` int(11) NOT NULL AUTO_INCREMENT, `user_id` bigint(20) NOT NULL, `amount` decimal(10,2) NOT NULL, `method` varchar(50) NOT NULL, `account_number` varchar(255) NOT NULL, `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending', `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    if (!$conn->query($sql_create_history_table)) die("Error creating udro_history table: " . $conn->error);

    $sql_create_payment_table = "CREATE TABLE IF NOT EXISTS `payment_methods` (`id` INT AUTO_INCREMENT PRIMARY KEY, `method_name` VARCHAR(50) NOT NULL UNIQUE, `image_url` VARCHAR(255) NOT NULL, `is_active` TINYINT(1) NOT NULL DEFAULT 1, `method_limit` DECIMAL(10,2) NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    if (!$conn->query($sql_create_payment_table)) die("Error creating payment_methods table: " . $conn->error);

    @touch($vault_mig_flag);
}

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

// --- Global Default Limit ---
$global_min_limit = 100;
$stmt_settings = $conn->prepare("SELECT setting_value FROM udro_limit WHERE setting_key = 'min_withdrawal' LIMIT 1");
if ($stmt_settings) {
    $stmt_settings->execute();
    $result_settings = $stmt_settings->get_result()->fetch_assoc();
    if ($result_settings && is_numeric($result_settings['setting_value'])) { $global_min_limit = (float)$result_settings['setting_value']; }
    $stmt_settings->close();
}

// --- Vault Transfer Request Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');

    // Authenticate via JWT Bearer token or Telegram initData
    $auth_chat_id = 0;
    $auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (empty($auth_header) && function_exists('apache_request_headers')) {
        $hdrs = apache_request_headers();
        $auth_header = $hdrs['Authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(.+)$/i', $auth_header, $m)) {
        $auth_chat_id = (int)verifyJwtToken($m[1]);
    }
    if (!$auth_chat_id && !empty($_POST['tgInitData'])) {
        $auth_chat_id = (int)validateTelegramInitData($_POST['tgInitData']);
    }

    $posted_chat_id = intval($_POST['chat_id'] ?? 0);
    if (!$auth_chat_id || ($posted_chat_id && $posted_chat_id !== $auth_chat_id)) {
        echo json_encode(['success' => false, 'message' => 'Authentication failed. Please reopen the app from Telegram.']);
        exit();
    }
    $chat_id = $auth_chat_id;

    $amount         = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $account_number = trim(strip_tags($_POST['account_number'] ?? ''));
    $method         = trim(strip_tags($_POST['method'] ?? ''));

    $response = ['success' => false, 'message' => ''];

    if (!$amount || $amount <= 0 || $account_number === '' || $method === '') {
        $response['message'] = 'Please fill all required fields with a valid amount.';
    } else {
        $current_method_limit = $global_min_limit;

        $stmt_limit = $conn->prepare("SELECT method_limit FROM payment_methods WHERE method_name = ? AND is_active = 1 LIMIT 1");
        $stmt_limit->bind_param('s', $method);
        $stmt_limit->execute();
        $res_limit = $stmt_limit->get_result()->fetch_assoc();
        $stmt_limit->close();

        if (!$res_limit) {
            $response['message'] = 'Selected settlement network is currently unavailable.';
            echo json_encode($response);
            exit();
        }

        if ($res_limit['method_limit'] > 0) {
            $current_method_limit = (float)$res_limit['method_limit'];
        }

        if ($amount < $current_method_limit) {
            $response['message'] = 'Minimum settlement for ' . htmlspecialchars($method) . ' is ' . $current_method_limit . ' ' . $currency . '.';
        } else {
            $conn->begin_transaction();
            try {
                $stmt_check = $conn->prepare("SELECT total_balance FROM users WHERE chat_id = ? FOR UPDATE");
                $stmt_check->bind_param('i', $chat_id);
                $stmt_check->execute();
                $user_balance_check = $stmt_check->get_result()->fetch_assoc();
                $current_total_balance = (float)($user_balance_check['total_balance'] ?? 0);
                $stmt_check->close();

                if ($current_total_balance >= $amount) {
                    $stmt = $conn->prepare("INSERT INTO udro_history (user_id, amount, method, account_number) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param('idss', $chat_id, $amount, $method, $account_number);
                    if (!$stmt->execute()) {
                        throw new Exception('Database insert error');
                    }
                    $stmt->close();

                    $new_balance = $current_total_balance - $amount;
                    $stmt_update = $conn->prepare("UPDATE users SET total_balance = ? WHERE chat_id = ?");
                    $stmt_update->bind_param('di', $new_balance, $chat_id);
                    if (!$stmt_update->execute()) {
                        throw new Exception('Database update error');
                    }
                    $stmt_update->close();

                    $conn->commit();

                    $response['success'] = true;
                    $response['message'] = 'Your vault settlement request has been queued successfully!';
                    $json_out = json_encode($response);

                    echo $json_out;
                    if (function_exists('fastcgi_finish_request')) {
                        fastcgi_finish_request();
                    } else {
                        @ob_flush();
                        @flush();
                    }

                    $notification_msg_success = "✅ Your vault settlement of " . number_format($amount, 2) . " " . $currency . " via " . htmlspecialchars($method) . " has been queued!";
                    @sendTelegramNotificationWithCurl($chat_id, $notification_msg_success);
                    exit();
                } else {
                    $conn->rollback();
                    $response['message'] = 'Insufficient mined balance for this settlement.';
                }
            } catch (Exception $ex) {
                $conn->rollback();
                $response['message'] = 'Database error. Please try again.';
            }
        }
    }

    echo json_encode($response);
    exit();
}

// --- Page display logic ---
$chat_id = intval($_GET['user_id'] ?? 0);
$stmt_user = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
$stmt_user->bind_param('i', $chat_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
if (!$user) die("User not found.");
$stmt_user->close();
$total_balance = $user['total_balance'] ?? 0;

// --- Fetch withdrawal history ---
$history = [];
$sql_history = "SELECT h.amount, h.method, h.status, h.created_at, h.account_number, pm.image_url FROM udro_history h LEFT JOIN payment_methods pm ON h.method = pm.method_name WHERE h.user_id = ? ORDER BY h.created_at DESC LIMIT 10";
$stmt_history = $conn->prepare($sql_history);
if ($stmt_history) {
    $stmt_history->bind_param('i', $chat_id);
    $stmt_history->execute();
    $result_history = $stmt_history->get_result();
    while ($row = $result_history->fetch_assoc()) { $history[] = $row; }
    $stmt_history->close();
}

// --- Fetch dynamic payment methods ---
$payment_methods_from_db = [];
$sql_fetch_methods = "SELECT `method_name`, `image_url`, `method_limit` FROM `payment_methods` WHERE `is_active` = 1";
$result_methods = $conn->query($sql_fetch_methods);
if ($result_methods) {
    while ($row = $result_methods->fetch_assoc()) { $payment_methods_from_db[] = $row; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Mining Vault</title>

    <!-- Telegram WebApp script -->
    <script src="https://telegram.org/js/telegram-web-app.js"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">

    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js" defer></script>
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', () => {
            try {
                if (typeof AdexiumWidget !== 'undefined') {
                    const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
                    adexiumWidget.autoMode();
                }
            } catch (e) {}
        });
    </script>

    <!-- auth-client.js manages JWT token for apiCall() -->
    <script src="assets/auth-client.js" defer></script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

    <style>
        :root {
            --bg-dark: #0b0b14;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-card-hover: rgba(255, 255, 255, 0.06);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #ffffff;
            --text-secondary: #8b8b99;
            --accent-color: #f44336;
            --accent-glow: rgba(244, 67, 54, 0.4);
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            background-image:
                radial-gradient(circle at 0% 0%, rgba(244, 67, 54, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(79, 70, 229, 0.1) 0%, transparent 50%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            padding: 20px;
            padding-bottom: 40px;
            color: var(--text-primary);
        }

        .app-wrapper {
            width: 100%;
            max-width: 450px;
            display: flex;
            flex-direction: column;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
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
            text-decoration: none;
            transition: 0.3s;
        }
        .back-btn:active { transform: scale(0.95); }

        .header-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 700;
        }

        .wallet-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border-radius: 24px;
            padding: 25px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--border-color);
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }

        .wallet-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.03), transparent);
            transform: rotate(45deg);
            pointer-events: none;
        }

        .wallet-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; }
        .chip-icon { font-size: 2.5rem; color: rgba(255,255,255,0.1); }

        .balance-label { font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .balance-amount { font-family: var(--font-heading); font-size: 2.2rem; font-weight: 700; color: #fff; text-shadow: 0 0 20px rgba(255,255,255,0.1); }
        .currency-symbol { font-size: 1.5rem; opacity: 0.8; }

        .form-section { display: flex; flex-direction: column; gap: 20px; }

        .form-group label { display: block; color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 8px; font-weight: 500; }

        .dark-input {
            width: 100%;
            background: rgba(0,0,0,0.2);
            border: 1px solid var(--border-color);
            padding: 14px 16px;
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            outline: none;
            transition: 0.3s;
        }

        .dark-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(244, 67, 54, 0.15);
            background: rgba(0,0,0,0.3);
        }

        .methods-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .method-radio { display: none; }

        .method-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 15px;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .method-card:active { transform: scale(0.98); }

        .method-radio:checked + .method-card {
            background: rgba(244, 67, 54, 0.05);
            border-color: var(--accent-color);
            box-shadow: 0 0 15px rgba(244, 67, 54, 0.1);
        }

        .method-icon { width: 40px; height: 40px; object-fit: contain; filter: drop-shadow(0 0 5px rgba(255,255,255,0.1)); }
        .method-name { font-weight: 600; font-size: 0.9rem; color: #fff; }
        .method-limit { font-size: 0.7rem; color: var(--text-secondary); }

        .btn-submit {
            width: 100%;
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 16px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(244, 67, 54, 0.3);
            transition: 0.2s;
            margin-top: 10px;
        }

        .btn-submit:disabled { background: #333; color: #666; cursor: not-allowed; box-shadow: none; }
        .btn-submit:active { transform: scale(0.98); }

        .history-title {
            font-family: var(--font-heading);
            font-size: 1.2rem;
            margin: 30px 0 15px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
        }

        .history-item {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .h-left { display: flex; align-items: center; gap: 12px; }
        .h-icon { width: 36px; height: 36px; border-radius: 8px; background: rgba(255,255,255,0.1); padding: 8px; }
        .h-info h4 { font-size: 0.9rem; color: #fff; margin-bottom: 2px; }
        .h-info span { font-size: 0.75rem; color: var(--text-secondary); }

        .h-right { text-align: right; }
        .h-amt { display: block; font-weight: 700; color: #fff; margin-bottom: 4px; }

        .status-badge {
            font-size: 0.7rem;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 600;
            text-transform: capitalize;
        }
        .status-pending  { background: rgba(251, 191, 36, 0.15); color: #fbbf24; }
        .status-approved { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .status-rejected { background: rgba(239, 68, 68, 0.15);  color: #ef4444; }
    </style>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <!-- Header -->
    <div class="header">
        <a href="index.php?user_id=<?php echo $chat_id; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="header-title">Mining Vault</div>
        <div style="width: 44px;"></div>
    </div>

    <!-- Vault Card -->
    <div class="wallet-card">
        <div class="wallet-top">
            <div>
                <div class="balance-label">Mined Token Balance</div>
                <div class="balance-amount">
                    <?php echo number_format($total_balance, 2); ?> <span class="currency-symbol"><?php echo $currency; ?></span>
                </div>
            </div>
            <div class="chip-icon"><i class="fas fa-vault"></i></div>
        </div>
    </div>

    <form id="withdrawForm">
        <div class="form-section">
            <!-- Amount -->
            <div class="form-group">
                <label>Settlement Amount</label>
                <input type="number" id="amount" name="amount" class="dark-input" placeholder="0.00" step="0.01" required>
                <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 5px;" id="minAmountText">Select settlement network</div>
            </div>

            <!-- Account -->
            <div class="form-group">
                <label>Destination Address / Account</label>
                <input type="text" id="account_number" name="account_number" class="dark-input" placeholder="Wallet Address / UID / Account" required>
            </div>

            <!-- Methods -->
            <div class="form-group">
                <label>Settlement Network</label>
                <div class="methods-grid">
                    <?php if (empty($payment_methods_from_db)): ?>
                        <div style="color:var(--text-secondary); grid-column: span 2; text-align:center; padding:10px;">No networks available.</div>
                    <?php else: ?>
                        <?php foreach ($payment_methods_from_db as $method):
                            $thisLimit = ($method['method_limit'] > 0) ? $method['method_limit'] : $global_min_limit;
                        ?>
                        <label>
                            <input type="radio" name="method" value="<?php echo htmlspecialchars($method['method_name']); ?>" data-limit="<?php echo $thisLimit; ?>" class="method-radio" required>
                            <div class="method-card">
                                <img src="<?php echo htmlspecialchars($method['image_url']); ?>" alt="" class="method-icon">
                                <span class="method-name"><?php echo htmlspecialchars($method['method_name']); ?></span>
                                <span class="method-limit">Min: <?php echo $thisLimit; ?></span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <input type="hidden" name="chat_id" value="<?php echo $chat_id; ?>">
            <button type="submit" id="submitBtn" class="btn-submit">Transfer to Vault</button>
        </div>
    </form>

    <!-- History -->
    <div class="history-title">Settlement Logs</div>
    <div>
        <?php if (!empty($history)): ?>
            <?php foreach ($history as $item): ?>
            <div class="history-item">
                <div class="h-left">
                    <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'https://placehold.co/40'); ?>" class="h-icon" alt="">
                    <div class="h-info">
                        <h4><?php echo htmlspecialchars($item['method']); ?></h4>
                        <span><?php echo date('d M, H:i', strtotime($item['created_at'])); ?></span>
                    </div>
                </div>
                <div class="h-right">
                    <span class="h-amt">-<?php echo number_format($item['amount'], 2); ?></span>
                    <span class="status-badge status-<?php echo strtolower($item['status']); ?>"><?php echo $item['status']; ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align:center; padding:20px; color:var(--text-secondary); font-size:0.9rem;">No transactions yet.</div>
        <?php endif; ?>
    </div>
</div>

<script>
    // ✅ Telegram WebApp init
    const tg = window.Telegram?.WebApp;
    if (tg) {
        tg.ready();
        tg.expand();
        tg.setHeaderColor('#0b0b14');
        tg.setBackgroundColor('#0b0b14');
    }

    // Safe alert/confirm fallback outside Telegram WebApp
    function safeAlert(msg, cb) {
        if (tg && tg.showAlert) {
            tg.showAlert(msg, cb);
        } else {
            alert(msg);
            if (cb) cb();
        }
    }

    function safeConfirm(msg, cb) {
        if (tg && tg.showConfirm) {
            tg.showConfirm(msg, cb);
        } else {
            const res = confirm(msg);
            cb(res);
        }
    }

    const withdrawForm   = document.getElementById('withdrawForm');
    const submitBtn      = document.getElementById('submitBtn');
    const minAmountText  = document.getElementById('minAmountText');
    const currency       = '<?php echo $currency; ?>';

    let currentMinWithdraw = <?php echo $global_min_limit; ?>;

    // Network selection -> update min limit text
    document.querySelectorAll('input[name="method"]').forEach(input => {
        input.addEventListener('change', function () {
            currentMinWithdraw = parseFloat(this.getAttribute('data-limit'));
            minAmountText.textContent = `Minimum settlement for ${this.value}: ${currentMinWithdraw} ${currency}`;
            minAmountText.style.color = 'var(--accent-color)';
        });
    });

    // Form submit
    withdrawForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form         = e.currentTarget;
        const amount       = parseFloat(form.amount.value);
        const totalBalance = <?php echo $total_balance; ?>;

        if (!form.querySelector('input[name="method"]:checked')) {
            safeAlert("Please select a settlement network.");
            return;
        }
        if (isNaN(amount) || amount < currentMinWithdraw) {
            safeAlert(`Minimum settlement is ${currentMinWithdraw} ${currency}.`);
            return;
        }
        if (amount > totalBalance) {
            safeAlert("Insufficient mined balance.");
            return;
        }
        if (!form.account_number.value.trim()) {
            safeAlert("Please enter destination address or account.");
            return;
        }

        const selectedMethod = form.querySelector('input[name="method"]:checked').value;

        safeConfirm(`Confirm vault transfer of ${amount} ${currency} via ${selectedMethod}?`, async (isConfirmed) => {
            if (!isConfirmed) return;

            submitBtn.disabled    = true;
            submitBtn.textContent = 'Processing...';

            try {
                const formData = new FormData(form);
                if (tg && tg.initData) {
                    formData.append('tgInitData', tg.initData);
                }

                const fetcher = window.apiCall ? window.apiCall : fetch;
                const response = await fetcher(window.location.href, {
                    method: 'POST',
                    body: formData
                });

                const text = await response.text();
                let result;
                try {
                    result = JSON.parse(text.trim());
                } catch (e) {
                    console.error('Non-JSON response:', text);
                    if (text.includes('"success":true')) {
                        safeAlert('Vault settlement queued successfully!', () => {
                            window.location.reload();
                        });
                    } else {
                        safeAlert('Request sent. Please check your settlement logs.');
                        setTimeout(() => window.location.reload(), 2000);
                    }
                    return;
                }

                if (result.success) {
                    safeAlert(result.message, () => {
                        window.location.reload();
                    });
                } else {
                    safeAlert(result.message);
                    submitBtn.disabled    = false;
                    submitBtn.textContent = 'Transfer to Vault';
                }
            } catch (error) {
                safeAlert('Network error. Please try again.');
                submitBtn.disabled    = false;
                submitBtn.textContent = 'Transfer to Vault';
            }
        });
    });
</script>
</body>
</html>