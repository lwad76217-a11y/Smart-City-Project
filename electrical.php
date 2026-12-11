<?php

session_start();

/* =========================
   المستخدم الحالي
========================= */

$isLoggedIn = isset($_SESSION["user_id"]);

$userName = $_SESSION["user_name"] ?? "زائر";

$userRole = $_SESSION["user_role"] ?? "citizen";

$roles = [
    "citizen"  => "مواطن",
    "employee" => "موظف",
    "admin"    => "مدير النظام"
];

$displayRole = $roles[$userRole] ?? $userRole;


/* =========================
   أسعار الأدوات الكهربائية
========================= */

$prices = [

    1=>1800, 2=>2200, 3=>1500, 4=>1900, 5=>1700,
    6=>250, 7=>85, 8=>310, 9=>175, 10=>140,

    11=>200, 12=>275, 13=>110, 14=>160, 15=>350,
    16=>90, 17=>130, 18=>240, 19=>190, 20=>125,

    21=>280, 22=>100, 23=>145, 24=>320, 25=>180,
    26=>75, 27=>115, 28=>260, 29=>135, 30=>210,

    31=>165, 32=>290, 33=>105, 34=>230, 35=>155,
    36=>300, 37=>195, 38=>125, 39=>270, 40=>185,

    41=>2200, 42=>1500, 43=>2800, 44=>1750, 45=>1300,
    46=>2400, 47=>1900, 48=>3200, 49=>1600, 50=>2750

];


/* =========================
   أسماء صور المنتجات
========================= */

$imageFiles = [];

for ($i = 1; $i <= 40; $i++) {
    $imageFiles[] = "t" . $i . ".jpg";
}

for ($i = 1; $i <= 5; $i++) {
    $imageFiles[] = "g" . $i . ".jpg";
}

for ($i = 1; $i <= 5; $i++) {
    $imageFiles[] = "j" . $i . ".jpg";
}


