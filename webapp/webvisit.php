<?php
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';

// === 1. AUTO CREATE DATABASE TABLES (Error Fix) ===
 $conn->query("CREATE TABLE IF NOT EXISTS web_visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    url TEXT NOT NULL,
    wait_time INT NOT NULL DEFAULT 60,
    reward DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
    status ENUM('active', 'inactive') DEFAULT 'active',
    limit_count INT NOT NULL DEFAULT 1,
    total_limit INT NOT NULL DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

 $conn->query("CREATE TABLE IF NOT EXISTS user_web_visits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    visit_id INT NOT NULL,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Safely modify existing column if needed
try {
    $conn->query("ALTER TABLE user_web_visits MODIFY COLUMN user_id BIGINT NOT NULL");
} catch(Exception $e) {}

// === 2. ID PARSING FIX ===
 $user_id = preg_replace('/[^0-9]/', '', $_GET['user_id'] ?? ($_POST['user_id'] ?? '0'));
 $user_id = $conn->real_escape_string($user_id);
if(!$user_id || $user_id === '0') die("User ID Required");

// === AJAX Handler ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Disable warnings for clean JSON
    error_reporting(0);
    ini_set('display_errors', 0);
    ob_start();

    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    $v_id = intval($_POST['visit_id'] ?? 0);

    if ($action === 'cancel') {
        unset($_SESSION['active_task_'.$v_id]);
        exit(json_encode(['success' => true]));
    }

    if ($action === 'start') {
        $_SESSION['active_task_'.$v_id] = ['start_time' => time()];
        exit(json_encode(['success'=>true]));
    }
    
    if ($action === 'claim') {
        $task = $conn->query("SELECT * FROM web_visits WHERE id = $v_id")->fetch_assoc();
        
        // Strict Session Verification
        if(!isset($_SESSION['active_task_'.$v_id])) {
            exit(json_encode(['success'=>false, 'msg'=>'Cheating Detected! Task Cancelled.']));
        }

        // Strict Time Verification
        $elapsed = time() - $_SESSION['active_task_'.$v_id]['start_time'];
        if($elapsed < $task['wait_time']) {
            unset($_SESSION['active_task_'.$v_id]);
            exit(json_encode(['success'=>false, 'msg'=>"Cheating! You returned early. Elapsed: {$elapsed}s"]));
        }
        
        // Transaction for Permanent Save
        $conn->begin_transaction();
        
        try {
            // Check count with lock
            $done = $conn->query("SELECT COUNT(*) as c FROM user_web_visits WHERE visit_id = $v_id AND user_id = '$user_id' FOR UPDATE")->fetch_assoc();
            
            if($done['c'] >= $task['limit_count']) {
                $conn->rollback();
                unset($_SESSION['active_task_'.$v_id]);
                exit(json_encode(['success'=>false, 'msg'=>'Limit Reached! You already completed this task.']));
            }

            // Update Database Permanently
            $conn->query("UPDATE users SET total_balance = total_balance + {$task['reward']} WHERE chat_id = '$user_id'");
            $conn->query("INSERT INTO user_web_visits (user_id, visit_id) VALUES ('$user_id', $v_id)");
            
            $conn->commit();
            unset($_SESSION['active_task_'.$v_id]);
            ob_end_clean();
            exit(json_encode(['success'=>true]));
            
        } catch (Exception $e) {
            $conn->rollback();
            exit(json_encode(['success'=>false, 'msg'=>'Database error. Please try again.']));
        }
    }
    exit;
}

// Fetch Active Tasks
 $query = "SELECT w.*, 
    (SELECT COUNT(*) FROM user_web_visits WHERE visit_id = w.id AND user_id = '$user_id') as my_done,
    (SELECT COUNT(*) FROM user_web_visits WHERE visit_id = w.id) as total_done
    FROM web_visits w WHERE w.status = 'active'";
 $tasks = $conn->query($query);

// Fetch User Balance
 $u_stmt = $conn->prepare("SELECT total_balance FROM users WHERE chat_id = ?");
 $u_stmt->bind_param("s", $user_id);
 $u_stmt->execute();
 $user = $u_stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Network Nodes</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        /* --- Dark Tech Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-card: #161920;
            --bg-card-hover: #1E222B;
            --border-color: #2A2D35;
            --text-primary: #ffffff;
            --text-secondary: #8B909F;
            --accent-cyan: #00E5FF;
            --accent-green: #10B981;
            --accent-purple: #8B5CF6;
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Tech Grid Background */
            background-image: 
                linear-gradient(rgba(0, 229, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(0, 229, 255, 0.03) 1px, transparent 1px);
            background-size: 30px 30px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            padding: 20px;
            padding-bottom: 96px;
            color: var(--text-primary);
        }

        /* --- Main Container --- */
        .app-wrapper {
            width: 100%;
            max-width: 450px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* --- Header --- */
        .top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            gap: 10px;
        }

        .back-btn {
            width: 40px;
            height: 40px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1.1rem;
            transition: 0.2s;
            flex-shrink: 0;
        }

        .back-btn:active { background: var(--bg-card-hover); transform: scale(0.95); }

        .header-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            justify-content: center;
        }

        .status-indicator {
            width: 10px; height: 10px;
            background: var(--accent-cyan);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--accent-cyan);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; box-shadow: 0 0 10px var(--accent-cyan); }
            50% { opacity: 0.5; box-shadow: 0 0 5px var(--accent-cyan); }
            100% { opacity: 1; box-shadow: 0 0 10px var(--accent-cyan); }
        }

        .credit-balance {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* --- Node Cards --- */
        .node-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .node-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .node-card:hover {
            border-color: var(--accent-cyan);
            background: var(--bg-card-hover);
        }

        /* Tech Strip at top */
        .node-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(90deg, var(--accent-purple), var(--accent-cyan));
        }

        .node-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .node-title {
            font-family: var(--font-heading);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .node-meta {
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-family: 'Courier New', monospace;
            opacity: 0.8;
        }

        .reward-tag {
            background: rgba(16, 185, 129, 0.1);
            color: var(--accent-green);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        /* --- Stats Grid --- */
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
            padding: 12px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }

        .stat-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .stat-label {
            font-size: 0.7rem;
            color: var(--text-secondary);
            text-transform: uppercase;
        }

        .stat-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        /* --- Action Button --- */
        .connect-btn {
            width: 100%;
            background: rgba(0, 229, 255, 0.1);
            border: 1px solid var(--accent-cyan);
            color: var(--accent-cyan);
            padding: 14px;
            border-radius: 12px;
            font-family: var(--font-heading);
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
        }

        .connect-btn:hover {
            background: var(--accent-cyan);
            color: #000;
        }

        .connect-btn:active { transform: scale(0.98); }

        .connect-btn.completed {
            background: var(--bg-dark);
            color: var(--text-secondary);
            border-color: var(--border-color);
            cursor: default;
            opacity: 0.7;
        }

        .connect-btn.claiming {
            background: var(--accent-purple);
            color: white;
            border-color: var(--accent-purple);
            animation: pulse 1.5s infinite;
        }

        /* --- Progress Bar --- */
        .progress-container {
            width: 100%;
            height: 4px;
            background: #2A2D35;
            margin-top: 15px;
            border-radius: 2px;
            overflow: hidden;
            display: none;
            position: relative;
        }

        .progress-bar {
            height: 100%;
            background: var(--accent-cyan);
            width: 0%;
            box-shadow: 0 0 10px var(--accent-cyan);
            transition: width 1s linear;
        }

        /* Scanline effect for progress */
        .progress-container::after {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
            transform: skewX(-20deg);
            animation: scanline 2s infinite linear;
        }

        @keyframes scanline {
            0% { left: -100%; }
            100% { left: 200%; }
        }

    </style>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <div class="top-bar">
        <!-- BACK BUTTON -->
        <a href="index.php?user_id=<?= $user_id ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>

        <div class="header-title">
            <div class="status-indicator"></div>
            System Nodes
        </div>

        <div class="credit-balance">
            <i class="fas fa-coins" style="color: #FFD700;"></i>
            <span id="bal"><?= number_format($user['total_balance'] ?? 0, 4) ?></span> BDT
        </div>
    </div>

    <?php if($tasks->num_rows == 0) echo '<div style="text-align:center; color:var(--text-secondary); padding:20px;">No active nodes available.</div>'; ?>

    <div class="node-list">
        <?php while($t = $tasks->fetch_assoc()): 
            $remaining = max(0, $t['total_limit'] - $t['total_done']);
            $is_done = ($t['my_done'] >= $t['limit_count'] || $remaining <= 0);
        ?>
        <div class="node-card" id="task_<?= $t['id'] ?>">
            <div class="node-header">
                <div>
                    <div class="node-title"><?= htmlspecialchars($t['title']) ?></div>
                    <div class="node-meta">LATENCY: LOW | SECURE</div>
                </div>
                <div class="reward-tag">+BDT <?= number_format($t['reward'], 2) ?></div>
            </div>

            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-label">Local Data</span>
                    <span class="stat-value" style="color: var(--accent-cyan);"><span id="my_done_<?= $t['id'] ?>"><?= $t['my_done'] ?></span>/<?= $t['limit_count'] ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Network Load</span>
                    <span class="stat-value"><span id="total_done_<?= $t['id'] ?>"><?= $t['total_done'] ?></span>/<?= $t['total_limit'] ?></span>
                </div>
            </div>

            <?php if($is_done): ?>
                <button class="connect-btn completed" disabled>
                    <i class="fas fa-lock"></i> Node Locked
                </button>
            <?php else: ?>
                <button class="connect-btn" id="btn_<?= $t['id'] ?>" onclick="startTask(<?= $t['id'] ?>, '<?= $t['url'] ?>', <?= $t['wait_time'] ?>, <?= $t['limit_count'] ?>)">
                    <i class="fas fa-network-wired"></i> Connect Node
                </button>
            <?php endif; ?>

            <div class="progress-container" id="cont_<?= $t['id'] ?>">
                <div class="progress-bar" id="bar_<?= $t['id'] ?>"></div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
let current = null;

function startTask(id, url, wait, maxLimit) {
    if(current) return;
    
    fetch('', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: `action=start&visit_id=${id}&user_id=<?= $user_id ?>` });
    
    const win = window.open(url, '_blank');
    if(!win) { alert("Enable Popups in your browser!"); return; }

    const btn = document.getElementById(`btn_${id}`);
    const bar = document.getElementById(`bar_${id}`);
    document.getElementById(`cont_${id}`).style.display = 'block';

    current = { id, wait, timeLeft: wait, btn, bar, win, maxLimit, startAt: Date.now(), isStrict: false };

    setTimeout(() => { if(current) current.isStrict = true; }, 2500);

    current.timer = setInterval(() => {
        current.timeLeft--;
        btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Processing...`;
        bar.style.width = `${((wait - current.timeLeft) / wait) * 100}%`;

        if(current.timeLeft <= 0) {
            clearInterval(current.timer);
            // FIX: Stop checking if tab is closed when timer finishes
            // Once time is up, user has waited enough. Tab status doesn't matter anymore.
            if(current.checker) clearInterval(current.checker);

            btn.innerHTML = `Download Data <i class="fas fa-download"></i>`;
            btn.style.background = "var(--accent-purple)";
            btn.style.color = "#fff";
            btn.onclick = () => claimReward(id, btn);
        }
    }, 1000);

    current.checker = setInterval(() => {
        // Only check while time is remaining. 
        // Once timeLeft <= 0, this checker is useless and causes false positives.
        if(current && current.timeLeft > 0 && win.closed) {
            triggerFail("Connection aborted by user.");
        }
    }, 1000);
}

function handleCheat() {
    if(current && current.isStrict && current.timeLeft > 0) {
        const elapsed = Math.floor((Date.now() - current.startAt) / 1000);
        if(elapsed < current.wait) {
            triggerFail(`Security Alert: Packet Loss. Time: ${elapsed}s`);
        }
    }
}

document.addEventListener('visibilitychange', () => { if(document.visibilityState === 'visible') handleCheat(); });
window.addEventListener('focus', handleCheat);

function triggerFail(msg) {
    alert(msg);
    clearInterval(current.timer);
    clearInterval(current.checker);
    
    fetch('', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: `action=cancel&visit_id=${current.id}&user_id=<?= $user_id ?>` });
    
    current.btn.innerText = "Connection Failed";
    current.btn.style.background = "#EF4444";
    current.btn.style.color = "#fff";
    
    setTimeout(() => { window.location.reload(); }, 2000);
    current = null;
}

function claimReward(id, btn) {
    btn.innerHTML = `<i class="fas fa-circle-notch fa-spin"></i> Decrypting...`;
    clearInterval(current.checker); // Stop checker explicitly during claim

    fetch('', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: `action=claim&visit_id=${id}&user_id=<?= $user_id ?>` })
    .then(r => r.json()).then(res => {
        if(res.success) { 
            btn.innerHTML = `Success <i class="fas fa-check"></i>`; 
            btn.disabled = true;

            let myDoneEl = document.getElementById(`my_done_${id}`);
            let newMyDone = parseInt(myDoneEl.innerText) + 1;
            myDoneEl.innerText = newMyDone;

            let totalDoneEl = document.getElementById(`total_done_${id}`);
            totalDoneEl.innerText = parseInt(totalDoneEl.innerText) + 1;

            if(newMyDone >= current.maxLimit) {
                setTimeout(() => {
                    btn.innerHTML = `Node Locked <i class="fas fa-lock"></i>`;
                    btn.className = "connect-btn completed";
                    btn.style.background = ""; 
                    document.getElementById(`cont_${id}`).style.display = 'none';
                }, 1000);
            }

            setTimeout(() => { 
                window.location.href = window.location.pathname + "?user_id=<?= $user_id ?>&t=" + Date.now(); 
            }, 1500);

            current = null;
        } else { 
            alert(res.msg); 
            window.location.reload(); 
        }
    }).catch(err => {
        console.error("System Error Details:", err);
        alert("System Error. Please try again.");
        window.location.reload();
    });
}
</script>
<?php $active_nav = ''; include 'includes/mine_nav.php'; ?>
</body>
</html>