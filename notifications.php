<?php
session_start();

/* =========================
   التحقق من تسجيل الدخول
========================= */
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

/* =========================
   الاتصال بقاعدة البيانات
========================= */
$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$user_id   = (int)$_SESSION["user_id"];
$user_name = $_SESSION["user_name"] ?? "المستخدم";

/* =========================
   جلب طلبات المستخدم
========================= */
$notifications = [];

$sql = "
    SELECT 
        id,
        service,
        description,
        status,
        created_at,
        notes
    FROM requests
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 20
";

$stmt = $conn->prepare($sql);

if ($stmt) {

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $status = $row["status"];

        if ($status === "مكتمل") {
            $icon = "✅";
            $type = "success";
            $statusText = "تم إنجاز الطلب";
        } elseif ($status === "قيد المعالجة") {
            $icon = "🔄";
            $type = "processing";
            $statusText = "الطلب قيد المعالجة";
        } elseif ($status === "جديد") {
            $icon = "📩";
            $type = "new";
            $statusText = "تم استلام طلبك";
        } else {
            $icon = "🔔";
            $type = "info";
            $statusText = $status;
        }

        $notifications[] = [
            "id"          => $row["id"],
            "service"     => $row["service"],
            "description" => $row["description"],
            "status"      => $status,
            "statusText"  => $statusText,
            "notes"       => $row["notes"],
            "created_at"  => $row["created_at"],
            "icon"        => $icon,
            "type"        => $type
        ];
    }

    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>الإشعارات | المدينة الذكية</title>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {

    font-family: Arial, Tahoma, sans-serif;

    background:
        radial-gradient(circle at top right, rgba(0, 210, 255, 0.12), transparent 35%),
        radial-gradient(circle at bottom left, rgba(0, 130, 255, 0.10), transparent 35%),
        #06111f;

    color: #ffffff;

    min-height: 100vh;

    overflow-x: hidden;
}

/* =========================
   الخلفية
========================= */

