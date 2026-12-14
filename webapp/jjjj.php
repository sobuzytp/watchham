<?php
session_start();
define('IS_VALID_PAGE', true);

// === Database Connection ===
require_once '../config.php';
$conn = require_once '../db.php';
require_once '../helpers.php';
if (!$conn) die("Database connection failed.");

// === Helper Function: Country Code to Emoji ===
function getFlagEmoji($code) {
    if (!$code) return '🌍';
    $code = strtoupper($code);
    return mb_convert_encoding('&#' . (127397 + ord($code[0])) . ';&#' . (127397 + ord($code[1])) . ';', 'UTF-8', 'HTML-ENTITIES');
}
$country_names = [
    'US'=>'United States', 'GB'=>'United Kingdom', 'CA'=>'Canada', 'DE'=>'Germany', 'FR'=>'France',
    'AU'=>'Australia', 'JP'=>'Japan', 'BD'=>'Bangladesh', 'IN'=>'India', 'SG'=>'Singapore',
    'AE'=>'UAE', 'SA'=>'Saudi Arabia', 'MY'=>'Malaysia', 'PH'=>'Philippines', 'TR'=>'Turkey'
];

// === 1. Load User & Settings ===
$user_id = intval($_GET['user_id'] ?? 0);

// Fetch VPN Settings
$vpn = $conn->query("SELECT * FROM vpn_control LIMIT 1")->fetch_assoc();
$vpn_status = $vpn['vpn_required_status'] ?? 'off';
$allowed_countries_str = $vpn['required_country'] ?? '';
$allowed_countries = array_filter(explode(',', strtoupper($allowed_countries_str)));

// Fetch Ad Network Settings
function getNetConfig($conn, $table) {
    $res = $conn->query("SELECT * FROM $table LIMIT 1");
    if($res->num_rows > 0) return $res->fetch_assoc();
    return ['status'=>'off', 'ad_id'=>'', 'reward_amount'=>0, 'daily_limit'=>0, 'hourly_limit'=>0];
}

$net_m = getNetConfig($conn, 'ad_settings_monetag');
$net_g = getNetConfig($conn, 'ad_settings_gigapub');
$net_a = getNetConfig($conn, 'ad_settings_adexora');
$net_o = getNetConfig($conn, 'ad_settings_onclckvd');

// Calculate Global Limits
$global_daily_limit = ($net_m['status']=='on'?$net_m['daily_limit']:0) + ($net_g['status']=='on'?$net_g['daily_limit']:0) + ($net_a['status']=='on'?$net_a['daily_limit']:0) + ($net_o['status']=='on'?$net_o['daily_limit']:0);
$global_hourly_limit = ($net_m['status']=='on'?$net_m['hourly_limit']:0) + ($net_g['status']=='on'?$net_g['hourly_limit']:0) + ($net_a['status']=='on'?$net_a['hourly_limit']:0) + ($net_o['status']=='on'?$net_o['hourly_limit']:0);

