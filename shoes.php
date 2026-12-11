<?php
session_start();

/* =========================
   DATABASE
========================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


/* =========================
   USER
========================= */

$userName = $_SESSION["user_name"] ?? "زائر";

$userRole = $_SESSION["user_role"] ?? "citizen";

$roles = [
    "citizen"  => "مواطن",
    "employee" => "موظف",
    "admin"    => "مدير النظام"
];

$displayRole = $roles[$userRole] ?? $userRole;

$isLoggedIn = isset($_SESSION["user_id"]);


/* =========================
   PRODUCT NAMES
========================= */

$productNames = [

    /* WOMEN 1 - 30 */

    1  => "حذاء بكعب رفيع أسود",
    2  => "صندل أسود بكعب سميك",
    3  => "حذاء بكعب مدبب بيج",
    4  => "حذاء رياضي أبيض",
    5  => "صندل أسود بكعب وأشرطة",
    6  => "حذاء كعب  بإبزيم",
    7  => "حذاء كعب بيج ",
    8  => "لوفر نسائي متعدد الألوان",
    9  => "صندل كعب لامع",
    10 => "صندل أسود رفيع",
    11 => "صندل أسود ",
    12 => "حذاء كعب  لامع",
    13 => "حذاء كعب طويل",
    14 => "حذاء كعب رفيع لامع",
    15 => "جزمه كعب",
    16 => "بوت نسائي قصير بيج",
    17 => "صندل نسائي لامع مزين",
    18 => "حذاء نسائي مسطح مزين بالسلسلة",
    19 => "بوت رياضي",
    20 => "حذاء رياضي",
    21 => "حذاء رياضي  وردي",
    22 => "حذاء رياضي أبيض واحمر",
    23 => "حذاء رياضي ابيض",
    24 => "حذاء رياضي أبيض ",
    25 => "حذاء رياضي أسود وردي",
    26 => "حذاء رياضي بيج",
    27 => "شبشب مريح",
    28 => "كندره مسطحه",
    29 => "شبشب نسائي اسود",
    30 => "لوفر نسائي وردي",

    /* MEN 31 - 60 */

    31 => "حذاء رياضي رجالي بني",
    32 => "حذاء رياضي رجالي رمادي",
    33 => "لوفر رجالي أسود",
    34 => "حذاء رياضي رجالي أبيض",
    35 => "حذاء رياضي رجالي أسود",
    36 => "موكاسين رجالي أسود",
    37 => "حذاء رسمي رجالي بني",
    38 => "حذاء رياضي رجالي أبيض وكحلي",
    39 => "حذاء رياضي رجالي أسود ورمادي",
    40 => "حذاء رياضي رجالي بني",
    41 => "حذاء رسمي رجالي أسود",
    42 => "حذاء رياضي رجالي كحلي وبيج",
    43 => "حذاء رياضي رجالي أسود ورمادي",
    44 => "بوت رجالي بني",
    45 => "حذاء رياضي رجالي رمادي",
    46 => "حذاء رجالي كاجوال أسود",
    47 => "حذاء رياضي رجالي أبيض وأسود",
    48 => "حذاء رسمي رجالي سكني",
    49 => "حذاء رياضي رجالي أسود",
    50 => "حذاء رياضي رجالي أبيض وأسود",
    51 => "حذاء رياضي رجالي أسود",
    52 => "حذاء رجالي كاجوال ",
    53 => "حذاء شبشب رجالي",
    54 => "حذاء رجالي أسود وبرتقالي",
    55 => "حذاء رجالي أسود بدون رباط",
    56 => "لوفر رجالي ",
    57 => "شبشب رجالي ",
    58 => "حذاء رجالي كاجوال ",
    59 => "حذاء رجالي   بدون رباط",
    60 => "شبشب رجالي أزرق فرو",

    /* KIDS 61 - 90 */

    61 => "حذاء أطفال ",
    62 => "بوت أطفال ",
    63 => "حذاء رياضي أطفال ",
    64 => "حذاء لوفر اطفال",
    65 => "حذاء رياضي أطفال أبيض وأسود",
    66 => "حذاء طفلة أحمر لامع",
    67 => "حذاء طفلة أبيض مزين بالورود",
    68 => "بوت أطفال أسود",
    69 => "حذاء أطفال بني رسمي",
    70 => "حذاء رياضي أطفال ",
    71 => "حذاء أطفال أبيض ",
    72 => "بوت أطفال بني",
    73 => "حذاء أطفال ",
    74 => "حذاء أطفال بيج برسومات",
    75 => "حذاء أطفال أبيض بحزام",
    76 => "صندل أطفال وردي",
    77 => "حذاء أطفال أبيض وأسود",
    78 => "حذاء رياضي أطفال وردي",
    79 => "صندل أطفال رمادي وأزرق",
    80 => "حذاء أطفال رياضي بإضاءة LED",
    81 => "صندل بناتي ",
    82 => "حذاء صندل بناتي بفرشات",
    83 => "حذائ بناتي ابيض",
    84 => "حذاء أطفال رياضي بإضاءة LED",
    85 => "حذاء طفلة أسود بفيونكة",
    86 => "حذاء طفلة أسود بإبزيم",
    87 => "حذاء أطفال بيج بأشرطة",
    88 => "حذاء أطفال رياضي بإضاءة LED",
    89 => "حذاذ اطفال رياضي ملون ",
    90 => "حذاذ طفله خمري بفينوكه "
];


/* =========================
   COLORS
========================= */

$allColors = [
    ["name" => "أبيض", "code" => "#ffffff"],
    ["name" => "أسود", "code" => "#111111"],
    ["name" => "أحمر", "code" => "#e53935"],
    ["name" => "رمادي", "code" => "#808080"],
    ["name" => "بني", "code" => "#795548"],
    ["name" => "أزرق", "code" => "#1976d2"],
    ["name" => "وردي", "code" => "#e91e63"]
];


