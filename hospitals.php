```php
<?php
session_start();

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}



$hospitals = [

    // ================= نابلس =================

    [
        'name' => 'مستشفى رفيديا الحكومي',
        'city' => 'نابلس',
        'address' => 'نابلس - منطقة رفيديا',
        'phone' => '09-2390390',
        'type' => 'حكومي',
        'specialties' => ['الطب الباطني','الجراحة العامة','طب الأطفال','النسائية والتوليد','العظام','الطوارئ']
    ],

    [
        'name' => 'مستشفى الوطني الحكومي',
        'city' => 'نابلس',
        'address' => 'نابلس - وسط المدينة',
        'phone' => '09-2383599',
        'type' => 'حكومي',
        'specialties' => ['الطب العام','الطب الباطني','الطوارئ','الجراحة العامة']
    ],

    [
        'name' => 'مستشفى النجاح الوطني الجامعي',
        'city' => 'نابلس',
        'address' => 'نابلس - شارع عصيرة',
        'phone' => '09-2331471',
        'type' => 'جامعي',
        'specialties' => ['الطب الباطني','الجراحة','طب الأطفال','القلب','الأعصاب','النسائية والتوليد']
    ],

    [
        'name' => 'المستشفى العربي التخصصي',
        'city' => 'نابلس',
        'address' => 'نابلس - منطقة رفيديا',
        'phone' => '09-2344311',
        'type' => 'أهلي',
        'specialties' => ['النسائية والتوليد','العظام','الطب الباطني','الجراحة']
    ],

    [
        'name' => 'مستشفى نابلس التخصصي',
        'city' => 'نابلس',
        'address' => 'نابلس - شارع جامعة النجاح',
        'phone' => '09-2341501',
        'type' => 'أهلي',
        'specialties' => ['الأنف والأذن والحنجرة','طب الأسنان','الجراحة','الطب الباطني']
    ],

    [
        'name' => 'مستشفى الاتحاد النسائي',
        'city' => 'نابلس',
        'address' => 'نابلس - شارع الاتحاد',
        'phone' => '09-2371491',
        'type' => 'أهلي',
        'specialties' => ['النسائية والتوليد','رعاية الأم والطفل']
    ],

    [
        'name' => 'المستشفى الإنجيلي العربي',
        'city' => 'نابلس',
        'address' => 'نابلس',
        'phone' => '09-2383818',
        'type' => 'أهلي',
        'specialties' => ['القلب','الطب الباطني','الجراحة']
    ],

    // ================= جنين =================

    [
        'name' => 'مستشفى الشهيد خليل سليمان الحكومي',
        'city' => 'جنين',
        'address' => 'جنين - المدينة',
        'phone' => '04-2501057',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب الباطني','الجراحة','طب الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى الرازي',
        'city' => 'جنين',
        'address' => 'جنين',
        'phone' => '04-2505055',
        'type' => 'أهلي',
        'specialties' => ['الطب الباطني','الجراحة','طب الأطفال']
    ],

    [
        'name' => 'مستشفى الشفاء للعيون',
        'city' => 'جنين',
        'address' => 'جنين',
        'phone' => '04-2501004',
        'type' => 'تخصصي',
        'specialties' => ['طب وجراحة العيون']
    ],

    [
        'name' => 'المستشفى الإنجيلي - الزبابدة',
        'city' => 'جنين',
        'address' => 'الزبابدة - جنين',
        'phone' => '04-2510333',
        'type' => 'أهلي',
        'specialties' => ['الطب العام','الطب الباطني']
    ],

    [
        'name' => 'مستشفى الأمل للتوليد',
        'city' => 'جنين',
        'address' => 'جنين',
        'phone' => '04-2503680',
        'type' => 'تخصصي',
        'specialties' => ['النسائية والتوليد','رعاية الأم والطفل']
    ],

    // ================= طولكرم =================

    [
        'name' => 'مستشفى الشهيد الدكتور ثابت ثابت الحكومي',
        'city' => 'طولكرم',
        'address' => 'طولكرم - المدينة',
        'phone' => '09-2671022',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب الباطني','الجراحة','الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى عتيل الحكومي',
        'city' => 'طولكرم',
        'address' => 'عتيل - محافظة طولكرم',
        'phone' => '',
        'type' => 'حكومي',
        'specialties' => ['الطب العام','الطوارئ','الطب الباطني']
    ],

    [
        'name' => 'مستشفى جمعية الهلال الأحمر',
        'city' => 'طولكرم',
        'address' => 'طولكرم',
        'phone' => '09-2672622',
        'type' => 'أهلي',
        'specialties' => ['الطب العام','الطوارئ','الإسعاف']
    ],

    [
        'name' => 'مستشفى لجنة زكاة طولكرم',
        'city' => 'طولكرم',
        'address' => 'طولكرم - مقابل منتزه البلدية',
        'phone' => '09-2680680',
        'type' => 'أهلي',
        'specialties' => ['الطب العام','الطب الباطني']
    ],

    // ================= طوباس =================

    [
        'name' => 'مستشفى طوباس التركي الحكومي',
        'city' => 'طوباس',
        'address' => 'طوباس - المدينة',
        'phone' => '09-2571097',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب الباطني','الجراحة','طب الأطفال']
    ],

    // ================= قلقيلية =================

    [
        'name' => 'مستشفى الدكتور درويش نزال الحكومي',
        'city' => 'قلقيلية',
        'address' => 'قلقيلية - المدينة',
        'phone' => '09-2946055',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب العام','الطب الباطني','الجراحة']
    ],

    [
        'name' => 'مستشفى وكالة الغوث',
        'city' => 'قلقيلية',
        'address' => 'قلقيلية',
        'phone' => '09-2940008',
        'type' => 'أهلي',
        'specialties' => ['الطب العام','الرعاية الصحية']
    ],

    // ================= سلفيت =================

    [
        'name' => 'مستشفى الشهيد ياسر عرفات الحكومي',
        'city' => 'سلفيت',
        'address' => 'سلفيت - المدينة',
        'phone' => '09-2515111',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب العام','الطب الباطني','الجراحة']
    ],

    // ================= رام الله والبيرة =================

    [
        'name' => 'مجمع فلسطين الطبي',
        'city' => 'رام الله والبيرة',
        'address' => 'رام الله - شارع قدورة',
        'phone' => '02-2982222',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','القلب','الأعصاب','الجراحة','الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'المستشفى الاستشاري العربي',
        'city' => 'رام الله والبيرة',
        'address' => 'رام الله - ضاحية الريحان',
        'phone' => '02-2943200',
        'type' => 'أهلي',
        'specialties' => ['القلب','الأورام','الجراحة','الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى الهلال الأحمر الفلسطيني',
        'city' => 'رام الله والبيرة',
        'address' => 'البيرة - شارع الهلال',
        'phone' => '02-2406260',
        'type' => 'أهلي',
        'specialties' => ['الطوارئ','الجراحة','النسائية والتوليد','الأطفال']
    ],

    [
        'name' => 'مستشفى الرعاية العربية التخصصي',
        'city' => 'رام الله والبيرة',
        'address' => 'رام الله - شارع النهضة',
        'phone' => '02-2986420',
        'type' => 'أهلي',
        'specialties' => ['الطب الباطني','الجراحة','الطب العام']
    ],

    [
        'name' => 'مستشفى خالد الجراحي',
        'city' => 'رام الله والبيرة',
        'address' => 'رام الله',
        'phone' => '02-2955640',
        'type' => 'تخصصي',
        'specialties' => ['الجراحة العامة']
    ],

    // ================= أريحا =================

    [
        'name' => 'مستشفى أريحا الحكومي',
        'city' => 'أريحا',
        'address' => 'أريحا - المدينة',
        'phone' => '02-2321967',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب العام','الطب الباطني','الأطفال']
    ],

    // ================= القدس =================

    [
        'name' => 'مستشفى المقاصد',
        'city' => 'القدس',
        'address' => 'القدس - جبل الزيتون',
        'phone' => '02-2670222',
        'type' => 'أهلي',
        'specialties' => ['الأطفال','القلب','الجراحة','الأعصاب','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى أوغستا فكتوريا - المطلع',
        'city' => 'القدس',
        'address' => 'القدس - جبل الزيتون',
        'phone' => '02-6279911',
        'type' => 'أهلي',
        'specialties' => ['الأورام','غسيل الكلى','الطب الباطني']
    ],

    [
        'name' => 'مستشفى سانت جوزيف الفرنسي',
        'city' => 'القدس',
        'address' => 'القدس',
        'phone' => '02-5828407',
        'type' => 'أهلي',
        'specialties' => ['الطب الباطني','الجراحة','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى مار يوسف للعيون',
        'city' => 'القدس',
        'address' => 'القدس',
        'phone' => '02-5828325',
        'type' => 'تخصصي',
        'specialties' => ['طب وجراحة العيون']
    ],

    [
        'name' => 'مستشفى الدجاني للولادة',
        'city' => 'القدس',
        'address' => 'القدس',
        'phone' => '02-5833906',
        'type' => 'تخصصي',
        'specialties' => ['النسائية والتوليد','رعاية الأم والطفل']
    ],

    // ================= بيت لحم =================

    [
        'name' => 'مستشفى الحسين الحكومي - بيت جالا',
        'city' => 'بيت لحم',
        'address' => 'بيت جالا - محافظة بيت لحم',
        'phone' => '02-2741161',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب الباطني','الجراحة','الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى بيت لحم للأمراض النفسية',
        'city' => 'بيت لحم',
        'address' => 'بيت لحم',
        'phone' => '02-2741155',
        'type' => 'حكومي تخصصي',
        'specialties' => ['الصحة النفسية','الطب النفسي']
    ],

    [
        'name' => 'مستشفى الكاريتاس للأطفال',
        'city' => 'بيت لحم',
        'address' => 'بيت لحم',
        'phone' => '02-2741171',
        'type' => 'أهلي',
        'specialties' => ['طب الأطفال','حديثو الولادة']
    ],

    [
        'name' => 'مستشفى العائلة المقدسة',
        'city' => 'بيت لحم',
        'address' => 'بيت لحم',
        'phone' => '02-2741154',
        'type' => 'أهلي',
        'specialties' => ['النسائية والتوليد','رعاية الأم والطفل']
    ],

    [
        'name' => 'مستشفى الجمعية العربية',
        'city' => 'بيت لحم',
        'address' => 'بيت لحم',
        'phone' => '02-2744050',
        'type' => 'أهلي',
        'specialties' => ['الطب العام','الطب الباطني','الجراحة']
    ],

    // ================= الخليل =================

    [
        'name' => 'مستشفى عالية الحكومي',
        'city' => 'الخليل',
        'address' => 'الخليل - المدينة',
        'phone' => '02-2220345',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب الباطني','الجراحة','الأطفال','النسائية والتوليد']
    ],

    [
        'name' => 'مستشفى دورا الحكومي',
        'city' => 'الخليل',
        'address' => 'دورا - محافظة الخليل',
        'phone' => '',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب العام','الطب الباطني']
    ],

    [
        'name' => 'مستشفى أبو الحسن القاسم الحكومي',
        'city' => 'الخليل',
        'address' => 'يطا - محافظة الخليل',
        'phone' => '02-2271017',
        'type' => 'حكومي',
        'specialties' => ['الطوارئ','الطب العام','الطب الباطني']
    ],

    [
        'name' => 'مستشفى محمد علي المحتسب الحكومي',
        'city' => 'الخليل',
        'address' => 'الخليل - المدينة',
        'phone' => '02-2220246',
        'type' => 'حكومي',
        'specialties' => ['الطب العام','الطب الباطني','الطوارئ']
    ],

    [
        'name' => 'مستشفى الرئيس محمود عباس الحكومي',
        'city' => 'الخليل',
        'address' => 'حلحول - محافظة الخليل',
        'phone' => '',
        'type' => 'حكومي',
        'specialties' => ['الطب العام','الطوارئ','الطب الباطني']
    ],

    [
        'name' => 'المستشفى الأهلي',
        'city' => 'الخليل',
        'address' => 'الخليل - المدينة',
        'phone' => '02-2220212',
        'type' => 'أهلي',
        'specialties' => ['القلب','الجراحة','الأطفال','النسائية والتوليد','الطب الباطني']
    ],

    [
        'name' => 'مستشفى الميزان التخصصي',
        'city' => 'الخليل',
        'address' => 'الخليل',
        'phone' => '02-2257400',
        'type' => 'أهلي',
        'specialties' => ['الطب الباطني','الجراحة','التخصصات الطبية']
    ],

];

$cities = [
    'الكل',
    'نابلس',
    'جنين',
    'طولكرم',
    'طوباس',
    'قلقيلية',
    'سلفيت',
    'رام الله والبيرة',
    'أريحا',
    'القدس',
    'بيت لحم',
    'الخليل'
];

$selectedCity = $_GET['city'] ?? 'الكل';

if (!in_array($selectedCity, $cities, true)) {
    $selectedCity = 'الكل';
}

$visibleHospitals = array_values(array_filter(
    $hospitals,
    function($hospital) use ($selectedCity) {
        return $selectedCity === 'الكل' ||
               $hospital['city'] === $selectedCity;
    }
));

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>المستشفيات | المدينة الذكية</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #071321;
    color: #f4f8fc;
    font-family: Tahoma, Arial, sans-serif;
}

.page {
    width: min(100% - 32px, 1000px);
    margin: 35px auto 60px;
}

.heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 24px;
}

.heading h1 {
    font-size: 25px;
    margin: 0;
    border-right: 4px solid #35d9ff;
    padding-right: 12px;
}

.count {
    font-size: 12px;
    color: #8edff0;
    background: #10283b;
    border: 1px solid #1c465e;
    padding: 8px 13px;
    border-radius: 30px;
    white-space: nowrap;
}

.back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    color: #8fdff0;
    text-decoration: none;
    font-size: 13px;
}

.toolbar {
    display: flex;
    gap: 10px;
    margin-bottom: 14px;
    padding: 10px;
    background: #0e2032;
    border: 1px solid #20354b;
    border-radius: 15px;
}

.toolbar input {
    width: 100%;
    min-width: 0;
    border: 1px solid #263d54;
    border-radius: 10px;
    background: #0a1929;
    color: #fff;
    padding: 13px 15px;
    font-size: 14px;
    outline: none;
}

.toolbar input:focus {
    border-color: #35d9ff;
}

/* قائمة المحافظات */

.city-list {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin: 0 0 18px;
}

.city-list a {
    color: #b9d2df;
    text-decoration: none;
    background: #102338;
    border: 1px solid #294158;
    border-radius: 20px;
    padding: 9px 14px;
    font-size: 12px;
}

.city-list a.active,
.city-list a:hover {
    background: #123b50;
    border-color: #35d9ff;
    color: #35d9ff;
}

/* بطاقة المستشفى */

.hospital-card {
    position: relative;
    background: linear-gradient(110deg,#14283d,#102136);
    border: 1px solid #263b52;
    border-radius: 17px;
    margin: 10px 0;
    overflow: hidden;
}

.hospital-card:after {
    content: "";
    position: absolute;
    right: 0;
    top: 12px;
    bottom: 12px;
    width: 4px;
    background: #35d9ff;
    border-radius: 5px;
}

.hospital-main {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 18px 22px;
}

.hospital-icon {
    flex: 0 0 52px;
    width: 52px;
    height: 52px;
    border-radius: 15px;
    background: #123b50;
    color: #35d9ff;
    display: grid;
    place-items: center;
    font-size: 23px;
}

.hospital-info {
    min-width: 0;
    flex: 1;
}

.hospital-info h2 {
    font-size: 17px;
    margin: 0 0 11px;
    color: #fff;
}

.meta {
    display: flex;
    gap: 17px;
    flex-wrap: wrap;
    color: #a9c6d7;
    font-size: 12px;
}

.meta span {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.meta i {
    color: #35d9ff;
}

.hospital-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.toggle {
    border: 0;
    border-radius: 10px;
    background: #f2f5f2;
    color: #123047;
    padding: 12px 16px;
    font-weight: bold;
    cursor: pointer;
    white-space: nowrap;
}

.toggle i {
    margin-right: 7px;
    color: #0d839e;
}

.map-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border-radius: 10px;
    background: #35d9ff;
    color: #062033;
    padding: 12px 14px;
    font-weight: bold;
    font-size: 12px;
    text-decoration: none;
    white-space: nowrap;
}

.toggle:hover {
    background: #dff8ff;
}

.map-btn:hover {
    background: #8beaff;
}

.doctors-panel {
    display: none;
    border-top: 1px solid #294158;
    padding: 16px 22px 20px;
    background: rgba(4,17,30,.35);
}

.hospital-card.open .doctors-panel {
    display: block;
}

.doctors-title {
    font-size: 14px;
    color: #35d9ff;
    margin: 0 0 12px;
}

.doctor-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 14px;
    margin-top: 8px;
    border: 1px solid #263e55;
    border-radius: 11px;
    background: #0e2032;
    font-size: 13px;
    color: #c9dce7;
}

.doctor-row i {
    color: #35d9ff;
}

.empty {
    display: none;
    text-align: center;
    color: #a9c6d7;
    padding: 25px;
}

.demo-note {
    margin: 18px 0 0;
    padding: 12px 15px;
    border: 1px solid #69552c;
    background: #302719;
    color: #f0d69a;
    border-radius: 10px;
    font-size: 12px;
    line-height: 1.8;
}

@media(max-width:650px) {

    .page {
        width: min(100% - 20px,1000px);
        margin-top: 22px;
    }

    .heading {
        align-items: flex-start;
    }

    .heading h1 {
        font-size: 20px;
    }

    .hospital-main {
        align-items: flex-start;
        gap: 11px;
        padding: 15px;
        flex-wrap: wrap;
    }

    .hospital-icon {
        width: 43px;
        height: 43px;
        flex-basis: 43px;
        font-size: 19px;
    }

    .hospital-info {
        flex: 1 1 calc(100% - 60px);
    }

    .hospital-info h2 {
        font-size: 14px;
        line-height: 1.7;
    }

    .meta {
        gap: 9px;
        flex-direction: column;
    }

    .hospital-actions {
        width: 100%;
        padding-right: 54px;
        flex-wrap: wrap;
    }

    .toggle,
    .map-btn {
        flex: 1;
        padding: 10px;
        font-size: 11px;
    }

    .doctors-panel {
        padding: 13px;
    }

}

</style>

</head>

<body>

<main class="page">

    <a class="back" href="healthcare.php">
        <i class="fa-solid fa-arrow-right"></i>
        العودة إلى المنطقة الصحية
    </a>

    <div class="heading">

        <h1>دليل المستشفيات</h1>

        <span class="count">
            <?= count($visibleHospitals) ?> مستشفى
        </span>

    </div>

    <div class="toolbar">

        <input
            type="search"
            id="hospitalSearch"
            placeholder="ابحث عن اسم المستشفى أو الموقع..."
            aria-label="البحث عن مستشفى"
        >

    </div>

    <nav class="city-list" aria-label="اختيار المحافظة">

        <?php foreach($cities as $city): ?>

            <a
                class="<?= $selectedCity === $city ? 'active' : '' ?>"
                href="?city=<?= urlencode($city) ?>"
            >
                <?= h($city === 'الكل' ? 'جميع المحافظات' : $city) ?>
            </a>

        <?php endforeach; ?>

    </nav>

    <section id="hospitalList">

        <?php foreach($visibleHospitals as $hospital): ?>

            <?php
                $mapQuery = $hospital['name'] . ' ' .
                            $hospital['address'] . ' فلسطين';

                $mapLink = 'https://www.google.com/maps/search/?api=1&query=' .
                           rawurlencode($mapQuery);
            ?>

            <article
                class="hospital-card"
                data-search="<?= h(
                    $hospital['name'].' '.
                    $hospital['address'].' '.
                    $hospital['city'].' '.
                    $hospital['phone'].' '.
                    implode(' ',$hospital['specialties'])
                ) ?>"
            >

                <div class="hospital-main">

                    <div class="hospital-icon">
                        <i class="fa-solid fa-hospital"></i>
                    </div>

                    <div class="hospital-info">

                        <h2><?= h($hospital['name']) ?></h2>

                        <div class="meta">

                            <span>
                                <i class="fa-solid fa-location-dot"></i>
                                <?= h($hospital['address']) ?>
                            </span>

                            <span>
                                <i class="fa-solid fa-map"></i>
                                <?= h($hospital['city']) ?>
                            </span>

                            <span>
                                <i class="fa-solid fa-phone"></i>

                                <?php if($hospital['phone'] !== ''): ?>

                                    <a
                                        href="tel:<?= h($hospital['phone']) ?>"
                                        style="color:inherit;text-decoration:none"
                                    >
                                        <?= h($hospital['phone']) ?>
                                    </a>

                                <?php else: ?>

                                    الرقم غير متوفر حالياً

                                <?php endif; ?>

                            </span>

                            <span>
                                <i class="fa-solid fa-building"></i>
                                <?= h($hospital['type']) ?>
                            </span>

                        </div>

                    </div>

                    <div class="hospital-actions">

                        <button
                            class="toggle"
                            type="button"
                            aria-expanded="false"
                        >
                            عرض التخصصات
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>

                        <a
                            class="map-btn"
                            href="<?= h($mapLink) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <i class="fa-solid fa-map-location-dot"></i>
                            موقع المستشفى
                        </a>

                    </div>

                </div>

                <div class="doctors-panel">

                    <h3 class="doctors-title">
                        الأقسام والتخصصات الطبية
                    </h3>

                    <?php foreach($hospital['specialties'] as $specialty): ?>

                        <div class="doctor-row">

                            <i class="fa-solid fa-user-doctor"></i>

                            <?= h($specialty) ?>

                        </div>

                    <?php endforeach; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

    <p class="empty" id="emptySearch">
        لا توجد مستشفيات تطابق البحث.
    </p>

    <p class="demo-note">

        <i class="fa-solid fa-circle-info"></i>


</main>

<script>

// فتح وإغلاق التخصصات الطبية

document.querySelectorAll('.hospital-card .toggle').forEach(button => {

    button.addEventListener('click', () => {

        const card = button.closest('.hospital-card');

        const open = card.classList.toggle('open');

        button.setAttribute(
            'aria-expanded',
            open ? 'true' : 'false'
        );

        button.innerHTML = open
            ? 'إخفاء التخصصات <i class="fa-solid fa-chevron-up"></i>'
            : 'عرض التخصصات <i class="fa-solid fa-chevron-down"></i>';

    });

});


// البحث عن المستشفيات

const search = document.getElementById('hospitalSearch');

search.addEventListener('input', () => {

    const term = search.value.trim().toLocaleLowerCase();

    let count = 0;

    document.querySelectorAll('.hospital-card').forEach(card => {

        const match = card.dataset.search
            .toLocaleLowerCase()
            .includes(term);

        card.hidden = !match;

        if (match) count++;

    });

    document.getElementById('emptySearch').style.display =
        count ? 'none' : 'block';

});

</script>

</body>
</html>
```