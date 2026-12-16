<?php
require_once 'ads.php';
// File: index.php
// WatchHam Bot - Redesigned UI

session_start();

if (!isset($_SESSION['is_new_visit'])) {
    $_SESSION['is_new_visit'] = true;
}
session_write_close();

require_once '../config.php';
$conn = require_once '../db.php';

if (!$conn) {
    die("Database connection failed. Please check the database configuration.");
}

$index_mig_flag = sys_get_temp_dir() . '/watchham_index_migrated_v1.flag';
if (!is_file($index_mig_flag)) {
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
            $insert_notice_sql = "INSERT INTO notices (notice_title, notice_body) VALUES ('Welcome to WatchHam!', 'Activate your mining rigs daily and collect block rewards. Vault settlements are processed within 24 hours.');";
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

    @touch($index_mig_flag);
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
        $tg_ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
        $get_photo_url = "https://api.telegram.org/bot" . BOT_TOKEN . "/getUserProfilePhotos?user_id=" . urlencode($user_id) . "&limit=1";
        $photo_resp = @file_get_contents($get_photo_url, false, $tg_ctx);
        if ($photo_resp) {
            $photo_data = json_decode($photo_resp, true);
            if (!empty($photo_data['ok']) && !empty($photo_data['result']['photos'])) {
                $file_id = $photo_data['result']['photos'][0][0]['file_id'];
                $file_resp = @file_get_contents("https://api.telegram.org/bot" . BOT_TOKEN . "/getFile?file_id=" . urlencode($file_id), false, $tg_ctx);
                if ($file_resp) {
                    $file_data = json_decode($file_resp, true);
                    if (!empty($file_data['ok'])) {
                        $auto_photo_url = "https://api.telegram.org/file/bot" . BOT_TOKEN . "/" . $file_data['result']['file_path'];
                    }
                }
            }
        }

        $bot_me_resp = @file_get_contents("https://api.telegram.org/bot" . BOT_TOKEN . "/getMe", false, $tg_ctx);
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
        $device_id = substr(preg_replace('/[^a-zA-Z0-9_\-=]/', '', (string)$_POST['dvid']), 0, 128);
        if ($device_id === '') {
            $message = "Invalid device signature. Please reopen the app.";
            $is_allowed = false;
        } else {
            $stmt_check_device = $conn->prepare("SELECT COUNT(*) FROM users WHERE dvid = ?");
            $stmt_check_device->bind_param('s', $device_id);
            $stmt_check_device->execute();
            $stmt_check_device->bind_result($count);
            $stmt_check_device->fetch();
            $stmt_check_device->close();

            if ($count > 0) {
                $message = "This device is already linked to another miner account.";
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

    // Today's Mined Points - cached date column lookup for ad_logs
    $today_pts = 0;
    if ($user_id !== '') {
        $ad_col_cache = sys_get_temp_dir() . '/watchham_adlogs_datecol.txt';
        $date_col = null;
        if (is_file($ad_col_cache)) {
            $cached = trim((string)@file_get_contents($ad_col_cache));
            $date_col = ($cached !== '' && $cached !== 'NONE') ? $cached : null;
        } else {
            $col_check = $conn->query("SHOW COLUMNS FROM `ad_logs`");
            $ad_cols = [];
            if ($col_check) {
                while ($c = $col_check->fetch_assoc()) {
                    $ad_cols[] = $c['Field'];
                }
            }
            foreach (['created_at', 'log_date', 'date', 'timestamp', 'watched_at', 'earn_date'] as $possible) {
                if (in_array($possible, $ad_cols)) {
                    $date_col = $possible;
                    break;
                }
            }
            @file_put_contents($ad_col_cache, $date_col ?? 'NONE');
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
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
<link rel="stylesheet" href="assets/mining-theme.css"/>





        <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js" defer></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        try {
            if (typeof AdexiumWidget !== 'undefined') {
                const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
                adexiumWidget.autoMode();
            }
        } catch (e) {}
    });
</script>






<script src="https://telegram.org/js/telegram-web-app.js"></script>
<script src="assets/auth-client.js" defer></script>

<style>
:root {
    --primary:   #00f5d4;
    --secondary: #38bdf8;
    --bg:        #060913;
    --surface:   rgba(15, 23, 42, 0.88);
    --surface2:  rgba(30, 41, 59, 0.72);
    --border:    rgba(0, 245, 212, 0.16);
    --border2:   rgba(148, 163, 184, 0.18);
    --text:      #f1f5f9;
    --muted:     #64748b;
    --muted2:    #94a3b8;
    --gold:      #fbbf24;
    --green:     #10b981;
    --red:       #f43f5e;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
body {
    font-family: 'Space Grotesk', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    overflow-x: hidden;
}
a { text-decoration: none; color: inherit; }

.app {
    max-width: 480px; margin: 0 auto; position: relative; z-index: 2;
    height: 100dvh; max-height: 100dvh; display: flex; flex-direction: column;
    overflow: hidden; padding-bottom: 72px;
}
.scroll-area {
    flex: 1; display: flex; flex-direction: column; justify-content: space-between;
    padding: 10px 14px 10px; overflow-y: auto; scrollbar-width: none; gap: 8px;
}
.scroll-area::-webkit-scrollbar { display: none; }

/* Drawer */
.drawer {
    position: fixed; top: 0; right: 0; width: 0; height: 100%;
    background: rgba(8, 13, 26, 0.98); backdrop-filter: blur(18px);
    z-index: 2000; overflow-x: hidden; transition: width 0.28s ease;
    border-left: 1px solid var(--border);
}
.drawer-inner { padding: 22px 18px; width: 260px; }
.drawer-close { text-align: right; font-size: 1.2rem; color: var(--muted2); cursor: pointer; margin-bottom: 12px; }
.drawer-logo { display: block; font-size: 1.15rem; font-weight: 700; color: var(--primary); margin-bottom: 18px; letter-spacing: 0.5px; }
.drawer-inner a {
    display: flex; align-items: center; gap: 12px; padding: 11px 12px;
    border-radius: 12px; color: var(--text); font-size: 0.9rem; font-weight: 500;
    margin-bottom: 4px; transition: background 0.2s;
}
.drawer-inner a:hover { background: rgba(0, 245, 212, 0.1); color: var(--primary); }
.drawer-inner a i { width: 20px; text-align: center; color: var(--primary); }
.drawer-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 1999; }

/* Topbar */
.topbar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 16px; background: rgba(6, 9, 19, 0.85); backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 40;
}
.tb-left { display: flex; align-items: center; gap: 10px; }
.tb-icon {
    width: 34px; height: 34px; border-radius: 10px;
    background: linear-gradient(135deg, rgba(0,245,212,0.2), rgba(56,189,248,0.2));
    border: 1px solid rgba(0,245,212,0.35); color: var(--primary);
    display: flex; align-items: center; justify-content: center; font-size: 0.95rem;
}
.tb-logo { font-weight: 700; font-size: 1.05rem; letter-spacing: 0.2px; }
.tb-sub { font-size: 0.66rem; color: var(--green); font-weight: 600; display: flex; align-items: center; gap: 5px; }
.tb-right { display: flex; align-items: center; gap: 8px; }
.tb-btn {
    width: 36px; height: 36px; border-radius: 11px; background: var(--surface2);
    border: 1px solid var(--border2); display: flex; align-items: center; justify-content: center;
    color: var(--text); cursor: pointer; position: relative;
}
.tb-notif-dot { position: absolute; top: 7px; right: 7px; width: 7px; height: 7px; border-radius: 50%; background: var(--primary); }

/* Ticker */
.marquee-strip {
    background: rgba(0, 245, 212, 0.06); border-bottom: 1px solid var(--border);
    padding: 7px 12px; font-size: 0.74rem; color: var(--muted2);
    display: flex; align-items: center; gap: 8px;
}
.marquee-tag {
    background: rgba(0, 245, 212, 0.16); color: var(--primary);
    font-size: 0.65rem; font-weight: 700; padding: 2px 7px; border-radius: 6px; white-space: nowrap;
}

/* Mining Core Hero */
.mining-core-card {
    background: linear-gradient(160deg, rgba(15, 23, 42, 0.95), rgba(8, 15, 32, 0.98));
    border: 1px solid rgba(0, 245, 212, 0.24);
    border-radius: 20px; padding: 12px 14px; position: relative; overflow: hidden;
    box-shadow: 0 14px 34px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255,255,255,0.06);
}
.mc-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
.mc-user { display: flex; align-items: center; gap: 9px; }
.mc-avatar { width: 34px; height: 34px; border-radius: 10px; object-fit: cover; border: 1px solid rgba(0,245,212,0.35); }
.mc-name { font-size: 0.86rem; font-weight: 700; }
.mc-handle { font-size: 0.68rem; color: var(--muted2); }

