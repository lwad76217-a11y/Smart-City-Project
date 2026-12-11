<?php

session_start();

/* =====================================================
   بيانات المستخدم
===================================================== */

$isLoggedIn = isset($_SESSION["user_id"]);

$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "citizen";

$roles = [
    "citizen"  => "مواطن",
    "employee" => "موظف",
    "admin"   => "مدير النظام"
];

$displayRole = $roles[$userRole] ?? $userRole;

/* =====================================================
   الاتصال بقاعدة البيانات
===================================================== */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

/* =====================================================
   إضافة المنتج إلى السلة
   الحفظ في DB + Session
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"])) {

    if (!$isLoggedIn) {
        echo "login_required";
        exit;
    }

    $n = (int)($_POST["product_id"] ?? 0);
    $quantity = filter_var($_POST["quantity"] ?? 1, FILTER_VALIDATE_INT);

    if ($n < 1 || $n > 50 || $quantity === false || $quantity < 1) {
        echo "error";
        exit;
    }

    $prices = [
        1=>30, 2=>15, 3=>10, 4=>40, 5=>60, 6=>10, 7=>80, 8=>110, 9=>65, 10=>95,
        11=>100, 12=>85, 13=>70, 14=>55, 15=>125, 16=>25, 17=>60, 18=>120, 19=>75, 20=>100,
        21=>85, 22=>65, 23=>95, 24=>130, 25=>80, 26=>55, 27=>25, 28=>30, 29=>40, 30=>100,
        31=>85, 32=>60, 33=>120, 34=>75, 35=>95, 36=>140, 37=>80, 38=>65, 39=>36, 40=>90,
        41=>125, 42=>70, 43=>115, 44=>85, 45=>100, 46=>60, 47=>135, 48=>75, 49=>90, 50=>150
    ];

    $availableQuantity = 2000 + (($n * 137) % 8000);

    $retailPrice = $prices[$n];
    $wholesalePrice = round($retailPrice * 0.70, 2);
    $price = $retailPrice;

    $imageName = "0" . $n . ".jpg";

    $productName = "أداة منزلية رقم " . str_pad($n, 2, "0", STR_PAD_LEFT);

    $cartId = "household_" . $n;

    $userId = (int)$_SESSION["user_id"];

    $productId = $cartId;

    $imagePath = "images/" . $imageName;

    $category = "الأدوات المنزلية";

    $productType = "household";

    $size = "";

    $color = "";

    // التأكد من أن مجموع الكمية الموجودة في السلة والكمية الجديدة لا يتجاوز المتاح التجريبي.

    $check = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size = ? AND color = ? LIMIT 1");

    if (!$check) { echo "db_error"; exit; }

    $check->bind_param("isss", $userId, $productId, $size, $color);

    $check->execute();

    $result = $check->get_result();

    $row = $result ? $result->fetch_assoc() : null;

    $existingQuantity = $row ? (int)$row["quantity"] : 0;

    // حساب مجموع الكمية بعد الإضافة وتحديد السعر الصحيح.

    $newTotalQuantity = $existingQuantity + $quantity;

    $price = $newTotalQuantity >= 10 ? $wholesalePrice : $retailPrice;

    if ($newTotalQuantity > $availableQuantity) {
        $check->close();
        echo "quantity_error";
        exit;
    }

    if ($row) {

        $cartRowId = (int)$row["id"];

        $update = $conn->prepare("UPDATE cart SET quantity = quantity + ?, price = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");

        if (!$update) { $check->close(); echo "db_error"; exit; }

        $update->bind_param("idii", $quantity, $price, $cartRowId, $userId);

        if (!$update->execute()) { $update->close(); $check->close(); echo "db_error"; exit; }

        $update->close();

    } else {

        $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, product_name, price, image, category, product_type, size, color, quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$insert) { $check->close(); echo "db_error"; exit; }

        $insert->bind_param("issdsssssi", $userId, $productId, $productName, $price, $imagePath, $category, $productType, $size, $color, $quantity);

        if (!$insert->execute()) { $insert->close(); $check->close(); echo "db_error"; exit; }

        $insert->close();

    }

    $check->close();

    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) $_SESSION["cart"] = [];

    if (isset($_SESSION["cart"][$cartId])) {

        $_SESSION["cart"][$cartId]["quantity"] = (int)($_SESSION["cart"][$cartId]["quantity"] ?? 0) + $quantity;

        $_SESSION["cart"][$cartId]["price"] = $price;

    } else {

        $_SESSION["cart"][$cartId] = [
            "id" => $cartId, "product_id" => $productId, "name" => $productName,
            "price" => $price, "image" => $imagePath, "category" => $category,
            "type" => $productType, "size" => "", "color" => "", "quantity" => $quantity
        ];

    }

    echo "success";
    exit;
}
?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>الأدوات المنزلية | المدينة الذكية</title>

<!-- =====================================================
     Font Awesome
===================================================== -->

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>

/* =====================================================
   الإعدادات العامة
===================================================== */

