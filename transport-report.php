<?php
session_start();

// لا يُسمح بإرسال البلاغ إلا للمستخدم الذي سجّل الدخول
if (empty($_SESSION['user_id'])) {
    header('Location: login.php?redirect=' . urlencode('transport-report.php'));
    exit;
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$conn = new mysqli('localhost', 'root', '', 'smartcity');
if ($conn->connect_error) { die('تعذر الاتصال بقاعدة البيانات.'); }
$conn->set_charset('utf8mb4');

$userId = (int)$_SESSION['user_id'];
$citizenName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? '';
$citizenPhone = $_SESSION['phone'] ?? $_SESSION['mobile'] ?? $_SESSION['user_phone'] ?? '';

// قراءة الاسم ورقم الهاتف من جدول المستخدمين عند توفر الأعمدة
$columns = [];
$colResult = $conn->query('SHOW COLUMNS FROM users');
if ($colResult) {
    while ($col = $colResult->fetch_assoc()) { $columns[strtolower($col['Field'])] = $col['Field']; }
    $nameCol = null; $phoneCol = null;
    foreach (['name','full_name','user_name','username','customer_name'] as $candidate) {
        if (isset($columns[$candidate])) { $nameCol = $columns[$candidate]; break; }
    }
    foreach (['phone','mobile','phone_number','user_phone','mobile_number'] as $candidate) {
        if (isset($columns[$candidate])) { $phoneCol = $columns[$candidate]; break; }
    }
    $select = [];
    if ($nameCol) $select[] = "`$nameCol` AS citizen_name";
    if ($phoneCol) $select[] = "`$phoneCol` AS citizen_phone";
    if ($select) {
        $idCol = isset($columns['id']) ? $columns['id'] : (isset($columns['user_id']) ? $columns['user_id'] : null);
        if ($idCol) {
            $sql = 'SELECT ' . implode(',', $select) . " FROM users WHERE `$idCol`=? LIMIT 1";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $userData = $stmt->get_result()->fetch_assoc();
                if ($userData) {
                    if (!empty($userData['citizen_name'])) $citizenName = $userData['citizen_name'];
                    if (!empty($userData['citizen_phone'])) $citizenPhone = $userData['citizen_phone'];
                }
                $stmt->close();
            }
        }
    }
}