.mc-core-wrap { display: flex; flex-direction: column; align-items: center; padding: 4px 0 8px; }
.mc-ring-outer {
    width: 106px; height: 106px; border-radius: 50%; position: relative;
    display: flex; align-items: center; justify-content: center;
    background: radial-gradient(circle, rgba(0,245,212,0.12) 0%, rgba(6,9,19,0.2) 70%);
    box-shadow: 0 0 28px rgba(0, 245, 212, 0.16);
}
.mc-ring-spin {
    position: absolute; inset: 0; border-radius: 50%;
    border: 2px dashed rgba(0, 245, 212, 0.45);
    animation: mineSpinSlow 14s linear infinite;
}
.mc-ring-inner {
    position: absolute; inset: 8px; border-radius: 50%;
    border: 2px solid transparent; border-top-color: var(--secondary); border-bottom-color: var(--primary);
    animation: mineSpinRev 6s linear infinite;
}
.mc-core-center {
    text-align: center; z-index: 2;
}
.mc-core-center i { font-size: 1.25rem; color: var(--primary); margin-bottom: 2px; display: block; }
.mc-hashrate { font-family: 'JetBrains Mono', monospace; font-size: 0.92rem; font-weight: 700; color: #fff; }
.mc-hash-sub { font-size: 0.58rem; color: var(--primary); text-transform: uppercase; letter-spacing: 0.7px; }

.mc-balance-row {
    text-align: center; margin-bottom: 10px;
}
.mc-bal-label { font-size: 0.66rem; color: var(--muted2); text-transform: uppercase; letter-spacing: 0.8px; }
.mc-bal-val {
    font-family: 'JetBrains Mono', monospace; font-size: 1.6rem; font-weight: 700;
    color: var(--gold); display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 1px;
}

.mc-primary-btn {
    display: flex; align-items: center; justify-content: center; gap: 8px;
    width: 100%; padding: 11px 14px; border-radius: 13px;
    background: linear-gradient(135deg, #00f5d4, #0ea5e9);
    color: #04111a; font-weight: 700; font-size: 0.9rem;
    box-shadow: 0 8px 20px rgba(0, 245, 212, 0.28);
    transition: transform 0.18s ease;
}
.mc-primary-btn:active { transform: scale(0.97); }

/* Spread Mining Triggers */
.boost-pills {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: 7px; margin-top: 9px;
}
.boost-pill {
    background: rgba(30, 41, 59, 0.7); border: 1px solid var(--border2);
    border-radius: 11px; padding: 7px 5px; text-align: center;
    transition: border-color 0.2s, transform 0.15s;
}
.boost-pill:hover { border-color: var(--primary); transform: translateY(-1px); }
.boost-pill i { font-size: 0.92rem; margin-bottom: 3px; display: block; }
.boost-pill span { display: block; font-size: 0.68rem; font-weight: 600; color: var(--text); }
.boost-pill small { display: block; font-size: 0.58rem; color: var(--primary); margin-top: 1px; }

/* Stats */
.stats-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.stat-box {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 14px; padding: 10px 12px;
}
.stat-label { font-size: 0.68rem; color: var(--muted2); font-weight: 500; }
.stat-val { font-family: 'JetBrains Mono', monospace; font-size: 1.1rem; font-weight: 700; color: #fff; margin: 2px 0 1px; }
.stat-sub { font-size: 0.62rem; color: var(--green); font-weight: 600; }

/* Compact Node Command Dock (Redesigned) */
.node-telemetry-bar {
    display: flex; align-items: center; justify-content: space-between;
    background: rgba(0, 245, 212, 0.05); border: 1px solid rgba(0, 245, 212, 0.14);
    border-radius: 12px; padding: 6px 12px; font-size: 0.66rem; color: var(--muted2);
}
.nt-item { display: flex; align-items: center; gap: 5px; font-family: 'JetBrains Mono', monospace; }
.nt-item strong { color: var(--primary); font-weight: 700; }

.quick-dock {
    display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px;
    background: rgba(15, 23, 42, 0.72);
    border: 1px solid rgba(0, 245, 212, 0.18);
    border-radius: 18px;
    padding: 8px;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255,255,255,0.04);
}
.qd-item {
    position: relative;
    background: linear-gradient(160deg, rgba(30, 41, 59, 0.65), rgba(15, 23, 42, 0.85));
    border: 1px solid rgba(148, 163, 184, 0.14);
    border-radius: 13px; padding: 9px 4px 8px; text-align: center;
    display: flex; flex-direction: column; align-items: center; gap: 5px;
    transition: border-color 0.2s, transform 0.15s, background 0.2s;
}
.qd-item:hover, .qd-item:active {
    border-color: rgba(0, 245, 212, 0.5);
    background: rgba(0, 245, 212, 0.08);
    transform: translateY(-2px);
}
.qd-icon-ring {
    width: 32px; height: 32px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.92rem;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(255, 255, 255, 0.08);
}
.qd-item span { font-size: 0.66rem; font-weight: 600; color: var(--text); letter-spacing: 0.2px; }
.qd-badge {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.5rem; font-weight: 700; letter-spacing: 0.5px;
    padding: 1px 5px; border-radius: 5px;
    background: rgba(0, 245, 212, 0.12); color: var(--primary);
    text-transform: uppercase;
}

/* Section Label */
.sec-label {
    font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.9px;
    color: var(--muted2); font-weight: 700; margin: 14px 2px 9px;
    display: flex; align-items: center; justify-content: space-between;
}

/* Mining Operations List */
.activity-list { display: flex; flex-direction: column; gap: 9px; margin-bottom: 16px; }
.activity-row {
    display: flex; align-items: center; gap: 12px; padding: 12px 13px;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 16px; transition: border-color 0.2s, transform 0.15s;
}
.activity-row:hover { border-color: rgba(0,245,212,0.4); transform: translateY(-1px); }
.ar-icon-wrap {
    width: 42px; height: 42px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center; font-size: 1.08rem; flex-shrink: 0;
}
.ic-purple { background: rgba(0, 245, 212, 0.14); color: #00f5d4; }
.ic-cyan   { background: rgba(56, 189, 248, 0.14); color: #38bdf8; }
.ic-green  { background: rgba(16, 185, 129, 0.14); color: #34d399; }
.ic-amber  { background: rgba(251, 191, 36, 0.14); color: #fbbf24; }
.ic-rose   { background: rgba(244, 63, 94, 0.14); color: #fb7185; }
.ic-blue   { background: rgba(99, 102, 241, 0.14); color: #818cf8; }
.ic-pink   { background: rgba(236, 72, 153, 0.14); color: #f472b6; }
.ar-body { flex: 1; min-width: 0; }
.ar-title { font-size: 0.9rem; font-weight: 600; color: var(--text); }
.ar-sub { font-size: 0.72rem; color: var(--muted2); margin-top: 1px; }
.ar-right { text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 3px; }
.ar-points { font-family: 'JetBrains Mono', monospace; font-size: 0.76rem; font-weight: 700; color: var(--gold); }
.ar-tag { font-size: 0.6rem; font-weight: 700; padding: 2px 7px; border-radius: 6px; letter-spacing: 0.4px; }
.tag-live { background: rgba(16, 185, 129, 0.18); color: #34d399; }
.tag-hot  { background: rgba(251, 191, 36, 0.18); color: #fbbf24; }
.tag-new  { background: rgba(0, 245, 212, 0.18); color: #00f5d4; }

/* Leaderboard */
.lb-box {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: 18px; padding: 14px; margin-bottom: 16px;
}
.lb-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.lb-head-title { font-size: 0.88rem; font-weight: 700; display: flex; align-items: center; gap: 7px; }
.lb-see-all { font-size: 0.74rem; color: var(--primary); font-weight: 600; }
.lb-row { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-top: 1px solid var(--border2); }
.lb-row:first-of-type { border-top: none; }
.lb-rank { width: 22px; text-align: center; font-weight: 700; font-size: 0.8rem; color: var(--muted2); }
.lb-av { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.82rem; color: #fff; }
.lb-name { flex: 1; font-size: 0.84rem; font-weight: 600; }
.lb-pts { font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; font-weight: 700; color: var(--primary); }

/* Modals & Status Screens */
.blocked-screen, .center-screen, .notice-overlay {
    position: fixed; inset: 0; background: rgba(6, 9, 19, 0.94);
    display: flex; align-items: center; justify-content: center; padding: 20px; z-index: 3000;
}
.blocked-box, .cs-box, .notice-box {
    width: 100%; max-width: 360px; background: var(--surface-solid, #0f172a);
    border: 1px solid var(--border); border-radius: 22px; padding: 24px 20px; text-align: center;
}
.blocked-ring { width: 58px; height: 58px; border-radius: 50%; margin: 0 auto 14px; background: rgba(244,63,94,0.16); color: var(--red); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
.blocked-btns { display: flex; gap: 10px; margin-top: 18px; }
.blocked-btns button { flex: 1; padding: 11px; border-radius: 12px; border: none; font-weight: 600; cursor: pointer; }
.btn-bl-close { background: var(--surface2); color: var(--text); }
.btn-bl-contact { background: var(--primary); color: #04111a; }
.cs-spin { width: 42px; height: 42px; border: 3px solid rgba(0,245,212,0.2); border-top-color: var(--primary); border-radius: 50%; margin: 0 auto 14px; animation: mineSpinSlow 0.9s linear infinite; }
.notice-icon { font-size: 2rem; margin-bottom: 10px; }
.notice-box h3 { margin-bottom: 8px; font-size: 1.05rem; }
.notice-box p { font-size: 0.84rem; color: var(--muted2); line-height: 1.5; margin-bottom: 16px; }
.btn-notice-close { width: 100%; padding: 11px; border-radius: 12px; border: none; background: linear-gradient(135deg, #00f5d4, #0ea5e9); color: #04111a; font-weight: 700; cursor: pointer; }
.page-footer { text-align: center; font-size: 0.72rem; color: var(--muted); padding: 8px 0 12px; }
#svToast {
    position: fixed;
    bottom: 90px;
    left: 50%;
    transform: translateX(-50%);
    background: #0f172a;
    border: 1px solid var(--border);
    color: var(--primary);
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
<body class="mining-theme">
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
        <span class="drawer-logo"><i class="fas fa-microchip"></i> <?php echo htmlspecialchars($site_title); ?> Miner</span>
        <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-server"></i> Mining Rigs</a>
        <a href="channel.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fab fa-telegram-plane"></i> Mining Pools</a>
        <a href="webvisit.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-cubes"></i> Node Explorer</a>
        <a href="refer.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-users"></i> Mining Squad</a>
        <a href="top_users.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-trophy"></i> Top Miners</a>
        <a href="withdraw.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-vault"></i> Mining Vault</a>
        <a href="profile.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-user-astronaut"></i> Miner Profile</a>
        <a href="history.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-history"></i> Block Logs</a>
        <a href="notice.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-bell"></i> Network Notices</a>
        <a href="support.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-headset"></i> Node Support</a>
        <a href="developer.php?user_id=<?php echo htmlspecialchars($user_id); ?>"><i class="fas fa-code"></i> Developer</a>
    </div>
</div>
<div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>

<div class="app">

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="tb-left">
            <div class="tb-icon"><i class="fas fa-microchip"></i></div>
            <div>
                <div class="tb-logo"><?php echo htmlspecialchars($site_title); ?> Miner</div>
                <div class="tb-sub"><span class="mine-pulse-dot"></span> CLOUD NODE ONLINE</div>
            </div>
        </div>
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

    <!-- NETWORK TICKER -->
    <div class="marquee-strip">
        <span class="marquee-tag">MAINNET</span>
        <marquee behavior="scroll" direction="left">Cloud Mining Pool Active &bull; Boost your hashrate daily &amp; validate block rewards &bull; Vault settlements processed within 24 hours &bull; Keep your rigs synced for maximum yield.</marquee>
    </div>

    <!-- SCROLL CONTENT -->
    <div class="scroll-area">

        <!-- HERO MINING CORE -->
        <div class="mining-core-card">
            <div class="mc-header">
                <div class="mc-user">
                    <img src="<?php echo htmlspecialchars($user['profile_photo_url'] ?? 'https://placehold.co/54x54/0f172a/00f5d4?text=' . strtoupper(substr($user['first_name'] ?? 'U', 0, 1))); ?>" alt="Avatar" class="mc-avatar">
                    <div>
                        <div class="mc-name"><?php echo htmlspecialchars($user['first_name'] ?? 'Miner'); ?></div>
                        <div class="mc-handle">@<?php echo htmlspecialchars($user['username'] ?? 'miner_node'); ?></div>
                    </div>
                </div>
                <div class="mine-status-pill">
                    <span class="mine-pulse-dot"></span> MINING
                </div>
            </div>

            <div class="mc-core-wrap">
                <div class="mc-ring-outer">
                    <div class="mc-ring-spin"></div>
                    <div class="mc-ring-inner"></div>
                    <div class="mc-core-center">
                        <i class="fas fa-bolt"></i>
                        <div class="mc-hashrate" id="liveHashrate"><?php echo number_format(12.5 + (($today_pts ?? 0) * 1.8), 2); ?> H/s</div>
                        <div class="mc-hash-sub">LIVE HASHRATE</div>
                    </div>
                </div>
            </div>

            <div class="mc-balance-row">
                <div class="mc-bal-label">Total Mined Balance</div>
                <div class="mc-bal-val">
                    <i class="fas fa-coins" style="font-size:1.45rem;"></i>
                    <span><?php echo number_format($user['total_balance'] ?? 0, 2); ?></span>
                </div>
            </div>

            <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="mc-primary-btn">
                <i class="fas fa-rocket"></i> Start Mining &amp; Boost Hashrate
            </a>

            <!-- Spread Mining Triggers (Maps to Rigs/Boosters) -->
            <div class="boost-pills">
                <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>&rig=gigapub" class="boost-pill">
                    <i class="fas fa-fire" style="color:#fbbf24;"></i>
                    <span>Overclock</span>
                    <small>+Hashrate</small>
                </a>
                <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>&rig=adsgram" class="boost-pill">
                    <i class="fas fa-battery-three-quarters" style="color:#00f5d4;"></i>
                    <span>Refill Power</span>
                    <small>+Energy</small>
                </a>
                <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>&rig=monetag" class="boost-pill">
                    <i class="fas fa-cube" style="color:#38bdf8;"></i>
                    <span>Claim Block</span>
                    <small>+Reward</small>
                </a>
            </div>
        </div>

        <!-- TELEMETRY STATS -->
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-label"><i class="fas fa-wave-square" style="color:var(--primary);"></i> Today's Mined</div>
                <div class="stat-val"><?php echo number_format($today_pts, 2); ?></div>
                <div class="stat-sub">↑ Resets every 24h</div>
            </div>
            <div class="stat-box">
                <div class="stat-label"><i class="fas fa-database" style="color:var(--gold);"></i> Total Mined</div>
                <div class="stat-val"><?php echo number_format($user['total_balance'] ?? 0, 2); ?></div>
                <div class="stat-sub">↑ Verified on node</div>
            </div>
        </div>

        <!-- LIVE NODE TELEMETRY -->
        <div class="node-telemetry-bar">
            <div class="nt-item"><i class="fas fa-cubes" style="color:var(--primary);"></i> Block <strong id="liveBlockHeight">#849,210</strong></div>
            <div class="nt-item"><i class="fas fa-signal" style="color:var(--green);"></i> Latency <strong>14ms</strong></div>
            <div class="nt-item"><i class="fas fa-shield-alt" style="color:var(--secondary);"></i> <strong>99.9%</strong> Sync</div>
        </div>

        <!-- REDESIGNED NODE COMMAND DOCK -->
        <div class="quick-dock">
            <a href="channel.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="qd-item">
                <div class="qd-icon-ring" style="color:#38bdf8;background:rgba(56,189,248,0.12);border-color:rgba(56,189,248,0.25);">
                    <i class="fab fa-telegram-plane"></i>
                </div>
                <span>Pools</span>
                <div class="qd-badge" style="color:#38bdf8;background:rgba(56,189,248,0.12);">JOIN</div>
            </a>
            <a href="webvisit.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="qd-item">
                <div class="qd-icon-ring" style="color:#34d399;background:rgba(16,185,129,0.12);border-color:rgba(16,185,129,0.25);">
                    <i class="fas fa-cubes"></i>
                </div>
                <span>Explorer</span>
                <div class="qd-badge" style="color:#34d399;background:rgba(16,185,129,0.12);">SCAN</div>
            </a>
            <a href="top_users.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="qd-item">
                <div class="qd-icon-ring" style="color:#fbbf24;background:rgba(251,191,36,0.12);border-color:rgba(251,191,36,0.25);">
                    <i class="fas fa-trophy"></i>
                </div>
                <span>Top Miners</span>
                <div class="qd-badge" style="color:#fbbf24;background:rgba(251,191,36,0.12);">RANK</div>
            </a>
            <a href="history.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="qd-item">
                <div class="qd-icon-ring" style="color:#a78bfa;background:rgba(167,139,250,0.12);border-color:rgba(167,139,250,0.25);">
                    <i class="fas fa-history"></i>
                </div>
                <span>Logs</span>
                <div class="qd-badge" style="color:#a78bfa;background:rgba(167,139,250,0.12);">SYNC</div>
            </a>
        </div>

    </div><!-- /scroll-area -->

    <!-- BOTTOM NAV -->
    <nav class="mine-bottom-nav">
        <div class="mine-bnav-item active">
            <i class="fas fa-microchip"></i>
            <span>Mine</span>
        </div>
        <a href="job1.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="mine-bnav-item">
            <i class="fas fa-server"></i>
            <span>Rigs</span>
        </a>
        <a href="refer.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="mine-bnav-fab">
            <div class="mine-bnav-fab-btn"><i class="fas fa-bolt"></i></div>
            <div class="mine-bnav-fab-label">Squad</div>
        </a>
        <a href="withdraw.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="mine-bnav-item">
            <i class="fas fa-wallet"></i>
            <span>Vault</span>
        </a>
        <a href="profile.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="mine-bnav-item">
            <i class="fas fa-user-astronaut"></i>
            <span>Miner</span>
        </a>
    </nav>

</div><!-- /app -->

<script>
(function() {
    const el = document.getElementById('liveHashrate');
    if (!el) return;
    const base = <?php echo json_encode(round(12.5 + (($today_pts ?? 0) * 1.8), 2)); ?>;
    setInterval(() => {
        const jitter = (Math.random() * 0.6 - 0.3);
        el.textContent = (base + jitter).toFixed(2) + ' H/s';
    }, 1800);
})();
</script>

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
    alert(<?php echo json_encode($message); ?>);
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
