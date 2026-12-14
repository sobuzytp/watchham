<?php
require_once 'ads.php';
// File: index.php
// WatchHam Bot - Redesigned UI

session_start();

if (!isset($_SESSION['is_new_visit'])) {
    $_SESSION['is_new_visit'] = true;
}

require_once '../config.php';
$conn = require_once '../db.php';

if (!$conn) {
    die("Database connection failed. Please check the database configuration.");
}

$create_color_table = "
CREATE TABLE IF NOT EXISTS indexcolor (
    color_name VARCHAR(50) PRIMARY KEY,
    hex_code VARCHAR(100) NOT NULL
);
";
$conn->query($create_color_table);

$create_text_table = "
CREATE TABLE IF NOT EXISTS sitetext (
    text_name VARCHAR(50) PRIMARY KEY,
    text_content VARCHAR(255) NOT NULL
);
";
$conn->query($create_text_table);

$create_notice_table = "
CREATE TABLE IF NOT EXISTS notices (
    id INT(11) NOT NULL AUTO_INCREMENT,
    notice_title VARCHAR(255) NOT NULL,
    notice_body TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);
";
$conn->query($create_notice_table);

function insert_defaults($conn) {
    $check_colors_query = $conn->query("SELECT COUNT(*) FROM indexcolor");
    $color_count = $check_colors_query ? $check_colors_query->fetch_row()[0] : 0;
    if ($color_count == 0) {
        $insert_colors_sql = "INSERT INTO indexcolor (color_name, hex_code) VALUES
        ('primary', '#6c63ff'), ('secondary', '#5a52e0'), ('text_dark', '#1a1a2e'), ('text_light', '#fff'), ('bg_light', '#0f0f1a'), ('card_bg', '#1a1a2e'), ('card_shadow', 'rgba(108,99,255,0.15)'), ('icon_bg', 'rgba(108,99,255,0.15)'), ('menu_bg', '#12121f'), ('overlay_color', 'rgba(0, 0, 0, 0.7)');";
        $conn->query($insert_colors_sql);
    }
    $check_text_query = $conn->query("SELECT COUNT(*) FROM sitetext");
    $text_count = $check_text_query ? $check_text_query->fetch_row()[0] : 0;
    if ($text_count == 0) {
        $insert_text_sql = "INSERT INTO sitetext (text_name, text_content) VALUES
        ('site_title', 'WatchHam');";
        $conn->query($insert_text_sql);
    }
    $check_notices_query = $conn->query("SELECT COUNT(*) FROM notices");
    $notice_count = $check_notices_query ? $check_notices_query->fetch_row()[0] : 0;
    if ($notice_count == 0) {
        $insert_notice_sql = "INSERT INTO notices (notice_title, notice_body) VALUES ('Welcome to WatchHam!', 'Complete your daily activities and collect rewards. Payment processed within 24 hours.');";
        $conn->query($insert_notice_sql);
    }
}
insert_defaults($conn);

$check_dvid_query = $conn->query("SHOW COLUMNS FROM `users` LIKE 'dvid'");
if ($check_dvid_query && $check_dvid_query->num_rows == 0) {
    $add_dvid_sql = "ALTER TABLE users ADD COLUMN dvid VARCHAR(255) UNIQUE NULL DEFAULT NULL";
    $conn->query($add_dvid_sql);
}

$check_activity_query = $conn->query("SHOW COLUMNS FROM `users` LIKE 'last_activity'");
if ($check_activity_query && $check_activity_query->num_rows == 0) {
    $add_activity_sql = "ALTER TABLE users ADD COLUMN last_activity TIMESTAMP NULL DEFAULT NULL";
    $conn->query($add_activity_sql);
}

$user_id = '';
$user_id_raw = $_GET['user_id'] ?? '';
if (is_string($user_id_raw) && preg_match('/^\d{5,20}$/', $user_id_raw)) {
    $user_id = $user_id_raw;
}

$message = "Verifying device, please wait...";
$is_allowed = false;
$is_blocked = false;
$no_user_id = false;

if ($user_id === '') {
    $no_user_id = true;
}

if ($user_id !== '') {
    $stmt_exists = $conn->prepare("SELECT id FROM users WHERE chat_id = ?");
    $stmt_exists->bind_param('s', $user_id);
    $stmt_exists->execute();
    $user_exists = $stmt_exists->get_result()->num_rows > 0;
    $stmt_exists->close();

    if (!$user_exists) {
        $auto_first_name = isset($_GET['tg_first_name']) ? mb_substr(trim($_GET['tg_first_name']), 0, 255) : 'User';
        $auto_username = isset($_GET['tg_username']) ? mb_substr(trim($_GET['tg_username']), 0, 255) : null;
        if ($auto_username === '') $auto_username = null;

        $auto_photo_url = null;
        $get_photo_url = "https://api.telegram.org/bot" . BOT_TOKEN . "/getUserProfilePhotos?user_id=" . urlencode($user_id) . "&limit=1";
        $photo_resp = @file_get_contents($get_photo_url);
        if ($photo_resp) {
            $photo_data = json_decode($photo_resp, true);
            if (!empty($photo_data['ok']) && !empty($photo_data['result']['photos'])) {
                $file_id = $photo_data['result']['photos'][0][0]['file_id'];
                $file_resp = @file_get_contents("https://api.telegram.org/bot" . BOT_TOKEN . "/getFile?file_id=" . urlencode($file_id));
                if ($file_resp) {
                    $file_data = json_decode($file_resp, true);
                    if (!empty($file_data['ok'])) {
                        $auto_photo_url = "https://api.telegram.org/file/bot" . BOT_TOKEN . "/" . $file_data['result']['file_path'];
                    }
                }
            }
        }

        $bot_me_resp = @file_get_contents("https://api.telegram.org/bot" . BOT_TOKEN . "/getMe");
        $bot_me_data = $bot_me_resp ? json_decode($bot_me_resp, true) : null;
        $bot_uname = $bot_me_data['result']['username'] ?? 'bot';
        $auto_ref_link = "https://t.me/{$bot_uname}?start={$user_id}";

        $stmt_ins = $conn->prepare(
            "INSERT INTO users (chat_id, first_name, username, profile_photo_url, referral_link, registered_at, last_seen)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE chat_id = chat_id"
        );
        $stmt_ins->bind_param('sssss', $user_id, $auto_first_name, $auto_username, $auto_photo_url, $auto_ref_link);
        $stmt_ins->execute();
        $stmt_ins->close();
    }
}

