<?php
require_once 'config.php'; // BOT_TOKEN কনস্ট্যান্ট আসবে
require_once 'db.php';     // $conn আসবে

$status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $message = trim($_POST['message']);

    if (!empty($message)) {
        // সব ইউজারের chat_id নিন
        $result = $conn->query("SELECT chat_id FROM users WHERE chat_id IS NOT NULL");

        if ($result->num_rows > 0) {
            $success_count = 0;
            $fail_count = 0;

            while ($row = $result->fetch_assoc()) {
                $chat_id = $row['chat_id'];

                $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/sendMessage";
                $data = [
                    'chat_id' => $chat_id,
                    'text' => $message
                ];

                $options = [
                    'http' => [
                        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                        'method'  => 'POST',
                        'content' => http_build_query($data),
                    ],
                ];

                $context  = stream_context_create($options);
                $result_send = file_get_contents($url, false, $context);

                if($result_send){
                    $success_count++;
                } else {
                    $fail_count++;
                }
            }

            $status = "✅ মেসেজ পাঠানো হয়েছে: $success_count জন ইউজারকে।";
            if($fail_count > 0){
                $status .= " ⚠️ $fail_count জন ইউজারকে পাঠানো যায়নি।";
            }
        } else {
            $status = "⚠️ কোনো ইউজার পাওয়া যায়নি!";
        }
    } else {
        $status = "⚠️ মেসেজ খালি রাখা যাবে না!";
    }
}
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>Send Message to All Users</title>
    <style>
        body {font-family: Arial; text-align:center; padding-top:50px; background:#f4f4f4;}
        textarea {width:400px; height:120px; padding:10px; font-size:16px; margin-bottom:10px;}
        button {padding:10px 20px; font-size:16px; background:#0088cc; color:white; border:none; border-radius:5px; cursor:pointer;}
        .status {margin-top:20px; font-weight:bold;}
    </style>
</head>
<body>
    <h2>📩 Send Message to All Users</h2>
    <form method="post">
        <textarea name="message" placeholder="এখানে মেসেজ লিখুন..."></textarea><br>
        <button type="submit">📨 Send Message</button>
    </form>

    <?php if(!empty($status)) echo "<div class='status'>$status</div>"; ?>
</body>
</html>