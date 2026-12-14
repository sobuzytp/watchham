<?php
session_start();
require_once '../config.php'; // config.php লোড করা হলো, যাতে BOT_TOKEN পাওয়া যায়
$conn = require_once '../db.php';

// --- নতুন সংযোজন: টেলিগ্রাম নোটিফিকেশন পাঠানোর জন্য ফাংশন ---
function sendTelegramMessage($chat_id, $message, $bot_token) {
    if (empty($bot_token) || empty($chat_id)) return;
    $url = "https://api.telegram.org/bot" . $bot_token . "/sendMessage";
    $data = ['chat_id' => $chat_id, 'text' => $message, 'parse_mode' => 'HTML'];
    $options = ['http' => ['header'  => "Content-type: application/x-www-form-urlencoded\r\n", 'method'  => 'POST', 'content' => http_build_query($data), 'ignore_errors' => true]];
    $context  = stream_context_create($options);
    @file_get_contents($url, false, $context);
}

$user_chat_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$user_chat_id) die("সঠিক ব্যবহারকারী আইডি পাওয়া যায়নি।");

$stmt = $conn->prepare("SELECT id, first_name, is_active FROM users WHERE chat_id = ?");
$stmt->bind_param('i', $user_chat_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) die("ব্যবহারকারীকে খুঁজে পাওয়া যায়নি।");

$internal_user_id = $user['id'];
$is_active = $user['is_active'] == 1;
$message = '';

// ফর্ম সাবমিশন হ্যান্ডেলিং
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_proof'])) {
    if (!$is_active) {
        $message = '<div class="alert alert-danger">কাজ জমা দেওয়ার জন্য আপনার অ্যাকাউন্টটি অ্যাক্টিভেট করতে হবে।</div>';
    } else {
        $task_id = filter_input(INPUT_POST, 'task_id', FILTER_SANITIZE_NUMBER_INT);
        if (isset($_FILES['screenshot']) && $_FILES['screenshot']['error'] == 0) {
            $upload_dir = "../uploads/screenshots/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_extension = strtolower(pathinfo($_FILES["screenshot"]["name"], PATHINFO_EXTENSION));
            $allowed_types = ['jpg', 'jpeg', 'png'];
            if (in_array($file_extension, $allowed_types)) {
                $new_filename = $internal_user_id . '_' . $task_id . '_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $new_filename;
                $db_path = 'uploads/screenshots/' . $new_filename;

                if (move_uploaded_file($_FILES["screenshot"]["tmp_name"], $target_path)) {
                    $stmt_insert = $conn->prepare("INSERT INTO submissions (user_id, task_id, screenshot_path, submitted_at) VALUES (?, ?, ?, NOW())");
                    $stmt_insert->bind_param("iis", $internal_user_id, $task_id, $db_path);

                    if ($stmt_insert->execute()) {
                        // --- নতুন সংযোজন: সফল সাবমিশনের পর নোটিফিকেশন পাঠানো ---
                        $notification_message = "✅ আপনার কাজটি সফলভাবে জমা হয়েছে।\n\nঅ্যাডমিন খুব শীঘ্রই আপনার কাজটি রিভিউ করে অ্যাপ্রুভ করবেন। অপেক্ষা করার জন্য ধন্যবাদ!";
                        sendTelegramMessage($user_chat_id, $notification_message, BOT_TOKEN);

                        // --- নতুন সংযোজন: Post/Redirect/Get প্যাটার্ন ব্যবহার করে রিফ্রেশ সমস্যা সমাধান ---
                        $_SESSION['flash_message'] = '<div class="alert alert-success">আপনার কাজটি সফলভাবে জমা দেওয়া হয়েছে। অ্যাডমিন রিভিউ করার জন্য অপেক্ষা করুন।</div>';
                        header("Location: user_ads.php?user_id=" . $user_chat_id);
                        exit();

                    } else {
                        $message = '<div class="alert alert-danger">কাজটি জমা দেওয়ার সময় ডেটাবেস সমস্যা হয়েছে।</div>';
                    }
                    $stmt_insert->close();
                } else {
                    $message = '<div class="alert alert-danger">ফাইলটি আপলোড করা যায়নি।</div>';
                }
            } else {
                $message = '<div class="alert alert-danger">শুধুমাত্র JPG, JPEG, PNG ফরম্যাটের ছবি আপলোড করুন।</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">অনুগ্রহ করে একটি স্ক্রিনশট আপলোড করুন।</div>';
        }
    }
}

// --- নতুন সংযোজন: সেশন থেকে flash message দেখানো ---
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}


