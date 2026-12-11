<?php
session_start();

/* =====================================================
   الاتصال بقاعدة البيانات
===================================================== */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


/* =====================================================
   معلومات المستخدم الحالي
===================================================== */

$isLoggedIn = isset($_SESSION["user_id"]);

$userName = $_SESSION["user_name"] ?? "زائر";
$userEmail = $_SESSION["user_email"] ?? "";


/* =====================================================
   إنشاء السلة إذا لم تكن موجودة
===================================================== */

if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}


/* =====================================================
   توحيد شكل السلة
===================================================== */

$normalizedCart = [];

foreach ($_SESSION["cart"] as $key => $item) {

    if (!is_array($item)) {
        continue;
    }

    $productId = isset($item["id"])
        ? trim((string)$item["id"])
        : trim((string)$key);

    if ($productId === "") {
        continue;
    }

    $productName = $item["name"] ?? "منتج ملابس";

    $productPrice = isset($item["price"])
        ? (float)$item["price"]
        : 0;

    $productImage = $item["image"] ?? "images/" . $productId . ".jpg";

    $productCategory = $item["category"] ?? "الملابس";

    $productQuantity = isset($item["quantity"])
        ? (int)$item["quantity"]
        : 1;

    if ($productQuantity < 1) {
        $productQuantity = 1;
    }

    if (isset($normalizedCart[$productId])) {

        $normalizedCart[$productId]["quantity"] += $productQuantity;

    } else {

        $normalizedCart[$productId] = [
            "id"       => $productId,
            "name"     => $productName,
            "price"    => $productPrice,
            "image"    => $productImage,
            "category" => $productCategory,
            "quantity" => $productQuantity
        ];
    }
}

$_SESSION["cart"] = $normalizedCart;


/* =====================================================
   العمليات الخاصة بالسلة
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";


    /* =================================================
       إضافة منتج
    ================================================= */

    if ($action === "add") {

        $productId = trim((string)($_POST["product_id"] ?? ""));

        $productName = trim($_POST["name"] ?? "منتج");
        $productPrice = (float)($_POST["price"] ?? 0);
        $productImage = trim($_POST["image"] ?? "");
        $productCategory = trim($_POST["category"] ?? "الملابس");

        if ($productId !== "") {

            if (isset($_SESSION["cart"][$productId])) {

                $_SESSION["cart"][$productId]["quantity"]++;

            } else {

                $_SESSION["cart"][$productId] = [
                    "id"       => $productId,
                    "name"     => $productName,
                    "price"    => $productPrice,
                    "image"    => $productImage,
                    "category" => $productCategory,
                    "quantity" => 1
                ];
            }
        }
    }


    /* =================================================
       زيادة الكمية
    ================================================= */

    elseif ($action === "increase") {

        $productId = trim((string)($_POST["product_id"] ?? ""));

        if (
            $productId !== "" &&
            isset($_SESSION["cart"][$productId])
        ) {

            $_SESSION["cart"][$productId]["quantity"]++;
        }
    }


    /* =================================================
       إنقاص الكمية
    ================================================= */

    elseif ($action === "decrease") {

        $productId = trim((string)($_POST["product_id"] ?? ""));

        if (
            $productId !== "" &&
            isset($_SESSION["cart"][$productId])
        ) {

            $_SESSION["cart"][$productId]["quantity"]--;

            if ($_SESSION["cart"][$productId]["quantity"] <= 0) {
                unset($_SESSION["cart"][$productId]);
            }
        }
    }


    /* =================================================
       حذف منتج
    ================================================= */

    elseif ($action === "remove") {

        $productId = trim((string)($_POST["product_id"] ?? ""));

        if ($productId !== "") {
            unset($_SESSION["cart"][$productId]);
        }
    }


    /* =================================================
       إفراغ السلة
    ================================================= */

    elseif ($action === "clear") {

        $_SESSION["cart"] = [];
    }


    /* =================================================
       إتمام الطلب
    ================================================= */

    elseif ($action === "checkout") {

        // يجب تسجيل الدخول قبل الانتقال لإتمام الطلب
        if (!$isLoggedIn) {
            header("Location: login.php?redirect=delivery.php");
            exit;
        }

        // التأكد أن السلة ليست فارغة
        if (empty($_SESSION["cart"])) {
            header("Location: cart.php");
            exit;
        }

        // نقل المستخدم إلى صفحة التوصيل والدفع
        // لا نحذف السلة هنا؛ سيتم حذفها بعد تأكيد الطلب من delivery.php
        header("Location: delivery.php");
        exit;
    }


    header("Location: cart.php");
    exit;
}