*{
    box-sizing:border-box;
}

html{
    width:100%;
    min-height:100%;
    overflow-x:hidden;
}

body{
    margin:0;
    width:100%;
    min-height:100vh;
    background:#07111d;
    color:#fff;
    font-family:"Segoe UI",Tahoma,Arial,sans-serif;
    overflow-x:hidden;
}

/* =====================================================
   القائمة الجانبية
===================================================== */

.sidebar{

    position:fixed;

    top:0;
    left:0;

    width:250px;
    height:100vh;

    background:
        linear-gradient(
            180deg,
            #081522 0%,
            #06111c 100%
        );

    border-right:1px solid rgba(53,217,255,.12);

    box-shadow:
        10px 0 40px rgba(0,0,0,.25);

    z-index:1000;

    overflow-y:auto;
    overflow-x:hidden;

    padding:20px 14px 25px;

}

/* =====================================================
   شعار القائمة
===================================================== */

.sidebar-logo{

    display:flex;

    align-items:center;

    gap:12px;

    padding:8px 8px 22px;

    margin-bottom:8px;

}

.sidebar-logo-icon{

    width:48px;
    height:48px;

    min-width:48px;

    border-radius:14px;

    display:flex;

    align-items:center;

    justify-content:center;

    background:
        linear-gradient(
            135deg,
            #35d9ff,
            #117ea3
        );

    color:#03121c;

    font-size:23px;

    box-shadow:
        0 0 25px rgba(53,217,255,.2);

}

.sidebar-logo-text h1{

    margin:0;

    font-size:18px;

    letter-spacing:1px;

    color:#fff;

}

.sidebar-logo-text span{

    display:block;

    margin-top:3px;

    color:#718899;

    font-size:10px;

    letter-spacing:.7px;

}

/* =====================================================
   القائمة
===================================================== */

.sidebar-menu{

    display:flex;

    flex-direction:column;

    gap:5px;

}

.side-link{

    position:relative;

    display:flex;

    align-items:center;

    gap:13px;

    min-height:47px;

    padding:0 14px;

    border-radius:12px;

    color:#9eb2c1;

    text-decoration:none;

    font-size:14px;

    transition:
        background .25s ease,
        color .25s ease,
        transform .25s ease;

}

.side-link i{

    width:20px;

    min-width:20px;

    text-align:center;

    font-size:16px;

}

.side-link span{

    white-space:nowrap;

}

.side-link:hover{

    background:rgba(53,217,255,.08);

    color:#35d9ff;

    transform:translateX(-2px);

}

/* =====================================================
   الرابط النشط
===================================================== */

.side-link.active{

    background:
        linear-gradient(
            90deg,
            rgba(53,217,255,.16),
            rgba(53,217,255,.05)
        );

    color:#35d9ff;

    border:1px solid rgba(53,217,255,.12);

}

.side-link.active::before{

    content:"";

    position:absolute;

    left:0;

    width:3px;
    height:25px;

    border-radius:0 5px 5px 0;

    background:#35d9ff;

    box-shadow:
        0 0 12px rgba(53,217,255,.6);

}

/* =====================================================
   الفاصل
===================================================== */

.sidebar-divider{

    height:1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.10),
            transparent
        );

    margin:10px 8px;

}

/* =====================================================
   الإشعارات
===================================================== */

.notification-link{

    position:relative;

}

