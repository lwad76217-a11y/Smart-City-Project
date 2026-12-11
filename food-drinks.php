<?php
session_start();

/* =========================================================
   بيانات المستخدم
========================================================= */

$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "citizen";
$isLoggedIn = isset($_SESSION["user_id"]);

$roles = [
    "citizen" => "مواطن",
    "employee" => "موظف",
    "admin" => "مدير النظام"
];

$displayRole = $roles[$userRole] ?? $userRole;


/* =========================================================
   المنتجات
========================================================= */

$products = [

    /* ===================== اللحوم والدجاج ===================== */
    "meat" => [
        "title" => "اللحوم والدجاج",
        "icon" => "🥩",
        "items" => [
            ["name" => "لحم بقري طازج", "image" => "f1.jpg", "price" => 35],
            ["name" => "لحم غنم طازج", "image" => "f2.jpg", "price" => 42],
            ["name" => "دجاج كامل طازج", "image" => "f3.jpg", "price" => 32],
            ["name" => "صدور دجاج", "image" => "f4.jpg", "price" => 45],
            ["name" => "أفخاذ دجاج", "image" => "f5.jpg", "price" => 40],
            ["name" => "أجنحة دجاج", "image" => "f6.jpg", "price" => 18],
            ["name" => "كبدة دجاج", "image" => "f7.jpg", "price" => 24],
            ["name" => "كبدة غنم", "image" => "f8.jpg", "price" => 16],
            ["name" => "لحم مفروم", "image" => "f9.jpg", "price" => 14],
            ["name" => "ستيك لحم", "image" => "f10.jpg", "price" => 22],
            ["name" => "كفتة لحم", "image" => "f11.jpg", "price" => 28],
            ["name" => "شيش طاووق", "image" => "f12.jpg", "price" => 25],
            ["name" => "نقانق لحم", "image" => "f13.jpg", "price" => 27],
            ["name" => "برغر لحم", "image" => "f14.jpg", "price" => 23],
            ["name" => "برغر دجاج", "image" => "f15.jpg", "price" => 30],
        ]
    ],

    /* ===================== الأرز والحبوب ===================== */
    "rice" => [
        "title" => "الأرز والحبوب",
        "icon" => "🍚",
        "items" => [
            ["name" => "أرز بسمتي", "image" => "f16.jpg", "price" => 12],
            ["name" => "أرز مصري", "image" => "f17.jpg", "price" => 8],
            ["name" => "أرز أمريكي", "image" => "f18.jpg", "price" => 9],
            ["name" => "برغل ناعم", "image" => "f19.jpg", "price" => 13],
            ["name" => "برغل خشن", "image" => "f20.jpg", "price" => 10],
            ["name" => "عدس أحمر", "image" => "f21.jpg", "price" => 7],
            ["name" => "عدس أسمر", "image" => "f22.jpg", "price" => 14],
            ["name" => "حمص حب", "image" => "f23.jpg", "price" => 8],
            ["name" => "فاصولياء بيضاء", "image" => "f24.jpg", "price" => 9],
            ["name" => "فريكة", "image" => "f25.jpg", "price" => 7],
        ]
    ],

    /* ===================== الألبان والأجبان ===================== */
    "dairy" => [
        "title" => "الألبان والأجبان",
        "icon" => "🥛",
        "items" => [
            ["name" => "حليب كامل الدسم", "image" => "f26.jpg", "price" => 6],
            ["name" => "حليب قليل الدسم", "image" => "f27.jpg", "price" => 5],
            ["name" => "لبن زبادي", "image" => "f28.jpg", "price" => 5],
            ["name" => "لبنة", "image" => "f29.jpg", "price" => 8],
            ["name" => "جبنة بيضاء", "image" => "f30.jpg", "price" => 12],
            ["name" => "جبنة صفراء", "image" => "f31.jpg", "price" => 14],
            ["name" => "جبنة موزاريلا", "image" => "f32.jpg", "price" => 15],
            ["name" => "جبنة فيتا", "image" => "f33.jpg", "price" => 9],
            ["name" => "قشطة", "image" => "f34.jpg", "price" => 10],
            ["name" => "زبدة", "image" => "f35.jpg", "price" => 11],
        ]
    ],

    /* ===================== المشروبات ===================== */
    "drinks" => [
        "title" => "المشروبات",
        "icon" => "🥤",
        "items" => [
            ["name" => "مياه معدنية", "image" => "f36.jpg", "price" => 2],
            ["name" => "عصير برتقال", "image" => "f37.jpg", "price" => 5],
            ["name" => "عصير تفاح", "image" => "f38.jpg", "price" => 5],
            ["name" => "عصير مانجا", "image" => "f39.jpg", "price" => 6],
            ["name" => "عصير فراولة", "image" => "f40.jpg", "price" => 6],
            ["name" => "مشروب غازي", "image" => "f41.jpg", "price" => 3],
            ["name" => "مشروب طاقة", "image" => "f42.jpg", "price" => 3],
            ["name" => "شاي", "image" => "f43.jpg", "price" => 7],
            ["name" => "قهوة", "image" => "f44.jpg", "price" => 6],
            ["name" => "قهوة سريعة التحضير", "image" => "f45.jpg", "price" => 15],
            ["name" => "نسكافيه", "image" => "f46.jpg", "price" => 18],
            ["name" => "كاكاو", "image" => "f47.jpg", "price" => 8],
            ["name" => "شراب ليمون", "image" => "f48.jpg", "price" => 9],
            ["name" => "شراب فراولة", "image" => "f49.jpg", "price" => 12],
            ["name" => "شراب خوخ", "image" => "f50.jpg", "price" => 6],
        ]
    ],

    /* ===================== الخضار ===================== */
    "vegetables" => [
        "title" => "الخضار",
        "icon" => "🥦",
        "items" => [
            ["name" => "طماطم", "image" => "f51.jpg", "price" => 4],
            ["name" => "خيار", "image" => "f52.jpg", "price" => 5],
            ["name" => "بطاطا", "image" => "f53.jpg", "price" => 5],
            ["name" => "بصل", "image" => "f54.jpg", "price" => 4],
            ["name" => "جزر", "image" => "f55.jpg", "price" => 5],
            ["name" => "فلفل أخضر", "image" => "f56.jpg", "price" => 7],
            ["name" => "كوسا", "image" => "f57.jpg", "price" => 4],
            ["name" => "باذنجان", "image" => "f58.jpg", "price" => 6],
            ["name" => "بروكلي", "image" => "f59.jpg", "price" => 6],
            ["name" => "قرنبيط", "image" => "f60.jpg", "price" => 8],
        ]
    ],

    /* ===================== الفواكه ===================== */
    "fruits" => [
        "title" => "الفواكه",
        "icon" => "🍎",
        "items" => [
            ["name" => "تفاح", "image" => "f61.jpg", "price" => 8],
            ["name" => "برتقال", "image" => "f62.jpg", "price" => 6],
            ["name" => "موز", "image" => "f63.jpg", "price" => 7],
            ["name" => "فراولة", "image" => "f64.jpg", "price" => 12],
            ["name" => "عنب", "image" => "f65.jpg", "price" => 10],
            ["name" => "بطيخ", "image" => "f66.jpg", "price" => 5],
            ["name" => "شمام", "image" => "f67.jpg", "price" => 6],
            ["name" => "مانجا", "image" => "f68.jpg", "price" => 12],
            ["name" => "أناناس", "image" => "f69.jpg", "price" => 11],
            ["name" => "كيوي", "image" => "f70.jpg", "price" => 13],
        ]
    ],

    /* ===================== المخبوزات ===================== */
    "bakery" => [
        "title" => "المخبوزات",
        "icon" => "🍞",
        "items" => [
            ["name" => "خبز عربي", "image" => "f71.jpg", "price" => 2],
            ["name" => "خبز توست", "image" => "f72.jpg", "price" => 4],
            ["name" => "كرواسون", "image" => "f73.jpg", "price" => 5],
            ["name" => "معجنات جبنة", "image" => "f74.jpg", "price" => 4],
            ["name" => "معجنات زعتر", "image" => "f75.jpg", "price" => 5],
            ["name" => "بيتزا صغيرة", "image" => "f76.jpg", "price" => 6],
            ["name" => "دونات", "image" => "f77.jpg", "price" => 7],
            ["name" => "كيك", "image" => "f78.jpg", "price" => 15],
            ["name" => "مفن", "image" => "f79.jpg", "price" => 8],
            ["name" => "بسكويت مخبوز", "image" => "f80.jpg", "price" => 7],
        ]
    ],

    /* ===================== الحلويات والسناكات ===================== */
    "snacks" => [
        "title" => "الحلويات والسناكات",
        "icon" => "🍫",
        "items" => [
            ["name" => "شوكولاتة", "image" => "f81.jpg", "price" => 6],
            ["name" => "ويفر", "image" => "f82.jpg", "price" => 5],
            ["name" => "شيبس", "image" => "f83.jpg", "price" => 4],
            ["name" => "بسكويت", "image" => "f84.jpg", "price" => 4],
            ["name" => "بسكويت شوكولاتة", "image" => "f85.jpg", "price" => 5],
            ["name" => "مكسرات", "image" => "f86.jpg", "price" => 15],
            ["name" => "فشار", "image" => "f87.jpg", "price" => 8],
            ["name" => "حلوى جيلي", "image" => "f88.jpg", "price" => 6],
            ["name" => "بسكويت محشو", "image" => "f89.jpg", "price" => 12],
            ["name" => "كراميل", "image" => "f90.jpg", "price" => 7],
        ]
    ]
];