/* =========================
   SHOE STOCK
========================= */

function shoeStockFor($productId, $size, $color, $allColors) {

    if ($productId <= 30) {

        $sizes = ["36", "37", "38", "39", "40"];

    } elseif ($productId <= 60) {

        $sizes = [
            "36", "37", "38", "39", "40",
            "41", "42", "43", "44"
        ];

    } else {

        $sizes = [
            "24", "25", "26", "27", "28",
            "29", "30", "31", "32", "33"
        ];
    }

    $colors = array_slice(
        $allColors,
        0,
        3 + ($productId % 4)
    );

    $sizeIndex = array_search($size, $sizes, true);

    $colorNames = array_column($colors, "name");

    $colorIndex = array_search($color, $colorNames, true);

    if ($sizeIndex === false || $colorIndex === false) {
        return 0;
    }

    return 1000 + (
        ($productId * 137 + $sizeIndex * 71 + $colorIndex * 113) % 4001
    );
}
/* =========================================================
   ADD TO CART
   DATABASE + SESSION
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["add_to_cart"])
) {

    if (!$isLoggedIn) {
        echo "login_required";
        exit;
    }

    $userId = (int)$_SESSION["user_id"];

    $productId = intval($_POST["product_id"] ?? 0);

    $selectedSize = trim((string)($_POST["size"] ?? ""));

    $selectedColor = trim((string)($_POST["color"] ?? ""));

    $requestedQuantity = filter_var(
        $_POST["quantity"] ?? 1,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 5000]]
    );

    if ($requestedQuantity === false) {
        echo "quantity_error";
        exit;
    }

    /* =========================
       VALIDATE PRODUCT
    ========================= */

    if ($productId < 1 || $productId > 90) {
        echo "error";
        exit;
    }

    /* =========================
       CATEGORY
    ========================= */

    if ($productId <= 30) {

        $cat = "women";
        $localNumber = $productId;
        $prefixImage = "w";

        $allowedSizes = [
            "36", "37", "38", "39", "40"
        ];

    } elseif ($productId <= 60) {

        $cat = "men";
        $localNumber = $productId - 30;
        $prefixImage = "m";

        $allowedSizes = [
            "36", "37", "38", "39", "40",
            "41", "42", "43", "44"
        ];

    } else {

        $cat = "kids";
        $localNumber = $productId - 60;
        $prefixImage = "k";

        $allowedSizes = [
            "24", "25", "26", "27", "28",
            "29", "30", "31", "32", "33"
        ];
    }

    /* =========================
       VALIDATE SIZE
    ========================= */

    if (!in_array($selectedSize, $allowedSizes, true)) {
        echo "size_error";
        exit;
    }

    /* =========================
       VALIDATE COLOR
    ========================= */

    $productColors = array_slice(
        $allColors,
        0,
        3 + ($productId % 4)
    );

    $validColors = array_column($productColors, "name");

    if (!in_array($selectedColor, $validColors, true)) {
        echo "color_error";
        exit;
    }

    /* =========================
       IMAGE
    ========================= */

    $imageName = $prefixImage . $localNumber . ".jpg";

    $imagePath = "images/" . $imageName;

    /* =========================
       PRICE
    ========================= */

    $price = 48 + (($productId * 7) % 153);

    // سعر الجملة يساوي 70% من سعر التجزئة
    $wholesalePrice = round($price * 0.70, 2);

    // المخزون حسب الحذاء واللون والمقاس
    $availableQuantity = shoeStockFor(
        $productId,
        $selectedSize,
        $selectedColor,
        $allColors
    );

    if ($requestedQuantity > $availableQuantity) {
        echo "stock_error:" . $availableQuantity;
        exit;
    }

    /* =========================
       PRODUCT NAME
    ========================= */

    $productName = $productNames[$productId]
        ?? "حذاء رقم " . $localNumber;

    /* =========================
       DATABASE PRODUCT ID
    ========================= */

    $dbProductId = "shoes_" . $productId;

    /* =====================================================
       CHECK DATABASE CART
    ===================================================== */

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
        $selectedSize,
        $selectedColor
    );

    if (!$check->execute()) {
        $check->close();
        echo "db_error";
        exit;
    }

    $result = $check->get_result();

    /* =====================================================
       CALCULATE TOTAL QUANTITY
    ===================================================== */

    $cartRowId = 0;

    if ($result && $result->num_rows > 0) {

        $row = $result->fetch_assoc();

        $cartRowId = (int)$row["id"];

        // الكمية القديمة + الكمية الجديدة
        $newQuantity = (int)$row["quantity"] + $requestedQuantity;

    } else {

        // أول مرة تتم إضافة المنتج
        $newQuantity = $requestedQuantity;
    }

    /* =========================
       CHECK TOTAL STOCK
    ========================= */

    if ($newQuantity > $availableQuantity) {
        $check->close();
        echo "stock_error:" . $availableQuantity;
        exit;
    }

    /* =====================================================
       RETAIL / WHOLESALE PRICE
    ===================================================== */

    if ($newQuantity >= 10) {

        $finalPrice = $wholesalePrice;

    } else {

        $finalPrice = $price;
    }

    /* =====================================================
       UPDATE EXISTING DATABASE ITEM
    ===================================================== */

    if ($cartRowId > 0) {

        $update = $conn->prepare("
            UPDATE cart
            SET quantity = ?, price = ?
            WHERE id = ?
            AND user_id = ?
        ");

        if (!$update) {
            $check->close();
            echo "db_error";
            exit;
        }

        $update->bind_param(
            "idii",
            $newQuantity,
            $finalPrice,
            $cartRowId,
            $userId
        );

        if (!$update->execute()) {
            $update->close();
            $check->close();
            echo "db_error";
            exit;
        }

        $update->close();

    }

    /* =====================================================
       INSERT NEW DATABASE ITEM
    ===================================================== */

    else {

        $category = "الأحذية";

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
            $cat,
            $selectedSize,
            $selectedColor,
            $newQuantity
        );

        if (!$insert->execute()) {
            $insert->close();
            $check->close();
            echo "db_error";
            exit;
        }

        $insert->close();
    }

    $check->close();

    /* =====================================================
       SESSION CART
    ===================================================== */

    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    /* =====================================================
       CREATE UNIQUE SESSION CART ID
       PRODUCT + SIZE + COLOR
    ===================================================== */

    $safeSize = preg_replace(
        '/[^a-zA-Z0-9\p{Arabic}]+/u',
        '',
        $selectedSize
    );

    $safeColor = preg_replace(
        '/[^a-zA-Z0-9\p{Arabic}]+/u',
        '',
        $selectedColor
    );

    $sessionCartId =
        "shoes_" .
        $productId .
        "_size_" .
        $safeSize .
        "_color_" .
        $safeColor;

    /* =====================================================
       SESSION QUANTITY
    ===================================================== */

    if (isset($_SESSION["cart"][$sessionCartId])) {

        $sessionQuantity =
            (int)$_SESSION["cart"][$sessionCartId]["quantity"]
            + $requestedQuantity;

    } else {

        $sessionQuantity = $requestedQuantity;
    }

    /* =====================================================
       SESSION PRICE
    ===================================================== */

    $sessionPrice = (
        $sessionQuantity >= 10
    ) ? $wholesalePrice : $price;

    /* =====================================================
       SAVE SESSION ITEM
    ===================================================== */

    $_SESSION["cart"][$sessionCartId] = [

        "id" => $sessionCartId,

        "product_id" => $dbProductId,

        "name" => $productName,

        "price" => $sessionPrice,

        "image" => $imagePath,

        "category" => "الأحذية",

        "type" => $cat,

        "size" => $selectedSize,

        "color" => $selectedColor,

        "quantity" => $sessionQuantity
    ];

    echo "success";
    exit;
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width,initial-scale=1.0"
>

