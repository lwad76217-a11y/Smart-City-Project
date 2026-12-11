<?php
// ========================================
// SMART CITY - MAINTENANCE SERVICES
// نظام خدمات الصيانة الذكي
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

$message = $_SESSION["maintenance_message"] ?? "";
$message_type = $_SESSION["maintenance_message_type"] ?? "success";
unset($_SESSION["maintenance_message"], $_SESSION["maintenance_message_type"]);

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* ========================================
   استقبال طلبات الصيانة من المواطن
======================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && $isLoggedIn) {
    $action = $_POST["action"] ?? "";

    $serviceMap = [
        "home_maintenance" => "طلب صيانة منزلية",
        "electrical_issue"  => "أعطال الكهرباء",
        "facility_maintenance" => "صيانة المرافق",
        "fault_report" => "الإبلاغ عن عطل"
    ];

    if (isset($serviceMap[$action])) {
        $service = $serviceMap[$action];
        $description = trim($_POST["description"] ?? "");
        $location = trim($_POST["location"] ?? "");

        if ($description === "") {
            $message = "يرجى كتابة وصف المشكلة قبل إرسال الطلب.";
            $message_type = "error";
        } else {
            if ($location !== "") {
                $description = "الموقع: " . $location . " | " . $description;
            }

            $status = "قيد المعالجة";
            $notes = "تم استلام الطلب وتحويله إلى قسم الصيانة";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param("issss", $user_id, $service, $description, $status, $notes);

            if ($stmt->execute()) {
                $message = "تم إرسال طلب الصيانة بنجاح. رقم الطلب: #" . $stmt->insert_id;
            } else {
                $message = "حدث خطأ أثناء إرسال الطلب، حاول مرة أخرى.";
                $message_type = "error";
            }
            $stmt->close();
        }
    }

    if ($message !== "") {
        $_SESSION["maintenance_message"] = $message;
        $_SESSION["maintenance_message_type"] = $message_type;
        header("Location: maintenance.php");
        exit;
    }
}

/* ========================================
   جلب طلبات الصيانة الخاصة بالمواطن الحالي
======================================== */

$maintenanceServices = [
    "طلب صيانة منزلية",
    "طلب صيانة",
    "أعطال الكهرباء",
    "صيانة المرافق",
    "الإبلاغ عن عطل"
];

$maintenanceRequests = [];

if ($isLoggedIn) {
    $stmt = $conn->prepare("
        SELECT id, service, description, status, created_at, notes
        FROM requests
        WHERE user_id = ?
          AND (
            service IN ('طلب صيانة منزلية','طلب صيانة','أعطال الكهرباء','صيانة المرافق','الإبلاغ عن عطل')
          )
        ORDER BY created_at DESC, id DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $maintenanceRequests[] = $row;
    }
    $stmt->close();
}

$totalRequests = count($maintenanceRequests);
$completedRequests = 0;
$processingRequests = 0;
$newRequests = 0;

foreach ($maintenanceRequests as $request) {
    $status = trim($request["status"] ?? "");

    if ($status === "مكتمل") {
        $completedRequests++;
    } elseif ($status === "قيد المعالجة") {
        $processingRequests++;
    } elseif ($status === "جديد") {
        $newRequests++;
    }
}

$openRequests = $processingRequests + $newRequests;
$completionPercent = $totalRequests > 0
    ? round(($completedRequests / $totalRequests) * 100)
    : 0;
$notCompletedPercent = 100 - $completionPercent;

/* ========================================
   آخر 6 أشهر للطلبات
======================================== */

$monthNames = [
    1 => "يناير", 2 => "فبراير", 3 => "مارس", 4 => "أبريل",
    5 => "مايو", 6 => "يونيو", 7 => "يوليو", 8 => "أغسطس",
    9 => "سبتمبر", 10 => "أكتوبر", 11 => "نوفمبر", 12 => "ديسمبر"
];

$monthsData = [];
$firstMonth = new DateTime("first day of this month");

for ($i = 5; $i >= 0; $i--) {
    $monthDate = clone $firstMonth;
    $monthDate->modify("-$i months");

    $year = (int)$monthDate->format("Y");
    $month = (int)$monthDate->format("n");
    $count = 0;

    foreach ($maintenanceRequests as $request) {
        $created = strtotime($request["created_at"]);
        if ($created !== false
            && (int)date("Y", $created) === $year
            && (int)date("n", $created) === $month) {
            $count++;
        }
    }

    $monthsData[] = [
        "label" => $monthNames[$month],
        "count" => $count
    ];
}

$maxMonthlyCount = 0;
foreach ($monthsData as $monthData) {
    $maxMonthlyCount = max($maxMonthlyCount, $monthData["count"]);
}
$maxMonthlyCount = max($maxMonthlyCount, 1);

