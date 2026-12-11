<?php
session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT id, name, email, role, phone
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$roleNames = [
    "citizen" => "مواطن",
    "employee" => "موظف",
    "admin" => "مدير النظام"
];

$roleName = $roleNames[$user["role"]] ?? "مستخدم";

$name = htmlspecialchars($user["name"] ?? "", ENT_QUOTES, "UTF-8");
$email = htmlspecialchars($user["email"] ?? "", ENT_QUOTES, "UTF-8");
$phone = htmlspecialchars($user["phone"] ?? "غير مضاف", ENT_QUOTES, "UTF-8");

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requestResult = $stmt->get_result()->fetch_assoc();
$totalRequests = (int) ($requestResult["total"] ?? 0);

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>الملف الشخصي | المدينة الذكية</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Cairo", sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(circle at 20% 20%, rgba(0, 210, 255, .10), transparent 30%),
                radial-gradient(circle at 80% 80%, rgba(52, 152, 219, .10), transparent 30%),
                linear-gradient(135deg, #06111f, #0a1d31 50%, #071522);
            color: #fff;
            overflow-x: hidden;
        }

        /* الخلفية */
        .background-glow {
            position: fixed;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            background: rgba(0, 212, 255, .08);
            filter: blur(80px);
            top: -180px;
            right: -150px;
            pointer-events: none;
        }

        .background-glow-two {
            position: fixed;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            background: rgba(46, 134, 222, .08);
            filter: blur(90px);
            bottom: -180px;
            left: -120px;
            pointer-events: none;
        }

        /* الشريط العلوي */
        .topbar {
            height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 45px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            background: rgba(5, 18, 32, .72);
            backdrop-filter: blur(16px);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #16d9ff, #2477ff);
            box-shadow: 0 0 25px rgba(22, 217, 255, .30);
            font-size: 20px;
        }

        .brand-text strong {
            display: block;
            font-size: 17px;
        }

        .brand-text span {
            display: block;
            color: #7e9bb4;
            font-size: 11px;
            letter-spacing: 1px;
        }

        .back-btn {
            color: #d8edf8;
            text-decoration: none;
            border: 1px solid rgba(255,255,255,.10);
            background: rgba(255,255,255,.04);
            padding: 10px 17px;
            border-radius: 12px;
            transition: .25s;
        }

        .back-btn:hover {
            border-color: rgba(22,217,255,.45);
            background: rgba(22,217,255,.08);
            transform: translateY(-2px);
        }

        /* المحتوى */
        .page {
            width: min(1100px, calc(100% - 40px));
            margin: 45px auto 70px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 35px;
        }

        .page-title .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 14px;
            border: 1px solid rgba(22,217,255,.22);
            background: rgba(22,217,255,.07);
            color: #62ddff;
            border-radius: 30px;
            font-size: 12px;
            margin-bottom: 14px;
        }

        .page-title h1 {
            font-size: clamp(30px, 5vw, 46px);
            margin-bottom: 8px;
        }

        .page-title p {
            color: #8da7bb;
            font-size: 14px;
        }

        /* البطاقة الرئيسية */
        .profile-card {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 28px;
            background: rgba(8, 27, 45, .78);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 28px;
            padding: 28px;
            box-shadow: 0 25px 70px rgba(0,0,0,.25);
            backdrop-filter: blur(18px);
        }

        /* الجانب */
        .profile-side {
            border-radius: 22px;
            padding: 30px 22px;
            background:
                radial-gradient(circle at 50% 0%, rgba(22,217,255,.15), transparent 42%),
                rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
            text-align: center;
        }

        .avatar {
            width: 112px;
            height: 112px;
            margin: 5px auto 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            color: #fff;
            background: linear-gradient(145deg, #123e60, #0b263d);
            border: 2px solid rgba(45,217,255,.65);
            box-shadow:
                0 0 0 8px rgba(22,217,255,.05),
                0 0 35px rgba(22,217,255,.18);
        }

        .profile-side h2 {
            font-size: 23px;
            margin-bottom: 7px;
        }

        .role {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #65ddff;
            background: rgba(22,217,255,.08);
            border: 1px solid rgba(22,217,255,.18);
            border-radius: 20px;
            padding: 6px 13px;
            font-size: 12px;
        }

        .side-line {
            height: 1px;
            background: rgba(255,255,255,.08);
            margin: 25px 0;
        }

        .city-member {
            color: #7993a8;
            font-size: 12px;
            line-height: 1.9;
        }

        /* البيانات */
        .profile-info {
            padding: 5px;
        }

        .section-heading {
            margin-bottom: 20px;
        }

        .section-heading h3 {
            font-size: 21px;
            margin-bottom: 5px;
        }

        .section-heading p {
            color: #7993a8;
            font-size: 12px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .info-item {
            padding: 19px;
            border-radius: 17px;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
            transition: .25s;
        }

        .info-item:hover {
            transform: translateY(-3px);
            border-color: rgba(22,217,255,.20);
            background: rgba(22,217,255,.045);
        }

        .info-label {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #7895aa;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .info-label i {
            color: #3edbff;
        }

        .info-value {
            color: #f1f8fc;
            font-size: 15px;
            font-weight: 600;
            word-break: break-word;
        }

        /* الإحصائيات */
        .stats {
            margin-top: 25px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .stat {
            padding: 18px;
            border-radius: 17px;
            background: rgba(255,255,255,.035);
            border: 1px solid rgba(255,255,255,.07);
        }

        .stat i {
            color: #48ddff;
            margin-bottom: 10px;
        }

        .stat strong {
            display: block;
            font-size: 23px;
        }

        .stat span {
            color: #7895aa;
            font-size: 11px;
        }

        /* الأزرار */
        .actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .action-btn {
            flex: 1;
            text-decoration: none;
            text-align: center;
            padding: 13px 15px;
            border-radius: 14px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            transition: .25s;
        }

        .action-primary {
            color: #06111f;
            background: linear-gradient(135deg, #54e4ff, #248bff);
            box-shadow: 0 10px 25px rgba(36,139,255,.18);
        }

        .action-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(36,139,255,.28);
        }

        .action-secondary {
            color: #d8edf8;
            border: 1px solid rgba(255,255,255,.10);
            background: rgba(255,255,255,.04);
        }

        .action-secondary:hover {
            transform: translateY(-2px);
            border-color: rgba(22,217,255,.35);
        }

        /* Responsive */
        @media (max-width: 800px) {
            .topbar {
                padding: 0 18px;
            }

            .profile-card {
                grid-template-columns: 1fr;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 500px) {
            .page {
                width: min(100% - 22px, 1100px);
                margin-top: 25px;
            }

            .profile-card {
                padding: 15px;
                border-radius: 22px;
            }

            .actions {
                flex-direction: column;
            }

            .brand-text {
                display: none;
            }

            .back-btn span {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="background-glow"></div>
<div class="background-glow-two"></div>

<header class="topbar">

    <div class="brand">
        <div class="brand-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <div class="brand-text">
            <strong>المدينة الذكية</strong>
            <span>SMART CITY</span>
        </div>
    </div>

    <a href="index.php" class="back-btn">
        <i class="fa-solid fa-house"></i>
        <span>العودة للرئيسية</span>
    </a>

</header>

<main class="page">

    <div class="page-title">

        <div class="badge">
            <i class="fa-solid fa-user"></i>
            الملف الشخصي
        </div>

        <h1>حسابك في المدينة الذكية</h1>

        <p>
            جميع معلومات حسابك وخدماتك الرقمية في مكان واحد
        </p>

    </div>

    <section class="profile-card">

        <!-- الجانب الشخصي -->
        <aside class="profile-side">

            <div class="avatar">
                <i class="fa-solid fa-user"></i>
            </div>

            <h2><?php echo $name; ?></h2>

            <div class="role">
                <i class="fa-solid fa-shield-halved"></i>
                <?php echo htmlspecialchars($roleName, ENT_QUOTES, "UTF-8"); ?>
            </div>

            <div class="side-line"></div>

            <p class="city-member">
                <i class="fa-solid fa-circle-check"></i>
                حساب نشط في المدينة الذكية
                <br>
                يمكنك استخدام الخدمات الرقمية
                ومتابعة طلباتك من مكان واحد.
            </p>

        </aside>

        <!-- المعلومات -->
        <div class="profile-info">

            <div class="section-heading">
                <h3>معلومات الحساب</h3>
                <p>البيانات المسجلة في نظام المدينة الذكية</p>
            </div>

            <div class="info-grid">

                <div class="info-item">
                    <div class="info-label">
                        <i class="fa-solid fa-user"></i>
                        الاسم الكامل
                    </div>

                    <div class="info-value">
                        <?php echo $name; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fa-solid fa-envelope"></i>
                        البريد الإلكتروني
                    </div>

                    <div class="info-value">
                        <?php echo $email; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fa-solid fa-phone"></i>
                        رقم الهاتف
                    </div>

                    <div class="info-value">
                        <?php echo $phone; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fa-solid fa-id-badge"></i>
                        نوع الحساب
                    </div>

                    <div class="info-value">
                        <?php echo htmlspecialchars($roleName, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                </div>

            </div>

            <div class="stats">

                <div class="stat">
                    <i class="fa-solid fa-file-circle-check"></i>
                    <strong><?php echo $totalRequests; ?></strong>
                    <span>إجمالي الطلبات</span>
                </div>

                <div class="stat">
                    <i class="fa-solid fa-city"></i>
                    <strong>1</strong>
                    <span>حساب في المدينة</span>
                </div>

                <div class="stat">
                    <i class="fa-solid fa-circle-check"></i>
                    <strong>نشط</strong>
                    <span>حالة الحساب</span>
                </div>

            </div>

            <div class="actions">

                <a href="requests.php" class="action-btn action-primary">
                    <i class="fa-solid fa-file-lines"></i>
                    متابعة طلباتي
                </a>

                <a href="index.php" class="action-btn action-secondary">
                    <i class="fa-solid fa-arrow-right"></i>
                    العودة للمدينة
                </a>

            </div>

        </div>

    </section>

</main>

</body>
</html>
