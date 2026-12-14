<?php
// এই ফাংশনটি config.php থেকে বট টোকেন নিয়ে টেলিগ্রামে মেসেজ পাঠাবে
function sendTelegramNotification($chat_id, $message, $bot_token) {
    if (empty($bot_token) || empty($chat_id)) {
        return false;
    }

    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML' // Bold, Italic ইত্যাদি ব্যবহারের জন্য
    ];

    $options = [
        'http' => [
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data),
            'ignore_errors' => true
        ],
    ];

    $context  = stream_context_create($options);
    @file_get_contents($url, false, $context); // @ দিয়ে এরর দমন করা হলো, কারণ আমরা শুধু মেসেজ পাঠাতে চাই

    return true; // ধরে নিচ্ছি মেসেজ চলে গেছে
}
?>