/* =========================================================
   إنشاء قائمة موحدة للمنتجات وإعطاء كل منتج ID
========================================================= */

$allProducts = [];
$productCounter = 1;

foreach ($products as $categoryKey => $category) {

    foreach ($category["items"] as $item) {

        // معرف فريد للطعام والشراب حتى لا يتعارض مع منتجات الأقسام الأخرى
        $productId = "food_" . $productCounter;

        $item["id"] = $productId;
        $item["category_key"] = $categoryKey;
        $item["category"] = $category["title"];

        $allProducts[$productId] = $item;

        $productCounter++;
    }
}


/* =========================================================
   الاتصال بقاعدة البيانات
========================================================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
/* =========================================================
   إضافة الطعام والشراب إلى السلة مع نظام التجزئة والجملة
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"])) {

    if (!$isLoggedIn) {
        echo "login_required";
        exit;
    }

    $productId = (string)($_POST["product_id"] ?? "");

    $quantity = filter_var(
        $_POST["quantity"] ?? 1,
        FILTER_VALIDATE_INT
    );

    if (!isset($allProducts[$productId])) {
        echo "error";
        exit;
    }

    if ($quantity === false || $quantity < 1 || $quantity > 5000) {
        echo "quantity_error";
        exit;
    }

    $product = $allProducts[$productId];

    $productNumber = (int)substr($productId, 5);

    // سعر التجزئة
    $retailPrice = (float)$product["price"];

    // سعر الجملة = 70% من سعر التجزئة
    $wholesalePrice = round($retailPrice * 0.70, 2);

    // الكمية المتوفرة
    $stock = 1000 + (($productNumber * 137) % 4001);

    if ($quantity > $stock) {
        echo "stock_error:" . $stock;
        exit;
    }

    $userId = (int)$_SESSION["user_id"];

    $productName = $product["name"];
    $imagePath = "images/" . $product["image"];
    $category = "الطعام والشراب - " . $product["category"];
    $productType = "food";

    $size = "";
    $color = "";

    // البحث عن المنتج نفسه في سلة المستخدم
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
        echo "database_error";
        exit;
    }

    $check->bind_param(
        "isss",
        $userId,
        $productId,
        $size,
        $color
    );

    $check->execute();

    $result = $check->get_result();

    if ($row = $result->fetch_assoc()) {

        // جمع الكمية القديمة مع الكمية الجديدة
        $newQuantity = (int)$row["quantity"] + $quantity;

        if ($newQuantity > $stock) {
            $check->close();
            echo "stock_error:" . $stock;
            exit;
        }

        // تحديد السعر حسب إجمالي الكمية
        if ($newQuantity >= 10) {
            $price = $wholesalePrice;
        } else {
            $price = $retailPrice;
        }

        $cartRowId = (int)$row["id"];

        // تحديث الكمية والسعر في قاعدة البيانات
        $update = $conn->prepare("
            UPDATE cart
            SET quantity = ?,
                price = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
            AND user_id = ?
        ");

        if (!$update) {
            $check->close();
            echo "database_error";
            exit;
        }

        $update->bind_param(
            "idii",
            $newQuantity,
            $price,
            $cartRowId,
            $userId
        );

        if (!$update->execute()) {
            $update->close();
            $check->close();
            echo "database_error";
            exit;
        }

        $update->close();

    } else {

        // تحديد السعر للمنتج الجديد حسب الكمية
        if ($quantity >= 10) {
            $price = $wholesalePrice;
        } else {
            $price = $retailPrice;
        }

        // إضافة المنتج لأول مرة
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
            echo "database_error";
            exit;
        }

        $insert->bind_param(
            "issdsssssi",
            $userId,
            $productId,
            $productName,
            $price,
            $imagePath,
            $category,
            $productType,
            $size,
            $color,
            $quantity
        );

        if (!$insert->execute()) {
            $insert->close();
            $check->close();
            echo "database_error";
            exit;
        }

        $insert->close();
    }

    $check->close();


    /* =====================================================
       تحديث سلة الجلسة SESSION
    ===================================================== */

    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    $found = false;

    foreach ($_SESSION["cart"] as &$cartItem) {

        if (
            isset($cartItem["id"]) &&
            (string)$cartItem["id"] === $productId
        ) {

            // جمع الكمية القديمة والجديدة
            $cartItem["quantity"] =
                (int)($cartItem["quantity"] ?? 0) + $quantity;

            // تحديد السعر حسب الكمية الإجمالية
            if ($cartItem["quantity"] >= 10) {
                $cartItem["price"] = $wholesalePrice;
            } else {
                $cartItem["price"] = $retailPrice;
            }

            $found = true;
            break;
        }
    }

    unset($cartItem);

    // إذا المنتج غير موجود في الجلسة نضيفه
    if (!$found) {

        $_SESSION["cart"][] = [
            "id" => $productId,
            "product_id" => $productId,
            "name" => $productName,
            "price" => $price,
            "image" => $imagePath,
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>الطعام والشراب | المدينة الذكية</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: #071421;
            color: #ffffff;
            direction: rtl;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
        }


        /* =====================================================
           SIDEBAR
        ===================================================== */

        .sidebar {

            position: fixed;

            right: 0;
            top: 0;

            width: 250px;
            height: 100vh;

            background:
                linear-gradient(
                    180deg,
                    #071421 0%,
                    #091d2d 55%,
                    #06121e 100%
                );

            border-left: 1px solid rgba(53, 217, 255, 0.25);

            z-index: 9999;

            display: flex;
            flex-direction: column;

            direction: ltr;

            box-shadow:
                -5px 0 30px rgba(0,0,0,0.25);
        }


        /* Logo */

        .sidebar-logo {

            height: 90px;

            display: flex;
            align-items: center;

            gap: 12px;

            padding: 0 18px;

            border-bottom:
                1px solid rgba(255,255,255,0.08);
        }

        .sidebar-logo-icon {

            width: 48px;
            height: 48px;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #1477ff
                );

            display: flex;
            align-items: center;
            justify-content: center;

            color: #ffffff;

            font-size: 22px;

            box-shadow:
                0 0 20px rgba(53,217,255,0.25);
        }

        .sidebar-logo-text {

            display: flex;
            flex-direction: column;

            line-height: 1.1;
        }

        .sidebar-logo-text strong {

            color: #ffffff;

            font-size: 17px;

            letter-spacing: 1px;
        }

        .sidebar-logo-text span {

            color: #35d9ff;

            font-size: 10px;

            margin-top: 5px;

            letter-spacing: .5px;
        }


        /* Menu */

        .sidebar-menu {

            flex: 1;

            padding: 14px 10px;

            overflow-y: auto;

            direction: rtl;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(53,217,255,.25);
            border-radius: 10px;
        }


        .side-link {

            position: relative;

            display: flex;
            align-items: center;

            gap: 13px;

            min-height: 46px;

            padding: 0 13px;

            margin-bottom: 4px;

            color: #9db0bf;

            border-radius: 12px;

            transition: .25s ease;

            direction: rtl;
        }

        .side-link i {

            width: 24px;

            text-align: center;

            font-size: 16px;

            color: #6f8797;

            transition: .25s ease;
        }

        .side-link span {

            font-size: 13px;

            flex: 1;

            text-align: right;
        }

        .side-link:hover {

            background:
                rgba(53,217,255,.08);

            color: #ffffff;

            transform: translateX(3px);
        }

        .side-link:hover i {

            color: #35d9ff;
        }


        /* Active */

        .side-link.active {

            background:
                linear-gradient(
                    90deg,
                    rgba(53,217,255,.18),
                    rgba(53,217,255,.05)
                );

            color: #ffffff;

            border-left:
                3px solid #35d9ff;

            box-shadow:
                inset 0 0 20px rgba(53,217,255,.04);
        }

        .side-link.active i {

            color: #35d9ff;
        }


        /* Divider */

        .sidebar-divider {

            height: 1px;

            background:
                rgba(255,255,255,.08);

            margin: 12px 8px;
        }


        /* Notification */

        .side-notification {

            min-width: 22px;
            height: 22px;

            padding: 0 6px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50px;

            background: #ff3d5a;

            color: #ffffff;

            font-size: 11px;
        }


        /* Logout */

        .logout-link:hover {

            background:
                rgba(255,61,90,.10);

            color: #ff667b;
        }

        .logout-link:hover i {
            color: #ff667b;
        }


        /* Footer */

        .sidebar-footer {

            padding: 16px;

            text-align: center;

            border-top:
                1px solid rgba(255,255,255,.08);

            color: #6f8797;

            font-size: 10px;

            line-height: 1.8;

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

            margin-right: 250px;

            min-height: 100vh;

            direction: rtl;
        }


        /* =====================================================
           TOPBAR
        ===================================================== */

        .topbar {

            height: 72px;

            padding: 0 28px;

            display: flex;
            align-items: center;

            justify-content: space-between;

            background:
                rgba(7,20,33,.92);

            border-bottom:
                1px solid rgba(255,255,255,.07);

            backdrop-filter: blur(12px);

            position: sticky;

            top: 0;

            z-index: 100;
        }


        .search-box {

            width: 350px;

            position: relative;
        }

        .search-box input {

            width: 100%;

            height: 42px;

            padding:
                0 45px 0 15px;

            border:
                1px solid rgba(53,217,255,.18);

            border-radius: 12px;

            outline: none;

            background:
                rgba(255,255,255,.045);

            color: #ffffff;

            font-size: 13px;
        }

        .search-box input::placeholder {
            color: #6f8797;
        }

        .search-box i {

            position: absolute;

            right: 16px;

            top: 13px;

            color: #35d9ff;

            font-size: 15px;
        }


        .top-actions {

            display: flex;
            align-items: center;

            gap: 15px;
        }


        .top-icon {

            width: 40px;
            height: 40px;

            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            color: #a8bdcc;

            background:
                rgba(255,255,255,.04);

            border:
                1px solid rgba(255,255,255,.06);

            transition: .25s;
        }

        .top-icon:hover {

            color: #35d9ff;

            border-color:
                rgba(53,217,255,.25);
        }


        .user-info {

            display: flex;
            align-items: center;

            gap: 10px;

            padding-right: 10px;

            border-right:
                1px solid rgba(255,255,255,.08);
        }

        .user-avatar {

            width: 40px;
            height: 40px;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #1477ff
                );

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 16px;
        }

        .user-text {

            display: flex;
            flex-direction: column;

            line-height: 1.3;
        }

        .user-text strong {

            font-size: 12px;
            color: #ffffff;
        }

        .user-text span {

            font-size: 10px;
            color: #6f8797;
        }

                /* =====================================================
           HERO
        ===================================================== */

        .hero {

            min-height: 310px;

            margin: 22px;

            border-radius: 22px;

            overflow: hidden;

            position: relative;

            background:
                linear-gradient(
                    90deg,
                    rgba(4,14,25,.96),
                    rgba(4,14,25,.55),
                    rgba(4,14,25,.25)
                ),
                url("images/commercial.jpg");

            background-size: cover;

            background-position: center;

            display: flex;

            align-items: center;

            padding: 55px;
        }

        .hero::after {

            content: "";

            position: absolute;

            inset: 0;

            background:
                radial-gradient(
                    circle at 80% 50%,
                    rgba(53,217,255,.16),
                    transparent 40%
                );

            pointer-events: none;
        }


        .hero-content {

            position: relative;

            z-index: 2;

            max-width: 650px;
        }

        .hero-content h1 {

            font-size: 52px;

            margin-bottom: 12px;

            color: #ffffff;

            text-shadow:
                0 5px 30px rgba(0,0,0,.5);
        }

        .hero-content h1 span {
            color: #35d9ff;
        }

        .hero-content p {

            color: #b4c6d2;

            font-size: 15px;

            line-height: 1.9;

            margin-bottom: 25px;
        }


        .hero-pills {

            display: flex;

            gap: 10px;

            flex-wrap: wrap;
        }

        .hero-pill {

            padding:
                8px 16px;

            border-radius: 50px;

            background:
                rgba(53,217,255,.10);

            border:
                1px solid rgba(53,217,255,.25);

            color: #bdeeff;

            font-size: 12px;
        }


        /* =====================================================
           CONTENT
        ===================================================== */

        .content {

            padding:
                0 22px 40px;
        }


        .section-title {

            display: flex;

            justify-content: space-between;

            align-items: center;

            margin:
                10px 0 18px;
        }

        .section-title h2 {

            font-size: 25px;

            color: #ffffff;
        }

        .section-title span {

            color: #6f8797;

            font-size: 12px;
        }


        /* Categories */

        .categories {

            display: flex;

            gap: 10px;

            overflow-x: auto;

            padding-bottom: 10px;

            margin-bottom: 25px;
        }

        .categories::-webkit-scrollbar {
            height: 4px;
        }

        .categories::-webkit-scrollbar-thumb {

            background:
                rgba(53,217,255,.25);

            border-radius: 10px;
        }


        .category-btn {

            flex-shrink: 0;

            border: 1px solid
                rgba(255,255,255,.08);

            background:
                rgba(255,255,255,.035);

            color: #9db0bf;

            border-radius: 13px;

            padding:
                11px 18px;

            cursor: pointer;

            transition: .25s;

            font-size: 13px;
        }

        .category-btn:hover,
        .category-btn.active {

            background:
                rgba(53,217,255,.12);

            border-color:
                rgba(53,217,255,.35);

            color: #35d9ff;
        }


        /* Product section */

        .product-section {

            margin-bottom: 35px;
        }

        .product-section.hidden {
            display: none;
        }


        .category-heading {

            display: flex;
            align-items: center;

            gap: 10px;

            margin-bottom: 16px;
        }

        .category-heading .icon {

            width: 40px;
            height: 40px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 12px;

            background:
                rgba(53,217,255,.08);

            font-size: 20px;
        }

        .category-heading h3 {

            font-size: 20px;

            color: #ffffff;
        }


        /* =====================================================
           PRODUCTS GRID
        ===================================================== */

        .products-grid {

            display: grid;

            grid-template-columns:
                repeat(5, minmax(0, 1fr));

            gap: 16px;
        }


        .product-card {

            background:
                linear-gradient(
                    180deg,
                    rgba(255,255,255,.055),
                    rgba(255,255,255,.025)
                );

            border:
                1px solid rgba(255,255,255,.07);

            border-radius: 18px;

            overflow: hidden;

            transition:
                transform .3s,
                border-color .3s,
                box-shadow .3s;

            position: relative;
        }

        .product-card:hover {

            transform:
                translateY(-6px);

            border-color:
                rgba(53,217,255,.28);

            box-shadow:
                0 18px 35px rgba(0,0,0,.22);
        }


        .product-image {

            height: 190px;

            background: #ffffff;

            position: relative;

            overflow: hidden;
        }

        .product-image img {

            width: 100%;
            height: 100%;

            object-fit: cover;

            transition:
                transform .4s;
        }

        .product-card:hover
        .product-image img {

            transform: scale(1.06);
        }


        .product-info {

            padding: 13px;
        }

        .product-name {

            color: #ffffff;

            font-size: 13px;

            font-weight: 600;

            min-height: 38px;

            line-height: 1.6;

            margin-bottom: 7px;
        }


        .product-rating {

            display: flex;

            align-items: center;

            gap: 4px;

            color: #ffc857;

            font-size: 11px;

            margin-bottom: 10px;
        }

        .product-rating span {

            color: #718695;

            margin-right: 4px;
        }


        .product-bottom {

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 8px;
        }


        .product-price {

            color: #35d9ff;

            font-size: 17px;

            font-weight: 700;

            white-space: nowrap;
        }

        .product-price small {

            color: #77909f;

            font-size: 9px;

            font-weight: normal;
        }


        /* =====================================================
           زر إضافة إلى السلة
        ===================================================== */

        .cart-btn {

            border: none;

            cursor: pointer;

            min-width: 145px;
            height: 40px;

            padding: 0 14px;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #1477ff
                );

            color: #ffffff;

            font-size: 12px;

            font-weight: 600;

            transition: .25s;

            box-shadow:
                0 6px 15px
                rgba(20,119,255,.2);

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 7px;

            white-space: nowrap;
        }

        .cart-btn:hover {

            transform: scale(1.04);

            box-shadow:
                0 8px 20px
                rgba(53,217,255,.3);
        }

        .cart-btn i {

            font-size: 14px;
        }


        /* الكمية وسعر الجملة */

        .bulk-options{margin:10px 0 12px;padding:10px;border:1px solid rgba(53,217,255,.18);border-radius:12px;background:rgba(53,217,255,.035)}
        .bulk-toggle{width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;border:0;background:transparent;color:#35d9ff;font-size:12px;font-weight:700;cursor:pointer;padding:3px 0}
        .bulk-content{display:none;padding-top:10px}.bulk-options.open .bulk-content{display:block}
        .bulk-label{display:block;font-size:12px;color:#dce8f0;margin:5px 0}
        .bulk-quantity{width:100%;height:38px;border:1px solid rgba(53,217,255,.25);border-radius:9px;background:#071521;color:#fff;padding:0 10px;outline:none}
        .bulk-price-line,.bulk-total-line{display:flex;justify-content:space-between;gap:8px;align-items:center;margin-top:9px;font-size:12px;color:#c8d7e2}
        .bulk-price-line strong{color:#dce8f0}.bulk-total-line strong{color:#ffd45c;font-size:15px}


        /* =====================================================
           NO RESULTS
        ===================================================== */

        .no-results {

            display: none;

            text-align: center;

            padding: 60px 20px;

            color: #718695;
        }

        .no-results i {

            font-size: 45px;

            color: #35d9ff;

            margin-bottom: 15px;
        }


        /* =====================================================
           TOAST
        ===================================================== */

        .toast {

            position: fixed;

            left: 50%;

            bottom: 25px;

            transform:
                translate(-50%, 100px);

            background:
                rgba(9,29,45,.96);

            border:
                1px solid rgba(53,217,255,.3);

            color: #ffffff;

            padding:
                13px 22px;

            border-radius: 13px;

            box-shadow:
                0 15px 40px rgba(0,0,0,.35);

            z-index: 99999;

            opacity: 0;

            transition: .35s;

            font-size: 13px;
        }

        .toast.show {

            opacity: 1;

            transform:
                translate(-50%, 0);
        }

        .toast i {

            color: #35d9ff;

            margin-left: 7px;
        }
                /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1200px) {

            .products-grid {
                grid-template-columns:
                    repeat(4, minmax(0, 1fr));
            }

        }

        @media (max-width: 950px) {

            .products-grid {
                grid-template-columns:
                    repeat(3, minmax(0, 1fr));
            }

            .search-box {
                width: 250px;
            }

            .hero-content h1 {
                font-size: 42px;
            }

        }

        @media (max-width: 750px) {

            .sidebar {

                position: relative;

                width: 100%;
                height: auto;

                min-height: auto;
            }

            .sidebar-menu {
                overflow: visible;
            }

            .sidebar-footer {
                display: none;
            }

            .main {

                width: 100%;

                margin-right: 0;
            }

            .topbar {

                position: relative;

                padding: 0 15px;
            }

            .search-box {
                width: 200px;
            }

            .products-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));
            }

            .hero {

                margin: 12px;

                padding: 35px 25px;

                min-height: 260px;
            }

            .hero-content h1 {
                font-size: 34px;
            }

            .content {
                padding: 0 12px 30px;
            }

        }

        @media (max-width: 500px) {

            .topbar {
                height: auto;

                padding: 12px;

                gap: 10px;

                flex-wrap: wrap;
            }

            .search-box {
                width: 100%;
            }

            .top-actions {
                width: 100%;

                justify-content: flex-end;
            }

            .products-grid {
                grid-template-columns:
                    repeat(2, minmax(0, 1fr));

                gap: 10px;
            }

            .product-image {
                height: 150px;
            }

            .product-info {
                padding: 10px;
            }

            .product-name {
                font-size: 12px;
            }

            .product-price {
                font-size: 15px;
            }

            .cart-btn {
                min-width: 125px;
                font-size: 11px;
                padding: 0 8px;
            }

            .hero-pills {
                gap: 6px;
            }

        }

    </style>

</head>
<body>

<!-- =========================================================
     SIDEBAR
========================================================= -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <div class="sidebar-logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <div class="sidebar-logo-text">

            <strong>SMART CITY</strong>

            <span>A Better Tomorrow</span>

        </div>

    </div>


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

        <div class="sidebar-divider"></div>

        <a href="map.php" class="side-link">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>الخريطة الشاملة</span>
        </a>

        <a href="notifications.php" class="side-link">
            <i class="fa-solid fa-bell"></i>
            <span>الاشعارات</span>
            <b class="side-notification">3</b>
        </a>

        <a href="profile.php" class="side-link">
            <i class="fa-solid fa-id-card"></i>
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

    </nav>


    <div class="sidebar-footer">

        <strong>مدينتنا ... مستقبل أفضل</strong>

        Our City .. A Smarter Tomorrow

    </div>

</aside>


<!-- =========================================================
     MAIN
========================================================= -->

<main class="main">


    <!-- TOPBAR -->

    <div class="topbar">


        <div class="search-box">

            <i class="fa-solid fa-magnifying-glass"></i>

            <input
                type="text"
                id="searchInput"
                placeholder="ابحث عن منتج أو صنف..."
                oninput="searchProducts()"
            >

        </div>


        <div class="top-actions">


            <a href="cart.php"
               class="top-icon"
               title="سلة المشتريات">

                <i class="fa-solid fa-cart-shopping"></i>

            </a>


            <a href="notifications.php"
               class="top-icon"
               title="التنبيهات">

                <i class="fa-solid fa-bell"></i>

            </a>


            <div class="user-info">

                <div class="user-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="user-text">

                    <strong>
                        <?= htmlspecialchars($userName) ?>
                    </strong>

                    <span>
                        <?= htmlspecialchars($displayRole) ?>
                    </span>

                </div>

            </div>


        </div>

    </div>


    <!-- HERO -->

    <section class="hero">

        <div class="hero-content">

        </div>

    </section>


    <!-- CONTENT -->

    <section class="content">


        <div class="section-title">

            <h2>
                منتجات الطعام والشراب
            </h2>

            <span>
                اختر القسم الذي تريد التسوق منه
            </span>

        </div>


        <!-- CATEGORIES -->

        <div class="categories">

            <button
                class="category-btn active"
                onclick="filterCategory('all', this)">

                🛒 الكل

            </button>


            <?php foreach ($products as $key => $category): ?>

                <button
                    class="category-btn"
                    onclick="filterCategory(
                        '<?= htmlspecialchars($key) ?>',
                        this
                    )">

                    <?= $category["icon"] ?>

                    <?= htmlspecialchars($category["title"]) ?>

                </button>

            <?php endforeach; ?>

        </div>
                <!-- PRODUCTS -->

        <div id="productsContainer">


            <?php

            $currentProductId = 1;

            foreach ($products as $categoryKey => $category):

            ?>

                <section
                    class="product-section"
                    data-category="<?= htmlspecialchars($categoryKey) ?>"
                    data-category-name="<?= htmlspecialchars($category["title"]) ?>"
                >


                    <div class="category-heading">

                        <div class="icon">
                            <?= $category["icon"] ?>
                        </div>

                        <h3>
                            <?= htmlspecialchars($category["title"]) ?>
                        </h3>

                    </div>


                    <div class="products-grid">


                        <?php foreach ($category["items"] as $product): ?>

                            <?php
                                $retailPrice = (float)$product["price"];
                                $wholesalePrice = round($retailPrice * 0.70, 2);
                            ?>


                            <div
                                class="product-card"
                                data-name="<?= htmlspecialchars(
                                    strtolower($product["name"])
                                ) ?>"
                                data-category="<?= htmlspecialchars(
                                    strtolower($category["title"])
                                ) ?>"
                            >


                                <div class="product-image">

                                    <img
                                        src="images/<?= htmlspecialchars($product["image"]) ?>"
                                        alt="<?= htmlspecialchars($product["name"]) ?>"
                                        loading="lazy"
                                    >

                                </div>


                                <div class="product-info">


                                    <div class="product-name">

                                        <?= htmlspecialchars($product["name"]) ?>

                                    </div>


                                    <!-- الكمية وسعر الجملة -->

                                    <div class="bulk-options" id="bulk-options-<?= (int)$currentProductId ?>">

                                        <button
                                            type="button"
                                            class="bulk-toggle"
                                            onclick="toggleBulk(<?= (int)$currentProductId ?>)"
                                        >

                                            <span>
                                                <i class="fa-solid fa-boxes-stacked"></i>
                                                الكمية وسعر الجملة
                                            </span>

                                            <i class="fa-solid fa-chevron-down"></i>

                                        </button>


                                        <div class="bulk-content">


                                            <label
                                                class="bulk-label"
                                                for="quantity-<?= (int)$currentProductId ?>"
                                            >
                                                الكمية المطلوبة
                                            </label>


                                            <input
                                                class="bulk-quantity"
                                                type="number"
                                                id="quantity-<?= (int)$currentProductId ?>"
                                                min="1"
                                                max="5000"
                                                value="1"
                                                data-retail="<?= $retailPrice ?>"
                                                data-wholesale="<?= $wholesalePrice ?>"
                                                oninput="updateBulkTotal(<?= (int)$currentProductId ?>)"
                                            >


                                            <div class="bulk-price-line">

                                                <span>سعر القطعة بالتجزئة</span>

                                                <strong>
                                                    <?= number_format($retailPrice, 2) ?> ₪
                                                </strong>

                                            </div>


                                            <div class="bulk-price-line">

                                                <span>سعر القطعة بالجملة (10 قطع فأكثر)</span>

                                                <strong>
                                                    <?= number_format($wholesalePrice, 2) ?> ₪
                                                </strong>

                                            </div>


                                            <div class="bulk-total-line">

                                                <span id="bulk-label-<?= (int)$currentProductId ?>">
                                                    إجمالي سعر التجزئة
                                                </span>

                                                <strong id="bulk-total-<?= (int)$currentProductId ?>">
                                                    <?= number_format($retailPrice, 2) ?> ₪
                                                </strong>

                                            </div>


                                            <div class="bulk-price-line">

                                                <span>الكمية المتوفرة</span>

                                                <strong>
                                                    <?= 1000 + (((int)$currentProductId * 137) % 4001) ?>
                                                    قطعة
                                                </strong>

                                            </div>


                                        </div>

                                    </div>


                                    <div class="product-rating">

                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>

                                        <span>
                                            4.8
                                        </span>

                                    </div>


                                    <div class="product-bottom">


                                        <div class="product-price">

                                            <?= $product["price"] ?>

                                            <small>
                                                ₪
                                            </small>

                                        </div>


                                        <button
                                            class="cart-btn"
                                            title="إضافة إلى السلة"
                                            onclick='addToCart(
                                                <?= json_encode(
                                                    "food_" . $currentProductId,
                                                    JSON_UNESCAPED_UNICODE
                                                ) ?>,
                                                <?= json_encode(
                                                    $product["name"],
                                                    JSON_UNESCAPED_UNICODE
                                                ) ?>,
                                                <?= (int)$currentProductId ?>
                                            )'
                                        >

                                            <i class="fa-solid fa-cart-plus"></i>

                                            إضافة إلى السلة

                                        </button>


                                    </div>


                                </div>


                            </div>


                            <?php

                            $currentProductId++;

                            ?>

                        <?php endforeach; ?>


                    </div>


                </section>


            <?php endforeach; ?>


        </div>
                <!-- NO RESULTS -->

        <div
            class="no-results"
            id="noResults"
        >

            <i class="fa-solid fa-magnifying-glass"></i>

            <h3>
                لم يتم العثور على منتجات
            </h3>

            <p>
                جرّبي البحث باسم منتج آخر.
            </p>

        </div>


    </section>


