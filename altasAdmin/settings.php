<?php
session_start();
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;
 $message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM admins WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if (password_verify($current_password, $admin['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
                $update_stmt->bind_param('si', $new_hashed_password, $_SESSION['admin_id']);
                $update_stmt->execute();
                $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Password updated successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> New password must be at least 6 characters long.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> New passwords do not match.</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> Incorrect current password.</div>";
    }
}
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette (Slate) --- */
        --bg-body: #0f172a;       /* Slate 900 */
        --bg-card: #1e293b;       /* Slate 800 */
        --bg-input: #0f172a;       /* Input BG matches Body */
        --text-main: #f1f5f9;
        --text-muted: #94a3b8;
        
        --primary: #6366f1;       /* Indigo */
        --primary-hover: #4f46e5;
        --primary-glow: rgba(99, 102, 241, 0.15);
        
        --success: #10b981;
        --danger: #ef4444;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .settings-page-container {
        padding: 20px;
        max-width: 600px; /* Narrower for a simple form */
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

    /* Card Panel */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 30px;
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

    /* Submit Button */
    .btn-submit {
        width: 100%;
        padding: 16px;
        background: var(--primary);
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-top: 10px;
    }
    .btn-submit:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 10px; width: fit-content; }
        .card-panel { padding: 20px; }
    }
</style>

<div class="settings-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Security Settings</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if (!empty($message)) echo $message; ?>

    <!-- Form Card -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-shield-alt"></i>
            <h3>Change Password</h3>
        </div>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
            </div>
            
            <button type="submit" class="btn-submit">
                <i class="fas fa-key"></i> Update Security Key
            </button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>