$user_data_dvid = null;
if ($user_id !== '') {
    $stmt_check_user = $conn->prepare("SELECT dvid, is_blocked FROM users WHERE chat_id = ?");
    if ($stmt_check_user) {
        $stmt_check_user->bind_param('s', $user_id);
        $stmt_check_user->execute();
        $result_user = $stmt_check_user->get_result();
        $user_data_dvid = $result_user->fetch_assoc();
        $stmt_check_user->close();
    }
    $is_blocked = isset($user_data_dvid['is_blocked']) && $user_data_dvid['is_blocked'] == 1;
}

if ($user_data_dvid && $user_data_dvid['dvid'] !== null) {
    $is_allowed = true;
} else {
    if (isset($_POST['dvid'])) {
        $device_id = $_POST['dvid'];

        $stmt_check_device = $conn->prepare("SELECT COUNT(*) FROM users WHERE dvid = ?");
        $stmt_check_device->bind_param('s', $device_id);
        $stmt_check_device->execute();
        $stmt_check_device->bind_result($count);
        $stmt_check_device->fetch();
        $stmt_check_device->close();

        if ($count > 0) {
            $message = "⚠️ Sorry! You have already created an account with this device. Please use a different device.";
            $is_allowed = false;
        } else {
            $stmt_update = $conn->prepare("UPDATE users SET dvid = ? WHERE chat_id = ?");
            $stmt_update->bind_param('ss', $device_id, $user_id);
            $stmt_update->execute();
            $stmt_update->close();
            $is_allowed = true;
        }
    }
}

$user = null;
$colors = [];
$texts = [];
$latest_notice = null;

if ($is_allowed && !$is_blocked) {
    $stmt = $conn->prepare("SELECT first_name, username, total_balance, profile_photo_url FROM users WHERE chat_id = ?");
    if ($stmt) {
        $stmt->bind_param("s", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
    }

    // ① Today's Points - ad_logs থেকে আজকের earn
    $today_pts = 0;
    if ($user_id !== '') {
        // ad_logs table এর date column খুঁজে বের করো
        $col_check = $conn->query("SHOW COLUMNS FROM `ad_logs`");
        $ad_cols = [];
        if ($col_check) {
            while ($c = $col_check->fetch_assoc()) {
                $ad_cols[] = $c['Field'];
            }
        }

        // date column আছে কিনা check করো
        $date_col = null;
        foreach (['created_at', 'log_date', 'date', 'timestamp', 'watched_at', 'earn_date'] as $possible) {
            if (in_array($possible, $ad_cols)) {
                $date_col = $possible;
                break;
            }
        }

        if ($date_col !== null) {
            $stmt_today = $conn->prepare(
                "SELECT COALESCE(SUM(amount_earned), 0) as pts 
                 FROM ad_logs WHERE chat_id = ? AND DATE(`$date_col`) = CURDATE()"
            );
            $stmt_today->bind_param("s", $user_id);
            $stmt_today->execute();
            $today_pts = $stmt_today->get_result()->fetch_assoc()['pts'] ?? 0;
            $stmt_today->close();
        } else {
            // date column নেই - শুধু total sum নাও
            $stmt_today = $conn->prepare(
                "SELECT COALESCE(SUM(amount_earned), 0) as pts FROM ad_logs WHERE chat_id = ?"
            );
            $stmt_today->bind_param("s", $user_id);
            $stmt_today->execute();
            $today_pts = $stmt_today->get_result()->fetch_assoc()['pts'] ?? 0;
            $stmt_today->close();
        }
    }

    // Real Top 3 Users
    $top3 = [];
    $top3_result = $conn->query(
        "SELECT first_name, total_balance FROM users 
         ORDER BY total_balance DESC LIMIT 3"
    );
    if ($top3_result) {
        while ($row = $top3_result->fetch_assoc()) {
            $top3[] = $row;
        }
    }

    if ($user_id !== '') {
        $stmt_update = $conn->prepare("UPDATE users SET last_activity = NOW() WHERE chat_id = ?");
        $stmt_update->bind_param("s", $user_id);
        $stmt_update->execute();
        $stmt_update->close();
    }

    $notice_query = $conn->query("SELECT notice_title, notice_body FROM notices ORDER BY created_at DESC LIMIT 1");
    if ($notice_query && $notice_query->num_rows > 0) {
        $latest_notice = $notice_query->fetch_assoc();
    }

    $result_colors = $conn->query("SELECT color_name, hex_code FROM indexcolor");
    if ($result_colors) {
        while ($row = $result_colors->fetch_assoc()) {
            $colors[$row['color_name']] = $row['hex_code'];
        }
    }

    $result_texts = $conn->query("SELECT text_name, text_content FROM sitetext");
    if ($result_texts) {
        while ($row = $result_texts->fetch_assoc()) {
            $texts[$row['text_name']] = $row['text_content'];
        }
    }

    if (!$user) {
        die("User not found.");
    }
}
$conn->close();

$primary    = $colors['primary']   ?? '#6c63ff';
$secondary  = $colors['secondary'] ?? '#5a52e0';
$bg_light   = $colors['bg_light']  ?? '#0f0f1a';
$site_title = $texts['site_title'] ?? 'WatchHam';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<title><?php echo htmlspecialchars($site_title); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>





        <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>






<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script src="assets/auth-client.js" defer></script>

<style>
:root {
    --primary:   <?php echo htmlspecialchars($primary); ?>;
    --secondary: <?php echo htmlspecialchars($secondary); ?>;
    --bg:        #0b0b14;
    --surface:   #13131f;
    --surface2:  #1c1c2e;
    --surface3:  #24243a;
    --border:    rgba(255,255,255,0.06);
    --border2:   rgba(255,255,255,0.10);
    --text:      #f0f0ff;
    --muted:     #6b6b8a;
    --muted2:    #9494b0;
    --gold:      #fbbf24;
    --green:     #34d399;
    --red:       #f87171;
}

* { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }

body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    overflow: hidden;
    position: relative;
}

