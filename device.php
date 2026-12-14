<?php
require_once 'config.php';
$conn = require_once 'db.php';

// ইউজার আইডি GET প্যারামিটার থেকে
$chat_id = $_GET['uid'] ?? 0;
$chat_id = intval($chat_id);

// --- কলাম চেক এবং অটো-অ্যাড ---
$required_cols = [
    'device_id'   => 'VARCHAR(255) NULL',
    'device_name' => 'VARCHAR(255) NULL',
    'ip_address'  => 'VARCHAR(50) NULL',
    'created_at'  => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
];

foreach($required_cols as $col_name => $col_def){
    $check = $conn->query("SHOW COLUMNS FROM users LIKE '$col_name'");
    if($check->num_rows == 0){
        $conn->query("ALTER TABLE users ADD $col_name $col_def");
    }
}

// ইউজারের তথ্য ডাটাবেস থেকে
$stmt = $conn->prepare("SELECT first_name, device_id, device_name, ip_address, created_at FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $chat_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User not found.");
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>ডিভাইস তথ্য - <?php echo htmlspecialchars($user['first_name']); ?></title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; color: #333; padding: 20px; }
        .container { max-width: 500px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #4CAF50; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
        tr:hover { background: #f9f9f9; }
    </style>
</head>
<body>
    <div class="container">
        <h2>ডিভাইস তথ্য</h2>
        <table>
            <tr>
                <th>নাম</th>
                <td><?php echo htmlspecialchars($user['first_name']); ?></td>
            </tr>
            <tr>
                <th>ডিভাইস আইডি</th>
                <td><?php echo htmlspecialchars($user['device_id']); ?></td>
            </tr>
            <tr>
                <th>ডিভাইস নাম</th>
                <td><?php echo htmlspecialchars($user['device_name']); ?></td>
            </tr>
            <tr>
                <th>আইপি ঠিকানা</th>
                <td><?php echo htmlspecialchars($user['ip_address']); ?></td>
            </tr>
            <tr>
                <th>রেজিস্ট্রেশন তারিখ</th>
                <td><?php echo htmlspecialchars($user['created_at']); ?></td>
            </tr>
        </table>
    </div>
</body>
</html>