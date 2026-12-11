<?php
session_start();

/* =========================
   DATABASE CONNECTION
========================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


/* =========================
   CURRENT USER
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_name = $_SESSION["user_name"] ?? "المواطن";


/* =========================
   GET REQUESTS
========================= */

$stmt = $conn->prepare("
    SELECT *
    FROM requests
    WHERE user_id = ?
    ORDER BY id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requestsResult = $stmt->get_result();


/* =========================
   STATISTICS
========================= */

$totalRequests = 0;
$completedRequests = 0;
$processingRequests = 0;
$rejectedRequests = 0;

$requests = [];

while ($row = $requestsResult->fetch_assoc()) {

    $requests[] = $row;

    $totalRequests++;

    if ($row["status"] === "مكتمل") {
        $completedRequests++;
    } elseif ($row["status"] === "قيد المعالجة") {
        $processingRequests++;
    } elseif ($row["status"] === "مرفوض") {
        $rejectedRequests++;
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>طلباتي | المدينة الذكية</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Tahoma, sans-serif;
        }

        body {
            background: #06111d;
            color: #fff;
            min-height: 100vh;
        }

        /* ================= SIDEBAR ================= */

        .sidebar {
            position: fixed;
            top: 0;
            left: auto; right: 0;
            width: 245px;
            height: 100vh;

            background: #071521;

            border-left: 1px solid rgba(53,217,255,.18);

            padding: 25px 15px;

            z-index: 1000;

            overflow-y: auto;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 55px;
            height: 55px;

            margin: auto;

            border-radius: 16px;

            background: linear-gradient(135deg, #35d9ff, #1677ff);

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 25px;

            box-shadow: 0 0 25px rgba(53,217,255,.3);
        }

        .logo h2 {
            margin-top: 10px;
            font-size: 20px;
        }

        .logo span {
            color: #35d9ff;
        }

        .menu-title {
            color: #718394;
            font-size: 12px;
            margin: 20px 10px 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;

            padding: 13px 15px;
            margin-bottom: 6px;

            color: #b9c7d4;
            text-decoration: none;

            border-radius: 12px;

            transition: .3s;
        }

        .sidebar a i {
            width: 22px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(53,217,255,.12);
            color: #35d9ff;
        }

        /* ================= MAIN ================= */

        .main {
            margin-right: 245px;
            min-height: 100vh;
        }

        .topbar {
            height: 75px;

            padding: 0 35px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            background: rgba(7,21,33,.9);

            border-bottom: 1px solid rgba(53,217,255,.12);

            position: sticky;
            top: 0;

            z-index: 100;

            backdrop-filter: blur(15px);
        }

        .topbar h2 {
            font-size: 22px;
        }

        .topbar h2 span {
            color: #35d9ff;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .icon-btn {
            width: 42px;
            height: 42px;

            border-radius: 12px;

            border: 1px solid rgba(53,217,255,.18);

            background: #0b1b2a;

            color: #35d9ff;

            display: flex;
            align-items: center;
            justify-content: center;

            cursor: pointer;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 10px;

            padding: 6px 12px;

            background: #0b1b2a;

            border-radius: 12px;
        }

        .profile i {
            color: #35d9ff;
        }

        /* ================= CONTENT ================= */

        .content {
            padding: 30px;
        }

        /* ================= HERO ================= */

        .hero {
            min-height: 290px;

            border-radius: 24px;

            overflow: hidden;

            position: relative;

            margin-bottom: 30px;

            border: 1px solid rgba(53,217,255,.18);

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,12,22,.94),
                    rgba(2,12,22,.70),
                    rgba(2,12,22,.20)
                ),
                url("images/requests.jpg");

            background-size: cover;
            background-position: center;
        }

        .hero-content {
            position: absolute;

            top: 50%;
            right: 45px;

            transform: translateY(-50%);

            max-width: 570px;
        }

        .hero .tag {
            display: inline-block;

            padding: 7px 14px;

            border-radius: 20px;

            background: rgba(53,217,255,.12);

            color: #35d9ff;

            font-size: 13px;

            margin-bottom: 15px;
        }

        .hero h1 {
            font-size: 38px;
            margin-bottom: 15px;
        }

        .hero h1 span {
            color: #35d9ff;
        }

        .hero p {
            color: #b9c7d4;

            line-height: 1.9;

            font-size: 16px;
        }

        /* ================= STATS ================= */

        .stats {
            display: grid;

            grid-template-columns: repeat(3, 1fr);

            gap: 18px;

            margin-bottom: 30px;
        }

        .stat-card {
            background: #0a1927;

            border: 1px solid rgba(53,217,255,.12);

            border-radius: 18px;

            padding: 22px;

            display: flex;
            align-items: center;

            gap: 15px;

            transition: .3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);

            border-color: rgba(53,217,255,.4);
        }

        .stat-icon {
            width: 55px;
            height: 55px;

            border-radius: 15px;

            background: rgba(53,217,255,.1);

            color: #35d9ff;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 22px;
        }

        .stat-card h3 {
            font-size: 25px;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #8192a1;
            font-size: 13px;
        }

        /* ================= SECTIONS ================= */

        .section-title {
            display: flex;

            justify-content: space-between;

            align-items: center;

            margin: 30px 0 18px;
        }

        .section-title h2 {
            font-size: 22px;
        }

        .section-title h2 i {
            color: #35d9ff;
            margin-left: 8px;
        }

        .search-box {
            width: 280px;
            position: relative;
        }

        .search-box input {
            width: 100%;

            padding: 12px 42px 12px 15px;

            border-radius: 12px;

            border: 1px solid rgba(53,217,255,.15);

            background: #0a1927;

            color: #fff;

            outline: none;
        }

        .search-box i {
            position: absolute;

            right: 15px;
            top: 13px;

            color: #35d9ff;
        }

        /* ================= TABLE ================= */

        .table-container {
            background: #0a1927;

            border-radius: 20px;

            border: 1px solid rgba(53,217,255,.12);

            overflow-x: auto;
        }

        table {
            width: 100%;

            border-collapse: collapse;

            min-width: 850px;
        }

        th,
        td {
            padding: 17px 18px;

            text-align: right;

            border-bottom: 1px solid rgba(255,255,255,.06);
        }

        th {
            color: #35d9ff;

            font-size: 13px;

            background: rgba(53,217,255,.04);
        }

        td {
            color: #c5d0da;

            font-size: 14px;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .request-id {
            color: #35d9ff;
            font-weight: bold;
        }

        .status {
            display: inline-block;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 12px;
        }

        .completed {
            background: rgba(46,204,113,.12);
            color: #2ecc71;
        }

        .pending {
            background: rgba(241,196,15,.12);
            color: #f1c40f;
        }

        .processing {
            background: rgba(53,217,255,.12);
            color: #35d9ff;
        }

        .rejected {
            background: rgba(231,76,60,.12);
            color: #e74c3c;
        }

        .details-btn {
            border: none;

            background: rgba(53,217,255,.1);

            color: #35d9ff;

            padding: 7px 12px;

            border-radius: 9px;

            cursor: pointer;
        }

        .details-btn:hover {
            background: #35d9ff;
            color: #06111d;
        }

        /* ================= EMPTY ================= */

        .empty-row {
            text-align: center;

            padding: 50px 20px !important;

            color: #718394;
        }

        .empty-row i {
            font-size: 45px;

            color: #35d9ff;

            margin-bottom: 15px;
        }

        /* ================= FOOTER ================= */

        footer {
            text-align: center;

            padding: 35px;

            margin-top: 30px;

            color: #718394;

            border-top: 1px solid rgba(53,217,255,.1);
        }

        footer span {
            color: #35d9ff;
        }

        /* ================= RESPONSIVE ================= */

        @media (max-width: 1100px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 800px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-right: 210px;
            }

            .hero-content {
                right: 25px;
                left: 25px;
            }

            .hero h1 {
                font-size: 30px;
            }
        }

        @media (max-width: 600px) {

            .sidebar {
                display: none;
            }

            .main {
                margin-right: 0;
            }

            .content {
                padding: 15px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .topbar {
                padding: 0 15px;
            }

            .profile {
                display: none;
            }

            .section-title {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .search-box {
                width: 100%;
            }

            .hero {
                min-height: 320px;
            }
        }

    </style>

</head>

<body>

<!-- ================= SIDEBAR ================= -->

<aside class="sidebar">

    <div class="logo">

        <div class="logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <h2>
            SMART <span>CITY</span>
        </h2>

    </div>

    <div class="menu-title">
        القائمة الرئيسية
    </div>

    <a href="index.php">
        <i class="fa-solid fa-house"></i>
        الرئيسية
    </a>

    <a href="residential.php" class="active">
        <i class="fa-solid fa-building"></i>
        المنطقة السكنية
    </a>

    <a href="healthcare.php">
        <i class="fa-solid fa-hospital"></i>
        المنطقة الصحية
    </a>

    <a href="education.php">
        <i class="fa-solid fa-graduation-cap"></i>
        منطقة التعليم
    </a>

    <a href="transportation.php">
        <i class="fa-solid fa-car"></i>
        النقل والمرور
    </a>

    <a href="commercial.php">
        <i class="fa-solid fa-store"></i>
        المنطقة التجارية
    </a>

    <a href="environmental.php">
        <i class="fa-solid fa-leaf"></i>
        المنطقة البيئية
    </a>

    <a href="emergency.php">
        <i class="fa-solid fa-triangle-exclamation"></i>
        الأمن والطوارئ
    </a>

    <a href="city-center.php">
        <i class="fa-solid fa-landmark"></i>
        مركز المدينة
    </a>

    <div class="menu-title">
        الحساب
    </div>

    <a href="notifications.php">
        <i class="fa-solid fa-bell"></i>
        الإشعارات
    </a>

    <a href="profile.php">
        <i class="fa-solid fa-user"></i>
        الملف الشخصي
    </a>

    <a href="settings.php">
        <i class="fa-solid fa-gear"></i>
        الإعدادات
    </a>

    <a href="logout.php">
        <i class="fa-solid fa-right-from-bracket"></i>
        تسجيل الخروج
    </a>

</aside>


<!-- ================= MAIN ================= -->

<main class="main">

    <header class="topbar">

        <h2>
            <span>طلباتي</span>
            | المدينة السكنية
        </h2>

        <div class="top-actions">

            <div
                class="icon-btn"
                onclick="location.href='notifications.php'"
            >
                <i class="fa-solid fa-bell"></i>
            </div>

            <div class="profile">

                <i class="fa-solid fa-user"></i>

                <span>
                    <?php echo htmlspecialchars($user_name); ?>
                </span>

            </div>

        </div>

    </header>


    <div class="content">

        <!-- ================= HERO ================= -->

        <section class="hero">

          

       

            </div>

        </section>


        <!-- ================= STATS ================= -->

        <section class="stats">

            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>

                <div>

                    <h3>
                        <?php echo $totalRequests; ?>
                    </h3>

                    <p>إجمالي الطلبات</p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <div>

                    <h3>
                        <?php echo $completedRequests; ?>
                    </h3>

                    <p>طلبات مكتملة</p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-spinner"></i>
                </div>

                <div>

                    <h3>
                        <?php echo $processingRequests; ?>
                    </h3>

                    <p>قيد المعالجة</p>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>

                <div>

                    <h3>
                        <?php echo $rejectedRequests; ?>
                    </h3>

                    <p>طلبات مرفوضة</p>

                </div>

            </div>

        </section>


        <!-- ================= REQUESTS ================= -->

        <div class="section-title">

            <h2>
                <i class="fa-solid fa-list-check"></i>
                جميع طلباتي
            </h2>

            <div class="search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="ابحث عن طلب..."
                >

            </div>

        </div>


        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>رقم الطلب</th>
                        <th>نوع الطلب</th>
                        <th>التفاصيل</th>
                        <th>التاريخ</th>
                        <th>الحالة</th>
                        <th>عرض</th>
                    </tr>

                </thead>

                <tbody id="requestsTable">

                    <?php if (count($requests) > 0): ?>

                        <?php foreach ($requests as $request): ?>

                            <?php

                            $requestId = (int)$request["id"];

                            $requestNumber =
                                "#REQ-" .
                                str_pad(
                                    $requestId,
                                    4,
                                    "0",
                                    STR_PAD_LEFT
                                );

                            $service =
                                htmlspecialchars(
                                    $request["service"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $description =
                                htmlspecialchars(
                                    $request["description"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $status =
                                htmlspecialchars(
                                    $request["status"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $createdAt =
                                htmlspecialchars(
                                    $request["created_at"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            $statusClass = "pending";

                            if ($status === "مكتمل") {
                                $statusClass = "completed";
                            } elseif ($status === "قيد المعالجة") {
                                $statusClass = "processing";
                            } elseif ($status === "مرفوض") {
                                $statusClass = "rejected";
                            }

                            $dateObject = new DateTime($createdAt);

                            $formattedDate =
                                $dateObject->format("d-m-Y H:i");

                            ?>

                            <tr>

                                <td class="request-id">
                                    <?php echo $requestNumber; ?>
                                </td>

                                <td>
                                    <?php echo $service; ?>
                                </td>

                                <td>
                                    <?php echo $description; ?>
                                </td>

                                <td>
                                    <?php echo $formattedDate; ?>
                                </td>

                                <td>

                                    <span class="status <?php echo $statusClass; ?>">
                                        <?php echo $status; ?>
                                    </span>

                                </td>

                                <td>

                                    <button
                                        class="details-btn"
                                        onclick='showDetails(
                                            <?php echo json_encode($requestNumber, JSON_UNESCAPED_UNICODE); ?>,
                                            <?php echo json_encode($description, JSON_UNESCAPED_UNICODE); ?>
                                        )'
                                    >
                                        عرض
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6" class="empty-row">

                                <i class="fa-solid fa-inbox"></i>

                                <br>

                                لا توجد طلبات حاليًا.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- ================= QUICK SERVICES ================= -->

        <div class="section-title">

            <h2>
                <i class="fa-solid fa-bolt"></i>
                تقديم طلب جديد
            </h2>

        </div>


        <div class="quick-grid">

            <a href="water.php" class="quick-card">

                <i class="fa-solid fa-droplet"></i>

                <h3>خدمات المياه</h3>

                <p>
                    تقديم طلبات المياه والبلاغات ومتابعة الاستهلاك.
                </p>

            </a>


            <a href="electricity.php" class="quick-card">

                <i class="fa-solid fa-bolt"></i>

                <h3>خدمات الكهرباء</h3>

                <p>
                    تقديم طلبات الصيانة والإبلاغ عن انقطاع الكهرباء.
                </p>

            </a>


            <a href="waste.php" class="quick-card">

                <i class="fa-solid fa-trash"></i>

                <h3>خدمات النفايات</h3>

                <p>
                    طلب جمع النفايات والإبلاغ عن الحاويات الممتلئة.
                </p>

            </a>


            <a href="maintenance.php" class="quick-card">

                <i class="fa-solid fa-screwdriver-wrench"></i>

                <h3>خدمات الصيانة</h3>

                <p>
                    تقديم بلاغ صيانة ومتابعة حالة الطلب.
                </p>

            </a>

        </div>

    </div>


    <footer>

        جميع الحقوق محفوظة ©

        <span>المدينة الذكية</span>

        2026

    </footer>

</main>


<script>

document
    .getElementById("searchInput")
    .addEventListener("input", function () {

        const value = this.value.toLowerCase();

        const rows =
            document.querySelectorAll("#requestsTable tr");

        rows.forEach(function (row) {

            const text = row.innerText.toLowerCase();

            if (text.includes(value)) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }

        });

    });


function showDetails(id, description) {

    alert(id + "\n\n" + description);

}

</script>

</body>

</html>

<?php
$conn->close();
?>