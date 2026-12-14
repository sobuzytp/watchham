<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
$conn = $conn_header;

// UTF-8 support
$conn->set_charset("utf8mb4");

$message = '';

// ══════════════════════════════════════════════
// AUTO-CREATE REQUIRED TABLES
// ══════════════════════════════════════════════

// 1. Popup Tasks Table
$conn->query("CREATE TABLE IF NOT EXISTS popup_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    frequency INT NOT NULL DEFAULT 10,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    logo_url VARCHAR(255) DEFAULT NULL,
    link_url VARCHAR(255),
    reward_points DECIMAL(10,4) DEFAULT 0.0000,
    status ENUM('on', 'off') DEFAULT 'on'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 2. Task Proofs Table
$conn->query("CREATE TABLE IF NOT EXISTS task_proofs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    milestone INT NOT NULL,
    image_hash VARCHAR(64) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// 3. Default data for popup_tasks
$check_task = $conn->query("SELECT id FROM popup_tasks LIMIT 1");
if ($check_task && $check_task->num_rows == 0) {
    $conn->query("INSERT INTO popup_tasks (frequency, title, description, logo_url, link_url)
                  VALUES (10, 'Special Click Task', 'Complete the task and upload a screenshot to continue earning!', '', '')");
}

// ══════════════════════════════════════════════
// AUTO-PATCH COLUMNS FOR ALL AD NETWORK TABLES
// ══════════════════════════════════════════════

// FIX #3: 'igapub' → 'gigapub' (typo fix)
$networks = ['monetag', 'gigapub', 'adexora', 'onclckvd', 'adsgram', 'richads'];

foreach ($networks as $nw) {
    $table = "ad_settings_$nw";
    $check_table = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check_table && $check_table->num_rows > 0) {
        // Patch wait_time column
        $check_col = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'wait_time'");
        if ($check_col && $check_col->num_rows == 0) {
            $conn->query("ALTER TABLE `$table` ADD COLUMN `wait_time` INT DEFAULT 5");
        }
    }
}

// FIX #2: Patch app_id column for richads specifically
$check_richads_table = $conn->query("SHOW TABLES LIKE 'ad_settings_richads'");
if ($check_richads_table && $check_richads_table->num_rows > 0) {
    $check_app_col = $conn->query("SHOW COLUMNS FROM `ad_settings_richads` LIKE 'app_id'");
    if ($check_app_col && $check_app_col->num_rows == 0) {
        $conn->query("ALTER TABLE `ad_settings_richads` ADD COLUMN `app_id` VARCHAR(100) DEFAULT ''");
    }
}

// ══════════════════════════════════════════════
// HANDLE FORM: Update Ad Network Settings
// ══════════════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {

    function updateNetwork($conn, $table, $prefix, $has_add_after = false, $has_app_id = false) {
        $ad_id     = trim($_POST[$prefix . '_ad_id']    ?? '');
        $reward    = (float)($_POST[$prefix . '_reward'] ?? 0);
        $daily     = (int)($_POST[$prefix . '_daily']   ?? 0);
        $hourly    = (int)($_POST[$prefix . '_hourly']  ?? 0);
        $wait_time = (int)($_POST[$prefix . '_wait']    ?? 5);
        $status    = $_POST[$prefix . '_status']        ?? 'off';
        $app_id    = $has_app_id ? trim($_POST[$prefix . '_app_id'] ?? '') : '';

        // Ensure wait_time column exists
        $check_col = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'wait_time'");
        if ($check_col && $check_col->num_rows == 0) {
            $conn->query("ALTER TABLE `$table` ADD COLUMN `wait_time` INT DEFAULT 5");
        }

        // Ensure app_id column exists for richads
        if ($has_app_id) {
            $check_app = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'app_id'");
            if ($check_app && $check_app->num_rows == 0) {
                $conn->query("ALTER TABLE `$table` ADD COLUMN `app_id` VARCHAR(100) DEFAULT ''");
            }
        }

        // Insert row if empty
        $check = $conn->query("SELECT id FROM $table LIMIT 1");
        if ($check && $check->num_rows == 0) {
            if ($has_app_id) {
                $conn->query("INSERT INTO $table (ad_id, app_id, reward_amount, daily_limit, hourly_limit, status, wait_time)
                              VALUES ('$ad_id', '$app_id', $reward, $daily, $hourly, '$status', $wait_time)");
            } elseif ($has_add_after) {
                $conn->query("INSERT INTO $table (ad_id, reward_amount, daily_limit, hourly_limit, add_after, status, wait_time)
                              VALUES ('$ad_id', $reward, $daily, $hourly, 1, '$status', $wait_time)");
            } else {
                $conn->query("INSERT INTO $table (ad_id, reward_amount, daily_limit, hourly_limit, status, wait_time)
                              VALUES ('$ad_id', $reward, $daily, $hourly, '$status', $wait_time)");
            }
        }

        // Update
        if ($has_app_id) {
            $stmt = $conn->prepare("UPDATE $table SET ad_id=?, app_id=?, reward_amount=?, daily_limit=?, hourly_limit=?, status=?, wait_time=? LIMIT 1");
            $stmt->bind_param("ssdiisi", $ad_id, $app_id, $reward, $daily, $hourly, $status, $wait_time);
        } elseif ($has_add_after) {
            $add_after = (int)($_POST[$prefix . '_add_after'] ?? 1);
            $stmt = $conn->prepare("UPDATE $table SET ad_id=?, reward_amount=?, daily_limit=?, hourly_limit=?, add_after=?, status=?, wait_time=? LIMIT 1");
            $stmt->bind_param("sdiissi", $ad_id, $reward, $daily, $hourly, $add_after, $status, $wait_time);
        } else {
            $stmt = $conn->prepare("UPDATE $table SET ad_id=?, reward_amount=?, daily_limit=?, hourly_limit=?, status=?, wait_time=? LIMIT 1");
            $stmt->bind_param("sdiisi", $ad_id, $reward, $daily, $hourly, $status, $wait_time);
        }
        return $stmt->execute();
    }

    $m    = updateNetwork($conn, 'ad_settings_monetag',  'monetag');
    $g    = updateNetwork($conn, 'ad_settings_gigapub',  'gigapub');
    $a    = updateNetwork($conn, 'ad_settings_adexora',  'adexora',  true);
    $o    = updateNetwork($conn, 'ad_settings_onclckvd', 'onclckvd');
    $ads  = updateNetwork($conn, 'ad_settings_adsgram',  'adsgram');
    $rich = updateNetwork($conn, 'ad_settings_richads',  'richads',  false, true);

    if ($m && $g && $a && $o && $ads && $rich) {
        $message = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Network Protocols Updated Successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Error updating settings. Check database connection.</div>';
    }
}

// ══════════════════════════════════════════════
// HANDLE FORM: Update Task Settings
// ══════════════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task_settings'])) {
    $freq   = (int)$_POST['task_frequency'];
    $title  = $conn->real_escape_string($_POST['task_title']);
    $desc   = $conn->real_escape_string($_POST['task_desc']);
    $reward = (float)$_POST['task_reward'];
    $status = $_POST['task_status'];

    $conn->query("UPDATE popup_tasks SET frequency=$freq, title='$title', description='$desc', reward_points=$reward, status='$status' LIMIT 1");
    $message = '<div class="alert alert-success"><i class="fas fa-tasks"></i> Dynamic Task Protocol Updated Successfully!</div>';
}

// ══════════════════════════════════════════════
// HANDLE FORM: Proof Deletions
// ══════════════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_single_proof'])) {
        $proof_id = (int)$_POST['proof_id'];
        $conn->query("DELETE FROM task_proofs WHERE id = $proof_id");
        $message = '<div class="alert alert-success" style="color:#ef4444;background:rgba(239,68,68,0.1);border-color:rgba(239,68,68,0.2);"><i class="fas fa-trash"></i> Proof Deleted Successfully!</div>';
    }
    if (isset($_POST['delete_user_proofs'])) {
        $target_uid = $conn->real_escape_string($_POST['target_uid']);
        $conn->query("DELETE FROM task_proofs WHERE user_id = '$target_uid'");
        $message = '<div class="alert alert-success" style="color:#f59e0b;background:rgba(245,158,11,0.1);border-color:rgba(245,158,11,0.2);"><i class="fas fa-user-slash"></i> All proofs for user ' . $target_uid . ' deleted!</div>';
    }
    if (isset($_POST['delete_all_proofs'])) {
        $conn->query("DELETE FROM task_proofs");
        $message = '<div class="alert alert-success" style="color:#ef4444;background:rgba(239,68,68,0.1);border-color:rgba(239,68,68,0.2);"><i class="fas fa-bomb"></i> ALL proofs permanently deleted!</div>';
    }
}

// ══════════════════════════════════════════════
// HANDLE FORM: Resets
// ══════════════════════════════════════════════

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset_daily'])) {
        $conn->query("UPDATE users SET today_monetag_ads=0, today_gigapub_ads=0, today_adexora_ads=0, today_onclckvd_ads=0, today_adsgram_ads=0, today_richads_ads=0");
        $message = '<div class="alert alert-success"><i class="fas fa-sync-alt"></i> Global Daily Limits Reset Successfully!</div>';
    }
    if (isset($_POST['reset_hourly'])) {
        $conn->query("UPDATE users SET today_monetag_hourly=0, today_gigapub_hourly=0, today_adexora_hourly=0, today_onclckvd_hourly=0, today_adsgram_hourly=0, today_richads_hourly=0");
        $message = '<div class="alert alert-success"><i class="fas fa-sync-alt"></i> Global Hourly Limits Reset Successfully!</div>';
    }
}

