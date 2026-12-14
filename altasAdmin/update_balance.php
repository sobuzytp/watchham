<?php
session_start();
require_once 'admin_init.php';
ob_start();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/../config.php';

$conn = $conn_header;
$bot_token = defined('BOT_TOKEN') ? BOT_TOKEN : '';

if (!isset($_SESSION['admin_logged_in'])) {
    // সিকিউরিটি চেক
}

// --- Fetch currency from LN table ---
$currency = 'SHIB'; // Default value in case the query fails
$currency_query = $conn->prepare("SELECT currency FROM LN LIMIT 1");
if ($currency_query) {
    $currency_query->execute();
    $result = $currency_query->get_result();
    if ($row = $result->fetch_assoc()) {
        $currency = htmlspecialchars($row['currency']);
    }
    $currency_query->close();
}

$response = ['status' => 'error', 'message' => 'An unknown error occurred.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $action = $_POST['action_type'] ?? 'add';

    if ($userId && is_numeric($amount) && $amount > 0) {
        $conn->begin_transaction();
        try {
            $user_query = $conn->prepare("SELECT chat_id, first_name, total_balance FROM users WHERE id = ? FOR UPDATE");
            $user_query->bind_param('i', $userId);
            $user_query->execute();
            $user_data = $user_query->get_result()->fetch_assoc();

            if ($user_data) {
                $new_balance = ($action === 'add') ? $user_data['total_balance'] + $amount : $user_data['total_balance'] - $amount;

                $stmt = $conn->prepare("UPDATE users SET total_balance = ? WHERE id = ?");
                $stmt->bind_param('di', $new_balance, $userId);
                
                if ($stmt->execute()) {
                    $conn->commit();
                    $message_text = ($action === 'add') ? "💰 Admin has added <b>" . number_format($amount, 2) . " {$currency}</b> to your account." : "⚠️ Admin has deducted <b>" . number_format($amount, 2) . " {$currency}</b> from your account.";
                    $message_text .= "\n\nYour new balance is: <b>" . number_format($new_balance, 2) . " {$currency}</b>.";
                    sendTelegramNotification($user_data['chat_id'], $message_text, $bot_token);
                    $response = ['status' => 'success', 'message' => 'Balance updated!', 'new_balance_formatted' => number_format($new_balance, 2) . ' ' . $currency];
                } else {
                    throw new Exception("Failed to update balance.");
                }
            } else {
                throw new Exception("User not found.");
            }
        } catch (Exception $e) {
            $conn->rollback();
            $response['message'] = $e->getMessage();
        }
    } else {
        $response['message'] = 'Invalid amount or user ID.';
    }
}

ob_end_clean();
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>