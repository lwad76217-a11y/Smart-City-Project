<?php
session_start();

/* =========================================
   بيانات المستخدم - بدون قاعدة بيانات
========================================= */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$userName = "مواطن";
$userRole = "زائر";

/* =========================================
   الأقسام التعليمية
========================================= */

$sections = [
    "banks" => [
        "البنوك والصرافات",
        "استعرض البنوك والصرافات ومعلومات التواصل.",
        "fa-building-columns",
        "https://images.unsplash.com/photo-1601597111158-2fceff292cdc?auto=format&fit=crop&w=900&q=80"
    ],
    "restaurants" => [
        "المطاعم والمقاهي",
        "تعرّف على المطاعم والمقاهي في المدينة.",
        "fa-mug-hot",
        "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=900&q=80"
    ],
    "government" => [
        "البلديات والمؤسسات",
        "معلومات عن المؤسسات والدوائر الحكومية.",
        "fa-landmark",
        "https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=900&q=80"
    ],
    "worship" => [
        "دور العبادة",
        "تعرّف على المساجد والكنائس ومواقعها.",
        "fa-mosque",
        "https://images.unsplash.com/photo-1548013146-72479768bada?auto=format&fit=crop&w=900&q=80"
    ],
    "landmarks" => [
        "المعالم والساحات",
        "اكتشف المعالم والساحات العامة في المدينة.",
        "fa-monument",
        "https://images.unsplash.com/photo-1519608487953-e999c86e7455?auto=format&fit=crop&w=900&q=80"
    ],
    "parking" => [
        "مواقف السيارات",
        "استعرض معلومات مواقف السيارات القريبة.",
        "fa-square-parking",
        "https://images.unsplash.com/photo-1590674899484-d5640e854abe?auto=format&fit=crop&w=900&q=80"
    ]
];

/* =========================================
   القسم المختار
========================================= */

$activeSection = $_GET["section"] ?? "";

if (!array_key_exists($activeSection, $sections)) {
    $activeSection = "";
}

/* =========================================
   بيانات الأقسام التوضيحية
   بدون قاعدة بيانات
========================================= */

$cityCenterData = [
    "banks" => [
        ["بنك فلسطين - فرع نابلس", "نابلس، وسط البلد", "هاتف: 09 2390428", "https://www.bankofpalestine.com/ar/contact-us"],
        ["بنك فلسطين - فرع رفيديا", "نابلس، منطقة رفيديا", "هاتف: 09 2394040", "https://www.bankofpalestine.com/ar/contact-us"],
        ["بنك القاهرة عمّان - فرع نابلس", "نابلس، الدوار الرئيسي / دوار الحسين", "هاتف: 09 2393001", "https://www.cab.ps/ar/اتصل-بنا/"],
        ["البنك الأهلي الأردني - فرع نابلس", "نابلس، شارع المركز التجاري، عمارة العالول", "هاتف: +970 2 2948861", "https://www.ahli.com.ps/ar/Article/44/الفروع-وأجهزة-الصراف-الآلي"],
        ["البنك الأهلي الأردني - فرع شارع حيفا", "نابلس، شارع حيفا، مجمع العدل، بجانب محكمة بداية وصلح نابلس", "هاتف: +970 2 2948871", "https://www.ahli.com.ps/ar/Article/44/الفروع-وأجهزة-الصراف-الآلي"],
        ["بنك الإسكان - فرع نابلس", "نابلس، عمارة الحواري، دوار الحسين", "هاتف: 0097092393900", "https://hbtf.ps/en/branches?country=Pl"],
        ["البنك الإسلامي الفلسطيني - فرع نابلس", "نابلس", "هاتف: 09 2385232", "https://info.wafa.ps/Pages/Details/34245"]
    ],
    "restaurants" => [
        ["مطاعم ومقاهي وسط البلد", "نابلس، وسط البلد", "تعرّف على خيارات الطعام والمشروبات في المنطقة." , ""],
        ["مطاعم ومقاهي رفيديا", "نابلس، منطقة رفيديا", "تتوفر خيارات متعددة؛ يُرجى التحقق من العنوان وساعات العمل قبل الزيارة.", ""]
    ],
    "government" => [
        ["بلدية نابلس", "نابلس، وسط المدينة", "للمعلومات والخدمات، راجع الموقع الرسمي.", "https://www.nablus.org/"],
        ["مؤسسات ودوائر حكومية", "حسب المؤسسة", "تختلف العناوين وأرقام التواصل حسب الدائرة؛ يرجى التحقق من الجهة الرسمية.", ""]
    ],
    "worship" => [
        ["المساجد والكنائس", "مناطق مختلفة في نابلس", "تحقق من الموقع الأقرب وساعات الزيارة محليًا.", ""]
    ],
    "landmarks" => [
        ["البلدة القديمة في نابلس", "نابلس، البلدة القديمة", "منطقة تاريخية تضم أسواقًا ومعالم تراثية.", ""],
        ["الساحات العامة", "مناطق مختلفة في المدينة", "تحقق من الموقع الدقيق قبل الزيارة.", ""]
    ],
    "parking" => [
        ["مواقف السيارات العامة", "مناطق مختلفة في نابلس", "تأكد من توفر الموقف والرسوم عند الوصول.", ""]
    ]
];

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>مركز المدينة | Smart City</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link rel="stylesheet" href="css/residential.css">

    <style>

        /* =========================================
           الحفاظ على تصميم المنطقة السكنية
        ========================================= */

        /* القائمة الرئيسية على اليمين، مع فراغ يسار المحتوى */
        .sidebar {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            left: auto !important;
            width: 250px !important;
            height: 100vh !important;
            z-index: 1000 !important;
        }

        .main-content {
            margin-right: 250px !important;
            margin-left: 75px !important;
            width: calc(100% - 325px) !important;
            box-sizing: border-box !important;
        }

        /* إخفاء العمود الإضافي بالكامل: مركز المدينة، الوصول السريع، والبطاقة السفلية */
        .right-column {
            display: none !important;
        }

        /* بطاقات تعليم أصغر، والصورة تملأ مساحة الصورة فقط */
        #educationServices.services-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 12px !important;
        }

        #educationServices .service-card {
            min-height: 100px !important;
            height: 100px !important;
        }

        #educationServices .service-image {
            height: 82px !important;
            min-height: 82px !important;
            flex: 0 0 82px !important;
        }

        #educationServices .service-info {
            padding: 8px 10px 30px !important;
        }

        #educationServices .service-info h3 {
            font-size: 14px !important;
            margin-bottom: 4px !important;
        }

        #educationServices .service-info p {
            font-size: 11px !important;
            line-height: 1.5 !important;
        }

        @media(max-width:1050px) {
            .sidebar { width: 220px !important; }
            .main-content {
                margin-right: 220px !important;
                margin-left: 35px !important;
                width: calc(100% - 255px) !important;
            }
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media(max-width:700px) {
            .sidebar {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
                right: auto !important;
                left: auto !important;
            }
            .main-content {
                margin: 0 !important;
                width: 100% !important;
            }
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        /* =========================================
           بطاقات الخدمات التعليمية
        ========================================= */

        #educationServices.services-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 18px !important;
            direction: rtl !important;
            align-items: stretch !important;
        }

        #educationServices .service-card {
            grid-area: auto !important;
            display: flex !important;
            flex-direction: column !important;
            position: relative !important;
            min-width: 0 !important;
            min-height: 225px !important;
            overflow: hidden !important;

            background: linear-gradient(
                160deg,
                #06213b 0%,
                #03162a 100%
            ) !important;

            border: 1px solid rgba(0, 190, 255, .72) !important;
            border-radius: 17px !important;

            box-shadow: 0 8px 22px rgba(0, 0, 0, .24) !important;

            text-decoration: none !important;
            cursor: pointer !important;

            transition:
                transform .25s ease,
                box-shadow .25s ease !important;

            color: inherit;
        }

        #educationServices .service-card:hover {
            transform: translateY(-5px) !important;
            border-color: #35d9ff !important;

            box-shadow: 0 12px 28px rgba(
                0,
                174,
                255,
                .18
            ) !important;
        }

        #educationServices .service-image {
            width: 100% !important;
            height: 165px !important;
            min-height: 165px !important;
            flex: 0 0 165px !important;
            overflow: hidden !important;
            background: #061a30 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        #educationServices .service-image img {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
        }

        #educationServices .service-info {
            flex: 1;
            padding: 12px 14px 40px !important;
            text-align: right !important;

            background: linear-gradient(
                180deg,
                #06213b,
                #03162a
            ) !important;
        }

        #educationServices .service-info h3 {
            color: #f4fbff !important;
            font-size: 16px !important;
            font-weight: 800 !important;
            margin: 0 0 8px !important;
        }

        #educationServices .service-info p {
            color: #a9c5dc !important;
            font-size: 12px !important;
            line-height: 1.7 !important;
            margin: 0 !important;
        }

        #educationServices .service-arrow {
            position: absolute !important;
            left: 12px !important;
            bottom: 11px !important;

            width: 30px !important;
            height: 30px !important;

            display: flex !important;
            align-items: center !important;
            justify-content: center !important;

            border-radius: 50% !important;
            background: #35d9ff !important;
            color: #03223b !important;
        }

        /* =========================================
           لوحة تفاصيل القسم
        ========================================= */


        /* دليل المدارس الرسمي */
        .official-schools-panel {
            margin: 22px 0;
            padding: 30px 24px;
            text-align: center;
            background: linear-gradient(145deg, #06213b 0%, #03162a 100%);
            border: 1px solid rgba(53, 217, 255, .55);
            border-radius: 20px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, .22);
        }
        .official-schools-icon {
            width: 76px;
            height: 76px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 22px;
            color: #03223b;
            background: #35d9ff;
            font-size: 32px;
            box-shadow: 0 0 25px rgba(53, 217, 255, .18);
        }
        .official-schools-panel h3 {
            color: #f4fbff;
            font-size: 25px;
            margin: 0 0 12px;
        }
        .official-schools-panel > p {
            max-width: 720px;
            margin: 0 auto 22px;
            color: #b8cfe0;
            line-height: 1.9;
        }
        .official-schools-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .official-schools-actions .primary-btn,
        .official-schools-actions .secondary-btn {
            min-height: 46px;
            justify-content: center;
            box-sizing: border-box;
        }
        .official-schools-note {
            margin-top: 22px;
            padding: 12px 14px;
            border-radius: 10px;
            color: #b8d8e9;
            background: rgba(53, 217, 255, .07);
            border: 1px solid rgba(53, 217, 255, .18);
            font-size: 13px;
            line-height: 1.8;
        }
        .official-schools-note i {
            color: #35d9ff;
            margin-left: 6px;
        }

        .education-panel {
            margin: 22px 0;
            padding: 22px;

            background: linear-gradient(
                160deg,
                #06213b,
                #03162a
            );

            border: 1px solid rgba(53, 217, 255, .5);
            border-radius: 18px;

            color: #eaf7ff;

            box-shadow: 0 8px 24px rgba(0, 0, 0, .2);
        }

        .education-panel h2,
        .education-panel h3 {
            color: #f4fbff;
            margin-top: 0;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .back-btn,
        .primary-btn,
        .detail-btn {
            border: 0;
            border-radius: 10px;
            padding: 10px 15px;

            background: #35d9ff;
            color: #03223b;

            font-weight: 800;
            cursor: pointer;
            text-decoration: none;

            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .secondary-btn {
            border: 1px solid #35d9ff;
            border-radius: 10px;
            padding: 9px 13px;
            color: #bcefff;
            background: transparent;
            cursor: pointer;
        }

        /* =========================================
           البحث
        ========================================= */

        .school-tools {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin: 14px 0 20px;
        }

        .school-tools input {
            flex: 1;
            min-width: 210px;
        }

        .school-tools input,
        .form-grid input,
        .form-grid select,
        .form-grid textarea {
            width: 100%;
            padding: 11px 12px;

            border: 1px solid rgba(53, 217, 255, .35);
            border-radius: 9px;

            background: #061a30;
            color: #f4fbff;

            box-sizing: border-box;
        }

        /* =========================================
           بطاقات المدارس والمعلومات
        ========================================= */

        .school-grid,
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .school-card,
        .info-card {
            background: rgba(255, 255, 255, .035);
            border: 1px solid rgba(53, 217, 255, .2);
            border-radius: 13px;
            padding: 16px;
            min-width: 0;
        }

        .school-card h3,
        .info-card h3 {
            font-size: 17px;
            margin: 0 0 10px;
        }

        .school-card p,
        .info-card p {
            color: #b8cfe0;
            line-height: 1.8;
            margin: 6px 0;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .school-source-label { color: #8eb4ce !important; font-size: 12px !important; }
        .school-card .detail-btn { margin-top: 8px; font-size: 12px; }
        .school-card[style*="display: none"] { display: none !important; }

        .school-badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 20px;
            background: rgba(53, 217, 255, .12);
            color: #8ceaff;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .empty-note {
            color: #b8cfe0;
            padding: 20px;
            text-align: center;
        }

        /* =========================================
           عند فتح قسم محدد
        ========================================= */

        .focused-education-page .center-column > .residential-hero,
        .focused-education-page .center-column > .section-heading,
        .focused-education-page .right-column {
            display: none !important;
        }

        .focused-education-page .page-layout,
        .focused-education-page {
            display: block !important;
        }

        .focused-education-page .center-column {
            width: 100% !important;
            max-width: none !important;
        }

        .focused-education-page .education-panel {
            margin-top: 10px !important;
        }

        /* =========================================
           تجاوب الشاشات
        ========================================= */

        @media(max-width:1050px) {
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }

        @media(max-width:600px) {
            #educationServices.services-grid,
            .school-grid,
            .info-grid,
            .form-grid {
                grid-template-columns: 1fr !important;
            }

            .form-grid .full {
                grid-column: auto;
            }
        }

    

        /* إصلاح نهائي لتخطيط منطقة التعليم فقط */
        .main-content {
            margin-right: 250px !important;
            margin-left: 75px !important;
            width: calc(100% - 325px) !important;
            max-width: none !important;
            box-sizing: border-box !important;
        }

        /* عند إخفاء العمود الجانبي، اجعلي المحتوى يستخدم العرض المتاح كله */
        .page-layout {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            box-sizing: border-box !important;
        }
        .page-layout > .center-column {
            width: 100% !important;
            max-width: none !important;
            min-width: 0 !important;
            margin: 0 !important;
        }
        .page-layout > .right-column { display: none !important; }

        /* بطاقات مربعة ومتقاربة، بدون فراغات موزعة على عرض الصفحة */
        #educationServices.services-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 12px !important;
            width: 100% !important;
            justify-content: stretch !important;
            align-items: stretch !important;
            direction: rtl !important;
            box-sizing: border-box !important;
        }
        #educationServices .service-card {
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            aspect-ratio: 1 / 1 !important;
            box-sizing: border-box !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
        }
        #educationServices .service-image {
            width: 100% !important;
            height: 58% !important;
            min-height: 0 !important;
            flex: 0 0 58% !important;
            overflow: hidden !important;
        }
        #educationServices .service-image img {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
        }
        #educationServices .service-info {
            flex: 1 1 auto !important;
            min-height: 0 !important;
            padding: 8px 10px 34px !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
        }
        #educationServices .service-info h3 {
            font-size: 13px !important;
            line-height: 1.4 !important;
            margin: 0 0 4px !important;
        }
        #educationServices .service-info p {
            font-size: 10px !important;
            line-height: 1.5 !important;
            margin: 0 !important;
        }
        #educationServices .service-arrow {
            width: 26px !important;
            height: 26px !important;
            left: 9px !important;
            bottom: 8px !important;
        }
        @media (max-width: 1050px) {
            .main-content {
                margin-right: 220px !important;
                margin-left: 35px !important;
                width: calc(100% - 255px) !important;
            }
            .sidebar { width: 220px !important; }
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
        }
        @media (max-width: 700px) {
            .sidebar {
                position: relative !important;
                width: 100% !important;
                height: auto !important;
                right: auto !important;
                left: auto !important;
            }
            .main-content {
                margin: 0 !important;
                width: 100% !important;
            }
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 10px !important;
            }
        }
        @media (max-width: 420px) {
            #educationServices.services-grid {
                grid-template-columns: 1fr !important;
            }
        }


        /* =========================================================
           مقاسات بطاقات التعليم مطابقة لآخر مقاسات المنطقة السكنية
           هذه القواعد نهائية لتتغلب على التعارضات السابقة فقط
        ========================================================= */
        #educationServices.services-grid {
            display: grid !important;
            grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            gap: 9px !important;
            align-items: stretch !important;
            justify-content: stretch !important;
            width: 100% !important;
            direction: rtl !important;
        }

        #educationServices.services-grid .service-card {
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            aspect-ratio: 1.62 / 1 !important;
            display: flex !important;
            flex-direction: column !important;
            position: relative !important;
            overflow: hidden !important;
            border-radius: 11px !important;
            box-sizing: border-box !important;
        }

        #educationServices.services-grid .service-card .service-image {
            width: 100% !important;
            height: 72% !important;
            min-height: 0 !important;
            flex: 0 0 72% !important;
            overflow: hidden !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        #educationServices.services-grid .service-card .service-image img {
            display: block !important;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
        }

        #educationServices.services-grid .service-card .service-info {
            flex: 1 1 auto !important;
            min-height: 0 !important;
            overflow: hidden !important;
            padding: 5px 9px 21px !important;
            box-sizing: border-box !important;
        }

        #educationServices.services-grid .service-card .service-info h3 {
            font-size: 16px !important;
            line-height: 1.4 !important;
            margin: 0 0 3px !important;
        }

        #educationServices.services-grid .service-card .service-info p {
            font-size: 13px !important;
            line-height: 1.35 !important;
            padding: 0 !important;
            margin: 0 !important;
            diشsplay: -webkit-box !important;
            -webkit-line-clamp: 1 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
        }

        #educationServices.services-grid .service-card .service-arrow {
            width: 19px !important;
            height: 19px !important;
            left: 6px !important;
            bottom: 5px !important;
        }

        @media (max-width: 1250px) {
            #educationServices.services-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
            }
        }

        @media (max-width: 950px) {
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
        }

        @media (max-width: 520px) {
            #educationServices.services-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 7px !important;
            }

            #educationServices.services-grid .service-card .service-info h3 {
                font-size: 14px !important;
            }
        }

    

