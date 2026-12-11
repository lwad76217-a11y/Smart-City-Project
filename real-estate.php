<?php

/* =====================================================
   SESSION - بيانات المستخدم المسجل دخول
===================================================== */

session_start();

$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "مواطن";

if ($userRole === "citizen") {
    $roleName = "مواطن";
} elseif ($userRole === "employee") {
    $roleName = "موظف";
} elseif ($userRole === "admin") {
    $roleName = "مدير النظام";
} else {
    $roleName = "";
}


/* =====================================================
   DATABASE
===================================================== */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$sql = "SELECT * FROM properties ORDER BY id ASC";
$result = $conn->query($sql);


/*
|--------------------------------------------------------------------------
| بيانات إضافية للعرض
|--------------------------------------------------------------------------
| جدول properties الحالي يحتوي على:
| id, title, location, type, status, price, image
|
| أما تفاصيل مثل الغرف والمساحة فهي محفوظة هنا مؤقتًا
| إلى أن نضيفها لاحقًا إلى قاعدة البيانات.
|--------------------------------------------------------------------------
*/

$extraDetails = [

    1 => [
        "detail1" => "3 غرف",
        "icon1" => "fa-bed",
        "detail2" => "2 حمام",
        "icon2" => "fa-bath",
        "detail3" => "140 م²",
        "icon3" => "fa-ruler-combined"
    ],

    2 => [
        "detail1" => "5 غرف",
        "icon1" => "fa-bed",
        "detail2" => "4 حمام",
        "icon2" => "fa-bath",
        "detail3" => "320 م²",
        "icon3" => "fa-ruler-combined"
    ],

    3 => [
        "detail1" => "5 مكاتب",
        "icon1" => "fa-door-open",
        "detail2" => "2 حمام",
        "icon2" => "fa-bath",
        "detail3" => "180 م²",
        "icon3" => "fa-ruler-combined"
    ],

    4 => [
        "detail1" => "4 طوابق",
        "icon1" => "fa-building",
        "detail2" => "20 موقف",
        "icon2" => "fa-car",
        "detail3" => "650 م²",
        "icon3" => "fa-ruler-combined"
    ],

    5 => [
        "detail1" => "2 غرف",
        "icon1" => "fa-bed",
        "detail2" => "2 حمام",
        "icon2" => "fa-bath",
        "detail3" => "120 م²",
        "icon3" => "fa-ruler-combined"
    ],

    6 => [
        "detail1" => "3 غرف",
        "icon1" => "fa-bed",
        "detail2" => "3 حمام",
        "icon2" => "fa-bath",
        "detail3" => "210 م²",
        "icon3" => "fa-ruler-combined"
    ],

    7 => [
        "detail1" => "6 مكاتب",
        "icon1" => "fa-door-open",
        "detail2" => "20 موظف",
        "icon2" => "fa-users",
        "detail3" => "250 م²",
        "icon3" => "fa-ruler-combined"
    ],

    8 => [
        "detail1" => "6 غرف",
        "icon1" => "fa-bed",
        "detail2" => "5 حمام",
        "icon2" => "fa-bath",
        "detail3" => "420 م²",
        "icon3" => "fa-ruler-combined"
    ],

    9 => [
        "detail1" => "2 غرف",
        "icon1" => "fa-bed",
        "detail2" => "2 حمام",
        "icon2" => "fa-bath",
        "detail3" => "135 م²",
        "icon3" => "fa-ruler-combined"
    ],

    10 => [
        "detail1" => "900 م²",
        "icon1" => "fa-ruler-combined",
        "detail2" => "شارع رئيسي",
        "icon2" => "fa-road",
        "detail3" => "خدمات متوفرة",
        "icon3" => "fa-bolt"
    ],

    11 => [
        "detail1" => "5 غرف",
        "icon1" => "fa-bed",
        "detail2" => "مسبح",
        "icon2" => "fa-water",
        "detail3" => "500 م²",
        "icon3" => "fa-ruler-combined"
    ],

    12 => [
        "detail1" => "4 غرف",
        "icon1" => "fa-bed",
        "detail2" => "3 حمام",
        "icon2" => "fa-bath",
        "detail3" => "280 م²",
        "icon3" => "fa-ruler-combined"
    ]

];

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>العقارات | Smart City</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="css/real-estate.css">

</head>


<body>


<!-- =====================================================
     SIDEBAR
