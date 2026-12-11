<?php
// ========================================
// SMART CITY - WASTE SERVICES
// نظام خدمات النفايات الذكي
// ========================================

session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$isLoggedIn = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
$user_id = $isLoggedIn ? (int)$_SESSION["user_id"] : 0;
$user_name = $isLoggedIn ? ($_SESSION["user_name"] ?? "المواطن") : "زائر";

/* ----------------------------------------
   بيانات النفايات الخاصة بالمواطن
   متاحة بعد تسجيل الدخول فقط
---------------------------------------- */

if ($isLoggedIn) {

    $stmt = $conn->prepare("
        SELECT waste_amount, recycling_rate, reading_date
        FROM waste_data
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $wasteRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$wasteRow) {
        $personalWasteAmount = 150 + (($user_id * 23) % 201);
        $personalRecyclingRate = 45 + (($user_id * 7) % 46);
        $readingDate = date("Y-m-d");

        $stmt = $conn->prepare("
            INSERT INTO waste_data
            (user_id, waste_amount, recycling_rate, reading_date)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "idds",
            $user_id,
            $personalWasteAmount,
            $personalRecyclingRate,
            $readingDate
        );
        $stmt->execute();
        $stmt->close();

        $wasteAmount = $personalWasteAmount;
        $recyclingRate = $personalRecyclingRate;
        $wasteReadingDate = $readingDate;
    } else {
        $wasteAmount = (float)$wasteRow["waste_amount"];
        $recyclingRate = (float)$wasteRow["recycling_rate"];
        $wasteReadingDate = $wasteRow["reading_date"];
    }

} else {

    $wasteAmount = 0;
    $recyclingRate = 0;
    $wasteReadingDate = date("Y-m-d");
}

/* ----------------------------------------
   إحصائيات آخر 6 أشهر
   تعتمد على بيانات المدينة الموجودة
---------------------------------------- */

$months = [
    "أبريل" => 280,
    "مايو" => 320,
    "يونيو" => 290,
    "يوليو" => 350,
    "أغسطس" => 310,
    "سبتمبر" => $isLoggedIn ? (int)$wasteAmount : 0
];

/* ----------------------------------------
   الموعد القادم لجمع النفايات
---------------------------------------- */

$nextCollection = null;

$stmt = $conn->prepare("
    SELECT id, area_name, collection_day, collection_time, waste_type, status
    FROM waste_collection
    WHERE status = 'نشطة'
    ORDER BY id ASC
    LIMIT 1
");
$stmt->execute();
$nextCollection = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$nextCollection) {
    $nextCollection = [
        "area_name" => "حي المدينة الذكية",
        "collection_day" => "الأحد",
        "collection_time" => "08:00 صباحًا",
        "waste_type" => "النفايات المنزلية",
        "status" => "نشطة"
    ];
}

/* ----------------------------------------
   مراكز إعادة التدوير
---------------------------------------- */

$recyclingCenters = [];

$result = $conn->query("
    SELECT id, name, location, accepted_materials, working_hours, status
    FROM recycling_centers
    WHERE status = 'مفتوح'
    ORDER BY id ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recyclingCenters[] = $row;
    }
}

/* ----------------------------------------
   معالجة خدمات النفايات
---------------------------------------- */

