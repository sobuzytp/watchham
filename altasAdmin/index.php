<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

// --- PHP FUNCTIONS (Unchanged Logic) ---

function get_count_from_table($conn, $tableName, $whereClause = "") {
    $checkTable = $conn->query("SHOW TABLES LIKE '{$tableName}'");
    if ($checkTable->num_rows > 0) {
        $query = "SELECT COUNT(*) as count FROM {$tableName}";
        if (!empty($whereClause)) $query .= " " . $whereClause;
        $result = $conn->query($query);
        return $result ? $result->fetch_assoc()['count'] : 0;
    }
    return 0;
}

function get_total_amount_from_table($conn, $tableName, $amountColumn = 'amount', $whereClause = "") {
    $checkTable = $conn->query("SHOW TABLES LIKE '{$tableName}'");
    if ($checkTable->num_rows > 0) {
        $checkColumn = $conn->query("SHOW COLUMNS FROM {$tableName} LIKE '{$amountColumn}'");
        if ($checkColumn->num_rows > 0) {
            $query = "SELECT SUM({$amountColumn}) as total FROM {$tableName}";
            if (!empty($whereClause)) $query .= " " . $whereClause;
            $result = $conn->query($query);
            return $result ? ($result->fetch_assoc()['total'] ?? 0) : 0;
        }
    }
    return 0;
}

function get_referral_commission_rate($conn) {
    $commission_rate = 10.00;
    $checkTable = $conn->query("SHOW TABLES LIKE 'refer_commission'");
    if ($checkTable->num_rows > 0) {
        $result = $conn->query("SELECT commission_rate FROM refer_commission LIMIT 1");
        if ($result && $row = $result->fetch_assoc()) {
            $commission_rate = $row['commission_rate'];
        }
    }
    return $commission_rate;
}

function get_total_ad_views($conn) {
    $total_views = 0;
    $check_gigapub_table = $conn->query("SHOW TABLES LIKE 'website_ads'");
    $check_column = $conn->query("SHOW COLUMNS FROM `website_ads` LIKE 'completion_count'");
    
    if ($check_gigapub_table->num_rows > 0 && $check_column->num_rows > 0) {
        $gigapub_views_query = "SELECT SUM(completion_count) as gigapub_views FROM website_ads";
        $gigapub_result = $conn->query($gigapub_views_query);
        $gigapub_views = $gigapub_result ? ($gigapub_result->fetch_assoc()['gigapub_views'] ?? 0) : 0;
        $total_views = $gigapub_views;
    }
    return $total_views;
}

function get_vpn_status_info($conn) {
    $status = 'off';
    $country = 'N/A';
    $checkTable = $conn->query("SHOW TABLES LIKE 'vpn_control'");
    if ($checkTable->num_rows > 0) {
        $result = $conn->query("SELECT vpn_required_status, required_country FROM vpn_control LIMIT 1");
        if ($result && $row = $result->fetch_assoc()) {
            $status = $row['vpn_required_status'];
            $country = $row['required_country'] ?? 'N/A';
        }
    }
    return ['status' => $status, 'country' => $country];
}

function get_device_info($conn) {
    $deviceInfo = ['Desktop' => 0, 'Mobile' => 0, 'Other' => 0];
    $checkTable = $conn->query("SHOW TABLES LIKE 'users'");
    if ($checkTable->num_rows > 0) {
        $mobile_count_query = "SELECT COUNT(*) as count FROM users WHERE device_name LIKE '%Android%' OR device_name LIKE '%iPhone%' OR device_name LIKE '%iPad%' OR device_name LIKE '%iOS%'";
        $result = $conn->query($mobile_count_query);
        if ($result) $deviceInfo['Mobile'] = (int)$result->fetch_assoc()['count'];
        
        $desktop_count_query = "SELECT COUNT(*) as count FROM users WHERE device_name LIKE '%Windows%' OR device_name LIKE '%Linux%' OR device_name LIKE '%Macintosh%'";
        $result = $conn->query($desktop_count_query);
        if ($result) $deviceInfo['Desktop'] = (int)$result->fetch_assoc()['count'];

        $total_users_query = "SELECT COUNT(*) as count FROM users";
        $result = $conn->query($total_users_query);
        $total_users = $result ? (int)$result->fetch_assoc()['count'] : 0;
        $deviceInfo['Other'] = $total_users - ($deviceInfo['Mobile'] + $deviceInfo['Desktop']);
    }
    return $deviceInfo;
}

 $total_users = get_count_from_table($conn, 'users');
 $pending_withdrawals_count = get_count_from_table($conn, 'udro_history', "WHERE status='pending'");
 $pending_withdrawals_amount = get_total_amount_from_table($conn, 'udro_history', 'amount', "WHERE status='pending'");
 $pending_tickets = get_count_from_table($conn, 'support_tickets', "WHERE reply IS NULL OR reply = ''");

 $online_users = 0;
 $checkTable = $conn->query("SHOW TABLES LIKE 'users'");