===================================================== -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <i class="fa-solid fa-city"></i>

        <h2>SMART CITY</h2>

    </div>


    <div class="sidebar-line"></div>


    <nav>

        <a href="index.php">

            <i class="fa-solid fa-house"></i>

            <span>الرئيسية</span>

        </a>


        <a href="residential.php" class="active">

            <i class="fa-solid fa-building"></i>

            <span>المنطقة السكنية</span>

        </a>


        <a href="healthcare.php">

            <i class="fa-solid fa-heart-pulse"></i>

            <span>المنطقة الصحية</span>

        </a>


        <a href="education.php">

            <i class="fa-solid fa-school"></i>

            <span>منطقة التعليم</span>

        </a>


        <a href="transportation.php">

            <i class="fa-solid fa-car"></i>

            <span>النقل والمرور</span>

        </a>


        <a href="commercial.php">

            <i class="fa-solid fa-store"></i>

            <span>المنطقة التجارية</span>

        </a>


        <a href="environmental.php">

            <i class="fa-solid fa-leaf"></i>

            <span>المنطقة البيئية</span>

        </a>


        <a href="emergency.php">

            <i class="fa-solid fa-triangle-exclamation"></i>

            <span>الأمن والطوارئ</span>

        </a>


        <a href="city-center.php">

            <i class="fa-solid fa-city"></i>

            <span>مركز المدينة</span>

        </a>


        <div class="sidebar-separator"></div>


        <a href="map.php">

            <i class="fa-solid fa-map-location-dot"></i>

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

</aside>


<!-- =====================================================
     MAIN
===================================================== -->

<main class="main-content">


    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-title">

            <i class="fa-solid fa-building"></i>

            <h1>العقارات</h1>

        </div>


        <div class="user-info">

            <div class="user-avatar">

                <i class="fa-solid fa-user"></i>

            </div>


            <div>


                <strong>
                    <?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?>
                </strong>


                <small>
                    <?php echo htmlspecialchars($roleName, ENT_QUOTES, "UTF-8"); ?>
                </small>

            </div>

        </div>

    </header>


    <!-- =====================================================
         HERO
    ===================================================== -->

    <section class="real-estate-hero">

        <img
            src="images/property-02-villa-pool.jpg"
            alt="العقارات في المدينة الذكية"
            class="hero-image">


        <div class="hero-overlay"></div>


    </section>


    <!-- =====================================================
         SEARCH
    ===================================================== -->

    <section class="search-section">

        <div class="section-heading">

            <div>

                <h2>

                    <i class="fa-solid fa-magnifying-glass"></i>

                    البحث عن عقار

                </h2>


                <p>

                    ابحثي عن العقار المناسب حسب احتياجاتك

                </p>

            </div>

        </div>


        <div class="search-box">


            <input
                type="text"
                id="propertySearch"
                placeholder="ابحثي عن اسم العقار أو المنطقة...">


            <select id="propertyType">

                <option value="all">نوع العقار</option>

                <option value="شقة">شقة</option>

                <option value="فيلا">فيلا</option>

                <option value="مكتب">مكتب</option>

                <option value="أرض">أرض</option>

                <option value="تجاري">تجاري</option>

                <option value="مبنى تجاري">مبنى تجاري</option>

                <option value="جناح سكني">جناح سكني</option>

                <option value="منتجع سكني">منتجع سكني</option>

                <option value="منزل">منزل</option>

            </select>


            <select id="propertyStatus">

                <option value="all">الحالة</option>

                <option value="للبيع">للبيع</option>

                <option value="للإيجار">للإيجار</option>

            </select>


            <button onclick="filterProperties()">

                <i class="fa-solid fa-search"></i>

                بحث

            </button>

        </div>

    </section>


    <!-- =====================================================
         PROPERTIES
    ===================================================== -->

    <section class="properties-section" id="properties">


        <div class="section-heading">

            <div>

                <h2>

                    <i class="fa-solid fa-house"></i>

                    العقارات المتاحة

                </h2>


                <p>

                    مجموعة من العقارات المتاحة داخل المدينة

                </p>

            </div>


            <div class="property-count">

                <span id="propertyCount">

                    <?php echo $result ? $result->num_rows : 0; ?>

                </span>

                عقار

            </div>

        </div>


        <div class="properties-grid" id="propertiesGrid">


            <?php if ($result && $result->num_rows > 0): ?>


                <?php while ($property = $result->fetch_assoc()): ?>


                    <?php

                    $id = (int)$property["id"];

                    $title = htmlspecialchars($property["title"]);

                    $location = htmlspecialchars($property["location"]);

                    $type = htmlspecialchars($property["type"]);

                    $status = htmlspecialchars($property["status"]);

                    $image = htmlspecialchars($property["image"]);

                    $price = number_format((float)$property["price"], 2);

                    $details = $extraDetails[$id] ?? [

                        "detail1" => "متوفر",
                        "icon1" => "fa-circle-check",

                        "detail2" => "خدمات ذكية",
                        "icon2" => "fa-city",

                        "detail3" => "داخل المدينة",
                        "icon3" => "fa-location-dot"

                    ];

                    $statusClass = ($status === "للإيجار") ? "rent" : "sale";

                    ?>


                    <article
                        class="property-card"
                        data-id="<?php echo $id; ?>"
                        data-name="<?php echo $title; ?>"
                        data-location="<?php echo $location; ?>"
                        data-type="<?php echo $type; ?>"
                        data-status="<?php echo $status; ?>">


                        <div class="property-image">


                            <img
                                src="images/<?php echo $image; ?>"
                                alt="<?php echo $title; ?>">


                            <span class="status <?php echo $statusClass; ?>">

                                <?php echo $status; ?>

                            </span>


                            <button class="favorite" type="button">

                                <i class="fa-regular fa-heart"></i>

                            </button>


                        </div>


                        <div class="property-info">


                            <h3>

                                <?php echo $title; ?>

                            </h3>


                            <p class="location">

                                <i class="fa-solid fa-location-dot"></i>

                                <?php echo $location; ?>

                            </p>


                            <div class="details">


                                <span>

                                    <i class="fa-solid <?php echo $details["icon1"]; ?>"></i>

                                    <?php echo $details["detail1"]; ?>

                                </span>


                                <span>

                                    <i class="fa-solid <?php echo $details["icon2"]; ?>"></i>

                                    <?php echo $details["detail2"]; ?>

                                </span>


                                <span>

                                    <i class="fa-solid <?php echo $details["icon3"]; ?>"></i>

                                    <?php echo $details["detail3"]; ?>

                                </span>


                            </div>


                            <div class="property-bottom">


                                <strong>

                                    $<?php echo $price; ?>

                                    <?php if ($status === "للإيجار"): ?>

                                        / شهر

                                    <?php endif; ?>

                                </strong>


                                <a
                                    href="property-details.php?id=<?php echo $id; ?>"
                                    class="details-btn">

                                    <i class="fa-solid fa-circle-info"></i>

                                    التفاصيل

                                </a>


                            </div>


                        </div>


                    </article>


                <?php endwhile; ?>


            <?php else: ?>


                <div style="
                    width:100%;
                    padding:50px;
                    text-align:center;
                    color:#aaa;
                ">

                    <i
                        class="fa-solid fa-building"
                        style="font-size:50px; margin-bottom:15px;">
                    </i>

                    <h3>لا توجد عقارات حاليًا</h3>

                    <p>لم يتم العثور على عقارات في قاعدة البيانات.</p>

                </div>


            <?php endif; ?>


        </div>

    </section>


    <!-- =====================================================
         FOOTER
    ===================================================== -->

    <footer class="footer">

        <div>

            <i class="fa-solid fa-city"></i>

            SMART CITY

        </div>


        <span>

            مدينة ذكية لحياة أفضل

        </span>

    </footer>


