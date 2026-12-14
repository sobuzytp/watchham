<?php
require_once 'ads.php';
// =================================================================
// TASK HISTORY PAGE (Dark Premium UI)
// =================================================================
require_once '../config.php';
 $conn = require_once '../db.php';

// ব্যবহারকারীর আইডি GET প্যারামিটার থেকে নেওয়া হচ্ছে (Logic Preserved)
 $user_id_from_url = isset($_GET['user_id']) ? filter_var($_GET['user_id'], FILTER_SANITIZE_NUMBER_INT) : null;

if (!$user_id_from_url) {
    die("Error: User ID is required.");
}

// --- ব্যবহারকারীর সম্পন্ন করা কাজের ইতিহাস আনার জন্য SQL কোয়েরি ---
 $history_sql = "SELECT 
                    ct.completed_at,
                    s.service_name AS task_name,
                    s.category,
                    s.price_per_unit AS reward_amount,
                    u.first_name,
                    u.username,
                    u.profile_photo_url
                FROM completed_tasks ct
                JOIN services s ON ct.task_id = s.id
                JOIN users u ON ct.user_id = u.chat_id
                WHERE ct.user_id = ?
                ORDER BY ct.completed_at DESC";

 $stmt = $conn->prepare($history_sql);

if ($stmt === false) {
    die("SQL Error: " . $conn->error);
}

 $stmt->bind_param('i', $user_id_from_url); // Keeping original bind type
 $stmt->execute();
 $history_result = $stmt->get_result();

if ($history_result === false) {
    die("Query Execution Error: " . $stmt->error);
}

 $conn->close();

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Task History</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    
    <style>
        /* --- Dark Theme Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-card-hover: rgba(255, 255, 255, 0.07);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #ffffff;
            --text-secondary: #9ca3af;
            --accent-gradient: linear-gradient(135deg, #667eea, #764ba2);
            --success-color: #10b981;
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
            padding-bottom: 40px;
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
            margin-right: auto; /* Push left to balance with back button */
            margin-left: 15px;
        }

        /* --- List Content --- */
        .content {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* --- Dark Row Card --- */
        .task-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s ease;
            animation: slideIn 0.4s ease forwards;
            opacity: 0;
            transform: translateY(10px);
        }

        @keyframes slideIn {
            to { opacity: 1; transform: translateY(0); }
        }

        /* Staggered Animation */
        .task-card:nth-child(1) { animation-delay: 0.05s; }
        .task-card:nth-child(2) { animation-delay: 0.1s; }
        .task-card:nth-child(3) { animation-delay: 0.15s; }
        .task-card:nth-child(4) { animation-delay: 0.2s; }
        .task-card:nth-child(5) { animation-delay: 0.25s; }

        .task-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .task-icon-box {
            width: 46px;
            height: 46px;
            background: var(--accent-gradient);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(118, 75, 162, 0.3);
            flex-shrink: 0;
        }

        .task-info {
            display: flex;
            flex-direction: column;
        }

        .task-name {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-primary);
            margin-bottom: 4px;
            line-height: 1.2;
        }

        .task-category {
            font-size: 0.75rem;
            color: var(--text-secondary);
            background: rgba(255,255,255,0.05);
            padding: 3px 8px;
            border-radius: 6px;
            width: fit-content;
            text-transform: capitalize;
        }

        .task-right {
            text-align: right;
        }

        .task-amount {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--success-color);
            font-family: var(--font-body);
        }

        .task-date {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-top: 4px;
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

        /* Scrollbar Styling */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }

    </style>
    <script src="assets/auth-client.js"></script>
</head>
<body>

<div class="app-wrapper">
    <div class="header">
        <a href="index.php?user_id=<?php echo $user_id_from_url; ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="page-title">History</div>
        <!-- Spacer for visual balance -->
        <div style="width: 44px;"></div>
    </div>

    <div class="content">
        <?php if ($history_result && $history_result->num_rows > 0): ?>
            <?php while($task = $history_result->fetch_assoc()): ?>
                <div class="task-card">
                    <div class="task-left">
                        <div class="task-icon-box">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="task-info">
                            <div class="task-name"><?php echo htmlspecialchars($task['task_name'] ?? 'Unknown Task'); ?></div>
                            <div class="task-category"><?php echo htmlspecialchars($task['category'] ?? 'General'); ?></div>
                        </div>
                    </div>

                    <div class="task-right">
                        <span class="task-amount">+<?php echo number_format($task['reward_amount'] ?? 0, 2); ?> TK</span>
                        <span class="task-date"><?php echo date('d M, h:i A', strtotime($task['completed_at'])); ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-clock empty-icon"></i>
                <h3>No History Found</h3>
                <p>Complete tasks to see your earnings here.</p>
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
</body>
</html>