/* =====================================================
   حساب بيانات السلة
===================================================== */

$cart = $_SESSION["cart"];

$totalProducts = 0;
$subtotal = 0;

foreach ($cart as $item) {

    $quantity = (int)($item["quantity"] ?? 1);
    $price = (float)($item["price"] ?? 0);

    $totalProducts += $quantity;
    $subtotal += $price * $quantity;
}


/* =====================================================
   التوصيل
===================================================== */

$delivery = $subtotal > 0 ? 15 : 0;


/* =====================================================
   المجموع النهائي
===================================================== */

$grandTotal = $subtotal + $delivery;


/* =====================================================
   رسالة نجاح الطلب
===================================================== */

$orderSuccess = $_SESSION["order_success"] ?? "";

unset($_SESSION["order_success"]);

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>سلة المشتريات | المدينة الذكية</title>


<!-- Font Awesome -->

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>


<style>

/* =====================================================
   GENERAL
===================================================== */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {

    font-family: Arial, Tahoma, sans-serif;

    background:
        radial-gradient(
            circle at top right,
            rgba(53,217,255,0.08),
            transparent 35%
        ),
        radial-gradient(
            circle at bottom left,
            rgba(0,153,255,0.08),
            transparent 35%
        ),
        #06111d;

    color: white;

    min-height: 100vh;
}


/* =====================================================
   SIDEBAR - LEFT
===================================================== */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 250px;

    height: 100vh;

    background:
        linear-gradient(
            180deg,
            rgba(5,24,40,0.99),
            rgba(3,15,27,0.99)
        );

    border-right: 1px solid rgba(53,217,255,0.25);

    padding: 22px 14px;

    z-index: 1000;

    overflow-y: auto;

    box-shadow:
        5px 0 25px rgba(0,0,0,0.35);

    direction: rtl;
}


/* scrollbar */

.sidebar::-webkit-scrollbar {
    width: 4px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(53,217,255,0.25);
    border-radius: 10px;
}


/* =====================================================
   SIDEBAR LOGO
===================================================== */

.sidebar-logo {

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 10px;

    padding: 8px 5px 24px;

    margin-bottom: 8px;

    border-bottom: 1px solid rgba(255,255,255,0.06);

    direction: ltr;
}


.sidebar-logo-icon {

    width: 43px;
    height: 43px;

    border-radius: 13px;

    display: flex;

    align-items: center;
    justify-content: center;

    background:
        linear-gradient(
            135deg,
            #35d9ff,
            #159dcc
        );

    color: #03131f;

    font-size: 21px;

    box-shadow:
        0 0 20px rgba(53,217,255,0.25);
}


.sidebar-logo-text {

    display: flex;

    flex-direction: column;

    line-height: 1.1;

    text-align: right;
}


.sidebar-logo-text strong {

    color: white;

    font-size: 17px;

    letter-spacing: 1.2px;
}


.sidebar-logo-text span {

    color: #35d9ff;

    font-size: 10px;

    margin-top: 5px;

    letter-spacing: 0.6px;
}


/* =====================================================
   SIDEBAR MENU
===================================================== */

.sidebar-menu {

    display: flex;

    flex-direction: column;

    gap: 4px;

    direction: rtl;
}


/* links */

.side-link {

    position: relative;

    display: flex;

    align-items: center;

    gap: 12px;

    width: 100%;

    min-height: 45px;

    padding: 10px 13px;

    border-radius: 11px;

    text-decoration: none;

    color: #cbd9e5;

    font-size: 14px;

    transition: 0.3s;

    direction: rtl;
}


.side-link i {

    width: 21px;

    text-align: center;

    color: #7f9bad;

    font-size: 15px;

    transition: 0.3s;
}


.side-link span {

    direction: rtl;

    text-align: right;

    flex: 1;
}


.side-link:hover {

    background: rgba(53,217,255,0.10);

    color: #35d9ff;

    transform: translateX(3px);
}


