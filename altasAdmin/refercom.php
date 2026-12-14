<?php
require_once 'admin_init.php';
require_once 'includes/header.php';
$conn = $conn_header;

$bot_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bot_username'])) {
    $new_bot_username = trim(filter_input(INPUT_POST, 'bot_username', FILTER_SANITIZE_STRING));
    if (!empty($new_bot_username)) {
        $stmt_bot = $conn->prepare("UPDATE referlink SET bot_username = ? ORDER BY id DESC LIMIT 1");
        $stmt_bot->bind_param('s', $new_bot_username);
        if ($stmt_bot->execute()) {
            $bot_message = "<div class='msg-box success'><i class='fas fa-check-circle'></i> Bot username updated successfully!</div>";
        } else {
            $bot_message = "<div class='msg-box error'><i class='fas fa-exclamation-triangle'></i> Error updating bot username!</div>";
        }
        $stmt_bot->close();
    }
}

$result_bot = $conn->query("SELECT bot_username FROM referlink ORDER BY id DESC LIMIT 1");
$current_bot_username = ($result_bot && $result_bot->num_rows > 0) ? $result_bot->fetch_assoc()['bot_username'] : 'N/A';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_refer_colors'])) {
    $keys = ['text_color', 'accent_color', 'bg_color', 'card_bg', 'border_color'];
    foreach ($keys as $key) {
        if (isset($_POST[$key])) {
            $val = $_POST[$key];
            $stmt = $conn->prepare("UPDATE refercolor SET color_value = ? WHERE color_key = ?");
            $stmt->bind_param('ss', $val, $key); $stmt->execute(); $stmt->close();
        }
    }
    $bot_message = "<div class='msg-box success'><i class='fas fa-check-circle'></i> Referral colors updated!</div>";
}

$colors_result = $conn->query("SELECT color_key, color_value FROM refercolor");
$db_colors = [];
if ($colors_result) { while($row = $colors_result->fetch_assoc()) { $db_colors[$row['color_key']] = $row['color_value']; } }
$default_colors = ['text_color'=>'#333333', 'accent_color'=>'#007bff', 'bg_color'=>'#f4f7f6', 'card_bg'=>'#ffffff', 'border_color'=>'#e0e0e0'];
?>
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<style>
    :root { --glass-bg: rgba(255,255,255,0.03); --glass-border: rgba(255,255,255,0.08); --accent: #00e0b3; --text-muted: rgba(255,255,255,0.5); }
    .page-container { padding: 30px 20px; max-width: 600px; margin: 0 auto; font-family: 'General Sans', sans-serif; color: #fff; }
    .glass-card { background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); border-radius: 20px; padding: 25px; margin-bottom: 25px; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; margin-bottom: 8px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: 500; }
    .glass-input { width: 100%; padding: 14px; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 12px; color: #fff; box-sizing: border-box; outline: none; }
    .glass-input:focus { border-color: var(--accent); }
    .btn { padding: 14px; background: var(--accent); color: #000; font-weight: 600; border-radius: 12px; border: none; cursor: pointer; width: 100%; transition: 0.3s;}
    .btn:hover { background: #00c79e; transform: translateY(-2px); }
    .msg-box { padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .msg-box.success { background: rgba(0,224,179,0.1); color: var(--accent); border: 1px solid rgba(0,224,179,0.2); }
    .color-picker-wrapper { display: flex; align-items: center; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); border-radius: 12px; padding: 5px 15px; }
    .color-picker-wrapper input[type="color"] { background: none; border: none; outline: none; width: 35px; height: 35px; cursor: pointer; padding: 0; }
    .color-picker-wrapper input[type="text"] { background: none; border: none; outline: none; color: #fff; padding-left: 10px; width: 100%; font-size: 14px; }
</style>
<div class="page-container">
    <h2 style="margin-bottom:25px; text-align:center;">Referral Link Settings</h2>
    <?= $bot_message; ?>

    <div class="glass-card">
        <h3 style="font-size:16px; margin-bottom: 15px;"><i class="fab fa-telegram-plane"></i> Bot Username Link</h3>
        <form method="POST">
            <div class="form-group">
                <input type="text" name="bot_username" class="glass-input" value="<?= htmlspecialchars($current_bot_username); ?>" required>
            </div>
            <button type="submit" name="update_bot_username" class="btn">Update Username</button>
        </form>
    </div>

    <div class="glass-card">
        <h3 style="font-size:16px; margin-bottom: 15px;"><i class="fas fa-paint-brush"></i> Link Page Colors</h3>
        <form method="POST">
            <?php 
            $labels = ['text_color'=>'Text Color', 'accent_color'=>'Accent Color', 'bg_color'=>'Background', 'card_bg'=>'Card BG', 'border_color'=>'Border Color'];
            foreach($labels as $key => $label): 
                $current_color = $db_colors[$key] ?? $default_colors[$key];
            ?>
            <div class="form-group">
                <label><?= $label ?></label>
                <div class="color-picker-wrapper">
                    <input type="color" id="color-<?= $key ?>" value="<?= htmlspecialchars($current_color); ?>" oninput="document.getElementById('hex-<?= $key ?>').value = this.value;">
                    <input type="text" id="hex-<?= $key ?>" name="<?= $key ?>" value="<?= htmlspecialchars($current_color); ?>" oninput="document.getElementById('color-<?= $key ?>').value = this.value;">
                </div>
            </div>
            <?php endforeach; ?>
            <button type="submit" name="update_refer_colors" class="btn" style="margin-top: 10px;">Save Colors</button>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>