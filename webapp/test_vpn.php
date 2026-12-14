<?php
// আপনার ডাটাবেস কানেকশনের ফাইল path ঠিক করে দিন।
require_once '../db.php'; 
require_once 'vpn.php';

// ডাটাবেস কানেকশন অবজেক্ট তৈরি করা হয়েছে।
$conn = require_once '../db.php';

// vpn.php ফাংশনটি কল করা হচ্ছে।
$vpn_status = check_vpn_requirement($conn);

// ফলাফল প্রিন্ট করা হচ্ছে।
echo "<pre>";
print_r($vpn_status);
echo "</pre>";

$conn->close();
?>