</main>


<!-- =========================================================
     TOAST
========================================================= -->

<div
    class="toast"
    id="toast"
>

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastText">
        تمت إضافة المنتج إلى السلة
    </span>

</div>


<script>


/* =========================================================
   البحث
========================================================= */

function searchProducts() {

    const searchInput =
        document.getElementById("searchInput");

    const searchValue =
        searchInput.value
        .trim()
        .toLowerCase();

    const sections =
        document.querySelectorAll(".product-section");

    const noResults =
        document.getElementById("noResults");


    let foundProducts = 0;


    sections.forEach(section => {

        const cards =
            section.querySelectorAll(".product-card");

        let sectionHasResults = false;


        cards.forEach(card => {

            const productName =
                card.dataset.name || "";

            const categoryName =
                card.dataset.category || "";


            if (
                searchValue === "" ||
                productName.includes(searchValue) ||
                categoryName.includes(searchValue)
            ) {

                card.style.display = "";

                sectionHasResults = true;

                foundProducts++;

            } else {

                card.style.display = "none";

            }

        });


        if (sectionHasResults) {

            section.style.display = "";

        } else {

            section.style.display = "none";

        }

    });


    if (foundProducts === 0) {

        noResults.style.display = "block";

    } else {

        noResults.style.display = "none";

    }

}