body::before {

    content: "";

    position: fixed;

    inset: 0;

    pointer-events: none;

    background-image:
        linear-gradient(rgba(53,217,255,.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(53,217,255,.025) 1px, transparent 1px);

    background-size: 45px 45px;

    z-index: -1;
}

/* =========================
   الشريط العلوي
========================= */

.topbar {

    height: 80px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 0 45px;

    background: rgba(5, 18, 32, .88);

    border-bottom: 1px solid rgba(53,217,255,.18);

    backdrop-filter: blur(15px);

    position: sticky;

    top: 0;

    z-index: 100;
}

.logo {

    display: flex;

    align-items: center;

    gap: 12px;

    color: #35d9ff;

    font-size: 22px;

    font-weight: bold;
}

.logo i {

    width: 42px;

    height: 42px;

    border-radius: 12px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: rgba(53,217,255,.1);

    border: 1px solid rgba(53,217,255,.4);

    box-shadow: 0 0 20px rgba(53,217,255,.12);
}

.back-btn {

    color: #d9f8ff;

    text-decoration: none;

    padding: 11px 18px;

    border-radius: 12px;

    border: 1px solid rgba(53,217,255,.25);

    background: rgba(53,217,255,.05);

    transition: .3s;
}

.back-btn:hover {

    background: rgba(53,217,255,.14);

    border-color: #35d9ff;

    color: #35d9ff;

    transform: translateY(-2px);
}

/* =========================
   المحتوى
========================= */

.container {

    width: min(1150px, calc(100% - 40px));

    margin: 45px auto 70px;
}

/* =========================
   العنوان
========================= */

.page-header {

    margin-bottom: 35px;

    position: relative;
}

.page-header .small-title {

    color: #35d9ff;

    font-size: 13px;

    letter-spacing: 2px;

    margin-bottom: 10px;
}

.page-header h1 {

    font-size: 38px;

    margin-bottom: 12px;
}

.page-header h1 span {

    color: #35d9ff;

    text-shadow: 0 0 20px rgba(53,217,255,.3);
}

.page-header p {

    color: #9eb5c9;

    font-size: 16px;

    line-height: 1.8;
}

/* =========================
   البطاقات الإحصائية
========================= */

.stats {

    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 18px;

    margin-bottom: 35px;
}

.stat-card {

    background: rgba(10, 29, 47, .72);

    border: 1px solid rgba(53,217,255,.14);

    border-radius: 18px;

    padding: 22px;

    display: flex;

    align-items: center;

    gap: 18px;

    transition: .3s;
}

.stat-card:hover {

    transform: translateY(-4px);

    border-color: rgba(53,217,255,.4);

    box-shadow: 0 10px 35px rgba(0,0,0,.25);
}

.stat-icon {

    width: 52px;

    height: 52px;

    border-radius: 15px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: rgba(53,217,255,.09);

    border: 1px solid rgba(53,217,255,.2);

    color: #35d9ff;

    font-size: 21px;
}

.stat-number {

    font-size: 27px;

    font-weight: bold;

    margin-bottom: 4px;
}

.stat-label {

    color: #8fa8bc;

    font-size: 13px;
}

/* =========================
   عنوان الإشعارات
========================= */

.notifications-head {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 18px;
}

.notifications-head h2 {

    font-size: 22px;
}

.notifications-head h2 i {

    color: #35d9ff;

    margin-left: 8px;
}

/* =========================
   الإشعارات
========================= */

.notification-list {

    display: flex;

    flex-direction: column;

    gap: 16px;
}

.notification {

    position: relative;

    display: flex;

    gap: 20px;

    padding: 24px;

    background: rgba(10, 28, 45, .78);

    border: 1px solid rgba(53,217,255,.13);

    border-radius: 20px;

    overflow: hidden;

    transition: .3s;

    animation: showNotification .5s ease both;
}

.notification:hover {

    transform: translateX(-4px);

    border-color: rgba(53,217,255,.35);

    box-shadow: 0 12px 35px rgba(0,0,0,.25);
}

@keyframes showNotification {

    from {

        opacity: 0;

        transform: translateY(15px);
    }

    to {

        opacity: 1;

        transform: translateY(0);
    }
}

.notification::before {

    content: "";

    position: absolute;

    right: 0;

    top: 0;

    bottom: 0;

    width: 3px;

    background: #35d9ff;
}

.notification.success::before {

    background: #38e6a5;
}

.notification.processing::before {

    background: #ffc857;
}

.notification.new::before {

    background: #35d9ff;
}

.notification-icon {

    min-width: 58px;

    height: 58px;

    border-radius: 17px;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 25px;

    background: rgba(53,217,255,.08);

    border: 1px solid rgba(53,217,255,.16);
}

.notification.success .notification-icon {

    background: rgba(56,230,165,.08);

    border-color: rgba(56,230,165,.2);
}

.notification.processing .notification-icon {

    background: rgba(255,200,87,.08);

    border-color: rgba(255,200,87,.2);
}

.notification-content {

    flex: 1;

    min-width: 0;
}

.notification-title {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 9px;
}

.notification-title h3 {

    font-size: 18px;

    color: #ffffff;
}

.notification-date {

    color: #71899d;

    font-size: 12px;

    white-space: nowrap;
}

.notification-description {

    color: #a9bfd0;

    line-height: 1.8;

    font-size: 14px;

    margin-bottom: 10px;
}

.notification-status {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 7px 12px;

    border-radius: 20px;

    background: rgba(53,217,255,.07);

    color: #35d9ff;

    font-size: 12px;
}

.notification.success .notification-status {

    color: #38e6a5;

    background: rgba(56,230,165,.07);
}

.notification.processing .notification-status {

    color: #ffc857;

    background: rgba(255,200,87,.07);
}

.notification-notes {

    margin-top: 12px;

    padding: 11px 13px;

    border-radius: 10px;

    background: rgba(255,255,255,.025);

    color: #8fa8bc;

    font-size: 13px;

    line-height: 1.7;
}

/* =========================
   لا توجد إشعارات
========================= */

.empty {

    text-align: center;

    padding: 70px 20px;

    background: rgba(10,28,45,.7);

    border: 1px solid rgba(53,217,255,.13);

    border-radius: 22px;
}

.empty-icon {

    width: 80px;

    height: 80px;

    margin: 0 auto 20px;

    border-radius: 25px;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 34px;

    color: #35d9ff;

    background: rgba(53,217,255,.07);

    border: 1px solid rgba(53,217,255,.16);
}

.empty h3 {

    font-size: 21px;

    margin-bottom: 10px;
}

.empty p {

    color: #8299ad;
}

/* =========================
   الترحيب
========================= */

.welcome {

    margin-bottom: 25px;

    padding: 18px 22px;

    border-radius: 15px;

    background: linear-gradient(
        90deg,
        rgba(53,217,255,.08),
        rgba(53,217,255,.02)
    );

    border: 1px solid rgba(53,217,255,.12);

    color: #a8c4d6;
}

.welcome strong {

    color: #35d9ff;
}

/* =========================
   Responsive
========================= */

@media (max-width: 800px) {

    .topbar {

        padding: 0 20px;

        height: 70px;
    }

    .logo {

        font-size: 17px;
    }

    .container {

        width: min(100% - 25px, 1150px);

        margin-top: 30px;
    }

    .page-header h1 {

        font-size: 29px;
    }

    .stats {

        grid-template-columns: 1fr;
    }

    .notification {

        padding: 18px;

        gap: 13px;
    }

    .notification-title {

        align-items: flex-start;

        flex-direction: column;

        gap: 5px;
    }

    .notification-date {

        font-size: 11px;
    }
}

@media (max-width: 480px) {

    .back-btn span {

        display: none;
    }

    .back-btn {

        width: 42px;

        height: 42px;

        padding: 0;

        display: flex;

        align-items: center;

        justify-content: center;
    }

    .notification {

        flex-direction: column;
    }

    .notification-icon {

        width: 55px;

        min-width: 55px;
    }
}

</style>

</head>

<body>

<!-- =========================
     الشريط العلوي
========================= -->

<header class="topbar">

    <div class="logo">

        <i class="fa-solid fa-city"></i>

        <span>المدينة الذكية</span>

    </div>

    <a href="index.php" class="back-btn">

        <span>العودة للرئيسية</span>

        <i class="fa-solid fa-arrow-left"></i>

    </a>

</header>


<!-- =========================
     المحتوى
========================= -->

<main class="container">

    <section class="page-header">

        <div class="small-title">
            SMART CITY • NOTIFICATIONS
        </div>

        <h1>
            مركز <span>الإشعارات</span>
        </h1>

        <p>
            تابع آخر التحديثات المتعلقة بطلباتك وخدماتك في المدينة الذكية.
        </p>

    </section>


    <div class="welcome">

        👋 أهلاً بك
        <strong><?= htmlspecialchars($user_name, ENT_QUOTES, "UTF-8") ?></strong>

        ، هنا ستجد آخر التحديثات المتعلقة بطلباتك.

    </div>


    <!-- =========================
         الإحصائيات
    ========================= -->

    <?php

    $totalNotifications = count($notifications);

    $completedCount = 0;

    $processingCount = 0;

    foreach ($notifications as $n) {

        if ($n["status"] === "مكتمل") {
            $completedCount++;
        }

        if ($n["status"] === "قيد المعالجة") {
            $processingCount++;
        }
    }

    ?>

    <section class="stats">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="fa-solid fa-bell"></i>
            </div>

            <div>

                <div class="stat-number">
                    <?= $totalNotifications ?>
                </div>

                <div class="stat-label">
                    إجمالي الإشعارات
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                <i class="fa-solid fa-spinner"></i>
            </div>

            <div>

                <div class="stat-number">
                    <?= $processingCount ?>
                </div>

                <div class="stat-label">
                    طلبات قيد المعالجة
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div>

                <div class="stat-number">
                    <?= $completedCount ?>
                </div>

                <div class="stat-label">
                    طلبات مكتملة
                </div>

            </div>

        </div>

    </section>


    <!-- =========================
         قائمة الإشعارات
    ========================= -->

    <div class="notifications-head">

        <h2>

            <i class="fa-solid fa-bell"></i>

            آخر الإشعارات

        </h2>

    </div>


    <section class="notification-list">

        <?php if (empty($notifications)): ?>

            <div class="empty">

                <div class="empty-icon">

                    <i class="fa-regular fa-bell-slash"></i>

                </div>

                <h3>
                    لا توجد إشعارات حالياً
                </h3>

                <p>
                    عندما يتم تحديث أحد طلباتك ستظهر الإشعارات هنا.
                </p>

            </div>

        <?php else: ?>

            <?php foreach ($notifications as $notification): ?>

                <article class="notification <?= htmlspecialchars($notification["type"], ENT_QUOTES, "UTF-8") ?>">

                    <div class="notification-icon">

                        <?= $notification["icon"] ?>

                    </div>


                    <div class="notification-content">

                        <div class="notification-title">

                            <h3>
                                <?= htmlspecialchars(
                                    $notification["service"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </h3>

                            <span class="notification-date">

                                <i class="fa-regular fa-clock"></i>

                                <?= htmlspecialchars(
                                    $notification["created_at"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>

                        </div>


                        <div class="notification-description">

                            <?= htmlspecialchars(
                                $notification["description"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </div>


                        <div class="notification-status">

                            <i class="fa-solid fa-circle-info"></i>

                            <?= htmlspecialchars(
                                $notification["statusText"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </div>


                        <?php if (!empty($notification["notes"])): ?>

                            <div class="notification-notes">

                                <strong>ملاحظات:</strong>

                                <?= htmlspecialchars(
                                    $notification["notes"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</main>

</body>

</html>