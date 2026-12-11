<?php
session_start();

/* =========================================
   بيانات المستخدم - بدون قاعدة بيانات
========================================= */

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$userName = "زائر";
$userRole = "مواطن";

/* =========================================
   الأقسام التعليمية
========================================= */

$sections = [
    "schools" => [
        "المدارس",
        "استعرض المدارس ومعلوماتها.",
        "fa-school",
        "images/schools.jpg"
    ],

    "universities" => [
        "الجامعات",
        "معلومات الجامعات والتخصصات الجامعية.",
        "fa-graduation-cap",
        "images/universities.jpg"
    ],

    "colleges" => [
        "الكليات",
        "تعرّف على الكليات والبرامج الأكاديمية.",
        "fa-building-columns",
        "images/universities.jpg"
    ],

    "courses" => [
        "الدورات التدريبية",
        "تعرّف على الدورات ومعلوماتها.",
        "fa-book-open",
        "images/courses.jpg"
    ],

    "libraries" => [
        "المكتبات",
        "استكشف المكتبات ومصادر التعلّم.",
        "fa-book",
        "images/libraries.jpg"
    ],

    "scholarships" => [
        "المنح والمساعدات",
        "معلومات إرشادية عن المنح والمساعدات التعليمية.",
        "fa-award",
        "images/scholarships.jpg"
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

$placeholderData = [

    "universities" => [
        [
            "جامعة بيرزيت",
            "رام الله والبيرة",
            "جامعة فلسطينية تقدم برامج في مجالات متعددة. يرجى التحقق من التخصصات وشروط القبول من الجامعة مباشرة."
        ],
        [
            "جامعة النجاح الوطنية",
            "نابلس",
            "مؤسسة تعليم عالٍ تقدم برامج أكاديمية متنوعة. التخصصات وشروط القبول تخضع لإعلانات الجامعة."
        ],
        [
            "جامعة القدس",
            "القدس",
            "جامعة فلسطينية تضم برامج أكاديمية في مجالات مختلفة."
        ]
    ],

    "colleges" => [
        [
            "كلية مجتمع",
            "برامج الدبلوم",
            "مثال تعريفي لبرامج الدبلوم والتدريب المهني. تحققي من المؤسسة قبل التقديم."
        ],
        [
            "كلية تقنية",
            "التكنولوجيا",
            "مثال تعريفي لبرامج تقنية ومهنية."
        ]
    ],

    "courses" => [
        [
            "أساسيات الحاسوب",
            "4 أسابيع",
            "دورة تعريفية مقترحة؛ موعدها ورسومها بحاجة إلى تأكيد من الجهة المقدمة."
        ],
        [
            "اللغة الإنجليزية",
            "8 أسابيع",
            "دورة لغوية مقترحة؛ توافرها غير مؤكد."
        ],
        [
            "البرمجة للمبتدئين",
            "6 أسابيع",
            "محتوى تدريبي مقترح للمبتدئين."
        ]
    ],

    "libraries" => [
        [
            "مكتبة عامة",
            "المطالعة والبحث",
            "بيانات تعريفية توضيحية؛ أضيفي العنوان وساعات الدوام بعد التحقق."
        ],
        [
            "مكتبة جامعية",
            "مصادر أكاديمية",
            "مصادر تعليمية ومراجع للطلاب."
        ]
    ],

    "scholarships" => [
        [
            "منح التفوق الأكاديمي",
            "للطلبة المتفوقين",
            "تختلف الشروط والمواعيد حسب الجهة المانحة؛ تحققي من الإعلان الرسمي."
        ],
        [
            "المساعدات المالية",
            "حسب معايير الاستحقاق",
            "قد تطلب الجهة وثائق دخل ونتائج دراسية؛ الشروط تختلف من جهة لأخرى."
        ]
    ]

];

/* لا نحتفظ بأسماء مدارس يدويًا؛ نوجّه الزائر إلى الدليل الرسمي. */

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>منطقة التعليم | Smart City</title>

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

        /* إخفاء العمود الإضافي بالكامل */
        .right-column {
            display: none !important;
        }

        /* بطاقات تعليم أصغر */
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
        }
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

    </style>

</head>
<body>

<style>
/* =========================================
   الهيدر الجديد للمنطقة التعليمية
========================================= */

.residential-hero.education-hero {
    position: relative;
    width: 100%;
    min-height: 285px;
    padding: 35px 30px;
    box-sizing: border-box;
    overflow: hidden;
    border-radius: 20px;
    background:
        radial-gradient(circle at 15% 20%, rgba(53,217,255,.17), transparent 35%),
        linear-gradient(125deg, #061a30 0%, #07365a 55%, #03162a 100%);
    border: 1px solid rgba(53,217,255,.45);
    box-shadow: 0 12px 30px rgba(0,0,0,.25);
}

.education-hero .hero-overlay {
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at 85% 80%, rgba(53,217,255,.12), transparent 35%);
}

.education-hero .hero-content {
    position: relative;
    z-index: 2;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.education-hero .hero-title {
    display: flex;
    align-items: center;
    gap: 18px;
}

.education-hero .home-icon {
    width: 78px;
    height: 78px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 22px;
    background: #35d9ff;
    color: #03223b;
    font-size: 36px;
    box-shadow: 0 0 28px rgba(53,217,255,.25);
}

.education-hero .hero-text h1 {
    color: #fff;
    font-size: 34px;
    font-weight: 900;
    margin: 0 0 10px;
}

.education-hero .hero-text p {
    color: #c5e6f5;
    font-size: 15px;
    line-height: 1.9;
    margin: 0;
}

.education-hero .hero-slogan {
    display: flex;
    gap: 10px;
    margin-top: 17px;
    color: #35d9ff;
    font-size: 13px;
    font-weight: 800;
    direction: ltr;
    justify-content: flex-end;
}

.education-hero .education-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-top: 25px;
}

.education-hero .education-stat {
    padding: 13px 10px;
    text-align: center;
    border-radius: 13px;
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(53,217,255,.2);
}

.education-hero .education-stat strong {
    display: block;
    color: #35d9ff;
    font-size: 23px;
    font-weight: 900;
    margin-bottom: 5px;
}

.education-hero .education-stat span {
    color: #e4f5ff;
    font-size: 12px;
}

@media(max-width:700px) {
    .residential-hero.education-hero {
        padding: 25px 16px;
    }

    .education-hero .hero-text h1 {
        font-size: 25px;
    }

    .education-hero .hero-text p {
        font-size: 13px;
    }

    .education-hero .home-icon {
        width: 62px;
        height: 62px;
        font-size: 28px;
    }

    .education-hero .education-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>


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

        <a href="education.php" class="active">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>منطقة التعليم</span>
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
                placeholder="ابحث عن قسم تعليمي..."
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

            <!-- الهيدر الجديد للمنطقة التعليمية -->

            <section class="residential-hero education-hero">

                <div class="hero-overlay"></div>

                <div class="hero-content">

                    <div class="hero-title">

                        <div class="home-icon">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>

                        <div class="hero-text">

                            <h1>منطقة التعليم</h1>

                            <p>
                                اكتشف عالمًا من المعرفة والتعلم،
                                واستفد من الخدمات التعليمية المتكاملة
                                لبناء مستقبل أفضل.
                            </p>

                        </div>

                    </div>

                    <div class="hero-slogan">
                        <span>Smart Learning</span>
                        <span>Bright Future</span>
                    </div>

                    <div class="education-stats">

                        <div class="education-stat">
                            <strong>35</strong>
                            <span>مدرسة</span>
                        </div>

                        <div class="education-stat">
                            <strong>6</strong>
                            <span>جامعات وكليات</span>
                        </div>

                        <div class="education-stat">
                            <strong>18</strong>
                            <span>برنامج تعليمي</span>
                        </div>

                        <div class="education-stat">
                            <strong>12,800</strong>
                            <span>طالب وطالبة</span>
                        </div>

                    </div>

                </div>

            </section>


            <!-- عنوان الخدمات -->

            <div class="section-heading">

                <div>
                    <h2>خدمات المنطقة التعليمية</h2>
                    <span></span>
                </div>

                <p>كل ما تحتاجه للتعلم في مكان واحد</p>

            </div>


            <!-- بطاقات الأقسام -->

            <?php if ($activeSection === ""): ?>

                <section class="services-grid" id="educationServices">

                    <?php foreach ($sections as $key => $section): ?>

                        <a
                            href="<?= $key === "schools" ? 'https://eschool.edu.ps/nablus' : ($key === "universities" ? 'https://www.mohe.pna.ps/Higher-Education/Institutions/Universities' : ($key === "colleges" ? 'https://www.mohe.pna.ps/Higher-Education/Institutions/University-Colleges' : ($key === "courses" ? 'https://moe.edu.ps/centers' : ($key === "libraries" ? 'https://www.noor-book.com/' : ($key === "scholarships" ? 'https://www.mohe.pna.ps/scholarships/P' : 'education.php?section=' . e($key) . '#sectionContent'))))) ?>"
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
                    لا توجد أقسام مطابقة لبحثك.
                </p>
                            <?php else: ?>

                <!-- تفاصيل القسم المختار -->

                <section class="education-panel" id="sectionContent">

                    <div class="panel-heading">

                        <h2>
                            <i class="fa-solid <?= e($sections[$activeSection][2]) ?>"></i>

                            <?= e($sections[$activeSection][0]) ?>
                        </h2>

                        <a class="back-btn" href="education.php">

                            <i class="fa-solid fa-arrow-right"></i>

                            العودة للأقسام

                        </a>

                    </div>


                    <?php if ($activeSection === "schools"): ?>

                        <p>
                            للوصول إلى معلومات المدارس وتفاصيلها المحدثة، استخدمي الأدلة الرسمية مباشرةً بدلًا من عرض أسماء قديمة أو غير مكتملة داخل المدينة الذكية.
                        </p>

                        <div class="official-schools-panel">

                            <div class="official-schools-icon">
                                <i class="fa-solid fa-school"></i>
                            </div>

                            <h3>دليل المدارس الفلسطينية</h3>

                            <p>
                                افتحي الدليل الرسمي للبحث عن المدارس، أو انتقلي إلى موقع وزارة التربية والتعليم للاطلاع على الروابط والإعلانات الرسمية.
                            </p>

                            <div class="official-schools-actions">

                                <a class="primary-btn"
                                   href="https://eschool.edu.ps/"
                                   target="_blank"
                                   rel="noopener noreferrer">

                                    <i class="fa-solid fa-magnifying-glass"></i>

                                    استعرض المدارس على eSchool

                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>

                                </a>

                                <a class="secondary-btn"
                                   href="https://www.moe.edu.ps/"
                                   target="_blank"
                                   rel="noopener noreferrer">

                                    <i class="fa-solid fa-building-columns"></i>

                                    موقع وزارة التربية والتعليم

                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>

                                </a>

                            </div>

                            <div class="official-schools-note">

                                <i class="fa-solid fa-circle-info"></i>

                                ستُفتح المواقع الرسمية في علامة تبويب جديدة. اختاري المدرسة من الدليل نفسه للاطلاع على المعلومات التي يوفرها الموقع.

                            </div>

                        </div>

                    <?php else: ?>

                        <p>
                            <?= e($sections[$activeSection][1]) ?>
                        </p>

                        <div class="info-grid">

                            <?php foreach (($placeholderData[$activeSection] ?? []) as $item): ?>

                                <article class="info-card">

                                    <h3><?= e($item[0]) ?></h3>

                                    <p>
                                        <i class="fa-solid fa-location-dot"></i>

                                        <?= e($item[1]) ?>
                                    </p>

                                    <p><?= e($item[2]) ?></p>

                                </article>

                            <?php endforeach; ?>

                        </div>

                        <div
                            class="education-note"
                            style="
                                margin-top:18px;
                                padding:15px;
                                border-radius:12px;
                                background:linear-gradient(90deg,#04182d,#082943);
                                border:1px solid rgba(53,217,255,.45);
                                border-right:4px solid #35d9ff;
                                color:#c6e4f6;
                                line-height:1.8;
                            "
                        >

                            <i
                                class="fa-solid fa-circle-info"
                                style="color:#35d9ff;margin-left:7px"
                            ></i>

                            بعض المعلومات هنا توضيحية وليست إعلانًا رسميًا عن توفر خدمة أو فرصة. يمكننا لاحقًا إضافة بيانات مؤكدة لهذا القسم.

                        </div>

                    <?php endif; ?>

                </section>

            <?php endif; ?>

        </div>


        <!-- =====================================
             العمود الجانبي
        ====================================== -->

        <aside class="right-column">

            <section class="weather-card">

                <div class="weather-top">

                    <div class="weather-icon">
                        <i class="fa-solid fa-book-open"></i>
                    </div>

                    <div>
                        <strong>تعليم ذكي</strong>
                        <span>المعرفة طريق المستقبل</span>
                    </div>

                </div>

                <div class="location">

                    <i class="fa-solid fa-location-dot"></i>

                    المنطقة التعليمية - المدينة الذكية

                </div>

            </section>


            <!-- الوصول السريع -->

            <section class="quick-report">

                <h2>وصول سريع</h2>

                <div class="quick-grid">

                    <a href="https://eschool.edu.ps/nablus">

                        <i class="fa-solid fa-school water"></i>

                        <span>المدارس</span>

                    </a>

                    <a href="https://www.mohe.pna.ps/Higher-Education/Institutions/Universities">

                        <i class="fa-solid fa-graduation-cap electricity"></i>

                        <span>الجامعات</span>

                    </a>

                    <a href="https://www.mohe.pna.ps/Higher-Education/Institutions/University-Colleges">

                        <i class="fa-solid fa-building-columns waste"></i>

                        <span>الكليات</span>

                    </a>

                    <a href="https://moe.edu.ps/centers">

                        <i class="fa-solid fa-book-open waste"></i>

                        <span>الدورات</span>

                    </a>

                    <a href="https://www.mohe.pna.ps/scholarships/P">

                        <i class="fa-solid fa-award maintenance"></i>

                        <span>المنح</span>

                    </a>

                </div>

            </section>


            <!-- البطاقة الترويجية -->

            <section class="promo-card">

                <img
                    src="images/education.jpg"
                    alt="التعليم في المدينة الذكية"
                >

                <div class="promo-overlay"></div>

                <div class="promo-content">

                    <i class="fa-solid fa-graduation-cap"></i>

                    <h2>نتعلم لنرتقي</h2>

                    <p>تعليم أفضل لمجتمع أكثر تطورًا</p>

                    <a href="education.php?section=schools#sectionContent">

                        استعرض المدارس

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

    const schoolCards = document.querySelectorAll(
        "#schoolGrid .school-card"
    );

    const noSchools = document.getElementById("noSchools");

    schoolSearch.addEventListener("input", function () {

        const query = this.value.trim().toLocaleLowerCase("ar");

        let visibleCount = 0;

        schoolCards.forEach(card => {

            const matches = (
                card.dataset.search || ""
            ).toLocaleLowerCase("ar").includes(query);

            card.style.display = matches ? "" : "none";

            if (matches) {
                visibleCount++;
            }

        });

        if (noSchools) {
            noSchools.style.display = visibleCount ? "none" : "block";
        }

    });

}

</script>

</body>

</html>