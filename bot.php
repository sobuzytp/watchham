<?php
// ফাইল: bot.php (সম্পূর্ণ এবং কার্যকরী)

require_once 'config.php';
$conn = require_once 'db.php';

// --- স্বয়ংক্রিয়ভাবে per_referral_bonus টেবিল তৈরি করা ---
$table_name = 'per_referral_bonus';

$check_table_sql = "SHOW TABLES LIKE '$table_name'";
$result = $conn->query($check_table_sql);

if ($result && $result->num_rows == 0) {
    // টেবিলটি বিদ্যমান না থাকলে, এটি তৈরি করুন
    $create_table_sql = "
    CREATE TABLE `$table_name` (
      `id` INT(11) NOT NULL AUTO_INCREMENT,
      `bonus_amount` DECIMAL(10, 2) NOT NULL DEFAULT '0.10',
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";

    if ($conn->query($create_table_sql) === TRUE) {
        // টেবিল তৈরি হলে ডিফল্ট মান যোগ করুন
        $insert_default_sql = "INSERT INTO `$table_name` (`bonus_amount`) VALUES ('0.10')";
        $conn->query($insert_default_sql);
    }
}

// --- LN টেবিল থেকে ভাষা এবং কারেন্সি লোড করুন ---
$language = 'en'; // ডিফল্ট ভাষা বাংলা
$currency = 'USDT'; // ডিফল্ট কারেন্সি SHIB

$stmt_settings = $conn->prepare("SELECT language, currency FROM LN LIMIT 1");
if ($stmt_settings) {
    $stmt_settings->execute();
    $result_settings = $stmt_settings->get_result()->fetch_assoc();
    if ($result_settings) {
        $language = htmlspecialchars($result_settings['language']);
        $currency = htmlspecialchars($result_settings['currency']);
    }
    $stmt_settings->close();
}

// --- ভাষার জন্য ট্রান্সলেশন অ্যারে তৈরি করুন ---
$translations = [
    'bn' => [
        'welcome_message' => "স্বাগতম, %s! আপনার ড্যাশবোর্ড দেখতে নিচের বাটনে ক্লিক করুন।",
        'dashboard_button' => "🚀 ড্যাশবোর্ড খুলুন",
        'referral_link_button' => "🔗 আমার রেফারেল লিঙ্ক",
        'device_button' => "📱 ডিভাইস",
        'referral_notification' => "🎉 অভিনন্দন! আপনার রেফারে %s জয়েন করেছে এবং আপনি %s %s বোনাস পেয়েছেন।",
        'referral_link_message' => "আপনার বন্ধুদের আমন্ত্রণ জানাতে নিচের লিঙ্কটি শেয়ার করুন:\n\n`%s`\n\nপ্রতি সফল রেফারের জন্য আপনি বোনাস পাবেন!",
    ],
    'en' => [
        'welcome_message' => "☑️ Welcome ️,  %s 🎖
        
🤖 Open the Web Mini App from the (Start Mining) button.
🔘 Click on the Start Mining button.

⚪️ Join our community for better understanding.",
        'dashboard_button' =>     "⛏️ Start Mining",
        'referral_link_button' => "🔗 Reffer Link",
        'device_button' =>        "👥 Our Community",
        'referral_notification' => "🎉 Congratulations! %s has joined using your referral, and you've earned %s %s bonus.",
        'referral_link_message' => "Share the link below to invite your friends:\n\n`%s`\n\nYou will receive a bonus for every successful referral!",
    ],
    'es' => [
        'welcome_message' => "¡Bienvenido, %s! Haz clic en el botón de abajo para ver tu panel.",
        'dashboard_button' => "🚀 Abrir Panel",
        'referral_link_button' => "🔗 Mi Enlace de Referencia",
        'device_button' => "📱 Dispositivo",
        'referral_notification' => "🎉 ¡Felicidades! %s se ha unido usando tu enlace, y has ganado %s %s de bonificación.",
        'referral_link_message' => "Comparte el siguiente enlace para invitar a tus amigos:\n\n`%s`\n\n¡Recibirás una bonificación por cada referido exitoso!",
    ],
    'fr' => [
        'welcome_message' => "Bienvenue, %s ! Cliquez sur le bouton ci-dessous pour voir votre tableau de bord.",
        'dashboard_button' => "🚀 Ouvrir le Tableau de Bord",
        'referral_link_button' => "🔗 Mon Lien de Parrainage",
        'device_button' => "📱 Appareil",
        'referral_notification' => "🎉 Félicitations ! %s a rejoint en utilisant votre parrainage, et vous avez gagné %s %s de bonus.",
        'referral_link_message' => "Partagez le lien ci-dessous pour inviter vos amis :\n\n`%s`\n\nVous recevrez un bonus pour chaque parrainage réussi !",
    ],
    'de' => [
        'welcome_message' => "Willkommen, %s! Klicke auf den Button unten, um dein Dashboard zu sehen.",
        'dashboard_button' => "🚀 Dashboard öffnen",
        'referral_link_button' => "🔗 Mein Empfehlungslink",
        'device_button' => "📱 Gerät",
        'referral_notification' => "🎉 Glückwunsch! %s ist über deinen Link beigetreten, und du hast %s %s Bonus verdient.",
        'referral_link_message' => "Teile den folgenden Link, um deine Freunde einzuladen:\n\n`%s`\n\nDu erhältst einen Bonus für jede erfolgreiche Empfehlung!",
    ],
    'ru' => [
        'welcome_message' => "Добро пожаловать, %s! Нажмите кнопку ниже, чтобы увидеть вашу панель.",
        'dashboard_button' => "🚀 Открыть панель",
        'referral_link_button' => "🔗 Моя реферальная ссылка",
        'device_button' => "📱 Устройство",
        'referral_notification' => "🎉 Поздравляем! %s присоединился по вашей ссылке, и вы заработали %s %s бонуса.",
        'referral_link_message' => "Поделитесь ссылкой ниже, чтобы пригласить друзей:\n\n`%s`\n\nВы получите бонус за каждого успешного реферала!",
    ],
    'ja' => [
        'welcome_message' => "ようこそ、%s！下のボタンをクリックしてダッシュボードをご覧ください。",
        'dashboard_button' => "🚀 ダッシュボードを開く",
        'referral_link_button' => "🔗 紹介リンク",
        'device_button' => "📱 デバイス",
        'referral_notification' => "🎉 おめでとうございます！%sがあなたの紹介で参加し、%s %sボーナスを獲得しました。",
        'referral_link_message' => "以下のリンクを共有して友達を招待してください：\n\n`%s`\n\n成功した紹介ごとにボーナスを受け取ります！",
    ],
    'ko' => [
        'welcome_message' => "환영합니다, %s님! 아래 버튼을 클릭하여 대시보드를 확인하세요.",
        'dashboard_button' => "🚀 대시보드 열기",
        'referral_link_button' => "🔗 내 추천 링크",
        'device_button' => "📱 기기",
        'referral_notification' => "🎉 축하합니다! %s님이 추천 링크를 통해 가입하여 %s %s 보너스를 받았습니다.",
        'referral_link_message' => "아래 링크를 공유하여 친구를 초대하세요:\n\n`%s`\n\n성공적인 추천마다 보너스를 받게 됩니다!",
    ],
    'zh' => [
        'welcome_message' => "欢迎，%s！点击下方按钮查看您的仪表板。",
        'dashboard_button' => "🚀 打开仪表板",
        'referral_link_button' => "🔗 我的推荐链接",
        'device_button' => "📱 设备",
        'referral_notification' => "🎉 恭喜！%s 已通过您的推荐加入，您已获得 %s %s 奖金。",
        'referral_link_message' => "分享以下链接邀请您的朋友：\n\n`%s`\n\n每次成功推荐，您都将获得奖金！",
    ],
    'ar' => [
        'welcome_message' => "مرحباً، %s! انقر على الزر أدناه لعرض لوحة التحكم الخاصة بك.",
        'dashboard_button' => "🚀 فتح لوحة التحكم",
        'referral_link_button' => "🔗 رابط الإحالة الخاص بي",
        'device_button' => "📱 الجهاز",
        'referral_notification' => "🎉 تهانينا! انضم %s باستخدام رابط الإحالة الخاص بك، وقد ربحت %s %s كمكافأة.",
        'referral_link_message' => "شارك الرابط أدناه لدعوة أصدقائك:\n\n`%s`\n\nستحصل على مكافأة عن كل إحالة ناجحة!",
    ],
    'pt' => [
        'welcome_message' => "Bem-vindo(a), %s! Clique no botão abaixo para ver seu painel.",
        'dashboard_button' => "🚀 Abrir Painel",
        'referral_link_button' => "🔗 Meu Link de Referência",
        'device_button' => "📱 Dispositivo",
        'referral_notification' => "🎉 Parabéns! %s se juntou usando seu link e você ganhou %s %s de bônus.",
        'referral_link_message' => "Compartilhe o link abaixo para convidar seus amigos:\n\n`%s`\n\nVocê receberá um bônus por cada indicação bem-sucedida!",
    ],
    'it' => [
        'welcome_message' => "Benvenuto, %s! Clicca il pulsante qui sotto per vedere la tua dashboard.",
        'dashboard_button' => "🚀 Apri Dashboard",
        'referral_link_button' => "🔗 Il Mio Link di Riferimento",
        'device_button' => "📱 Dispositivo",
        'referral_notification' => "🎉 Congratulazioni! %s si è unito usando il tuo link e hai guadagnato %s %s di bonus.",
        'referral_link_message' => "Condividi il link qui sotto per invitare i tuoi amici:\n\n`%s`\n\nRiceverai un bonus per ogni referral riuscito!",
    ],
    'hi' => [
        'welcome_message' => "स्वागत है, %s! अपना डैशबोर्ड देखने के लिए नीचे दिए गए बटन पर क्लिक करें।",
        'dashboard_button' => "🚀 डैशबोर्ड खोलें",
        'referral_link_button' => "🔗 मेरा रेफरल लिंक",
        'device_button' => "📱 डिवाइस",
        'referral_notification' => "🎉 बधाई हो! %s आपके रेफरल से जुड़ गया है और आपने %s %s बोनस अर्जित किया है।",
        'referral_link_message' => "अपने दोस्तों को आमंत्रित करने के लिए नीचे दिए गए लिंक को साझा करें:\n\n`%s`\n\nआपको हर सफल रेफरल के लिए बोनस मिलेगा!",
    ],
    'tr' => [
        'welcome_message' => "Hoş geldin, %s! Kontrol panelini görmek için aşağıdaki butona tıkla.",
        'dashboard_button' => "🚀 Kontrol Panelini Aç",
        'referral_link_button' => "🔗 Benim Referans Linkim",
        'device_button' => "📱 Cihaz",
        'referral_notification' => "🎉 Tebrikler! %s referans linkini kullanarak katıldı এবং %s %s bonus kazandın.",
        'referral_link_message' => "Arkadaşlarını davet etmek için aşağıdaki linki paylaş:\n\n`%s`\n\nHer başarılı referans için bonus alacaksın!",
    ],
    'vi' => [
        'welcome_message' => "Chào mừng, %s! Nhấp vào nút bên dưới để xem bảng điều khiển của bạn.",
        'dashboard_button' => "🚀 Mở Bảng điều khiển",
        'referral_link_button' => "🔗 Liên kết giới thiệu của tôi",
        'device_button' => "📱 Thiết bị",
        'referral_notification' => "🎉 Chúc mừng! %s đã tham gia bằng liên kết giới thiệu của bạn và bạn đã kiếm được %s %s tiền thưởng.",
        'referral_link_message' => "Chia sẻ liên kết bên dưới để mời bạn bè của bạn:\n\n`%s`\n\nBạn sẽ nhận được tiền thưởng cho mỗi lượt giới thiệu thành công!",
    ],
    'th' => [
        'welcome_message' => "ยินดีต้อนรับ, %s! คลิกที่ปุ่มด้านล่างเพื่อดูแดชบอร์ดของคุณ",
        'dashboard_button' => "🚀 เปิดแดชบอร์ด",
        'referral_link_button' => "🔗 ลิงก์อ้างอิงของฉัน",
        'device_button' => "📱 อุปกรณ์",
        'referral_notification' => "🎉 ยินดีด้วย! %s ได้เข้าร่วมโดยใช้การอ้างอิงของคุณ และคุณได้รับโบนัส %s %s.",
        'referral_link_message' => "แบ่งปันลิงก์ด้านล่างเพื่อเชิญเพื่อนของคุณ:\n\n`%s`\n\nคุณจะได้รับโบนัสสำหรับการแนะนำที่สำเร็จทุกครั้ง!",
    ],
    'id' => [
        'welcome_message' => "Selamat datang, %s! Klik tombol di bawah ini untuk melihat dasbor Anda.",
        'dashboard_button' => "🚀 Buka Dasbor",
        'referral_link_button' => "🔗 Tautan Referensi Saya",
        'device_button' => "📱 Perangkat",
        'referral_notification' => "🎉 Selamat! %s telah bergabung menggunakan referensi Anda, dan Anda telah mendapatkan bonus %s %s.",
        'referral_link_message' => "Bagikan tautan di bawah ini untuk mengundang teman-teman Anda:\n\n`%s`\n\nAnda akan menerima bonus untuk setiap referensi yang berhasil!",
    ],
    'ms' => [
        'welcome_message' => "Selamat datang, %s! Klik butang di bawah untuk melihat papan pemuka anda.",
        'dashboard_button' => "🚀 Buka Papan Pemuka",
        'referral_link_button' => "🔗 Pautan Rujukan Saya",
        'device_button' => "📱 Peranti",
        'referral_notification' => "🎉 Tahniah! %s telah menyertai menggunakan rujukan anda, dan anda telah memperoleh bonus %s %s.",
        'referral_link_message' => "Kongsi pautan di bawah untuk menjemput rakan-rakan anda:\n\n`%s`\n\nAnda akan menerima bonus untuk setiap rujukan yang berjaya!",
    ],
    'fa' => [
        'welcome_message' => "خوش آمدید، %s! برای مشاهده داشبورد خود روی دکمه زیر کلیک کنید.",
        'dashboard_button' => "🚀 باز کردن داشبورد",
        'referral_link_button' => "🔗 لینک ارجاع من",
        'device_button' => "📱 دستگاه",
        'referral_notification' => "🎉 تبریک! %s با استفاده از لینک ارجاع شما پیوست و شما %s %s پاداش کسب کردید.",
        'referral_link_message' => "لینک زیر را برای دعوت دوستان خود به اشتراک بگذارید:\n\n`%s`\n\nبرای هر ارجاع موفق، پاداش دریافت خواهید کرد!",
    ],
    'pl' => [
        'welcome_message' => "Witaj, %s! Kliknij przycisk poniżej, aby zobaczyć swój pulpit nawigacyjny.",
        'dashboard_button' => "🚀 Otwórz pulpit nawigacyjny",
        'referral_link_button' => "🔗 Mój link polecający",
        'device_button' => "📱 Urządzenie",
        'referral_notification' => "🎉 Gratulacje! %s dołączył, używając Twojego linku polecającego, a Ty zarobiłeś %s %s bonusu.",
        'referral_link_message' => "Udostępnij poniższy link, aby zaprosić swoich znajomych:\n\n`%s`\n\nOtrzymasz bonus za każde pomyślne polecenie!",
    ],
    'nl' => [
        'welcome_message' => "Welkom, %s! Klik op de knop hieronder om uw dashboard te bekijken.",
        'dashboard_button' => "🚀 Dashboard openen",
        'referral_link_button' => "🔗 Mijn verwijzingslink",
        'device_button' => "📱 Apparaat",
        'referral_notification' => "🎉 Gefeliciteerd! %s is lid geworden via uw verwijzing en u heeft %s %s bonus verdiend.",
        'referral_link_message' => "Deel de onderstaande link om uw vrienden uit te nodigen:\n\n`%s`\n\nU ontvangt een bonus voor elke succesvolle verwijzing!",
    ],
    'sv' => [
        'welcome_message' => "Välkommen, %s! Klicka på knappen nedan för att se din instrumentpanel.",
        'dashboard_button' => "🚀 Öppna instrumentpanelen",
        'referral_link_button' => "🔗 Min hänvisningslänk",
        'device_button' => "📱 Enhet",
        'referral_notification' => "🎉 Grattis! %s har gått med via din hänvisning, och du har tjänat %s %s i bonus.",
        'referral_link_message' => "Dela länken nedan för att bjuda in dina vänner:\n\n`%s`\n\nDu kommer att få en bonus för varje framgångsrik hänvisning!",
    ],
    'da' => [
        'welcome_message' => "Velkommen, %s! Klik på knappen nedenfor for at se dit dashboard.",
        'dashboard_button' => "🚀 Åbn Dashboard",
        'referral_link_button' => "🔗 Mit henvisningslink",
        'device_button' => "📱 Enhed",
        'referral_notification' => "🎉 Tillykke! %s er tilmeldt via din henvisning, og du har optjent %s %s bonus.",
        'referral_link_message' => "Del nedenstående link for at invitere dine venner:\n\n`%s`\n\nDu vil modtage en bonus for hver succesfuld henvisning!",
    ],
    'no' => [
        'welcome_message' => "Velkommen, %s! Klikk på knappen nedenfor for å se dashbordet ditt.",
        'dashboard_button' => "🚀 Åpne dashbordet",
        'referral_link_button' => "🔗 Min henvisningslenke",
        'device_button' => "📱 Enhet",
        'referral_notification' => "🎉 Gratulerer! %s har blitt med via din henvisning, og du har tjent %s %s bonus.",
        'referral_link_message' => "Del lenken nedenfor for å invitere vennene dine:\n\n`%s`\n\nDu vil motta en bonus for hver vellykket henvisning!",
    ],
    'fi' => [
        'welcome_message' => "Tervetuloa, %s! Napsauta alla olevaa painiketta nähdäksesi kojelaudan.",
        'dashboard_button' => "🚀 Avaa kojelauta",
        'referral_link_button' => "🔗 Oma viittauslinkkini",
        'device_button' => "📱 Laite",
        'referral_notification' => "🎉 Onneksi olkoon! %s on liittynyt viittauksesi kautta, ja olet ansainnut %s %s bonusta.",
        'referral_link_message' => "Jaa alla oleva linkki kutsuaksesi ystäviäsi:\n\n`%s`\n\nSaat bonuksen jokaisesta onnistuneesta viittauksesta!",
    ],
    'el' => [
        'welcome_message' => "Καλώς ήρθατε, %s! Κάντε κλικ στο παρακάτω κουμπί για να δείτε τον πίνακα ελέγχου σας.",
        'dashboard_button' => "🚀 Άνοιγμα πίνακα ελέγχου",
        'referral_link_button' => "🔗 Ο σύνδεσμος παραπομπής μου",
        'device_button' => "📱 Συσκευή",
        'referral_notification' => "🎉 Συγχαρητήρια! Το %s συμμετείχε χρησιμοποιώντας την παραπομπή σας και κερδίσατε %s %s μπόνους.",
        'referral_link_message' => "Μοιραστείτε τον παρακάτω σύνδεσμο για να προσκαλέσετε τους φίλους σας:\n\n`%s`\n\nΘα λάβετε ένα μπόνους για κάθε επιτυχημένη παραπομπή!",
    ],
];

// LN টেবিল থেকে পাওয়া ভাষা কোড অনুযায়ী ট্রান্সলেশন সেট করুন
$trans = $translations[$language] ?? $translations['bn'];

// টেলিগ্রাম থেকে পাঠানো ডেটা গ্রহণ
$update = json_decode(file_get_contents("php://input"), TRUE);
if (!$update) {
    exit();
}

// --- বিভিন্ন ধরনের ইনপুট হ্যান্ডেল করার জন্য ---
$message = $update['message'] ?? null;
$callback_query = $update['callback_query'] ?? null;

// ১. নতুন মেসেজ বা কমান্ড হ্যান্ডেল করা
if ($message) {
    $chat_id = $message['chat']['id'] ?? null;
    $text = $message['text'] ?? '';
    $first_name = $message['from']['first_name'] ?? '';
    $username = $message['from']['username'] ?? null;

    // শুধু /start বা /start=... কমান্ডে কাজ করবে
    if ($chat_id && strpos($text, '/start') === 0) {
        
        // --- রেফারেল লজিক ---
        $referrer_id = null;
        $parts = explode(' ', $text);
        if (count($parts) > 1 && is_numeric($parts[1])) {
            $referrer_id = (string)$parts[1]; 
            if ($referrer_id == (string)$chat_id) $referrer_id = null; // নিজেকে রেফার করা যাবে না
        }

        // ব্যবহারকারী ডাটাবেসে আছে কিনা চেক করা
        $chat_id_str = (string)$chat_id;
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE chat_id = ?");
        $stmt_check->bind_param('s', $chat_id_str);
        $stmt_check->execute();
        $is_new_user = ($stmt_check->get_result()->num_rows == 0);
        $stmt_check->close();

        // **এখানে রেফারেল বোনাসের পরিমাণ ডাইনামিকভাবে নতুন টেবিল থেকে লোড করা হচ্ছে**
        $referral_bonus = 0.00; // Default fallback value
        $stmt_bonus = $conn->prepare("SELECT bonus_amount FROM per_referral_bonus LIMIT 1");
        if ($stmt_bonus) {
            $stmt_bonus->execute();
            $result_bonus = $stmt_bonus->get_result()->fetch_assoc();
            if ($result_bonus) {
                $referral_bonus = floatval($result_bonus['bonus_amount']);
            }
            $stmt_bonus->close();
        }

        // যদি ব্যবহারকারী নতুন হয় এবং রেফারার থাকে
        if ($is_new_user && $referrer_id) {
           
            $stmt_referrer = $conn->prepare("UPDATE users SET total_balance = total_balance + ?, total_referrals = total_referrals + 1 WHERE chat_id = ?");
            $stmt_referrer->bind_param('ds', $referral_bonus, $referrer_id);
            $stmt_referrer->execute();
            $affected = $stmt_referrer->affected_rows;
            $stmt_referrer->close();

            
            if ($affected > 0) {
                $notification_message = sprintf($trans['referral_notification'], $first_name, $referral_bonus, $currency);
                sendMessage($referrer_id, $notification_message);
            }
        }

        // নতুন/পুরাতন ব্যবহারকারীর তথ্য ডাটাবেসে যোগ বা আপডেট করা
        $photo_url = getUserProfilePhotoUrl($chat_id, BOT_TOKEN);
        // আপনার বটের আসল ইউজারনেম দিন (t.me/ এর পরের অংশ)
        $bot_username_query = file_get_contents('https://api.telegram.org/bot' . BOT_TOKEN . '/getMe');
        $bot_info = json_decode($bot_username_query, true);
        $bot_username = $bot_info['result']['username'] ?? 'YourBotUsername';
        $referral_link = "https://t.me/{$bot_username}?start={$chat_id}";

        $stmt_user = $conn->prepare(
            "INSERT INTO users (chat_id, first_name, username, profile_photo_url, referrer_id, referral_link) 
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
             first_name = VALUES(first_name), 
             username = VALUES(username), 
             profile_photo_url = VALUES(profile_photo_url),
             referral_link = VALUES(referral_link)"
        );
        $final_referrer_id = $is_new_user ? $referrer_id : null;
        
        $chat_id_str = (string)$chat_id;
        $stmt_user->bind_param('ssssss', $chat_id_str, $first_name, $username, $photo_url, $final_referrer_id, $referral_link);
        $stmt_user->execute();
        $stmt_user->close();
        
        // স্বাগত বার্তা ও বাটন তৈরি
        $welcome_message = sprintf($trans['welcome_message'], $first_name);
        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => $trans['dashboard_button'], 'web_app' => ['url' => WEB_APP_URL . '/index.php?user_id=' . $chat_id]]
                ],
                [
                    ['text' => $trans['referral_link_button'], 'callback_data' => 'get_referral_link']
                ],
                // নতুন বাটন যোগ করা হয়েছে
                [
                    ['text' => $trans['device_button'], 'url' => 'https://t.me/watchham']
                ]
            ]
        ];
        
        sendMessage($chat_id, $welcome_message, json_encode($keyboard));
    }
}

