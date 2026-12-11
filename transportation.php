<?php
session_start();
function e($value){return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');}
$userName=$_SESSION['user_name'] ?? $_SESSION['name'] ?? 'زائر';
$userRole=$_SESSION['role'] ?? (!empty($_SESSION['user_id']) ? 'مواطن' : 'زائر');
$services=[
 'buses'=>['الباصات والمواصلات العامة','استكشفي اتجاهات النقل العام ومحطات المواصلات المتاحة.','fa-bus','buses.jpg','transport-buses.php'],
 'taxis'=>['التكاسي وخطوط السرفيس','ابحثي عن مواقف التكاسي وخيارات التنقل بين المدن.','fa-taxi','taxis.jpg','transport-taxis.php'],
 'routes'=>['الازدحام والطرق البديلة','أدخلي نقطة الانطلاق والوجهة لعرض المسارات المتاحة والمسافة ووقت القيادة التقديري.','fa-route','alternative-routes.jpg','transport-routes.php'],
 'checkpoints'=>['الحواجز والإغلاقات','افتحي مصادر خارجية لمتابعة ما يُنشر عن الحواجز وإغلاقات الطرق.','fa-road-barrier','checkpoints.jpg','transport-checkpoints.php'],
 'roadside'=>['المساعدة على الطريق','للوصول إلى خدمات الأمن والطوارئ عند وقوع حادث أو تعطل مركبة.','fa-truck-medical','helpp.jpg','emergency.php'],
 'report'=>['الإبلاغ عن مشكلة مرورية','واجهة مخصصة للتعرّف على طريقة الإبلاغ عن حادث أو ازدحام أو خطر على الطريق.','fa-triangle-exclamation','proplem.jpg','transport-report.php'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>النقل والمرور | المدينة الذكية</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/residential.css">
<style>
/* نفس تخطيط وألوان منطقة التعليم */
body{background:#091323;color:#f4f8ff}
.sidebar{position:fixed!important;top:0!important;right:0!important;left:auto!important;width:250px!important;height:100vh!important;z-index:1000!important}
.main-content{margin-right:250px!important;margin-left:75px!important;width:calc(100% - 325px)!important;max-width:none!important;box-sizing:border-box!important}
.page-layout{display:block!important;width:100%!important;max-width:none!important;box-sizing:border-box!important}
.center-column{width:100%!important;max-width:none!important;margin:0!important;min-width:0!important}
.right-column{display:none!important}
.transport-wrap{padding:0 0 35px;width:100%;box-sizing:border-box}
/* صندوق تعريفي علوي بدل الصورة */
.transport-intro{position:relative;display:flex;align-items:center;gap:22px;min-height:190px;margin:10px 0 24px;padding:28px 32px;overflow:hidden;box-sizing:border-box;border-radius:18px;border:1px solid rgba(53,217,255,.62);background:linear-gradient(115deg,rgba(3,22,42,.98),rgba(7,49,77,.96) 58%,rgba(5,29,51,.98));box-shadow:0 10px 28px rgba(0,0,0,.24)}
.transport-intro:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent 45%,rgba(53,217,255,.07));pointer-events:none}
.transport-intro-icon{flex:0 0 82px;width:82px;height:82px;display:flex;align-items:center;justify-content:center;border-radius:22px;background:rgba(53,217,255,.13);border:1px solid rgba(53,217,255,.35);color:#35d9ff;font-size:38px;box-shadow:0 0 28px rgba(53,217,255,.08)}
.transport-intro-content{position:relative;z-index:1;min-width:0}
.transport-intro h1{margin:0 0 10px;color:#f4fbff;font-size:30px;font-weight:900;line-height:1.4}
.transport-intro p{margin:0;max-width:850px;color:#c2d9e9;font-size:16px;line-height:1.9}
.transport-intro-tag{display:inline-flex;align-items:center;gap:8px;margin-top:13px;padding:6px 12px;border:1px solid rgba(53,217,255,.25);border-radius:30px;background:rgba(53,217,255,.08);color:#8ceaff;font-size:13px;font-weight:700}
.transport-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 18px}
.transport-heading h2{margin:0;color:#f4fbff;font-size:25px;font-weight:800;line-height:1.5}
.transport-heading h2:before{content:"";display:inline-block;width:5px;height:29px;background:#35d9ff;border-radius:4px;margin-left:11px;vertical-align:middle}
.transport-heading p{display:none}
.services-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:12px!important;width:100%!important;direction:rtl!important;align-items:stretch!important;box-sizing:border-box!important}
.service-card{width:100%!important;height:auto!important;min-height:0!important;aspect-ratio:1.62/1!important;display:flex!important;flex-direction:column!important;position:relative!important;overflow:hidden!important;border-radius:11px!important;box-sizing:border-box!important;background:linear-gradient(160deg,#06213b,#03162a)!important;border:1px solid rgba(0,190,255,.72)!important;box-shadow:0 8px 22px rgba(0,0,0,.24)!important;text-decoration:none!important;color:inherit!important;transition:transform .25s,box-shadow .25s!important}
.service-card:hover{transform:translateY(-5px)!important;border-color:#35d9ff!important;box-shadow:0 12px 28px rgba(0,174,255,.18)!important}
.service-image{display:block!important;width:100%!important;height:72%!important;min-height:0!important;flex:0 0 72%!important;overflow:hidden!important;background:#061a30!important;padding:0!important;margin:0!important}
.service-image img{display:block!important;width:100%!important;height:100%!important;object-fit:cover!important;object-position:center!important;transition:transform .3s}
.service-card:hover .service-image img{transform:scale(1.04)}
.service-info{flex:1 1 auto!important;min-height:0!important;overflow:hidden!important;padding:9px 12px 28px!important;box-sizing:border-box!important;text-align:right!important;background:linear-gradient(180deg,#06213b,#03162a)!important}
.service-info h3{font-size:19px!important;line-height:1.5!important;color:#f4fbff!important;font-weight:800!important;margin:0!important}
.service-info p{display:none!important}
.service-arrow{position:absolute!important;left:9px!important;bottom:8px!important;width:25px!important;height:25px!important;display:flex!important;align-items:center!important;justify-content:center!important;border-radius:50%!important;background:#35d9ff!important;color:#03223b!important;font-size:12px}
.no-results{display:none;color:#b8cfe0;text-align:center;padding:18px}
.topbar{margin-bottom:18px}
@media(max-width:1050px){.sidebar{width:220px!important}.main-content{margin-right:220px!important;margin-left:35px!important;width:calc(100% - 255px)!important}.services-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:700px){.sidebar{position:relative!important;width:100%!important;height:auto!important;right:auto!important;left:auto!important}.main-content{margin:0!important;width:100%!important}.transport-intro{min-height:0;padding:22px 18px;gap:14px}.transport-intro-icon{flex-basis:58px;width:58px;height:58px;font-size:27px;border-radius:16px}.transport-intro h1{font-size:23px}.transport-intro p{font-size:14px}.services-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}.service-info h3{font-size:16px!important}.transport-heading h2{font-size:23px}}
@media(max-width:420px){.services-grid{grid-template-columns:1fr!important}.service-info h3{font-size:18px!important}}

/* تكبير أسماء صناديق خدمات النقل والمرور بوضوح */
.services-grid .service-card{aspect-ratio:1.42 / 1!important;}
.services-grid .service-card .service-image{height:65%!important;flex:0 0 65%!important;}
.services-grid .service-card .service-info{display:flex!important;align-items:flex-start!important;justify-content:center!important;padding:8px 12px 30px!important;min-height:0!important;overflow:visible!important;text-align:right!important;}
.services-grid .service-card .service-info h3{font-size:23px!important;line-height:1.45!important;font-weight:900!important;letter-spacing:0!important;color:#f7fcff!important;margin:0!important;width:100%!important;text-align:right!important;overflow-wrap:anywhere!important;text-shadow:0 1px 4px rgba(0,0,0,.25)!important;}
@media(max-width:1050px){.services-grid .service-card .service-info h3{font-size:21px!important;}}
@media(max-width:700px){.services-grid .service-card{aspect-ratio:1.3 / 1!important;}.services-grid .service-card .service-image{height:62%!important;flex-basis:62%!important;}.services-grid .service-card .service-info h3{font-size:19px!important;}}
@media(max-width:420px){.services-grid .service-card .service-info h3{font-size:20px!important;}}

</style>
</head>
<body>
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

        <a href="transportation.php" class="active">
            <i class="fa-solid fa-car"></i>
            <span>النقل والمرور</span>
        </a>

        <a href="commercial.php">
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
<main class="main-content">
<header class="topbar">
<div class="search-box"><input type="text" id="transportSearch" placeholder="ابحث عن خدمة نقل..." autocomplete="off"><i class="fa-solid fa-magnifying-glass"></i></div>
<div class="top-actions"><div class="top-notification"><i class="fa-regular fa-bell"></i><span>3</span></div><div class="language"><i class="fa-solid fa-globe"></i><span>AR</span></div><div class="user-info"><div><strong><?= e($userName) ?></strong><small><?= e($userRole) ?></small></div><div class="user-avatar"><i class="fa-solid fa-user"></i></div></div></div>
</header>
<div class="transport-wrap">
<section class="transport-intro" aria-label="نبذة عن منطقة النقل والمرور">
    <div class="transport-intro-icon"><i class="fa-solid fa-route"></i></div>
    <div class="transport-intro-content">
        <h1>منطقة النقل والمرور</h1>
        <p>تنقّل أسهل وطرق أكثر أمانًا في المدينة الذكية. استكشف خدمات المواصلات العامة والتكاسي، وتعرّف على المسارات البديلة ومعلومات الطرق، واطلب المساعدة أو أبلغ عن مشكلة مرورية عند الحاجة.</p>
        <span class="transport-intro-tag"><i class="fa-solid fa-road"></i> رحلتك تبدأ من هنا</span>
    </div>
</section>
<div class="transport-heading"><div><h2>خدمات النقل والمرور</h2></div></div>
<section class="services-grid" id="transportServices">

<a class="service-card" href="transport-buses.php" data-search="الباصات والمواصلات العامة استكشفي اتجاهات النقل العام ومحطات المواصلات المتاحة."><div class="service-image"><img src="images/buses.jpg" alt="الباصات والمواصلات العامة" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>الباصات والمواصلات العامة</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
<a class="service-card" href="transport-taxis.php" data-search="التكاسي وخطوط السرفيس ابحثي عن مواقف التكاسي وخيارات التنقل بين المدن."><div class="service-image"><img src="images/taxis.jpg" alt="التكاسي وخطوط السرفيس" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>التكاسي وخطوط السرفيس</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
<a class="service-card" href="https://www.google.com/maps/dir/?api=1" target="_blank" rel="noopener noreferrer" data-search="الازدحام والطرق البديلة أدخلي نقطة الانطلاق والوجهة لعرض المسارات المتاحة والمسافة ووقت القيادة التقديري."><div class="service-image"><img src="images/alternative-routes.jpg" alt="الازدحام والطرق البديلة" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>الازدحام والطرق البديلة</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
<a class="service-card" href="https://www.aweenrayeh.com/" target="_blank" rel="noopener noreferrer" data-search="الحواجز والإغلاقات افتحي مصادر خارجية لمتابعة ما يُنشر عن الحواجز وإغلاقات الطرق."><div class="service-image"><img src="images/checkpoints.jpg" alt="الحواجز والإغلاقات" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>الحواجز والإغلاقات</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
<a class="service-card" href="emergency.php" data-search="المساعدة على الطريق للوصول إلى خدمات الأمن والطوارئ عند وقوع حادث أو تعطل مركبة."><div class="service-image"><img src="images/helpp.jpg" alt="المساعدة على الطريق" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>المساعدة على الطريق</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
<a class="service-card" href="transport-report.php" data-search="الإبلاغ عن مشكلة مرورية واجهة مخصصة للتعرّف على طريقة الإبلاغ عن حادث أو ازدحام أو خطر على الطريق."><div class="service-image"><img src="images/proplem.jpg" alt="الإبلاغ عن مشكلة مرورية" onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"></div><div class="service-info"><h3>الإبلاغ عن مشكلة مرورية</h3></div><div class="service-arrow"><i class="fa-solid fa-arrow-left"></i></div></a>
</section>
<p id="noTransportResults" class="no-results">لا توجد خدمات مطابقة لبحثك.</p>
</div></main>
<script>
const search=document.getElementById('transportSearch');
const cards=[...document.querySelectorAll('#transportServices .service-card')];
const empty=document.getElementById('noTransportResults');
search.addEventListener('input',()=>{const q=search.value.trim().toLocaleLowerCase('ar');let n=0;cards.forEach(c=>{const ok=(c.dataset.search||'').toLocaleLowerCase('ar').includes(q);c.style.display=ok?'':'none';if(ok)n++});empty.style.display=n?'none':'block'});
</script>
</body>
</html>
