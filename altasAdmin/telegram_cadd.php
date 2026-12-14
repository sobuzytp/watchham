<?php
session_start();
require_once '../config.php';
$conn = require_once '../db.php';
require_once 'includes/header.php'; 

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_task'])) {
        $username = trim($_POST['channel_username'], '@ ');
        $channel_id = filter_input(INPUT_POST, 'channel_id', FILTER_SANITIZE_NUMBER_INT);
        $reward = filter_input(INPUT_POST, 'reward_amount', FILTER_VALIDATE_FLOAT);
        $description = trim($_POST['task_description']);

        if ($username && $channel_id && $reward) {
            $stmt = $conn->prepare("INSERT INTO telegram_tasks (channel_username, channel_id, reward_amount, task_description) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sids', $username, $channel_id, $reward, $description);
            $message = $stmt->execute() ? "<div class='msg-box success'>Protocol added successfully!</div>" : "<div class='msg-box error'>Error: " . $stmt->error . "</div>";
            $stmt->close();
        } else { $message = "<div class='msg-box error'>Invalid inputs.</div>"; }
    } elseif (isset($_POST['toggle_status'])) {
        $task_id = $_POST['task_id'];
        $new_status = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        $stmt = $conn->prepare("UPDATE telegram_tasks SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $new_status, $task_id);
        $stmt->execute();
        $stmt->close();
    }
}
$tasks = $conn->query("SELECT * FROM telegram_tasks ORDER BY id DESC");
?>
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<style>
    :root { --glass-bg: rgba(255,255,255,0.03); --glass-border: rgba(255,255,255,0.08); --accent: #00e0b3; --text-muted: rgba(255,255,255,0.5); }
    .page-container { padding: 30px 20px; max-width: 1400px; margin: 0 auto; font-family: 'General Sans', sans-serif; color: #fff; }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 25px; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: 500; }
    .glass-input { width: 100%; padding: 14px; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 12px; color: #fff; outline:none; box-sizing: border-box; }
    .glass-input:focus { border-color: var(--accent); }
    .btn { padding: 14px; background: var(--accent); color: #000; font-weight: 600; border-radius: 12px; border: none; cursor: pointer; width: 100%; }
    .btn:hover { background: #00c79e; }
    .msg-box { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
    .msg-box.success { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .msg-box.error { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
    .web3-table { width: 100%; border-collapse: collapse; }
    .web3-table th { text-align: left; padding: 15px; font-size: 11px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--glass-border); }
    .web3-table td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 14px; }
    .status-btn { padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; border: none; cursor: pointer; }
    .status-btn.active { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .status-btn.inactive { background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); }
    @media (max-width: 768px) { .web3-table thead { display: none; } .web3-table tr { display: block; border-bottom: 1px solid var(--glass-border); padding: 15px; margin-bottom: 15px; background: rgba(255,255,255,0.02); border-radius: 16px; } .web3-table td { display: flex; justify-content: space-between; padding: 10px 0; border: none; } .web3-table td::before { content: attr(data-label); color: var(--text-muted); font-size: 11px; text-transform: uppercase; } }
</style>

<div class="page-container">
    <h2 style="margin-bottom: 25px; font-size: 28px; font-weight: 600;"><i class="fab fa-telegram"></i> Telegram Tasks Add</h2>
    <?= $message ?>

    <div class="glass-card">
        <h3 style="font-size: 16px; margin-bottom: 20px;">Deploy Telegram Protocol</h3>
        <form action="" method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Channel Username</label><input type="text" name="channel_username" class="glass-input" placeholder="e.g. altaslab" required></div>
                <div class="form-group"><label>Channel ID</label><input type="number" name="channel_id" class="glass-input" placeholder="-100..." required></div>
                <div class="form-group"><label>Reward Amount</label><input type="number" step="0.01" name="reward_amount" class="glass-input" required></div>
                <div class="form-group"><label>Description</label><input type="text" name="task_description" class="glass-input" value="Join channel to earn reward"></div>
            </div>
            <button type="submit" name="add_task" class="btn" style="margin-top: 15px;">Deploy Task</button>
        </form>
    </div>

    <div class="glass-card" style="padding: 0;">
        <div style="padding: 20px; border-bottom: 1px solid var(--glass-border);"><h3 style="margin: 0; font-size: 16px;">Active Protocols</h3></div>
        <div style="padding: 20px; overflow-x: auto;">
            <table class="web3-table">
                <thead><tr><th>ID</th><th>Channel</th><th>Channel ID</th><th>Reward</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php while($task = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td data-label="ID" style="color:var(--text-muted);">#<?= $task['id'] ?></td>
                        <td data-label="Channel">@<?= htmlspecialchars($task['channel_username']) ?></td>
                        <td data-label="Channel ID" style="font-family:monospace; color:#a5b4fc;"><?= $task['channel_id'] ?></td>
                        <td data-label="Reward" style="color:var(--accent);"><?= number_format($task['reward_amount'], 2) ?></td>
                        <td data-label="Status"><span class="status-btn <?= $task['status'] ?>"><?= ucfirst($task['status']) ?></span></td>
                        <td data-label="Action">
                            <form action="" method="POST" style="margin:0;">
                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                <input type="hidden" name="current_status" value="<?= $task['status'] ?>">
                                <button type="submit" name="toggle_status" class="status-btn <?= $task['status'] === 'active' ? 'inactive' : 'active' ?>">Toggle</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $conn->close(); ?>