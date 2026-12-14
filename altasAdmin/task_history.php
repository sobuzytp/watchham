<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
require_once '../config.php';
$conn = $conn_header;

// ── AUTO CREATE click logs table (no SQL file needed) ──
$conn->query("CREATE TABLE IF NOT EXISTS `ad_click_logs` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `chat_id`    BIGINT NOT NULL,
  `milestone`  INT NOT NULL,
  `click_url`  VARCHAR(1000) DEFAULT '',
  `time_spent` INT DEFAULT 0,
  `is_valid`   TINYINT DEFAULT 0,
  `created_at` DATETIME DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ── Currency ──
$currency = 'BDT';
$currency_q = $conn->prepare("SELECT currency FROM LN LIMIT 1");
if ($currency_q) {
    $currency_q->execute();
    $res_c = $currency_q->get_result();
    if ($rowc = $res_c->fetch_assoc()) { $currency = htmlspecialchars($rowc['currency']); }
    $currency_q->close();
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
if ($user_id <= 0) { header("Location: withdrawals.php"); exit(); }

// ── Pagination ──
$per_page = 100;
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// ── User Info ──
$user_query = $conn->prepare("SELECT chat_id, first_name, profile_photo_url, today_monetag_ads, today_gigapub_ads, today_adexora_ads, today_onclckvd_ads, total_ads_watched FROM users WHERE chat_id = ?");
$user_query->bind_param('i', $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
if ($user_result->num_rows === 0) { header("Location: withdrawals.php"); exit(); }
$user = $user_result->fetch_assoc();
$user_query->close();

// ── Counts ──
$ad_count_query = $conn->prepare("SELECT COUNT(*) as total FROM ad_logs WHERE chat_id = ?");
$ad_count_query->bind_param('i', $user_id);
$ad_count_query->execute();
$ad_count = (int)$ad_count_query->get_result()->fetch_assoc()['total'];
$ad_count_query->close();

$tg_count_query = $conn->prepare("SELECT COUNT(*) as total FROM completed_tasks WHERE user_id = ?");
$tg_count_query->bind_param('i', $user_id);
$tg_count_query->execute();
$telegram_count = (int)$tg_count_query->get_result()->fetch_assoc()['total'];
$tg_count_query->close();

// ── Click Logs Count ──
$click_count_query = $conn->prepare("SELECT COUNT(*) as total FROM ad_click_logs WHERE chat_id = ?");
$click_count_query->bind_param('i', $user_id);
$click_count_query->execute();
$click_count = (int)$click_count_query->get_result()->fetch_assoc()['total'];
$click_count_query->close();

$valid_click_query = $conn->prepare("SELECT COUNT(*) as total FROM ad_click_logs WHERE chat_id = ? AND is_valid = 1");
$valid_click_query->bind_param('i', $user_id);
$valid_click_query->execute();
$valid_click_count = (int)$valid_click_query->get_result()->fetch_assoc()['total'];
$valid_click_query->close();

// ── Click Config ──
$click_task = $conn->query("SELECT * FROM popup_tasks LIMIT 1")->fetch_assoc();
$click_freq = ($click_task && (int)$click_task['frequency'] > 0) ? (int)$click_task['frequency'] : 5;

// ── Type Filter ──
$type = isset($_GET['type']) ? $_GET['type'] : 'all';
if (!in_array($type, ['all','ads','telegram','clicks'])) $type = 'all';

$today_ads_count = ($user['today_monetag_ads'] ?? 0) +
                   ($user['today_gigapub_ads']  ?? 0) +
                   ($user['today_adexora_ads']  ?? 0) +
                   ($user['today_onclckvd_ads'] ?? 0);

$today_tg_query = $conn->prepare("SELECT COUNT(*) as total FROM completed_tasks WHERE user_id = ? AND DATE(completed_at) = CURDATE()");
$today_tg_query->bind_param('i', $user_id);
$today_tg_query->execute();
$today_tg_count = (int)$today_tg_query->get_result()->fetch_assoc()['total'];
$today_tg_query->close();

$today_click_query = $conn->prepare("SELECT COUNT(*) as total FROM ad_click_logs WHERE chat_id = ? AND DATE(created_at) = CURDATE()");
$today_click_query->bind_param('i', $user_id);
$today_click_query->execute();
$today_click_count = (int)$today_click_query->get_result()->fetch_assoc()['total'];
$today_click_query->close();

// ── Build Query by Type ──
if ($type === 'ads') {
    $total_count = $ad_count;
    $task_query  = $conn->prepare("SELECT id, network_name, amount_earned, timestamp FROM ad_logs WHERE chat_id = ? ORDER BY timestamp DESC LIMIT ? OFFSET ?");
    $task_query->bind_param('iii', $user_id, $per_page, $offset);
} elseif ($type === 'telegram') {
    $total_count = $telegram_count;
    $task_query  = $conn->prepare("SELECT ct.id AS id, 'telegram' AS network_name, tt.reward_amount AS amount_earned, ct.completed_at AS timestamp FROM completed_tasks ct JOIN telegram_tasks tt ON ct.task_id = tt.id WHERE ct.user_id = ? ORDER BY ct.completed_at DESC LIMIT ? OFFSET ?");
    $task_query->bind_param('iii', $user_id, $per_page, $offset);
} elseif ($type === 'clicks') {
    $total_count = $click_count;
    $task_query  = $conn->prepare("SELECT id, milestone, click_url, time_spent, is_valid, created_at FROM ad_click_logs WHERE chat_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $task_query->bind_param('iii', $user_id, $per_page, $offset);
} else {
    // All: ads + telegram
    $total_count = $ad_count + $telegram_count;
    $union_sql   = "SELECT * FROM (
        SELECT id, network_name, amount_earned, timestamp
        FROM ad_logs WHERE chat_id = ?
        UNION ALL
        SELECT ct.id, 'telegram', tt.reward_amount, ct.completed_at
        FROM completed_tasks ct
        JOIN telegram_tasks tt ON ct.task_id = tt.id
        WHERE ct.user_id = ?
    ) AS combined ORDER BY timestamp DESC LIMIT ? OFFSET ?";
    $task_query = $conn->prepare($union_sql);
    $task_query->bind_param('iiii', $user_id, $user_id, $per_page, $offset);
}
$task_query->execute();
$tasks_result = $task_query->get_result();
$task_query->close();

// ── Pre-load click logs for the Ads view (to show click status per milestone) ──
$click_map = [];
if ($type === 'ads' || $type === 'all') {
    $cl_q = $conn->query("SELECT milestone, time_spent, is_valid, created_at FROM ad_click_logs WHERE chat_id = '$user_id' ORDER BY milestone ASC");
    while ($cl = $cl_q->fetch_assoc()) {
        $click_map[$cl['milestone']] = $cl;
    }
}

// ── Compliance summary ──
$total_watched   = (int)$user['total_ads_watched'];
$expected_clicks = $total_watched > 0 ? floor($total_watched / $click_freq) : 0;
$missing_clicks  = max(0, $expected_clicks - $valid_click_count);

if ($type === 'ads')          { $today_task_count = $today_ads_count; }
elseif ($type === 'telegram') { $today_task_count = $today_tg_count; }
elseif ($type === 'clicks')   { $today_task_count = $today_click_count; }
else                          { $today_task_count = $today_ads_count + $today_tg_count; }

$total_pages = ($total_count > 0) ? ceil($total_count / $per_page) : 1;
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">

<style>
    :root {
        --glass-bg:   rgba(255,255,255,0.03);
        --glass-border: rgba(255,255,255,0.08);
        --accent:     #00e0b3;
        --accent-red: #f87171;
        --accent-gold:#fbbf24;
        --text-muted: rgba(255,255,255,0.5);
    }

    .history-container { padding:40px 24px; max-width:1400px; margin:0 auto; position:relative; z-index:10; }

    .user-profile-glass { background:var(--glass-bg); backdrop-filter:blur(20px); border:1px solid var(--glass-border); border-radius:24px; padding:24px; display:flex; align-items:center; gap:20px; margin-bottom:30px; }
    .user-profile-glass img { width:64px; height:64px; border-radius:50%; border:2px solid var(--accent); object-fit:cover; }
    .user-profile-glass h1 { font-size:24px; font-weight:600; background:linear-gradient(144.5deg,#ffffff 28%,rgba(255,255,255,0.4) 115%); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }

    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(210px,1fr)); gap:20px; margin-bottom:30px; }
    .stat-card { background:var(--glass-bg); border:1px solid var(--glass-border); border-radius:20px; padding:24px; position:relative; overflow:hidden; }
    .stat-card .label { font-size:13px; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px; }
    .stat-card .value { font-size:28px; font-weight:600; margin-top:8px; color:#fff; }
    .stat-card .sub   { font-size:11px; color:var(--text-muted); margin-top:4px; }
    .stat-card i { position:absolute; right:20px; bottom:20px; font-size:40px; opacity:0.05; color:var(--accent); }

    /* Compliance Alert */
    .compliance-alert { border-radius:16px; padding:16px 20px; margin-bottom:24px; display:flex; align-items:center; gap:14px; }
    .compliance-alert.danger { background:rgba(248,113,113,0.08); border:1px solid rgba(248,113,113,0.2); }
    .compliance-alert.success { background:rgba(52,211,153,0.08); border:1px solid rgba(52,211,153,0.2); }
    .compliance-alert .ca-icon { font-size:28px; flex-shrink:0; }
    .compliance-alert .ca-title { font-size:14px; font-weight:600; color:#fff; }
    .compliance-alert .ca-sub   { font-size:12px; color:var(--text-muted); margin-top:3px; }

    .history-controls { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
    .back-btn { color:var(--accent); text-decoration:none; font-size:14px; font-weight:500; display:flex; align-items:center; gap:8px; transition:.3s; }
    .back-btn:hover { opacity:.8; transform:translateX(-4px); }

    .filter-tabs { display:flex; gap:8px; flex-wrap:wrap; }
    .filter-tab { background:var(--glass-bg); border:1px solid var(--glass-border); color:rgba(255,255,255,0.6); padding:8px 16px; border-radius:12px; text-decoration:none; font-size:13px; transition:.2s; }
    .filter-tab.active { background:var(--accent); color:#000; border-color:var(--accent); font-weight:600; }
    .filter-tab:hover:not(.active) { background:rgba(255,255,255,0.08); color:#fff; }

    .glass-panel { background:var(--glass-bg); backdrop-filter:blur(20px); border:1px solid var(--glass-border); border-radius:24px; overflow:hidden; }
    .web3-table { width:100%; border-collapse:collapse; }
    .web3-table th { text-align:left; padding:20px; font-size:12px; text-transform:uppercase; color:var(--text-muted); border-bottom:1px solid var(--glass-border); }
    .web3-table td { padding:18px 20px; border-bottom:1px solid rgba(255,255,255,0.02); font-size:14px; color:#fff; vertical-align:middle; }
    .web3-table tr:hover { background:rgba(255,255,255,0.02); }

    .amount-plus { color:var(--accent); font-weight:600; }
    .network-badge { background:rgba(255,255,255,0.05); padding:4px 10px; border-radius:8px; font-size:12px; }

    /* Click Status Badges */
    .click-valid   { background:rgba(52,211,153,0.12); color:#34d399; border:1px solid rgba(52,211,153,0.2); padding:4px 10px; border-radius:8px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px; }
    .click-invalid { background:rgba(248,113,113,0.12); color:#f87171; border:1px solid rgba(248,113,113,0.2); padding:4px 10px; border-radius:8px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px; }
    .click-missing { background:rgba(251,191,36,0.12); color:#fbbf24; border:1px solid rgba(251,191,36,0.2); padding:4px 10px; border-radius:8px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px; }

    /* Milestone divider row */
    .milestone-row td { background:rgba(108,99,255,0.06); border-top:1px solid rgba(108,99,255,0.15); border-bottom:1px solid rgba(108,99,255,0.15); }
    .milestone-badge { background:rgba(108,99,255,0.15); color:#a78bfa; border:1px solid rgba(108,99,255,0.2); padding:4px 10px; border-radius:8px; font-size:12px; font-weight:700; }

    /* Click URL */
    .url-link { color:var(--accent); text-decoration:none; font-size:12px; max-width:200px; display:inline-block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:middle; }
    .url-link:hover { text-decoration:underline; }

    /* Time bar */
    .time-bar-wrap { display:flex; align-items:center; gap:8px; }
    .time-bar-bg   { width:80px; height:6px; background:rgba(255,255,255,0.08); border-radius:3px; overflow:hidden; flex-shrink:0; }
    .time-bar-fill { height:100%; border-radius:3px; }

    .older-divider { text-align:center; padding:30px 0; position:relative; }
    .older-divider::before { content:""; position:absolute; left:0; top:50%; width:100%; height:1px; background:var(--glass-border); z-index:1; }
    .older-divider span { position:relative; z-index:2; background:#000; padding:0 20px; color:var(--text-muted); font-size:12px; text-transform:uppercase; letter-spacing:1px; }

    .pagination { display:flex; justify-content:center; gap:10px; margin-top:40px; }
    .page-link { background:var(--glass-bg); border:1px solid var(--glass-border); color:#fff; padding:10px 18px; border-radius:12px; text-decoration:none; transition:.3s; }
    .page-link.active { background:var(--accent); color:#000; border-color:var(--accent); font-weight:600; }
    .page-link:hover:not(.active) { background:rgba(255,255,255,0.1); }

    @media (max-width:768px) {
        .web3-table thead { display:none; }
        .web3-table tr { display:block; border-bottom:1px solid var(--glass-border); padding:15px; }
        .web3-table td { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border:none; }
        .web3-table td::before { content:attr(data-label); color:var(--text-muted); font-size:11px; text-transform:uppercase; }
        .milestone-row { display:none; }
    }
</style>

<div class="history-container">

    <!-- Back + Filter Tabs -->
    <div class="history-controls">
        <?php
            $back_url = 'users.php';
            if (isset($_GET['from']) && $_GET['from'] === 'withdrawals') $back_url = 'withdrawals.php';
        ?>
        <a href="<?= $back_url ?>" class="back-btn"><i class="fas fa-arrow-left"></i> Back</a>

        <div class="filter-tabs">
            <?php
            $base_get = '?user_id=' . $user_id . (isset($_GET['from']) ? '&from='.urlencode($_GET['from']) : '');
            $tabs = [
                'all'      => ['All', 'fa-layer-group'],
                'ads'      => ['Ads', 'fa-broadcast-tower'],
                'telegram' => ['Telegram', 'fa-telegram-plane'],
                'clicks'   => ['Click Logs', 'fa-mouse-pointer'],
            ];
            foreach ($tabs as $key => $info):
            ?>
            <a href="<?= $base_get ?>&type=<?= $key ?>" class="filter-tab <?= $type === $key ? 'active' : '' ?>">
                <i class="fas <?= $info[1] ?>"></i> <?= $info[0] ?>
                <?php if ($key === 'clicks' && $missing_clicks > 0): ?>
                    <span style="background:#f87171;color:#000;border-radius:10px;padding:1px 6px;font-size:10px;margin-left:4px;"><?= $missing_clicks ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- User Profile -->
    <div class="user-profile-glass">
        <img src="<?= htmlspecialchars($user['profile_photo_url'] ?? 'https://i.ibb.co/6bs2wVq/images.png') ?>" alt="">
        <div>
            <h1><?= htmlspecialchars($user['first_name']) ?></h1>
            <p style="color:var(--text-muted);font-size:14px;">ID: #<?= $user_id ?> &nbsp;|&nbsp; Total Watched: <?= number_format($total_watched) ?></p>
        </div>
    </div>

    <!-- Compliance Alert -->
    <?php if ($expected_clicks > 0): ?>
    <div class="compliance-alert <?= $missing_clicks > 0 ? 'danger' : 'success' ?>">
        <div class="ca-icon"><?= $missing_clicks > 0 ? '⚠️' : '✅' ?></div>
        <div>
            <div class="ca-title">
                <?php if ($missing_clicks > 0): ?>
                    <?= $missing_clicks ?> টি Ad Click বাকি আছে! নিয়ম মানা হয়নি।
                <?php else: ?>
                    সব Click সম্পন্ন হয়েছে। নিয়ম মানা হয়েছে।
                <?php endif; ?>
            </div>
            <div class="ca-sub">
                প্রতি <?= $click_freq ?> Ad-এ ১টি Click দরকার &nbsp;|&nbsp;
                Expected: <?= $expected_clicks ?> &nbsp;|&nbsp;
                Valid Clicks: <?= $valid_click_count ?> &nbsp;|&nbsp;
                Missing: <strong style="color:<?= $missing_clicks > 0 ? '#f87171' : '#34d399' ?>"><?= $missing_clicks ?></strong>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="label">Total Ad Ops</div>
            <div class="value"><?= number_format($ad_count) ?></div>
            <div class="sub">Lifetime</div>
            <i class="fas fa-broadcast-tower"></i>
        </div>
        <div class="stat-card">
            <div class="label">Today's Ads</div>
            <div class="value"><?= number_format($today_ads_count) ?></div>
            <div class="sub">Reset daily</div>
            <i class="fas fa-bolt"></i>
        </div>
        <div class="stat-card">
            <div class="label">Valid Clicks</div>
            <div class="value" style="color:<?= $missing_clicks > 0 ? '#f87171' : '#34d399' ?>">
                <?= $valid_click_count ?>/<?= $expected_clicks ?>
            </div>
            <div class="sub"><?= $missing_clicks > 0 ? $missing_clicks.' missing' : 'All done ✓' ?></div>
            <i class="fas fa-mouse-pointer"></i>
        </div>
        <div class="stat-card">
            <div class="label">Telegram Tasks</div>
            <div class="value"><?= number_format($telegram_count) ?></div>
            <div class="sub">Lifetime</div>
            <i class="fab fa-telegram-plane"></i>
        </div>
    </div>

    <!-- Click Logs Table -->
    <?php if ($type === 'clicks'): ?>
    <div class="glass-panel">
        <table class="web3-table">
            <thead>
                <tr>
                    <th>Milestone</th>
                    <th>Clicked URL</th>
                    <th>Time Spent</th>
                    <th>Status</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Also show MISSING milestones
                $expected_milestones = [];
                for ($m = $click_freq; $m <= $total_watched; $m += $click_freq) {
                    $expected_milestones[] = $m;
                }

                // Build click map from result
                $click_rows = [];
                while ($crow = $tasks_result->fetch_assoc()) {
                    $click_rows[$crow['milestone']] = $crow;
                }

                foreach ($expected_milestones as $ms):
                    $crow = $click_rows[$ms] ?? null;
                ?>
                <tr>
                    <td data-label="Milestone">
                        <span class="milestone-badge">After <?= $ms ?> Ads</span>
                    </td>
                    <td data-label="URL">
                        <?php if ($crow && $crow['click_url']): ?>
                            <a href="<?= htmlspecialchars($crow['click_url']) ?>" target="_blank" class="url-link" title="<?= htmlspecialchars($crow['click_url']) ?>">
                                <i class="fas fa-external-link-alt" style="font-size:10px;"></i>
                                <?= htmlspecialchars(parse_url($crow['click_url'], PHP_URL_HOST) ?: $crow['click_url']) ?>
                            </a>
                        <?php else: ?>
                            <span style="color:var(--text-muted);">—</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Time Spent">
                        <?php if ($crow): ?>
                        <div class="time-bar-wrap">
                            <?php $pct = min(100, ($crow['time_spent'] / 30) * 100); ?>
                            <div class="time-bar-bg">
                                <div class="time-bar-fill" style="width:<?= $pct ?>%;background:<?= $crow['is_valid'] ? '#34d399' : '#f87171' ?>;"></div>
                            </div>
                            <span style="font-size:13px;font-weight:600;color:<?= $crow['is_valid'] ? '#34d399' : '#f87171' ?>">
                                <?= $crow['time_spent'] ?>s
                            </span>
                        </div>
                        <?php else: ?>
                            <span style="color:var(--text-muted);">—</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Status">
                        <?php if (!$crow): ?>
                            <span class="click-missing"><i class="fas fa-clock"></i> Pending</span>
                        <?php elseif ($crow['is_valid']): ?>
                            <span class="click-valid"><i class="fas fa-check-circle"></i> Valid ✓</span>
                        <?php else: ?>
                            <span class="click-invalid"><i class="fas fa-times-circle"></i> Invalid (< 30s)</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Time">
                        <?php if ($crow): ?>
                            <div><?= date("d M Y", strtotime($crow['created_at'])) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= date("H:i:s", strtotime($crow['created_at'])) ?></div>
                        <?php else: ?>
                            <span style="color:var(--text-muted);">Not done</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($expected_milestones)): ?>
                <tr>
                    <td colspan="5" style="text-align:center;padding:60px;color:var(--text-muted);">
                        এখনও কোনো Click milestone reach করেনি।
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Ads / All / Telegram Table -->
    <?php else: ?>
    <div class="glass-panel">
        <table class="web3-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Network</th>
                    <th>Reward</th>
                    <th>Timestamp</th>
                    <?php if ($type === 'ads'): ?>
                    <th>Click Status</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($tasks_result && $tasks_result->num_rows > 0):
                    $divider_added = false;
                    $row_num       = ($page - 1) * $per_page; // absolute row count for milestone tracking

                    while ($task = $tasks_result->fetch_assoc()):
                        $row_num++;

                        // ── Milestone divider for Ads view ──
                        if ($type === 'ads' && $row_num > 1 && $row_num % $click_freq === 1):
                            $ms_num = ($row_num - 1); // milestone that just passed
                ?>
                        <tr class="milestone-row">
                            <td colspan="<?= $type === 'ads' ? 5 : 4 ?>" style="padding:10px 20px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                    <span class="milestone-badge">📍 Milestone: After <?= $ms_num ?> Ads</span>
                                    <?php
                                    $cl = $click_map[$ms_num] ?? null;
                                    if (!$cl): ?>
                                        <span class="click-missing"><i class="fas fa-clock"></i> Click Not Done</span>
                                    <?php elseif ($cl['is_valid']): ?>
                                        <span class="click-valid"><i class="fas fa-check-circle"></i> Clicked ✓ (<?= $cl['time_spent'] ?>s)</span>
                                    <?php else: ?>
                                        <span class="click-invalid"><i class="fas fa-times-circle"></i> Click Invalid (<?= $cl['time_spent'] ?>s &lt; 30s)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                <?php   endif; ?>
                        <tr>
                            <td data-label="ID" style="color:var(--text-muted);font-family:monospace;">#<?= $task['id'] ?></td>
                            <td data-label="Network">
                                <span class="network-badge"><?= ucfirst(htmlspecialchars($task['network_name'])) ?></span>
                            </td>
                            <td data-label="Reward" class="amount-plus">
                                +<?= number_format($task['amount_earned'] ?? 0, 2) ?> <?= $currency ?>
                            </td>
                            <td data-label="Time">
                                <div><?= date("d M Y", strtotime($task['timestamp'])) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= date("H:i:s", strtotime($task['timestamp'])) ?></div>
                            </td>
                            <?php if ($type === 'ads'):
                                // Show click status for the milestone this row belongs to
                                $this_milestone = floor($row_num / $click_freq) * $click_freq;
                                $cl = $click_map[$this_milestone] ?? null;
                            ?>
                            <td data-label="Click">
                                <?php if ($this_milestone === 0): ?>
                                    <span style="color:var(--text-muted);font-size:11px;">—</span>
                                <?php elseif (!$cl): ?>
                                    <span class="click-missing" style="font-size:11px;"><i class="fas fa-clock"></i> Pending</span>
                                <?php elseif ($cl['is_valid']): ?>
                                    <span class="click-valid" style="font-size:11px;"><i class="fas fa-check"></i> Done</span>
                                <?php else: ?>
                                    <span class="click-invalid" style="font-size:11px;"><i class="fas fa-times"></i> Invalid</span>
                                <?php endif; ?>
                            </td>
                            <?php endif; ?>
                        </tr>
                <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="<?= $type === 'ads' ? 5 : 4 ?>" style="text-align:center;padding:60px;color:var(--text-muted);">No records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php
        $base_url = '?user_id=' . $user_id . '&type=' . $type;
        if (isset($_GET['from'])) $base_url .= '&from=' . urlencode($_GET['from']);
        for ($i = 1; $i <= $total_pages; $i++):
            if($i == 1 || $i == $total_pages || ($i >= $page-1 && $i <= $page+1)):
                $active = ($i == $page) ? 'active' : '';
                echo "<a href='$base_url&page=$i' class='page-link $active'>$i</a>";
            elseif($i == $page-2 || $i == $page+2):
                echo "<span style='color:var(--text-muted)'>...</span>";
            endif;
        endfor;
        ?>
    </div>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>