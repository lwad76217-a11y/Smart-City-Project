<?php
session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$message = "";
$error = "";

/*
|--------------------------------------------------------------------------
| تغيير كلمة المرور
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"])) {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {
        $error = "يرجى تعبئة جميع حقول كلمة المرور.";
    } elseif (strlen($newPassword) < 6) {
        $error = "كلمة المرور الجديدة يجب أن تكون 6 أحرف أو أكثر.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "تأكيد كلمة المرور غير مطابق.";
    } else {

        $stmt = $conn->prepare("
            SELECT password
            FROM users
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        if (!$user) {
            $error = "لم يتم العثور على الحساب.";
        } else {

            $passwordCorrect = false;

            if (password_verify($currentPassword, $user["password"])) {
                $passwordCorrect = true;
            } elseif ($currentPassword === $user["password"]) {
                $passwordCorrect = true;
            }

            if (!$passwordCorrect) {
                $error = "كلمة المرور الحالية غير صحيحة.";
            } else {

                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                $update = $conn->prepare("
                    UPDATE users
                    SET password = ?
                    WHERE id = ?
                ");

                $update->bind_param("si", $hashedPassword, $user_id);

                if ($update->execute()) {
                    $message = "تم تغيير كلمة المرور بنجاح.";
                } else {
                    $error = "حدث خطأ أثناء تغيير كلمة المرور.";
                }

                $update->close();
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| جلب بيانات المستخدم
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT name, email, phone, role
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();
$conn->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$name = htmlspecialchars($user["name"] ?? "", ENT_QUOTES, "UTF-8");
$email = htmlspecialchars($user["email"] ?? "", ENT_QUOTES, "UTF-8");
$phone = htmlspecialchars($user["phone"] ?? "", ENT_QUOTES, "UTF-8");
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>الإعدادات | المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Cairo", sans-serif;
            min-height: 100vh;
            color: #fff;

            background:
                radial-gradient(circle at 15% 15%, rgba(0, 214, 255, .10), transparent 30%),
                radial-gradient(circle at 85% 85%, rgba(52, 152, 219, .10), transparent 30%),
                linear-gradient(135deg, #06111f, #0a1d31 50%, #071522);

            overflow-x: hidden;
        }

        .glow-one,
        .glow-two {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            filter: blur(90px);
        }

        .glow-one {
            width: 430px;
            height: 430px;
            background: rgba(0, 212, 255, .08);
            top: -180px;
            right: -130px;
        }

        .glow-two {
            width: 430px;
            height: 430px;
            background: rgba(48, 110, 255, .07);
            bottom: -180px;
            left: -130px;
        }

        /* Topbar */

        .topbar {
            height: 78px;
            padding: 0 45px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            background: rgba(5, 18, 32, .75);
            border-bottom: 1px solid rgba(255,255,255,.08);

            backdrop-filter: blur(16px);

            position: sticky;
            top: 0;
            z-index: 50;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 44px;
            height: 44px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 13px;

            background: linear-gradient(135deg, #16d9ff, #2477ff);

            box-shadow:
                0 0 25px rgba(22,217,255,.30);

            font-size: 20px;
        }

        .brand-text strong {
            display: block;
            font-size: 17px;
        }

        .brand-text span {
            display: block;
            color: #7693a9;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .back-btn {
            color: #d8edf8;
            text-decoration: none;

            padding: 10px 17px;

            border-radius: 12px;

            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.09);

            transition: .25s;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            border-color: rgba(22,217,255,.35);
            background: rgba(22,217,255,.07);
        }

        /* Page */

        .page {
            width: min(1050px, calc(100% - 35px));
            margin: 45px auto 70px;
        }

        .title {
            text-align: center;
            margin-bottom: 35px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 7px 15px;
            margin-bottom: 13px;

            color: #60ddff;

            background: rgba(22,217,255,.07);
            border: 1px solid rgba(22,217,255,.20);

            border-radius: 30px;

            font-size: 12px;
        }

        .title h1 {
            font-size: clamp(30px, 5vw, 45px);
            margin-bottom: 7px;
        }

        .title p {
            color: #8199ac;
            font-size: 14px;
        }

        /* Settings layout */

        .settings-grid {
            display: grid;
            grid-template-columns: 270px 1fr;
            gap: 20px;
        }

        .menu,
        .content {
            background: rgba(8, 27, 45, .78);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 24px;

            backdrop-filter: blur(18px);

            box-shadow: 0 25px 70px rgba(0,0,0,.20);
        }

        /* Menu */

        .menu {
            padding: 15px;
            height: fit-content;
        }

        .menu-title {
            color: #718ba0;
            font-size: 11px;
            padding: 8px 12px 13px;
        }

        .menu-item {
            width: 100%;
            border: 0;

            display: flex;
            align-items: center;
            gap: 12px;

            padding: 13px 14px;
            margin-bottom: 6px;

            color: #a8c0d0;
            background: transparent;

            border-radius: 13px;

            font-family: inherit;
            font-size: 13px;

            cursor: pointer;
            text-align: right;

            transition: .25s;
        }

        .menu-item i {
            width: 20px;
            text-align: center;
            color: #48dfff;
        }

        .menu-item:hover,
        .menu-item.active {
            color: #fff;
            background: rgba(22,217,255,.08);
        }

        .menu-item.active {
            border-right: 3px solid #38ddff;
        }

        .logout-link {
            display: flex;
            align-items: center;
            gap: 12px;

            color: #ff8291;
            text-decoration: none;

            padding: 13px 14px;
            margin-top: 13px;

            border-top: 1px solid rgba(255,255,255,.07);

            font-size: 13px;
        }

        .logout-link i {
            width: 20px;
            text-align: center;
        }

        /* Content */

        .content {
            padding: 25px;
        }

        .panel {
            display: none;
        }

        .panel.active {
            display: block;
            animation: fadeIn .3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(7px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .panel-title {
            margin-bottom: 20px;
        }

        .panel-title h2 {
            font-size: 21px;
            margin-bottom: 4px;
        }

        .panel-title p {
            color: #7892a6;
            font-size: 12px;
        }

        /* Cards */

        .setting-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;

            padding: 18px;

            margin-bottom: 12px;

            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);

            border-radius: 16px;

            transition: .25s;
        }

        .setting-card:hover {
            border-color: rgba(22,217,255,.18);
            background: rgba(22,217,255,.035);
        }

        .setting-info {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .setting-icon {
            width: 44px;
            height: 44px;

            display: flex;
            align-items: center;
            justify-content: center;

            flex-shrink: 0;

            color: #52ddff;

            background: rgba(22,217,255,.08);
            border: 1px solid rgba(22,217,255,.12);

            border-radius: 13px;
        }

        .setting-info strong {
            display: block;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .setting-info span {
            display: block;
            color: #7892a6;
            font-size: 11px;
        }

        /* Toggle */

        .switch {
            position: relative;
            width: 48px;
            height: 26px;
            flex-shrink: 0;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            inset: 0;

            cursor: pointer;

            background: #20384b;

            border-radius: 30px;

            transition: .25s;
        }

        .slider:before {
            content: "";

            position: absolute;

            width: 20px;
            height: 20px;

            right: 3px;
            top: 3px;

            background: #a9c1d0;

            border-radius: 50%;

            transition: .25s;
        }

        .switch input:checked + .slider {
            background: #168bb0;
        }

        .switch input:checked + .slider:before {
            transform: translateX(-22px);
            background: #fff;
        }

        /* Select */

        select {
            min-width: 145px;

            padding: 10px 12px;

            color: #dff6ff;
            background: #102a3d;

            border: 1px solid rgba(255,255,255,.10);
            border-radius: 10px;

            font-family: inherit;
            font-size: 12px;

            outline: none;
        }

        /* Password */

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #91aabd;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #4bdcff;
        }

        .input-wrap input {
            width: 100%;

            padding: 13px 42px 13px 13px;

            color: #fff;
            background: rgba(255,255,255,.035);

            border: 1px solid rgba(255,255,255,.09);
            border-radius: 12px;

            font-family: inherit;
            font-size: 13px;

            outline: none;

            transition: .25s;
        }

        .input-wrap input:focus {
            border-color: rgba(22,217,255,.45);
            box-shadow: 0 0 0 3px rgba(22,217,255,.06);
        }

        .save-btn {
            width: 100%;

            padding: 13px;

            border: 0;
            border-radius: 13px;

            color: #06111f;

            background: linear-gradient(135deg, #54e4ff, #248bff);

            font-family: inherit;
            font-weight: 800;
            font-size: 13px;

            cursor: pointer;

            transition: .25s;
        }

        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(36,139,255,.20);
        }

        .message,
        .error {
            padding: 12px 15px;
            margin-bottom: 18px;

            border-radius: 12px;

            font-size: 12px;
        }

        .message {
            color: #8ef1c3;
            background: rgba(44, 200, 130, .08);
            border: 1px solid rgba(44, 200, 130, .18);
        }

        .error {
            color: #ff9ca8;
            background: rgba(255, 82, 105, .08);
            border: 1px solid rgba(255, 82, 105, .18);
        }

        /* Account */

        .account-box {
            padding: 20px;
            border-radius: 17px;

            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
        }

        .account-row {
            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 14px 0;

            border-bottom: 1px solid rgba(255,255,255,.06);
        }

        .account-row:last-child {
            border-bottom: 0;
        }

        .account-row span {
            color: #7f99ac;
            font-size: 12px;
        }

        .account-row strong {
            color: #e8f5fb;
            font-size: 13px;
        }

        /* Responsive */

        @media (max-width: 800px) {

            .topbar {
                padding: 0 18px;
            }

            .settings-grid {
                grid-template-columns: 1fr;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 5px;
            }

            .menu-title {
                display: none;
            }

            .logout-link {
                grid-column: 1 / -1;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }

        @media (max-width: 500px) {

            .page {
                width: calc(100% - 20px);
                margin-top: 25px;
            }

            .content {
                padding: 17px;
            }

            .menu {
                grid-template-columns: 1fr;
            }

            .setting-card {
                align-items: flex-start;
            }

            .brand-text {
                display: none;
            }

            .back-btn span {
                display: none;
            }

            select {
                min-width: 110px;
            }
        }

    </style>

</head>

<body>

<div class="glow-one"></div>
<div class="glow-two"></div>

<header class="topbar">

    <div class="brand">

        <div class="brand-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <div class="brand-text">
            <strong>المدينة الذكية</strong>
            <span>SMART CITY</span>
        </div>

    </div>

    <a href="index.php" class="back-btn">
        <i class="fa-solid fa-house"></i>
        <span>العودة للرئيسية</span>
    </a>

</header>

<main class="page">

    <div class="title">

        <div class="badge">
            <i class="fa-solid fa-sliders"></i>
            إعدادات النظام
        </div>

        <h1>الإعدادات</h1>

        <p>
            خصصي تجربة المدينة الذكية بالطريقة التي تناسبك
        </p>

    </div>

    <div class="settings-grid">

        <!-- القائمة -->
        <aside class="menu">

            <div class="menu-title">
                إعدادات الحساب
            </div>

            <button class="menu-item active" onclick="showPanel('notifications', this)">
                <i class="fa-solid fa-bell"></i>
                الإشعارات
            </button>

            <button class="menu-item" onclick="showPanel('appearance', this)">
                <i class="fa-solid fa-palette"></i>
                المظهر واللغة
            </button>

            <button class="menu-item" onclick="showPanel('security', this)">
                <i class="fa-solid fa-shield-halved"></i>
                الأمان وكلمة المرور
            </button>

            <button class="menu-item" onclick="showPanel('privacy', this)">
                <i class="fa-solid fa-user-shield"></i>
                الخصوصية
            </button>

            <button class="menu-item" onclick="showPanel('account', this)">
                <i class="fa-solid fa-user-gear"></i>
                الحساب
            </button>

            <a href="logout.php" class="logout-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                تسجيل الخروج
            </a>

        </aside>

        <!-- المحتوى -->
        <section class="content">

            <!-- الإشعارات -->
            <div class="panel active" id="notifications">

                <div class="panel-title">
                    <h2>🔔 الإشعارات</h2>
                    <p>تحكمي في التنبيهات التي تصلك من المدينة الذكية.</p>
                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-bell"></i>
                        </div>

                        <div>
                            <strong>إشعارات الطلبات</strong>
                            <span>تنبيه عند تحديث حالة أحد طلباتك.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="requestNotifications" checked>
                        <span class="slider"></span>
                    </label>

                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>

                        <div>
                            <strong>التنبيهات المهمة</strong>
                            <span>تنبيهات الطوارئ والأحداث المهمة في المدينة.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="importantNotifications" checked>
                        <span class="slider"></span>
                    </label>

                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-envelope"></i>
                        </div>

                        <div>
                            <strong>الإشعارات البريدية</strong>
                            <span>استقبال تحديثات الخدمات على البريد الإلكتروني.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="emailNotifications">
                        <span class="slider"></span>
                    </label>

                </div>

            </div>

            <!-- المظهر -->
            <div class="panel" id="appearance">

                <div class="panel-title">
                    <h2>🎨 المظهر واللغة</h2>
                    <p>اختاري الطريقة التي تريدين أن تظهر بها المدينة الذكية.</p>
                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-moon"></i>
                        </div>

                        <div>
                            <strong>الوضع الليلي</strong>
                            <span>الوضع الحالي للمدينة الذكية.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="darkMode" checked>
                        <span class="slider"></span>
                    </label>

                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-language"></i>
                        </div>

                        <div>
                            <strong>لغة النظام</strong>
                            <span>اللغة المستخدمة في واجهة النظام.</span>
                        </div>

                    </div>

                    <select id="language">
                        <option value="ar">العربية</option>
                        <option value="en">English</option>
                    </select>

                </div>

            </div>

            <!-- الأمان -->
            <div class="panel" id="security">

                <div class="panel-title">
                    <h2>🔐 الأمان وكلمة المرور</h2>
                    <p>يمكنك تغيير كلمة المرور الخاصة بحسابك من هنا.</p>
                </div>

                <?php if ($message !== ""): ?>
                    <div class="message">
                        <i class="fa-solid fa-circle-check"></i>
                        <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ""): ?>
                    <div class="error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <input type="hidden" name="change_password" value="1">

                    <div class="form-grid">

                        <div class="form-group full">

                            <label>
                                كلمة المرور الحالية
                            </label>

                            <div class="input-wrap">

                                <i class="fa-solid fa-lock"></i>

                                <input
                                    type="password"
                                    name="current_password"
                                    placeholder="أدخلي كلمة المرور الحالية"
                                    required
                                >

                            </div>

                        </div>

                        <div class="form-group">

                            <label>
                                كلمة المرور الجديدة
                            </label>

                            <div class="input-wrap">

                                <i class="fa-solid fa-key"></i>

                                <input
                                    type="password"
                                    name="new_password"
                                    placeholder="6 أحرف على الأقل"
                                    minlength="6"
                                    required
                                >

                            </div>

                        </div>

                        <div class="form-group">

                            <label>
                                تأكيد كلمة المرور
                            </label>

                            <div class="input-wrap">

                                <i class="fa-solid fa-check"></i>

                                <input
                                    type="password"
                                    name="confirm_password"
                                    placeholder="أعيدي كتابة كلمة المرور"
                                    minlength="6"
                                    required
                                >

                            </div>

                        </div>

                    </div>

                    <button type="submit" class="save-btn">
                        <i class="fa-solid fa-shield-check"></i>
                        تغيير كلمة المرور
                    </button>

                </form>

            </div>

            <!-- الخصوصية -->
            <div class="panel" id="privacy">

                <div class="panel-title">
                    <h2>🛡️ الخصوصية</h2>
                    <p>إعدادات التحكم بالخصوصية داخل المدينة الذكية.</p>
                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>

                        <div>
                            <strong>الموقع الجغرافي</strong>
                            <span>السماح باستخدام موقعك عند استخدام الخريطة.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="locationAccess" checked>
                        <span class="slider"></span>
                    </label>

                </div>

                <div class="setting-card">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-chart-simple"></i>
                        </div>

                        <div>
                            <strong>تحسين الخدمات</strong>
                            <span>السماح باستخدام بيانات الاستخدام لتحسين تجربة الخدمات.</span>
                        </div>

                    </div>

                    <label class="switch">
                        <input type="checkbox" id="analyticsAccess" checked>
                        <span class="slider"></span>
                    </label>

                </div>

            </div>

            <!-- الحساب -->
            <div class="panel" id="account">

                <div class="panel-title">
                    <h2>👤 الحساب</h2>
                    <p>معلومات الحساب المسجل حاليًا.</p>
                </div>

                <div class="account-box">

                    <div class="account-row">
                        <span>الاسم</span>
                        <strong><?php echo $name; ?></strong>
                    </div>

                    <div class="account-row">
                        <span>البريد الإلكتروني</span>
                        <strong><?php echo $email; ?></strong>
                    </div>

                    <div class="account-row">
                        <span>رقم الهاتف</span>
                        <strong>
                            <?php echo $phone !== "" ? $phone : "غير مضاف"; ?>
                        </strong>
                    </div>

                    <div class="account-row">
                        <span>حالة الحساب</span>
                        <strong style="color:#65e8a5;">
                            ● نشط
                        </strong>
                    </div>

                </div>

                <div class="setting-card" style="margin-top:15px;">

                    <div class="setting-info">

                        <div class="setting-icon">
                            <i class="fa-solid fa-user"></i>
                        </div>

                        <div>
                            <strong>الملف الشخصي</strong>
                            <span>عرض بياناتك الشخصية وطلباتك.</span>
                        </div>

                    </div>

                    <a href="profile.php"
                       style="
                       color:#55ddff;
                       text-decoration:none;
                       font-size:12px;
                       ">
                        فتح الملف
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>

                </div>

            </div>

        </section>

    </div>

</main>

<script>

    function showPanel(id, button) {

        document.querySelectorAll(".panel").forEach(panel => {
            panel.classList.remove("active");
        });

        document.querySelectorAll(".menu-item").forEach(item => {
            item.classList.remove("active");
        });

        const panel = document.getElementById(id);

        if (panel) {
            panel.classList.add("active");
        }

        if (button) {
            button.classList.add("active");
        }
    }


    /*
    |--------------------------------------------------------------------------
    | حفظ إعدادات الواجهة محليًا
    |--------------------------------------------------------------------------
    */

    const settingsKeys = [
        "requestNotifications",
        "importantNotifications",
        "emailNotifications",
        "darkMode",
        "locationAccess",
        "analyticsAccess"
    ];

    settingsKeys.forEach(key => {

        const element = document.getElementById(key);

        if (!element) return;

        const saved = localStorage.getItem("smartcity_" + key);

        if (saved !== null) {
            element.checked = saved === "true";
        }

        element.addEventListener("change", function () {

            localStorage.setItem(
                "smartcity_" + key,
                this.checked
            );

        });

    });


    const language = document.getElementById("language");

    if (language) {

        const savedLanguage =
            localStorage.getItem("smartcity_language");

        if (savedLanguage) {
            language.value = savedLanguage;
        }

        language.addEventListener("change", function () {

            localStorage.setItem(
                "smartcity_language",
                this.value
            );

            if (this.value === "en") {
                alert("تم حفظ اختيار اللغة الإنجليزية. واجهة النظام الحالية مصممة باللغة العربية.");
                this.value = "ar";
                localStorage.setItem("smartcity_language", "ar");
            }

        });

    }

</script>

</body>
</html>
