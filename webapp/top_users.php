<?php
// =================================================================
// LEADERBOARD PAGE (Premium Dark / Gaming UI)
// =================================================================
require_once 'momitagu.php';
session_start();
session_write_close();
require_once '../config.php';
 $conn = require_once '../db.php';

 $chat_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$chat_id) {
    die("Valid User ID required.");
}

// --- Fetch Leaderboard Data ---
 $top_users_sql = "SELECT first_name, chat_id, total_balance, total_referrals
                    FROM users 
                    ORDER BY total_balance DESC 
                    LIMIT 100";
 $top_users_result = $conn->query($top_users_sql);

 $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Leaderboard</title>
    
    <!-- Premium Fonts: Syne + DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    
    
    
    <script type="text/javascript" src="https://cdn.tgads.space/assets/js/adexium-widget.min.js"></script>
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', () => {
        const adexiumWidget = new AdexiumWidget({wid: 'f8debebf-2e57-452c-be97-3edb449044ac', adFormat: 'interstitial'});
        adexiumWidget.autoMode();
    });
</script>
    
    
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    
    <style>
        /* --- Dark Gaming Variables --- */
        :root {
            --bg-dark: #0b0b14;
            --bg-card: rgba(255, 255, 255, 0.03);
            --bg-card-hover: rgba(255, 255, 255, 0.06);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-primary: #ffffff;
            --text-secondary: #9ca3af;
            --accent-gold: #ffd700;
            --accent-silver: #e0e0e0;
            --accent-bronze: #cd7f32;
            --font-heading: 'Syne', sans-serif;
            --font-body: 'DM Sans', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: var(--font-body);
            background-color: var(--bg-dark);
            /* Deep Space Ambient Glow */
            background-image: 
                radial-gradient(circle at 50% 0%, rgba(255, 215, 0, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 0% 100%, rgba(79, 70, 229, 0.1) 0%, transparent 50%);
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

        .back-btn:active { transform: scale(0.95); }

        .header-title {
            font-family: var(--font-heading);
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-primary);
            margin-right: auto;
            margin-left: 15px;
            letter-spacing: -0.5px;
        }

        /* --- Champion Card (Rank 1) --- */
        .champion-card {
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), rgba(255, 215, 0, 0.02));
            border: 1px solid rgba(255, 215, 0, 0.3);
            border-radius: 24px;
            padding: 25px;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(255, 215, 0, 0.1);
            animation: floatGold 6s ease-in-out infinite;
        }

        @keyframes floatGold {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .champion-bg-icon {
            position: absolute;
            top: -20px;
            right: -20px;
            font-size: 10rem;
            color: rgba(255, 215, 0, 0.03);
            transform: rotate(-15deg);
        }

        .crown-icon {
            font-size: 2rem;
            color: var(--accent-gold);
            margin-bottom: 10px;
            text-shadow: 0 0 15px rgba(255, 215, 0, 0.6);
        }

        .champion-name {
            font-family: var(--font-heading);
            font-size: 1.6rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 5px;
        }

        .champion-balance {
            font-size: 1.2rem;
            color: var(--accent-gold);
            font-weight: 700;
            margin-bottom: 15px;
        }

        .champion-stats {
            display: flex;
            gap: 20px;
        }

        .c-stat {
            background: rgba(0,0,0,0.3);
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            color: #ccc;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* --- List Items (Rank 2+) --- */
        .list-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .list-row {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px;
            transition: 0.2s;
        }

        .list-row:hover { background: var(--bg-card-hover); }

        /* Special styling for Rank 2 & 3 */
        .rank-silver { border-left: 4px solid var(--accent-silver); }
        .rank-bronze { border-left: 4px solid var(--accent-bronze); }

        .rank-badge {
            width: 35px;
            height: 35px;
            border-radius: 10px;
            background: rgba(255,255,255,0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--text-secondary);
            margin-right: 15px;
            font-family: var(--font-heading);
        }

        .user-info { flex: 1; display: flex; align-items: center; gap: 12px; }

        .avatar-box {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1rem;
            color: #fff;
            flex-shrink: 0;
        }

        .details h4 {
            font-size: 0.95rem;
            color: #fff;
            margin-bottom: 2px;
            font-weight: 600;
        }
        .details span {
            font-size: 0.75rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .balance-amt {
            font-weight: 700;
            font-size: 1rem;
            color: var(--text-primary);
            text-align: right;
        }

        /* Highlight Me */
        .is-me {
            border: 1px solid rgba(244, 67, 54, 0.3);
            background: rgba(244, 67, 54, 0.03);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--text-secondary);
        }
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.3;
        }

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
        <div class="header-title">Ranking</div>
        <div style="width: 44px;"></div>
    </div>

    <?php 
    $rank = 1;
    if ($top_users_result && $top_users_result->num_rows > 0):
        while($user = $top_users_result->fetch_assoc()): 
            $is_me = ($user['chat_id'] == $chat_id) ? 'is-me' : '';
            $initials = strtoupper(substr($user['first_name'], 0, 1));
            
            // --- Special Layout for Rank 1 ---
            if ($rank == 1):
    ?>
                <!-- CHAMPION CARD -->
                <div class="champion-card <?php echo $is_me; ?>">
                    <i class="fas fa-crown champion-bg-icon"></i>
                    <div class="crown-icon"><i class="fas fa-trophy"></i></div>
                    <div class="champion-name"><?php echo htmlspecialchars($user['first_name']); ?></div>
                    <div class="champion-balance"><?php echo number_format($user['total_balance'], 2); ?> <?php echo $currency ?? ''; ?></div>
                    
                    <div class="champion-stats">
                        <div class="c-stat">
                            <i class="fas fa-users"></i> <?php echo htmlspecialchars($user['total_referrals']); ?> Refers
                        </div>
                        <div class="c-stat">
                            <i class="fas fa-gem"></i> Elite
                        </div>
                    </div>
                </div>
    <?php
            // --- Standard List for Others ---
            else:
                $row_class = '';
                if($rank == 2) $row_class = 'rank-silver';
                elseif($rank == 3) $row_class = 'rank-bronze';
    ?>
                <div class="list-row <?php echo $row_class . ' ' . $is_me; ?>">
                    <div class="rank-badge">#<?php echo $rank; ?></div>
                    <div class="user-info">
                        <div class="avatar-box"><?php echo $initials; ?></div>
                        <div class="details">
                            <h4><?php echo htmlspecialchars($user['first_name']); ?></h4>
                            <span><i class="fas fa-users" style="font-size:0.7rem;"></i> <?php echo $user['total_referrals']; ?></span>
                        </div>
                    </div>
                    <div class="balance-amt"><?php echo number_format($user['total_balance'], 2); ?></div>
                </div>
    <?php
            endif;
            $rank++;
        endwhile; 
    else: 
    ?>
        <div class="empty-state">
            <i class="fas fa-trophy empty-icon"></i>
            <h3>No Data Yet</h3>
            <p>Be the first to top the charts!</p>
        </div>
    <?php endif; ?>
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