if ($checkTable->num_rows > 0) {
    $sql_online = "SELECT COUNT(*) as online_count FROM users WHERE last_activity >= NOW() - INTERVAL 5 MINUTE";
    $result_online = $conn->query($sql_online);
    if ($result_online) {
        $row_online = $result_online->fetch_assoc();
        $online_users = $row_online['online_count'];
    }
}

 $gigapub_tasks_total = get_count_from_table($conn, 'website_ads');
 $telegram_tasks_total = get_count_from_table($conn, 'telegram_tasks');
 $total_ads = $gigapub_tasks_total;
 $gigapub_limit = 0;
 $result = $conn->query("SELECT network_name, ad_limit FROM olladsid WHERE network_name = 'gigapub'");
if ($result) {
    if ($row = $result->fetch_assoc()) {
        $gigapub_limit = $row['ad_limit'];
    }
}
 $total_ad_views = get_total_ad_views($conn);
 $vpn_status_info = get_vpn_status_info($conn);
 $device_info = get_device_info($conn);
 $referral_commission_rate = get_referral_commission_rate($conn);
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    :root {
        /* --- DARK THEME PALETTE --- */
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-sidebar: #0f172a;
        
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;
        --primary-glow: rgba(99, 102, 241, 0.2);
        
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --purple: #8b5cf6;
        --teal: #14b8a6;
        --slate: #64748b;

        --border: rgba(255, 255, 255, 0.08);
        --shadow-sm: 0 4px 6px -1px rgba(0, 0, 0, 0.5);
        --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    body {
        margin: 0;
        padding: 0;
        background-color: var(--bg-body);
        font-family: 'Inter', sans-serif;
        color: var(--text-main);
        -webkit-font-smoothing: antialiased;
    }

    .dashboard-wrapper {
        max-width: 1400px;
        margin: 40px auto;
        padding: 0 24px;
    }

    .dash-header {
        margin-bottom: 32px;
    }
    .dash-header h1 {
        font-size: 28px;
        font-weight: 700;
        margin: 0;
        color: var(--text-main);
    }
    .dash-header p {
        color: var(--text-muted);
        margin-top: 8px;
        font-size: 15px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        margin-top: 40px;
    }
    .section-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-main);
        position: relative;
        padding-left: 12px;
    }
    .section-title::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        height: 18px;
        width: 4px;
        background: var(--primary);
        border-radius: 2px;
    }

    .grid-4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; }
    /* Network Analytics Grid: Changed to grid-auto to fit items nicely in rows */
    .grid-analytics { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; } 
    
    .grid-auto { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }

    /* Vertical Card Styles (For Core Metrics) */
    .card {
        background: var(--bg-card);
        border-radius: var(--radius);
        padding: 24px;
        text-decoration: none;
        color: inherit;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--border);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
        border-color: rgba(255,255,255,0.15);
        background: #253146;
    }

    .card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    .card-title {
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-muted);
    }

    .icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: white;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        background: linear-gradient(135deg, var(--bg-sidebar) 0%, #000 100%);
    }
    
    /* Dark Gradients */
    .bg-blue { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); }
    .bg-green { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
    .bg-red { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); }
    .bg-purple { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
    .bg-orange { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
    .bg-teal { background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%); }
    .bg-slate { background: linear-gradient(135deg, #64748b 0%, #475569 100%); }

    .card-value {
        font-size: 32px;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 8px;
        line-height: 1.1;
    }
    .card-desc {
        font-size: 14px;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
    .dot.active { background-color: var(--success); box-shadow: 0 0 8px var(--success); }
    .dot.warn { background-color: var(--warning); box-shadow: 0 0 8px var(--warning); }
    .dot.danger { background-color: var(--danger); box-shadow: 0 0 8px var(--danger); }

    /* --- Compact Horizontal Config Cards --- */
    /* This style is used for Network Analytics now */
    .config-card {
        padding: 18px 20px; /* Compact padding */
        display: flex;
        align-items: center;
        gap: 16px;
        text-decoration: none;
        color: inherit;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        transition: 0.3s;
    }

    .config-card:hover {
        background: #253146;
        border-color: rgba(255,255,255,0.2);
        transform: translateY(-3px);
    }

    .config-card:hover .icon-box {
        transform: scale(1.1);
    }
    
    .config-text h4 { margin: 0; font-size: 15px; font-weight: 600; color: var(--text-main); }
    .config-text p { margin: 2px 0 0; font-size: 13px; color: var(--text-muted); }

    .badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        background: rgba(99, 102, 241, 0.15);
        color: #818cf8;
        border: 1px solid rgba(99, 102, 241, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .dashboard-wrapper { padding: 0 16px; margin-top: 20px; }
        .dash-header h1 { font-size: 24px; }
        .grid-4, .grid-analytics, .grid-auto { grid-template-columns: 1fr; }
    }
</style>

<div class="dashboard-wrapper">

    <!-- Header -->
    <div class="dash-header">
        <h1>Admin Dashboard</h1>
        <p>Overview of your platform performance and settings.</p>
    </div>

    <!-- Section 1: Core Metrics -->
    <div class="section-header">
        <span class="section-title">Core Metrics</span>
    </div>
    
    <div class="grid-4">
        <!-- Users Card -->
        <a href="users.php" class="card">
            <div class="card-top">
                <span class="card-title">Total Users</span>
                <div class="icon-box bg-blue"><i class="fas fa-users"></i></div>
            </div>
            <div class="card-value"><?= number_format($total_users); ?></div>
            <div class="card-desc">
                <span class="dot active"></span>
                <span><?= number_format($online_users); ?> active now</span>
            </div>
        </a>

        <!-- Withdrawals Card -->
        <a href="withdrawals.php?status=pending" class="card">
            <div class="card-top">
                <span class="card-title">Pending Withdrawals</span>
                <div class="icon-box bg-green"><i class="fas fa-wallet"></i></div>
            </div>
            <div class="card-value">$<?= number_format($pending_withdrawals_amount, 2); ?></div>
            <div class="card-desc">
                <?php if($pending_withdrawals_count > 0): ?>
                    <span class="dot warn"></span>
                    <span style="color: var(--warning);"><?= $pending_withdrawals_count; ?> requests</span>
                <?php else: ?>
                    <span style="color: var(--success);">All cleared</span>
                <?php endif; ?>
            </div>
        </a>

        <!-- Support Card -->
        <a href="support.php" class="card">
            <div class="card-top">
                <span class="card-title">Support Tickets</span>
                <div class="icon-box bg-red"><i class="fas fa-headset"></i></div>
            </div>
            <div class="card-value"><?= number_format($pending_tickets); ?></div>
            <div class="card-desc">
                <?php if($pending_tickets > 0): ?>
                    <span class="dot danger"></span>
                    <span style="color: var(--danger);">Needs Attention</span>
                <?php else: ?>
                    <span>Resolved</span>
                <?php endif; ?>
            </div>
        </a>

        <!-- VPN Card -->
        <a href="vpn_settings.php" class="card">
            <div class="card-top">
                <span class="card-title">VPN Status</span>
                <div class="icon-box bg-purple"><i class="fas fa-shield-alt"></i></div>
            </div>
            <div class="card-value" style="font-size: 24px; margin-top: 6px;">
                <?= strtoupper($vpn_status_info['status']) ?>
            </div>
            <div class="card-desc">
                <?php if($vpn_status_info['status'] == 'on'): ?>
                    <span>Region: <?= $vpn_status_info['country'] ?></span>
                <?php else: ?>
                    <span>Disabled</span>
                <?php endif; ?>
            </div>
        </a>
    </div>

    <!-- Section 2: Network Analytics (Compact Layout) -->
    <div class="section-header">
        <span class="section-title">Network Analytics</span>
    </div>

    <!-- All 4 items are now in the same grid with horizontal compact style -->
    <div class="grid-analytics">
        
        <!-- Ad Network (Horizontal Compact) -->
        <a href="monitag_settings.php" class="config-card">
            <div class="icon-box bg-teal"><i class="fas fa-satellite-dish"></i></div>
            <div class="config-text">
                <h4>Ad Network</h4>
                <p>Manage Settings</p>
            </div>
            <i class="fas fa-chevron-right" style="margin-left: auto; color: var(--text-muted); font-size: 14px;"></i>
        </a>

        <!-- Smart Link (Horizontal Compact) -->
        <a href="webvisit_admin.php" class="config-card">
            <div class="icon-box bg-blue"><i class="fas fa-link"></i></div>
            <div class="config-text">
                <h4>Smart Link</h4>
                <p>Manage Web Visits</p>
            </div>
            <i class="fas fa-chevron-right" style="margin-left: auto; color: var(--text-muted); font-size: 14px;"></i>
        </a>

        <!-- Telegram Tasks (Horizontal Compact) -->
        <a href="telegram_tasks.php" class="config-card">
            <div class="icon-box bg-blue"><i class="fab fa-telegram-plane"></i></div>
            <div class="config-text">
                <h4>Telegram Tasks</h4>
                <p><?= number_format($telegram_tasks_total); ?> Active</p>
            </div>
            <i class="fas fa-chevron-right" style="margin-left: auto; color: var(--text-muted); font-size: 14px;"></i>
        </a>

        <!-- Referral Rate (Horizontal Compact) -->
        <a href="referral_settings.php" class="config-card">
            <div class="icon-box bg-orange"><i class="fas fa-gift"></i></div>
            <div class="config-text">
                <h4>Referral Rate</h4>
                <p>Current: <?= number_format($referral_commission_rate, 2); ?>%</p>
            </div>
            <i class="fas fa-chevron-right" style="margin-left: auto; color: var(--text-muted); font-size: 14px;"></i>
        </a>

    </div>

    <!-- Section 3: System Config -->
    <div class="section-header">
        <span class="section-title">System Configuration</span>
    </div>

    <div class="grid-auto">
        <a href="currency_settings.php" class="card config-card">
            <div class="icon-box bg-green"><i class="fas fa-coins"></i></div>
            <div class="config-text">
                <h4>Language and Token</h4>
                <p>Manage currency and Language</p>
            </div>
        </a>

        <a href="bot_token.php" class="card config-card">
            <div class="icon-box bg-purple"><i class="fas fa-microchip"></i></div>
            <div class="config-text">
                <h4>API Settings</h4>
                <p>Bot tokens & IDs</p>
            </div>
        </a>

        <a href="bot_color.php" class="card config-card">
            <div class="icon-box bg-red"><i class="fas fa-swatchbook"></i></div>
            <div class="config-text">
                <h4>Colour Setting</h4>
                <p>Theme customization</p>
            </div>
        </a>

        <a href="all_settings.php" class="card config-card">
            <div class="icon-box bg-slate"><i class="fas fa-sliders-h"></i></div>
            <div class="config-text">
                <h4>Global Settings</h4>
                <p>Core configuration</p>
            </div>
        </a>

        <a href="notifications.php" class="card config-card">
            <div class="icon-box bg-blue"><i class="fas fa-broadcast-tower"></i></div>
            <div class="config-text">
                <h4>Notifications</h4>
                <p>Push alerts</p>
            </div>
        </a>

        <a href="notice.php" class="card config-card">
            <div class="icon-box bg-teal"><i class="fas fa-file-signature"></i></div>
            <div class="config-text">
                <h4>Notices</h4>
                <p>Frontend updates</p>
            </div>
        </a>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>