/* نافذة البنوك في منتصف الشاشة */
#bankDirectoryModal {
  display:none; position:fixed; inset:0; z-index:99999;
  padding:20px; background:rgba(2,12,24,.78); backdrop-filter:blur(5px);
  align-items:center; justify-content:center;
}
#bankDirectoryModal.is-open { display:flex; }
#bankDirectoryModal .bank-modal-box {
  width:min(920px,96vw); max-height:88vh; display:flex; flex-direction:column;
  overflow:hidden; border-radius:18px; border:1px solid rgba(53,217,255,.55);
  background:linear-gradient(155deg,#082943,#031629); box-shadow:0 24px 70px #0008;
}
#bankDirectoryModal .bank-modal-head {
  display:flex; align-items:center; gap:12px; padding:17px 21px;
  background:rgba(53,217,255,.09); border-bottom:1px solid rgba(53,217,255,.25);
}
#bankDirectoryModal .bank-modal-head h2 { margin:0; color:#f4fbff; font-size:21px; }
#bankDirectoryModal .bank-modal-head p { margin:5px 0 0; color:#b8cfe0; font-size:12px; }
#bankDirectoryModal .bank-modal-close {
  margin-right:auto; width:38px; height:38px; border:1px solid #4d7188;
  border-radius:10px; color:white; background:#0b3048; cursor:pointer; font-size:20px;
}
#bankDirectoryModal .bank-modal-tools { padding:14px 20px 4px; }
#bankDirectoryModal .bank-modal-tools input {
  width:100%; box-sizing:border-box; padding:12px 14px; border-radius:10px;
  border:1px solid #8baebe; background:#f5f9fc; color:#12344b; font-size:14px;
}
#bankDirectoryModal .bank-modal-list {
  padding:12px 20px 20px;
  overflow-y:auto;
  overflow-x:hidden;
  display:grid;
  grid-template-columns:minmax(0,1fr);
  gap:11px;
  align-items:stretch;
}
/* بطاقات البنوك بنفس مقاس وترتيب بطاقات المطاعم والمقاهي */
#bankDirectoryModal .bank-entry {
  display:block;
  width:100%;
  min-width:0;
  height:auto;
  max-height:none;
  aspect-ratio:auto;
  box-sizing:border-box;
  background:#f4f9fc;
  color:#12344b;
  border:1px solid #d2e2ec;
  border-radius:13px;
  padding:14px;
  box-shadow:0 4px 12px #0001;
  overflow-wrap:anywhere;
}
#bankDirectoryModal .bank-entry h3 { margin:0 0 9px; font-size:15px; line-height:1.7; color:#0c3b56; }
#bankDirectoryModal .bank-entry p { margin:6px 0; font-size:12px; line-height:1.7; color:#3d5c70; overflow-wrap:anywhere; }
#bankDirectoryModal .bank-entry .bank-actions { display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
#bankDirectoryModal .bank-entry a { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border-radius:8px; background:#dff8ff; border:1px solid #40bad7; color:#07405b; text-decoration:none; font-size:11px; font-weight:800; }
#bankDirectoryModal .bank-entry .bank-note { font-size:10px; color:#7a5b22; }
@media(max-width:650px) {
  #bankDirectoryModal { padding:8px; }
  #bankDirectoryModal .bank-modal-box { width:100%; max-height:94vh; }
  #bankDirectoryModal .bank-modal-list { grid-template-columns:minmax(0,1fr); padding:10px; }
  #bankDirectoryModal .bank-modal-head { padding:12px; }
  #bankDirectoryModal .bank-modal-head h2 { font-size:17px; }
}



