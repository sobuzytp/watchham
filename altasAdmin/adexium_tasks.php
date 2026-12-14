<?php
require_once 'admin_init.php';
require_once 'includes/header.php'; 
$conn = $conn_header; 
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) { die("Access Denied."); }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_task']) || isset($_POST['edit_task'])) {
        $task_name = trim($_POST['task_name']);
        $reward_amount = filter_input(INPUT_POST, 'reward_amount', FILTER_VALIDATE_FLOAT);
        $points_cost = filter_input(INPUT_POST, 'points_cost', FILTER_VALIDATE_INT);
        $redirect_url = filter_input(INPUT_POST, 'redirect_url', FILTER_VALIDATE_URL);
        $required_time = filter_input(INPUT_POST, 'required_time', FILTER_VALIDATE_INT);
        $task_type = $_POST['task_type'];
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if ($task_name && $reward_amount !== false && $points_cost !== false && $redirect_url && $required_time !== false && $task_type) {
            if (isset($_POST['add_task'])) {
                $stmt = $conn->prepare("INSERT INTO ton_kombat_tasks (task_name, reward_amount, points_cost, redirect_url, required_time, task_type, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('sdisisi', $task_name, $reward_amount, $points_cost, $redirect_url, $required_time, $task_type, $is_active);
                $message = $stmt->execute() ? "<div class='msg-box success'>Task deployed successfully!</div>" : "<div class='msg-box error'>Error adding task.</div>";
            } elseif (isset($_POST['edit_task']) && isset($_POST['task_id'])) {
                $task_id = (int)$_POST['task_id'];
                $stmt = $conn->prepare("UPDATE ton_kombat_tasks SET task_name=?, reward_amount=?, points_cost=?, redirect_url=?, required_time=?, task_type=?, is_active=? WHERE id=?");
                $stmt->bind_param('sdisisii', $task_name, $reward_amount, $points_cost, $redirect_url, $required_time, $task_type, $is_active, $task_id);
                $message = $stmt->execute() ? "<div class='msg-box success'>Task updated successfully!</div>" : "<div class='msg-box error'>Error updating task.</div>";
            }
            if(isset($stmt)) $stmt->close();
        } else { $message = "<div class='msg-box error'>Invalid input data.</div>"; }
    } elseif (isset($_POST['delete_task']) && isset($_POST['task_id'])) {
        $task_id = (int)$_POST['task_id'];
        $stmt = $conn->prepare("DELETE FROM ton_kombat_tasks WHERE id=?");
        $stmt->bind_param('i', $task_id);
        $message = $stmt->execute() ? "<div class='msg-box success'>Task purged.</div>" : "<div class='msg-box error'>Error deleting.</div>";
        $stmt->close();
    } elseif (isset($_POST['toggle_status']) && isset($_POST['task_id'])) {
        $task_id = (int)$_POST['task_id'];
        $new_status = (int)$_POST['new_status'];
        $stmt = $conn->prepare("UPDATE ton_kombat_tasks SET is_active=? WHERE id=?");
        $stmt->bind_param('ii', $new_status, $task_id);
        $stmt->execute();
        $stmt->close();
    }
}
$tasks = $conn->query("SELECT * FROM ton_kombat_tasks ORDER BY id DESC");
?>
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
    :root { --glass-bg: rgba(255,255,255,0.03); --glass-border: rgba(255,255,255,0.08); --accent: #00e0b3; --text-muted: rgba(255,255,255,0.5); }
    .page-container { padding: 30px 20px; max-width: 1400px; margin: 0 auto; font-family: 'General Sans', sans-serif; color: #fff; }
    .page-title { font-size: 28px; font-weight: 600; margin-bottom: 25px; background: linear-gradient(144.5deg, #fff 28%, rgba(255,255,255,0.4) 115%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 25px; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: 500; }
    .glass-input { width: 100%; padding: 14px; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 12px; color: #fff; outline:none; box-sizing: border-box; font-family: 'General Sans', sans-serif;}
    .glass-input:focus { border-color: var(--accent); }
    select.glass-input option { background: #000; color: #fff; }
    .btn { padding: 14px; background: var(--accent); color: #000; font-weight: 600; border-radius: 12px; border: none; cursor: pointer; transition: 0.3s; display: inline-block; width: 100%; text-align: center;}
    .btn:hover { background: #00c79e; }
    .msg-box { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
    .msg-box.success { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .msg-box.error { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
    .web3-table { width: 100%; border-collapse: collapse; }
    .web3-table th { text-align: left; padding: 15px; font-size: 11px; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--glass-border); }
    .web3-table td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 14px; }
    .btn-sm { padding: 6px 12px; border-radius: 8px; font-size: 12px; border: none; cursor: pointer; color: #fff; background: rgba(255,255,255,0.1); }
    .btn-sm.edit { color: var(--accent); background: rgba(0,224,179,0.1); border: 1px solid rgba(0,224,179,0.2); }
    .btn-sm.delete { color: #ef4444; background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); }
    .checkbox-wrap { display: flex; align-items: center; gap: 10px; height: 100%; padding-top: 15px;}
    @media (max-width: 768px) { .web3-table thead { display: none; } .web3-table tr { display: block; border-bottom: 1px solid var(--glass-border); padding: 15px; margin-bottom: 15px; background: rgba(255,255,255,0.02); border-radius: 16px; } .web3-table td { display: flex; justify-content: space-between; padding: 10px 0; border: none; } .web3-table td::before { content: attr(data-label); color: var(--text-muted); font-size: 11px; text-transform: uppercase; } }
</style>

<div class="page-container">
    <h2 class="page-title"><i class="fas fa-gamepad"></i> Adexium/Kombat Tasks</h2>
    <?= $message ?>

    <div class="glass-card" id="form-container">
        <h3 id="form-title" style="margin-bottom: 20px; font-size: 18px;">Add New Task</h3>
        <form action="" method="POST" id="task-form">
            <input type="hidden" name="task_id" id="task-id" value="">
            <div class="form-grid">
                <div class="form-group"><label>Task Name</label><input type="text" name="task_name" id="task_name" class="glass-input" required></div>
                <div class="form-group"><label>Reward (SHIB)</label><input type="number" step="0.01" name="reward_amount" id="reward_amount" class="glass-input" required></div>
                <div class="form-group"><label>Points Cost</label><input type="number" name="points_cost" id="points_cost" class="glass-input" required></div>
                <div class="form-group"><label>Target URL</label><input type="url" name="redirect_url" id="redirect_url" class="glass-input" required></div>
                <div class="form-group"><label>Time (Seconds)</label><input type="number" name="required_time" id="required_time" class="glass-input" required></div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="task_type" id="task_type" class="glass-input" required>
                        <option value="youtube">YouTube</option><option value="twitter">X/Twitter</option><option value="telegram">Telegram</option><option value="visit">Website Visit</option>
                    </select>
                </div>
                <div class="form-group checkbox-wrap">
                    <input type="checkbox" name="is_active" id="is_active_checkbox" checked style="width: 20px; height: 20px; accent-color: var(--accent);">
                    <label style="margin:0; font-size: 14px; text-transform:none;">Is Active</label>
                </div>
            </div>
            <div style="margin-top: 20px;">
                <button type="submit" name="add_task" id="submit-button" class="btn">Deploy Task</button>
            </div>
        </form>
    </div>

    <div class="glass-card" style="padding: 0;">
        <div style="padding: 20px; border-bottom: 1px solid var(--glass-border);"><h3 style="margin: 0; font-size: 16px;">Task Registry</h3></div>
        <div style="padding: 20px; overflow-x: auto;">
            <table class="web3-table">
                <thead><tr><th>Name</th><th>Reward</th><th>Cost</th><th>Time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if($tasks->num_rows > 0): while($row = $tasks->fetch_assoc()): ?>
                    <tr data-task-id="<?= $row['id'] ?>" data-task-name="<?= htmlspecialchars($row['task_name']) ?>" data-reward-amount="<?= $row['reward_amount'] ?>" data-points-cost="<?= $row['points_cost'] ?>" data-redirect-url="<?= htmlspecialchars($row['redirect_url']) ?>" data-required-time="<?= $row['required_time'] ?>" data-task-type="<?= $row['task_type'] ?>" data-is-active="<?= $row['is_active'] ?>">
                        <td data-label="Name"><?= htmlspecialchars($row['task_name']) ?></td>
                        <td data-label="Reward" style="color:var(--accent);"><?= number_format($row['reward_amount'],2) ?></td>
                        <td data-label="Cost"><?= $row['points_cost'] ?></td>
                        <td data-label="Time"><?= $row['required_time'] ?>s</td>
                        <td data-label="Type"><span style="background:rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 6px; font-size:11px;"><?= ucfirst($row['task_type']) ?></span></td>
                        <td data-label="Status">
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="task_id" value="<?= $row['id'] ?>"><input type="hidden" name="new_status" value="<?= $row['is_active'] ? 0 : 1 ?>">
                                <button type="submit" name="toggle_status" class="btn-sm <?= $row['is_active'] ? 'edit' : '' ?>"><?= $row['is_active'] ? 'Active' : 'Inactive' ?></button>
                            </form>
                        </td>
                        <td data-label="Actions">
                            <button type="button" class="btn-sm edit edit-btn"><i class="fas fa-edit"></i></button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Purge task?');">
                                <input type="hidden" name="task_id" value="<?= $row['id'] ?>"><button type="submit" name="delete_task" class="btn-sm delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="7" style="text-align:center; padding: 30px; color: var(--text-muted);">No tasks found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const row = e.target.closest('tr');
            document.getElementById('form-title').textContent = 'Edit Task';
            document.getElementById('submit-button').textContent = 'Update Task';
            document.getElementById('submit-button').name = 'edit_task';
            document.getElementById('task-id').value = row.dataset.taskId;
            document.getElementById('task_name').value = row.dataset.taskName;
            document.getElementById('reward_amount').value = row.dataset.rewardAmount;
            document.getElementById('points_cost').value = row.dataset.pointsCost;
            document.getElementById('redirect_url').value = row.dataset.redirectUrl;
            document.getElementById('required_time').value = row.dataset.requiredTime;
            document.getElementById('task_type').value = row.dataset.taskType;
            document.getElementById('is_active_checkbox').checked = row.dataset.isActive === '1';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
</script>
<?php require_once 'includes/footer.php'; ?>