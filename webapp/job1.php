<?php
session_start();
define('IS_VALID_PAGE', true);

header("Cache-Control: no-store, no-cache, must-revalidate");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
header("Pragma: no-cache");

date_default_timezone_set('Asia/Dhaka');

require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';
if (!$conn) die("Database connection failed.");

// ── One-time Table Migration Guard ──
$job1_mig_flag = sys_get_temp_dir() . '/watchham_job1_migrated_v1.flag';
if (!is_file($job1_mig_flag)) {
    @$conn->query("ALTER TABLE task_proofs MODIFY user_id VARCHAR(50) NOT NULL");
    $conn->query("CREATE TABLE IF NOT EXISTS `ad_click_logs` (
      `id`         INT AUTO_INCREMENT PRIMARY KEY,
      `chat_id`    BIGINT NOT NULL,
      `milestone`  INT NOT NULL,
      `click_url`  VARCHAR(1000) DEFAULT '',
      `time_spent` INT DEFAULT 0,
      `is_valid`   TINYINT DEFAULT 0,
      `created_at` DATETIME DEFAULT current_timestamp()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    @touch($job1_mig_flag);
}

function getFlagEmoji($code) {
    if (!$code) return '🌍';
    $code = strtoupper($code);
    return mb_convert_encoding('&#' . (127397 + ord($code[0])) . ';&#' . (127397 + ord($code[1])) . ';', 'UTF-8', 'HTML-ENTITIES');
}

$user_id = intval($_GET['user_id'] ?? 0);

$vpn = $conn->query("SELECT * FROM vpn_control LIMIT 1")->fetch_assoc();
$vpn_status           = $vpn['vpn_required_status'] ?? 'off';
$allowed_countries_str = $vpn['required_country'] ?? '';
$allowed_countries    = array_filter(array_map('trim', explode(',', strtoupper($allowed_countries_str))));
$is_any_except_bd     = in_array('ANY_EXCEPT_BD', $allowed_countries);

$country_names = [
    'AE'=>'UAE','AF'=>'Afghanistan','AL'=>'Albania','AM'=>'Armenia','AO'=>'Angola',
    'AR'=>'Argentina','AT'=>'Austria','AU'=>'Australia','AZ'=>'Azerbaijan','BD'=>'Bangladesh',
    'BE'=>'Belgium','BR'=>'Brazil','CA'=>'Canada','CH'=>'Switzerland','CL'=>'Chile',
    'CM'=>'Cameroon','CN'=>'China','CO'=>'Colombia','CY'=>'Cyprus','CZ'=>'Czech Republic',
    'DE'=>'Germany','DK'=>'Denmark','DZ'=>'Algeria','EG'=>'Egypt','ES'=>'Spain',
    'ET'=>'Ethiopia','FI'=>'Finland','FR'=>'France','GB'=>'United Kingdom','GH'=>'Ghana',
    'GR'=>'Greece','HK'=>'Hong Kong','HU'=>'Hungary','ID'=>'Indonesia','IE'=>'Ireland',
    'IL'=>'Israel','IN'=>'India','IQ'=>'Iraq','IT'=>'Italy','JM'=>'Jamaica','JO'=>'Jordan',
    'JP'=>'Japan','KE'=>'Kenya','KH'=>'Cambodia','KW'=>'Kuwait','LB'=>'Lebanon',
    'LK'=>'Sri Lanka','LU'=>'Luxembourg','MA'=>'Morocco','MX'=>'Mexico','MY'=>'Malaysia',
    'NG'=>'Nigeria','NL'=>'Netherlands','NO'=>'Norway','NZ'=>'New Zealand','PH'=>'Philippines',
    'PK'=>'Pakistan','PL'=>'Poland','PT'=>'Portugal','QA'=>'Qatar','RO'=>'Romania',
    'SA'=>'Saudi Arabia','SE'=>'Sweden','SG'=>'Singapore','TH'=>'Thailand','TR'=>'Turkey',
    'UA'=>'Ukraine','US'=>'United States','VN'=>'Vietnam','ZA'=>'South Africa'
];

function getNetConfig($conn, $table) {
    $res = $conn->query("SELECT * FROM $table LIMIT 1");
    if ($res && $res->num_rows > 0) return $res->fetch_assoc();
    return ['status'=>'off','ad_id'=>'','reward_amount'=>0,'daily_limit'=>0,'hourly_limit'=>0,'wait_time'=>5];
}

$net_m    = getNetConfig($conn, 'ad_settings_monetag');
$net_g    = getNetConfig($conn, 'ad_settings_gigapub');
$net_a    = getNetConfig($conn, 'ad_settings_adexora');
$net_o    = getNetConfig($conn, 'ad_settings_onclckvd');
$net_ads  = getNetConfig($conn, 'ad_settings_adsgram');
$net_rich = getNetConfig($conn, 'ad_settings_richads');

$global_daily_limit =
    ($net_m['status']=='on'    ? (int)$net_m['daily_limit']    : 0) +
    ($net_g['status']=='on'    ? (int)$net_g['daily_limit']    : 0) +
    ($net_a['status']=='on'    ? (int)$net_a['daily_limit']    : 0) +
    ($net_o['status']=='on'    ? (int)$net_o['daily_limit']    : 0) +
    ($net_ads['status']=='on'  ? (int)$net_ads['daily_limit']  : 0) +
    ($net_rich['status']=='on' ? (int)$net_rich['daily_limit'] : 0);

$global_hourly_limit =
    ($net_m['status']=='on'    ? (int)$net_m['hourly_limit']    : 0) +
    ($net_g['status']=='on'    ? (int)$net_g['hourly_limit']    : 0) +
    ($net_a['status']=='on'    ? (int)$net_a['hourly_limit']    : 0) +
    ($net_o['status']=='on'    ? (int)$net_o['hourly_limit']    : 0) +
    ($net_ads['status']=='on'  ? (int)$net_ads['hourly_limit']  : 0) +
    ($net_rich['status']=='on' ? (int)$net_rich['hourly_limit'] : 0);

// ── Click Task Config (popup_tasks table) ──
$click_task = $conn->query("SELECT * FROM popup_tasks LIMIT 1")->fetch_assoc();
$click_freq = ($click_task && (int)$click_task['frequency'] > 0) ? (int)$click_task['frequency'] : 5;
$click_link = ($click_task && !empty($click_task['link_url'])) ? $click_task['link_url'] : '';

function checkPendingClick($conn, $uid, $ads_watched, $click_freq, $click_link) {
    if (!$click_link || $ads_watched <= 0) return ['locked' => false, 'milestone' => 0, 'url' => ''];
    $stmt = $conn->prepare("SELECT id FROM ad_click_logs WHERE chat_id = ? AND milestone = ? AND is_valid = 1 LIMIT 1");
    for ($m = $click_freq; $m <= $ads_watched; $m += $click_freq) {
        $stmt->bind_param("si", $uid, $m);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $stmt->close();
            return ['locked' => true, 'milestone' => $m, 'url' => $click_link];
        }
    }
    $stmt->close();
    return ['locked' => false, 'milestone' => 0, 'url' => ''];
}

function checkVpnAccess($vpn_status, $allowed_countries, $is_any_except_bd) {
    if ($vpn_status !== 'on') return ['allowed' => true, 'country' => ''];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($ip === '127.0.0.1' || $ip === '::1' || $ip === '') return ['allowed' => true, 'country' => ''];

    // Cache GeoIP lookup in session for 15 minutes to prevent 3s delay on every click/load
    $cache_key = 'geo_cache_' . md5($ip);
    $u_country = '';
    if (isset($_SESSION[$cache_key]) && (time() - ($_SESSION[$cache_key]['ts'] ?? 0)) < 900) {
        $u_country = $_SESSION[$cache_key]['country'];
    } else {
        $ch = curl_init("http://ip-api.com/json/{$ip}?fields=countryCode,status");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        $geo = json_decode(curl_exec($ch), true);
        curl_close($ch);
        $u_country = strtoupper($geo['countryCode'] ?? '');
        if ($u_country !== '') {
            $_SESSION[$cache_key] = ['country' => $u_country, 'ts' => time()];
        }
    }

    if ($is_any_except_bd) {
        if (empty($u_country) || $u_country === 'BD') return ['allowed' => false, 'country' => $u_country];
        return ['allowed' => true, 'country' => $u_country];
    }
    if (empty($u_country) || (!empty($allowed_countries) && !in_array($u_country, $allowed_countries))) {
        return ['allowed' => false, 'country' => $u_country];
    }
    return ['allowed' => true, 'country' => $u_country];
}

function getAuthenticatedJobUserId($fallback_uid, $tg_init_data = '') {
    $auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (empty($auth_header) && function_exists('apache_request_headers')) {
        $hdrs = apache_request_headers();
        $auth_header = $hdrs['Authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(.+)$/i', $auth_header, $m)) {
        $jwt_uid = verifyJwtToken($m[1]);
        if ($jwt_uid) return (string)$jwt_uid;
    }
    if (!empty($tg_init_data)) {
        $init_uid = validateTelegramInitData($tg_init_data);
        if ($init_uid) return (string)$init_uid;
    }
    return '';
}

