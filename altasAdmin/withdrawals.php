<?php
require_once 'admin_init.php';

// =================================================================
// ADMIN WITHDRAWALS PANEL (Modern Dark Theme + Text Buttons)
// =================================================================

ob_start();

require_once 'includes/header.php';
require_once '../config.php';

 $conn = $conn_header;

// === LN টেবিল থেকে কারেন্সি লোড করা ===
 $currency = 'BDT';
 $currency_query = $conn->prepare("SELECT currency FROM LN LIMIT 1");
if ($currency_query) {
    $currency_query->execute();
    $result = $currency_query->get_result();
    if ($row = $result->fetch_assoc()) {
        $currency = htmlspecialchars($row['currency']);
    }
    $currency_query->close();
}

// === cURL ফাংশন ===
function sendTelegramNotificationWithCurl($chat_id, $message) {
    if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return false;
    $bot_token = BOT_TOKEN;
    $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
    $post_fields = ['chat_id' => $chat_id, 'text' => $message, 'parse_mode' => 'HTML'];
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => 1,
        CURLOPT_POSTFIELDS => http_build_query($post_fields),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

 $update_message = '';

// === Database Column Checks ===
 $sql_check_active = "SHOW COLUMNS FROM `payment_methods` LIKE 'is_active'";
 $result_check_active = $conn->query($sql_check_active);
if ($result_check_active && $result_check_active->num_rows === 0) {
    $conn->query("ALTER TABLE `payment_methods` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `image_url`");
}

 $sql_check_limit = "SHOW COLUMNS FROM `payment_methods` LIKE 'method_limit'";
 $result_check_limit = $conn->query($sql_check_limit);
if ($result_check_limit && $result_check_limit->num_rows === 0) {
    $conn->query("ALTER TABLE `payment_methods` ADD COLUMN `method_limit` DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `method_name`");
}

 $active_tab = 'requests';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_tab']) && in_array($_POST['current_tab'], ['requests', 'methods'])) {
    $active_tab = $_POST['current_tab'];
} elseif (isset($_GET['tab']) && in_array($_GET['tab'], ['requests', 'methods'])) {
    $active_tab = $_GET['tab'];
}

 $status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';