.side-notification{

    margin-right:auto;

    min-width:21px;
    height:21px;

    display:flex;

    align-items:center;
    justify-content:center;

    border-radius:50%;

    background:#ff4f6d;

    color:#fff;

    font-size:10px;

    font-weight:800;

}

/* =====================================================
   تسجيل الخروج
===================================================== */

.logout-link{

    margin-top:5px;

    color:#e28b96;

}

.logout-link:hover{

    color:#ff6577;

    background:rgba(255,80,100,.08);

}

/* =====================================================
   أسفل القائمة
===================================================== */

.sidebar-footer{

    margin-top:25px;

    padding:18px 10px 5px;

    border-top:1px solid rgba(255,255,255,.07);

    text-align:center;

}

.sidebar-footer p{

    margin:0 0 7px;

    color:#8fa4b3;

    font-size:12px;

    line-height:1.6;

}

.sidebar-footer span{

    display:block;

    color:#526b7c;

    font-size:9px;

    letter-spacing:.4px;

    line-height:1.5;

}

/* =====================================================
   Scrollbar
===================================================== */

.sidebar::-webkit-scrollbar{

    width:5px;

}

.sidebar::-webkit-scrollbar-track{

    background:transparent;

}

.sidebar::-webkit-scrollbar-thumb{

    background:rgba(53,217,255,.15);

    border-radius:10px;

}

/* =====================================================
   المحتوى الرئيسي
===================================================== */

.main{

    width:calc(100% - 250px);

    min-height:100vh;

    margin-left:250px;

}

.page{

    width:100%;

    max-width:1700px;

    margin:0 auto;

    padding:28px 42px 70px;

}

/* =====================================================
   الجزء العلوي
===================================================== */

.top{

    display:flex;

    justify-content:space-between;

    align-items:center;

    gap:20px;

    margin-bottom:22px;

    width:100%;

}

.back{

    color:#9eb2c1;

    text-decoration:none;

    font-size:14px;

    white-space:nowrap;

    transition:.25s;

}

.back:hover{

    color:#35d9ff;

}

.user{

    display:flex;

    gap:10px;

    align-items:center;

    padding:9px 14px;

    background:#0c1b29;

    border:1px solid rgba(255,255,255,.08);

    border-radius:14px;

    flex-shrink:0;

}

.user i{

    color:#35d9ff;

    font-size:20px;

}

.user small{

    display:block;

    color:#8399aa;

}

/* =====================================================
   Hero
===================================================== */

.hero{

    width:100%;

    min-height:250px;

    border-radius:27px;

    padding:48px 55px;

    margin-bottom:30px;

    display:flex;

    align-items:center;

    background:
        linear-gradient(
            90deg,
            rgba(3,12,22,.96),
            rgba(3,12,22,.68),
            rgba(3,12,22,.25)
        ),
        url("images/commercial.jpg")
        center/cover;

    border:1px solid rgba(53,217,255,.2);

    box-shadow:
        0 20px 55px #0005;

}

.hero h1{

    font-size:50px;

    margin:8px 0;

}

/* =====================================================
   شريط البحث
===================================================== */

.toolbar{

    display:flex;

    gap:15px;

    justify-content:space-between;

    align-items:center;

    flex-wrap:wrap;

    margin-bottom:28px;

    width:100%;

}

.search{

    position:relative;

    flex:1 1 360px;

    min-width:260px;

}

.search i{

    position:absolute;

    right:17px;

    top:50%;

    transform:translateY(-50%);

    color:#35d9ff;

}

.search input{

    width:100%;

    height:52px;

    border-radius:15px;

    border:1px solid rgba(53,217,255,.18);

    background:#0c1b29;

    color:#fff;

    padding:0 48px 0 15px;

    outline:none;

    font-size:15px;

}

.search input::placeholder{

    color:#718899;

}

.search input:focus{

    border-color:rgba(53,217,255,.5);

    box-shadow:
        0 0 20px rgba(53,217,255,.07);

}

/* =====================================================
   العنوان
===================================================== */

.heading{

    display:flex;

    justify-content:space-between;

    align-items:center;

    gap:15px;

    margin:10px 0 18px;

}

.heading h2{

    margin:0;

    font-size:27px;

}