/* ─── AMBIENT BLOBS ─────────────────────────────── */
.blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    opacity: 0.18;
    pointer-events: none;
    z-index: 0;
}
.blob-1 { width:280px; height:280px; background:var(--primary); top:-60px; left:-60px; }
.blob-2 { width:200px; height:200px; background:#06b6d4; bottom:80px; right:-50px; }
.blob-3 { width:160px; height:160px; background:#ec4899; top:45%; left:60%; transform:translate(-50%,-50%); }

/* ─── APP SHELL ─────────────────────────────────── */
.app {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 480px;
    margin: 0 auto;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* ─── TOP BAR ───────────────────────────────────── */
.topbar {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 20px 10px;
}
.tb-logo {
    font-family: 'Syne', sans-serif;
    font-size: 1.35rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    background: linear-gradient(120deg, var(--primary), #06b6d4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.tb-right { display:flex; gap:8px; align-items:center; }
.tb-btn {
    width: 36px; height: 36px;
    border-radius: 10px;
    background: var(--surface2);
    border: 1px solid var(--border2);
    color: var(--muted2);
    font-size: 0.9rem;
    display: flex; align-items:center; justify-content:center;
    cursor: pointer;
    transition: background 0.2s, color 0.2s;
    position: relative;
    text-decoration: none;
}
.tb-btn:active { background: var(--surface3); }
.tb-notif-dot {
    width: 7px; height: 7px;
    background: var(--red);
    border-radius: 50%;
    position: absolute;
    top: 6px; right: 6px;
    border: 1px solid var(--surface2);
}

/* ─── MARQUEE STRIP ─────────────────────────────── */
.marquee-strip {
    flex-shrink: 0;
    background: linear-gradient(90deg, rgba(108,99,255,0.12), rgba(6,182,212,0.08));
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 7px 0;
    font-size: 0.78rem;
    color: var(--muted2);
    overflow: hidden;
    white-space: nowrap;
}
.marquee-strip marquee { display:block; }

/* ─── HERO / WALLET ─────────────────────────────── */
.hero {
    flex-shrink: 0;
    margin: 14px 18px 0;
    background: linear-gradient(135deg, #1a1040 0%, #0d1f35 100%);
    border: 1px solid rgba(108,99,255,0.25);
    border-radius: 22px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    overflow: hidden;
    position: relative;
}
.hero::before {
    content: '';
    position: absolute;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(108,99,255,0.25), transparent 70%);
    top: -40px; right: -30px;
    pointer-events: none;
}
.hero-left {}
.hero-greeting {
    font-size: 0.75rem;
    color: var(--muted2);
    margin-bottom: 2px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
}
.hero-name {
    font-family: 'Syne', sans-serif;
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 10px;
}
.hero-balance-label {
    font-size: 0.7rem;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
}
.hero-balance-val {
    font-family: 'Syne', sans-serif;
    font-size: 1.8rem;
    font-weight: 800;
    color: #fff;
    line-height: 1;
    display: flex;
    align-items: center;
    gap: 6px;
}
.hero-balance-val .coin-icon {
    font-size: 1.2rem;
    color: var(--gold);
}
.hero-right { display:flex; flex-direction:column; align-items:center; gap:6px; }
.hero-avatar {
    width: 54px; height: 54px;
    border-radius: 16px;
    object-fit: cover;
    border: 2px solid rgba(108,99,255,0.4);
    display: block;
}
.hero-username {
    font-size: 0.7rem;
    color: var(--muted);
    text-align: center;
    max-width: 70px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.hero-badge {
    display: flex; align-items:center; gap:4px;
    background: rgba(52,211,153,0.12);
    border: 1px solid rgba(52,211,153,0.25);
    border-radius: 20px;
    padding: 3px 8px;
    font-size: 0.65rem;
    color: var(--green);
    font-weight: 600;
}

/* ─── SECTION LABEL ─────────────────────────────── */
.sec-label {
    flex-shrink: 0;
    padding: 14px 20px 6px;
    font-size: 0.68rem;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 600;
}

/* ─── SCROLL AREA ───────────────────────────────── */
.scroll-area {
    flex: 1;
    overflow-y: auto;
    padding: 0 18px 16px;
    -webkit-overflow-scrolling: touch;
}
.scroll-area::-webkit-scrollbar { display: none; }

/* ─── QUICK ACCESS ROW (horizontal pill buttons) ── */
.quick-row {
    display: flex;
    gap: 10px;
    overflow-x: auto;
    padding-bottom: 4px;
    margin-bottom: 16px;
}
.quick-row::-webkit-scrollbar { display: none; }
.quick-pill {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 7px;
    background: var(--surface2);
    border: 1px solid var(--border2);
    border-radius: 40px;
    padding: 9px 16px;
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--text);
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
    white-space: nowrap;
    text-decoration: none;
}
.quick-pill .qp-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
.quick-pill:active { background: var(--surface3); }
.quick-pill.accent {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-color: transparent;
    color: #fff;
}

/* ─── ACTIVITY LIST ─────────────────────────────── */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: 2px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    overflow: hidden;
    margin-bottom: 16px;
}

.activity-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    cursor: pointer;
    transition: background 0.15s;
    text-decoration: none;
    border-bottom: 1px solid var(--border);
    position: relative;
    overflow: hidden;
}
.activity-row:last-child { border-bottom: none; }
.activity-row::after {
    content: '';
    position: absolute;
    inset: 0;
    background: rgba(108,99,255,0.06);
    opacity: 0;
    transition: opacity 0.15s;
}
.activity-row:active::after { opacity: 1; }

.ar-icon-wrap {
    width: 42px; height: 42px;
    border-radius: 13px;
    display: flex; align-items:center; justify-content:center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.ar-body { flex: 1; min-width: 0; }
.ar-title {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ar-sub {
    font-size: 0.73rem;
    color: var(--muted);
    margin-top: 2px;
}
.ar-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
    flex-shrink: 0;
}
.ar-points {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--gold);
}
.ar-tag {
    font-size: 0.62rem;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 20px;
    letter-spacing: 0.3px;
}
.tag-live  { background:rgba(52,211,153,0.14); color:var(--green); }
.tag-hot   { background:rgba(248,113,113,0.14); color:var(--red); }
.tag-new   { background:rgba(108,99,255,0.18); color:#a78bfa; }
.tag-done  { background:rgba(107,107,138,0.14); color:var(--muted2); }

/* Colour presets for icons */
.ic-purple  { background:rgba(108,99,255,0.15); color:#a78bfa; }
.ic-cyan    { background:rgba(6,182,212,0.13);  color:#67e8f9; }
.ic-green   { background:rgba(52,211,153,0.13); color:#6ee7b7; }
.ic-amber   { background:rgba(251,191,36,0.12); color:#fcd34d; }
.ic-rose    { background:rgba(248,113,113,0.12);color:#fca5a5; }
.ic-blue    { background:rgba(96,165,250,0.12); color:#93c5fd; }
.ic-pink    { background:rgba(236,72,153,0.12); color:#f9a8d4; }
.ic-sky     { background:rgba(56,189,248,0.12); color:#7dd3fc; }

/* ─── STATS ROW ─────────────────────────────────── */
.stats-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 16px;
}
.stat-box {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 14px 16px;
}
.stat-label {
    font-size: 0.68rem;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 6px;
}
.stat-val {
    font-family: 'Syne', sans-serif;
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text);
}
.stat-sub {
    font-size: 0.68rem;
    color: var(--green);
    margin-top: 2px;
}

/* ─── LEADERBOARD ───────────────────────────────── */
.lb-box {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 16px;
    margin-bottom: 16px;
}
.lb-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}
.lb-head-title {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--text);
    display: flex; align-items:center; gap:6px;
}
.lb-see-all {
    font-size: 0.72rem;
    color: #7c9cf5;
    text-decoration: none;
    cursor: pointer;
}
.lb-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 7px 0;
    border-bottom: 1px solid var(--border);
}
.lb-row:last-child { border-bottom: none; }
.lb-rank {
    font-family: 'Syne', sans-serif;
    font-size: 0.88rem;
    font-weight: 700;
    width: 20px;
    text-align: center;
    color: var(--muted);
}
.lb-rank.r1 { color: var(--gold); }
.lb-rank.r2 { color: #c0c0c0; }
.lb-rank.r3 { color: #cd7f32; }
.lb-av {
    width: 30px; height: 30px;
    border-radius: 9px;
    font-size: 0.78rem;
    font-weight: 700;
    display: flex; align-items:center; justify-content:center;
    color: #fff;
    flex-shrink: 0;
}
.lb-name { flex:1; font-size:0.82rem; }
.lb-pts  { font-size:0.78rem; font-weight:700; color:var(--gold); }

/* ─── FOOTER ────────────────────────────────────── */
.page-footer {
    text-align: center;
    padding: 12px 0 6px;
    font-size: 0.72rem;
    color: var(--muted);
}
.page-footer a {
    color: var(--green);
    text-decoration: none;
    font-weight: 600;
}

/* ─── BOTTOM NAV ────────────────────────────────── */
.bottom-nav {
    flex-shrink: 0;
    background: var(--surface);
    border-top: 1px solid var(--border);
    display: flex;
    align-items: center;
    padding: 8px 0 max(12px, env(safe-area-inset-bottom));
}
.bnav-item {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    cursor: pointer;
    text-decoration: none;
    padding: 4px 0;
    position: relative;
}
.bnav-icon {
    width: 38px; height: 38px;
    border-radius: 12px;
    display: flex; align-items:center; justify-content:center;
    font-size: 1rem;
    color: var(--muted);
    transition: all 0.2s;
}
.bnav-item.active .bnav-icon {
    background: rgba(108,99,255,0.18);
    color: var(--primary);
}
.bnav-label {
    font-size: 0.6rem;
    color: var(--muted);
    font-weight: 500;
}
.bnav-item.active .bnav-label { color: var(--primary); }

/* center FAB */
.bnav-fab {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    cursor: pointer;
}
.bnav-fab-btn {
    width: 48px; height: 48px;
    border-radius: 16px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    display: flex; align-items:center; justify-content:center;
    color: #fff;
    font-size: 1.25rem;
    box-shadow: 0 4px 16px rgba(108,99,255,0.4);
    transition: transform 0.15s;
    margin-top: -10px;
}
.bnav-fab-btn:active { transform: scale(0.92); }
.bnav-fab-label {
    font-size: 0.6rem;
    color: var(--primary);
    font-weight: 600;
}

/* ─── SIDE DRAWER ───────────────────────────────── */
.drawer {
    height: 100%;
    width: 0;
    position: fixed;
    z-index: 900;
    top: 0; left: 0;
    background: var(--surface);
    box-shadow: 4px 0 30px rgba(0,0,0,0.5);
    overflow-x: hidden;
    transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-right: 1px solid var(--border2);
}
.drawer-inner {
    width: 260px;
    padding-top: 60px;
}
.drawer-close {
    position: absolute;
    top: 18px; right: 18px;
    font-size: 1.3rem;
    color: var(--muted);
    cursor: pointer;
    background: var(--surface2);
    width: 34px; height: 34px;
    border-radius: 10px;
    display: flex; align-items:center; justify-content:center;
}
.drawer-logo {
    font-family: 'Syne', sans-serif;
    font-size: 1.2rem;
    font-weight: 800;
    background: linear-gradient(120deg, var(--primary), #06b6d4);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    padding: 0 20px 20px;
    display: block;
}
.drawer a {
    padding: 13px 22px;
    text-decoration: none;
    font-size: 0.92rem;
    color: var(--muted2);
    display: flex;
    align-items: center;
    gap: 12px;
    border-left: 3px solid transparent;
    transition: all 0.2s;
}
.drawer a:hover, .drawer a:active {
    background: var(--surface2);
    color: var(--text);
    border-left-color: var(--primary);
}
.drawer a i { width: 18px; text-align: center; font-size: 0.95rem; color: var(--muted); }
.drawer-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.6);
    display: none;
    z-index: 899;
    backdrop-filter: blur(2px);
}

/* ─── BLOCKED SCREEN ────────────────────────────── */
.blocked-screen {
    position: fixed; inset: 0;
    background: var(--bg);
    display: flex; align-items:center; justify-content:center;
    padding: 30px;
    z-index: 9999;
}
.blocked-box {
    background: var(--surface);
    border: 1px solid rgba(248,113,113,0.25);
    border-radius: 26px;
    padding: 36px 26px;
    text-align: center;
    max-width: 340px;
    width: 100%;
}
.blocked-ring {
    width: 76px; height: 76px;
    border-radius: 50%;
    background: rgba(248,113,113,0.12);
    border: 2px solid rgba(248,113,113,0.3);
    display: flex; align-items:center; justify-content:center;
    margin: 0 auto 20px;
    font-size: 2rem;
    color: var(--red);
    animation: pulse-red 2s infinite;
}
@keyframes pulse-red {
    0%,100%{ box-shadow: 0 0 0 0 rgba(248,113,113,0.2); }
    50%    { box-shadow: 0 0 0 12px rgba(248,113,113,0); }
}
.blocked-box h2 { font-size:1.2rem; font-weight:700; margin-bottom:10px; }
.blocked-box p  { font-size:0.85rem; color:var(--muted2); line-height:1.6; margin-bottom:24px; }
.blocked-btns   { display:flex; flex-direction:column; gap:10px; }
.btn-bl-close {
    background: var(--surface2);
    border: 1px solid var(--border2);
    color: var(--muted2);
    border-radius: 14px;
    padding: 13px;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    transition: background 0.2s;
}
.btn-bl-contact {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border: none;
    color: #fff;
    border-radius: 14px;
    padding: 13px;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    box-shadow: 0 5px 18px rgba(108,99,255,0.35);
}

/* ─── NOTICE MODAL ──────────────────────────────── */
.notice-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.75);
    display: flex; align-items:center; justify-content:center;
    z-index: 2000;
    padding: 24px;
    backdrop-filter: blur(6px);
}
.notice-box {
    background: var(--surface);
    border: 1px solid var(--border2);
    border-radius: 22px;
    padding: 26px 22px;
    width: 100%;
    max-width: 360px;
    animation: popIn 0.35s cubic-bezier(0.34,1.56,0.64,1) forwards;
}
@keyframes popIn {
    from { transform:scale(0.85); opacity:0; }
    to   { transform:scale(1);    opacity:1; }
}
.notice-icon {
    width: 54px; height: 54px;
    border-radius: 16px;
    background: rgba(108,99,255,0.14);
    display: flex; align-items:center; justify-content:center;
    font-size: 1.5rem;
    margin-bottom: 16px;
}
.notice-box h3 { font-size:1rem; font-weight:700; margin-bottom:8px; }
.notice-box p  { font-size:0.83rem; color:var(--muted2); line-height:1.6; margin-bottom:20px; }
.btn-notice-close {
    width: 100%;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border: none;
    color: #fff;
    border-radius: 14px;
    padding: 12px;
    font-size: 0.92rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
}

/* ─── LOADING / ERROR SCREENS ───────────────────── */
.center-screen {
    position: fixed; inset: 0;
    display: flex; align-items:center; justify-content:center;
    flex-direction: column;
    gap: 14px;
    background: var(--bg);
    padding: 30px;
    text-align: center;
}
.cs-box {
    background: var(--surface);
    border: 1px solid var(--border2);
    border-radius: 22px;
    padding: 36px 26px;
    max-width: 340px;
    width: 100%;
}
.cs-spin {
    width: 48px; height: 48px;
    border: 3px solid var(--border2);
    border-top-color: var(--primary);
    border-radius: 50%;
    margin: 0 auto 16px;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.cs-box h3 { font-size:1rem; font-weight:700; margin-bottom:8px; }
.cs-box p  { font-size:0.85rem; color:var(--muted2); line-height:1.6; }

/* ─── TOAST ─────────────────────────────────────── */
#svToast {
    position: fixed;
    bottom: 90px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--surface2);
    border: 1px solid var(--border2);
    color: var(--muted2);
    padding: 9px 20px;
    border-radius: 30px;
    font-size: 0.78rem;
    z-index: 5000;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s;
    white-space: nowrap;
}
</style>
</head>
<body>

<!-- Ambient blobs -->
<div class="blob blob-1"></div>
<div class="blob blob-2"></div>
<div class="blob blob-3"></div>

<?php if ($is_blocked): ?>

<!-- ══ BLOCKED ══════════════════════════════════════ -->
<div class="blocked-screen">
    <div class="blocked-box">
        <div class="blocked-ring"><i class="fas fa-ban"></i></div>
        <h2>Account Suspended</h2>
        <p>Your account has been suspended by the administrator. If you believe this is a mistake, please reach out to our support team.</p>
        <div class="blocked-btns">
            <button class="btn-bl-close" onclick="if(window.Telegram?.WebApp){window.Telegram.WebApp.close();}else{window.close();}">Close App</button>
            <button class="btn-bl-contact" onclick="window.location.href='support.php?user_id=<?php echo (int)$user_id; ?>'">
                <i class="fas fa-headset"></i> Contact Support
            </button>
        </div>
    </div>
</div>

<?php elseif ($is_allowed): ?>

<!-- ══ MAIN APP ═════════════════════════════════════ -->

<!-- Drawer -->
<div id="drawer" class="drawer">
    <div class="drawer-inner">
        <div class="drawer-close" onclick="closeDrawer()"><i class="fas fa-times"></i></div>
        <span class="drawer-logo"><?php echo htmlspecialchars($site_title); ?></span>
        <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-play-circle"></i> Activities</a>
        <a href="channel.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fab fa-telegram-plane"></i> Channels</a>
        <a href="webvisit.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-globe"></i> Explore</a>
        <a href="top_users.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-trophy"></i> Leaderboard</a>
        <a href="withdraw.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-wallet"></i> Redeem</a>
        <a href="profile.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-user-circle"></i> My Profile</a>
        <a href="history.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-history"></i> History</a>
        <a href="notice.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-bell"></i> Announcements</a>
        <a href="support.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-headset"></i> Help & Support</a>
        <a href="developer.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-code"></i> Developer</a>
    </div>
</div>
<div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>

<div class="app">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="tb-logo"><?php echo htmlspecialchars($site_title); ?></div>
        <div class="tb-right">
            <a href="notice.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="tb-btn">
                <i class="fas fa-bell"></i>
                <span class="tb-notif-dot"></span>
            </a>
            <div class="tb-btn" onclick="openDrawer()">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </div>

    <!-- MARQUEE -->
    <div class="marquee-strip">
        <marquee behavior="scroll" direction="left">আজকের সকল কার্যক্রম সম্পন্ন করুন এবং পুরস্কার সংগ্রহ করুন! রিডিম রিকোয়েস্ট দেওয়ার ২৪ ঘণ্টার মধ্যে পেমেন্ট পাবেন। &nbsp;&nbsp;&nbsp; Complete today's activities and collect your rewards! Payment within 24 hours.</marquee>
    </div>

    <!-- HERO WALLET -->
    <div class="hero">
        <div class="hero-left">
            <div class="hero-greeting">Welcome back</div>
            <div class="hero-name"><?php echo htmlspecialchars($user['first_name'] ?? 'Guest'); ?></div>
            <div class="hero-balance-label">Your Points</div>
            <div class="hero-balance-val">
                <span class="coin-icon"><i class="fas fa-coins"></i></span>
                <?php echo number_format($user['total_balance'] ?? 0, 2); ?>
            </div>
        </div>
        <div class="hero-right">
            <img src="<?php echo htmlspecialchars($user['profile_photo_url'] ?? 'https://placehold.co/54x54/1c1c2e/a78bfa?text=' . strtoupper(substr($user['first_name'] ?? 'U', 0, 1))); ?>" alt="Avatar" class="hero-avatar">
            <div class="hero-username">@<?php echo htmlspecialchars($user['username'] ?? 'N/A'); ?></div>
            <div class="hero-badge"><i class="fas fa-circle" style="font-size:5px;"></i> Active</div>
        </div>
    </div>

    <!-- SCROLL CONTENT -->
    <div class="scroll-area">

        <!-- QUICK ACCESS -->
        <div class="sec-label">Quick Access</div>
        <div class="quick-row">
            <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="quick-pill accent">
                <i class="fas fa-play"></i> Activities
            </a>
            <a href="channel.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="quick-pill">
                <span class="qp-dot" style="background:#06b6d4;"></span> Channels
            </a>
            <a href="webvisit.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="quick-pill">
                <span class="qp-dot" style="background:#34d399;"></span> Explore
            </a>
            <a href="withdraw.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="quick-pill">
                <span class="qp-dot" style="background:#fbbf24;"></span> Redeem
            </a>
        </div>

        <!-- STATS -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-label">Today's Points</div>
                <!-- ② Real today's points from ad_logs -->
                <div class="stat-val"><?php echo number_format($today_pts, 2); ?></div>
                <div class="stat-sub">↑ Reset daily</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Total Points</div>
                <div class="stat-val"><?php echo number_format($user['total_balance'] ?? 0, 2); ?></div>
                <div class="stat-sub">↑ All time</div>
            </div>
        </div>

        <!-- ACTIVITY LIST -->
        <div class="sec-label">Daily Activities</div>
        <div class="activity-list">

            <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-purple"><i class="fas fa-play-circle"></i></div>
                <div class="ar-body">
                    <div class="ar-title">Daily Activities</div>
                    <div class="ar-sub">Watch & explore content</div>
                </div>
                <div class="ar-right">
                    <div class="ar-points">+5–50 pts</div>
                    <span class="ar-tag tag-live">LIVE</span>
                </div>
            </a>

            <a href="channel.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-cyan"><i class="fab fa-telegram-plane"></i></div>
                <div class="ar-body">
                    <div class="ar-title">Channel Activities</div>
                    <div class="ar-sub">Discover Telegram channels</div>
                </div>
                <div class="ar-right">
                    <div class="ar-points">+50 pts</div>
                    <span class="ar-tag tag-hot">HOT</span>
                </div>
            </a>

            <a href="webvisit.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-green"><i class="fas fa-globe"></i></div>
                <div class="ar-body">
                    <div class="ar-title">Explore the Web</div>
                    <div class="ar-sub">Visit partner pages</div>
                </div>
                <div class="ar-right">
                    <div class="ar-points">+10 pts</div>
                    <span class="ar-tag tag-new">NEW</span>
                </div>
            </a>

            <a href="top_users.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-amber"><i class="fas fa-trophy"></i></div>
                <div class="ar-body">
                    <div class="ar-title">Leaderboard</div>
                    <div class="ar-sub">See top performers</div>
                </div>
                <div class="ar-right">
                    <div class="ar-points" style="color:var(--muted2);">View</div>
                    <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--muted);"></i>
                </div>
            </a>

            <a href="profile.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-rose"><i class="fas fa-user-circle"></i></div>
                <div class="ar-body">
                    <div class="ar-title">My Profile</div>
                    <div class="ar-sub">View & manage account</div>
                </div>
                <div class="ar-right">
                    <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--muted);"></i>
                </div>
            </a>

            <a href="history.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-blue"><i class="fas fa-history"></i></div>
                <div class="ar-body">
                    <div class="ar-title">History</div>
                    <div class="ar-sub">All past activities</div>
                </div>
                <div class="ar-right">
                    <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--muted);"></i>
                </div>
            </a>

            <a href="support.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="activity-row">
                <div class="ar-icon-wrap ic-pink"><i class="fas fa-headset"></i></div>
                <div class="ar-body">
                    <div class="ar-title">Help & Support</div>
                    <div class="ar-sub">Contact our team</div>
                </div>
                <div class="ar-right">
                    <i class="fas fa-chevron-right" style="font-size:0.7rem;color:var(--muted);"></i>
                </div>
            </a>

        </div>

        <!-- ③ LEADERBOARD - Real data from DB -->
        <div class="lb-box">
            <div class="lb-head">
                <div class="lb-head-title">
                    <i class="fas fa-trophy" style="color:var(--gold);font-size:0.9rem;"></i> Top Members
                </div>
                <a href="top_users.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="lb-see-all">
                    See All →
                </a>
            </div>

            <?php 
            $rank_colors = [
                1 => ['bg' => 'linear-gradient(135deg,#f59e0b,#ef4444)', 'rank_class' => 'r1'],
                2 => ['bg' => 'linear-gradient(135deg,#94a3b8,#cbd5e1)',  'rank_class' => 'r2'],
                3 => ['bg' => 'linear-gradient(135deg,#cd7f32,#a0522d)',  'rank_class' => 'r3'],
            ];
            foreach ($top3 as $i => $top_user):
                $r = $i + 1;
                $initial = strtoupper(substr($top_user['first_name'], 0, 1));
                $col = $rank_colors[$r];
            ?>
            <div class="lb-row">
                <div class="lb-rank <?php echo $col['rank_class']; ?>"><?php echo $r; ?></div>
                <div class="lb-av" style="background:<?php echo $col['bg']; ?>;">
                    <?php echo htmlspecialchars($initial); ?>
                </div>
                <div class="lb-name"><?php echo htmlspecialchars($top_user['first_name']); ?></div>
                <div class="lb-pts"><?php echo number_format($top_user['total_balance'], 2); ?> pts</div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($top3)): ?>
            <div style="text-align:center; padding:20px; color:var(--muted); font-size:0.8rem;">
                No data yet
            </div>
            <?php endif; ?>
        </div>

        <!-- FOOTER -->
        <div class="page-footer">
            <a href="https://t.me/altaslab" target="_blank" style="text-decoration: none; color: inherit; font-weight: 500;">
    <i class="fas fa-code" style="margin-right: 6px; filter: drop-shadow(1px 1px 2px rgba(0,0,0,0.2));"></i>DEVELOPED BY :  
    <span style="color: #28a745;">ALTASLAB BD</span> </a>
        </div>

    </div><!-- /scroll-area -->

    <!-- BOTTOM NAV -->
    <nav class="bottom-nav">
        <div class="bnav-item active">
            <div class="bnav-icon"><i class="fas fa-home"></i></div>
            <div class="bnav-label">Home</div>
        </div>
        <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-play-circle"></i></div>
            <div class="bnav-label">Activities</div>
        </a>
        <a href="refer.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="bnav-fab">
            <div class="bnav-fab-btn"><i class="fas fa-bolt"></i></div>
            <div class="bnav-fab-label">Go</div>
        </a>
        <a href="withdraw.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-wallet"></i></div>
            <div class="bnav-label">Redeem</div>
        </a>
        <a href="profile.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="bnav-item">
            <div class="bnav-icon"><i class="fas fa-user"></i></div>
            <div class="bnav-label">Profile</div>
        </a>
    </nav>

</div><!-- /app -->

<!-- NOTICE MODAL -->
<?php if ($latest_notice): ?>
<div id="noticeModal" class="notice-overlay">
    <div class="notice-box">
        <div class="notice-icon">📢</div>
        <h3><?php echo htmlspecialchars($latest_notice['notice_title']); ?></h3>
        <p><?php echo nl2br(htmlspecialchars($latest_notice['notice_body'])); ?></p>
        <button class="btn-notice-close" onclick="closeNotice()">Got it</button>
    </div>
</div>
<?php endif; ?>

<?php elseif ($no_user_id): ?>

<!-- ══ LOADING ═══════════════════════════════════ -->
<div class="center-screen">
    <div class="cs-box">
        <div class="cs-spin"></div>
        <h3>Detecting Account</h3>
        <p id="status-message">Please open this app through the Telegram bot.</p>
    </div>
</div>

<?php else: ?>

<!-- ══ DEVICE VERIFY ════════════════════════════ -->
<div class="center-screen">
    <div class="cs-box">
        <div class="cs-spin"></div>
        <h3>Setting Up Device</h3>
        <p id="status-message">Verifying your device, please wait...</p>
    </div>
</div>

<?php endif; ?>

<!-- Device ID Form (hidden) -->
<?php if (!$is_allowed && !$no_user_id): ?>
<form id="dvidForm" method="POST" action="" style="display:none;">
    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
    <input type="hidden" id="dvidInput" name="dvid">
</form>
<script>
    function handleDeviceId() {
        let deviceId = localStorage.getItem('dvid');
        if (!deviceId) {
            const userAgent = window.navigator.userAgent;
            const now = new Date();
            const uniquePart = Math.random().toString(36).substring(2, 15) + now.getTime().toString(36);
            deviceId = btoa(userAgent).substring(0, 10) + uniquePart;
            localStorage.setItem('dvid', deviceId);
        }
        document.getElementById('dvidInput').value = deviceId;
        document.getElementById('dvidForm').submit();
    }
    if ('<?php echo json_encode(isset($_POST["dvid"])); ?>' === 'false') {
        handleDeviceId();
    }
</script>
<?php endif; ?>

<?php if (!$is_allowed && isset($_POST['dvid']) && !$no_user_id): ?>
<script>
    alert("<?php echo htmlspecialchars($message); ?>");
</script>
<?php endif; ?>

<!-- TOAST -->
<div id="svToast">WatchHam</div>

<script>
    /* ── Telegram URL sync ── */
    (function() {
        const tgUser = window.Telegram?.WebApp?.initDataUnsafe?.user;
        const url = new URL(window.location.href);
        const currentId = url.searchParams.get('user_id');
        if (!tgUser) {
            if (!currentId) {
                const el = document.getElementById('status-message');
                if (el) el.textContent = 'Unable to detect account. Open from Telegram bot.';
            }
            return;
        }
        const expected = String(tgUser.id);
        if (currentId !== expected) {
            url.searchParams.set('user_id', expected);
            url.searchParams.set('tg_first_name', tgUser.first_name || '');
            url.searchParams.set('tg_username', tgUser.username || '');
            window.location.replace(url.toString());
        }
    })();

    /* ── Telegram WebApp init ── */
    const tg = window.Telegram?.WebApp;
    if (tg) {
        tg.ready();
        tg.expand();
        tg.setHeaderColor('<?php echo htmlspecialchars($primary); ?>');
        tg.setBackgroundColor('<?php echo htmlspecialchars($bg_light); ?>');
    }

    /* ── Drawer ── */
    function openDrawer() {
        document.getElementById('drawer').style.width = '260px';
        document.getElementById('drawerOverlay').style.display = 'block';
    }
    function closeDrawer() {
        document.getElementById('drawer').style.width = '0';
        document.getElementById('drawerOverlay').style.display = 'none';
    }

    /* ── Notice modal ── */
    const noticeModal = document.getElementById('noticeModal');
    if (noticeModal) {
        if (sessionStorage.getItem('wh_notice') === '1') {
            noticeModal.style.display = 'none';
        } else {
            sessionStorage.setItem('wh_notice', '1');
        }
    }
    function closeNotice() {
        if (noticeModal) noticeModal.style.display = 'none';
    }

    /* ── Security ── */
    document.addEventListener('contextmenu', e => { e.preventDefault(); showSV(); });
    document.onkeydown = function(e) {
        if ((e.ctrlKey && 'uU'.includes(e.key)) ||
            e.key === 'F12' ||
            (e.ctrlKey && e.shiftKey && 'IiCcJj'.includes(e.key))) {
            showSV(); return false;
        }
    };
    ['copy','cut'].forEach(evt => document.addEventListener(evt, e => { e.preventDefault(); showSV(); }));

    let _svt = null;
    function showSV() {
        const t = document.getElementById('svToast');
        if (!t) return;
        t.style.opacity = '1';
        clearTimeout(_svt);
        _svt = setTimeout(() => t.style.opacity = '0', 1500);
    }
</script>
</body>
</html>