<?php
session_start();
// অ্যাক্সেস ভেরিফিকেশন
if (!defined('IS_VALID_PAGE')) {
    die('Invalid access');
}

require_once '../config.php';
 $conn = require_once '../db.php';

 $user_id = filter_input(INPUT_GET, 'user_id', FILTER_SANITIZE_NUMBER_INT);
if (!$user_id) {
    die("User ID Required");
}

// ইউজার ইনফরমেশন ফেচ
 $page_title = 'Dashboard';

// ইউজার ব্যালেন্স ফেচ করা
 $stmt = $conn->prepare("SELECT * FROM users WHERE chat_id = ?");
 $stmt->bind_param('i', $user_id);
 $stmt->execute();
 $user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found");
}

// ইউজারের নাম ফরমেট করা
 $first_name = htmlspecialchars($user['first_name'] ?? 'User');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    
    <style>
        :root {
            --primary-color: #4A90E2;      /* Button Blue */
            --secondary-color: #50E3C2;    /* Button Teal (Active Nav) */
            --accent-color: #FFD700;       /* Gold/Coins */
            
            --bg-dark: #161922;             /* Main Background */
            --bg-card: #252836;            /* Card Background */
            --text-light: #FFFFFF;
            --text-muted: #9A9A9A;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-light);
            /* সুন্দর গ্রিড ব্যাকগ্রাউন্ড */
            background-image: 
                linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
            background-size: 20px 20px;
            min-height: 100vh;
            padding: 20px 20px 110px 20px; /* ফুটার জন্য স্পেস */
            overflow-x: hidden;
        }

        a { text-decoration: none; color: inherit; }
        
        /* --- হেডার এবং গ্রিটিং --- */
        .home-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 25px;
            animation: fadeIn 0.8s ease-out;
        }
        
        .greeting p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .greeting h2 {
            margin: 4px 0 0;
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .profile-pic img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.1);
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
        }

        /* --- ভার্চুয়াল কার্ড --- */
        .virtual-card-container {
            perspective: 1200px; /* 3D ইফেক্ট */
        }

        .virtual-card {
            background: linear-gradient(135deg, #2D3142, #1C1E26);
            border-radius: 25px;
            padding: 25px 30px;
            margin-top: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.05);
            transition: transform 0.3s ease;
        }

        .virtual-card:hover {
            transform: translateY(-5px);
        }

        /* কার্ড হলোগ্রাম ইফেক্ট */
        .virtual-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-chip {
            width: 50px;
            height: 35px;
            background: linear-gradient(135deg, #FFD700, #FDB931);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(255, 215, 0, 0.4);
        }

        .card-logo {
            font-size: 28px;
            font-weight: bold;
            color: #000;
            text-shadow: 0 1px 2px rgba(255,255,255,0.5);
        }

        .card-number {
            font-size: 2em;
            letter-spacing: 4px;
            margin: 25px 0;
            text-align: center;
            font-family: 'Courier New', monospace;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        .card-details {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .card-details p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.8em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card-details span {
            font-weight: 600;
            color: #fff;
            text-shadow: 0 1px 2px rgba(0,0,0,0.5);
        }

        /* --- ব্যালেন্স গ্রিড --- */
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* 4 কলাম */
            gap: 15px;
            margin: 40px 0;
            text-align: center;
        }

        .action-btn {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #00c6ff, #0072ff);
            color: white;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 28px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
            margin: 0 auto;
            text-decoration: none;
        }

        /* বাটনের উপরের গ্লিয়ার ইফেক্ট */
        .action-btn::after {
            content: '';
            position: absolute;
            width: 200%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            top: -100%;
            left: -100%;
            transform: rotate(45deg);
            transition: 0.4s ease-in-out;
            opacity: 0;
        }

        .action-btn:hover::after {
            top: 100%;
            left: 100%;
            opacity: 1;
        }

        .action-btn:hover {
            transform: scale(1.1) translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 114, 255, 0.4);
        }

        .action-btn:active {
            transform: scale(0.95);
        }

        .action-btn-label {
            font-size: 0.75em;
            margin-top: 12px;
            display: block;
            font-weight: 600;
            opacity: 0.9;
        }

        /* ফুটার স্টাইল (Footer) */
        footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--bg-card);
            display: flex;
            justify-content: space-around;
            align-items: center;
            padding: 12px 0 20px 0; /* অ্যাপ্ল স্ট্যাটাস জন্য */
            border-top-left-radius: 25px;
            border-top-right-radius: 25px;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.3);
            z-index: 100;
        }

        footer a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 22px;
            transition: 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        footer a:hover {
            color: var(--text-light);
            transform: translateY(-3px);
        }

        footer a.active {
            color: var(--secondary-color);
        }

        .nav-item-main {
            background: var(--secondary-color);
            color: var(--bg-dark);
            width: 65px;
            height: 65px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            transform: translateY(-30px); /* ফ্লোটিং এফেক্ট */
            border: 4px solid var(--bg-dark);
            box-shadow: 0 5px 15px rgba(80, 227, 194, 0.4);
            transition: 0.3s;
        }

        .nav-item-main:hover {
            transform: translateY(-35px) scale(1.05);
        }

        /* মোবাইল রেসপন্সিভনেস */
        @media (max-width: 600px) {
            .action-buttons {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            .card-number {
                font-size: 1.5em;
                letter-spacing: 2px;
            }
            .greeting h2 {
                font-size: 1.5rem;
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="page-container">
        <!-- Header -->
        <div class="home-header">
            <div class="greeting">
                <p>Good Evening,</p>
                <h2><?php echo $first_name; ?>!</h2>
            </div>
            <div class="profile-pic">
                <!-- ডাইসবিয়ার অ্যাভাটার -->
                <img src="<?php echo htmlspecialchars($user['profile_photo_url'] ?? 'https://i.pravatar.cc/150?u='.$user_id); ?>" alt="Profile">
            </div>
        </div>

        <!-- Balance Display (Hidden inside card visually, but accessible logic wise) -->
        <!-- Using the card number to display balance in a creative way or use separate element? The original code had separate element. -->
        
        <!-- Virtual Credit Card -->
        <div class="virtual-card-container">
            <div class="virtual-card">
                <div class="card-top">
                    <div class="card-chip">
                        <div class="card-logo"><i class="fas fa-wifi"></i></div>
                    </div>
                    <div class="card-logo" style="font-size: 32px; font-style: italic;">
                        <i class="fab fa-cc-visa"></i>
                    </div>
                </div>
                <!-- Showing Balance as Card Number for aesthetic -->
                <div class="card-number">
                    <?php echo number_format($user['total_balance'], 2); ?> <span style="font-size:0.4em;">BDT</span>
                </div>
                <div class="card-details">
                    <p>CARD HOLDER</p>
                    <span style="font-family: 'Poppins', sans-serif; text-transform: uppercase;"><?php echo $first_name; ?></span>
                </div>
                <div class="card-details">
                    <p>EXPIRES</p>
                    <span style="color: var(--secondary-color);">12/28</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons Grid -->
        <div class="action-buttons">
            <!-- 1. Earn Tasks -->
            <a href="earn.php?user_id=<?php echo $user_id; ?>" class="action-btn">
                <i class="fas fa-rocket"></i>
                <span class="action-btn-label">Earn</span>
            </a>
            
            <!-- 2. Withdraw -->
            <a href="withdrawals.php?user_id=<?php echo $user_id; ?>" class="action-btn">
                <i class="fas fa-wallet"></i>
                <span class="action-btn-label">Cash</span>
            </a>
            
            <!-- 3. System Nodes (Previous File) -->
            <a href="web_visits.php?user_id=<?php echo $user_id; ?>" class="action-btn">
                <i class="fas fa-network-wired"></i>
                <span class="action-btn-label">Nodes</span>
            </a>
            
            <!-- 4. Referrals -->
            <a href="referrals.php?user_id=<?php echo $user_id; ?>" class="action-btn">
                <i class="fas fa-users"></i>
                <span class="action-btn-label">Team</span>
            </a>
        </div>
    </div>

    <!-- Footer Navigation -->
    <footer>
        <!-- 1. Home (Active) -->
        <a href="index.php?user_id=<?php echo $user_id; ?>" class="active">
            <i class="fas fa-home"></i>
            <span style="font-size: 10px; font-weight: 600;">Home</span>
        </a>
        
        <!-- 2. Stats -->
        <a href="javascript:void(0)" onclick="alert('Coming Soon!');">
            <i class="fas fa-chart-pie"></i>
            <span style="font-size: 10px; font-weight: 600;">Stats</span>
        </a>
        
        <!-- 3. Settings (Placeholder) -->
        <a href="javascript:void(0)" onclick="alert('Coming Soon!');">
            <i class="fas fa-cog"></i>
            <span style="font-size: 10px; font-weight: 600;">Settings</span>
        </a>

        <!-- 4. Profile (Placeholder or link) -->
        <a href="javascript:void(0)" onclick="alert('Coming Soon!');">
            <i class="fas fa-user"></i>
            <span style="font-size: 10px; font-weight: 600;">Profile</span>
        </a>
    </footer>
</body>
</html>