// === POST Request Handling ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Limit Update
    if (isset($_POST['update_limit'])) {
        $new_limit = filter_input(INPUT_POST, 'new_limit', FILTER_VALIDATE_FLOAT);
        if ($new_limit !== false && $new_limit >= 0) {
            $stmt = $conn->prepare("UPDATE udro_limit SET setting_value = ? WHERE setting_key = 'min_withdrawal'");
            $stmt->bind_param('s', $new_limit);
            if ($stmt->execute()) {
                header("Location: withdrawals.php?tab={$active_tab}&status=limit_updated");
                exit();
            }
            $stmt->close();
        }
    }

    // Withdrawal Actions
    if (isset($_POST['action']) && isset($_POST['request_id'])) {
        $request_id = (int)$_POST['request_id'];
        $action = $_POST['action'];
        $stmt_get_req = $conn->prepare("SELECT user_id, amount FROM udro_history WHERE id = ? AND status = 'pending'");
        $stmt_get_req->bind_param('i', $request_id);
        $stmt_get_req->execute();
        $request_data = $stmt_get_req->get_result()->fetch_assoc();
        $stmt_get_req->close();
        if ($request_data) {
            $user_chat_id = $request_data['user_id'];
            $amount = $request_data['amount'];
            if ($action === 'approve') {
                $stmt = $conn->prepare("UPDATE udro_history SET status = 'approved' WHERE id = ?");
                $stmt->bind_param('i', $request_id);
                $stmt->execute();
                $stmt->close();
                $message = "✅ <b>Withdrawal Approved!</b>\n\nYour request for <b>" . number_format($amount, 2) . " {$currency}</b> has been approved. Payment has been sent.";
                sendTelegramNotificationWithCurl($user_chat_id, $message);
            } elseif ($action === 'reject') {
                $stmt = $conn->prepare("UPDATE udro_history SET status = 'rejected' WHERE id = ?");
                $stmt->bind_param('i', $request_id);
                $stmt->execute();
                $stmt->close();
                $stmt_refund = $conn->prepare("UPDATE users SET total_balance = total_balance + ? WHERE chat_id = ?");
                $stmt_refund->bind_param('di', $amount, $user_chat_id);
                $stmt_refund->execute();
                $stmt_refund->close();
                $message = "❌ <b>Withdrawal Rejected</b>\n\nYour request for <b>" . number_format($amount, 2) . " {$currency}</b> has been rejected. The amount has been refunded.";
                sendTelegramNotificationWithCurl($user_chat_id, $message);
            }
        }
        header("Location: withdrawals.php?tab={$active_tab}" . ($active_tab === 'requests' && $status_filter !== 'pending' ? "&status={$status_filter}" : ""));
        exit();
    }

    // Add Method
    if (isset($_POST['add_method'])) {
        // FIXED: Removed deprecated FILTER_SANITIZE_STRING, using trim
        $method_name = trim($_POST['method_name'] ?? '');
        $method_limit = filter_input(INPUT_POST, 'method_limit', FILTER_VALIDATE_FLOAT);
        if ($method_limit === false) $method_limit = 0;

        // Check if method name is empty
        if (empty($method_name)) {
            $update_message = '<div class="alert alert-danger">Please provide a Method Name.</div>';
        } elseif (!isset($_FILES['image_file']) || $_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
            $update_message = '<div class="alert alert-danger">Please select a valid image file.</div>';
        } else {
            // Check if method name already exists (Fix for Duplicate Entry Error)
            $check_stmt = $conn->prepare("SELECT id FROM `payment_methods` WHERE method_name = ?");
            $check_stmt->bind_param("s", $method_name);
            $check_stmt->execute();
            $res_check = $check_stmt->get_result();
            
            if ($res_check->num_rows > 0) {
                $update_message = '<div class="alert alert-danger">Payment method "<strong>' . htmlspecialchars($method_name) . '</strong>" already exists.</div>';
            } else {
                $file = $_FILES['image_file'];
                $upload_dir = '../webapp/assets/uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_types) && $file['size'] > 0) {
                    $unique_filename = uniqid('method_', true) . '.' . $file_extension;
                    $target_path = $upload_dir . $unique_filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $target_path)) {
                        $image_url = 'assets/uploads/' . $unique_filename;
                        
                        // Wrapped in Try-Catch to handle SQL Exceptions gracefully
                        try {
                            $stmt = $conn->prepare("INSERT INTO `payment_methods` (`method_name`, `image_url`, `method_limit`) VALUES (?, ?, ?)");
                            $stmt->bind_param('ssd', $method_name, $image_url, $method_limit);
                            if ($stmt->execute()) {
                                header("Location: withdrawals.php?tab={$active_tab}&status=method_added");
                                exit();
                            }
                        } catch (mysqli_sql_exception $e) {
                            // If error code is 1062, it's a duplicate entry
                            if ($e->getCode() == 1062) {
                                $update_message = '<div class="alert alert-danger">Duplicate entry: This payment method name already exists.</div>';
                            } else {
                                $update_message = '<div class="alert alert-danger">Database Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                            }
                        }
                        $stmt->close();
                    }
                } else {
                    $update_message = '<div class="alert alert-danger">Invalid file type or size.</div>';
                }
            }
            $check_stmt->close();
        }
    }

    // Toggle Method
    if (isset($_POST['toggle_method'])) {
        $method_id = (int)$_POST['toggle_method_id'];
        $new_status = isset($_POST['is_active']) ? 1 : 0;
        $stmt = $conn->prepare("UPDATE `payment_methods` SET `is_active` = ? WHERE `id` = ?");
        $stmt->bind_param('ii', $new_status, $method_id);
        if ($stmt->execute()) {
            header("Location: withdrawals.php?tab={$active_tab}&status=method_toggled");
            exit();
        }
        $stmt->close();
    }

    // Delete Method
    if (isset($_POST['delete_method'])) {
        $method_id = (int)$_POST['delete_method_id'];
        $stmt_get_img = $conn->prepare("SELECT image_url FROM `payment_methods` WHERE id = ?");
        $stmt_get_img->bind_param('i', $method_id);
        $stmt_get_img->execute();
        $result_img = $stmt_get_img->get_result()->fetch_assoc();
        $stmt_get_img->close();
        if ($result_img) {
            $file_path = '../webapp/' . $result_img['image_url'];
            if (file_exists($file_path)) unlink($file_path);
        }
        $stmt = $conn->prepare("DELETE FROM `payment_methods` WHERE id = ?");
        $stmt->bind_param('i', $method_id);
        if ($stmt->execute()) {
            header("Location: withdrawals.php?tab={$active_tab}&status=method_deleted");
            exit();
        }
        $stmt->close();
    }

    // Delete Withdrawal Request
    if (isset($_POST['delete_withdrawal'])) {
        $request_id = (int)$_POST['request_id'];
        $stmt = $conn->prepare("DELETE FROM `udro_history` WHERE id = ?");
        $stmt->bind_param('i', $request_id);
        if ($stmt->execute()) {
            header("Location: withdrawals.php?tab={$active_tab}" . ($active_tab === 'requests' && $status_filter !== 'pending' ? "&status={$status_filter}" : "") . "&status=request_deleted");
            exit();
        }
        $stmt->close();
    }
}