.side-link:hover i {

    color: #35d9ff;
}


/* =====================================================
   ACTIVE LINK
===================================================== */

.side-link.active {

    background:
        linear-gradient(
            90deg,
            rgba(53,217,255,0.16),
            rgba(53,217,255,0.04)
        );

    color: #35d9ff;

    border-left: 3px solid #35d9ff;

    box-shadow:
        inset 0 0 20px rgba(53,217,255,0.03);
}


.side-link.active i {

    color: #35d9ff;

    text-shadow:
        0 0 8px rgba(53,217,255,0.5);
}


/* =====================================================
   NOTIFICATION
===================================================== */

.side-notification {

    display: flex;

    align-items: center;

    justify-content: center;

    min-width: 20px;

    height: 20px;

    padding: 0 5px;

    border-radius: 20px;

    background: #ff4d67;

    color: white;

    font-size: 10px;

    font-weight: bold;

    direction: ltr;

    box-shadow:
        0 0 10px rgba(255,77,103,0.3);
}


/* =====================================================
   DIVIDER
===================================================== */

.sidebar-divider {

    height: 1px;

    background:
        rgba(255,255,255,0.07);

    margin: 10px 8px;
}


/* =====================================================
   LOGOUT
===================================================== */

.logout-link {

    color: #ff8b98 !important;
}


.logout-link i {

    color: #ff687a !important;
}


.logout-link:hover {

    background: rgba(255,70,90,0.08) !important;

    color: #ff6d80 !important;
}


/* =====================================================
   SIDEBAR FOOTER
===================================================== */

.sidebar-footer {

    text-align: center;

    margin-top: 20px;

    padding: 15px 5px 5px;

    border-top: 1px solid rgba(255,255,255,0.06);

    color: #657d8f;

    font-size: 10px;

    line-height: 1.7;

    direction: rtl;
}


.sidebar-footer strong {

    display: block;

    color: #35d9ff;

    font-size: 11px;
}


/* =====================================================
   MAIN
===================================================== */

.main {

    width: calc(100% - 250px);

    margin-left: 250px;

    min-height: 100vh;

    padding: 25px;

    direction: rtl;
}


/* =====================================================
   TOP BAR
===================================================== */

.topbar {

    display: flex;

    align-items: center;

    justify-content: space-between;

    background: rgba(8,26,42,0.8);

    border: 1px solid rgba(53,217,255,0.15);

    border-radius: 18px;

    padding: 15px 20px;

    margin-bottom: 25px;

    backdrop-filter: blur(10px);
}


.welcome {

    color: #cbd9e5;

    font-size: 15px;
}


.welcome strong {

    color: #35d9ff;
}


.back-home {

    text-decoration: none;

    color: white;

    border: 1px solid rgba(53,217,255,0.35);

    padding: 9px 15px;

    border-radius: 10px;

    transition: 0.3s;
}


.back-home:hover {

    background: rgba(53,217,255,0.1);

    color: #35d9ff;
}


/* =====================================================
   PAGE HEADER
===================================================== */

.page-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 25px;
}


.page-header h1 {

    font-size: 34px;

    margin-bottom: 7px;

    color: white;
}


.page-header h1 span {

    color: #35d9ff;

    text-shadow:
        0 0 15px rgba(53,217,255,0.4);
}


.page-header p {

    color: #8ea6b9;

    font-size: 14px;
}


/* clear */

.clear-btn {

    border: 1px solid rgba(255,80,80,0.4);

    background: rgba(255,50,50,0.08);

    color: #ff7777;

    padding: 11px 18px;

    border-radius: 10px;

    cursor: pointer;

    font-size: 14px;

    transition: 0.3s;
}


.clear-btn:hover {

    background: rgba(255,50,50,0.15);

    transform: translateY(-2px);
}


/* =====================================================
   SUCCESS
===================================================== */

.success-message {

    background: rgba(30,200,120,0.1);

    border: 1px solid rgba(30,200,120,0.35);

    color: #61f0ae;

    padding: 15px 18px;

    border-radius: 12px;

    margin-bottom: 20px;

    animation: fadeIn 0.4s ease;
}


/* =====================================================
   CART LAYOUT
===================================================== */

.cart-layout {

    display: grid;

    grid-template-columns: minmax(0, 1fr) 350px;

    gap: 25px;

    align-items: start;
}


