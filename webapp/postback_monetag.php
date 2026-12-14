<?php
// =================================================================
// MONETAG POSTBACK CALLBACK HANDLER
// =================================================================
require_once '../config.php';
$conn = require_once '../db.php';

function sendTelegramNotification($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return;
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage?chat_id={$chat_id}&text=".urlencode($message)."&parse_mode=HTML";
    @file_get_contents($url);
}

$zone_id = $_GET['zoneid'] ?? $_POST['zoneid'] ?? null;
$user_id = $_GET['userid'] ?? $_POST['userid'] ?? null;
$amount = $_GET['amount'] ?? $_POST['amount'] ?? 0;
$campaign_id = $_GET['campaignid'] ?? $_POST['campaignid'] ?? null;
$ip = $_SERVER['REMOTE_ADDR'];

if (!$user_id || !$zone_id) {
    http_response_code(400);
    echo "NOK";
    exit;
}

$user_id = intval($user_id);

$monetag_settings = $conn->query("SELECT ad_id, reward_amount FROM ad_settings_monetag WHERE status = 'on' LIMIT 1");
if (!$monetag_settings || $monetag_settings->num_rows === 0) {
    http_response_code(403);
    echo "NOK";
    exit;
}
$settings = $monetag_settings->fetch_assoc();

if ($zone_id != $settings['ad_id']) {
    http_response_code(403);
    echo "NOK";
    exit;
}

$reward = (float)$settings['reward_amount'];

$check_log = $conn->prepare("SELECT id FROM ad_logs WHERE chat_id = ? AND network_name = 'monetag_postback' AND timestamp > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$check_log->bind_param("i", $user_id);
$check_log->execute();
if ($check_log->get_result()->num_rows > 0) {
    http_response_code(200);
    echo "OK";
    exit;
}

$stmt = $conn->prepare("UPDATE users SET total_balance = total_balance + ?, total_ads_watched = total_ads_watched + 1, today_monetag_ads = today_monetag_ads + 1 WHERE chat_id = ?");
$stmt->bind_param('di', $reward, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, 'monetag_postback', ?)");
    $stmt_log->bind_param("id", $user_id, $reward);
    $stmt_log->execute();

    $message = "✅ Monetag Ad Reward!\n\nYou earned {$reward} BDT from a Monetag ad.";
    sendTelegramNotification($user_id, $message);

    http_response_code(200);
    echo "OK";
} else {
    http_response_code(500);
    echo "NOK";
}

$conn->close();
