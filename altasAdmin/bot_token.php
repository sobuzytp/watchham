<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;
 $tableName = 'shakilbot_settings';
 $message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bot_token'], $_POST['web_app_url'])) {
        $settings_to_update = ['bot_token' => trim($_POST['bot_token']), 'web_app_url' => trim($_POST['web_app_url'])];
        $stmt = $conn->prepare("UPDATE `$tableName` SET setting_value = ? WHERE setting_key = ?");
        if ($stmt) {
            foreach ($settings_to_update as $key => $value) { $stmt->bind_param("ss", $value, $key); $stmt->execute(); }
            $stmt->close();
            $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> API Endpoints updated successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Error updating: " . $conn->error . "</div>";
        }
    }
}
 $current_settings = [];
 $res = $conn->query("SELECT setting_key, setting_value FROM `$tableName`");
if ($res) { while ($row = $res->fetch_assoc()) { $current_settings[$row['setting_key']] = $row['setting_value']; } }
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
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .currency-page-container {
        padding: 20px;
        max-width: 800px; /* Max width slightly reduced for vertical look */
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

    .panel-header i {
        color: var(--primary);
    }

    /* Form Grid (Changed to Vertical Stack) */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr; /* 1 Column means Vertical Stack */
        gap: 25px;
        margin-bottom: 30px;
    }

    /* Form Elements */
    .form-group {
        margin-bottom: 5px; /* Reduced since grid handles spacing */
    }

    .form-label {
        display: block;
        margin-bottom: 10px;
        color: var(--text-muted);
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Fixed Input Style (Full Width) */
    .form-control {
        width: 100%;
        background: var(--bg-input);
        border: 1px solid var(--border);
        color: #fff;
        padding: 14px 20px; /* Slightly wider padding for "longer" feel */
        border-radius: 8px;
        font-family: inherit;
        font-size: 15px;
        outline: none;
        transition: 0.2s;
        height: 52px; /* Fixed Height */
        line-height: normal;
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
    }

    .btn-submit:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3);
    }

    .btn-submit i { font-size: 18px; }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 10px; width: fit-content; }
    }
</style>

<div class="currency-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <!-- Back Button -->
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">API Protocols</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- Form Card -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-microchip"></i>
            <h3>System Configuration</h3>
        </div>

        <form action="" method="POST">
            
            <div class="form-grid">
                <!-- Bot Token (Full Width) -->
                <div class="form-group">
                    <label class="form-label">Bot Token</label>
                    <input type="text" name="bot_token" class="form-control" value="<?= htmlspecialchars($current_settings['bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF..." required>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                        <i class="fab fa-telegram-plane"></i> Telegram Bot API Token.
                    </div>
                </div>

                <!-- Web App URL (Full Width) -->
                <div class="form-group">
                    <label class="form-label">Web App Base URL</label>
                    <input type="text" name="web_app_url" class="form-control" value="<?= htmlspecialchars($current_settings['web_app_url'] ?? '') ?>" placeholder="https://yourdomain.com/webapp" required>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                        <i class="fas fa-globe"></i> Web Application URL.
                    </div>
                </div>
            </div>

            <div style="margin-top: 10px; text-align: center;">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save Endpoints
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>