// ═══════════════════════════════════════════
//  POST HANDLER
// ═══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Proof Upload ──
    if (isset($_POST['action']) && $_POST['action'] === 'upload_proof') {
        header('Content-Type: application/json');
        $auth_uid = getAuthenticatedJobUserId($_POST['user_id'] ?? '', $_POST['tgInitData'] ?? '');
        $uid = $auth_uid ?: preg_replace('/\D/', '', (string)($_POST['user_id'] ?? ''));
        if (!$auth_uid) {
            exit(json_encode(['success'=>false,'message'=>'Authentication required. Please reopen from Telegram.']));
        }
        $milestone = (int)($_POST['milestone'] ?? 0);
        if (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] !== UPLOAD_ERR_OK) {
            exit(json_encode(['success'=>false,'message'=>'Please select a valid image file.']));
        }
        $ext = strtolower(pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) || $_FILES['proof_image']['size'] > 5 * 1024 * 1024) {
            exit(json_encode(['success'=>false,'message'=>'Invalid file type or size (max 5MB JPG/PNG).']));
        }
        $file_tmp   = $_FILES['proof_image']['tmp_name'];
        $image_hash = md5_file($file_tmp);
        $check_dup  = $conn->prepare("SELECT id FROM task_proofs WHERE image_hash = ?");
        $check_dup->bind_param("s", $image_hash);
        $check_dup->execute();
        if ($check_dup->get_result()->num_rows > 0) {
            exit(json_encode(['success'=>false,'message'=>'Snapshot already submitted!']));
        }
        $img_data = base64_encode(file_get_contents($file_tmp));
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.imgbb.com/1/upload?key=05f6d952db3c50d96e164d325d64157d');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, ['image' => $img_data]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);
        if (isset($response['data']['url'])) {
            $img_url = $response['data']['url'];
            $stmt = $conn->prepare("INSERT INTO task_proofs (user_id, milestone, image_hash, file_path, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->bind_param("siss", $uid, $milestone, $image_hash, $img_url);
            if ($stmt->execute()) exit(json_encode(['success'=>true,'message'=>'Verification snapshot uploaded!']));
        }
        exit(json_encode(['success'=>false,'message'=>'Upload failed.']));
    }

    // ── Save Click Log ──
    $raw_input = file_get_contents("php://input");
    $input     = json_decode($raw_input, true) ?? [];

    if (isset($input['action']) && $input['action'] === 'save_click') {
        header('Content-Type: application/json');
        $auth_uid = getAuthenticatedJobUserId($input['user_id'] ?? '', $input['tgInitData'] ?? '');
        if (!$auth_uid) {
            exit(json_encode(['success'=>false,'message'=>'Authentication required.']));
        }
        $uid        = $auth_uid;
        $milestone  = (int)($input['milestone'] ?? 0);
        $time_spent = (int)($input['time_spent'] ?? 0);
        $click_url  = substr((string)($input['click_url'] ?? ''), 0, 1000);
        $is_valid   = ($time_spent >= 30) ? 1 : 0;

        if (!$uid || $milestone <= 0) {
            exit(json_encode(['success'=>false,'message'=>'Invalid data']));
        }

        $stmt_ex = $conn->prepare("SELECT id, is_valid FROM ad_click_logs WHERE chat_id = ? AND milestone = ? LIMIT 1");
        $stmt_ex->bind_param("si", $uid, $milestone);
        $stmt_ex->execute();
        $existing = $stmt_ex->get_result();
        if ($existing->num_rows > 0) {
            $row = $existing->fetch_assoc();
            $stmt_ex->close();
            if (!$row['is_valid']) {
                $stmt_up_c = $conn->prepare("UPDATE ad_click_logs SET time_spent = ?, is_valid = ?, click_url = ? WHERE chat_id = ? AND milestone = ?");
                $stmt_up_c->bind_param("iissi", $time_spent, $is_valid, $click_url, $uid, $milestone);
                $stmt_up_c->execute();
                $stmt_up_c->close();
            } else {
                $is_valid = 1;
            }
        } else {
            $stmt_ex->close();
            $stmt_in_c = $conn->prepare("INSERT INTO ad_click_logs (chat_id, milestone, click_url, time_spent, is_valid) VALUES (?, ?, ?, ?, ?)");
            $stmt_in_c->bind_param("sisii", $uid, $milestone, $click_url, $time_spent, $is_valid);
            $stmt_in_c->execute();
            $stmt_in_c->close();
        }

        exit(json_encode(['success'=>true,'is_valid'=>$is_valid,'time_spent'=>$time_spent]));
    }

    // ── Claim Block Reward ──
    header('Content-Type: application/json');
    $auth_uid = getAuthenticatedJobUserId($input['user_id'] ?? '', $input['tgInitData'] ?? '');
    if (!$auth_uid) {
        exit(json_encode(['success'=>false,'message'=>'Authentication failed. Please reopen from Telegram.']));
    }
    $uid = $auth_uid;
    $net = $input['network']  ?? '';
    if (!$uid) exit(json_encode(['success'=>false,'message'=>'Invalid User ID']));

    $vpn_check = checkVpnAccess($vpn_status, $allowed_countries, $is_any_except_bd);
    session_write_close();
    if (!$vpn_check['allowed']) exit(json_encode(['success'=>false,'message'=>'Region / VPN mismatch!']));

    $stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
    $stmt->bind_param("s", $uid);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    if (!$u) exit(json_encode(['success'=>false,'message'=>'User not found']));

    // ── Check Node Sync Calibration Lock ──
    $click_pending = checkPendingClick($conn, $uid, (int)$u['total_ads_watched'], $click_freq, $click_link);
    if ($click_pending['locked']) {
        exit(json_encode([
            'success'  => false,
            'message'  => 'Node Sync calibration required! Keep Node Explorer open for 30s.',
            'need_click'=> true,
            'click_milestone' => $click_pending['milestone'],
            'click_url'       => $click_pending['url']
        ]));
    }

    // ── Check Screenshot Proof Lock ──
    $task_cfg_api = $conn->query("SELECT * FROM popup_tasks LIMIT 1")->fetch_assoc();
    if ($task_cfg_api && $task_cfg_api['status'] === 'on' && $u['total_ads_watched'] > 0) {
        $freq = (int)$task_cfg_api['frequency'];
        $expected_milestone = floor($u['total_ads_watched'] / $freq) * $freq;
        if ($expected_milestone > 0) {
            $stmt_pc = $conn->prepare("SELECT status FROM task_proofs WHERE user_id = ? AND milestone = ? ORDER BY id DESC LIMIT 1");
            $stmt_pc->bind_param("si", $uid, $expected_milestone);
            $stmt_pc->execute();
            $proof_check = $stmt_pc->get_result();
            if ($proof_check->num_rows == 0 || $proof_check->fetch_assoc()['status'] === 'rejected') {
                exit(json_encode(['success'=>false,'message'=>'Upload rig verification snapshot first!']));
            }
            $stmt_pc->close();
        }
    }

    // ── Network Setup ──
    $cfg = []; $col_daily = ''; $col_hourly = '';
    if     ($net == 'monetag')  { $cfg=$net_m;    $col_daily='today_monetag_ads';   $col_hourly='today_monetag_hourly';  }
    elseif ($net == 'gigapub')  { $cfg=$net_g;    $col_daily='today_gigapub_ads';   $col_hourly='today_gigapub_hourly';  }
    elseif ($net == 'adexora')  { $cfg=$net_a;    $col_daily='today_adexora_ads';   $col_hourly='today_adexora_hourly';  }
    elseif ($net == 'onclckvd') { $cfg=$net_o;    $col_daily='today_onclckvd_ads';  $col_hourly='today_onclckvd_hourly'; }
    elseif ($net == 'adsgram')  { $cfg=$net_ads;  $col_daily='today_adsgram_ads';   $col_hourly='today_adsgram_hourly';  }
    elseif ($net == 'richads')  { $cfg=$net_rich; $col_daily='today_richads_ads';   $col_hourly='today_richads_hourly';  }
    else exit(json_encode(['success'=>false,'message'=>'Invalid Network']));

    if ($cfg['status'] !== 'on') exit(json_encode(['success'=>false,'message'=>'Network disabled']));
    if ($u[$col_daily]  >= $cfg['daily_limit'])  exit(json_encode(['success'=>false,'message'=>'Daily limit reached']));
    if ($u[$col_hourly] >= $cfg['hourly_limit']) exit(json_encode(['success'=>false,'message'=>'Hourly limit reached']));

    $reward         = (float)$cfg['reward_amount'];
    $now            = date('Y-m-d H:00:00');
    $new_col_daily  = (int)($u[$col_daily]  ?? 0) + 1;
    $new_col_hourly = (int)($u[$col_hourly] ?? 0) + 1;
    $new_balance    = (float)($u['total_balance'] ?? 0) + $reward;
    $new_watched    = (int)($u['total_ads_watched'] ?? 0) + 1;

    $stmt_up = $conn->prepare("UPDATE users SET total_balance=?, $col_daily=?, $col_hourly=?, total_ads_watched=?, last_ad_hour_date=? WHERE chat_id=?");
    $stmt_up->bind_param("diiiss", $new_balance, $new_col_daily, $new_col_hourly, $new_watched, $now, $uid);

    if ($stmt_up->execute()) {
        $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, ?, ?)");
        $stmt_log->bind_param("ssd", $uid, $net, $reward);
        $stmt_log->execute();

        if ($u['referrer_id']) {
            $stmt_comm = $conn->prepare("SELECT commission_rate FROM refer_commission LIMIT 1");
            $stmt_comm->execute();
            $comm_row  = $stmt_comm->get_result()->fetch_assoc();
            $comm      = $comm_row['commission_rate'] ?? 10;
            $bonus     = ($reward * $comm) / 100;
            $stmt_ref  = $conn->prepare("UPDATE users SET total_balance = total_balance + ? WHERE chat_id = ?");
            $stmt_ref->bind_param("ds", $bonus, $u['referrer_id']);
            $stmt_ref->execute();
        }

        $stmt_new = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
        $stmt_new->bind_param("s", $uid);
        $stmt_new->execute();
        $new_u = $stmt_new->get_result()->fetch_assoc();

        // ── Check if Node Sync is now needed after this block ──
        $need_click_now   = false;
        $click_url_now    = '';
        $click_mile_now   = 0;
        if ($click_link && $new_watched % $click_freq === 0) {
            $stmt_cn = $conn->prepare("SELECT id FROM ad_click_logs WHERE chat_id = ? AND milestone = ? AND is_valid = 1 LIMIT 1");
            $stmt_cn->bind_param("si", $uid, $new_watched);
            $stmt_cn->execute();
            if ($stmt_cn->get_result()->num_rows === 0) {
                $need_click_now = true;
                $click_url_now  = $click_link;
                $click_mile_now = $new_watched;
            }
            $stmt_cn->close();
        }

        echo json_encode([
            'success'         => true,
            'amount'          => $reward,
            'new_balance'     => $new_u['total_balance'],
            'total_watched'   => (int)$new_u['total_ads_watched'],
            'today_monetag'   => (int)$new_u['today_monetag_ads'],
            'today_gigapub'   => (int)$new_u['today_gigapub_ads'],
            'today_adexora'   => (int)$new_u['today_adexora_ads'],
            'today_onclckvd'  => (int)$new_u['today_onclckvd_ads'],
            'today_adsgram'   => (int)$new_u['today_adsgram_ads'],
            'today_richads'   => (int)$new_u['today_richads_ads'],
            'hourly_monetag'  => (int)$new_u['today_monetag_hourly'],
            'hourly_gigapub'  => (int)$new_u['today_gigapub_hourly'],
            'hourly_adexora'  => (int)$new_u['today_adexora_hourly'],
            'hourly_onclckvd' => (int)$new_u['today_onclckvd_hourly'],
            'hourly_adsgram'  => (int)$new_u['today_adsgram_hourly'],
            'hourly_richads'  => (int)$new_u['today_richads_hourly'],
            // ── Click tracking fields ──
            'need_click'      => $need_click_now,
            'click_milestone' => $click_mile_now,
            'click_url'       => $click_url_now,
            'click_freq'      => $click_freq
        ]);
    } else {
        echo json_encode(['success'=>false,'message'=>'DB Error']);
    }
    exit;
}

