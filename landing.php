<?php
// landing.php

// URL থেকে ব্যবহারকারীর আইডি (user_id) নিন। এটি খুবই গুরুত্বপূর্ণ।
// যদি user_id না থাকে, তাহলে বাটন কাজ করবে না।
$user_id = isset($_GET['user_id']) ? htmlspecialchars($_GET['user_id']) : '';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>কাজ শুরু করুন - Digital Agency</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Hind Siliguri', sans-serif;
            background: linear-gradient(135deg, #1e3a8a, #0d1b2a);
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .container {
            background: #ffffff;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 90%;
            transition: opacity 0.5s ease-out, transform 0.5s ease-out;
        }

        .container h1 {
            color: #1e3a8a;
            margin-top: 0;
            font-size: 28px;
        }

        .container p {
            color: #555;
            font-size: 16px;
            line-height: 1.6;
        }

        .cta-button {
            background-color: #00aaff;
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 18px;
            font-weight: 600;
            border-radius: 50px;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 20px;
            transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
            box-shadow: 0 4px 15px rgba(0, 170, 255, 0.4);
        }

        .cta-button:hover {
            background-color: #0088cc;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 170, 255, 0.6);
        }
        
        .cta-button:disabled {
            background-color: #aaa;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        /* এই কন্টেইনারে বিজ্ঞাপন লোড হবে */
        #ad-container {
            display: none; /* প্রাথমিকভাবে লুকানো থাকবে */
            width: 100%;
            max-width: 420px;
            height: 670px; /* আপনার ad-unit এর উচ্চতার সাথে মিলিয়ে নিন */
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden; /* iframe কে কন্টেইনারের ভেতরে রাখতে */
        }

        #ad-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
    </style>
</head>
<body>

    <!-- প্রাথমিক কন্টেন্ট -->
    <div class="container" id="intro-container">
        <h1>স্বাগতম!</h1>
        <p>সহজ কাজ করে আয় করতে প্রস্তুত? নিচের বাটনে ক্লিক করে আজই আপনার প্রথম বিজ্ঞাপন দেখুন এবং আয় শুরু করুন।</p>
        <button id="start-ad-btn" class="cta-button">কাজ শুরু করুন</button>
    </div>

    <!-- বিজ্ঞাপন দেখানোর জন্য কন্টেইনার -->
    <div id="ad-container"></div>

    <script>
        // বাটন এবং কন্টেইনার এলিমেন্টগুলো ধরা
        const startAdButton = document.getElementById('start-ad-btn');
        const introContainer = document.getElementById('intro-container');
        const adContainer = document.getElementById('ad-container');
        
        // PHP থেকে user_id জাভাস্ক্রিপ্টে নেওয়া
        const userId = '<?php echo $user_id; ?>';

        // যদি URL-এ user_id না থাকে, তাহলে বাটনটি নিষ্ক্রিয় করে দেওয়া
        if (!userId) {
            startAdButton.disabled = true;
            startAdButton.innerText = 'লিঙ্কটি সঠিক নয়';
            introContainer.querySelector('p').innerHTML = '<span style="color:red;">দুঃখিত, আপনার লিঙ্কটিতে একটি সমস্যা আছে। সঠিক লিঙ্ক ব্যবহার করুন।</span>';
        }

        // বাটনে ক্লিক করলে যা ঘটবে
        startAdButton.addEventListener('click', function() {
            // বাটনটি নিষ্ক্রিয় থাকলে কিছুই হবে না
            if (this.disabled) return;
            
            console.log(`User ID: ${userId} এর জন্য বিজ্ঞাপন লোড করা হচ্ছে...`);

            // পরিচিতি কন্টেইনারটি ধীরে ধীরে মিলিয়ে যাবে
            introContainer.style.opacity = '0';
            introContainer.style.transform = 'scale(0.9)';
            
            setTimeout(() => {
                introContainer.style.display = 'none'; // পরিচিতি কন্টেইনারটি লুকিয়ে ফেলা হবে
                adContainer.style.display = 'block';  // বিজ্ঞাপন কন্টেইনারটি দেখানো হবে

                // iframe তৈরি করা
                const iframe = document.createElement('iframe');
                
                // আপনার মূল বিজ্ঞাপন পেজের URL তৈরি করা
                const adUrl = `https://bot.digital24.agency/index.php?user_id=${encodeURIComponent(userId)}&start_ad=true`;
                
                // iframe এর অ্যাট্রিবিউট সেট করা
                iframe.setAttribute('src', adUrl);
                iframe.setAttribute('title', 'Ad Task');
                
                // তৈরি হওয়া iframe টিকে বিজ্ঞাপন কন্টেইনারের ভেতরে যুক্ত করা
                adContainer.appendChild(iframe);
            }, 500); // 0.5 সেকেন্ড পর
        });
    </script>
</body>
</html>