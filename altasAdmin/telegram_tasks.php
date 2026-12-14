<?php
session_start();
require_once 'admin_init.php';

// =================================================================
// ADMIN PANEL - TELEGRAM HUB (Modern Dark Theme)
// =================================================================
require_once 'includes/header.php';
 $conn = $conn_header; 

 $message = '';
 $msg_type = 'success';

// --- Add Task Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $username = trim($_POST['channel_username'], '@ ');
    // FIXED: Replaced deprecated FILTER_SANITIZE_STRING with trim()
    $channel_id = trim($_POST['channel_id'] ?? '');
    $reward = filter_input(INPUT_POST, 'reward_amount', FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['task_description']);

    if ($username && $channel_id && $reward) {
        $stmt = $conn->prepare("INSERT INTO telegram_tasks (channel_username, channel_id, reward_amount, task_description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssds', $username, $channel_id, $reward, $description);
        if ($stmt->execute()) {
            $message = "Protocol added to network successfully!";
            $msg_type = "success";
        } else {
            $message = "Error adding protocol: " . $stmt->error;
            $msg_type = "error";
        }
    } else {
        $message = "Please fill all required parameters correctly.";
        $msg_type = "error";
    }
}

// --- Toggle Status Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['toggle_status'])) {
        $task_id = $_POST['task_id'];
        $current_status = $_POST['current_status'];
        // Toggle logic: active -> inactive, inactive -> active
        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        
        $stmt = $conn->prepare("UPDATE telegram_tasks SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $new_status, $task_id);
        $stmt->execute();
        header("Location: telegram_tasks.php");
        exit();
    }
    
    // --- Delete Task Logic ---
    if (isset($_POST['delete_task'])) {
        $task_id_to_delete = $_POST['task_id'];
        $stmt = $conn->prepare("DELETE FROM telegram_tasks WHERE id = ?");
        $stmt->bind_param('i', $task_id_to_delete);
        if ($stmt->execute()) {
            // Also delete related completions to maintain DB integrity
            $conn->query("DELETE FROM completed_tasks WHERE task_id = " . intval($task_id_to_delete));
            $message = "Protocol permanently Deleted from network!";
            $msg_type = "success";
        } else {
            $message = "Error purging protocol.";
            $msg_type = "error";
        }
    }
}

