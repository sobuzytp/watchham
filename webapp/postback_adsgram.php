<?php
// =================================================================
// ADSGRAM POSTBACK CALLBACK HANDLER
// =================================================================
require_once '../config.php';
$conn = require_once '../db.php';

function sendTelegramNotification($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return;
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage?chat_id={$chat_id}&text=".urlencode($message)."&parse_mode=HTML";
    @file_get_contents($url);
}

$user_id = $_GET['user_id'] ?? $_POST['user_id'] ?? null;
$block_id = $_GET['block_id'] ?? $_POST['block_id'] ?? null;
$reward_amount = $_GET['reward'] ?? $_POST['reward'] ?? 0;

if (!$user_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing user_id']);
    exit;
}

$user_id = intval($user_id);

$adsgram_settings = $conn->query("SELECT ad_id, reward_amount FROM ad_settings_adsgram WHERE status = 'on' LIMIT 1");
if (!$adsgram_settings || $adsgram_settings->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Adsgram not active']);
    exit;
}

$reward = (float)$adsgram_settings->fetch_assoc()['reward_amount'];

$check_log = $conn->prepare("SELECT id FROM ad_logs WHERE chat_id = ? AND network_name = 'adsgram_postback' AND timestamp > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$check_log->bind_param("i", $user_id);
$check_log->execute();
if ($check_log->get_result()->num_rows > 0) {
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET total_balance = total_balance + ?, total_ads_watched = total_ads_watched + 1, today_adsgram_ads = today_adsgram_ads + 1 WHERE chat_id = ?");
$stmt->bind_param('di', $reward, $user_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, 'adsgram_postback', ?)");
    $stmt_log->bind_param("id", $user_id, $reward);
    $stmt_log->execute();

    $message = "✅ Adsgram Ad Reward!\n\nYou earned {$reward} BDT from an Adsgram ad.";
    sendTelegramNotification($user_id, $message);

    http_response_code(200);
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}

$conn->close();