<title>
    الأحذية | المدينة الذكية
</title>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>

<style>

/* =========================
   GENERAL
========================= */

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
    font-family:
        "Segoe UI",
        Tahoma,
        Arial,
        sans-serif;
    overflow-x:hidden;
}


/* =========================
   SIDEBAR
========================= */

.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100vh;

    background:
        linear-gradient(
            180deg,
            #071521,
            #091c2b
        );

    border-right:
        1px solid
        rgba(53,217,255,.12);

    padding:24px 14px;

    z-index:1000;

    overflow-y:auto;

    direction:rtl;
}

.sidebar-logo{
    display:flex;
    direction:rtl;
    align-items:center;
    gap:10px;

    padding:
        5px
        10px
        25px;
}

.sidebar-logo i{
    font-size:28px;
    color:#35d9ff;
}

.sidebar-logo strong{
    display:block;
    font-size:19px;
    color:#fff;
}

.sidebar-logo span{
    display:block;
    color:#35d9ff;
    font-size:10px;
    margin-top:2px;
}

.sidebar-menu{
    display:flex;
    flex-direction:column;
    gap:5px;
}

.sidebar-menu a{
    display:flex;
    direction:rtl;
    align-items:center;
    gap:12px;

    min-height:44px;

    padding:
        10px
        13px;

    border-radius:12px;

    color:#9eb2c1;
    text-decoration:none;

    font-size:14px;

    transition:.25s;

    direction:rtl;
}

.sidebar-menu a span{
    direction:rtl;
    text-align:right;
}

.sidebar-menu a i{
    width:22px;
    text-align:center;
    font-size:16px;
    flex-shrink:0;
}

.sidebar-menu a:hover{
    background:
        rgba(53,217,255,.09);

    color:#35d9ff;
}

.sidebar-menu a.active{
    background:
        linear-gradient(
            135deg,
            rgba(53,217,255,.18),
            rgba(53,217,255,.06)
        );

    color:#35d9ff;

    border:
        1px solid
        rgba(53,217,255,.15);
}

.sidebar-divider{
    height:1px;

    background:
        rgba(255,255,255,.07);

    margin:
        12px 6px;
}

.notification-link{
    position:relative;
}

.notification-badge{
    margin-right:auto;

    min-width:20px;
    height:20px;

    padding:
        0 6px;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:20px;

    background:#35d9ff;

    color:#03121c;

    font-size:11px;
    font-weight:800;
}


/* =========================
   SIDEBAR FOOTER
========================= */

.sidebar-footer{
    margin-top:25px;

    padding:
        18px
        10px
        5px;

    border-top:
        1px solid
        rgba(255,255,255,.07);

    text-align:center;
}

.sidebar-footer p{
    margin:
        0
        0
        7px;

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


/* =========================
   MAIN
========================= */

.main{
    width:
        calc(100% - 250px);

    min-height:100vh;

    margin-left:250px;

    direction:rtl;
}

.page{
    width:100%;

    max-width:1700px;

    margin:0 auto;

    padding:
        28px
        42px
        70px;
}


/* =========================
   TOP
========================= */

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


/* =========================
   HERO
========================= */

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
        0 20px 55px
        #0005;
}

.hero h1{
    font-size:50px;
    margin:8px 0;
}


/* =========================
   TOOLBAR
========================= */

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

.filters{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    justify-content:flex-end;
}

.filter{
    height:46px;
    padding:0 17px;
    border-radius:13px;
    border:1px solid rgba(53,217,255,.18);
    background:#0c1b29;
    color:#b9c8d4;
    font-weight:700;
    cursor:pointer;
    white-space:nowrap;
}

.filter.active,
.filter:hover{
    background:#35d9ff;
    color:#03121c;
}


/* =========================
   HEADING
========================= */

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


