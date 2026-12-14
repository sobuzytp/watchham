<?php
/**
 * broadcast_batch.php — Root-এ রাখো (config.php এর পাশে)
 * AJAX endpoint: প্রতিবার ছোট batch পাঠায়, result JSON-এ return করে
 */

// Security: শুধু same-site AJAX থেকে
if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    http_response_code(403); exit('Direct access not allowed');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$offset     = max(0, intval($_POST['offset'] ?? 0));
$batch_size = 20; // প্রতিবার 20 জন
$photo_path = $_POST['photo_path'] ?? '';
$caption    = $_POST['caption']    ?? '';

if (empty($photo_path) || empty($caption) || !file_exists($photo_path)) {
    echo json_encode(['error' => 'Invalid params or photo not found: ' . $photo_path]);
    exit;
}

// ---- Telegram sender (3 method try) ----
function sendTgPhoto($token, $chatId, $photoPath, $caption) {
    $url    = "https://api.telegram.org/bot{$token}/sendPhoto";
    $cFile  = function_exists('curl_file_create') ? curl_file_create($photoPath) : '@'.realpath($photoPath);
    $fields = ['chat_id' => $chatId, 'photo' => $cFile, 'caption' => $caption, 'parse_mode' => 'HTML'];

    $base = [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => 1,
        CURLOPT_POSTFIELDS     => $fields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ];

    $methods = [
        $base,
        $base + [CURLOPT_DNS_SERVERS => '8.8.8.8'],
        $base + [CURLOPT_RESOLVE => ['api.telegram.org:443:149.154.167.220']],
        $base + [CURLOPT_RESOLVE => ['api.telegram.org:443:91.108.56.180']],
    ];

    foreach ($methods as $opts) {
        $ch  = curl_init();
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        $err = curl_errno($ch);
        $errMsg = curl_error($ch);
        curl_close($ch);

        if (!$err && $res) {
            $data = json_decode($res, true);
            if (!empty($data)) return $data; // ok বা error_code সহ return
        }
    }

    return ['ok' => false, 'error_code' => -1, 'description' => "cURL failed: $errMsg"];
}

// ---- এই batch-এর users নিন ----
$sql    = "SELECT chat_id FROM users LIMIT $batch_size OFFSET $offset";
$result = $conn->query($sql);

if (!$result) {
    echo json_encode(['error' => 'DB query failed: ' . $conn->error]);
    exit;
}

$users = $result->fetch_all(MYSQLI_ASSOC);

// Batch শেষ — সব পাঠানো হয়ে গেছে
if (empty($users)) {
    // Photo cleanup
    if (file_exists($photo_path)) @unlink($photo_path);
    echo json_encode(['done' => true, 'message' => 'All users processed.']);
    exit;
}

// ---- Send করো ----
$success  = 0;
$failed   = 0;
$errors   = [];

foreach ($users as $row) {
    $chat_id  = $row['chat_id'];
    $response = sendTgPhoto(BOT_TOKEN, $chat_id, $photo_path, $caption);

    if (!empty($response['ok'])) {
        $success++;
    } else {
        $failed++;
        $err_code = $response['error_code'] ?? 0;
        $err_desc = $response['description'] ?? 'unknown';

        // Bot block করা user inactive করো
        if ($err_code == 403) {
            $conn->query("UPDATE users SET status='inactive' WHERE chat_id=" . intval($chat_id));
        }

        // First 3টা error log করো (debug-এর জন্য)
        if (count($errors) < 3) {
            $errors[] = "chat_id=$chat_id → [$err_code] $err_desc";
        }
    }

    usleep(50000); // 50ms pause
}

echo json_encode([
    'done'        => false,
    'success'     => $success,
    'failed'      => $failed,
    'batch_size'  => count($users),
    'next_offset' => $offset + count($users),
    'errors'      => $errors,
]);