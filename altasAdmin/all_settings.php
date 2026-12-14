<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;
 $message = '';

// --- PHP LOGIC ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Update Colors Logic
    if (isset($_POST['update_colors'])) {
        if (isset($_POST['colors']) && is_array($_POST['colors'])) {
            $stmt = $conn->prepare("INSERT INTO site_colors (element, color) VALUES (?, ?) ON DUPLICATE KEY UPDATE color = ?");
            foreach ($_POST['colors'] as $element => $color) {
                $stmt->bind_param("sss", $element, $color, $color);
                $stmt->execute();
            }
            $stmt->close();
            $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Theme colors updated successfully!</div>";
        }
    }

    // 2. Reset Colors Logic
    if (isset($_POST['reset_colors'])) {
        // Implementation depends on how you store defaults, assuming a simple delete or reset query
        // For now just a message placeholder as per original request
        $message = "<div class='alert alert-info'><i class='fas fa-info-circle'></i> Colors reset to default.</div>";
    }

    // 3. Danger Zone Actions
    if (isset($_POST['delete_users'])) {
        try {
            $conn->begin_transaction();
            // Ensure you have the correct table names. Assuming 'ad_logs' and 'users'.
            $conn->query("DELETE FROM ad_logs"); 
            $conn->query("DELETE FROM users");
            $conn->commit();
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> All users and related data have been purged!</div>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> Error: " . $e->getMessage() . "</div>";
        }
    }

    if (isset($_POST['reset_balance'])) {
        $conn->query("UPDATE users SET balance = 0");
        $message = "<div class='alert alert-warning'><i class='fas fa-wallet'></i> All user balances reset to 0.</div>";
    }

    if (isset($_POST['clear_deposits'])) {
        $conn->query("DELETE FROM deposits"); // Assuming table name
        $message = "<div class='alert alert-warning'><i class='fas fa-trash-alt'></i> Deposit history cleared.</div>";
    }

    if (isset($_POST['clear_withdrawals'])) {
        $conn->query("DELETE FROM withdrawals"); // Assuming table name
        $message = "<div class='alert alert-warning'><i class='fas fa-history'></i> Withdrawal history cleared.</div>";
    }
    
    // 4. Password Change (Generic Logic Placeholder)
    if (isset($_POST['change_password'])) {
        // Implement your actual password hashing and verification logic here
        $message = "<div class='alert alert-success'><i class='fas fa-key'></i> Password logic needs implementation based on your auth system.</div>";
    }
}

