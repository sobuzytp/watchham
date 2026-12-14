<?php
// সেশন শুরু করুন যাতে সেশনের ডেটা অ্যাক্সেস করা যায়
session_start();

// সমস্ত সেশন ভ্যারিয়েবল মুছে ফেলুন
$_SESSION = array();

// যদি সেশনের কুকি থাকে, তাহলে সেটিকেও ডিলিট করুন
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// অবশেষে, সেশনটি সম্পূর্ণরূপে ধ্বংস করুন
session_destroy();

// ব্যবহারকারীকে লগইন পেজে রিডাইরেক্ট করুন
header("Location: login.php");
exit;
?>