<?php
// =================================================================
// TELEGRAM WEB APP TASKS (Professional FinTech UI)
// =================================================================
require_once 'momitagu.php';
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';
require_once '../helpers.php';

// Check for new table to track completed tasks. If it doesn't exist, create it.
 $conn->query("
CREATE TABLE IF NOT EXISTS `user_completed_tasks` (
    `user_id` BIGINT NOT NULL,
    `task_id` INT NOT NULL,
    `completion_date` DATE NOT NULL,
    PRIMARY KEY (`user_id`, `task_id`, `completion_date`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`chat_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Insert sample tasks if needed
 $conn->query("
CREATE TABLE IF NOT EXISTS `bottask` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `task_name` VARCHAR(255) NOT NULL,
  `reward_amount` DECIMAL(10, 4) NOT NULL,
  `points_cost` INT(11) NOT NULL,
  `redirect_url` VARCHAR(255) NOT NULL,
  `required_time` INT(11) NOT NULL COMMENT 'Time in seconds',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `task_type` ENUM('channel_join', 'play_game') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

 $result_check_tasks = $conn->query("SELECT COUNT(*) AS count FROM `bottask`");
if ($result_check_tasks && $result_check_tasks->num_rows > 0) {
    $row_check_tasks = $result_check_tasks->fetch_assoc();
    if ($row_check_tasks['count'] == 0) {
        $conn->query("INSERT INTO `bottask` (task_name, reward_amount, points_cost, redirect_url, required_time, task_type) VALUES
            ('Join Wucoin Channel', 0.100, 50, 'https://t.me/wucoin_community', 5, 'channel_join'),
            ('Play Boinkers', 0.200, 100, 'https://t.me/boinkers_game', 10, 'play_game'),
            ('Play The Alpha Bull', 0.150, 75, 'https://t.me/thealphabull_game', 8, 'play_game'),
            ('Join Next on BSC', 0.120, 60, 'https://t.me/nextonbsc', 7, 'channel_join'),
            ('Join Solana Alfa', 0.080, 40, 'https://t.me/solanaalfa', 5, 'channel_join'),
            ('Join Kaia Daily', 0.090, 45, 'https://t.me/kaiadaily', 6, 'channel_join')");
    }
}

// === API Request Handling (Unchanged Logic) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'complete_task') {
    header('Content-Type: application/json');

    $user_id = requireAuth();
    $task_id = intval($_POST['task_id'] ?? 0);

    if (!$user_id || !$task_id) {
        exit(json_encode(['success' => false, 'message' => 'Invalid data.']));
    }

    $conn->begin_transaction();
    try {
        $stmt_check_completed = $conn->prepare("SELECT * FROM user_completed_tasks WHERE user_id = ? AND task_id = ? AND completion_date = CURDATE()");
        $stmt_check_completed->bind_param("ii", $user_id, $task_id);
        $stmt_check_completed->execute();
        $existing_completion = $stmt_check_completed->get_result()->fetch_assoc();
        $stmt_check_completed->close();
        
        if ($existing_completion) {
            throw new Exception("This task has already been completed today.");
        }

        $stmt_user = $conn->prepare("SELECT points, total_balance FROM users WHERE chat_id = ? FOR UPDATE");
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();
        $user_data = $stmt_user->get_result()->fetch_assoc();
        $stmt_user->close();

        if (!$user_data) {
            throw new Exception("User not found.");
        }

        $stmt_task = $conn->prepare("SELECT reward_amount, points_cost FROM bottask WHERE id = ?");
        $stmt_task->bind_param("i", $task_id);
        $stmt_task->execute();
        $task_data = $stmt_task->get_result()->fetch_assoc();
        $stmt_task->close();

        if (!$task_data) {
            throw new Exception("Task not found.");
        }

        $points_cost = (int)$task_data['points_cost'];
        $reward_amount = (float)$task_data['reward_amount'];

        if ($user_data['points'] < $points_cost) {
            throw new Exception("Insufficient points.");
        }

        $stmt_update = $conn->prepare("UPDATE users SET points = points - ?, total_balance = total_balance + ? WHERE chat_id = ?");
        $stmt_update->bind_param("idi", $points_cost, $reward_amount, $user_id);
        if (!$stmt_update->execute()) {
            throw new Exception("Failed to update user data.");
        }
        $stmt_update->close();
        
        $stmt_record_completion = $conn->prepare("INSERT INTO user_completed_tasks (user_id, task_id, completion_date) VALUES (?, ?, CURDATE())");
        $stmt_record_completion->bind_param("ii", $user_id, $task_id);
        if (!$stmt_record_completion->execute()) {
            throw new Exception("Failed to record task completion.");
        }
        $stmt_record_completion->close();

        $conn->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Task completed successfully!',
            'points_deducted' => $points_cost,
            'reward_received' => $reward_amount,
            'new_points' => $user_data['points'] - $points_cost,
            'new_balance' => $user_data['total_balance'] + $reward_amount,
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    $conn->close();
    exit();
}

// === Main Web App Section ===
 $user_id = intval($_GET['user_id'] ?? 0);

// Retrieve user data
 $stmt_user_data = $conn->prepare("SELECT username, first_name, total_balance, points, profile_photo_url FROM users WHERE chat_id = ?");
 $stmt_user_data->bind_param('i', $user_id);
 $stmt_user_data->execute();
 $user = $stmt_user_data->get_result()->fetch_assoc();
 $stmt_user_data->close();
if (!$user) {
    die("ব্যবহারকারীকে খুঁজে পাওয়া যায়নি।");
}

// Fetch all tasks
 $tasks_result = $conn->query("SELECT * FROM bottask WHERE is_active = 1");
 $tasks = [];
if ($tasks_result) {
    while ($row = $tasks_result->fetch_assoc()) {
        $tasks[] = $row;
    }
}

// Fetch today's completed tasks
 $stmt_completed_tasks = $conn->prepare("SELECT task_id FROM user_completed_tasks WHERE user_id = ? AND completion_date = CURDATE()");
 $stmt_completed_tasks->bind_param("i", $user_id);
 $stmt_completed_tasks->execute();
 $completed_tasks_raw = $stmt_completed_tasks->get_result()->fetch_all(MYSQLI_ASSOC);
 $completed_task_ids = array_column($completed_tasks_raw, 'task_id');
 $stmt_completed_tasks->close();

 $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Operations</title>
    
    <!-- Clean Professional Font: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <script src="assets/auth-client.js"></script>
    
    <style>
        /* --- FinTech / Trading Variables --- */
        :root {
            --bg-deep: #0F1115;
            --bg-card: #181A20;
            --bg-card-hover: #1F222A;
            --border-color: #2A2D35;
            --text-primary: #E0E0E0;
            --text-secondary: #8B909F;
            --accent-green: #10B981; /* Crypto Green */
            --accent-red: #EF4444;
            --accent-blue: #3B82F6;
            --font-main: 'Inter', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            background-color: var(--bg-deep);
            color: var(--text-primary);
            font-family: var(--font-main);
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            padding-bottom: 90px;
        }

        .app-wrapper {
            width: 100%;
            max-width: 420px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* --- Header (Professional) --- */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .app-title {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--accent-green);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--accent-green);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        .balance-pill {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .balance-pill i { color: var(--accent-green); }

        /* --- Navigation Tabs --- */
        .nav-tabs {
            display: flex;
            background: var(--bg-card);
            padding: 4px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .nav-tab {
            flex: 1;
            text-align: center;
            padding: 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
        }

        .nav-tab.active {
            background: var(--bg-card-hover);
            color: var(--text-primary);
            font-weight: 600;
            border: 1px solid var(--border-color);
        }

        /* --- Task Cards (Transaction Style) --- */
        .task-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .task-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: 0.2s;
            position: relative;
            overflow: hidden;
        }

        .task-card:hover {
            border-color: var(--accent-blue);
            background: var(--bg-card-hover);
        }

        .task-icon-box {
            width: 48px;
            height: 48px;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent-blue);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .task-content { flex: 1; }

        .task-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .task-stats {
            display: flex;
            gap: 15px;
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .stat-item { display: flex; align-items: center; gap: 4px; }
        .reward-text { color: var(--accent-green); font-weight: 600; }

        .action-btn {
            padding: 8px 16px;
            background: var(--text-primary);
            color: var(--bg-deep);
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            white-space: nowrap;
        }

        .action-btn:active { transform: scale(0.95); }

        .task-card.completed {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .task-card.completed .action-btn {
            background: var(--border-color);
            color: var(--text-secondary);
            cursor: default;
        }

        /* --- Modals (System Look) --- */
        .modal-overlay {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            backdrop-filter: blur(4px);
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-box {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            width: 100%; max-width: 340px;
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .modal-timer {
            font-size: 3rem;
            font-weight: 700;
            color: var(--text-primary);
            font-variant-numeric: tabular-nums;
            margin: 20px 0;
            letter-spacing: -1px;
        }

        .modal-close-btn {
            background: var(--border-color);
            color: var(--text-primary);
            border: none;
            padding: 12px 0;
            width: 100%;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        /* --- Footer Nav --- */
        .bottom-dock {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 400px;
            background: rgba(24, 26, 32, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            display: flex;
            justify-content: space-around;
            padding: 12px;
            z-index: 50;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .dock-item {
            color: var(--text-secondary);
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 0.7rem;
            gap: 4px;
            transition: 0.3s;
        }

        .dock-item i { font-size: 1.2rem; }
        .dock-item.active { color: var(--accent-blue); }

    </style>
</head>
<body>

    <div class="app-wrapper">
        <!-- Header -->
        <div class="top-bar">
            <div class="app-title">
                <div class="status-dot"></div>
                Operations
            </div>
            <div class="balance-pill">
                <i class="fas fa-wallet"></i>
                <span id="user-balance"><?php echo number_format($user['total_balance'], 2); ?></span>
            </div>
        </div>

        <!-- Tabs -->
        <div class="nav-tabs">
            <div class="nav-tab active">Missions</div>
            <a href="telegram.php?user_id=<?php echo $user_id; ?>" class="nav-tab">
                External
            </a>
        </div>

        <!-- Task List -->
        <div class="task-list">
            <?php foreach ($tasks as $task): ?>
            <?php $is_completed = in_array($task['id'], $completed_task_ids); ?>
            
            <div class="task-card <?php echo $is_completed ? 'completed' : ''; ?>" 
                 data-id="<?php echo htmlspecialchars($task['id']); ?>" 
                 data-url="<?php echo htmlspecialchars($task['redirect_url']); ?>" 
                 data-time="<?php echo htmlspecialchars($task['required_time']); ?>">
                
                <div class="task-icon-box">
                    <?php if ($task['task_type'] === 'channel_join'): ?>
                        <i class="fas fa-bullhorn"></i>
                    <?php elseif ($task['task_type'] === 'play_game'): ?>
                        <i class="fas fa-gamepad"></i>
                    <?php else: ?>
                        <i class="fas fa-layer-group"></i>
                    <?php endif; ?>
                </div>

                <div class="task-content">
                    <div class="task-title"><?php echo htmlspecialchars($task['task_name']); ?></div>
                    <div class="task-stats">
                        <div class="stat-item">
                            <span class="reward-text">+$<?php echo number_format($task['reward_amount'], 3); ?></span>
                        </div>
                        <div class="stat-item">
                            <i class="fa-solid fa-bolt" style="color:#FFD700; font-size:0.7rem;"></i>
                            -<?php echo $task['points_cost']; ?> pts
                        </div>
                    </div>
                </div>

                <?php if ($is_completed): ?>
                    <button class="action-btn" disabled>Done</button>
                <?php else: ?>
                    <button class="action-btn">Execute</button>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Timer Modal -->
    <div id="timer-modal" class="modal-overlay">
        <div class="modal-box">
            <h3 style="font-size:1rem; color:var(--text-secondary);">Processing Transaction</h3>
            <div class="modal-timer" id="timer-display">00</div>
            <p style="font-size:0.8rem; color:var(--text-secondary); margin-bottom:20px;">
                Please complete the external action.
            </p>
            <button class="modal-close-btn" onclick="closeModal()">Cancel</button>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="reward-popup" class="modal-overlay">
        <div class="modal-box" style="border-color: var(--accent-green);">
            <i class="fas fa-check-circle" style="font-size:3rem; color:var(--accent-green); margin-bottom:15px;"></i>
            <h3>Operation Successful</h3>
            <p style="margin:10px 0; font-size:0.9rem;">
                Reward: +$<span id="popup-reward"></span>
            </p>
            <button class="modal-close-btn" style="background:var(--accent-green); color:#000;" onclick="closeRewardPopup()">Confirm</button>
        </div>
    </div>

    <!-- Bottom Dock -->
    <div class="bottom-dock">
        <a href="index.php?user_id=<?php echo $user_id; ?>" class="dock-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="wallet.php?user_id=<?php echo $user_id; ?>" class="dock-item">
            <i class="fas fa-wallet"></i>
            <span>Wallet</span>
        </a>
        <a href="#" class="dock-item active">
            <i class="fas fa-chart-line"></i>
            <span>Task</span>
        </a>
        <a href="friends.php?user_id=<?php echo $user_id; ?>" class="dock-item">
            <i class="fas fa-users"></i>
            <span>Refer</span>
        </a>
        <a href="settings.php?user_id=<?php echo $user_id; ?>" class="dock-item">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </div>

    <script>
        const tg = window.Telegram.WebApp;
        tg.ready();
        tg.expand();
        tg.setHeaderColor('#0F1115');
        tg.setBackgroundColor('#0F1115');

        const userId = "<?php echo $user_id; ?>";
        const timerModal = document.getElementById('timer-modal');
        const rewardPopup = document.getElementById('reward-popup');
        let timerInterval;

        document.querySelectorAll('.action-btn:not([disabled])').forEach(btn => {
            btn.addEventListener('click', function() {
                const card = this.closest('.task-card');
                const taskId = card.dataset.id;
                const url = card.dataset.url;
                const time = parseInt(card.dataset.time);

                // Show Timer Modal
                timerModal.style.display = 'flex';
                let seconds = time;
                document.getElementById('timer-display').textContent = seconds;

                timerInterval = setInterval(() => {
                    seconds--;
                    document.getElementById('timer-display').textContent = seconds < 10 ? '0' + seconds : seconds;
                    if(seconds <= 0) {
                        clearInterval(timerInterval);
                        closeModal();
                        completeTask(taskId);
                    }
                }, 1000);

                // Open Link
                tg.openLink(url);
            });
        });

        function closeModal() {
            clearInterval(timerInterval);
            timerModal.style.display = 'none';
        }

        function closeRewardPopup() {
            rewardPopup.style.display = 'none';
        }

        async function completeTask(taskId) {
            try {
                const formData = new FormData();
                formData.append('user_id', userId);
                formData.append('task_id', taskId);
                formData.append('action', 'complete_task');

                const response = await fetch('tasks.php', {
                    method: 'POST',
                    headers: {
                        'Authorization': sessionStorage.getItem("jwt_token") ? `Bearer ${sessionStorage.getItem("jwt_token")}` : ''
                    },
                    body: formData,
                });

                const data = await response.json();

                if (data.success) {
                    document.getElementById('user-balance').textContent = parseFloat(data.new_balance).toFixed(2);
                    document.getElementById('popup-reward').textContent = parseFloat(data.reward_received).toFixed(3);
                    rewardPopup.style.display = 'flex';

                    // Update Card UI
                    const card = document.querySelector(`.task-card[data-id='${taskId}']`);
                    if(card) {
                        card.classList.add('completed');
                        const btn = card.querySelector('button');
                        btn.textContent = "Done";
                        btn.disabled = true;
                    }
                } else {
                    tg.showAlert(data.message);
                }
            } catch (error) {
                console.error(error);
                tg.showAlert("System Error");
            }
        }

        // Active Nav Highlighting
        const path = window.location.pathname.split('/').pop();
        document.querySelectorAll('.dock-item').forEach(item => {
            const href = item.getAttribute('href');
            if ((path === 'tasks.php' && href === '#') || (href.includes(path))) {
                item.classList.add('active');
            } else {
                item.classList.remove('active');
            }
        });
    </script>
</body>
</html>