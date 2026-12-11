<?php
session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");
if ($conn->connect_error) die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

$userId = $_SESSION["user_id"] ?? null;
$userName = $_SESSION["user_name"] ?? "زائر";
$userRole = $_SESSION["user_role"] ?? "citizen";
$roles = ["citizen"=>"مواطن","employee"=>"موظف","admin"=>"مدير النظام"];
$displayRole = $roles[$userRole] ?? $userRole;
$isLoggedIn = !empty($userId);

$names = [
1=>'ترانشكوت أبيض',2=>'ترانشكوت احمر',3=>'ترانشكوت خريفي',4=>'جاكيت شتوي سكني',
5=>'ترانشكوت خريفي جلد',6=>'كابوي ازرق',7=>'كابوي اسود',8=>'بيجاما رياضية',
9=>'بيجاما قطن',10=>'طقم بلوزه وبنطلون',11=>'فستان حرير',12=>'فستان طويل',
13=>'فستان قصير',14=>'فستان خريفي طويل',15=>'فستان صيفي',16=>'شال',
17=>'شال خفيف',18=>'لفحه',19=>'شال قصير',20=>'شال كتف مريح',
21=>'طقم بلوزه وبنطلون',22=>'تريننج',23=>'طقم كامل',24=>'لبس صيفي مريح',
25=>'طقم تنوره وبلوزه',26=>'طقم تنوره وبلوزه 2',27=>'بلوزه شتوي',
28=>'فستان خريفي1',29=>'ترانش شتوي',30=>'ترينتريننج 2',
31=>'لبسه رجالي 1',32=>'لبسه رجالي 2',33=>'لبسه رجالي 3',34=>'قميص رجالي',
35=>'لبسه رجالي 4',36=>'لبسه رجالي 5',37=>'قميص رجالي معرق',38=>'لبسه رجالي 6',
39=>'جاكيت رجالي شتوي',40=>'هودي رجالي مري',41=>'جاكيت رجاليه',42=>'ستره رجاليه 1',
43=>'ستره رجاليه 2',44=>'ستره رجاليه 3',45=>'ستره رجاليه 4',
46=>'بيجاما رياضيه رجاليه',47=>'بدلة رجالية رياضيه',48=>'بيجاما رجالي',
49=>'بيجاما رجاليه',50=>'سترة رجالية أنيقة',51=>'طاقيه 1',52=>'طاقيه2',
53=>'طاقيه3',54=>'طاقيه4',55=>'طاقيه 5',56=>'سبك 1',57=>'سبك 2',
58=>'سبك 3',59=>'بدلة عاريس 1',60=>'بدلة عريس 2',
61=>'طقم أطفال',62=>'بيجاما اطفال1',63=>'بيجاما اطفال2',64=>'طقم بناتي',
65=>'طقم اطفال3',66=>'طقم اطفال 4',67=>'بدلة اطفال',68=>'طقم بناتي',
69=>'فستان بناتي 1',70=>'فستان بناتي2',71=>'فستان بناتي3',72=>'فستان بناتي 4',
73=>'فستان بناتي 5',74=>'فستان بناتي 6',75=>'فستان بناتي 7',76=>'فستان بناتي 8',
77=>'لبسه بناتي وولادي',78=>'فستان بناتي 9',79=>'طقم بناتي',80=>'فستان بناتي 10',
81=>'لبسه ولادي 1',82=>'لبسه ولادي 2',83=>'لبسه ولادي 3',84=>'لبسه ولادي 4',
85=>'لبسه ولادي 5',86=>'لبسي ولادي 6',87=>'بيجاما ولادي',88=>'لبسه ولادي 7',
89=>'لبسه ولادي 8',90=>'بيجاما رياضيه ولادي'];

$womenSizes=['38','40','42','44','46','48','50'];
$menSizes=['38','40','42','44','46','48','50'];
$kidsSizes=['2–3 سنوات','4–5 سنوات','6–7 سنوات','8–10 سنوات','10–12 سنة'];

