<?php
// =================================================================
// MINING SQUAD PAGE (Unified WatchHam Mining UI)
// =================================================================
session_start();
session_write_close();
require_once '../config.php';
$conn = require_once '../db.php';

$user_id = intval($_GET['user_id'] ?? 0);
if (!$user_id) {
    die("User ID required.");
}

$stmt = $conn->prepare("SELECT chat_id, first_name, total_referrals, total_balance FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("Miner not found.");
}

// Auto-resolve bot username from cache -> DB (referlink) -> Telegram getMe
$bot_username = '';
$bot_cache_file = sys_get_temp_dir() . '/watchham_bot_username.txt';
if (is_file($bot_cache_file)) {
    $bot_username = trim((string)@file_get_contents($bot_cache_file));
}
if ($bot_username === '') {
    $res_rl = @$conn->query("SELECT bot_username FROM referlink ORDER BY id DESC LIMIT 1");
    if ($res_rl && $res_rl->num_rows > 0) {
        $bot_username = trim((string)$res_rl->fetch_assoc()['bot_username']);
    }
}
if ($bot_username === '' && defined('BOT_TOKEN') && BOT_TOKEN !== '') {
    $ctx = stream_context_create(['http' => ['timeout' => 3, 'ignore_errors' => true]]);
    $me_resp = @file_get_contents('https://api.telegram.org/bot' . BOT_TOKEN . '/getMe', false, $ctx);
    if ($me_resp) {
        $me_data = json_decode($me_resp, true);
        if (!empty($me_data['ok']) && !empty($me_data['result']['username'])) {
            $bot_username = $me_data['result']['username'];
            @file_put_contents($bot_cache_file, $bot_username);
        }
    }
}
if ($bot_username === '') {
    $bot_username = 'WatchHamBot';
}

$conn->close();