</main>


<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>


function filterProperties() {


    const search =
        document.getElementById("propertySearch")
        .value
        .toLowerCase()
        .trim();


    const type =
        document.getElementById("propertyType").value;


    const status =
        document.getElementById("propertyStatus").value;


    const cards =
        document.querySelectorAll(".property-card");


    let count = 0;


    cards.forEach(card => {


        const name =
            card.dataset.name.toLowerCase();


        const location =
            card.dataset.location.toLowerCase();


        const cardType =
            card.dataset.type;


        const cardStatus =
            card.dataset.status;


        const matchSearch =
            name.includes(search) ||
            location.includes(search);


        const matchType =
            type === "all" ||
            cardType === type;


        const matchStatus =
            status === "all" ||
            cardStatus === status;


        if (
            matchSearch &&
            matchType &&
            matchStatus
        ) {

            card.style.display = "block";

            count++;

        } else {

            card.style.display = "none";

        }

    });


    document.getElementById("propertyCount")
        .textContent = count;

}


/* البحث مباشرة عند الكتابة */

document.getElementById("propertySearch")
    .addEventListener("keyup", filterProperties);


/* تحديث البحث عند تغيير النوع */

document.getElementById("propertyType")
    .addEventListener("change", filterProperties);


/* تحديث البحث عند تغيير الحالة */

document.getElementById("propertyStatus")
    .addEventListener("change", filterProperties);


/* المفضلة */

document.querySelectorAll(".favorite")
    .forEach(button => {


        button.addEventListener("click", function () {


            const icon =
                this.querySelector("i");


            icon.classList.toggle("fa-regular");

            icon.classList.toggle("fa-solid");


            this.classList.toggle("liked");


        });

    });


</script>


</body>

</html>

<?php

$conn->close();

?>