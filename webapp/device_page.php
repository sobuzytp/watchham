<?php
// File: device_page.php

// Include config.php and db.php
require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';


$chat_id = requireAuth();

// --- Auto-create required columns in the 'users' table ---
$required_user_cols = [
    'device_id'   => 'VARCHAR(255) NULL',
    'device_name' => 'VARCHAR(255) NULL',
    'mobile_name' => 'VARCHAR(255) NULL',
    'ip_address'  => 'VARCHAR(50) NULL',
    'profile_photo_url'  => 'VARCHAR(255) NULL',
    'created_at'  => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
];
foreach ($required_user_cols as $col_name => $col_def) {
    $check = $conn->query("SHOW COLUMNS FROM users LIKE '$col_name'");
    if ($check->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD $col_name $col_def");
    }
}

// --- Function to get the client's IP address ---
function get_client_ip() {
    $ip_address = '';
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip_address = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip_address = $_SERVER['REMOTE_ADDR'];
    }
    if (strpos($ip_address, ',') !== false) {
        $ip_address = trim(explode(',', $ip_address)[0]);
    }
    return $ip_address;
}

// --- Function to get device info from User Agent ---
function get_device_info($user_agent) {
    $device_info = ['device_name' => 'Unknown Device', 'mobile_name' => 'Unknown Model'];
    
    if (empty($user_agent)) {
        return $device_info;
    }

    $device_names = [
        'Android' => 'Android Device',
        'iPhone' => 'iOS Device',
        'iPad' => 'iOS Device',
        'Linux' => 'Linux PC',
        'Windows' => 'Windows PC',
        'Macintosh' => 'Mac PC',
    ];
    foreach ($device_names as $key => $name) {
        if (stripos($user_agent, $key) !== false) {
            $device_info['device_name'] = $name;
            break;
        }
    }

    $model_code = '';

    if (preg_match('/(?:Build\/|; )\s*([^;\/\)]+)(?:[\s;]+|\))/', $user_agent, $matches)) {
        $model_code = trim($matches[1]);
    } 
    elseif (preg_match('/\((iPhone|iPad|iPod);/', $user_agent, $matches)) {
        $device_info['mobile_name'] = trim($matches[1]);
        if (preg_match('/iPhone\s+OS\s+([^;\s]+)/', $user_agent, $matches)) {
            $device_info['mobile_name'] .= ' iOS ' . str_replace('_', '.', $matches[1]);
        }
    }
    
    if (!empty($model_code)) {
        $model_code = preg_replace('/^(Samsung|Galaxy|TECNO|OPPO|Redmi|Xiaomi|Google|Vivo|iPhone|iPad)\s*/i', '', $model_code);
        $device_info['mobile_name'] = trim($model_code);
    }
    
    if (empty($device_info['mobile_name']) || $device_info['mobile_name'] === 'Unknown Model') {
        $parts = explode(' ', $user_agent);
        $last_part = end($parts);
        if (strlen($last_part) > 3) {
            $device_info['mobile_name'] = $last_part;
        }
    }

    return $device_info;
}

// --- Function to extract user photo URL from Telegram Web App Data ---
function get_user_photo_url($tg_web_app_data) {
    $photo_url = null;
    $decoded_data = urldecode($tg_web_app_data);
    
    if (preg_match('/"photo_url":"([^"]+)"/', $decoded_data, $matches)) {
        $photo_url = $matches[1];
    } elseif (preg_match('/photo_url%22%3A%2522([^%]+)%2522/', $decoded_data, $matches)) {
        $photo_url = str_replace(['%5C%2F', '%5C%5C%2F'], ['/', '/'], $matches[1]);
    }

    if ($photo_url) {
        $photo_url = urldecode($photo_url);
    }
    
    return $photo_url;
}


// --- Collect device info and update the database ---
$current_ip = get_client_ip();
$device_info = get_device_info($_SERVER['HTTP_USER_AGENT']);
$current_device_name = $device_info['device_name'];
$current_mobile_name = $device_info['mobile_name'];

$profile_photo_url = null;
if (isset($_GET['tgWebAppData'])) {
    $profile_photo_url = get_user_photo_url($_GET['tgWebAppData']);
}

// Create a unique device ID
$current_device_id = md5($chat_id . $current_ip . $current_device_name . $current_mobile_name);

if ($chat_id > 0) {
    $stmt_update = $conn->prepare("UPDATE users SET device_id = ?, device_name = ?, mobile_name = ?, ip_address = ?, profile_photo_url = ? WHERE chat_id = ?");
    $stmt_update->bind_param('sssssi', $current_device_id, $current_device_name, $current_mobile_name, $current_ip, $profile_photo_url, $chat_id);
    $stmt_update->execute();
    $stmt_update->close();
}

// --- Fetch updated user info from the database ---
$user = null;
if ($chat_id > 0) {
    $stmt = $conn->prepare("SELECT first_name, device_id, device_name, mobile_name, ip_address, profile_photo_url, created_at FROM users WHERE chat_id = ?");
    $stmt->bind_param('i', $chat_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Device Info - <?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?></title>
    <style>
        :root {
            --bg-color: #1a1a1a;
            --container-bg-color: #2c2c2c;
            --text-color: #e0e0e0;
            --header-color: #4CAF50;
            --table-header-bg: #3a3a3a;
            --table-border-color: #444;
            --hover-bg: #444;
            --button-bg: #50a8eb;
            --button-text-color: #ffffff;
            --success-color: #6aff6a;
            --card-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container {
            max-width: 550px;
            width: 100%;
            margin: auto;
            background-color: var(--container-bg-color);
            padding: 30px;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            border: 1px solid #444;
        }

        .header-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 25px;
        }

        .user-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--header-color);
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        h2 {
            text-align: center;
            color: var(--header-color);
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.8em;
            letter-spacing: 0.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: #333;
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--table-border-color);
        }

        th {
            background-color: var(--table-header-bg);
            color: var(--text-color);
            font-weight: 600;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background-color: var(--hover-bg);
        }

        .footer-message {
            text-align: center;
            margin-top: 30px;
            font-size: 0.9em;
            color: #aaa;
        }

        /* Responsive design */
        @media (max-width: 600px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 20px;
                border-radius: 8px;
            }
            h2 {
                font-size: 1.5em;
            }
            th, td {
                padding: 10px;
                font-size: 0.9em;
            }
            .user-photo {
                width: 80px;
                height: 80px;
            }
        }
    </style>
    <script src="assets/auth-client.js"></script>
</head>
<body>
    <div class="container">
        <div class="header-section">
            <?php if (!empty($user['profile_photo_url'])): ?>
                <img src="<?php echo htmlspecialchars($user['profile_photo_url']); ?>" alt="User Photo" class="user-photo">
            <?php else: ?>
                <img src="https://via.placeholder.com/100/3a3a3a/e0e0e0?text=No+Photo" alt="No User Photo" class="user-photo">
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($user['first_name'] ?? 'User'); ?>'s Device Info</h2>
        </div>
        
        <table>
            <tr>
                <th>Name</th>
                <td><?php echo htmlspecialchars($user['first_name'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th>Device ID</th>
                <td><?php echo htmlspecialchars($user['device_id'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th>Device Name</th>
                <td><?php echo htmlspecialchars($user['device_name'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th>Mobile Model</th>
                <td><?php echo htmlspecialchars($user['mobile_name'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th>IP Address</th>
                <td><?php echo htmlspecialchars($user['ip_address'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th>Registration Date</th>
                <td><?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></td>
            </tr>
        </table>
        <p class="footer-message">You can now close this page and return to Telegram.</p>
    </div>
</body>
</html>