$referral_link = "https://t.me/{$bot_username}?start={$user['chat_id']}";
$share_text = "Join my Cloud Mining Squad on @" . $bot_username . " and boost our hashrate!";
$total_refs = (int)($user['total_referrals'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Mining Squad</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="stylesheet" href="assets/mining-theme.css">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            font-family: 'Space Grotesk', sans-serif;
            background: #060913;
            color: #f1f5f9;
            min-height: 100vh;
            max-width: 480px;
            margin: 0 auto;
            padding-bottom: 96px;
        }
        .sq-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 16px; background: rgba(6, 9, 19, 0.96);
            border-bottom: 1px solid rgba(0, 245, 212, 0.16);
            position: sticky; top: 0; z-index: 40;
        }
        .back-btn {
            width: 36px; height: 36px; border-radius: 10px;
            background: rgba(30, 41, 59, 0.85); border: 1px solid rgba(0, 245, 212, 0.2);
            color: #f1f5f9; display: flex; align-items: center; justify-content: center;
            text-decoration: none;
        }
        .sq-wrap { padding: 16px; display: flex; flex-direction: column; gap: 14px; }

        /* Hero Card */
        .sq-hero {
            background: linear-gradient(155deg, rgba(15, 23, 42, 0.96), rgba(6, 12, 26, 0.98));
            border: 1px solid rgba(0, 245, 212, 0.24);
            border-radius: 22px; padding: 20px 16px; text-align: center;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4);
        }
        .sq-icon-ring {
            width: 64px; height: 64px; border-radius: 18px; margin: 0 auto 12px;
            background: linear-gradient(135deg, rgba(0, 245, 212, 0.18), rgba(56, 189, 248, 0.18));
            border: 1px solid rgba(0, 245, 212, 0.35);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; color: #00f5d4;
        }
        .sq-hero h1 { font-size: 1.25rem; font-weight: 700; margin-bottom: 4px; }
        .sq-hero p { font-size: 0.78rem; color: #94a3b8; line-height: 1.45; }

        /* Stats Row */
        .sq-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .sq-stat-card {
            background: rgba(15, 23, 42, 0.92); border: 1px solid rgba(0, 245, 212, 0.16);
            border-radius: 16px; padding: 12px 14px;
        }
        .sq-stat-lbl { font-size: 0.66rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.6px; }
        .sq-stat-val { font-family: 'JetBrains Mono', monospace; font-size: 1.15rem; font-weight: 700; color: #00f5d4; margin-top: 3px; }

        /* Invite Link Box */
        .sq-link-card {
            background: rgba(15, 23, 42, 0.92); border: 1px solid rgba(0, 245, 212, 0.18);
            border-radius: 18px; padding: 14px;
        }
        .sq-link-lbl { font-family: 'JetBrains Mono', monospace; font-size: 0.64rem; color: #00f5d4; letter-spacing: 0.7px; margin-bottom: 8px; }
        .sq-input-row { display: flex; gap: 8px; }
        .sq-input {
            flex: 1; background: rgba(6, 9, 19, 0.85); border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 12px; padding: 10px 12px; color: #f1f5f9;
            font-family: 'JetBrains Mono', monospace; font-size: 0.75rem; outline: none;
        }
        .sq-copy-btn {
            background: rgba(0, 245, 212, 0.14); border: 1px solid rgba(0, 245, 212, 0.35);
            color: #00f5d4; border-radius: 12px; padding: 0 14px; font-weight: 700;
            cursor: pointer; display: flex; align-items: center; gap: 6px; font-size: 0.78rem;
        }
        .sq-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; }
        .sq-btn-tg {
            background: linear-gradient(135deg, #00f5d4, #0ea5e9); color: #04111a;
            border: none; border-radius: 12px; padding: 11px; font-weight: 700; font-size: 0.82rem;
            display: flex; align-items: center; justify-content: center; gap: 7px; text-decoration: none;
        }
        .sq-btn-share {
            background: rgba(30, 41, 59, 0.85); color: #f1f5f9;
            border: 1px solid rgba(148, 163, 184, 0.22); border-radius: 12px; padding: 11px;
            font-weight: 700; font-size: 0.82rem; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 7px;
        }

        /* Steps */
        .sq-steps { display: flex; flex-direction: column; gap: 9px; }
        .sq-step {
            background: rgba(15, 23, 42, 0.88); border: 1px solid rgba(0, 245, 212, 0.14);
            border-radius: 15px; padding: 12px 14px; display: flex; align-items: center; gap: 12px;
        }
        .sq-step-ic {
            width: 38px; height: 38px; border-radius: 11px; flex-shrink: 0;
            background: rgba(0, 245, 212, 0.12); color: #00f5d4;
            display: flex; align-items: center; justify-content: center; font-size: 0.95rem;
        }
        .sq-step-title { font-size: 0.86rem; font-weight: 700; color: #f1f5f9; }
        .sq-step-desc { font-size: 0.72rem; color: #94a3b8; margin-top: 2px; }

        #sqToast {
            position: fixed; bottom: 92px; left: 50%; transform: translateX(-50%);
            background: #0f172a; border: 1px solid rgba(0, 245, 212, 0.35);
            color: #00f5d4; padding: 9px 18px; border-radius: 20px; font-size: 0.78rem;
            opacity: 0; pointer-events: none; transition: opacity 0.25s; z-index: 3000;
        }
    </style>
</head>
<body class="mining-theme">

<header class="sq-header">
    <a href="index.php?user_id=<?php echo $user_id; ?>" class="back-btn"><i class="fas fa-arrow-left"></i></a>
    <div style="text-align:center;">
        <div style="font-size:0.95rem;font-weight:700;">Mining Squad</div>
        <div style="font-size:0.62rem;color:#00f5d4;font-weight:600;">CLUSTER NETWORK</div>
    </div>
    <div style="width:36px;"></div>
</header>

<div class="sq-wrap">
    <div class="sq-hero">
        <div class="sq-icon-ring"><i class="fas fa-users-cog"></i></div>
        <h1>Expand Your Mining Squad</h1>
        <p>Invite nodes to your mining cluster and receive hash power bonuses on every block they validate.</p>
    </div>

    <div class="sq-stats">
        <div class="sq-stat-card">
            <div class="sq-stat-lbl">Squad Miners</div>
            <div class="sq-stat-val"><?php echo $total_refs; ?></div>
        </div>
        <div class="sq-stat-card">
            <div class="sq-stat-lbl">Squad Hash Boost</div>
            <div class="sq-stat-val" style="color:#fbbf24;">+<?php echo number_format($total_refs * 5.0, 1); ?> H/s</div>
        </div>
    </div>

    <div class="sq-link-card">
        <div class="sq-link-lbl">YOUR NODE INVITE LINK (@<?php echo htmlspecialchars($bot_username); ?>)</div>
        <div class="sq-input-row">
            <input type="text" class="sq-input" id="refLinkInput" value="<?php echo htmlspecialchars($referral_link); ?>" readonly>
            <button class="sq-copy-btn" onclick="copySquadLink()"><i class="fas fa-copy"></i> Copy</button>
        </div>
        <div class="sq-actions">
            <a class="sq-btn-tg" href="https://t.me/share/url?url=<?php echo urlencode($referral_link); ?>&text=<?php echo urlencode($share_text); ?>" target="_blank">
                <i class="fab fa-telegram-plane"></i> Telegram
            </a>
            <button class="sq-btn-share" onclick="nativeShare()">
                <i class="fas fa-share-alt"></i> Share Link
            </button>
        </div>
    </div>

    <div class="sq-steps">
        <div class="sq-step">
            <div class="sq-step-ic"><i class="fas fa-link"></i></div>
            <div>
                <div class="sq-step-title">1. Share Node Link</div>
                <div class="sq-step-desc">Send your personal cluster link to friends on Telegram.</div>
            </div>
        </div>
        <div class="sq-step">
            <div class="sq-step-ic"><i class="fas fa-microchip"></i></div>
            <div>
                <div class="sq-step-title">2. Activate Squad Nodes</div>
                <div class="sq-step-desc">Each joined miner increases your cluster hashrate automatically.</div>
            </div>
        </div>
        <div class="sq-step">
            <div class="sq-step-ic"><i class="fas fa-cubes"></i></div>
            <div>
                <div class="sq-step-title">3. Block Hash Commission</div>
                <div class="sq-step-desc">Receive ongoing block yield bonuses from your squad's mining activity.</div>
            </div>
        </div>
    </div>
</div>

<?php $active_nav = 'squad'; include 'includes/mine_nav.php'; ?>
<div id="sqToast">Link copied!</div>

<script>
const tg = window.Telegram?.WebApp;
if (tg) {
    tg.ready();
    tg.expand();
    tg.setHeaderColor('#060913');
    tg.setBackgroundColor('#060913');
}
function showSqToast(msg) {
    const t = document.getElementById('sqToast');
    t.textContent = msg;
    t.style.opacity = '1';
    setTimeout(() => t.style.opacity = '0', 1800);
}
function copySquadLink() {
    const inp = document.getElementById('refLinkInput');
    navigator.clipboard?.writeText(inp.value).then(() => showSqToast('Node link copied!')).catch(() => {
        inp.select(); document.execCommand('copy'); showSqToast('Node link copied!');
    });
}
function nativeShare() {
    const url = document.getElementById('refLinkInput').value;
    if (navigator.share) {
        navigator.share({ title: 'Join Cloud Mining Squad', text: <?php echo json_encode($share_text); ?>, url }).catch(() => {});
    } else {
        copySquadLink();
    }
}
</script>
</body>
</html>
