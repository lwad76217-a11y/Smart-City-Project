<?php
session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");
if ($conn->connect_error) {
    die("تعذر الاتصال بقاعدة البيانات. يرجى المحاولة لاحقًا.");
}
$conn->set_charset("utf8mb4");

$success = "";
$error = "";
$emailSent = false;

$accountCreated = false;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["verify_code"])) {
    // التحقق من الرمز في نفس صفحة التسجيل
    $email = $_SESSION["pending_email"] ?? "";
    $code = trim($_POST["verification_code"] ?? "");

    if ($email === "") {
        $error = "انتهت جلسة التحقق. يرجى التسجيل مرة أخرى.";
    } elseif (!preg_match('/^\d{6}$/', $code)) {
        $error = "أدخلي رمز التحقق المكوّن من 6 أرقام.";
        $emailSent = true;
    } else {
        $pending = $conn->prepare("SELECT id, name, email, phone, password, verification_code_hash, expires_at FROM pending_registrations WHERE email = ? LIMIT 1");
        $pending->bind_param("s", $email);
        $pending->execute();
        $pendingResult = $pending->get_result();
        $pendingRow = $pendingResult->fetch_assoc();
        $pending->close();

        if (!$pendingRow) {
            $error = "لم نعثر على طلب التسجيل. يرجى التسجيل مرة أخرى.";
            unset($_SESSION["pending_email"]);
        } elseif (strtotime($pendingRow["expires_at"]) < time()) {
            $error = "انتهت صلاحية الرمز. يرجى التسجيل مرة أخرى للحصول على رمز جديد.";
            $emailSent = true;
        } elseif (!password_verify($code, $pendingRow["verification_code_hash"])) {
            $error = "رمز التحقق غير صحيح. حاولي مرة أخرى.";
            $emailSent = true;
        } else {
            $insert = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'citizen')");
            $insert->bind_param("ssss", $pendingRow["name"], $pendingRow["email"], $pendingRow["phone"], $pendingRow["password"]);

            if ($insert->execute()) {
                $insert->close();
                $delete = $conn->prepare("DELETE FROM pending_registrations WHERE email = ?");
                $delete->bind_param("s", $email);
                $delete->execute();
                $delete->close();
                unset($_SESSION["pending_email"]);
                $success = "تم التحقق من بريدك الإلكتروني وإنشاء حسابك بنجاح! يمكنك الآن تسجيل الدخول.";
                $accountCreated = true;
            } else {
                $insert->close();
                $error = "تعذر إنشاء الحساب. قد يكون البريد مسجلًا بالفعل؛ حاولي تسجيل الدخول.";
                $emailSent = true;
            }
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" || $phone === "" || $password === "" || $confirm_password === "") {
        $error = "يرجى تعبئة جميع الحقول.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "يرجى إدخال بريد إلكتروني صحيح.";
    } elseif ($password !== $confirm_password) {
        $error = "كلمتا المرور غير متطابقتين.";
    } elseif (strlen($password) < 6) {
        $error = "كلمة المرور يجب أن تكون 6 أحرف على الأقل.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $alreadyRegistered = $check->get_result()->num_rows > 0;
        $check->close();

        if ($alreadyRegistered) {
            $error = "هذا البريد الإلكتروني مسجل مسبقًا.";
        } else {
            $verificationCode = (string) random_int(100000, 999999);
            $codeHash = password_hash($verificationCode, PASSWORD_DEFAULT);
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $expiresAt = date("Y-m-d H:i:s", time() + 15 * 60);

            $pending = $conn->prepare("INSERT INTO pending_registrations (name, email, phone, password, verification_code_hash, expires_at) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), phone = VALUES(phone), password = VALUES(password), verification_code_hash = VALUES(verification_code_hash), expires_at = VALUES(expires_at), created_at = CURRENT_TIMESTAMP");
            $pending->bind_param("ssssss", $name, $email, $phone, $hashedPassword, $codeHash, $expiresAt);

            if (!$pending->execute()) {
                $error = "تعذر تجهيز التسجيل. يرجى المحاولة مرة أخرى.";
                $pending->close();
            } else {
                $pending->close();
                try {
                    require_once __DIR__ . "/vendor/autoload.php";
                    require_once __DIR__ . "/mail_config.php";

                    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host = MAIL_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = MAIL_USERNAME;
                    $mail->Password = MAIL_PASSWORD;
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = MAIL_PORT;
                    $mail->CharSet = "UTF-8";
                    $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
                    $mail->addAddress($email, $name);
                    $mail->isHTML(true);
                    $mail->Subject = "رمز التحقق من البريد - المدينة الذكية";
                    $safeName = htmlspecialchars($name, ENT_QUOTES, "UTF-8");
                    $mail->Body = "<div dir='rtl' style='font-family:Arial,sans-serif;line-height:1.9;color:#123;'><h2 style='color:#159cc5;'>مرحبًا {$safeName}</h2><p>رمز التحقق الخاص بك لإنشاء حساب في منصة المدينة الذكية هو:</p><div style='font-size:30px;font-weight:bold;letter-spacing:8px;color:#159cc5;'>{$verificationCode}</div><p>صلاحية الرمز 15 دقيقة. إذا لم تطلب إنشاء الحساب، فتجاهل هذه الرسالة.</p></div>";
                    $mail->AltBody = "رمز التحقق الخاص بك هو: " . $verificationCode . ". صلاحية الرمز 15 دقيقة.";
                    $mail->send();

                    $_SESSION["pending_email"] = $email;
                    $success = "أرسلنا رمز التحقق إلى بريدك الإلكتروني. أدخليه هنا لإكمال إنشاء الحساب.";
                    $emailSent = true;
                } catch (Throwable $e) {
                    $deletePending = $conn->prepare("DELETE FROM pending_registrations WHERE email = ?");
                    $deletePending->bind_param("s", $email);
                    $deletePending->execute();
                    $deletePending->close();
                    $error = "تعذر إرسال رسالة التحقق. تأكدي من إعدادات البريد والإنترنت ثم حاولي مرة أخرى.";
                }
            }
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إنشاء حساب - المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top right, rgba(53,217,255,.12), transparent 35%),
                radial-gradient(circle at bottom left, rgba(0,120,180,.12), transparent 35%),
                #031019;
            color: white;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 30px;
        }

        .register-container {
            width: 100%;
            max-width: 520px;

            background: rgba(7, 25, 37, .92);

            border: 1px solid rgba(53,217,255,.25);

            border-radius: 25px;

            padding: 40px;

            box-shadow:
                0 20px 70px rgba(0,0,0,.5),
                0 0 35px rgba(53,217,255,.08);

            backdrop-filter: blur(15px);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            width: 75px;
            height: 75px;

            margin: auto;
            margin-bottom: 15px;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(53,217,255,.08);

            border: 1px solid rgba(53,217,255,.35);

            color: #35d9ff;

            font-size: 32px;

            box-shadow: 0 0 30px rgba(53,217,255,.15);
        }

        .logo h1 {
            color: #35d9ff;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .logo p {
            color: #9bb0bd;
            font-size: 14px;
        }

        .message {
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .error {
            background: rgba(255, 70, 90, .10);
            border: 1px solid rgba(255, 70, 90, .35);
            color: #ff8d9b;
        }

        .success {
            background: rgba(50, 220, 150, .10);
            border: 1px solid rgba(50, 220, 150, .35);
            color: #70e8b5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #dceaf0;
            font-size: 14px;
        }

        .input-box {
            position: relative;
        }

        .input-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);

            color: #35d9ff;

            pointer-events: none;
        }

        .input-box input {
            width: 100%;

            padding: 14px 45px 14px 15px;

            background: #061824;

            border: 1px solid rgba(53,217,255,.18);

            border-radius: 12px;

            color: white;

            outline: none;

            font-size: 15px;

            transition: .3s;
        }

        .input-box input:focus {
            border-color: #35d9ff;

            box-shadow:
                0 0 0 3px rgba(53,217,255,.08);
        }

        .input-box input::placeholder {
            color: #637986;
        }

        .register-btn {
            width: 100%;

            border: none;

            padding: 15px;

            margin-top: 8px;

            border-radius: 12px;

            background: linear-gradient(
                90deg,
                #35d9ff,
                #159cc5
            );

            color: #021019;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;

            transition: .3s;
        }

        .register-btn:hover {
            transform: translateY(-2px);

            box-shadow:
                0 10px 25px rgba(53,217,255,.20);
        }

        .login-link {
            text-align: center;

            margin-top: 25px;

            color: #8ea5b0;

            font-size: 14px;
        }

        .login-link a {
            color: #35d9ff;
            text-decoration: none;
            font-weight: bold;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .back-home {
            display: block;

            text-align: center;

            margin-top: 18px;

            color: #6f8792;

            text-decoration: none;

            font-size: 13px;
        }

        .back-home:hover {
            color: #35d9ff;
        }

        @media (max-width: 600px) {

            body {
                padding: 15px;
            }

            .register-container {
                padding: 25px 20px;
            }

            .logo h1 {
                font-size: 24px;
            }
        }

    </style>
</head>

<body>

<div class="register-container">

    <div class="logo">

        <div class="logo-icon">
            <i class="fa-solid fa-user-plus"></i>
        </div>

        <h1>إنشاء حساب</h1>

        <p>انضم إلى منصة المدينة الذكية</p>

    </div>


    <?php if ($error !== ""): ?>

        <div class="message error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>


    <?php if ($success !== ""): ?>

        <div class="message success">
            <i class="fa-solid fa-circle-check"></i>
            <?php echo htmlspecialchars($success, ENT_QUOTES, "UTF-8"); ?>
        </div>

    <?php endif; ?>

    <?php if ($accountCreated): ?>
        <a href="login.php" class="register-btn" style="display:block;text-align:center;text-decoration:none;">
            الانتقال إلى تسجيل الدخول
        </a>
    <?php elseif (!empty($emailSent)): ?>
        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="verification_code">رمز التحقق المرسل إلى بريدك الإلكتروني</label>
                <div class="input-box">
                    <i class="fa-solid fa-key"></i>
                    <input type="text" id="verification_code" name="verification_code"
                           inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6"
                           placeholder="أدخلي الرمز المكوّن من 6 أرقام" autocomplete="one-time-code" required>
                </div>
            </div>
            <button type="submit" name="verify_code" value="1" class="register-btn">
                <i class="fa-solid fa-circle-check"></i>
                تأكيد الرمز وإنشاء الحساب
            </button>
        </form>
    <?php else: ?>
    <form method="POST" action="register.php">

        <div class="form-group">

            <label>الاسم الكامل</label>

            <div class="input-box">

                <i class="fa-solid fa-user"></i>

                <input
                    type="text"
                    name="name"
                    placeholder="أدخل اسمك الكامل"
                    required
                >

            </div>

        </div>


        <div class="form-group">

            <label>البريد الإلكتروني</label>

            <div class="input-box">

                <i class="fa-solid fa-envelope"></i>

                <input
                    type="email"
                    name="email"
                    placeholder="example@email.com"
                    required
                >

            </div>

        </div>


        <div class="form-group">

            <label>رقم الهاتف</label>

            <div class="input-box">

                <i class="fa-solid fa-phone"></i>

                <input
                    type="text"
                    name="phone"
                    placeholder="أدخل رقم الهاتف"
                    required
                >

            </div>

        </div>


        <div class="form-group">

            <label>كلمة المرور</label>

            <div class="input-box">

                <i class="fa-solid fa-lock"></i>

                <input
                    type="password"
                    name="password"
                    placeholder="أدخل كلمة المرور"
                    required
                >

            </div>

        </div>


        <div class="form-group">

            <label>تأكيد كلمة المرور</label>

            <div class="input-box">

                <i class="fa-solid fa-lock"></i>

                <input
                    type="password"
                    name="confirm_password"
                    placeholder="أعد كتابة كلمة المرور"
                    required
                >

            </div>

        </div>


        <button type="submit" class="register-btn">

            <i class="fa-solid fa-user-plus"></i>

            إنشاء الحساب

        </button>

    </form>
    <?php endif; ?>


    <div class="login-link">

        لديك حساب بالفعل؟
        <a href="login.php">تسجيل الدخول</a>

    </div>


    <a href="index.php" class="back-home">

        <i class="fa-solid fa-arrow-right"></i>

        العودة إلى الصفحة الرئيسية

    </a>

</div>

</body>

</html>