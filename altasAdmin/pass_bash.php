<?php
session_start();
$conn = require_once '../db.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields!';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match!';
    } else {
        $stmt = $conn->prepare("SELECT id FROM admins WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Username already exists!';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
            $insert_stmt->bind_param('ss', $username, $hashed_password);
            
            if ($insert_stmt->execute()) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'An error occurred during registration.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bot Admin Register - Altas Lab BD</title>
    
    <link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        body {
            font-family: 'General Sans', sans-serif;
            background-color: #000000;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px rgba(255, 255, 255, 0.1) inset !important;
            -webkit-text-fill-color: white !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="w-full h-screen overflow-hidden relative text-white selection:bg-white/30 flex flex-col">

    <video autoplay loop muted playsinline class="absolute inset-0 w-full h-full object-cover z-0">
        <source src="https://d8j0ntlcm91z4.cloudfront.net/user_38xzZboKViGWJOttwIXH07lWA1P/hf_20260217_030345_246c0224-10a4-422c-b324-070b7c0eceda.mp4" type="video/mp4">
    </video>
    
    <div class="absolute inset-0 bg-black/50 z-10"></div>

    <div class="relative z-20 w-full h-full flex items-center justify-center px-5">

        <div class="w-full max-w-[420px]">
            <div class="glass-panel w-full rounded-[24px] p-8 md:p-10 relative overflow-hidden">
                
                <div class="absolute -top-[50px] -right-[50px] w-[150px] h-[150px] bg-white/10 rounded-full blur-[40px] pointer-events-none"></div>
                
                <div class="relative z-10 flex flex-col items-center">
                    
                    <a href="https://t.me/altaslab" target="_blank" class="flex flex-col items-center group mb-6 transition-transform duration-300 hover:scale-[1.03]">
                        <img src="logo.png" alt="Altas Lab Logo" 
                             class="w-20 h-20 object-contain mb-3 rounded-full shadow-[0_0_20px_rgba(0,123,255,0.4)] transition-all duration-300 group-hover:shadow-[0_0_25px_rgba(0,123,255,0.6)]"
                             onerror="this.src='logo.png'">
                        <p class="text-[14px] md:text-[15px] text-white/80 group-hover:text-white transition-colors font-medium text-center">
                            Android App Developer - Altas Lab BD
                        </p>
                    </a>

                    <h2 class="text-[22px] font-semibold mb-6 text-white/90 tracking-wide text-center uppercase text-sm opacity-70">Admin Registration</h2>
                    
                    <?php if ($error): ?>
                        <div class="w-full bg-red-500/10 border border-red-500/30 text-red-200 px-4 py-3 rounded-xl mb-6 text-[14px] backdrop-blur-md text-center">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="w-full bg-green-500/10 border border-green-500/30 text-green-200 px-4 py-3 rounded-xl mb-6 text-[14px] backdrop-blur-md text-center">
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="flex flex-col gap-[20px] w-full">
                        <div class="relative group w-full">
                            <input type="text" name="username" placeholder="Username" required
                                class="w-full bg-white/5 border border-white/10 rounded-[16px] px-5 py-[16px] text-white placeholder-white/40 focus:outline-none focus:border-white/30 focus:bg-white/10 transition-all text-[15px]">
                        </div>
                        
                        <div class="relative group w-full">
                            <input type="password" name="password" id="passwordField" placeholder="Password" required
                                class="w-full bg-white/5 border border-white/10 rounded-[16px] pl-5 pr-12 py-[16px] text-white placeholder-white/40 focus:outline-none focus:border-white/30 focus:bg-white/10 transition-all text-[15px]">
                            
                            <button type="button" onclick="togglePassword('passwordField', 'eyeOpen1', 'eyeClosed1')" class="absolute right-4 top-1/2 -translate-y-1/2 text-white/40 hover:text-white transition-colors focus:outline-none p-1">
                                <svg id="eyeOpen1" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg id="eyeClosed1" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                </svg>
                            </button>
                        </div>

                        <div class="relative group w-full">
                            <input type="password" name="confirm_password" id="confirmPasswordField" placeholder="Confirm Password" required
                                class="w-full bg-white/5 border border-white/10 rounded-[16px] pl-5 pr-12 py-[16px] text-white placeholder-white/40 focus:outline-none focus:border-white/30 focus:bg-white/10 transition-all text-[15px]">
                            
                            <button type="button" onclick="togglePassword('confirmPasswordField', 'eyeOpen2', 'eyeClosed2')" class="absolute right-4 top-1/2 -translate-y-1/2 text-white/40 hover:text-white transition-colors focus:outline-none p-1">
                                <svg id="eyeOpen2" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg id="eyeClosed2" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                </svg>
                            </button>
                        </div>

                        <button type="submit"
                            class="w-full bg-white text-black font-semibold rounded-[16px] px-5 py-[16px] mt-2 hover:bg-gray-200 hover:scale-[1.02] active:scale-[0.98] transition-all duration-300 text-[15px] shadow-[0_4px_14px_0_rgba(255,255,255,0.25)]">
                            Register Admin
                        </button>

                        <div class="text-center mt-2">
                            <a href="login.php" class="text-[14px] text-white/60 hover:text-white transition-colors">
                                Already have an account? Login here
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(inputId, openIconId, closedIconId) {
            const passwordField = document.getElementById(inputId);
            const eyeOpen = document.getElementById(openIconId);
            const eyeClosed = document.getElementById(closedIconId);

            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            } else {
                passwordField.type = 'password';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>