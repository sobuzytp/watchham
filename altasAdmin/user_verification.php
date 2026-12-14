<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
$conn = $conn_header;

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_task'])) {
        $title = trim($_POST['title']); $description = trim($_POST['description']); $task_url = filter_input(INPUT_POST, 'task_url', FILTER_VALIDATE_URL); $reward_amount = filter_input(INPUT_POST, 'reward_amount', FILTER_VALIDATE_FLOAT); $task_type = trim($_POST['task_type']);
        if ($title && $task_url && $reward_amount !== false && $task_type) {
            $stmt = $conn->prepare("INSERT INTO tasks (title, description, task_url, reward_amount, task_type, status) VALUES (?, ?, ?, ?, ?, 'active')");
            $stmt->bind_param('sssds', $title, $description, $task_url, $reward_amount, $task_type);
            if ($stmt->execute()) { $message = "<div class='msg-box success'>Task deployed successfully!</div>"; } 
            else { $message = "<div class='msg-box error'>Error deploying task.</div>"; }
            $stmt->close();
        } else { $message = "<div class='msg-box error'>Invalid input data.</div>"; }
    }
    
    if (isset($_POST['toggle_status'])) {
        $task_id = $_POST['task_id']; $new_status = ($_POST['current_status'] === 'active') ? 'inactive' : 'active';
        $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE id = ?"); $stmt->bind_param('si', $new_status, $task_id); $stmt->execute(); header("Location: user_verification.php"); exit();
    }
    
    if (isset($_POST['delete_task'])) {
        $task_id = $_POST['task_id'];
        $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ?"); $stmt->bind_param('i', $task_id);
        if ($stmt->execute()) { $message = "<div class='msg-box success'>Task purged.</div>"; }
    }
}
$tasks = $conn->query("SELECT * FROM tasks ORDER BY id DESC");
?>
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<style>
    :root { --glass-bg: rgba(255,255,255,0.03); --glass-border: rgba(255,255,255,0.08); --accent: #00e0b3; --text-muted: rgba(255,255,255,0.5); }
    .page-container { padding: 30px 20px; max-width: 1200px; margin: 0 auto; font-family: 'General Sans', sans-serif; color: #fff; }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 25px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: 500; }
    .glass-input { width: 100%; padding: 14px; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 12px; color: #fff; outline:none; box-sizing: border-box; }
    .glass-input:focus { border-color: var(--accent); }
    select.glass-input option { background: #000; color: #fff; }
    .btn { padding: 14px; background: var(--accent); color: #000; font-weight: 600; border-radius: 12px; border: none; cursor: pointer; width: 100%; transition: 0.3s; }
    .btn:hover { background: #00c79e; }
    .msg-box { padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .msg-box.success { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .msg-box.error { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
    .web3-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .web3-table th { text-align: left; padding: 15px; font-size: 11px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--glass-border); }
    .web3-table td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 14px; }
    .status-btn { padding: 6px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; text-transform: uppercase; border: none; cursor: pointer; }
    .status-active { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .status-inactive { background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid var(--glass-border); }
    .btn-danger { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); padding: 6px 12px; border-radius: 6px; cursor: pointer; }
    @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .web3-table thead { display: none; } .web3-table tr { display: block; border-bottom: 1px solid var(--glass-border); padding: 15px; margin-bottom: 15px; background: rgba(255,255,255,0.02); border-radius: 16px; } .web3-table td { display: flex; justify-content: space-between; padding: 10px 0; border: none; } .web3-table td::before { content: attr(data-label); color: var(--text-muted); font-size: 11px; text-transform: uppercase; } }
</style>

<div class="page-container">
    <h2 style="margin-bottom:25px;"><i class="fas fa-tasks" style="color:var(--accent);"></i> Custom Tasks Setup</h2>
    <?= $message; ?>
    
    <div class="glass-card">
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Task Title</label><input type="text" name="title" class="glass-input" required></div>
                <div class="form-group"><label>Target URL</label><input type="url" name="task_url" class="glass-input" required></div>
                <div class="form-group"><label>Liquidity Reward</label><input type="number" step="0.01" name="reward_amount" class="glass-input" required></div>
                <div class="form-group">
                    <label>Protocol Type</label>
                    <select name="task_type" class="glass-input" required>
                        <option value="youtube">YouTube</option>
                        <option value="twitter">X / Twitter</option>
                        <option value="visit">Site Visit</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;"><label>Description (Optional)</label><input type="text" name="description" class="glass-input"></div>
            </div>
            <button type="submit" name="add_task" class="btn">Deploy Custom Task</button>
        </form>
    </div>

    <div class="glass-card" style="padding:0;">
        <div style="padding:20px; border-bottom:1px solid var(--glass-border);"><h3 style="font-size:16px; margin:0;">Active Network Tasks</h3></div>
        <div style="padding:20px;">
            <table class="web3-table">
                <thead><tr><th>ID</th><th>Title</th><th>Reward</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while($task = $tasks->fetch_assoc()): ?>
                    <tr>
                        <td data-label="ID" style="color:var(--text-muted);">#<?= $task['id']; ?></td>
                        <td data-label="Title"><?= htmlspecialchars($task['title']); ?></td>
                        <td data-label="Reward" style="color:var(--accent);"><?= number_format($task['reward_amount'], 2); ?></td>
                        <td data-label="Type"><span style="background:rgba(255,255,255,0.05); padding:4px 8px; border-radius:6px; font-size:11px;"><?= ucfirst($task['task_type']); ?></span></td>
                        <td data-label="Status">
                            <form action="" method="POST" style="margin:0;">
                                <input type="hidden" name="task_id" value="<?= $task['id']; ?>">
                                <input type="hidden" name="current_status" value="<?= $task['status']; ?>">
                                <button type="submit" name="toggle_status" class="status-btn status-<?= $task['status']; ?>"><?= ucfirst($task['status']); ?></button>
                            </form>
                        </td>
                        <td data-label="Actions">
                            <form action="" method="POST" style="margin:0;" onsubmit="return confirm('Purge task?');">
                                <input type="hidden" name="task_id" value="<?= $task['id']; ?>">
                                <button type="submit" name="delete_task" class="btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>