// Fetch Tasks
 $tasks = $conn->query("SELECT * FROM telegram_tasks ORDER BY id DESC");
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette --- */
        --bg-body: #0f172a;
        --bg-card: #1e293b;
        --bg-input: #0f172a;
        
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;
        --primary-hover: #4f46e5;
        --primary-glow: rgba(99, 102, 241, 0.15);
        
        --success: #10b981;
        --danger: #ef4444;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .tasks-page-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    /* Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }
    .header-left {
        display: flex;
        align-items: center;
        gap: 0;
    }
    .page-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--text-main);
        margin: 0;
    }

    /* Back Button */
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        color: var(--text-muted);
        background: rgba(255,255,255,0.03);
        border:1px solid var(--border);
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s;
        margin-right: 20px;
    }
    .btn-back:hover {
        color: var(--text-main);
        background: var(--primary-glow);
        border-color: var(--primary);
        transform: translateX(-3px);
    }

    /* Alerts */
    .alert {
        padding: 12px 20px;
        border-radius: 12px;
        margin-bottom: 24px;
        font-size: 14px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }
    .alert-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

    /* Cards */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 24px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .panel-header {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-main);
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .panel-header i { color: var(--primary); }

    /* Form Grid */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    /* Inputs */
    .form-group { margin-bottom: 16px; }
    .form-label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-muted);
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-control {
        width: 100%;
        background: var(--bg-input);
        border: 1px solid var(--border);
        color: #fff;
        padding: 12px 16px;
        border-radius: 8px;
        font-family: inherit;
        font-size: 14px;
        outline: none;
        transition: 0.2s;
    }
    .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-glow); }
    .help-text {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: var(--text-muted);
    }

    /* Buttons */
    .btn-submit {
        width: 100%;
        padding: 14px;
        background: var(--primary);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .btn-submit:hover {
        background: var(--primary-hover);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        transform: translateY(-1px);
    }

    /* Table */
    .table-responsive { overflow-x: auto; }
    .custom-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
        min-width: 800px;
    }
    .custom-table thead {
        background: #253146;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .custom-table th {
        text-align: left;
        padding: 14px 16px;
        font-weight: 600;
        color: var(--text-muted);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border);
    }
    .custom-table td {
        padding: 14px 16px;
        border-bottom: 1px solid var(--border);
        color: var(--text-main);
        vertical-align: middle;
    }
    .custom-table tr:hover td { background: rgba(255,255,255,0.02); }
    .custom-table tr:last-child td { border-bottom: none; }

    /* Channel Link */
    .channel-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--text-main);
        text-decoration: none;
        background: rgba(99, 102, 241, 0.1);
        padding: 6px 12px;
        border-radius: 6px;
        border: 1px solid rgba(99, 102, 241, 0.2);
        transition: 0.2s;
    }
    .channel-link:hover {
        background: rgba(99, 102, 241, 0.2);
        transform: translateY(-1px);
    }

    /* Status Pills */
    .btn-pill {
        padding: 6px 14px;
        border-radius: 50px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: 0.2s;
        text-transform: uppercase;
    }
    .btn-active {
        background: rgba(16, 185, 129, 0.15);
        color: #34d399;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }
    .btn-active:hover {
        background: rgba(16, 185, 129, 0.2);
        color: #fff;
    }
    .btn-inactive {
        background: rgba(148, 163, 184, 0.1);
        color: #94a3b8;
        border: 1px solid rgba(148, 163, 184, 0.2);
    }
    .btn-inactive:hover {
        background: rgba(148, 163, 184, 0.2);
        color: #fff;
    }
    .btn-danger {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    .btn-danger:hover {
        background: rgba(239, 68, 68, 0.2);
        color: #fff;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .form-grid { grid-template-columns: 1fr; }
        .custom-table thead { display: none; }
        .custom-table, .custom-table tbody, .custom-table tr, .custom-table td {
            display: block;
            width: 100%;
        }
        .custom-table tr {
            margin-bottom: 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 15px;
            background: rgba(255,255,255,0.01);
        }
        .custom-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border: none;
            text-align: right;
        }
        .custom-table td::before {
            content: attr(data-label);
            color: var(--text-muted);
            font-size: 12px;
            margin-right: 15px;
            font-weight: 600;
        }
        .action-cell {
            display: flex;
            flex-direction: column;
            width: 100%;
            gap: 8px;
            margin-top: 10px;
        }
        .btn-pill, .channel-link { width: 100%; justify-content: center; }
    }
</style>

<div class="tasks-page-container">
    
    <!-- Header -->
    <div class="page-header">
        <div class="header-left">
            <!-- Back Button -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Telegram Hub</h1>
        </div>
    </div>

    <!-- Alert Message -->
    <?php if ($message): ?>
        <div class="alert <?= $msg_type ?>">
            <i class="fas <?= $msg_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Add Task Form -->
    <div class="card-panel">
        <div class="panel-header">
            <span>Deploy Protocol</span>
            <i class="fas fa-plus-circle"></i>
        </div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Target Username</label>
                    <input type="text" name="channel_username" class="form-control" placeholder="e.g. @username" required>
                    <span class="help-text">Omit "@" symbol.</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Network ID</label>
                    <input type="text" name="channel_id" class="form-control" placeholder="e.g. -100xxxxxxxxxx" required>
                    <span class="help-text">Required format: starts with "-100".</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Liquidity Reward</label>
                    <input type="number" step="0.01" name="reward_amount" class="form-control" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Directive Description</label>
                    <input type="text" name="task_description" class="form-control" value="Join channel to earn more money!">
                </div>
            </div>
            <button type="submit" name="add_task" class="btn-submit">
                <i class="fas fa-satellite-dish"></i> Save Protocol
            </button>
        </form>
    </div>

    <!-- Task List -->
    <div class="card-panel">
        <div class="panel-header">
            <span>Active Protocols</span>
            <i class="fas fa-network-wired"></i>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Network Target</th>
                        <th>Node ID</th>
                        <th>Reward Yield</th>
                        <th>State</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tasks && $tasks->num_rows > 0): ?>
                        <?php while($task = $tasks->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ID" style="font-family: monospace; color: var(--text-muted);">#<?= $task['id']; ?></td>
                            <td data-label="Network Target">
                                <a href="https://t.me/<?= htmlspecialchars($task['channel_username']) ?>" target="_blank" class="channel-link">
                                    <i class="fab fa-telegram-plane"></i> @<?= htmlspecialchars($task['channel_username']) ?>
                                </a>
                            </td>
                            <td data-label="Node ID" style="font-family: monospace;"><?= htmlspecialchars($task['channel_id']) ?></td>
                            <td data-label="Reward Yield" style="color: var(--primary); font-weight: 600;">
                                <?= number_format($task['reward_amount'], 2); ?>
                            </td>
                            <td data-label="State">
                                <form action="" method="POST">
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                    <input type="hidden" name="current_status" value="<?= $task['status'] ?>">
                                    <button type="submit" name="toggle_status" class="btn-pill <?= $task['status'] === 'active' ? 'btn-active' : 'btn-inactive' ?>">
                                        <i class="fas <?= $task['status'] === 'active' ? 'fa-power-off' : 'fa-check' ?>"></i>
                                        <?= ucfirst($task['status']) ?>
                                    </button>
                                </form>
                            </td>
                            <td data-label="Actions" class="action-cell">
                                <form action="" method="POST" onsubmit="return confirm('Delete this protocol?');">
                                    <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                    <button type="submit" name="delete_task" class="btn-pill btn-danger">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                No active protocols found in the network.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>