// === Fetch Data ===
 $current_min_withdrawal = 100;
 $result = $conn->query("SELECT setting_value FROM udro_limit WHERE setting_key = 'min_withdrawal'");
if ($result && $result->num_rows > 0) {
    $current_min_withdrawal = $result->fetch_assoc()['setting_value'];
}

 $status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
 $query = "SELECT w.*, u.first_name, u.profile_photo_url, u.today_monetag_ads, u.today_gigapub_ads, u.today_adexora_ads, u.today_onclckvd_ads FROM udro_history w JOIN users u ON w.user_id = u.chat_id";
if ($status_filter !== 'all') {
    $query .= " WHERE w.status = ?";
}
 $query .= " ORDER BY w.created_at DESC";
 $withdrawals = $conn->prepare($query);
if ($status_filter !== 'all') {
    $withdrawals->bind_param('s', $status_filter);
}
 $withdrawals->execute();
 $withdrawals = $withdrawals->get_result();

 $payment_methods_db = $conn->query("SELECT * FROM `payment_methods` ORDER BY is_active DESC, method_name ASC");
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* Dark Theme Palette */
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-header: #1e293b;
        
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;
        --primary-glow: rgba(99, 102, 241, 0.15);
        
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .withdrawals-page-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }
    .header-left { display: flex; align-items: center; gap: 0; }
    .page-title { font-size: 24px; font-weight: 700; color: var(--text-main); margin: 0; }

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
        white-space: nowrap;
    }
    .btn-back:hover { color: var(--text-main); background: var(--primary-glow); border-color: var(--primary); transform: translateX(-3px); }

    /* Tabs */
    .nav-tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 25px;
        border-bottom: 1px solid var(--border);
        padding-bottom: 15px;
        flex-wrap: wrap;
    }
    .tab-link {
        padding: 8px 20px;
        border-radius: 8px;
        background: transparent;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: 0.2s;
        border: 1px solid transparent;
    }
    .tab-link:hover { color: var(--text-main); background: rgba(255,255,255,0.02); }
    .tab-link.active { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3); }

    /* Alerts */
    .alert {
        padding: 12px 20px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
    .alert-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

    /* Cards */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }
    .panel-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }
    .panel-title { font-size: 16px; font-weight: 600; color: var(--text-main); margin: 0; }
    .panel-body { padding: 24px; }

    /* Forms */
    .form-inline {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 24px;
        background: rgba(255,255,255,0.02);
        padding: 15px;
        border-radius: 12px;
        border: 1px solid var(--border);
    }
    .form-control {
        background: #0f172a;
        border: 1px solid var(--border);
        color: #fff;
        padding: 10px 16px;
        border-radius: 8px;
        font-family: inherit;
        outline: none;
        font-size: 14px;
        flex: 1;
        min-width: 150px;
    }
    .form-control:focus { border-color: var(--primary); }
    
    .btn {
        padding: 6px 12px; /* Compact padding */
        border-radius: 6px;
        font-size: 11px; /* Small font */
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        text-decoration: none;
        white-space: nowrap;
    }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: #4f46e5; }
    .btn-success { background: var(--success); color: #fff; }
    .btn-success:hover { background: #059669; }
    .btn-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; }
    .btn-danger:hover { background: rgba(239, 68, 68, 0.2); }
    .btn-muted { background: rgba(255,255,255,0.05); color: var(--text-muted); }
    .btn-muted:hover { background: rgba(255,255,255,0.1); color: #fff; }

    /* Table */
    .table-responsive {
        overflow-x: auto;
    }
    .custom-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        min-width: 900px; /* Ensure enough width for text buttons */
    }
    .custom-table thead {
        background: #253146;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .custom-table th {
        text-align: left;
        padding: 12px 16px;
        font-weight: 600;
        color: var(--text-muted);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border);
    }
    .custom-table td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--border);
        color: var(--text-main);
        vertical-align: middle;
    }
    .custom-table tr:hover td { background: rgba(255,255,255,0.02); }

    /* Table Elements */
    .user-cell { display: flex; align-items: center; gap: 10px; }
    .user-avatar { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border); }
    .badge {
        padding:4px 8px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .badge-pending { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
    .badge-approved { background: rgba(16, 185, 129, 0.15); color: #34d399; }
    .badge-rejected { background: rgba(239, 68, 68, 0.15); color: #f87171; }
    
    .switch { position: relative; display: inline-block; width: 34px; height: 16px; }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #334155; transition: .4s; border-radius: 16px; }
    .slider:before { position: absolute; content: ""; height: 10px; width: 10px; left: 3px; bottom:3px; background-color: white; transition: .4s; border-radius: 50%; }
    input:checked + .slider { background-color: var(--success); }
    input:checked + .slider:before { transform: translateX(18px); }

    /* Action Buttons Container */
    .action-btns {
        display: flex;
        gap: 4px;
        justify-content: flex-end;
        flex-wrap: nowrap; /* Force one line on desktop */
        white-space: nowrap;
    }

    /* Search Bar */
    .search-bar { display: flex; gap: 10px; margin-bottom: 20px; }
    .search-input { flex:1; background: #0f172a; border:1px solid var(--border); padding: 10px 16px; border-radius: 8px; color: #fff; outline: none; }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .nav-tabs { overflow-x: auto; white-space: nowrap; padding-bottom: 10px; }
        .form-inline { flex-direction: column; align-items: stretch; }
        .form-control { width: 100%; }
        
        .custom-table thead { display: none; }
        .custom-table, .custom-table tbody, .custom-table tr, .custom-table td {
            display: block;
            width: 100%;
        }
        .custom-table tr {
            margin-bottom: 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 15px;
            background: rgba(255,255,255,0.01);
        }
        .custom-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: none;
            padding: 8px 0;
            text-align: right;
        }
        .custom-table td::before {
            content: attr(data-label);
            color: var(--text-muted);
            font-size: 11px;
            margin-right: 15px;
            font-weight: 600;
        }
        .user-cell, .method-cell { flex-direction: row-reverse; }
        
        /* Stack buttons on mobile */
        .action-btns {
            flex-wrap: wrap;
            flex-direction: column;
            width: 100%;
            margin-top: 10px;
            gap: 8px;
        }
        .btn {
            width: 100%;
            justify-content: center;
            padding: 10px;
            font-size: 12px;
        }
    }
</style>

<div class="withdrawals-page-container">
    <div class="page-header">
        <div class="header-left">
            <!-- Back Button -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h2 class="page-title">Liquidity Operations</h2>
        </div>
        
        <div style="font-size: 13px; color: var(--text-muted);">
            Current Min Limit: <strong style="color: var(--text-main);"><?= number_format($current_min_withdrawal, 2) ?> <?= $currency ?></strong>
        </div>
    </div>

    <div class="nav-tabs">
        <a href="withdrawals.php?tab=requests<?php echo $status_filter !== 'pending' ? "&status={$status_filter}" : ''; ?>" class="tab-link <?php echo $active_tab === 'requests' ? 'active' : ''; ?>">
            <i class="fas fa-list"></i> Withdrawal Requests
        </a>
        <a href="withdrawals.php?tab=methods" class="tab-link <?php echo $active_tab === 'methods' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card"></i> Payment Methods
        </a>
    </div>

    <?php
    if (isset($_GET['status'])) {
        $s = $_GET['status'];
        $msg = ''; $type = 'success';
        switch ($s) {
            case 'method_added':    $msg = 'Gateway integrated successfully!'; break;
            case 'method_toggled':  $msg = 'Gateway status updated!'; break;
            case 'method_deleted':  $msg = 'Gateway purged!'; break;
            case 'limit_updated':   $msg = 'Liquidity limit updated!'; break;
            case 'request_deleted': $msg = 'Transaction request removed!'; break;
            default: $msg = ''; $type = ''; break;
        }
        if ($msg) echo '<div class="alert ' . $type . '">' . htmlspecialchars($msg) . '</div>';
    }
    if (!empty($update_message)) echo $update_message;
    ?>

    <?php if ($active_tab === 'methods'): ?>
    <div class="card-panel">
        <div class="panel-header">
            <div class="panel-title">Manage Payment Gateways</div>
        </div>
        <div class="panel-body">
            <form method="POST" action="withdrawals.php" class="form-inline" enctype="multipart/form-data">
                <input type="hidden" name="current_tab" value="<?php echo $active_tab; ?>">
                <input type="text" name="method_name" class="form-control" placeholder="Method Name (e.g. Bkash)" required>
                <input type="number" name="method_limit" class="form-control" placeholder="Min. Limit" required step="any">
                <input type="file" name="image_file" required>
                <button type="submit" name="add_method" class="btn btn-primary"><i class="fas fa-plus"></i> Add Method</button>
            </form>

            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Method Name</th><th>Icon</th><th>Limit</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($payment_methods_db && $payment_methods_db->num_rows > 0): ?>
                            <?php while ($row_method = $payment_methods_db->fetch_assoc()): ?>
                            <tr>
                                <td data-label="Method Name" style="font-weight: 600;"><?php echo htmlspecialchars($row_method['method_name']); ?></td>
                                <td data-label="Icon">
                                    <img src="../webapp/<?php echo htmlspecialchars($row_method['image_url']); ?>" alt="Logo" style="width: 32px; height: 32px; border-radius: 6px;">
                                </td>
                                <td data-label="Limit" style="color: var(--primary);"><?php echo isset($row_method['method_limit']) ? htmlspecialchars($row_method['method_limit']) : '0'; ?></td>
                                <td data-label="Status">
                                    <form method="POST" action="withdrawals.php" style="display:inline-block;">
                                        <input type="hidden" name="current_tab"      value="<?php echo $active_tab; ?>">
                                        <input type="hidden" name="toggle_method"    value="1">
                                        <input type="hidden" name="toggle_method_id" value="<?php echo $row_method['id']; ?>">
                                        <label class="switch">
                                            <input type="checkbox" name="is_active" onchange="this.form.submit()" <?php echo $row_method['is_active'] ? 'checked' : ''; ?>>
                                            <span class="slider"></span>
                                        </label>
                                    </form>
                                </td>
                                <td data-label="Actions">
                                    <form method="POST" action="withdrawals.php" style="display:inline-block;" onsubmit="return confirm('Purge this protocol?');">
                                        <input type="hidden" name="current_tab"      value="<?php echo $active_tab; ?>">
                                        <input type="hidden" name="delete_method"    value="1">
                                        <input type="hidden" name="delete_method_id" value="<?php echo $row_method['id']; ?>">
                                        <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; padding: 40px; color: var(--text-muted);">No active payment gateways.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($active_tab === 'requests'): ?>
    <div class="card-panel">
        <div class="panel-header">
            <div class="panel-title">Withdrawal Requests</div>
            
            <form method="GET" action="withdrawals.php">
                <input type="hidden" name="tab" value="requests">
                <select name="status" id="status_filter" onchange="this.form.submit()" class="form-control" style="width: auto;">
                    <option value="pending"  <?php echo $status_filter === 'pending'  ? 'selected' : ''; ?>>Pending</option>
                    <option value="all"      <?php echo $status_filter === 'all'      ? 'selected' : ''; ?>>All</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </form>
        </div>
        
        <div class="panel-body">
            <div class="search-bar">
                <input type="text" id="reqSearch" class="search-input" placeholder="Search user, wallet or ID..." oninput="filterRequests()">
                <div id="reqCountBadge" style="background: rgba(255,255,255,0.05); padding: 8px 16px; border-radius: 8px; font-size: 13px; color: var(--text-muted); border: 1px solid var(--border);">
                    <?php echo ($withdrawals ? $withdrawals->num_rows : 0); ?> TXNs
                </div>
            </div>

            <div class="table-responsive">
                <table class="custom-table" id="requestsTable">
                    <thead>
                        <tr>
                            <th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>Wallet</th><th>Date</th><th>Status</th><th>Tasks</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="requestsBody">
                        <?php if ($withdrawals && $withdrawals->num_rows > 0): ?>
                            <?php while ($row = $withdrawals->fetch_assoc()): ?>
                                <?php
                                    $today_count = ($row['today_monetag_ads'] ?? 0) + ($row['today_gigapub_ads'] ?? 0) + ($row['today_adexora_ads'] ?? 0) + ($row['today_onclckvd_ads'] ?? 0);

                                    $task_count_query = $conn->prepare("SELECT COUNT(*) as total FROM ad_logs WHERE chat_id = ?");
                                    $task_count_query->bind_param('i', $row['user_id']);
                                    $task_count_query->execute();
                                    $total_tasks = $task_count_query->get_result()->fetch_assoc()['total'];
                                    $task_count_query->close();

                                    $tg_count_query = $conn->prepare("SELECT COUNT(*) as total FROM completed_tasks WHERE user_id = ?");
                                    $tg_count_query->bind_param('i', $row['user_id']);
                                    $tg_count_query->execute();
                                    $telegram_tasks = (int)$tg_count_query->get_result()->fetch_assoc()['total'];
                                    $tg_count_query->close();

                                    $row_date_ts = strtotime($row['created_at']);
                                ?>
                                <tr
                                    data-name="<?php echo strtolower(htmlspecialchars($row['first_name'])); ?>"
                                    data-method="<?php echo strtolower(htmlspecialchars($row['method'])); ?>"
                                    data-account="<?php echo strtolower(htmlspecialchars($row['account_number'])); ?>"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                    data-date="<?php echo $row_date_ts; ?>"
                                >
                                    <td data-label="ID" style="font-family: monospace; color: var(--text-muted);">#<?php echo $row['id']; ?></td>
                                    <td data-label="User">
                                        <div class="user-cell">
                                            <img src="<?php echo htmlspecialchars($row['profile_photo_url'] ?? 'https://i.ibb.co/6bs2wVq/images.png'); ?>" class="user-avatar">
                                            <span class="req-name-text" style="font-weight: 500;"><?php echo htmlspecialchars($row['first_name']); ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Amount" style="color: var(--primary); font-weight: 600;">
                                        <?php echo number_format($row['amount'], 2); ?> <?php echo $currency; ?>
                                    </td>
                                    <td data-label="Method">
                                        <div class="method-cell" style="display:flex; align-items:center; gap:8px;">
                                            <img src="../webapp/assets/<?php echo strtolower(htmlspecialchars($row['method'])); ?>.png" alt="Method" style="width:24px; height:24px; border-radius:4px; object-fit:contain;" onerror="this.style.display='none'">
                                            <span class="req-method-text" style="font-size: 12px;"><?php echo htmlspecialchars($row['method']); ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Wallet">
                                        <code style="background:rgba(255,255,255,0.05); padding:4px 8px; border-radius:4px; font-size:11px; display:block;">
                                            <?php echo htmlspecialchars($row['account_number']); ?>
                                        </code>
                                    </td>
                                    <td data-label="Date">
                                        <div style="font-size: 12px;"><?php echo date("d M Y", $row_date_ts); ?></div>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge badge-<?php echo htmlspecialchars($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                    </td>
                                    <td data-label="Tasks">
                                        <div style="display:flex; gap:4px; flex-wrap: wrap; max-width: 100px;">
                                            <span style="background:rgba(255,255,255,0.05); padding:2px 6px; border-radius:4px; font-size:9px;" title="Today"><i class="fas fa-sun" style="color:var(--warning)"></i> <?php echo $today_count; ?></span>
                                            <span style="background:rgba(255,255,255,0.05); padding:2px 6px; border-radius:4px; font-size:9px;" title="Total"><i class="fas fa-layer-group"></i> <?php echo $total_tasks; ?></span>
                                            <span style="background:rgba(255,255,255,0.05); padding:2px 6px; border-radius:4px; font-size:9px;" title="Telegram"><i class="fab fa-telegram" style="color:var(--primary)"></i> <?php echo $telegram_tasks; ?></span>
                                        </div>
                                    </td>
                                    <td data-label="Action">
                                        <div class="action-btns">
                                            <!-- Task History -->
                                            <a href="task_history.php?user_id=<?php echo $row['user_id']; ?>&from=withdrawals" class="btn btn-muted">
                                                <i class="fas fa-eye"></i> Task History
                                            </a>

                                            <?php if ($row['status'] === 'pending'): ?>
                                                <!-- Paid (Approve) -->
                                                <form method="POST" action="withdrawals.php">
                                                    <input type="hidden" name="current_tab" value="<?php echo $active_tab; ?>">
                                                    <input type="hidden" name="request_id"  value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="action" value="approve" class="btn btn-success">
                                                        <i class="fas fa-check"></i> Paid
                                                    </button>
                                                </form>

                                                <!-- Rejected (Reject) -->
                                                <form method="POST" action="withdrawals.php">
                                                    <input type="hidden" name="current_tab" value="<?php echo $active_tab; ?>">
                                                    <input type="hidden" name="request_id"  value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="action" value="reject" class="btn btn-danger">
                                                        <i class="fas fa-times"></i> Rejected
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Deleted (Delete) -->
                                            <form method="POST" action="withdrawals.php" onsubmit="return confirm('Purge transaction?');">
                                                <input type="hidden" name="current_tab"       value="<?php echo $active_tab; ?>">
                                                <input type="hidden" name="delete_withdrawal" value="1">
                                                <input type="hidden" name="request_id"        value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn btn-muted">
                                                    <i class="fas fa-trash"></i> Deleted
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="9" style="text-align:center; padding: 50px; color: var(--text-muted);">No pending transaction requests found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div id="noReqResults" style="display:none; text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fas fa-search" style="font-size: 24px; opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                No matching transactions found.
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Simple search highlight and filter logic
function hl(text, kw) {
    if (!kw) return text;
    return text.replace(new RegExp('(' + kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi'),
        '<span style="background:var(--primary-glow); color:#fff; padding:0 2px; border-radius:2px;">$1</span>');
}

function filterRequests() {
    const searchVal = (document.getElementById('reqSearch')?.value || '').toLowerCase().trim();
    const tbody     = document.getElementById('requestsBody');
    const badge     = document.getElementById('reqCountBadge');
    const noResults = document.getElementById('noReqResults');

    if (!tbody) return;

    const rows = Array.from(tbody.querySelectorAll('tr[data-name]'));

    rows.forEach(row => {
        const name    = row.getAttribute('data-name')    || '';
        const method  = row.getAttribute('data-method')  || '';
        const account = row.getAttribute('data-account') || '';
        const match   = !searchVal || name.includes(searchVal) || method.includes(searchVal) || account.includes(searchVal);
        row.style.display = match ? '' : 'none';

        [
            { sel: '.req-name-text',    raw: row.getAttribute('data-name')    },
            { sel: '.req-method-text',  raw: row.getAttribute('data-method')  },
        ].forEach(({ sel, raw }) => {
            const el = row.querySelector(sel);
            if (!el) return;
            const orig = el.getAttribute('data-orig') || el.textContent.trim();
            el.setAttribute('data-orig', orig);
            el.innerHTML = (match && searchVal) ? hl(orig, searchVal) : orig;
        });
    });

    const visible = rows.filter(r => r.style.display !== 'none');
    // Sort logic omitted for brevity, relying on DB order unless sort selected
    
    if (badge) badge.textContent = visible.length + ' TXNs';
    if (noResults) noResults.style.display = (visible.length === 0 && searchVal !== '') ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('requestsBody')) filterRequests();
});
</script>

<?php
require_once 'includes/footer.php';
ob_end_flush();
?>