.count{

    color:#8198a9;

    white-space:nowrap;

}

/* =====================================================
   شبكة المنتجات
===================================================== */

.grid{

    display:grid;

    grid-template-columns:
        repeat(4,minmax(0,1fr));

    gap:22px;

    width:100%;

    align-items:start;

}

/* =====================================================
   بطاقة المنتج
===================================================== */

.card{

    min-width:0;

    background:
        linear-gradient(
            145deg,
            #112235,
            #081522
        );

    border:1px solid rgba(255,255,255,.07);

    border-radius:21px;

    overflow:hidden;

    transition:.25s;

}

.card:hover{

    transform:translateY(-5px);

    border-color:
        rgba(53,217,255,.32);

    box-shadow:
        0 15px 35px rgba(0,0,0,.22);

}

/* =====================================================
   صورة المنتج
===================================================== */

.pic{

    width:100%;

    height:260px;

    background:#101c28;

    position:relative;

    overflow:hidden;

}

.pic img{

    width:100%;

    height:100%;

    display:block;

    object-fit:cover;

    object-position:center;

    background:#101c28;

}

/* =====================================================
   معلومات المنتج
===================================================== */

.info{

    padding:15px;

}

.info > div{

    display:flex;

    justify-content:space-between;

    align-items:center;

    margin-bottom:13px;

}

.info b{

    font-size:20px;

}

.info em{

    font-style:normal;

    color:#ffd45c;

    direction:ltr;

}

/* =====================================================
   زر السلة
===================================================== */

.info button{

    width:100%;

    height:44px;

    border:0;

    border-radius:12px;

    background:
        linear-gradient(
            135deg,
            #35d9ff,
            #159fc7
        );

    color:#03121b;

    font-weight:800;

    cursor:pointer;

    transition:.25s;

}

.info button:hover{

    transform:translateY(-2px);

    box-shadow:
        0 8px 20px rgba(53,217,255,.2);

}

.info button:disabled{

    opacity:.7;

    cursor:default;

}

/* =====================================================
   لا توجد نتائج
===================================================== */

.none{

    display:none;

    grid-column:1/-1;

    text-align:center;

    padding:60px;

    color:#8fa4b3;

}

.none i{

    font-size:40px;

    color:#35d9ff;

    margin-bottom:12px;

}

.none p{

    margin:0;

}

/* =====================================================
   Toast
===================================================== */

.toast{

    position:fixed;

    top:25px;

    right:25px;

    z-index:2000;

    background:#081c2b;

    border:1px solid #35d9ff66;

    border-radius:15px;

    padding:15px 18px;

    min-width:280px;

    transform:translateX(130%);

    opacity:0;

    transition:.3s;

    display:flex;

    gap:10px;

    align-items:center;

    box-shadow:
        0 15px 40px rgba(0,0,0,.35);

}

.toast.show{

    transform:translateX(0);

    opacity:1;

}

.toast i{

    color:#35d9ff;

}

/* =====================================================
   Responsive
===================================================== */

@media(max-width:1450px){

    .page{

        padding-left:32px;

        padding-right:32px;

    }

    .grid{

        gap:18px;

    }

}

@media(max-width:1200px){

    .grid{

        grid-template-columns:
            repeat(3,minmax(0,1fr));

    }

    .hero{

        min-height:230px;

    }

    .pic{

        height:240px;

    }

}

@media(max-width:900px){

    .sidebar{

        width:220px;

    }

    .main{

        width:calc(100% - 220px);

        margin-left:220px;

    }

    .page{

        padding:22px 20px 55px;

    }

    .top{

        align-items:flex-start;

    }

    .toolbar{

        align-items:stretch;

    }

    .search{

        flex-basis:100%;

    }

    .grid{

        grid-template-columns:
            repeat(2,minmax(0,1fr));

        gap:16px;

    }

    .hero{

        min-height:210px;

        padding:38px 35px;

    }

    .hero h1{

        font-size:42px;

    }

    .pic{

        height:220px;

    }

}