// ══════════════════════════════════════════════
// DATA FETCH
// ══════════════════════════════════════════════

$current_view = $_GET['view'] ?? 'settings';

$pending_count_res = $conn->query("SELECT COUNT(id) as total FROM task_proofs");
$total_pending = $pending_count_res->fetch_assoc()['total'] ?? 0;

$search_uid   = $_GET['search_uid'] ?? '';
$where_clause = "1=1";
if (!empty($search_uid)) {
    $safe_uid      = $conn->real_escape_string($search_uid);
    $where_clause .= " AND user_id = '$safe_uid'";
}
$pending_proofs = $conn->query("SELECT * FROM task_proofs WHERE $where_clause ORDER BY created_at DESC");

if ($current_view === 'settings') {
    // শুধু আজকের data গণনা করো — last_ad_date = today যাদের
    $today_date  = date('Y-m-d');
    $stats_query = $conn->query("SELECT
        SUM(today_monetag_ads)  as m_total,
        SUM(today_gigapub_ads)  as g_total,
        SUM(today_adexora_ads)  as a_total,
        SUM(today_onclckvd_ads) as o_total,
        SUM(today_adsgram_ads)  as ads_total,
        SUM(today_richads_ads)  as rich_total
        FROM users
        WHERE last_ad_date = '$today_date'");
    $stats = $stats_query->fetch_assoc();

    $m_views    = $stats['m_total']    ?? 0;
    $g_views    = $stats['g_total']    ?? 0;
    $a_views    = $stats['a_total']    ?? 0;
    $o_views    = $stats['o_total']    ?? 0;
    $ads_views  = $stats['ads_total']  ?? 0;
    $rich_views = $stats['rich_total'] ?? 0;

    function getSettings($conn, $table) {
        $res = $conn->query("SELECT * FROM $table LIMIT 1");
        if ($res && $res->num_rows > 0) return $res->fetch_assoc();
        return ['ad_id'=>'', 'app_id'=>'', 'reward_amount'=>0.10, 'daily_limit'=>20, 'hourly_limit'=>5, 'add_after'=>1, 'status'=>'off', 'wait_time'=>5];
    }

    $monetag  = getSettings($conn, 'ad_settings_monetag');
    $gigapub  = getSettings($conn, 'ad_settings_gigapub');
    $adexora  = getSettings($conn, 'ad_settings_adexora');
    $onclckvd = getSettings($conn, 'ad_settings_onclckvd');
    $adsgram  = getSettings($conn, 'ad_settings_adsgram');
    $richads  = getSettings($conn, 'ad_settings_richads');

    $task_settings_req = $conn->query("SELECT * FROM popup_tasks LIMIT 1");
    $task_settings = ($task_settings_req && $task_settings_req->num_rows > 0)
        ? $task_settings_req->fetch_assoc()
        : ['frequency'=>10, 'title'=>'', 'description'=>'', 'reward_points'=>0, 'status'=>'off'];
}
?>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        --bg-body:    #0f172a;
        --bg-card:    #1e293b;
        --bg-input:   #0f172a;
        --text-main:  #f1f5f9;
        --text-muted: #94a3b8;
        --primary:    #6366f1;
        --primary-hover: #4f46e5;
        --primary-glow:  rgba(99, 102, 241, 0.15);
        --success:    #10b981;
        --danger:     #ef4444;
        --warning:    #f59e0b;
        --border:     rgba(255,255,255,0.08);
        --radius:     16px;
    }
    * { box-sizing: border-box; }

    .monetag-container { padding: 20px; max-width: 1400px; margin: 0 auto; }

    .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; flex-wrap:wrap; gap:20px; }
    .header-left { display:flex; align-items:center; gap:0; }
    .page-title  { font-size:24px; font-weight:700; color:var(--text-main); margin:0; }

    .btn-back {
        display:inline-flex; align-items:center; gap:8px; text-decoration:none;
        color:var(--text-muted); background:rgba(255,255,255,0.03);
        border:1px solid var(--border); padding:8px 16px; border-radius:8px;
        font-size:13px; font-weight:600; transition:all 0.2s; margin-right:20px;
    }
    .btn-back:hover { color:var(--text-main); background:var(--primary-glow); border-color:var(--primary); transform:translateX(-3px); }

    .view-switcher { display:flex; background:rgba(255,255,255,0.03); border-radius:8px; padding:4px; border:1px solid var(--border); }
    .tab-link { padding:8px 20px; border-radius:6px; color:var(--text-muted); text-decoration:none; font-size:14px; font-weight:500; transition:0.2s; }
    .tab-link:hover { color:var(--text-main); }
    .tab-link.active { background:var(--primary); color:#fff; }

    .alert { padding:12px 20px; border-radius:12px; margin-bottom:24px; font-size:14px; font-weight:500; display:flex; align-items:center; gap:10px; }
    .alert-success { background:rgba(16,185,129,0.1); color:#34d399; border:1px solid rgba(16,185,129,0.2); }
    .alert-danger  { background:rgba(239,68,68,0.1);  color:#f87171; border:1px solid rgba(239,68,68,0.2); }

    .section-heading { font-size:18px; font-weight:600; color:var(--text-main); margin-bottom:20px; margin-top:40px; border-bottom:1px solid var(--border); padding-bottom:10px; display:flex; align-items:center; gap:10px; }

    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:20px; margin-bottom:30px; }
    .stat-card  { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; text-align:center; position:relative; overflow:hidden; }
    .stat-value { font-size:24px; font-weight:700; color:var(--text-main); margin:10px 0 5px 0; }
    .stat-label { font-size:13px; color:var(--text-muted); text-transform:uppercase; font-weight:600; }
    .stat-icon  { position:absolute; top:10px; right:10px; font-size:40px; color:rgba(255,255,255,0.03); z-index:0; }

    .card-panel  { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:24px; overflow:hidden; box-shadow:0 4px 6px -1px rgba(0,0,0,0.3); }
    .panel-header{ padding:15px 20px; background:rgba(0,0,0,0.2); border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
    .panel-title { font-size:15px; font-weight:600; color:var(--text-main); margin:0; display:flex; align-items:center; gap:8px; }
    .panel-body  { padding:20px; }

    .form-grid  { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:24px; }
    .form-group { margin-bottom:16px; }
    .form-label { display:block; margin-bottom:8px; color:var(--text-muted); font-size:12px; font-weight:600; text-transform:uppercase; }
    .form-control { width:100%; background:var(--bg-input); border:1px solid var(--border); color:#fff; padding:10px 12px; border-radius:8px; font-family:inherit; font-size:14px; outline:none; transition:0.2s; }
    .form-control:focus { border-color:var(--primary); box-shadow:0 0 0 3px var(--primary-glow); }
    textarea.form-control { resize:vertical; min-height:80px; }
    select.form-control   { cursor:pointer; appearance:none; }
    select.form-control option { background:#0f172a; color:#fff; }

    .status-badge { font-size:11px; padding:4px 10px; border-radius:20px; font-weight:600; text-transform:uppercase; }
    .status-on  { background:rgba(16,185,129,0.15); color:#34d399; border:1px solid rgba(16,185,129,0.2); }
    .status-off { background:rgba(148,163,184,0.15); color:#94a3b8; border:1px solid rgba(148,163,184,0.2); }

    .btn { padding:10px 20px; border-radius:8px; font-size:13px; font-weight:600; border:none; cursor:pointer; transition:0.2s; display:inline-flex; align-items:center; justify-content:center; gap:8px; text-decoration:none; }
    .btn-primary { background:var(--primary); color:#fff; width:100%; }
    .btn-primary:hover { background:var(--primary-hover); box-shadow:0 4px 12px rgba(99,102,241,0.3); }
    .btn-danger  { background:rgba(239,68,68,0.1); color:#f87171; border:1px solid rgba(239,68,68,0.2); }
    .btn-danger:hover { background:rgba(239,68,68,0.2); }
    .btn-sm { padding:6px 12px; font-size:11px; }

    .reset-section  { background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.1); padding:20px; border-radius:var(--radius); margin-top:30px; }
    .reset-actions  { display:flex; gap:15px; flex-wrap:wrap; }

    .proof-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(250px,1fr)); gap:20px; }
    .proof-card { background:var(--bg-card); border:1px solid var(--border); border-radius:12px; overflow:hidden; }
    .proof-img-box { width:100%; height:180px; background:#000; position:relative; }
    .proof-img  { width:100%; height:100%; object-fit:contain; display:block; }
    .proof-info { padding:12px; }
    .proof-user { font-size:13px; font-weight:600; color:var(--text-main); margin-bottom:4px; }
    .proof-meta { font-size:11px; color:var(--text-muted); display:flex; justify-content:space-between; }

    .search-box   { display:flex; gap:10px; margin-bottom:20px; }
    .search-input { flex:1; background:var(--bg-input); border:1px solid var(--border); padding:10px; border-radius:8px; color:#fff; }

    @media (max-width: 768px) {
        .page-header   { flex-direction:column; align-items:flex-start; }
        .view-switcher { width:100%; justify-content:center; }
        .stats-grid    { grid-template-columns:repeat(2,1fr); }
        .form-grid     { grid-template-columns:1fr; }
        .reset-actions { flex-direction:column; }
        .btn           { width:100%; }
        .proof-grid    { grid-template-columns:1fr; }
    }
</style>

<div class="monetag-container">
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
            <h1 class="page-title">Network Protocols</h1>
        </div>
        <div class="view-switcher">
            <a href="?view=settings"  class="tab-link <?= $current_view === 'settings'  ? 'active' : '' ?>"><i class="fas fa-cogs"></i> Settings</a>
            <a href="?view=approvals" class="tab-link <?= $current_view === 'approvals' ? 'active' : '' ?>">
                <i class="fas fa-images"></i> Proofs
                <?php if($total_pending > 0): ?>
                    <span style="background:var(--danger);color:#fff;font-size:10px;padding:2px 6px;border-radius:10px;margin-left:5px;"><?= $total_pending ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <?= $message ?>

    <?php if ($current_view === 'approvals'): ?>
    <!-- ══ PROOFS VIEW ══ -->
    <form class="search-box" method="GET">
        <input type="hidden" name="view" value="approvals">
        <input type="text" name="search_uid" class="search-input" placeholder="Search User ID..." value="<?= htmlspecialchars($search_uid) ?>">
        <button type="submit" class="btn btn-primary" style="width:auto;"><i class="fas fa-search"></i></button>
        <?php if(!empty($search_uid)): ?>
            <a href="?view=approvals" class="btn btn-sm btn-danger" style="text-decoration:none;">Clear</a>
        <?php endif; ?>
    </form>

    <div class="proof-grid">
        <?php if ($pending_proofs && $pending_proofs->num_rows > 0): ?>
            <?php while($proof = $pending_proofs->fetch_assoc()): ?>
            <div class="proof-card">
                <div class="proof-img-box">
                    <a href="<?= htmlspecialchars($proof['file_path']) ?>" target="_blank">
                        <img src="<?= htmlspecialchars($proof['file_path']) ?>" class="proof-img" alt="Proof">
                    </a>
                </div>
                <div class="proof-info">
                    <div class="proof-user">ID: <?= htmlspecialchars($proof['user_id']) ?></div>
                    <div class="proof-meta">
                        <span><?= $proof['milestone'] ?> Ads</span>
                        <span style="font-size:10px;opacity:.7;"><?= date('d M, H:i', strtotime($proof['created_at'])) ?></span>
                    </div>
                    <form method="POST" style="margin-top:10px;" onsubmit="return confirm('Delete this proof?');">
                        <input type="hidden" name="proof_id"   value="<?= $proof['id'] ?>">
                        <input type="hidden" name="search_uid" value="<?= htmlspecialchars($search_uid) ?>">
                        <button type="submit" name="delete_single_proof" class="btn btn-sm btn-danger" style="width:100%;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align:center;padding:40px;color:var(--text-muted);">
                <i class="fas fa-folder-open" style="font-size:40px;margin-bottom:20px;opacity:.3;"></i>
                <p>No proofs found.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="reset-section" style="margin-top:20px;">
        <div style="display:flex;justify-content:flex-end;">
            <form method="POST" onsubmit="return confirm('WARNING: Delete ALL proofs?');">
                <button type="submit" name="delete_all_proofs" class="btn btn-danger">Delete All Proofs</button>
            </form>
        </div>
    </div>

    <?php else: ?>
    <!-- ══ SETTINGS VIEW ══ -->

    <!-- Live Stats -->
    <h3 class="section-heading" style="margin-top:0;"><i class="fas fa-chart-line" style="color:var(--primary);"></i> Live Operations (Today)</h3>
    <div class="stats-grid">
        <div class="stat-card"><i class="fas fa-tag stat-icon"></i><div class="stat-label">MoneTag</div><div class="stat-value"><?= number_format($m_views) ?></div></div>
        <div class="stat-card"><i class="fas fa-bullhorn stat-icon"></i><div class="stat-label">GigaPub</div><div class="stat-value"><?= number_format($g_views) ?></div></div>
        <div class="stat-card"><i class="fas fa-ad stat-icon"></i><div class="stat-label">Adexora</div><div class="stat-value"><?= number_format($a_views) ?></div></div>
        <div class="stat-card"><i class="fas fa-play-circle stat-icon"></i><div class="stat-label">Onclckvd</div><div class="stat-value"><?= number_format($o_views) ?></div></div>
        <div class="stat-card"><i class="fas fa-video stat-icon"></i><div class="stat-label">Adsgram</div><div class="stat-value"><?= number_format($ads_views) ?></div></div>
        <div class="stat-card"><i class="fas fa-film stat-icon"></i><div class="stat-label">RichAds</div><div class="stat-value"><?= number_format($rich_views) ?></div></div>
    </div>

    <!-- Dynamic Task -->
    <h3 class="section-heading"><i class="fas fa-bolt" style="color:var(--warning);"></i> Dynamic Click Task Protocol</h3>
    <form method="POST">
        <div class="card-panel" style="border-color:rgba(245,158,11,0.3);">
            <div class="panel-header">
                <h4 class="panel-title">Popup Task Configuration</h4>
                <span class="status-badge <?= $task_settings['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($task_settings['status']) ?></span>
            </div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="task_status" class="form-control">
                            <option value="on"  <?= $task_settings['status']=='on'  ? 'selected' : '' ?>>Active (ON)</option>
                            <option value="off" <?= $task_settings['status']=='off' ? 'selected' : '' ?>>Disabled (OFF)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Frequency (Ads)</label>
                        <input type="number" name="task_frequency" class="form-control" value="<?= $task_settings['frequency'] ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Reward Points</label>
                        <input type="number" step="0.0001" name="task_reward" class="form-control" value="<?= $task_settings['reward_points'] ?>">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Popup Title</label>
                        <input type="text" name="task_title" class="form-control" value="<?= htmlspecialchars($task_settings['title']) ?>">
                    </div>
                    <div class="form-group" style="flex:2;">
                        <label class="form-label">Description</label>
                        <textarea name="task_desc" class="form-control" style="height:80px;"><?= htmlspecialchars($task_settings['description']) ?></textarea>
                    </div>
                </div>
                <button type="submit" name="update_task_settings" class="btn btn-primary">Save Task Settings</button>
            </div>
        </div>
    </form>

    <!-- Ad Networks -->
    <h3 class="section-heading"><i class="fas fa-network-wired" style="color:var(--success);"></i> Ad Network Configurations</h3>
    <form method="POST">
        <div class="form-grid">

            <!-- MoneTag -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-tag"></i> MoneTag</h4>
                    <span class="status-badge <?= $monetag['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($monetag['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="monetag_status" class="form-control"><option value="on" <?= $monetag['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $monetag['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Zone ID</label><input type="text" name="monetag_ad_id" class="form-control" value="<?= htmlspecialchars($monetag['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="monetag_reward" class="form-control" value="<?= $monetag['reward_amount'] ?>"></div>
                    <div class="form-group"><label class="form-label">Wait Time (seconds)</label><input type="number" name="monetag_wait" class="form-control" value="<?= $monetag['wait_time'] ?? 5 ?>"></div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="monetag_daily" class="form-control" value="<?= $monetag['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="monetag_hourly" class="form-control" value="<?= $monetag['hourly_limit'] ?>"></div>
                </div>
            </div>

            <!-- GigaPub -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-bullhorn"></i> GigaPub</h4>
                    <span class="status-badge <?= $gigapub['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($gigapub['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="gigapub_status" class="form-control"><option value="on" <?= $gigapub['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $gigapub['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Project ID</label><input type="text" name="gigapub_ad_id" class="form-control" value="<?= htmlspecialchars($gigapub['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="gigapub_reward" class="form-control" value="<?= $gigapub['reward_amount'] ?>"></div>
                    <div class="form-group"><label class="form-label">Wait Time (seconds)</label><input type="number" name="gigapub_wait" class="form-control" value="<?= $gigapub['wait_time'] ?? 5 ?>"></div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="gigapub_daily" class="form-control" value="<?= $gigapub['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="gigapub_hourly" class="form-control" value="<?= $gigapub['hourly_limit'] ?>"></div>
                </div>
            </div>

            <!-- Adexora -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-ad"></i> Adexora</h4>
                    <span class="status-badge <?= $adexora['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($adexora['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="adexora_status" class="form-control"><option value="on" <?= $adexora['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $adexora['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Ad ID</label><input type="text" name="adexora_ad_id" class="form-control" value="<?= htmlspecialchars($adexora['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="adexora_reward" class="form-control" value="<?= $adexora['reward_amount'] ?>"></div>
                    <div class="form-group"><label class="form-label">Wait Time (seconds)</label><input type="number" name="adexora_wait" class="form-control" value="<?= $adexora['wait_time'] ?? 5 ?>"></div>
                    <div class="form-group"><label class="form-label">Add After</label><input type="number" name="adexora_add_after" class="form-control" value="<?= $adexora['add_after'] ?>"></div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="adexora_daily" class="form-control" value="<?= $adexora['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="adexora_hourly" class="form-control" value="<?= $adexora['hourly_limit'] ?>"></div>
                </div>
            </div>

            <!-- Onclckvd -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-play-circle"></i> Onclckvd</h4>
                    <span class="status-badge <?= $onclckvd['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($onclckvd['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="onclckvd_status" class="form-control"><option value="on" <?= $onclckvd['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $onclckvd['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Ad ID</label><input type="text" name="onclckvd_ad_id" class="form-control" value="<?= htmlspecialchars($onclckvd['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="onclckvd_reward" class="form-control" value="<?= $onclckvd['reward_amount'] ?>"></div>
                    <div class="form-group"><label class="form-label">Wait Time (seconds)</label><input type="number" name="onclckvd_wait" class="form-control" value="<?= $onclckvd['wait_time'] ?? 5 ?>"></div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="onclckvd_daily" class="form-control" value="<?= $onclckvd['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="onclckvd_hourly" class="form-control" value="<?= $onclckvd['hourly_limit'] ?>"></div>
                </div>
            </div>

            <!-- Adsgram -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-video"></i> Adsgram</h4>
                    <span class="status-badge <?= $adsgram['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($adsgram['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="adsgram_status" class="form-control"><option value="on" <?= $adsgram['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $adsgram['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Block ID</label><input type="text" name="adsgram_ad_id" class="form-control" value="<?= htmlspecialchars($adsgram['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="adsgram_reward" class="form-control" value="<?= $adsgram['reward_amount'] ?>"></div>
                    <div class="form-group">
                        <label class="form-label">Wait Time (seconds)</label>
                        <input type="number" name="adsgram_wait" class="form-control" value="<?= $adsgram['wait_time'] ?? 5 ?>">
                        <small style="color:var(--text-muted);font-size:11px;margin-top:4px;display:block;">ℹ️ Adsgram resolves after full ad completion — wait time acts as minimum check only.</small>
                    </div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="adsgram_daily" class="form-control" value="<?= $adsgram['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="adsgram_hourly" class="form-control" value="<?= $adsgram['hourly_limit'] ?>"></div>
                </div>
            </div>

            <!-- RichAds -->
            <div class="card-panel">
                <div class="panel-header">
                    <h4 class="panel-title"><i class="fas fa-film"></i> RichAds</h4>
                    <span class="status-badge <?= $richads['status']=='on' ? 'status-on' : 'status-off' ?>"><?= strtoupper($richads['status']) ?></span>
                </div>
                <div class="panel-body">
                    <div class="form-group"><label class="form-label">Status</label><select name="richads_status" class="form-control"><option value="on" <?= $richads['status']=='on' ? 'selected' : '' ?>>ON</option><option value="off" <?= $richads['status']=='off' ? 'selected' : '' ?>>OFF</option></select></div>
                    <div class="form-group"><label class="form-label">Publisher ID (pubId)</label><input type="text" name="richads_ad_id" class="form-control" value="<?= htmlspecialchars($richads['ad_id']) ?>"></div>
                    <div class="form-group"><label class="form-label">App ID (appId)</label><input type="text" name="richads_app_id" class="form-control" value="<?= htmlspecialchars($richads['app_id'] ?? '') ?>"></div>
                    <div class="form-group"><label class="form-label">Reward</label><input type="number" step="0.0001" name="richads_reward" class="form-control" value="<?= $richads['reward_amount'] ?>"></div>
                    <div class="form-group">
                        <label class="form-label">Wait Time (seconds)</label>
                        <input type="number" name="richads_wait" class="form-control" value="<?= $richads['wait_time'] ?? 5 ?>">
                        <small style="color:var(--text-muted);font-size:11px;margin-top:4px;display:block;">ℹ️ RichAds resolves after full ad completion — wait time acts as minimum check only.</small>
                    </div>
                    <div class="form-group"><label class="form-label">Daily Limit</label><input type="number" name="richads_daily" class="form-control" value="<?= $richads['daily_limit'] ?>"></div>
                    <div class="form-group"><label class="form-label">Hourly Limit</label><input type="number" name="richads_hourly" class="form-control" value="<?= $richads['hourly_limit'] ?>"></div>
                </div>
            </div>

        </div>

        <button type="submit" name="update_settings" class="btn btn-primary" style="margin-top:20px;padding:15px;">
            <i class="fas fa-save"></i> Commit Protocols
        </button>
    </form>

    <!-- Reset Section -->
    <div class="reset-section">
        <h3 class="section-heading" style="margin-top:40px;color:var(--danger);"><i class="fas fa-exclamation-triangle"></i> Override Limits</h3>
        <div class="reset-actions">
            <form method="POST">
                <button type="submit" name="reset_daily" class="btn btn-danger" onclick="return confirm('Reset daily limits for all nodes?');"><i class="fas fa-calendar-day"></i> Reset Daily Limits</button>
            </form>
            <form method="POST">
                <button type="submit" name="reset_hourly" class="btn btn-danger" onclick="return confirm('Reset hourly limits for all nodes?');"><i class="fas fa-clock"></i> Reset Hourly Limits</button>
            </form>
        </div>
    </div>

    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>