/* =========================
   PRODUCTS GRID
========================= */

.grid{
    display:grid;
    grid-template-columns:
        repeat(4,minmax(0,1fr));
    gap:22px;
    width:100%;
    align-items:start;
}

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
    border-color:rgba(53,217,255,.32);
}


/* =========================
   IMAGE
========================= */

.pic{
    width:100%;
    aspect-ratio:600 / 760;
    background:#101c28;
    position:relative;
    overflow:hidden;
}

.pic img{
    width:100%;
    height:100%;
    display:block;
    object-fit:contain;
    background:#101c28;
}

.pic span{
    position:absolute;
    top:12px;
    right:12px;
    background:#04111ddd;
    padding:7px 10px;
    border-radius:10px;
    font-size:11px;
    border:1px solid #35d9ff44;
}


/* =========================
   PRODUCT INFO
========================= */

.info{
    padding:15px;
}

.product-name{
    font-size:18px;
    font-weight:800;
    line-height:1.5;
    margin-bottom:12px;
    color:#fff;
}

.details{
    color:#aebdca;
    font-size:12px;
    line-height:1.8;
    margin-bottom:12px;
}

.details i{
    color:#35d9ff;
    margin-left:5px;
}


/* =========================
   OPTIONS BOX
========================= */

.options-box{
    margin:10px 0 13px;
    border:1px solid rgba(53,217,255,.16);
    border-radius:14px;
    background:rgba(4,16,27,.55);
    overflow:hidden;
}

.options-toggle{
    width:100%;
    min-height:43px;
    border:0;
    border-radius:0;
    background:rgba(53,217,255,.07);
    color:#dcebf3;
    cursor:pointer;

    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;

    padding:10px 12px;
    font-weight:800;
    transition:.2s;
}

.options-toggle:hover{
    background:rgba(53,217,255,.13);
}

.options-toggle .toggle-right{
    display:flex;
    align-items:center;
    gap:8px;
}

.options-toggle i{
    color:#35d9ff;
}

.options-toggle .arrow{
    transition:.25s;
}

.options-box.open
.options-toggle .arrow{
    transform:rotate(180deg);
}

.options-content{
    display:none;
    padding:12px;
    border-top:1px solid rgba(255,255,255,.06);
}

.options-box.open .options-content{
    display:block;
}


/* =========================
   SELECTED SUMMARY
========================= */

.selection-summary{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    margin-top:8px;
}

.selection-summary span{
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:4px 8px;
    border-radius:8px;
    background:rgba(53,217,255,.08);
    border:1px solid rgba(53,217,255,.14);
    color:#aebdca;
    font-size:11px;
}

.selection-summary strong{
    color:#35d9ff;
}


/* =========================
   OPTION TITLES
========================= */

.option-title{
    display:flex;
    align-items:center;
    gap:6px;
    color:#c8d7e0;
    font-size:12px;
    font-weight:800;
    margin-bottom:8px;
}

.option-title i{
    color:#35d9ff;
}


/* =========================
   COLOR CHOICES
========================= */

.color-choices{
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    margin-bottom:13px;
}

.color-choice{
    border:1px solid rgba(255,255,255,.12);
    background:rgba(255,255,255,.04);
    color:#d9e4ea;
    border-radius:9px;
    padding:6px 9px;
    cursor:pointer;

    display:inline-flex;
    align-items:center;
    gap:6px;

    font-size:11px;
    transition:.2s;
}

.color-choice:hover{
    border-color:rgba(53,217,255,.45);
}

.color-choice.selected{
    border-color:#35d9ff;
    background:rgba(53,217,255,.13);
    color:#fff;

    box-shadow:
        0 0 0 1px
        rgba(53,217,255,.12);
}

.color-dot{
    width:14px;
    height:14px;
    border-radius:50%;
    border:1px solid rgba(255,255,255,.4);
    display:inline-block;
    flex-shrink:0;
}


/* =========================
   SIZE CHOICES
========================= */

.size-choices{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
}

.size-choice{
    min-width:39px;
    height:36px;
    padding:0 9px;
    border-radius:9px;
    border:1px solid rgba(255,255,255,.12);
    background:rgba(255,255,255,.04);
    color:#d9e4ea;
    cursor:pointer;
    font-weight:700;
    font-size:11px;
    transition:.2s;
}

.size-choice:hover{
    border-color:rgba(53,217,255,.45);
}

.size-choice.selected{
    border-color:#35d9ff;
    background:rgba(53,217,255,.13);
    color:#fff;
}


/* =========================
   PRICE
========================= */

.price-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:13px;
}

.price-row b{
    font-size:20px;
}

.price-row em{
    font-style:normal;
    color:#ffd45c;
    direction:ltr;
}


/* =========================
   QUANTITY + WHOLESALE
========================= */

.quantity-panel{
    margin-top:14px;
    padding:12px;
    border:1px solid rgba(53,217,255,.16);
    border-radius:13px;
    background:rgba(4,16,27,.48);
}

.quantity-panel .option-title{
    display:flex;
    margin-bottom:8px;
}

.quantity-input{
    width:100%;
    height:42px;
    padding:8px 12px;
    color:#fff;
    background:#0b1b29;
    border:1px solid rgba(53,217,255,.3);
    border-radius:9px;
    font-size:15px;
    outline:none;
}

.quantity-input:focus{
    border-color:#35d9ff;
}

.stock-line{
    margin-top:9px;
    color:#9fb5c4;
    font-size:12px;
    line-height:1.7;
}

.stock-line strong{
    color:#72e6a3;
}

.quantity-total{
    margin-top:8px;
    color:#35d9ff;
    font-size:13px;
    font-weight:800;
    line-height:1.7;
}


/* =========================
   CART BUTTON
========================= */

button.cart,
.info > button.add-button{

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
    transition:.2s;
}

