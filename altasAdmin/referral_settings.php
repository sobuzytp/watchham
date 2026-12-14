<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

 $message = '';

// --- Auto-Create Tables if not exists ---
 $checkTable1 = $conn->query("SHOW TABLES LIKE 'refer_commission'");
if ($checkTable1->num_rows == 0) {
    $conn->query("CREATE TABLE `refer_commission` (`id` INT(11) NOT NULL AUTO_INCREMENT, `commission_rate` DECIMAL(10,2) NOT NULL DEFAULT '10.00', PRIMARY KEY (`id`))");
    $conn->query("INSERT INTO `refer_commission` (`commission_rate`) VALUES ('10.00')");
}
 $checkTable2 = $conn->query("SHOW TABLES LIKE 'per_referral_bonus'");
if ($checkTable2->num_rows == 0) {
    $conn->query("CREATE TABLE `per_referral_bonus` (`id` INT(11) NOT NULL AUTO_INCREMENT, `bonus_amount` DECIMAL(10,2) NOT NULL DEFAULT '0.10', PRIMARY KEY (`id`))");
    $conn->query("INSERT INTO `per_referral_bonus` (`bonus_amount`) VALUES ('0.10')");
}

// --- Handle POST Requests ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Update Commission Rate
    if (isset($_POST['commission_rate'])) {
        $new_rate = floatval($_POST['commission_rate']);
        if ($new_rate !== false && $new_rate >= 0) {
            $stmt = $conn->prepare("UPDATE refer_commission SET commission_rate = ? LIMIT 1");
            $stmt->bind_param("d", $new_rate);
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Commission rate updated successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> Error updating commission rate.</div>";
            }
            $stmt->close();
        }
    }

    // Update Referral Bonus
    if (isset($_POST['per_referral_bonus_amount'])) {
        $new_bonus = floatval($_POST['per_referral_bonus_amount']);
        if ($new_bonus !== false && $new_bonus >= 0) {
            $stmt = $conn->prepare("UPDATE per_referral_bonus SET bonus_amount = ? LIMIT 1");
            $stmt->bind_param("d", $new_bonus);
            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Referral bonus updated successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-circle'></i> Error updating referral bonus.</div>";
            }
            $stmt->close();
        }
    }
}

// --- Fetch Current Values ---
 $current_rate = 10.00;
 $res1 = $conn->query("SELECT commission_rate FROM refer_commission LIMIT 1");
if ($res1 && $row = $res1->fetch_assoc()) { 
    $current_rate = $row['commission_rate']; 
}

 $current_bonus = 0.10;
 $res2 = $conn->query("SELECT bonus_amount FROM per_referral_bonus LIMIT 1");
if ($res2 && $row = $res2->fetch_assoc()) { 
    $current_bonus = $row['bonus_amount']; 
}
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

    .referral-container {
        padding: 20px;
        max-width: 1000px;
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

    /* Cards & Grid */
    .settings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 24px;
    }

    .card-panel {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 24px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
    }

    .panel-header {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-main);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .panel-header i { color: var(--primary); }
    
    /* Form Elements */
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
        font-size: 15px;
        outline: none;
        transition: 0.2s;
    }

    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }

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
        text-decoration: none;
    }

    .btn-submit:hover {
        background: var(--primary-hover);
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header { flex-direction: column; align-items: flex-start; }
        .btn-back { margin-bottom: 15px; margin-right: 0; }
        .settings-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="referral-container">
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Referral Settings</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- Settings Grid -->
    <div class="settings-grid">
        
        <!-- Card 1: Commission Rate -->
        <div class="card-panel">
            <div class="panel-header">
                <i class="fas fa-percent"></i>
                <h3>Commission Rate</h3>
            </div>
            <form action="referral_settings.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Commission Percentage (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="commission_rate" class="form-control" value="<?= htmlspecialchars($current_rate) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">User will get this % of referral earnings.</label>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save Commission
                </button>
            </form>
        </div>

        <!-- Card 2: Referral Bonus -->
        <div class="card-panel">
            <div class="panel-header">
                <i class="fas fa-gift"></i>
                <h3>Referral Bonus</h3>
            </div>
            <form action="referral_settings.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Bonus Amount (Currency)</label>
                    <input type="number" step="0.01" min="0" name="per_referral_bonus_amount" class="form-control" value="<?= htmlspecialchars($current_bonus) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Bonus given per referral.</label>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save Bonus
                </button>
            </form>
        </div>

    </div>

</div>

<?php require_once 'includes/footer.php'; ?>