<?php
/**
 * broadcast_worker_v2.php
 * Root-এ রাখো (config.php এর পাশে)
 * এই ফাইল সরাসরি browser থেকে access করা যাবে না
 */

// Security check
$secret = $_POST['secret'] ?? '';
if ($secret !== 'ALTAS_BC_2025' && php_sapi_name() !== 'cli') {
    http_response_code(403); exit('Forbidden');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

define('JOBS_FILE', __DIR__ . '/broadcast_jobs.json');

// ---- JSON helpers ----
function loadJobs() {
    if (!file_exists(JOBS_FILE)) return [];
    return json_decode(file_get_contents(JOBS_FILE), true) ?: [];
}
function updateJob($job_id, $updates) {
    $jobs = loadJobs();
    foreach ($jobs as &$j) {
        if ($j['id'] === $job_id) {
            foreach ($updates as $k=>$v) $j[$k]=$v;
            $j['updated_at'] = date('Y-m-d H:i:s');
            break;
        }
    }
    file_put_contents(JOBS_FILE, json_encode($jobs, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}
function getJob($job_id) {
    foreach (loadJobs() as $j) if ($j['id']===$job_id) return $j;
    return null;
}

// ---- Telegram sender with DNS bypass ----
function sendPhoto($token, $chatId, $photoPath, $caption) {
    $url   = "https://api.telegram.org/bot{$token}/sendPhoto";
    $cFile = function_exists('curl_file_create') ? curl_file_create($photoPath) : '@'.realpath($photoPath);
    $fields = ['chat_id'=>$chatId,'photo'=>$cFile,'caption'=>$caption,'parse_mode'=>'HTML'];

    $opts = [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => 1,
        CURLOPT_POSTFIELDS     => $fields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_SSL_VERIFYPEER => false,
    ];

    // 3টা method try করো — যেটা কাজ করে সেটাই use করো
    $methods = [
        [],                                                         // Normal
        [CURLOPT_DNS_SERVERS => '8.8.8.8,8.8.4.4'],               // Google DNS
        [CURLOPT_RESOLVE => ['api.telegram.org:443:149.154.167.220']], // IP bypass
        [CURLOPT_RESOLVE => ['api.telegram.org:443:149.154.167.198']], // IP bypass 2
    ];

    foreach ($methods as $extra) {
        $ch = curl_init();
        curl_setopt_array($ch, $opts + $extra);
        $res = curl_exec($ch);
        $err = curl_errno($ch);
        curl_close($ch);
        if (!$err && $res) {
            $data = json_decode($res, true);
            if (!empty($data['ok'])) return $data;
            // 403 = user blocked bot
            if (isset($data['error_code'])) return $data;
        }
    }

    return ['ok' => false, 'error_code' => 0, 'description' => 'All methods failed'];
}

// ---- Main ----
$job_id = $_POST['job_id'] ?? ($argv[1] ?? null);
if (!$job_id) { exit('No job_id'); }

$job = getJob($job_id);
if (!$job) { exit('Job not found'); }

ignore_user_abort(true);
set_time_limit(0);

// Job running এ mark করো
updateJob($job_id, ['status' => 'running']);

$logFile = __DIR__ . '/broadcast_log.txt';
$caption    = $job['caption'];
$photoPath  = $job['photo_path'];

if (!file_exists($photoPath)) {
    updateJob($job_id, ['status' => 'failed']);
    file_put_contents($logFile, date('Y-m-d H:i:s')." Job $job_id: Photo not found: $photoPath\n", FILE_APPEND);
    exit;
}

// Active users load
$result = $conn->query("SELECT chat_id FROM users WHERE status='active'");
if (!$result || $result->num_rows === 0) {
    updateJob($job_id, ['status' => 'done']);
    exit;
}

$users   = array_column($result->fetch_all(MYSQLI_ASSOC), 'chat_id');
$success = 0;
$failed  = 0;
$batch   = 0;

file_put_contents($logFile, date('Y-m-d H:i:s')." Job $job_id started. Users=".count($users)."\n", FILE_APPEND);

foreach ($users as $chat_id) {
    $response = sendPhoto(BOT_TOKEN, $chat_id, $photoPath, $caption);

    if (!empty($response['ok'])) {
        $success++;
    } else {
        $failed++;
        // User bot block করেছে
        if (isset($response['error_code']) && $response['error_code'] == 403) {
            $conn->query("UPDATE users SET status='inactive' WHERE chat_id=".intval($chat_id));
        }
    }

    $batch++;

    // প্রতি 30 জন পর progress save
    if ($batch % 30 === 0) {
        updateJob($job_id, ['success_count' => $success, 'failed_count' => $failed, 'status' => 'running']);
    }

    usleep(50000); // 50ms — safe for Telegram rate limits
}

// Cleanup
if (file_exists($photoPath)) unlink($photoPath);

// Final update
updateJob($job_id, ['status' => 'done', 'success_count' => $success, 'failed_count' => $failed]);
file_put_contents($logFile, date('Y-m-d H:i:s')." Job $job_id DONE. Success=$success Failed=$failed\n", FILE_APPEND);