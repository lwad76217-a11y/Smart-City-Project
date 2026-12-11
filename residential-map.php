<?php
session_start();

$user_id = $_SESSION["user_id"] ?? 0;
$user_name = $_SESSION["user_name"] ?? "الزائر";

$conn = new mysqli("localhost", "root", "", "smartcity");
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

/* -----------------------------
   بيانات الخريطة من قاعدة البيانات
----------------------------- */
$properties = [];
$result = $conn->query("SELECT id, title, location, type, status, price, image FROM properties ORDER BY id DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $properties[] = $row;
    }
}

$userRequests = [];
if ($user_id) {
    $stmt = $conn->prepare("
        SELECT id, service, description, status, created_at, notes
        FROM requests
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 8
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $r = $stmt->get_result();
    while ($row = $r->fetch_assoc()) {
        $userRequests[] = $row;
    }
    $stmt->close();
}

$openRequests = 0;
$completedRequests = 0;
if ($user_id) {
    $stmt = $conn->prepare("
        SELECT
            SUM(status IN ('جديد','قيد المعالجة')) AS open_count,
            SUM(status = 'مكتمل') AS completed_count
        FROM requests
        WHERE user_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $openRequests = (int)($r["open_count"] ?? 0);
    $completedRequests = (int)($r["completed_count"] ?? 0);
    $stmt->close();
}

$collection = [];
$result = $conn->query("
    SELECT area_name, collection_day, collection_time, waste_type
    FROM waste_collection
    WHERE status = 'نشطة'
    ORDER BY id ASC
    LIMIT 10
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $collection[] = $row;
    }
}

$recycling = [];
$result = $conn->query("
    SELECT name, location, accepted_materials, working_hours
    FROM recycling_centers
    WHERE status = 'مفتوح'
    ORDER BY id ASC
    LIMIT 10
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recycling[] = $row;
    }
}

/* -----------------------------
   نقاط خدمية تفاعلية
   ملاحظة: properties لا تحتوي إحداثيات،
   لذلك يتم توزيعها بصرياً حول مركز المنطقة.
----------------------------- */
$mapItems = [];

$propertyCoords = [
    [31.9048,35.1968], [31.9062,35.2025], [31.9006,35.2092],
    [31.9092,35.2070], [31.8978,35.1990], [31.8955,35.2120],
    [31.9120,35.1980], [31.9000,35.2170], [31.9075,35.2140],
    [31.8935,35.2050], [31.9140,35.2110], [31.9020,35.1935]
];

foreach ($properties as $i => $p) {
    $c = $propertyCoords[$i % count($propertyCoords)];
    $mapItems[] = [
        "type" => "property",
        "icon" => "🏠",
        "title" => $p["title"],
        "location" => $p["location"],
        "status" => $p["status"],
        "lat" => $c[0],
        "lng" => $c[1],
        "link" => "property-details.php?id=" . (int)$p["id"]
    ];
}

$services = [
    ["water","💧","مركز خدمات المياه","31.9012","35.2022","خدمات المياه والفواتير والبلاغات"],
    ["electricity","⚡","محطة الكهرباء الذكية","31.9070","35.1955","متابعة الطاقة وبلاغات الانقطاع"],
    ["waste","🗑️","نقطة النفايات الذكية","31.8970","35.2078","متابعة الجمع والنظافة"],
    ["maintenance","🔧","مركز الصيانة","31.9100","35.2130","استقبال ومعالجة طلبات الصيانة"],
    ["water","💧","محطة المياه الشمالية","31.9132","35.2030","خدمات المياه"],
    ["electricity","⚡","وحدة طاقة الحي","31.8948","35.1988","خدمات الكهرباء"],
    ["waste","♻️","نقطة إعادة التدوير","31.9040","35.2160","فرز وإعادة تدوير المواد"],
];

foreach ($services as $s) {
    $mapItems[] = [
        "type" => $s[0],
        "icon" => $s[1],
        "title" => $s[2],
        "location" => "المنطقة السكنية",
        "status" => "متاحة",
        "lat" => (float)$s[3],
        "lng" => (float)$s[4],
        "description" => $s[5]
    ];
}

