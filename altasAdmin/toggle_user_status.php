<?php
require_once 'admin_init.php';
ob_start();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/../config.php'; // বট টোকেন এর জন্য

$conn = $conn_header;
$bot_token = BOT_TOKEN; // config.php থেকে

if (!isset($_SESSION['admin_logged_in'])) { /* ... সিকিউরিটি চেক ... */ }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newStatus = filter_input(INPUT_POST, 'is_active', FILTER_VALIDATE_INT);

    if ($userId !== false && ($newStatus === 0 || $newStatus === 1)) {
        $user_query = $conn->prepare("SELECT chat_id, first_name FROM users WHERE id = ?");
        $user_query->bind_param('i', $userId);
        $user_query->execute();
        $user_result = $user_query->get_result()->fetch_assoc();
        
        if ($user_result) {
            $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->bind_param('ii', $newStatus, $userId);
            if ($stmt->execute()) {
                $chat_id = $user_result['chat_id'];
                $first_name = htmlspecialchars($user_result['first_name']);
                if ($newStatus == 1) {
                    $notification_message = "✅ Hello {$first_name}, Your account has been <b>activated</b> by the admin.";
                } else {
                    $notification_message = "❌ Hello {$first_name}, Your account has been <b>deactivated</b> by the admin.";
                }
                sendTelegramNotification($chat_id, $notification_message, $bot_token);
                $response = ['status' => 'success', 'message' => 'Status updated.'];
            } else { $response = ['status' => 'error', 'message' => 'DB update failed.']; }
        } else { $response = ['status' => 'error', 'message' => 'User not found.']; }
    } else { $response = ['status' => 'error', 'message' => 'Invalid input.']; }
} else { $response = ['status' => 'error', 'message' => 'Invalid method.']; }

ob_end_clean();
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>