<?php
header('Content-Type: application/json');

require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

// যদি ডাটাবেস সংযোগ ব্যর্থ হয়, তাহলে ত্রুটি দেখিয়ে বন্ধ করা হবে।
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'ডাটাবেস সংযোগ ব্যর্থ হয়েছে।']);
    exit;
}

// === cURL ব্যবহার করে নিরাপদ নোটিফিকেশন ফাংশন ===
// এই ফাংশনটি সফলভাবে ব্যালেন্স আপডেট হওয়ার পর ব্যবহারকারীকে নোটিফিকেশন পাঠাতে সাহায্য করবে।
function sendTelegramNotificationWithCurl($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) {
        return false;
    }
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    $post_fields = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_POSTFIELDS => http_build_query($post_fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

// === ইনপুট ডেটা পড়া ===
// এখানে JSON ডেটা এবং $_POST ডেটা উভয়ই চেক করা হচ্ছে।
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// যদি JSON ডেটা না থাকে, তাহলে $_POST থেকে ডেটা নেওয়ার চেষ্টা করা হবে।
if (empty($data)) {
    $data = $_POST;
}

// === ডিবাগিং (Debugging) ===
// এই অংশটি আপনাকে সার্ভারে কী ডেটা আসছে তা দেখতে সাহায্য করবে।
// কাজ হয়ে গেলে এই লাইনটি সরিয়ে দিতে পারেন।
// error_log("Incoming Data: " . print_r($data, true));

$user_id = requireAuth();
$reward_amount = $data['reward'] ?? 0;

// যদি প্রয়োজনীয় ডেটা না থাকে, তাহলে ত্রুটি দেখিয়ে বন্ধ করা হবে।
if ($reward_amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'প্রয়োজনীয় ডেটা পাওয়া যায়নি।']);
    exit;
}

// === 'monitagcolor' টেবিল থেকে সেটিংস লোড করা হচ্ছে ===
$ads_limit = 10;
$stmt_settings = $conn->query("SELECT setting_value FROM `monitagcolor` WHERE setting_name = 'ads_limit'");
if ($stmt_settings && $stmt_settings->num_rows > 0) {
    $ads_limit = (int)$stmt_settings->fetch_assoc()['setting_value'];
}

// === ব্যবহারকারীর বর্তমান তথ্য আনা হচ্ছে ===
$stmt_user = $conn->prepare("SELECT total_balance, today_monetag_ads, last_monetag_ads_date FROM users WHERE chat_id = ?");
if (!$stmt_user) {
    echo json_encode(['success' => false, 'message' => 'ব্যবহারকারীর ডেটা আনতে সমস্যা হয়েছে: ' . $conn->error]);
    exit;
}
$stmt_user->bind_param('i', $user_id);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if (!$user_data) {
    echo json_encode(['success' => false, 'message' => 'ব্যবহারকারী খুঁজে পাওয়া যায়নি।']);
    exit;
}

$today_monetag_ads = $user_data['today_monetag_ads'];
$current_date = date('Y-m-d');
$last_monetag_ads_date = $user_data['last_monetag_ads_date'];

if ($last_monetag_ads_date !== $current_date) {
    $today_monetag_ads = 0;
}

// === বিজ্ঞাপনের সীমা চেক করা ===
if ($today_monetag_ads >= $ads_limit) {
    echo json_encode([
        'success' => false, 
        'message' => 'আজকের বিজ্ঞাপনের সীমা পৌঁছে গেছে।',
        'new_today_ads' => $today_monetag_ads,
        'new_total_balance' => $user_data['total_balance']
    ]);
    exit;
}

// === ব্যালেন্স এবং বিজ্ঞাপন সংখ্যা আপডেট করা ===
$new_total_balance = $user_data['total_balance'] + $reward_amount;
$new_today_ads = $today_monetag_ads + 1;

$stmt_update = $conn->prepare("UPDATE users SET total_balance = ?, today_monetag_ads = ?, last_monetag_ads_date = ? WHERE chat_id = ?");
if (!$stmt_update) {
    echo json_encode(['success' => false, 'message' => 'ডাটাবেস আপডেট করতে সমস্যা হয়েছে: ' . $conn->error]);
    exit;
}

$stmt_update->bind_param('disi', $new_total_balance, $new_today_ads, $current_date, $user_id);

if ($stmt_update->execute()) {
    $formatted_reward = number_format($reward_amount, 4);
    $notification_message = "✅ <b>Task Completed!</b>\n\nঅভিনন্দন! আপনার Monetag টাস্কটি সফলভাবে সম্পন্ন হয়েছে এবং আপনি <b>৳{$formatted_reward}</b> পেয়েছেন।";
    sendTelegramNotificationWithCurl($user_id, $notification_message);
    
    echo json_encode([
        'success' => true, 
        'message' => 'ব্যালেন্স এবং বিজ্ঞাপনের সংখ্যা সফলভাবে আপডেট হয়েছে।',
        'new_total_balance' => $new_total_balance,
        'new_today_ads' => $new_today_ads
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'ডাটাবেস আপডেট ব্যর্থ হয়েছে।']);
}

$stmt_update->close();
$conn->close();