/* =========================
   الاتصال بقاعدة البيانات
========================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
/* =========================
   إضافة المنتج إلى السلة
   نظام التجزئة والجملة
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"])) {

    if (!$isLoggedIn) {
        echo "login_required";
        exit;
    }

    $productId = intval($_POST["product_id"] ?? 0);
    $quantity = intval($_POST["quantity"] ?? 1);

    /* التحقق من رقم المنتج */
    if (
        $productId < 1 ||
        $productId > 50 ||
        !isset($prices[$productId])
    ) {
        echo "error";
        exit;
    }

    $availableStock = 100;

    if ($quantity < 1 || $quantity > $availableStock) {
        echo "invalid_quantity";
        exit;
    }

    /* بيانات المنتج */
    $imageName = $imageFiles[$productId - 1];

    $imageCode = pathinfo($imageName, PATHINFO_FILENAME);

    $retailPrice = (float)$prices[$productId];

    $wholesalePrice = round($retailPrice * 0.70, 2);

    $productName = "الأداة الكهربائية " . $imageCode;

    $dbProductId = "electrical_" . $productId;

    $category = "الأدوات الكهربائية";

    $productType = "electrical";

    $size = "";
    $color = "";

    $userId = (int)$_SESSION["user_id"];


    /* البحث عن المنتج في سلة المستخدم */
    $check = $conn->prepare("
        SELECT id, quantity
        FROM cart
        WHERE user_id = ?
        AND product_id = ?
        AND size = ?
        AND color = ?
        LIMIT 1
    ");

    if (!$check) {
        echo "db_error";
        exit;
    }

    $check->bind_param(
        "isss",
        $userId,
        $dbProductId,
        $size,
        $color
    );

    $check->execute();

    $result = $check->get_result();

    $row = $result ? $result->fetch_assoc() : null;

    $oldQuantity = $row ? (int)$row["quantity"] : 0;

    /* الكمية الإجمالية بعد الإضافة */
    $totalQuantity = $oldQuantity + $quantity;

    if ($totalQuantity > $availableStock) {

        $remaining = max(0, $availableStock - $oldQuantity);

        $check->close();

        echo "stock_error:" . $remaining;
        exit;
    }


    /* تحديد سعر القطعة حسب إجمالي الكمية */
    if ($totalQuantity >= 10) {

        $finalPrice = $wholesalePrice;

    } else {

        $finalPrice = $retailPrice;

    }


    /* =========================
       تحديث المنتج الموجود
    ========================= */

    if ($row) {

        $cartRowId = (int)$row["id"];

        $update = $conn->prepare("
            UPDATE cart
            SET quantity = ?, price = ?
            WHERE id = ? AND user_id = ?
        ");

        if (!$update) {
            $check->close();
            echo "db_error";
            exit;
        }

        $update->bind_param(
            "idii",
            $totalQuantity,
            $finalPrice,
            $cartRowId,
            $userId
        );

        $ok = $update->execute();

        $update->close();

        if (!$ok) {
            $check->close();
            echo "db_error";
            exit;
        }

    } else {

        /* =========================
           إضافة منتج جديد
        ========================= */

        $imagePath = "images/" . $imageName;

        $insert = $conn->prepare("
            INSERT INTO cart
            (
                user_id,
                product_id,
                product_name,
                price,
                image,
                category,
                product_type,
                size,
                color,
                quantity
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$insert) {
            $check->close();
            echo "db_error";
            exit;
        }

        $insert->bind_param(
            "issdsssssi",
            $userId,
            $dbProductId,
            $productName,
            $finalPrice,
            $imagePath,
            $category,
            $productType,
            $size,
            $color,
            $quantity
        );

        $ok = $insert->execute();

        $insert->close();

        if (!$ok) {
            $check->close();
            echo "db_error";
            exit;
        }
    }

    $check->close();


    /* =========================
       تحديث Session
    ========================= */

    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    $cartId = "electrical_" . $productId;

    if (isset($_SESSION["cart"][$cartId])) {

        $_SESSION["cart"][$cartId]["quantity"] =
            intval($_SESSION["cart"][$cartId]["quantity"]) + $quantity;

        $_SESSION["cart"][$cartId]["price"] = $finalPrice;

    } else {

        $_SESSION["cart"][$cartId] = [

            "id" => $cartId,

            "product_id" => $dbProductId,

            "name" => $productName,

            "price" => $finalPrice,

            "image" => "images/" . $imageName,

            "category" => $category,

            "type" => $productType,

            "size" => "",

            "color" => "",

            "quantity" => $quantity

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

<title>الأدوات الكهربائية | المدينة الذكية</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

* {
    box-sizing: border-box;
}

html {
    width: 100%;
    min-height: 100%;
    overflow-x: hidden;
}

body {
    margin: 0;
    width: 100%;
    min-height: 100vh;
    background: #07111d;
    color: #fff;
    font-family: "Segoe UI", Tahoma, Arial, sans-serif;
    overflow-x: hidden;
}

/* ===== SIDEBAR ===== */

.sidebar {
    position: fixed;
    top: 0;
    right: 0;
    width: 250px;
    height: 100vh;
    background: linear-gradient(180deg,#081522 0%,#06111c 100%);
    border-left: 1px solid rgba(53,217,255,.16);
    box-shadow: -10px 0 40px rgba(0,0,0,.25);
    z-index: 1000;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 20px 14px 25px;
}

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 8px 22px;
    margin-bottom: 8px;
}

.sidebar-logo-icon {
    width: 48px;
    height: 48px;
    min-width: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg,#35d9ff,#117ea3);
    color: #03121c;
    font-size: 23px;
    box-shadow: 0 0 25px rgba(53,217,255,.2);
}

.sidebar-logo-text h1 {
    margin: 0;
    font-size: 18px;
    letter-spacing: 1px;
    color: #fff;
}

.sidebar-logo-text span {
    display: block;
    margin-top: 3px;
    color: #718899;
    font-size: 10px;
    letter-spacing: .7px;
}

.sidebar-menu {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.side-link {
    position: relative;
    display: flex;
    align-items: center;
    gap: 13px;
    min-height: 47px;
    padding: 0 14px;
    border-radius: 12px;
    color: #9eb2c1;
    text-decoration: none;
    font-size: 14px;
    transition: background .25s ease, color .25s ease, transform .25s ease;
}

.side-link i {
    width: 20px;
    min-width: 20px;
    text-align: center;
    font-size: 16px;
}

.side-link span {
    white-space: nowrap;
}

.side-link:hover {
    background: rgba(53,217,255,.08);
    color: #35d9ff;
    transform: translateX(-2px);
}

.side-link.active {
    background: linear-gradient(90deg,rgba(53,217,255,.16),rgba(53,217,255,.05));
    color: #35d9ff;
    border: 1px solid rgba(53,217,255,.12);
}

.side-link.active::before {
    content: "";
    position: absolute;
    left: 0;
    width: 3px;
    height: 25px;
    border-radius: 0 5px 5px 0;
    background: #35d9ff;
    box-shadow: 0 0 12px rgba(53,217,255,.6);
}

.sidebar-divider {
    height: 1px;
    background: linear-gradient(90deg,transparent,rgba(255,255,255,.10),transparent);
    margin: 10px 8px;
}

.notification-link {
    position: relative;
}

.side-notification {
    margin-right: auto;
    min-width: 21px;
    height: 21px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: #ff4f6d;
    color: #fff;
    font-size: 10px;
    font-weight: 800;
}

.logout-link {
    margin-top: 5px;
    color: #e28b96;
}

.logout-link:hover {
    color: #ff6577;
    background: rgba(255,80,100,.08);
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
    line-height: 1.6;
}

.sidebar-footer span {
    display: block;
    color: #526b7c;
    font-size: 9px;
    letter-spacing: .4px;
    line-height: 1.5;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(53,217,255,.15);
    border-radius: 10px;
}

/* ===== MAIN ===== */

.main {
    width: calc(100% - 250px);
    min-height: 100vh;
    margin-right: 250px;
}

.page {
    width: 100%;
    max-width: 1700px;
    margin: 0 auto;
    padding: 28px 42px 70px;
}

/* ===== TOP ===== */

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 22px;
    width: 100%;
}

.back {
    color: #9eb2c1;
    text-decoration: none;
    font-size: 14px;
    white-space: nowrap;
    transition: .25s;
}

.back:hover {
    color: #35d9ff;
}

.user {
    display: flex;
    gap: 10px;
    align-items: center;
    padding: 9px 14px;
    background: #0c1b29;
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 14px;
    flex-shrink: 0;
}

.user i {
    color: #35d9ff;
    font-size: 20px;
}

.user small {
    display: block;
    color: #8399aa;
}

/* ===== HERO ===== */

.hero {
    width: 100%;
    min-height: 250px;
    border-radius: 27px;
    padding: 48px 55px;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    background:
        linear-gradient(90deg,rgba(3,12,22,.96),rgba(3,12,22,.68),rgba(3,12,22,.25)),
        url("images/commercial.jpg") center/cover;
    border: 1px solid rgba(53,217,255,.2);
    box-shadow: 0 20px 55px #0005;
}

.hero h1 {
    font-size: 50px;
    margin: 8px 0;
}

/* ===== SEARCH ===== */

.toolbar {
    display: flex;
    gap: 15px;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    margin-bottom: 28px;
    width: 100%;
}

.search {
    position: relative;
    flex: 1 1 360px;
    min-width: 260px;
}

.search i {
    position: absolute;
    right: 17px;
    top: 50%;
    transform: translateY(-50%);
    color: #35d9ff;
}

.search input {
    width: 100%;
    height: 52px;
    border-radius: 15px;
    border: 1px solid rgba(53,217,255,.18);
    background: #0c1b29;
    color: #fff;
    padding: 0 48px 0 15px;
    outline: none;
    font-size: 15px;
}

.search input::placeholder {
    color: #718899;
}

.search input:focus {
    border-color: rgba(53,217,255,.5);
    box-shadow: 0 0 20px rgba(53,217,255,.07);
}

/* ===== HEADING ===== */

.heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin: 10px 0 18px;
}

.heading h2 {
    margin: 0;
    font-size: 27px;
}

.count {
    color: #8198a9;
    white-space: nowrap;
}

/* ===== PRODUCTS ===== */

.grid {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 22px;
    width: 100%;
    align-items: start;
}

.card {
    min-width: 0;
    background: linear-gradient(145deg,#112235,#081522);
    border: 1px solid rgba(255,255,255,.07);
    border-radius: 21px;
    overflow: hidden;
    transition: .25s;
}

.card:hover {
    transform: translateY(-5px);
    border-color: rgba(53,217,255,.32);
    box-shadow: 0 15px 35px rgba(0,0,0,.22);
}

.pic {
    width: 100%;
    height: 260px;
    background: #101c28;
    position: relative;
    overflow: hidden;
}

.pic img {
    width: 100%;
    height: 100%;
    display: block;
    object-fit: cover;
    object-position: center;
    background: #101c28;
}

.info {
    padding: 15px;
}

.info > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 13px;
}

.info b {
    font-size: 20px;
}

.info em {
    font-style: normal;
    color: #ffd45c;
    direction: ltr;
}

/* ===== CART BUTTON ===== */

.info button {
    width: 100%;
    min-height: 48px;
    border: 0;
    border-radius: 13px;
    background: linear-gradient(135deg,#35d9ff,#159fc7);
    color: #03121b;
    font-size: 14px;
    font-weight: 800;
    font-family: inherit;
    cursor: pointer;
    transition: .25s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
}

.info button i {
    font-size: 16px;
}

.info button:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(53,217,255,.2);
}

/* ===== QUANTITY / WHOLESALE ===== */

.details-toggle {
    width: 100%;
    min-height: 45px;
    margin: 8px 0 0;
    padding: 10px 12px;
    border: 1px solid rgba(53,217,255,.16);
    border-radius: 13px;
    background: rgba(53,217,255,.06);
    color: #dce8f0;
    font-family: inherit;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    transition: background .25s,border-color .25s;
}

.info button.details-toggle {
    background: rgba(53,217,255,.06);
    color: #dce8f0;
    border: 1px solid rgba(53,217,255,.16);
    box-shadow: none;
    transform: none;
}

.info button.details-toggle:hover {
    background: rgba(53,217,255,.12);
    color: #35d9ff;
    border-color: rgba(53,217,255,.3);
    box-shadow: none;
    transform: none;
}

.details-toggle .toggle-icon {
    color: #35d9ff;
    font-size: 13px;
}

.details-toggle .toggle-chevron {
    color: #35d9ff;
    font-size: 12px;
    transition: transform .25s;
}

.details-toggle[aria-expanded="true"] .toggle-chevron {
    transform: rotate(180deg);
}

.price-details {
    display: block !important;
    margin: 12px 0 !important;
    padding: 12px;
    background: rgba(53,217,255,.055);
    border: 1px solid rgba(53,217,255,.14);
    border-radius: 12px;
}

.price-details[hidden] {
    display: none !important;
}

.retail-price {
    color: #fff;
    font-weight: 800;
    font-size: 20px;
}

.stock-line {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    color: #91a8b8;
    font-size: 12px;
    margin-bottom: 9px;
}

.quantity-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    color: #dceaf2;
    font-size: 13px;
    margin: 8px 0;
}

.quantity-input {
    width: 90px;
    padding: 9px 10px;
    border: 1px solid rgba(53,217,255,.3);
    border-radius: 9px;
    background: #07111d;
    color: #fff;
    font: inherit;
    text-align: center;
    outline: none;
}

.wholesale-line,
.total-line {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin-top: 9px;
    font-size: 13px;
    color: #c5d5df;
}

.wholesale-line strong {
    color: #35d9ff;
}

.total-line {
    padding-top: 9px;
    border-top: 1px solid rgba(255,255,255,.09);
    font-weight: 800;
    color: #fff;
    font-size: 15px;
}

.total-line strong {
    color: #35d9ff;
}

/* ===== NONE ===== */

.none {
    display: none;
    grid-column: 1/-1;
    text-align: center;
    padding: 60px;
    color: #8fa4b3;
}

.none i {
    font-size: 40px;
    color: #35d9ff;
    margin-bottom: 12px;
}

.none p {
    margin: 0;
}

/* ===== TOAST ===== */

.toast {
    position: fixed;
    top: 25px;
    right: 25px;
    z-index: 2000;
    background: #081c2b;
    border: 1px solid #35d9ff66;
    border-radius: 15px;
    padding: 15px 18px;
    min-width: 280px;
    transform: translateX(130%);
    opacity: 0;
    transition: .3s;
    display: flex;
    gap: 10px;
    align-items: center;
    box-shadow: 0 15px 40px rgba(0,0,0,.35);
}

.toast.show {
    transform: translateX(0);
    opacity: 1;
}

.toast i {
    color: #35d9ff;
}

/* ===== RESPONSIVE ===== */

@media(max-width:1450px) {

    .page {
        padding-left: 32px;
        padding-right: 32px;
    }

    .grid {
        gap: 18px;
    }
}

@media(max-width:1200px) {

    .grid {
        grid-template-columns: repeat(3,minmax(0,1fr));
    }

    .hero {
        min-height: 230px;
    }

    .pic {
        height: 240px;
    }
}

@media(max-width:900px) {

    .sidebar {
        width: 220px;
    }

    .main {
        width: calc(100% - 220px);
        margin-right: 220px;
    }

    .page {
        padding: 22px 20px 55px;
    }

    .top {
        align-items: flex-start;
    }

    .toolbar {
        align-items: stretch;
    }

    .search {
        flex-basis: 100%;
    }

    .grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 16px;
    }

    .hero {
        min-height: 210px;
        padding: 38px 35px;
    }

    .hero h1 {
        font-size: 42px;
    }

    .pic {
        height: 220px;
    }
}

@media(max-width:700px) {

    .sidebar {
        position: relative;
        right: auto;
        top: auto;
        width: 100%;
        height: auto;
        min-height: auto;
        border-left: 0;
        border-bottom: 1px solid rgba(53,217,255,.12);
        padding: 15px;
    }

    .sidebar-logo {
        justify-content: center;
    }

    .sidebar-menu {
        display: grid;
        grid-template-columns: repeat(2,minmax(0,1fr));
        gap: 6px;
    }

    .sidebar-divider {
        grid-column: 1/-1;
    }

    .sidebar-footer {
        margin-top: 18px;
    }

    .main {
        width: 100%;
        margin-right: 0;
    }
}

@media(max-width:620px) {

    .sidebar-menu {
        grid-template-columns: 1fr;
    }

    .sidebar-logo {
        justify-content: flex-start;
    }

    .page {
        padding: 18px 14px 45px;
    }

    .top {
        flex-direction: column;
        align-items: stretch;
    }

    .user {
        width: max-content;
        max-width: 100%;
    }

    .hero {
        min-height: 190px;
        padding: 30px 24px;
        border-radius: 21px;
    }

    .hero h1 {
        font-size: 34px;
    }

    .grid {
        grid-template-columns: 1fr;
        gap: 16px;
    }

    .pic {
        height: 240px;
    }

    .heading h2 {
        font-size: 23px;
    }

    .toast {
        left: 14px;
        right: 14px;
        min-width: 0;
    }
}

</style>

</head>
<body>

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

        <p>"مدينتنا ... مستقبل أفضل"</p>

        <span>Our City .. A Smarter Tomorrow</span>

    </div>

</aside>


<main class="main">

<div class="page">


    <!-- الهيدر -->

    <div class="top">

        <a class="back" href="commercial.php">

            <i class="fa-solid fa-arrow-right"></i>

            العودة للمنطقة التجارية

        </a>


        <div class="user">

            <i class="fa-solid fa-circle-user"></i>

            <div>

                <strong>
                    <?php echo htmlspecialchars($userName); ?>
                </strong>

                <small>
                    <?php echo htmlspecialchars($displayRole); ?>
                </small>

            </div>

        </div>

    </div>


    <!-- عنوان الصفحة -->

    <section class="hero">

        <div>

            <h1>الأدوات الكهربائية</h1>

        </div>

    </section>


    <!-- البحث -->

    <div class="toolbar">

        <div class="search">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                id="search"
                type="text"
                placeholder="ابحث برقم الصورة"
            >

        </div>

    </div>


    <!-- عنوان المنتجات -->

    <div class="heading">

        <h2>مجموعة الأدوات الكهربائية</h2>

        <div class="count" id="count">
            50 منتج
        </div>

    </div>


    <!-- بداية شبكة المنتجات -->

    <div class="grid" id="grid">
        <?php

for ($n = 1; $n <= 50; $n++):

    $imageName = $imageFiles[$n - 1];

    $price = $prices[$n];

    $wholesalePrice = round($price * 0.70, 2);

    $rating = 4 + ($n % 10) / 10;

    $imageCode = pathinfo($imageName, PATHINFO_FILENAME);

?>

    <article
        class="card"
        data-num="<?php echo htmlspecialchars($imageCode); ?>"
    >

        <div class="pic">

            <img
                src="images/<?php echo htmlspecialchars($imageName); ?>"
                alt="الأداة الكهربائية <?php echo htmlspecialchars($imageCode); ?>"
                loading="lazy"
            >

        </div>


        <div class="info">

            <div>

                <b class="retail-price">
                    <?php echo number_format($price, 2); ?> ₪
                </b>

                <em>
                    ★ <?php echo number_format($rating, 1); ?>
                </em>

            </div>


            <button
                type="button"
                class="details-toggle"
                id="toggle-<?php echo $n; ?>"
                aria-expanded="false"
                aria-controls="details-<?php echo $n; ?>"
                onclick="toggleDetails(<?php echo $n; ?>)"
            >

                <i class="fa-solid fa-sliders toggle-icon"></i>

                <span>الكمية وسعر الجملة</span>

                <i class="fa-solid fa-chevron-down toggle-chevron"></i>

            </button>


            <div
                class="price-details"
                id="details-<?php echo $n; ?>"
                hidden
            >

                <div class="stock-line">

                    <span>الكمية المتوفرة</span>

                    <strong>100 قطعة</strong>

                </div>


                <label
                    class="quantity-label"
                    for="qty-<?php echo $n; ?>"
                >

                    <span>الكمية المطلوبة</span>

                    <input
                        class="quantity-input"
                        id="qty-<?php echo $n; ?>"
                        type="number"
                        min="1"
                        max="100"
                        value="1"
                        data-retail="<?php echo $price; ?>"
                        onchange="updateTotal(<?php echo $n; ?>)"
                        oninput="updateTotal(<?php echo $n; ?>)"
                    >

                </label>


                <div class="wholesale-line">

                    <span>سعر الجملة للقطعة (70%)</span>

                    <strong>
                        <?php echo number_format($wholesalePrice, 2); ?> ₪
                    </strong>

                </div>


                <div class="total-line">

                    <span>المجموع</span>

                    <strong id="total-<?php echo $n; ?>">
                        <?php echo number_format($price, 2); ?> ₪
                    </strong>

                </div>

            </div>


            <button
                type="button"
                onclick='addCart(
                    <?php echo $n; ?>,
                    <?php echo json_encode("الأداة الكهربائية " . $imageCode, JSON_UNESCAPED_UNICODE); ?>
                )'
            >

                <i class="fa-solid fa-cart-shopping"></i>

                إضافة إلى السلة

            </button>


        </div>

    </article>

<?php endfor; ?>


<div class="none" id="none">

    <i class="fa-solid fa-plug"></i>

    <p>
        لا توجد نتيجة.
    </p>

</div>


</div>

</div>

</main>


<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastText"></span>

</div>
<script>

/* =========================
   البحث عن المنتجات
========================= */

const cards = [
    ...document.querySelectorAll(".card")
];

const search = document.getElementById("search");

const count = document.getElementById("count");

const none = document.getElementById("none");


function applySearch() {

    let q = search.value.trim().toLowerCase();

    let shown = 0;

    cards.forEach(card => {

        let num = card.dataset.num.toLowerCase();

        let ok = !q || num.includes(q);

        card.style.display = ok ? "" : "none";

        if (ok) {
            shown++;
        }

    });

    count.textContent = shown + " منتج";

    none.style.display = shown ? "none" : "block";

}


search.addEventListener("input", applySearch);


/* =========================
   فتح وإغلاق تفاصيل المنتج
========================= */

function toggleDetails(productId) {

    const details = document.getElementById("details-" + productId);

    const button = document.getElementById("toggle-" + productId);

    const isOpen = button.getAttribute("aria-expanded") === "true";

    button.setAttribute("aria-expanded", String(!isOpen));

    details.hidden = isOpen;

}


/* =========================
   حساب السعر حسب الكمية
========================= */

function updateTotal(productId) {

    const input = document.getElementById("qty-" + productId);

    let quantity = parseInt(input.value, 10);

    if (isNaN(quantity)) {
        quantity = 1;
    }

    quantity = Math.max(1, Math.min(100, quantity));

    input.value = quantity;

    const retailPrice = Number(input.dataset.retail);

    const wholesalePrice = Math.round(retailPrice * 0.70 * 100) / 100;

    let finalPrice;

    if (quantity >= 10) {

        finalPrice = wholesalePrice;

    } else {

        finalPrice = retailPrice;

    }

    const total = finalPrice * quantity;

    document.getElementById("total-" + productId).textContent =

        total.toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " ₪";

}


/* =========================
   إظهار الرسائل
========================= */

function showToast(message) {

    const toast = document.getElementById("toast");

    const toastText = document.getElementById("toastText");

    toastText.textContent = message;

    toast.classList.add("show");

    clearTimeout(window.tt);

    window.tt = setTimeout(() => {

        toast.classList.remove("show");

    }, 3000);

}


/* =========================
   إضافة المنتج إلى السلة
========================= */

function addCart(productId, productName) {

    const quantityInput = document.getElementById("qty-" + productId);

    let quantity = parseInt(quantityInput.value, 10);

    if (isNaN(quantity) || quantity < 1) {
        quantity = 1;
    }

    if (quantity > 100) {
        quantity = 100;
    }

    quantityInput.value = quantity;

    updateTotal(productId);

    const formData = new URLSearchParams();

    formData.append("add_to_cart", "1");

    formData.append("product_id", productId);

    formData.append("quantity", quantity);


    fetch(window.location.href, {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body: formData.toString()

    })

    .then(response => response.text())

    .then(result => {

        result = result.trim();

        if (result === "success") {

            showToast(
                "تمت إضافة " + quantity + " من " + productName + " إلى السلة 🛒"
            );

        }

        else if (result === "login_required") {

            showToast(
                "يرجى تسجيل الدخول أولاً لإضافة المنتجات إلى السلة"
            );

        }

        else if (result === "invalid_quantity") {

            showToast(
                "الكمية يجب أن تكون بين 1 و100 قطعة"
            );

        }

        else if (result.startsWith("stock_error:")) {

            const remaining = result.split(":")[1];

            showToast(
                "الكمية المطلوبة تتجاوز المخزون. المتبقي " + remaining + " قطعة"
            );

        }

        else {

            console.error("Cart response:", result);

            showToast(
                "حدث خطأ، لم تتم إضافة المنتج"
            );

        }

    })

    .catch(error => {

        console.error(error);

        showToast(
            "تعذر الاتصال بالسلة"
        );

    });

}

</script>

</body>
</html>