@media(max-width:700px){

    .sidebar{

        position:relative;

        left:auto;

        top:auto;

        width:100%;

        height:auto;

        min-height:auto;

        border-right:0;

        border-bottom:
            1px solid rgba(53,217,255,.12);

        padding:15px;

    }

    .sidebar-logo{

        justify-content:center;

    }

    .sidebar-menu{

        display:grid;

        grid-template-columns:
            repeat(2,minmax(0,1fr));

        gap:6px;

    }

    .sidebar-divider{

        grid-column:1/-1;

    }

    .sidebar-footer{

        margin-top:18px;

    }

    .main{

        width:100%;

        margin-left:0;

    }

}

@media(max-width:620px){

    .sidebar-menu{

        grid-template-columns:1fr;

    }

    .sidebar-logo{

        justify-content:flex-start;

    }

    .page{

        padding:18px 14px 45px;

    }

    .top{

        flex-direction:column;

        align-items:stretch;

    }

    .user{

        width:max-content;

        max-width:100%;

    }

    .hero{

        min-height:190px;

        padding:30px 24px;

        border-radius:21px;

    }

    .hero h1{

        font-size:34px;

    }

    .grid{

        grid-template-columns:1fr;

        gap:16px;

    }

    .pic{

        height:240px;

    }

    .heading h2{

        font-size:23px;

    }

    .toast{

        left:14px;

        right:14px;

        min-width:0;

    }

}

/* تعديل موضع القائمة الجانبية فقط: تثبيتها على اليمين */

.sidebar {
    left: auto !important;
    right: 0 !important;
    border-right: 0 !important;
    border-left: 1px solid rgba(53, 217, 255, 0.16) !important;
}

/* إزاحة محتوى الصفحة بعيدًا عن القائمة */

.main {
    margin-left: 0 !important;
    margin-right: 250px !important;
    width: calc(100% - 250px) !important;
}

@media (max-width: 900px) {

    .sidebar {
        left: auto !important;
        right: 0 !important;
    }

}

@media (max-width: 700px) {

    .sidebar {
        right: auto !important;
        left: auto !important;
    }

    .main {
        margin-left: 0 !important;
        margin-right: 0 !important;
        width: 100% !important;
    }

}

/* تفاصيل المنتج: كمية الجملة والسعر */

.info > .product-details{display:block;margin:12px 0;padding:12px;border:1px solid rgba(53,217,255,.2);border-radius:13px;background:rgba(3,17,29,.65)}

