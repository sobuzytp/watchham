<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
 $conn = $conn_header;

 $message = ''; 
 $status = 'off'; 
 $required_country_str = ''; 
 $selected_countries = [];

 $stmt_fetch = $conn->prepare("SELECT vpn_required_status, required_country FROM vpn_control LIMIT 1");
 $stmt_fetch->execute(); 
 $result = $stmt_fetch->get_result();
if ($result && $row = $result->fetch_assoc()) {
    $status = $row['vpn_required_status']; 
    $required_country_str = $row['required_country'];
    if (!empty($required_country_str)) { 
        $selected_countries = explode(',', $required_country_str); 
    }
} else {
    $conn->query("INSERT INTO vpn_control (vpn_required_status, required_country) VALUES ('off', NULL)");
}
 $stmt_fetch->close();

 $api_key = '';
 $check_api_col = $conn->query("SHOW COLUMNS FROM vpn_control LIKE 'api_key'");
if ($check_api_col->num_rows == 0) { 
    $conn->query("ALTER TABLE vpn_control ADD COLUMN api_key VARCHAR(255) DEFAULT ''"); 
}
 $api_fetch = $conn->query("SELECT api_key FROM vpn_control LIMIT 1");
if ($api_fetch && $api_row = $api_fetch->fetch_assoc()) { 
    $api_key = $api_row['api_key'] ?? ''; 
}