// ২. ইনলাইন বাটনের ক্লিক হ্যান্ডেল করা
if ($callback_query) {
    $callback_chat_id = $callback_query['from']['id'];
    $callback_data = $callback_query['data'];
    $callback_query_id = $callback_query['id'];

    if ($callback_data === 'get_referral_link') {
        $stmt_link = $conn->prepare("SELECT referral_link FROM users WHERE chat_id = ?");
        $stmt_link->bind_param('i', $callback_chat_id);
        $stmt_link->execute();
        $user_data = $stmt_link->get_result()->fetch_assoc();
        $stmt_link->close();

        if ($user_data && $user_data['referral_link']) {
            $link_message = sprintf($trans['referral_link_message'], $user_data['referral_link']);
            sendMessage($callback_chat_id, $link_message, null, 'Markdown');
        }
    }
    // ইনলাইন বাটনের লোডিং অ্যানিমেশন বন্ধ করা
    answerCallbackQuery($callback_query_id);
}


// --- হেল্পার ফাংশনগুলো ---

function sendMessage($chat_id, $text, $reply_markup = null, $parse_mode = 'HTML') {
    $url = 'https://api.telegram.org/bot' . BOT_TOKEN . '/sendMessage';
    $data = ['chat_id' => $chat_id, 'text' => $text, 'parse_mode' => $parse_mode];
    if ($reply_markup) {
        $data['reply_markup'] = $reply_markup;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}

function getUserProfilePhotoUrl($chat_id, $token) {
    $url = "https://api.telegram.org/bot{$token}/getUserProfilePhotos?user_id={$chat_id}&limit=1";
    $response = json_decode(file_get_contents($url), true);
    if (isset($response['ok']) && $response['ok'] && !empty($response['result']['photos'])) {
        $file_id = $response['result']['photos'][0][0]['file_id'];
        $file_path_url = "https://api.telegram.org/bot{$token}/getFile?file_id={$file_id}";
        $file_path_response = json_decode(file_get_contents($file_path_url), true);
        if (isset($file_path_response['ok']) && $file_path_response['ok']) {
            return "https://api.telegram.org/file/bot{$token}/{$file_path_response['result']['file_path']}";
        }
    }
    return null;
}

function answerCallbackQuery($callback_query_id) {
    $url = 'https://api.telegram.org/bot' . BOT_TOKEN . '/answerCallbackQuery';
    $data = ['callback_query_id' => $callback_query_id];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}

$conn->close();
?>