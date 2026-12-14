<?php
// vpn.php

function checkUserIP($conn) {
    $stmt = $conn->prepare("SELECT vpn_enabled, required_country, api_key FROM vpn WHERE id = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $settings = $result->fetch_assoc();
    $stmt->close();
    
    // VPN settings not in DB or VPN is disabled.
    if (!$settings || !(bool)$settings['vpn_enabled']) {
        return ['is_vpn' => false, 'is_correct_country' => true, 'enabled' => false];
    }
    
    $vpn_enabled = (bool)$settings['vpn_enabled'];
    $required_country_code = $settings['required_country'];
    $proxycheck_api_key = $settings['api_key'];

    // If API Key is missing.
    if (empty($proxycheck_api_key)) {
        return ['is_vpn' => false, 'is_correct_country' => false, 'enabled' => true, 'error' => 'API Key is missing from the database.'];
    }
    
    $user_ip = getUserIP();
    $url = "http://proxycheck.io/v2/{$user_ip}?key={$proxycheck_api_key}&vpn=1&seen=1&country=1&risk=1";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    $is_vpn = false;
    $is_correct_country = false;
    
    if (isset($data[$user_ip])) {
        $ip_info = $data[$user_ip];
        
        // If IP is marked as a VPN.
        if (isset($ip_info['vpn']) && $ip_info['vpn']) {
            $is_vpn = true;
        }

        // If the country code from the API matches the required country code.
        if (isset($ip_info['country']) && $ip_info['country'] === $required_country_code) {
            $is_correct_country = true;
        }
    } else {
        return ['is_vpn' => false, 'is_correct_country' => false, 'enabled' => true, 'error' => 'Could not get IP info from API.'];
    }
    
    return [
        'is_vpn' => $is_vpn, 
        'is_correct_country' => $is_correct_country, 
        'enabled' => $vpn_enabled, 
        'required_country' => $required_country_code
    ];
}

function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_list = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ip_list[0]);
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    
    return $_SERVER['REMOTE_ADDR'];
}
?>