/* نافذة دور العبادة بنفس تصميم قائمة المؤسسات */
#worshipDirectoryModal { position:fixed; inset:0; z-index:10050; display:none; align-items:center; justify-content:center; padding:18px; background:rgba(0,8,18,.78); backdrop-filter:blur(5px); }
#worshipDirectoryModal.is-open { display:flex; }
#worshipDirectoryModal .government-modal-box { width:min(920px,96vw); max-height:88vh; display:flex; flex-direction:column; overflow:hidden; border-radius:18px; border:1px solid rgba(53,217,255,.55); background:linear-gradient(155deg,#082943,#031629); box-shadow:0 24px 70px #0008; }
#worshipDirectoryModal .government-modal-head { display:flex; align-items:center; gap:12px; padding:17px 21px; background:rgba(53,217,255,.09); border-bottom:1px solid rgba(53,217,255,.25); }
#worshipDirectoryModal .government-modal-head h2 { margin:0; color:#f4fbff; font-size:21px; }
#worshipDirectoryModal .government-modal-head p { margin:5px 0 0; color:#b8cfe0; font-size:12px; line-height:1.7; }
#worshipDirectoryModal .government-modal-close { margin-right:auto; width:38px; height:38px; border:1px solid #4d7188; border-radius:10px; color:white; background:#0b3048; cursor:pointer; font-size:20px; flex-shrink:0; }
#worshipDirectoryModal .government-modal-tools { padding:14px 20px 4px; }
#worshipDirectoryModal .government-modal-tools input { width:100%; box-sizing:border-box; padding:12px 14px; border-radius:10px; border:1px solid #8baebe; background:#f5f9fc; color:#12344b; font-size:14px; }
#worshipDirectoryModal .government-modal-list { padding:12px 20px 20px; overflow:auto; display:grid; grid-template-columns:minmax(0,1fr); gap:11px; align-items:stretch; }
#worshipDirectoryModal .government-entry { width:100%; min-width:0; box-sizing:border-box; background:#f4f9fc; color:#12344b; border:1px solid #d2e2ec; border-radius:13px; padding:14px; box-shadow:0 4px 12px #0001; }
#worshipDirectoryModal .government-entry h3 { margin:0 0 9px; font-size:15px; color:#0c3b56; }
#worshipDirectoryModal .government-entry p { margin:6px 0; font-size:12px; line-height:1.7; color:#3d5c70; overflow-wrap:anywhere; }
#worshipDirectoryModal .government-entry .government-actions { display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
#worshipDirectoryModal .government-entry a { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border-radius:8px; background:#dff8ff; border:1px solid #40bad7; color:#07405b; text-decoration:none; font-size:11px; font-weight:800; }
#worshipDirectoryModal .government-kind { display:inline-block; margin-bottom:7px; padding:4px 9px; border-radius:20px; background:#dff8ff; color:#07506a; font-size:11px; font-weight:800; }
@media(max-width:650px) { #worshipDirectoryModal { padding:8px; } #worshipDirectoryModal .government-modal-box { width:100%; max-height:94vh; } #worshipDirectoryModal .government-modal-list { padding:10px; } #worshipDirectoryModal .government-modal-head { padding:12px; } #worshipDirectoryModal .government-modal-head h2 { font-size:17px; } }

/* نافذة المطاعم والمقاهي في منتصف الشاشة بنفس نمط قائمة البنوك */
#restaurantDirectoryModal { display:none; position:fixed; inset:0; z-index:99998; padding:20px; background:rgba(2,12,24,.78); backdrop-filter:blur(5px); align-items:center; justify-content:center; }
#restaurantDirectoryModal.is-open { display:flex; }
#restaurantDirectoryModal .restaurant-modal-box { width:min(920px,96vw); max-height:88vh; display:flex; flex-direction:column; overflow:hidden; border-radius:18px; border:1px solid rgba(53,217,255,.55); background:linear-gradient(155deg,#082943,#031629); box-shadow:0 24px 70px #0008; }
#restaurantDirectoryModal .restaurant-modal-head { display:flex; align-items:center; gap:12px; padding:17px 21px; background:rgba(53,217,255,.09); border-bottom:1px solid rgba(53,217,255,.25); }
#restaurantDirectoryModal .restaurant-modal-head h2 { margin:0; color:#f4fbff; font-size:21px; }
#restaurantDirectoryModal .restaurant-modal-head p { margin:5px 0 0; color:#b8cfe0; font-size:12px; line-height:1.7; }
#restaurantDirectoryModal .restaurant-modal-close { margin-right:auto; width:38px; height:38px; border:1px solid #4d7188; border-radius:10px; color:white; background:#0b3048; cursor:pointer; font-size:20px; flex-shrink:0; }
#restaurantDirectoryModal .restaurant-modal-tools { padding:14px 20px 4px; }
#restaurantDirectoryModal .restaurant-modal-tools input { width:100%; box-sizing:border-box; padding:12px 14px; border-radius:10px; border:1px solid #8baebe; background:#f5f9fc; color:#12344b; font-size:14px; }
#restaurantDirectoryModal .restaurant-modal-list { padding:12px 20px 20px; overflow:auto; display:grid; grid-template-columns:minmax(0,1fr); gap:11px; align-items:stretch; }
#restaurantDirectoryModal .restaurant-entry { width:100%; min-width:0; box-sizing:border-box; background:#f4f9fc; color:#12344b; border:1px solid #d2e2ec; border-radius:13px; padding:14px; box-shadow:0 4px 12px #0001; }
#restaurantDirectoryModal .restaurant-entry h3 { margin:0 0 9px; font-size:15px; color:#0c3b56; }
#restaurantDirectoryModal .restaurant-entry p { margin:6px 0; font-size:12px; line-height:1.7; color:#3d5c70; overflow-wrap:anywhere; }
#restaurantDirectoryModal .restaurant-entry .restaurant-actions { display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
#restaurantDirectoryModal .restaurant-entry a { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border-radius:8px; background:#dff8ff; border:1px solid #40bad7; color:#07405b; text-decoration:none; font-size:11px; font-weight:800; }
#restaurantDirectoryModal .restaurant-entry .restaurant-kind { display:inline-block; margin-bottom:7px; padding:4px 9px; border-radius:20px; background:#dff8ff; color:#07506a; font-size:11px; font-weight:800; }
@media(max-width:650px) { #restaurantDirectoryModal { padding:8px; } #restaurantDirectoryModal .restaurant-modal-box { width:100%; max-height:94vh; } #restaurantDirectoryModal .restaurant-modal-list { padding:10px; } #restaurantDirectoryModal .restaurant-modal-head { padding:12px; } #restaurantDirectoryModal .restaurant-modal-head h2 { font-size:17px; } }

#governmentDirectoryModal { display:none; position:fixed; inset:0; z-index:99999; padding:20px; background:rgba(2,12,24,.78); backdrop-filter:blur(5px); align-items:center; justify-content:center; }
#governmentDirectoryModal.is-open { display:flex; }
#governmentDirectoryModal .government-modal-box { width:min(920px,96vw); max-height:88vh; display:flex; flex-direction:column; overflow:hidden; border-radius:18px; border:1px solid rgba(53,217,255,.55); background:linear-gradient(155deg,#082943,#031629); box-shadow:0 24px 70px #0008; }
#governmentDirectoryModal .government-modal-head { display:flex; align-items:center; gap:12px; padding:17px 21px; background:rgba(53,217,255,.09); border-bottom:1px solid rgba(53,217,255,.25); }
#governmentDirectoryModal .government-modal-head h2 { margin:0; color:#f4fbff; font-size:21px; }
#governmentDirectoryModal .government-modal-head p { margin:5px 0 0; color:#b8cfe0; font-size:12px; line-height:1.7; }
#governmentDirectoryModal .government-modal-close { margin-right:auto; width:38px; height:38px; border:1px solid #4d7188; border-radius:10px; color:white; background:#0b3048; cursor:pointer; font-size:20px; flex-shrink:0; }
#governmentDirectoryModal .government-modal-tools { padding:14px 20px 4px; }
#governmentDirectoryModal .government-modal-tools input { width:100%; box-sizing:border-box; padding:12px 14px; border-radius:10px; border:1px solid #8baebe; background:#f5f9fc; color:#12344b; font-size:14px; }
#governmentDirectoryModal .government-modal-list { padding:12px 20px 20px; overflow:auto; display:grid; grid-template-columns:minmax(0,1fr); gap:11px; align-items:stretch; }
#governmentDirectoryModal .government-entry { width:100%; min-width:0; box-sizing:border-box; background:#f4f9fc; color:#12344b; border:1px solid #d2e2ec; border-radius:13px; padding:14px; box-shadow:0 4px 12px #0001; }
#governmentDirectoryModal .government-entry h3 { margin:0 0 9px; font-size:15px; color:#0c3b56; }
#governmentDirectoryModal .government-entry p { margin:6px 0; font-size:12px; line-height:1.7; color:#3d5c70; overflow-wrap:anywhere; }
#governmentDirectoryModal .government-entry .government-actions { display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
#governmentDirectoryModal .government-entry a { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border-radius:8px; background:#dff8ff; border:1px solid #40bad7; color:#07405b; text-decoration:none; font-size:11px; font-weight:800; }
#governmentDirectoryModal .government-entry .government-kind { display:inline-block; margin-bottom:7px; padding:4px 9px; border-radius:20px; background:#dff8ff; color:#07506a; font-size:11px; font-weight:800; }
@media(max-width:650px) { #governmentDirectoryModal { padding:8px; } #governmentDirectoryModal .government-modal-box { width:100%; max-height:94vh; } #governmentDirectoryModal .government-modal-list { padding:10px; } #governmentDirectoryModal .government-modal-head { padding:12px; } #governmentDirectoryModal .government-modal-head h2 { font-size:17px; } }


/* إصلاح نافذة المعالم والساحات: تثبيتها في منتصف الشاشة مثل بقية القوائم */
#landmarksDirectoryModal {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 100100;
  padding: 18px;
  box-sizing: border-box;
  background: rgba(0, 8, 18, .82);
  backdrop-filter: blur(5px);
  align-items: center;
  justify-content: center;
}
#landmarksDirectoryModal.is-open { display: flex; }
#landmarksDirectoryModal .government-modal-box {
  width: min(920px, 96vw);
  max-height: 88vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border-radius: 18px;
  border: 1px solid rgba(53, 217, 255, .55);
  background: linear-gradient(155deg, #082943, #031629);
  box-shadow: 0 24px 70px #0008;
}
#landmarksDirectoryModal .government-modal-head {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 17px 21px;
  background: rgba(53, 217, 255, .09);
  border-bottom: 1px solid rgba(53, 217, 255, .25);
}
#landmarksDirectoryModal .government-modal-head h2 { margin: 0; color: #f4fbff; font-size: 21px; }
#landmarksDirectoryModal .government-modal-head p { margin: 5px 0 0; color: #b8cfe0; font-size: 12px; line-height: 1.7; }
#landmarksDirectoryModal .government-modal-close {
  margin-right: auto; width: 38px; height: 38px; border: 1px solid #4d7188;
  border-radius: 10px; color: white; background: #0b3048; cursor: pointer; font-size: 20px; flex-shrink: 0;
}
#landmarksDirectoryModal .government-modal-tools { padding: 14px 20px 4px; }
#landmarksDirectoryModal .government-modal-tools input {
  width: 100%; box-sizing: border-box; padding: 12px 14px; border-radius: 10px;
  border: 1px solid #8baebe; background: #f5f9fc; color: #12344b; font-size: 14px;
}
#landmarksDirectoryModal .government-modal-list {
  padding: 12px 20px 20px; overflow-y: auto; overflow-x: hidden;
  display: grid; grid-template-columns: minmax(0, 1fr); gap: 11px; align-items: stretch;
}
#landmarksDirectoryModal .government-entry {
  width: 100%; min-width: 0; box-sizing: border-box; background: #f4f9fc; color: #12344b;
  border: 1px solid #d2e2ec; border-radius: 13px; padding: 14px; box-shadow: 0 4px 12px #0001;
}
#landmarksDirectoryModal .government-entry h3 { margin: 0 0 9px; font-size: 15px; color: #0c3b56; }
#landmarksDirectoryModal .government-entry p { margin: 6px 0; font-size: 12px; line-height: 1.7; color: #3d5c70; overflow-wrap: anywhere; }
#landmarksDirectoryModal .government-entry .government-actions { display: flex; gap: 7px; flex-wrap: wrap; margin-top: 10px; }
#landmarksDirectoryModal .government-entry a {
  display: inline-flex; align-items: center; gap: 6px; padding: 8px 10px; border-radius: 8px;
  background: #dff8ff; border: 1px solid #40bad7; color: #07405b; text-decoration: none; font-size: 11px; font-weight: 800;
}
#landmarksDirectoryModal .government-kind {
  display: inline-block; margin-bottom: 7px; padding: 4px 9px; border-radius: 20px;
  background: #dff8ff; color: #07506a; font-size: 11px; font-weight: 800;
}
@media (max-width: 650px) {
  #landmarksDirectoryModal { padding: 8px; }
  #landmarksDirectoryModal .government-modal-box { width: 100%; max-height: 94vh; }
  #landmarksDirectoryModal .government-modal-list { padding: 10px; }
  #landmarksDirectoryModal .government-modal-head { padding: 12px; }
  #landmarksDirectoryModal .government-modal-head h2 { font-size: 17px; }
}