// ═══════════════════════════════════════════
//  PAGE LOAD
// ═══════════════════════════════════════════
if (!$user_id) die("User ID missing");

$vpn_check = checkVpnAccess($vpn_status, $allowed_countries, $is_any_except_bd);
session_write_close();
if (!$vpn_check['allowed']) {
    $display_countries = [];
    if ($is_any_except_bd) {
        $display_countries_html = '<p style="color:#94a3b8;font-size:13px;">All countries allowed <strong style="color:#f87171;">except Bangladesh 🇧🇩</strong></p>';
    } else {
        foreach ($allowed_countries as $code) {
            $name  = $country_names[$code] ?? $code;
            $flag  = getFlagEmoji($code);
            $display_countries[] = "<span style='display:inline-flex;align-items:center;gap:5px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);padding:5px 10px;border-radius:20px;font-size:12px;margin:3px;'>{$flag} {$name}</span>";
        }
        $display_countries_html = !empty($display_countries)
            ? '<div style="display:flex;flex-wrap:wrap;justify-content:center;gap:4px;margin-top:10px;">' . implode('', $display_countries) . '</div>'
            : '<p style="color:#64748b;font-size:13px;">No regions configured.</p>';
    }
    die("<!DOCTYPE html><html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Restricted</title><style>*{margin:0;padding:0;box-sizing:border-box}body{font-family:'DM Sans',sans-serif;background:#0b0b14;color:#f0f0ff;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.box{text-align:center;max-width:420px}.icon{font-size:64px;margin-bottom:20px}h2{font-size:24px;font-weight:700;margin-bottom:10px}hr{border:none;border-top:1px solid rgba(255,255,255,.08);margin:20px 0}.label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#475569;margin-bottom:12px}</style></head><body><div class='box'><div class='icon'>🚫</div><h2>Access Restricted</h2><p style='color:#64748b;font-size:14px;margin-bottom:24px'>Not available in your region.</p><hr><div class='label'>Available In</div>{$display_countries_html}</div></body></html>");
}

