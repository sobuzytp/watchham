<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

// Check if table exists, if not create it
if ($conn->query("SHOW TABLES LIKE 'notices'")->num_rows == 0) {
    $conn->query("CREATE TABLE `notices` (`id` int(11) NOT NULL AUTO_INCREMENT, `notice_title` varchar(255) NOT NULL, `notice_body` text NOT NULL, `created_at` timestamp NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`))");
}

 $message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty(trim($_POST['notice_title'])) && !empty(trim($_POST['notice_body']))) {
        $title = trim($_POST['notice_title']); 
        $body = trim($_POST['notice_body']); 
        $id = isset($_POST['notice_id']) ? intval($_POST['notice_id']) : null;
        
        if ($id) {
            $stmt = $conn->prepare("UPDATE notices SET notice_title = ?, notice_body = ? WHERE id = ?"); 
            $stmt->bind_param("ssi", $title, $body, $id);
            $message = $stmt->execute() ? "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Notice updated successfully.</div>" : "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> Failed to update.</div>";
        } else {
            $stmt = $conn->prepare("INSERT INTO notices (notice_title, notice_body) VALUES (?, ?)"); 
            $stmt->bind_param("ss", $title, $body);
            $message = $stmt->execute() ? "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Notice added successfully.</div>" : "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> Failed to add.</div>";
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?"); 
    $stmt->bind_param("i", $_GET['id']); 
    $stmt->execute();
    header("Location: notice.php"); 
    exit();
}

 $edit_notice = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM notices WHERE id = ?"); 
    $stmt->bind_param("i", $_GET['id']); 
    $stmt->execute(); 
    $edit_notice = $stmt->get_result()->fetch_assoc();
}

 $notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette (Slate) --- */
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
        --warning: #f59e0b;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .notice-page-container {
        padding: 20px;
        max-width: 900px;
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
    .alert-danger { background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.2); }

    /* Main Form Card */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .panel-header {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin-bottom: 24px;
        border-bottom: 1px solid var(--border);
        padding-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .panel-header i { color: var(--primary); }

    /* Form Elements */
    .form-group { margin-bottom: 20px; }

    .form-label {
        display: block;
        margin-bottom: 10px;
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
        padding: 14px 16px;
        border-radius: 8px;
        font-family: inherit;
        font-size: 15px;
        outline: none;
        transition: 0.2s;
    }
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }
    textarea.form-control { min-height: 120px; resize: vertical; }

    /* Buttons */
    .btn-submit {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 14px 24px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .btn-submit:hover { background: var(--primary-hover); transform: translateY(-1px); }

    .btn-outline {
        background: transparent;
        border: 1px solid var(--border);
        color: var(--text-muted);
        padding: 14px 24px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .btn-outline:hover {
        border-color: var(--danger);
        color: var(--danger);
    }

    /* List Items */
    .list-section-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .notice-item-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 15px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        transition: 0.2s;
    }
    .notice-item-card:hover {
        border-color: var(--primary);
        transform: translateX(5px);
    }

    .notice-content { flex: 1; }
    .notice-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-main);
        margin-bottom: 8px;
    }
    .notice-body {
        font-size: 14px;
        color: var(--text-muted);
        line-height: 1.5;
        white-space: pre-wrap;
    }
    .notice-meta {
        margin-top: 10px;
        font-size: 12px;
        color: var(--text-muted);
        opacity: 0.6;
    }

    .notice-actions {
        display: flex;
        gap: 10px;
        flex-shrink: 0;
    }
    .action-btn {
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: 0.2s;
    }
    .btn-edit {
        background: rgba(255,255,255,0.05);
        color: var(--text-main);
        border: 1px solid var(--border);
    }
    .btn-edit:hover { background: rgba(255,255,255,0.1); border-color: var(--text-muted); }

    .btn-delete {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger);
        border: 1px solid rgba(239, 68, 68, 0.2);
    }
    .btn-delete:hover { background: var(--danger); color: #fff; }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 10px; width: fit-content; }
        .notice-item-card { flex-direction: column; }
        .notice-actions { width: 100%; justify-content: flex-end; margin-top: 15px; }
    }
</style>

<div class="notice-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">System Notices</h1>
        </div>
    </div>

    <!-- Status Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- Form Card (Add/Edit) -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-edit"></i>
            <h3><?= $edit_notice ? 'Update Notice' : 'Create New Notice' ?></h3>
        </div>

        <form method="POST">
            <input type="hidden" name="notice_id" value="<?= $edit_notice['id'] ?? '' ?>">
            
            <div class="form-group">
                <label class="form-label">Notice Title</label>
                <input type="text" name="notice_title" class="form-control" value="<?= htmlspecialchars($edit_notice['notice_title'] ?? '') ?>" placeholder="Enter notice title..." required>
            </div>

            <div class="form-group">
                <label class="form-label">Notice Content</label>
                <textarea name="notice_body" class="form-control" placeholder="Write your notice details here..." required><?= htmlspecialchars($edit_notice['notice_body'] ?? '') ?></textarea>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> <?= $edit_notice ? 'Update Notice' : 'Publish Notice' ?>
                </button>
                <?php if($edit_notice): ?>
                    <a href="notice.php" class="btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- List Section -->
    <?php if (!empty($notices)): ?>
    <div class="list-section-title">
        <i class="fas fa-list-ul" style="color: var(--text-muted);"></i> Active Notices
    </div>
    
    <?php foreach($notices as $n): ?>
    <div class="notice-item-card">
        <div class="notice-content">
            <div class="notice-title"><?= htmlspecialchars($n['notice_title']) ?></div>
            <div class="notice-body"><?= nl2br(htmlspecialchars($n['notice_body'])) ?></div>
            <div class="notice-meta">
                <i class="far fa-clock"></i> <?= date('M d, Y - h:i A', strtotime($n['created_at'])) ?>
            </div>
        </div>
        <div class="notice-actions">
            <a href="notice.php?action=edit&id=<?= $n['id'] ?>" class="action-btn btn-edit">
                <i class="fas fa-pen"></i> Edit
            </a>
            <a href="notice.php?action=delete&id=<?= $n['id'] ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure you want to delete this notice?');">
                <i class="fas fa-trash"></i> Delete
            </a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align: center; color: var(--text-muted); padding: 40px; border: 1px dashed var(--border); border-radius: 12px;">
            <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px; display:block;"></i>
            No notices found.
        </div>
    <?php endif; ?>

</div>
<?php require_once 'includes/footer.php'; ?>