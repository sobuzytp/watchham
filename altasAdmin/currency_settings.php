<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

// =================================================================
// CURRENCY & LOCALE SETTINGS (Dark Slate Theme)
// =================================================================

 $conn->query("CREATE TABLE IF NOT EXISTS LN (id INT(11) AUTO_INCREMENT PRIMARY KEY, currency VARCHAR(10) NOT NULL DEFAULT 'BDT', language VARCHAR(10) NOT NULL DEFAULT 'bn')");
if ($conn->query("SELECT COUNT(*) FROM LN")->fetch_row()[0] == 0) { $conn->query("INSERT INTO LN (currency, language) VALUES ('BDT', 'bn')"); }

 $currency_symbol = 'BDT';
 $language_code = 'bn';
 $message = '';

// Fetch current settings
 $res = $conn->query("SELECT currency, language FROM LN WHERE id = 1");
if ($res && $row = $res->fetch_assoc()) {
    $currency_symbol = $row['currency'];
    $language_code = $row['language'];
}

 $languages = [
    'bn' => 'বাংলা (Bengali)',
    'en' => 'English',
    'ar' => 'العربية (Arabic)',
    'es' => 'Español (Spanish)',
    'fr' => 'Français (French)',
    'ru' => 'Русский (Russian)',
    'zh' => '中文',
    'ja' => '日本語 (Japanese)',
    'ko' => '한국어 (Korean)',
    'id' => 'Bahasa Indonesia'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ln'])) {
    $new_currency = $_POST['currency'] ?? 'BDT';
    $new_language = $_POST['language'] ?? 'bn';
    
    $stmt = $conn->prepare("UPDATE LN SET currency = ?, language = ? WHERE id = 1");
    $stmt->bind_param("ss", $new_currency, $new_language);
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Settings updated successfully.</div>";
        $currency_symbol = $new_currency;
        $language_code = $new_language;
    } else {
        $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Error updating settings.</div>";
    }
    $stmt->close();
}
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette (Matching Dashboard) --- */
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

    /* Form Grid (Desktop 2 columns) */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }

    /* Form Elements */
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

    /* Select Dropdown */
    .form-select {
        appearance: none;
        background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D22292.4%3E%3Cpath%20fill%3D%22%23%231f2937%20d%3D%22M287%2069.4a17.6%200%200-3.1%202.6-8.9%204.9-8.9z%22%2F%3E%3C%2Fsvg%3E%2Cpath%20fill%3D%23fff%22d%3D%2227.3%20d%3D0%3D0.3d7%20d.3d%3.7d.3%20d.9%3D5.8%202.6-2.2%201.1-1.6-1.6H29.4c-3.3%200-3.6%200-5.9%201.1-3.3-1.6-2.2%201.1-8.6-2.4-14.6-5.1-8.2%20h-1.3%20.6-4.3c-5.6-4.3c-1.6%200-8.6-4.3C4.7%200-1.9-1.9-3.3-1.6-2.2%203.1-8.6-2.4-14.6-1.3v-1.3zm0-1.5c1.6-0.9%200-2.8-1.6-2.6-0.6-1.6-2.2h14.7%202.6-4.3c-5.6-4.3-1.6-0.8%200-8.6-0.8-4.5-0.3c-3.6-1.6-2.2%208.8%201.9-1.9-3.3-1.6-2.2%203.1-2.6-1.2-8.2-1.2-8.2h-1.3c-1.2%202.9-5.6-4.3c-5.9-5.3c-1.6-5.9-3.3-3.6-2.9-1.9-3.3-1.6-3.6-1.9-3.3-3.6-0.2-2.1.7.7c-2.9-3.6-1.9-3.3-2.9-1.9-3.3-2.9zM0%201.9%201.9c3.3-3.3-3.6-2.9-1.9-3.3-2.9%203.3.7.3.7c2.9-3.6-3.3-3.7-2.9-1.9-1.9-3.3-1.6-2.4-14.6-2.4-14.7%201.1-1.4-1.4-1.6-1.6-1.6h-1.3c-1.2%201.3-3.3-2.1%200-2.8-1.6-2.6-0.6-1.6-2.2%203.1-8.6-2.4-14.6-1.3v-1.3z%22.2.6%201.3-8.7-3.6-1.9-1.9-3.3-2.9-1.9-3.3-3.3-3.6-1.9-3.3-3.6-0.2-2.1-1.7.7c-2.9-3.3-3.7-2.9-1.3c-2.9-3.3-1.6-3.6-0.2-2.1-1.9-2.3-3.3-0.3-1.1-0.8-202.6-1.9-1.9-3.3-1.6-2.2%203.1-2.6-1.2-8.2-1.2-8.2h-1.3c-1.2%201.3-5.6-4.3-2.9-1.9-3.3-2.9-1.3c-3.3-2.6-1.2-8.2-1.2-8.2h-1.3c-1.2%201.3-3.3-2.1%200-2.8-1.6-2.6-0.6-1.6-2.2%203.1-8.6-2.4-14.6-1.3v-1.3z");
        
        /* Dark dropdown arrow */
        background-position: right 16px center;
        background-size: 12px;
        padding-right: 24px;
        cursor: pointer;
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
        .form-grid { grid-template-columns: 1fr; }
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
            <h1 class="page-title">Currency & Locale</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- Form Card -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-globe"></i>
            <h3>System Configuration</h3>
        </div>

        <form action="currency_settings.php" method="POST">
            <input type="hidden" name="update_ln" value="1">
            
            <div class="form-grid">
                <!-- Currency Column -->
                <div>
                    <div class="form-group">
                        <label class="form-label">Currency Code</label>
                        <input type="text" name="currency" class="form-control" value="<?= htmlspecialchars($currency_symbol) ?>" placeholder="e.g. USD" required>
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                        <i class="fas fa-info-circle"></i> Short code like USD, BDT, INR.
                    </div>
                </div>

                <!-- Language Column -->
                <div>
                    <div class="form-group">
                        <label class="form-label">System Language</label>
                        <select name="language" class="form-select">
                            <?php foreach ($languages as $code => $name): ?>
                                <option value="<?= $code ?>" <?= $language_code === $code ? 'selected' : '' ?>><?= $name ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 5px;">
                        <i class="fas fa-language"></i> Default frontend language.
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px; text-align: center;">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>