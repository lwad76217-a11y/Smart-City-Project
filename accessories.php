<?php
session_start();

$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "citizen";

$roles = [
    "citizen" => "مواطن",
    "employee" => "موظف",
    "admin" => "مدير النظام"
];

$displayRole = $roles[$userRole] ?? $userRole;
$isLoggedIn = isset($_SESSION["user_id"]);

/* أسعار المنتجات */
$prices = [
    1=>85, 2=>120, 3=>95, 4=>150, 5=>110, 6=>75, 7=>130, 8=>100, 9=>145, 10=>90,
    11=>125, 12=>160, 13=>105, 14=>135, 15=>115, 16=>180, 17=>95, 18=>140, 19=>155, 20=>125,
    21=>100, 22=>170, 23=>145, 24=>115, 25=>190, 26=>135, 27=>110, 28=>165, 29=>150, 30=>200,
    31=>35, 32=>45, 33=>55, 34=>30, 35=>65, 36=>40, 37=>75, 38=>50, 39=>90, 40=>60,
    41=>45, 42=>80, 43=>55, 44=>70, 45=>95, 46=>40, 47=>85, 48=>65, 49=>50, 50=>110,
    51=>75, 52=>60, 53=>100, 54=>45, 55=>85, 56=>70, 57=>120, 58=>55, 59=>90, 60=>65,
    61=>80, 62=>55, 63=>95, 64=>70, 65=>120, 66=>60, 67=>100, 68=>75, 69=>110, 70=>65,
    71=>90, 72=>130, 73=>70, 74=>85, 75=>105, 76=>60, 77=>95, 78=>75, 79=>140, 80=>80,
    81=>100, 82=>65, 83=>115, 84=>90, 85=>125, 86=>70, 87=>95, 88=>110, 89=>85, 90=>135
];

/* بيانات المنتجات */
function productData($number) {

    if ($number <= 30) {
        return [
            "file" => "b" . $number . ".jpg",
            "category" => "bags",
            "label" => "👜 الشنط النسائية",
            "filter" => "women-bags"
        ];
    }

    if ($number <= 60) {
        $n = $number - 30;

        return [
            "file" => "x" . $n . ".jpg",
            "category" => "women-accessories",
            "label" => "💎 الإكسسوارات النسائية",
            "filter" => "women-accessories"
        ];
    }

    $n = $number - 60;

    return [
        "file" => "s" . $n . ".jpg",
        "category" => "men-accessories",
        "label" => "⌚ الإكسسوارات الرجالية",
        "filter" => "men-accessories"
    ];
}