// === 2. API Handler (POST Request for Reward) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $uid = requireAuth();
    $input = json_decode(file_get_contents("php://input"), true);
    $net = $input['network'] ?? '';

    if(!$uid) exit(json_encode(['success'=>false, 'message'=>'Invalid User']));

    // VPN Check Server Side
    if ($vpn_status === 'on') {
        $ip = $_SERVER['REMOTE_ADDR'];
        if ($ip != '127.0.0.1' && $ip != '::1') {
            $ch = curl_init("http://ip-api.com/json/{$ip}?fields=countryCode");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            $geo = json_decode(curl_exec($ch), true);
            curl_close($ch);
            $u_country = $geo['countryCode'] ?? 'Unknown';
            
            if (!empty($allowed_countries) && !in_array($u_country, $allowed_countries)) {
                exit(json_encode(['success'=>false, 'message'=>'VPN location mismatch!']));
            }
        }
    }

    // Use prepared statement instead of vulnerable query
    $stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    if(!$u) exit(json_encode(['success'=>false, 'message'=>'User not found']));

    $cfg = []; 
    $col_daily = ''; $col_hourly = '';
    
    if($net == 'monetag') { $cfg=$net_m; $col_daily='today_monetag_ads'; $col_hourly='today_monetag_hourly'; }
    elseif($net == 'gigapub') { $cfg=$net_g; $col_daily='today_gigapub_ads'; $col_hourly='today_gigapub_hourly'; }
    elseif($net == 'adexora') { $cfg=$net_a; $col_daily='today_adexora_ads'; $col_hourly='today_adexora_hourly'; }
    elseif($net == 'onclckvd') { $cfg=$net_o; $col_daily='today_onclckvd_ads'; $col_hourly='today_onclckvd_hourly'; }
    else exit(json_encode(['success'=>false, 'message'=>'Invalid Network']));

    if($cfg['status'] !== 'on') exit(json_encode(['success'=>false, 'message'=>'Network is disabled']));
    if($u[$col_daily] >= $cfg['daily_limit']) exit(json_encode(['success'=>false, 'message'=>'Daily limit reached for this network']));
    if($u[$col_hourly] >= $cfg['hourly_limit']) exit(json_encode(['success'=>false, 'message'=>'Hourly limit reached for this network']));

    $reward = (float)$cfg['reward_amount'];
    $now = date('Y-m-d H:00:00');
    
    // Use prepared statement for UPDATE
    $new_col_daily = $u[$col_daily] + 1;
    $new_col_hourly = $u[$col_hourly] + 1;
    $new_balance = $u['total_balance'] + $reward;
    $new_watched = $u['total_ads_watched'] + 1;
    
    $stmt_up = $conn->prepare("UPDATE users SET total_balance=?, $col_daily=?, $col_hourly=?, total_ads_watched=?, last_ad_hour_date=? WHERE chat_id=?");
    $stmt_up->bind_param("diiiss", $new_balance, $new_col_daily, $new_col_hourly, $new_watched, $now, $uid);
    
    if($stmt_up->execute()) {
        // Use prepared statement for INSERT
        $stmt_log = $conn->prepare("INSERT INTO ad_logs (chat_id, network_name, amount_earned) VALUES (?, ?, ?)");
        $stmt_log->bind_param("isd", $uid, $net, $reward);
        $stmt_log->execute();
        
        if($u['referrer_id']) {
            $stmt_comm = $conn->prepare("SELECT commission_rate FROM refer_commission LIMIT 1");
            $stmt_comm->execute();
            $comm_row = $stmt_comm->get_result()->fetch_assoc();
            $comm = $comm_row['commission_rate'] ?? 10;
            $bonus = ($reward * $comm) / 100;

           
            $stmt_ref = $conn->prepare("UPDATE users SET total_balance = total_balance + ? WHERE chat_id = ?");
            $stmt_ref->bind_param("ds", $bonus, $u['referrer_id']);
            $stmt_ref->execute();
            $stmt_ref->close();
        }
        
        // Use prepared statement to fetch updated data
        $stmt_new = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
        $stmt_new->bind_param("i", $uid);
        $stmt_new->execute();
        $new_u = $stmt_new->get_result()->fetch_assoc();
        echo json_encode([
            'success' => true,
            'amount' => $reward,
            'new_balance' => $new_u['total_balance'],
            'total_watched' => $new_u['total_ads_watched'],
            'today_monetag' => $new_u['today_monetag_ads'],
            'today_gigapub' => $new_u['today_gigapub_ads'],
            'today_adexora' => $new_u['today_adexora_ads'],
            'today_onclckvd' => $new_u['today_onclckvd_ads'],
            'hourly_monetag' => $new_u['today_monetag_hourly'],
            'hourly_gigapub' => $new_u['today_gigapub_hourly'],
            'hourly_adexora' => $new_u['today_adexora_hourly'],
            'hourly_onclckvd' => $new_u['today_onclckvd_hourly']
        ]);
    } else {
        echo json_encode(['success'=>false, 'message'=>'Database Error']);
    }
    exit;
}

// === 3. Page Rendering Logic ===
if(!$user_id) die("User ID missing");

// Use prepared statement instead of vulnerable query
$stmt_user = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();

// Reset Logic
$today = date('Y-m-d');
if($user['last_ad_date'] !== $today) {
    $stmt_today = $conn->prepare("UPDATE users SET today_monetag_ads=0, today_gigapub_ads=0, today_adexora_ads=0, today_onclckvd_ads=0, last_ad_date=? WHERE chat_id=?");
    $stmt_today->bind_param("si", $today, $user_id);
    $stmt_today->execute();
    header("Refresh:0"); exit;
}
$hour_now = date('Y-m-d H:00:00');
if($user['last_ad_hour_date'] !== $hour_now) {
    $stmt_hour = $conn->prepare("UPDATE users SET today_monetag_hourly=0, today_gigapub_hourly=0, today_adexora_hourly=0, today_onclckvd_hourly=0, last_ad_hour_date=? WHERE chat_id=?");
    $stmt_hour->bind_param("si", $hour_now, $user_id);
    $stmt_hour->execute();
    header("Refresh:0"); exit;
}

