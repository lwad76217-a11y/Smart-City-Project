<?php
session_start();

/* =========================
   حالة تسجيل الدخول
========================= */

$loggedIn = isset($_SESSION["user_id"]) && !empty($_SESSION["user_id"]);

$userId = $_SESSION["user_id"] ?? null;
$userName = $_SESSION["user_name"] ?? "";
$userEmail = $_SESSION["user_email"] ?? "";

$errorMessage = "";


/* =========================
   معالجة تأكيد الطلب
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["confirm_order"])) {

    if (!$loggedIn) {
        header("Location: login.php?redirect=delivery.php");
        exit;
    }

    if (empty($_SESSION["cart"])) {
        header("Location: cart.php");
        exit;
    }

    $paymentMethod = trim($_POST["payment"] ?? "");
    $enteredEmail = trim($_POST["verification_email"] ?? "");

    /* =========================
       التحقق من البريد عند الدفع بالبطاقة
    ========================= */

    if ($paymentMethod === "بطاقة") {

        if ($enteredEmail === "") {

            $errorMessage =
                "يجب إدخال البريد الإلكتروني المستخدم في تسجيل الدخول.";

        } elseif (!filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {

            $errorMessage =
                "يرجى إدخال بريد إلكتروني صحيح.";

        } elseif (
            strtolower($enteredEmail) !== strtolower(trim($userEmail))
        ) {

            $errorMessage =
                "البريد الإلكتروني غير صحيح. يجب إدخال نفس البريد الإلكتروني الذي استخدمته عند تسجيل الدخول.";
        }
    }


    /* =========================
       إذا نجح التحقق
    ========================= */

    if ($errorMessage === "") {

        $orderNumber = "SC-" . random_int(10000, 99999);

        $_SESSION["delivery_success"] = "تم تأكيد الطلب بنجاح.";
        $_SESSION["delivery_order_number"] = $orderNumber;

        /* حفظ بيانات آخر طلب للعرض لاحقاً */
        $_SESSION["last_order"] = [
            "order_number" => $orderNumber,
            "user_id" => $userId,
            "user_name" => $userName,
            "user_email" => $userEmail,
            "payment" => $paymentMethod,
            "customer_name" => trim($_POST["customer_name"] ?? ""),
            "phone" => trim($_POST["phone"] ?? ""),
            "street" => trim($_POST["street"] ?? ""),
            "building" => trim($_POST["building"] ?? ""),
            "apartment" => trim($_POST["apartment"] ?? ""),
            "notes" => trim($_POST["notes"] ?? ""),
            "area" => trim($_POST["area"] ?? "5"),
            "delivery_type" => trim($_POST["delivery_type"] ?? ""),
            "speed" => trim($_POST["speed"] ?? ""),
            "created_at" => date("Y-m-d H:i:s")
        ];

        /* تفريغ السلة بعد نجاح الطلب */
        $_SESSION["cart"] = [];

        header("Location: delivery.php");
        exit;
    }
}


/* =========================
   بيانات السلة
========================= */

$cart = $_SESSION["cart"] ?? [];

$subtotal = 0;

foreach ($cart as $item) {

    $price = (float)($item["price"] ?? 0);
    $quantity = (int)($item["quantity"] ?? 1);

    $subtotal += $price * $quantity;
}


/* =========================
   تكلفة التوصيل الافتراضية
========================= */

$deliveryFee = 5;

if ($subtotal <= 0) {
    $deliveryFee = 0;
}

$total = $subtotal + $deliveryFee;


/* =========================
   رسالة النجاح
========================= */

$successMessage = $_SESSION["delivery_success"] ?? "";
$orderNumber = $_SESSION["delivery_order_number"] ?? "";