$message = "";
$messageType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $isLoggedIn) {

    $action = $_POST["action"] ?? "";

    /* الإبلاغ عن حاوية ممتلئة */
    if ($action === "full_container") {

        $location = trim($_POST["location"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($location === "" || $description === "") {
            $message = "يرجى تعبئة موقع الحاوية ووصف المشكلة.";
            $messageType = "error";
        } else {

            $service = "الإبلاغ عن حاوية ممتلئة";
            $status = "قيد المعالجة";
            $fullDescription =
                "موقع الحاوية: " . $location .
                " | تفاصيل البلاغ: " . $description;
            $notes = "تم استلام البلاغ وتحويله لقسم النفايات.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $fullDescription,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم إرسال البلاغ بنجاح. رقم البلاغ: #" .
                $requestId .
                " — الحالة: قيد المعالجة";
        }
    }

    /* طلب جمع نفايات */
    elseif ($action === "collection_request") {

        $wasteType = trim($_POST["waste_type"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($wasteType === "" || $location === "" || $description === "") {
            $message = "يرجى تعبئة نوع النفايات والموقع والتفاصيل.";
            $messageType = "error";
        } else {

            $service = "طلب جمع نفايات";
            $status = "قيد المعالجة";
            $fullDescription =
                "نوع النفايات: " . $wasteType .
                " | الموقع: " . $location .
                " | التفاصيل: " . $description;
            $notes = "تم استلام طلب جمع النفايات.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $fullDescription,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم تقديم طلب جمع النفايات بنجاح. رقم الطلب: #" .
                $requestId .
                " — الحالة: قيد المعالجة";
        }
    }

    /* بلاغ مشكلة نظافة */
    elseif ($action === "cleanliness_report") {

        $location = trim($_POST["location"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($location === "" || $description === "") {
            $message = "يرجى تعبئة الموقع ووصف مشكلة النظافة.";
            $messageType = "error";
        } else {

            $service = "الإبلاغ عن مشكلة نظافة";
            $status = "قيد المعالجة";
            $fullDescription =
                "الموقع: " . $location .
                " | المشكلة: " . $description;
            $notes = "تم استلام بلاغ النظافة.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $fullDescription,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم إرسال بلاغ النظافة بنجاح. رقم البلاغ: #" .
                $requestId .
                " — الحالة: قيد المعالجة";
        }
    }

    /* طلب إعادة تدوير */
    elseif ($action === "recycling_request") {

        $material = trim($_POST["material"] ?? "");
        $location = trim($_POST["location"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($material === "" || $location === "" || $description === "") {
            $message = "يرجى تعبئة نوع المواد والموقع والتفاصيل.";
            $messageType = "error";
        } else {

            $service = "طلب إعادة تدوير";
            $status = "قيد المعالجة";
            $fullDescription =
                "نوع المواد: " . $material .
                " | الموقع: " . $location .
                " | التفاصيل: " . $description;
            $notes = "تم استلام طلب إعادة التدوير.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $fullDescription,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم إرسال طلب إعادة التدوير بنجاح. رقم الطلب: #" .
                $requestId .
                " — الحالة: قيد المعالجة";
        }
    }
}

/* ----------------------------------------
   آخر طلبات النفايات للمواطن الحالي
---------------------------------------- */

$wasteRequests = [];

if ($isLoggedIn) {
    $stmt = $conn->prepare("
        SELECT id, service, description, status, created_at, notes
        FROM requests
        WHERE user_id = ?
          AND (
              service LIKE '%نفايات%'
              OR service LIKE '%حاوية%'
              OR service LIKE '%نظافة%'
              OR service LIKE '%تدوير%'
          )
        ORDER BY id DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $requestResult = $stmt->get_result();

    while ($row = $requestResult->fetch_assoc()) {
        $wasteRequests[] = $row;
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

    <title>خدمات النفايات | المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background:
                radial-gradient(circle at 80% 10%, rgba(0, 220, 255, .08), transparent 28%),
                radial-gradient(circle at 20% 80%, rgba(40, 255, 90, .06), transparent 28%),
                #020b14;
            color: #fff;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* =========================
           SIDEBAR - LEFT
        ========================= */

        .sidebar {
            position: fixed;
            left: auto; right: 0;
            top: 0;
            width: 245px;
            height: 100vh;
            background:
                linear-gradient(
                    180deg,
                    #031724,
                    #020d17
                );
            border-left: 1px solid rgba(53,217,255,.45);
            z-index: 1000;
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            padding: 22px 10px 18px;
            border-bottom: 1px solid rgba(53,217,255,.13);
        }

        .logo-icon {
            font-size: 39px;
            color: #35d9ff;
            margin-bottom: 5px;
        }

        .logo h2 {
            font-size: 20px;
        }

        .logo h2 span {
            color: #35d9ff;
        }

        .menu {
            padding: 13px 10px;
        }

        .menu-title {
            color: #607f8b;
            font-size: 10px;
            padding: 10px 12px 7px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 11px 13px;
            margin: 3px 0;
            border-radius: 10px;
            color: #d9e7eb;
            font-size: 13px;
            transition: .3s;
        }

        .menu a i {
            width: 22px;
            text-align: center;
            color: #35d9ff;
            font-size: 16px;
        }

        .menu a:hover,
        .menu a.active {
            background: rgba(53,217,255,.10);
            box-shadow: inset 3px 0 0 #35d9ff;
            color: white;
        }

        .menu a.active i {
            color: #35d9ff;
        }

        /* =========================
           MAIN
        ========================= */

        .main {
            margin-right: 245px;
            min-height: 100vh;
        }

        /* =========================
           TOPBAR
        ========================= */

        .topbar {
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            background: rgba(2,12,22,.82);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(53,217,255,.12);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: #58ff65;
            font-size: 26px;
        }

        .page-title h1 {
            font-size: 23px;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .search {
            width: 180px;
            height: 38px;
            border: 1px solid rgba(53,217,255,.35);
            border-radius: 22px;
            display: flex;
            align-items: center;
            padding: 0 13px;
            gap: 8px;
            background: rgba(4,30,43,.55);
        }

        .search i {
            color: #35d9ff;
        }

        .search input {
            width: 100%;
            background: transparent;
            border: 0;
            outline: 0;
            color: white;
        }

        .bell,
        .user {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bell {
            position: relative;
            background: rgba(53,217,255,.08);
            color: #35d9ff;
        }

        .bell span {
            position: absolute;
            top: -2px;
            right: -2px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #ff4057;
            font-size: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user {
            border: 1px solid #35d9ff;
            color: #35d9ff;
        }

        /* =========================
           HERO
        ========================= */

        .hero {
            margin: 28px 28px 18px;
            height: 315px;
            border-radius: 22px;
            overflow: hidden;
            position: relative;
            border: 1px solid rgba(53,217,255,.35);

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,12,22,.95) 0%,
                    rgba(2,12,22,.72) 32%,
                    rgba(2,12,22,.25) 68%,
                    rgba(2,12,22,.05) 100%
                ),
                url("images/waste.jpg");

            background-size: cover;
            background-position: center;
            box-shadow: 0 18px 50px rgba(0,0,0,.42);
        }

        .hero-content {
            position: absolute;
            left: 32px;
            top: 50%;
            transform: translateY(-50%);
            width: 520px;
            text-align: left;
        }

        .hero-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(45,255,91,.12);
            border: 1px solid #5cff67;
            color: #5cff67;
            font-size: 27px;
            margin-bottom: 15px;
            box-shadow: 0 0 25px rgba(50,255,90,.18);
        }

        .hero h2 {
            font-size: 43px;
            margin-bottom: 10px;
        }

        .hero h2 span {
            color: #5cff67;
        }

        .hero p {
            color: #d5e5e9;
            line-height: 1.8;
            font-size: 15px;
            max-width: 490px;
        }

        .pills {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .pill {
            border: 1px solid rgba(92,255,103,.55);
            background: rgba(20,60,39,.35);
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 11px;
            color: #e3ffe6;
        }

        .pill i {
            color: #5cff67;
            margin-right: 5px;
        }

        /* =========================
           CONTENT
        ========================= */

        .content {
            padding: 0 28px 35px;
        }

        /* =========================
           STATUS
        ========================= */

        .status-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 12px;
        }

        .status-card {
            min-height: 122px;
            padding: 17px;
            border-radius: 14px;
            background:
                linear-gradient(
                    145deg,
                    rgba(5,35,47,.95),
                    rgba(2,19,29,.95)
                );
            border: 1px solid rgba(53,217,255,.35);
            transition: .3s;
        }

        .status-card:hover {
            transform: translateY(-4px);
            border-color: #5cff67;
        }

        .status-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .status-label {
            color: #a4bbc3;
            font-size: 12px;
        }

        .status-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            background: rgba(52,255,92,.12);
            color: #5cff67;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .status-value {
            margin-top: 10px;
            font-size: 21px;
            font-weight: bold;
        }

        .status-desc {
            color: #5cff67;
            font-size: 10px;
            margin-top: 5px;
        }

        /* =========================
           SECTION TITLE
        ========================= */

        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 25px 0 13px;
        }

        .section-title h2 {
            font-size: 19px;
        }

        .section-title h2 i {
            color: #5cff67;
            margin-right: 6px;
        }

        .section-title span {
            color: #75919a;
            font-size: 11px;
        }

        /* =========================
           ANALYTICS
        ========================= */

        .analytics {
            display: grid;
            grid-template-columns: 1.55fr 1fr .9fr;
            gap: 12px;
        }

        .panel {
            background:
                linear-gradient(
                    145deg,
                    rgba(5,35,47,.93),
                    rgba(2,18,28,.95)
                );
            border: 1px solid rgba(53,217,255,.30);
            border-radius: 15px;
            padding: 18px;
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .panel-head h3 {
            font-size: 15px;
        }

        .panel-head span {
            color: #5cff67;
            font-size: 10px;
        }

        /* =========================
           BAR CHART
        ========================= */

        .chart {
            height: 205px;
            display: flex;
            align-items: flex-end;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,.12);
            padding: 5px;
        }

        .bar-item {
            flex: 1;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: 5px;
        }

        .bar-value {
            color: #d9ffe0;
            font-size: 10px;
        }

        .bar {
            width: 70%;
            max-width: 43px;
            border-radius: 7px 7px 2px 2px;
            background: linear-gradient(to top,#13b94b,#58ff69);
            box-shadow: 0 0 15px rgba(50,255,90,.16);
        }

        .bar-month {
            color: #849da5;
            font-size: 10px;
        }

        /* =========================
           DONUT
        ========================= */

        .donut-box {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .donut {
            width: 145px;
            height: 145px;
            border-radius: 50%;
            background:
                conic-gradient(
                    #36e86c 0 57%,
                    #31c8ff 57% 80%,
                    #ffd43d 80% 92%,
                    #8ca3ad 92% 100%
                );
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 5px 0 15px;
        }

        .donut-inner {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #031722;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .donut-inner strong {
            font-size: 23px;
        }

        .donut-inner span {
            color: #8ca5ae;
            font-size: 10px;
        }

        .legend {
            width: 100%;
        }

        .legend-row {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            margin: 8px 0;
            color: #c5d6da;
        }

        .legend-name {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .green { background:#36e86c; }
        .blue { background:#31c8ff; }
        .yellow { background:#ffd43d; }
        .gray { background:#8ca3ad; }

        /* =========================
           GOALS
        ========================= */

        .goal {
            padding: 11px;
            border-radius: 10px;
            border: 1px solid rgba(53,217,255,.2);
            background: rgba(3,25,36,.65);
            margin-bottom: 9px;
        }

        .goal-top {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            margin-bottom: 7px;
        }

        .goal-top i {
            color: #5cff67;
        }

        .progress {
            height: 6px;
            border-radius: 10px;
            background: #113340;
            overflow: hidden;
        }

        .progress span {
            display: block;
            height: 100%;
            background: linear-gradient(90deg,#19c555,#5cff67);
        }

        /* =========================
           SERVICES
        ========================= */

        .services-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 12px;
        }

        .service-card {
            position: relative;
            overflow: hidden;
            min-height: 168px;
            padding: 19px;
            border-radius: 15px;
            background:
                linear-gradient(
                    145deg,
                    rgba(5,35,47,.95),
                    rgba(2,19,28,.95)
                );
            border: 1px solid rgba(53,217,255,.30);
            transition: .3s;
        }

        .service-card:hover {
            transform: translateY(-5px);
            border-color: #5cff67;
            box-shadow: 0 10px 30px rgba(50,255,90,.10);
        }

        .service-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(50,255,90,.12);
            border: 1px solid rgba(92,255,103,.45);
            color: #5cff67;
            font-size: 22px;
            margin-bottom: 11px;
        }

        .service-card h3 {
            font-size: 15px;
            margin-bottom: 6px;
        }

        .service-card p {
            color: #9db5bd;
            font-size: 11px;
            line-height: 1.7;
            min-height: 37px;
        }

        .service-btn {
            display: inline-block;
            margin-top: 10px;
            border: 1px solid #5cff67;
            border-radius: 18px;
            padding: 6px 13px;
            color: #5cff67;
            font-size: 10px;
            transition: .3s;
        }

        .service-btn:hover {
            background: #5cff67;
            color: #03130a;
        }

        /* =========================
           BOTTOM
        ========================= */

        .bottom-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 12px;
            margin-top: 12px;
        }

        .notice {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            border-radius: 10px;
            background: rgba(3,27,37,.7);
            border: 1px solid rgba(53,217,255,.20);
            margin-bottom: 8px;
        }

        .notice-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #35d9ff;
            background: rgba(53,217,255,.10);
        }

        .notice.success .notice-icon {
            color: #5cff67;
            background: rgba(92,255,103,.10);
        }

        .notice.warning .notice-icon {
            color: #ffd43d;
            background: rgba(255,212,61,.10);
        }

        .notice-text {
            flex: 1;
        }

        .notice-text strong {
            display: block;
            font-size: 11px;
            margin-bottom: 3px;
        }

        .notice-text span {
            color: #8da7af;
            font-size: 9px;
        }

        .notice small {
            color: #718991;
            font-size: 8px;
        }

        .quick-stats {
            display: grid;
            grid-template-columns: repeat(2,1fr);
            gap: 10px;
        }

        .quick-stat {
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-radius: 11px;
            background: rgba(3,27,37,.7);
            border: 1px solid rgba(53,217,255,.20);
        }

        .quick-stat i {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #5cff67;
            background: rgba(92,255,103,.10);
        }

        .quick-stat strong {
            display: block;
            font-size: 19px;
        }

        .quick-stat span {
            color: #8ca5ad;
            font-size: 9px;
        }

        footer {
            text-align: center;
            color: #5e7882;
            font-size: 10px;
            padding: 23px;
            margin-top: 20px;
            border-top: 1px solid rgba(53,217,255,.10);
        }

        /* =========================
           TOAST
        ========================= */

        .toast {
            position: fixed;
            bottom: 25px;
            left: 270px;
            background: rgba(3,28,38,.97);
            border: 1px solid #5cff67;
            padding: 13px 18px;
            border-radius: 12px;
            color: white;
            opacity: 0;
            transform: translateY(80px);
            transition: .35s;
            z-index: 2000;
            font-size: 12px;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        .toast i {
            color: #5cff67;
            margin-right: 7px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 1200px) {

            .status-grid {
                grid-template-columns: repeat(2,1fr);
            }

            .analytics {
                grid-template-columns: 1fr 1fr;
            }

            .analytics .panel:last-child {
                grid-column: span 2;
            }

            .services-grid {
                grid-template-columns: repeat(2,1fr);
            }
        }

        @media (max-width: 850px) {

            .sidebar {
                width: 205px;
            }

            .main {
                margin-right: 205px;
            }

            .hero-content {
                width: 70%;
            }

            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-right: 0;
            }

            .search {
                display: none;
            }

            .hero {
                margin: 18px 15px;
                height: 410px;
            }

            .hero-content {
                left: 22px;
                width: calc(100% - 44px);
            }

            .hero h2 {
                font-size: 31px;
            }

            .content {
                padding: 0 15px 30px;
            }

            .status-grid,
            .services-grid,
            .quick-stats,
            .analytics {
                grid-template-columns: 1fr;
            }

            .analytics .panel:last-child {
                grid-column: auto;
            }

            .toast {
                left: 15px;
            }
        }


        /* =========================
           SMART WASTE MODALS
        ========================= */

        .smart-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 5000;
            background: rgba(0,0,0,.72);
            backdrop-filter: blur(7px);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .smart-modal.show {
            display: flex;
        }

        .modal-box {
            width: min(540px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            background: linear-gradient(145deg,#062536,#03141e);
            border: 1px solid rgba(92,255,103,.4);
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 20px 70px rgba(0,0,0,.55);
        }

        .modal-head {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:18px;
        }

        .modal-head h3 {
            font-size:18px;
        }

        .modal-head i {
            color:#5cff67;
            margin-left:7px;
        }

        .modal-close {
            width:35px;
            height:35px;
            border-radius:50%;
            border:1px solid rgba(92,255,103,.35);
            background:transparent;
            color:#fff;
            cursor:pointer;
            font-size:18px;
        }

        .modal-close:hover {
            background:#5cff67;
            color:#02120a;
        }

        .modal-box label {
            display:block;
            color:#b7cbd1;
            font-size:11px;
            margin:12px 0 6px;
        }

        .modal-box input,
        .modal-box select,
        .modal-box textarea {
            width:100%;
            padding:12px;
            border-radius:11px;
            border:1px solid rgba(53,217,255,.25);
            background:rgba(0,0,0,.22);
            color:#fff;
            outline:none;
            font-family:inherit;
        }

        .modal-box select option {
            background:#031722;
            color:#fff;
        }

        .modal-box textarea {
            min-height:100px;
            resize:vertical;
        }

        .modal-box input:focus,
        .modal-box select:focus,
        .modal-box textarea:focus {
            border-color:#5cff67;
        }

        .modal-submit {
            width:100%;
            margin-top:17px;
            border:0;
            border-radius:12px;
            padding:13px;
            background:linear-gradient(90deg,#5cff67,#1fc853);
            color:#02120a;
            font-weight:bold;
            cursor:pointer;
            font-family:inherit;
        }

        .modal-submit:hover {
            transform:translateY(-2px);
            box-shadow:0 8px 25px rgba(92,255,103,.18);
        }

        .info-box {
            padding:14px;
            border-radius:12px;
            border:1px solid rgba(53,217,255,.18);
            background:rgba(0,0,0,.14);
            color:#b7cbd1;
            font-size:11px;
            line-height:1.9;
            margin-bottom:12px;
        }

        .center-message {
            text-align:center;
            padding:25px 10px;
            color:#8fa9b1;
            font-size:12px;
        }

        .request-item {
            padding:13px;
            border-radius:12px;
            background:rgba(3,27,37,.7);
            border:1px solid rgba(53,217,255,.18);
            margin-bottom:9px;
        }

        .request-item strong {
            color:#5cff67;
            font-size:11px;
        }

        .request-item p {
            color:#b5c8ce;
            font-size:10px;
            line-height:1.8;
            margin:6px 0;
        }

        .request-item small {
            color:#6f8992;
            font-size:9px;
        }

        .flash-message {
            position:fixed;
            bottom:25px;
            right:25px;
            z-index:6000;
            max-width:430px;
            padding:14px 18px;
            border-radius:12px;
            background:rgba(3,28,38,.98);
            border:1px solid #5cff67;
            color:#fff;
            box-shadow:0 12px 35px rgba(0,0,0,.4);
            line-height:1.7;
            font-size:11px;
        }

        .flash-message.error {
            border-color:#ff526b;
        }

        .flash-message i {
            color:#5cff67;
            margin-left:7px;
        }

        .flash-message.error i {
            color:#ff526b;
        }

        .last-requests-panel {
            margin-top:12px;
        }

        .last-requests-grid {
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:10px;
        }

        .last-request-card {
            padding:13px;
            border-radius:11px;
            background:rgba(3,27,37,.7);
            border:1px solid rgba(53,217,255,.18);
        }

        .last-request-card .request-id {
            color:#5cff67;
            font-size:10px;
            margin-bottom:6px;
        }

        .last-request-card strong {
            display:block;
            font-size:11px;
            margin-bottom:5px;
        }

        .last-request-card p {
            color:#91aab2;
            font-size:9px;
            line-height:1.7;
            min-height:31px;
        }

        .request-status {
            display:inline-block;
            margin-top:7px;
            padding:4px 8px;
            border-radius:10px;
            background:rgba(255,212,61,.10);
            color:#ffd43d;
            font-size:8px;
        }

        .last-requests-more {
            display:inline-block;
            margin-top:12px;
            color:#5cff67;
            font-size:10px;
        }

        @media (max-width:850px) {
            .last-requests-grid {
                grid-template-columns:1fr;
            }
        }

    </style>
</head>

<body>

<!-- =========================
     SIDEBAR
========================= -->

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>
    <h2>
           Smart <span> City</span>
        </h2>
    </div>

    <nav class="menu">

        <div class="menu-title">القائمة الرئيسية</div>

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
            <i class="fa-solid fa-shield-halved"></i>
            الأمن والطوارئ
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-city"></i>
            مركز المدينة
        </a>

        <a href="map.php">
            <i class="fa-solid fa-map"></i>
            خريطة المدينة
        </a>

        <div class="menu-title">حسابي</div>

        <a href="<?php echo $isLoggedIn ? 'notifications.php' : 'login.php'; ?>">
            <i class="fa-solid fa-bell"></i>
            الإشعارات
        </a>

        <a href="<?php echo $isLoggedIn ? 'profile.php' : 'login.php'; ?>">
            <i class="fa-solid fa-user"></i>
            الملف الشخصي
        </a>

        <a href="<?php echo $isLoggedIn ? 'settings.php' : 'login.php'; ?>">
            <i class="fa-solid fa-gear"></i>
            الإعدادات
        </a>

        <?php if ($isLoggedIn): ?>
        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            تسجيل الخروج
        </a>
        <?php endif; ?>

    </nav>

</aside>


<!-- =========================
     MAIN
========================= -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-title">

            <i class="fa-solid fa-trash-can"></i>

            <h1>
                خدمات النفايات
            </h1>

        </div>

        <div class="top-actions">

            <div class="search">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="البحث ..."
                >

            </div>

            <a href="<?php echo $isLoggedIn ? 'notifications.php' : 'login.php'; ?>" class="bell">

                <i class="fa-solid fa-bell"></i>

                <span>3</span>

            </a>

            <a href="<?php echo $isLoggedIn ? 'profile.php' : 'login.php'; ?>" class="user">

                <i class="fa-solid fa-user"></i>

            </a>

        </div>

    </header>


    <!-- HERO -->

    <section class="hero">

        <div class="hero-content">


        

          


        

            </div>

        </div>

    </section>


    <div class="content">


        <!-- STATUS -->

        <div class="status-grid">

            <div class="status-card">

                <div class="status-top">

                    <span class="status-label">
                        حالة الجمع اليوم
                    </span>

                    <div class="status-icon">
                        <i class="fa-solid fa-truck"></i>
                    </div>

                </div>

                <div class="status-value">
                    جاري العمل
                </div>

                <div class="status-desc">
                    ● المركبة في منطقتك
                </div>

            </div>


            <div class="status-card">

                <div class="status-top">

                    <span class="status-label">
                        الموعد القادم
                    </span>

                    <div class="status-icon">
                        <i class="fa-solid fa-calendar-days"></i>
                    </div>

                </div>

                <div class="status-value"><?php echo htmlspecialchars($nextCollection["collection_day"], ENT_QUOTES, "UTF-8"); ?></div>

                <div class="status-desc">
                    <?php echo htmlspecialchars($nextCollection["waste_type"], ENT_QUOTES, "UTF-8"); ?> - <?php echo htmlspecialchars($nextCollection["collection_time"], ENT_QUOTES, "UTF-8"); ?>
                </div>

            </div>


            <div class="status-card">

                <div class="status-top">

                    <span class="status-label">
                        كمية النفايات الشهرية
                    </span>

                    <div class="status-icon">
                        <i class="fa-solid fa-recycle"></i>
                    </div>

                </div>

                <div class="status-value">
                    <?php echo $isLoggedIn ? $wasteAmount . " كجم" : "—"; ?>
                </div>

                <div class="status-desc">
                    <?php echo $isLoggedIn ? "↓ 12% عن الشهر السابق" : "سجّل الدخول لعرض بياناتك"; ?>
                </div>

            </div>


            <div class="status-card">

                <div class="status-top">

                    <span class="status-label">
                        معدل إعادة التدوير
                    </span>

                    <div class="status-icon">
                        <i class="fa-solid fa-leaf"></i>
                    </div>

                </div>

                <div class="status-value">
                    <?php echo $isLoggedIn ? $recyclingRate . "%" : "—"; ?>
                </div>

                <div class="status-desc">
                    <?php echo $isLoggedIn ? "هدف المدينة 75%" : "سجّل الدخول لعرض بياناتك"; ?>
                </div>

            </div>

        </div>


        <!-- ANALYTICS TITLE -->

        <div class="section-title">

            <h2>
                <i class="fa-solid fa-chart-column"></i>
                الإحصائيات والتحليلات
            </h2>

        </div>


        <!-- ANALYTICS -->

        <div class="analytics">


            <!-- CHART -->

            <div class="panel">

                <div class="panel-head">

                    <h3>
                        كمية النفايات المجمعة
                        <span>(آخر 6 أشهر)</span>
                    </h3>

                    <span>
                        6 أشهر
                    </span>

                </div>

                <div class="chart">

                    <?php foreach ($months as $month => $value): ?>

                        <div class="bar-item">

                            <div class="bar-value">
                                <?php echo $value; ?>
                            </div>

                            <div
                                class="bar"
                                style="height: <?php echo ($value / 600) * 100; ?>%;"
                            ></div>

                            <div class="bar-month">
                                <?php echo $month; ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>


            <!-- DONUT -->

            <div class="panel">

                <div class="panel-head">

                    <h3>
                        توزيع أنواع النفايات
                    </h3>

                </div>

                <div class="donut-box">

                    <div class="donut">

                        <div class="donut-inner">

                            <strong>
                                <?php echo $wasteAmount; ?>
                            </strong>

                            <span>
                                كجم هذا الشهر
                            </span>

                        </div>

                    </div>


                    <div class="legend">

                        <div class="legend-row">

                            <span class="legend-name">
                                <span class="dot green"></span>
                                نفايات عامة
                            </span>

                            <b>57%</b>

                        </div>

                        <div class="legend-row">

                            <span class="legend-name">
                                <span class="dot blue"></span>
                                نفايات قابلة للتدوير
                            </span>

                            <b>23%</b>

                        </div>

                        <div class="legend-row">

                            <span class="legend-name">
                                <span class="dot yellow"></span>
                                نفايات عضوية
                            </span>

                            <b>12%</b>

                        </div>

                        <div class="legend-row">

                            <span class="legend-name">
                                <span class="dot gray"></span>
                                نفايات أخرى
                            </span>

                            <b>8%</b>

                        </div>

                    </div>

                </div>

            </div>


            <!-- GOALS -->

            <div class="panel">

                <div class="panel-head">

                    <h3>
                        أهداف المدينة البيئية
                    </h3>

                </div>


                <div class="goal">

                    <div class="goal-top">

                        <span>
                            <i class="fa-solid fa-leaf"></i>
                            زيادة إعادة التدوير
                        </span>

                        <b>68%</b>

                    </div>

                    <div class="progress">
                        <span style="width:68%;"></span>
                    </div>

                </div>


                <div class="goal">

                    <div class="goal-top">

                        <span>
                            <i class="fa-solid fa-chart-column"></i>
                            تقليل النفايات
                        </span>

                        <b>72%</b>

                    </div>

                    <div class="progress">
                        <span style="width:72%;"></span>
                    </div>

                </div>


                <div class="goal">

                    <div class="goal-top">

                        <span>
                            <i class="fa-solid fa-trash-can"></i>
                            الحاويات الذكية
                        </span>

                        <b>82%</b>

                    </div>

                    <div class="progress">
                        <span style="width:82%;"></span>
                    </div>

                </div>


                <div class="goal">

                    <div class="goal-top">

                        <span>
                            <i class="fa-solid fa-tree"></i>
                            نظافة المدينة
                        </span>

                        <b>91%</b>

                    </div>

                    <div class="progress">
                        <span style="width:91%;"></span>
                    </div>

                </div>

            </div>

        </div>


        <!-- SERVICES -->

        <div class="section-title">

            <h2>
                <i class="fa-solid fa-grip"></i>
                خدمات النفايات
            </h2>

            <span>
                اختر الخدمة التي تحتاجها
            </span>

        </div>


        <div class="services-grid">


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-trash-can"></i>
                </div>

                <h3>
                    الإبلاغ عن حاوية ممتلئة
                </h3>

                <p>
                    الإبلاغ عن حاوية نفايات ممتلئة
                    في الحي أو أحد الشوارع.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>" class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('containerModal');"<?php endif; ?>>
                    <?php echo $isLoggedIn ? 'إرسال بلاغ ←' : 'تسجيل الدخول ←'; ?>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-truck"></i>
                </div>

                <h3>
                    طلب جمع نفايات
                </h3>

                <p>
                    طلب جمع نفايات كبيرة أو خاصة
                    من المنزل.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>" class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('collectionModal');"<?php endif; ?>>
                    <?php echo $isLoggedIn ? 'تقديم طلب ←' : 'تسجيل الدخول ←'; ?>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>

                <h3>
                    جدول جمع النفايات
                </h3>

                <p>
                    عرض مواعيد جمع النفايات
                    في منطقتك.
                </p>

                <a href="javascript:void(0)" class="service-btn"
                   onclick="openModal('scheduleModal');">
                    عرض الجدول ←
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-recycle"></i>
                </div>

                <h3>
                    إعادة التدوير
                </h3>

                <p>
                    معرفة مراكز إعادة التدوير
                    وأماكن التسليم.
                </p>

                <a href="javascript:void(0)" class="service-btn"
                   onclick="openModal('recyclingModal');">
                    عرض المراكز ←
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>

                <h3>
                    الإبلاغ عن مشكلة
                </h3>

                <p>
                    الإبلاغ عن مشكلة في النظافة
                    أو تراكم النفايات.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>" class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('cleanlinessModal');"<?php endif; ?>>
                    <?php echo $isLoggedIn ? 'إرسال بلاغ ←' : 'تسجيل الدخول ←'; ?>
                </a>

            </div>


            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <h3>
                    متابعة الطلبات
                </h3>

                <p>
                    متابعة حالة طلباتك وبلاغاتك
                    السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>" class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('requestsModal');"<?php endif; ?>>
                    <?php echo $isLoggedIn ? 'متابعة الطلب ←' : 'تسجيل الدخول ←'; ?>
                </a>

            </div>

        </div>


        <!-- BOTTOM -->

        <div class="bottom-grid">

            <!-- NOTIFICATIONS -->

            <div class="panel">

                <div class="panel-head">

                    <h3>
                        <i class="fa-solid fa-bell"
                           style="color:#5cff67;"></i>
                        أحدث التنبيهات
                    </h3>

                    <a href="notifications.php"
                       style="color:#5cff67;font-size:10px;">
                        عرض الكل
                    </a>

                </div>

                <div class="notice success">

                    <div class="notice-icon">
                        <i class="fa-solid fa-check"></i>
                    </div>

                    <div class="notice-text">

                        <strong>
                            حالة جمع النفايات
                        </strong>

                        <span>
                            خدمة جمع النفايات تعمل بشكل طبيعي
                        </span>

                    </div>

                    <small>
                        الآن
                    </small>

                </div>

                <div class="notice warning">

                    <div class="notice-icon">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </div>

                    <div class="notice-text">

                        <strong>
                            تذكير بموعد الجمع
                        </strong>

                        <span>
                            <?php echo htmlspecialchars($nextCollection["collection_day"], ENT_QUOTES, "UTF-8"); ?>
                            -
                            <?php echo htmlspecialchars($nextCollection["collection_time"], ENT_QUOTES, "UTF-8"); ?>
                        </span>

                    </div>

                    <small>
                        اليوم
                    </small>

                </div>

                <div class="notice">

                    <div class="notice-icon">
                        <i class="fa-solid fa-recycle"></i>
                    </div>

                    <div class="notice-text">

                        <strong>
                            إعادة التدوير
                        </strong>

                        <span>
                            معدل إعادة التدوير الحالي:
                            <?php echo number_format($recyclingRate, 0); ?>%
                        </span>

                    </div>

                    <small>
                        محدث
                    </small>

                </div>

            </div>


            <!-- QUICK STATS -->

            <div class="panel">

                <div class="panel-head">

                    <h3>
                        <i class="fa-solid fa-chart-simple"
                           style="color:#5cff67;"></i>
                        إحصائية سريعة
                    </h3>

                </div>

                <div class="quick-stats">

                    <div class="quick-stat">

                        <i class="fa-solid fa-truck"></i>

                        <div>
                            <strong>3</strong>
                            <span>شاحنات جمع تعمل يومياً</span>
                        </div>

                    </div>


                    <div class="quick-stat">

                        <i class="fa-solid fa-trash-can"></i>

                        <div>
                            <strong>12</strong>
                            <span>حاوية ذكية في منطقتك</span>
                        </div>

                    </div>


                    <div class="quick-stat">

                        <i class="fa-solid fa-recycle"></i>

                        <div>
                            <strong><?php echo number_format($recyclingRate, 0); ?>%</strong>
                            <span>معدل إعادة التدوير</span>
                        </div>

                    </div>


                    <div class="quick-stat">

                        <i class="fa-solid fa-weight-hanging"></i>

                        <div>
                            <strong><?php echo $isLoggedIn ? number_format($wasteAmount, 0) : "—"; ?></strong>
                            <span><?php echo $isLoggedIn ? "كجم هذا الشهر" : "سجّل الدخول لعرض بياناتك"; ?></span>
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- LAST REQUESTS -->

        <div class="panel last-requests-panel">

            <div class="panel-head">

                <h3>
                    <i class="fa-solid fa-clock-rotate-left"
                       style="color:#5cff67;"></i>
                    آخر طلباتي
                </h3>

                <a href="<?php echo $isLoggedIn ? 'requests.php' : 'login.php'; ?>"
                   style="color:#5cff67;font-size:10px;">
                    <?php echo $isLoggedIn ? 'عرض الكل' : 'تسجيل الدخول'; ?>
                </a>

            </div>

            <?php if (!$isLoggedIn): ?>

                <div class="center-message">
                    طلباتك الشخصية متاحة بعد تسجيل الدخول.
                    <br><br>
                    <a href="login.php"
                       style="display:inline-block;color:#5cff67;font-weight:700;">
                        تسجيل الدخول لمتابعة الطلبات ←
                    </a>
                </div>

            <?php elseif (empty($wasteRequests)): ?>

                <div class="center-message">
                    لا توجد طلبات نفايات مسجلة لديك حاليًا.
                </div>

            <?php else: ?>

                <div class="last-requests-grid">

                    <?php foreach (array_slice($wasteRequests, 0, 3) as $request): ?>

                        <div class="last-request-card">

                            <div class="request-id">
                                #<?php echo (int)$request["id"]; ?>
                            </div>

                            <strong>
                                <?php echo htmlspecialchars(
                                    $request["service"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </strong>

                            <p>
                                <?php echo htmlspecialchars(
                                    $request["description"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </p>

                            <span class="request-status">
                                <?php echo htmlspecialchars(
                                    $request["status"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>


    </div>


    <footer>
        © 2026 المدينة الذكية — جميع الحقوق محفوظة
    </footer>

</main>



<!-- =========================
     WASTE MODALS
========================= -->

<div class="smart-modal" id="containerModal"
     onclick="closeOutside(event,'containerModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-trash-can"></i>
                الإبلاغ عن حاوية ممتلئة
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('containerModal')">
                ×
            </button>

        </div>

        <form method="post">

            <input type="hidden"
                   name="action"
                   value="full_container">

            <label>موقع الحاوية</label>

            <input type="text"
                   name="location"
                   required
                   placeholder="مثال: حي النخيل - شارع 5">

            <label>تفاصيل البلاغ</label>

            <textarea name="description"
                      required
                      placeholder="اكتب حالة الحاوية أو المشكلة..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال البلاغ
            </button>

        </form>

    </div>

</div>


<div class="smart-modal" id="collectionModal"
     onclick="closeOutside(event,'collectionModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-truck"></i>
                طلب جمع نفايات
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('collectionModal')">
                ×
            </button>

        </div>

        <form method="post">

            <input type="hidden"
                   name="action"
                   value="collection_request">

            <label>نوع النفايات</label>

            <select name="waste_type" required>

                <option value="">اختر النوع</option>
                <option value="نفايات كبيرة">نفايات كبيرة</option>
                <option value="أثاث قديم">أثاث قديم</option>
                <option value="أجهزة إلكترونية">أجهزة إلكترونية</option>
                <option value="نفايات منزلية خاصة">نفايات منزلية خاصة</option>

            </select>

            <label>الموقع</label>

            <input type="text"
                   name="location"
                   required
                   placeholder="موقع جمع النفايات">

            <label>التفاصيل</label>

            <textarea name="description"
                      required
                      placeholder="اكتب تفاصيل النفايات المطلوبة للجمع..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                تقديم طلب الجمع
            </button>

        </form>

    </div>

</div>


<div class="smart-modal" id="scheduleModal"
     onclick="closeOutside(event,'scheduleModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-calendar-days"></i>
                جدول جمع النفايات
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('scheduleModal')">
                ×
            </button>

        </div>

        <div class="info-box">

            <strong style="color:#fff;">
                مواعيد الجمع المتوفرة
            </strong>

            <br>

            يتم عرض المواعيد المسجلة في قاعدة بيانات المدينة.

        </div>

        <?php
        $scheduleResult = null;
        $scheduleRows = [];

        $scheduleConn = new mysqli("localhost", "root", "", "smartcity");
        if (!$scheduleConn->connect_error) {
            $scheduleConn->set_charset("utf8mb4");
            $scheduleResult = $scheduleConn->query("
                SELECT area_name, collection_day, collection_time, waste_type
                FROM waste_collection
                WHERE status = 'نشطة'
                ORDER BY id ASC
            ");

            if ($scheduleResult) {
                while ($scheduleRow = $scheduleResult->fetch_assoc()) {
                    $scheduleRows[] = $scheduleRow;
                }
            }
            $scheduleConn->close();
        }
        ?>

        <?php if (empty($scheduleRows)): ?>

            <div class="center-message">
                لا توجد مواعيد مسجلة حاليًا.
            </div>

        <?php else: ?>

            <?php foreach ($scheduleRows as $row): ?>

                <div class="request-item">

                    <strong>
                        <?php echo htmlspecialchars(
                            $row["area_name"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </strong>

                    <p>
                        <?php echo htmlspecialchars(
                            $row["collection_day"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                        -
                        <?php echo htmlspecialchars(
                            $row["collection_time"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </p>

                    <small>
                        <?php echo htmlspecialchars(
                            $row["waste_type"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>


<div class="smart-modal" id="recyclingModal"
     onclick="closeOutside(event,'recyclingModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-recycle"></i>
                مراكز إعادة التدوير
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('recyclingModal')">
                ×
            </button>

        </div>

        <?php if (empty($recyclingCenters)): ?>

            <div class="center-message">
                لا توجد مراكز إعادة تدوير مسجلة حاليًا.
            </div>

        <?php else: ?>

            <?php foreach ($recyclingCenters as $center): ?>

                <div class="request-item">

                    <strong>
                        <?php echo htmlspecialchars(
                            $center["name"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </strong>

                    <p>
                        📍
                        <?php echo htmlspecialchars(
                            $center["location"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                        <br>
                        ♻️
                        <?php echo htmlspecialchars(
                            $center["accepted_materials"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </p>

                    <small>
                        ⏰
                        <?php echo htmlspecialchars(
                            $center["working_hours"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

        <button class="modal-submit"
                type="button"
                onclick="closeModal('recyclingModal');openModal('recyclingRequestModal');">
            <i class="fa-solid fa-paper-plane"></i>
            طلب إعادة تدوير
        </button>

    </div>

</div>


<div class="smart-modal" id="recyclingRequestModal"
     onclick="closeOutside(event,'recyclingRequestModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-recycle"></i>
                طلب إعادة تدوير
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('recyclingRequestModal')">
                ×
            </button>

        </div>

        <form method="post">

            <input type="hidden"
                   name="action"
                   value="recycling_request">

            <label>نوع المواد</label>

            <input type="text"
                   name="material"
                   required
                   placeholder="مثال: بلاستيك، ورق، زجاج">

            <label>الموقع</label>

            <input type="text"
                   name="location"
                   required
                   placeholder="موقع استلام المواد">

            <label>التفاصيل</label>

            <textarea name="description"
                      required
                      placeholder="اكتب تفاصيل طلب إعادة التدوير..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال الطلب
            </button>

        </form>

    </div>

</div>


<div class="smart-modal" id="cleanlinessModal"
     onclick="closeOutside(event,'cleanlinessModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-triangle-exclamation"></i>
                الإبلاغ عن مشكلة نظافة
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('cleanlinessModal')">
                ×
            </button>

        </div>

        <form method="post">

            <input type="hidden"
                   name="action"
                   value="cleanliness_report">

            <label>الموقع</label>

            <input type="text"
                   name="location"
                   required
                   placeholder="مكان المشكلة">

            <label>وصف المشكلة</label>

            <textarea name="description"
                      required
                      placeholder="اكتب تفاصيل مشكلة النظافة..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال البلاغ
            </button>

        </form>

    </div>

</div>


<div class="smart-modal" id="requestsModal"
     onclick="closeOutside(event,'requestsModal')">

    <div class="modal-box">

        <div class="modal-head">

            <h3>
                <i class="fa-solid fa-clock-rotate-left"></i>
                متابعة طلبات النفايات
            </h3>

            <button class="modal-close"
                    type="button"
                    onclick="closeModal('requestsModal')">
                ×
            </button>

        </div>

        <?php if (!$isLoggedIn): ?>

            <div class="center-message">
                متابعة الطلبات متاحة بعد تسجيل الدخول.
                <br><br>
                <a href="login.php"
                   style="display:inline-block;color:#5cff67;font-weight:700;">
                    تسجيل الدخول ←
                </a>
            </div>

        <?php elseif (empty($wasteRequests)): ?>

            <div class="center-message">
                لا توجد طلبات نفايات مسجلة لديك حاليًا.
            </div>

        <?php else: ?>

            <?php foreach ($wasteRequests as $request): ?>

                <div class="request-item">

                    <strong>
                        #<?php echo (int)$request["id"]; ?>
                        -
                        <?php echo htmlspecialchars(
                            $request["service"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </strong>

                    <p>
                        <?php echo htmlspecialchars(
                            $request["description"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </p>

                    <small>
                        الحالة:
                        <?php echo htmlspecialchars(
                            $request["status"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>

                        |
                        <?php echo htmlspecialchars(
                            $request["created_at"],
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>


<?php if ($message !== ""): ?>

    <div class="flash-message <?php echo $messageType === "error" ? "error" : ""; ?>">

        <i class="fa-solid <?php echo $messageType === "error" ? "fa-circle-exclamation" : "fa-circle-check"; ?>"></i>

        <?php echo htmlspecialchars(
            $message,
            ENT_QUOTES,
            "UTF-8"
        ); ?>

    </div>

<?php endif; ?>


<!-- TOAST -->

<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastText">
        تم تنفيذ العملية
    </span>

</div>


<script>


    function openModal(id) {
        const modal = document.getElementById(id);

        if (modal) {
            modal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);

        if (modal) {
            modal.classList.remove("show");
            document.body.style.overflow = "";
        }
    }

    function closeOutside(event, id) {
        if (event.target.id === id) {
            closeModal(id);
        }
    }

    document.addEventListener("keydown", function(event) {

        if (event.key === "Escape") {

            document.querySelectorAll(".smart-modal.show").forEach(function(modal) {
                modal.classList.remove("show");
            });

            document.body.style.overflow = "";
        }

    });


    function showToast(message) {

        const toast = document.getElementById("toast");
        const text = document.getElementById("toastText");

        text.textContent = message;

        toast.classList.add("show");

        setTimeout(function () {
            toast.classList.remove("show");
        }, 2500);
    }


    /* البحث داخل الخدمات */

    const searchInput = document.getElementById("searchInput");

    searchInput.addEventListener("input", function () {

        const value = this.value.toLowerCase();

        const cards = document.querySelectorAll(".service-card");

        cards.forEach(function(card) {

            const text = card.textContent.toLowerCase();

            if (text.includes(value)) {
                card.style.display = "";
            } else {
                card.style.display = "none";
            }

        });

    });

</script>

</body>
</html>