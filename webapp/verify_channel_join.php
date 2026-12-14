<?php
// File: verify_channel_join.php
header('Content-Type: application/json');

require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

if (!$conn) {
    echo json_encode(['is_member' => false, 'error' => 'Database connection failed.']);
    exit();
}

$user_id = requireAuth();

// Fetch bot token and channel ID from the 'home' table
$sql_home = "SELECT bot_token, channel_id FROM home LIMIT 1";
$result_home = $conn->query($sql_home);
$home_data = $result_home->fetch_assoc();

if (!$home_data || empty($home_data['bot_token']) || empty($home_data['channel_id'])) {
    echo json_encode(['is_member' => false, 'error' => 'Bot token or channel ID not found in the database.']);
    exit();
}

$bot_token = $home_data['bot_token'];
$channel_id = $home_data['channel_id'];

// Telegram API URL to check membership
$url = "https://api.telegram.org/bot" . $bot_token . "/getChatMember?chat_id=" . urlencode($channel_id) . "&user_id=" . urlencode($user_id);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);
$is_member = false;

if (isset($data['ok']) && $data['ok']) {
    $status = $data['result']['status'];
    // Check if the user is a member, creator, or administrator
    if ($status === 'member' || $status === 'creator' || $status === 'administrator') {
        $is_member = true;
    }
}

echo json_encode(['is_member' => $is_member]);
$conn->close();