<?php
// =================================================================
// NOTICE PAGE (Dark Premium UI)
// =================================================================
require_once 'momitagu.php';
session_start();
require_once '../config.php';
 $conn = require_once '../db.php';

// Check for user ID for back button functionality
 $chat_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);

// --- স্বয়ংক্রিয়ভাবে notices টেবিল তৈরি করুন যদি এটি না থাকে ---
 $table_check_sql = "SHOW TABLES LIKE 'notices'";
 $table_exists = $conn->query($table_check_sql)->num_rows > 0;

if (!$table_exists) {
    $create_table_sql = "
    CREATE TABLE `notices` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `notice_title` varchar(255) NOT NULL,
      `notice_body` text NOT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";
    
    if ($conn->query($create_table_sql) === TRUE) {
        // Optional: Insert a sample notice after creating the table
        $sample_notice_sql = "INSERT INTO `notices` (notice_title, notice_body) VALUES (?, ?)";
        $stmt = $conn->prepare($sample_notice_sql);
        $sample_title = "Welcome!";
        $sample_body = "This is a sample notice. Your notice board is now ready to use!";
        $stmt->bind_param("ss", $sample_title, $sample_body);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch all notices from 'notices' table
 $notices_sql = "SELECT id, notice_title, notice_body, created_at FROM notices ORDER BY created_at DESC";
 $notices_result = $conn->query($notices_sql);

 $conn->close();

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Notices</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
    <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', () => {
            const adexiumWidget = new AdexiumWidget({wid: '6314a976-ce9c-45c7-bc3d-5802ccedb7b3', adFormat: 'interstitial'});
            adexiumWidget.autoMode();
        });
    </script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        /* --- Dark Theme Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-card: rgba(255, 255, 255, 0.04);
            --bg-card-hover: rgba(255, 255, 255, 0.08);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #ffffff;
            --text-secondary: #9ca3af;
            --accent-color: #f44336; /* Primary Red */
            --accent-gradient: linear-gradient(135deg, #f44336, #d32f2f);
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Ambient Glow Blobs */
            background-image: 
                radial-gradient(circle at 0% 0%, rgba(244, 67, 54, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 100% 100%, rgba(79, 70, 229, 0.15) 0%, transparent 40%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            padding: 20px;
            padding-bottom: 96px;
            color: var(--text-primary);
        }

        /* --- Main Container --- */
        .app-wrapper {
            width: 100%;
            max-width: 450px;
            display: flex;
            flex-direction: column;
        }

        /* --- Header --- */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            padding: 10px 5px;
        }

        .back-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:active { transform: scale(0.95); background: rgba(255,255,255,0.1); }

        .page-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-right: auto;
            margin-left: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* --- Content List --- */
        .content {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        /* --- Notice Card --- */
        .notice-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 20px;
            position: relative;
            overflow: hidden;
            animation: slideIn 0.4s ease forwards;
            opacity: 0;
            transform: translateY(10px);
        }

        @keyframes slideIn {
            to { opacity: 1; transform: translateY(0); }
        }

        /* Staggered Animation */
        .notice-card:nth-child(1) { animation-delay: 0.05s; }
        .notice-card:nth-child(2) { animation-delay: 0.1s; }
        .notice-card:nth-child(3) { animation-delay: 0.15s; }
        .notice-card:nth-child(4) { animation-delay: 0.2s; }

        /* Left Accent Border */
        .notice-card::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent-gradient);
        }

        .notice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .notice-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            padding-right: 10px;
            font-family: var(--font-heading);
        }

        .notice-date {
            font-size: 0.75rem;
            color: var(--text-secondary);
            background: rgba(255,255,255,0.05);
            padding: 4px 10px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .notice-body {
            font-size: 0.95rem;
            color: #d1d5db; /* Lighter grey for readability */
            line-height: 1.6;
            white-space: pre-wrap; /* Keeps line breaks from DB */
        }

        /* --- Empty State --- */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .empty-icon {
            font-size: 3.5rem;
            margin-bottom: 20px;
            opacity: 0.3;
            color: var(--text-primary);
        }

        .empty-state h3 {
            font-family: var(--font-heading);
            font-size: 1.2rem;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }

    </style>
    <script src="assets/auth-client.js"></script>
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <div class="header">
        <a href="index.php?user_id=<?php echo $chat_id; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="page-title">
            <i class="fas fa-bell" style="color: var(--accent-color);"></i> Notices
        </div>
        <div style="width: 44px;"></div> <!-- Spacer -->
    </div>

    <div class="content">
        <?php if ($notices_result && $notices_result->num_rows > 0): ?>
            <?php $count = 1; while($notice = $notices_result->fetch_assoc()): ?>
                <div class="notice-card" style="animation-delay: <?php echo ($count * 0.05); ?>s">
                    <div class="notice-header">
                        <div class="notice-title"><?php echo htmlspecialchars($notice['notice_title']); ?></div>
                        <div class="notice-date">
                            <?php echo date('d M', strtotime($notice['created_at'])); ?>
                        </div>
                    </div>
                    <div class="notice-body">
                        <?php echo nl2br(htmlspecialchars($notice['notice_body'])); ?>
                    </div>
                </div>
            <?php $count++; endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash empty-icon"></i>
                <h3>No Notices Found</h3>
                <p>Check back later for updates.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
    
<script>
    const tg = window.Telegram.WebApp;
    if(tg) {
        tg.ready();
        tg.expand();
        // Dark Theme Match
        tg.setHeaderColor('#0b0b14'); 
        tg.setBackgroundColor('#0b0b14');
    }
</script>
<?php $active_nav = ''; $user_id = $chat_id ?? 0; include 'includes/mine_nav.php'; ?>
</body>
</html>