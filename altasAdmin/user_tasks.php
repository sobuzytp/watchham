<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'includes/header.php';
require_once '../config.php';
$conn = $conn_header;
if (!$conn) { die("Fatal Error: Database connection object not found."); }

$message = '';
$action_feedback = '';

function sendTelegramMessage($chat_id, $message, $bot_token) {
    if (empty($bot_token) || empty($chat_id)) return;
    $url = "https://api.telegram.org/bot" . $bot_token . "/sendMessage";
    $data = ['chat_id' => $chat_id, 'text' => $message, 'parse_mode' => 'HTML'];
    $options = ['http' => ['header'  => "Content-type: application/x-www-form-urlencoded\r\n", 'method'  => 'POST', 'content' => http_build_query($data), 'ignore_errors' => true]];
    $context  = stream_context_create($options);
    @file_get_contents($url, false, $context);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submission_id']) && isset($_POST['action'])) {
    $submission_id = (int)$_POST['submission_id'];
    $action = $_POST['action'];
    $admin_comment = isset($_POST['admin_comment']) ? trim($_POST['admin_comment']) : '';

    $stmt = $conn->prepare("SELECT user_id, task_id FROM user_task_submissions WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $submission_id);
    $stmt->execute();
    $sub_result = $stmt->get_result();

    if ($sub_result->num_rows > 0) {
        $submission = $sub_result->fetch_assoc();
        $user_id = $submission['user_id'];
        $task_id = $submission['task_id'];

        $stmt = $conn->prepare("SELECT title, reward_amount FROM tasks WHERE id = ?");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $task = $stmt->get_result()->fetch_assoc();
        
        if ($task) {
            $reward = $task['reward_amount'];
            $task_title = $task['title'];
            $new_status = ($action === 'approve') ? 'approved' : 'rejected';

            $update_stmt = $conn->prepare("UPDATE user_task_submissions SET status = ?, admin_comment = ? WHERE id = ?");
            $update_stmt->bind_param("ssi", $new_status, $admin_comment, $submission_id);
            
            if ($update_stmt->execute()) {
                if ($new_status === 'approved') {
                    $action_feedback = 'approved';
                    $conn->prepare("UPDATE users SET total_balance = total_balance + ? WHERE chat_id = ?")->execute([$reward, $user_id]);
                    $conn->prepare("INSERT INTO completed_tasks (user_id, task_id) VALUES (?, ?)")->execute([$user_id, $task_id]);
                    $tg_msg = "✅ <b>Task Approved!</b>\n\nTask: {$task_title}\nReward: +{$reward} SHIB added to your balance.";
                } else {
                    $action_feedback = 'rejected';
                    $tg_msg = "❌ <b>Task Rejected</b>\n\nTask: {$task_title}\nReason: " . ($admin_comment ?: "Submission did not meet requirements.");
                }
                if (defined('BOT_TOKEN')) { sendTelegramMessage($user_id, $tg_msg, BOT_TOKEN); }
                $message = "<div class='msg-box success'>Submission #{$submission_id} has been {$new_status}.</div>";
            } else {
                $message = "<div class='msg-box error'>Database error during update.</div>";
            }
        }
    } else {
        $message = "<div class='msg-box error'>Submission not found or already processed.</div>";
    }
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
$where_clause = "";
if ($status_filter !== 'all') {
    $where_clause = "WHERE s.status = '" . $conn->real_escape_string($status_filter) . "'";
}

$query = "SELECT s.*, t.title as task_title, t.reward_amount, u.first_name, u.username 
          FROM user_task_submissions s 
          JOIN tasks t ON s.task_id = t.id 
          JOIN users u ON s.user_id = u.chat_id 
          $where_clause 
          ORDER BY s.submitted_at ASC";
$submissions = $conn->query($query);
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root { --glass-bg: rgba(255,255,255,0.03); --glass-border: rgba(255,255,255,0.08); --accent: #00e0b3; --text-muted: rgba(255,255,255,0.5); }
    .page-container { padding: 30px 20px; max-width: 1400px; margin: 0 auto; font-family: 'General Sans', sans-serif; color: #fff; }
    .page-title { font-size: 28px; font-weight: 600; margin-bottom: 25px; background: linear-gradient(144.5deg, #fff 28%, rgba(255,255,255,0.4) 115%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    .web3-tabs { display: flex; gap: 10px; margin-bottom: 25px; flex-wrap: wrap; }
    .tab-btn { padding: 10px 20px; border-radius: 50px; background: rgba(255,255,255,0.05); color: #fff; text-decoration: none; font-size: 13px; font-weight: 600; transition: 0.3s; border: 1px solid transparent; }
    .tab-btn:hover { background: rgba(255,255,255,0.1); }
    .tab-btn.active { background: rgba(0,224,179,0.1); color: var(--accent); border-color: rgba(0,224,179,0.2); }
    
    .task-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 20px; padding: 20px; position: relative; display: flex; flex-direction: column; }
    .user-info { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; border-bottom: 1px solid var(--glass-border); padding-bottom: 15px; }
    .avatar { width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-weight: bold; color: var(--accent); }
    .task-title { font-size: 16px; font-weight: 600; margin: 0 0 5px 0; color: #fff; }
    .reward-badge { display: inline-block; background: rgba(0,224,179,0.1); color: var(--accent); padding: 4px 8px; border-radius: 8px; font-size: 12px; font-weight: 600; margin-bottom: 15px; }
    .proof-viewer { display: block; text-align: center; background: rgba(255,255,255,0.05); padding: 15px; border-radius: 12px; border: 1px dashed var(--glass-border); color: #fff; text-decoration: none; transition: 0.3s; margin-bottom: 15px; }
    .proof-viewer:hover { background: rgba(255,255,255,0.1); border-color: var(--accent); color: var(--accent); }
    
    .action-group { display: flex; gap: 10px; margin-top: auto; }
    .btn { flex: 1; padding: 10px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 5px; }
    .btn-approve { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .btn-approve:hover { background: var(--accent); color: #000; }
    .btn-reject { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
    .btn-reject:hover { background: #ef4444; color: #fff; }
    
    .glass-input { width: 100%; padding: 10px 15px; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 10px; color: #fff; outline:none; margin-bottom: 10px; font-size: 13px; box-sizing: border-box;}
    .glass-input:focus { border-color: var(--accent); }
    
    .msg-box { padding: 15px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; }
    .msg-box.success { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .msg-box.error { background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); }
    
    /* Modal */
    .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); backdrop-filter: blur(10px); z-index: 9999; align-items: center; justify-content: center; padding: 20px; }
    .modal-content { max-width: 90%; max-height: 90vh; border-radius: 16px; border: 1px solid var(--glass-border); box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
    .close-modal { position: absolute; top: 20px; right: 20px; font-size: 30px; color: #fff; cursor: pointer; background: rgba(0,0,0,0.5); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.2); }
</style>

<div class="page-container">
    <h2 class="page-title"><i class="fas fa-tasks"></i> User Submissions</h2>
    
    <div class="web3-tabs">
        <a href="user_tasks.php?status=pending" class="tab-btn <?= $status_filter === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="user_tasks.php?status=approved" class="tab-btn <?= $status_filter === 'approved' ? 'active' : '' ?>">Approved</a>
        <a href="user_tasks.php?status=rejected" class="tab-btn <?= $status_filter === 'rejected' ? 'active' : '' ?>">Rejected</a>
        <a href="user_tasks.php?status=all" class="tab-btn <?= $status_filter === 'all' ? 'active' : '' ?>">All Submissions</a>
    </div>

    <?= $message ?>

    <?php if ($submissions && $submissions->num_rows > 0): ?>
        <div class="task-grid">
            <?php while ($sub = $submissions->fetch_assoc()): ?>
            <div class="glass-card">
                <div class="user-info">
                    <div class="avatar"><?= strtoupper(substr($sub['first_name'], 0, 1)) ?></div>
                    <div>
                        <div style="font-weight: 600; font-size: 14px;"><?= htmlspecialchars($sub['first_name']) ?></div>
                        <div style="color: var(--text-muted); font-size: 12px;">@<?= htmlspecialchars($sub['username'] ?? 'unknown') ?> • ID: <?= $sub['user_id'] ?></div>
                    </div>
                </div>
                
                <h4 class="task-title"><?= htmlspecialchars($sub['task_title']) ?></h4>
                <div class="reward-badge">+<?= number_format($sub['reward_amount'], 2) ?> SHIB</div>
                
                <?php if (!empty($sub['proof_url'])): ?>
                    <a href="#" class="proof-viewer" data-src="<?= htmlspecialchars($sub['proof_url']) ?>"><i class="fas fa-image"></i> View Screenshot Proof</a>
                <?php else: ?>
                    <div style="color:var(--text-muted); font-size:12px; margin-bottom:15px;"><i class="fas fa-info-circle"></i> No screenshot provided</div>
                <?php endif; ?>
                
                <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 15px;">Submitted: <?= date('d M Y, h:i A', strtotime($sub['submitted_at'])) ?></div>

                <?php if ($sub['status'] === 'pending'): ?>
                    <form method="POST" style="margin-top: auto;">
                        <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                        <input type="text" name="admin_comment" class="glass-input" placeholder="Admin comment (optional)...">
                        <div class="action-group">
                            <button type="submit" name="action" value="approve" class="btn btn-approve"><i class="fas fa-check"></i> Approve</button>
                            <button type="submit" name="action" value="reject" class="btn btn-reject"><i class="fas fa-times"></i> Reject</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="margin-top: auto; padding: 10px; text-align: center; border-radius: 12px; font-weight: 600; text-transform: uppercase; font-size: 12px; <?= $sub['status'] === 'approved' ? 'background: rgba(0,224,179,0.1); color: var(--accent);' : 'background: rgba(239,68,68,0.1); color: #ef4444;' ?>">
                        <?= $sub['status'] ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 50px; color: var(--text-muted); background: var(--glass-bg); border-radius: 20px; border: 1px solid var(--glass-border);">
            <i class="fas fa-inbox" style="font-size: 40px; margin-bottom: 15px; opacity: 0.5;"></i><br>
            No <?= htmlspecialchars($status_filter) ?> submissions found.
        </div>
    <?php endif; ?>
</div>

<div id="screenshotModal" class="modal">
    <span class="close-modal">&times;</span>
    <img class="modal-content" id="modalImage">
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('screenshotModal');
    const modalImg = document.getElementById('modalImage');
    const closeModal = document.querySelector('.close-modal');

    document.querySelectorAll('.proof-viewer').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            modal.style.display = 'flex';
            modalImg.src = this.getAttribute('data-src');
        });
    });

    closeModal.onclick = () => modal.style.display = 'none';
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });
});
</script>
<?php require_once 'includes/footer.php'; ?>