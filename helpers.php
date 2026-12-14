<?php

if (!defined('BOT_TOKEN')) {
    require_once __DIR__ . '/config.php';
}


function jsonResponse($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/** * টেলিগ্রামে মেসেজ পাঠানোর জন্য একটি কেন্দ্রীয় ফাংশন
 * @param int|string $chat_id ব্যবহারকারীর চ্যাট আইডি
 * @param string $message পাঠানোর জন্য বার্তা
 * @return void
 */
function sendTelegramMessage($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) {
        error_log("Telegram Bot Token is not configured.");
        return;
    }

    $botToken = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_exec($ch);
    curl_close($ch);
}

function getJwtSecret() {
    return hash('sha256', BOT_TOKEN . 'jwt_secret');
}

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    return base64_decode(strtr($data, '-_', '+/'));
}

function generateJwtToken($userId, $hours = 24) {
    $header = base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
    $payload = base64UrlEncode(json_encode([
        'user_id' => (int)$userId,
        'iat' => time(),
        'exp' => time() + ($hours * 3600)
    ]));
    
    $sig = base64UrlEncode(hash_hmac('sha256', "$header.$payload", getJwtSecret(), true));
    return "$header.$payload.$sig";
}

function verifyJwtToken($token) {
    if (empty($token)) return null;
    list($h, $p, $s) = explode('.', $token) + [null, null, null];
    if (!$h || !$p || !$s) return null;
    
    if (base64UrlEncode(hash_hmac('sha256', "$h.$p", getJwtSecret(), true)) !== $s) return null;
    
    $data = json_decode(base64UrlDecode($p), true);
    if (!$data || ($data['exp'] ?? 0) < time()) return null;
    
    return (int)$data['user_id'];
}

function validateTelegramInitData($initData) {
    if (empty($initData) || !defined('BOT_TOKEN')) return null;
    
    parse_str($initData, $p);
    if (!isset($p['hash'])) return null;
    
    $hash = $p['hash'];
    unset($p['hash']);
    
    ksort($p);
    $check = implode("\n", array_map(fn($k, $v) => "$k=$v", array_keys($p), $p));
    
    $key = hash_hmac('sha256', BOT_TOKEN, 'WebAppData', true);
    if (!hash_equals(hash_hmac('sha256', $check, $key), $hash)) return null;
    
    return isset($p['user']) ? (int)(json_decode($p['user'], true)['id'] ?? 0) : 0;
}

function requireAuth() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    
    if (empty($header) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }
    
    if (empty($header) && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $header = $headers['Authorization'] ?? '';
    }
    
    if (!preg_match('/Bearer\s+(.+)$/i', $header, $m)) {
        http_response_code(401);
        die(json_encode(['success' => false, 'error' => 'No token']));
    }
    
    $user_id = verifyJwtToken($m[1]);
    if (!$user_id) {
        http_response_code(401);
        die(json_encode(['success' => false, 'error' => 'Invalid token']));
    }
    
    return $user_id;
}

function requirePageAuth() {
    $url_user_id = intval($_GET['user_id'] ?? 0);
    
    if (!$url_user_id) {
        die('<div style="padding:20px;text-align:center;font-family:Arial;"><h2>Error</h2><p>User ID is required</p></div>');
    }
    
    $init_data = $_GET['tgInitData'] ?? $_POST['tgInitData'] ?? '';
    
    if ($init_data) {
        $validated_user_id = validateTelegramInitData($init_data);
        if (!$validated_user_id || $validated_user_id !== $url_user_id) {
            die('<div style="padding:20px;text-align:center;font-family:Arial;"><h2>Unauthorized</h2><p>You cannot access another user\'s data</p></div>');
        }
        return $validated_user_id;
    }
    
    return $url_user_id;
}
?>