.info > button.add-button:hover{

    transform:translateY(-2px);

    box-shadow:
        0 8px 20px
        rgba(53,217,255,.18);
}

.info > button.add-button:active{
    transform:scale(.98);
}


/* =========================
   TOAST
========================= */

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
}

.toast.show{
    transform:translateX(0);
    opacity:1;
}

.toast i{
    color:#35d9ff;
}


/* =========================
   NONE
========================= */

.none{
    display:none;
    grid-column:1/-1;
    text-align:center;
    padding:60px;
    color:#8fa4b3;
}


/* =========================
   RESPONSIVE
========================= */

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
}

@media(max-width:900px){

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

    .filters{
        justify-content:flex-start;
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
        border-bottom:1px solid rgba(53,217,255,.12);
    }

    .sidebar-menu{
        display:grid;
        grid-template-columns:
            repeat(2,minmax(0,1fr));
    }

    .sidebar-divider{
        grid-column:1/-1;
    }

    .sidebar-footer{
        margin-top:20px;
    }

    .main{
        width:100%;
        margin-left:0;
    }
}

@media(max-width:620px){

    .sidebar{
        padding:20px 12px;
    }

    .sidebar-menu{
        grid-template-columns:1fr;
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

    .heading h2{
        font-size:23px;
    }

    .filter{
        flex:1 1 auto;
    }

    .toast{
        left:14px;
        right:14px;
        min-width:0;
    }
}


/* ترتيب عناصر القائمة: الأيقونة على اليمين والنص على يسارها */

.sidebar-logo,
.sidebar-menu a {
    direction:rtl !important;
}

.sidebar-menu a {
    flex-direction:row !important;
}

.sidebar-menu a i {
    order:0;
}

.sidebar-menu a span {
    order:1;
    text-align:right;
}


/* تعديل موضع القائمة الجانبية فقط: تثبيتها على اليمين */

.sidebar {
    left:auto !important;
    right:0 !important;
    border-right:0 !important;
    border-left:1px solid rgba(53, 217, 255, 0.16) !important;
}


/* إزاحة محتوى الصفحة بعيدًا عن القائمة */

.main {
    margin-left:0 !important;
    margin-right:250px !important;
    width:calc(100% - 250px) !important;
}

@media (max-width:900px) {

    .sidebar {
        left:auto !important;
        right:0 !important;
    }
}

@media (max-width:700px) {

    .sidebar {
        right:0 !important;
        left:auto !important;
    }

    .main {
        margin-left:0 !important;
        margin-right:0 !important;
        width:100% !important;
    }
}

</style>

</head>

<body>


<!-- =========================
     SIDEBAR
========================= -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <div>
            <i class="fa-solid fa-city"></i>
        </div>

        <div>

            <strong>
                SMART CITY
            </strong>

            <span>
                A Better Tomorrow
            </span>

        </div>

    </div>


    <nav class="sidebar-menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>

        <a href="residential.php">
            <i class="fa-solid fa-house-chimney"></i>
            <span>المنطقة السكنية</span>
        </a>

        <a href="healthcare.php">
            <i class="fa-solid fa-hospital"></i>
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

        <a href="commercial.php" class="active">
            <i class="fa-solid fa-store"></i>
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
            <i class="fa-solid fa-city"></i>
            <span>مركز المدينة</span>
        </a>

        <div class="sidebar-divider"></div>

        <a href="map.php">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>الخريطة الشاملة</span>
        </a>

        <a
            href="notifications.php"
            class="notification-link"
        >
            <i class="fa-solid fa-bell"></i>
            <span>التنبيهات العامة</span>
            <span class="notification-badge">3</span>
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-id-card"></i>
            <span>بطاقة المواطن</span>
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i>
            <span>الإعدادات</span>
        </a>

        <?php if($isLoggedIn): ?>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>تسجيل الخروج</span>
        </a>

        <?php endif; ?>

    </nav>


    <div class="sidebar-footer">

        <p>
            "مدينتنا ... مستقبل أفضل"
        </p>

        <span>
            Our City .. A Smarter Tomorrow
        </span>

    </div>

</aside>


<!-- =========================
     MAIN
========================= -->

<main class="main">

<div class="page">


<!-- =========================
     TOP
========================= -->

<div class="top">

    <a
        class="back"
        href="commercial.php"
    >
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


<!-- =========================
     HERO
========================= -->

<section class="hero">

    <div>

        <h1>
            الأحذية
        </h1>

    </div>

</section>


<!-- =========================
     SEARCH + FILTERS
========================= -->

<div class="toolbar">

    <div class="search">

        <i class="fa-solid fa-magnifying-glass"></i>

        <input
            id="search"
            placeholder="ابحث برقم الصورة أو اسم الحذاء..."
        >

    </div>


    <div class="filters">

        <button
            class="filter active"
            data-filter="all"
        >
            الكل
        </button>

        <button
            class="filter"
            data-filter="women"
        >
            👠 نساء
        </button>

        <button
            class="filter"
            data-filter="men"
        >
            👞 رجال
        </button>

        <button
            class="filter"
            data-filter="kids"
        >
            🧒 أطفال
        </button>

    </div>

</div>


<!-- =========================
     HEADING
========================= -->

<div class="heading">

    <h2>
        مجموعة الأحذية
    </h2>

    <div
        class="count"
        id="count"
    >
        90 منتج
    </div>

</div>
<!-- =========================
     PRODUCTS
========================= -->

<div
    class="grid"
    id="grid"
>

<?php

for($n = 1; $n <= 90; $n++){

    /* =========================
       CATEGORY
    ========================= */

    if($n <= 30){

        $cat = "women";

        $localNumber = $n;

        $label = "👠 الأحذية النسائية";

        $prefix = "w";

        $sizesArray = [
            "36",
            "37",
            "38",
            "39",
            "40"
        ];

    }

    elseif($n <= 60){

        $cat = "men";

        $localNumber = $n - 30;

        $label = "👞 الأحذية الرجالية";

        $prefix = "m";

        $sizesArray = [
            "36",
            "37",
            "38",
            "39",
            "40",
            "41",
            "42",
            "43",
            "44"
        ];

    }

    else{

        $cat = "kids";

        $localNumber = $n - 60;

        $label = "🧒 أحذية الأطفال";

        $prefix = "k";

        $sizesArray = [
            "24",
            "25",
            "26",
            "27",
            "28",
            "29",
            "30",
            "31",
            "32",
            "33"
        ];
    }


    /* =========================
       IMAGE
    ========================= */

    $imageName = $prefix . $localNumber . ".jpg";

    $imagePath = "images/" . $imageName;


    /* =========================
       PRICE
    ========================= */

    $price = 48 + (($n * 7) % 153);

    $wholesalePrice = round($price * 0.70, 2);

    $availableQuantity = 2000 + (($n * 137) % 8000);


    /* =========================
       RATING
    ========================= */

    $rating = 4 + ($n % 10) / 10;


    /* =========================
       COLORS
    ========================= */

    $colorCount = 3 + ($n % 4);

    $productColors = array_slice(
        $allColors,
        0,
        $colorCount
    );

?>

<article
    class="card"
    data-cat="<?= htmlspecialchars($cat) ?>"
    data-num="<?= $n ?>"
    data-name="<?= htmlspecialchars($productNames[$n]) ?>"
>


    <!-- IMAGE -->

    <div class="pic">

        <img
            src="<?= htmlspecialchars($imagePath) ?>"
            alt="<?= htmlspecialchars($productNames[$n]) ?>"
            loading="lazy"
        >

        <span>
            <?= $label ?>
        </span>

    </div>


    <!-- INFO -->

    <div class="info">


        <!-- PRODUCT NAME -->

        <div class="product-name">

            <?= htmlspecialchars($productNames[$n]) ?>

        </div>


        <!-- DETAILS -->

        <div class="details">

            <div>

                <i class="fa-solid fa-palette"></i>

                الألوان:

                <?php foreach($productColors as $color): ?>

                    <span class="color-item">

                        <?= htmlspecialchars($color["name"]) ?>

                    </span>

                <?php endforeach; ?>

            </div>


            <div>

                <i class="fa-solid fa-ruler-combined"></i>

                المقاسات:

                <?= implode(" – ", $sizesArray) ?>

            </div>

        </div>


        <!-- OPTIONS BOX -->

        <div
            class="options-box"
            id="optionsBox<?= $n ?>"
        >

            <button
                type="button"
                class="options-toggle"
                onclick="toggleOptions(<?= $n ?>)"
            >

                <span class="toggle-right">

                    <i class="fa-solid fa-sliders"></i>

                    اختيار اللون والمقاس

                </span>

                <i class="fa-solid fa-chevron-down arrow"></i>

            </button>


            <div class="options-content">


                <!-- COLOR -->

                <div class="option-title">

                    <i class="fa-solid fa-palette"></i>

                    اختر اللون:

                </div>


                <div
                    class="color-choices"
                    id="colors<?= $n ?>"
                >

                    <?php foreach($productColors as $color): ?>

                        <button
                            type="button"
                            class="color-choice"
                            data-color="<?= htmlspecialchars($color["name"], ENT_QUOTES) ?>"
                            onclick="chooseColor(
                                <?= $n ?>,
                                '<?= htmlspecialchars($color["name"], ENT_QUOTES) ?>',
                                this
                            )"
                        >

                            <span
                                class="color-dot"
                                style="
                                    background:
                                    <?= htmlspecialchars($color["code"]) ?>;
                                "
                            ></span>

                            <?= htmlspecialchars($color["name"]) ?>

                        </button>

                    <?php endforeach; ?>

                </div>


                <!-- SIZE -->

                <div class="option-title">

                    <i class="fa-solid fa-ruler-combined"></i>

                    اختر المقاس:

                </div>


                <div
                    class="size-choices"
                    id="sizes<?= $n ?>"
                >

                    <?php foreach($sizesArray as $size): ?>

                        <button
                            type="button"
                            class="size-choice"
                            data-size="<?= htmlspecialchars($size, ENT_QUOTES) ?>"
                            onclick="chooseSize(
                                <?= $n ?>,
                                '<?= htmlspecialchars($size, ENT_QUOTES) ?>',
                                this
                            )"
                        >

                            <?= htmlspecialchars($size) ?>

                        </button>

                    <?php endforeach; ?>

                </div>


                <!-- SELECTED SUMMARY -->

                <div
                    class="selection-summary"
                    id="summary<?= $n ?>"
                >

                    <span>

                        اللون:

                        <strong id="selectedColor<?= $n ?>">
                            لم يتم الاختيار
                        </strong>

                    </span>

                    <span>

                        المقاس:

                        <strong id="selectedSize<?= $n ?>">
                            لم يتم الاختيار
                        </strong>

                    </span>

                </div>


                <!-- QUANTITY -->

                <div class="quantity-panel">

                    <label
                        class="option-title"
                        for="quantity<?= $n ?>"
                    >

                        <i class="fa-solid fa-boxes-stacked"></i>

                        الكمية المطلوبة:

                    </label>

                    <input
                        type="number"
                        class="quantity-input"
                        id="quantity<?= $n ?>"
                        min="1"
                        max="5000"
                        value="1"
                        data-retail="<?= $price ?>"
                        data-wholesale="<?= number_format($wholesalePrice, 2, '.', '') ?>"
                        oninput="updateQuantityTotal(<?= $n ?>)"
                    >

                    <div class="stock-line">

                        <i class="fa-solid fa-box"></i>

                        الكمية المتوفرة:

                        <strong id="stock<?= $n ?>">
                            اختاري اللون والمقاس
                        </strong>

                    </div>

                    <div
                        class="quantity-total"
                        id="quantityTotal<?= $n ?>"
                    >
                        إجمالي سعر التجزئة: <?= number_format($price, 2) ?> ₪
                    </div>

                </div>

            </div>

        </div>


        <!-- PRICE + RATING -->

        <div class="price-row">

            <b>
                <?= number_format($price, 2) ?> ₪
            </b>

            <em>

                ★

                <?= number_format($rating,1) ?>

            </em>

        </div>


        <!-- CART BUTTON -->

        <button
            type="button"
            class="add-button"
            onclick="addCart(<?= $n ?>)"
        >

            <i class="fa-solid fa-cart-shopping"></i>

            إضافة إلى السلة

        </button>


    </div>

