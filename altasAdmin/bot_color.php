<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

function get_settings($conn, $tableName, $keyColumn, $valueColumn) {
    $settings = []; 
    $query = $conn->query("SELECT {$keyColumn}, {$valueColumn} FROM {$tableName}");
    if ($query) { while ($row = $query->fetch_assoc()) { $settings[$row[$keyColumn]] = $row[$valueColumn]; } } 
    return $settings;
}

 $message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $colors_to_update = ['primary', 'secondary', 'text_dark', 'text_light', 'bg_light', 'card_bg', 'card_shadow', 'icon_bg', 'menu_bg', 'overlay_color'];
    foreach ($colors_to_update as $color_name) {
        $hex_code = $_POST[$color_name] ?? null;
        if ($hex_code) {
            $stmt = $conn->prepare("INSERT INTO indexcolor (color_name, hex_code) VALUES (?, ?) ON DUPLICATE KEY UPDATE hex_code = ?");
            $stmt->bind_param("sss", $color_name, $hex_code, $hex_code); 
            $stmt->execute(); 
            $stmt->close();
        }
    }
    $site_title = $_POST['site_title'] ?? null;
    if ($site_title) {
        $stmt = $conn->prepare("INSERT INTO sitetext (text_name, text_content) VALUES ('site_title', ?) ON DUPLICATE KEY UPDATE text_content = ?");
        $stmt->bind_param("ss", $site_title, $site_title); 
        $stmt->execute(); 
        $stmt->close();
    }
    $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Theme updated successfully!</div>";
}

 $colors = get_settings($conn, 'indexcolor', 'color_name', 'hex_code');
 $texts = get_settings($conn, 'sitetext', 'text_name', 'text_content');

// Default fallback values
 $c_primary = $colors['primary'] ?? '#f44336';
 $c_secondary = $colors['secondary'] ?? '#d32f2f';
 $c_text_dark = $colors['text_dark'] ?? '#333333';
 $c_text_light = $colors['text_light'] ?? '#ffffff';
 $c_bg_light = $colors['bg_light'] ?? '#f5f5f5';
 $c_card_bg = $colors['card_bg'] ?? '#ffffff';
 $c_menu_bg = $colors['menu_bg'] ?? '#ffffff'; // Added menu_bg to defaults
 $c_card_shadow = $colors['card_shadow'] ?? 'rgba(0,0,0,0.1)';
 $c_icon_bg = $colors['icon_bg'] ?? 'rgba(244,67,54,0.1)';
 $c_overlay_color = $colors['overlay_color'] ?? 'rgba(0,0,0,0.5)';
 $site_title = $texts['site_title'] ?? 'Demo';
?>

<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
    :root {
        /* --- Dark Theme Palette (Slate) --- */
        --bg-body: #0f172a;       /* Slate 900 */
        --bg-card: #1e293b;       /* Slate 800 */
        --bg-input: #0f172a;       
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
    .section-title {
        font-size: 14px;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1px;
        font-weight: 600;
        margin: 30px 0 15px 0;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(255,255,255,0.05);
    }

    .form-group { margin-bottom: 0; }

    .form-label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-muted);
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Standard Input Style */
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
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }

    /* Color Picker Grid */
    .color-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); /* Responsive columns */
        gap: 20px;
    }

    /* Color Picker Wrapper (Input Group) */
    .color-picker-wrapper {
        display: flex;
        align-items: center;
        background: var(--bg-input);
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 4px;
        transition: 0.2s;
    }
    .color-picker-wrapper:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-glow);
    }

    /* Color Input */
    .color-input {
        width: 40px;
        height: 40px;
        border: none;
        background: none;
        cursor: pointer;
        padding: 0;
        border-radius: 4px;
    }
    /* Remove default browser styles from color input */
    .color-input::-webkit-color-swatch-wrapper { padding: 0; }
    .color-input::-webkit-color-swatch { border: none; border-radius: 4px; border: 1px solid rgba(255,255,255,0.2); }

    /* Text Input inside color wrapper */
    .color-text-input {
        flex: 1;
        background: transparent;
        border: none;
        color: #fff;
        padding: 0 10px;
        font-family: inherit;
        font-size: 14px;
        outline: none;
        text-transform: uppercase; /* Looks better for HEX codes */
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
        margin-top: 30px;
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
        .color-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="currency-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <h1 class="page-title">Bot UI Theme</h1>
        </div>
    </div>

    <!-- Message -->
    <?php if ($message) { echo $message; } ?>

    <!-- Form Card -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-palette"></i>
            <h3>Appearance Configuration</h3>
        </div>

        <form method="POST">
            
            <!-- Site Title -->
            <div style="margin-bottom: 20px;">
                <label class="form-label">Bot Display Name</label>
                <input type="text" class="form-control" name="site_title" value="<?= htmlspecialchars($site_title); ?>" placeholder="My Awesome Bot" required>
            </div>

            <!-- Solid Colors Section -->
            <div class="section-title">Solid Colors (HEX)</div>
            <div class="color-grid">
                <?php 
                // Added 'menu_bg' here to make it editable
                $solid_colors = ['primary'=>'Primary', 'secondary'=>'Secondary', 'text_dark'=>'Text Dark', 'text_light'=>'Text Light', 'bg_light'=>'Background', 'card_bg'=>'Card BG', 'menu_bg'=>'Menu BG'];
                foreach($solid_colors as $id => $label): 
                    $val = ${"c_".$id};
                ?>
                <div class="form-group">
                    <label class="form-label"><?= $label ?></label>
                    <div class="color-picker-wrapper">
                        <input type="color" class="color-input" id="picker_<?= $id ?>" value="<?= htmlspecialchars($val); ?>" oninput="document.getElementById('text_<?= $id ?>').value = this.value;">
                        <input type="text" class="color-text-input" id="text_<?= $id ?>" name="<?= $id ?>" value="<?= htmlspecialchars($val); ?>" oninput="document.getElementById('picker_<?= $id ?>').value = this.value;">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- RGBA Section -->
            <div class="section-title">Transparency & Shadows (RGBA)</div>
            <div class="color-grid">
                <?php 
                $rgba_colors = ['card_shadow'=>'Shadow Color', 'icon_bg'=>'Icon Background', 'overlay_color'=>'Overlay Color'];
                foreach($rgba_colors as $id => $label): 
                    $val = ${"c_".$id};
                ?>
                <div class="form-group">
                    <label class="form-label"><?= $label ?></label>
                    <input type="text" name="<?= $id ?>" class="form-control" value="<?= htmlspecialchars($val); ?>" placeholder="rgba(0,0,0,0.1)">
                </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-bolt"></i> Deploy Theme
            </button>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>