/* =====================================================
   PRODUCTS
===================================================== */

.cart-products {

    display: flex;

    flex-direction: column;

    gap: 15px;
}


.cart-item {

    background:
        linear-gradient(
            135deg,
            rgba(12,37,58,0.9),
            rgba(6,23,38,0.9)
        );

    border: 1px solid rgba(53,217,255,0.15);

    border-radius: 18px;

    padding: 15px;

    display: grid;

    grid-template-columns: 110px 1fr auto;

    gap: 18px;

    align-items: center;

    transition: 0.3s;

    box-shadow:
        0 8px 25px rgba(0,0,0,0.18);
}


.cart-item:hover {

    border-color: rgba(53,217,255,0.4);

    transform: translateY(-2px);

    box-shadow:
        0 10px 30px rgba(53,217,255,0.08);
}


/* image */

.product-image {

    width: 110px;

    height: 125px;

    border-radius: 14px;

    overflow: hidden;

    background: #102536;

    border: 1px solid rgba(53,217,255,0.15);
}


.product-image img {

    width: 100%;

    height: 100%;

    object-fit: cover;

    display: block;
}


/* info */

.product-category {

    display: inline-block;

    font-size: 12px;

    color: #35d9ff;

    background: rgba(53,217,255,0.08);

    padding: 5px 9px;

    border-radius: 7px;

    margin-bottom: 8px;
}


.product-name {

    font-size: 18px;

    margin-bottom: 8px;

    color: white;
}


.product-price {

    color: #8ea6b9;

    font-size: 14px;
}


.product-price strong {

    color: #35d9ff;

    font-size: 17px;
}


/* =====================================================
   QUANTITY
===================================================== */

.quantity-box {

    display: flex;

    align-items: center;

    gap: 8px;

    margin-top: 15px;
}


.quantity-box form {

    margin: 0;
}


.quantity-btn {

    width: 32px;

    height: 32px;

    border-radius: 8px;

    border: 1px solid rgba(53,217,255,0.3);

    background: rgba(53,217,255,0.07);

    color: #35d9ff;

    cursor: pointer;

    font-size: 18px;

    transition: 0.2s;
}


.quantity-btn:hover {

    background: rgba(53,217,255,0.18);
}


.quantity-number {

    min-width: 32px;

    text-align: center;

    font-weight: bold;
}


/* =====================================================
   ITEM SIDE
===================================================== */

.item-side {

    display: flex;

    flex-direction: column;

    align-items: flex-end;

    justify-content: space-between;

    height: 100%;

    min-height: 110px;
}


.item-total {

    font-size: 19px;

    font-weight: bold;

    color: #35d9ff;
}


.remove-btn {

    border: none;

    background: rgba(255,70,70,0.08);

    color: #ff7777;

    padding: 8px 11px;

    border-radius: 8px;

    cursor: pointer;

    transition: 0.3s;
}


.remove-btn:hover {

    background: rgba(255,70,70,0.18);
}


/* =====================================================
   SUMMARY
===================================================== */

.summary {

    position: sticky;

    top: 25px;

    background:
        linear-gradient(
            145deg,
            rgba(10,34,53,0.95),
            rgba(5,20,34,0.95)
        );

    border: 1px solid rgba(53,217,255,0.2);

    border-radius: 20px;

    padding: 22px;

    box-shadow:
        0 15px 40px rgba(0,0,0,0.2);
}


.summary h2 {

    font-size: 21px;

    margin-bottom: 20px;

    color: white;
}


.summary-row {

    display: flex;

    justify-content: space-between;

    align-items: center;

    color: #a9bdcb;

    padding: 12px 0;

    border-bottom: 1px solid rgba(255,255,255,0.06);
}


.summary-row strong {

    color: white;
}


.summary-total {

    display: flex;

    justify-content: space-between;

    align-items: center;

    padding-top: 18px;

    margin-top: 5px;
}


.summary-total span {

    color: white;

    font-size: 17px;
}


.summary-total strong {

    color: #35d9ff;

    font-size: 25px;

    text-shadow:
        0 0 12px rgba(53,217,255,0.4);
}


/* =====================================================
   CHECKOUT
===================================================== */

