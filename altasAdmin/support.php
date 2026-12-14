<?php
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';
mysqli_set_charset($conn, "utf8mb4");

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) { 
    header("Location: login.php"); 
    exit(); 
}

function setup_telegram_table($conn) {
    $create_table_sql = "CREATE TABLE IF NOT EXISTS tg (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, link VARCHAR(255) NOT NULL UNIQUE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    if (!$conn->query($create_table_sql)) { die("Error: " . $conn->error); }
    $check_sql = "SELECT COUNT(*) AS count FROM tg"; 
    $result = $conn->query($check_sql); 
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) { 
        $insert_sql = "INSERT INTO tg (link) VALUES ('https://t.me/altaslab')"; 
        $conn->query($insert_sql); 
    }
}
setup_telegram_table($conn);

 $message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['new_link'])) {
    $new_link = $conn->real_escape_string(trim($_POST['new_link']));
    if (filter_var($new_link, FILTER_VALIDATE_URL) !== false) {
        $update_sql = "UPDATE tg SET link = '$new_link' WHERE id = 1";
        $message = $conn->query($update_sql) ? "<div class='alert alert-success'>Support link updated successfully!</div>" : "<div class='alert alert-danger'>Error updating link.</div>";
    } else {
        $message = "<div class='alert alert-danger'>Invalid URL format.</div>";
    }
}

 $current_link = "";
 $fetch_sql = "SELECT link FROM tg WHERE id = 1"; 
 $result = $conn->query($fetch_sql);
if ($result && $result->num_rows > 0) { 
    $row = $result->fetch_assoc(); 
    $current_link = $row['link']; 
}
require_once 'includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette --- */
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-input: #0f172a;
        
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;
        --primary-hover: #4f46e5;
        --primary-glow: rgba(99, 102, 241, 0.15);
        
        --success: #10b981;
        --danger: #ef4444;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .notifications-container {
        padding: 20px;
        max-width: 800px;
        margin: 40px auto;
    }

    /* Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 40px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 0;
    }

    .page-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text-main);
        margin: 0;
    }

    /* Back Button */
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--text-muted);
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid var(--border);
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s;
        margin-right: 20px;
    }
    .btn-back:hover {
        color: var(--text-main);
        background: var(--primary-glow);
        border-color: var(--primary);
        transform: translateX(-3px);
    }

    /* Alerts */
    .alert {
        padding: 12px 20px;
        border-radius: 12px;
        margin-bottom: 24px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
    .alert-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

    /* Card */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .panel-header {
        margin-bottom: 24px;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .panel-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin: 0;
    }
    
    .panel-icon {
        width: 40px;
        height: 40px;
        background: rgba(99, 102, 241, 0.1);
        color: var(--primary);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    /* Link Preview */
    .link-preview {
        background: var(--bg-input);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
    }
    .link-text {
        font-family: monospace;
        color: var(--text-main);
        font-size: 15px;
        word-break: break-all;
    }
    .link-icon {
        color: var(--text-muted);
        font-size: 20px;
    }

    /* Form Elements */
    .form-group {
        margin-bottom: 20px;
    }
    .form-label {
        display: block;
        margin-bottom: 10px;
        color: var(--text-muted);
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-control {
        width: 100%;
        background: var(--bg-input);
        border: 1px solid var(--border);
        color: #fff;
        padding: 14px 16px;
        border-radius: 10px;
        font-family: inherit;
        font-size: 15px;
        outline: none;
        transition: 0.2s;
    }
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }

    .btn-submit {
        width: 100%;
        padding: 14px;
        background: var(--primary);
        color: #fff;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .btn-submit:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .notifications-container { padding: 16px; margin-top: 20px; }
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 10px; }
        .link-preview { flex-direction: column; align-items: flex-start; }
        .link-icon { margin-top: 5px; }
    }
</style>

<div class="notifications-container">
    <div class="page-header">
        <div class="header-left">
            <!-- Back Button -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h2 class="page-title">Broadcast Settings</h2>
        </div>
    </div>

    <?php if ($message) { echo $message; } ?>

    <div class="card-panel">
        <div class="panel-header">
            <div class="panel-icon"><i class="fab fa-telegram-plane"></i></div>
            <h3 class="panel-title">Support Desk Configuration</h3>
        </div>

        <!-- Current Link Display -->
        <label class="form-label">Current Active Link</label>
        <div class="link-preview">
            <div class="link-text"><?= htmlspecialchars($current_link) ?></div>
            <a href="<?= htmlspecialchars($current_link) ?>" target="_blank" class="btn-back" style="padding: 6px 12px; margin: 0; text-decoration: none;">
                <i class="fas fa-external-link-alt"></i> Visit
            </a>
        </div>

        <!-- Update Form -->
        <form action="" method="POST">
            <div class="form-group">
                <label class="form-label">Update Support URL</label>
                <input type="url" name="new_link" class="form-control" value="<?= htmlspecialchars($current_link) ?>" placeholder="https://t.me/your_channel" required>
            </div>
            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i> Save Configuration
            </button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>