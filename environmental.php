<?php
session_start();

/* الاتصال بقاعدة بيانات المدينة الذكية */
$conn = new mysqli("localhost", "root", "", "smartcity");
if ($conn->connect_error) {
    die("تعذر الاتصال بقاعدة البيانات smartcity. تأكدي من تشغيل MySQL في XAMPP وإنشاء قاعدة البيانات. التفاصيل: " . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}
$conn->set_charset("utf8mb4");

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

/* إنشاء الجداول المطلوبة تلقائياً إذا لم تكن موجودة */
$conn->query("CREATE TABLE IF NOT EXISTS parks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    area VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    park_type ENUM('عامة','عائلية','مخصصة لكبار السن','منتزه سياحي') NOT NULL DEFAULT 'عامة',
    features VARCHAR(500) NOT NULL DEFAULT '',
    image_url VARCHAR(500) DEFAULT NULL,
    source_url VARCHAR(500) DEFAULT NULL,
    capacity_per_period INT UNSIGNED NOT NULL DEFAULT 40,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$conn->query("CREATE TABLE IF NOT EXISTS park_bookings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(30) NOT NULL UNIQUE,
    park_id INT UNSIGNED NOT NULL,
    visitor_name VARCHAR(150) NOT NULL,
    visitor_phone VARCHAR(40) NOT NULL,
    visit_date DATE NOT NULL,
    time_period ENUM('صباحية','مسائية') NOT NULL,
    seating_type ENUM('عائلية','عامة') NOT NULL,
    people_count TINYINT UNSIGNED NOT NULL,
    seats_count TINYINT UNSIGNED NOT NULL,
    notes VARCHAR(500) DEFAULT NULL,
    status ENUM('قيد المراجعة','مؤكد','ملغي') NOT NULL DEFAULT 'قيد المراجعة',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_park_booking_park FOREIGN KEY (park_id) REFERENCES parks(id) ON DELETE RESTRICT,
    INDEX idx_park_date_period (park_id, visit_date, time_period, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

/* بيانات المنتزهات التي اختارتها صاحبة المشروع.
   المواقع غير المؤكدة موضحة بصراحة ولا تُعرض على أنها عناوين دقيقة. */
$seedParks = [
    ['منتزه جمال عبد الناصر', 'قرب شارع يافا، نابلس', 'منتزه ضمن منطقة حدائق جمال عبد الناصر في نابلس.', 'عامة', 'مساحات خضراء وجلسات؛ التفاصيل التفصيلية تحتاج إلى تحقق', '', 60],
    ['منتزه سما نابلس', 'قمة جبل عيبال، نابلس', 'منتزه سياحي بإطلالة على مدينة نابلس.', 'منتزه سياحي', 'إطلالة على المدينة؛ تفاصيل المرافق وساعات العمل تحتاج إلى تحقق', '', 50],
    ['حديقة الأم والطفل', 'نابلس، فلسطين —  بيتا', 'حديقة باسم الأم والطفل حسب اختيار المشروع.', 'عائلية', 'مناسبة للعائلات والأطفال بحسب الاسم؛ المرافق بحاجة إلى تأكيد', '', 40],
    ['منتزه العائلات', 'نابلس، فلسطين —  رفيديا ', 'منتزه عائلي حسب اختيار المشروع.', 'عائلية', 'المرافق والجلسات المتاحة بحاجة إلى تأكيد', '', 40],
    ['واحة الباذان', 'وادي الباذان، محافظة نابلس', 'مكان ترفيهي في منطقة وادي الباذان بمحافظة نابلس.', 'منتزه سياحي', 'تفاصيل المرافق وساعات العمل بحاجة إلى تأكيد من الجهة المشغّلة', '', 40],
    ['حديقة سبسطيه', 'بلدة سبسطية، شمال غرب نابلس', 'حديقة مرتبطة بمنطقة سبسطية شمال غرب نابلس.', 'عامة', 'المرافق وساعات العمل بحاجة إلى تأكيد', '', 35],
    ['منتزه البياره', 'نابلس، فلسطين — المعاجين ', 'منتزه باسم البيارة حسب اختيار المشروع.', 'عامة', 'المرافق وساعات العمل بحاجة إلى تأكيد', '', 35],
    ['منتزه عين عوليم', 'نابلس، فلسطين — بيتا', 'منتزه باسم عين عوليم حسب اختيار المشروع.', 'منتزه سياحي', 'المرافق وساعات العمل بحاجة إلى تأكيد', '', 35]
];

/* ربط السجلات القديمة بالأسماء الجديدة مع الحفاظ على أرقامها والحجوزات المرتبطة بها. */
$renameMap = [
    'حدائق جمال عبد الناصر' => 'منتزه جمال عبد الناصر',
    'حديقة المعاجين' => 'حديقة الأم والطفل',
    'حديقة شارع 24' => 'منتزه العائلات',
    'حديقة كبار السن' => 'منتزه البياره',
    'حديقة المخفية' => 'منتزه عين عوليم',
    'منتزه الباذان' => 'واحة الباذان',
    'منتزه عائلي في الباذان' => 'منتزه العائلات'
];
foreach ($renameMap as $oldName => $newName) {
    $renameStmt = $conn->prepare('UPDATE parks SET name = ? WHERE name = ? AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM parks WHERE name = ?) AS existing_park)');
    if ($renameStmt) {
        $renameStmt->bind_param('sss', $newName, $oldName, $newName);
        $renameStmt->execute();
        $renameStmt->close();
    }
}
/* اخفِ السجلات القديمة التي لم يمكن إعادة تسميتها لأنها تكرار لاسم جديد؛ تبقى الحجوزات محفوظة. */
$conn->query("UPDATE parks SET is_active = 0 WHERE name IN ('حدائق جمال عبد الناصر','حديقة المعاجين','حديقة شارع 24','حديقة كبار السن','حديقة المخفية','منتزه الباذان','منتزه عائلي في الباذان')");

$imagePaths = [
    'منتزه جمال عبد الناصر' => 'images/mn1.jpg',
    'حديقة الأم والطفل' => 'images/mn2.jpg',
    'منتزه سما نابلس' => 'images/mn3.jpg',
    'حديقة سبسطيه' => 'images/mn4.jpg',
    'منتزه العائلات' => 'images/mn5.jpg',
    'منتزه البياره' => 'images/mn6.jpg',
    'منتزه عين عوليم' => 'images/mn7.jpg',
    'واحة الباذان' => 'images/mn8.jpg'
];
$checkPark = $conn->prepare('SELECT id FROM parks WHERE name = ? LIMIT 1');
$insertPark = $conn->prepare('INSERT INTO parks (name, area, description, park_type, features, source_url, capacity_per_period, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$updatePark = $conn->prepare('UPDATE parks SET area = ?, description = ?, park_type = ?, features = ?, source_url = ?, capacity_per_period = ?, image_url = ? WHERE id = ?');
foreach ($seedParks as $p) {
    $name = $p[0];
    $imagePath = $imagePaths[$name] ?? '';
    $checkPark->bind_param('s', $name);
    $checkPark->execute();
    $found = $checkPark->get_result()->fetch_assoc();
    if (!$found) {
        $insertPark->bind_param('ssssssis', $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $imagePath);
        $insertPark->execute();
    } else {
        $updatePark->bind_param('sssssisi', $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $imagePath, $found['id']);
        $updatePark->execute();
    }
}
$checkPark->close();
$insertPark->close();
$updatePark->close();

/* اعرض فقط أسماء المنتزهات الثمانية المطلوبة، وأوقف أي سجل قديم أو مكرر.
   لا نحذف السجلات حتى تبقى الحجوزات السابقة مرتبطة بها. */
$canonicalNames = [
    'منتزه جمال عبد الناصر',
    'منتزه سما نابلس',
    'حديقة الأم والطفل',
    'منتزه العائلات',
    'واحة الباذان',
    'حديقة سبسطيه',
    'منتزه البياره',
    'منتزه عين عوليم'
];
$allowedSql = "'" . implode("','", array_map([$conn, 'real_escape_string'], $canonicalNames)) . "'";
$conn->query("UPDATE parks SET is_active = 0 WHERE name NOT IN ($allowedSql)");
// إذا كان الاسم نفسه موجوداً أكثر من مرة، نُبقي أقدم سجل فعّالاً ونوقف الباقي.
$conn->query("UPDATE parks p INNER JOIN parks older ON older.name = p.name AND older.id < p.id SET p.is_active = 0 WHERE p.name IN ($allowedSql)");
$conn->query("UPDATE parks SET is_active = 1 WHERE name IN ($allowedSql)");

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_park'])) {
    // الزائر يستطيع استعراض المنطقة، لكن الحجز يتطلب تسجيل الدخول بحساب مواطن.
    if (empty($_SESSION['user_id'])) {
        $requestedPark = filter_input(INPUT_POST, 'park_id', FILTER_VALIDATE_INT);
        $returnPage = 'environmental.php' . ($requestedPark ? '?park=' . $requestedPark . '#parkDetails' : '');
        header('Location: login.php?redirect=' . urlencode($returnPage));
        exit;
    }

    $parkId = filter_input(INPUT_POST, 'park_id', FILTER_VALIDATE_INT);
    $visitorName = trim($_POST['visitor_name'] ?? '');
    $visitorPhone = trim($_POST['visitor_phone'] ?? '');
    $visitDate = trim($_POST['visit_date'] ?? '');
    $timePeriod = $_POST['time_period'] ?? '';
    $seatingType = $_POST['seating_type'] ?? '';
    $peopleCount = filter_input(INPUT_POST, 'people_count', FILTER_VALIDATE_INT);
    $seatsCount = filter_input(INPUT_POST, 'seats_count', FILTER_VALIDATE_INT);
    $notes = trim($_POST['notes'] ?? '');

    if (!$parkId || $visitorName === '' || $visitorPhone === '' || !$visitDate || !in_array($timePeriod, ['صباحية','مسائية'], true) || !in_array($seatingType, ['عائلية','عامة'], true) || !$peopleCount || $peopleCount < 1 || $peopleCount > 30 || !$seatsCount || $seatsCount < 1 || $seatsCount > 20) {
        $error = 'تأكدي من تعبئة جميع الحقول بشكل صحيح.';
    } elseif ($visitDate < date('Y-m-d')) {
        $error = 'اختاري تاريخ اليوم أو تاريخاً لاحقاً.';
    } else {
        try {
            $conn->begin_transaction();
            $parkStmt = $conn->prepare('SELECT id, name, capacity_per_period FROM parks WHERE id = ? AND is_active = 1 FOR UPDATE');
            $parkStmt->bind_param('i', $parkId); $parkStmt->execute();
            $park = $parkStmt->get_result()->fetch_assoc(); $parkStmt->close();
            if (!$park) throw new Exception('الحديقة المختارة غير متاحة حالياً.');

            $usedStmt = $conn->prepare("SELECT COALESCE(SUM(seats_count),0) AS used_seats FROM park_bookings WHERE park_id = ? AND visit_date = ? AND time_period = ? AND status <> 'ملغي'");
            $usedStmt->bind_param('iss', $parkId, $visitDate, $timePeriod); $usedStmt->execute();
            $used = (int)$usedStmt->get_result()->fetch_assoc()['used_seats']; $usedStmt->close();
            if ($used + $seatsCount > (int)$park['capacity_per_period']) {
                throw new Exception('عذراً، المقاعد المتوفرة لهذه الحديقة في التاريخ والفترة المختارين لا تكفي لطلبك. المقاعد المتبقية حالياً: ' . max(0, (int)$park['capacity_per_period'] - $used) . '. اختاري فترة أخرى أو قللي عدد المقاعد.');
            }
            $bookingCode = 'NB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insert = $conn->prepare("INSERT INTO park_bookings (booking_code, park_id, visitor_name, visitor_phone, visit_date, time_period, seating_type, people_count, seats_count, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->bind_param('sisssssiis', $bookingCode, $parkId, $visitorName, $visitorPhone, $visitDate, $timePeriod, $seatingType, $peopleCount, $seatsCount, $notes);
            $insert->execute(); $insert->close();
            $conn->commit();
            $success = 'تم تسجيل طلب الحجز بنجاح. رقم الطلب: ' . $bookingCode . ' — الحالة: قيد المراجعة. تم تحديث عدد المقاعد المحجوزة والمتبقية.';
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = $ex instanceof Exception ? $ex->getMessage() : 'حدث خطأ أثناء حفظ الحجز. تأكدي من إعدادات قاعدة البيانات.';
        }
    }
}

$parks = [];
$result = $conn->query('SELECT * FROM parks WHERE is_active = 1 ORDER BY id ASC');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // الصور محفوظة مباشرة داخل images، لذلك صحّح المسار القديم الذي يحتوي على /parks/.
        $imagePath = (string)($row['image_url'] ?? '');
        $imagePath = str_replace('images/parks/', 'images/', $imagePath);
        $imagePath = ltrim($imagePath, '/');
        $imageFullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $imagePath);

        // لا تعرض بطاقة إذا كانت الصورة غير موجودة فعلًا.
        if ($imagePath === '' || !is_file($imageFullPath)) {
            continue;
        }

        // خزّن المسار الصحيح في قاعدة البيانات حتى لا يرجع الخطأ لاحقًا.
        if ($imagePath !== (string)($row['image_url'] ?? '')) {
            $fixImage = $conn->prepare('UPDATE parks SET image_url = ? WHERE id = ?');
            $fixImage->bind_param('si', $imagePath, $row['id']);
            $fixImage->execute();
            $fixImage->close();
            $row['image_url'] = $imagePath;
        }
        $parks[] = $row;
    }
}
$selectedPark = isset($_GET['park']) ? (int)$_GET['park'] : (int)($parks[0]['id'] ?? 0);
$selected = null;
foreach ($parks as $p) if ((int)$p['id'] === $selectedPark) { $selected = $p; break; }
if (!$selected && $parks) $selected = $parks[0];
/* معلومات توضيحية تجريبية لكل منتزه داخل المشروع وليست أسعاراً أو أوقاتاً رسمية. */
$parkExtraInfo = [
    'منتزه جمال عبد الناصر' => ['hours' => 'يومياً 8:00 صباحاً – 8:00 مساءً', 'fees' => 'الدخول مجاني', 'parking' => 'مواقف عامة قريبة حسب التوفر', 'facilities' => 'مساحات خضراء، مقاعد، وممرات للمشي'],
    'منتزه سما نابلس' => ['hours' => 'يومياً 10:00 صباحاً – 11:00 مساءً', 'fees' => 'الدخول 5 شيكل للفرد', 'parking' => 'مواقف سيارات حسب التوفر', 'facilities' => 'إطلالة بانورامية، جلسات، ومرافق ضيافة بحسب المتاح'],
    'حديقة الأم والطفل' => ['hours' => 'يومياً 8:00 صباحاً – 7:00 مساءً', 'fees' => 'الدخول مجاني للأطفال والمرافقين', 'parking' => 'مواقف قريبة حسب التوفر', 'facilities' => 'مساحات عائلية، منطقة لعب أطفال افتراضية ضمن بيانات المشروع، ومقاعد'],
    'منتزه العائلات' => ['hours' => 'يومياً 9:00 صباحاً – 10:00 مساءً', 'fees' => '10 شيكل للجلسة العائلية', 'parking' => 'مواقف قريبة حسب التوفر', 'facilities' => 'جلسات عائلية، طاولات، ومساحة خضراء'],
    'واحة الباذان' => ['hours' => 'يومياً 9:00 صباحاً – 9:00 مساءً', 'fees' => 'الدخول 10 شيكل للفرد', 'parking' => 'مواقف للزوار حسب التوفر', 'facilities' => 'مناظر طبيعية، جلسات خارجية، ومساحات للتنزه'],
    'حديقة سبسطيه' => ['hours' => 'يومياً 8:00 صباحاً – 6:00 مساءً', 'fees' => 'الدخول مجاني', 'parking' => 'مواقف عامة في البلدة حسب التوفر', 'facilities' => 'مساحة مفتوحة، مقاعد، ومكان للاستراحة'],
    'منتزه البياره' => ['hours' => 'يومياً 9:00 صباحاً – 8:00 مساءً', 'fees' => '5 شيكل للفرد', 'parking' => 'مواقف حسب الموقع والتوفر', 'facilities' => 'جلسات، مساحة خضراء، ومكان للتجمعات'],
    'منتزه عين عوليم' => ['hours' => 'يومياً 8:00 صباحاً – 7:00 مساءً', 'fees' => 'الدخول مجاني', 'parking' => 'مواقف قريبة حسب التوفر', 'facilities' => 'مساحة طبيعية، جلسات خارجية، ومكان للراحة']
];
$selectedExtra = $parkExtraInfo[$selected['name'] ?? ''] ?? ['hours' => 'يرجى التأكد من ساعات العمل قبل الزيارة.', 'fees' => 'يرجى التأكد من رسوم الدخول قبل الزيارة.', 'parking' => 'يرجى التحقق من توفر المواقف.', 'facilities' => 'يرجى التحقق من المرافق المتوفرة.'];

/* حساب المقاعد المتاحة حسب الحديقة والتاريخ والفترة المختارة. */
$availabilityDate = trim($_GET['availability_date'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $availabilityDate) || $availabilityDate < date('Y-m-d')) {
    $availabilityDate = date('Y-m-d');
}
$availabilityPeriod = $_GET['availability_period'] ?? 'صباحية';
if (!in_array($availabilityPeriod, ['صباحية', 'مسائية'], true)) {
    $availabilityPeriod = 'صباحية';
}
$totalSeats = (int)($selected['capacity_per_period'] ?? 0);
$usedSeats = 0;
if ($selected) {
    $availabilityStmt = $conn->prepare("SELECT COALESCE(SUM(seats_count), 0) AS used_seats FROM park_bookings WHERE park_id = ? AND visit_date = ? AND time_period = ? AND status <> 'ملغي'");
    if ($availabilityStmt) {
        $availabilityStmt->bind_param('iss', $selected['id'], $availabilityDate, $availabilityPeriod);
        $availabilityStmt->execute();
        $availabilityRow = $availabilityStmt->get_result()->fetch_assoc();
        $usedSeats = (int)($availabilityRow['used_seats'] ?? 0);
        $availabilityStmt->close();
    }
}
$availableSeats = max(0, $totalSeats - $usedSeats);
$occupancyPercent = $totalSeats > 0 ? min(100, (int)round(($usedSeats / $totalSeats) * 100)) : 0;

$userName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'المواطن';
$userRole = $_SESSION['role'] ?? 'مواطن';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>المنطقة البيئية | Smart City</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/residential.css">
<style>
.main-content{margin-left:75px!important;width:auto!important;box-sizing:border-box!important}
@media(max-width:768px){.main-content{margin-left:0!important;width:auto!important}}
:root{--park-bg:#0b1425;--park-card:#111e32;--park-border:rgba(255,255,255,.09);--park-cyan:#35d9ff;--park-text:#f4f8ff;--park-muted:#a9b7cb}
body{background:var(--park-bg);color:var(--park-text)}.park-page{padding:24px 0 45px}.park-hero{position:relative;overflow:hidden;padding:30px;border-radius:22px;border:1px solid var(--park-border);background:radial-gradient(circle at 10% 10%,rgba(53,217,255,.15),transparent 35%),linear-gradient(125deg,#142944,#0e192b 65%);margin-bottom:24px}.park-hero:after{content:'\f1bb';font-family:'Font Awesome 6 Free';font-weight:900;position:absolute;left:28px;bottom:-25px;font-size:140px;color:rgba(53,217,255,.07)}.eyebrow{color:var(--park-cyan);font-size:13px;font-weight:700}.park-hero h1{font-size:clamp(25px,3vw,38px);margin:10px 0}.park-hero p{max-width:760px;line-height:1.9;color:#c3d0e1;margin:0}.park-stats{display:flex;flex-wrap:wrap;gap:12px;margin-top:22px}.park-stat{background:rgba(255,255,255,.055);border:1px solid var(--park-border);padding:11px 15px;border-radius:12px;color:#dce8f6;font-size:13px}.park-stat strong{color:var(--park-cyan);font-size:18px;margin-left:6px}.section-head{display:flex;align-items:end;justify-content:space-between;gap:12px;margin:25px 0 14px}.section-head h2{font-size:22px;margin:0 0 5px}.section-head p{margin:0;color:var(--park-muted);font-size:13px}.parks-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;align-items:stretch}
.parks-grid .park-card{display:flex;flex-direction:column;min-width:0;text-decoration:none}
.parks-grid .service-image{width:100%;height:190px!important;min-height:190px!important;overflow:hidden;position:relative;padding:0!important;margin:0!important;flex-shrink:0}
.parks-grid .service-image img{display:block!important;width:100%!important;height:100%!important;object-fit:cover!important;object-position:center!important;margin:0!important;padding:0!important}
.parks-grid .service-icon{display:none!important}
.park-cover.no-photo{background:linear-gradient(135deg,#123a38,#1d6c5a 55%,#153049)}
.park-cover.no-photo:after{content:"ضعي الصورة في images/parks";position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#d9f8ed;font-size:13px;background:#07132155}.park-cover .city-tag{position:absolute;top:12px;right:12px;background:#081525d9;border:1px solid #ffffff25;border-radius:20px;padding:5px 10px;font-size:11px;z-index:2}.park-card-body{padding:8px 13px 42px!important;display:block!important;flex:1;min-height:62px;box-sizing:border-box}.park-card-body h3{color:#fff;font-size:20px!important;line-height:1.5!important;font-weight:800;margin:2px 0 0!important;white-space:normal;overflow:visible;text-overflow:clip;min-height:40px;display:flex;align-items:center}.park-location{font-size:11px;color:var(--park-cyan);margin:0 0 5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.park-card p{font-size:11px!important;line-height:1.55!important;color:#9cb1c4!important;margin:0!important;min-height:0!important;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.park-card .features{display:none!important}.park-card .btn{position:absolute;right:12px;bottom:10px;margin:0!important;padding:5px 8px!important;font-size:10px!important;border-radius:7px!important}.park-card .service-arrow{position:absolute;left:11px;bottom:12px;width:25px;height:25px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#173652;color:#54cfff;font-size:10px;padding:0!important}.park-card:hover .service-arrow{background:#249ed1;color:white}.btn{border:0;border-radius:10px;padding:10px 15px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px}.btn-primary{background:var(--park-cyan);color:#071321}.btn-secondary{border:1px solid var(--park-border);color:#e9f5ff;background:#ffffff08}.park-detail{margin-top:25px;display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,.85fr);gap:16px;align-items:start}.panel{background:var(--park-card);border:1px solid var(--park-border);border-radius:17px;padding:22px}.panel h2,.panel h3{margin-top:0}.detail-label{font-size:12px;color:var(--park-cyan);font-weight:700}.detail-description{line-height:1.95;color:#c5d2e2}.detail-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:17px}.detail-item{border:1px solid var(--park-border);border-radius:11px;padding:12px;background:#ffffff04}.availability-box{margin-top:18px;padding:16px;border:1px solid var(--park-border);border-radius:13px;background:#0a1526}.availability-box h3{margin:0 0 12px;font-size:17px}.availability-summary{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}.availability-pill{padding:9px 12px;border-radius:10px;background:#ffffff08;border:1px solid var(--park-border);font-size:13px}.availability-pill strong{display:block;font-size:20px;margin-top:3px}.availability-ok{color:#65e6a8}.availability-low{color:#ffc76a}.availability-full{color:#ff808b}.availability-bar{height:8px;border-radius:10px;background:#26364c;overflow:hidden;margin-top:12px}.availability-bar span{display:block;height:100%;background:#35d9ff;border-radius:10px}.detail-item i{color:var(--park-cyan);margin-left:7px}.detail-item small{display:block;color:var(--park-muted);margin-top:5px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;direction:rtl;text-align:right}.field{display:flex;flex-direction:column;gap:7px;min-width:0;text-align:right}.field.full{grid-column:1/-1}.field label{font-size:12px;color:#dce8f6}.field input,.field select,.field textarea{direction:rtl;text-align:right;width:100%;min-width:0;box-sizing:border-box;background:#0a1526;border:1px solid #2b3a50;border-radius:9px;padding:11px;color:#f6f9ff;font:inherit;outline:none}.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--park-cyan)}.field input[type="date"]{direction:ltr;text-align:left}.field input[type="number"],.field input[type="tel"]{direction:ltr;text-align:left}.field select{direction:rtl;text-align:right} .field select option{direction:rtl;text-align:right}.field textarea{resize:vertical;min-height:75px}.note{font-size:12px;line-height:1.8;color:var(--park-muted);margin:13px 0}.alert{padding:13px 15px;border-radius:11px;margin:14px 0;line-height:1.8;font-size:13px}.alert-success{background:#0c392e;border:1px solid #19795c;color:#b8ffe6}.alert-error{background:#3b1c25;border:1px solid #8e3547;color:#ffd6dc}.source-link{display:inline-block;color:var(--park-cyan);font-size:12px;margin-top:15px}.empty-state{padding:30px;text-align:center;color:var(--park-muted);background:var(--park-card);border-radius:15px}
@media(max-width:1250px){.parks-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.park-detail{grid-template-columns:1fr}}
@media(max-width:520px){.main-content{margin:0!important;width:100%!important;padding:0 12px}.parks-grid{grid-template-columns:1fr}.park-hero{padding:22px}.form-grid,.detail-list{grid-template-columns:1fr}.park-page{padding-top:12px}}
</style>
</head>
<body>
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
<header class="topbar">
  <div class="search-box"><input type="text" id="parkSearch" placeholder="ابحث عن حديقة في نابلس..."><i class="fa-solid fa-magnifying-glass"></i></div>
  <div class="top-actions"><div class="top-notification"><i class="fa-regular fa-bell"></i><span>3</span></div><div class="language"><i class="fa-solid fa-globe"></i><span>AR</span></div><div class="user-info"><div><strong><?= e($userName) ?></strong><small><?= e($userRole) ?></small></div><div class="user-avatar"><i class="fa-solid fa-user"></i></div></div></div>
</header>
<div class="park-page">
<section class="park-hero">
  <span class="eyebrow"><i class="fa-solid fa-leaf"></i> المنطقة البيئية • نابلس</span>
  <h1>حدائق نابلس ومساحاتها الخضراء</h1>
  <div class="park-stats"><div class="park-stat"><strong><?= count($parks) ?></strong>أماكن مدرجة</div><div class="park-stat"><strong><i class="fa-solid fa-location-dot"></i></strong> نابلس والمناطق داخلها</div><div class="park-stat"><strong><i class="fa-solid fa-calendar-check"></i></strong> طلب حجز إلكتروني</div></div>
</section>
<?php if ($success): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= e($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>
<div class="section-head"><div><h2>الحدائق والمتنزهات</h2><p>اختاري المكان لعرض التفاصيل ونموذج الحجز.</p></div></div>
<?php if ($parks): ?>
<div class="parks-grid" id="parksGrid">
<?php foreach ($parks as $park): ?>
<article class="service-card park-card" data-search="<?= e(mb_strtolower($park['name'].' '.$park['area'].' '.$park['park_type'], 'UTF-8')) ?>">
  <div class="service-image park-cover">
    <img src="<?= e($park['image_url']) ?>" alt="صورة <?= e($park['name']) ?>">
    <span class="city-tag"><?= e($park['park_type']) ?></span>
  </div>
  <div class="service-info park-card-body">
    <h3><?= e($park['name']) ?></h3>
    <a class="btn btn-secondary" href="environmental.php?park=<?= (int)$park['id'] ?>#parkDetails">التفاصيل والحجز <i class="fa-solid fa-arrow-left"></i></a>
  </div>
  <div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div>
</article>
<?php endforeach; ?>
</div>
<?php else: ?><div class="empty-state">لا توجد حدائق مضافة حالياً.</div><?php endif; ?>
<?php if ($selected): ?>
<section class="park-detail" id="parkDetails">
  <div class="panel">
    <span class="detail-label">تفاصيل المكان المحدد</span>
    <h2 style="margin:8px 0 6px"><?= e($selected['name']) ?></h2>
    <div class="park-location"><i class="fa-solid fa-location-dot"></i> <?= e($selected['area']) ?></div>
    <a class="source-link" style="display:inline-block;margin:8px 0 12px" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode($selected['name'] . (strpos($selected['area'], 'بحاجة إلى تأكيد') === false ? ' ' . $selected['area'] : ' نابلس فلسطين')) ?>"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a>
    <p class="detail-description"><?= e($selected['description']) ?></p>
    <div class="detail-list">
      <div class="detail-item"><i class="fa-solid fa-tag"></i> نوع المكان <small><?= e($selected['park_type']) ?></small></div>
      <div class="detail-item"><i class="fa-solid fa-tree"></i> المرافق <small><?= e($selectedExtra['facilities']) ?></small></div>
      <div class="detail-item"><i class="fa-solid fa-clock"></i> ساعات العمل <small><?= e($selectedExtra['hours']) ?></small></div>
      <div class="detail-item"><i class="fa-solid fa-ticket"></i> رسوم الدخول <small><?= e($selectedExtra['fees']) ?></small></div>
      <div class="detail-item"><i class="fa-solid fa-car"></i> مواقف السيارات <small><?= e($selectedExtra['parking']) ?></small></div>
    </div>
    <?php if ($selected['source_url']): ?><a class="source-link" target="_blank" rel="noopener" href="<?= e($selected['source_url']) ?>"><i class="fa-solid fa-arrow-up-right-from-square"></i> مصدر المعلومات: بلدية نابلس</a><?php endif; ?>
  </div>
  <div class="panel">
    <span class="detail-label">خدمة المواطن</span><h2 style="margin:8px 0 15px;font-size:24px">طلب حجز جلسة</h2>
    <div class="availability-box">
      <h3><i class="fa-solid fa-chair"></i> المقاعد المتوفرة</h3>
      <form method="get" action="environmental.php#parkDetails" class="form-grid">
        <input type="hidden" name="park" value="<?= (int)$selected['id'] ?>">
        <div class="field"><label for="availability_date">تاريخ الزيارة</label><input id="availability_date" name="availability_date" type="date" dir="ltr" style="direction:ltr;text-align:left" min="<?= date('Y-m-d') ?>" value="<?= e($availabilityDate) ?>" required></div>
        <div class="field"><label for="availability_period">الفترة</label><select id="availability_period" name="availability_period" required><option value="صباحية" <?= $availabilityPeriod === 'صباحية' ? 'selected' : '' ?>>صباحية</option><option value="مسائية" <?= $availabilityPeriod === 'مسائية' ? 'selected' : '' ?>>مسائية</option></select></div>
        <div class="field full"><button class="btn btn-secondary" type="submit"><i class="fa-solid fa-magnifying-glass"></i> عرض المقاعد المتوفرة</button></div>
      </form>
      <div class="availability-summary">
        <div class="availability-pill">إجمالي المقاعد<strong><?= $totalSeats ?></strong></div>
        <div class="availability-pill">المحجوز<strong><?= $usedSeats ?></strong></div>
        <div class="availability-pill">المتبقي<strong class="<?= $availableSeats === 0 ? 'availability-full' : ($availableSeats <= 5 ? 'availability-low' : 'availability-ok') ?>"><?= $availableSeats ?></strong></div>
      </div>
      <div class="availability-bar"><span style="width:<?= $occupancyPercent ?>%"></span></div>
      <p class="note" style="margin-bottom:0"><?php if ($availableSeats === 0): ?><strong class="availability-full">ممتلئ — لا توجد مقاعد متوفرة لهذه الفترة.</strong><?php elseif ($availableSeats <= 5): ?><strong class="availability-low">المقاعد المتبقية قليلة.</strong><?php else: ?><strong class="availability-ok">توجد مقاعد متوفرة للحجز.</strong><?php endif; ?> نسبة الإشغال: <?= $occupancyPercent ?>%.</p>
    </div>

    <form method="post" action="environmental.php?park=<?= (int)$selected['id'] ?>&amp;availability_date=<?= e($availabilityDate) ?>&amp;availability_period=<?= rawurlencode($availabilityPeriod) ?>#parkDetails">
      <input type="hidden" name="park_id" value="<?= (int)$selected['id'] ?>">
      <div class="form-grid">
        <div class="field full"><label for="visitor_name">اسم المواطن</label><input id="visitor_name" name="visitor_name" required maxlength="150" value="<?= e($_POST['visitor_name'] ?? $userName) ?>"></div>
        <div class="field full"><label for="visitor_phone">رقم الهاتف</label><input id="visitor_phone" name="visitor_phone" type="tel" required maxlength="40"  value="<?= e($_POST['visitor_phone'] ?? '') ?>"></div>
        <input type="hidden" id="visit_date" name="visit_date" value="<?= e($availabilityDate) ?>"><input type="hidden" id="time_period" name="time_period" value="<?= e($availabilityPeriod) ?>">
        <div class="field"><label for="seating_type">نوع الجلسة المطلوبة</label><select id="seating_type" name="seating_type" required><option value="عائلية">عائلية</option><option value="عامة">عامة</option></select></div>
        <div class="field"><label for="people_count">عدد الأشخاص</label><input id="people_count" name="people_count" type="number" min="1" max="30" value="<?= e($_POST['people_count'] ?? '4') ?>" required></div>
        <div class="field"><label for="seats_count">عدد المقاعد المطلوبة</label><input id="seats_count" name="seats_count" type="number" min="1" max="20" value="<?= e($_POST['seats_count'] ?? '4') ?>" required></div>
        <div class="field full"><label for="notes">ملاحظات (اختياري)</label><textarea id="notes" name="notes" maxlength="500" placeholder="أي احتياجات أو ملاحظات إضافية..."><?= e($_POST['notes'] ?? '') ?></textarea></div>
        <div class="field full"><button class="btn btn-primary" type="submit" name="book_park" value="1"><i class="fa-solid fa-calendar-check"></i> إرسال طلب الحجز</button></div>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>
</div>
</main>
<script>
document.getElementById('parkSearch')?.addEventListener('input', function(){
 const q=this.value.trim().toLocaleLowerCase('ar');
 document.querySelectorAll('.park-card').forEach(card=>{card.style.display=card.dataset.search.includes(q)?'':'none';});
});
</script>
</body>
</html>