foreach ($userRequests as $i => $req) {
    $alertCoords = [
        [31.9055,35.2105],
        [31.8985,35.2015],
        [31.9090,35.1985],
        [31.9008,35.2135],
        [31.9125,35.2075],
        [31.8960,35.2165],
        [31.9070,35.2175],
        [31.8938,35.2110]
    ];
    $c = $alertCoords[$i % count($alertCoords)];

    $mapItems[] = [
        "type" => "alert",
        "icon" => "🚨",
        "title" => "طلبك #" . (int)$req["id"],
        "location" => "داخل المنطقة السكنية",
        "status" => $req["status"],
        "lat" => $c[0],
        "lng" => $c[1],
        "description" => $req["service"] . " — " . $req["description"]
    ];
}

$totalMapItems = count($mapItems);
$activeAlerts = $openRequests;

if ($activeAlerts >= 5) {
    $cityStatus = "تحتاج متابعة";
    $cityStatusClass = "warning";
} else {
    $cityStatus = "مستقرة";
    $cityStatusClass = "good";
}

$activity = [];
foreach (array_slice($userRequests, 0, 5) as $req) {
    $activity[] = [
        "icon" => ($req["status"] === "مكتمل" ? "✓" : "•"),
        "title" => $req["service"],
        "status" => $req["status"],
        "date" => date("H:i", strtotime($req["created_at"]))
    ];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>خريطة المنطقة السكنية | المدينة الذكية</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
:root{
    --bg:#061018;
    --panel:rgba(7,24,35,.88);
    --panel2:rgba(10,31,44,.94);
    --cyan:#35d9ff;
    --blue:#258cff;
    --green:#2ee6a6;
    --yellow:#ffc857;
    --red:#ff5870;
    --purple:#a978ff;
    --text:#eefaff;
    --muted:#8faab7;
    --line:rgba(53,217,255,.18);
}
*{box-sizing:border-box;margin:0;padding:0;font-family:Tahoma,Arial,sans-serif}
body{background:
 radial-gradient(circle at 75% 5%,rgba(53,217,255,.10),transparent 25%),
 radial-gradient(circle at 20% 90%,rgba(39,111,255,.08),transparent 25%),
 var(--bg);color:var(--text);min-height:100vh;overflow-x:hidden}
a{text-decoration:none;color:inherit}

.sidebar{
 position:fixed;right: 0;
    left: auto;top:0;width:245px;height:100vh;
 background:linear-gradient(180deg,#07151f,#041018);
 border-right:1px solid var(--line);z-index:1000;
 padding:20px 12px;overflow-y:auto
}
.logo{text-align:center;padding:8px 0 20px;border-bottom:1px solid var(--line)}
.logo-icon{
 width:62px;height:62px;margin:auto;border-radius:20px;
 display:flex;align-items:center;justify-content:center;
 background:rgba(53,217,255,.08);border:1px solid rgba(53,217,255,.35);
 color:var(--cyan);font-size:28px;box-shadow:0 0 30px rgba(53,217,255,.12)
}
.logo h2{font-size:19px;margin-top:10px}.logo span{font-size:9px;letter-spacing:3px;color:var(--cyan)}
.menu{list-style:none;margin-top:16px}.menu a{
 display:flex;align-items:center;gap:12px;padding:12px 14px;margin:4px 0;
 border-radius:13px;color:#abc0ca;font-size:13px;transition:.25s
}
.menu a i{width:22px;text-align:center;color:var(--cyan)}
.menu a:hover,.menu a.active{
 background:linear-gradient(90deg,rgba(53,217,255,.16),rgba(53,217,255,.04));
 color:white;box-shadow:inset -3px 0 var(--cyan)
}

.main{margin-right:245px;min-height:100vh}
.topbar{
 height:78px;display:flex;align-items:center;justify-content:space-between;
 padding:0 28px;border-bottom:1px solid var(--line);
 background:rgba(3,15,23,.78);backdrop-filter:blur(15px);
 position:sticky;top:0;z-index:500
}
.page-title{display:flex;align-items:center;gap:13px}
.title-icon{
 width:45px;height:45px;border-radius:14px;background:rgba(53,217,255,.09);
 border:1px solid rgba(53,217,255,.3);display:flex;align-items:center;
 justify-content:center;color:var(--cyan);font-size:20px
}
.page-title h1{font-size:20px}.page-title p{font-size:10px;color:var(--muted);margin-top:4px}
.user-area{display:flex;align-items:center;gap:9px;color:#b9ccd5;font-size:12px}
.user-area i{font-size:22px;color:var(--cyan)}

.dashboard{padding:22px 28px 40px}

/* HERO */
.hero{
 min-height:190px;border-radius:24px;position:relative;overflow:hidden;
 border:1px solid rgba(53,217,255,.25);
 background:
 radial-gradient(circle at 78% 40%,rgba(53,217,255,.18),transparent 20%),
 linear-gradient(115deg,#081d29,#06131d 58%,#0a2531);
 box-shadow:0 20px 55px rgba(0,0,0,.25)
}
.hero:before{
 content:"";position:absolute;inset:0;
 background:
 linear-gradient(rgba(53,217,255,.035) 1px,transparent 1px),
 linear-gradient(90deg,rgba(53,217,255,.035) 1px,transparent 1px);
 background-size:35px 35px;mask-image:linear-gradient(90deg,#000,transparent)
}
.hero-content{position:relative;z-index:2;padding:30px 32px;max-width:680px}
.badge{
 display:inline-flex;align-items:center;gap:7px;padding:7px 11px;border-radius:30px;
 background:rgba(46,230,166,.08);border:1px solid rgba(46,230,166,.28);
 color:#7af0c5;font-size:10px
}
.badge .dot{width:7px;height:7px;border-radius:50%;background:var(--green);box-shadow:0 0 10px var(--green)}
.hero h2{font-size:31px;margin:15px 0 8px}.hero h2 span{color:var(--cyan);text-shadow:0 0 20px rgba(53,217,255,.35)}
.hero p{color:#a7bdc7;font-size:13px;line-height:1.9}
.hero-actions{display:flex;gap:9px;margin-top:18px;flex-wrap:wrap}
.hero-btn{
 border:1px solid rgba(53,217,255,.35);background:rgba(53,217,255,.07);
 color:white;border-radius:11px;padding:9px 13px;font-size:11px;cursor:pointer
}
.hero-btn.primary{background:linear-gradient(135deg,var(--cyan),var(--blue));color:#031018;border:0;font-weight:bold}
.hero-orbit{
 position:absolute;left:8%;top:15%;width:230px;height:150px;border:1px solid rgba(53,217,255,.13);
 border-radius:50%;transform:rotate(-18deg);box-shadow:0 0 50px rgba(53,217,255,.05)
}
.hero-orbit:after{
 content:"";position:absolute;width:9px;height:9px;border-radius:50%;background:var(--cyan);
 top:14px;right:40px;box-shadow:0 0 18px var(--cyan)
}

/* PULSE */
.pulse-row{display:grid;grid-template-columns:1.35fr repeat(4,1fr);gap:12px;margin:15px 0}
.pulse-card,.mini{
 background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:15px;
 min-height:91px;backdrop-filter:blur(12px)
}
.pulse-card{display:flex;align-items:center;gap:14px}
.pulse-ring{
 width:58px;height:58px;min-width:58px;border-radius:50%;
 display:flex;align-items:center;justify-content:center;
 background:conic-gradient(var(--green) 0 86%,rgba(255,255,255,.07) 86%);
 position:relative
}
.pulse-ring:after{content:"";position:absolute;inset:7px;border-radius:50%;background:#071923}
.pulse-ring b{position:relative;z-index:2;font-size:13px}
.pulse-info small,.mini small{color:var(--muted);font-size:10px}.pulse-info strong{display:block;font-size:14px;margin-top:5px}
.mini .mi{font-size:18px;margin-bottom:8px;color:var(--cyan)}.mini b{font-size:17px;display:block}.mini span{font-size:9px;color:var(--muted)}

/* TOOLBAR */
.toolbar{
 display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px;
 background:rgba(5,20,29,.65);border:1px solid var(--line);padding:9px;border-radius:15px
}
.filter{
 border:1px solid rgba(53,217,255,.18);background:transparent;color:#a9bec8;
 padding:8px 11px;border-radius:10px;cursor:pointer;font-size:10px;transition:.2s
}
.filter:hover,.filter.active{background:rgba(53,217,255,.12);color:white;border-color:var(--cyan)}
.search{
 margin-right:auto;display:flex;align-items:center;gap:8px;
 border:1px solid rgba(53,217,255,.2);background:#071923;border-radius:11px;padding:0 12px;width:230px
}
.search i{color:var(--cyan)}.search input{border:0;outline:0;background:transparent;color:white;padding:9px;width:100%;font-size:11px}

/* MAP AREA */
.map-layout{display:grid;grid-template-columns:285px minmax(0,1fr);gap:13px;direction:ltr}
/* وضع لوحات ذكاء الحي على يسار الخريطة مع إبقاء القائمة الرئيسية كما هي */
.map-shell{grid-column:2;grid-row:1}
.intel{grid-column:1;grid-row:1}
.map-shell{
 height:575px;border-radius:21px;overflow:hidden;position:relative;
 border:1px solid rgba(53,217,255,.25);box-shadow:0 20px 55px rgba(0,0,0,.28)
}
#map{height:100%;width:100%}
.map-overlay{
 position:absolute;z-index:500;top:13px;left:13px;right:13px;pointer-events:none;
 display:flex;justify-content:space-between;direction:rtl
}
.map-chip{
 pointer-events:auto;padding:9px 12px;border-radius:11px;
 background:rgba(5,19,28,.88);border:1px solid var(--line);backdrop-filter:blur(10px);
 font-size:10px
}
.map-chip i{color:var(--green);margin-left:5px}
.leaflet-control-zoom{border:0!important}.leaflet-control-zoom a{
 background:#071923!important;color:var(--cyan)!important;border:1px solid var(--line)!important
}

/* SIDE INTELLIGENCE */
.intel{direction:rtl;display:flex;flex-direction:column;gap:12px}
.panel{
 background:var(--panel);border:1px solid var(--line);border-radius:17px;padding:15px;
 backdrop-filter:blur(12px)
}
.panel-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:13px}
.panel-head h3{font-size:13px}.panel-head i{color:var(--cyan)}
.status-big{
 display:flex;align-items:center;gap:10px;padding:11px;border-radius:12px;
 background:rgba(46,230,166,.06);border:1px solid rgba(46,230,166,.16)
}
.status-big .green-dot{width:10px;height:10px;background:var(--green);border-radius:50%;box-shadow:0 0 13px var(--green)}
.status-big b{font-size:12px}.status-big span{display:block;color:#81a49a;font-size:9px;margin-top:3px}
.service-line{display:flex;align-items:center;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.05);font-size:10px}
.service-line:last-child{border:0}.service-line span{color:#a6bbc4}.service-line b{color:white}
.bar-mini{width:85px;height:5px;border-radius:5px;background:#102833;overflow:hidden}.bar-mini i{display:block;height:100%;background:var(--cyan);border-radius:5px}
.event{display:flex;gap:9px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.05)}
.event:last-child{border:0}.event-icon{width:28px;height:28px;border-radius:9px;background:rgba(53,217,255,.08);color:var(--cyan);display:flex;align-items:center;justify-content:center;font-size:11px}
.event strong{display:block;font-size:9px}.event small{color:var(--muted);font-size:8px;line-height:1.6}
.ai-box{
 background:linear-gradient(135deg,rgba(115,76,255,.12),rgba(53,217,255,.07));
 border-color:rgba(169,120,255,.25)
}
.ai-box p{font-size:10px;color:#b6c8d0;line-height:1.8}.ai-action{
 width:100%;margin-top:10px;border:0;border-radius:10px;padding:9px;
 background:linear-gradient(135deg,#8b68ff,#35d9ff);color:#061018;font-weight:bold;cursor:pointer;font-size:10px
}

/* AI MODAL */
.modal-bg{
 display:none;position:fixed;inset:0;background:rgba(0,0,0,.65);z-index:3000;
 align-items:center;justify-content:center;backdrop-filter:blur(5px)
}
.modal{
 width:min(520px,92%);background:#071923;border:1px solid var(--line);border-radius:20px;
 box-shadow:0 30px 80px rgba(0,0,0,.5);padding:20px
}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.close{background:transparent;border:0;color:#9eb4bd;font-size:20px;cursor:pointer}
.scan{display:grid;grid-template-columns:1fr 1fr;gap:9px}
.scan-item{padding:13px;border-radius:12px;background:#0a2532;border:1px solid rgba(53,217,255,.14);font-size:10px}
.scan-item i{color:var(--green);margin-left:5px}.result{
 margin-top:12px;padding:14px;border-radius:13px;background:rgba(46,230,166,.07);
 border:1px solid rgba(46,230,166,.18);font-size:11px;line-height:1.9
}

/* LEGEND */
.legend{
 position:absolute;right:15px;bottom:15px;z-index:500;direction:rtl;
 background:rgba(5,19,28,.9);border:1px solid var(--line);border-radius:13px;padding:11px
}
.legend h4{font-size:10px;margin-bottom:8px}.legend-row{display:flex;gap:7px;align-items:center;font-size:9px;color:#b4c6ce;margin:5px 0}
.legend-dot{width:9px;height:9px;border-radius:50%}

/* MAP POPUP */
.popup{min-width:210px;color:#dbeaf0;font-family:Tahoma,Arial,sans-serif}
.popup h4{margin:0 0 7px;font-size:13px;color:#06202b}.popup p{margin:4px 0;font-size:10px;color:#455963}.popup .pbtn{
 display:block;margin-top:9px;background:#0a9fd1;color:white;text-align:center;padding:7px;border-radius:8px;font-size:10px
}

@media(max-width:1100px){
 .pulse-row{grid-template-columns:repeat(4,1fr)}.pulse-card{grid-column:1/-1}
 .map-layout{grid-template-columns:1fr}.map-shell,.intel{grid-column:1;grid-row:auto}.intel{display:grid;grid-template-columns:1fr 1fr}.ai-box{grid-column:1/-1}
}
@media(max-width:760px){
 .sidebar{display:none}.main{margin-right:0}.dashboard{padding:14px}
 .topbar{padding:0 14px}.user-area{display:none}
 .hero h2{font-size:24px}.hero-content{padding:23px}
 .pulse-row{grid-template-columns:1fr 1fr}.pulse-card{grid-column:1/-1}
 .search{width:100%;margin-right:0}.toolbar{flex-direction:row}
 .map-shell{height:500px}.intel{grid-template-columns:1fr}
}

/* ===== القائمة الجانبية يمين - Mobile Fix ===== */
@media (max-width: 900px) {
    .sidebar {
        right: -290px !important;
        left: auto !important;
    }

    .sidebar.active {
        right: 0 !important;
        left: auto !important;
    }

    .main-content,
    .page-content,
    .content,
    .map-wrapper {
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
}

</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">
        <div class="logo-icon"><i class="fa-solid fa-city"></i></div>
        <h2>المدينة الذكية</h2>
        <span>SMART CITY</span>
    </div>

    <ul class="menu">
        <li><a href="index.php"><i class="fa-solid fa-house"></i>الرئيسية</a></li>
        <li><a href="residential.php"><i class="fa-solid fa-building"></i>المنطقة السكنية</a></li>
        <li><a href="healthcare.php"><i class="fa-solid fa-heart-pulse"></i>المنطقة الصحية</a></li>
        <li><a href="education.php"><i class="fa-solid fa-graduation-cap"></i>منطقة التعليم</a></li>
        <li><a href="transportation.php"><i class="fa-solid fa-car"></i>النقل والمرور</a></li>
        <li><a href="commercial.php"><i class="fa-solid fa-store"></i>المنطقة التجارية</a></li>
        <li><a href="environmental.php"><i class="fa-solid fa-leaf"></i>المنطقة البيئية</a></li>
        <li><a href="emergency.php"><i class="fa-solid fa-shield-halved"></i>الأمن والطوارئ</a></li>
        <li><a href="city-center.php"><i class="fa-solid fa-city"></i>مركز المدينة</a></li>
        <li><a href="residential-map.php" class="active"><i class="fa-solid fa-map-location-dot"></i>خريطة المنطقة</a></li>
        <li><a href="notifications.php"><i class="fa-solid fa-bell"></i>الإشعارات</a></li>
        <li><a href="profile.php"><i class="fa-solid fa-user"></i>الملف الشخصي</a></li>
        <li><a href="settings.php"><i class="fa-solid fa-gear"></i>الإعدادات</a></li>
        <?php if ($user_id): ?>
        <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i>تسجيل الخروج</a></li>
        <?php endif; ?>
    </ul>
</aside>

<main class="main">
<header class="topbar">
    <div class="page-title">
        <div class="title-icon"><i class="fa-solid fa-map-location-dot"></i></div>
        <div>
            <h1>خريطة المنطقة السكنية</h1>
            <p>SMART RESIDENTIAL CONTROL MAP</p>
        </div>
    </div>
    <div class="user-area">
        <i class="fa-solid fa-circle-user"></i>
        <span>مرحباً، <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
    </div>
</header>

<div class="dashboard">

<section class="hero">
    <div class="hero-orbit"></div>
    <div class="hero-content">
        <span class="badge"><span class="dot"></span> المنطقة تعمل ضمن الوضع الذكي</span>
        <h2>اكتشف <span>نبض منطقتك</span> من الخريطة</h2>
        <p>
            خريطة تفاعلية تجمع العقارات والخدمات والتنبيهات وطلباتك في واجهة واحدة،
            وتحوّل الخريطة من مجرد مواقع إلى مركز ذكي لفهم ما يحدث داخل المنطقة السكنية.
        </p>
        <div class="hero-actions">
            <button class="hero-btn primary" onclick="scanNeighborhood()"><i class="fa-solid fa-satellite-dish"></i> فحص ذكي للمنطقة</button>
            <button class="hero-btn" onclick="focusAlerts()"><i class="fa-solid fa-triangle-exclamation"></i> عرض التنبيهات</button>
            <button class="hero-btn" onclick="locateMe()"><i class="fa-solid fa-location-crosshairs"></i> موقعي</button>
        </div>
    </div>
</section>

<section class="pulse-row">
    <div class="pulse-card">
        <div class="pulse-ring"><b>86%</b></div>
        <div class="pulse-info">
            <small>مؤشر نبض المنطقة</small>
            <strong><?php echo htmlspecialchars($cityStatus); ?> — الخدمات تعمل بصورة طبيعية</strong>
        </div>
    </div>

    <div class="mini"><div class="mi">🏠</div><b><?php echo count($properties); ?></b><span>عقار متاح</span></div>
    <div class="mini"><div class="mi">💧</div><b>2</b><span>نقاط مياه</span></div>
    <div class="mini"><div class="mi">⚡</div><b>2</b><span>نقاط كهرباء</span></div>
    <div class="mini"><div class="mi">🚨</div><b><?php echo $activeAlerts; ?></b><span>طلبات تحتاج متابعة</span></div>
</section>

<div class="toolbar">
    <button class="filter active" data-filter="all">◈ الكل</button>
    <button class="filter" data-filter="property">🏠 العقارات</button>
    <button class="filter" data-filter="water">💧 المياه</button>
    <button class="filter" data-filter="electricity">⚡ الكهرباء</button>
    <button class="filter" data-filter="waste">🗑️ النفايات</button>
    <button class="filter" data-filter="maintenance">🔧 الصيانة</button>
    <button class="filter" data-filter="alert">🚨 تنبيهاتي</button>

    <div class="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input id="mapSearch" type="text" placeholder="ابحثي عن عقار أو خدمة...">
    </div>
</div>

<div class="map-layout">
    <section class="map-shell">
        <div id="map"></div>

        <div class="map-overlay">
            <div class="map-chip"><i class="fa-solid fa-circle"></i> مباشر</div>
            <div class="map-chip"><i class="fa-solid fa-location-dot"></i> المنطقة السكنية</div>
        </div>

        <div class="legend">
            <h4>دليل الخريطة</h4>
            <div class="legend-row"><span class="legend-dot" style="background:#35d9ff"></span> عقارات</div>
            <div class="legend-row"><span class="legend-dot" style="background:#28a9ff"></span> مياه</div>
            <div class="legend-row"><span class="legend-dot" style="background:#ffc857"></span> كهرباء</div>
            <div class="legend-row"><span class="legend-dot" style="background:#67e8a1"></span> نفايات</div>
            <div class="legend-row"><span class="legend-dot" style="background:#a17cff"></span> صيانة</div>
            <div class="legend-row"><span class="legend-dot" style="background:#ff5d73"></span> تنبيه</div>
        </div>
    </section>

    <aside class="intel">
        <div class="panel">
            <div class="panel-head"><h3>🧠 ذكاء الحي</h3><i class="fa-solid fa-microchip"></i></div>
            <div class="status-big">
                <span class="green-dot"></span>
                <div><b><?php echo htmlspecialchars($cityStatus); ?></b><span>لا توجد حالة حرجة حالياً</span></div>
            </div>
            <div class="service-line"><span>المياه</span><b>92%</b></div>
            <div class="service-line"><span>الكهرباء</span><b>96%</b></div>
            <div class="service-line"><span>النظافة</span><b>84%</b></div>
            <div class="service-line"><span>الصيانة</span><b><?php echo $openRequests; ?> طلب</b></div>
        </div>

        <div class="panel">
            <div class="panel-head"><h3>🕐 آخر أحداثك</h3><i class="fa-solid fa-timeline"></i></div>
            <?php if ($activity): ?>
                <?php foreach ($activity as $event): ?>
                <div class="event">
                    <div class="event-icon"><?php echo htmlspecialchars($event["icon"]); ?></div>
                    <div>
                        <strong><?php echo htmlspecialchars($event["title"]); ?></strong>
                        <small><?php echo htmlspecialchars($event["status"]); ?> · <?php echo htmlspecialchars($event["date"]); ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="event">
                    <div class="event-icon">✓</div>
                    <div><strong>لا توجد طلبات حديثة</strong><small>ستظهر نشاطاتك هنا تلقائياً</small></div>
                </div>
            <?php endif; ?>
        </div>

        <div class="panel ai-box">
            <div class="panel-head"><h3>🤖 المساعد الذكي</h3><i class="fa-solid fa-wand-magic-sparkles"></i></div>
            <p>
                أستطيع فحص حالة المنطقة، إبراز طلباتك على الخريطة،
                أو تشغيل محاكاة لحالة طوارئ.
            </p>
            <button class="ai-action" onclick="scanNeighborhood()">تشغيل التحليل الذكي</button>
        </div>

        <div class="panel">
            <div class="panel-head"><h3>📊 ملخص سريع</h3><i class="fa-solid fa-chart-simple"></i></div>
            <div class="service-line"><span>إجمالي النقاط</span><b><?php echo $totalMapItems; ?></b></div>
            <div class="service-line"><span>طلبات مكتملة</span><b><?php echo $completedRequests; ?></b></div>
            <div class="service-line"><span>طلبات مفتوحة</span><b><?php echo $openRequests; ?></b></div>
        </div>
    </aside>
</div>

</div>
</main>

<div class="modal-bg" id="scanModal">
    <div class="modal">
        <div class="modal-head">
            <div>
                <h3>🛰️ الفحص الذكي للمنطقة</h3>
                <small style="color:#8faab7">SMART NEIGHBORHOOD SCAN</small>
            </div>
            <button class="close" onclick="closeScan()"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="scan">
            <div class="scan-item"><i class="fa-solid fa-check"></i> فحص المياه</div>
            <div class="scan-item"><i class="fa-solid fa-check"></i> فحص الكهرباء</div>
            <div class="scan-item"><i class="fa-solid fa-check"></i> فحص النفايات</div>
            <div class="scan-item"><i class="fa-solid fa-check"></i> فحص الصيانة</div>
            <div class="scan-item"><i class="fa-solid fa-check"></i> تحليل الطلبات</div>
            <div class="scan-item"><i class="fa-solid fa-check"></i> تحليل التنبيهات</div>
        </div>

        <div class="result">
            <strong>النتيجة:</strong><br>
            المنطقة مستقرة حالياً. تم ربط الخريطة ببيانات العقارات والطلبات الخاصة بالمواطن الحالي.
            <?php if ($activeAlerts > 0): ?>
                يوجد <b><?php echo $activeAlerts; ?></b> طلب يحتاج إلى متابعة.
            <?php else: ?>
                لا توجد طلبات مفتوحة تحتاج إلى متابعة.
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const items = <?php echo json_encode($mapItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const center = [31.9038,35.2034];

const map = L.map("map", {zoomControl:true}).setView(center, 14);

L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom:19,
    attribution:"&copy; OpenStreetMap"
}).addTo(map);

const colors = {
    property:"#35d9ff",
    water:"#28a9ff",
    electricity:"#ffc857",
    waste:"#67e8a1",
    maintenance:"#a17cff",
    alert:"#ff5d73"
};

let markers = [];
let currentFilter = "all";

function iconFor(item){
    const color = colors[item.type] || "#35d9ff";
    return L.divIcon({
        className:"smart-map-marker",
        html:`
        <div style="
            width:42px;height:42px;border-radius:50%;
            display:flex;align-items:center;justify-content:center;
            background:${color};border:3px solid rgba(255,255,255,.9);
            box-shadow:0 0 0 5px ${color}25,0 0 22px ${color}99;
            font-size:19px;position:relative;">
            ${item.icon}
        </div>`,
        iconSize:[42,42],
        iconAnchor:[21,21],
        popupAnchor:[0,-21]
    });
}

function popupFor(item){
    let button = "";
    if(item.link){
        button = `<a class="pbtn" href="${item.link}">عرض تفاصيل العقار</a>`;
    }
    return `
        <div class="popup">
            <h4>${escapeHtml(item.icon)} ${escapeHtml(item.title)}</h4>
            <p><b>الموقع:</b> ${escapeHtml(item.location)}</p>
            <p><b>الحالة:</b> ${escapeHtml(item.status)}</p>
            ${item.description ? `<p>${escapeHtml(item.description)}</p>` : ""}
            ${button}
        </div>`;
}

function escapeHtml(v){
    return String(v ?? "").replace(/[&<>"']/g, c => ({
        "&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"
    }[c]));
}

function renderMarkers(){
    markers.forEach(m => map.removeLayer(m.marker));
    markers = [];

    const q = document.getElementById("mapSearch").value.trim().toLowerCase();

    items.forEach(item => {
        const matchesFilter = currentFilter === "all" || item.type === currentFilter;
        const hay = `${item.title} ${item.location} ${item.description || ""}`.toLowerCase();
        const matchesSearch = !q || hay.includes(q);

        if(!matchesFilter || !matchesSearch) return;

        const marker = L.marker([item.lat,item.lng], {icon:iconFor(item)})
            .addTo(map)
            .bindPopup(popupFor(item));

        marker.on("click", () => {
            map.flyTo([item.lat,item.lng], 16, {duration:.7});
        });

        markers.push({marker,item});
    });
}

renderMarkers();

document.querySelectorAll(".filter").forEach(btn => {
    btn.addEventListener("click", () => {
        document.querySelectorAll(".filter").forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
        currentFilter = btn.dataset.filter;
        renderMarkers();
    });
});

document.getElementById("mapSearch").addEventListener("input", renderMarkers);

function focusAlerts(){
    currentFilter = "alert";
    document.querySelectorAll(".filter").forEach(b => b.classList.toggle("active", b.dataset.filter === "alert"));
    renderMarkers();

    const alertItems = items.filter(i => i.type === "alert");
    if(alertItems.length){
        map.flyTo([alertItems[0].lat, alertItems[0].lng], 15, {duration:1});
        setTimeout(() => {
            const found = markers.find(x => x.item.type === "alert");
            if(found) found.marker.openPopup();
        }, 700);
    }
}

function locateMe(){
    if(!navigator.geolocation){
        alert("المتصفح لا يدعم تحديد الموقع.");
        return;
    }

    navigator.geolocation.getCurrentPosition(
        pos => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;

            map.flyTo([lat,lng], 16, {duration:1});

            L.circle([lat,lng], {
                radius:80,
                color:"#35d9ff",
                fillColor:"#35d9ff",
                fillOpacity:.12,
                weight:2
            }).addTo(map).bindPopup("📍 موقعك الحالي").openPopup();
        },
        () => alert("لم يتم السماح بالوصول إلى الموقع.")
    );
}

function scanNeighborhood(){
    document.getElementById("scanModal").style.display = "flex";
}
function closeScan(){
    document.getElementById("scanModal").style.display = "none";
}
document.getElementById("scanModal").addEventListener("click", e => {
    if(e.target.id === "scanModal") closeScan();
});
</script>

</body>
</html>