unset($_SESSION["delivery_success"]);
unset($_SESSION["delivery_order_number"]);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title   >التوصيل delivery | smart city</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, Tahoma, sans-serif;
        }

        body {
            min-height: 100vh;
            background:
                radial-gradient(
                    circle at top right,
                    rgba(0, 220, 255, 0.15),
                    transparent 35%
                ),
                radial-gradient(
                    circle at bottom left,
                    rgba(0, 120, 255, 0.12),
                    transparent 35%
                ),
                #06121f;
            color: white;
        }

        .navbar {
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 45px;
            background: rgba(3, 17, 30, 0.92);
            border-bottom: 1px solid rgba(53, 217, 255, 0.25);
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.3);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #35d9ff;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-badge {
            padding: 10px 16px;
            border-radius: 12px;
            background: rgba(53, 217, 255, 0.08);
            border: 1px solid rgba(53, 217, 255, 0.2);
            color: #bdefff;
            font-size: 14px;
        }

        .back-btn {
            text-decoration: none;
            color: white;
            padding: 11px 20px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(53, 217, 255, 0.3);
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #35d9ff;
            color: #00111c;
            transform: translateY(-2px);
        }

        .container {
            width: 92%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .page-title {
            text-align: center;
            margin-bottom: 35px;
        }

        .page-title h1 {
            font-size: 42px;
            color: #35d9ff;
            margin-bottom: 10px;
            text-shadow: 0 0 20px rgba(53, 217, 255, 0.4);
        }

        .page-title p {
            color: #a9c4d4;
            font-size: 17px;
        }

        .welcome-box {
            margin-bottom: 25px;
            padding: 17px 22px;
            border-radius: 16px;
            background: linear-gradient(
                135deg,
                rgba(53, 217, 255, 0.1),
                rgba(20, 100, 150, 0.08)
            );
            border: 1px solid rgba(53, 217, 255, 0.2);
            color: #d9f7ff;
            text-align: center;
        }

        .welcome-box strong {
            color: #35d9ff;
        }

        .success-box {
            max-width: 750px;
            margin: 0 auto 30px;
            padding: 35px;
            text-align: center;
            border-radius: 22px;
            background: linear-gradient(
                135deg,
                rgba(35, 210, 130, 0.13),
                rgba(20, 100, 80, 0.1)
            );
            border: 1px solid rgba(70, 240, 160, 0.35);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .success-icon {
            font-size: 65px;
            margin-bottom: 15px;
        }

        .success-box h2 {
            color: #63f0a9;
            margin-bottom: 12px;
            font-size: 28px;
        }

        .success-box p {
            color: #cceee0;
            line-height: 2;
            font-size: 16px;
        }

        .order-number {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            color: #35d9ff;
            font-weight: bold;
        }

        .tracking-btn {
            display: inline-block;
            margin-top: 22px;
            padding: 13px 25px;
            border-radius: 12px;
            text-decoration: none;
            background: linear-gradient(
                135deg,
                #35d9ff,
                #168bd4
            );
            color: #00111c;
            font-weight: bold;
        }

        .error-box {
            max-width: 750px;
            margin: 0 auto 30px;
            padding: 30px;
            text-align: center;
            border-radius: 22px;
            background: linear-gradient(
                135deg,
                rgba(255, 70, 70, 0.13),
                rgba(120, 20, 20, 0.1)
            );
            border: 1px solid rgba(255, 80, 80, 0.35);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .error-icon {
            font-size: 55px;
            margin-bottom: 12px;
        }

        .error-box h2 {
            color: #ff7070;
            margin-bottom: 12px;
            font-size: 27px;
        }

        .error-box p {
            color: #ffd0d0;
            line-height: 2;
            font-size: 16px;
        }

        .delivery-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 25px;
            align-items: start;
        }

        .card {
            background: rgba(7, 27, 44, 0.88);
            border: 1px solid rgba(53, 217, 255, 0.18);
            border-radius: 22px;
            padding: 28px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(10px);
        }

        .card-title {
            font-size: 23px;
            color: #35d9ff;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #dceef7;
            font-weight: bold;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid rgba(53, 217, 255, 0.25);
            background: rgba(0, 0, 0, 0.25);
            color: white;
            outline: none;
            font-size: 15px;
            transition: 0.3s;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #35d9ff;
            box-shadow: 0 0 15px rgba(53, 217, 255, 0.15);
        }

        select option {
            background: #071b2c;
            color: white;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .option {
            position: relative;
        }

        .option input {
            display: none;
        }

        .option label {
            display: block;
            padding: 17px 10px;
            text-align: center;
            border-radius: 15px;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: 0.3s;
        }

        .option label:hover {
            border-color: #35d9ff;
            transform: translateY(-2px);
        }

        .option input:checked + label {
            background: rgba(53, 217, 255, 0.12);
            border-color: #35d9ff;
            box-shadow: 0 0 18px rgba(53, 217, 255, 0.12);
        }

        .option-icon {
            display: block;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .option-name {
            display: block;
            font-weight: bold;
        }

        .option-price {
            display: block;
            margin-top: 5px;
            color: #7ddfff;
            font-size: 13px;
        }

        .payment-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .payment-option input {
            display: none;
        }

        .payment-option label {
            display: block;
            text-align: center;
            padding: 15px 8px;
            border-radius: 14px;
            cursor: pointer;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: 0.3s;
        }

        .payment-option label:hover {
            border-color: #35d9ff;
            transform: translateY(-2px);
        }

        .payment-option input:checked + label {
            border-color: #35d9ff;
            background: rgba(53, 217, 255, 0.1);
            box-shadow: 0 0 18px rgba(53, 217, 255, 0.12);
        }

        .email-verification {
            margin-top: 18px;
            padding: 18px;
            border-radius: 15px;
            background: rgba(53, 217, 255, 0.06);
            border: 1px solid rgba(53, 217, 255, 0.2);
        }

        .email-verification small {
            display: block;
            margin-top: 8px;
            color: #8edfff;
            line-height: 1.8;
        }

        .summary {
            position: sticky;
            top: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            color: #c8d9e3;
        }

        .summary-row strong {
            color: white;
        }

        .total-row {
            margin-top: 12px;
            padding-top: 18px;
            border-top: 1px solid rgba(53, 217, 255, 0.25);
            display: flex;
            justify-content: space-between;
            font-size: 22px;
            font-weight: bold;
        }

        .total-price {
            color: #35d9ff;
        }

        .cart-empty {
            text-align: center;
            color: #a9c4d4;
            padding: 25px 0;
        }

        .cart-empty-icon {
            font-size: 50px;
            margin-bottom: 12px;
        }

        .confirm-btn {
            width: 100%;
            margin-top: 25px;
            padding: 16px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(
                135deg,
                #35d9ff,
                #168bd4
            );
            color: #00111c;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .confirm-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(53, 217, 255, 0.25);
        }

        .login-warning {
            margin-top: 20px;
            padding: 14px;
            border-radius: 12px;
            background: rgba(255, 190, 60, 0.08);
            border: 1px solid rgba(255, 190, 60, 0.2);
            color: #ffd98a;
            text-align: center;
            font-size: 13px;
            line-height: 1.8;
        }

        @media (max-width: 900px) {
            .delivery-layout {
                grid-template-columns: 1fr;
            }

            .summary {
                position: static;
            }
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 0 18px;
            }

            .nav-right {
                gap: 7px;
            }

            .user-badge {
                display: none;
            }

            .container {
                width: 94%;
            }

            .page-title h1 {
                font-size: 32px;
            }

            .two-columns {
                grid-template-columns: 1fr;
            }

            .options,
            .payment-options {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }
        }

    </style>

</head>

<body>

<nav class="navbar">

    <div class="logo">
        🏙️ المدينة الذكية
    </div>

    <div class="nav-right">

        <?php if ($loggedIn): ?>

            <div class="user-badge">
                👤 أهلاً
                <strong><?= htmlspecialchars($userName) ?></strong>
            </div>

        <?php endif; ?>

        <a href="cart.php" class="back-btn">
            🛒 السلة
        </a>

    </div>

</nav>


<div class="container">

    <div class="page-title">

        <h1>🚚 التوصيل الذكي</h1>

        <p>
            اختر عنوان التوصيل والطريقة المناسبة لاستلام طلبك
        </p>

    </div>


    <?php if ($loggedIn): ?>

        <div class="welcome-box">

            👋 أهلاً بك
            <strong><?= htmlspecialchars($userName) ?></strong>

            — أنت مسجل الدخول ويمكنك تأكيد طلبك الآن.

        </div>

    <?php endif; ?>


    <?php if ($errorMessage !== ""): ?>

        <div class="error-box">

            <div class="error-icon">❌</div>

            <h2>تعذر إتمام الدفع</h2>

            <p>
                <?= nl2br(htmlspecialchars($errorMessage)) ?>
            </p>

        </div>

    <?php endif; ?>


    <?php if ($successMessage !== ""): ?>

        <div class="success-box">

            <div class="success-icon">✅</div>

            <h2>تم تأكيد طلبك بنجاح!</h2>

            <p>

                أهلاً
                <strong><?= htmlspecialchars($userName) ?></strong>
                ❤️

                <br>

                تم استلام طلبك وسيتم تسليمه خلال اليوم.

            </p>

            <?php if ($orderNumber !== ""): ?>

                <div class="order-number">

                    🆔 رقم الطلب:
                    <?= htmlspecialchars($orderNumber) ?>

                </div>

            <?php endif; ?>

            <br>

            <a href="delivery.php" class="tracking-btn">
                🚚 متابعة الطلب
            </a>

        </div>

    <?php endif; ?>


    <?php if ($successMessage === ""): ?>

        <div class="delivery-layout">

            <div class="card">

                <div class="card-title">
                    📍 معلومات التوصيل
                </div>


                <div class="form-group">

                    <label>المنطقة</label>

                    <select id="area" onchange="updateDeliveryFee()">

                        <option value="5">
                            المنطقة السكنية - 5 ₪
                        </option>

                        <option value="8">
                            منطقة المركز - 8 ₪
                        </option>

                        <option value="10">
                            المنطقة التجارية - 10 ₪
                        </option>

                        <option value="12">
                            المنطقة التعليمية - 12 ₪
                        </option>

                        <option value="15">
                            منطقة بعيدة - 15 ₪
                        </option>

                    </select>

                </div>


                <div class="two-columns">

                    <div class="form-group">

                        <label>الاسم الكامل</label>

                        <input
                            type="text"
                            id="customerName"
                          
                            value="<?= htmlspecialchars($userName) ?>"
                        >

                    </div>


                    <div class="form-group">

                        <label>رقم الهاتف</label>

                        <input
                            type="tel"
                            id="phone"
                         
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>الحي / الشارع</label>

                    <input
                        type="text"
                        id="street"
                       
                    >

                </div>


                <div class="two-columns">

                    <div class="form-group">

                        <label>رقم المبنى</label>

                        <input
                            type="text"
                            id="building"
                          
                        >

                    </div>


                    <div class="form-group">

                        <label>رقم الشقة</label>

                        <input
                            type="text"
                            id="apartment"
                          
                        >

                    </div>

                </div>


                <div class="form-group">

                    <label>ملاحظات إضافية</label>

                    <textarea
                        id="notes"
                   
                    ></textarea>

                </div>


                <div class="form-group">

                    <label>🚗 طريقة التوصيل</label>

                    <div class="options">

                        <div class="option">

                            <input
                                type="radio"
                                name="deliveryType"
                                id="bike"
                                value="دراجة"
                                checked
                            >

                            <label for="bike">

                                <span class="option-icon">🚴</span>

                                <span class="option-name">
                                    دراجة
                                </span>

                                <span class="option-price">
                                    سريع
                                </span>

                            </label>

                        </div>


                        <div class="option">

                            <input
                                type="radio"
                                name="deliveryType"
                                id="motorcycle"
                                value="دراجة نارية"
                            >

                            <label for="motorcycle">

                                <span class="option-icon">🛵</span>

                                <span class="option-name">
                                    دراجة نارية
                                </span>

                                <span class="option-price">
                                    أسرع
                                </span>

                            </label>

                        </div>


                        <div class="option">

                            <input
                                type="radio"
                                name="deliveryType"
                                id="car"
                                value="سيارة"
                            >

                            <label for="car">

                                <span class="option-icon">🚗</span>

                                <span class="option-name">
                                    سيارة
                                </span>

                                <span class="option-price">
                                    للطلبات الكبيرة
                                </span>

                            </label>

                        </div>

                    </div>

                </div>


                <div class="form-group">

                    <label>⚡ سرعة التوصيل</label>

                    <div class="options">

                        <div class="option">

                            <input
                                type="radio"
                                name="speed"
                                id="normal"
                                value="عادي"
                                checked
                            >

                            <label for="normal">

                                <span class="option-icon">📦</span>

                                <span class="option-name">
                                    عادي
                                </span>

                                <span class="option-price">
                                    خلال اليوم
                                </span>

                            </label>

                        </div>


                        <div class="option">

                            <input
                                type="radio"
                                name="speed"
                                id="fast"
                                value="سريع"
                            >

                            <label for="fast">

                                <span class="option-icon">⚡</span>

                                <span class="option-name">
                                    سريع
                                </span>

                                <span class="option-price">
                                    2 - 4 ساعات
                                </span>

                            </label>

                        </div>


                        <div class="option">

                            <input
                                type="radio"
                                name="speed"
                                id="instant"
                                value="فوري"
                            >

                            <label for="instant">

                                <span class="option-icon">🚀</span>

                                <span class="option-name">
                                    فوري
                                </span>

                                <span class="option-price">
                                    حسب التوفر
                                </span>

                            </label>

                        </div>

                    </div>

                </div>










                <div class="form-group">

                    <label>💳 طريقة الدفع</label>

                    <div class="payment-options">

                        <div class="payment-option">

                            <input
                                type="radio"
                                name="payment"
                                id="cash"
                                value="الدفع عند الاستلام"
                                checked
                            >

                            <label for="cash">
                                💵
                                <br>
                                عند الاستلام
                            </label>

                        </div>


<br>

                        <div class="payment-option">

                            <input
                                type="radio"
                                name="payment"
                                id="card"
                                value="بطاقة"
                            >

                            <label for="card">
                                💳
                                <br>
                                بطاقة
                            </label>

                        </div>

                    </div>


                    <div
                        class="email-verification"
                        id="emailVerificationBox"
                        style="display:none;"
                    >

                        <label for="verificationEmail">
                            📧 البريد الإلكتروني لتأكيد الدفع
                        </label>

                        <input
                            type="email"
                            id="verificationEmail"
                            placeholder="أدخل البريد الإلكتروني الذي سجلت به الدخول"
                            autocomplete="email"
                        >

                        <small>
                            🔐 عند الدفع بالبطاقة يجب إدخال نفس البريد الإلكتروني المستخدم عند تسجيل الدخول.
                        </small>

                    </div>

                </div>

            </div>


            <div class="card summary">

                <div class="card-title">
                    📦 ملخص الطلب
                </div>


                <?php if ($subtotal > 0): ?>

                    <div class="summary-row">

                        <span>
                            قيمة المنتجات
                        </span>

                        <strong>
                            <?= number_format($subtotal, 2) ?> ₪
                        </strong>

                    </div>


                    <div class="summary-row">

                        <span>
                            التوصيل
                        </span>

                        <strong id="deliveryFee">
                            <?= number_format($deliveryFee, 2) ?> ₪
                        </strong>

                    </div>


                    <div class="total-row">

                        <span>
                            الإجمالي
                        </span>

                        <span
                            class="total-price"
                            id="totalPrice"
                        >
                            <?= number_format($total, 2) ?> ₪
                        </span>

                    </div>


                    <button
                        type="button"
                        class="confirm-btn"
                        onclick="confirmDelivery()"
                    >
                        💳 تأكيد الطلب والدفع
                    </button>


                    <?php if (!$loggedIn): ?>

                        <div class="login-warning">

                            🔐 يجب تسجيل الدخول أو إنشاء حساب
                            حتى تتمكن من تأكيد طلبك.

                        </div>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="cart-empty">

                        <div class="cart-empty-icon">
                            🛒
                        </div>

                        <p>
                            سلة المشتريات فارغة
                        </p>

                        <br>

                        <a href="cart.php" class="back-btn">
                            العودة إلى السلة
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    <?php endif; ?>

</div>


<script>

    const subtotal =
        <?= json_encode($subtotal) ?>;

    const loggedIn =
        <?= $loggedIn ? "true" : "false" ?>;


    /* =========================
       تحديث سعر التوصيل
    ========================= */

    function updateDeliveryFee() {

        const area =
            document.getElementById("area");

        if (!area) {
            return;
        }

        const deliveryFee =
            parseFloat(area.value);

        const total =
            subtotal + deliveryFee;

        const feeElement =
            document.getElementById("deliveryFee");

        const totalElement =
            document.getElementById("totalPrice");

        if (feeElement) {
            feeElement.textContent =
                deliveryFee.toFixed(2) + " ₪";
        }

        if (totalElement) {
            totalElement.textContent =
                total.toFixed(2) + " ₪";
        }
    }


    /* =========================
       إظهار/إخفاء البريد
    ========================= */

    const paymentInputs =
        document.querySelectorAll(
            'input[name="payment"]'
        );

    const emailBox =
        document.getElementById(
            "emailVerificationBox"
        );

    paymentInputs.forEach(function(input) {

        input.addEventListener(
            "change",
            function() {

                if (!emailBox) {
                    return;
                }

                if (this.value === "بطاقة") {

                    emailBox.style.display =
                        "block";

                } else {

                    emailBox.style.display =
                        "none";

                }

            }
        );

    });


    /* =========================
       تأكيد الطلب
    ========================= */

    function confirmDelivery() {

        if (!loggedIn) {

            alert(
                "🔐 يجب تسجيل الدخول أولاً لتأكيد الطلب."
            );

            window.location.href =
                "login.php?redirect=delivery.php";

            return;
        }


        const nameElement =
            document.getElementById("customerName");

        const phoneElement =
            document.getElementById("phone");

        const streetElement =
            document.getElementById("street");

        const buildingElement =
            document.getElementById("building");

        const apartmentElement =
            document.getElementById("apartment");

        const notesElement =
            document.getElementById("notes");

        const areaElement =
            document.getElementById("area");

        const emailElement =
            document.getElementById("verificationEmail");


        const name =
            nameElement
                ? nameElement.value.trim()
                : "";

        const phone =
            phoneElement
                ? phoneElement.value.trim()
                : "";

        const street =
            streetElement
                ? streetElement.value.trim()
                : "";

        const building =
            buildingElement
                ? buildingElement.value.trim()
                : "";

        const apartment =
            apartmentElement
                ? apartmentElement.value.trim()
                : "";

        const notes =
            notesElement
                ? notesElement.value.trim()
                : "";

        const area =
            areaElement
                ? areaElement.value
                : "5";


        const paymentElement =
            document.querySelector(
                'input[name="payment"]:checked'
            );

        const payment =
            paymentElement
                ? paymentElement.value
                : "";


        const deliveryElement =
            document.querySelector(
                'input[name="deliveryType"]:checked'
            );

        const deliveryType =
            deliveryElement
                ? deliveryElement.value
                : "";


        const speedElement =
            document.querySelector(
                'input[name="speed"]:checked'
            );

        const speed =
            speedElement
                ? speedElement.value
                : "";


        if (!name) {

            alert(
                "⚠️ يرجى إدخال الاسم الكامل."
            );

            return;
        }


        if (!phone) {

            alert(
                "⚠️ يرجى إدخال رقم الهاتف."
            );

            return;
        }


        if (!street) {

            alert(
                "⚠️ يرجى إدخال الحي أو الشارع."
            );

            return;
        }


        if (!building) {

            alert(
                "⚠️ يرجى إدخال رقم المبنى."
            );

            return;
        }


        if (!payment) {

            alert(
                "⚠️ يرجى اختيار طريقة الدفع."
            );

            return;
        }


        /* =========================
           التحقق من البريد للبطاقة
        ========================= */

        let verificationEmail = "";

        if (payment === "بطاقة") {

            verificationEmail =
                emailElement
                    ? emailElement.value.trim()
                    : "";

            if (!verificationEmail) {

                alert(
                    "📧 يجب إدخال البريد الإلكتروني المستخدم في تسجيل الدخول."
                );

                if (emailElement) {
                    emailElement.focus();
                }

                return;
            }


            if (
                !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
                    verificationEmail
                )
            ) {

                alert(
                    "⚠️ يرجى إدخال بريد إلكتروني صحيح."
                );

                if (emailElement) {
                    emailElement.focus();
                }

                return;
            }

        }


        /* =========================
           إرسال الطلب إلى PHP
        ========================= */

        const form =
            document.createElement("form");

        form.method = "POST";
        form.action = "delivery.php";


        function addField(name, value) {

            const input =
                document.createElement("input");

            input.type = "hidden";
            input.name = name;
            input.value = value;

            form.appendChild(input);
        }


        addField("confirm_order", "1");
        addField("payment", payment);
        addField("verification_email", verificationEmail);
        addField("customer_name", name);
        addField("phone", phone);
        addField("street", street);
        addField("building", building);
        addField("apartment", apartment);
        addField("notes", notes);
        addField("area", area);
        addField("delivery_type", deliveryType);
        addField("speed", speed);

        document.body.appendChild(form);

        form.submit();
    }

</script>

</body>
</html>
