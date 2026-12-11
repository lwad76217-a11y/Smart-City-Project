<?php

session_start();

/* =========================
   بيانات المستخدم الحالي
========================= */

$isLoggedIn = isset($_SESSION["user_id"]);

$userName = $_SESSION["user_name"] ?? "";
$userRole = $_SESSION["user_role"] ?? "";

/* تحويل نوع الحساب إلى اسم عربي */

if ($userRole === "citizen") {
    $roleName = "مواطن";
} elseif ($userRole === "employee") {
    $roleName = "موظف";
} elseif ($userRole === "admin") {
    $roleName = "مدير النظام";
} else {
    $roleName = "مستخدم";
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SMART CITY | المدينة الذكية</title>

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <!-- CSS -->
    <link rel="stylesheet" href="css/style.css">

    <style>
        html {
            scroll-behavior: smooth;
        }
    </style>

</head>

<body>


<?php require_once __DIR__ . '/sidebar.php'; ?>


<!-- =====================================================
     الصفحة الرئيسية
===================================================== -->

<div class="smart-city-page">


    <!-- =================================================
         NAVBAR
    ================================================== -->

    <header class="navbar">


        <nav class="nav-links">

            <a href="index.php" class="active">
                الرئيسية
            </a>

            <a href="services.php">
                الخدمات
            </a>

            <!-- تم تعديل هذا الرابط -->
            <a href="index.php#zones">
                المناطق
            </a>

            <a href="map.php">
                الخريطة
            </a>

            <a href="about.php">
                عن المدينة
            </a>

            <a href="contact.php">
                تواصل معنا
            </a>

        </nav>


        <div class="nav-actions">


            <!-- التنبيهات -->

            <button
                class="notification"
                onclick="window.location.href='notifications.php'"
            >

                <i class="fa-regular fa-bell"></i>

                <span class="notification-number">
                    3
                </span>

            </button>


            <!-- اسم المستخدم -->

            <?php if ($isLoggedIn): ?>

                <div
                    class="user-info"
                    style="
                        display:flex;
                        flex-direction:column;
                        align-items:flex-start;
                        justify-content:center;
                        margin-left:8px;
                        margin-right:8px;
                        line-height:1.2;
                        text-align:right;
                    "
                >

                    <strong
                        style="
                            font-size:14px;
                            color:#ffffff;
                            white-space:nowrap;
                        "
                    >
                        <?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?>
                    </strong>

                    <small
                        style="
                            font-size:11px;
                            color:rgba(255,255,255,.70);
                            white-space:nowrap;
                        "
                    >
                        <?php echo htmlspecialchars($roleName, ENT_QUOTES, "UTF-8"); ?>
                    </small>

                </div>

            <?php endif; ?>


            <!-- زر تسجيل الدخول -->

            <button
                class="nav-login"
                onclick="window.location.href='login.php'"
            >

                <span>
                    تسجيل الدخول
                </span>

                <i class="fa-solid fa-user"></i>

            </button>


        </div>


    </header>


    <!-- =================================================
         HERO
    ================================================== -->

    <main class="hero">


        <div class="hero-overlay"></div>


        <!-- النص الرئيسي -->

        <section class="hero-content">


            <div class="small-title">


                <span></span>

            </div>


            <h1>

                Smart

                <span>
                    city (sc)
                </span>

            </h1>


            <h2>
                حياة أسهل .. لمجتمع أكثر إشراقًا
            </h2>


            <p>

      


            <!-- أزرار الصفحة -->

            <div class="hero-buttons">


                <button
                    class="explore-button"
                    onclick="document.querySelector('.zones').scrollIntoView({behavior:'smooth'})"
                >

                    <span>
                        استكشف المدينة
                    </span>

                    <i class="fa-regular fa-map"></i>

                </button>


                <!-- زر تسجيل الدخول -->

                <button
                    class="hero-login-button"
                    onclick="window.location.href='login.php'"
                >

                    <span>
                        تسجيل الدخول
                    </span>

                    <i class="fa-solid fa-user"></i>

                </button>


            </div>


        </section>


        <!-- الرسالة الجانبية -->

        <div class="right-message">

            <span></span>

            <p>
                مدينتنا ..
            </p>

            <strong>
                مستقبل أكثر إشراقًا
            </strong>

            <span></span>

        </div>


        <!-- =================================================
             المناطق الثمانية
        ================================================== -->

        <!-- تمت إضافة id="zones" فقط هنا -->

        <section class="zones" id="zones">


            <!-- 1 السكنية -->

            <button
                class="zone-card residential"
                onclick="window.location.href='residential.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-house"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            المنطقة السكنية
                        </h3>

                        <p>
                            مجتمعات مريحة وآمنة
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 2 الصحية -->

            <button
                class="zone-card healthcare"
                onclick="window.location.href='healthcare.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-heart-pulse"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            المنطقة الصحية
                        </h3>

                        <p>
                            رعاية أفضل لحياة صحية
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 3 التعليمية -->

            <button
                class="zone-card education"
                onclick="window.location.href='education.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-graduation-cap"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            المنطقة التعليمية
                        </h3>

                        <p>
                            تعليم ذكي .. لمستقبل مشرق
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 4 النقل -->

            <button
                class="zone-card transportation"
                onclick="window.location.href='transportation.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-car-side"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            النقل والمرور
                        </h3>

                        <p>
                            حركة أسهل ومدينة أكثر انسيابية
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 5 التجارية -->

            <button
                class="zone-card commercial"
                onclick="window.location.href='commercial.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-cart-shopping"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            المنطقة التجارية
                        </h3>

                        <p>
                            فرص أكبر واقتصاد أقوى
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 6 البيئية -->

            <button
                class="zone-card environmental"
                onclick="window.location.href='environmental.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-leaf"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            المنطقة البيئية
                        </h3>

                        <p>
                            بيئة نظيفة .. لحياة أفضل
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 7 الأمن والطوارئ -->

            <button
                class="zone-card emergency"
                onclick="window.location.href='emergency.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-shield-halved"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            الأمن والطوارئ
                        </h3>

                        <p>
                            مجتمع آمن على مدار الساعة
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


            <!-- 8 مركز المدينة -->

            <button
                class="zone-card city-center"
                onclick="window.location.href='city-center.php'"
            >

                <div class="zone-overlay"></div>

                <div class="zone-content">

                    <div class="zone-icon">

                        <i class="fa-solid fa-city"></i>

                    </div>

                    <div class="zone-text">

                        <h3>
                            مركز المدينة
                        </h3>

                        <p>
                            قلب المدينة النابض
                        </p>

                    </div>

                    <div class="zone-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </div>

            </button>


        </section>


    </main>


    <!-- =================================================
         الإحصائيات
    ================================================== -->

    <section class="statistics">


        <div class="stat-item">

            <i class="fa-solid fa-users"></i>

            <div>

                <strong>
                    +100K
                </strong>

                <span>
                    مواطن سعيد
                </span>

            </div>

        </div>


        <div class="stat-line"></div>


        <div class="stat-item">

            <i class="fa-solid fa-tree"></i>

            <div>

                <strong>
                    +50
                </strong>

                <span>
                    مناطق خضراء
                </span>

            </div>

        </div>


        <div class="stat-line"></div>


        <div class="stat-item">

            <i class="fa-solid fa-gear"></i>

            <div>

                <strong>
                    +200
                </strong>

                <span>
                    خدمة رقمية
                </span>

            </div>

        </div>


        <div class="stat-line"></div>


        <div class="stat-item">

            <i class="fa-regular fa-heart"></i>

            <div>

                <strong>
                    +8
                </strong>

                <span>
                    مناطق رئيسية
                </span>

            </div>

        </div>


        <div class="future-text">

            "معًا .. نصنع مدينة أفضل للأجيال القادمة"

        </div>


    </section>


</div>


</body>
</html>