</article>


<?php } ?>


<!-- NO RESULTS -->

<div
    class="none"
    id="none"
>

    <i class="fa-solid fa-shoe-prints"></i>

    <p>
        لا توجد نتيجة.
    </p>

</div>


</div>

</div>

</main>


<!-- =========================
     TOAST
========================= -->

<div
    class="toast"
    id="toast"
>

    <i class="fa-solid fa-circle-check"></i>

    <span id="toastText"></span>

</div>


<script>

/* =========================
   SEARCH + FILTER
========================= */

const cards =
    [...document.querySelectorAll(".card")];

const search =
    document.getElementById("search");

const count =
    document.getElementById("count");

const none =
    document.getElementById("none");

let filter = "all";


function apply(){

    let q =
        search.value
        .trim()
        .toLowerCase();

    let shown = 0;

    cards.forEach(card => {

        let categoryOK =
            filter === "all" ||
            card.dataset.cat === filter;

        let searchOK =
            !q ||
            card.dataset.num.includes(q) ||
            (card.dataset.name || "")
                .toLowerCase()
                .includes(q);

        let ok =
            categoryOK &&
            searchOK;

        card.style.display =
            ok ? "" : "none";

        if(ok){
            shown++;
        }

    });

    count.textContent =
        shown + " منتج";

    none.style.display =
        shown ? "none" : "block";
}