$user_stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
$user_stmt->bind_param("s", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$today    = date('Y-m-d');
$hour_now = date('Y-m-d H:00:00');

if ($user['last_ad_date'] !== $today) {
    $stmt_rst_d = $conn->prepare("UPDATE users SET today_monetag_ads=0,today_gigapub_ads=0,today_adexora_ads=0,today_onclckvd_ads=0,today_adsgram_ads=0,today_richads_ads=0,last_ad_date=? WHERE chat_id=?");
    $stmt_rst_d->bind_param("si", $today, $user_id);
    $stmt_rst_d->execute();
    $stmt_rst_d->close();
    $user['today_monetag_ads']=$user['today_gigapub_ads']=$user['today_adexora_ads']=0;
    $user['today_onclckvd_ads']=$user['today_adsgram_ads']=$user['today_richads_ads']=0;
    $user['last_ad_date']=$today;
}
if ($user['last_ad_hour_date'] !== $hour_now) {
    $stmt_rst_h = $conn->prepare("UPDATE users SET today_monetag_hourly=0,today_gigapub_hourly=0,today_adexora_hourly=0,today_onclckvd_hourly=0,today_adsgram_hourly=0,today_richads_hourly=0,last_ad_hour_date=? WHERE chat_id=?");
    $stmt_rst_h->bind_param("si", $hour_now, $user_id);
    $stmt_rst_h->execute();
    $stmt_rst_h->close();
    $user['today_monetag_hourly']=$user['today_gigapub_hourly']=$user['today_adexora_hourly']=0;
    $user['today_onclckvd_hourly']=$user['today_adsgram_hourly']=$user['today_richads_hourly']=0;
    $user['last_ad_hour_date']=$hour_now;
}

$daily_used  = (int)$user['today_monetag_ads']    + (int)$user['today_gigapub_ads']    + (int)$user['today_adexora_ads']
             + (int)$user['today_onclckvd_ads']   + (int)$user['today_adsgram_ads']    + (int)$user['today_richads_ads'];
$hourly_used = (int)$user['today_monetag_hourly'] + (int)$user['today_gigapub_hourly'] + (int)$user['today_adexora_hourly']
             + (int)$user['today_onclckvd_hourly']+ (int)$user['today_adsgram_hourly'] + (int)$user['today_richads_hourly'];

$daily_pct  = $global_daily_limit  > 0 ? min(100, round(($daily_used  / $global_daily_limit)  * 100, 2)) : 0;
$hourly_pct = $global_hourly_limit > 0 ? min(100, round(($hourly_used / $global_hourly_limit) * 100, 2)) : 0;

// ── Screenshot Proof Lock ──
$task_cfg = $conn->query("SELECT * FROM popup_tasks LIMIT 1")->fetch_assoc();
$is_locked = false; $milestone = 0; $proof_status = 'none';
if ($task_cfg && $task_cfg['status'] === 'on' && $user['total_ads_watched'] > 0) {
    $freq = (int)$task_cfg['frequency'];
    $expected_milestone = floor($user['total_ads_watched'] / $freq) * $freq;
    if ($expected_milestone > 0) {
        $stmt_pchk = $conn->prepare("SELECT status FROM task_proofs WHERE user_id = ? AND milestone = ? ORDER BY id DESC LIMIT 1");
        $stmt_pchk->bind_param("si", $user_id, $expected_milestone);
        $stmt_pchk->execute();
        $proof_check = $stmt_pchk->get_result();
        if ($proof_check->num_rows == 0) {
            $is_locked = true; $proof_status = 'pending_upload'; $milestone = $expected_milestone;
        } else {
            $p_row = $proof_check->fetch_assoc();
            if ($p_row['status'] === 'rejected') { $is_locked = true; $proof_status = 'rejected'; $milestone = $expected_milestone; }
        }
        $stmt_pchk->close();
    }
}

// ── Click Requirement Lock ──
$click_pending    = checkPendingClick($conn, $user_id, (int)$user['total_ads_watched'], $click_freq, $click_link);
$need_click_lock  = $click_pending['locked'];
$click_lock_mile  = $click_pending['milestone'];
$click_lock_url   = $click_pending['url'];

// Click lock takes priority over screenshot lock
$any_locked = $need_click_lock || $is_locked;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Mining Rigs &amp; Hashrate</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/mining-theme.css">

    <script src="https://richinfo.co/richpartners/telegram/js/tg-ob.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            try {
                if (typeof TelegramAdsController !== 'undefined') {
                    window.TelegramAdsController = new TelegramAdsController();
                    window.TelegramAdsController.initialize({ pubId: "983524", appId: "7259" });
                }
            } catch (e) {}
        });
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script src="assets/auth-client.js" defer></script>

    <?php if ($net_m['status']   == 'on'): ?>
    <script src="//libtl.com/sdk.js" data-zone="<?= $net_m['ad_id'] ?>" data-sdk="show_<?= $net_m['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_g['status']   == 'on'): ?>
    <script src="https://ad.gigapub.tech/script?id=<?= $net_g['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_a['status']   == 'on'): ?>
    <script src="https://adexora.com/cdn/ads.js?id=<?= $net_a['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_o['status']   == 'on'): ?>
    <script src="https://js.onclckvd.com/in-stream-ad-admanager/tma.js"></script>
    <?php endif; ?>
    <?php if ($net_ads['status'] == 'on'): ?>
    <script src="https://sad.adsgram.ai/js/sad.min.js"></script>
    <?php endif; ?>
    <?php if ($net_rich['status'] == 'on'): ?>
    <script src="https://richinfo.co/richpartners/telegram/js/tg-ob.js"></script>
    <?php endif; ?>

    <style>
        :root {
            --primary:   #00f5d4;
            --secondary: #38bdf8;
            --bg:        #060913;
            --surface:   rgba(15, 23, 42, 0.88);
            --surface2:  rgba(30, 41, 59, 0.78);
            --surface3:  rgba(51, 65, 85, 0.85);
            --border:    rgba(0, 245, 212, 0.16);
            --border2:   rgba(0, 245, 212, 0.28);
            --text:      #f1f5f9;
            --muted:     #64748b;
            --muted2:    #94a3b8;
            --gold:      #fbbf24;
            --green:     #10b981;
            --red:       #f43f5e;
        }

        * { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
        body { font-family:'Space Grotesk',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; padding-bottom:96px; overflow-x:hidden; max-width:480px; margin:0 auto; }

        .ambient-blob { position:fixed; border-radius:50%; filter:blur(80px); z-index:-1; opacity:.18; animation:float 10s infinite alternate; pointer-events:none; }
        .blob-1 { top:-10%; left:-10%; width:300px; height:300px; background:var(--primary); }
        .blob-2 { bottom:20%; right:-10%; width:250px; height:250px; background:#06b6d4; animation-duration:14s; }
        @keyframes float { 0%{transform:translate(0,0)} 100%{transform:translate(30px,50px)} }

        header { flex-shrink:0; display:flex; align-items:center; justify-content:space-between; padding:14px 20px 10px; }
        .back-btn { width:36px; height:36px; border-radius:10px; background:var(--surface2); border:1px solid var(--border2); color:var(--muted2); font-size:0.9rem; display:flex; align-items:center; justify-content:center; cursor:pointer; transition:.2s; text-decoration:none; }
        .back-btn:active { background:var(--surface3); }

        .balance-card { background:linear-gradient(135deg,#1a1040 0%,#0d1f35 100%); border:1px solid rgba(108,99,255,0.25); border-radius:20px; padding:8px 16px; display:flex; align-items:center; gap:8px; }
        .balance-val { font-family:'Syne',sans-serif; font-weight:800; font-size:1.1rem; color:#fff; display:flex; align-items:center; gap:6px; }
        .balance-val .coin-icon { font-size:0.9rem; color:var(--gold); }

        .progress-wrap { padding:14px 18px 0; }
        .p-item { margin-bottom:12px; }
        .p-lbl { display:flex; justify-content:space-between; font-size:0.68rem; font-weight:600; color:var(--muted); text-transform:uppercase; margin-bottom:6px; letter-spacing:1px; }
        .p-trk { width:100%; height:8px; background:rgba(255,255,255,.1); border-radius:4px; overflow:hidden; }
        .p-fill { height:100%; border-radius:4px; }
        .fill-d { background:linear-gradient(90deg,var(--primary),var(--secondary)); }
        .fill-h { background:linear-gradient(90deg,#06b6d4,#22d3ee); }

        /* Click progress banner */
        .click-progress-bar {
            margin:10px 18px 0;
            background:var(--surface);
            border:1px solid rgba(108,99,255,0.2);
            border-radius:14px;
            padding:10px 14px;
            display:flex;
            align-items:center;
            gap:10px;
        }
        .click-progress-bar .cp-icon { font-size:18px; flex-shrink:0; }
        .click-progress-bar .cp-text { font-size:12px; color:var(--muted2); flex:1; }
        .click-progress-bar .cp-count { font-size:13px; font-weight:700; color:var(--primary); }

        .pills-scroll { display:flex; gap:8px; overflow-x:auto; padding:8px 18px 14px; scrollbar-width:none; }
        .pill { padding:7px 14px; background:var(--surface); border:1px solid var(--border); border-radius:20px; font-size:0.76rem; font-weight:600; color:var(--muted2); white-space:nowrap; cursor:pointer; transition:.2s; }
        .pill.active { background:rgba(0,245,212,0.14); color:var(--primary); border-color:rgba(0,245,212,0.45); font-weight:700; }
        .pill i { margin-right:5px; }

        /* Rig Telemetry Banner */
        .rig-telemetry {
            margin: 10px 18px 4px;
            background: linear-gradient(150deg, rgba(15, 23, 42, 0.94), rgba(8, 15, 32, 0.98));
            border: 1px solid rgba(0, 245, 212, 0.22);
            border-radius: 16px;
            padding: 11px 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .rt-top { display: flex; justify-content: space-between; align-items: center; }
        .rt-stat { display: flex; flex-direction: column; gap: 1px; }
        .rt-lbl { font-size: 0.6rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.7px; }
        .rt-val { font-family: 'JetBrains Mono', monospace; font-size: 0.88rem; font-weight: 700; color: var(--primary); }
        .rt-console {
            background: rgba(6, 9, 19, 0.75);
            border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 9px;
            padding: 6px 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.66rem;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .rt-console span.hash-ok { color: #34d399; font-weight: 700; }

        .grid-container { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; padding:0 18px 24px; }
        .task-card {
            background: linear-gradient(165deg, rgba(15, 23, 42, 0.92), rgba(10, 16, 30, 0.96));
            border: 1px solid rgba(0, 245, 212, 0.16);
            border-radius: 20px;
            padding: 14px 11px 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            position: relative;
            transition: transform 0.18s ease, border-color 0.2s ease, box-shadow 0.2s ease;
            box-shadow: 0 8px 20px rgba(0,0,0,0.28);
            cursor: pointer;
        }
        .task-card:not(.disabled):hover { border-color: rgba(0, 245, 212, 0.45); }
        .task-card:not(.disabled):active { transform:scale(0.97); }
        .task-card.disabled { filter:grayscale(0.85); opacity:.52; pointer-events:none; background:rgba(10,14,24,0.65); }

        .rig-node-status {
            position: absolute; top: 10px; left: 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.56rem; font-weight: 700;
            color: #34d399; display: flex; align-items: center; gap: 4px;
            background: rgba(16, 185, 129, 0.12); padding: 2px 6px; border-radius: 6px;
        }
        .rig-node-status.off { color: var(--muted); background: rgba(100,116,139,0.16); }
        .rig-node-dot { width: 5px; height: 5px; border-radius: 50%; background: #10b981; box-shadow: 0 0 6px #10b981; }
        .rig-node-status.off .rig-node-dot { background: var(--muted); box-shadow: none; }

        .card-badge { position:absolute; top:10px; right:10px; background:rgba(251,191,36,0.12); border:1px solid rgba(251,191,36,0.28); padding:2px 6px; border-radius:7px; font-family:'JetBrains Mono',monospace; font-size:0.6rem; font-weight:700; color:var(--gold); }
        .card-icon { width:46px; height:46px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.3rem; flex-shrink:0; margin-top:16px; }
        .bg-spin    { background:rgba(108,99,255,0.15); color:#a78bfa; border:1px solid rgba(108,99,255,0.25); }
        .bg-scratch { background:rgba(6,182,212,0.13);  color:#67e8f9; border:1px solid rgba(6,182,212,0.25); }
        .bg-mystery { background:rgba(251,191,36,0.12); color:#fcd34d; border:1px solid rgba(251,191,36,0.25); }
        .bg-boost   { background:rgba(234,179,8,0.12);  color:#fbbf24; border:1px solid rgba(234,179,8,0.25); }
        .bg-claim   { background:rgba(16,185,129,0.13); color:#6ee7b7; border:1px solid rgba(16,185,129,0.25); }
        .bg-unlock  { background:rgba(248,113,113,0.12);color:#fca5a5; border:1px solid rgba(248,113,113,0.25); }

        .card-title { font-family:'Space Grotesk',sans-serif; font-size:0.86rem; font-weight:700; color:var(--text); text-align:center; line-height:1.2; }
        .rig-specs { font-family:'JetBrains Mono',monospace; font-size:0.62rem; color:var(--primary); background:rgba(0,245,212,0.08); padding:2px 8px; border-radius:6px; }
        .card-info  { font-size:0.68rem; color:var(--muted2); font-weight:500; }
        .rig-mini-trk { width:100%; height:4px; background:rgba(255,255,255,0.07); border-radius:4px; overflow:hidden; }
        .rig-mini-fill { height:100%; background:linear-gradient(90deg, var(--primary), #38bdf8); border-radius:4px; transition:width 0.35s ease; }
        .card-btn   { width:100%; margin-top:auto; border:none; border-radius:11px; padding:8px 0; font-family:'Space Grotesk',sans-serif; font-weight:700; font-size:0.74rem; letter-spacing:0.4px; color:#fff; cursor:pointer; transition:.2s; }
        .btn-spin    { background:linear-gradient(135deg,var(--primary),var(--secondary)); box-shadow:0 4px 10px rgba(108,99,255,0.3); }
        .btn-scratch { background:linear-gradient(135deg,#06b6d4,#0891b2); box-shadow:0 4px 10px rgba(6,182,212,0.3); }
        .btn-mystery { background:linear-gradient(135deg,#fbbf24,#d97706); box-shadow:0 4px 10px rgba(251,191,36,0.3); }
        .btn-boost   { background:linear-gradient(135deg,#eab308,#ca8a04); box-shadow:0 4px 10px rgba(234,179,8,0.3); }
        .btn-claim   { background:linear-gradient(135deg,#10b981,#059669); box-shadow:0 4px 10px rgba(16,185,129,0.3); }
        .btn-unlock  { background:linear-gradient(135deg,#f87171,#dc2626); box-shadow:0 4px 10px rgba(248,113,113,0.3); }

        .bottom-nav { position:fixed; bottom:0; left:0; width:100%; background:var(--surface); border-top:1px solid var(--border); display:flex; justify-content:space-around; align-items:flex-end; padding:8px 0 18px; z-index:200; }
        .bnav-item { display:flex; flex-direction:column; align-items:center; gap:4px; color:var(--muted); font-size:10px; font-weight:500; text-decoration:none; flex:1; cursor:pointer; transition:color 0.2s; }
        .bnav-item.active,.bnav-item:active { color:var(--primary); }
        .bnav-icon { font-size:20px; }
        .bnav-label { font-size:10px; font-weight:500; }
        .bnav-fab { display:flex; flex-direction:column; align-items:center; gap:4px; text-decoration:none; flex:1; margin-top:-28px; }
        .bnav-fab-btn { width:54px; height:54px; border-radius:50%; background:linear-gradient(135deg,var(--primary),var(--secondary)); display:flex; align-items:center; justify-content:center; font-size:22px; color:#fff; box-shadow:0 4px 16px rgba(108,99,255,0.4); transition:.2s; }
        .bnav-fab:active .bnav-fab-btn { transform:scale(0.92); }
        .bnav-fab-label { font-size:10px; font-weight:600; color:var(--primary); }

        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.8); backdrop-filter:blur(10px); z-index:2000; display:flex; align-items:center; justify-content:center; padding:20px; }
        .modal-box { background:var(--surface); border:1px solid var(--border2); border-radius:24px; padding:30px; width:100%; max-width:340px; text-align:center; }
        .upload-zone { border:2px dashed var(--border); padding:20px; border-radius:12px; margin:15px 0; cursor:pointer; color:var(--muted); font-size:13px; background:var(--bg); }

        /* ── Click Modal Specific ── */
        .timer-ring {
            width:90px; height:90px; border-radius:50%;
            background:conic-gradient(var(--primary) var(--pct, 100%), rgba(255,255,255,0.08) 0);
            display:flex; align-items:center; justify-content:center;
            margin:0 auto 15px;
            transition:--pct 1s linear;
            position:relative;
        }
        .timer-ring::after {
            content:''; position:absolute; inset:8px; border-radius:50%;
            background:var(--surface);
        }
        .timer-num {
            font-family:'Syne',sans-serif; font-size:26px; font-weight:800;
            position:relative; z-index:1; color:#fff;
        }
        .timer-label { font-size:11px; color:var(--muted); margin-top:-10px; margin-bottom:15px; }

        .pulse-btn { animation:pulse-btn 1.8s infinite; }
        @keyframes pulse-btn { 0%,100%{box-shadow:0 4px 10px rgba(108,99,255,0.3)} 50%{box-shadow:0 4px 24px rgba(108,99,255,0.7)} }

        #toast { position:fixed; bottom:90px; left:50%; transform:translateX(-50%); background:var(--surface2); border:1px solid var(--border2); color:var(--muted2); padding:10px 20px; border-radius:20px; font-size:13px; opacity:0; transition:.3s; pointer-events:none; z-index:3000; white-space:nowrap; box-shadow:0 4px 12px rgba(0,0,0,0.2); }
        #toast.show { opacity:1; bottom:100px; }

        .spinner { width:12px; height:12px; border:2px solid rgba(255,255,255,.3); border-top-color:#fff; border-radius:50%; animation:spin .8s linear infinite; display:inline-block; }
        @keyframes spin { to{transform:rotate(360deg)} }
    </style>
</head>
<body class="mining-theme">
<div class="ambient-blob blob-1"></div>
<div class="ambient-blob blob-2"></div>

<header>
    <a href="index.php?user_id=<?= $user_id ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <div style="text-align:center;">
        <div style="font-size:0.95rem;font-weight:700;letter-spacing:0.3px;">Cloud Mining Rigs</div>
        <div style="font-size:0.65rem;color:var(--primary);font-weight:600;"><span class="mine-pulse-dot" style="display:inline-block;margin-right:4px;"></span>NODES ONLINE</div>
    </div>
    <div class="balance-card" style="background:linear-gradient(135deg,rgba(15,23,42,0.95),rgba(14,165,233,0.18));border-color:rgba(0,245,212,0.3);">
        <span class="coin-icon"><i class="fas fa-coins"></i></span>
        <span class="balance-val mono-num" id="balanceDisplay"><?= number_format($user['total_balance'], 4) ?></span>
    </div>
</header>

<div class="progress-wrap">
    <div class="p-item">
        <div class="p-lbl">
            <span>DAILY MINING CAPACITY</span>
            <span id="txt-d" class="mono-num"><?= $daily_used ?>/<?= $global_daily_limit ?></span>
        </div>
        <div class="p-trk">
            <div class="p-fill fill-d" id="bar-d" style="width:<?= $daily_pct ?>%"></div>
        </div>
    </div>
    <div class="p-item">
        <div class="p-lbl">
            <span>HOURLY NODE POWER</span>
            <span id="txt-h" class="mono-num"><?= $hourly_used ?>/<?= $global_hourly_limit ?></span>
        </div>
        <div class="p-trk">
            <div class="p-fill fill-h" id="bar-h" style="width:<?= $hourly_pct ?>%"></div>
        </div>
    </div>
</div>

<?php
// Show node sync progress bar (when click_link is configured)
if ($click_link && !$need_click_lock):
    $total_watched  = (int)$user['total_ads_watched'];
    $ads_into_cycle = $total_watched % $click_freq;
    $remaining_ads  = $ads_into_cycle === 0 && $total_watched > 0 ? 0 : $click_freq - $ads_into_cycle;
?>
<div class="click-progress-bar">
    <div class="cp-icon">⚡</div>
    <div class="cp-text">Mine <strong id="syncRemaining" style="color:var(--text)"><?= $remaining_ads ?></strong> more block(s) until next Node Sync check</div>
    <div class="cp-count mono-num" id="syncCycleCount"><?= $ads_into_cycle ?>/<?= $click_freq ?></div>
</div>
<?php endif; ?>

<!-- Rig Telemetry Hero -->
<div class="rig-telemetry">
    <div class="rt-top">
        <div class="rt-stat">
            <span class="rt-lbl">Rig Cluster Power</span>
            <span class="rt-val" id="rigClusterHash"><?= number_format(48.2 + ($daily_used * 2.4), 1) ?> MH/s</span>
        </div>
        <div class="rt-stat" style="text-align:center;">
            <span class="rt-lbl">Active Rigs</span>
            <span class="rt-val" style="color:#34d399;"><?= ($net_g['status']=='on') + ($net_ads['status']=='on') + ($net_m['status']=='on') + ($net_o['status']=='on') + ($net_rich['status']=='on') + ($net_a['status']=='on') ?> / 6</span>
        </div>
        <div class="rt-stat" style="text-align:right;">
            <span class="rt-lbl">Node Temp</span>
            <span class="rt-val" style="color:#fbbf24;">42°C OPTIMAL</span>
        </div>
    </div>
    <div class="rt-console">
        <span id="rigConsoleText">0x8a4f...e19c • Validating Share #<?= $daily_used + 1042 ?></span>
        <span class="hash-ok">SYNCED</span>
    </div>
</div>

<div class="pills-scroll">
    <div class="pill active" onclick="filterRigs('all', this)"><i class="fas fa-microchip"></i> All Rigs</div>
    <div class="pill" onclick="filterRigs('hash', this)"><i class="fas fa-bolt"></i> High Hash</div>
    <div class="pill" onclick="filterRigs('cloud', this)"><i class="fas fa-server"></i> Cloud Nodes</div>
    <div class="pill" onclick="filterRigs('pool', this)"><i class="fas fa-cube"></i> Block Pools</div>
</div>

<div class="grid-container">

    <?php
    $g_pct = $net_g['daily_limit'] > 0 ? min(100, round(($user['today_gigapub_ads'] / $net_g['daily_limit']) * 100)) : 0;
    if($net_g['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="hash" id="card-gigapub" onclick="onCardClick('gigapub')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_g['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-spin"><i class="fas fa-microchip"></i></div>
        <div class="card-title">Quantum Rig Alpha</div>
        <div class="rig-specs">48.5 MH/s</div>
        <div class="card-info"><span id="prog-gigapub"><?= $user['today_gigapub_ads'] ?>/<?= $net_g['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-gigapub" style="width:<?= $g_pct ?>%"></div></div>
        <button class="card-btn btn-spin" id="btn-gigapub" style="color:#04111a;">OVERCLOCK</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="hash">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_g['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-spin"><i class="fas fa-microchip"></i></div>
        <div class="card-title">Quantum Rig Alpha</div>
        <div class="rig-specs">48.5 MH/s</div>
        <div class="card-info"><?= $user['today_gigapub_ads'] ?>/<?= $net_g['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $g_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

    <?php
    $ads_pct = $net_ads['daily_limit'] > 0 ? min(100, round(($user['today_adsgram_ads'] / $net_ads['daily_limit']) * 100)) : 0;
    if($net_ads['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="hash" id="card-adsgram" onclick="onCardClick('adsgram')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_ads['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-scratch"><i class="fas fa-bolt"></i></div>
        <div class="card-title">Neural Miner Beta</div>
        <div class="rig-specs">36.0 MH/s</div>
        <div class="card-info"><span id="prog-adsgram"><?= $user['today_adsgram_ads'] ?>/<?= $net_ads['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-adsgram" style="width:<?= $ads_pct ?>%"></div></div>
        <button class="card-btn btn-scratch" id="btn-adsgram">REFILL POWER</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="hash">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_ads['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-scratch"><i class="fas fa-bolt"></i></div>
        <div class="card-title">Neural Miner Beta</div>
        <div class="rig-specs">36.0 MH/s</div>
        <div class="card-info"><?= $user['today_adsgram_ads'] ?>/<?= $net_ads['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $ads_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

    <?php
    $m_pct = $net_m['daily_limit'] > 0 ? min(100, round(($user['today_monetag_ads'] / $net_m['daily_limit']) * 100)) : 0;
    if($net_m['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="cloud" id="card-monetag" onclick="onCardClick('monetag')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_m['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-mystery"><i class="fas fa-cube"></i></div>
        <div class="card-title">Cloud Node Gamma</div>
        <div class="rig-specs">54.2 MH/s</div>
        <div class="card-info"><span id="prog-monetag"><?= $user['today_monetag_ads'] ?>/<?= $net_m['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-monetag" style="width:<?= $m_pct ?>%"></div></div>
        <button class="card-btn btn-mystery" id="btn-monetag" style="color:#04111a;">CLAIM BLOCK</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="cloud">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_m['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-mystery"><i class="fas fa-cube"></i></div>
        <div class="card-title">Cloud Node Gamma</div>
        <div class="rig-specs">54.2 MH/s</div>
        <div class="card-info"><?= $user['today_monetag_ads'] ?>/<?= $net_m['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $m_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

    <?php
    $o_pct = $net_o['daily_limit'] > 0 ? min(100, round(($user['today_onclckvd_ads'] / $net_o['daily_limit']) * 100)) : 0;
    if($net_o['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="hash" id="card-onclckvd" onclick="onCardClick('onclckvd')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_o['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-boost"><i class="fas fa-tachometer-alt"></i></div>
        <div class="card-title">Turbo Core 2x</div>
        <div class="rig-specs">62.0 MH/s</div>
        <div class="card-info"><span id="prog-onclckvd"><?= $user['today_onclckvd_ads'] ?>/<?= $net_o['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-onclckvd" style="width:<?= $o_pct ?>%"></div></div>
        <button class="card-btn btn-boost" id="btn-onclckvd" style="color:#04111a;">BOOST 2X</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="hash">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_o['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-boost"><i class="fas fa-tachometer-alt"></i></div>
        <div class="card-title">Turbo Core 2x</div>
        <div class="rig-specs">62.0 MH/s</div>
        <div class="card-info"><?= $user['today_onclckvd_ads'] ?>/<?= $net_o['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $o_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

    <?php
    $r_pct = $net_rich['daily_limit'] > 0 ? min(100, round(($user['today_richads_ads'] / $net_rich['daily_limit']) * 100)) : 0;
    if($net_rich['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="cloud" id="card-richads" onclick="onCardClick('richads')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_rich['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-claim"><i class="fas fa-server"></i></div>
        <div class="card-title">Hyper Hash Node</div>
        <div class="rig-specs">44.8 MH/s</div>
        <div class="card-info"><span id="prog-richads"><?= $user['today_richads_ads'] ?>/<?= $net_rich['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-richads" style="width:<?= $r_pct ?>%"></div></div>
        <button class="card-btn btn-claim" id="btn-richads">MINE HASH</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="cloud">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_rich['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-claim"><i class="fas fa-server"></i></div>
        <div class="card-title">Hyper Hash Node</div>
        <div class="rig-specs">44.8 MH/s</div>
        <div class="card-info"><?= $user['today_richads_ads'] ?>/<?= $net_rich['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $r_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

    <?php
    $a_pct = $net_a['daily_limit'] > 0 ? min(100, round(($user['today_adexora_ads'] / $net_a['daily_limit']) * 100)) : 0;
    if($net_a['status']=='on'): ?>
    <div class="task-card<?= $any_locked ? ' disabled' : '' ?>" data-cat="pool" id="card-adexora" onclick="onCardClick('adexora')">
        <span class="rig-node-status"><span class="rig-node-dot"></span>ONLINE</span>
        <span class="card-badge">+<?= number_format($net_a['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-unlock"><i class="fas fa-network-wired"></i></div>
        <div class="card-title">Fusion Pool Zeta</div>
        <div class="rig-specs">39.5 MH/s</div>
        <div class="card-info"><span id="prog-adexora"><?= $user['today_adexora_ads'] ?>/<?= $net_a['daily_limit'] ?></span> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" id="bar-adexora" style="width:<?= $a_pct ?>%"></div></div>
        <button class="card-btn btn-unlock" id="btn-adexora">SYNC POOL</button>
    </div>
    <?php else: ?>
    <div class="task-card disabled" data-cat="pool">
        <span class="rig-node-status off"><span class="rig-node-dot"></span>OFFLINE</span>
        <span class="card-badge">+<?= number_format($net_a['reward_amount'],4) ?> WH</span>
        <div class="card-icon bg-unlock"><i class="fas fa-network-wired"></i></div>
        <div class="card-title">Fusion Pool Zeta</div>
        <div class="rig-specs">39.5 MH/s</div>
        <div class="card-info"><?= $user['today_adexora_ads'] ?>/<?= $net_a['daily_limit'] ?> Blocks</div>
        <div class="rig-mini-trk"><div class="rig-mini-fill" style="width:<?= $a_pct ?>%"></div></div>
        <button class="card-btn" style="background:var(--surface2);color:var(--muted);">OFFLINE</button>
    </div>
    <?php endif; ?>

</div>

<nav class="mine-bottom-nav">
    <a href="index.php?user_id=<?= $user_id ?>" class="mine-bnav-item">
        <i class="fas fa-microchip"></i>
        <span>Mine</span>
    </a>
    <a href="job1.php?user_id=<?= $user_id ?>" class="mine-bnav-item active">
        <i class="fas fa-server"></i>
        <span>Rigs</span>
    </a>
    <a href="refer.php?user_id=<?= $user_id ?>" class="mine-bnav-fab">
        <div class="mine-bnav-fab-btn"><i class="fas fa-bolt"></i></div>
        <div class="mine-bnav-fab-label">Squad</div>
    </a>
    <a href="withdraw.php?user_id=<?= $user_id ?>" class="mine-bnav-item">
        <i class="fas fa-wallet"></i>
        <span>Vault</span>
    </a>
    <a href="profile.php?user_id=<?= $user_id ?>" class="mine-bnav-item">
        <i class="fas fa-user-astronaut"></i>
        <span>Miner</span>
    </a>
</nav>

<div id="toast"></div>

<!-- ══════════════════════════════════════ -->
<!--  NODE SYNC CALIBRATION MODAL          -->
<!-- ══════════════════════════════════════ -->
<div class="modal-overlay" id="clickModal" style="display:none;">
    <div class="modal-box">
        <div style="font-size:36px;margin-bottom:6px;">⚡</div>
        <h3 style="font-family:'Space Grotesk',sans-serif;font-size:20px;margin-bottom:6px;">Node Sync Calibration</h3>
        <p style="color:var(--muted);font-size:13px;line-height:1.5;margin-bottom:20px;">
            <span id="clickMileLabel">5</span> blocks mined.<br>
            Open the Node Explorer below and keep it active for<br>
            <strong style="color:var(--text)">30 seconds</strong> to calibrate your rig.
        </p>

        <!-- Timer ring (shows after click) -->
        <div id="timerSection" style="display:none;margin-bottom:16px;">
            <div class="timer-ring" id="timerRing" style="--pct:100%">
                <span class="timer-num" id="timerNum">30</span>
            </div>
            <div class="timer-label">seconds remaining</div>
        </div>

        <!-- Done message -->
        <div id="clickDoneMsg" style="display:none;margin-bottom:16px;">
            <div style="font-size:40px;margin-bottom:8px;">✅</div>
            <div style="color:var(--green);font-weight:700;font-size:16px;">Node Synced! Unlocking rigs...</div>
        </div>

        <!-- Visit button -->
        <button class="card-btn btn-spin pulse-btn" id="visitSiteBtn"
                style="width:100%;padding:14px;font-size:15px;color:#04111a;"
                onclick="onVisitClick()">
            <i class="fas fa-external-link-alt"></i> &nbsp;Open Node Explorer
        </button>
        <div style="margin-top:8px;font-size:11px;color:var(--muted);">
            Explorer opens &rarr; Stay 30s &rarr; Return to resume mining
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════ -->
<!--  RIG HASH VERIFICATION MODAL          -->
<!-- ══════════════════════════════════════ -->
<?php if ($is_locked && !$need_click_lock): ?>
<div class="modal-overlay" id="taskModal">
    <div class="modal-box">
        <div id="noticeView">
            <?php if($proof_status === 'rejected'): ?>
            <div style="background:rgba(248,113,113,0.12);color:#fca5a5;padding:10px;border-radius:8px;font-size:12px;margin-bottom:15px;">
                <i class="fas fa-exclamation-triangle"></i> Verification Rejected. Please upload again.
            </div>
            <?php endif; ?>
            <div style="font-size:30px;margin-bottom:15px;">🛡️</div>
            <h3 style="font-family:'Space Grotesk',sans-serif;font-size:20px;margin-bottom:10px;">Rig Hash Verification</h3>
            <p style="color:var(--muted);font-size:14px;line-height:1.4;margin-bottom:20px;"><?= htmlspecialchars($task_cfg['description'] ?: 'Run node check and upload your verification snapshot.') ?></p>
            <button class="card-btn btn-spin" style="width:100%;padding:14px;color:#04111a;" onclick="playTaskAd()"><i class="fas fa-play"></i> Run Node Check</button>
            <button onclick="document.getElementById('taskModal').style.display='none'" style="background:none;border:none;color:var(--muted);margin-top:12px;font-weight:600;cursor:pointer;width:100%;">Cancel</button>
        </div>
        <div id="uploadView" style="display:none;">
            <div style="font-size:30px;margin-bottom:10px;">📸</div>
            <h3 style="font-family:'Space Grotesk',sans-serif;font-size:20px;margin-bottom:10px;">Upload Snapshot</h3>
            <div class="upload-zone" onclick="document.getElementById('proofInput').click()">
                <i class="fas fa-cloud-upload-alt" style="font-size:24px;margin-bottom:5px;display:block;"></i>
                <span id="fileName">Tap to select</span>
                <input type="file" id="proofInput" accept="image/*" style="display:none">
            </div>
            <button class="card-btn btn-claim" style="width:100%;padding:14px;" id="submitProofBtn" onclick="submitTaskProof()">
                <i class="fas fa-check-circle"></i> Submit Proof
            </button>
            <button onclick="resetTaskState()" style="background:none;border:none;color:var(--muted);margin-top:12px;font-weight:600;cursor:pointer;width:100%;">Cancel</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const config = {
    userId: '<?= $user_id ?>',
    limits: {
        daily:  { total: <?= $global_daily_limit ?>, monetag: <?= (int)$net_m['daily_limit'] ?>, gigapub: <?= (int)$net_g['daily_limit'] ?>, adexora: <?= (int)$net_a['daily_limit'] ?>, onclckvd: <?= (int)$net_o['daily_limit'] ?>, adsgram: <?= (int)$net_ads['daily_limit'] ?>, richads: <?= (int)$net_rich['daily_limit'] ?> },
        hourly: { total: <?= $global_hourly_limit ?>, monetag: <?= (int)$net_m['hourly_limit'] ?>, gigapub: <?= (int)$net_g['hourly_limit'] ?>, adexora: <?= (int)$net_a['hourly_limit'] ?>, onclckvd: <?= (int)$net_o['hourly_limit'] ?>, adsgram: <?= (int)$net_ads['hourly_limit'] ?>, richads: <?= (int)$net_rich['hourly_limit'] ?> }
    },
    status: {
        monetag: '<?= $net_m['status'] ?>', gigapub: '<?= $net_g['status'] ?>',
        adexora: '<?= $net_a['status'] ?>', onclckvd:'<?= $net_o['status'] ?>',
        adsgram: '<?= $net_ads['status'] ?>', richads: '<?= $net_rich['status'] ?>'
    },
    ids: {
        monetag: '<?= $net_m['ad_id'] ?>', onclckvd: '<?= $net_o['ad_id'] ?>',
        adsgram: '<?= $net_ads['ad_id'] ?>', richads_pub: '<?= $net_rich['ad_id'] ?>',
        richads_app: '<?= $net_rich['app_id'] ?? '' ?>'
    },
    waitTimes: {
        monetag:  <?= (int)($net_m['wait_time']    ?? 5) ?>,
        gigapub:  <?= (int)($net_g['wait_time']    ?? 5) ?>,
        adexora:  <?= (int)($net_a['wait_time']    ?? 5) ?>,
        onclckvd: <?= (int)($net_o['wait_time']    ?? 5) ?>,
        adsgram:  <?= (int)($net_ads['wait_time']  ?? 5) ?>,
        richads:  <?= (int)($net_rich['wait_time'] ?? 5) ?>
    },
    clickFreq: <?= $click_freq ?>
};

let state = {
    daily:  {
        monetag:  <?= (int)$user['today_monetag_ads'] ?>,
        gigapub:  <?= (int)$user['today_gigapub_ads'] ?>,
        adexora:  <?= (int)$user['today_adexora_ads'] ?>,
        onclckvd: <?= (int)$user['today_onclckvd_ads'] ?>,
        adsgram:  <?= (int)$user['today_adsgram_ads'] ?>,
        richads:  <?= (int)$user['today_richads_ads'] ?>
    },
    hourly: {
        monetag:  <?= (int)$user['today_monetag_hourly'] ?>,
        gigapub:  <?= (int)$user['today_gigapub_hourly'] ?>,
        adexora:  <?= (int)$user['today_adexora_hourly'] ?>,
        onclckvd: <?= (int)$user['today_onclckvd_hourly'] ?>,
        adsgram:  <?= (int)$user['today_adsgram_hourly'] ?>,
        richads:  <?= (int)$user['today_richads_hourly'] ?>
    },
    totalWatched: <?= (int)$user['total_ads_watched'] ?>
};

const isUserLocked      = <?= ($is_locked && !$need_click_lock) ? 'true' : 'false' ?>;
const currentMilestone  = <?= $milestone ?>;

// ── Click Modal State ──
let clickModal_milestone = <?= $click_lock_mile ?>;
let clickModal_url       = '<?= addslashes($click_lock_url) ?>';
let clickTimerInterval   = null;
let clickStartTime       = null;
let clickDone            = false;

// ── Ad SDK Init ──
let onclckvdApi = null, adsgramUnit = null, richadsController = null;

if (config.status.onclckvd === 'on' && window.initCdTma) {
    window.initCdTma({ id: config.ids.onclckvd })
        .then(api => { onclckvdApi = { show: api }; }).catch(() => {});
}
if (config.status.adsgram === 'on' && config.ids.adsgram) {
    const adsgramInit = () => {
        if (window.Adsgram) {
            try { adsgramUnit = window.Adsgram.init({ blockId: config.ids.adsgram }); } catch(e) {}
        } else { setTimeout(adsgramInit, 200); }
    };
    adsgramInit();
}
if (config.status.richads === 'on' && config.ids.richads_pub && config.ids.richads_app) {
    const richInit = () => {
        if (window.TelegramAdsController) {
            try {
                richadsController = new window.TelegramAdsController();
                richadsController.initialize({ pubId: config.ids.richads_pub, appId: config.ids.richads_app, debug: false });
            } catch(e) {}
        } else { setTimeout(richInit, 200); }
    };
    richInit();
}

// ── Helpers ──
function isNetworkAvailable(net) {
    if (config.status[net] !== 'on') return false;
    if (state.daily[net]  >= config.limits.daily[net])  return false;
    if (state.hourly[net] >= config.limits.hourly[net]) return false;
    return true;
}

function getAdPromise(net) {
    if (net === 'monetag')  return window[`show_${config.ids.monetag}`] ? window[`show_${config.ids.monetag}`]() : Promise.reject('monetag_not_ready');
    if (net === 'gigapub')  return window.showGiga ? window.showGiga() : Promise.reject('gigapub_not_ready');
    if (net === 'onclckvd') return onclckvdApi ? onclckvdApi.show() : Promise.reject('onclckvd_not_ready');
    if (net === 'adexora')  return window.showAdexora ? window.showAdexora({ type: 'rewarded' }) : Promise.reject('adexora_not_ready');
    if (net === 'adsgram')  return adsgramUnit ? adsgramUnit.show() : Promise.reject('adsgram_not_ready');
    if (net === 'richads')  return (richadsController && richadsController.triggerInterstitialVideo) ? richadsController.triggerInterstitialVideo() : Promise.reject('richads_not_ready');
    return Promise.reject('invalid_network');
}

function setBtnLoading(net, loading) {
    const btn = document.getElementById('btn-' + net);
    if (!btn) return;
    if (loading) { btn.dataset.txt = btn.innerHTML; btn.innerHTML = '<span class="spinner"></span>'; btn.disabled = true; }
    else { btn.innerHTML = btn.dataset.txt || 'GO'; btn.disabled = false; }
}

function showToast(msg) {
    const t = document.getElementById('toast');
    t.innerText = msg; t.classList.add('show');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 3000);
}

function filterRigs(cat, el) {
    document.querySelectorAll('.pills-scroll .pill').forEach(p => p.classList.remove('active'));
    if (el) el.classList.add('active');
    document.querySelectorAll('.grid-container .task-card').forEach(card => {
        if (cat === 'all' || card.dataset.cat === cat) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

(function() {
    const cEl = document.getElementById('rigConsoleText');
    if (!cEl) return;
    let share = <?= $daily_used + 1042 ?>;
    setInterval(() => {
        share++;
        const h1 = Math.random().toString(16).substring(2, 6);
        const h2 = Math.random().toString(16).substring(2, 6);
        cEl.textContent = `0x${h1}...${h2} • Validating Share #${share}`;
    }, 2600);
})();

function updateUI() {
    const dTotal = Object.values(state.daily).reduce((a,b)=>+a+ +b, 0);
    const hTotal = Object.values(state.hourly).reduce((a,b)=>+a+ +b, 0);
    document.getElementById('txt-d').innerText = `${dTotal} / ${config.limits.daily.total}`;
    document.getElementById('bar-d').style.width = config.limits.daily.total ? `${Math.min(100,(dTotal/config.limits.daily.total)*100)}%` : '0%';
    document.getElementById('txt-h').innerText = `${hTotal} / ${config.limits.hourly.total}`;
    document.getElementById('bar-h').style.width = config.limits.hourly.total ? `${Math.min(100,(hTotal/config.limits.hourly.total)*100)}%` : '0%';

    const clusterEl = document.getElementById('rigClusterHash');
    if (clusterEl) clusterEl.innerText = (48.2 + (dTotal * 2.4)).toFixed(1) + ' MH/s';

    const syncRemEl = document.getElementById('syncRemaining');
    const syncCycEl = document.getElementById('syncCycleCount');
    if (syncRemEl && syncCycEl && config.clickFreq > 0) {
        const into = state.totalWatched % config.clickFreq;
        const rem = (into === 0 && state.totalWatched > 0) ? 0 : config.clickFreq - into;
        syncRemEl.innerText = rem;
        syncCycEl.innerText = `${into}/${config.clickFreq}`;
    }

    ['monetag','gigapub','adexora','onclckvd','adsgram','richads'].forEach(net => {
        const prog = document.getElementById('prog-' + net);
        const bar  = document.getElementById('bar-' + net);
        const btn  = document.getElementById('btn-'  + net);
        if (prog) prog.innerText = `${state.daily[net]} / ${config.limits.daily[net]}`;
        if (bar && config.limits.daily[net] > 0) {
            bar.style.width = `${Math.min(100, Math.round((state.daily[net] / config.limits.daily[net]) * 100))}%`;
        }
        if (btn && config.status[net] === 'on') {
            if (state.daily[net] >= config.limits.daily[net] || state.hourly[net] >= config.limits.hourly[net]) {
                btn.innerText = 'MAXED ✓'; btn.disabled = true;
                btn.style.background = 'var(--surface)'; btn.style.color = 'var(--muted)';
            }
        }
    });
}

// ═══════════════════════════════════════════
//  CLICK MODAL LOGIC
// ═══════════════════════════════════════════
function showClickModal(milestone, url) {
    clickModal_milestone = milestone;
    clickModal_url       = url;
    clickDone            = false;

    document.getElementById('clickMileLabel').innerText = milestone;
    document.getElementById('timerSection').style.display  = 'none';
    document.getElementById('clickDoneMsg').style.display  = 'none';
    document.getElementById('visitSiteBtn').style.display  = 'block';
    document.getElementById('visitSiteBtn').disabled       = false;
    document.getElementById('visitSiteBtn').innerHTML      = '<i class="fas fa-external-link-alt"></i> &nbsp;Open Node Explorer';

    document.getElementById('clickModal').style.display = 'flex';
}

function onVisitClick() {
    if (clickDone) return;

    // Open the URL
    window.open(clickModal_url, '_blank');

    // Disable button and start timer
    const btn = document.getElementById('visitSiteBtn');
    btn.disabled   = true;
    btn.innerHTML  = '<span class="spinner"></span> &nbsp;Waiting...';

    document.getElementById('timerSection').style.display = 'block';

    let remaining  = 30;
    clickStartTime = Date.now();

    // Update ring visual
    function updateRing(pct) {
        document.getElementById('timerRing').style.background =
            `conic-gradient(var(--primary) ${pct}%, rgba(255,255,255,0.08) 0)`;
    }
    updateRing(100);

    clickTimerInterval = setInterval(() => {
        remaining--;
        document.getElementById('timerNum').innerText = remaining;
        updateRing(Math.max(0, (remaining / 30) * 100));

        if (remaining <= 0) {
            clearInterval(clickTimerInterval);
            const elapsed = Math.round((Date.now() - clickStartTime) / 1000);
            doSaveClick(elapsed);
        }
    }, 1000);
}

async function doSaveClick(time_spent) {
    try {
        const fetcher = window.apiCall ? window.apiCall : fetch;
        const tgInitData = window.Telegram?.WebApp?.initData || '';
        const res = await (await fetcher(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action:     'save_click',
                user_id:    config.userId,
                milestone:  clickModal_milestone,
                click_url:  clickModal_url,
                time_spent: time_spent,
                tgInitData: tgInitData
            })
        })).json();

        if (res.is_valid) {
            clickDone = true;
            document.getElementById('timerSection').style.display  = 'none';
            document.getElementById('visitSiteBtn').style.display  = 'none';
            document.getElementById('clickDoneMsg').style.display  = 'block';
            setTimeout(() => {
                document.getElementById('clickModal').style.display = 'none';
                document.querySelectorAll('.task-card.disabled').forEach(c => {
                    if (c.id) c.classList.remove('disabled');
                });
                clickModal_milestone = 0;
            }, 1000);
        } else {
            showToast('30s sync not completed! Please try again.');
            document.getElementById('timerSection').style.display  = 'none';
            document.getElementById('visitSiteBtn').disabled       = false;
            document.getElementById('visitSiteBtn').innerHTML      = '<i class="fas fa-redo"></i> &nbsp;Retry Sync';
        }
    } catch(e) {
        showToast('Connection error. Try again.');
        document.getElementById('visitSiteBtn').disabled  = false;
        document.getElementById('visitSiteBtn').innerHTML = '<i class="fas fa-redo"></i> &nbsp;Retry';
    }
}

// ── If click lock active on page load ──
<?php if ($need_click_lock): ?>
window.addEventListener('DOMContentLoaded', () => {
    showClickModal(<?= $click_lock_mile ?>, '<?= addslashes($click_lock_url) ?>');
});
<?php endif; ?>

// ═══════════════════════════════════════════
//  MAIN AD CARD CLICK HANDLER
// ═══════════════════════════════════════════
function onCardClick(net) {
    // If click lock active, show click modal
    if (clickModal_milestone > 0 && clickModal_url && !clickDone) {
        showClickModal(clickModal_milestone, clickModal_url);
        return;
    }
    // If screenshot lock active, show that modal
    if (isUserLocked) {
        document.getElementById('taskModal').style.display = 'flex';
        initModal();
        return;
    }
    if (!isNetworkAvailable(net)) {
        showToast('Limit reached or unavailable');
        return;
    }

    setBtnLoading(net, true);
    const startTime     = Date.now();
    const requiredWait  = config.waitTimes[net];
    const skipWaitCheck = (net === 'adsgram' || net === 'richads');

    getAdPromise(net)
        .then(() => {
            const elapsed = (Date.now() - startTime) / 1000;
            if (skipWaitCheck || elapsed >= requiredWait) {
                handleReward(net);
            } else {
                setBtnLoading(net, false);
                showToast(`Mining cycle requires ${requiredWait}s to validate block!`);
            }
        })
        .catch((reason) => {
            setBtnLoading(net, false);
            if (typeof reason === 'string' && reason.endsWith('_not_ready')) {
                showToast('Node initializing, tap again in a moment');
            } else {
                showToast('No block share available right now');
            }
        });
}

async function handleReward(network) {
    try {
        const fetcher = window.apiCall ? window.apiCall : fetch;
        const tgInitData = window.Telegram?.WebApp?.initData || '';
        const res = await (await fetcher(window.location.href, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ user_id: config.userId, network, tgInitData })
        })).json();

        setBtnLoading(network, false);

        if (res.success) {
            state.daily.monetag   = +res.today_monetag;
            state.daily.gigapub   = +res.today_gigapub;
            state.daily.adexora   = +res.today_adexora;
            state.daily.onclckvd  = +res.today_onclckvd;
            state.daily.adsgram   = +res.today_adsgram;
            state.daily.richads   = +res.today_richads;
            state.hourly.monetag  = +res.hourly_monetag;
            state.hourly.gigapub  = +res.hourly_gigapub;
            state.hourly.adexora  = +res.hourly_adexora;
            state.hourly.onclckvd = +res.hourly_onclckvd;
            state.hourly.adsgram  = +res.hourly_adsgram;
            state.hourly.richads  = +res.hourly_richads;
            state.totalWatched    = +res.total_watched;

            document.getElementById('balanceDisplay').innerText = parseFloat(res.new_balance).toFixed(4);
            showToast(`+${res.amount} WH Mined! ⛏️`);
            updateUI();

            // Check if Node Sync is now required
            if (res.need_click && res.click_url) {
                setTimeout(() => {
                    showToast('⚡ Node Sync calibration required!');
                    showClickModal(res.click_milestone, res.click_url);
                }, 600);
            }
        } else {
            if (res.need_click && res.click_url) {
                showToast('⚡ Complete Node Sync calibration first!');
                setTimeout(() => showClickModal(res.click_milestone, res.click_url), 400);
            } else {
                showToast(res.message || 'Error');
            }
        }
    } catch(e) {
        setBtnLoading(network, false);
        showToast('Connection Error');
    }
}

// ═══════════════════════════════════════════
//  SCREENSHOT TASK MODAL (existing)
// ═══════════════════════════════════════════
function initModal() {
    const visited = localStorage.getItem('task_visited_' + currentMilestone) === 'true';
    document.getElementById('noticeView').style.display = visited ? 'none' : 'block';
    document.getElementById('uploadView').style.display = visited ? 'block' : 'none';
}

function playTaskAd() {
    localStorage.setItem('task_visited_' + currentMilestone, 'true');
    document.getElementById('taskModal').style.display = 'none';
    showToast('Loading Ad...');
    tryTaskAd(['gigapub','adsgram','monetag','onclckvd','richads','adexora'], 0);
}

function tryTaskAd(nets, i) {
    if (i >= nets.length) {
        showToast('No ads available. Upload screenshot.');
        document.getElementById('taskModal').style.display = 'flex';
        initModal(); return;
    }
    const net = nets[i];
    if (!isNetworkAvailable(net)) { tryTaskAd(nets, i + 1); return; }
    getAdPromise(net)
        .then(() => { document.getElementById('taskModal').style.display='flex'; initModal(); showToast('Ad done! Upload screenshot.'); })
        .catch(() => tryTaskAd(nets, i + 1));
}

function resetTaskState() {
    localStorage.removeItem('task_visited_' + currentMilestone);
    document.getElementById('taskModal').style.display = 'none';
}

const proofInput = document.getElementById('proofInput');
if (proofInput) {
    proofInput.addEventListener('change', function() {
        if (this.files && this.files[0]) document.getElementById('fileName').innerText = this.files[0].name;
    });
}

async function submitTaskProof() {
    if (!proofInput || !proofInput.files[0]) return showToast('Select image first');
    const btn = document.getElementById('submitProofBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Uploading...';
    const formData = new FormData();
    formData.append('action', 'upload_proof');
    formData.append('user_id', config.userId);
    formData.append('milestone', currentMilestone);
    formData.append('proof_image', proofInput.files[0]);
    if (window.Telegram?.WebApp?.initData) {
        formData.append('tgInitData', window.Telegram.WebApp.initData);
    }
    try {
        const fetcher = window.apiCall ? window.apiCall : fetch;
        const res = await (await fetcher(window.location.href, { method:'POST', body: formData })).json();
        if (res.success) { showToast(res.message); setTimeout(() => location.reload(), 1500); }
        else { showToast(res.message); btn.disabled=false; btn.innerHTML='<i class="fas fa-check-circle"></i> Submit Proof'; }
    } catch(e) { showToast('Error'); btn.disabled=false; btn.innerHTML='<i class="fas fa-check-circle"></i> Submit Proof'; }
}

if (isUserLocked) initModal();

(function() {
    const rig = new URLSearchParams(window.location.search).get('rig');
    if (rig) {
        const card = document.getElementById('card-' + rig);
        if (card) {
            card.style.borderColor = '#00f5d4';
            card.style.boxShadow = '0 0 24px rgba(0, 245, 212, 0.35)';
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
})();
</script>
</body>
</html>