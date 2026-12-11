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
   جلب آخر 3 طلبات حقيقية
========================= */

$latestRequests = [];

if ($user_id > 0) {

    $stmt = $conn->prepare("

        SELECT id, service, description, status, created_at

        FROM requests

        WHERE user_id = ?

        ORDER BY id DESC

        LIMIT 3

    ");

    if ($stmt) {

        $stmt->bind_param("i", $user_id);

        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $latestRequests[] = $row;

        }

        $stmt->close();

    }

}

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>المنطقة السكنية | Smart City</title>

    <!-- Font Awesome -->

    <link

        rel="stylesheet"

        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"

    >

    <!-- CSS الخاص بالمنطقة السكنية -->

    <link rel="stylesheet" href="css/residential.css">

    <!-- تثبيت القائمة الجانبية على اليسار -->

    <style>

        /* ترك فراغ على يسار محتوى المنطقة لتصغير مساحة الصفحة مع إبقاء القائمة الرئيسية يمينًا */

        .main-content {

            margin-left: 75px !important;

            width: auto !important;

            box-sizing: border-box !important;

        }

        @media (max-width: 768px) {

            .main-content {

                margin-left: 0 !important;

                width: auto !important;

            }

        }

        /* ضبط صور بطاقات الخدمات فقط */

        .services-grid .service-card .service-image {

            width: 100%; height: 135px; overflow: hidden;

            position: relative; padding: 0 !important; margin: 0 !important;

        }

        .services-grid .service-card .service-image img {

            width: 100% !important; height: 100% !important;

            display: block !important; object-fit: cover !important;

            object-position: center center !important;

            margin: 0 !important; padding: 0 !important;

        }

        .services-grid .service-card .service-icon { display: none !important; }

        /* رأس المنطقة السكنية بدون صورة خلفية */
        .residential-hero-clean {
            width: 100%;
            min-height: 220px;
            margin: 0 0 28px;
            padding: 28px 34px 22px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 22px;
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            background: radial-gradient(circle at 12% 15%, rgba(53,217,255,.15), transparent 34%), linear-gradient(120deg, #082b46, #061a2d 58%, #0a3852);
            border: 1px solid rgba(53,217,255,.42);
            box-shadow: 0 8px 25px rgba(0,0,0,.22);
        }
        .residential-hero-clean::before,
        .residential-hero-clean::after {
            content: "";
            position: absolute;
            border: 1px solid rgba(53,217,255,.12);
            border-radius: 50%;
            pointer-events: none;
        }
        .residential-hero-clean::before { width: 210px; height: 210px; right: -65px; top: -115px; }
        .residential-hero-clean::after { width: 150px; height: 150px; left: -45px; bottom: -95px; }
        .residential-hero-heading {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 22px;
            position: relative;
            z-index: 1;
            text-align: center;
        }
        .residential-hero-icon {
            width: 76px; height: 76px; flex: 0 0 76px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 50%; color: #35d9ff; font-size: 34px;
            background: rgba(53,217,255,.11);
            border: 2px solid rgba(53,217,255,.75);
            box-shadow: 0 0 22px rgba(53,217,255,.12);
        }
        .residential-hero-text { position: relative; z-index: 1; }
        .residential-hero-kicker { display: block; color: #35d9ff; font-size: 13px; font-weight: 800; margin-bottom: 8px; }
        .residential-hero-text h1 { color: #f4fbff; font-size: 30px; font-weight: 900; margin: 0 0 8px; }
        .residential-hero-text p { color: #c5dceb; font-size: 15px; line-height: 1.8; margin: 0; }
        .residential-hero-slogan { display: flex; justify-content: center; gap: 16px; margin-top: 8px; color: #8fb8cf; font-size: 11px; direction: ltr; }
        .residential-hero-clean .hero-stats {
            width: 100%; position: relative; z-index: 1;
            display: grid; grid-template-columns: repeat(4, minmax(0,1fr));
            gap: 10px; margin: 0; padding: 0; background: transparent;
        }
        .residential-hero-clean .stat {
            min-width: 0; display: flex; align-items: center; justify-content: center;
            gap: 10px; padding: 12px 10px; border-radius: 11px;
            background: rgba(2,18,32,.48); border: 1px solid rgba(53,217,255,.2);
            color: #eaf7ff;
        }
        .residential-hero-clean .stat > i { color: #35d9ff; font-size: 21px; }
        .residential-hero-clean .stat strong { display: block; color: #fff; font-size: 18px; }
        .residential-hero-clean .stat span { display: block; color: #b8cfe0; font-size: 11px; margin-top: 3px; }
        @media (max-width: 700px) {
            .residential-hero-clean { padding: 22px 14px; }
            .residential-hero-heading { flex-direction: column; gap: 12px; }
            .residential-hero-text h1 { font-size: 22px; }
            .residential-hero-clean .hero-stats { grid-template-columns: repeat(2,minmax(0,1fr)); }
        }
    </style>

</head>

<body>

<!-- القائمة الجانبية المشتركة -->

<?php require_once __DIR__ . '/sidebar.php'; ?>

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

                placeholder="ابحث عن خدمة، موقع، أو أي شيء ..."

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

            <!-- بيانات المستخدم الحقيقية -->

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

            <!-- رأس المنطقة السكنية الجديد بدون صورة كبيرة -->

            <section class="residential-hero-clean">

                <div class="residential-hero-heading">

                    <div class="residential-hero-icon">
                        <i class="fa-solid fa-house-chimney-window"></i>
                    </div>

                    <div class="residential-hero-text">

                        <span class="residential-hero-kicker">
                            المنطقة السكنية | نابلس
                        </span>

                        <h1>المنطقة السكنية</h1>

                        <p>
                            منازلنا، مجتمعنا، مستقبلنا... نوفر لك خدمات سكنية متكاملة
                            لحياة أكثر راحة واستقراراً.
                        </p>

                        <div class="residential-hero-slogan">
                            <span>Smart Homes</span>
                            <span>Happy Communities</span>
                        </div>

                    </div>

                </div>

                <!-- إحصائيات المنطقة -->

                <div class="hero-stats">

                    <div class="stat">

                        <i class="fa-solid fa-building"></i>

                        <div>
                            <strong>12,450</strong>
                            <span>مبنى سكني</span>
                        </div>

                    </div>

                    <div class="stat">

                        <i class="fa-solid fa-city"></i>

                        <div>
                            <strong>8</strong>
                            <span>مجمعات سكنية</span>
                        </div>

                    </div>

                    <div class="stat">

                        <i class="fa-solid fa-leaf"></i>

                        <div>
                            <strong>24</strong>
                            <span>خدمة متاحة</span>
                        </div>

                    </div>

                    <div class="stat">

                        <i class="fa-solid fa-users"></i>

                        <div>
                            <strong>52,300</strong>
                            <span>مقيم في المنطقة</span>
                        </div>

                    </div>

                </div>

            </section>


            <!-- =========================
                 عنوان الخدمات
            ========================= -->

            <div class="section-heading">

                <div>

                    <h2>خدمات المنطقة السكنية</h2>

                    <span></span>

                </div>

                <p>كل خدماتك في مكان واحد</p>

            </div>


            <!-- =========================
                 الخدمات الثمانية
            ========================= -->

            <section class="services-grid">


                <!-- العقارات -->

                <a href="real-estate.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/real-estate.jpg"
                            alt="العقارات"
                        >

                        <div class="service-icon blue">

                            <i class="fa-solid fa-building"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>العقارات</h30>

                        <p>
                            ابحث عن عقار مناسب أو اعرض عقارك
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- المياه -->

                <a href="water.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/water.jpg"
                            alt="خدمات المياه"
                        >

                        <div class="service-icon cyan">

                            <i class="fa-solid fa-droplet"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>خدمات المياه</h30>

                        <p>
                            الإبلاغ عن مشاكل المياه ومتابعة الطلبات
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- الكهرباء -->

                <a href="electricity.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/electricity.jpg"
                            alt="خدمات الكهرباء"
                        >

                        <div class="service-icon yellow">

                            <i class="fa-solid fa-bolt"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>خدمات الكهرباء</h30>

                        <p>
                            الإبلاغ عن الانقطاع والمشاكل الكهربائية
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- النفايات -->

                <a href="waste.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/waste.jpg"
                            alt="إدارة النفايات"
                        >

                        <div class="service-icon green">

                            <i class="fa-solid fa-trash-can"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>إدارة النفايات</h30>

                        <p>
                            الإبلاغ عن النفايات ومتابعة الجمع
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- الصيانة -->

                <a href="maintenance.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/maintenance.jpg"
                            alt="طلبات الصيانة"
                        >

                        <div class="service-icon purple">

                            <i class="fa-solid fa-wrench"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>طلبات الصيانة</h30>

                        <p>
                            طلب صيانة للمرافق العامة والخاصة
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- أخبار الحي -->

                <a href="news.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/news.jpg"
                            alt="أخبار الحي"
                        >

                        <div class="service-icon orange">

                            <i class="fa-solid fa-bullhorn"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>أخبار الحي</h30>

                        <p>
                            تابع آخر الأخبار والإعلانات
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- طلباتي -->

                <a href="requests.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/requests.jpg"
                            alt="طلباتي"
                        >

                        <div class="service-icon blue">

                            <i class="fa-solid fa-clipboard-list"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>طلباتي</h30>

                        <p>
                            متابعة جميع طلباتك ومعاملاتك
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


                <!-- خريطة المنطقة -->

                <a href="residential-map.php" class="service-card">

                    <div class="service-image">

                        <img
                            src="images/map.jpg"
                            alt="خريطة المنطقة"
                        >

                        <div class="service-icon teal">

                            <i class="fa-solid fa-map-location-dot"></i>

                        </div>

                    </div>


                    <div class="service-info">

                        <h30>خريطة المنطقة</h30>

                        <p>
                            استعرض المواقع والخدمات داخل منطقتك
                        </p>

                    </div>


                    <div class="service-arrow">

                        <i class="fa-solid fa-arrow-left"></i>

                    </div>

                </a>


            </section>
                        <!-- =========================
                 آخر الطلبات الحقيقية
            ========================= -->

            <section class="requests-box">

                <div class="requests-header">

                    <h2>آخر طلباتك</h2>

                    <a href="requests.php">
                        عرض الكل
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>

                </div>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الخدمة</th>
                                <th>الوصف</th>
                                <th>التاريخ</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (count($latestRequests) > 0): ?>

                            <?php foreach ($latestRequests as $request): ?>

                                <?php

                                $service = $request["service"];
                                $description = $request["description"];
                                $status = $request["status"];

                                /* تحديد أيقونة الخدمة */

                                if (
                                    strpos($service, "مياه") !== false ||
                                    strpos($service, "تسرب") !== false
                                ) {

                                    $icon = "fa-droplet";
                                    $iconClass = "water-icon";

                                } elseif (
                                    strpos($service, "كهرباء") !== false
                                ) {

                                    $icon = "fa-bolt";
                                    $iconClass = "electricity-icon";

                                } elseif (
                                    strpos($service, "نفايات") !== false ||
                                    strpos($service, "حاوية") !== false
                                ) {

                                    $icon = "fa-trash-can";
                                    $iconClass = "waste-icon";

                                } elseif (
                                    strpos($service, "صيانة") !== false
                                ) {

                                    $icon = "fa-wrench";
                                    $iconClass = "maintenance-icon";

                                } elseif (
                                    strpos($service, "عقار") !== false
                                ) {

                                    $icon = "fa-building";
                                    $iconClass = "water-icon";

                                } else {

                                    $icon = "fa-file-lines";
                                    $iconClass = "water-icon";

                                }

                                /* تحديد شكل الحالة */

                                if ($status === "مكتمل") {

                                    $statusClass = "completed";

                                } elseif ($status === "قيد المعالجة") {

                                    $statusClass = "processing";

                                } elseif ($status === "قيد الانتظار") {

                                    $statusClass = "received";

                                } elseif ($status === "مرفوض") {

                                    $statusClass = "rejected";

                                } else {

                                    $statusClass = "processing";

                                }

                                /* تنسيق التاريخ */

                                $date = date(
                                    "Y/m/d",
                                    strtotime($request["created_at"])
                                );

                                /* رقم الطلب */

                                $requestNumber =
                                    "REQ-" .
                                    str_pad(
                                        $request["id"],
                                        4,
                                        "0",
                                        STR_PAD_LEFT
                                    );

                                ?>

                                <tr>

                                    <td>
                                        #<?php echo $requestNumber; ?>
                                    </td>

                                    <td>

                                        <i
                                            class="fa-solid <?php echo $icon; ?> <?php echo $iconClass; ?>"
                                        ></i>

                                        <?php

                                        echo htmlspecialchars(
                                            $service,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                        ?>

                                    </td>

                                    <td>

                                        <?php

                                        echo htmlspecialchars(
                                            $description,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        );

                                        ?>

                                    </td>

                                    <td>
                                        <?php echo $date; ?>
                                    </td>

                                    <td>

                                        <span class="status <?php echo $statusClass; ?>">

                                            <?php

                                            echo htmlspecialchars(
                                                $status,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            );

                                            ?>

                                        </span>

                                    </td>

                                    <td>

                                        <button
                                            type="button"
                                            onclick="showRequestDetails(
                                                '<?php echo htmlspecialchars($requestNumber, ENT_QUOTES, "UTF-8"); ?>',
                                                '<?php echo htmlspecialchars($description, ENT_QUOTES, "UTF-8"); ?>'
                                            )"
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
                                        class="fa-solid fa-inbox"
                                        style="
                                            font-size:30px;
                                            color:#35d9ff;
                                            display:block;
                                            margin-bottom:10px;
                                        "
                                    ></i>

                                    لا توجد طلبات حتى الآن

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

        <!-- تم حذف العمود الجانبي (الطقس والبلاغ السريع والخريطة والبطاقة) حسب طلبك -->

    </section>

</main>


<!-- =========================
     عرض تفاصيل الطلب
========================= -->

<script>

function showRequestDetails(requestNumber, description) {

    alert(
        "رقم الطلب: " +
        requestNumber +
        "\n\n" +
        "تفاصيل الطلب:\n" +
        description
    );

}

</script>


<?php

$conn->close();

?>

</body>

</html>