/* =========================
   FILTER BUTTONS
========================= */

document
.querySelectorAll(".filter")
.forEach(button => {

    button.onclick = function(){

        document
        .querySelectorAll(".filter")
        .forEach(x => {

            x.classList.remove("active");

        });

        this.classList.add("active");

        filter = this.dataset.filter;

        apply();

    };

});


/* =========================
   SEARCH
========================= */

search.oninput = apply;


/* =========================
   OPEN / CLOSE OPTIONS
========================= */

function toggleOptions(n){

    const box =
        document.getElementById("optionsBox" + n);

    if(!box){
        return;
    }

    box.classList.toggle("open");
}


/* =========================
   SELECT COLOR
========================= */

const stockValues = {};


function refreshStock(n){

    const colorEl =
        document.getElementById("selectedColor" + n);

    const sizeEl =
        document.getElementById("selectedSize" + n);

    const stockEl =
        document.getElementById("stock" + n);

    const color =
        colorEl ? colorEl.textContent.trim() : "";

    const size =
        sizeEl ? sizeEl.textContent.trim() : "";

    const input =
        document.getElementById("quantity" + n);


    if(
        !color ||
        color === "لم يتم الاختيار" ||
        !size ||
        size === "لم يتم الاختيار"
    ){

        stockValues[n] = null;

        if(stockEl){
            stockEl.textContent = "اختاري اللون والمقاس";
        }

        if(input){
            input.max = "5000";
        }

    } else {

        const sizeButtons = [
            ...document.querySelectorAll(
                "#sizes" + n + " .size-choice"
            )
        ];

        const colorButtons = [
            ...document.querySelectorAll(
                "#colors" + n + " .color-choice"
            )
        ];

        const sizeIndex =
            sizeButtons.findIndex(
                x => x.dataset.size === size
            );

        const colorIndex =
            colorButtons.findIndex(
                x => x.dataset.color === color
            );


        if(sizeIndex < 0 || colorIndex < 0){

            stockValues[n] = null;

            if(stockEl){
                stockEl.textContent = "اختاري اللون والمقاس";
            }

        } else {

            stockValues[n] =
                1000 + (
                    (n * 137 + sizeIndex * 71 + colorIndex * 113)
                    % 4001
                );

            if(stockEl){

                stockEl.textContent =
                    stockValues[n].toLocaleString("en-US")
                    + " قطعة";

            }

            if(input){

                input.max = String(stockValues[n]);

                if(parseInt(input.value, 10) > stockValues[n]){
                    input.value = String(stockValues[n]);
                }

            }

        }

    }

    updateQuantityTotal(n);
}


function chooseColor(n, color, button){

    const container =
        document.getElementById("colors" + n);

    if(container){

        container
        .querySelectorAll(".color-choice")
        .forEach(btn => btn.classList.remove("selected"));

    }

    button.classList.add("selected");

    const selected =
        document.getElementById("selectedColor" + n);

    if(selected){
        selected.textContent = color;
    }

    refreshStock(n);
}


function chooseSize(n, size, button){

    const container =
        document.getElementById("sizes" + n);

    if(container){

        container
        .querySelectorAll(".size-choice")
        .forEach(btn => btn.classList.remove("selected"));

    }

    button.classList.add("selected");

    const selected =
        document.getElementById("selectedSize" + n);

    if(selected){
        selected.textContent = size;
    }

    refreshStock(n);
}


/* =========================
   RETAIL + WHOLESALE TOTAL
========================= */

