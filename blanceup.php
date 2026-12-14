<?php

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
} else {
    die('গুরুত্বপূর্ণ কনফিগারেশন ফাইল (config.php) খুঁজে পাওয়া যায়নি।');
}
?>