/* الكمية المتوفرة لكل منتج */
function accessoriesStock($productNumber) {
    return 100 + (($productNumber * 13) % 401);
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
   إضافة المنتجات إلى السلة
   نظام التجزئة والجملة
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_to_cart"])) {

    if (!$isLoggedIn) {
        echo "login_required";
        exit;
    }

    $productNumber = intval($_POST["product_id"] ?? 0);
    $quantity = intval($_POST["quantity"] ?? 1);

    $productId = "accessories_" . $productNumber;

    if (
        $productNumber < 1 ||
        $productNumber > 90 ||
        !isset($prices[$productNumber]) ||
        $quantity < 1
    ) {
        echo "error";
        exit;
    }

    $available = accessoriesStock($productNumber);

    $product = productData($productNumber);

    $retailPrice = (float)$prices[$productNumber];
    $wholesalePrice = round($retailPrice * 0.70, 2);

    $productName = $product["label"] . " - منتج رقم " . $productNumber;
    $imagePath = "images/" . $product["file"];
    $category = "الإكسسوارات والشنط - " . $product["category"];
    $productType = "accessories";

    $size = "";
    $color = "";

    $userId = (int)$_SESSION["user_id"];

    /* البحث عن المنتج في السلة */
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
        $productId,
        $size,
        $color
    );

    $check->execute();

    $result = $check->get_result();
    $row = $result ? $result->fetch_assoc() : null;

    $oldQuantity = $row ? (int)$row["quantity"] : 0;

    /* حساب الكمية الإجمالية */
    $totalQuantity = $oldQuantity + $quantity;

    /* التحقق من الكمية المتوفرة */
    if ($totalQuantity > $available) {

        $remaining = max(0, $available - $oldQuantity);

        $check->close();

        echo "stock_error:" . $remaining;
        exit;
    }

    /* تحديد سعر القطعة */
    if ($totalQuantity >= 10) {
        $finalPrice = $wholesalePrice;
    } else {
        $finalPrice = $retailPrice;
    }

    /* إذا كان المنتج موجودًا في السلة */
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

        /* إذا كان المنتج جديدًا */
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
            $productId,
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

    /* تحديث سلة الجلسة */
    if (!isset($_SESSION["cart"]) || !is_array($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    $found = false;

    foreach ($_SESSION["cart"] as &$cartItem) {

        if (
            isset($cartItem["id"]) &&
            (string)$cartItem["id"] === $productId
        ) {

            $cartItem["quantity"] =
                intval($cartItem["quantity"] ?? 0) + $quantity;

            $cartItem["price"] = $finalPrice;

            $found = true;

            break;
        }
    }

    unset($cartItem);

    if (!$found) {

        $_SESSION["cart"][] = [
            "id" => $productId,
            "product_id" => $productId,
            "name" => $productName,
            "price" => $finalPrice,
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>الإكسسوارات والشنط | المدينة الذكية</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0}

body{
    font-family:"Cairo","Tahoma",Arial,sans-serif;
    background:#07111d;
    color:#fff;
    min-height:100vh;
}

/* ===== SIDEBAR ===== */
.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100vh;
    background:linear-gradient(180deg,#091a2a,#06111d);
    border-right:1px solid rgba(53,217,255,.16);
    padding:22px 14px;
    z-index:1000;
    overflow-y:auto;
}

.sidebar-logo{
    text-align:center;
    font-size:24px;
    font-weight:900;
    color:#35d9ff;
    margin-bottom:25px;
}

.sidebar-logo i{
    margin-right:7px;
}

.menu-title{
    color:#71879b;
    font-size:12px;
    margin:18px 12px 8px;
}

.menu-link{
    display:flex;
    align-items:center;
    gap:12px;
    color:#dce8f0;
    text-decoration:none;
    padding:12px 13px;
    border-radius:12px;
    margin-bottom:5px;
    transition:.25s;
    font-size:14px;
}

.menu-link i{
    width:21px;
    text-align:center;
    color:#8fa7b8;
}

.menu-link:hover,
.menu-link.active{
    background:rgba(53,217,255,.10);
    color:#35d9ff;
}

.menu-link:hover i,
.menu-link.active i{
    color:#35d9ff;
}

.menu-divider{
    height:1px;
    background:rgba(255,255,255,.08);
    margin:15px 5px;
}

.badge{
    margin-right:auto;
    min-width:22px;
    height:22px;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:50%;
    background:#35d9ff;
    color:#06111d;
    font-size:11px;
    font-weight:900;
}

/* ===== MAIN ===== */
.main{
    width:calc(100% - 250px);
    margin-left:250px;
    min-height:100vh;
}

/* ===== TOP ===== */
.topbar{
    height:72px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    padding:0 35px;
    background:rgba(5,15,26,.92);
    border-bottom:1px solid rgba(53,217,255,.12);
    position:sticky;
    top:0;
    z-index:900;
    backdrop-filter:blur(14px);
}

.top-title{
    font-size:20px;
    font-weight:800;
}

.top-title span{
    color:#35d9ff;
}

.user-box{
    display:flex;
    align-items:center;
    gap:10px;
    color:#d9e7ef;
}

.user-avatar{
    width:38px;
    height:38px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    background:rgba(53,217,255,.12);
    color:#35d9ff;
}

/* ===== HERO ===== */
.hero{
    min-height:280px;
    margin:28px 35px 0;
    border-radius:24px;
    overflow:hidden;
    position:relative;
    display:flex;
    align-items:center;
    padding:45px;
    background:
        linear-gradient(90deg,rgba(3,12,22,.94),rgba(3,12,22,.55),rgba(3,12,22,.78)),
        url("images/commercial.jpg") center/cover no-repeat;
    border:1px solid rgba(53,217,255,.16);
    box-shadow:0 20px 60px rgba(0,0,0,.35);
}

.hero-content{
    max-width:700px;
}

.hero h1{
    margin:0 0 10px;
    font-size:48px;
    line-height:1.2;
}

.hero h1 span{
    color:#35d9ff;
}

.hero-line{
    width:100px;
    height:4px;
    background:#35d9ff;
    border-radius:20px;
    margin-top:22px;
}

/* ===== TOOLBAR ===== */
.page{
    padding:32px 35px 70px;
}

.section-head{
    display:flex;
    justify-content:space-between;
    align-items:end;
    gap:20px;
    margin-bottom:20px;
}

.toolbar{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    margin-bottom:28px;
}

.search{
    flex:1;
    min-width:260px;
    position:relative;
}

.search input{
    width:100%;
    height:48px;
    border:1px solid rgba(53,217,255,.16);
    border-radius:14px;
    outline:none;
    background:#0b1a29;
    color:#fff;
    padding:0 48px 0 16px;
    font-size:14px;
}

.search i{
    position:absolute;
    right:17px;
    top:16px;
    color:#35d9ff;
}

.filter-btn{
    height:48px;
    border:1px solid rgba(53,217,255,.15);
    background:#0b1a29;
    color:#d9e7ef;
    border-radius:14px;
    padding:0 17px;
    cursor:pointer;
    transition:.25s;
    font-family:inherit;
}

.filter-btn:hover,
.filter-btn.active{
    background:#35d9ff;
    color:#06111d;
}

/* ===== PRODUCTS ===== */
.products-grid{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:22px;
}

.product-card{
    background:linear-gradient(180deg,#0d1d2d,#091624);
    border:1px solid rgba(255,255,255,.07);
    border-radius:18px;
    overflow:hidden;
    transition:.3s;
}

.product-card:hover{
    transform:translateY(-6px);
    border-color:rgba(53,217,255,.35);
    box-shadow:0 18px 40px rgba(0,0,0,.3);
}

.product-image{
    width:100%;
    height:270px;
    background:#f4f4f4;
    overflow:hidden;
    position:relative;
}

.product-image img{
    width:100%;
    height:100%;
    display:block;
    object-fit:cover;
    object-position:center;
}

.category-badge{
    position:absolute;
    top:12px;
    right:12px;
    background:rgba(5,15,26,.88);
    border:1px solid rgba(53,217,255,.25);
    color:#35d9ff;
    padding:7px 10px;
    border-radius:10px;
    font-size:11px;
    backdrop-filter:blur(8px);
}

.product-info{
    padding:15px;
}

.product-number{
    color:#748a99;
    font-size:12px;
    margin-bottom:7px;
}

.product-title{
    font-size:16px;
    font-weight:800;
    margin-bottom:12px;
}

.product-bottom{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
}

.price{
    color:#35d9ff;
    font-size:19px;
    font-weight:900;
}

.rating{
    color:#ffd45c;
    font-size:13px;
}

/* ===== CART BUTTON ===== */
.cart-btn{
    width:100%;
    min-height:48px;
    margin-top:14px;
    border:0;
    border-radius:13px;
    background:#35d9ff;
    color:#06111d;
    font-family:inherit;
    font-size:14px;
    font-weight:900;
    cursor:pointer;
    transition:.25s;
    display:flex;
    align-items:center;
    justify-content:center;
    gap:9px;
}

.cart-btn i{
    font-size:16px;
}

.cart-btn:hover{
    background:#8ceaff;
    transform:translateY(-2px);
    box-shadow:0 8px 20px rgba(53,217,255,.18);
}

/* ===== TOAST ===== */
.toast{
    position:fixed;
    right:25px;
    bottom:25px;
    z-index:3000;
    background:#0c2030;
    border:1px solid rgba(53,217,255,.4);
    color:#fff;
    padding:14px 18px;
    border-radius:13px;
    box-shadow:0 15px 40px rgba(0,0,0,.4);
    opacity:0;
    transform:translateY(15px);
    pointer-events:none;
    transition:.3s;
}

.toast.show{
    opacity:1;
    transform:translateY(0);
}

/* ===== الكمية وسعر الجملة ===== */
.wholesale-box{
    margin-top:12px;
    padding:12px;
    border:1px solid rgba(53,217,255,.2);
    border-radius:12px;
    background:#0b1a29;
}

.wholesale-toggle{
    width:100%;
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:#102536;
    color:#35d9ff;
    border:1px solid rgba(53,217,255,.2);
    border-radius:10px;
    padding:10px 12px;
    font-family:inherit;
    font-weight:800;
    cursor:pointer;
}

.wholesale-details{
    display:none;
    margin-top:12px;
}

.wholesale-details.open{
    display:block;
}

.wholesale-details label{
    display:block;
    font-size:12px;
    color:#d9e7ef;
    margin:9px 0 5px;
}

.wholesale-details input{
    width:100%;
    height:38px;
    background:#06111d;
    color:#fff;
    border:1px solid rgba(53,217,255,.25);
    border-radius:8px;
    padding:7px 10px;
    font-family:inherit;
}

.wholesale-line{
    display:flex;
    justify-content:space-between;
    gap:8px;
    margin-top:9px;
    font-size:12px;
}

.wholesale-line strong{
    color:#35d9ff;
}

.wholesale-total{
    font-size:14px;
    font-weight:900;
    color:#35d9ff;
    margin-top:8px;
}

.stock-note{
    font-size:11px;
    color:#9db3c3;
    margin-top:8px;
}

/* ===== RESPONSIVE ===== */
@media(max-width:1250px){

    .products-grid{
        grid-template-columns:repeat(3,minmax(0,1fr));
    }
}

@media(max-width:950px){

    .sidebar{
        width:210px;
    }

    .main{
        width:calc(100% - 210px);
        margin-left:210px;
    }

    .products-grid{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }

    .hero h1{
        font-size:40px;
    }
}

@media(max-width:700px){

    .sidebar{
        position:relative;
        width:100%;
        height:auto;
        border-right:0;
        border-bottom:1px solid rgba(53,217,255,.16);
    }

    .main{
        width:100%;
        margin-left:0;
    }

    .topbar{
        padding:0 18px;
    }

    .hero{
        margin:18px;
        padding:30px;
    }

    .page{
        padding:20px 18px 50px;
    }

    .products-grid{
        grid-template-columns:1fr;
    }

    .product-image{
        height:300px;
    }
}

/* تثبيت القائمة الجانبية على اليمين */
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

</style>
</head>
<body>

<aside class="sidebar">

    <div class="sidebar-logo">
        <i class="fa-solid fa-city"></i>
        SMART CITY
    </div>

    <div class="menu-title">القائمة الرئيسية</div>

    <a class="menu-link" href="index.php">
        <i class="fa-solid fa-house"></i>
        <span>الرئيسية</span>
    </a>

    <a class="menu-link" href="residential.php">
        <i class="fa-solid fa-building"></i>
        <span>المنطقة السكنية</span>
    </a>

    <a class="menu-link" href="healthcare.php">
        <i class="fa-solid fa-hospital"></i>
        <span>المنطقة الصحية</span>
    </a>

    <a class="menu-link" href="education.php">
        <i class="fa-solid fa-school"></i>
        <span>منطقة التعليم</span>
    </a>

    <a class="menu-link" href="transportation.php">
        <i class="fa-solid fa-car"></i>
        <span>النقل والمرور</span>
    </a>

    <a class="menu-link active" href="commercial.php">
        <i class="fa-solid fa-store"></i>
        <span>المنطقة التجارية</span>
    </a>

    <a class="menu-link" href="environmental.php">
        <i class="fa-solid fa-leaf"></i>
        <span>المنطقة البيئية</span>
    </a>

    <a class="menu-link" href="emergency.php">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>الأمن والطوارئ</span>
    </a>

    <a class="menu-link" href="city-center.php">
        <i class="fa-solid fa-city"></i>
        <span>مركز المدينة</span>
    </a>

    <div class="menu-divider"></div>

    <a class="menu-link" href="map.php">
        <i class="fa-solid fa-map-location-dot"></i>
        <span>خريطة المدينة</span>
    </a>

    <a class="menu-link" href="notifications.php">
        <i class="fa-solid fa-bell"></i>
        <span>الإشعارات</span>
        <span class="badge">3</span>
    </a>

    <a class="menu-link" href="profile.php">
        <i class="fa-solid fa-user"></i>
        <span>الملف الشخصي</span>
    </a>

    <a class="menu-link" href="settings.php">
        <i class="fa-solid fa-gear"></i>
        <span>الإعدادات</span>
    </a>

    <?php if($isLoggedIn): ?>

        <a class="menu-link" href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>تسجيل الخروج</span>
        </a>

    <?php else: ?>

        <a class="menu-link" href="login.php">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>تسجيل الدخول</span>
        </a>

    <?php endif; ?>

</aside>


<main class="main">

    <div class="topbar">

        <div class="top-title">
            المنطقة التجارية <span>/ الإكسسوارات والشنط</span>
        </div>

        <div class="user-box">

            <div>
                <strong><?php echo htmlspecialchars($userName); ?></strong><br>
                <small><?php echo htmlspecialchars($displayRole); ?></small>
            </div>

            <div class="user-avatar">
                <i class="fa-solid fa-user"></i>
            </div>

        </div>

    </div>


    <section class="hero">

        <div class="hero-content">

            <h1>
                الإكسسوارات <span>والشنط</span>
            </h1>

            <div class="hero-line"></div>

        </div>

    </section>


    <section class="page">

        <div class="section-head"></div>

        <div class="toolbar">

            <div class="search">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="searchInput"
                    placeholder="ابحثي برقم الصورة ..."
                >

            </div>

            <button class="filter-btn active" data-filter="all">
                الكل
            </button>

            <button class="filter-btn" data-filter="women-bags">
                👜 الشنط النسائية
            </button>

            <button class="filter-btn" data-filter="women-accessories">
                💎 الإكسسوارات النسائية
            </button>

            <button class="filter-btn" data-filter="men-accessories">
                ⌚ الإكسسوارات الرجالية
            </button>

        </div>
                <div class="products-grid" id="productsGrid">

            <?php
            for($n = 1; $n <= 90; $n++):

                $product = productData($n);
                $price = (float)$prices[$n];
                $wholesalePrice = round($price * 0.70, 2);

                $rating = number_format(4.3 + (($n % 7) * 0.1), 1);

                $productName = $product["label"] . " - منتج رقم " . $n;
                $stock = accessoriesStock($n);
            ?>

            <article
                class="product-card"
                data-filter="<?php echo htmlspecialchars($product['filter']); ?>"
                data-search="<?php echo strtolower(htmlspecialchars($product['file'])); ?>"
            >

                <div class="product-image">

                    <img
                        src="images/<?php echo htmlspecialchars($product['file']); ?>"
                        alt="<?php echo htmlspecialchars($product['label']); ?>"
                    >

                    <div class="category-badge">
                        <?php echo $product['label']; ?>
                    </div>

                </div>


                <div class="product-info">

                    <div class="product-number">
                        المنتج رقم <?php echo $n; ?>
                    </div>

                    <div class="product-title">
                        <?php echo $product['label']; ?>
                    </div>


                    <div class="product-bottom">

                        <div class="price">
                            <?php echo number_format($price, 2); ?> ₪
                        </div>

                        <div class="rating">
                            ★ <?php echo $rating; ?>
                        </div>

                    </div>


                    <div class="wholesale-box">

                        <button
                            type="button"
                            class="wholesale-toggle"
                            onclick="toggleWholesale(this)"
                        >

                            <span>
                                <i class="fa-solid fa-boxes-stacked"></i>
                                الكمية وسعر الجملة
                            </span>

                            <i class="fa-solid fa-chevron-down"></i>

                        </button>


                        <div class="wholesale-details">

                            <label for="qty-<?php echo $n; ?>">
                                الكمية المطلوبة
                            </label>


                            <input
                                id="qty-<?php echo $n; ?>"
                                class="wholesale-qty"
                                type="number"
                                min="1"
                                max="<?php echo $stock; ?>"
                                value="1"
                                data-retail="<?php echo $price; ?>"
                                data-wholesale="<?php echo $wholesalePrice; ?>"
                                data-stock="<?php echo $stock; ?>"
                                oninput="updateWholesale(this)"
                            >


                            <div class="wholesale-line">

                                <span>سعر القطعة</span>

                                <strong class="unit-price">
                                    <?php echo number_format($price, 2); ?> ₪
                                </strong>

                            </div>


                            <div class="wholesale-total">

                                إجمالي السعر:

                                <span class="total-value">
                                    <?php echo number_format($price, 2); ?>
                                </span>

                                ₪

                            </div>


                            <div class="stock-note">
                                الكمية المتوفرة: <?php echo $stock; ?> قطعة
                            </div>


                            <div class="stock-note">
                                سعر الجملة يبدأ عند شراء 10 قطع أو أكثر.
                            </div>

                        </div>

                    </div>


                    <button
                        class="cart-btn"
                        onclick='addToCart(
                            <?php echo $n; ?>,
                            <?php echo json_encode($productName, JSON_UNESCAPED_UNICODE); ?>,
                            document.getElementById("qty-<?php echo $n; ?>").value
                        )'
                    >

                        <i class="fa-solid fa-cart-plus"></i>

                        إضافة إلى السلة

                    </button>

                </div>

            </article>

            <?php endfor; ?>

        </div>

    </section>

</main>


<div class="toast" id="toast">

    <i class="fa-solid fa-circle-check" style="color:#35d9ff"></i>

    تمت إضافة المنتج إلى السلة

</div>
<script>

/* =========================
   البحث والتصفية
========================= */

const filterButtons = document.querySelectorAll(".filter-btn");
const cards = document.querySelectorAll(".product-card");
const searchInput = document.getElementById("searchInput");

let currentFilter = "all";

function updateProducts() {

    const search = searchInput.value.trim().toLowerCase();

    cards.forEach(card => {

        const matchesFilter =
            currentFilter === "all" ||
            card.dataset.filter === currentFilter;

        const matchesSearch =
            !search ||
            card.dataset.search.includes(search);

        card.style.display =
            matchesFilter && matchesSearch ? "" : "none";

    });
}

filterButtons.forEach(button => {

    button.addEventListener("click", () => {

        filterButtons.forEach(btn =>
            btn.classList.remove("active")
        );

        button.classList.add("active");

        currentFilter = button.dataset.filter;

        updateProducts();

    });

});

searchInput.addEventListener("input", updateProducts);


/* =========================
   فتح وإغلاق تفاصيل الكمية
========================= */

function toggleWholesale(button) {

    const details = button.nextElementSibling;

    details.classList.toggle("open");

}


/* =========================
   حساب السعر حسب الكمية
========================= */

function updateWholesale(input) {

    const retailPrice = parseFloat(input.dataset.retail) || 0;

    const wholesalePrice = parseFloat(input.dataset.wholesale) || 0;

    const stock = parseInt(input.dataset.stock, 10) || 1;

    let quantity = parseInt(input.value, 10) || 1;

    quantity = Math.max(1, Math.min(quantity, stock));

    input.value = quantity;

    /* تحديد سعر القطعة */
    let unitPrice;

    if (quantity >= 10) {

        unitPrice = wholesalePrice;

    } else {

        unitPrice = retailPrice;

    }

    /* حساب الإجمالي */
    const total = unitPrice * quantity;

    const details = input.closest(".wholesale-details");

    details.querySelector(".unit-price").textContent =
        unitPrice.toFixed(2) + " ₪";

    details.querySelector(".total-value").textContent =
        total.toFixed(2);

    /* تحديث وصف السعر */
    const totalLabel = details.querySelector(".wholesale-total");

    if (quantity >= 10) {

        totalLabel.firstChild.textContent = "إجمالي سعر الجملة: ";

    } else {

        totalLabel.firstChild.textContent = "إجمالي سعر التجزئة: ";

    }

}


/* =========================
   رسائل التنبيه
========================= */

function showToast(message, success = true) {

    const toast = document.getElementById("toast");

    toast.innerHTML =
        (success
            ? '<i class="fa-solid fa-circle-check" style="color:#35d9ff"></i> '
            : '<i class="fa-solid fa-circle-xmark" style="color:#ff5c5c"></i> '
        ) + message;

    toast.classList.add("show");

    setTimeout(() => {

        toast.classList.remove("show");

    }, 2500);

}


/* =========================
   إضافة المنتج إلى السلة
========================= */

function addToCart(productId, productName, quantity) {

    const input = document.getElementById("qty-" + productId);

    const stock = parseInt(input.dataset.stock, 10) || 1;

    quantity = parseInt(quantity, 10) || 1;

    if (quantity < 1 || quantity > stock) {

        showToast("الكمية المطلوبة غير صحيحة", false);

        return;

    }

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

        if (result === "login_required") {

            showToast("يرجى تسجيل الدخول أولًا", false);

        }

        else if (result.startsWith("stock_error:")) {

            const available = result.split(":")[1] || "0";

            showToast(
                "الكمية المطلوبة أكبر من المتوفر. المتاح: " +
                available +
                " قطعة",
                false
            );

        }

        else if (result === "success") {

            showToast(
                "تمت إضافة " + productName + " إلى السلة بنجاح"
            );

        }

        else {

            showToast("حدث خطأ، لم تتم إضافة المنتج", false);

        }

    })

    .catch(error => {

        console.error(error);

        showToast("تعذر الاتصال بالسلة", false);

    });

}

</script>

</body>
</html>