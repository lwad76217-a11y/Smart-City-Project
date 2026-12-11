<?php

session_start();

/* =========================
   الاتصال بقاعدة البيانات
========================= */

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


/* =========================
   التأكد من تسجيل الدخول
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}


/* =========================
   بيانات المستخدم
========================= */

$user_id = (int) $_SESSION["user_id"];

$userName = $_SESSION["user_name"] ?? "";
$userEmail = $_SESSION["user_email"] ?? "";


/* =========================
   الرسائل
========================= */

$successMessage = "";
$errorMessage = "";


/* =========================
   استقبال نموذج التواصل
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $messageType = trim($_POST["message_type"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $message = trim($_POST["message"] ?? "");


    /* التحقق من البيانات */

    if (
        $messageType === "" ||
        $department === "" ||
        $message === ""
    ) {

        $errorMessage = "يرجى تعبئة جميع الحقول المطلوبة.";

    } else {

        /* =========================
           حفظ الرسالة
        ========================= */

        $stmt = $conn->prepare("
            INSERT INTO contact_messages
            (
                user_id,
                name,
                email,
                message_type,
                department,
                message,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, 'جديدة')
        ");


        if ($stmt) {

            $stmt->bind_param(
                "isssss",
                $user_id,
                $userName,
                $userEmail,
                $messageType,
                $department,
                $message
            );


            if ($stmt->execute()) {

                $successMessage =
                    "تم إرسال رسالتك بنجاح، وسيتم متابعتها من قبل فريق المدينة.";

            } else {

                $errorMessage =
                    "حدث خطأ أثناء إرسال الرسالة، يرجى المحاولة مرة أخرى.";
            }


            $stmt->close();

        } else {

            $errorMessage =
                "تعذر تجهيز عملية إرسال الرسالة.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>تواصل معنا | المدينة الذكية</title>


    <!-- Font Awesome -->

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >


    <!-- Google Font -->

    <link
        href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        html {
            scroll-behavior: smooth;
        }


        body {

            font-family: "Cairo", sans-serif;

            background:
                radial-gradient(
                    circle at 20% 20%,
                    rgba(53, 217, 255, 0.08),
                    transparent 35%
                ),
                radial-gradient(
                    circle at 80% 80%,
                    rgba(53, 217, 255, 0.06),
                    transparent 35%
                ),
                #06111d;

            color: #ffffff;

            min-height: 100vh;

            overflow-x: hidden;
        }


        body::before {

            content: "";

            position: fixed;

            inset: 0;

            pointer-events: none;

            background-image:
                linear-gradient(
                    rgba(53, 217, 255, 0.025) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(53, 217, 255, 0.025) 1px,
                    transparent 1px
                );

            background-size: 45px 45px;

            z-index: -1;
        }


        /* =========================
           HERO
        ========================= */

        .hero {

            min-height: 430px;

            position: relative;

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

            padding: 80px 20px 60px;

            overflow: hidden;

            background:
                linear-gradient(
                    rgba(3, 13, 24, 0.72),
                    rgba(3, 13, 24, 0.92)
                ),
                url("images/city.png") center/cover no-repeat;
        }


        .hero::before {

            content: "";

            position: absolute;

            width: 500px;
            height: 500px;

            background: rgba(53, 217, 255, 0.12);

            filter: blur(100px);

            border-radius: 50%;

            top: -250px;

            left: -150px;
        }


        .hero::after {

            content: "";

            position: absolute;

            width: 450px;
            height: 450px;

            background: rgba(53, 217, 255, 0.08);

            filter: blur(100px);

            border-radius: 50%;

            bottom: -250px;

            right: -100px;
        }


        .hero-content {

            position: relative;

            z-index: 2;

            max-width: 850px;
        }


        .smart-badge {

            display: inline-flex;

            align-items: center;

            gap: 10px;

            padding: 10px 22px;

            border: 1px solid rgba(53, 217, 255, 0.35);

            border-radius: 50px;

            background: rgba(53, 217, 255, 0.08);

            color: #35d9ff;

            font-size: 14px;

            margin-bottom: 25px;

            box-shadow:
                0 0 25px rgba(53, 217, 255, 0.08);

        }


        .smart-badge i {

            font-size: 16px;
        }


        .hero h1 {

            font-size: clamp(42px, 7vw, 75px);

            font-weight: 800;

            margin-bottom: 20px;

            background:
                linear-gradient(
                    90deg,
                    #ffffff,
                    #35d9ff,
                    #ffffff
                );

            background-size: 200% auto;

            -webkit-background-clip: text;

            -webkit-text-fill-color: transparent;

            animation: shine 5s linear infinite;
        }


        @keyframes shine {

            to {
                background-position: 200% center;
            }
        }


        .hero p {

            color: #b9c9d8;

            font-size: 18px;

            line-height: 2;

            max-width: 700px;

            margin: auto;
        }


        /* =========================
           MAIN
        ========================= */

        .container {

            width: min(1200px, 92%);

            margin: auto;

            padding: 70px 0;
        }


        .section-title {

            text-align: center;

            margin-bottom: 45px;
        }


        .section-title h2 {

            font-size: 34px;

            font-weight: 800;

            margin-bottom: 12px;
        }


        .section-title h2 span {

            color: #35d9ff;
        }


        .section-title p {

            color: #8ea3b5;

            font-size: 15px;
        }


        /* =========================
           ALERTS
        ========================= */

        .message-box {

            width: min(850px, 100%);

            margin: 0 auto 35px;

            padding: 18px 22px;

            border-radius: 16px;

            display: flex;

            align-items: center;

            gap: 14px;

            font-size: 15px;

            animation: messageIn 0.5s ease;
        }


        @keyframes messageIn {

            from {

                opacity: 0;

                transform: translateY(-10px);
            }

            to {

                opacity: 1;

                transform: translateY(0);
            }
        }


        .success-box {

            background: rgba(34, 197, 94, 0.10);

            border: 1px solid rgba(34, 197, 94, 0.35);

            color: #86efac;

            box-shadow:
                0 0 30px rgba(34, 197, 94, 0.06);
        }


        .error-box {

            background: rgba(239, 68, 68, 0.10);

            border: 1px solid rgba(239, 68, 68, 0.35);

            color: #fca5a5;

            box-shadow:
                0 0 30px rgba(239, 68, 68, 0.06);
        }


        .message-box i {

            font-size: 22px;

            flex-shrink: 0;
        }


        /* =========================
           CONTACT GRID
        ========================= */

        .contact-grid {

            display: grid;

            grid-template-columns: 0.9fr 1.1fr;

            gap: 30px;

            align-items: start;
        }


        /* =========================
           INFO
        ========================= */

        .info-card {

            background:
                linear-gradient(
                    145deg,
                    rgba(14, 34, 52, 0.96),
                    rgba(7, 20, 33, 0.96)
                );

            border: 1px solid rgba(53, 217, 255, 0.12);

            border-radius: 24px;

            padding: 35px;

            box-shadow:
                0 20px 60px rgba(0, 0, 0, 0.25);

            position: relative;

            overflow: hidden;
        }


        .info-card::before {

            content: "";

            position: absolute;

            width: 180px;
            height: 180px;

            border-radius: 50%;

            background: rgba(53, 217, 255, 0.08);

            filter: blur(60px);

            top: -80px;

            right: -50px;
        }


        .info-card h3 {

            font-size: 25px;

            margin-bottom: 12px;

            position: relative;
        }


        .info-card > p {

            color: #8ea3b5;

            line-height: 1.9;

            font-size: 14px;

            margin-bottom: 28px;

            position: relative;
        }


        .info-item {

            display: flex;

            align-items: center;

            gap: 16px;

            padding: 16px 0;

            border-bottom: 1px solid rgba(255,255,255,0.06);

            position: relative;
        }


        .info-item:last-child {

            border-bottom: none;
        }


        .info-icon {

            width: 48px;

            height: 48px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: rgba(53, 217, 255, 0.09);

            border: 1px solid rgba(53, 217, 255, 0.15);

            color: #35d9ff;

            font-size: 18px;

            flex-shrink: 0;
        }


        .info-item h4 {

            font-size: 14px;

            margin-bottom: 3px;
        }


        .info-item p {

            color: #8ea3b5;

            font-size: 13px;

            line-height: 1.7;
        }


        /* =========================
           EMERGENCY
        ========================= */

        .emergency-box {

            margin-top: 25px;

            padding: 20px;

            border-radius: 18px;

            background:
                linear-gradient(
                    135deg,
                    rgba(239, 68, 68, 0.10),
                    rgba(239, 68, 68, 0.04)
                );

            border: 1px solid rgba(239, 68, 68, 0.20);
        }


        .emergency-box h4 {

            color: #fca5a5;

            display: flex;

            align-items: center;

            gap: 10px;

            margin-bottom: 8px;

            font-size: 15px;
        }


        .emergency-box p {

            color: #aab8c5;

            font-size: 13px;

            line-height: 1.8;
        }


        /* =========================
           FORM
        ========================= */

        .form-card {

            background:
                linear-gradient(
                    145deg,
                    rgba(12, 29, 45, 0.98),
                    rgba(6, 18, 30, 0.98)
                );

            border: 1px solid rgba(53, 217, 255, 0.14);

            border-radius: 24px;

            padding: 35px;

            box-shadow:
                0 20px 70px rgba(0, 0, 0, 0.28);
        }


        .form-card h3 {

            font-size: 25px;

            margin-bottom: 8px;
        }


        .form-card > p {

            color: #8ea3b5;

            font-size: 14px;

            margin-bottom: 28px;
        }


        .form-row {

            display: grid;

            grid-template-columns: 1fr 1fr;

            gap: 18px;

            margin-bottom: 18px;
        }


        .form-group {

            margin-bottom: 18px;
        }


        .form-row .form-group {

            margin-bottom: 0;
        }


        .form-group label {

            display: flex;

            align-items: center;

            gap: 8px;

            color: #d7e5ef;

            font-size: 13px;

            font-weight: 600;

            margin-bottom: 9px;
        }


        .form-group label i {

            color: #35d9ff;

            font-size: 13px;
        }


        .form-group input,
        .form-group select,
        .form-group textarea {

            width: 100%;

            border: 1px solid rgba(255,255,255,0.09);

            outline: none;

            border-radius: 13px;

            background: rgba(255,255,255,0.035);

            color: #ffffff;

            font-family: inherit;

            font-size: 13px;

            padding: 14px 15px;

            transition: 0.3s;
        }


        .form-group input,
        .form-group select {

            height: 50px;
        }


        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {

            border-color: rgba(53, 217, 255, 0.55);

            background: rgba(53, 217, 255, 0.035);

            box-shadow:
                0 0 0 3px rgba(53, 217, 255, 0.06);
        }


        .form-group input[readonly] {

            color: #a9bfce;

            cursor: not-allowed;

            background: rgba(255,255,255,0.025);
        }


        .form-group select option {

            background: #0b1c2b;

            color: white;
        }


        .form-group textarea {

            min-height: 150px;

            resize: vertical;

            line-height: 1.8;
        }


        .send-button {

            width: 100%;

            border: none;

            outline: none;

            cursor: pointer;

            border-radius: 14px;

            padding: 15px 20px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #159dcc
                );

            color: #03121e;

            font-family: inherit;

            font-size: 15px;

            font-weight: 800;

            box-shadow:
                0 10px 30px rgba(53, 217, 255, 0.18);

            transition: 0.3s;
        }


        .send-button:hover {

            transform: translateY(-3px);

            box-shadow:
                0 15px 35px rgba(53, 217, 255, 0.28);
        }


        .send-button i {

            margin-left: 8px;
        }


        .security-note {

            text-align: center;

            margin-top: 15px;

            color: #6f8494;

            font-size: 11px;
        }


        .security-note i {

            color: #35d9ff;

            margin-left: 5px;
        }


        /* =========================
           CHANNELS
        ========================= */

        .channels {

            margin-top: 65px;
        }


        .channel-grid {

            display: grid;

            grid-template-columns: repeat(3, 1fr);

            gap: 20px;
        }


        .channel-card {

            padding: 28px;

            border-radius: 20px;

            background:
                rgba(11, 28, 43, 0.85);

            border: 1px solid rgba(53, 217, 255, 0.09);

            text-align: center;

            transition: 0.35s;
        }


        .channel-card:hover {

            transform: translateY(-6px);

            border-color: rgba(53, 217, 255, 0.30);

            box-shadow:
                0 15px 40px rgba(0,0,0,0.2);
        }


        .channel-icon {

            width: 60px;

            height: 60px;

            margin: 0 auto 17px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 18px;

            color: #35d9ff;

            background: rgba(53, 217, 255, 0.08);

            border: 1px solid rgba(53, 217, 255, 0.12);

            font-size: 22px;
        }


        .channel-card h4 {

            margin-bottom: 7px;

            font-size: 16px;
        }


        .channel-card p {

            color: #8298a9;

            font-size: 12px;

            line-height: 1.8;
        }


        /* =========================
           LOCATION
        ========================= */

        .location {

            margin-top: 65px;
        }


        .location-card {

            min-height: 260px;

            border-radius: 25px;

            border: 1px solid rgba(53, 217, 255, 0.12);

            overflow: hidden;

            position: relative;

            display: flex;

            align-items: center;

            justify-content: center;

            text-align: center;

            background:
                linear-gradient(
                    rgba(3, 15, 26, 0.72),
                    rgba(3, 15, 26, 0.90)
                ),
                url("images/map.jpg") center/cover no-repeat;
        }


        .location-content {

            position: relative;

            z-index: 2;

            padding: 30px;
        }


        .location-content i {

            font-size: 45px;

            color: #35d9ff;

            margin-bottom: 15px;

            filter:
                drop-shadow(
                    0 0 15px rgba(53, 217, 255, 0.5)
                );
        }


        .location-content h3 {

            font-size: 24px;

            margin-bottom: 8px;
        }


        .location-content p {

            color: #a6bac8;

            font-size: 14px;

            line-height: 1.8;
        }


        /* =========================
           FOOTER
        ========================= */

        footer {

            margin-top: 50px;

            border-top: 1px solid rgba(255,255,255,0.06);

            padding: 30px 20px;

            text-align: center;

            color: #6e8494;

            font-size: 12px;
        }


        footer strong {

            color: #35d9ff;
        }


        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 900px) {

            .contact-grid {

                grid-template-columns: 1fr;
            }


            .channel-grid {

                grid-template-columns: 1fr 1fr;
            }
        }


        @media (max-width: 600px) {

            .hero {

                min-height: 370px;

                padding: 70px 18px 45px;
            }


            .hero h1 {

                font-size: 43px;
            }


            .hero p {

                font-size: 14px;
            }


            .container {

                padding: 50px 0;
            }


            .form-row {

                grid-template-columns: 1fr;

                gap: 0;
            }


            .channel-grid {

                grid-template-columns: 1fr;
            }


            .info-card,
            .form-card {

                padding: 24px;
            }


            .section-title h2 {

                font-size: 27px;
            }
        }

    </style>

</head>


<body>


<!-- =========================
     HERO
========================= -->

<section class="hero">

    <div class="hero-content">

        <div class="smart-badge">

            <i class="fa-solid fa-comments"></i>

            مركز التواصل الذكي

        </div>


        <h1>
            تواصل معنا
        </h1>


        <p>
            نحن هنا لخدمتك ومساعدتك.
            أرسل استفسارك أو ملاحظتك أو بلاغك
            وسيتم تحويله إلى القسم المختص لمتابعته.
        </p>

    </div>

</section>



<!-- =========================
     MAIN
========================= -->

<main class="container">


    <?php if ($successMessage !== ""): ?>

        <div class="message-box success-box">

            <i class="fa-solid fa-circle-check"></i>

            <span>
                <?php echo htmlspecialchars($successMessage, ENT_QUOTES, "UTF-8"); ?>
            </span>

        </div>

    <?php endif; ?>


    <?php if ($errorMessage !== ""): ?>

        <div class="message-box error-box">

            <i class="fa-solid fa-circle-exclamation"></i>

            <span>
                <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8"); ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- =========================
         TITLE
    ========================= -->

    <div class="section-title">

        <h2>
            نحن <span>نسمعك</span>
        </h2>

        <p>
            تواصل مع فريق المدينة الذكية من خلال القنوات الرقمية المتاحة
        </p>

    </div>



    <!-- =========================
         CONTACT GRID
    ========================= -->

    <div class="contact-grid">


        <!-- INFO -->

        <div class="info-card">

            <h3>
                مركز التواصل
            </h3>

            <p>
                يمكنك التواصل مع فريق المدينة الذكية
                للحصول على المساعدة أو تقديم الملاحظات
                أو الاستفسارات المتعلقة بالخدمات.
            </p>


            <div class="info-item">

                <div class="info-icon">

                    <i class="fa-solid fa-location-dot"></i>

                </div>

                <div>

                    <h4>
                        الموقع
                    </h4>

                    <p>
                        مركز المدينة الذكية
                    </p>

                </div>

            </div>


            <div class="info-item">

                <div class="info-icon">

                    <i class="fa-solid fa-phone"></i>

                </div>

                <div>

                    <h4>
                        الهاتف
                    </h4>

                    <p>
                        0000 123 059
                    </p>

                </div>

            </div>


            <div class="info-item">

                <div class="info-icon">

                    <i class="fa-solid fa-envelope"></i>

                </div>

                <div>

                    <h4>
                        البريد الإلكتروني
                    </h4>

                    <p>
                        info@smartcity.local
                    </p>

                </div>

            </div>


            <div class="info-item">

                <div class="info-icon">

                    <i class="fa-solid fa-clock"></i>

                </div>

                <div>

                    <h4>
                        أوقات العمل
                    </h4>

                    <p>
                        الأحد - الخميس
                        <br>
                        08:00 صباحًا - 04:00 مساءً
                    </p>

                </div>

            </div>


            <div class="emergency-box">

                <h4>

                    <i class="fa-solid fa-triangle-exclamation"></i>

                    حالات الطوارئ

                </h4>

                <p>
                    في الحالات الطارئة استخدم قسم
                    الأمن والطوارئ في المدينة للوصول
                    إلى الخدمات العاجلة.
                </p>

            </div>

        </div>



        <!-- FORM -->

        <div class="form-card">

            <h3>
                أرسل لنا رسالة
            </h3>

            <p>
                سيتم تسجيل رسالتك في نظام المدينة
                وتحويلها إلى القسم المختص.
            </p>


            <form method="POST" action="">


                <!-- USER INFO -->

                <div class="form-row">


                    <div class="form-group">

                        <label>

                            <i class="fa-solid fa-user"></i>

                            الاسم

                        </label>


                        <input
                            type="text"
                            value="<?php echo htmlspecialchars($userName, ENT_QUOTES, "UTF-8"); ?>"
                            readonly
                        >

                    </div>



                    <div class="form-group">

                        <label>

                            <i class="fa-solid fa-envelope"></i>

                            البريد الإلكتروني

                        </label>


                        <input
                            type="email"
                            value="<?php echo htmlspecialchars($userEmail, ENT_QUOTES, "UTF-8"); ?>"
                            readonly
                        >

                    </div>


                </div>



                <!-- TYPE + DEPARTMENT -->

                <div class="form-row">


                    <div class="form-group">

                        <label>

                            <i class="fa-solid fa-list"></i>

                            نوع الرسالة

                        </label>


                        <select
                            name="message_type"
                            required
                        >

                            <option value="">
                                اختر نوع الرسالة
                            </option>

                            <option value="استفسار">
                                استفسار
                            </option>

                            <option value="شكوى">
                                شكوى
                            </option>

                            <option value="اقتراح">
                                اقتراح
                            </option>

                            <option value="بلاغ">
                                بلاغ
                            </option>

                            <option value="مساعدة">
                                طلب مساعدة
                            </option>

                        </select>

                    </div>



                    <div class="form-group">

                        <label>

                            <i class="fa-solid fa-building"></i>

                            القسم المختص

                        </label>


                        <select
                            name="department"
                            required
                        >

                            <option value="">
                                اختر القسم
                            </option>

                            <option value="المنطقة السكنية">
                                المنطقة السكنية
                            </option>

                            <option value="المنطقة الصحية">
                                المنطقة الصحية
                            </option>

                            <option value="منطقة التعليم">
                                منطقة التعليم
                            </option>

                            <option value="النقل والمرور">
                                النقل والمرور
                            </option>

                            <option value="المنطقة التجارية">
                                المنطقة التجارية
                            </option>

                            <option value="المنطقة البيئية">
                                المنطقة البيئية
                            </option>

                            <option value="الأمن والطوارئ">
                                الأمن والطوارئ
                            </option>

                            <option value="مركز المدينة">
                                مركز المدينة
                            </option>

                        </select>

                    </div>


                </div>



                <!-- MESSAGE -->

                <div class="form-group">

                    <label>

                        <i class="fa-solid fa-message"></i>

                        الرسالة

                    </label>


                    <textarea
                        name="message"
                        placeholder="اكتب رسالتك أو استفسارك هنا..."
                        required
                    ></textarea>

                </div>



                <!-- SEND -->

                <button
                    type="submit"
                    class="send-button"
                >

                    <i class="fa-solid fa-paper-plane"></i>

                    إرسال الرسالة

                </button>


                <div class="security-note">

                    <i class="fa-solid fa-shield-halved"></i>

                    بياناتك محفوظة ضمن نظام المدينة الذكية

                </div>


            </form>

        </div>

    </div>



    <!-- =========================
         CHANNELS
    ========================= -->

    <section class="channels">


        <div class="section-title">

            <h2>
                قنوات <span>التواصل</span>
            </h2>

            <p>
                طرق متعددة للوصول إلى خدمات المدينة
            </p>

        </div>


        <div class="channel-grid">


            <div class="channel-card">

                <div class="channel-icon">

                    <i class="fa-solid fa-headset"></i>

                </div>

                <h4>
                    الدعم الذكي
                </h4>

                <p>
                    احصل على المساعدة والإرشادات
                    المتعلقة بخدمات المدينة.
                </p>

            </div>



            <div class="channel-card">

                <div class="channel-icon">

                    <i class="fa-solid fa-file-circle-check"></i>

                </div>

                <h4>
                    الطلبات الموحدة
                </h4>

                <p>
                    تابع طلباتك وخدماتك الرقمية
                    من مكان واحد.
                </p>

            </div>



            <div class="channel-card">

                <div class="channel-icon">

                    <i class="fa-solid fa-bell"></i>

                </div>

                <h4>
                    التنبيهات
                </h4>

                <p>
                    استقبل آخر التحديثات المتعلقة
                    بطلباتك وخدمات المدينة.
                </p>

            </div>


        </div>

    </section>



    <!-- =========================
         LOCATION
    ========================= -->

    <section class="location">


        <div class="section-title">

            <h2>
                مركز <span>المدينة</span>
            </h2>

            <p>
                تواصل معنا رقميًا من أي مكان
            </p>

        </div>


        <div class="location-card">

            <div class="location-content">

                <i class="fa-solid fa-location-crosshairs"></i>

                <h3>
                    مركز المدينة الذكية
                </h3>

                <p>
                    جميع الخدمات الرقمية في مكان واحد
                </p>

            </div>

        </div>

    </section>


</main>



<!-- =========================
     FOOTER
========================= -->

<footer>

    © 2026

    <strong>
        SMART CITY
    </strong>

    — جميع الحقوق محفوظة

</footer>


</body>

</html>

<?php

$conn->close();

?>