$allColors=[
['name'=>'أبيض','code'=>'#ffffff'],['name'=>'أسود','code'=>'#111111'],
['name'=>'أحمر','code'=>'#e53935'],['name'=>'أزرق','code'=>'#1976d2'],
['name'=>'رمادي','code'=>'#808080'],['name'=>'بيج','code'=>'#d8c3a5'],
['name'=>'بني','code'=>'#795548'],['name'=>'وردي','code'=>'#e91e63'],
['name'=>'أخضر','code'=>'#43a047'],['name'=>'كحلي','code'=>'#172554']];

// أسعار الجملة والكميات المعروضة تجريبية ومحددة داخل هذا الملف فقط.
function retailPriceFor($n){ return 48 + (($n * 7) % 153); }
function wholesalePriceFor($n){ return round(retailPriceFor($n) * 0.70, 2); }

function stockFor($n, $size, $color){
    // كمية تجريبية ثابتة لنفس المنتج واللون والمقاس، دون تعديل قاعدة البيانات.
    global $womenSizes, $menSizes, $kidsSizes, $allColors;
    $cat = $n <= 30 ? "women" : ($n <= 60 ? "men" : "kids");
    $sizes = $cat === "women" ? $womenSizes : ($cat === "men" ? $menSizes : $kidsSizes);
    $sizeIndex = array_search($size, $sizes, true);
    $colorIndex = array_search($color, array_column($allColors, "name"), true);
    if ($sizeIndex === false || $colorIndex === false) return 0;
    return 1000 + (($n * 137 + $sizeIndex * 71 + $colorIndex * 113) % 4001);
}

