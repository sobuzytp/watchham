<?php
// =================================================================
// TELEGRAM TASKS PAGE (System Integration UI)
// =================================================================
require_once 'momitagu.php';
require_once '../helpers.php';
ini_set('display_errors',1);
error_reporting(E_ALL);

// --- POST Request Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_task') {
    ob_start();
    
    require_once '../config.php';
    $conn = require_once '../db.php';

    // --- Bot Notification Helper ---
    function sendTelegramNotification($chat_id, $message) {
        if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) return;
        $bot_token = BOT_TOKEN;
        $url = "https://api.telegram.org/bot{$bot_token}/sendMessage";
        $data = ['chat_id' => $chat_id, 'text' => $message, 'parse_mode' => 'HTML'];
        $options = ['http' => ['method'  => 'POST', 'header'  => "Content-type: application/x-www-form-urlencoded\r\n", 'content' => http_build_query($data), 'timeout' => 3, 'ignore_errors' => true]];
        $context  = stream_context_create($options);
        @file_get_contents($url, false, $context);
    }

    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An unknown error occurred.'];

    // --- Fetch Currency from 'LN' Table for POST request ---
    $currency = 'BDT'; 
    $stmt_currency = $conn->prepare("SELECT currency FROM LN LIMIT 1");
    if ($stmt_currency) {
        $stmt_currency->execute();
        $result_currency = $stmt_currency->get_result();
        if ($result_currency && $row_currency = $result_currency->fetch_assoc()) {
            $currency = htmlspecialchars($row_currency['currency']);
        }
        $stmt_currency->close();
    }

    try {
        if (!defined('BOT_TOKEN') || empty(BOT_TOKEN)) { throw new Exception("Server Error: Bot token is missing."); }

        $chat_id = requireAuth();
        $task_id = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);

        if (!$chat_id || !$task_id) { throw new Exception("Invalid request data."); }
        
        $stmt_task = $conn->prepare("SELECT channel_id, channel_username, reward_amount FROM telegram_tasks WHERE id = ? AND status = 'active'");
        if ($stmt_task === false) { throw new Exception("DB Error (Task Select): " . $conn->error); }
        $stmt_task->bind_param('i', $task_id);
        $stmt_task->execute();
        $task = $stmt_task->get_result()->fetch_assoc();
        $stmt_task->close();

        if (!$task || empty($task['channel_id'])) { throw new Exception("Task not found or is misconfigured."); }
        
        $api_url = "https://api.telegram.org/bot".BOT_TOKEN."/getChatMember?chat_id={$task['channel_id']}&user_id={$chat_id}";
        $tg_ctx = stream_context_create(['http' => ['timeout' => 4, 'ignore_errors' => true]]);
        $api_response = @file_get_contents($api_url, false, $tg_ctx);
        if ($api_response === FALSE) { throw new Exception("Could not connect to Telegram API."); }

        $member_data = json_decode($api_response, true);
        
        if (!$member_data || $member_data['ok'] === false) {
            throw new Exception("API Error: " . ($member_data['description'] ?? 'Could not verify.'));
        }
        
        $is_member = in_array($member_data['result']['status'], ['creator', 'administrator', 'member']);
        
        if (!$is_member) {
            throw new Exception("Verification Failed: Please join @{$task['channel_username']} first.");
        }

        $stmt_check = $conn->prepare("SELECT id FROM completed_tasks WHERE user_id = ? AND task_id = ?");
        if ($stmt_check === false) { throw new Exception("DB Error (Check Completed): " . $conn->error); }
        $stmt_check->bind_param('ii', $chat_id, $task_id);
        $stmt_check->execute();
        $is_already_completed = $stmt_check->get_result()->num_rows > 0;
        $stmt_check->close();

        if ($is_already_completed) {
            $response = ['success' => true, 'message' => "You have already completed this task."];
        } else {
            $conn->begin_transaction();
            
            $stmt_complete = $conn->prepare("INSERT INTO completed_tasks (user_id, task_id) VALUES (?, ?)");
            $stmt_complete->bind_param('ii', $chat_id, $task_id);
            $stmt_complete->execute();
            $stmt_complete->close();
            
            $columns_result = $conn->query("SHOW COLUMNS FROM `users` LIKE 'telegram_tasks_done'");
            $has_tasks_done_column = ($columns_result && $columns_result->num_rows > 0);
            
            if ($has_tasks_done_column) {
                $sql_update = "UPDATE users SET total_balance = total_balance + ?, telegram_tasks_done = telegram_tasks_done + 1 WHERE chat_id = ?";
            } else {
                $sql_update = "UPDATE users SET total_balance = total_balance + ? WHERE chat_id = ?";
            }
            
            $stmt_update = $conn->prepare($sql_update);
            if ($stmt_update === false) { throw new Exception("DB Error (Update Balance): " . $conn->error); }
            
            $stmt_update->bind_param('di', $task['reward_amount'], $chat_id);
            $stmt_update->execute();
            $stmt_update->close();
            
            $conn->commit();
            
            $response = ['success' => true, 'message' => "Task completed! {$task['reward_amount']} {$currency} has been added."];
            
            // নোটিফিকেশন পাঠানোর জন্য ফাংশনটি এখানে কল করা হচ্ছে
            $notification_message = "✅ <b>Task Complete!</b>\n\nYou have successfully joined @{$task['channel_username']} and earned {$task['reward_amount']} {$currency}.";
            sendTelegramNotification($chat_id, $notification_message);
        }
    } catch (Throwable $e) {
        if (isset($conn) && $conn->in_transaction) { $conn->rollback(); }
        $response['message'] = "Error: " . $e->getMessage();
    }
    
    ob_end_clean();
    echo json_encode($response);
    exit();
}