// إنشاء الجدول بالشكل المتوافق مع قاعدة البيانات الحالية
$conn->query("CREATE TABLE IF NOT EXISTS traffic_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(150) NOT NULL,
    citizen_phone VARCHAR(40) NULL,
    report_type VARCHAR(100) NOT NULL DEFAULT '',
    location_name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// الجدول الموجود عندك أُنشئ سابقاً بأسماء أعمدة مختلفة؛ نضيف فقط الحقول الناقصة
$existingColumns = [];
$existingResult = $conn->query("SHOW COLUMNS FROM traffic_reports");
if ($existingResult) {
    while ($column = $existingResult->fetch_assoc()) {
        $existingColumns[strtolower($column['Field'])] = true;
    }
}
if (!isset($existingColumns['user_id'])) {
    $conn->query("ALTER TABLE traffic_reports ADD COLUMN user_id INT NULL");
}
if (!isset($existingColumns['citizen_phone'])) {
    $conn->query("ALTER TABLE traffic_reports ADD COLUMN citizen_phone VARCHAR(40) NULL");
}

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($citizenName === '') $error = 'تعذر تحديد اسم المواطن من حسابك. يرجى تحديث بيانات الحساب.';
    elseif ($phone === '') $error = 'يرجى إدخال رقم الهاتف للتواصل معك.';
    elseif ($description === '') $error = 'يرجى كتابة وصف المشكلة.';
    elseif ($location === '') $error = 'يرجى إدخال موقع المشكلة.';
    else {
        // أسماء الأعمدة هنا مطابقة للجدول الموجود في phpMyAdmin:
        // user_name, report_type, location_name, description
        $stmt = $conn->prepare(
            'INSERT INTO traffic_reports (user_id,user_name,citizen_phone,report_type,location_name,description)
             VALUES (?,?,?,?,?,?)'
        );
        if ($stmt) {
            $emptyReportType = '';
            $stmt->bind_param('isssss', $userId, $citizenName, $phone, $emptyReportType, $location, $description);
            if ($stmt->execute()) {
                $success = 'تم إرسال بلاغك بنجاح وتسجيله في قاعدة البيانات. رقم البلاغ: ' . $stmt->insert_id;
                $citizenPhone = $phone;
            } else {
                $error = 'تعذر حفظ البلاغ: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'تعذر تجهيز عملية حفظ البلاغ: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>الإبلاغ عن مشكلة مرورية | المدينة الذكية</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:radial-gradient(circle at top,#123454 0,#091323 48%,#050c17 100%);font-family:Tahoma,Arial,sans-serif;color:#f4f8ff;display:flex;align-items:center;justify-content:center;padding:28px 15px}
.report-card{width:min(720px,100%);background:linear-gradient(145deg,#10253b,#07182a);border:1px solid rgba(53,217,255,.5);border-radius:22px;padding:30px;box-shadow:0 22px 65px rgba(0,0,0,.42)}
.head{text-align:center;margin-bottom:24px}.icon{width:68px;height:68px;margin:0 auto 12px;border-radius:20px;display:grid;place-items:center;background:rgba(53,217,255,.13);color:#35d9ff;font-size:29px;border:1px solid rgba(53,217,255,.3)}h1{margin:0 0 8px;font-size:27px}.head p{margin:0;color:#a9c4d8;line-height:1.8}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field{display:flex;flex-direction:column;gap:8px}.wide{grid-column:1/-1}label{font-weight:700;color:#d9f5ff;font-size:14px}input,textarea{width:100%;border:1px solid rgba(122,178,207,.28);background:#071626;color:#f4f8ff;border-radius:11px;padding:13px 14px;font:inherit;outline:none}input:focus,textarea:focus{border-color:#35d9ff;box-shadow:0 0 0 3px rgba(53,217,255,.1)}input[readonly]{color:#b8d4e6;background:#0b2033}textarea{min-height:105px;resize:vertical}.actions{display:flex;gap:12px;margin-top:22px}.btn{border:0;border-radius:11px;padding:13px 20px;font:inherit;font-weight:800;cursor:pointer;text-decoration:none;text-align:center}.submit{flex:1;background:linear-gradient(90deg,#35d9ff,#12a9d2);color:#041421}.back{background:#20364a;color:#d9f5ff}.notice{padding:13px 15px;border-radius:11px;margin-bottom:17px;line-height:1.7}.ok{background:rgba(26,190,125,.13);border:1px solid #21b981;color:#9ff2cf}.err{background:rgba(255,90,90,.12);border:1px solid #f06b6b;color:#ffc1c1}.note{font-size:12px;color:#88a9bf;margin-top:15px;line-height:1.7}
@media(max-width:600px){.report-card{padding:22px 17px}.grid{grid-template-columns:1fr}.wide{grid-column:auto}.actions{flex-direction:column}h1{font-size:23px}}
</style></head>
<body>
<main class="report-card">
 <header class="head"><div class="icon"><i class="fa-solid fa-triangle-exclamation"></i></div><h1>الإبلاغ عن مشكلة مرورية</h1><p>يرجى تعبئة تفاصيل المشكلة حتى يتم تسجيل البلاغ ومراجعته من الجهات المختصة.</p></header>
 <?php if ($success): ?><div class="notice ok"><i class="fa-solid fa-circle-check"></i> <?=e($success)?></div><?php endif; ?>
 <?php if ($error): ?><div class="notice err"><i class="fa-solid fa-circle-exclamation"></i> <?=e($error)?></div><?php endif; ?>
 <?php if (!$success): ?>
 <form method="post" action="">
  <div class="grid">
   <div class="field"><label for="citizen">اسم المواطن</label><input id="citizen" type="text" value="<?=e($citizenName)?>" readonly></div>
   <div class="field"><label for="phone">رقم الهاتف للتواصل</label><input id="phone" name="phone" type="tel" value="<?=e($citizenPhone)?>" placeholder="" required></div>
   <div class="field wide"><label for="location">موقع المشكلة</label><input id="location" name="location" type="text" placeholder=" " required></div>
   <div class="field wide"><label for="description">وصف المشكلة</label><textarea id="description" name="description" placeholder="" required></textarea></div>
  </div>
  <div class="actions"><button class="btn submit" type="submit"><i class="fa-solid fa-paper-plane"></i> إرسال البلاغ</button><a class="btn back" href="transportation.php">رجوع</a></div>
 
 </form>
 <?php else: ?><div class="actions"><a class="btn submit" href="transportation.php">العودة إلى منطقة النقل والمرور</a></div><?php endif; ?>
</main></body></html>