// VPN Frontend Check
$user_ip = $_SERVER['REMOTE_ADDR'];
$is_local = ($user_ip == '127.0.0.1' || $user_ip == '::1');
$user_country = 'Unknown';

if (!$is_local) {
    $ch = curl_init("http://ip-api.com/json/{$user_ip}?fields=countryCode");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $geo_data = json_decode(curl_exec($ch), true);
    curl_close($ch);
    $user_country = $geo_data['countryCode'] ?? 'Unknown';
} else {
    $user_country = 'BD';
}

$show_vpn_popup = false;
$vpn_popup_msg = "";
if ($vpn_status === 'on') {
    if (empty($allowed_countries)) {
        if ($user_country === 'BD') {
            $show_vpn_popup = true;
            $vpn_popup_msg = "VPN Required! Please connect to any country except Bangladesh.";
        }
    } else {
        if (!in_array($user_country, $allowed_countries)) {
            $show_vpn_popup = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Watch Ads</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    
    <?php if ($net_m['status'] == 'on'): ?>
    <script src="//libtl.com/sdk.js" data-zone="<?= $net_m['ad_id'] ?>" data-sdk="show_<?= $net_m['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_g['status'] == 'on'): ?>
    <script src="https://ad.gigapub.tech/script?id=<?= $net_g['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_a['status'] == 'on'): ?>
    <script src="https://adexora.com/cdn/ads.js?id=<?= $net_a['ad_id'] ?>"></script>
    <?php endif; ?>
    <?php if ($net_o['status'] == 'on'): ?>
    <script src="https://js.onclckvd.com/in-stream-ad-admanager/tma.js"></script>
    <?php endif; ?>

    <style>
        :root { --bg: #0f172a; --card: #1e293b; --primary: #8b5cf6; --text: #f8fafc; }
        body { background: var(--bg); color: var(--text); font-family: 'Poppins', sans-serif; padding: 20px; display: flex; flex-direction: column; align-items: center; min-height: 100vh; margin: 0; }
        .container { max-width: 450px; width: 100%; position: relative; }
        .header { background: rgba(30, 41, 59, 0.8); backdrop-filter: blur(10px); padding: 15px; border-radius: 15px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border: 1px solid #334155; }
        .balance { font-weight: 700; color: #4ade80; font-size: 1.1rem; }
        .card { background: var(--card); padding: 20px; border-radius: 16px; margin-bottom: 15px; border: 1px solid #334155; text-align: left; }
        .bar-bg { background: #334155; height: 10px; border-radius: 5px; overflow: hidden; margin: 10px 0; }
        .bar-fill { height: 100%; background: linear-gradient(90deg, #ec4899, #8b5cf6); width: 0%; transition: width 0.5s; }
        .btn-main { width: 100%; padding: 16px; background: linear-gradient(90deg, #6366f1, #a855f7); border: none; border-radius: 12px; color: white; font-size: 1.2rem; font-weight: 700; cursor: pointer; transition: 0.2s; }
        .btn-main:disabled { background: #475569; cursor: not-allowed; opacity: 0.7; }
        .btn-main:active { transform: scale(0.98); }
        .status-msg { text-align: center; margin-bottom: 20px; min-height: 24px; color: #94a3b8; }
        
        .vpn-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; display: flex; justify-content: center; align-items: center; backdrop-filter: blur(5px); }
        .vpn-content { background: #1e293b; padding: 30px; border-radius: 20px; text-align: center; max-width: 90%; width: 350px; border: 1px solid #ef4444; box-shadow: 0 0 30px rgba(239, 68, 68, 0.3); }
        .country-list { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 20px; }
        .flag-item { background: #334155; padding: 8px 12px; border-radius: 8px; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; }
    </style>
    <script src="assets/auth-client.js"></script>
</head>
<body>

<?php if ($show_vpn_popup): ?>
<div class="vpn-modal">
    <div class="vpn-content">
        <h2 style="color: #ef4444;">VPN Required!</h2>
        <p style="color: #cbd5e1;"><?= $vpn_popup_msg ?: "Please connect your VPN." ?></p>
        <?php if (!empty($allowed_countries)): ?>
        <div class="country-list">
            <?php foreach($allowed_countries as $code): ?>
                <div class="flag-item"><span><?= getFlagEmoji($code) ?></span><span><?= $country_names[$code] ?? $code ?></span></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <button onclick="location.reload()" style="margin-top: 25px; background: #ef4444; color: white; border: none; padding: 10px 20px; border-radius: 8px;">I Have Connected</button>
    </div>
</div>
<?php endif; ?>

<div class="container">
    <div class="header">
        <a href="index.php?user_id=<?= $user_id ?>" style="color: white; font-size: 1.5rem;"><i class="fas fa-arrow-left"></i></a>
        <div class="balance">৳ <span id="bal"><?= number_format($user['total_balance'], 4) ?></span></div>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between;"><span>Daily Goal</span><span id="d-txt">0/0</span></div>
        <div class="bar-bg"><div class="bar-fill" id="d-bar"></div></div>
    </div>
    <div class="card">
        <div style="display:flex; justify-content:space-between;"><span>Hourly Limit</span><span id="h-txt">0/0</span></div>
        <div class="bar-bg"><div class="bar-fill" id="h-bar"></div></div>
    </div>

    <div class="status-msg" id="status">Click NEXT to start earning</div>
    <button id="btn" class="btn-main">NEXT AD <i class="fas fa-play"></i></button>
</div>

<script>
    const config = {
        userId: <?= $user_id ?>,
        limits: {
            daily: {
                total: <?= $global_daily_limit ?>,
                monetag: <?= (int)$net_m['daily_limit'] ?>,
                gigapub: <?= (int)$net_g['daily_limit'] ?>,
                adexora: <?= (int)$net_a['daily_limit'] ?>,
                onclckvd: <?= (int)$net_o['daily_limit'] ?>
            },
            hourly: {
                total: <?= $global_hourly_limit ?>,
                monetag: <?= (int)$net_m['hourly_limit'] ?>,
                gigapub: <?= (int)$net_g['hourly_limit'] ?>,
                adexora: <?= (int)$net_a['hourly_limit'] ?>,
                onclckvd: <?= (int)$net_o['hourly_limit'] ?>
            }
        },
        status: {
            monetag: '<?= $net_m['status'] ?>',
            gigapub: '<?= $net_g['status'] ?>',
            adexora: '<?= $net_a['status'] ?>',
            onclckvd: '<?= $net_o['status'] ?>'
        },
        ids: {
            monetag: '<?= $net_m['ad_id'] ?>',
            onclckvd: '<?= $net_o['ad_id'] ?>'
        }
    };

    let state = {
        daily: {
            monetag: <?= (int)$user['today_monetag_ads'] ?>,
            gigapub: <?= (int)$user['today_gigapub_ads'] ?>,
            adexora: <?= (int)$user['today_adexora_ads'] ?>,
            onclckvd: <?= (int)$user['today_onclckvd_ads'] ?>
        },
        hourly: {
            monetag: <?= (int)$user['today_monetag_hourly'] ?>,
            gigapub: <?= (int)$user['today_gigapub_hourly'] ?>,
            adexora: <?= (int)$user['today_adexora_hourly'] ?>,
            onclckvd: <?= (int)$user['today_onclckvd_hourly'] ?>
        },
        totalWatched: <?= (int)$user['total_ads_watched'] ?>
    };

    const ui = {
        btn: document.getElementById('btn'),
        status: document.getElementById('status'),
        bal: document.getElementById('bal'),
        dTxt: document.getElementById('d-txt'),
        dBar: document.getElementById('d-bar'),
        hTxt: document.getElementById('h-txt'),
        hBar: document.getElementById('h-bar')
    };

    // Rotation Order: Monetag -> Gigapub -> Onclckvd -> Adexora
    const networkOrder = ['monetag', 'gigapub', 'onclckvd', 'adexora'];

    // Init Onclckvd
    let onclckvdApi = null;
    if(config.status.onclckvd === 'on' && window.initCdTma) {
        window.initCdTma({ id: config.ids.onclckvd }).then(api => {
            onclckvdApi = { show: api };
        }).catch(e => console.log("Onclckvd not loaded"));
    }

    function updateUI() {
        const dTotal = Object.values(state.daily).reduce((a,b)=>a+b,0);
        const hTotal = Object.values(state.hourly).reduce((a,b)=>a+b,0);
        
        ui.dTxt.innerText = `${dTotal} / ${config.limits.daily.total}`;
        ui.dBar.style.width = config.limits.daily.total ? `${(dTotal/config.limits.daily.total)*100}%` : '0%';
        ui.hTxt.innerText = `${hTotal} / ${config.limits.hourly.total}`;
        ui.hBar.style.width = config.limits.hourly.total ? `${(hTotal/config.limits.hourly.total)*100}%` : '0%';
        
        // Only lock if global limits are reached
        if(dTotal >= config.limits.daily.total) {
            ui.btn.disabled = true;
            ui.status.innerText = "Daily Limit Reached!";
        } else if (hTotal >= config.limits.hourly.total) {
            ui.btn.disabled = true;
            ui.status.innerText = "Hourly Limit Reached!";
        } else {
            // Do NOT unlock here if ad is currently loading. 
            // Only update text if button is active.
            if(!ui.btn.disabled) ui.status.innerText = "Ready to earn...";
        }
    }

    // --- SMART ROTATION & AUTO-SKIP LOGIC ---

    // This function checks if a network is valid to show (Limits & Status)
    function isNetworkAvailable(net) {
        if(config.status[net] !== 'on') return false;
        if(state.daily[net] >= config.limits.daily[net]) return false;
        if(state.hourly[net] >= config.limits.hourly[net]) return false;
        return true;
    }

    // Main function to try showing ads recursively
    function tryShowAd(index, attempts) {
        // Stop recursion if we tried all networks and found nothing
        if (attempts >= networkOrder.length) {
            ui.btn.disabled = false;
            ui.btn.innerHTML = `NEXT AD <i class="fas fa-play"></i>`;
            ui.status.innerText = "No ads available right now.";
            return;
        }

        const currentNetIndex = index % networkOrder.length;
        const net = networkOrder[currentNetIndex];

        // 1. Check Limits for this network
        if (!isNetworkAvailable(net)) {
            // If limit reached for this one, immediately try next
            tryShowAd(index + 1, attempts + 1);
            return;
        }

        ui.status.innerText = `Loading ${net}...`;

        // 2. Try to Launch Specific Network
        let promise;
        
        if (net === 'monetag') {
            const fn = `show_${config.ids.monetag}`;
            if (window[fn]) promise = window[fn]();
            else promise = Promise.reject("Monetag SDK missing");
        } 
        else if (net === 'gigapub') {
            if (window.showGiga) promise = window.showGiga();
            else promise = Promise.reject("GigaPub SDK missing");
        } 
        else if (net === 'onclckvd') {
            if (onclckvdApi) promise = onclckvdApi.show();
            else promise = Promise.reject("Onclckvd SDK missing");
        } 
        else if (net === 'adexora') {
            if (window.showAdexora) promise = window.showAdexora({type:'rewarded'});
            else promise = Promise.reject("Adexora SDK missing");
        }

        // 3. Handle Result
        promise
            .then(() => {
                // Success! Give Reward
                handleReward(net);
            })
            .catch((err) => {
                console.log(`${net} failed:`, err);
                // FAILURE -> Auto-Skip to next network immediately
                // Do not unlock button, just keep loading next
                tryShowAd(index + 1, attempts + 1);
            });
    }

    ui.btn.onclick = () => {
        ui.btn.disabled = true;
        ui.btn.innerHTML = "Loading...";
        
        // Start rotation based on total watched count
        // If totalWatched is 4, it starts at index 0 (Monetag)
        tryShowAd(state.totalWatched, 0);
    };

    function handleReward(network) {
        ui.status.innerText = "Verifying reward...";
        
        fetch('', { 
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
            },
            body: JSON.stringify({ user_id: config.userId, network: network })
        })
        .then(r => r.json())
        .then(res => {
            if(res.success) {
                // Update State
                state.daily.monetag = res.today_monetag;
                state.daily.gigapub = res.today_gigapub;
                state.daily.adexora = res.today_adexora;
                state.daily.onclckvd = res.today_onclckvd;
                state.hourly.monetag = res.hourly_monetag;
                state.hourly.gigapub = res.hourly_gigapub;
                state.hourly.adexora = res.hourly_adexora;
                state.hourly.onclckvd = res.hourly_onclckvd;
                state.totalWatched = res.total_watched;
                
                ui.bal.innerText = parseFloat(res.new_balance).toFixed(4);
                ui.status.innerText = `Earned ${res.amount} BDT!`;
            } else {
                ui.status.innerText = res.message;
            }
        })
        .catch(e => ui.status.innerText = "Connection Error")
        .finally(() => {
            // ALWAYS unlock button after reward attempt
            ui.btn.disabled = false;
            ui.btn.innerHTML = `NEXT AD <i class="fas fa-play"></i>`;
            updateUI();
        });
    }

    updateUI();
</script>
</body>
</html>