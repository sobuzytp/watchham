<?php
// ফাইল: config.php (চূড়ান্ত ট্রাবলশুটিং ও শক্তিশালী সংস্করণ)

// ডিবাগিং এর জন্য এরর দেখানো চালু করা হচ্ছে
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ডাটাবেস কনফিগারেশন
define('DB_HOST', 'localhost');
define('DB_USER', 'lxhytteluf_watchHam');
define('DB_PASS', 'lxhytteluf_watchHam');
define('DB_NAME', 'lxhytteluf_watchHam');

try {
    // ডেটাবেসের সাথে সংযোগ স্থাপন
    $conn_config = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn_config->connect_error) {
        throw new Exception("Database connection failed: " . $conn_config->connect_error);
    }

    $tableName = 'shakilbot_settings';
    
    // ডেটাবেস থেকে সব সেটিংস পড়া
    $result = $conn_config->query("SELECT setting_key, setting_value FROM `$tableName`");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // *** এই লাইনটি পরিবর্তন করা হয়েছে ***
            // trim() ফাংশনটি ডেটাবেস থেকে পাওয়া মানের শুরু ও শেষের স্পেস মুছে দেবে
            $clean_value = trim($row['setting_value']);

            if (!defined(strtoupper($row['setting_key']))) {
                // এখানে পরিষ্কার করা মানটি ব্যবহার করা হচ্ছে
                define(strtoupper($row['setting_key']), $clean_value);
            }
        }
    } else {
         throw new Exception("Could not fetch settings from the database.");
    }
    
    $conn_config->close();

} catch (Exception $e) {
    die("<h3>System Configuration Error</h3><p>" . $e->getMessage() . "</p>");
}

// নিশ্চিত করা হচ্ছে যে BOT_TOKEN লোড হয়েছে
if (!defined('BOT_TOKEN')) {
     die("Critical Error: BOT_TOKEN could not be defined. Check your 'shakilbot_settings' table in the database.");
}
?>