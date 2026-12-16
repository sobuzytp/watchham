<?php
session_start();
// English comments and variable names used.

// Page Constants
define('IS_VALID_PAGE', true);
 $page_title = 'Transaction History';

// === Database Connection ===
require_once '../config.php';
 $conn = require_once '../db.php';

// Check database connection.
if (!$conn) {
    die("Error: Database connection failed.");
}

// Get User ID from URL.
 $user_id = intval($_GET['user_id'] ?? 0);


// === Fetch Currency from 'LN' Table ===
 $currency = 'BDT'; // Default currency
 $stmt_currency = $conn->prepare("SELECT currency FROM LN LIMIT 1"); // Assuming you want to currency from the LN table
if ($stmt_currency) {
    $stmt_currency->execute();
    $result_currency = $stmt_currency->get_result();
    if ($result_currency && $row_currency = $result_currency->fetch_assoc()) {
        $currency = htmlspecialchars($row_currency['currency']);
    }
    $stmt_currency->close();
}

// Load user's ad watching history.
 $logs = [];
 $stmt = $conn->prepare("SELECT network_name, amount_earned, timestamp FROM ad_logs WHERE chat_id = ? ORDER BY timestamp DESC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
    }
    $stmt->close();
}
 $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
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
    
    <script src="assets/auth-client.js"></script>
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
            --accent-gradient: linear-gradient(135deg, #11998e, #38ef7d); /* Green for money */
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
            padding-bottom: 96px;
            color: var(--text-primary);
        }

        /* --- App Container --- */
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
        }

        /* --- Content Area --- */
        .content {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* --- History Row Card --- */
        .history-item {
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
        .history-item:nth-child(1) { animation-delay: 0.05s; }
        .history-item:nth-child(2) { animation-delay: 0.1s; }
        .history-item:nth-child(3) { animation-delay: 0.15s; }
        .history-item:nth-child(4) { animation-delay: 0.2s; }
        .history-item:nth-child(5) { animation-delay: 0.25s; }

        .item-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .item-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: var(--accent-gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
            flex-shrink: 0;
        }

        .item-details {
            display: flex;
            flex-direction: column;
        }

        .item-network {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--text-primary);
            text-transform: capitalize;
            margin-bottom: 4px;
        }

        .item-date {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .item-right {
            text-align: right;
        }

        .item-amount {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--success-color);
            font-family: var(--font-body);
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
<link rel="stylesheet" href="assets/mining-theme.css">
</head>
<body class="mining-theme">

<div class="app-wrapper">
    <div class="header">
        <a href="index.php?user_id=<?php echo htmlspecialchars($user_id); ?>" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div class="page-title">Transactions</div>
        <div style="width: 44px;"></div> <!-- Spacer -->
    </div>

    <div class="content">
        <?php if (!empty($logs)): ?>
            <?php foreach ($logs as $log): ?>
                <div class="history-item">
                    <div class="item-left">
                        <div class="item-icon">
                            <i class="fas fa-play-circle"></i>
                        </div>
                        <div class="item-details">
                            <div class="item-network">
                                <?php echo htmlspecialchars(ucfirst($log['network_name'])); ?> Ad
                            </div>
                            <div class="item-date">
                                <?php echo date('d M Y, h:i A', strtotime($log['timestamp'])); ?>
                            </div>
                        </div>
                    </div>

                    <div class="item-right">
                        <div class="item-amount">
                            +<?php echo number_format($log['amount_earned'], 4); ?> <?php echo $currency; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-cubes empty-icon"></i>
                <h3>No Block Logs Yet</h3>
                <p>Activate your mining rigs to record block rewards.</p>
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