if($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["add_to_cart"])){
    if(!$isLoggedIn){echo "login_required";exit;}

    $n=(int)($_POST["product_id"]??0);
    $size=trim((string)($_POST["size"]??""));
    $color=trim((string)($_POST["color"]??""));
    $quantity=filter_var($_POST["quantity"]??1, FILTER_VALIDATE_INT);

    if($n<1||$n>90){echo "error";exit;}
    if($quantity===false||$quantity<1||$quantity>5000){echo "quantity_error";exit;}

    $cat=$n<=30?"women":($n<=60?"men":"kids");
    $sizes=$cat==="women"?$womenSizes:($cat==="men"?$menSizes:$kidsSizes);

    if($size===""||!in_array($size,$sizes,true)){echo "size_error";exit;}
    if($color===""||!in_array($color,array_column($allColors,"name"),true)){echo "color_error";exit;}

    $stock=stockFor($n,$size,$color);
    if($quantity>$stock){echo "stock_error:".$stock;exit;}

    $retailPrice=retailPriceFor($n);
    $wholesalePrice=wholesalePriceFor($n);

    // سعر الجملة يبدأ من 10 قطع.
    $price=$quantity>=10?$wholesalePrice:$retailPrice;

    $productId="clothing_".$n;
    $image="images/".$n.".jpg";
    $safeSize=preg_replace('/[^0-9A-Za-zآ-ي–\-]/u','_',$size);
    $safeColor=preg_replace('/[^0-9A-Za-zآ-ي–\-]/u','_',$color);
    $cartId=$productId."_size_".$safeSize."_color_".$safeColor;

    if(!isset($_SESSION["cart"])||!is_array($_SESSION["cart"])) $_SESSION["cart"]=[];

    $found=false;

    foreach($_SESSION["cart"] as &$item){
        if(isset($item["id"])&&(string)$item["id"]===$cartId){
            $newQuantity=(int)($item["quantity"]??1)+$quantity;

            if($newQuantity>$stock){unset($item);echo "stock_error:".$stock;exit;}

            $item["quantity"]=$newQuantity;
            $item["price"]=$newQuantity>=10?wholesalePriceFor($n):retailPriceFor($n);

            $found=true;
            break;
        }
    }

    unset($item);

    if(!$found) $_SESSION["cart"][]=[
        "id"=>$cartId,
        "product_id"=>$productId,
        "name"=>$names[$n],
        "price"=>$price,
        "image"=>$image,
        "category"=>"الملابس",
        "type"=>$cat,
        "size"=>$size,
        "color"=>$color,
        "quantity"=>$quantity
    ];

    $check=$conn->prepare("SELECT id,quantity FROM cart WHERE user_id=? AND product_id=? AND size=? AND color=? LIMIT 1");
    if(!$check){echo "database_error";exit;}

    $check->bind_param("isss",$userId,$productId,$size,$color);
    $check->execute();
    $res=$check->get_result();

    if($row=$res->fetch_assoc()){
        $q=(int)$row["quantity"]+$quantity;

        if($q>$stock){$check->close();echo "stock_error:".$stock;exit;}

        $price=$q>=10?wholesalePriceFor($n):retailPriceFor($n);

        $up=$conn->prepare("UPDATE cart SET quantity=?,price=?,updated_at=CURRENT_TIMESTAMP WHERE id=?");
        if(!$up){$check->close();echo "database_error";exit;}

        $up->bind_param("idi",$q,$price,$row["id"]);
        $up->execute();
        $up->close();

    }else{
        $category="الملابس";

        $in=$conn->prepare("INSERT INTO cart(user_id,product_id,product_name,price,image,category,product_type,size,color,quantity) VALUES(?,?,?,?,?,?,?,?,?,?)");
        if(!$in){$check->close();echo "database_error";exit;}

        $in->bind_param("issdsssssi",$userId,$productId,$names[$n],$price,$image,$category,$cat,$size,$color,$quantity);
        $in->execute();
        $in->close();
    }

    $check->close();
    echo "success";
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>الملابس | المدينة الذكية</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
*{box-sizing:border-box}html{overflow-x:hidden}body{margin:0;min-height:100vh;background:#07111d;color:#fff;font-family:"Segoe UI",Tahoma,Arial,sans-serif;overflow-x:hidden}
.sidebar{position:fixed;top:0;left:0;width:250px;height:100vh;background:linear-gradient(180deg,#071521,#091c2b);border-right:1px solid rgba(53,217,255,.12);padding:24px 14px;z-index:1000;overflow-y:auto}
.sidebar-logo{display:flex;align-items:center;gap:10px;padding:5px 10px 25px}.sidebar-logo i{font-size:28px;color:#35d9ff}.sidebar-logo strong{font-size:19px}.sidebar-logo span{display:block;color:#35d9ff;font-size:10px}
.sidebar-menu{display:flex;flex-direction:column;gap:5px}.sidebar-menu a{display:flex;align-items:center;gap:12px;min-height:44px;padding:10px 13px;border-radius:12px;color:#9eb2c1;text-decoration:none;font-size:14px;transition:.25s}.sidebar-menu a i{width:22px;text-align:center}.sidebar-menu a:hover,.sidebar-menu a.active{background:rgba(53,217,255,.1);color:#35d9ff}.sidebar-divider{height:1px;background:rgba(255,255,255,.07);margin:12px 6px}.notification-badge{margin-right:auto;min-width:20px;height:20px;padding:0 6px;display:flex;align-items:center;justify-content:center;border-radius:20px;background:#35d9ff;color:#03121c;font-size:11px;font-weight:800}.sidebar-footer{margin-top:25px;padding:18px 10px 5px;border-top:1px solid rgba(255,255,255,.07);text-align:center}.sidebar-footer p{margin:0 0 7px;color:#8fa4b3;font-size:12px}.sidebar-footer span{color:#526b7c;font-size:9px}
.main{width:calc(100% - 250px);min-height:100vh;margin-left:250px}.page{width:100%;max-width:1700px;margin:auto;padding:28px 42px 70px}.top{display:flex;justify-content:space-between;align-items:center;gap:20px;margin-bottom:22px}.back{color:#9eb2c1;text-decoration:none;font-size:14px}.back:hover{color:#35d9ff}.user{display:flex;gap:10px;align-items:center;padding:9px 14px;background:#0c1b29;border:1px solid rgba(255,255,255,.08);border-radius:14px}.user i{color:#35d9ff;font-size:20px}.user small{display:block;color:#8399aa}
.hero{min-height:250px;border-radius:27px;padding:48px 55px;margin-bottom:30px;display:flex;align-items:center;background:linear-gradient(90deg,rgba(3,12,22,.96),rgba(3,12,22,.68),rgba(3,12,22,.25)),url("images/commercial.jpg") center/cover;border:1px solid rgba(53,217,255,.2);box-shadow:0 20px 55px #0005}.hero h1{font-size:50px;margin:8px 0}
.toolbar{display:flex;gap:15px;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:28px}.search{position:relative;flex:1 1 360px;min-width:260px}.search i{position:absolute;right:17px;top:50%;transform:translateY(-50%);color:#35d9ff}.search input{width:100%;height:52px;border-radius:15px;border:1px solid rgba(53,217,255,.18);background:#0c1b29;color:#fff;padding:0 48px 0 15px;outline:0;font-size:15px}.filters{display:flex;gap:8px;flex-wrap:wrap}.filter{height:46px;padding:0 17px;border-radius:13px;border:1px solid rgba(53,217,255,.18);background:#0c1b29;color:#b9c8d4;font-weight:700;cursor:pointer}.filter.active,.filter:hover{background:#35d9ff;color:#03121c}
.heading{display:flex;justify-content:space-between;align-items:center;margin:10px 0 18px}.heading h2{margin:0;font-size:27px}.count{color:#8198a9}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px}
.card{background:linear-gradient(145deg,#112235,#081522);border:1px solid rgba(255,255,255,.07);border-radius:21px;overflow:hidden;transition:.25s}.card:hover{transform:translateY(-5px);border-color:rgba(53,217,255,.32)}.pic{width:100%;aspect-ratio:600/760;background:#101c28;position:relative;overflow:hidden}.pic img{width:100%;height:100%;display:block;object-fit:contain;background:#101c28}.pic span{position:absolute;top:12px;right:12px;background:#04111ddd;padding:7px 10px;border-radius:10px;font-size:11px;border:1px solid #35d9ff44}.info{padding:15px}.product-name{font-size:18px;font-weight:800;line-height:1.5;margin-bottom:10px}
.options-box{margin-top:8px;border:1px solid rgba(53,217,255,.16);border-radius:13px;background:rgba(4,17,29,.45);overflow:hidden}.options-toggle{width:100%;min-height:45px;border:0;background:rgba(53,217,255,.06);color:#dce8f0;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;cursor:pointer;font-family:inherit;font-size:13px;font-weight:800}.options-toggle:hover{background:rgba(53,217,255,.12);color:#35d9ff}.options-toggle-left{display:flex;align-items:center;gap:8px}.options-toggle-left i,.toggle-arrow{color:#35d9ff}.toggle-arrow{transition:.25s}.options-box.open .toggle-arrow{transform:rotate(180deg)}.options-content{display:none;padding:12px;border-top:1px solid rgba(53,217,255,.1)}.options-box.open .options-content{display:block}
.option-title{color:#dce8f0;font-size:12px;font-weight:800;margin-bottom:8px;display:flex;align-items:center;gap:5px}.option-title i{color:#35d9ff}.color-options{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}.color-option{border:1px solid rgba(255,255,255,.14);background:#0b1926;color:#cbd8e1;border-radius:8px;padding:4px 7px;min-height:34px;cursor:pointer;display:flex;align-items:center;gap:5px;font-family:inherit;font-size:10px;font-weight:700}.color-option:hover,.color-option.selected{border-color:#35d9ff;color:#35d9ff}.color-option.selected{background:rgba(53,217,255,.13);box-shadow:0 0 10px rgba(53,217,255,.14)}.color-circle{width:16px;height:16px;border-radius:50%;display:inline-block;border:2px solid rgba(255,255,255,.55);box-shadow:0 1px 4px #0008}.color-name{white-space:nowrap}
.size-options{display:flex;flex-wrap:wrap;gap:6px}.size-option{min-width:40px;min-height:34px;padding:5px 8px;border-radius:8px;border:1px solid rgba(53,217,255,.25);background:#0b1926;color:#c5d4df;font-size:11px;font-weight:700;cursor:pointer;font-family:inherit}.size-option:hover{border-color:#35d9ff;color:#35d9ff}.size-option.selected{background:#35d9ff;border-color:#35d9ff;color:#03121c}.selection-summary{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;font-size:10px;color:#8198a9}.selection-summary span{background:rgba(255,255,255,.04);border-radius:7px;padding:4px 7px}.selection-summary strong{color:#35d9ff}
.price-row{display:flex;justify-content:space-between;align-items:center;margin:14px 0 13px}.price-row b{font-size:20px}.price-row em{font-style:normal;color:#ffd45c;direction:ltr}.info button.add-btn{width:100%;height:44px;border:0;border-radius:12px;background:linear-gradient(135deg,#35d9ff,#159fc7);color:#03121b;font-weight:800;cursor:pointer}.info button.add-btn:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(53,217,255,.18)}
.stock-box{margin-top:12px;padding:10px;border:1px solid rgba(53,217,255,.16);border-radius:10px;background:rgba(53,217,255,.04)}
.stock-line{display:flex;justify-content:space-between;gap:8px;margin:6px 0;font-size:12px;color:#a9bdca}.stock-line strong{color:#35d9ff}
.quantity-label{display:block;font-size:12px;font-weight:800;margin:10px 0 6px;color:#dce8f0}
.quantity-input{width:100%;height:40px;background:#071521;color:#fff;border:1px solid rgba(53,217,255,.28);border-radius:9px;padding:0 10px;font-size:15px;outline:0}
.quantity-input:focus{border-color:#35d9ff}.total-line{display:flex;justify-content:space-between;align-items:center;margin-top:10px;font-size:13px;color:#dce8f0}.total-line strong{color:#ffd45c;font-size:17px}
.toast{position:fixed;top:25px;right:25px;z-index:2000;background:#081c2b;border:1px solid #35d9ff66;border-radius:15px;padding:15px 18px;min-width:280px;transform:translateX(130%);opacity:0;transition:.3s;display:flex;gap:10px;align-items:center}.toast.show{transform:translateX(0);opacity:1}.toast i{color:#35d9ff}.none{display:none;grid-column:1/-1;text-align:center;padding:60px;color:#8fa4b3}
@media(max-width:1450px){.page{padding-left:32px;padding-right:32px}.grid{gap:18px}}@media(max-width:1200px){.grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:900px){.page{padding:22px 20px 55px}.toolbar{align-items:stretch}.search{flex-basis:100%}.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.hero{min-height:210px;padding:38px 35px}.hero h1{font-size:42px}}@media(max-width:700px){.sidebar{position:relative;width:100%;height:auto;border-right:0;border-bottom:1px solid rgba(53,217,255,.12)}.sidebar-menu{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.sidebar-divider{grid-column:1/-1}.main{width:100%;margin-left:0}}@media(max-width:620px){.sidebar-menu{grid-template-columns:1fr}.page{padding:18px 14px 45px}.top{flex-direction:column;align-items:stretch}.hero{min-height:190px;padding:30px 24px}.hero h1{font-size:34px}.grid{grid-template-columns:1fr}.filter{flex:1 1 auto}.toast{left:14px;right:14px;min-width:0}}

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
</style>
</head>
<body>
    <aside class="sidebar">
<div class="sidebar-logo"><i class="fa-solid fa-city"></i><div><strong>المدينة الذكية</strong><span>SMART CITY</span></div></div>
<nav class="sidebar-menu">
<a href="index.php"><i class="fa-solid fa-house"></i><span>الرئيسية</span></a>
<a href="residential.php"><i class="fa-solid fa-building"></i><span>المنطقة السكنية</span></a>
<a href="healthcare.php"><i class="fa-solid fa-hospital"></i><span>المنطقة الصحية</span></a>
<a href="education.php"><i class="fa-solid fa-school"></i><span>منطقة التعليم</span></a>
<a href="transportation.php"><i class="fa-solid fa-car"></i><span>النقل والمرور</span></a>
<a href="commercial.php" class="active"><i class="fa-solid fa-store"></i><span>المنطقة التجارية</span></a>
<a href="environmental.php"><i class="fa-solid fa-leaf"></i><span>المنطقة البيئية</span></a>
<a href="emergency.php"><i class="fa-solid fa-triangle-exclamation"></i><span>الأمن والطوارئ</span></a>
<a href="city-center.php"><i class="fa-solid fa-city"></i><span>مركز المدينة</span></a>
<div class="sidebar-divider"></div>
<a href="map.php"><i class="fa-solid fa-map-location-dot"></i><span>خريطة المدينة</span></a>
<a href="notifications.php"><i class="fa-solid fa-bell"></i><span>الإشعارات</span><span class="notification-badge">3</span></a>
<a href="profile.php"><i class="fa-solid fa-user"></i><span>الملف الشخصي</span></a>
<a href="settings.php"><i class="fa-solid fa-gear"></i><span>الإعدادات</span></a>
<?php if($isLoggedIn): ?><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>تسجيل الخروج</span></a><?php endif; ?>
</nav>
<div class="sidebar-footer"><p>"مدينتنا ... مستقبل أفضل"</p><span>Our City .. A Smarter Tomorrow</span></div>
</aside>

<main class="main"><div class="page">
<div class="top">
<a class="back" href="commercial.php"><i class="fa-solid fa-arrow-right"></i> العودة للمنطقة التجارية</a>
<div class="user"><i class="fa-solid fa-circle-user"></i><div><strong><?=htmlspecialchars($userName)?></strong><small><?=htmlspecialchars($displayRole)?></small></div></div>
</div>

<section class="hero"><div><h1>الملابس</h1></div></section>

<div class="toolbar">
<div class="search"><i class="fa-solid fa-magnifying-glass"></i><input id="search" placeholder="ابحث برقم الصورة أو اسم المنتج..."></div>
<div class="filters"><button class="filter active" data-filter="all">الكل</button><button class="filter" data-filter="women">👗 نساء</button><button class="filter" data-filter="men">👔 رجال</button><button class="filter" data-filter="kids">🧒 أطفال</button></div>
</div>

<div class="heading"><h2>مجموعة الملابس</h2><div class="count" id="count">90 منتج</div></div>
<div class="grid" id="grid">

<?php for($n=1;$n<=90;$n++):
$cat=$n<=30?'women':($n<=60?'men':'kids');
$label=$cat==='women'?'👗 الملابس النسائية':($cat==='men'?'👔 الملابس الرجالية':'🧒 ملابس الأطفال');
$price=48+(($n*7)%153);$rating=4+($n%10)/10;$colorCount=4+($n%5);
$productColors=array_slice($allColors,0,$colorCount);
$sizes=$cat==='women'?$womenSizes:($cat==='men'?$menSizes:$kidsSizes);
?>
<article class="card" data-cat="<?=$cat?>" data-num="<?=$n?>" data-name="<?=htmlspecialchars($names[$n])?>">
<div class="pic"><img src="images/<?=$n?>.jpg" alt="<?=htmlspecialchars($names[$n])?>" loading="lazy"><span><?=$label?></span></div>
<div class="info">
<div class="product-name"><?=htmlspecialchars($names[$n])?></div>
<div class="options-box" id="options-box-<?=$n?>">
<button type="button" class="options-toggle" onclick="toggleOptions(<?=$n?>)"><span class="options-toggle-left"><i class="fa-solid fa-sliders"></i><span>اللون والمقاس والكمية</span></span><i class="fa-solid fa-chevron-down toggle-arrow"></i></button>
<div class="options-content">
<div class="option-title"><i class="fa-solid fa-palette"></i> اختاري اللون:</div>
<div class="color-options">
<?php foreach($productColors as $c): ?>
<button type="button" class="color-option" data-product="<?=$n?>" data-color="<?=htmlspecialchars($c['name'],ENT_QUOTES,'UTF-8')?>" onclick="chooseColor(<?=$n?>,'<?=htmlspecialchars($c['name'],ENT_QUOTES,'UTF-8')?>')"><span class="color-circle" style="background:<?=$c['code']?>"></span><span class="color-name"><?=htmlspecialchars($c['name'])?></span></button>
<?php endforeach; ?>
</div>
<div class="option-title"><i class="fa-solid fa-ruler-combined"></i> اختاري المقاس:</div>
<div class="size-options">
<?php foreach($sizes as $s): ?>
<button type="button" class="size-option" data-product="<?=$n?>" data-size="<?=htmlspecialchars($s,ENT_QUOTES,'UTF-8')?>" onclick="chooseSize(<?=$n?>,'<?=htmlspecialchars($s,ENT_QUOTES,'UTF-8')?>')"><?=htmlspecialchars($s)?></button>
<?php endforeach; ?>
</div>
<div class="selection-summary"><span>اللون: <strong id="color-text-<?=$n?>">لم يتم الاختيار</strong></span><span>المقاس: <strong id="size-text-<?=$n?>">لم يتم الاختيار</strong></span></div>
<div class="stock-box">
  <div class="stock-line"><span>الكمية المتوفرة</span><strong id="stock-<?=$n?>">اختاري اللون والمقاس</strong></div>
  <label class="quantity-label" for="quantity-<?=$n?>">الكمية المطلوبة</label>
  <input class="quantity-input" type="number" id="quantity-<?=$n?>" min="1" max="5000" value="1" oninput="updateTotal(<?=$n?>)">
  <div class="stock-line"><span>سعر القطعة</span><strong id="unit-price-<?=$n?>"><?=retailPriceFor($n)?> ₪</strong></div>
  <div class="total-line"><span>الإجمالي</span><strong id="total-<?=$n?>"><?=retailPriceFor($n)?> ₪</strong></div>
</div>
</div></div>
<div class="price-row"><b><?=$price?> ₪</b><em>★ <?=number_format($rating,1)?></em></div>
<button type="button" class="add-btn" onclick="addCart(<?=$n?>)"><i class="fa-solid fa-cart-shopping"></i> إضافة إلى السلة</button>
</div>
</article>
<?php endfor; ?>

<div class="none" id="none"><i class="fa-solid fa-shirt"></i><p>لا توجد نتيجة.</p></div>
</div>
</div></main>

<div class="toast" id="toast"><i class="fa-solid fa-circle-check"></i><span id="toastText"></span></div>
<script>
const cards=[...document.querySelectorAll(".card")],search=document.getElementById("search"),count=document.getElementById("count"),none=document.getElementById("none");
let filter="all";const selectedSizes={},selectedColors={};

function toggleOptions(n){
    const b=document.getElementById("options-box-"+n);
    if(b)b.classList.toggle("open");
}

const retailPrices={<?php for($i=1;$i<=90;$i++){echo $i.':'.retailPriceFor($i).($i<90?',':'');} ?>};
const wholesalePrices={<?php for($i=1;$i<=90;$i++){echo $i.':'.wholesalePriceFor($i).($i<90?',':'');} ?>};

const stockValues={};

function chooseColor(n,c){
    selectedColors[n]=c;
    document.querySelectorAll('[data-product="'+n+'"].color-option').forEach(x=>x.classList.toggle("selected",x.dataset.color===c));
    document.getElementById("color-text-"+n).textContent=c;
    refreshStock(n);
}

function chooseSize(n,s){
    selectedSizes[n]=s;
    document.querySelectorAll('[data-product="'+n+'"].size-option').forEach(x=>x.classList.toggle("selected",x.dataset.size===s));
    document.getElementById("size-text-"+n).textContent=s;
    refreshStock(n);
}

function refreshStock(n){
    const color=selectedColors[n],size=selectedSizes[n],el=document.getElementById("stock-"+n);

    if(!color||!size){
        el.textContent="اختاري اللون والمقاس";
        stockValues[n]=null;
    }else{
        const sizeButtons=[...document.querySelectorAll('[data-product="'+n+'"].size-option')];
        const colorButtons=[...document.querySelectorAll('[data-product="'+n+'"].color-option')];

        const sizeIndex=sizeButtons.findIndex(x=>x.dataset.size===size);
        const colorIndex=colorButtons.findIndex(x=>x.dataset.color===color);

        stockValues[n]=1000+((n*137+sizeIndex*71+colorIndex*113)%4001);
        el.textContent=stockValues[n]+" قطعة";
    }

    updateTotal(n);
}

// حساب السعر: السعر العادي حتى 9 قطع، وسعر الجملة من 10 قطع.
function updateTotal(n){
    const input=document.getElementById("quantity-"+n);
    let q=parseInt(input.value,10);

    if(!Number.isFinite(q)||q<1)q=1;

    const unitPrice=q>=10?Number(wholesalePrices[n]):Number(retailPrices[n]);

    document.getElementById("unit-price-"+n).textContent=
        unitPrice.toLocaleString("en-US",{maximumFractionDigits:2})+" ₪";

    document.getElementById("total-"+n).textContent=
        (unitPrice*q).toLocaleString("en-US",{maximumFractionDigits:2})+" ₪";
}

function apply(){
    const q=search.value.trim().toLowerCase();
    let shown=0;

    cards.forEach(c=>{
        const ok=(filter==="all"||c.dataset.cat===filter)&&
        (!q||c.dataset.num.includes(q)||c.dataset.name.toLowerCase().includes(q));

        c.style.display=ok?"":"none";
        if(ok)shown++;
    });

    count.textContent=shown+" منتج";
    none.style.display=shown?"none":"block";
}

document.querySelectorAll(".filter").forEach(b=>b.onclick=()=>{
    document.querySelectorAll(".filter").forEach(x=>x.classList.remove("active"));
    b.classList.add("active");
    filter=b.dataset.filter;
    apply();
});

search.oninput=apply;

function toast(msg){
    const t=document.getElementById("toast");
    document.getElementById("toastText").textContent=msg;
    t.classList.add("show");
    clearTimeout(window.tt);
    window.tt=setTimeout(()=>t.classList.remove("show"),3500);
}

function addCart(n){
    const size=selectedSizes[n],
    color=selectedColors[n],
    input=document.getElementById("quantity-"+n),
    quantity=parseInt(input.value,10);

    if(!size){toast("يرجى اختيار المقاس أولاً 👕");return}
    if(!color){toast("يرجى اختيار اللون أولاً 🎨");return}

    if(!Number.isInteger(quantity)||quantity<1||quantity>5000){
        toast("أدخلي كمية صحيحة من 1 إلى 5000");
        input.focus();
        return;
    }

    if(stockValues[n]===null||stockValues[n]===undefined){
        toast("اختاري اللون والمقاس أولاً");
        return;
    }

    if(quantity>stockValues[n]){
        toast("الكمية المطلوبة أكبر من المتوفر ("+stockValues[n]+" قطعة)");
        return;
    }

    const card=cards.find(c=>c.dataset.num==n),
    name=card?card.dataset.name:"المنتج رقم "+n;

    const body=new URLSearchParams({
        add_to_cart:"1",
        product_id:String(n),
        size:size,
        color:color,
        quantity:String(quantity)
    });

    fetch(window.location.href,{
        method:"POST",
        headers:{"Content-Type":"application/x-www-form-urlencoded;charset=UTF-8"},
        body:body.toString()
    })
    .then(r=>r.text())
    .then(result=>{
        result=result.trim();

        if(result==="success")
            toast("تمت إضافة "+quantity+" قطعة من "+name+" | اللون: "+color+" | المقاس: "+size+" إلى السلة 🛒");
        else if(result==="login_required")
            window.location.href="login.php?redirect=clothes.php";
        else if(result==="size_error")
            toast("المقاس المحدد غير متاح ❌");
        else if(result==="color_error")
            toast("اللون المحدد غير متاح ❌");
        else if(result==="quantity_error")
            toast("الكمية غير صحيحة ❌");
        else if(result.startsWith("stock_error:"))
            toast("الكمية المطلوبة تتجاوز المتوفر. المتوفر: "+result.split(":")[1]+" قطعة");
        else if(result==="database_error")
            toast("حدث خطأ في قاعدة البيانات ❌");
        else
            toast("حدث خطأ أثناء إضافة المنتج ❌");
    })
    .catch(()=>toast("تعذر الاتصال بالسلة ❌"));
}
</script>
</body>
</html>