/* الفنيون المتاحون قيمة تشغيلية للنظام وليست بيانات يدخلها المواطن */
$availableTechnicians = 18;

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>خدمات الصيانة | المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at 80% 10%, rgba(0, 210, 255, .08), transparent 30%),
                radial-gradient(circle at 20% 80%, rgba(0, 255, 170, .04), transparent 30%),
                #020b14;
            color: #fff;
            min-height: 100vh;
        }

        /* ================= SIDEBAR ================= */

        .sidebar {
            position: fixed;
            top: 0;
            left: auto; right: 0;
            width: 250px;
            height: 100vh;
            background: linear-gradient(180deg, #041522, #020b14);
            border-left: 1px solid rgba(53,217,255,.15);
            box-shadow: 10px 0 35px rgba(0,0,0,.35);
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-logo {
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }

        .sidebar-logo i {
            color: #35d9ff;
            font-size: 28px;
            filter: drop-shadow(0 0 10px rgba(53,217,255,.5));
        }

        .sidebar-logo span {
            font-size: 19px;
            font-weight: 800;
        }

        .sidebar-menu {
            padding: 18px 12px;
        }

        .menu-title {
            color: #607989;
            font-size: 10px;
            margin: 13px 10px;
            letter-spacing: 1px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            margin-bottom: 5px;
            border-radius: 12px;
            color: #a9bac7;
            text-decoration: none;
            font-size: 13px;
            transition: .3s;
        }

        .sidebar-menu a i {
            width: 22px;
            text-align: center;
            font-size: 16px;
        }

        .sidebar-menu a:hover {
            color: #fff;
            background: rgba(53,217,255,.08);
            transform: translateX(4px);
        }

        .sidebar-menu a.active {
            color: #35d9ff;
            background: linear-gradient(
                90deg,
                rgba(53,217,255,.17),
                rgba(53,217,255,.03)
            );
            box-shadow: inset 3px 0 0 #35d9ff;
        }

        /* ================= MAIN ================= */

        .main {
            margin-right: 250px;
            min-height: 100vh;
        }

        /* ================= TOPBAR ================= */

        .topbar {
            height: 78px;
            padding: 0 35px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(2,12,22,.82);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid rgba(255,255,255,.07);
            position: sticky;
            top: 0;
            z-index: 900;
        }

        .page-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .page-title i {
            color: #35d9ff;
            font-size: 23px;
        }

        .page-title h2 {
            font-size: 20px;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-box {
            width: 245px;
            height: 40px;
            border-radius: 22px;
            background: rgba(255,255,255,.045);
            border: 1px solid rgba(53,217,255,.18);
            display: flex;
            align-items: center;
            padding: 0 15px;
            gap: 10px;
        }

        .search-box i {
            color: #35d9ff;
        }

        .search-box input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            color: white;
        }

        .search-box input::placeholder {
            color: #6e8492;
        }

        .top-icon {
            width: 41px;
            height: 41px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.08);
            color: #a9bac7;
            cursor: pointer;
            transition: .3s;
        }

        .top-icon:hover {
            color: #35d9ff;
            border-color: rgba(53,217,255,.4);
        }

        /* ================= HERO ================= */

        .maintenance-hero {
            position: relative;
            min-height: 330px;
            margin: 30px 35px 18px;
            border-radius: 25px;
            overflow: hidden;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,10,18,.94) 0%,
                    rgba(2,10,18,.78) 28%,
                    rgba(2,10,18,.40) 57%,
                    rgba(2,10,18,.08) 100%
                ),
                url("images/maintenance.jpg");

            background-size: cover;
            background-position: center;

            border: 1px solid rgba(53,217,255,.22);
            box-shadow: 0 20px 50px rgba(0,0,0,.42);
        }

        .hero-content {
            position: absolute;
            left: 38px;
            top: 50%;
            transform: translateY(-50%);
            width: 560px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            border-radius: 20px;
            color: #35d9ff;
            background: rgba(53,217,255,.10);
            border: 1px solid rgba(53,217,255,.28);
            font-size: 12px;
            margin-bottom: 17px;
        }

        .hero-content h1 {
            font-size: 46px;
            line-height: 1.2;
            margin-bottom: 12px;
            font-weight: 900;
        }

        .hero-content h1 span {
            color: #35d9ff;
        }

        .hero-content p {
            color: #c5d3dc;
            font-size: 14px;
            line-height: 1.9;
            max-width: 520px;
        }

        .hero-pills {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .hero-pill {
            padding: 9px 14px;
            border-radius: 20px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.11);
            color: #dce7ed;
            font-size: 11px;
        }

        .hero-pill i {
            color: #35d9ff;
            margin-left: 6px;
        }

        /* ================= SECTION ================= */

        .section {
            padding: 0 35px 20px;
        }

        .section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .section-head h3 {
            font-size: 20px;
        }

        .section-head p {
            color: #71889b;
            font-size: 11px;
            margin-top: 4px;
        }

        .view-all {
            color: #35d9ff;
            text-decoration: none;
            font-size: 11px;
        }

        /* ================= STATUS ================= */

        .status-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 15px;
        }

        .status-card {
            padding: 20px;
            min-height: 130px;
            border-radius: 17px;
            background:
                linear-gradient(
                    145deg,
                    rgba(7,32,49,.95),
                    rgba(3,17,28,.95)
                );
            border: 1px solid rgba(53,217,255,.13);
            transition: .3s;
        }

        .status-card:hover {
            transform: translateY(-4px);
            border-color: rgba(53,217,255,.32);
        }

        .status-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(53,217,255,.10);
            color: #35d9ff;
            font-size: 18px;
            margin-bottom: 12px;
        }

        .status-card h4 {
            color: #8fa6b5;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .status-value {
            font-size: 25px;
            font-weight: 800;
        }

        .status-small {
            color: #607989;
            font-size: 10px;
            margin-top: 4px;
        }

        .good {
            color: #42e6a4;
        }

        /* ================= ANALYTICS ================= */

        .analytics-grid {
            display: grid;
            grid-template-columns: 1.35fr .75fr 1.1fr;
            gap: 15px;
        }

        .panel {
            padding: 20px;
            border-radius: 18px;
            background:
                linear-gradient(
                    145deg,
                    rgba(7,29,45,.95),
                    rgba(3,15,25,.95)
                );
            border: 1px solid rgba(53,217,255,.11);
        }

        .panel-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .panel-title h4 {
            font-size: 14px;
        }

        .panel-title span {
            color: #35d9ff;
            font-size: 10px;
        }

        /* ================= BARS ================= */

        .bars {
            height: 185px;
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,.07);
            padding-bottom: 0;
        }

        .bar-item {
            width: 13%;
            height: 100%;
            position: relative;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .bar {
            width: 100%;
            max-width: 35px;
            border-radius: 7px 7px 0 0;
            background: linear-gradient(
                180deg,
                #35d9ff,
                #0863ad
            );
            box-shadow: 0 0 18px rgba(53,217,255,.18);
        }

        .bar-label {
            position: absolute;
            bottom: -23px;
            font-size: 9px;
            color: #71889b;
        }

        /* ================= DONUT ================= */

        .donut-wrap {
            min-height: 185px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 18px;
        }

        .donut {
            width: 135px;
            height: 135px;
            border-radius: 50%;
            background:
                conic-gradient(
                    #35d9ff 0deg 295deg,
                    #405466 295deg 360deg
                );
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .donut::after {
            content: "";
            position: absolute;
            inset: 20px;
            border-radius: 50%;
            background: #061521;
        }

        .donut-center {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .donut-center strong {
            display: block;
            font-size: 25px;
        }

        .donut-center span {
            color: #71889b;
            font-size: 9px;
        }

        .legend div {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #9db0bd;
            font-size: 10px;
            margin-bottom: 10px;
        }

        .legend-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #35d9ff;
        }

        .legend-dot.gray {
            background: #405466;
        }

        /* ================= REQUESTS TABLE ================= */

        .requests-table {
            width: 100%;
            border-collapse: collapse;
        }

        .requests-table th {
            color: #71889b;
            font-size: 10px;
            padding: 11px 8px;
            text-align: right;
            border-bottom: 1px solid rgba(255,255,255,.07);
        }

        .requests-table td {
            color: #c5d2da;
            font-size: 10px;
            padding: 12px 8px;
            border-bottom: 1px solid rgba(255,255,255,.045);
        }

        .request-status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 13px;
            font-size: 9px;
        }

        .status-processing {
            color: #ffd166;
            background: rgba(255,209,102,.10);
        }

        .status-done {
            color: #42e6a4;
            background: rgba(66,230,164,.10);
        }

        .status-new {
            color: #35d9ff;
            background: rgba(53,217,255,.10);
        }

        /* ================= SERVICES ================= */

        .services-grid {
            display: grid;
            grid-template-columns: repeat(6,1fr);
            gap: 12px;
        }

        .service-card {
            padding: 18px 14px;
            border-radius: 17px;
            background:
                linear-gradient(
                    145deg,
                    rgba(6,29,45,.96),
                    rgba(3,16,27,.96)
                );
            border: 1px solid rgba(53,217,255,.10);
            transition: .3s;
            text-align: center;
        }

        .service-card:hover {
            transform: translateY(-6px);
            border-color: rgba(53,217,255,.35);
            box-shadow: 0 15px 35px rgba(0,0,0,.3);
        }

        .service-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(53,217,255,.09);
            color: #35d9ff;
            font-size: 20px;
        }

        .service-card h4 {
            font-size: 13px;
            margin-bottom: 7px;
        }

        .service-card p {
            color: #748b99;
            font-size: 9px;
            line-height: 1.7;
            min-height: 32px;
        }

        .service-btn {
            display: block;
            margin-top: 12px;
            padding: 7px 8px;
            border: 1px solid #35d9ff;
            border-radius: 18px;
            color: #35d9ff;
            text-decoration: none;
            font-size: 9px;
            transition: .3s;
        }

        .service-btn:hover {
            background: #35d9ff;
            color: #02101a;
        }

        /* ================= QUICK INFO ================= */

        .quick-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 15px;
        }

        .quick-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px;
            border-radius: 17px;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
        }

        .quick-card i {
            width: 45px;
            height: 45px;
            flex-shrink: 0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #35d9ff;
            background: rgba(53,217,255,.08);
        }

        .quick-card h4 {
            font-size: 12px;
            margin-bottom: 5px;
        }

        .quick-card p {
            color: #71889b;
            font-size: 9px;
            line-height: 1.7;
        }

        /* ================= TOAST ================= */

        .toast {
            position: fixed;
            bottom: 25px;
            right: 25px;
            background: #071c2b;
            border: 1px solid rgba(53,217,255,.3);
            padding: 14px 20px;
            border-radius: 13px;
            box-shadow: 0 15px 40px rgba(0,0,0,.5);
            display: none;
            z-index: 3000;
            font-size: 12px;
        }

        .toast i {
            color: #42e6a4;
            margin-left: 7px;
        }

        /* ================= FOOTER ================= */

        footer {
            margin-top: 15px;
            padding: 23px 35px;
            text-align: center;
            color: #526a79;
            font-size: 10px;
            border-top: 1px solid rgba(255,255,255,.06);
        }

        /* ================= RESPONSIVE ================= */

        @media(max-width:1200px) {

            .services-grid {
                grid-template-columns: repeat(3,1fr);
            }

            .analytics-grid {
                grid-template-columns: 1fr 1fr;
            }

            .analytics-grid .panel:last-child {
                grid-column: 1 / -1;
            }
        }

        @media(max-width:950px) {

            .status-grid {
                grid-template-columns: repeat(2,1fr);
            }

            .services-grid {
                grid-template-columns: repeat(2,1fr);
            }

            .quick-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:750px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-right: 210px;
            }

            .search-box {
                display: none;
            }

            .hero-content {
                width: 70%;
                left: 25px;
            }

            .hero-content h1 {
                font-size: 34px;
            }

            .analytics-grid {
                grid-template-columns: 1fr;
            }

            .analytics-grid .panel:last-child {
                grid-column: auto;
            }
        }

        @media(max-width:600px) {

            .sidebar {
                display: none;
            }

            .main {
                margin-right: 0;
            }

            .topbar {
                padding: 0 18px;
            }

            .maintenance-hero {
                margin: 20px 18px;
                min-height: 400px;
            }

            .hero-content {
                left: 20px;
                width: calc(100% - 40px);
            }

            .hero-content h1 {
                font-size: 30px;
            }

            .section {
                padding: 0 18px 20px;
            }

            .status-grid,
            .services-grid {
                grid-template-columns: 1fr;
            }
        }


        /* ================= SMART MAINTENANCE MODALS ================= */

        .smart-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 10000;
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
            width: min(520px, 100%);
            max-height: 90vh;
            overflow-y: auto;
            background: linear-gradient(145deg, #062536, #03141e);
            border: 1px solid rgba(53,217,255,.35);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 20px 70px rgba(0,0,0,.55);
            animation: modalIn .25s ease;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(20px) scale(.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .modal-head h3 {
            font-size: 19px;
        }

        .modal-head i {
            color: #35d9ff;
            margin-left: 7px;
        }

        .modal-close {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: 1px solid rgba(53,217,255,.3);
            background: transparent;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
        }

        .modal-close:hover {
            background: #35d9ff;
            color: #021018;
        }

        .modal-box label {
            display: block;
            color: #b8cbd4;
            font-size: 12px;
            margin: 12px 0 7px;
        }

        .modal-box input,
        .modal-box textarea {
            width: 100%;
            border: 1px solid rgba(53,217,255,.25);
            background: rgba(0,0,0,.22);
            color: #fff;
            border-radius: 11px;
            padding: 12px;
            outline: none;
            font-family: inherit;
        }

        .modal-box textarea {
            min-height: 110px;
            resize: vertical;
        }

        .modal-box input:focus,
        .modal-box textarea:focus {
            border-color: #35d9ff;
            box-shadow: 0 0 15px rgba(53,217,255,.08);
        }

        .modal-submit {
            width: 100%;
            margin-top: 18px;
            border: none;
            border-radius: 12px;
            padding: 13px;
            background: linear-gradient(90deg,#35d9ff,#1aa7cc);
            color: #021018;
            font-weight: bold;
            cursor: pointer;
            font-family: inherit;
        }

        .modal-submit:hover {
            box-shadow: 0 8px 25px rgba(53,217,255,.22);
            transform: translateY(-2px);
        }

        .modal-info {
            padding: 15px;
            border: 1px solid rgba(53,217,255,.18);
            background: rgba(0,0,0,.15);
            border-radius: 13px;
            line-height: 2;
            color: #b8cbd4;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .modal-info strong {
            color: #fff;
        }

        .request-item {
            padding: 14px;
            margin-bottom: 10px;
            border: 1px solid rgba(53,217,255,.14);
            background: rgba(0,0,0,.14);
            border-radius: 13px;
        }

        .request-item strong {
            color: #fff;
        }

        .request-item p {
            color: #a9bac7;
            font-size: 12px;
            line-height: 1.8;
            margin: 7px 0;
        }

        .request-item span {
            color: #35d9ff;
            font-size: 11px;
        }

        .flash-message {
            position: fixed;
            left: 30px;
            bottom: 30px;
            z-index: 11000;
            padding: 15px 20px;
            border-radius: 14px;
            background: linear-gradient(135deg,#063b34,#05241f);
            border: 1px solid rgba(53,231,173,.35);
            color: #fff;
            box-shadow: 0 15px 40px rgba(0,0,0,.4);
        }

        .flash-message i {
            color: #35e7ad;
            margin-left: 8px;
        }

        .flash-message.error {
            background: linear-gradient(135deg,#4a1717,#251010);
            border-color: rgba(255,90,90,.35);
        }

        .flash-message.error i {
            color: #ff6b6b;
        }

    </style>
</head>

<body>

<!-- ================= SIDEBAR ================= -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <i class="fa-solid fa-city"></i>

        <h2>
           Smart <span> City</span>
        </h2>

    </div>

    <div class="sidebar-menu">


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
            <i class="fa-solid fa-graduation-cap"></i>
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

        <div class="menu-title">الخدمات</div>

        <a href="map.php">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>خريطة المدينة</span>
        </a>

        <a href="<?php echo $isLoggedIn ? "notifications.php" : "login.php"; ?>">
            <i class="fa-solid fa-bell"></i>
            <span>الإشعارات</span>
        </a>

        <a href="<?php echo $isLoggedIn ? "profile.php" : "login.php"; ?>">
            <i class="fa-solid fa-user"></i>
            <span>الملف الشخصي</span>
        </a>

        <a href="<?php echo $isLoggedIn ? "settings.php" : "login.php"; ?>">
            <i class="fa-solid fa-gear"></i>
            <span>الإعدادات</span>
        </a>

        <?php if ($isLoggedIn): ?>
        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>تسجيل الخروج</span>
        </a>
        <?php else: ?>
        <a href="login.php">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>تسجيل الدخول</span>
        </a>
        <?php endif; ?>

    </div>

</aside>


<!-- ================= MAIN ================= -->

<main class="main">

    <!-- TOPBAR -->

    <header class="topbar">

        <div class="page-title">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            <h2>خدمات الصيانة</h2>
        </div>

        <div class="top-actions">

            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="البحث عن خدمة..."
                >
            </div>

            <div class="top-icon" <?php echo $isLoggedIn ? 'onclick="showToast(\'لا توجد إشعارات جديدة\')"' : 'onclick="window.location.href=\'login.php\'"'; ?>>
                <i class="fa-solid fa-bell"></i>
            </div>

            <div class="top-icon" onclick="window.location.href='<?php echo $isLoggedIn ? "profile.php" : "login.php"; ?>'">
                <i class="fa-solid fa-user"></i>
            </div>

        </div>

    </header>


    <!-- ================= HERO ================= -->

    <section class="maintenance-hero">

        <div class="hero-content">


      

            <div class="hero-pills">

             

              

             

            </div>

        </div>

    </section>


    <!-- ================= STATUS ================= -->

    <section class="section">

        <div class="status-grid">

            <div class="status-card">

                <div class="status-icon">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>

                <h4>الطلبات المفتوحة</h4>

                <div class="status-value"><?php echo $isLoggedIn ? $openRequests : "—"; ?></div>

                <div class="status-small">
                    طلب قيد المعالجة
                </div>

            </div>


            <div class="status-card">

                <div class="status-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <h4>طلبات مكتملة</h4>

                <div class="status-value good"><?php echo $isLoggedIn ? $completedRequests : "—"; ?></div>

                <div class="status-small">
                    تم إنجازها بنجاح
                </div>

            </div>


            <div class="status-card">

                <div class="status-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <h4>متوسط الاستجابة</h4>

                <div class="status-value">32 د</div>

                <div class="status-small">
                    خلال آخر 30 يوم
                </div>

            </div>


            <div class="status-card">

                <div class="status-icon">
                    <i class="fa-solid fa-user-gear"></i>
                </div>

                <h4>الفنيون المتاحون</h4>

                <div class="status-value good"><?php echo $availableTechnicians; ?></div>

                <div class="status-small">
                    جاهزون لاستقبال الطلبات
                </div>

            </div>

        </div>

    </section>


    <!-- ================= ANALYTICS + REQUESTS ================= -->

    <section class="section">

        <div class="analytics-grid">

            <!-- CHART -->

            <div class="panel">

                <div class="panel-title">

                    <h4>طلبات الصيانة خلال آخر 6 أشهر</h4>

                    <span>عرض الكل</span>

                </div>

                <div class="bars">
                    <?php foreach ($monthsData as $monthData): ?>
                        <?php
                            $barHeight = $monthData["count"] > 0
                                ? max(8, round(($monthData["count"] / $maxMonthlyCount) * 100))
                                : 0;
                        ?>
                        <div class="bar-item">
                            <div class="bar" style="height:<?php echo $barHeight; ?>%;"></div>
                            <span class="bar-label"><?php echo e($monthData["label"]); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>


            <!-- DONUT -->

            <div class="panel">

                <div class="panel-title">
                    <h4>نسبة إنجاز الطلبات</h4>
                    <span>هذا الشهر</span>
                </div>

                <div class="donut-wrap">

                    <div class="donut" style="background:conic-gradient(#35d9ff 0deg <?php echo $completionPercent * 3.6; ?>deg, #405466 <?php echo $completionPercent * 3.6; ?>deg 360deg);">

                        <div class="donut-center">
                            <strong><?php echo $isLoggedIn ? $completionPercent . "%" : "—"; ?></strong>
                            <span>مكتمل</span>
                        </div>

                    </div>

                    <div class="legend">

                        <div>
                            <span class="legend-dot"></span>
                            طلبات مكتملة <?php echo $isLoggedIn ? $completionPercent . "%" : "—"; ?>
                        </div>

                        <div>
                            <span class="legend-dot gray"></span>
                            غير مكتملة <?php echo $isLoggedIn ? $notCompletedPercent . "%" : "—"; ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- REQUESTS -->

            <div class="panel">

                <div class="panel-title">

                    <h4>آخر طلبات الصيانة</h4>

                    <a href="#" class="view-all" onclick="openModal('requestsModal'); return false;">
                        عرض الكل
                    </a>

                </div>

                <table class="requests-table">

                    <thead>

                        <tr>
                            <th>رقم الطلب</th>
                            <th>الخدمة</th>
                            <th>التاريخ</th>
                            <th>الحالة</th>
                        </tr>

                    </thead>

                    <tbody>
                        <?php if (!$isLoggedIn): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;color:#8ca2b1;padding:25px;">
                                    سجّل الدخول للوصول إلى طلبات الصيانة الخاصة بك.
                                </td>
                            </tr>
                        <?php elseif (empty($maintenanceRequests)): ?>
                            <tr>
                                <td colspan="4" style="text-align:center;color:#8ca2b1;padding:25px;">
                                    لا توجد طلبات صيانة مسجلة حاليًا.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($maintenanceRequests, 0, 4) as $request): ?>
                                <?php
                                    $status = trim($request["status"] ?? "");
                                    $statusClass = $status === "مكتمل"
                                        ? "status-done"
                                        : ($status === "جديد" ? "status-new" : "status-processing");
                                    $createdTimestamp = strtotime($request["created_at"]);
                                    $createdDate = $createdTimestamp !== false
                                        ? date("d-m-Y", $createdTimestamp)
                                        : $request["created_at"];
                                ?>
                                <tr>
                                    <td>#MT-<?php echo str_pad((int)$request["id"], 4, "0", STR_PAD_LEFT); ?></td>
                                    <td><?php echo e($request["service"]); ?></td>
                                    <td><?php echo e($createdDate); ?></td>
                                    <td>
                                        <span class="request-status <?php echo $statusClass; ?>">
                                            <?php echo e($status); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>

                </table>

            </div>

        </div>

    </section>


    <!-- ================= SERVICES ================= -->

    <section class="section">

        <div class="section-head">

            <div>
                <h3>خدمات الصيانة</h3>
                <p>اختر الخدمة التي تحتاج إليها</p>
            </div>

            <span class="view-all">
                جميع الخدمات
            </span>

        </div>


        <div class="services-grid">

            <!-- SERVICE 1 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-house"></i>
                </div>

                <h4>طلب صيانة منزلية</h4>

                <p>
                    تقديم طلب لصيانة الأعطال
                    داخل المنزل.
                </p>

                <a href="<?php echo $isLoggedIn ? "#" : "login.php"; ?>" class="service-btn" <?php if ($isLoggedIn): ?>onclick="openModal('homeMaintenanceModal'); return false;"<?php endif; ?>>
                    <?php echo $isLoggedIn ? "تقديم طلب" : "تسجيل الدخول"; ?>
                </a>

            </div>


            <!-- SERVICE 2 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-bolt"></i>
                </div>

                <h4>أعطال الكهرباء</h4>

                <p>
                    الإبلاغ عن الأعطال
                    الكهربائية ومشاكل الإنارة.
                </p>

                <a href="<?php echo $isLoggedIn ? "#" : "login.php"; ?>" class="service-btn" <?php if ($isLoggedIn): ?>onclick="openModal('electricalModal'); return false;"<?php endif; ?>>
                    <?php echo $isLoggedIn ? "إرسال بلاغ" : "تسجيل الدخول"; ?>
                </a>

            </div>


            <!-- SERVICE 3 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-droplet"></i>
                </div>

                <h4>أعطال المياه</h4>

                <p>
                    الإبلاغ عن تسربات المياه
                    ومشاكل الشبكات.
                </p>

                <a href="water.php" class="service-btn">
                    خدمات المياه
                </a>

            </div>


            <!-- SERVICE 4 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-building"></i>
                </div>

                <h4>صيانة المرافق</h4>

                <p>
                    الإبلاغ عن الأعطال
                    في المرافق العامة.
                </p>

                <a href="<?php echo $isLoggedIn ? "#" : "login.php"; ?>" class="service-btn" <?php if ($isLoggedIn): ?>onclick="openModal('facilityModal'); return false;"<?php endif; ?>>
                    <?php echo $isLoggedIn ? "تقديم طلب" : "تسجيل الدخول"; ?>
                </a>

            </div>


            <!-- SERVICE 5 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>

                <h4>الإبلاغ عن عطل</h4>

                <p>
                    إرسال بلاغ عن أي مشكلة
                    داخل المنطقة السكنية.
                </p>

                <a href="<?php echo $isLoggedIn ? "#" : "login.php"; ?>" class="service-btn" <?php if ($isLoggedIn): ?>onclick="openModal('faultModal'); return false;"<?php endif; ?>>
                    <?php echo $isLoggedIn ? "إرسال بلاغ" : "تسجيل الدخول"; ?>
                </a>

            </div>


            <!-- SERVICE 6 -->

            <div class="service-card">

                <div class="service-icon">
                    <i class="fa-solid fa-list-check"></i>
                </div>

                <h4>متابعة الطلبات</h4>

                <p>
                    متابعة حالة طلبات
                    الصيانة السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? "#" : "login.php"; ?>" class="service-btn" <?php if ($isLoggedIn): ?>onclick="openModal('requestsModal'); return false;"<?php endif; ?>>
                    <?php echo $isLoggedIn ? "متابعة الطلبات" : "تسجيل الدخول"; ?>
                </a>

            </div>

        </div>

    </section>


    <!-- ================= QUICK INFO ================= -->

    <section class="section">

        <div class="section-head">

            <div>
                <h3>معلومات سريعة</h3>
                <p>معلومات تساعدك في تقديم طلب الصيانة</p>
            </div>

        </div>


        <div class="quick-grid">

            <div class="quick-card">

                <i class="fa-solid fa-clock"></i>

                <div>
                    <h4>وقت الاستجابة</h4>

                    <p>
                        يتم التعامل مع الطلبات بأسرع وقت
                        ممكن حسب نوع العطل وأولويته.
                    </p>
                </div>

            </div>


            <div class="quick-card">

                <i class="fa-solid fa-camera"></i>

                <div>
                    <h4>أرفق صورة للعطل</h4>

                    <p>
                        يمكنك إرفاق صورة للمشكلة
                        لمساعدة فريق الصيانة.
                    </p>
                </div>

            </div>


            <div class="quick-card">

                <i class="fa-solid fa-location-dot"></i>

                <div>
                    <h4>تحديد الموقع</h4>

                    <p>
                        يتم تحديد موقع العطل على خريطة
                        المدينة لتسهيل وصول الفنيين.
                    </p>
                </div>

            </div>

        </div>

    </section>


    <!-- FOOTER -->

    <footer>
        © 2026 المدينة الذكية - جميع الحقوق محفوظة
    </footer>

</main>


<!-- ================= SMART MAINTENANCE MODALS ================= -->

<div class="smart-modal" id="homeMaintenanceModal" onclick="closeOutside(event,'homeMaintenanceModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-house"></i> طلب صيانة منزلية</h3>
            <button class="modal-close" type="button" onclick="closeModal('homeMaintenanceModal')">×</button>
        </div>

        <div class="modal-info">
            المواطن: <strong><?php echo e($user_name); ?></strong><br>
            سيتم تسجيل الطلب باسم حسابك ومتابعته من قسم الصيانة.
        </div>

        <form method="post">
            <input type="hidden" name="action" value="home_maintenance">
            <label>وصف المشكلة</label>
            <textarea name="description" required placeholder="اكتب تفاصيل العطل داخل المنزل..."></textarea>
            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i> إرسال الطلب
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="electricalModal" onclick="closeOutside(event,'electricalModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-bolt"></i> أعطال الكهرباء</h3>
            <button class="modal-close" type="button" onclick="closeModal('electricalModal')">×</button>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="electrical_issue">
            <label>موقع العطل</label>
            <input type="text" name="location" required placeholder="مثال: المنزل - الطابق الأول">
            <label>تفاصيل العطل</label>
            <textarea name="description" required placeholder="اكتب تفاصيل مشكلة الكهرباء..."></textarea>
            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i> إرسال البلاغ
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="facilityModal" onclick="closeOutside(event,'facilityModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-building"></i> صيانة المرافق</h3>
            <button class="modal-close" type="button" onclick="closeModal('facilityModal')">×</button>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="facility_maintenance">
            <label>موقع المرفق</label>
            <input type="text" name="location" required placeholder="مثال: الحديقة العامة - البوابة الرئيسية">
            <label>وصف المشكلة</label>
            <textarea name="description" required placeholder="اكتب تفاصيل العطل في المرفق..."></textarea>
            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i> تقديم الطلب
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="faultModal" onclick="closeOutside(event,'faultModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-triangle-exclamation"></i> الإبلاغ عن عطل</h3>
            <button class="modal-close" type="button" onclick="closeModal('faultModal')">×</button>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="fault_report">
            <label>موقع العطل</label>
            <input type="text" name="location" required placeholder="حدد مكان العطل">
            <label>تفاصيل البلاغ</label>
            <textarea name="description" required placeholder="اكتب تفاصيل المشكلة التي تريد الإبلاغ عنها..."></textarea>
            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i> إرسال البلاغ
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="requestsModal" onclick="closeOutside(event,'requestsModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-clock-rotate-left"></i> متابعة طلبات الصيانة</h3>
            <button class="modal-close" type="button" onclick="closeModal('requestsModal')">×</button>
        </div>

        <div class="modal-info">
            المواطن: <strong><?php echo e($user_name); ?></strong><br>
            إجمالي طلبات الصيانة: <strong><?php echo $totalRequests; ?></strong>
        </div>

        <?php if (empty($maintenanceRequests)): ?>
            <div class="modal-info" style="text-align:center;">
                لا توجد طلبات صيانة مسجلة حاليًا.
            </div>
        <?php else: ?>
            <?php foreach ($maintenanceRequests as $request): ?>
                <div class="request-item">
                    <strong>#MT-<?php echo str_pad((int)$request["id"], 4, "0", STR_PAD_LEFT); ?> — <?php echo e($request["service"]); ?></strong>
                    <p><?php echo e($request["description"]); ?></p>
                    <span>الحالة: <?php echo e($request["status"]); ?> | <?php echo e($request["created_at"]); ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- TOAST -->

<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastMessage">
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

    const searchInput = document.getElementById("searchInput");

    if (searchInput) {
        searchInput.addEventListener("input", function () {
            const value = this.value.trim().toLowerCase();
            const cards = document.querySelectorAll(".service-card");

            cards.forEach(function(card) {
                const text = card.innerText.toLowerCase();
                card.style.display = text.includes(value) ? "" : "none";
            });
        });
    }

</script>

<script>
    const flashMessage = document.querySelector('.flash-message');
    if (flashMessage) {
        setTimeout(function () {
            flashMessage.style.opacity = '0';
            flashMessage.style.transform = 'translateY(10px)';
            flashMessage.style.transition = '.4s';
            setTimeout(function(){ flashMessage.remove(); }, 450);
        }, 4000);
    }
</script>

</body>
</html>