function updateQuantityTotal(n){

    const input =
        document.getElementById("quantity" + n);

    const total =
        document.getElementById("quantityTotal" + n);

    if(!input || !total){
        return;
    }

    let qty = parseInt(input.value, 10);

    if(!Number.isFinite(qty) || qty < 1){
        qty = 1;
    }

    const retail =
        parseFloat(input.dataset.retail || "0");

    const wholesale =
        parseFloat(input.dataset.wholesale || "0");

    let unitPrice;
    let label;

    if(qty >= 10){

        unitPrice = wholesale;

        label = "إجمالي سعر الجملة: ";

    } else {

        unitPrice = retail;

        label = "إجمالي سعر التجزئة: ";

    }

    const finalTotal = unitPrice * qty;

    total.textContent =
        label +
        finalTotal.toLocaleString("en-US", {
            maximumFractionDigits: 2
        }) +
        " ₪";
}


/* =========================
   ADD TO CART
========================= */

function addCart(n){

    const colorElement =
        document.getElementById("selectedColor" + n);

    const sizeElement =
        document.getElementById("selectedSize" + n);


    const selectedColor =
        colorElement
        ? colorElement.textContent.trim()
        : "";


    const selectedSize =
        sizeElement
        ? sizeElement.textContent.trim()
        : "";


    /* =========================
       VALIDATE COLOR
    ========================= */

    if(
        !selectedColor ||
        selectedColor === "لم يتم الاختيار"
    ){

        showToast(
            "يرجى اختيار لون الحذاء أولاً 🎨"
        );

        const box =
            document.getElementById("optionsBox" + n);

        if(box){
            box.classList.add("open");
        }

        return;
    }


    /* =========================
       VALIDATE SIZE
    ========================= */

    if(
        !selectedSize ||
        selectedSize === "لم يتم الاختيار"
    ){

        showToast(
            "يرجى اختيار مقاس الحذاء أولاً 👟"
        );

        const box =
            document.getElementById("optionsBox" + n);

        if(box){
            box.classList.add("open");
        }

        return;
    }


    const quantityInput =
        document.getElementById("quantity" + n);

    const requestedQuantity =
        quantityInput
        ? parseInt(quantityInput.value, 10)
        : 1;


    if(
        !Number.isInteger(requestedQuantity) ||
        requestedQuantity < 1 ||
        requestedQuantity > 5000
    ){

        showToast("يرجى إدخال كمية صحيحة");

        return;
    }


    if(
        stockValues[n] === null ||
        stockValues[n] === undefined
    ){

        showToast("اختاري اللون والمقاس أولاً");

        const box =
            document.getElementById("optionsBox" + n);

        if(box){
            box.classList.add("open");
        }

        return;
    }


    if(requestedQuantity > stockValues[n]){

        showToast(
            "الكمية المطلوبة أكبر من المتوفر (" +
            stockValues[n] +
            " قطعة)"
        );

        return;
    }


    /* =========================
       SEND TO PHP
    ========================= */

    const body =
        new URLSearchParams();


    body.append(
        "add_to_cart",
        "1"
    );


    body.append(
        "product_id",
        n
    );


    body.append(
        "color",
        selectedColor
    );


    body.append(
        "size",
        selectedSize
    );


    body.append(
        "quantity",
        requestedQuantity
    );


    fetch(
        window.location.href,
        {
            method:"POST",

            headers:{
                "Content-Type":
                    "application/x-www-form-urlencoded"
            },

            body:
                body.toString()
        }
    )

    .then(response =>
        response.text()
    )

    .then(result => {

        const cleanResult =
            result.trim();


        /* =========================
           SUCCESS
        ========================= */

        if(cleanResult === "success"){

            const card =
                cards.find(
                    c => c.dataset.num == n
                );

            const name =
                card
                ? card.dataset.name
                : "الحذاء";


            showToast(
                "تمت إضافة " +
                name +
                " — لون: " +
                selectedColor +
                " — مقاس: " +
                selectedSize +
                " — الكمية: " +
                requestedQuantity +
                " 🛒"
            );

        }


        /* =========================
           LOGIN REQUIRED
        ========================= */

        else if(
            cleanResult === "login_required"
        ){

            showToast(
                "يجب تسجيل الدخول أولاً"
            );


            setTimeout(() => {

                window.location.href =
                    "login.php?redirect=shoes.php";

            }, 900);

        }


        /* =========================
           SIZE ERROR
        ========================= */

        else if(
            cleanResult === "size_error"
        ){

            showToast(
                "المقاس المختار غير متاح لهذا الحذاء"
            );

        }


        /* =========================
           COLOR ERROR
        ========================= */

        else if(
            cleanResult === "color_error"
        ){

            showToast(
                "اللون المختار غير متاح لهذا الحذاء"
            );

        }


        /* =========================
           QUANTITY ERROR
        ========================= */

        else if(cleanResult === "quantity_error"){

            showToast("الكمية المطلوبة غير صحيحة");

        }

        else if(cleanResult.startsWith("stock_error:")){

            showToast(
                "الكمية المطلوبة تتجاوز المتوفر. المتوفر: " +
                cleanResult.split(":")[1] +
                " قطعة"
            );

        }


        /* =========================
           DATABASE ERROR
        ========================= */

        else if(
            cleanResult === "db_error"
        ){

            showToast(
                "حدث خطأ في قاعدة البيانات"
            );

        }


        /* =========================
           OTHER ERROR
        ========================= */

        else{

            console.log("PHP RESPONSE:", cleanResult);

            showToast(
                "حدث خطأ أثناء إضافة المنتج"
            );

        }

    })

    .catch(error => {

        console.log(error);

        showToast(
            "تعذر الاتصال بالسلة"
        );

    });

}


/* =========================
   TOAST
========================= */

function showToast(message){

    const toast =
        document.getElementById("toast");

    const toastText =
        document.getElementById("toastText");


    toastText.textContent = message;


    toast.classList.add("show");


    clearTimeout(
        window.cartToastTimer
    );


    window.cartToastTimer =

        setTimeout(() => {

            toast.classList.remove("show");

        },3500);

}

</script>


</body>
</html>