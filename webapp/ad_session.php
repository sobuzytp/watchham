<?php
header('Content-Type: application/json');
require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Method not allowed'], 405);
}

$uid = requireAuth();
if (!$uid) {
    jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
}

$conn->query("DELETE FROM ad_sessions WHERE (status = 'pending' AND created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)) OR (status = 'claimed' AND claimed_at < DATE_SUB(NOW(), INTERVAL 1 HOUR))");

$token = bin2hex(random_bytes(32));

$stmt = $conn->prepare("INSERT INTO ad_sessions (session_token, user_id) VALUES (?, ?)");
$stmt->bind_param('si', $token, $uid);

if ($stmt->execute()) {
    jsonResponse(['success' => true, 'session_token' => $token]);
} else {
    jsonResponse(['success' => false, 'error' => 'Failed to create session']);
}