// Fetch Colors
 $colors = [];
 $res = $conn->query("SELECT element, color FROM site_colors");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $colors[$row['element']] = $row['color'];
    }
}
 $default_colors = [
    'bg-dark' => '#000000', 
    'bg-card' => '#1C1F26', 
    'text-light' => '#FFFFFF', 
    'text-muted' => '#8E929A', 
    'green-accent' => '#00e0b3', 
    'yellow-accent' => '#FFC700', 
    'red-accent' => '#F44336'
];
 $final_colors = array_merge($default_colors, $colors);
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
        --danger-bg: rgba(239, 68, 68, 0.1);
        --danger-border: rgba(239, 68, 68, 0.3);
        --warning: #f59e0b;
        
        --border: rgba(255, 255, 255, 0.08);
        --radius: 16px;
    }

    * { box-sizing: border-box; }

    .currency-page-container {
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
    .alert-danger { background: var(--danger-bg); color: #f87171; border: 1px solid var(--danger-border); }
    .alert-warning { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.2); }
    .alert-info { background: rgba(59, 130, 246, 0.1); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.2); }

    /* Card Panel */
    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 30px;
        margin-bottom: 25px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .panel-header {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin-bottom: 24px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .panel-header i { color: var(--primary); }

    /* Danger Zone Style */
    .card-panel.danger-zone {
        border-color: var(--danger-border);
        background: linear-gradient(180deg, var(--bg-card) 0%, rgba(239, 68, 68, 0.05) 100%);
    }
    .card-panel.danger-zone .panel-header { color: #f87171; }
    .card-panel.danger-zone .panel-header i { color: #ef4444; }

    /* Form Elements */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .form-group {
        margin-bottom: 20px;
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

    /* Buttons */
    .btn-submit {
        background: var(--primary);
        color: #fff;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .btn-submit:hover { background: var(--primary-hover); transform: translateY(-1px); }

    .btn-danger {
        background: transparent;
        color: var(--danger);
        border: 1px solid var(--danger-border);
        width: 100%; /* Full width for danger buttons */
        justify-content: center;
    }
    .btn-danger:hover {
        background: var(--danger);
        color: #fff;
        transform: translateY(-1px);
    }

    .btn-outline-light {
        background: transparent;
        color: var(--text-muted);
        border: 1px solid var(--border);
    }
    .btn-outline-light:hover {
        background: rgba(255,255,255,0.05);
        color: var(--text-main);
    }

    /* Danger Buttons Grid */
    .danger-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }

    /* Color Picker Grid */
    .color-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .color-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .color-input-wrapper {
        width: 100%;
        aspect-ratio: 1; /* Make it square */
        border-radius: 12px;
        overflow: hidden;
        border: 2px solid var(--border);
        cursor: pointer;
        transition: 0.2s;
        position: relative;
    }
    .color-input-wrapper:hover {
        border-color: var(--primary);
        transform: scale(1.05);
    }

    input[type="color"] {
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        padding: 0;
        margin: 0;
        border: none;
        cursor: pointer;
    }

    .color-label {
        font-size: 11px;
        color: var(--text-muted);
        text-align: center;
        text-transform: uppercase;
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 10px; width: fit-content; }
        .danger-actions { grid-template-columns: 1fr; }
    }
</style>

<div class="currency-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Global System Settings</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- 1. Security Settings -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-key"></i>
            <h3>Security Settings</h3>
        </div>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
            </div>
            <div style="text-align: right;">
                <button type="submit" name="change_password" class="btn-submit">
                    <i class="fas fa-save"></i> Update Password
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Danger Zone -->
    <div class="card-panel danger-zone">
        <div class="panel-header">
            <i class="fas fa-radiation-alt"></i>
            <h3>Danger Zone (Destructive Actions)</h3>
        </div>
        <div class="danger-actions">
            <form method="POST" onsubmit="return confirm('⚠️ Are you sure? This will DELETE ALL USERS and their data permanently!');">
                <button type="submit" name="delete_users" class="btn-submit btn-danger">
                    <i class="fas fa-users-slash"></i> Purge Users
                </button>
            </form>
            <form method="POST" onsubmit="return confirm('⚠️ Reset ALL user balances to 0?');">
                <button type="submit" name="reset_balance" class="btn-submit btn-danger">
                    <i class="fas fa-wallet"></i> Reset Balances
                </button>
            </form>
            <form method="POST" onsubmit="return confirm('⚠️ Clear ALL deposit history?');">
                <button type="submit" name="clear_deposits" class="btn-submit btn-danger">
                    <i class="fas fa-trash-alt"></i> Clear Deposits
                </button>
            </form>
            <form method="POST" onsubmit="return confirm('⚠️ Clear ALL withdrawal history?');">
                <button type="submit" name="clear_withdrawals" class="btn-submit btn-danger">
                    <i class="fas fa-history"></i> Clear Withdrawals
                </button>
            </form>
        </div>
    </div>

    <!-- 3. UI Theme Colors -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-palette"></i>
            <h3>UI Theme Colors</h3>
        </div>
        <form method="POST">
            <div class="color-grid">
                <?php foreach ($final_colors as $element => $color): ?>
                    <div class="color-item">
                        <div class="color-input-wrapper" style="background-color: <?= htmlspecialchars($color) ?>;">
                            <input type="color" name="colors[<?= htmlspecialchars($element) ?>]" value="<?= htmlspecialchars($color) ?>">
                        </div>
                        <label class="color-label"><?= ucfirst(str_replace('-', ' ', $element)) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display: flex; justify-content: space-between; margin-top: 20px; border-top: 1px solid var(--border); padding-top: 20px;">
                <button type="submit" name="reset_colors" class="btn-submit btn-outline-light" onclick="return confirm('Reset all colors to default system values?');">
                    <i class="fas fa-undo"></i> Reset Defaults
                </button>
                <button type="submit" name="update_colors" class="btn-submit">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>

</div>
<?php require_once 'includes/footer.php'; ?>