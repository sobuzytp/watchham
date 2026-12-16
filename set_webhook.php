<?php
// File: set_webhook.php
require_once 'config.php';
$conn = require_once 'db.php';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dir = rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');
$webhook_url = $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/bot.php';
$api_url = 'https://api.telegram.org/bot' . BOT_TOKEN . '/setWebhook?url=' . urlencode($webhook_url);

$ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
$response = @file_get_contents($api_url, false, $ctx);

// Auto-fetch bot username via getMe and store in DB & cache
$bot_username = '';
$me_resp = @file_get_contents('https://api.telegram.org/bot' . BOT_TOKEN . '/getMe', false, $ctx);
if ($me_resp) {
    $me_data = json_decode($me_resp, true);
    if (!empty($me_data['ok']) && !empty($me_data['result']['username'])) {
        $bot_username = $me_data['result']['username'];

        // Ensure referlink table exists and update bot_username automatically
        $conn->query("CREATE TABLE IF NOT EXISTS `referlink` (`id` INT AUTO_INCREMENT PRIMARY KEY, `bot_username` VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $chk = $conn->query("SELECT id FROM referlink LIMIT 1");
        if ($chk && $chk->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE referlink SET bot_username = ?");
            $stmt->bind_param('s', $bot_username);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("INSERT INTO referlink (bot_username) VALUES (?)");
            $stmt->bind_param('s', $bot_username);
            $stmt->execute();
            $stmt->close();
        }

        // Also cache in temp file for fast lookup without DB query
        @file_put_contents(sys_get_temp_dir() . '/watchham_bot_username.txt', $bot_username);
    }
}

echo "<h1>Webhook Setup Result</h1>";
echo "<p><strong>Webhook URL:</strong> " . htmlspecialchars($webhook_url) . "</p>";
echo "<p><strong>Detected Bot Username:</strong> " . ($bot_username ? '@' . htmlspecialchars($bot_username) : 'Could not detect') . "</p>";
echo "<p><strong>Telegram API Response:</strong></p>";
echo "<pre>" . htmlspecialchars((string)$response) . "</pre>";
?>
