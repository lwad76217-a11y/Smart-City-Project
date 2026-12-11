<?php
session_start();
$conn = new mysqli("localhost", "root", "", "smartcity");
if ($conn->connect_error) { die("فشل الاتصال بقاعدة البيانات."); }
$conn->set_charset("utf8mb4");
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "يرجى تعبئة البريد الإلكتروني وكلمة المرور.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, role, password, phone FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $passwordCorrect = password_verify($password, $user["password"]);
            // توافق مع الحسابات القديمة التي قد تكون كلمات مرورها غير مشفرة.
            if (!$passwordCorrect && hash_equals((string)$user["password"], (string)$password)) {
                $passwordCorrect = true;
            }

            if ($passwordCorrect) {
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["name"];
                $_SESSION["user_email"] = $user["email"];
                $_SESSION["user_role"] = $user["role"];
                header("Location: index.php");
                exit;
            } else {
                $error = "كلمة المرور غير صحيحة.";
            }
        } else {
            $pending = $conn->prepare("SELECT id FROM pending_email_verifications WHERE email = ? LIMIT 1");
            if ($pending) {
                $pending->bind_param("s", $email);
                $pending->execute();
                $isPending = $pending->get_result()->num_rows > 0;
                $pending->close();
            } else {
                $isPending = false;
            }
            $error = $isPending
                ? "بريدك لم يتم تأكيده بعد. أكملي التحقق من البريد الإلكتروني أولًا."
                : "البريد الإلكتروني غير مسجل.";
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تسجيل الدخول | المدينة الذكية</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, #12354b 0%, transparent 35%),
                radial-gradient(circle at bottom left, #062536 0%, transparent 40%),
                #020c14;
            color: white;
            overflow-x: hidden;
        }

        /* الصفحة الرئيسية */

        .login-wrapper {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
        }

        /* =========================
           قسم صورة المدينة
        ========================= */

        .city-section {
            position: relative;
            min-height: 650px;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2, 15, 25, 0.08),
                    rgba(2, 15, 25, 0.55)
                ),
                url("images/login-city.jpg");

            background-size: cover;
            background-position: center;

            overflow: hidden;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .city-section::before {
            content: "";
            position: absolute;
            inset: 0;

            background:
                linear-gradient(
                    180deg,
                    rgba(2, 12, 20, 0.05),
                    rgba(2, 12, 20, 0.75)
                );

            z-index: 1;
        }

        .city-section::after {
            content: "";
            position: absolute;

            width: 500px;
            height: 500px;

            background: rgba(53, 217, 255, 0.13);

            border-radius: 50%;

            filter: blur(80px);

            top: -150px;
            left: -150px;

            animation: glowMove 7s infinite alternate;

            z-index: 1;
        }

        @keyframes glowMove {

            from {
                transform: translate(0, 0);
            }

            to {
                transform: translate(120px, 100px);
            }
        }

        .city-content {
            position: relative;
            z-index: 2;

            width: 80%;
            max-width: 650px;

            text-align: center;

            animation: fadeUp 1s ease;
        }

        @keyframes fadeUp {

            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .smart-badge {
            display: inline-flex;

            align-items: center;
            gap: 10px;

            padding: 10px 20px;

            border: 1px solid rgba(53, 217, 255, 0.5);

            background: rgba(3, 25, 38, 0.65);

            backdrop-filter: blur(10px);

            border-radius: 50px;

            color: #35d9ff;

            font-size: 14px;
            font-weight: bold;

            margin-bottom: 25px;

            box-shadow:
                0 0 25px rgba(53, 217, 255, 0.15);
        }

        .smart-badge i {
            font-size: 17px;
        }

        .city-content h1 {
            font-size: clamp(38px, 5vw, 68px);

            margin-bottom: 20px;

            line-height: 1.2;

            font-weight: 800;

            text-shadow:
                0 0 25px rgba(53, 217, 255, 0.35);
        }

        .city-content h1 span {
            color: #35d9ff;
        }

        .city-content p {
            font-size: 18px;

            line-height: 2;

            color: rgba(255, 255, 255, 0.86);

            max-width: 570px;

            margin: auto;
        }

        .city-features {

            display: flex;

            justify-content: center;

            gap: 25px;

            margin-top: 40px;

            flex-wrap: wrap;
        }

        .city-feature {

            display: flex;

            align-items: center;

            gap: 8px;

            color: rgba(255, 255, 255, 0.9);

            font-size: 14px;
        }

        .city-feature i {

            color: #35d9ff;

            font-size: 17px;
        }

        /* =========================
           قسم تسجيل الدخول
        ========================= */

        .login-section {

            min-height: 100vh;

            display: flex;

            align-items: center;

            justify-content: center;

            padding: 40px;

            background:
                linear-gradient(
                    145deg,
                    rgba(8, 29, 42, 0.98),
                    rgba(2, 14, 23, 0.99)
                );

            position: relative;
        }

        .login-section::before {

            content: "";

            position: absolute;

            width: 250px;
            height: 250px;

            background: rgba(53, 217, 255, 0.08);

            border-radius: 50%;

            filter: blur(60px);

            bottom: -80px;
            right: -80px;
        }

        .login-box {

            width: 100%;
            max-width: 440px;

            position: relative;
            z-index: 2;

            animation: loginAppear 0.9s ease;
        }

        @keyframes loginAppear {

            from {
                opacity: 0;
                transform: translateX(30px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .logo {

            width: 70px;
            height: 70px;

            border-radius: 20px;

            display: flex;

            align-items: center;
            justify-content: center;

            margin-bottom: 25px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #168bb2
                );

            color: white;

            font-size: 30px;

            box-shadow:
                0 0 35px rgba(53, 217, 255, 0.25);
        }

        .login-box h2 {

            font-size: 34px;

            margin-bottom: 10px;

            font-weight: 800;
        }

        .login-box .subtitle {

            color: #8fa6b5;

            font-size: 15px;

            line-height: 1.8;

            margin-bottom: 30px;
        }

        /* رسالة الخطأ */

        .error-message {

            background: rgba(255, 70, 70, 0.1);

            border: 1px solid rgba(255, 80, 80, 0.35);

            color: #ff8f8f;

            padding: 13px 15px;

            border-radius: 12px;

            margin-bottom: 20px;

            display: flex;

            align-items: center;

            gap: 10px;

            font-size: 14px;
        }

        /* الحقول */

        .input-group {

            margin-bottom: 20px;
        }

        .input-group label {

            display: block;

            margin-bottom: 9px;

            color: #dceaf0;

            font-size: 14px;

            font-weight: 600;
        }

        .input-wrapper {

            position: relative;
        }

        .input-wrapper i {

            position: absolute;

            right: 17px;

            top: 50%;

            transform: translateY(-50%);

            color: #5f8292;

            font-size: 17px;

            pointer-events: none;
        }

        .input-wrapper input {

            width: 100%;

            height: 55px;

            border: 1px solid rgba(122, 165, 184, 0.2);

            border-radius: 13px;

            background: rgba(255, 255, 255, 0.045);

            color: white;

            outline: none;

            padding: 0 48px 0 16px;

            font-size: 15px;

            transition: 0.3s;
        }

        .input-wrapper input::placeholder {

            color: #66808d;
        }

        .input-wrapper input:focus {

            border-color: #35d9ff;

            background: rgba(53, 217, 255, 0.05);

            box-shadow:
                0 0 0 4px rgba(53, 217, 255, 0.08),
                0 0 25px rgba(53, 217, 255, 0.08);
        }

        .input-wrapper input:focus + i {

            color: #35d9ff;
        }

        /* زر تسجيل الدخول */

        .login-button {

            width: 100%;

            height: 57px;

            border: none;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #148db4
                );

            color: white;

            font-size: 16px;

            font-weight: 800;

            cursor: pointer;

            margin-top: 8px;

            transition: 0.3s;

            box-shadow:
                0 10px 30px rgba(53, 217, 255, 0.18);
        }

        .login-button:hover {

            transform: translateY(-2px);

            box-shadow:
                0 15px 35px rgba(53, 217, 255, 0.3);
        }

        .login-button:active {

            transform: translateY(0);
        }

        .login-button i {

            margin-left: 8px;
        }

        /* التسجيل */

        .register-text {

            text-align: center;

            color: #8097a3;

            margin-top: 25px;

            font-size: 14px;
        }

        .register-text a {

            color: #35d9ff;

            text-decoration: none;

            font-weight: bold;

            transition: 0.3s;
        }

        .register-text a:hover {

            color: white;
        }

        /* العودة */

        .back-home {

            display: flex;

            justify-content: center;

            align-items: center;

            gap: 8px;

            margin-top: 22px;

            color: #718b98;

            text-decoration: none;

            font-size: 13px;

            transition: 0.3s;
        }

        .back-home:hover {

            color: #35d9ff;
        }

        /* ملاحظة الأمان */

        .security-note {

            margin-top: 30px;

            padding-top: 20px;

            border-top: 1px solid rgba(255, 255, 255, 0.07);

            display: flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            color: #647d89;

            font-size: 12px;
        }

        .security-note i {

            color: #35d9ff;
        }

        /* =========================
           الموبايل
        ========================= */

        @media (max-width: 950px) {

            .login-wrapper {

                grid-template-columns: 1fr;
            }

            .city-section {

                min-height: 420px;
            }

            .login-section {

                min-height: auto;

                padding: 50px 25px;
            }

            .city-content {

                width: 90%;
            }
        }

        @media (max-width: 600px) {

            .city-section {

                min-height: 350px;
            }

            .city-content h1 {

                font-size: 38px;
            }

            .city-content p {

                font-size: 14px;
            }

            .city-features {

                gap: 12px;
            }

            .city-feature {

                font-size: 12px;
            }

            .login-section {

                padding: 35px 20px;
            }

            .login-box h2 {

                font-size: 28px;
            }
        }

    </style>

</head>

<body>

    <div class="login-wrapper">

        <!-- =========================
             صورة المدينة
        ========================= -->

        <section class="city-section">

            <div class="city-content">

                <div class="smart-badge">

                    <i class="fa-solid fa-city"></i>

                    SMART CITY

                </div>

                <h1>

                    أهلاً بك في
                    <span>مدينتك الذكية</span>

                </h1>

                <p>

                    سجّل دخولك للوصول إلى خدمات المدينة الذكية
                    وإدارة طلباتك والاستفادة من الخدمات الرقمية
                    في مكان واحد.

                </p>

                <div class="city-features">

                    <div class="city-feature">

                        <i class="fa-solid fa-bolt"></i>

                        خدمات ذكية

                    </div>

                    <div class="city-feature">

                        <i class="fa-solid fa-map-location-dot"></i>

                        مدينة متصلة

                    </div>

                    <div class="city-feature">

                        <i class="fa-solid fa-shield-halved"></i>

                        أمان وحماية

                    </div>

                </div>

            </div>

        </section>


        <!-- =========================
             تسجيل الدخول
        ========================= -->

        <section class="login-section">

            <div class="login-box">

                <div class="logo">

                    <i class="fa-solid fa-city"></i>

                </div>

                <h2>
                    تسجيل الدخول
                </h2>

                <p class="subtitle">

                    ادخل إلى حسابك للوصول إلى خدمات
                    المدينة الذكية.

                </p>


                <?php if ($error !== ""): ?>

                    <div class="error-message">

                        <i class="fa-solid fa-circle-exclamation"></i>

                        <span>
                            <?php echo htmlspecialchars($error); ?>
                        </span>

                    </div>

                <?php endif; ?>


                <form method="POST" action="">

                    <!-- البريد -->

                    <div class="input-group">

                        <label for="email">
                            البريد الإلكتروني
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="example@email.com"
                                value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                                required
                            >

                            <i class="fa-solid fa-envelope"></i>

                        </div>

                    </div>


                    <!-- كلمة المرور -->

                    <div class="input-group">

                        <label for="password">
                            كلمة المرور
                        </label>

                        <div class="input-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="أدخل كلمة المرور"
                                required
                            >

                            <i class="fa-solid fa-lock"></i>

                        </div>

                    </div>


                    <!-- زر الدخول -->

                    <button
                        type="submit"
                        class="login-button"
                    >

                        <i class="fa-solid fa-right-to-bracket"></i>

                        تسجيل الدخول

                    </button>

                </form>


                <!-- التسجيل -->

                <div class="register-text">

                    ليس لديك حساب؟

                    <a href="register.php">
                        إنشاء حساب جديد
                    </a>

                </div>


                <!-- العودة -->

                <a
                    href="index.php"
                    class="back-home"
                >

                    <i class="fa-solid fa-arrow-right"></i>

                    العودة إلى الصفحة الرئيسية

                </a>


                <!-- الأمان -->

                <div class="security-note">

                    <i class="fa-solid fa-shield-halved"></i>

                    بياناتك محمية ويتم التعامل معها بأمان

                </div>

            </div>

        </section>

    </div>

</body>

</html>