/* نافذة مواقف السيارات في منتصف الشاشة */
#parkingDirectoryModal { display:none; position:fixed; inset:0; z-index:100110; padding:18px; box-sizing:border-box; background:rgba(0,8,18,.82); backdrop-filter:blur(5px); align-items:center; justify-content:center; }
#parkingDirectoryModal.is-open { display:flex; }
#parkingDirectoryModal .government-modal-box { width:min(920px,96vw); max-height:88vh; display:flex; flex-direction:column; overflow:hidden; border-radius:18px; border:1px solid rgba(53,217,255,.55); background:linear-gradient(155deg,#082943,#031629); box-shadow:0 24px 70px #0008; }
#parkingDirectoryModal .government-modal-head { display:flex; align-items:center; gap:12px; padding:17px 21px; background:rgba(53,217,255,.09); border-bottom:1px solid rgba(53,217,255,.25); }
#parkingDirectoryModal .government-modal-head h2 { margin:0; color:#f4fbff; font-size:21px; }
#parkingDirectoryModal .government-modal-head p { margin:5px 0 0; color:#b8cfe0; font-size:12px; line-height:1.7; }
#parkingDirectoryModal .government-modal-close { margin-right:auto; width:38px; height:38px; border:1px solid #4d7188; border-radius:10px; color:white; background:#0b3048; cursor:pointer; font-size:20px; flex-shrink:0; }
#parkingDirectoryModal .government-modal-tools { padding:14px 20px 4px; }
#parkingDirectoryModal .government-modal-tools input { width:100%; box-sizing:border-box; padding:12px 14px; border-radius:10px; border:1px solid #8baebe; background:#f5f9fc; color:#12344b; font-size:14px; }
#parkingDirectoryModal .government-modal-list { padding:12px 20px 20px; overflow-y:auto; overflow-x:hidden; display:grid; grid-template-columns:minmax(0,1fr); gap:11px; align-items:stretch; }
#parkingDirectoryModal .government-entry { width:100%; min-width:0; box-sizing:border-box; background:#f4f9fc; color:#12344b; border:1px solid #d2e2ec; border-radius:13px; padding:14px; box-shadow:0 4px 12px #0001; }
#parkingDirectoryModal .government-entry h3 { margin:0 0 9px; font-size:15px; color:#0c3b56; }
#parkingDirectoryModal .government-entry p { margin:6px 0; font-size:12px; line-height:1.7; color:#3d5c70; overflow-wrap:anywhere; }
#parkingDirectoryModal .government-entry .government-actions { display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
#parkingDirectoryModal .government-entry a { display:inline-flex; align-items:center; gap:6px; padding:8px 10px; border-radius:8px; background:#dff8ff; border:1px solid #40bad7; color:#07405b; text-decoration:none; font-size:11px; font-weight:800; }
#parkingDirectoryModal .government-kind { display:inline-block; margin-bottom:7px; padding:4px 9px; border-radius:20px; background:#dff8ff; color:#07506a; font-size:11px; font-weight:800; }
@media(max-width:650px) { #parkingDirectoryModal { padding:8px; } #parkingDirectoryModal .government-modal-box { width:100%; max-height:94vh; } #parkingDirectoryModal .government-modal-list { padding:10px; } #parkingDirectoryModal .government-modal-head { padding:12px; } #parkingDirectoryModal .government-modal-head h2 { font-size:17px; } }


/* =========================================
   هيدر مركز المدينة الجديد
========================================= */

.city-center-hero {
    position: relative;
    width: 100%;
    min-height: 300px;
    padding: 38px;
    margin-bottom: 35px;
    box-sizing: border-box;
    overflow: hidden;
    border-radius: 22px;

    background:
        radial-gradient(circle at 15% 20%, rgba(53,217,255,.20), transparent 35%),
        linear-gradient(120deg, #06182b, #0a3150 60%, #07516a);

    border: 1px solid rgba(53,217,255,.25);
    box-shadow: 0 12px 35px rgba(0,0,0,.22);

    display: flex;
    align-items: center;
}

.city-center-hero::before {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    border: 1px solid rgba(53,217,255,.16);
    border-radius: 50%;
    left: -75px;
    top: -95px;

    box-shadow:
        0 0 0 25px rgba(53,217,255,.035),
        0 0 0 55px rgba(53,217,255,.025);
}

.city-center-hero-content {
    position: relative;
    z-index: 2;
    width: 100%;
}

.city-center-hero-title {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 18px;
}

.city-center-hero-icon {
    width: 75px;
    height: 75px;
    min-width: 75px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 20px;
    background: rgba(53,217,255,.13);
    border: 1px solid rgba(53,217,255,.45);
    color: #35d9ff;
    font-size: 34px;
    box-shadow: 0 0 25px rgba(53,217,255,.12);
}

.city-center-hero h1 {
    color: #fff;
    font-size: 32px;
    font-weight: 900;
    margin: 0 0 8px;
}

.city-center-hero .welcome-text {
    color: #c4e3f3;
    font-size: 16px;
    line-height: 1.9;
    margin: 0;
}

.city-center-slogan {
    color: #35d9ff;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-top: 18px;
    direction: ltr;
    text-align: right;
}

.city-center-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin-top: 28px;
}

.city-center-stat {
    padding: 15px 12px;
    text-align: center;
    border-radius: 14px;
    background: rgba(255,255,255,.055);
    border: 1px solid rgba(255,255,255,.10);
}

.city-center-stat strong {
    display: block;
    color: #35d9ff;
    font-size: 24px;
    font-weight: 900;
    margin-bottom: 5px;
}

.city-center-stat span {
    color: #d5e8f3;
    font-size: 13px;
}

@media (max-width: 700px) {
    .city-center-hero {
        padding: 25px 18px;
        min-height: auto;
    }

    .city-center-hero-title {
        align-items: flex-start;
        gap: 13px;
    }

    .city-center-hero-icon {
        width: 58px;
        height: 58px;
        min-width: 58px;
        font-size: 26px;
    }

    .city-center-hero h1 {
        font-size: 24px;
    }

    .city-center-hero .welcome-text {
        font-size: 14px;
    }

    .city-center-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .city-center-stat strong {
        font-size: 21px;
    }
}



</style>

</head>

<body>

<!-- =========================================
     القائمة الجانبية الأصلية
========================================= -->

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
            <span>المنطقة التعليمية</span>
        </a>

        <a href="transportation.php">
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

        <a href="city-center.php" class="active">
            <i class="fa-solid fa-city"></i>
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


<!-- =========================================
     المحتوى الرئيسي
========================================= -->

<main class="main-content">

    <!-- الشريط العلوي -->

    <header class="topbar">

        <div class="search-box">

            <input
                type="text"
                id="educationSearch"
                placeholder="ابحث عن خدمة في مركز المدينة..."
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

            <div class="user-info">

                <div>
                    <strong><?= e($userName) ?></strong>
                    <small><?= e($userRole) ?></small>
                </div>

                <div class="user-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

            </div>

        </div>

    </header>


    <!-- =====================================
         تخطيط الصفحة الأصلي
    ====================================== -->

    <section class="page-layout <?= $activeSection !== "" ? "focused-education-page" : "" ?>">

        <div class="center-column">

            <!-- الواجهة الرئيسية -->
<!-- =====================================
     هيدر مركز المدينة الجديد
===================================== -->

<section class="city-center-hero">

    <div class="city-center-hero-content">

        <div class="city-center-hero-title">

            <div class="city-center-hero-icon">
                <i class="fa-solid fa-city"></i>
            </div>

            <div>

                <h1>مرحبًا بك في مركز المدينة</h1>

                <p class="welcome-text">
                    مركز المدينة هو القلب النابض للمدينة الذكية،
                    حيث تجتمع الخدمات والمؤسسات والمرافق العامة
                    لتسهيل حياة المواطنين والزوار في مكان واحد.
                </p>

            </div>

        </div>

        <div class="city-center-slogan">
            SMART CITY CENTER • SERVICES IN ONE PLACE
        </div>

        <div class="city-center-stats">

            <div class="city-center-stat">
                <strong>6</strong>
                <span>أقسام خدمية</span>
            </div>

            <div class="city-center-stat">
                <strong>
                    <i class="fa-solid fa-building-columns"></i>
                </strong>
                <span>مؤسسات وبنوك</span>
            </div>

            <div class="city-center-stat">
                <strong>
                    <i class="fa-solid fa-utensils"></i>
                </strong>
                <span>مطاعم ومقاهٍ</span>
            </div>

            <div class="city-center-stat">
                <strong>
                    <i class="fa-solid fa-map-location-dot"></i>
                </strong>
                <span>مواقع ومعالم</span>
            </div>

        </div>

    </div>

</section>


            <!-- عنوان الخدمات -->

            <div class="section-heading">

                <div>
                    <h2>خدمات مركز المدينة</h2>
                    <span></span>
                </div>

                <p>خدمات المدينة ومؤسساتها في مكان واحد</p>

            </div>


            <!-- بطاقات الأقسام -->

            <?php if ($activeSection === ""): ?>

                <section class="services-grid" id="educationServices">

                    <?php foreach ($sections as $key => $section): ?>

                        <a
                            href="city-center.php?section=<?= e($key) ?>"
                            class="service-card"
                            data-search="<?= e($section[0] . " " . $section[1]) ?>"
                        >

                            <div class="service-image">

                                <img
                                    src="<?= e($section[3]) ?>"
                                    alt="<?= e($section[0]) ?>"
                                    onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"
                                >

                            </div>

                            <div class="service-info">

                                <h3><?= e($section[0]) ?></h3>

                                <p><?= e($section[1]) ?></p>

                            </div>

                            <div class="service-arrow">
                                <i class="fa-solid fa-arrow-left"></i>
                            </div>

                        </a>

                    <?php endforeach; ?>

                </section>

                <p
                    id="noEducationResults"
                    class="empty-note"
                    style="display:none"
                >
                    لا توجد خدمات مطابقة لبحثك.
                </p>

            <?php else: ?>

                <!-- تفاصيل القسم المختار -->

                <section class="education-panel" id="sectionContent">

                    <div class="panel-heading">

                        <h2>
                            <i class="fa-solid <?= e($sections[$activeSection][2]) ?>"></i>

                            <?= e($sections[$activeSection][0]) ?>
                        </h2>

                        <a class="back-btn" href="city-center.php">

                            <i class="fa-solid fa-arrow-right"></i>

                            العودة للأقسام

                        </a>

                    </div>


                    <?php if ($activeSection === "banks"): ?>
                        <p>هذه قائمة بالفروع البنكية المتاحة في البيانات المضافة. قد تتغير بيانات التواصل؛ تحققي من الموقع الرسمي قبل الزيارة.</p>
                        <div class="school-tools">
                            <input type="search" id="cityCenterItemSearch" placeholder="ابحثي باسم البنك أو العنوان...">
                        </div>
                        <div class="info-grid" id="cityCenterItems">
                            <?php foreach (($cityCenterData[$activeSection] ?? []) as $item): ?>
                                <article class="info-card city-center-item" data-search="<?= e($item[0] . ' ' . $item[1] . ' ' . $item[2]) ?>">
                                    <h3><i class="fa-solid fa-building-columns" style="color:#35d9ff;margin-left:7px"></i><?= e($item[0]) ?></h3>
                                    <p><i class="fa-solid fa-location-dot" style="color:#35d9ff;margin-left:7px"></i><?= e($item[1]) ?></p>
                                    <p><i class="fa-solid fa-phone" style="color:#35d9ff;margin-left:7px"></i><?= e($item[2]) ?></p>
                                    <?php if (!empty($item[3])): ?>
                                        <a class="detail-btn" href="<?= e($item[3]) ?>" target="_blank" rel="noopener noreferrer">الموقع الرسمي <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    <?php endif; ?>
                                    <button class="secondary-btn show-on-list" type="button" style="margin-top:9px" onclick="this.closest('.info-card').scrollIntoView({behavior:'smooth',block:'center'})">عرض التفاصيل</button>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p class="empty-note" id="cityCenterNoItems" style="display:none">لا توجد نتائج مطابقة لبحثك.</p>
                    <?php else: ?>
                        <p><?= e($sections[$activeSection][1]) ?></p>
                        <div class="info-grid">
                            <?php foreach (($cityCenterData[$activeSection] ?? []) as $item): ?>
                                <article class="info-card">
                                    <h3><i class="fa-solid <?= e($sections[$activeSection][2]) ?>" style="color:#35d9ff;margin-left:7px"></i><?= e($item[0]) ?></h3>
                                    <p><i class="fa-solid fa-location-dot" style="color:#35d9ff;margin-left:7px"></i><?= e($item[1]) ?></p>
                                    <p><?= e($item[2]) ?></p>
                                    <?php if (!empty($item[3])): ?>
                                        <a class="detail-btn" href="<?= e($item[3]) ?>" target="_blank" rel="noopener noreferrer">الموقع الرسمي <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <div class="education-note" style="margin-top:18px;padding:15px;border-radius:12px;background:linear-gradient(90deg,#04182d,#082943);border:1px solid rgba(53,217,255,.45);border-right:4px solid #35d9ff;color:#c6e4f6;line-height:1.8">
                            <i class="fa-solid fa-circle-info" style="color:#35d9ff;margin-left:7px"></i>
                            بعض بيانات الأقسام إرشادية وتحتاج إلى تأكيد محلي قبل الاعتماد عليها.
                        </div>
                    <?php endif; ?>

                </section>

            <?php endif; ?>

        </div>


        <!-- =====================================
             العمود الجانبي الأصلي
        ====================================== -->

        <aside class="right-column">

            <section class="weather-card">

                <div class="weather-top">

                    <div class="weather-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <div>
                        <strong>مركز المدينة</strong>
                        <span>خدمات المدينة في مكان واحد</span>
                    </div>

                </div>

                <div class="location">

                    <i class="fa-solid fa-location-dot"></i>

                    مركز المدينة - المدينة الذكية

                </div>

            </section>


            <!-- الوصول السريع -->

            <section class="quick-report">

                <h2>وصول سريع</h2>

                <div class="quick-grid">

                    <a href="city-center.php?section=banks">

                        <i class="fa-solid fa-school water"></i>

                        <span>البنوك</span>

                    </a>

                    <a href="city-center.php?section=restaurants">

                        <i class="fa-solid fa-graduation-cap electricity"></i>

                        <span>المطاعم</span>

                    </a>

                    <a href="city-center.php?section=government">

                        <i class="fa-solid fa-building-columns waste"></i>

                        <span>المؤسسات</span>

                    </a>

                    <a href="city-center.php?section=worship">

                        <i class="fa-solid fa-book-open waste"></i>

                        <span>دور العبادة</span>

                    </a>

                    <a href="city-center.php?section=parking">

                        <i class="fa-solid fa-award maintenance"></i>

                        <span>المواقف</span>

                    </a>

                </div>

            </section>


            <!-- البطاقة الترويجية -->

            <section class="promo-card">

                <img
                    src="https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=900&q=80"
                    alt="التعليم في المدينة الذكية"
                >

                <div class="promo-overlay"></div>

                <div class="promo-content">

                    <i class="fa-solid fa-city"></i>

                    <h2>مركز المدينة الذكية</h2>

                    <p>كل خدمات المدينة في مكان واحد</p>

                    <a href="city-center.php?section=banks#sectionContent">

                        استعرض البنوك

                        <i class="fa-solid fa-arrow-left"></i>

                    </a>

                </div>

            </section>

        </aside>

    </section>

</main>


<!-- =========================================
     JavaScript للبحث
========================================= -->


<div id="bankDirectoryModal" aria-hidden="true">
  <div class="bank-modal-box" role="dialog" aria-modal="true" aria-labelledby="bankModalTitle">
    <div class="bank-modal-head">
      <div>
        <h2 id="bankModalTitle"><i class="fa-solid fa-building-columns"></i> البنوك والصرافات في نابلس</h2>
        <p>العناوين وأرقام الفروع المتوفرة من مصادر منشورة. عند عدم تأكيد رقم الفرع، يظهر رقم خدمة البنك أو تنبيه بذلك.</p>
      </div>
      <button class="bank-modal-close" id="closeBankDirectory" type="button" aria-label="إغلاق">×</button>
    </div>
    <div class="bank-modal-tools"><input type="search" id="bankDirectorySearch" placeholder="ابحثي باسم البنك أو الشارع..."></div>
    <div class="bank-modal-list" id="bankDirectoryList"></div>
  </div>
</div>


<div id="restaurantDirectoryModal" aria-hidden="true">
  <div class="restaurant-modal-box" role="dialog" aria-modal="true" aria-labelledby="restaurantModalTitle">
    <div class="restaurant-modal-head">
      <div>
        <h2 id="restaurantModalTitle"><i class="fa-solid fa-utensils"></i> المطاعم والمقاهي في نابلس</h2>
        <p>قائمة بأسماء وأرقام وعناوين منشورة للمطاعم والمقاهي. قد تتغير بيانات الاتصال؛ يُفضّل التأكد قبل الزيارة.</p>
      </div>
      <button class="restaurant-modal-close" id="closeRestaurantDirectory" type="button" aria-label="إغلاق">×</button>
    </div>
    <div class="restaurant-modal-tools"><input type="search" id="restaurantDirectorySearch" placeholder="ابحثي باسم المطعم أو المقهى أو المنطقة..."></div>
    <div class="restaurant-modal-list" id="restaurantDirectoryList"></div>
  </div>
</div>

<div id="governmentDirectoryModal" aria-hidden="true">
  <div class="government-modal-box" role="dialog" aria-modal="true" aria-labelledby="governmentModalTitle">
    <div class="government-modal-head">
      <div>
        <h2 id="governmentModalTitle"><i class="fa-solid fa-landmark"></i> البلديات والمؤسسات الفلسطينية</h2>
        <p>50 بلدية ومؤسسة عامة، دون مدارس أو جامعات. استخدمي البحث لعرض الجهات المناسبة، وتحققي من بيانات التواصل عبر الموقع الرسمي.</p>
      </div>
      <button class="government-modal-close" id="closeGovernmentDirectory" type="button" aria-label="إغلاق">×</button>
    </div>
    <div class="government-modal-tools"><input type="search" id="governmentDirectorySearch" placeholder="ابحثي باسم البلدية أو المؤسسة أو المدينة..."></div>
    <div class="government-modal-list" id="governmentDirectoryList"></div>
  </div>
</div>
<div id="worshipDirectoryModal" aria-hidden="true">
  <div class="government-modal-box" role="dialog" aria-modal="true" aria-labelledby="worshipModalTitle">
    <div class="government-modal-head"><div><h2 id="worshipModalTitle"><i class="fa-solid fa-place-of-worship"></i> المساجد والكنائس في نابلس</h2><p>أسماء دور عبادة في مدينة نابلس. استخدمي البحث، ويمكنك فتح موقع كل مكان على الخريطة.</p></div><button class="government-modal-close" id="closeWorshipDirectory" type="button" aria-label="إغلاق">×</button></div>
    <div class="government-modal-tools"><input type="search" id="worshipDirectorySearch" placeholder="ابحثي باسم المسجد أو الكنيسة..."></div>
    <div class="government-modal-list" id="worshipDirectoryList"></div>
  </div>
</div>



<div id="landmarksDirectoryModal" aria-hidden="true">
  <div class="government-modal-box" role="dialog" aria-modal="true" aria-labelledby="landmarksModalTitle">
    <div class="government-modal-head"><div><h2 id="landmarksModalTitle"><i class="fa-solid fa-monument"></i> المعالم والساحات في نابلس</h2><p>استعرضي أبرز المعالم التاريخية والساحات والأماكن العامة في نابلس، واستخدمي البحث أو افتحي الموقع على الخريطة.</p></div><button class="government-modal-close" id="closeLandmarksDirectory" type="button" aria-label="إغلاق">×</button></div>
    <div class="government-modal-tools"><input type="search" id="landmarksDirectorySearch" placeholder="ابحثي باسم المعلم أو الساحة..."></div>
    <div class="government-modal-list" id="landmarksDirectoryList"></div>
  </div>
</div>


<div id="parkingDirectoryModal" aria-hidden="true">
  <div class="government-modal-box" role="dialog" aria-modal="true" aria-labelledby="parkingModalTitle">
    <div class="government-modal-head"><div><h2 id="parkingModalTitle"><i class="fa-solid fa-square-parking"></i> مواقف السيارات في نابلس</h2><p>قائمة إرشادية بمناطق ومواقف يمكن البحث عنها، مع رابط لفتح الموقع على الخريطة. تحققي من التوفر والرسوم عند الوصول.</p></div><button class="government-modal-close" id="closeParkingDirectory" type="button" aria-label="إغلاق">×</button></div>
    <div class="government-modal-tools"><input type="search" id="parkingDirectorySearch" placeholder="ابحثي باسم الموقف أو المنطقة..."></div>
    <div class="government-modal-list" id="parkingDirectoryList"></div>
  </div>
</div>

<script>

const educationSearch = document.getElementById("educationSearch");

if (educationSearch) {

    const cards = document.querySelectorAll(
        "#educationServices .service-card"
    );

    const noResults = document.getElementById(
        "noEducationResults"
    );

    educationSearch.addEventListener("input", function () {

        const q = this.value.trim().toLocaleLowerCase("ar");

        let count = 0;

        cards.forEach(card => {

            const match = (
                card.dataset.search || ""
            ).toLocaleLowerCase("ar").includes(q);

            card.style.display = match ? "" : "none";

            if (match) {
                count++;
            }

        });

        if (noResults) {
            noResults.style.display = count ? "none" : "block";
        }

    });

}


const schoolSearch = document.getElementById("schoolSearch");
if (schoolSearch) {
    const schoolCards = document.querySelectorAll("#schoolGrid .school-card");
    const noSchools = document.getElementById("noSchools");
    schoolSearch.addEventListener("input", function () {
        const query = this.value.trim().toLocaleLowerCase("ar");
        let visibleCount = 0;
        schoolCards.forEach(card => {
            const matches = (card.dataset.search || "").toLocaleLowerCase("ar").includes(query);
            card.style.display = matches ? "" : "none";
            if (matches) visibleCount++;
        });
        if (noSchools) noSchools.style.display = visibleCount ? "none" : "block";
    });
}


const cityCenterItemSearch = document.getElementById("cityCenterItemSearch");
if (cityCenterItemSearch) {
    const items = document.querySelectorAll("#cityCenterItems .city-center-item");
    const noItems = document.getElementById("cityCenterNoItems");
    cityCenterItemSearch.addEventListener("input", function () {
        const query = this.value.trim().toLocaleLowerCase("ar");
        let visible = 0;
        items.forEach(item => {
            const match = (item.dataset.search || "").toLocaleLowerCase("ar").includes(query);
            item.style.display = match ? "" : "none";
            if (match) visible++;
        });
        if (noItems) noItems.style.display = visible ? "none" : "block";
    });
}



const nablusBankDirectory = [
 {name:"بنك فلسطين", branch:"فرع نابلس - وسط البلد", address:"نابلس، وسط البلد / شارع البلدية (تحققي من الفرع المطلوب قبل الزيارة)", phone:"1700 150 150", phoneLabel:"خدمة العملاء", source:"https://www.bop.ps/ar/locations", verified:false},
 {name:"البنك الوطني (TNB)", branch:"فرع نابلس", address:"نابلس، شارع عمّان، عمارة ترست", phone:"09 238 2191", phoneLabel:"هاتف الفرع", source:"https://www.tnb.ps/ar/locations", verified:true},
 {name:"البنك الوطني (TNB)", branch:"فرع رفيديا", address:"نابلس، شارع رفيديا الرئيسي", phone:"09 235 4101", phoneLabel:"هاتف الفرع", source:"https://www.tnb.ps/ar/locations", verified:true},
 {name:"البنك الإسلامي الفلسطيني (PIB)", branch:"فرع نابلس", address:"نابلس، شارع حمدي كنعان، عمارة جاليريا سنتر", phone:"09 238 5051", phoneLabel:"هاتف الفرع", source:"https://pibbank.com/content/branches", verified:true},
 {name:"البنك الإسلامي العربي (AIB)", branch:"فرع نابلس", address:"نابلس، شارع سفيان", phone:"09 233 6001", phoneLabel:"هاتف الفرع", source:"https://aib.ps/content/branches-and-atms", verified:true},
 {name:"بنك القدس", branch:"فرع نابلس", address:"نابلس، وسط البلد، مركز التجارة", phone:"1700 710 710", phoneLabel:"خدمة بنك القدس أعمال؛ رقم الفرع غير متحقق", source:"https://www.qudsbank.ps/", verified:false},
 {name:"بنك القدس", branch:"فرع نابلس الجديد", address:"نابلس، شارع سفيان", phone:"1700 710 710", phoneLabel:"خدمة بنك القدس أعمال؛ رقم الفرع غير متحقق", source:"https://www.qudsbank.ps/", verified:false},
 {name:"بنك الاستثمار الفلسطيني (PIBB)", branch:"فرع نابلس", address:"نابلس، شارع حمدي كنعان، عمارة جاليريا سنتر", phone:"09 238 5051", phoneLabel:"هاتف الفرع المنشور", source:"https://pibbank.com/content/branches", verified:true},
 {name:"البنك العربي", branch:"فروع نابلس", address:"يوجد للبنك فروع في نابلس ورفيديا وعسكر؛ العنوان التفصيلي ورقم كل فرع يحتاجان تحققًا من دليل البنك", phone:"02 297 8100", phoneLabel:"رقم الاتصال المنشور للبنك في فلسطين؛ ليس رقم فرع نابلس", source:"https://www.arabbank.ps/mainmenu/home/personal-banking/arab-bank-branches", verified:false},
 {name:"بنك القاهرة عمّان", branch:"فرع نابلس", address:"نابلس، مركز المدينة، الدوار الرئيسي، بناية طوقان", phone:"09 239 3001", phoneLabel:"هاتف الفرع", source:"https://www.cab.ps/ar/اتصل-بنا/", verified:true},
 {name:"بنك الإسكان للتجارة والتمويل", branch:"فرع نابلس", address:"نابلس، عمارة الحواري، دوار الحسين", phone:"09 239 3900", phoneLabel:"هاتف الفرع", source:"https://hbtf.ps/ar/branches", verified:true},
 {name:"بنك الأردن", branch:"فرع نابلس", address:"لم أتمكن من تأكيد عنوان ورقم فرع نابلس من المصدر الرسمي المتاح", phone:"1700 587 777", phoneLabel:"مركز اتصال البنك في فلسطين؛ ليس رقم فرع نابلس", source:"https://www.bankofjordan.com/", verified:false},
 {name:"البنك الأهلي الأردني", branch:"فرع نابلس", address:"نابلس، شارع المركز التجاري، عمارة العالول (تحققي من رقم الفرع قبل الزيارة)", phone:"+970 2 294 8861", phoneLabel:"رقم منشور لفرع نابلس", source:"https://www.ahli.com.ps/ar/Article/44/الفروع-وأجهزة-الصراف-الآلي", verified:false},
 {name:"البنك العقاري المصري العربي", branch:"فرع نابلس", address:"لم أتمكن من تأكيد عنوان ورقم فرع نابلس من مصدر رسمي متاح", phone:"يرجى الرجوع لدليل الفروع الرسمي", phoneLabel:"رقم الفرع غير متحقق", source:"https://www.ealb.ps/", verified:false}
];
const bankModal = document.getElementById("bankDirectoryModal");
const bankList = document.getElementById("bankDirectoryList");
const bankSearch = document.getElementById("bankDirectorySearch");
function escapeBankText(s) {
 return String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
}
function renderNablusBanks(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=nablusBankDirectory.filter(b=>(b.name+" "+b.branch+" "+b.address+" "+b.phone).toLocaleLowerCase("ar").includes(q));
 bankList.innerHTML=filtered.map(b=>{
   const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(b.name+" "+b.address+" Nablus Palestine");
   const status=b.verified ? "" : '<p class="bank-note"><i class="fa-solid fa-circle-info"></i> '+escapeBankText(b.phoneLabel)+'</p>';
   return `<article class="bank-entry">
     <h3><i class="fa-solid fa-building-columns" style="color:#119fc3;margin-left:6px"></i>${escapeBankText(b.name)} — ${escapeBankText(b.branch)}</h3>
     <p><i class="fa-solid fa-location-dot"></i> <strong>العنوان:</strong> ${escapeBankText(b.address)}</p>
     <p><i class="fa-solid fa-phone"></i> <strong>الهاتف:</strong> ${escapeBankText(b.phone)}</p>
     ${status}
     <div class="bank-actions">
       <a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a>
       <a href="${b.source}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-globe"></i> مصدر البيانات</a>
     </div>
   </article>`;
 }).join("") || '<p class="empty-note">لا توجد نتائج مطابقة.</p>';
}
function openBankDirectory() {
 renderNablusBanks("");
 bankModal.classList.add("is-open");
 bankModal.setAttribute("aria-hidden","false");
 document.body.style.overflow="hidden";
 bankSearch.value="";
 setTimeout(()=>bankSearch.focus(),80);
}
function closeBankDirectory() {
 bankModal.classList.remove("is-open");
 bankModal.setAttribute("aria-hidden","true");
 document.body.style.overflow="";
}
document.getElementById("closeBankDirectory").addEventListener("click",closeBankDirectory);
bankModal.addEventListener("click",e=>{if(e.target===bankModal)closeBankDirectory();});
document.addEventListener("keydown",e=>{if(e.key==="Escape")closeBankDirectory();});
bankSearch.addEventListener("input",()=>renderNablusBanks(bankSearch.value));
document.querySelectorAll("#educationServices .service-card").forEach(card=>{
 const title=(card.querySelector("h3")?.textContent||"").trim();
 if(title.includes("البنوك والصرافات")){
   card.addEventListener("click",e=>{
     e.preventDefault();
     openBankDirectory();
   });
 } else if(title.includes("المطاعم والمقاهي")) {
   card.addEventListener("click",e=>{
     e.preventDefault();
     openRestaurantDirectory();
   });
 } else if(title.includes("البلديات والمؤسسات")) {
   card.addEventListener("click",e=>{ e.preventDefault(); openGovernmentDirectory(); });
 } else if(title.includes("دور العبادة")) {
   card.addEventListener("click",e=>{ e.preventDefault(); openWorshipDirectory(); });
 } else if(title.includes("المعالم والساحات")) {
   card.addEventListener("click",e=>{ e.preventDefault(); openLandmarksDirectory(); });
 } else if(title.includes("مواقف السيارات")) {
   card.addEventListener("click",e=>{ e.preventDefault(); openParkingDirectory(); });
 }
});


/* دليل المطاعم والمقاهي في نابلس: الأرقام والعناوين مأخوذة من أدلة عامة ومواقع منشورة */
const nablusRestaurantDirectory = [
{name:"مطعم نوشا (Nosha Restaurant)",kind:"مطعم",address:"مقابل حديقة العائلات، نابلس",phone:"09 238 3330",source:"https://www.nosharestaurant.com/"},
{name:"مطعم ألف ليلة وليلة",kind:"مطعم",address:"شارع تونس، نابلس",phone:"09 235 1999",source:"https://www.google.com/search?q=مطعم+الف+ليلة+وليلة+نابلس"},
{name:"Orgada Burgers",kind:"مطعم",address:"شارع عبد الرحيم محمود، منطقة رفيديا، نابلس",phone:"09 235 7166",source:"https://www.google.com/search?q=Orgada+Burgers+Nablus"},
{name:"مطعم Heart Attack (جلطة)",kind:"مطعم",address:"رفيديا، بجانب المستشفى العربي التخصصي، نابلس",phone:"059 566 5960",source:"https://www.google.com/search?q=Heart+Attack+Nablus"},
{name:"مطعم ورد وكافيه",kind:"مطعم ومقهى",address:"شارع رفيديا، منطقة بيت وزن، نابلس",phone:"09 234 8573",source:"https://www.google.com/search?q=Ward+Restaurant+Cafe+Nablus"},
{name:"مطعم Solido",kind:"مطعم",address:"منطقة رفيديا، نابلس",phone:"059 888 1010",source:"https://www.google.com/search?q=Solido+Restaurant+Nablus"},
{name:"مطعم برلين (Berlin Restaurant)",kind:"مطعم",address:"شارع برلين، رفيديا، نابلس",phone:"09 234 8886",source:"https://www.google.com/search?q=Berlin+Restaurant+Nablus"},
{name:"مطعم Pizza Time",kind:"مطعم",address:"نابلس، منطقة رفيديا",phone:"1700 202 020",source:"https://www.google.com/search?q=Pizza+Time+Nablus"},
{name:"مطعم ورد الشام",kind:"مطعم",address:"شارع تل، نابلس الجديدة، قرب دوار نابلس الجديدة",phone:"059 749 0112",source:"https://www.google.com/search?q=Ward+El+Sham+Nablus"},
{name:"Veranda Lounge & Cultural Space",kind:"مقهى ومطعم",address:"شارع الأيوبيين، رفيديا، نابلس",phone:"09 235 5778",source:"https://verandapalestine.com/contact/"},
{name:"Tree House Cafe",kind:"مقهى",address:"شارع النصر، حارة الغرب، نابلس",phone:"059 783 1061",source:"https://www.google.com/search?q=Tree+House+Cafe+Nablus"},
{name:"Cafe Antique - مقهى أنتيك",kind:"مقهى",address:"شارع الناصر، نابلس",phone:"059 867 6719",source:"https://www.google.com/search?q=Cafe+Antique+Nablus"},
{name:"مقهى وكوفي شوب السلطان",kind:"مقهى",address:"شارع فلسطين، نابلس",phone:"059 909 2959",source:"https://www.google.com/search?q=مقهى+السلطان+نابلس"},
{name:"Stars & Bucks Cafe",kind:"مقهى",address:"نابلس، منطقة وسط المدينة بحسب دليل الأعمال",phone:"09 237 4224",source:"https://www.google.com/search?q=Stars+and+Bucks+Nablus"},
{name:"Crush Drinks",kind:"مقهى ومشروبات",address:"شارع رفيديا، نابلس",phone:"059 232 2500",source:"https://www.google.com/search?q=Crush+Drinks+Nablus"},
{name:"Reta Cafe",kind:"مقهى",address:"نابلس، منطقة شارع حطين بحسب دليل الأعمال",phone:"059 873 5757",source:"https://www.google.com/search?q=Reta+Cafe+Nablus"},
{name:"7Nero Cafe & Gelato",kind:"مقهى وحلويات",address:"رفيديا، نابلس",phone:"09 235 3950",source:"https://www.google.com/search?q=7Nero+Cafe+Nablus"},
{name:"Kaffeine Coffee House",kind:"مقهى",address:"طلعة علاء الدين، نابلس",phone:"09 235 5775",source:"https://www.google.com/search?q=Kaffeine+Coffee+House+Nablus"},
{name:"Pardo Cafe - باردو كافيه",kind:"مقهى",address:"رفيديا، نابلس",phone:"059 966 6621",source:"https://www.google.com/search?q=Pardo+Cafe+Nablus"},
{name:"Gloria Jean's Coffees",kind:"مقهى",address:"شارع جامعة النجاح، نابلس",phone:"059 355 5111",source:"https://www.google.com/search?q=Gloria+Jeans+Nablus"},
{name:"مقهى الهموز (Al-Hammouz Cafe)",kind:"مقهى",address:"شارع الشويترة، وسط نابلس",phone:"09 238 3667",source:"https://www.google.com/search?q=Al+Hammouz+Cafe+Nablus"},
{name:"Java Cafe - كوفي شوب جافا",kind:"مقهى",address:"شارع المنتزه، رفيديا، نابلس",phone:"09 238 7435",source:"https://www.google.com/search?q=Java+Cafe+Nablus"},
{name:"CEDARZ Gelato & Coffee House",kind:"مقهى وحلويات",address:"شارع رفيديا، قرب جامعة النجاح، نابلس",phone:"059 480 2121",source:"https://www.google.com/search?q=CEDARZ+Nablus"},
{name:"Sham Cafe - شام كافيه",kind:"مقهى",address:"رفيديا، منطقة الأكاديمية، نابلس",phone:"09 234 9859",source:"https://www.google.com/search?q=Sham+Cafe+Nablus"},
{name:"مطعم ومشاوي الزغلول",kind:"مطعم ومشاوي",address:"الشارع الرئيسي، نابلس",phone:"059 230 9435",source:"https://www.google.com/search?q=مطعم+ومشاوي+الزغلول+نابلس"},
{name:"W Restaurant",kind:"مطعم",address:"نابلس، العنوان التفصيلي عبر الخريطة",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=W+Restaurant+Nablus"},
{name:"مطعم ليمون ونعنع",kind:"مطعم",address:"نابلس، يرجى تحديد الفرع على الخريطة",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=ليمون+ونعنع+نابلس"},
{name:"مطعم بحري (Bahri Restaurant)",kind:"مطعم مأكولات بحرية",address:"شارع الاتصالات، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=Bahri+Restaurant+Nablus"},
{name:"مطعم الف ليلة وليلة - فرع شارع تونس",kind:"مطعم",address:"شارع تونس، نابلس",phone:"09 235 1999",source:"https://www.google.com/search?q=مطعم+الف+ليلة+وليلة+نابلس"},
{name:"مطعم كان ياما كان",kind:"مطعم",address:"شارع رفيديا، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=كان+ياما+كان+نابلس"},
{name:"مطعم بابل (Babel Restaurant)",kind:"مطعم",address:"بيت وزن، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=Babel+Restaurant+Nablus"},
{name:"شاورما ع كيفك",kind:"مطعم وجبات سريعة",address:"شارع رفيديا الرئيسي، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=شاورما+ع+كيفك+نابلس"},
{name:"مطعم جوري (Joury Restaurant)",kind:"مطعم",address:"تحت دريم مول، شارع الجامعة، نابلس",phone:"059 925 3566",source:"https://www.google.com/search?q=Joury+Restaurant+Nablus"},
{name:"مطعم مخلوف على الأصل",kind:"مطعم",address:"الفرع الأول، منطقة المخفية مقابل الصحة، نابلس",phone:"056 978 5239",source:"https://www.google.com/search?q=مطعم+مخلوف+على+الأصل+نابلس"},
{name:"مطعم شرف وأولاده",kind:"مطعم",address:"شارع النصر، نابلس",phone:"059 911 5886",source:"https://www.google.com/search?q=مطعم+شرف+وأولاده+نابلس"},
{name:"مطعم أبو ياسر",kind:"مطعم",address:"شارع فيصل، مقابل تكسي المدينة، نابلس",phone:"059 514 0014",source:"https://www.google.com/search?q=مطعم+أبو+ياسر+نابلس"},
{name:"مستر بروست (Mr. Broast)",kind:"مطعم وجبات سريعة",address:"شارع مخيم العين، نابلس",phone:"09 238 5170",source:"https://www.google.com/search?q=Mr+Broast+Nablus"},
{name:"كافتيريا الصمود",kind:"كافتيريا",address:"مقابل جامعة النجاح، الحرم الجامعي القديم، نابلس",phone:"059 975 6595",source:"https://www.google.com/search?q=كافتيريا+الصمود+نابلس"},
{name:"مطعم وطابون الوليد",kind:"مطعم ومخبز",address:"شارع سفيان، مقابل بنك فلسطين، نابلس",phone:"059 928 6360",source:"https://www.google.com/search?q=مطعم+وطابون+الوليد+نابلس"},
{name:"مطعم المطبخ العربي",kind:"مطعم",address:"رفيديا البلد، نابلس",phone:"09 234 0567",source:"https://www.google.com/search?q=المطبخ+العربي+نابلس"},
{name:"Lega Cafe",kind:"مقهى",address:"شارع رفيديا الرئيسي، نابلس",phone:"056 914 1113",source:"https://www.google.com/search?q=Lega+Cafe+Nablus"},
{name:"مقهى ريم البوادي",kind:"مقهى",address:"شارع الجامعة، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=مقهى+ريم+البوادي+نابلس"},
{name:"مقهى Jasmine Cafe Nablus",kind:"مقهى",address:"نابلس، يرجى التحقق من الموقع الدقيق",phone:"09 234 6122",source:"https://www.google.com/search?q=Jasmine+Cafe+Nablus"},
{name:"مقهى كزدورة (Kazdoora - Corn & More)",kind:"مقهى ومأكولات خفيفة",address:"رفيديا، عمارة بشار الصيفي، قرب الاتصالات، نابلس",phone:"يرجى التحقق من رقم الهاتف",source:"https://www.google.com/maps/search/?api=1&query=Kazdoora+Nablus"},
{name:"مقهى ميلانو (Milano Cafe)",kind:"مقهى",address:"قرب جامعة النجاح، الحرم القديم، نابلس",phone:"056 965 6576",source:"https://www.google.com/search?q=Milano+Cafe+Nablus"},
{name:"مقهى فوانيس (Fawanees Cafe)",kind:"مقهى",address:"شارع جامعة النجاح، الحرم القديم، نابلس",phone:"059 981 6385",source:"https://www.google.com/search?q=Fawanees+Cafe+Nablus"},
{name:"مقهى Sole Cafe",kind:"مقهى",address:"رفيديا، شارع جنيد، عمارة صيفي، نابلس",phone:"09 234 4772",source:"https://www.google.com/search?q=Sole+Cafe+Nablus"},
{name:"مقهى The Gate Cafe - البوابة",kind:"مقهى",address:"شارع النجاح القديم قرب نادي حطين، نابلس",phone:"059 385 7350",source:"https://www.google.com/search?q=The+Gate+Cafe+Nablus"},
{name:"مقهى Aroma Cafe",kind:"مقهى",address:"شارع النجاح، نابلس",phone:"059 865 2435",source:"https://www.google.com/search?q=Aroma+Cafe+Nablus"},
{name:"مقهى Kiwi Café - كيوي كافيه",kind:"مقهى",address:"شارع ابن رشد، نابلس",phone:"059 898 8291",source:"https://www.google.com/search?q=Kiwi+Cafe+Nablus"}
];

/* دليل البلديات والمؤسسات الفلسطينية: لا يتضمن مدارس أو جامعات. تحققي من بيانات التواصل من الجهة الرسمية. */
const palestinianGovernmentDirectory = [
{name:"بلدية نابلس",kind:"بلدية",address:"نابلس، وسط المدينة",source:"https://www.nablus.org/"},
{name:"بلدية رام الله",kind:"بلدية",address:"رام الله، وسط المدينة",source:"https://www.ramallah.ps/"},
{name:"بلدية البيرة",kind:"بلدية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.albireh.org/"},
{name:"بلدية بيت لحم",kind:"بلدية",address:"بيت لحم، وسط المدينة",source:"https://www.bethlehem-city.org/"},
{name:"بلدية الخليل",kind:"بلدية",address:"الخليل، وسط المدينة",source:"https://www.hebron-city.ps/"},
{name:"بلدية جنين",kind:"بلدية",address:"جنين، وسط المدينة",source:"https://www.jenin-city.org/"},
{name:"بلدية طولكرم",kind:"بلدية",address:"طولكرم، وسط المدينة",source:"https://www.tulkarm.gov.ps/"},
{name:"بلدية قلقيلية",kind:"بلدية",address:"قلقيلية، وسط المدينة",source:"https://www.qalqiliya.gov.ps/"},
{name:"بلدية سلفيت",kind:"بلدية",address:"سلفيت، وسط المدينة",source:"https://www.salfeet.org/"},
{name:"بلدية طوباس",kind:"بلدية",address:"طوباس، وسط المدينة",source:"https://www.tubas.ps/"},
{name:"بلدية أريحا",kind:"بلدية",address:"أريحا، وسط المدينة",source:"https://www.jericho-city.org/"},
{name:"بلدية غزة",kind:"بلدية",address:"مدينة غزة",source:"https://www.mogaza.org/"},
{name:"بلدية خانيونس",kind:"بلدية",address:"خانيونس، قطاع غزة",source:"https://www.khanyounis.mun.ps/"},
{name:"بلدية دير البلح",kind:"بلدية",address:"دير البلح، قطاع غزة",source:"https://www.deir-albalah.gov.ps/"},
{name:"بلدية رفح",kind:"بلدية",address:"رفح، قطاع غزة",source:"https://www.rafah-mun.ps/"},
{name:"بلدية بيت جالا",kind:"بلدية",address:"بيت جالا، محافظة بيت لحم",source:"https://www.beitjala-city.org/"},
{name:"بلدية بيت ساحور",kind:"بلدية",address:"بيت ساحور، محافظة بيت لحم",source:"https://www.beitsahour.org/"},
{name:"بلدية بيتونيا",kind:"بلدية",address:"بيتونيا، محافظة رام الله والبيرة",source:"https://www.bitunia.mun.ps/"},
{name:"بلدية دورا",kind:"بلدية",address:"دورا، محافظة الخليل",source:"https://www.dura.ps/"},
{name:"بلدية يطا",kind:"بلدية",address:"يطا، محافظة الخليل",source:"https://www.yatta-mun.org/"},
{name:"بلدية حلحول",kind:"بلدية",address:"حلحول، محافظة الخليل",source:"https://www.halhul.org/"},
{name:"بلدية عنبتا",kind:"بلدية",address:"عنبتا، محافظة طولكرم",source:"https://anabta.org/"},
{name:"بلدية قباطية",kind:"بلدية",address:"قباطية، محافظة جنين",source:"https://www.qabatia.ps/"},
{name:"بلدية عرابة",kind:"بلدية",address:"عرابة، محافظة جنين",source:"https://arraba.ps/"},
{name:"بلدية بيت فوريك",kind:"بلدية",address:"بيت فوريك، محافظة نابلس",source:"https://www.google.com/search?q=بلدية+بيت+فوريك+الموقع+الرسمي"},
{name:"وزارة الحكم المحلي",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"http://www.molg.pna.ps/"},
{name:"وزارة الداخلية",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"http://www.moi.pna.ps/"},
{name:"وزارة الصحة الفلسطينية",kind:"مؤسسة حكومية",address:"رام الله، مع خدمات ومديريات في المحافظات",source:"https://www.moh.ps/"},
{name:"وزارة المالية",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.pmof.ps/"},
{name:"وزارة الاقتصاد الوطني",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.mne.gov.ps/"},
{name:"وزارة النقل والمواصلات",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.mot.gov.ps/"},
{name:"وزارة الأشغال العامة والإسكان",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.mpwh.pna.ps/"},
{name:"وزارة الزراعة",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.moa.pna.ps/"},
{name:"وزارة السياحة والآثار",kind:"مؤسسة حكومية",address:"بيت لحم / رام الله، بحسب الإدارة",source:"https://travelpalestine.ps/"},
{name:"وزارة الثقافة",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.moc.pna.ps/"},
{name:"وزارة الأوقاف والشؤون الدينية",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.pal-wakf.ps/"},
{name:"وزارة التنمية الاجتماعية",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.mosa.pna.ps/"},
{name:"وزارة العمل",kind:"مؤسسة حكومية",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.mol.gov.ps/"},
{name:"وزارة الخارجية والمغتربين",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.mofa.pna.ps/"},
{name:"وزارة العدل",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.moj.pna.ps/"},
{name:"سلطة الأراضي الفلسطينية",kind:"مؤسسة حكومية",address:"رام الله، مع مديريات في المحافظات",source:"http://www.pla.pna.ps/"},
{name:"سلطة المياه الفلسطينية",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.pwa.ps/"},
{name:"سلطة النقد الفلسطينية",kind:"مؤسسة عامة",address:"رام الله، المقر المركزي",source:"https://www.pma.ps/"},
{name:"الجهاز المركزي للإحصاء الفلسطيني",kind:"مؤسسة عامة",address:"رام الله، حي المصايف",source:"https://www.pcbs.gov.ps/"},
{name:"لجنة الانتخابات المركزية",kind:"مؤسسة عامة",address:"البيرة، محافظة رام الله والبيرة",source:"https://www.elections.ps/"},
{name:"ديوان الموظفين العام",kind:"مؤسسة حكومية",address:"رام الله، المقر المركزي",source:"https://www.diwan.ps/"},
{name:"ديوان الرقابة المالية والإدارية",kind:"مؤسسة رقابية",address:"رام الله، المقر المركزي",source:"https://www.saacb.ps/"},
{name:"النيابة العامة الفلسطينية",kind:"مؤسسة قضائية",address:"رام الله، المقر المركزي",source:"https://www.pgp.ps/"},
{name:"هيئة سوق رأس المال الفلسطينية",kind:"مؤسسة رقابية",address:"رام الله، المقر المركزي",source:"https://www.pcma.ps/"},
{name:"صندوق تطوير وإقراض الهيئات المحلية",kind:"مؤسسة عامة",address:"رام الله، المقر المركزي",source:"https://www.mdlf.org.ps/"},
];
/* دليل دور العبادة في نابلس؛ الأسماء جُمعت من أدلة عامة ومراجع سياحية، وقد تختلف التهجئة المحلية لبعض الأسماء. */
const nablusWorshipDirectory = [
{name:"الجامع الصلاحي الكبير (الجامع الكبير)",kind:"مسجد",address:"البلدة القديمة، نابلس"},
{name:"مسجد النصر",kind:"مسجد",address:"ساحة الشهداء، البلدة القديمة، نابلس"},
{name:"مسجد الحنبلي",kind:"مسجد",address:"امتداد سوق الحدادين، البلدة القديمة، نابلس"},
{name:"مسجد الخضر",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد الساطون",kind:"مسجد",address:"حي الياسمينة، البلدة القديمة، نابلس"},
{name:"مسجد البيك",kind:"مسجد",address:"البلدة القديمة، نابلس"},
{name:"مسجد التينة",kind:"مسجد",address:"حي القريون، البلدة القديمة، نابلس"},
{name:"مسجد الأنبياء",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد السلام",kind:"مسجد",address:"شارع المنتزه، نابلس"},
{name:"مسجد الإمام علي",kind:"مسجد",address:"شارع المأمون، نابلس"},
{name:"مسجد الروضة",kind:"مسجد",address:"رفيديا، نابلس"},
{name:"مسجد رفيديا",kind:"مسجد",address:"شارع رفيديا، نابلس"},
{name:"مسجد صلاح الدين الأيوبي",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد الحاج نمر النابلسي",kind:"مسجد",address:"شارع الملك فيصل، نابلس"},
{name:"مسجد الحاجة كوثر بدران",kind:"مسجد",address:"شارع بليبوس، نابلس"},
{name:"مسجد محمد الحنبلي",kind:"مسجد",address:"شارع الكرمل، نابلس"},
{name:"مسجد عجعج",kind:"مسجد",address:"رأس العين، نابلس"},
{name:"مسجد عائشة",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد عمر بن الخطاب",kind:"مسجد",address:"امتداد شارع السكة، نابلس"},
{name:"مسجد خالد بن الوليد",kind:"مسجد",address:"شارع النصرة، نابلس"},
{name:"مسجد سعد بن أبي وقاص",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد فاطمة الزهراء",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد النور",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد البخاري",kind:"مسجد",address:"مدينة نابلس"},
{name:"مسجد مصعب بن عمير",kind:"مسجد",address:"مخيم عسكر، نابلس"},
{name:"كنيسة بئر يعقوب (كنيسة القديسة فوتيني)",kind:"كنيسة أرثوذكسية",address:"منطقة بئر يعقوب، شرق نابلس"},
{name:"كنيسة العذراء مريم",kind:"كنيسة",address:"مدينة نابلس"},
{name:"كنيسة الروم الأرثوذكس في البلدة القديمة",kind:"كنيسة أرثوذكسية",address:"البلدة القديمة، نابلس"},
{name:"كنيسة القديس يوستينوس",kind:"كنيسة",address:"مدينة نابلس؛ يُرجى التحقق من الموقع الدقيق"}
];
const worshipModal=document.getElementById("worshipDirectoryModal");
const worshipList=document.getElementById("worshipDirectoryList");
const worshipSearch=document.getElementById("worshipDirectorySearch");
function renderWorshipDirectory(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=nablusWorshipDirectory.filter(r=>(r.name+" "+r.kind+" "+r.address).toLocaleLowerCase("ar").includes(q));
 worshipList.innerHTML=filtered.map(r=>{
  const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(r.name+" "+r.address+" Nablus Palestine");
  return `<article class="government-entry"><span class="government-kind">${escapeGovernmentText(r.kind)}</span><h3><i class="fa-solid fa-place-of-worship" style="color:#119fc3;margin-left:6px"></i>${escapeGovernmentText(r.name)}</h3><p><i class="fa-solid fa-location-dot" style="color:#119fc3;margin-left:6px"></i><strong>الموقع:</strong> ${escapeGovernmentText(r.address)}</p><div class="government-actions"><a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a></div></article>`;
 }).join("") || '<p class="empty-note">لا توجد نتائج مطابقة لبحثك.</p>';
}
function openWorshipDirectory(){renderWorshipDirectory("");worshipModal.classList.add("is-open");worshipModal.setAttribute("aria-hidden","false");document.body.style.overflow="hidden";worshipSearch.value="";setTimeout(()=>worshipSearch.focus(),80);}
function closeWorshipDirectory(){worshipModal.classList.remove("is-open");worshipModal.setAttribute("aria-hidden","true");document.body.style.overflow="";}
document.getElementById("closeWorshipDirectory").addEventListener("click",closeWorshipDirectory);
worshipModal.addEventListener("click",e=>{if(e.target===worshipModal)closeWorshipDirectory();});
worshipSearch.addEventListener("input",()=>renderWorshipDirectory(worshipSearch.value));



/* دليل إرشادي لمواقف ومناطق الاصطفاف في نابلس؛ تأكدي محليًا من التوفر والرسوم. */
const nablusParkingDirectory = [
{name:"مواقف وسط البلد",kind:"مواقف عامة / تجارية",address:"وسط مدينة نابلس، بالقرب من الأسواق الرئيسية"},
{name:"موقف المجمع التجاري",kind:"موقف سيارات قرب المجمع التجاري",address:"منطقة المجمع التجاري، نابلس؛ الموقع"},
{name:"موقف الستي مول",kind:"موقف سيارات قرب الستي مول",address:"الستي مول، نابلس؛ الموقع والتوفر "},
{name:"مواقف منطقة الدوار",kind:"مواقف قريبة من مركز المدينة",address:"منطقة دوار الشهداء، نابلس"},
{name:"مواقف البلدة القديمة",kind:"مواقف محيطة بالمنطقة التاريخية",address:"مداخل البلدة القديمة في نابلس؛ قد تكون بعض الشوارع ضيقة أو مخصصة للمشاة"},
{name:"مواقف شارع رفيديا",kind:"مواقف تجارية",address:"شارع رفيديا، غرب مدينة نابلس"},
{name:"مواقف شارع الجامعة",kind:"مواقف قرب المؤسسات التعليمية",address:"محيط شارع الجامعة، نابلس"},
{name:"مواقف المستشفيات في نابلس",kind:"مواقف قرب المرافق الصحية",address:"بحسب المستشفى؛ يُرجى اتباع اللوحات والتعليمات عند الموقع"},
{name:"مواقف منطقة شارع فيصل",kind:"مواقف وسط المدينة",address:"محيط شارع فيصل، نابلس"},
{name:"مواقف منطقة شارع حيفا",kind:"مواقف تجارية وخدمية",address:"شارع حيفا، نابلس"},
{name:"مواقف منطقة المخفية",kind:"مواقف محلية",address:"منطقة المخفية، نابلس"},
{name:"مواقف قرب حديقة جمال عبد الناصر",kind:"مواقف قرب حديقة عامة",address:"محيط حديقة جمال عبد الناصر، نابلس"}
];
const parkingModal=document.getElementById("parkingDirectoryModal");
const parkingList=document.getElementById("parkingDirectoryList");
const parkingSearch=document.getElementById("parkingDirectorySearch");
function renderParkingDirectory(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=nablusParkingDirectory.filter(r=>(r.name+" "+r.kind+" "+r.address).toLocaleLowerCase("ar").includes(q));
 parkingList.innerHTML=filtered.map(r=>{
  const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(r.name+"، "+r.address);
  return `<article class="government-entry"><span class="government-kind">${escapeGovernmentText(r.kind)}</span><h3><i class="fa-solid fa-square-parking" style="color:#119fc3;margin-left:6px"></i>${escapeGovernmentText(r.name)}</h3><p><i class="fa-solid fa-location-dot" style="color:#119fc3;margin-left:6px"></i><strong>الموقع التقريبي:</strong> ${escapeGovernmentText(r.address)}</p><div class="government-actions"><a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> البحث عن الموقع على الخريطة</a></div></article>`;
 }).join("") || '<p class="empty-note">ما لقينا نتائج مطابقة لبحثك.</p>';
}
function openParkingDirectory(){renderParkingDirectory("");parkingModal.classList.add("is-open");parkingModal.setAttribute("aria-hidden","false");document.body.style.overflow="hidden";parkingSearch.value="";setTimeout(()=>parkingSearch.focus(),80);}
function closeParkingDirectory(){parkingModal.classList.remove("is-open");parkingModal.setAttribute("aria-hidden","true");document.body.style.overflow="";}
document.getElementById("closeParkingDirectory").addEventListener("click",closeParkingDirectory);
parkingModal.addEventListener("click",e=>{if(e.target===parkingModal)closeParkingDirectory();});
parkingSearch.addEventListener("input",()=>renderParkingDirectory(parkingSearch.value));
document.addEventListener("keydown",e=>{if(e.key==="Escape" && parkingModal.classList.contains("is-open"))closeParkingDirectory();});

/* معالم وساحات معروفة في نابلس؛ روابط الخرائط تستخدم البحث بالاسم لتحديد الموقع. */
const nablusLandmarksDirectory = [
{name:"دوار الشهداء",kind:"ساحة عامة",address:"وسط مدينة نابلس"},
{name:"ميدان الساعة",kind:"معلم وساحة",address:"وسط البلد، نابلس"},
{name:"البلدة القديمة في نابلس",kind:"منطقة تراثية",address:"وسط مدينة نابلس"},
{name:"خان الوكالة",kind:"معلم تاريخي",address:"البلدة القديمة، نابلس"},
{name:"حمام السمرة",kind:"معلم تراثي",address:"البلدة القديمة، نابلس"},
{name:"مصنع الصابون النابلسي التقليدي",kind:"معلم تراثي",address:"البلدة القديمة، نابلس"},
{name:"سوق القيسارية",kind:"سوق تراثي",address:"البلدة القديمة، نابلس"},
{name:"سوق الذهب",kind:"سوق ومعلم محلي",address:"البلدة القديمة، نابلس"},
{name:"سوق الخضار القديم",kind:"سوق محلي",address:"البلدة القديمة، نابلس"},
{name:"قصر عبد الهادي",kind:"معلم تاريخي",address:"البلدة القديمة، نابلس"},
{name:"سبيل الماء العثماني",kind:"معلم تراثي",address:"البلدة القديمة، نابلس"},
{name:"مقبرة الشهداء",kind:"معلم تذكاري",address:"نابلس"},
{name:"جبل جرزيم",kind:"معلم طبيعي وتاريخي",address:"جنوب مدينة نابلس"},
{name:"جبل عيبال",kind:"معلم طبيعي",address:"شمال مدينة نابلس"},
{name:"منتزه سما نابلس",kind:"منتزه وإطلالة",address:"مرتفعات نابلس"},
{name:"حديقة العائلات",kind:"حديقة عامة",address:"نابلس"},
{name:"حديقة جمال عبد الناصر",kind:"حديقة عامة",address:"نابلس"},
{name:"منتزه بلدية نابلس",kind:"منتزه عام",address:"نابلس"},
{name:"مركز المدينة التجاري",kind:"منطقة عامة",address:"وسط مدينة نابلس"},
{name:"منطقة رفيديا",kind:"منطقة حيوية",address:"غرب مدينة نابلس"}
];
const landmarksModal=document.getElementById("landmarksDirectoryModal");
const landmarksList=document.getElementById("landmarksDirectoryList");
const landmarksSearch=document.getElementById("landmarksDirectorySearch");
function renderLandmarksDirectory(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=nablusLandmarksDirectory.filter(r=>(r.name+" "+r.kind+" "+r.address).toLocaleLowerCase("ar").includes(q));
 landmarksList.innerHTML=filtered.map(r=>{
  const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(r.name+"، "+r.address);
  return `<article class="government-entry"><span class="government-kind">${escapeGovernmentText(r.kind)}</span><h3><i class="fa-solid fa-monument" style="color:#119fc3;margin-left:6px"></i>${escapeGovernmentText(r.name)}</h3><p><i class="fa-solid fa-location-dot" style="color:#119fc3;margin-left:6px"></i><strong>الموقع:</strong> ${escapeGovernmentText(r.address)}</p><div class="government-actions"><a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a></div></article>`;
 }).join("") || '<p class="government-empty">ما لقينا نتائج مطابقة لبحثك.</p>';
}
function openLandmarksDirectory(){renderLandmarksDirectory("");landmarksModal.classList.add("is-open");landmarksModal.setAttribute("aria-hidden","false");document.body.style.overflow="hidden";landmarksSearch.value="";setTimeout(()=>landmarksSearch.focus(),80);}
function closeLandmarksDirectory(){landmarksModal.classList.remove("is-open");landmarksModal.setAttribute("aria-hidden","true");document.body.style.overflow="";}
document.getElementById("closeLandmarksDirectory").addEventListener("click",closeLandmarksDirectory);
landmarksModal.addEventListener("click",e=>{if(e.target===landmarksModal)closeLandmarksDirectory();});
landmarksSearch.addEventListener("input",()=>renderLandmarksDirectory(landmarksSearch.value));

const governmentModal = document.getElementById("governmentDirectoryModal");
const governmentList = document.getElementById("governmentDirectoryList");
const governmentSearch = document.getElementById("governmentDirectorySearch");
function escapeGovernmentText(s) { return String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c])); }
function renderGovernmentDirectory(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=palestinianGovernmentDirectory.filter(r=>(r.name+" "+r.kind+" "+r.address).toLocaleLowerCase("ar").includes(q));
 governmentList.innerHTML=filtered.map(r=>{
   const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(r.name+" "+r.address+" Palestine");
   return `<article class="government-entry">
     <span class="government-kind">${escapeGovernmentText(r.kind)}</span>
     <h3><i class="fa-solid fa-landmark" style="color:#119fc3;margin-left:6px"></i>${escapeGovernmentText(r.name)}</h3>
     <p><i class="fa-solid fa-location-dot" style="color:#119fc3;margin-left:6px"></i><strong>العنوان:</strong> ${escapeGovernmentText(r.address)}</p>
     <p><i class="fa-solid fa-circle-info" style="color:#119fc3;margin-left:6px"></i>للتفاصيل وأرقام التواصل المحدثة، راجعي الموقع الرسمي للجهة.</p>
     <div class="government-actions">
       <a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a>
       <a href="${r.source}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-globe"></i> الموقع / معلومات الجهة</a>
     </div>
   </article>`;
 }).join("") || '<p class="empty-note">لا توجد نتائج مطابقة لبحثك.</p>';
}
function openGovernmentDirectory() {
 renderGovernmentDirectory(""); governmentModal.classList.add("is-open"); governmentModal.setAttribute("aria-hidden","false"); document.body.style.overflow="hidden"; governmentSearch.value=""; setTimeout(()=>governmentSearch.focus(),80);
}
function closeGovernmentDirectory() { governmentModal.classList.remove("is-open"); governmentModal.setAttribute("aria-hidden","true"); document.body.style.overflow=""; }
document.getElementById("closeGovernmentDirectory").addEventListener("click",closeGovernmentDirectory);
governmentModal.addEventListener("click",e=>{if(e.target===governmentModal)closeGovernmentDirectory();});
governmentSearch.addEventListener("input",()=>renderGovernmentDirectory(governmentSearch.value));

const restaurantModal = document.getElementById("restaurantDirectoryModal");
const restaurantList = document.getElementById("restaurantDirectoryList");
const restaurantSearch = document.getElementById("restaurantDirectorySearch");
function escapeRestaurantText(s) {
 return String(s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
}
function renderNablusRestaurants(query="") {
 const q=query.trim().toLocaleLowerCase("ar");
 const filtered=nablusRestaurantDirectory.filter(r=>(r.name+" "+r.kind+" "+r.address+" "+r.phone).toLocaleLowerCase("ar").includes(q));
 restaurantList.innerHTML=filtered.map(r=>{
   const mapUrl="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent(r.name+" "+r.address+" Nablus Palestine");
   return `<article class="restaurant-entry">
     <span class="restaurant-kind">${escapeRestaurantText(r.kind)}</span>
     <h3><i class="fa-solid fa-utensils" style="color:#119fc3;margin-left:6px"></i>${escapeRestaurantText(r.name)}</h3>
     <p><i class="fa-solid fa-location-dot" style="color:#119fc3;margin-left:6px"></i><strong>العنوان:</strong> ${escapeRestaurantText(r.address)}</p>
     <p><i class="fa-solid fa-phone" style="color:#119fc3;margin-left:6px"></i><strong>الهاتف:</strong> ${escapeRestaurantText(r.phone)}</p>
     <div class="restaurant-actions">
       <a href="${mapUrl}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map-location-dot"></i> عرض الموقع على الخريطة</a>
       <a href="${r.source}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-circle-info"></i> معلومات إضافية</a>
     </div>
   </article>`;
 }).join("") || '<p class="empty-note">لا توجد نتائج مطابقة لبحثك.</p>';
}
function openRestaurantDirectory() {
 renderNablusRestaurants("");
 restaurantModal.classList.add("is-open");
 restaurantModal.setAttribute("aria-hidden","false");
 document.body.style.overflow="hidden";
 restaurantSearch.value="";
 setTimeout(()=>restaurantSearch.focus(),80);
}
function closeRestaurantDirectory() {
 restaurantModal.classList.remove("is-open");
 restaurantModal.setAttribute("aria-hidden","true");
 document.body.style.overflow="";
}
document.getElementById("closeRestaurantDirectory").addEventListener("click",closeRestaurantDirectory);
restaurantModal.addEventListener("click",e=>{if(e.target===restaurantModal)closeRestaurantDirectory();});
restaurantSearch.addEventListener("input",()=>renderNablusRestaurants(restaurantSearch.value));


</script>

</body>

</html>