.checkout-btn {

    width: 100%;

    border: none;

    background:
        linear-gradient(
            135deg,
            #35d9ff,
            #159dcc
        );

    color: #03131f;

    padding: 14px;

    border-radius: 12px;

    font-weight: bold;

    font-size: 16px;

    cursor: pointer;

    margin-top: 22px;

    transition: 0.3s;

    box-shadow:
        0 8px 20px rgba(53,217,255,0.18);
}


.checkout-btn:hover {

    transform: translateY(-2px);

    box-shadow:
        0 12px 25px rgba(53,217,255,0.3);
}


/* =====================================================
   SECURE
===================================================== */

.secure-box {

    margin-top: 18px;

    padding: 13px;

    background: rgba(53,217,255,0.05);

    border: 1px solid rgba(53,217,255,0.1);

    border-radius: 10px;

    color: #8ea6b9;

    font-size: 12px;

    line-height: 1.7;

    text-align: center;
}


/* =====================================================
   EMPTY CART
===================================================== */

.empty-cart {

    min-height: 500px;

    display: flex;

    align-items: center;

    justify-content: center;

    text-align: center;

    background:
        linear-gradient(
            145deg,
            rgba(9,34,54,0.9),
            rgba(4,20,34,0.9)
        );

    border: 1px solid rgba(53,217,255,0.15);

    border-radius: 20px;

    padding: 40px;
}


.empty-icon {

    font-size: 70px;

    margin-bottom: 20px;

    filter:
        drop-shadow(
            0 0 15px rgba(53,217,255,0.3)
        );
}


.empty-cart h2 {

    font-size: 26px;

    margin-bottom: 10px;
}


.empty-cart p {

    color: #8ea6b9;

    margin-bottom: 25px;
}


.explore-btn {

    display: inline-block;

    text-decoration: none;

    color: #03131f;

    background:
        linear-gradient(
            135deg,
            #35d9ff,
            #159dcc
        );

    padding: 13px 25px;

    border-radius: 11px;

    font-weight: bold;

    transition: 0.3s;
}


.explore-btn:hover {

    transform: translateY(-2px);

    box-shadow:
        0 10px 25px rgba(53,217,255,0.25);
}


/* =====================================================
   ANIMATION
===================================================== */

@keyframes fadeIn {

    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}


/* =====================================================
   RESPONSIVE
===================================================== */

@media (max-width: 1100px) {

    .cart-layout {

        grid-template-columns: 1fr;
    }

    .summary {

        position: static;
    }
}


@media (max-width: 800px) {

    .sidebar {

        width: 210px;
    }

    .main {

        width: calc(100% - 210px);

        margin-left: 210px;
    }

    .cart-item {

        grid-template-columns: 90px 1fr;
    }

    .product-image {

        width: 90px;

        height: 110px;
    }

    .item-side {

        grid-column: 1 / -1;

        flex-direction: row;

        align-items: center;

        min-height: auto;
    }
}


@media (max-width: 600px) {

    .sidebar {

        position: relative;

        left: auto;

        width: 100%;

        height: auto;
    }

    .main {

        width: 100%;

        margin-left: 0;

        padding: 15px;
    }

    .page-header {

        flex-direction: column;

        align-items: flex-start;
    }

    .cart-item {

        grid-template-columns: 80px 1fr;

        gap: 12px;
    }

    .product-image {

        width: 80px;

        height: 100px;
    }

    .product-name {

        font-size: 15px;
    }
}


/* =====================================================
   تعديل موضع القائمة الجانبية فقط: تثبيتها على اليمين
===================================================== */
.sidebar {
    left: auto !important;
    right: 0 !important;
    border-right: 0 !important;
    border-left: 1px solid rgba(53,217,255,0.25) !important;
}

.main {
    margin-left: 0 !important;
    margin-right: 250px !important;
    width: calc(100% - 250px) !important;
}

@media (max-width: 800px) {
    .main {
        margin-left: 0 !important;
        margin-right: 210px !important;
        width: calc(100% - 210px) !important;
    }
}

