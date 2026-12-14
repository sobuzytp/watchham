<?php
// === আউটপুট বাফারিং এবং প্রয়োজনীয় ফাইল ===
ob_start();
require_once 'includes/header.php';
require_once '../helpers.php';
$conn = $conn_header;

// === স্বয়ংক্রিয় টেবিল তৈরি (যদি না থাকে) ===
// এখানে আপনার olladsid টেবিলটি তৈরি করা হচ্ছে।
$conn->query("CREATE TABLE IF NOT EXISTS `olladsid` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `network_name` VARCHAR(50) NOT NULL,
    `ad_id` VARCHAR(255) NOT NULL,
    `ad_amount` DECIMAL(10,4) NOT NULL,
    `ad_limit` INT(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `network_name` (`network_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// === POST রিকোয়েস্ট হ্যান্ডেলিং ===
$update_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAuth(); // Verify JWT token
    
    // Monetag ডেটা
    $monetag_ad_id = trim($_POST['monetag_ad_id']);
    $monetag_reward_amount = (float)$_POST['monetag_reward_amount'];
    $monetag_ad_limit = (int)$_POST['monetag_ad_limit'];

    // Gigapub ডেটা
    $gigapub_ad_id = trim($_POST['gigapub_ad_id']);
    $gigapub_reward_amount = (float)$_POST['gigapub_reward_amount'];
    $gigapub_ad_limit = (int)$_POST['gigapub_ad_limit'];
    
    $success = true;

    // Monetag সেটিংস আপডেট করার লজিক
    $stmt_monetag = $conn->prepare("INSERT INTO `olladsid` (`network_name`, `ad_id`, `ad_amount`, `ad_limit`) VALUES ('monetag', ?, ?, ?) ON DUPLICATE KEY UPDATE `ad_id` = ?, `ad_amount` = ?, `ad_limit` = ?");
    if ($stmt_monetag) {
        $stmt_monetag->bind_param('sdsdsd', $monetag_ad_id, $monetag_reward_amount, $monetag_ad_limit, $monetag_ad_id, $monetag_reward_amount, $monetag_ad_limit);
        if (!$stmt_monetag->execute()) {
            $success = false;
        }
        $stmt_monetag->close();
    } else {
        $success = false;
    }

    // Gigapub সেটিংস আপডেট করার লজিক
    $stmt_gigapub = $conn->prepare("INSERT INTO `olladsid` (`network_name`, `ad_id`, `ad_amount`, `ad_limit`) VALUES ('gigapub', ?, ?, ?) ON DUPLICATE KEY UPDATE `ad_id` = ?, `ad_amount` = ?, `ad_limit` = ?");
    if ($stmt_gigapub) {
        $stmt_gigapub->bind_param('sdsdsd', $gigapub_ad_id, $gigapub_reward_amount, $gigapub_ad_limit, $gigapub_ad_id, $gigapub_reward_amount, $gigapub_ad_limit);
        if (!$stmt_gigapub->execute()) {
            $success = false;
        }
        $stmt_gigapub->close();
    } else {
        $success = false;
    }

    if ($success) {
        // সফল হলে এই পেজে রিডাইরেক্ট করুন
        header("Location: monitag_settings.php?status=updated");
        exit();
    } else {
        $update_message = '<div class="alert error">Failed to update settings.</div>';
    }
}

// === সফলতার বার্তা সেট করা ===
if (isset($_GET['status']) && $_GET['status'] === 'updated') {
    $update_message = '<div class="alert success">Ad network settings updated successfully!</div>';
}

// === ডেটাবেস থেকে বিদ্যমান সেটিংস আনা ===
$settings = [];
$result = $conn->query("SELECT * FROM `olladsid`");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row['network_name']] = $row;
    }
}

// ডিফল্ট মান সেট করা
$monetag_settings = $settings['monetag'] ?? ['ad_id' => '', 'ad_amount' => 0, 'ad_limit' => 0];
$gigapub_settings = $settings['gigapub'] ?? ['ad_id' => '', 'ad_amount' => 0, 'ad_limit' => 0];

?>

<style>
    /* ইউজার সাইডের মতো কালার থিম */
    :root {
        --bg-dark: #1f0a4f;
        --secondary-bg: #271253;
        --accent-pink: #d946ef;
        --accent-purple: #8b5cf6;
        --text-light: #fff;
        --text-gray: #a9a9a9;
        --gradient-1: linear-gradient(90deg, var(--accent-pink), var(--accent-purple));
    }
    body {
        background: linear-gradient(to bottom, #100b41, #2d1066);
        color: var(--text-light);
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-height: 100vh;
        overflow-x: hidden;
        position: relative;
    }
    .container {
        width: 100%;
        max-width: 400px;
        padding: 20px;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        gap: 20px;
        position: relative;
        z-index: 1;
        padding-bottom: 90px;
        text-align: center;
    }
    .card {
        background-color: var(--secondary-bg);
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        padding: 25px;
        margin-bottom: 25px;
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    h2, h3 { color: var(--text-light); }
    form { display: flex; flex-direction: column; gap: 20px; }
    .form-section { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
    .form-group { display: flex; flex-direction: column; flex: 1; min-width: 200px; }
    .form-group label { margin-bottom: 5px; font-weight: 500; color: var(--text-gray); text-align: left; }
    input[type="text"], input[type="number"] {
        padding: 8px;
        border: 1.5px solid #ccc;
        border-radius: 5px;
        font-size: 1em;
        height: 40px;
        background-color: var(--bg-dark);
        color: var(--text-light);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .btn {
        background: var(--gradient-1);
        border: none;
        color: white;
        padding: 11px 20px;
        font-size: 1em;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
        transition: transform 0.2s;
        width: 100%;
    }
    .btn:hover { transform: translateY(-2px); }
    .btn-success { background: linear-gradient(to right, #28a745, #1d9237); }
    .btn-danger { background: linear-gradient(to right, #dc3545, #a32a39); }
    .btn-secondary { background: linear-gradient(to right, #6c757d, #5a6067); }
    .alert { padding: 15px; margin-bottom: 20px; border-radius: 5px; color: #fff; font-size: 1em; }
    .alert.success { background-color: #28a745; }
    .alert.error { background-color: #dc3545; }
</style>

<div class="container">
    <?php if (!empty($update_message)) echo $update_message; ?>

    <div class="card">
        <h3>Ad Network Settings</h3>
        <form method="POST" action="monetag_tasks.php">
            
            <h4>Monetag</h4>
            <div class="form-section">
                <div class="form-group">
                    <label for="monetag_ad_id">Ad ID / Zone ID:</label>
                    <input type="text" id="monetag_ad_id" name="monetag_ad_id" value="<?php echo htmlspecialchars($monetag_settings['ad_id']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="monetag_reward_amount">Reward Amount (BDT):</label>
                    <input type="number" id="monetag_reward_amount" name="monetag_reward_amount" value="<?php echo htmlspecialchars($monetag_settings['ad_amount']); ?>" step="0.0001" required>
                </div>

                <div class="form-group">
                    <label for="monetag_ad_limit">Daily Ad Limit:</label>
                    <input type="number" id="monetag_ad_limit" name="monetag_ad_limit" value="<?php echo htmlspecialchars($monetag_settings['ad_limit']); ?>" required>
                </div>
            </div>

            <h4>Gigapub</h4>
            <div class="form-section">
                <div class="form-group">
                    <label for="gigapub_ad_id">Ad ID / Project ID:</label>
                    <input type="text" id="gigapub_ad_id" name="gigapub_ad_id" value="<?php echo htmlspecialchars($gigapub_settings['ad_id']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="gigapub_reward_amount">Reward Amount (BDT):</label>
                    <input type="number" id="gigapub_reward_amount" name="gigapub_reward_amount" value="<?php echo htmlspecialchars($gigapub_settings['ad_amount']); ?>" step="0.0001" required>
                </div>
                
                <div class="form-group">
                    <label for="gigapub_ad_limit">Daily Ad Limit:</label>
                    <input type="number" id="gigapub_ad_limit" name="gigapub_ad_limit" value="<?php echo htmlspecialchars($gigapub_settings['ad_limit']); ?>" required>
                </div>
            </div>
            
            <button type="submit" class="btn" style="margin-top: 15px;">Update All Settings</button>
        </form>
    </div>
</div>

<?php
// === ফুটার এবং আউটপুট বাফার শেষ করা ===
require_once 'includes/footer.php';
ob_end_flush();
?>