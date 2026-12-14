<?php
// =================================================================
// GIGAPUB POSTBACK CALLBACK HANDLER (FIXED)
// =================================================================
require_once '../config.php';
$conn = require_once '../db.php';

function sendTelegramNotification($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return;
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage?chat_id={$chat_id}&text=".urlencode($message)."&parse_mode=HTML";
    @file_get_contents($url);
}

$user_id        = $_GET['user_id']        ?? null;
$transaction_id = $_GET['transaction_id'] ?? null;
$offer_id       = $_GET['offer_id']       ?? null;

// Security hash verification
$project_id_res = $conn->query("SELECT ad_id FROM ad_settings_gigapub LIMIT 1");
$project_id_from_db = $project_id_res ? $project_id_res->fetch_assoc()['ad_id'] : '';
$hash           = $_GET['hash'] ?? null;
$expected_hash  = md5($transaction_id . $project_id_from_db);

if ($hash !== $expected_hash) {
    http_response_code(400);
    echo "NOK";
    exit();
}

if ($user_id && $transaction_id && $offer_id) {

    // GigaPub settings থেকে reward আনো
    $settings_res = $conn->query("SELECT reward_amount, daily_limit FROM ad_settings_gigapub WHERE status='on' LIMIT 1");
    if (!$settings_res || $settings_res->num_rows === 0) {
        http_response_code(403);
        echo "NOK";
        exit();
    }
    $settings          = $settings_res->fetch_assoc();
    $reward_per_task   = (float)$settings['reward_amount'];
    $daily_limit       = (int)$settings['daily_limit'];

    // User এর current today count check করো
    $user_res = $conn->prepare("SELECT today_gigapub_ads, last_ad_date FROM users WHERE chat_id = ?");
    $user_res->bind_param('s', $user_id);
    $user_res->execute();
    $user_data = $user_res->get_result()->fetch_assoc();
    $user_res->close();

    if (!$user_data) {
        http_response_code(404);
        echo "NOK";
        exit();
    }

    // Daily reset check
    $today             = date('Y-m-d');
    $today_gigapub_ads = $user_data['today_gigapub_ads'];
    if ($user_data['last_ad_date'] !== $today) {
        $today_gigapub_ads = 0;
    }

    // Daily limit check
    if ($daily_limit > 0 && $today_gigapub_ads >= $daily_limit) {
        http_response_code(200);
        echo "OK"; // Gigapub কে OK দাও কিন্তু reward দিও না
        exit();
    }

    // Balance + today_gigapub_ads একসাথে update করো
    $stmt = $conn->prepare("
        UPDATE users 
        SET total_balance      = total_balance + ?,
            total_ads_watched  = total_ads_watched + 1,
            today_gigapub_ads  = today_gigapub_ads + 1,
            last_ad_date       = ?
        WHERE chat_id = ?
    ");
    $stmt->bind_param('dss', $reward_per_task, $today, $user_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Log করো
        $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, 'gigapub_postback', ?)");
        $stmt_log->bind_param("sd", $user_id, $reward_per_task);
        $stmt_log->execute();

        $message = "🎉 GigaPub Ad Reward!\n\nYou earned {$reward_per_task} BDT from a GigaPub ad.";
        sendTelegramNotification($user_id, $message);

        http_response_code(200);
        echo "OK";
    } else {
        http_response_code(500);
        echo "NOK";
    }
} else {
    http_response_code(400);
    echo "NOK";
}

$conn->close();
?>