// ব্যবহারকারীর জন্য উপলব্ধ কাজগুলো আনুন (কোড অপরিবর্তিত)
$sql_tasks = "SELECT t.id, t.title, t.description, t.task_url, t.reward_amount, t.task_type 
              FROM tasks t 
              LEFT JOIN submissions s ON t.id = s.task_id AND s.user_id = ?
              WHERE t.status = 'active' AND s.id IS NULL";
$stmt_tasks = $conn->prepare($sql_tasks);
$stmt_tasks->bind_param("i", $internal_user_id);
$stmt_tasks->execute();
$available_tasks = $stmt_tasks->get_result();

// কাজের ধরন অনুযায়ী আইকন ও রঙ ম্যাপ করুন (কোড অপরিবর্তিত)
function getTaskIcon($type) {
    $icons = [
        'facebook' => ['icon' => 'fa-brands fa-facebook', 'color' => '#1877F2'],
        'youtube' => ['icon' => 'fa-brands fa-youtube', 'color' => '#FF0000'],
        'telegram' => ['icon' => 'fa-brands fa-telegram', 'color' => '#2AABEE'],
        'instagram' => ['icon' => 'fa-brands fa-instagram', 'color' => '#E4405F'],
        'twitter' => ['icon' => 'fa-brands fa-twitter', 'color' => '#1DA1F2'],
        'tiktok' => ['icon' => 'fa-brands fa-tiktok', 'color' => '#000000'],
        'web' => ['icon' => 'fa-solid fa-globe', 'color' => '#4A90E2'],
        'default' => ['icon' => 'fa-solid fa-bullhorn', 'color' => '#E84F3D']
    ];
    return $icons[$type] ?? $icons['default'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>কাজ করুন - User Ads</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        /* আপনার সকল CSS অপরিবর্তিত থাকবে, শুধু ফাইল আপলোডের জন্য নতুন স্টাইল যোগ হবে */
        :root { 
            --bg-dark: #0D0F13; --bg-card: #1C1F26; --text-light: #FFFFFF; --text-muted: #8E929A; 
            --green-accent: #1ED760; --yellow-accent: #FFC700; --red-accent: #F44336;
        }
        body { margin: 0; font-family: 'Poppins', sans-serif; background-color: var(--bg-dark); color: var(--text-light); padding: 20px 15px 100px 15px; }
        .container { max-width: 600px; margin: 0 auto; }
        .page-header { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
        .back-button { font-size: 1.4em; color: var(--text-light); text-decoration: none; }
        .page-header h2 { margin: 0; font-size: 1.6em; font-weight: 600; }
        .task-grid { display: flex; flex-direction: column; gap: 20px; }
        .task-card { background-color: var(--bg-card); border-radius: 15px; padding: 20px; border-left: 5px solid; }
        .task-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; }
        .task-icon { width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.6em; color: white; }
        .task-title-group h4 { margin: 0; font-size: 1.1em; color: var(--text-light); }
        .task-title-group p { margin: 2px 0 0; color: var(--text-muted); font-size: 0.9em; }
        .task-description { margin: 0 0 15px; color: #b0b3b8; line-height: 1.6; font-size: 0.9em; }
        .task-link { display: inline-block; background-color: #3a3b3c; color: white; padding: 10px 20px; border-radius: 10px; text-decoration: none; margin-bottom: 20px; font-weight: 500; }
        form label { display: block; margin-bottom: 10px; font-weight: 500; }
        
        /* --- নতুন ডিজাইন: ফাইল আপলোডের জন্য --- */
        .file-upload-wrapper {
            position: relative;
            width: 100%;
            height: 60px;
            border: 2px dashed #444;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #2F333E;
            cursor: pointer;
            transition: border-color 0.3s;
        }
        .file-upload-wrapper:hover {
            border-color: var(--green-accent);
        }
        .file-upload-wrapper input[type="file"] {
            position: absolute;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .file-upload-text {
            color: var(--text-muted);
            font-weight: 500;
        }
        .file-upload-text i {
            margin-right: 10px;
            color: var(--green-accent);
        }
        .file-name {
            display: block;
            text-align: center;
            margin-top: 10px;
            font-size: 0.9em;
            color: var(--green-accent);
        }
        /* --- ডিজাইন শেষ --- */

        form button { width: 100%; padding: 12px; background-color: var(--green-accent); color: var(--bg-dark); border: none; border-radius: 10px; font-size: 1em; font-weight: 600; cursor: pointer; margin-top: 15px; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 10px; text-align: center; }
        .alert-success { background-color: rgba(30, 215, 96, 0.2); color: var(--green-accent); }
        .alert-danger { background-color: rgba(244, 67, 54, 0.2); color: var(--red-accent); }
        .no-tasks { text-align: center; padding: 40px; background-color: var(--bg-card); border-radius: 15px; }
        .no-tasks i { font-size: 3em; color: var(--text-muted); margin-bottom: 15px; }
        .bottom-nav { position: fixed; bottom: 0; left: 0; right: 0; background-color: var(--bg-card); display: flex; justify-content: space-around; align-items: center; padding: 10px 0; box-shadow: 0 -5px 20px rgba(0,0,0,0.25); border-top-left-radius: 25px; border-top-right-radius: 25px; }
        .nav-item { color: var(--text-muted); font-size: 22px; padding: 10px; }
        .nav-item.active { color: var(--green-accent); }
        .nav-main-button { background-color: var(--green-accent); color: var(--bg-dark); width: 60px; height: 60px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 28px; transform: translateY(-25px); border: 5px solid var(--bg-dark); cursor: pointer; }
    </style>
    <script src="assets/auth-client.js"></script>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <a href="index.php?user_id=<?php echo htmlspecialchars($user_chat_id); ?>" class="back-button"><i class="fa-solid fa-arrow-left"></i></a>
            <h2>Available Tasks</h2>
        </div>

        <?php if ($message) echo $message; ?>

        <div class="task-grid">
            <?php if ($available_tasks->num_rows > 0): ?>
                <?php while($task = $available_tasks->fetch_assoc()): 
                    $task_visuals = getTaskIcon($task['task_type']);
                ?>
                <div class="task-card" style="border-left-color: <?php echo $task_visuals['color']; ?>;">
                    <div class="task-header">
                        <div class="task-icon" style="background-color: <?php echo $task_visuals['color']; ?>;">
                            <i class="<?php echo $task_visuals['icon']; ?>"></i>
                        </div>
                        <div class="task-title-group">
                            <h4><?php echo htmlspecialchars($task['title']); ?></h4>
                            <p>Reward: <?php echo number_format($task['reward_amount'], 2); ?> টাকা</p>
                        </div>
                    </div>
                    
                    <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                    
                    <a href="<?php echo htmlspecialchars($task['task_url']); ?>" target="_blank" class="task-link">Go to Task <i class="fa-solid fa-external-link-alt"></i></a>
                    
                    <form action="user_ads.php?user_id=<?php echo htmlspecialchars($user_chat_id); ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                        <label for="screenshot-<?php echo $task['id']; ?>">Upload Proof (Screenshot):</label>
                        
                        <!-- --- নতুন ডিজাইন: ফাইল আপলোডের জন্য HTML --- -->
                        <div class="file-upload-wrapper">
                            <input type="file" name="screenshot" id="screenshot-<?php echo $task['id']; ?>" accept="image/png, image/jpeg, image/jpg" required onchange="updateFileName(this, 'file-name-<?php echo $task['id']; ?>')">
                            <span class="file-upload-text">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                Choose a file or drag here
                            </span>
                        </div>
                        <span class="file-name" id="file-name-<?php echo $task['id']; ?>"></span>
                        <!-- --- ডিজাইন শেষ --- -->

                        <button type="submit" name="submit_proof" <?php if (!$is_active) echo 'disabled style="background-color: #555; cursor: not-allowed;"'; ?>>
                            <?php echo $is_active ? 'Submit Work' : 'Activate Account to Work'; ?>
                        </button>
                    </form>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-tasks">
                    <i class="fa-solid fa-box-open"></i>
                    <p>আপাতত আপনার জন্য কোনো নতুন কাজ নেই।<br>অনুগ্রহ করে পরে আবার চেষ্টা করুন।</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ফুটার (অপরিবর্তিত) -->
    <footer class="bottom-nav">
        <a href="index.php?user_id=<?php echo $user_chat_id; ?>" class="nav-item"><i class="fa-solid fa-house"></i></a>
        <a href="#" class="nav-item active"><i class="fa-solid fa-list-check"></i></a> 
        <a href="refer.php?user_id=<?php echo $user_chat_id; ?>" class="nav-main-button"><i class="fa-solid fa-users"></i></a>
        <a href="profile.php?user_id=<?php echo $user_chat_id; ?>" class="nav-item"><i class="fa-solid fa-user"></i></a>
        <a href="settings.php?user_id=<?php echo $user_chat_id; ?>" class="nav-item"><i class="fa-solid fa-gear"></i></a>
    </footer>

    <!-- --- নতুন সংযোজন: JavaScript --- -->
    <script>
        // Telegram Web App ইনিশিয়ালাইজেশন
        const tg = window.Telegram.WebApp;
        tg.ready();
        tg.expand();
        tg.setHeaderColor('#0D0F13');
        tg.setBackgroundColor('#0D0F13');

        // ফাইল সিলেক্ট করলে নাম দেখানোর জন্য ফাংশন
        function updateFileName(input, textElementId) {
            const fileName = input.files[0] ? input.files[0].name : '';
            document.getElementById(textElementId).textContent = fileName;
        }
    </script>
</body>
</html>