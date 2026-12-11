<?php

session_start();

/* =========================
   الاتصال بقاعدة البيانات
========================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

/* =========================
   المستخدم الحالي
========================= */

$user_id = $_SESSION["user_id"] ?? 0;

$userName = "زائر";
$userRole = "مواطن";

/* =========================
   جلب بيانات المستخدم الحالي
========================= */

if ($user_id > 0) {
    $userStmt = $conn->prepare("
        SELECT name, role
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    if ($userStmt) {
        $userStmt->bind_param("i", $user_id);
        $userStmt->execute();

        $userResult = $userStmt->get_result();

        if ($userResult->num_rows === 1) {
            $userData = $userResult->fetch_assoc();
            $userName = $userData["name"];

            if ($userData["role"] === "admin") {
                $userRole = "مدير";
            } elseif ($userData["role"] === "employee") {
                $userRole = "موظف";
            } elseif ($userData["role"] === "citizen") {
                $userRole = "مواطن";
            } else {
                $userRole = $userData["role"];
            }
        }

        $userStmt->close();
    }
}

/* =========================
   جلب منتجات سلة المشتريات
========================= */

$cartItems = [];

if ($user_id > 0) {
    $cartStmt = $conn->prepare("
        SELECT
            id,
            product_id,
            product_name,
            price,
            image,
            quantity,
            size,
            color
        FROM cart
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 3
    ");

    if ($cartStmt) {
        $cartStmt->bind_param("i", $user_id);
        $cartStmt->execute();

        $cartResult = $cartStmt->get_result();

        while ($row = $cartResult->fetch_assoc()) {
            $cartItems[] = $row;
        }

        $cartStmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المنطقة التجارية | Smart City</title>

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <!-- نفس CSS الخاص بالمنطقة السكنية -->
    <link rel="stylesheet" href="css/residential.css">

    <!-- =========================
         تعديلات صور الصناديق
    ========================= -->
    <style>
        /*
         * جعل مساحة الصورة ثابتة
         * حتى تكون جميع الصور بنفس الحجم
         */
        .services-grid .service-card .service-image {
            width: 100%;
            height: 190px;
            overflow: hidden;
            position: relative;
            padding: 0 !important;
            margin: 0 !important;
        }

        /*
         * جعل الصورة تملأ الصندوق بالكامل
         */
        .services-grid .service-card .service-image img {
            width: 100% !important;
            height: 100% !important;
            display: block !important;
            object-fit: cover !important;
            object-position: center center !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /*
         * إخفاء الأيقونات الموجودة فوق الصور
         */
        .services-grid .service-card .service-icon {
            display: none !important;
        }

        /* =========================
           تثبيت القائمة الجانبية
        ========================= */
        .sidebar {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            left: auto !important;
            width: 250px !important;
            height: 100vh !important;
            z-index: 1000 !important;
        }

        @media (max-width: 900px) {
            .sidebar {
                width: 220px !important;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
                right: auto !important;
                left: auto !important;
            }
        }

        /* إزالة بطاقات الطقس والتسوق السريع والخريطة والبطاقة الترويجية */
        .right-column {
            display: none !important;
        }

        /* جعل المحتوى الرئيسي يأخذ المساحة المتاحة */
        .page-layout {
            display: block !important;
            width: 100% !important;
        }

        .center-column {
            width: 100% !important;
            min-width: 0 !important;
        }

        .main-content {
            margin-right: 250px !important;
            margin-left: 55px !important;
            width: calc(100% - 305px) !important;
            box-sizing: border-box !important;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-right: 220px !important;
                margin-left: 25px !important;
                width: calc(100% - 245px) !important;
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin: 0 !important;
                width: 100% !important;
            }
        }

        /* تكبير أسماء أقسام المنطقة التجارية فقط */
        .services-grid .service-card .service-info h3 {
            font-size: 23px !important;
            line-height: 1.6 !important;
            font-weight: 800 !important;
        }

        @media (max-width: 700px) {
            .services-grid .service-card .service-info h3 {
                font-size: 21px !important;
            }
        }
            </style>
</head>

<body>

<!-- =========================
     الشريط الجانبي
========================= -->

<aside class="sidebar">

    <div class="logo">

        <div class="logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <h2>SMART CITY</h2>

        <span>A Better Tomorrow</span>

    </div>


    <nav class="side-menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>

        <a href="residential.php">
            <i class="fa-solid fa-house-chimney"></i>
            <span>المنطقة السكنية</span>
        </a>

        <a href="healthcare.php">
            <i class="fa-solid fa-heart-pulse"></i>
            <span>المنطقة الصحية</span>
        </a>

        <a href="education.php">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>منطقة التعليم</span>
        </a>

        <a href="transportation.php">
            <i class="fa-solid fa-car"></i>
            <span>النقل والمرور</span>
        </a>

        <!-- المنطقة التجارية -->
        <a href="commercial.php" class="active">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>المنطقة التجارية</span>
        </a>

        <a href="environmental.php">
            <i class="fa-solid fa-leaf"></i>
            <span>المنطقة البيئية</span>
        </a>

        <a href="emergency.php">
            <i class="fa-solid fa-shield-halved"></i>
            <span>الأمن والطوارئ</span>
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-building-columns"></i>
            <span>مركز المدينة</span>
        </a>

        <div class="menu-line"></div>

        <a href="map.php">
            <i class="fa-solid fa-map"></i>
            <span>خريطة المدينة</span>
        </a>

        <a href="notifications.php" class="notification-link">
            <i class="fa-solid fa-bell"></i>
            <span>الإشعارات</span>
            <b>3</b>
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-user"></i>
            <span>الملف الشخصي</span>
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i>
            <span>الإعدادات</span>
        </a>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>تسجيل الخروج</span>
        </a>

    </nav>


    <div class="sidebar-footer">

        <strong>مدينتنا.. مستقبل أفضل</strong>

        <small>Our City .. A Smarter Tomorrow</small>

    </div>

</aside>


<!-- =========================
     المحتوى الرئيسي
========================= -->

<main class="main-content">

    <!-- =========================
         الشريط العلوي
    ========================= -->

    <header class="topbar">

        <div class="search-box">

            <input
                type="text"
                placeholder="ابحث عن منتج، متجر، أو أي شيء ..."
            >

            <i class="fa-solid fa-magnifying-glass"></i>

        </div>


        <div class="top-actions">

            <div class="top-notification">

                <i class="fa-regular fa-bell"></i>

                <span>3</span>

            </div>


            <div class="language">

                <i class="fa-solid fa-globe"></i>

                <span>AR</span>

            </div>


            <!-- بيانات المستخدم -->

            <div class="user-info">

                <div>

                    <strong>
                        <?php
                        echo htmlspecialchars(
                            $userName,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </strong>

                    <small>
                        <?php
                        echo htmlspecialchars(
                            $userRole,
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </small>

                </div>


                <div class="user-avatar">

                    <i class="fa-solid fa-user"></i>

                </div>

            </div>

        </div>

    </header>


    <!-- =========================
         جسم الصفحة
    ========================= -->

    <section class="page-layout">

        <!-- =========================
             القسم الرئيسي
        ========================= -->

        <div class="center-column">
                        <!-- =========================
                 هيدر المنطقة التجارية الجديد
            ========================= -->

            <style>
                .commercial-hero {
                    position: relative;
                    width: 100%;
                    min-height: 300px;
                    padding: 38px;
                    margin-bottom: 35px;
                    box-sizing: border-box;
                    overflow: hidden;
                    border-radius: 22px;
                    background:
                        radial-gradient(circle at 15% 20%, rgba(53,217,255,.20), transparent 35%),
                        linear-gradient(120deg, #06182b, #0a3150 60%, #07516a);
                    border: 1px solid rgba(53,217,255,.25);
                    box-shadow: 0 12px 35px rgba(0,0,0,.22);
                    display: flex;
                    align-items: center;
                }

                .commercial-hero::before {
                    content: "";
                    position: absolute;
                    width: 280px;
                    height: 280px;
                    border: 1px solid rgba(53,217,255,.16);
                    border-radius: 50%;
                    left: -75px;
                    top: -95px;
                    box-shadow:
                        0 0 0 25px rgba(53,217,255,.035),
                        0 0 0 55px rgba(53,217,255,.025);
                }

                .commercial-hero-content {
                    position: relative;
                    z-index: 2;
                    width: 100%;
                }

                .commercial-hero-title {
                    display: flex;
                    align-items: center;
                    gap: 20px;
                    margin-bottom: 18px;
                }

                .commercial-hero-icon {
                    width: 75px;
                    height: 75px;
                    min-width: 75px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 20px;
                    background: rgba(53,217,255,.13);
                    border: 1px solid rgba(53,217,255,.45);
                    color: #35d9ff;
                    font-size: 34px;
                    box-shadow: 0 0 25px rgba(53,217,255,.12);
                }

                .commercial-hero h1 {
                    color: #fff;
                    font-size: 32px;
                    font-weight: 900;
                    margin: 0 0 8px;
                }

                .commercial-hero .welcome-text {
                    color: #c4e3f3;
                    font-size: 16px;
                    line-height: 1.9;
                    margin: 0;
                }

                .commercial-hero-slogan {
                    color: #35d9ff;
                    font-size: 13px;
                    font-weight: 700;
                    letter-spacing: 1.5px;
                    margin-top: 18px;
                    direction: ltr;
                    text-align: right;
                }

                .commercial-stats {
                    display: grid;
                    grid-template-columns: repeat(4, minmax(0, 1fr));
                    gap: 13px;
                    margin-top: 28px;
                }

                .commercial-stat {
                    padding: 15px 12px;
                    text-align: center;
                    border-radius: 14px;
                    background: rgba(255,255,255,.055);
                    border: 1px solid rgba(255,255,255,.10);
                }

                .commercial-stat strong {
                    display: block;
                    color: #35d9ff;
                    font-size: 24px;
                    font-weight: 900;
                    margin-bottom: 5px;
                }

                .commercial-stat span {
                    color: #d5e8f3;
                    font-size: 13px;
                }

                @media (max-width: 700px) {
                    .commercial-hero {
                        padding: 25px 18px;
                        min-height: auto;
                    }

                    .commercial-hero-title {
                        align-items: flex-start;
                        gap: 13px;
                    }

                    .commercial-hero-icon {
                        width: 58px;
                        height: 58px;
                        min-width: 58px;
                        font-size: 26px;
                    }

                    .commercial-hero h1 {
                        font-size: 24px;
                    }

                    .commercial-hero .welcome-text {
                        font-size: 14px;
                    }

                    .commercial-stats {
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                    }

                    .commercial-stat strong {
                        font-size: 21px;
                    }
                }
            </style>


            <section class="commercial-hero">

                <div class="commercial-hero-content">

                    <div class="commercial-hero-title">

                        <div class="commercial-hero-icon">
                            <i class="fa-solid fa-cart-shopping"></i>
                        </div>

                        <div>

                            <h1>مرحبًا بك في المنطقة التجارية</h1>

                            <p class="welcome-text">
                                اكتشف عالمًا متكاملًا من التسوق والخدمات التجارية،
                                وتصفّح المنتجات والمتاجر واستمتع بتجربة تسوق ذكية
                                وسهلة من مكان واحد.
                            </p>

                        </div>

                    </div>

                    <div class="commercial-hero-slogan">
                        SMART SHOPPING • BETTER CHOICES
                    </div>


                    <div class="commercial-stats">

                        <div class="commercial-stat">
                            <strong>8</strong>
                            <span>أقسام تجارية</span>
                        </div>

                        <div class="commercial-stat">
                            <strong>
                                <i class="fa-solid fa-bag-shopping"></i>
                            </strong>
                            <span>تسوق إلكتروني</span>
                        </div>

                        <div class="commercial-stat">
                            <strong>
                                <i class="fa-solid fa-cart-arrow-down"></i>
                            </strong>
                            <span>سلة مشتريات</span>
                        </div>

                        <div class="commercial-stat">
                            <strong>
                                <i class="fa-solid fa-truck-fast"></i>
                            </strong>
                            <span>خدمة التوصيل</span>
                        </div>

                    </div>

                </div>

            </section>


            <!-- =========================
                 عنوان الخدمات
            ========================= -->

            <div class="section-heading">

                <div>
                    <h2>أقسام المنطقة التجارية</h2>
                    <span></span>
                </div>

                <p>كل احتياجاتك في مكان واحد</p>

            </div>


            <!-- =========================
                 الأقسام التجارية الثمانية
            ========================= -->

            <section class="services-grid">

                <!-- 1 - الملابس -->

                <a href="clothes.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/clothes.jpg"
                            alt="الملابس"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الملابس</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 2 - الأدوات المنزلية -->

                <a href="home-tools.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/home-tools.jpg"
                            alt="الأدوات المنزلية"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الأدوات المنزلية</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 3 - الأحذية -->

                <a href="shoes.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/shoes.jpg"
                            alt="الأحذية"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الأحذية</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 4 - الطعام والشراب -->

                <a href="food-drinks.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/food-drinks.jpg"
                            alt="الطعام والشراب"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الطعام والشراب</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 5 - الإكسسوارات والشنط -->

                <a href="accessories.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/accessories.jpg"
                            alt="الإكسسوارات والشنط"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الإكسسوارات والشنط</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 6 - الأدوات الكهربائية -->

                <a href="electrical.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/electrical.jpg"
                            alt="الأدوات الكهربائية"
                        >
                    </div>

                    <div class="service-info">
                        <h3>الأدوات الكهربائية</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 7 - سلة المشتريات -->

                <a href="cart.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/cart.jpg"
                            alt="سلة المشتريات"
                        >
                    </div>

                    <div class="service-info">
                        <h3>سلة المشتريات</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>


                <!-- 8 - التوصيل -->

                <a href="delivery.php" class="service-card">

                    <div class="service-image">
                        <img
                            src="images/delivery.jpg"
                            alt="التوصيل"
                        >
                    </div>

                    <div class="service-info">
                        <h3>التوصيل</h3>
                    </div>

                    <div class="service-arrow">
                        <i class="fa-solid fa-arrow-left"></i>
                    </div>

                </a>

            </section>
                        <!-- =========================
                 سلة المشتريات
            ========================= -->

            <section class="requests-box">

                <div class="requests-header">

                    <h2>سلة مشترياتك</h2>

                    <a href="cart.php">
                        عرض السلة
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>

                </div>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>
                                <th>#</th>
                                <th>المنتج</th>
                                <th>السعر</th>
                                <th>الكمية</th>
                                <th>المجموع</th>
                                <th>الإجراءات</th>
                            </tr>

                        </thead>


                        <tbody>

                        <?php if (count($cartItems) > 0): ?>

                            <?php foreach ($cartItems as $item): ?>

                                <?php
                                $itemTotal =
                                    (float)$item["price"] *
                                    (int)$item["quantity"];
                                ?>

                                <tr>

                                    <td>
                                        #<?php echo (int)$item["id"]; ?>
                                    </td>


                                    <td>

                                        <i class="fa-solid fa-cart-shopping water-icon"></i>

                                        <?php
                                        echo htmlspecialchars(
                                            $item["product_name"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );
                                        ?>


                                        <?php if (
                                            !empty($item["size"]) ||
                                            !empty($item["color"])
                                        ): ?>

                                            <br>

                                            <small
                                                style="
                                                    color:#8da3af;
                                                    margin-right:25px;
                                                "
                                            >

                                                <?php if (!empty($item["size"])): ?>

                                                    المقاس:

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["size"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    );
                                                    ?>

                                                <?php endif; ?>


                                                <?php if (
                                                    !empty($item["size"]) &&
                                                    !empty($item["color"])
                                                ): ?>
                                                    -
                                                <?php endif; ?>


                                                <?php if (!empty($item["color"])): ?>

                                                    اللون:

                                                    <?php
                                                    echo htmlspecialchars(
                                                        $item["color"],
                                                        ENT_QUOTES,
                                                        "UTF-8"
                                                    );
                                                    ?>

                                                <?php endif; ?>

                                            </small>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <?php
                                        echo number_format(
                                            (float)$item["price"],
                                            2
                                        );
                                        ?>

                                    </td>


                                    <td>
                                        <?php echo (int)$item["quantity"]; ?>
                                    </td>


                                    <td>

                                        <?php
                                        echo number_format(
                                            $itemTotal,
                                            2
                                        );
                                        ?>

                                    </td>


                                    <td>

                                        <button
                                            type="button"
                                            onclick="window.location.href='cart.php'"
                                        >
                                            عرض
                                        </button>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="6"
                                    style="
                                        text-align:center;
                                        padding:35px;
                                        color:#8da3af;
                                    "
                                >

                                    <i
                                        class="fa-solid fa-cart-shopping"
                                        style="
                                            font-size:30px;
                                            color:#35d9ff;
                                            display:block;
                                            margin-bottom:10px;
                                        "
                                    ></i>

                                    سلة المشتريات فارغة حاليًا

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

    </section>

</main>


<?php

$conn->close();

?>

</body>

</html>