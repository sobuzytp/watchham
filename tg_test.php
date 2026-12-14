<?php
/**
 * tg_test.php — Telegram Connection Diagnostic
 * এই ফাইলটা root-এ রাখো, তারপর browser-এ open করো
 * দেখবে ঠিক কোথায় problem
 */
require_once __DIR__ . '/config.php'; // BOT_TOKEN লোড

$token = defined('BOT_TOKEN') ? BOT_TOKEN : 'NOT_DEFINED';
$apiUrl = "https://api.telegram.org/bot{$token}/getMe";

echo "<style>body{font-family:monospace;background:#0f172a;color:#f1f5f9;padding:30px;} .ok{color:#34d399;} .fail{color:#f87171;} .warn{color:#fbbf24;} h2{color:#818cf8;}</style>";
echo "<h2>🔬 Telegram Connection Diagnostic</h2>";

// --- Test 1: DNS resolve ---
echo "<h3>Test 1: DNS Resolution</h3>";
$ip = gethostbyname('api.telegram.org');
if ($ip === 'api.telegram.org') {
    echo "<p class='fail'>❌ DNS FAIL — api.telegram.org resolve হচ্ছে না। Server এ Telegram block আছে।</p>";
} else {
    echo "<p class='ok'>✅ DNS OK — IP: {$ip}</p>";
}

// --- Test 2: cURL with default DNS ---
echo "<h3>Test 2: cURL (Normal)</h3>";
$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$res   = curl_exec($ch);
$errno = curl_errno($ch);
$err   = curl_error($ch);
curl_close($ch);
if ($errno) {
    echo "<p class='fail'>❌ cURL FAIL (error $errno): $err</p>";
} else {
    $data = json_decode($res, true);
    echo "<p class='ok'>✅ cURL OK — Bot: " . ($data['result']['username'] ?? '?') . "</p>";
}

// --- Test 3: cURL with Google DNS ---
echo "<h3>Test 3: cURL + Google DNS (8.8.8.8)</h3>";
$ch2 = curl_init($apiUrl);
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_DNS_SERVERS    => '8.8.8.8,8.8.4.4', // Google DNS
]);
$res2   = curl_exec($ch2);
$errno2 = curl_errno($ch2);
$err2   = curl_error($ch2);
curl_close($ch2);
if ($errno2) {
    echo "<p class='fail'>❌ Google DNS FAIL ($errno2): $err2</p>";
    echo "<p class='warn'>⚠️ c-ares available না, অথবা outbound 443 port block।</p>";
} else {
    $data2 = json_decode($res2, true);
    echo "<p class='ok'>✅ Google DNS OK — এই method কাজ করবে!</p>";
    echo "<pre>" . print_r($data2['result'], true) . "</pre>";
}

// --- Test 4: cURL with RESOLVE (hardcoded IP bypass) ---
echo "<h3>Test 4: cURL + IP Bypass (CURLOPT_RESOLVE)</h3>";
$tgIps = ['149.154.167.220', '149.154.167.198', '91.108.56.180'];
$worked = false;
foreach ($tgIps as $ip4) {
    $ch3 = curl_init($apiUrl);
    curl_setopt_array($ch3, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_RESOLVE        => ["api.telegram.org:443:{$ip4}"],
    ]);
    $res3   = curl_exec($ch3);
    $errno3 = curl_errno($ch3);
    curl_close($ch3);
    if (!$errno3 && $res3) {
        $data3 = json_decode($res3, true);
        if (!empty($data3['ok'])) {
            echo "<p class='ok'>✅ IP Bypass OK via {$ip4} — এটা কাজ করে!</p>";
            $worked = true;
            break;
        }
    }
}
if (!$worked) {
    echo "<p class='fail'>❌ সব IP তে fail। Server থেকে Telegram সম্পূর্ণ block।</p>";
}

// --- Test 5: file_get_contents ---
echo "<h3>Test 5: file_get_contents</h3>";
$old = @file_get_contents($apiUrl);
if ($old === false) {
    echo "<p class='fail'>❌ file_get_contents FAIL — (এটাই পুরানো notification code ব্যবহার করত)</p>";
} else {
    echo "<p class='ok'>✅ file_get_contents OK</p>";
}

echo "<hr style='border-color:#1e293b;margin:30px 0'>";
echo "<p style='color:#94a3b8'>এই পেজ দেখার পর মুছে ফেলো — security risk।</p>";
?>