@media (max-width: 600px) {
    .sidebar {
        position: relative !important;
        left: auto !important;
        right: auto !important;
        width: 100% !important;
    }

    .main {
        width: 100% !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
}

</style>

</head>


<body>


<!-- =====================================================
     SIDEBAR - LEFT
===================================================== -->

<aside class="sidebar">


    <!-- LOGO -->

    <div class="sidebar-logo">

        <div class="sidebar-logo-icon">

            <i class="fa-solid fa-city"></i>

        </div>


        <div class="sidebar-logo-text">

            <strong>SMART CITY</strong>

            <span>A Better Tomorrow</span>

        </div>

    </div>



    <!-- MENU -->

    <nav class="sidebar-menu">


        <a href="index.php" class="side-link">

            <i class="fa-solid fa-house"></i>

            <span>الرئيسية</span>

        </a>


        <a href="residential.php" class="side-link">

            <i class="fa-solid fa-house-chimney"></i>

            <span>المنطقة السكنية</span>

        </a>


        <a href="healthcare.php" class="side-link">

            <i class="fa-solid fa-hospital"></i>

            <span>المنطقة الصحية</span>

        </a>


        <a href="education.php" class="side-link">

            <i class="fa-solid fa-graduation-cap"></i>

            <span>المنطقة التعليمية</span>

        </a>


        <a href="transportation.php" class="side-link">

            <i class="fa-solid fa-car"></i>

            <span>النقل والمرور</span>

        </a>


        <!-- ACTIVE COMMERCIAL -->

        <a href="commercial.php" class="side-link active">

            <i class="fa-solid fa-store"></i>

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

            <i class="fa-solid fa-city"></i>

            <span>مركز المدينة</span>

        </a>



        <!-- DIVIDER -->

        <div class="sidebar-divider"></div>



        <a href="map.php" class="side-link">

            <i class="fa-solid fa-map-location-dot"></i>

            <span>الخريطة الشاملة</span>

        </a>


        <a href="notifications.php" class="side-link">

            <i class="fa-solid fa-bell"></i>

            <span>التنبيهات العامة</span>

            

        </a>


        <a href="profile.php" class="side-link">

            <i class="fa-solid fa-id-card"></i>

            <span >الملف الشخصي   </span>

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


    </nav>



    <!-- FOOTER -->

    <div class="sidebar-footer">

        <strong>مدينتنا ... مستقبل أفضل</strong>

        Our City .. A Smarter Tomorrow

    </div>


</aside>



<!-- =====================================================
     MAIN
===================================================== -->

<main class="main">


    <!-- TOP BAR -->

    <div class="topbar">

        <div class="welcome">

            مرحباً

            <strong>
                <?= htmlspecialchars($userName) ?>
            </strong>

            👋

        </div>


        <a href="commercial.php" class="back-home">

            ← العودة للمنطقة التجارية

        </a>

    </div>



    <!-- PAGE HEADER -->

    <div class="page-header">

        <div>

            <h1>

                🛒 سلة <span>المشتريات</span>

            </h1>

            <p>

                راجعي المنتجات المختارة قبل إتمام طلبك

            </p>

        </div>


        <?php if (!empty($cart)): ?>

            <form
                method="POST"
                onsubmit="return confirm('هل أنت متأكد من إفراغ السلة بالكامل؟');"
            >

                <input
                    type="hidden"
                    name="action"
                    value="clear"
                >

                <button
                    type="submit"
                    class="clear-btn"
                >

                    🗑️ إفراغ السلة

                </button>

            </form>

        <?php endif; ?>

    </div>



    <!-- SUCCESS MESSAGE -->

    <?php if (!empty($orderSuccess)): ?>

        <div class="success-message">

            <?= htmlspecialchars($orderSuccess) ?>

        </div>

    <?php endif; ?>



    <!-- =================================================
         EMPTY CART
    ================================================= -->

    <?php if (empty($cart)): ?>


        <div class="empty-cart">

            <div>

                <div class="empty-icon">

                    🛒

                </div>

                <h2>

                    سلة المشتريات فارغة

                </h2>

                <p>

                    لم تقومي بإضافة أي منتجات إلى السلة حتى الآن.

                </p>

                <a
                    href="commercial.php"
                    class="explore-btn"
                >

                    🛍️ استكشاف المنطقة التجارية

                </a>

            </div>

        </div>


    <?php else: ?>


        <!-- =================================================
             CART
        ================================================= -->

        <div class="cart-layout">


            <!-- PRODUCTS -->

            <div class="cart-products">


                <?php foreach ($cart as $product): ?>

                    <?php

                    $productId = (string)$product["id"];

                    $productName =
                        $product["name"] ?? "منتج";

                    $productPrice =
                        (float)($product["price"] ?? 0);

                    $productImage =
                        $product["image"] ??
                        "images/" . $productId . ".jpg";

                    $productCategory =
                        $product["category"] ??
                        "الملابس";

                    $quantity =
                        (int)($product["quantity"] ?? 1);

                    $itemTotal =
                        $productPrice * $quantity;

                    ?>


                    <div class="cart-item">


                        <!-- IMAGE -->

                        <div class="product-image">

                            <img
                                src="<?= htmlspecialchars($productImage) ?>"
                                alt="<?= htmlspecialchars($productName) ?>"
                                onerror="this.src='images/1.jpg';"
                            >

                        </div>



                        <!-- INFO -->

                        <div>

                            <span class="product-category">

                                <?= htmlspecialchars($productCategory) ?>

                            </span>


                            <h3 class="product-name">

                                <?= htmlspecialchars($productName) ?>

                            </h3>


                            <div class="product-price">

                                السعر:

                                <strong>

                                    <?= number_format($productPrice, 2) ?>

                                    ₪

                                </strong>

                            </div>



                            <!-- QUANTITY -->

                            <div class="quantity-box">


                                <!-- DECREASE -->

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="decrease"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="quantity-btn"
                                    >

                                        −

                                    </button>

                                </form>



                                <span class="quantity-number">

                                    <?= $quantity ?>

                                </span>



                                <!-- INCREASE -->

                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="increase"
                                    >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $productId ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="quantity-btn"
                                    >

                                        +

                                    </button>

                                </form>


                            </div>

                        </div>



                        <!-- SIDE -->

                        <div class="item-side">


                            <div class="item-total">

                                <?= number_format($itemTotal, 2) ?>

                                ₪

                            </div>



                            <form
                                method="POST"
                                onsubmit="return confirm('هل تريد حذف هذا المنتج من السلة؟');"
                            >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="remove"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= $productId ?>"
                                >

                                <button
                                    type="submit"
                                    class="remove-btn"
                                >

                                    🗑️ حذف

                                </button>

                            </form>


                        </div>


                    </div>


                <?php endforeach; ?>


            </div>



            <!-- =================================================
                 SUMMARY
            ================================================= -->

            <aside class="summary">


                <h2>

                    ملخص الطلب 🧾

                </h2>



                <div class="summary-row">

                    <span>

                        عدد المنتجات

                    </span>

                    <strong>

                        <?= $totalProducts ?>

                    </strong>

                </div>



                <div class="summary-row">

                    <span>

                        المجموع الفرعي

                    </span>

                    <strong>

                        <?= number_format($subtotal, 2) ?>

                        ₪

                    </strong>

                </div>



                <div class="summary-row">

                    <span>

                        رسوم التوصيل

                    </span>

                    <strong>

                        <?php if ($delivery > 0): ?>

                            <?= number_format($delivery, 2) ?> ₪

                        <?php else: ?>

                            0.00 ₪

                        <?php endif; ?>

                    </strong>

                </div>



                <div class="summary-total">

                    <span>

                        الإجمالي

                    </span>

                    <strong>

                        <?= number_format($grandTotal, 2) ?>

                        ₪

                    </strong>

                </div>



                <!-- CHECKOUT -->

                <?php if ($isLoggedIn): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="action"
                            value="checkout"
                        >

                        <button
                            type="submit"
                            class="checkout-btn"
                        >

                            💳 إتمام الطلب

                        </button>

                    </form>

                <?php else: ?>

                    <a
                        href="login.php"
                        class="checkout-btn"
                        style="
                            display:block;
                            text-align:center;
                            text-decoration:none;
                        "
                    >

                        🔐 تسجيل الدخول وإتمام الطلب

                    </a>

                <?php endif; ?>



                <!-- SECURE -->

                <div class="secure-box">

                    🔒 بيانات السلة محفوظة داخل الجلسة بشكل آمن.

                    <br>

                    يمكن ربط الطلبات لاحقاً بقاعدة بيانات

                    <strong>smartcity</strong>.

                </div>


            </aside>


        </div>


    <?php endif; ?>


</main>


</body>

</html>