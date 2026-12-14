<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config.php';
$conn = require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['initData'])) {
    jsonResponse(['success' => false, 'error' => 'Invalid request'], 400);
}

$userId = validateTelegramInitData($data['initData']);

if (!$userId) {
    jsonResponse(['success' => false, 'error' => 'Invalid Telegram data'], 401);
}

$stmt = $conn->prepare("SELECT chat_id, first_name, username, total_balance, is_blocked FROM users WHERE chat_id = ?");
$userId = (string)$userId;
$stmt->bind_param('s', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    jsonResponse(['success' => false, 'error' => 'User not found'], 404);
}

if (isset($user['is_blocked']) && $user['is_blocked'] == 1) {
    jsonResponse(['success' => false, 'error' => 'Your account has been blocked. Please contact admin.'], 403);
}

$token = generateJwtToken($userId, 24);

jsonResponse([
    'success' => true,
    'token' => $token,
    'user_id' => $userId,
    'user' => [
        'id' => $user['chat_id'],
        'first_name' => $user['first_name'],
        'username' => $user['username'],
        'balance' => $user['total_balance']
    ],
    'expires_in' => 86400
]);
?>
