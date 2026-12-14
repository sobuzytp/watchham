<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit; }
require_once '../config.php';
 $conn = require_once '../db.php';

// Database Schema Ensure
 $conn->query("ALTER TABLE web_visits ADD COLUMN IF NOT EXISTS limit_count INT NOT NULL DEFAULT 1");
 $conn->query("ALTER TABLE web_visits ADD COLUMN IF NOT EXISTS total_limit INT NOT NULL DEFAULT 100");

// Add Task Logic
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_visit'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $url = $conn->real_escape_string($_POST['url']);
    $wait_time = intval($_POST['wait_time']);
    $reward = floatval($_POST['reward']);
    $limit_count = intval($_POST['limit_count']);
    $total_limit = intval($_POST['total_limit']);

    $conn->query("INSERT INTO web_visits (title, url, wait_time, reward, limit_count, total_limit) 
                  VALUES ('$title', '$url', $wait_time, $reward, $limit_count, $total_limit)");
    
    $_SESSION['msg'] = "Smart Link added successfully!";
    header("Location: webvisit_admin.php");
    exit;
}

// Delete Task Logic
if (isset($_GET['delete'])) {
    $conn->query("DELETE FROM web_visits WHERE id = ".intval($_GET['delete']));
    header("Location: webvisit_admin.php"); exit;
}

 $visits = $conn->query("SELECT v.*, (SELECT COUNT(*) FROM user_web_visits WHERE visit_id = v.id) as total_done FROM web_visits v ORDER BY id DESC");
?>

<?php include 'includes/header.php'; ?>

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

    .smartlink-container {
        padding: 20px;
        max-width: 1200px;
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
        border: 1px solid var(--border);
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

    /* Cards */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 24px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }
    
    .panel-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin: 0 0 20px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .panel-title i { color: var(--primary); }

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

    /* Buttons */
    .btn {
        padding: 14px 24px;
        border-radius: 8px;
        font-size: 15px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
    }
    .btn-primary {
        background: var(--primary);
        color: #fff;
        width: 100%;
    }
    .btn-primary:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3); }
    
    .btn-danger {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
        padding: 8px 12px;
        font-size: 13px;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    .btn-danger:hover { background: rgba(239, 68, 68, 0.2); border-color: #ef4444; }

    /* Table */
    .table-responsive {
        overflow-x: auto;
    }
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

    /* Progress Bar in Table */
    .progress-wrapper {
        width: 100px;
        height: 6px;
        background: rgba(255,255,255,0.1);
        border-radius: 4px;
        overflow: hidden;
        display: inline-block;
        vertical-align: middle;
        margin-left: 10px;
    }
    .progress-fill {
        height: 100%;
        background: var(--primary);
        border-radius: 4px;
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
            border: none;
            padding: 8px 0;
            text-align: right;
        }
        .custom-table td::before {
            content: attr(data-label);
            color: var(--text-muted);
            font-size: 12px;
            margin-right: 15px;
            font-weight: 600;
        }
        
        /* Stack actions vertically on mobile */
        .action-cell { flex-direction: column; width: 100%; margin-top: 10px; }
        .btn { width: 100%; }
    }
</style>

<div class="smartlink-container">
    
    <!-- Header -->
    <div class="page-header">
        <div class="header-left">
            <!-- Back Button -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Smart Link Manager</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if(isset($_SESSION['msg'])) { echo "<div class='alert alert-success'><i class='fas fa-check-circle'></i> ".htmlspecialchars($_SESSION['msg'])."</div>"; unset($_SESSION['msg']); } ?>

    <!-- Add Task Form -->
    <div class="card-panel">
        <h3 class="panel-title"><i class="fas fa-plus-circle"></i> Create New Task</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Task Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Daily Bonus" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Website URL</label>
                    <input type="url" name="url" class="form-control" placeholder="https://example.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Wait Time (Sec)</label>
                    <input type="number" name="wait_time" class="form-control" placeholder="10" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Reward Amount</label>
                    <input type="number" step="0.0001" name="reward" class="form-control" placeholder="0.50" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Personal Limit</label>
                    <input type="number" name="limit_count" class="form-control" value="1" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Global Limit</label>
                    <input type="number" name="total_limit" class="form-control" value="100" required>
                </div>
            </div>
            <button type="submit" name="add_visit" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Task
            </button>
        </form>
    </div>

    <!-- Task List -->
    <div class="card-panel">
        <h3 class="panel-title"><i class="fas fa-list-ul"></i> Active Tasks</h3>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Task Details</th>
                        <th>Personal Limit</th>
                        <th>Global Progress</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($visits && $visits->num_rows > 0): ?>
                        <?php while($r = $visits->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Task Details">
                                <div style="font-weight: 600; font-size: 15px;"><?= htmlspecialchars($r['title']) ?></div>
                                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                                    <i class="fas fa-clock"></i> <?= $r['wait_time'] ?>s wait / Reward: <?= $r['reward'] ?>
                                </div>
                            </td>
                            <td data-label="Personal Limit" style="color: var(--text-muted);">
                                <?= $r['limit_count'] ?> Times
                            </td>
                            <td data-label="Global Progress">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span><?= $r['total_done'] ?> / <?= $r['total_limit'] ?> users</span>
                                    <?php 
                                        $percent = $r['total_limit'] > 0 ? ($r['total_done'] / $r['total_limit']) * 100 : 0;
                                        $width = min($percent, 100);
                                    ?>
                                    <div class="progress-wrapper">
                                        <div class="progress-fill" style="width: <?= $width ?>%;"></div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Action" class="action-cell">
                                <a href="?delete=<?= $r['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete this task?');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding: 40px; color: var(--text-muted);">
                                No active smart links found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>