<?php
/**
 * broadcast_batch.php — Fast Parallel Telegram Broadcast Endpoint
 * Uses file_id caching + curl_multi for 15-20x faster delivery.
 */

if (empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    http_response_code(403);
    exit('Direct access not allowed');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$offset     = max(0, intval($_POST['offset'] ?? 0));
$batch_size = 25;
$photo_path = $_POST['photo_path'] ?? '';
$caption    = $_POST['caption']    ?? '';

if (empty($photo_path) || empty($caption) || !file_exists($photo_path)) {
    echo json_encode(['error' => 'Invalid params or photo not found: ' . $photo_path]);
    exit;
}

// Fetch batch users
$stmt_u = $conn->prepare("SELECT chat_id FROM users LIMIT ? OFFSET ?");
$stmt_u->bind_param("ii", $batch_size, $offset);
$stmt_u->execute();
$users = $stmt_u->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_u->close();

// All batches done
if (empty($users)) {
    $cache_file = sys_get_temp_dir() . '/bcast_fid_' . md5($photo_path) . '.txt';
    if (file_exists($cache_file)) @unlink($cache_file);
    if (file_exists($photo_path)) @unlink($photo_path);
    echo json_encode(['done' => true, 'message' => 'All users processed.']);
    exit;
}

$cache_file = sys_get_temp_dir() . '/bcast_fid_' . md5($photo_path) . '.txt';
$cached_file_id = is_file($cache_file) ? trim((string)@file_get_contents($cache_file)) : '';
$url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendPhoto";

$success = 0;
$failed  = 0;
$errors  = [];
$blocked_ids = [];

// If no file_id cached yet, upload once to the first user to obtain Telegram file_id
if ($cached_file_id === '' && !empty($users)) {
    $first_row = array_shift($users);
    $first_cid = $first_row['chat_id'];
    $cFile = function_exists('curl_file_create') ? curl_file_create($photo_path) : '@' . realpath($photo_path);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => 1,
        CURLOPT_POSTFIELDS     => ['chat_id' => $first_cid, 'photo' => $cFile, 'caption' => $caption, 'parse_mode' => 'HTML'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    $data = $res ? json_decode($res, true) : null;
    if (!empty($data['ok'])) {
        $success++;
        if (!empty($data['result']['photo'])) {
            $photos = $data['result']['photo'];
            $last_photo = end($photos);
            if (!empty($last_photo['file_id'])) {
                $cached_file_id = $last_photo['file_id'];
                @file_put_contents($cache_file, $cached_file_id);
            }
        }
    } else {
        $failed++;
        $err_code = $data['error_code'] ?? -1;
        $err_desc = $data['description'] ?? ($err ?: 'unknown');
        if ($err_code == 403) $blocked_ids[] = intval($first_cid);
        if (count($errors) < 3) $errors[] = "chat_id=$first_cid -> [$err_code] $err_desc";
    }
}

// Send remaining users in parallel via curl_multi using cached file_id (or file fallback)
if (!empty($users)) {
    $mh = curl_multi_init();
    $handles = [];
    $cFileFallback = ($cached_file_id === '')
        ? (function_exists('curl_file_create') ? curl_file_create($photo_path) : '@' . realpath($photo_path))
        : null;

    foreach ($users as $row) {
        $cid = $row['chat_id'];
        $ch = curl_init();
        $fields = [
            'chat_id'    => $cid,
            'photo'      => ($cached_file_id !== '') ? $cached_file_id : $cFileFallback,
            'caption'    => $caption,
            'parse_mode' => 'HTML'
        ];
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => 1,
            CURLOPT_POSTFIELDS     => $fields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        curl_multi_add_handle($mh, $ch);
        $handles[$cid] = $ch;
    }

    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running > 0) curl_multi_select($mh, 0.05);
    } while ($running > 0);

    foreach ($handles as $cid => $ch) {
        $res = curl_multi_getcontent($ch);
        $err = curl_error($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $data = $res ? json_decode($res, true) : null;
        if (!empty($data['ok'])) {
            $success++;
            if ($cached_file_id === '' && !empty($data['result']['photo'])) {
                $photos = $data['result']['photo'];
                $last_photo = end($photos);
                if (!empty($last_photo['file_id'])) {
                    $cached_file_id = $last_photo['file_id'];
                    @file_put_contents($cache_file, $cached_file_id);
                }
            }
        } else {
            $failed++;
            $err_code = $data['error_code'] ?? -1;
            $err_desc = $data['description'] ?? ($err ?: 'unknown');
            if ($err_code == 403) $blocked_ids[] = intval($cid);
            if (count($errors) < 3) $errors[] = "chat_id=$cid -> [$err_code] $err_desc";
        }
    }
    curl_multi_close($mh);
}

if (!empty($blocked_ids)) {
    $id_list = implode(',', $blocked_ids);
    @$conn->query("UPDATE users SET status='inactive' WHERE chat_id IN ($id_list)");
}

$processed = count($users) + (isset($first_row) ? 1 : 0);

echo json_encode([
    'done'        => false,
    'success'     => $success,
    'failed'      => $failed,
    'batch_size'  => $processed,
    'next_offset' => $offset + $processed,
    'errors'      => $errors,
]);
?>