// --- পেজ প্রদর্শনের লজিক ---
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';

// --- Fetch Currency from 'LN' Table for page display ---
 $currency = 'BDT'; 
 $stmt_currency = $conn->prepare("SELECT currency FROM LN LIMIT 1");
if ($stmt_currency) {
    $stmt_currency->execute();
    $result_currency = $stmt_currency->get_result();
    if ($result_currency && $row_currency = $result_currency->fetch_assoc()) {
        $currency = htmlspecialchars($row_currency['currency']);
    }
    $stmt_currency->close();
}

 $chat_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$chat_id) die("Correct user ID not found.");

 $stmt_user = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
 $stmt_user->bind_param('i', $chat_id);
 $stmt_user->execute();
 $user = $stmt_user->get_result()->fetch_assoc();
if (!$user) die("User not found.");

 $stmt_tasks = $conn->prepare("SELECT task_id FROM completed_tasks WHERE user_id = ?");
 $stmt_tasks->bind_param("i", $chat_id);
 $stmt_tasks->execute();
 $completed_tasks_query = $stmt_tasks->get_result();

 $completed_task_ids = [];
if ($completed_tasks_query) {
    while($row = $completed_tasks_query->fetch_assoc()) {
        $completed_task_ids[] = $row['task_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Integrations</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    
    
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    
    <style>
        /* --- Dark System Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-surface: #181A20;
            --bg-surface-hover: #20232C;
            --border-color: #272B33;
            --text-primary: #ffffff;
            --text-secondary: #9CA3AF;
            --accent-primary: #f44336; /* Brand Red */
            --accent-blue: #0088cc; /* Telegram Blue */
            --success-color: #10B981;
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Subtle Grid Pattern */
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 20px 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            padding: 20px;
            padding-bottom: 96px;
            color: var(--text-primary);
        }

        /* --- Main Container --- */
        .app-container {
            width: 100%;
            max-width: 450px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* --- Header --- */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        /* Back Button Style */
        .back-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 1.1rem;
            transition: 0.2s;
            flex-shrink: 0;
        }
        .back-btn:active { 
            background: var(--bg-surface-hover); 
            transform: scale(0.95); 
        }

        .header-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 700;
            flex: 1; /* Take available space */
            text-align: center; /* Center text */
        }

        .wallet-chip {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            padding: 6px 14px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--success-color);
            flex-shrink: 0;
        }

        /* --- Task List --- */
        .integration-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .task-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 20px;
            transition: 0.2s;
            position: relative;
            overflow: hidden;
        }

        .task-card:hover {
            border-color: var(--border-color);
            background: var(--bg-surface-hover);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .identity-box {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .telegram-logo {
            width: 40px;
            height: 40px;
            background: rgba(0, 136, 204, 0.15);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-blue);
            font-size: 1.4rem;
        }

        .task-info h3 {
            font-family: var(--font-heading);
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 2px;
        }

        .task-info p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .reward-tag {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            white-space: nowrap;
        }

        /* --- Actions --- */
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
            text-decoration: none;
            border: none;
        }

        .btn-join {
            background: rgba(0, 136, 204, 0.15);
            color: var(--accent-blue);
            border: 1px solid rgba(0, 136, 204, 0.2);
        }

        .btn-join:active { background: rgba(0, 136, 204, 0.25); }

        .btn-verify {
            background: var(--accent-primary);
            color: white;
            box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);
        }

        .btn-verify:active { transform: scale(0.98); }
        
        .btn-completed {
            background: var(--bg-dark);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
            cursor: default;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-completed i { color: var(--success-color); }

        /* --- Empty State --- */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-secondary);
            border: 1px dashed var(--border-color);
            border-radius: 16px;
            margin-top: 20px;
        }

    </style>
    <script src="assets/auth-client.js"></script>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-container">
    <!-- Header -->
    <div class="top-header">
        <!-- Back Button Added -->
        <a href="index.php?user_id=<?= $chat_id ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        
        <div class="header-title">Integrations</div>
        
        <div class="wallet-chip">
            <i class="fas fa-wallet"></i>
            <?= number_format($user['total_balance'] ?? 0, 2) ?> <?= $currency ?>
        </div>
    </div>

    <!-- Task List -->
    <div class="integration-list">
        <?php
        $tasks_query = $conn->query("SELECT * FROM telegram_tasks WHERE status = 'active' ORDER BY id DESC");
        if ($tasks_query && $tasks_query->num_rows > 0) {
            while ($task = $tasks_query->fetch_assoc()) {
                $is_completed = in_array($task['id'], $completed_task_ids);
                ?>
                <div class="task-card">
                    <div class="card-header">
                        <div class="identity-box">
                            <div class="telegram-logo">
                                <i class="fab fa-telegram"></i>
                            </div>
                            <div class="task-info">
                                <h3>@<?= htmlspecialchars($task['channel_username']) ?></h3>
                                <p><?= htmlspecialchars($task['task_description']) ?></p>
                            </div>
                        </div>
                        <div class="reward-tag">
                            +<?= number_format($task['reward_amount'], 2) ?>
                        </div>
                    </div>

                    <div class="actions">
                        <?php if ($is_completed): ?>
                            <button class="btn btn-completed" disabled style="width:100%">
                                <i class="fas fa-check-circle"></i> Verified
                            </button>
                        <?php else: ?>
                            <a href="https://t.me/<?= htmlspecialchars($task['channel_username']) ?>" target="_blank" class="btn btn-join">
                                <i class="fab fa-telegram"></i> Connect
                            </a>
                            <button class="btn btn-verify" onclick="verifyTask(<?= $task['id'] ?>, '<?= $chat_id ?>', this)">
                                Verify
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
        } else {
            echo "<div class='empty-state'><i class='fas fa-layer-group' style='font-size:30px; margin-bottom:10px; opacity:0.5;'></i><br>No active integrations.</div>";
        }
        ?>
    </div>
</div>
    
<script>
    const tg = window.Telegram.WebApp;
    tg.ready();
    tg.expand();
    // Dark Theme Match
    tg.setHeaderColor('#0b0b14'); 
    tg.setBackgroundColor('#0b0b14');
    
    const userId = "<?= $chat_id ?>";
    const currency = "<?= $currency ?>";

    async function verifyTask(taskId, chatId, btnElement) {
        // Visual Loading State
        const originalText = btnElement.innerText;
        const originalHTML = btnElement.innerHTML;
        
        btnElement.disabled = true;
        btnElement.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Processing';
        btnElement.style.opacity = '0.8';

        const formData = new FormData();
        formData.append('action', 'verify_task');
        formData.append('task_id', taskId);
        formData.append('chat_id', chatId);
        
        try {
            const response = await fetch('', { 
                method: 'POST', 
                headers: {
                    'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
                },
                body: formData 
            });
            const result = await response.json();
            
            if (result.success) {
                tg.showAlert(result.message, () => {
                    window.location.reload(); 
                });
            } else {
                tg.showAlert(result.message);
                // Restore state
                btnElement.disabled = false;
                btnElement.innerHTML = originalHTML;
                btnElement.style.opacity = '1';
            }
        } catch (error) {
            console.error(error);
            tg.showAlert('Network Error. Please try again.');
            btnElement.disabled = false;
            btnElement.innerHTML = originalHTML;
            btnElement.style.opacity = '1';
        }
    }
</script>
<?php $active_nav = ''; $user_id = $chat_id ?? ($user_id ?? 0); include 'includes/mine_nav.php'; ?>
</body>
</html>
<?php
 $conn->close();
?>