/* =========================================================
   تصفية الأصناف
========================================================= */

function filterCategory(category, button) {


    document
        .querySelectorAll(".category-btn")
        .forEach(btn => {

            btn.classList.remove("active");

        });


    button.classList.add("active");


    const sections =
        document.querySelectorAll(".product-section");


    document.getElementById("searchInput").value = "";


    sections.forEach(section => {

        const cards =
            section.querySelectorAll(".product-card");


        cards.forEach(card => {

            card.style.display = "";

        });


        if (
            category === "all" ||
            section.dataset.category === category
        ) {

            section.style.display = "";

        } else {

            section.style.display = "none";

        }

    });


    document.getElementById("noResults").style.display = "none";

}


/* =========================================================
   إضافة إلى السلة والتسعير
========================================================= */

const foodStocks = {
    <?php
    for ($i = 1; $i <= 90; $i++) {
        echo $i . ":" . (1000 + (($i * 137) % 4001));
        echo ($i < 90 ? "," : "");
    }
    ?>
};


/* فتح وإغلاق تفاصيل الكمية */

function toggleBulk(n) {

    const box =
        document.getElementById("bulk-options-" + n);

    if (box) {
        box.classList.toggle("open");
    }

}


/* حساب الإجمالي حسب الكمية */

function updateBulkTotal(n) {

    const input =
        document.getElementById("quantity-" + n);

    const totalElement =
        document.getElementById("bulk-total-" + n);

    const labelElement =
        document.getElementById("bulk-label-" + n);


    if (!input || !totalElement || !labelElement) {
        return;
    }


    let quantity = parseInt(input.value, 10);


    if (!Number.isFinite(quantity) || quantity < 1) {
        quantity = 1;
    }

    if (quantity > 5000) {
        quantity = 5000;
    }


    const retailPrice =
        Number(input.dataset.retail);

    const wholesalePrice =
        Number(input.dataset.wholesale);


    let unitPrice;


    if (quantity >= 10) {

        unitPrice = wholesalePrice;

        labelElement.textContent =
            "إجمالي سعر الجملة";

    } else {

        unitPrice = retailPrice;

        labelElement.textContent =
            "إجمالي سعر التجزئة";

    }


    const total = unitPrice * quantity;


    totalElement.textContent =
        total.toLocaleString("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " ₪";

}


/* =========================================================
   إضافة المنتج إلى السلة
========================================================= */

function addToCart(productId, productName, n) {

    const input =
        document.getElementById("quantity-" + n);


    const quantity =
        parseInt(input.value, 10);


    if (
        !Number.isInteger(quantity) ||
        quantity < 1 ||
        quantity > 5000
    ) {

        showToast("أدخلي كمية صحيحة من 1 إلى 5000");

        input.focus();

        return;

    }


    if (quantity > foodStocks[n]) {

        showToast(
            "الكمية المطلوبة أكبر من المتوفر (" +
            foodStocks[n] +
            " قطعة)"
        );

        return;

    }


    const formData =
        new URLSearchParams();


    formData.append("add_to_cart", "1");

    formData.append("product_id", productId);

    formData.append("quantity", String(quantity));


    fetch(window.location.href, {

        method: "POST",

        headers: {
            "Content-Type":
                "application/x-www-form-urlencoded; charset=UTF-8"
        },

        body: formData.toString()

    })

    .then(response => response.text())

    .then(result => {

        result = result.trim();


        if (result === "success") {

            showToast(
                "تمت إضافة " +
                quantity +
                " قطعة من " +
                productName +
                " إلى السلة 🛒"
            );

        }

        else if (result === "login_required") {

            window.location.href =
                "login.php?redirect=food-drinks.php";

        }

        else if (result === "quantity_error") {

            showToast("الكمية غير صحيحة ❌");

        }

        else if (result.startsWith("stock_error:")) {

            showToast(
                "الكمية المطلوبة تتجاوز المتوفر. المتوفر: " +
                result.split(":")[1] +
                " قطعة"
            );

        }

        else {

            showToast(
                "حدث خطأ أثناء إضافة المنتج إلى السلة ❌"
            );

        }

    })

    .catch(() => {

        showToast("تعذر الاتصال بالسلة ❌");

    });

}


/* =========================================================
   Toast
========================================================= */

function showToast(message) {


    const toast =
        document.getElementById("toast");

    const toastText =
        document.getElementById("toastText");


    toastText.textContent =
        message;


    toast.classList.add("show");


    setTimeout(() => {

        toast.classList.remove("show");

    }, 2800);

}


</script>


</body>
</html>

    </style>

</head>
