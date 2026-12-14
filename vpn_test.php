<?php
// API থেকে সরাসরি ডেটা পেতে এই স্ক্রিপ্টটি ব্যবহার করুন।

// আপনার ProxyCheck.io API Key এখানে দিন
$proxycheck_api_key = 'eaf7e65d7bc6bb3f295fc12832dc8fde392e4d05db32f893004f89490c25dda7';

// আপনার IP অ্যাড্রেস
$user_ip = $_SERVER['REMOTE_ADDR'];

// ProxyCheck.io API-এর URL
$url = "http://proxycheck.io/v2/{$user_ip}?key={$proxycheck_api_key}&vpn=1&country=1";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

// API থেকে প্রাপ্ত ডেটা প্রিন্ট করুন
echo "<h1>API থেকে প্রাপ্ত Raw ডেটা:</h1>";
echo "<pre>";
echo htmlspecialchars($response);
echo "</pre>";

// যদি ডেটা JSON ফরম্যাটে থাকে, তবে তা ভেঙে প্রিন্ট করুন
$data = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "<h1>JSON ডেটা:</h1>";
    echo "<pre>";
    print_r($data);
    echo "</pre>";
} else {
    echo "<h1>JSON ডেটা ডিকোড করা যায়নি।</h1>";
    echo "<p>সম্ভবত সার্ভার API এর সাথে যোগাযোগ করতে পারেনি।</p>";
}
?>