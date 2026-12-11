<?php
session_start();

/* =========================================
   الاتصال بقاعدة البيانات
========================================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$isLoggedIn = isset($_SESSION["user_id"]);

/* =========================================
   إنشاء جدول البلاغات عند الحاجة
   وإضافة حقل الصورة للجدول الموجود
========================================= */

$conn->query("
    CREATE TABLE IF NOT EXISTS emergency_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        report_type VARCHAR(100) NOT NULL,
        description TEXT NOT NULL,
        location VARCHAR(255) NOT NULL DEFAULT '',
        image_path VARCHAR(255) DEFAULT NULL,
        status VARCHAR(50) NOT NULL DEFAULT 'جديد',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (created_at),
        INDEX (user_id)
    ) ENGINE=InnoDB
      DEFAULT CHARSET=utf8mb4
      COLLATE=utf8mb4_unicode_ci
");

/* إضافة الحقل للجدول القديم دون حذف البيانات */

$imageColumn = $conn->query(
    "SHOW COLUMNS FROM emergency_reports LIKE 'image_path'"
);

if ($imageColumn && $imageColumn->num_rows === 0) {
    $conn->query("
        ALTER TABLE emergency_reports
        ADD COLUMN image_path VARCHAR(255) DEFAULT NULL
        AFTER location
    ");
}

/* =========================================
   استقبال البلاغ وحفظ الصورة
========================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "submit_report"
) {
    header("Content-Type: application/json; charset=utf-8");

    if (!$isLoggedIn) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "يرجى تسجيل الدخول أولًا."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $reportUserId = (int) $_SESSION["user_id"];
    $reportType = trim($_POST["report_type"] ?? "");
    $reportDescription = trim($_POST["description"] ?? "");
    $reportLocation = trim($_POST["location"] ?? "");

    if (
        $reportType === "" ||
        $reportType === "اختر نوع الحالة" ||
        $reportDescription === ""
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "يرجى اختيار نوع الحالة وكتابة وصف البلاغ."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $imagePath = null;

    /* هل أرفق المستخدم صورة؟ */

    if (
        isset($_FILES["report_image"]) &&
        $_FILES["report_image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        $image = $_FILES["report_image"];

        if ($image["error"] !== UPLOAD_ERR_OK) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "حدث خطأ أثناء رفع الصورة."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        /* الحد الأقصى 5 ميجابايت */

        if ($image["size"] > 5 * 1024 * 1024) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "حجم الصورة يجب ألا يتجاوز 5 ميجابايت."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        /* التحقق من نوع الصورة الحقيقي */

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($image["tmp_name"]);

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png"  => "png",
            "image/webp" => "webp",
            "image/gif"  => "gif"
        ];

        if (!isset($allowedTypes[$mimeType])) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "اختاري صورة JPG أو PNG أو WEBP أو GIF."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        if (@getimagesize($image["tmp_name"]) === false) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "الملف المرفق ليس صورة صالحة."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        /* إنشاء مجلد الصور */

        $uploadDirectory = __DIR__ . "/uploads/emergency/";

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true)
        ) {
            http_response_code(500);

            echo json_encode([
                "success" => false,
                "message" => "تعذر إنشاء مجلد حفظ الصور."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        /* إنشاء اسم عشوائي للصورة */

        try {
            $fileName = bin2hex(random_bytes(16))
                      . "."
                      . $allowedTypes[$mimeType];
        } catch (Throwable $e) {
            http_response_code(500);

            echo json_encode([
                "success" => false,
                "message" => "تعذر تجهيز اسم الصورة."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $destination = $uploadDirectory . $fileName;

        if (!move_uploaded_file($image["tmp_name"], $destination)) {
            http_response_code(500);

            echo json_encode([
                "success" => false,
                "message" => "تعذر حفظ الصورة على الخادم."
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        $imagePath = "uploads/emergency/" . $fileName;
    }

    /* حفظ بيانات البلاغ ومسار الصورة */

    $insertReport = $conn->prepare("
        INSERT INTO emergency_reports
        (user_id, report_type, description, location, image_path)
        VALUES (?, ?, ?, ?, ?)
    ");

    if (!$insertReport) {
        if ($imagePath !== null) {
            @unlink(__DIR__ . "/" . $imagePath);
        }

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "تعذر تجهيز حفظ البلاغ."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $insertReport->bind_param(
        "issss",
        $reportUserId,
        $reportType,
        $reportDescription,
        $reportLocation,
        $imagePath
    );

    if ($insertReport->execute()) {
        echo json_encode([
            "success" => true,
            "message" => $imagePath
                ? "تم حفظ البلاغ والصورة بنجاح."
                : "تم حفظ البلاغ بنجاح."
        ], JSON_UNESCAPED_UNICODE);
    } else {
        if ($imagePath !== null) {
            @unlink(__DIR__ . "/" . $imagePath);
        }

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "تعذر حفظ البلاغ، حاولي مرة أخرى."
        ], JSON_UNESCAPED_UNICODE);
    }

    $insertReport->close();
    exit;
}

/* =========================================
   معلومات المستخدم
========================================= */

$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "مواطن";

if ($isLoggedIn) {
    $uid = (int) $_SESSION["user_id"];

    $stmt = $conn->prepare(
        "SELECT name, role FROM users WHERE id = ? LIMIT 1"
    );

    if ($stmt) {
        $stmt->bind_param("i", $uid);
        $stmt->execute();

        $userData = $stmt->get_result()->fetch_assoc();

        if ($userData) {
            $userName = $userData["name"];
            $userRole = $userData["role"];
        }

        $stmt->close();
    }
}

/* =========================================
   جلب أحدث خمسة بلاغات
========================================= */

$latestReports = [];

if ($isLoggedIn) {
    $reportsResult = $conn->query("
        SELECT
            report_type,
            description,
            location,
            image_path,
            status,
            created_at
        FROM emergency_reports
        ORDER BY created_at DESC, id DESC
        LIMIT 5
    ");

    if ($reportsResult) {
        while ($row = $reportsResult->fetch_assoc()) {
            $latestReports[] = $row;
        }

        $reportsResult->free();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>الأمن والطوارئ | المدينة الذكية</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link
    href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap"
    rel="stylesheet"
>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>

* {
    box-sizing: border-box;
}

html, body {
    margin: 0;
    min-height: 100%;
    background: #06131e;
    color: #fff;
    font-family: "Cairo", Tahoma, sans-serif;
}

body {
    overflow-x: hidden;
}

button, input, select, textarea {
    font-family: inherit;
}

a {
    text-decoration: none;
    color: inherit;
}

/* القائمة الجانبية */

.sidebar {
    position: fixed;
    top: 0;
    right: 0;
    width: 250px;
    height: 100vh;
    background: linear-gradient(180deg, #071521, #091c2b);
    border-left: 1px solid rgba(53,217,255,.12);
    padding: 24px 14px;
    z-index: 1000;
    overflow-y: auto;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 5px 10px 25px;
}

.sidebar-logo i {
    font-size: 28px;
    color: #35d9ff;
}

.sidebar-logo strong {
    font-size: 19px;
}

.sidebar-logo span {
    display: block;
    color: #35d9ff;
    font-size: 10px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    padding: 10px 13px;
    border-radius: 12px;
    color: #9eb2c1;
    font-size: 13px;
    transition: .25s;
}

.sidebar-menu a i {
    width: 22px;
    text-align: center;
}

.sidebar-menu a:hover,
.sidebar-menu a.active {
    background: rgba(53,217,255,.1);
    color: #35d9ff;
}

.sidebar-divider {
    height: 1px;
    background: rgba(255,255,255,.07);
    margin: 12px 6px;
}

.notification-badge {
    margin-right: auto;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: #35d9ff;
    color: #03121c;
    font-size: 11px;
    font-weight: 800;
}

.sidebar-footer {
    margin-top: 25px;
    padding: 18px 10px 5px;
    border-top: 1px solid rgba(255,255,255,.07);
    text-align: center;
}

.sidebar-footer p {
    margin: 0 0 7px;
    color: #8fa4b3;
    font-size: 12px;
}

.sidebar-footer span {
    color: #526b7c;
    font-size: 9px;
}

/* المحتوى الرئيسي */

.main {
    width: calc(100% - 250px);
    margin-right: 250px;
    padding: 16px 18px 24px;
}

.wrap {
    max-width: 1500px;
    margin: auto;
}

.top-user {
    display: flex;
    justify-content: flex-start;
    margin-bottom: 12px;
}

.user-card {
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(8,25,39,.92);
    border: 1px solid rgba(53,217,255,.13);
    border-radius: 16px;
    padding: 7px 12px;
    min-width: 180px;
}

.avatar {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    background: linear-gradient(135deg,#35d9ff,#11608a);
    display: grid;
    place-items: center;
    font-size: 20px;
}

.user-card strong {
    display: block;
    font-size: 12px;
}

.user-card span {
    display: block;
    color: #8ca3b1;
    font-size: 10px;
    margin-top: 2px;
}

/* الواجهة الرئيسية */

.hero {
    min-height: 300px;
    border-radius: 20px;
    overflow: hidden;
    position: relative;
    background: #081b2b url("images/emergency/hero-city.jpg") center/cover no-repeat;
    border: 1px solid rgba(53,217,255,.17);
    margin-bottom: 14px;
}

.hero::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        #06121e 0%,
        rgba(6,18,30,.96) 20%,
        rgba(6,18,30,.72) 48%,
        rgba(6,18,30,.15) 100%
    );
}

.hero-content {
    position: relative;
    z-index: 2;
    width: 65%;
    padding: 30px 34px 20px;
}

.hero-title {
    display: flex;
    align-items: center;
    gap: 12px;
}

.hero-title .shield {
    width: 58px;
    height: 58px;
    border-radius: 17px;
    background: rgba(255,43,52,.1);
    display: grid;
    place-items: center;
    color: #ff3f49;
    font-size: 34px;
    flex-shrink: 0;
}

.hero h1 {
    font-size: 30px;
    line-height: 1.5;
    margin: 0;
    font-weight: 800;
}

.hero-sub {
    font-size: 16px;
    font-weight: 700;
    margin: 3px 0;
}

.hero-desc {
    font-size: 11px;
    color: #a6b8c4;
    margin: 12px 0 16px;
}

.hero-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.help-btn {
    border: 0;
    border-radius: 30px;
    background: linear-gradient(180deg,#ff3d48,#ed1f2b);
    color: #fff;
    font-size: 13px;
    font-weight: 800;
    padding: 12px 22px;
    cursor: pointer;
    box-shadow: 0 8px 25px rgba(255,36,52,.35);
}

.help-btn:hover {
    transform: translateY(-2px);
}

.live-pill {
    font-size: 10px;
    color: #b5c8d2;
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.1);
    padding: 10px 12px;
    border-radius: 13px;
}

.score-box {
    position: absolute;
    z-index: 3;
    left: 24px;
    top: 24px;
    width: 150px;
    padding: 12px;
    border-radius: 16px;
    background: rgba(5,20,32,.88);
    border: 1px solid rgba(53,217,255,.16);
    text-align: center;
}

.score-box .ring {
    width: 91px;
    height: 91px;
    border-radius: 50%;
    margin: 0 auto 6px;
    display: grid;
    place-items: center;
    background:
        radial-gradient(circle,#071b2a 57%,transparent 58%),
        conic-gradient(#35d9ff 0 94%,rgba(255,255,255,.08) 94% 100%);
    font-size: 23px;
    font-weight: 800;
}

.score-box b {
    display: block;
    font-size: 11px;
}

.score-box small {
    color: #35e7a4;
    font-size: 9px;
}

/* الخدمات */

.services {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 14px;
    margin-bottom: 14px;
}

.service {
    height: 172px;
    position: relative;
    border-radius: 17px;
    overflow: hidden;
    border: 1px solid rgba(53,217,255,.18);
    cursor: pointer;
    background: #091d2c;
}

.service img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.service::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        180deg,
        rgba(2,10,17,.05) 20%,
        rgba(3,13,22,.94) 100%
    );
}

.service-content {
    position: absolute;
    z-index: 2;
    right: 17px;
    left: 14px;
    bottom: 14px;
}

.service-icon {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: rgba(5,20,32,.88);
    border: 2px solid currentColor;
    font-size: 19px;
    margin-bottom: 7px;
}

.service h3 {
    margin: 0;
    font-size: 15px;
}

.service p {
    margin: 1px 0 0;
    color: #c1d0d8;
    font-size: 9px;
}

.service-arrow {
    position: absolute;
    left: 13px;
    bottom: 18px;
    z-index: 3;
    font-size: 20px;
}

/* الأقسام السفلية */

.lower {
    display: grid;
    grid-template-columns: 1.05fr 1.45fr .9fr;
    gap: 14px;
}

.panel {
    background: linear-gradient(145deg,#0a2030,#071923);
    border: 1px solid rgba(53,217,255,.13);
    border-radius: 17px;
    overflow: hidden;
    min-width: 0;
}

.panel-head {
    padding: 13px 16px;
    border-bottom: 1px solid rgba(255,255,255,.06);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.panel-head h3 {
    font-size: 14px;
    margin: 0;
}

.panel-head h3 i {
    color: #35d9ff;
    margin-left: 7px;
}

.panel-head .red-title {
    color: #ff4650;
}

.panel-body {
    padding: 14px;
}

/* نموذج البلاغ */

.form-row {
    margin-bottom: 12px;
}

.form-row label {
    display: block;
    color: #a8bac4;
    font-size: 11px;
    margin-bottom: 6px;
}

select,
textarea {
    width: 100%;
    border: 1px solid rgba(53,217,255,.18);
    background: #071724;
    color: #dce8ee;
    border-radius: 9px;
    padding: 10px;
    outline: none;
    font-size: 11px;
}

select:focus,
textarea:focus,
.location input:focus {
    border-color: #35d9ff;
}

textarea {
    height: 85px;
    resize: vertical;
}

.location {
    display: flex;
    gap: 7px;
}

.location input {
    flex: 1;
    min-width: 0;
    border: 1px solid rgba(53,217,255,.13);
    background: #071724;
    color: #a9beca;
    border-radius: 9px;
    padding: 9px;
    font-size: 10px;
}

.loc-btn {
    width: 43px;
    border: 0;
    border-radius: 9px;
    background: rgba(53,217,255,.1);
    color: #35d9ff;
    cursor: pointer;
}

/* صندوق إرفاق الصورة - نفس تصميم وصف الحالة */

.image-upload-box {
    width: 100%;
    border: 1px solid rgba(53,217,255,.18);
    background: #071724;
    color: #dce8ee;
    border-radius: 9px;
    padding: 10px;
    outline: none;
    font-size: 11px;
    transition: .25s;
}

.image-upload-box:focus-within {
    border-color: #35d9ff;
    box-shadow: 0 0 8px rgba(53,217,255,.08);
}

.image-upload-box input[type="file"] {
    display: block;
    width: 100%;
    color: #dce8ee;
    font-family: inherit;
    font-size: 11px;
}

.image-upload-box input[type="file"]::file-selector-button {
    background: rgba(53,217,255,.1);
    border: 1px solid rgba(53,217,255,.18);
    border-radius: 7px;
    color: #35d9ff;
    padding: 8px 12px;
    margin-left: 8px;
    cursor: pointer;
    font-family: inherit;
    transition: .25s;
}

.image-upload-box input[type="file"]::file-selector-button:hover {
    background: rgba(53,217,255,.2);
}

.image-help {
    display: block;
    margin-top: 8px;
    color: #829aa8;
    font-size: 9px;
    line-height: 1.8;
}

.image-preview-box {
    display: none;
    margin-top: 12px;
}

.image-preview {
    display: block;
    max-width: 100%;
    max-height: 300px;
    width: auto;
    height: auto;
    border-radius: 9px;
    border: 1px solid rgba(53,217,255,.25);
    object-fit: contain;
    cursor: crosshair;
    touch-action: none;
}

.remove-image-btn {
    margin-top: 8px;
    padding: 7px 12px;
    background: rgba(255,60,70,.12);
    border: 1px solid rgba(255,60,70,.3);
    color: #ff6570;
    border-radius: 8px;
    cursor: pointer;
    font-size: 10px;
}

.image-help {
    display: block;
    margin-top: 8px;
    color: #829aa8;
    font-size: 9px;
    line-height: 1.8;
}

.image-preview-box {
    display: none;
    margin-top: 12px;
}

.image-preview {
    display: block;
    max-width: 100%;
    max-height: 200px;
    border-radius: 12px;
    border: 1px solid rgba(53,217,255,.25);
    object-fit: contain;
}

.remove-image-btn {
    margin-top: 8px;
    padding: 7px 12px;
    background: rgba(255,60,70,.12);
    border: 1px solid rgba(255,60,70,.3);
    color: #ff6570;
    border-radius: 8px;
    cursor: pointer;
    font-size: 10px;
}

.send-btn {
    width: 100%;
    border: 0;
    border-radius: 10px;
    padding: 12px;
    background: linear-gradient(180deg,#ff3945,#e51f2c);
    color: #fff;
    font-weight: 800;
    font-size: 12px;
    cursor: pointer;
    margin-top: 3px;
}

.send-btn:disabled {
    cursor: wait;
}

/* الخريطة */

.map-panel {
    min-height: 397px;
}

.map-wrap {
    height: 344px;
    position: relative;
    overflow: hidden;
    background: #071923;
}

#emergencyMap {
    width: 100%;
    height: 100%;
    min-height: 344px;
    z-index: 1;
}

.full-map {
    position: absolute;
    left: 12px;
    top: 12px;
    border: 1px solid rgba(53,217,255,.25);
    background: rgba(4,20,30,.9);
    color: #35d9ff;
    border-radius: 9px;
    padding: 7px 9px;
    font-size: 10px;
    cursor: pointer;
    z-index: 500;
}

/* أحدث البلاغات */

.alert-list {
    padding: 5px 13px 12px;
}

.alert {
    display: flex;
    gap: 9px;
    align-items: flex-start;
    padding: 12px 3px;
    border-bottom: 1px solid rgba(255,255,255,.055);
}

.alert:last-child {
    border-bottom: 0;
}

.alert-ico {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: rgba(53,217,255,.08);
    color: #35d9ff;
    flex: none;
}

.alert.red .alert-ico {
    color: #ff5360;
    background: rgba(255,53,70,.1);
}

.alert-content {
    flex: 1;
    min-width: 0;
    overflow-wrap: anywhere;
}

.alert strong {
    display: block;
    font-size: 11px;
}

.alert span {
    display: block;
    color: #9aafbb;
    font-size: 9px;
    margin-top: 4px;
    line-height: 1.8;
}

.alert-image-link {
    display: block;
    margin-top: 8px;
}

.alert-image {
    width: 100%;
    max-width: 180px;
    max-height: 130px;
    object-fit: cover;
    border-radius: 9px;
    border: 1px solid rgba(53,217,255,.25);
}

.badge {
    flex: none;
    font-size: 8px;
    color: #fff;
    background: #ff4650;
    padding: 4px 6px;
    border-radius: 6px;
}

/* الإحصائيات */

.stats {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 14px;
    margin-top: 14px;
}

.stat {
    min-height: 88px;
    background: linear-gradient(145deg,#091f2e,#071822);
    border: 1px solid rgba(53,217,255,.12);
    border-radius: 15px;
    padding: 14px;
    display: flex;
    align-items: center;
    gap: 11px;
}

.stat .ico {
    width: 45px;
    height: 45px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    font-size: 19px;
    background: rgba(53,217,255,.08);
    color: #35d9ff;
    flex: none;
}

.stat.red .ico {
    color: #ff5260;
    background: rgba(255,55,70,.1);
}

.stat.orange .ico {
    color: #ff9c43;
    background: rgba(255,145,54,.1);
}

.stat b {
    display: block;
    font-size: 20px;
}

.stat span {
    display: block;
    color: #9aafbb;
    font-size: 9px;
}

/* نافذة الخدمات */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.72);
    backdrop-filter: blur(7px);
    z-index: 5000;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal.show {
    display: flex;
}

.modal-box {
    width: 470px;
    max-width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    background: #091b28;
    border: 1px solid rgba(53,217,255,.2);
    border-radius: 20px;
    padding: 24px;
    box-shadow: 0 30px 90px rgba(0,0,0,.6);
}

.modal-box h2 {
    margin: 0 0 7px;
}

.modal-box p {
    font-size: 11px;
    color: #a0b2bd;
    margin: 0 0 17px;
}

.options {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 10px;
}

.options button {
    padding: 14px;
    border-radius: 12px;
    border: 1px solid rgba(53,217,255,.12);
    background: #071724;
    color: #fff;
    cursor: pointer;
}

.options button:hover {
    border-color: #35d9ff;
    color: #35d9ff;
}

.close {
    width: 100%;
    margin-top: 12px;
    padding: 11px;
    border: 0;
    border-radius: 10px;
    background: #35d9ff;
    color: #03121c;
    font-weight: 800;
    cursor: pointer;
}

/* التجاوب مع الشاشات */

@media(max-width:1250px) {
    .services {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .lower {
        grid-template-columns: 1fr 1fr;
    }

    .alerts-panel {
        grid-column: 1 / -1;
    }

    .stats {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }
}

@media(max-width:800px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        width: 100%;
        margin-right: 0;
    }

    .hero-content {
        width: 100%;
    }

    .score-box {
        display: none;
    }

    .lower {
        grid-template-columns: 1fr;
    }

    .alerts-panel {
        grid-column: auto;
    }
}

@media(max-width:600px) {
    .main {
        padding: 10px;
    }

    .hero {
        min-height: 330px;
    }

    .hero-content {
        padding: 22px;
    }

    .hero h1 {
        font-size: 24px;
    }

    .services,
    .stats {
        grid-template-columns: 1fr;
    }

    .service {
        height: 190px;
    }
}

</style>
</head>

<body>

<!-- القائمة الجانبية -->

<aside class="sidebar">

    <div class="sidebar-logo">
        <i class="fa-solid fa-city"></i>
        <div>
            <strong>المدينة الذكية</strong>
            <span>SMART CITY</span>
        </div>
    </div>

    <nav class="sidebar-menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>

        <a href="residential.php">
            <i class="fa-solid fa-building"></i>
            <span>المنطقة السكنية</span>
        </a>

        <a href="healthcare.php">
            <i class="fa-solid fa-hospital"></i>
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

        <a href="emergency.php" class="active">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>الأمن والطوارئ</span>
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-city"></i>
            <span>مركز المدينة</span>
        </a>

        <div class="sidebar-divider"></div>

        <a href="map.php">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>خريطة المدينة</span>
        </a>

        <a href="notifications.php">
            <i class="fa-solid fa-bell"></i>
            <span>الإشعارات</span>
            <span class="notification-badge">3</span>
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-user"></i>
            <span>الملف الشخصي</span>
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i>
            <span>الإعدادات</span>
        </a>

        <?php if ($isLoggedIn): ?>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>تسجيل الخروج</span>
            </a>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <p>"مدينتنا ... مستقبل أفضل"</p>
        <span>Our City .. A Smarter Tomorrow</span>
    </div>

</aside>

<!-- المحتوى الرئيسي -->

<main class="main">

<div class="wrap">

    <div class="top-user">

        <div class="user-card">

            <div class="avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <div>
                <strong>
                    <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                </strong>

                <span>
                    <?= htmlspecialchars($userRole, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

        </div>

    </div>

    <!-- الواجهة الرئيسية -->

    <section class="hero">

        <div class="hero-content">

            <div class="hero-title">

                <div class="shield">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div>
                    <h1>مركز الأمان والاستجابة الذكية</h1>
                    <div class="hero-sub">
                        أمان مدينتك ... استجابة أسرع.
                    </div>
                </div>

            </div>

            <p class="hero-desc">
                نظام متكامل لإدارة حالات الطوارئ ومتابعة البلاغات على مدار الساعة.
            </p>

            <div class="hero-actions">

                <button
                    class="help-btn"
                    type="button"
                    onclick="openEmergency()"
                >
                    <i class="fa-solid fa-bell"></i>
                    أحتاج مساعدة الآن
                </button>

                <div class="live-pill">
                    <i class="fa-solid fa-circle" style="color:#35e7a4"></i>
                    النظام يعمل على مدار الساعة
                </div>

            </div>

        </div>

        <div class="score-box">

            <div class="ring">94%</div>

            <b>مؤشر أمان المدينة</b>

            <small>● الوضع مستقر حاليًا</small>

        </div>

    </section>

    <!-- الخدمات -->

    <section class="services">

        <div class="service" onclick="service('الإسعاف')">

            <img src="images/ambulance.jpg" alt="الإسعاف">

            <div class="service-content">

                <div class="service-icon" style="color:#ff4d59">
                    <i class="fa-solid fa-truck-medical"></i>
                </div>

                <h3>الإسعاف</h3>
                <p>حالات الإصابات والطوارئ الطبية</p>

            </div>

            <div class="service-arrow">‹</div>

        </div>

        <div class="service" onclick="service('الدفاع المدني')">

            <img src="images/fire.jpg" alt="الدفاع المدني">

            <div class="service-content">

                <div class="service-icon" style="color:#ff9b3d">
                    <i class="fa-solid fa-fire"></i>
                </div>

                <h3>الدفاع المدني</h3>
                <p>الحرائق والإنقاذ والكوارث</p>

            </div>

            <div class="service-arrow">‹</div>

        </div>

        <div class="service" onclick="service('الشرطة')">

            <img src="images/police.jpg" alt="الشرطة">

            <div class="service-content">

                <div class="service-icon" style="color:#35a9ff">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <h3>الشرطة</h3>
                <p>البلاغات الأمنية والحوادث</p>

            </div>

            <div class="service-arrow">‹</div>

        </div>

        <div class="service" onclick="service('المراقبة الأمنية')">

            <img src="images/surveillance.jpg" alt="المراقبة الأمنية">

            <div class="service-content">

                <div class="service-icon" style="color:#35a9ff">
                    <i class="fa-solid fa-video"></i>
                </div>

                <h3>المراقبة الأمنية</h3>
                <p>الكاميرات والتحليل الذكي</p>

            </div>

            <div class="service-arrow">‹</div>

        </div>

    </section>

    <!-- نموذج البلاغ والخريطة وأحدث البلاغات -->

    <section class="lower">

        <!-- إرسال البلاغ -->

        <div class="panel">

            <div class="panel-head">
                <h3 class="red-title">
                    <i class="fa-solid fa-bell"></i>
                    إرسال بلاغ طارئ
                </h3>
            </div>

            <div class="panel-body">

                <div class="form-row">

                    <label for="type">نوع الحالة</label>

                    <select id="type">

                        <option>اختر نوع الحالة</option>
                        <option>حادث سير</option>
                        <option>حريق</option>
                        <option>حالة طبية طارئة</option>
                        <option>بلاغ أمني</option>
                        <option>شخص مفقود</option>
                        <option>أخرى</option>

                    </select>

                </div>

                <div class="form-row">

                    <label for="desc">وصف الحالة</label>

                    <textarea
                        id="desc"
                        placeholder="اكتب وصفًا مختصرًا للحالة..."
                    ></textarea>

                </div>

                <!-- إرفاق صورة -->

                <div class="form-row">

                    <label for="reportImage">
                        <i class="fa-solid fa-camera"></i>
                        إرفاق صورة للمشكلة (اختياري)
                    </label>

                    <div class="image-upload-box">

                        <input
                            type="file"
                            id="reportImage"
                            accept="image/jpeg,image/png,image/webp,image/gif"
                            onchange="previewReportImage()"
                        >

                        <small class="image-help">
                        
                        </small>

                        <div
                            id="imagePreviewBox"
                            class="image-preview-box"
                        >

                            <canvas
                                id="imagePreview"
                                class="image-preview"
                                aria-label="معاينة الصورة. اضغطي واسحبي فوق الوجوه لتمويهها."
                            ></canvas>

                            <button
                                type="button"
                                class="remove-image-btn"
                                onclick="removeReportImage()"
                            >
                                <i class="fa-solid fa-trash"></i>
                                إزالة الصورة
                            </button>

                        </div>

                    </div>

                </div>

                <div class="form-row">

                    <label for="loc">الموقع الحالي</label>

                    <div class="location">

                        <input
                            id="loc"
                            value="31.9522, 35.2332"
                            readonly
                        >

                        <button
                            class="loc-btn"
                            type="button"
                            onclick="getLocation()"
                            title="تحديد موقعي"
                        >
                            <i class="fa-solid fa-location-crosshairs"></i>
                        </button>

                    </div>

                </div>

                <button
                    class="send-btn"
                    type="button"
                    onclick="submitReport()"
                >
                    <i class="fa-solid fa-paper-plane"></i>
                    إرسال البلاغ الآن
                </button>

            </div>

        </div>

        <!-- الخريطة -->

        <div class="panel map-panel">

            <div class="panel-head">

                <h3>
                    <i class="fa-solid fa-map-location-dot"></i>
                    خريطة الطوارئ المباشرة
                </h3>

                <button
                    class="full-map"
                    style="position:static"
                    type="button"
                    onclick="alert('سيتم فتح الخريطة الشاملة في المرحلة التالية')"
                >
                    عرض كامل
                </button>

            </div>

            <div class="map-wrap">

                <div id="emergencyMap"></div>

                <button
                    class="full-map"
                    type="button"
                    onclick="locateCitizen()"
                >
                    📍 مشاركة موقعي الحالي
                </button>

            </div>

        </div>

        <!-- أحدث البلاغات -->

        <div class="panel alerts-panel">

            <div class="panel-head">

                <h3 style="color:#ff4650">
                    <i class="fa-solid fa-bell"></i>
                    أحدث البلاغات
                </h3>

            </div>

            <div class="alert-list">

                <?php if (!$isLoggedIn): ?>

                    <div style="text-align:center;padding:25px 8px;color:#a0b2bd;font-size:11px">
                        يرجى تسجيل الدخول لعرض البلاغات.
                    </div>

                <?php elseif (empty($latestReports)): ?>

                    <div style="text-align:center;padding:25px 8px;color:#8ca3b1;font-size:11px">

                        <i
                            class="fa-regular fa-bell-slash"
                            style="display:block;font-size:24px;margin-bottom:10px;color:#35d9ff"
                        ></i>

                        لا توجد بلاغات حتى الآن.

                    </div>

                <?php else: ?>

                    <?php foreach ($latestReports as $report): ?>

                        <?php

                        $reportType = $report["report_type"] ?? "بلاغ طارئ";
                        $reportIcon = "fa-triangle-exclamation";
                        $reportColor = "#35d9ff";
                        $isUrgent = false;

                        if ($reportType === "حادث سير") {
                            $reportIcon = "fa-car-burst";
                            $isUrgent = true;
                        } elseif ($reportType === "حريق") {
                            $reportIcon = "fa-fire";
                            $reportColor = "#ff963d";
                            $isUrgent = true;
                        } elseif ($reportType === "حالة طبية طارئة") {
                            $reportIcon = "fa-truck-medical";
                            $isUrgent = true;
                        } elseif ($reportType === "شخص مفقود") {
                            $reportIcon = "fa-user-slash";
                        } elseif ($reportType === "بلاغ أمني") {
                            $reportIcon = "fa-shield-halved";
                        }

                        $reportDate = strtotime($report["created_at"] ?? "now");
                        $minutesAgo = max(
                            0,
                            (int) floor((time() - $reportDate) / 60)
                        );

                        if ($minutesAgo < 1) {
                            $timeText = "الآن";
                        } elseif ($minutesAgo < 60) {
                            $timeText = "منذ " . $minutesAgo . " دقيقة";
                        } elseif ($minutesAgo < 1440) {
                            $hoursAgo = (int) floor($minutesAgo / 60);
                            $timeText = "منذ " . $hoursAgo . " ساعة";
                        } else {
                            $daysAgo = (int) floor($minutesAgo / 1440);
                            $timeText = "منذ " . $daysAgo . " يوم";
                        }

                        $reportLocationText = trim($report["location"] ?? "");

                        if ($reportLocationText === "") {
                            $reportLocationText = "لم يُحدَّد الموقع";
                        }

                        ?>

                        <div class="alert <?= $isUrgent ? 'red' : '' ?>">

                            <div
                                class="alert-ico"
                                style="color:<?= htmlspecialchars($reportColor, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <i class="fa-solid <?= htmlspecialchars($reportIcon, ENT_QUOTES, 'UTF-8') ?>"></i>
                            </div>

                            <div class="alert-content">

                                <strong>
                                    <?= htmlspecialchars($reportType, ENT_QUOTES, 'UTF-8') ?>
                                </strong>

                                <span>
                                    <?= htmlspecialchars($reportLocationText, ENT_QUOTES, 'UTF-8') ?>
                                    •
                                    <?= htmlspecialchars($timeText, ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <span>
                                    <?= htmlspecialchars($report["description"] ?? "", ENT_QUOTES, 'UTF-8') ?>
                                </span>

                                <!-- عرض صورة البلاغ إن وُجدت -->

                                <?php if (!empty($report["image_path"])): ?>

                                    <a
                                        class="alert-image-link"
                                        href="<?= htmlspecialchars($report["image_path"], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        <img
                                            class="alert-image"
                                            src="<?= htmlspecialchars($report["image_path"], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="صورة البلاغ"
                                            loading="lazy"
                                        >

                                        <span style="color:#35d9ff">
                                            <i class="fa-solid fa-image"></i>
                                            عرض صورة البلاغ
                                        </span>

                                    </a>

                                <?php endif; ?>

                            </div>

                            <span class="badge">
                                <?= htmlspecialchars($report["status"] ?? "جديد", ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <!-- إحصائيات المدينة -->

    <section class="stats">

        <div class="stat red">

            <div class="ico">
                <i class="fa-solid fa-truck-medical"></i>
            </div>

            <div>
                <b>12</b>
                <span>بلاغ إسعاف اليوم</span>
            </div>

        </div>

        <div class="stat orange">

            <div class="ico">
                <i class="fa-solid fa-fire"></i>
            </div>

            <div>
                <b>8</b>
                <span>بلاغ دفاع مدني</span>
            </div>

        </div>

        <div class="stat">

            <div class="ico">
                <i class="fa-solid fa-shield-halved"></i>
            </div>

            <div>
                <b>20</b>
                <span>بلاغ أمني</span>
            </div>

        </div>

        <div class="stat">

            <div class="ico">
                <i class="fa-solid fa-video"></i>
            </div>

            <div>
                <b>156</b>
                <span>كاميرا مراقبة نشطة</span>
            </div>

        </div>

    </section>

</div>

</main>

<!-- نافذة الطوارئ -->

<div class="modal" id="modal">

    <div class="modal-box">

        <h2 id="serviceTitle">🚨 أحتاج مساعدة الآن</h2>

        <p id="serviceDescription">
            اختر نوع الحالة ليتم تحديد الاستجابة المناسبة.
        </p>

        <div
            id="serviceNumberBox"
            style="display:none;text-align:center;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);border-radius:15px;padding:14px;margin-bottom:15px"
        >

            <span style="display:block;color:#a0b2bd;font-size:10px">
                رقم الطوارئ
            </span>

            <strong
                id="serviceNumber"
                style="display:block;font-size:32px;color:#35d9ff;margin:4px 0"
            >101</strong>

            <a
                id="callService"
                href="tel:101"
                style="display:inline-block;background:#35d9ff;color:#03121c;padding:8px 18px;border-radius:9px;font-size:11px;font-weight:800"
            >
                📞 اتصال مباشر
            </a>

        </div>

        <h3
            id="serviceQuestion"
            style="font-size:13px;margin:15px 0 10px"
        >
            ما نوع الحالة؟
        </h3>

        <div class="options" id="serviceOptions"></div>

        <button
            class="close"
            type="button"
            onclick="closeEmergency()"
        >
            إغلاق
        </button>

    </div>

</div>

<script>

/* التحقق من تسجيل الدخول */

const IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;

function requireLogin() {

    if (IS_LOGGED_IN) {
        return true;
    }

    alert("يرجى تسجيل الدخول أولًا لإرسال البلاغ أو مشاركة موقعك الحالي.");

    window.location.href = "login.php";

    return false;
}

/* فتح نموذج البلاغ */

function openEmergency() {

    const reportPanel = document.querySelector(".lower .panel");

    if (reportPanel) {
        reportPanel.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });
    }

    setTimeout(function () {
        document.getElementById("type").focus();
    }, 500);
}

/* إغلاق النافذة */

function closeEmergency() {
    document.getElementById("modal").classList.remove("show");
}

/* اختيار نوع الحالة */

function choose(type) {

    let reportType = "أخرى";

    if (type === "حالة صحية") {
        reportType = "حالة طبية طارئة";
    } else if (type === "حريق" || type === "تسرب غاز") {
        reportType = "حريق";
    } else if (type === "حادث مروري") {
        reportType = "حادث سير";
    } else if (type === "حالة أمنية") {
        reportType = "بلاغ أمني";
    }

    const select = document.getElementById("type");

    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].text === reportType) {
            select.selectedIndex = i;
            break;
        }
    }

    document.getElementById("desc").value = "حالة طوارئ: " + type;

    closeEmergency();

    openEmergency();
}

/* الخدمات الأربعة */

function service(name) {

    const title = document.getElementById("serviceTitle");
    const description = document.getElementById("serviceDescription");
    const numberBox = document.getElementById("serviceNumberBox");
    const number = document.getElementById("serviceNumber");
    const callButton = document.getElementById("callService");
    const question = document.getElementById("serviceQuestion");
    const options = document.getElementById("serviceOptions");

    let serviceData = {};

    if (name === "الإسعاف") {

        serviceData = {
            icon: "🚑",
            title: "الإسعاف",
            description: "استجابة للحالات الطبية والإصابات والطوارئ.",
            number: "101",
            question: "ما نوع الحالة الطبية؟",
            options: [
                "حادث أو إصابة",
                "فقدان وعي",
                "حالة مرضية طارئة",
                "نزيف",
                "أخرى"
            ]
        };

    } else if (name === "الدفاع المدني") {

        serviceData = {
            icon: "🔥",
            title: "الدفاع المدني",
            description: "الحرائق والإنقاذ والحوادث والكوارث.",
            number: "102",
            question: "ما نوع الحالة؟",
            options: [
                "حريق",
                "تسرب غاز",
                "إنقاذ",
                "حادث",
                "كوارث أو خطر عام",
                "أخرى"
            ]
        };

    } else if (name === "الشرطة") {

        serviceData = {
            icon: "👮",
            title: "الشرطة",
            description: "البلاغات الأمنية والحوادث.",
            number: "100",
            question: "ما نوع البلاغ الأمني؟",
            options: [
                "حادث مروري",
                "سرقة",
                "اعتداء",
                "شخص مفقود",
                "مشكلة أمنية",
                "أخرى"
            ]
        };

    } else if (name === "المراقبة الأمنية") {

        serviceData = {
            icon: "📹",
            title: "المراقبة الأمنية",
            description: "بلاغات المراقبة والكاميرات الأمنية.",
            number: "",
            question: "ما الذي تريد الإبلاغ عنه؟",
            options: [
                "شخص مشبوه",
                "مركبة مشبوهة",
                "سرقة",
                "تجمع أو مشكلة",
                "حادث",
                "أخرى"
            ]
        };

    }

    title.innerHTML = serviceData.icon + " " + serviceData.title;
    description.innerText = serviceData.description;
    question.innerText = serviceData.question;
    options.innerHTML = "";

    if (serviceData.number) {
        numberBox.style.display = "block";
        number.innerText = serviceData.number;
        callButton.href = "tel:" + serviceData.number;
    } else {
        numberBox.style.display = "none";
    }

    serviceData.options.forEach(function (option) {

        const button = document.createElement("button");

        button.type = "button";
        button.innerText = option;

        button.onclick = function () {
            selectEmergencyType(serviceData.title, option);
        };

        options.appendChild(button);

    });

    document.getElementById("modal").classList.add("show");
}

/* اختيار نوع البلاغ من نافذة الخدمات */

function selectEmergencyType(serviceName, type) {

    let reportType = "أخرى";

    if (serviceName === "الإسعاف") {
        reportType = "حالة طبية طارئة";
    } else if (serviceName === "الدفاع المدني") {
        reportType = type === "حريق" ? "حريق" : "أخرى";
    } else if (serviceName === "الشرطة") {
        reportType = type === "شخص مفقود" ? "شخص مفقود" : "بلاغ أمني";
    } else if (serviceName === "المراقبة الأمنية") {
        reportType = "بلاغ أمني";
    }

    const select = document.getElementById("type");

    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].text === reportType) {
            select.selectedIndex = i;
            break;
        }
    }

    document.getElementById("desc").value = serviceName + " - " + type;

    closeEmergency();
    openEmergency();
}

/* =========================================
   معاينة صورة البلاغ قبل الإرسال
========================================= */

let reportImagePreviewURL = null;
let reportImageLoaded = null;
let blurDragStart = null;
let blurOriginalPixels = null;
let blurredFaceCount = 0;

function previewReportImage() {
    const input = document.getElementById("reportImage");
    const canvas = document.getElementById("imagePreview");
    const previewBox = document.getElementById("imagePreviewBox");

    if (!input.files || !input.files.length) {
        removeReportImage();
        return;
    }

    const file = input.files[0];
    const allowedTypes = ["image/jpeg", "image/png", "image/webp", "image/gif"];

    if (!allowedTypes.includes(file.type)) {
        alert("اختاري صورة بصيغة JPG أو PNG أو WEBP أو GIF.");
        removeReportImage();
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("حجم الصورة يجب ألا يتجاوز 5 ميجابايت.");
        removeReportImage();
        return;
    }

    if (reportImagePreviewURL) {
        URL.revokeObjectURL(reportImagePreviewURL);
    }

    reportImagePreviewURL = URL.createObjectURL(file);
    reportImageLoaded = new Image();
    blurredFaceCount = 0;

    reportImageLoaded.onload = function () {
        canvas.width = reportImageLoaded.naturalWidth;
        canvas.height = reportImageLoaded.naturalHeight;
        const ctx = canvas.getContext("2d", { willReadFrequently: true });
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(reportImageLoaded, 0, 0);
        previewBox.style.display = "block";
    };

    reportImageLoaded.onerror = function () {
        alert("تعذر فتح الصورة. اختاري صورة أخرى.");
        removeReportImage();
    };

    reportImageLoaded.src = reportImagePreviewURL;
}

/* تمويه الوجه المحدد بمربعات فسيفسائية، ويمكن تحديد عدة وجوه */
const faceCanvas = document.getElementById("imagePreview");

faceCanvas.addEventListener("pointerdown", function (event) {
    if (!reportImageLoaded || !faceCanvas.width || !faceCanvas.height) return;

    event.preventDefault();
    const rect = faceCanvas.getBoundingClientRect();
    const scaleX = faceCanvas.width / rect.width;
    const scaleY = faceCanvas.height / rect.height;

    blurDragStart = {
        x: Math.max(0, Math.min(faceCanvas.width, (event.clientX - rect.left) * scaleX)),
        y: Math.max(0, Math.min(faceCanvas.height, (event.clientY - rect.top) * scaleY))
    };

    blurOriginalPixels = faceCanvas.getContext("2d").getImageData(
        0, 0, faceCanvas.width, faceCanvas.height
    );
    faceCanvas.setPointerCapture(event.pointerId);
});

faceCanvas.addEventListener("pointermove", function (event) {
    if (!blurDragStart || !blurOriginalPixels) return;

    const rect = faceCanvas.getBoundingClientRect();
    const scaleX = faceCanvas.width / rect.width;
    const scaleY = faceCanvas.height / rect.height;
    const x = Math.max(0, Math.min(faceCanvas.width, (event.clientX - rect.left) * scaleX));
    const y = Math.max(0, Math.min(faceCanvas.height, (event.clientY - rect.top) * scaleY));
    const ctx = faceCanvas.getContext("2d");

    ctx.putImageData(blurOriginalPixels, 0, 0);
    ctx.save();
    ctx.strokeStyle = "#35d9ff";
    ctx.lineWidth = Math.max(2, faceCanvas.width / 350);
    ctx.setLineDash([8, 5]);
    ctx.strokeRect(blurDragStart.x, blurDragStart.y,
        x - blurDragStart.x, y - blurDragStart.y);
    ctx.restore();
});

faceCanvas.addEventListener("pointerup", function (event) {
    if (!blurDragStart || !blurOriginalPixels) return;

    const rect = faceCanvas.getBoundingClientRect();
    const scaleX = faceCanvas.width / rect.width;
    const scaleY = faceCanvas.height / rect.height;
    const endX = Math.max(0, Math.min(faceCanvas.width, (event.clientX - rect.left) * scaleX));
    const endY = Math.max(0, Math.min(faceCanvas.height, (event.clientY - rect.top) * scaleY));

    const x = Math.max(0, Math.floor(Math.min(blurDragStart.x, endX)));
    const y = Math.max(0, Math.floor(Math.min(blurDragStart.y, endY)));
    const w = Math.min(faceCanvas.width - x, Math.ceil(Math.abs(endX - blurDragStart.x)));
    const h = Math.min(faceCanvas.height - y, Math.ceil(Math.abs(endY - blurDragStart.y)));
    const ctx = faceCanvas.getContext("2d");

    ctx.putImageData(blurOriginalPixels, 0, 0);
    blurDragStart = null;
    blurOriginalPixels = null;

    if (w < 8 || h < 8) return;

    // Pixelate the selected area so the original face is not sent in the uploaded image.
    const tiny = document.createElement("canvas");
    tiny.width = Math.max(1, Math.floor(w / 18));
    tiny.height = Math.max(1, Math.floor(h / 18));
    const tinyCtx = tiny.getContext("2d");
    tinyCtx.drawImage(faceCanvas, x, y, w, h, 0, 0, tiny.width, tiny.height);

    ctx.save();
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(tiny, 0, 0, tiny.width, tiny.height, x, y, w, h);
    ctx.restore();

    blurredFaceCount++;
    const help = document.querySelector(".image-help");
    if (help) {
        help.textContent = "تم تمويه " + blurredFaceCount +
            " منطقة. حددي كل وجه ظاهر، ثم أرسلي البلاغ.";
    }
});

function removeReportImage() {
    const input = document.getElementById("reportImage");
    const canvas = document.getElementById("imagePreview");
    const previewBox = document.getElementById("imagePreviewBox");
    const help = document.querySelector(".image-help");

    input.value = "";
    const ctx = canvas.getContext("2d");
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    canvas.width = 0;
    canvas.height = 0;
    previewBox.style.display = "none";
    reportImageLoaded = null;
    blurDragStart = null;
    blurOriginalPixels = null;
    blurredFaceCount = 0;

    if (reportImagePreviewURL) {
        URL.revokeObjectURL(reportImagePreviewURL);
        reportImagePreviewURL = null;
    }

    if (help) {
        help.textContent = "لحماية الخصوصية: اضغطي واسحبي فوق كل وجه في الصورة لوضع غباش عليه. يمكنك تحديد أكثر من وجه قبل إرسال البلاغ.";
    }
}

/* =========================================
   إرسال البلاغ وحفظ الصورة بعد تمويه الوجوه
========================================= */

async function submitReport() {
    if (!requireLogin()) return;

    const type = document.getElementById("type").value;
    const desc = document.getElementById("desc").value.trim();
    const location = document.getElementById("loc").value.trim();

    if (type === "اختر نوع الحالة" || !type || !desc) {
        alert("يرجى اختيار نوع الحالة وكتابة وصف البلاغ.");
        return;
    }

    const formData = new FormData();
    formData.append("action", "submit_report");
    formData.append("report_type", type);
    formData.append("description", desc);
    formData.append("location", location);

    const imageInput = document.getElementById("reportImage");

    // منع إرسال أي صورة قبل تطبيق التمويه على منطقة واحدة على الأقل.
    if (imageInput.files && imageInput.files.length > 0 && blurredFaceCount < 1) {
        alert(
            "🔒 تنبيه حماية الخصوصية\\n\\n" +
            "عذرًا، لا يمكن إرسال الصورة قبل تمويه الوجوه الظاهرة فيها، حفاظًا على خصوصية المواطنين وحمايةً لبياناتهم الشخصية.\\n\\n" +
            "يرجى الضغط والسحب فوق كل وجه ظاهر في الصورة لتطبيق الغباش، ثم إعادة إرسال البلاغ.\\n\\n" +
            "خصوصيتك وخصوصية الآخرين مسؤوليتنا."
        );
        return;
    }

    if (imageInput.files && imageInput.files.length > 0) {
        const canvas = document.getElementById("imagePreview");

        if (!canvas.width || !canvas.height) {
            alert("انتظري حتى تظهر معاينة الصورة، ثم أرسلي البلاغ.");
            return;
        }

        try {
            const blurredBlob = await new Promise(function (resolve, reject) {
                canvas.toBlob(function (blob) {
                    if (blob) resolve(blob);
                    else reject(new Error("تعذر تجهيز الصورة بعد تمويه الوجوه."));
                }, "image/jpeg", 0.92);
            });

            // نرسل النسخة المعدلة فقط، وليس الملف الأصلي.
            formData.append("report_image", blurredBlob, "emergency-report.jpg");
        } catch (error) {
            alert(error.message || "تعذر تجهيز الصورة.");
            return;
        }
    }

    const sendButton = document.querySelector(".send-btn");
    sendButton.disabled = true;
    sendButton.style.opacity = "0.7";
    sendButton.innerHTML =
        '<i class="fa-solid fa-spinner fa-spin"></i> جاري إرسال البلاغ...';

    fetch("emergency.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin"
    })
    .then(async function (response) {
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || "تعذر إرسال البلاغ.");
        }
        return result;
    })
    .then(function (result) {
        alert(result.message + "\n\nالنوع: " + type + "\nالوصف: " + desc);
        window.location.reload();
    })
    .catch(function (error) {
        alert(error.message || "حدث خطأ أثناء إرسال البلاغ. حاولي مرة أخرى.");
        sendButton.disabled = false;
        sendButton.style.opacity = "1";
        sendButton.innerHTML =
            '<i class="fa-solid fa-paper-plane"></i> إرسال البلاغ الآن';
    });
}

/* =========================================
   خريطة الطوارئ
========================================= */

let emergencyMap = null;
let citizenMarker = null;

function initEmergencyMap() {

    const mapElement = document.getElementById("emergencyMap");

    if (!mapElement || typeof L === "undefined") {
        return;
    }

    if (emergencyMap) {
        return;
    }

    emergencyMap = L.map("emergencyMap").setView(
        [32.2211, 35.2544],
        13
    );

    L.tileLayer(
        "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }
    ).addTo(emergencyMap);

    setTimeout(function () {
        emergencyMap.invalidateSize();
    }, 250);
}

/* تحديد موقع المواطن */

function locateCitizen() {

    if (!requireLogin()) {
        return;
    }

    const input = document.getElementById("loc");

    if (!navigator.geolocation) {
        alert("المتصفح لا يدعم تحديد الموقع.");
        return;
    }

    input.value = "جاري تحديد موقعك الحالي...";

    navigator.geolocation.getCurrentPosition(

        function (position) {

            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            input.value = lat.toFixed(6) + ", " + lng.toFixed(6);

            if (!emergencyMap) {
                initEmergencyMap();
            }

            if (emergencyMap) {

                if (citizenMarker) {
                    citizenMarker.setLatLng([lat, lng]);
                } else {
                    citizenMarker = L.marker([lat, lng]).addTo(emergencyMap);
                }

                citizenMarker
                    .bindPopup("<b>📍 موقعي الحالي</b><br>هذا هو موقع البلاغ")
                    .openPopup();

                emergencyMap.setView([lat, lng], 17);
            }

        },

        function (error) {

            input.value = "";

            let message = "تعذر تحديد موقعك.";

            if (error.code === 1) {
                message = "تم رفض صلاحية الموقع. اسمحي للمتصفح باستخدام موقعك.";
            } else if (error.code === 2) {
                message = "تعذر الحصول على موقعك حاليًا. حاولي مرة أخرى.";
            } else if (error.code === 3) {
                message = "انتهت مهلة تحديد الموقع. حاولي مرة أخرى.";
            }

            alert(message);
        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }
    );
}

function getLocation() {
    locateCitizen();
}

/* تشغيل الخريطة */

document.addEventListener("DOMContentLoaded", initEmergencyMap);

/* إغلاق النافذة عند الضغط خارجها */

document.getElementById("modal").addEventListener("click", function (e) {

    if (e.target.id === "modal") {
        closeEmergency();
    }

});

</script>

</body>
</html>