.info .details-toggle{width:100%;height:auto;min-height:42px;border:1px solid rgba(53,217,255,.25);border-radius:11px;background:rgba(53,217,255,.08);color:#35d9ff;font-family:inherit;font-size:14px;font-weight:800;cursor:pointer;padding:9px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px}

.info .details-toggle:hover{background:rgba(53,217,255,.15);transform:none;box-shadow:none}

.details-content{display:none;padding-top:12px}

.product-details.open .details-content{display:block}

.details-line{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:8px 0;color:#c7d7e2;font-size:13px}

.details-line strong{color:#35d9ff}

.quantity-input{width:100%;height:42px;margin:6px 0 10px;border:1px solid rgba(53,217,255,.25);border-radius:10px;background:#071522;color:#fff;padding:0 12px;font-family:inherit;font-size:15px;outline:none}

.quantity-input:focus{border-color:#35d9ff}

.total-line{padding:9px 10px;border-radius:9px;background:rgba(53,217,255,.08);font-weight:800}

</style>

</head>

<body>
    <!-- =====================================================
     القائمة الجانبية
===================================================== -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <div class="sidebar-logo-icon">

            <i class="fa-solid fa-city"></i>

        </div>

        <div class="sidebar-logo-text">

            <h1>SMART CITY</h1>

            <span>A Better Tomorrow</span>

        </div>

    </div>

    <div class="sidebar-menu">

        <a href="index.php" class="side-link">

            <i class="fa-solid fa-house"></i>

            <span>الرئيسية</span>

        </a>

        <a href="residential.php" class="side-link">

            <i class="fa-solid fa-house-chimney"></i>

            <span>المنطقة السكنية</span>

        </a>

        <a href="healthcare.php" class="side-link">

            <i class="fa-solid fa-heart-pulse"></i>

            <span>المنطقة الصحية</span>

        </a>

        <a href="education.php" class="side-link">

            <i class="fa-solid fa-graduation-cap"></i>

            <span>منطقة التعليم</span>

        </a>

        <a href="transportation.php" class="side-link">

            <i class="fa-solid fa-car"></i>

            <span>النقل والمرور</span>

        </a>

        <a href="commercial.php" class="side-link active">

            <i class="fa-solid fa-cart-shopping"></i>

            <span>المنطقة التجارية</span>

        </a>

        <a href="environmental.php" class="side-link">

            <i class="fa-solid fa-leaf"></i>

            <span>المنطقة البيئية</span>

        </a>

        <a href="emergency.php" class="side-link">

            <i class="fa-solid fa-shield-halved"></i>

            <span>الأمن والطوارئ</span>

        </a>

        <a href="city-center.php" class="side-link">

            <i class="fa-solid fa-building-columns"></i>

            <span>مركز المدينة</span>

        </a>

        <div class="sidebar-divider"></div>

        <a href="map.php" class="side-link">

            <i class="fa-regular fa-map"></i>

            <span>خريطة المدينة</span>

        </a>

        <a href="notifications.php" class="side-link notification-link">

            <i class="fa-regular fa-bell"></i>

            <span>إشعارات</span>

            <b class="side-notification">3</b>

        </a>

        <a href="profile.php" class="side-link">

            <i class="fa-solid fa-user"></i>

            <span>الملف الشخصي</span>

        </a>

        <a href="settings.php" class="side-link">

            <i class="fa-solid fa-gear"></i>

            <span>الإعدادات</span>

        </a>

        <?php if ($isLoggedIn): ?>

            <a href="logout.php" class="side-link logout-link">

                <i class="fa-solid fa-right-from-bracket"></i>

                <span>تسجيل الخروج</span>

            </a>

        <?php endif; ?>

    </div>

    <div class="sidebar-footer">

        <p>
            "مدينتنا ... مستقبل أفضل"
        </p>

        <span>
            Our City .. A Smarter Tomorrow
        </span>

    </div>

</aside>


<!-- =====================================================
     المحتوى الرئيسي
===================================================== -->

<main class="main">

<div class="page">


    <!-- =================================================
         الجزء العلوي
    ================================================= -->

    <div class="top">

        <a class="back" href="commercial.php">

            <i class="fa-solid fa-arrow-right"></i>

            العودة للمنطقة التجارية

        </a>


        <div class="user">

            <i class="fa-solid fa-circle-user"></i>

            <div>

                <strong>
                    <?= htmlspecialchars($userName) ?>
                </strong>

                <small>
                    <?= htmlspecialchars($displayRole) ?>
                </small>

            </div>

        </div>

    </div>


    <!-- =================================================
         Hero
    ================================================= -->

    <section class="hero">

        <div>

            <h1>
                الأدوات المنزلية
            </h1>

        </div>

    </section>


    <!-- =================================================
         البحث
    ================================================= -->

    <div class="toolbar">

        <div class="search">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                id="search"
                type="text"
                placeholder="ابحث برقم الصورة..."
            >

        </div>

    </div>


    <!-- =================================================
         العنوان
    ================================================= -->

    <div class="heading">

        <h2>
            مجموعة الأدوات المنزلية
        </h2>

        <div class="count" id="count">
            50 منتج
        </div>

    </div>


    <!-- =================================================
         المنتجات
    ================================================= -->

    <div class="grid" id="grid">


<?php

/* =========================================================
   الأسعار
========================================================= */

$prices = [

    1 => 30,
    2 => 15,
    3 => 10,
    4 => 40,
    5 => 60,
    6 => 10,
    7 => 80,
    8 => 110,
    9 => 65,
    10 => 95,

    11 => 100,
    12 => 85,
    13 => 70,
    14 => 55,
    15 => 125,
    16 => 25,
    17 => 60,
    18 => 120,
    19 => 75,
    20 => 100,

    21 => 85,
    22 => 65,
    23 => 95,
    24 => 130,
    25 => 80,
    26 => 55,
    27 => 25,
    28 => 30,
    29 => 40,
    30 => 100,

    31 => 85,
    32 => 60,
    33 => 120,
    34 => 75,
    35 => 95,
    36 => 140,
    37 => 80,
    38 => 65,
    39 => 36,
    40 => 90,

    41 => 125,
    42 => 70,
    43 => 115,
    44 => 85,
    45 => 100,
    46 => 60,
    47 => 135,
    48 => 75,
    49 => 90,
    50 => 150

];


for($n = 1; $n <= 50; $n++){

    $imageName = "0" . $n . ".jpg";

    $price = $prices[$n];

    $rating = 4 + ($n % 10) / 10;

    $displayNumber =
        str_pad($n, 2, "0", STR_PAD_LEFT);

    $availableQuantity = 2000 + (($n * 137) % 8000);

    $wholesalePrice = round($price * 0.70, 2);

?>

        <article

            class="card"

            data-num="<?= $n ?>"

            data-stock="<?= $availableQuantity ?>"

            data-retail="<?= $price ?>"

            data-wholesale="<?= $wholesalePrice ?>"

        >


            <!-- الصورة -->

            <div class="pic">

                <img

                    src="images/<?= htmlspecialchars($imageName) ?>"

                    alt="الأداة المنزلية رقم <?= $displayNumber ?>"

                    loading="lazy"

                >

            </div>


            <!-- المعلومات -->

            <div class="info">


                <div class="product-details" id="details-<?= $n ?>">

                    <button type="button" class="details-toggle" onclick="toggleDetails(<?= $n ?>)">

                        <span>
                            <i class="fa-solid fa-box-open"></i>
                            تفاصيل الكمية وسعر الجملة
                        </span>

                        <i class="fa-solid fa-chevron-down"></i>

                    </button>


                    <div class="details-content">

                        <div class="details-line">

                            <span>الكمية المتوفرة:</span>

                            <strong>
                                <?= number_format($availableQuantity) ?> قطعة
                            </strong>

                        </div>


                        <div class="details-line">

                            <span>سعر الجملة للقطعة:</span>

                            <strong>
                                <?= number_format($wholesalePrice, 2) ?> ₪
                            </strong>

                        </div>


                        <label class="details-line" for="qty-<?= $n ?>">

                            <span>الكمية المطلوبة:</span>

                        </label>


                        <input

                            class="quantity-input"

                            id="qty-<?= $n ?>"

                            type="number"

                            min="1"

                            max="<?= $availableQuantity ?>"

                            value="1"

                            oninput="updateTotal(<?= $n ?>)"

                        >


                        <div class="details-line">

                            <span>سعر القطعة:</span>

                            <strong id="unit-<?= $n ?>">
                                <?= number_format($price, 2) ?> ₪
                            </strong>

                        </div>


                        <div class="details-line total-line">

                            <span>الإجمالي:</span>

                            <strong id="total-<?= $n ?>">
                                <?= number_format($price, 2) ?> ₪
                            </strong>

                        </div>

                    </div>

                </div>


                <div>

                    <b>
                        <?= $price ?> ₪
                    </b>

                    <em>
                        ★ <?= number_format($rating,1) ?>
                    </em>

                </div>


                <button

                    type="button"

                    onclick="addCart(<?= $n ?>, this)"

                >

                    <i class="fa-solid fa-cart-shopping"></i>

                    إضافة إلى السلة

                </button>


            </div>

        </article>


<?php

}

?>


        <!-- لا توجد نتائج -->

        <div class="none" id="none">

            <i class="fa-solid fa-house"></i>

            <p>
                لا توجد نتيجة.
            </p>

        </div>


    </div>


</div>

</main>


<!-- =====================================================
     رسالة إضافة للسلة
===================================================== -->

<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastText"></span>

</div>
<script>

/* =====================================================
   فتح وإغلاق تفاصيل المنتج
===================================================== */

function toggleDetails(n){

    const box = document.getElementById("details-" + n);

    if (box) {
        box.classList.toggle("open");
    }

}


/* =====================================================
   حساب السعر حسب الكمية
   أقل من 10 قطع: سعر التجزئة
   10 قطع أو أكثر: سعر الجملة
===================================================== */

function updateTotal(n){

    const card = document.querySelector(
        '.card[data-num="' + n + '"]'
    );

    const input = document.getElementById("qty-" + n);

    const total = document.getElementById("total-" + n);

    const unit = document.getElementById("unit-" + n);

    if (!card || !input || !total) return;


    const stock = Number(card.dataset.stock || 0);

    const retailPrice = Number(card.dataset.retail || 0);

    const wholesalePrice = Number(card.dataset.wholesale || 0);


    let quantity = Number.parseInt(input.value, 10);


    if (!Number.isFinite(quantity) || quantity < 1) {

        quantity = 1;

    }


    if (quantity > stock) {

        quantity = stock;

        input.value = stock;

    }


    // تحديد السعر حسب الكمية

    const price = quantity >= 10
        ? wholesalePrice
        : retailPrice;


    // تحديث سعر القطعة

    if (unit) {

        unit.textContent =
            price.toLocaleString("en-US", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + " ₪";

    }


    // حساب الإجمالي

    const finalTotal = price * quantity;


    total.textContent =
        finalTotal.toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " ₪";

}


/* =====================================================
   إضافة المنتج إلى السلة
===================================================== */

function addCart(n, button){

    const input = document.getElementById("qty-" + n);

    const card = document.querySelector(
        '.card[data-num="' + n + '"]'
    );


    const quantity = input
        ? Number.parseInt(input.value, 10)
        : 1;


    const stock = card
        ? Number(card.dataset.stock || 0)
        : 0;


    if (!Number.isInteger(quantity) || quantity < 1) {

        showToast("يرجى إدخال كمية صحيحة أكبر من صفر ❌");

        return;

    }


    if (quantity > stock) {

        showToast("الكمية المطلوبة أكبر من الكمية المتوفرة ❌");

        return;

    }


    const formData = new URLSearchParams();

    formData.append("add_to_cart", "1");

    formData.append("product_id", n);

    formData.append("quantity", quantity);


    if (button) {

        button.disabled = true;

    }


    fetch(window.location.href, {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
        },

        body: formData.toString()

    })


    .then(response => response.text())


    .then(result => {

        result = result.trim();


        if (result === "success") {

            showToast(
                "تمت إضافة " +
                quantity.toLocaleString("en-US") +
                " قطعة من المنتج رقم " +
                ("0" + n) +
                " إلى السلة 🛒"
            );


        } else if (result === "login_required") {

            window.location.href =
                "login.php?redirect=home-tools.php";


        } else if (result === "quantity_error") {

            showToast(
                "الكمية المطلوبة تتجاوز المتاح لهذا المنتج ❌"
            );


        } else {

            showToast(
                "حدث خطأ أثناء إضافة المنتج إلى السلة ❌"
            );

        }

    })


    .catch(error => {

        console.error(error);

        showToast("تعذر الاتصال بالسلة ❌");

    })


    .finally(() => {

        if (button) {

            setTimeout(() => {

                button.disabled = false;

            }, 500);

        }

    });

}


/* =====================================================
   إظهار الرسالة
===================================================== */

function showToast(message){

    const toast =
        document.getElementById("toast");

    const toastText =
        document.getElementById("toastText");


    toastText.textContent = message;

    toast.classList.add("show");


    clearTimeout(window.tt);


    window.tt = setTimeout(

        () => {

            toast.classList.remove("show");

        },

        3000

    );

}


/* =====================================================
   البحث عن المنتجات
===================================================== */

const searchInput = document.getElementById("search");

if (searchInput) {

    searchInput.addEventListener("input", function(){

        const value = this.value.trim().toLowerCase();

        const cards = document.querySelectorAll(".card");

        let visibleCount = 0;


        cards.forEach(card => {

            const number = card.dataset.num;

            const productNumber =
                ("0" + number).slice(-2);


            const matches =
                productNumber.includes(value) ||
                number.includes(value);


            card.style.display = matches ? "" : "none";


            if (matches) {

                visibleCount++;

            }

        });


        document.getElementById("count").textContent =
            visibleCount + " منتج";


        document.getElementById("none").style.display =
            visibleCount === 0 ? "block" : "none";

    });

}


/* =====================================================
   حساب السعر عند تحميل الصفحة
===================================================== */

document.querySelectorAll(".card").forEach(card => {

    const n = card.dataset.num;

    updateTotal(n);

});

</script>

</body>

</html>