// Check if ANY_EXCEPT_BD is selected
$is_any_except_bd = in_array('ANY_EXCEPT_BD', $selected_countries);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vpn_update'])) {
    $new_status = $_POST['vpn_status'];
    $new_countries = NULL;

    if ($new_status === 'on') {
        if (isset($_POST['any_except_bd']) && $_POST['any_except_bd'] === '1') {
            $new_countries = 'ANY_EXCEPT_BD';
        } else {
            $new_countries = isset($_POST['required_countries']) ? implode(',', $_POST['required_countries']) : NULL;
        }
    }

    $stmt_update = $conn->prepare("UPDATE vpn_control SET vpn_required_status = ?, required_country = ?");
    $stmt_update->bind_param("ss", $new_status, $new_countries);
    if ($stmt_update->execute()) {
        $status = $new_status;
        $selected_countries = $new_countries ? explode(',', $new_countries) : [];
        $is_any_except_bd = in_array('ANY_EXCEPT_BD', $selected_countries);
        $message = "<div class='alert alert-success'><i class='fas fa-shield-alt'></i> Shield configured successfully!</div>";
    }
    $stmt_update->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['api_key_update'])) {
    $new_api_key = trim($_POST['api_key']);
    $stmt_update_api = $conn->prepare("UPDATE vpn_control SET api_key = ?");
    $stmt_update_api->bind_param("s", $new_api_key);
    if ($stmt_update_api->execute()) {
        $api_key = $new_api_key;
        $message = "<div class='alert alert-success'><i class='fas fa-key'></i> API Key Updated!</div>";
    }
    $stmt_update_api->close();
}

 $all_countries = [
    'AE' => 'UAE', 'AF' => 'Afghanistan', 'AL' => 'Albania', 'AM' => 'Armenia',
    'AO' => 'Angola', 'AR' => 'Argentina', 'AT' => 'Austria', 'AU' => 'Australia',
    'AZ' => 'Azerbaijan', 'BD' => 'Bangladesh', 'BE' => 'Belgium', 'BR' => 'Brazil',
    'CA' => 'Canada', 'CH' => 'Switzerland', 'CL' => 'Chile', 'CM' => 'Cameroon',
    'CN' => 'China', 'CO' => 'Colombia', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic',
    'DE' => 'Germany', 'DK' => 'Denmark', 'DZ' => 'Algeria', 'EG' => 'Egypt',
    'ES' => 'Spain', 'ET' => 'Ethiopia', 'FI' => 'Finland', 'FR' => 'France',
    'GB' => 'United Kingdom', 'GH' => 'Ghana', 'GR' => 'Greece', 'HK' => 'Hong Kong',
    'HU' => 'Hungary', 'ID' => 'Indonesia', 'IE' => 'Ireland', 'IL' => 'Israel',
    'IN' => 'India', 'IQ' => 'Iraq', 'IT' => 'Italy', 'JM' => 'Jamaica',
    'JO' => 'Jordan', 'JP' => 'Japan', 'KE' => 'Kenya', 'KH' => 'Cambodia',
    'KW' => 'Kuwait', 'LB' => 'Lebanon', 'LK' => 'Sri Lanka', 'LU' => 'Luxembourg',
    'MA' => 'Morocco', 'MX' => 'Mexico', 'MY' => 'Malaysia', 'NG' => 'Nigeria',
    'NL' => 'Netherlands', 'NO' => 'Norway', 'NZ' => 'New Zealand', 'PH' => 'Philippines',
    'PK' => 'Pakistan', 'PL' => 'Poland', 'PT' => 'Portugal', 'QA' => 'Qatar',
    'RO' => 'Romania', 'SA' => 'Saudi Arabia', 'SE' => 'Sweden', 'SG' => 'Singapore',
    'TH' => 'Thailand', 'TR' => 'Turkey', 'UA' => 'Ukraine', 'US' => 'United States',
    'VN' => 'Vietnam', 'ZA' => 'South Africa'
];
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
    :root {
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

    .vpn-container { padding: 20px; max-width: 900px; margin: 0 auto; }

    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 20px; }
    .header-left { display: flex; align-items: center; gap: 0; }
    .page-title { font-size: 24px; font-weight: 700; color: var(--text-main); margin: 0; }

    .btn-back { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--text-muted); background: rgba(255,255,255,0.03); border: 1px solid var(--border); padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; transition: all 0.2s; margin-right: 20px; }
    .btn-back:hover { color: var(--text-main); background: var(--primary-glow); border-color: var(--primary); transform: translateX(-3px); }

    .alert { padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px; }
    .alert-success { background: rgba(16, 185, 129, 0.1); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.2); }

    .card-panel { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3); overflow: hidden; }
    .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 12px; }
    .panel-title { font-size: 16px; font-weight: 600; color: var(--text-main); margin: 0; }
    .panel-icon { color: var(--primary); font-size: 18px; }
    .panel-body { padding: 24px; }

    .form-group { margin-bottom: 20px; }
    .form-label { display: block; margin-bottom: 10px; color: var(--text-muted); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .form-control { width: 100%; background: var(--bg-input); border: 1px solid var(--border); color: #fff; padding: 12px 16px; border-radius: 8px; font-family: inherit; font-size: 14px; outline: none; transition: 0.2s; }
    .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px var(--primary-glow); }
    select.form-control { cursor: pointer; appearance: none; background-image: url("data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%231f2937%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13.2-5.9H18.5c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E"); background-repeat: no-repeat; background-position: right 12px center; background-size: 12px; padding-right: 40px; }
    select.form-control option { background: #0f172a; color: #fff; }

    /* Any Country Toggle */
    .any-country-box {
        background: linear-gradient(135deg, rgba(99,102,241,0.1), rgba(168,85,247,0.1));
        border: 1px solid rgba(99,102,241,0.3);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        cursor: pointer;
    }
    .any-country-box:hover { border-color: var(--primary); }
    .any-country-info h4 { font-size: 15px; font-weight: 700; color: var(--text-main); margin: 0 0 4px; }
    .any-country-info p { font-size: 12px; color: var(--text-muted); margin: 0; }

    /* Toggle Switch */
    .toggle-switch { position: relative; width: 48px; height: 26px; flex-shrink: 0; }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider { position: absolute; cursor: pointer; inset: 0; background: #334155; border-radius: 26px; transition: .3s; }
    .toggle-slider:before { position: absolute; content: ""; height: 20px; width: 20px; left: 3px; bottom: 3px; background: white; border-radius: 50%; transition: .3s; }
    input:checked + .toggle-slider { background: var(--primary); }
    input:checked + .toggle-slider:before { transform: translateX(22px); }

    /* Country Grid */
    .country-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; max-height: 350px; overflow-y: auto; padding-right: 5px; }
    .country-grid::-webkit-scrollbar { width: 6px; }
    .country-grid::-webkit-scrollbar-track { background: rgba(255,255,255,0.02); }
    .country-grid::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    .country-grid::-webkit-scrollbar-thumb:hover { background: #475569; }

    .country-label { display: flex; align-items: center; gap: 10px; padding: 10px 12px; background: rgba(255,255,255,0.02); border: 1px solid var(--border); border-radius: 8px; cursor: pointer; transition: 0.2s; font-size: 13px; color: var(--text-muted); user-select: none; }
    .country-label:hover { border-color: var(--primary); color: var(--text-main); background: rgba(255,255,255,0.04); }
    .country-label input { display: none; }
    .country-label input:checked ~ .check-visual { background: var(--primary); border-color: var(--primary); }
    .country-label input:checked ~ .check-visual::after { content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900; }
    .country-label input:checked + span { font-weight: 600; color: var(--primary); }
    .check-visual { width: 16px; height: 16px; border: 2px solid var(--text-muted); border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #fff; transition: 0.2s; }

    .country-section-wrapper { transition: all 0.3s; }
    .country-section-wrapper.hidden { opacity: 0.4; pointer-events: none; }

    .btn-submit { width: 100%; padding: 14px; background: var(--primary); color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 600; cursor: pointer; transition: 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-submit:hover { background: var(--primary-hover); transform: translateY(-2px); box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.3); }

    @media (max-width: 768px) {
        .vpn-container { padding: 16px; margin-top: 20px; }
        .page-header { flex-direction: column; align-items: flex-start; }
        .country-grid { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); }
    }
</style>

<div class="vpn-container">
    <div class="page-header">
        <div class="header-left">
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back</a>
            <h2 class="page-title">Network Shield (VPN)</h2>
        </div>
    </div>

    <?php if ($message) { echo $message; } ?>

    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-shield-alt panel-icon"></i>
            <h3 class="panel-title">VPN Access Control</h3>
        </div>
        <div class="panel-body">
            <form method="POST" id="vpnForm">
                <input type="hidden" name="vpn_update" value="1">
                <input type="hidden" name="any_except_bd" id="anyExceptBdInput" value="<?= $is_any_except_bd ? '1' : '0' ?>">

                <div class="form-group">
                    <label class="form-label">Security Status</label>
                    <select name="vpn_status" id="vpn_status" class="form-control">
                        <option value="off" <?= $status === 'off' ? 'selected' : '' ?>>Disabled (Allow All IPs)</option>
                        <option value="on" <?= $status === 'on' ? 'selected' : '' ?>>Enabled (Restricted Access)</option>
                    </select>
                </div>

                <!-- Country Restriction Section -->
                <div id="country_section" style="<?= $status === 'off' ? 'display:none;' : '' ?>">

                    <!-- ANY EXCEPT BD Toggle -->
                    <div class="any-country-box" onclick="toggleAnyCountry()">
                        <div class="any-country-info">
                            <h4>🌍 Any Country (Except BD)</h4>
                            <p>Enable this to allow ALL countries except Bangladesh. Individual country selection below will be ignored.</p>
                        </div>
                        <label class="toggle-switch" onclick="event.stopPropagation()">
                            <input type="checkbox" id="anyExceptBdToggle" <?= $is_any_except_bd ? 'checked' : '' ?> onchange="toggleAnyCountry()">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <!-- Individual Countries -->
                    <div class="country-section-wrapper <?= $is_any_except_bd ? 'hidden' : '' ?>" id="countryGridWrapper">
                        <label class="form-label">Allowed Regions</label>
                        <div class="country-grid">
                            <?php foreach ($all_countries as $code => $name): ?>
                            <label class="country-label">
                                <input type="checkbox" name="required_countries[]" value="<?= $code ?>"
                                    <?= (!$is_any_except_bd && in_array($code, $selected_countries)) ? 'checked' : '' ?>>
                                <span><?= $name ?></span>
                                <div class="check-visual"></div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 10px;">
                            <i class="fas fa-info-circle"></i> Users connecting from selected countries will be allowed.
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save VPN Rules
                </button>
            </form>
        </div>
    </div>

    <!-- API Key Card -->
    <div class="card-panel">
        <div class="panel-header">
            <i class="fas fa-key panel-icon" style="color: var(--warning);"></i>
            <h3 class="panel-title">Proxycheck.io API Integration</h3>
        </div>
        <div class="panel-body">
            <form method="POST">
                <input type="hidden" name="api_key_update" value="1">
                <div class="form-group">
                    <label class="form-label">API Key</label>
                    <input type="text" name="api_key" class="form-control" value="<?= htmlspecialchars($api_key) ?>" placeholder="Enter Proxycheck.io API Key...">
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">
                        Used for validating user IP addresses against VPN/Proxy databases.
                    </div>
                </div>
                <button type="submit" class="btn-submit" style="background: var(--warning); color: #fff;">
                    <i class="fas fa-link"></i> Link API Key
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('vpn_status').addEventListener('change', function() {
        document.getElementById('country_section').style.display = this.value === 'on' ? 'block' : 'none';
    });

    function toggleAnyCountry() {
        const toggle = document.getElementById('anyExceptBdToggle');
        const input  = document.getElementById('anyExceptBdInput');
        const wrapper = document.getElementById('countryGridWrapper');

        // Sync checkbox if box clicked
        if (event.currentTarget.classList.contains('any-country-box')) {
            toggle.checked = !toggle.checked;
        }

        if (toggle.checked) {
            input.value = '1';
            wrapper.classList.add('hidden');
        } else {
            input.value = '0';
            wrapper.classList.remove('hidden');
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>