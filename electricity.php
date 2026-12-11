<?php
// ========================================
// SMART CITY - ELECTRICITY SERVICES
// نظام خدمات الكهرباء الذكي
// ========================================

session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$isLoggedIn = isset($_SESSION["user_id"]) && (int)$_SESSION["user_id"] > 0;
$user_id = $isLoggedIn ? (int)$_SESSION["user_id"] : 0;
$user_name = $isLoggedIn ? ($_SESSION["user_name"] ?? "المواطن") : "زائر";

/*
 * إنشاء جداول الكهرباء تلقائيًا إذا لم تكن موجودة.
 * لا يحتاج المواطن إلى إدخال بياناته يدويًا.
 */
$conn->query("
    CREATE TABLE IF NOT EXISTS electricity_consumption (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        consumption DECIMAL(10,2) NOT NULL DEFAULT 0,
        reading_date DATE NOT NULL,
        monthly_limit DECIMAL(10,2) NOT NULL DEFAULT 360,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$conn->query("
    CREATE TABLE IF NOT EXISTS electricity_bills (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        billing_month VARCHAR(30) NOT NULL,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        due_date DATE NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'غير مدفوعة',
        paid_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$conn->query("
    CREATE TABLE IF NOT EXISTS electricity_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        bill_id INT NOT NULL,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(50) NOT NULL DEFAULT 'الدفع الإلكتروني',
        payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(30) NOT NULL DEFAULT 'ناجحة',
        transaction_reference VARCHAR(100) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id),
        INDEX(bill_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

if ($isLoggedIn) {

$message = "";
$message_type = "success";

/*
 * قيمة استهلاك مختلفة لكل مواطن، يتم توليدها تلقائيًا.
 */
$personalConsumption = 150 + (($user_id * 37) % 181);
$monthlyLimit = 360;

/*
 * إنشاء قراءة للمواطن إذا لم تكن موجودة.
 */
$stmt = $conn->prepare("
    SELECT id, consumption, monthly_limit, reading_date
    FROM electricity_consumption
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$consumptionResult = $stmt->get_result();
$consumptionRow = $consumptionResult->fetch_assoc();
$stmt->close();

if (!$consumptionRow) {
    $readingDate = date("Y-m-d");

    $stmt = $conn->prepare("
        INSERT INTO electricity_consumption
        (user_id, consumption, reading_date, monthly_limit)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "idsd",
        $user_id,
        $personalConsumption,
        $readingDate,
        $monthlyLimit
    );
    $stmt->execute();
    $stmt->close();

    $electricityConsumption = $personalConsumption;
    $lastReadingDate = $readingDate;
} else {
    $electricityConsumption = (float)$consumptionRow["consumption"];
    $monthlyLimit = (float)$consumptionRow["monthly_limit"];
    $lastReadingDate = $consumptionRow["reading_date"];
}

$consumptionPercent = min(
    100,
    round(($electricityConsumption / max($monthlyLimit, 1)) * 100)
);

/*
 * فاتورة خاصة بكل مواطن.
 * القيمة تعتمد على user_id ويتم إنشاؤها تلقائيًا.
 */
$personalElectricityBillAmount =
    75.00 + (($user_id * 13) % 221) + 0.70;

$stmt = $conn->prepare("
    SELECT id, billing_month, amount, due_date, status, paid_at
    FROM electricity_bills
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$billResult = $stmt->get_result();
$currentBill = $billResult->fetch_assoc();
$stmt->close();

if (!$currentBill) {
    $defaultMonth = "سبتمبر 2026";
    $defaultDueDate = "2026-09-30";
    $defaultStatus = "غير مدفوعة";

    $stmt = $conn->prepare("
        INSERT INTO electricity_bills
        (user_id, billing_month, amount, due_date, status)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "isdss",
        $user_id,
        $defaultMonth,
        $personalElectricityBillAmount,
        $defaultDueDate,
        $defaultStatus
    );
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        SELECT id, billing_month, amount, due_date, status, paid_at
        FROM electricity_bills
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $currentBill = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/*
 * إذا كانت هناك فاتورة قديمة بالقيمة التجريبية 185.70
 * وغير مدفوعة، نجعلها خاصة بالمواطن.
 */
if ($currentBill && $currentBill["status"] === "غير مدفوعة"
    && (float)$currentBill["amount"] === 185.70) {

    $stmt = $conn->prepare("
        UPDATE electricity_bills
        SET amount = ?
        WHERE id = ? AND user_id = ?
    ");
    $stmt->bind_param(
        "dii",
        $personalElectricityBillAmount,
        $currentBill["id"],
        $user_id
    );
    $stmt->execute();
    $stmt->close();

    $currentBill["amount"] = $personalElectricityBillAmount;
}

/*
 * معالجة خدمات الكهرباء.
 */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    // التحقق من البريد الإلكتروني قبل دفع الفاتورة
    if ($action === "verify_electricity_email") {

        $billId = (int)($_POST["bill_id"] ?? 0);
        $enteredEmail = strtolower(trim($_POST["account_email"] ?? ""));

        if (!$isLoggedIn) {
            $message = "يجب تسجيل الدخول أولًا لإتمام الدفع.";
            $message_type = "error";

        } elseif (!filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
            $message = "يرجى إدخال بريد إلكتروني صحيح.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare("
                SELECT id, email
                FROM users
                WHERE id = ?
                LIMIT 1
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $accountUser = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $accountEmail = strtolower(trim($accountUser["email"] ?? ""));

            if ($accountEmail === "" || $enteredEmail !== $accountEmail) {

                $message = "البريد الإلكتروني غير مطابق للبريد المسجل في حسابك.";
                $message_type = "error";

            } else {

                $stmt = $conn->prepare("
                    SELECT id, amount, status
                    FROM electricity_bills
                    WHERE id = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->bind_param("ii", $billId, $user_id);
                $stmt->execute();
                $billCheck = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$billCheck) {

                    $message = "الفاتورة غير موجودة.";
                    $message_type = "error";

                } elseif ($billCheck["status"] === "مدفوعة") {

                    $message = "هذه الفاتورة مدفوعة مسبقًا.";
                    $message_type = "error";

                } else {

                    $_SESSION["electricity_payment_verified"] = [
                        "bill_id" => $billId,
                        "user_id" => $user_id,
                        "email" => $accountEmail,
                        "verified_at" => time()
                    ];

                    $message = "تم التحقق من البريد الإلكتروني بنجاح. يمكنك الآن تأكيد دفع فاتورة الكهرباء.";
                    $message_type = "success";
                }
            }
        }

    }

    // تأكيد دفع الفاتورة بعد التحقق من البريد الإلكتروني
    elseif ($action === "confirm_electricity_payment") {

        $billId = (int)($_POST["bill_id"] ?? 0);
        $verification = $_SESSION["electricity_payment_verified"] ?? null;

        $verificationReady =
            is_array($verification)
            && (int)($verification["bill_id"] ?? 0) === $billId
            && (int)($verification["user_id"] ?? 0) === $user_id
            && (time() - (int)($verification["verified_at"] ?? 0)) <= 300;

        if (!$isLoggedIn || !$verificationReady) {

            $message = "انتهت صلاحية التحقق من البريد الإلكتروني. يرجى إعادة التحقق.";
            $message_type = "error";

        } else {

            $stmt = $conn->prepare("
                SELECT id, amount, status
                FROM electricity_bills
                WHERE id = ? AND user_id = ?
                LIMIT 1
            ");
            $stmt->bind_param("ii", $billId, $user_id);
            $stmt->execute();
            $billCheck = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$billCheck) {

                $message = "الفاتورة غير موجودة.";
                $message_type = "error";

            } elseif ($billCheck["status"] === "مدفوعة") {

                $message = "هذه الفاتورة مدفوعة مسبقًا.";
                $message_type = "error";

                unset($_SESSION["electricity_payment_verified"]);

            } else {

                $amount = (float)$billCheck["amount"];
                $reference = "ELEC-" . date("YmdHis") . "-" . $user_id;

                $conn->begin_transaction();

                try {

                    $stmt = $conn->prepare("
                        INSERT INTO electricity_payments
                        (bill_id, user_id, amount, payment_method, status, transaction_reference)
                        VALUES (?, ?, ?, 'الدفع الإلكتروني بعد التحقق من البريد', 'ناجحة', ?)
                    ");
                    $stmt->bind_param(
                        "iids",
                        $billId,
                        $user_id,
                        $amount,
                        $reference
                    );
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare("
                        UPDATE electricity_bills
                        SET status = 'مدفوعة', paid_at = NOW()
                        WHERE id = ? AND user_id = ?
                    ");
                    $stmt->bind_param("ii", $billId, $user_id);
                    $stmt->execute();
                    $stmt->close();

                    $service = "دفع فاتورة الكهرباء";
                    $description =
                        "تم دفع فاتورة الكهرباء بقيمة " .
                        number_format($amount, 2) .
                        " ₪ بواسطة المواطن " .
                        $user_name .
                        " - رقم العملية: " .
                        $reference;

                    $status = "مكتمل";
                    $notes = "تم تسجيل عملية الدفع بنجاح بعد التحقق من البريد الإلكتروني.";

                    $stmt = $conn->prepare("
                        INSERT INTO requests
                        (user_id, service, description, status, created_at, notes)
                        VALUES (?, ?, ?, ?, NOW(), ?)
                    ");
                    $stmt->bind_param(
                        "issss",
                        $user_id,
                        $service,
                        $description,
                        $status,
                        $notes
                    );
                    $stmt->execute();
                    $stmt->close();

                    $conn->commit();

                    unset($_SESSION["electricity_payment_verified"]);

                    $message =
                        "تم دفع فاتورة الكهرباء بنجاح باسم " .
                        htmlspecialchars($user_name, ENT_QUOTES, "UTF-8") .
                        " — المبلغ: " .
                        number_format($amount, 2) .
                        " ₪ — التاريخ: " .
                        date("Y-m-d H:i");

                    $message_type = "success";

                    $currentBill["status"] = "مدفوعة";
                    $currentBill["paid_at"] = date("Y-m-d H:i:s");

                } catch (Throwable $e) {

                    $conn->rollback();
                    $message = "حدث خطأ أثناء عملية الدفع. يرجى المحاولة مرة أخرى.";
                    $message_type = "error";
                }
            }
        }
    }

    // طلب صيانة
    elseif ($action === "maintenance_request") {

        $description = trim($_POST["description"] ?? "");

        if ($description === "") {
            $message = "يرجى كتابة وصف مشكلة الصيانة.";
            $message_type = "error";
        } else {

            $service = "طلب صيانة الكهرباء";
            $status = "قيد المعالجة";
            $notes = "تم استلام طلب الصيانة وتحويله للجهة المختصة.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $description,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم إرسال طلب الصيانة بنجاح. رقم الطلب: #" .
                $requestId .
                " — الحالة: قيد المعالجة";

            $message_type = "success";
        }
    }

    // بلاغ انقطاع الكهرباء
    elseif ($action === "outage_report") {

        $location = trim($_POST["location"] ?? "");
        $description = trim($_POST["description"] ?? "");

        if ($location === "" || $description === "") {
            $message = "يرجى تعبئة موقع الانقطاع ووصف البلاغ.";
            $message_type = "error";
        } else {

            $service = "بلاغ انقطاع الكهرباء";
            $status = "قيد المعالجة";
            $fullDescription =
                "موقع الانقطاع: " .
                $location .
                " | تفاصيل البلاغ: " .
                $description;
            $notes = "تم استلام بلاغ انقطاع الكهرباء.";

            $stmt = $conn->prepare("
                INSERT INTO requests
                (user_id, service, description, status, created_at, notes)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $stmt->bind_param(
                "issss",
                $user_id,
                $service,
                $fullDescription,
                $status,
                $notes
            );
            $stmt->execute();
            $requestId = $conn->insert_id;
            $stmt->close();

            $message =
                "تم إرسال بلاغ انقطاع الكهرباء بنجاح. رقم البلاغ: #" .
                $requestId .
                " — الحالة: قيد المعالجة";

            $message_type = "success";
        }
    }
}

/*
 * إعادة قراءة الفاتورة بعد أي عملية.
 */
$stmt = $conn->prepare("
    SELECT id, billing_month, amount, due_date, status, paid_at
    FROM electricity_bills
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$currentBill = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$currentBill) {
    $currentBill = [
        "id" => 0,
        "billing_month" => "سبتمبر 2026",
        "amount" => $personalElectricityBillAmount,
        "due_date" => "2026-09-30",
        "status" => "غير مدفوعة",
        "paid_at" => null
    ];
}

/*
 * التحقق من أن جلسة تأكيد البريد ما زالت صالحة
 * لمدة 5 دقائق لنفس الفاتورة ونفس المواطن.
 */
$electricityVerification = $_SESSION["electricity_payment_verified"] ?? null;

$electricityVerificationReady =
    is_array($electricityVerification)
    && (int)($electricityVerification["bill_id"] ?? 0) === (int)$currentBill["id"]
    && (int)($electricityVerification["user_id"] ?? 0) === $user_id
    && (time() - (int)($electricityVerification["verified_at"] ?? 0)) <= 300;

/*
 * آخر طلبات الكهرباء للمواطن الحالي فقط.
 */
$electricityRequests = [];

$stmt = $conn->prepare("
    SELECT id, service, description, status, created_at
    FROM requests
    WHERE user_id = ?
      AND (
          service LIKE '%كهرباء%'
          OR service LIKE '%انقطاع%'
      )
    ORDER BY id DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$requestResult = $stmt->get_result();

while ($row = $requestResult->fetch_assoc()) {
    $electricityRequests[] = $row;
}
$stmt->close();

} else {

    $message = "";
    $message_type = "success";
    $electricityConsumption = 0;
    $monthlyLimit = 360;
    $lastReadingDate = date("Y-m-d");
    $consumptionPercent = 0;
    $currentBill = [
        "id" => 0,
        "billing_month" => "—",
        "amount" => 0,
        "due_date" => date("Y-m-d"),
        "status" => "يتطلب تسجيل الدخول",
        "paid_at" => null
    ];
    $electricityRequests = [];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>خدمات الكهرباء | المدينة الذكية</title>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Tahoma, Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at 80% 10%, rgba(255,205,40,.07), transparent 25%),
                linear-gradient(135deg, #020b13, #031722 55%, #021018);
            color: #fff;
            min-height: 100vh;
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }


        /* ========================================
           SIDEBAR
        ======================================== */

        .sidebar {
            position: fixed;
            top: 0;
            left: auto; right: 0;
            width: 250px;
            height: 100vh;
            background:
                linear-gradient(180deg,
                rgba(2,15,25,.98),
                rgba(2,11,19,.98));
            border-left: 1px solid rgba(53,217,255,.25);
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 10px 0 40px rgba(0,0,0,.25);
        }

        .sidebar-logo {
            text-align: center;
            padding: 28px 15px 22px;
            border-bottom: 1px solid rgba(53,217,255,.12);
        }

        .sidebar-logo i {
            display: block;
            font-size: 42px;
            color: #35d9ff;
            margin-bottom: 8px;
            filter: drop-shadow(0 0 12px rgba(53,217,255,.5));
        }

        .sidebar-logo h2 {
            color: #35d9ff;
            font-size: 21px;
        }

        .sidebar-logo span {
            color: #fff;
        }

        .sidebar-menu {
            padding: 15px 10px 30px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 13px 15px;
            margin-bottom: 5px;
            border-radius: 12px;
            color: #b8cbd4;
            font-size: 14px;
            transition: .3s;
        }

        .sidebar-menu a i {
            width: 25px;
            text-align: center;
            font-size: 18px;
            color: #35d9ff;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: #fff;
            background:
                linear-gradient(
                    90deg,
                    rgba(53,217,255,.16),
                    rgba(53,217,255,.05)
                );
            box-shadow:
                inset 3px 0 #35d9ff,
                0 0 18px rgba(53,217,255,.06);
        }

        .notification-badge {
            margin-right: auto;
            background: #ff3e58;
            color: #fff;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
        }


        /* ========================================
           MAIN
        ======================================== */

        .main {
            margin-right: 250px;
            min-height: 100vh;
            padding-bottom: 50px;
        }


        /* ========================================
           TOPBAR
        ======================================== */

        .topbar {
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 35px;
            border-bottom: 1px solid rgba(53,217,255,.12);
            background: rgba(2,12,20,.72);
            backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .top-title {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 21px;
            font-weight: bold;
        }

        .top-title i {
            color: #ffd52e;
            font-size: 27px;
            filter: drop-shadow(0 0 10px rgba(255,213,46,.6));
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-box {
            width: 180px;
            height: 40px;
            border: 1px solid rgba(53,217,255,.35);
            border-radius: 22px;
            display: flex;
            align-items: center;
            padding: 0 15px;
            background: rgba(0,0,0,.18);
        }

        .search-box input {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            color: #fff;
            text-align: right;
        }

        .search-box i {
            color: #35d9ff;
            margin-left: 8px;
        }

        .top-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 1px solid rgba(53,217,255,.3);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #35d9ff;
            position: relative;
        }

        .top-icon .badge {
            position: absolute;
            top: -5px;
            right: -3px;
            background: #ff3e58;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            font-size: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
        }


        /* ========================================
           HERO
        ======================================== */

        .electricity-hero {
            margin: 28px 35px;
            min-height: 300px;
            border-radius: 24px;
            overflow: hidden;
            position: relative;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,12,22,.94) 0%,
                    rgba(2,12,22,.72) 35%,
                    rgba(2,12,22,.20) 70%,
                    rgba(2,12,22,.04) 100%
                ),
                url("images/electricity.jpg");

            background-size: cover;
            background-position: center;

            border: 1px solid rgba(53,217,255,.25);
            box-shadow: 0 18px 50px rgba(0,0,0,.35);
        }

        .hero-content {
            position: relative;
            z-index: 3;
            width: 58%;
            padding: 55px 35px;
            text-align: right;
        }

        .hero-icon {
            width: 58px;
            height: 58px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,213,46,.13);
            border: 1px solid #ffd52e;
            color: #ffd52e;
            font-size: 28px;
            margin-bottom: 18px;
            box-shadow: 0 0 22px rgba(255,213,46,.2);
        }

        .hero-content h1 {
            font-size: 40px;
            margin-bottom: 14px;
        }

        .hero-content h1 span {
            color: #35d9ff;
            text-shadow: 0 0 15px rgba(53,217,255,.4);
        }

        .hero-content h1 .yellow {
            color: #ffd52e;
        }

        .hero-content p {
            color: #c3d3da;
            line-height: 1.9;
            font-size: 15px;
            max-width: 650px;
        }

        .hero-features {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            flex-wrap: wrap;
        }

        .hero-feature {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 9px 13px;
            border: 1px solid rgba(255,213,46,.25);
            background: rgba(0,0,0,.18);
            border-radius: 12px;
            font-size: 12px;
        }

        .hero-feature i {
            color: #ffd52e;
        }


        /* ========================================
           ELECTRIC SPARKS
        ======================================== */

        .spark {
            position: absolute;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #ffd52e;
            box-shadow: 0 0 12px #ffd52e;
            animation: sparkMove 3s infinite ease-in-out;
        }

        .spark:nth-child(1) {
            right: 23%;
            top: 25%;
        }

        .spark:nth-child(2) {
            right: 34%;
            top: 62%;
            animation-delay: .8s;
        }

        .spark:nth-child(3) {
            right: 48%;
            top: 30%;
            animation-delay: 1.5s;
        }

        .spark:nth-child(4) {
            right: 60%;
            top: 70%;
            animation-delay: 2s;
        }

        @keyframes sparkMove {

            0%,100% {
                opacity: .2;
                transform: scale(.7) translateY(0);
            }

            50% {
                opacity: 1;
                transform: scale(1.5) translateY(-15px);
            }
        }


        /* ========================================
           SECTIONS
        ======================================== */

        .section {
            padding: 0 35px;
            margin-bottom: 24px;
        }


        /* ========================================
           STATUS
        ======================================== */

        .status-grid {
            display: grid;
            grid-template-columns: repeat(4,1fr);
            gap: 14px;
        }

        .status-card {
            min-height: 125px;
            padding: 20px;
            border-radius: 17px;

            background:
                linear-gradient(
                    145deg,
                    rgba(5,37,53,.9),
                    rgba(3,20,30,.95)
                );

            border: 1px solid rgba(53,217,255,.22);
            position: relative;
            overflow: hidden;
            transition: .3s;
        }

        .status-card:hover {
            transform: translateY(-5px);
            border-color: #ffd52e;
            box-shadow: 0 10px 30px rgba(255,213,46,.1);
        }

        .status-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;

            background: rgba(255,213,46,.10);
            border: 1px solid rgba(255,213,46,.35);

            display: flex;
            align-items: center;
            justify-content: center;

            color: #ffd52e;
            font-size: 21px;

            float: right;
            margin-left: 14px;
        }

        .status-card small {
            color: #9eb1ba;
            display: block;
            margin-bottom: 9px;
        }

        .status-card h3 {
            font-size: 20px;
            margin-bottom: 6px;
        }

        .status-card p {
            font-size: 11px;
            color: #35e7ad;
        }

        .pulse-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #2ee6a6;
            display: inline-block;
            margin-left: 5px;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {

            0% {
                box-shadow: 0 0 0 0 rgba(46,230,166,.6);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(46,230,166,0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(46,230,166,0);
            }
        }


        /* ========================================
           ANALYTICS
        ======================================== */

        .analytics-grid {
            display: grid;
            grid-template-columns: 1.8fr .9fr .9fr;
            gap: 16px;
        }

        .panel {
            background:
                linear-gradient(
                    145deg,
                    rgba(4,34,49,.94),
                    rgba(2,18,28,.97)
                );

            border: 1px solid rgba(53,217,255,.22);
            border-radius: 18px;
            padding: 22px;
            position: relative;
            overflow: hidden;
        }

        .panel-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .panel-title h2 {
            font-size: 18px;
        }

        .panel-title i {
            color: #ffd52e;
            margin-left: 7px;
        }


        /* ========================================
           CHART
        ======================================== */

        .chart {
            height: 210px;
            display: flex;
            align-items: flex-end;
            gap: 17px;
            padding: 25px 10px 5px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            position: relative;
        }

        .chart::before,
        .chart::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            height: 1px;
            background: rgba(255,255,255,.06);
        }

        .chart::before {
            top: 35%;
        }

        .chart::after {
            top: 68%;
        }

        .bar-wrapper {
            flex: 1;
            height: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            position: relative;
            z-index: 2;
        }

        .bar {
            width: 55%;
            min-height: 12px;
            border-radius: 8px 8px 2px 2px;

            background:
                linear-gradient(
                    to top,
                    #b58a00,
                    #ffd52e
                );

            box-shadow: 0 0 15px rgba(255,213,46,.2);

            animation: barGrow 1.1s ease forwards;
            transform-origin: bottom;
            transform: scaleY(0);
        }

        .bar-wrapper:nth-child(1) .bar {
            height: 45%;
        }

        .bar-wrapper:nth-child(2) .bar {
            height: 53%;
            animation-delay: .1s;
        }

        .bar-wrapper:nth-child(3) .bar {
            height: 40%;
            animation-delay: .2s;
        }

        .bar-wrapper:nth-child(4) .bar {
            height: 62%;
            animation-delay: .3s;
        }

        .bar-wrapper:nth-child(5) .bar {
            height: 70%;
            animation-delay: .4s;
        }

        .bar-wrapper:nth-child(6) .bar {
            height: 82%;
            animation-delay: .5s;
        }

        @keyframes barGrow {
            to {
                transform: scaleY(1);
            }
        }

        .month {
            position: absolute;
            bottom: -24px;
            font-size: 10px;
            color: #8ea7b2;
        }


        /* ========================================
           DONUT
        ======================================== */

        .donut-box {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 190px;
        }

        .donut {
            width: 145px;
            height: 145px;
            border-radius: 50%;

            background:
                conic-gradient(
                    #ffd52e <?php echo $consumptionPercent; ?>%,
                    rgba(255,213,46,.12) 0
                );

            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;

            box-shadow: 0 0 30px rgba(255,213,46,.08);

            animation: donutIn 1.2s ease;
        }

        @keyframes donutIn {

            from {
                transform: rotate(-90deg) scale(.5);
                opacity: 0;
            }

            to {
                transform: rotate(0) scale(1);
                opacity: 1;
            }
        }

        .donut::after {
            content: "";
            position: absolute;
            inset: 17px;
            border-radius: 50%;
            background: #031925;
        }

        .donut-content {
            position: relative;
            z-index: 2;
            text-align: center;
        }

        .donut-content strong {
            font-size: 27px;
            display: block;
        }

        .donut-content span {
            color: #ffd52e;
            font-size: 11px;
        }


        /* ========================================
           TIPS
        ======================================== */

        .tips {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .tip {
            padding: 11px;
            border-radius: 11px;
            border: 1px solid rgba(255,213,46,.16);
            background: rgba(0,0,0,.13);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 11px;
            color: #b8cbd4;
            transition: .25s;
        }

        .tip:hover {
            transform: translateX(-5px);
            border-color: rgba(255,213,46,.4);
        }

        .tip i {
            color: #ffd52e;
            font-size: 16px;
        }


        /* ========================================
           SERVICES
        ======================================== */

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .section-heading h2 {
            font-size: 21px;
        }

        .section-heading h2 i {
            color: #ffd52e;
            margin-left: 8px;
        }

        .section-heading p {
            color: #839ca7;
            font-size: 12px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(3,1fr);
            gap: 15px;
        }

        .service-card {
            padding: 22px;
            min-height: 170px;
            border-radius: 17px;

            background:
                linear-gradient(
                    145deg,
                    rgba(5,38,54,.92),
                    rgba(2,19,29,.96)
                );

            border: 1px solid rgba(53,217,255,.20);
            transition: .35s;
            position: relative;
            overflow: hidden;
        }

        .service-card::before {
            content: "";
            position: absolute;
            width: 120px;
            height: 120px;
            background: rgba(255,213,46,.05);
            border-radius: 50%;
            left: -50px;
            bottom: -50px;
        }

        .service-card:hover {
            transform: translateY(-7px);
            border-color: #ffd52e;
            box-shadow: 0 15px 35px rgba(255,213,46,.11);
        }

        .service-icon {
            width: 53px;
            height: 53px;
            border-radius: 14px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: rgba(255,213,46,.10);
            border: 1px solid rgba(255,213,46,.35);

            color: #ffd52e;
            font-size: 22px;

            float: right;
            margin-left: 15px;
        }

        .service-card h3 {
            padding-top: 4px;
            font-size: 16px;
            margin-bottom: 9px;
        }

        .service-card p {
            color: #8da6b0;
            font-size: 11px;
            line-height: 1.8;
            min-height: 40px;
        }

        .service-btn {
            display: inline-block;
            margin-top: 13px;

            border: 1px solid #ffd52e;
            border-radius: 20px;

            padding: 7px 16px;

            color: #ffd52e;
            font-size: 11px;

            transition: .25s;
        }

        .service-btn:hover {
            background: #ffd52e;
            color: #021018;
            box-shadow: 0 0 18px rgba(255,213,46,.3);
        }


        /* ========================================
           BOTTOM
        ======================================== */

        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
        }

        .notifications {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .notice {
            padding: 13px;
            border-radius: 12px;
            background: rgba(0,0,0,.13);
            border: 1px solid rgba(53,217,255,.15);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notice-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(53,217,255,.10);
            color: #35d9ff;
            flex-shrink: 0;
        }

        .notice.warning .notice-icon {
            color: #ff526b;
            background: rgba(255,82,107,.10);
        }

        .notice strong {
            display: block;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .notice span {
            color: #7e98a4;
            font-size: 10px;
        }


        /* ========================================
           BILL
        ======================================== */

        .bill {
            background:
                linear-gradient(
                    145deg,
                    rgba(5,47,65,.96),
                    rgba(2,21,31,.98)
                );
        }

        .bill-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .bill-top i {
            color: #ffd52e;
            font-size: 27px;
        }

        .bill-date {
            color: #8fa9b4;
            font-size: 11px;
            line-height: 1.8;
        }

        .bill-price {
            font-size: 31px;
            font-weight: bold;
            color: #fff;
            margin: 15px 0;
        }

        .bill-price span {
            color: #ffd52e;
            font-size: 18px;
        }

        .pay-btn {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 13px;

            background:
                linear-gradient(
                    90deg,
                    #ffd52e,
                    #e7b900
                );

            color: #021018;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .pay-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255,213,46,.25);
        }


        /* ========================================
           RESPONSIVE
        ======================================== */

        @media (max-width:1200px) {

            .status-grid {
                grid-template-columns: repeat(2,1fr);
            }

            .analytics-grid {
                grid-template-columns: 1fr 1fr;
            }

            .chart-panel {
                grid-column: 1 / -1;
            }

            .services-grid {
                grid-template-columns: repeat(2,1fr);
            }
        }

        @media (max-width:850px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-right: 210px;
            }

            .electricity-hero {
                margin: 20px;
            }

            .section {
                padding: 0 20px;
            }

            .hero-content {
                width: 75%;
            }

            .bottom-grid,
            .analytics-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width:650px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-right: 0;
            }

            .topbar {
                padding: 0 15px;
            }

            .search-box {
                display: none;
            }

            .hero-content {
                width: 100%;
                padding: 35px 25px;
            }

            .hero-content h1 {
                font-size: 30px;
            }

            .status-grid,
            .services-grid {
                grid-template-columns: 1fr;
            }
        }


        /* ========================================
           SMART ELECTRICITY SERVICE MODALS
        ======================================== */

        .smart-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 10000;
            background: rgba(0,0,0,.72);
            backdrop-filter: blur(7px);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .smart-modal.show {
            display: flex;
        }

        .modal-box {
            width: min(520px, 100%);
            background: linear-gradient(145deg, #062536, #03141e);
            border: 1px solid rgba(255,213,46,.4);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 20px 70px rgba(0,0,0,.55);
            animation: modalIn .25s ease;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(20px) scale(.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .modal-head h3 {
            font-size: 19px;
        }

        .modal-head i {
            color: #ffd52e;
            margin-left: 7px;
        }

        .modal-close {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: 1px solid rgba(255,213,46,.3);
            background: transparent;
            color: #fff;
            cursor: pointer;
            font-size: 16px;
        }

        .modal-close:hover {
            background: #ffd52e;
            color: #021018;
        }

        .modal-box label {
            display: block;
            color: #b8cbd4;
            font-size: 12px;
            margin: 12px 0 7px;
        }

        .modal-box input,
        .modal-box textarea {
            width: 100%;
            border: 1px solid rgba(53,217,255,.25);
            background: rgba(0,0,0,.22);
            color: #fff;
            border-radius: 11px;
            padding: 12px;
            outline: none;
            font-family: inherit;
        }

        .modal-box textarea {
            min-height: 110px;
            resize: vertical;
        }

        .modal-box input:focus,
        .modal-box textarea:focus {
            border-color: #ffd52e;
            box-shadow: 0 0 15px rgba(255,213,46,.08);
        }

        .modal-submit {
            width: 100%;
            margin-top: 18px;
            border: none;
            border-radius: 12px;
            padding: 13px;
            background: linear-gradient(90deg,#ffd52e,#e7b900);
            color: #021018;
            font-weight: bold;
            cursor: pointer;
            font-family: inherit;
        }

        .modal-submit:hover {
            box-shadow: 0 8px 25px rgba(255,213,46,.22);
            transform: translateY(-2px);
        }

        .bill-info {
            padding: 15px;
            border: 1px solid rgba(255,213,46,.18);
            background: rgba(0,0,0,.15);
            border-radius: 13px;
            line-height: 2;
            color: #b8cbd4;
            font-size: 13px;
        }

        .bill-info strong {
            color: #fff;
        }

        .request-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 350px;
            overflow-y: auto;
        }

        .request-item {
            padding: 13px;
            border-radius: 12px;
            background: rgba(0,0,0,.15);
            border: 1px solid rgba(53,217,255,.15);
        }

        .request-item strong {
            color: #ffd52e;
            font-size: 12px;
        }

        .request-item p {
            color: #b8cbd4;
            font-size: 11px;
            line-height: 1.8;
            margin: 6px 0;
        }

        .request-item span {
            font-size: 10px;
            color: #7e98a4;
        }

        .flash-message {
            position: fixed;
            bottom: 28px;
            right: 28px;
            max-width: 430px;
            z-index: 11000;
            padding: 15px 20px;
            border-radius: 13px;
            background: #062b38;
            border: 1px solid #ffd52e;
            color: #fff;
            box-shadow: 0 12px 35px rgba(0,0,0,.35);
            line-height: 1.7;
        }

        .flash-message.error {
            border-color: #ff526b;
        }

    </style>

</head>


<body>


<!-- ========================================
     SIDEBAR
======================================== -->

<aside class="sidebar">

    <div class="sidebar-logo">

        <i class="fa-solid fa-city"></i>

       <h2>
           Smart <span> City</span>
        </h2>

    </div>


    <nav class="sidebar-menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            الرئيسية
        </a>

        <a href="residential.php" class="active">
            <i class="fa-solid fa-building"></i>
            المنطقة السكنية
        </a>

        <a href="healthcare.php">
            <i class="fa-solid fa-hospital"></i>
            المنطقة الصحية
        </a>

        <a href="education.php">
            <i class="fa-solid fa-graduation-cap"></i>
            منطقة التعليم
        </a>

        <a href="transportation.php">
            <i class="fa-solid fa-car"></i>
            النقل والمرور
        </a>

        <a href="commercial.php">
            <i class="fa-solid fa-store"></i>
            المنطقة التجارية
        </a>

        <a href="environmental.php">
            <i class="fa-solid fa-leaf"></i>
            المنطقة البيئية
        </a>

        <a href="emergency.php">
            <i class="fa-solid fa-shield-halved"></i>
            الأمن والطوارئ
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-city"></i>
            مركز المدينة
        </a>

        <a href="map.php">
            <i class="fa-solid fa-map"></i>
            خريطة المدينة
        </a>

        <a href="<?php echo $isLoggedIn ? 'notifications.php' : 'login.php'; ?>">
            <i class="fa-solid fa-bell"></i>
            الإشعارات
            <span class="notification-badge">3</span>
        </a>

        <a href="<?php echo $isLoggedIn ? 'profile.php' : 'login.php'; ?>">
            <i class="fa-solid fa-user"></i>
            <?php echo $isLoggedIn ? 'الملف الشخصي' : 'تسجيل الدخول'; ?>
        </a>

        <a href="<?php echo $isLoggedIn ? 'settings.php' : 'login.php'; ?>">
            <i class="fa-solid fa-gear"></i>
            <?php echo $isLoggedIn ? 'الإعدادات' : 'حسابك'; ?>
        </a>

        <?php if ($isLoggedIn): ?>
            <a href="logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                تسجيل الخروج
            </a>
        <?php endif; ?>

    </nav>

</aside>


<!-- ========================================
     MAIN
======================================== -->

<main class="main">


    <!-- TOPBAR -->

    <header class="topbar">

        <div class="top-title">

            <i class="fa-solid fa-bolt"></i>

            

        </div>


        <div class="top-actions">

            <div class="search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    placeholder="البحث ...">

            </div>


            <a href="<?php echo $isLoggedIn ? 'notifications.php' : 'login.php'; ?>"
               class="top-icon">

                <i class="fa-solid fa-bell"></i>

                <span class="badge">3</span>

            </a>


            <a href="<?php echo $isLoggedIn ? 'profile.php' : 'login.php'; ?>"
               class="top-icon">

                <i class="fa-solid fa-user"></i>

            </a>

        </div>

    </header>


    <!-- ========================================
         HERO
    ======================================== -->

    <section class="electricity-hero">

        <span class="spark"></span>
        <span class="spark"></span>
        <span class="spark"></span>
        <span class="spark"></span>

            </div>

        </div>

    </section>


    <!-- ========================================
         STATUS CARDS
    ======================================== -->

    <section class="section">

        <div class="status-grid">


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-circle-check"></i>

                </div>

                <small>حالة الشبكة</small>

                <h3>مستقرة</h3>

                <p>

                    <span class="pulse-dot"></span>

                    الخدمة تعمل بشكل طبيعي

                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-bolt"></i>

                </div>

                <small>الاستهلاك الشهري</small>

                <h3>

                    <span id="consumption">0</span>

                    ك.و.س

                </h3>

                <p>

                    ضمن المعدل الطبيعي

                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-gauge-high"></i>

                </div>

                <small>الجهد الكهربائي</small>

                <h3>مستقر</h3>

                <p>
                    220 فولت
                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-calendar-check"></i>

                </div>

                <small>آخر قراءة</small>

                <h3><?php echo date("d", strtotime($lastReadingDate)); ?> سبتمبر</h3>

                <p>
                    القراءة الحالية مسجلة
                </p>

            </div>

        </div>

    </section>


    <!-- ========================================
         ANALYTICS
    ======================================== -->

    <section class="section">

        <div class="analytics-grid">


            <!-- CHART -->

            <div class="panel chart-panel">

                <div class="panel-title">

                    <h2>

                        <i class="fa-solid fa-chart-column"></i>

                        تحليل استهلاك الكهرباء

                    </h2>

                    <span style="
                        border:1px solid rgba(255,213,46,.25);
                        padding:6px 10px;
                        border-radius:8px;
                        color:#b7c8cf;
                        font-size:11px;
                    ">

                        آخر 6 أشهر
                        <i class="fa-solid fa-chevron-down"></i>

                    </span>

                </div>


                <div class="chart">


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            أبريل
                        </span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            مايو
                        </span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            يونيو
                        </span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            يوليو
                        </span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            أغسطس
                        </span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">
                            سبتمبر
                        </span>

                    </div>

                </div>

            </div>


            <!-- DONUT -->

            <div class="panel">

                <div class="panel-title">

                    <h2>
                        نسبة استهلاكك
                    </h2>

                </div>


                <div class="donut-box">

                    <div class="donut">

                        <div class="donut-content">

                            <strong>
                                <?php echo $consumptionPercent; ?>%
                            </strong>

                            <span>
                                من المعدل الشهري
                            </span>

                        </div>

                    </div>

                </div>


                <div style="
                    text-align:center;
                    color:#9ab0ba;
                    font-size:11px;
                ">

                    الاستهلاك الحالي:

                    <b style="color:#ffd52e;">

                        <?php echo number_format($electricityConsumption, 0); ?> ك.و.س

                    </b>

                </div>

            </div>


            <!-- TIPS -->

            <div class="panel">

                <div class="panel-title">

                    <h2>
                        نصائح لترشيد الاستهلاك
                    </h2>

                </div>


                <div class="tips">


                    <div class="tip">

                        <i class="fa-solid fa-leaf"></i>

                        استخدام الأجهزة الموفرة للطاقة

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-lightbulb"></i>

                        إطفاء الأنوار عند عدم الحاجة

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-clock"></i>

                        تجنب تشغيل الأجهزة في أوقات الذروة

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-sun"></i>

                        استخدام الطاقة الشمسية إن أمكن

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- ========================================
         SERVICES
    ======================================== -->

    <section class="section">

        <div class="section-heading">

            <div>

                <h2>

                    <i class="fa-solid fa-bolt"></i>



            </div>

        </div>


        <div class="services-grid">


            <!-- CONSUMPTION -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-chart-simple"></i>

                </div>

                <h3>
                    استهلاك الكهرباء
                </h3>

                <p>
                    الاطلاع على استهلاك الكهرباء
                    الشهري ومتابعة القراءات.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedModal('consumptionModal'); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'عرض الاستهلاك' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- BILL -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-file-invoice"></i>

                </div>

                <h3>
                    فاتورة الكهرباء
                </h3>

                <p>
                    عرض تفاصيل الفاتورة الحالية
                    والفواتير السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedModal('billModal'); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'عرض الفاتورة' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- PAYMENT -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-credit-card"></i>

                </div>

                <h3>
                    دفع الفاتورة
                </h3>

                <p>
                    تسديد فاتورة الكهرباء إلكترونيًا
                    بطريقة سهلة وآمنة.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedPayment(); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'دفع الآن' : 'تسجيل الدخول للدفع'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- MAINTENANCE -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-wrench"></i>

                </div>

                <h3>
                    طلب صيانة
                </h3>

                <p>
                    إرسال طلب لإصلاح مشاكل الكهرباء
                    داخل المنزل.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedModal('maintenanceModal'); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'تقديم طلب' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- OUTAGE -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-triangle-exclamation"></i>

                </div>

                <h3>
                    الإبلاغ عن انقطاع
                </h3>

                <p>
                    الإبلاغ عن انقطاع التيار الكهربائي
                    في الحي أو أحد الشوارع.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedModal('outageModal'); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'إرسال بلاغ' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- REQUESTS -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-clock-rotate-left"></i>

                </div>

                <h3>
                    متابعة الطلبات
                </h3>

                <p>
                    متابعة حالة طلبات الكهرباء
                    والصيانة والبلاغات السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? 'javascript:void(0)' : 'login.php'; ?>"
                   <?php if ($isLoggedIn): ?>onclick="protectedModal('requestsModal'); return false;"<?php endif; ?>
                   class="service-btn">

                    <?php echo $isLoggedIn ? 'متابعة الطلب' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>

        </div>

    </section>


    <!-- ========================================
         NOTIFICATIONS + BILL
    ======================================== -->

    <section class="section">

        <div class="bottom-grid">


            <!-- LATEST REQUESTS -->

            <div class="panel">

                <div class="panel-title">

                    <h2>
                        <i class="fa-solid fa-list-check"></i>
                        آخر طلباتي
                    </h2>

                    <a href="javascript:void(0)"
                       onclick="protectedModal('requestsModal')"
                       style="font-size:11px;color:#35d9ff;">
                        عرض الكل
                    </a>

                </div>

                <div class="notifications">
                    <?php if (!$isLoggedIn): ?>
                        <div class="notice">
                            <div class="notice-icon">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <div>
                                <strong>سجّل الدخول لمتابعة طلباتك</strong>
                                <span>يمكن للزوار تصفح المدينة، وتحتاج الطلبات الشخصية إلى حساب.</span>
                            </div>
                        </div>
                    <?php elseif (empty($electricityRequests)): ?>
                        <div class="notice">
                            <div class="notice-icon">
                                <i class="fa-solid fa-inbox"></i>
                            </div>
                            <div>
                                <strong>لا توجد طلبات كهرباء</strong>
                                <span>لم يتم تسجيل طلبات كهرباء حتى الآن</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach (array_slice($electricityRequests, 0, 3) as $request): ?>
                            <div class="notice">
                                <div class="notice-icon">
                                    <i class="fa-solid fa-bolt"></i>
                                </div>
                                <div style="min-width:0;">
                                    <strong>
                                        #<?php echo (int)$request['id']; ?> —
                                        <?php echo htmlspecialchars($request['service'], ENT_QUOTES, 'UTF-8'); ?>
                                    </strong>
                                    <span>
                                        <?php echo htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8'); ?>
                                        —
                                        <?php echo htmlspecialchars($request['created_at'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>


            <!-- NOTIFICATIONS -->

            <div class="panel">

                <div class="panel-title">

                    <h2>

                        <i class="fa-solid fa-bell"></i>

                        أحدث التنبيهات

                    </h2>

                    <a href="notifications.php" style="font-size:11px;color:#35d9ff;">عرض الكل</a>

                </div>


                <div class="notifications">


                    <div class="notice">

                        <div class="notice-icon">

                            <i class="fa-solid fa-check"></i>

                        </div>

                        <div>

                            <strong>
                                تم تسجيل القراءة الجديدة
                            </strong>

                            <span>
                                تم تحديث بيانات استهلاك الكهرباء بنجاح
                                — منذ 10 دقائق
                            </span>

                        </div>

                    </div>


                    <div class="notice">

                        <div class="notice-icon">

                            <i class="fa-solid fa-info"></i>

                        </div>

                        <div>

                            <strong>
                                صيانة مجدولة في منطقتك
                            </strong>

                            <span>
                                سيتم إجراء أعمال الصيانة يوم السبت
                                — منذ 3 ساعات
                            </span>

                        </div>

                    </div>


                    <div class="notice warning">

                        <div class="notice-icon">

                            <i class="fa-solid fa-triangle-exclamation"></i>

                        </div>

                        <div>

                            <strong>
                                تنبيه: استهلاك مرتفع
                            </strong>

                            <span>
                                استهلاكك أعلى من المعدل هذا الشهر
                            </span>

                        </div>

                    </div>

                </div>

            </div>


            <!-- BILL -->

            <div class="panel bill">

                <div class="bill-top">

                    <div>

                        <h2>
                            الفاتورة الحالية
                        </h2>

                        <div class="bill-date">
                            <?php if ($isLoggedIn): ?>
                                آخر فاتورة مسجلة على حساب المواطن
                            <?php else: ?>
                                تفاصيل الفاتورة الشخصية متاحة بعد تسجيل الدخول
                            <?php endif; ?>
                        </div>

                    </div>

                    <i class="fa-solid fa-file-invoice"></i>

                </div>


                <?php if (!$isLoggedIn): ?>

                    <div class="bill-date">
                        للاطلاع على الفاتورة الشخصية والدفع الإلكتروني،
                        يرجى تسجيل الدخول إلى حسابك.
                    </div>

                    <div class="bill-price">
                        — <span>₪</span>
                    </div>

                    <a href="login.php"
                       class="pay-btn"
                       style="display:block;text-align:center;">

                        <i class="fa-solid fa-right-to-bracket"></i>

                        تسجيل الدخول للوصول إلى الفاتورة

                    </a>

                <?php else: ?>

                    <div class="bill-date">

                        فاتورة شهر سبتمبر

                        <br>

                        آخر موعد للدفع:

                        <b style="color:#fff;">
                            <?php echo date("d", strtotime($currentBill["due_date"])); ?> سبتمبر 2026
                        </b>

                    </div>

                    <div style="margin-bottom:15px;color:#9eb1ba;font-size:11px;">
                        الحالة:
                        <b style="color:<?php echo $currentBill["status"] === "مدفوعة" ? "#35e7ad" : "#ffd52e"; ?>;">
                            <?php echo htmlspecialchars($currentBill["status"], ENT_QUOTES, "UTF-8"); ?>
                        </b>
                    </div>

                    <div class="bill-price">

                        <?php echo number_format((float)$currentBill["amount"], 2); ?>

                        <span>
                            ₪
                        </span>

                    </div>

                    <button
                        class="pay-btn"
                        onclick="protectedPayment()">

                        <i class="fa-solid fa-credit-card"></i>

                        دفع الفاتورة

                    </button>

                <?php endif; ?>

            </div>

        </div>

    </section>


</main>


<!-- ========================================
     JAVASCRIPT
======================================== -->

<script>

    // ========================================
    // Animated Electricity Counter
    // ========================================

    const counter =
        document.getElementById("consumption");

    const target =
        <?php echo $electricityConsumption; ?>;

    let current = 0;

    const duration = 1300;

    const startTime =
        performance.now();


    function animateCounter(time) {

        const progress =
            Math.min(
                (time - startTime) / duration,
                1
            );

        current =
            target * progress;

        counter.textContent =
            Math.round(current);

        if (progress < 1) {

            requestAnimationFrame(
                animateCounter
            );

        }

    }

    requestAnimationFrame(
        animateCounter
    );


    // ========================================
    // Electricity Service Modals
    // ========================================

    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add("show");
            document.body.style.overflow = "hidden";
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove("show");
            document.body.style.overflow = "";
        }
    }

    function closeOutside(event, id) {
        if (event.target.id === id) {
            closeModal(id);
        }
    }

    function openPayment() {
        <?php if ($currentBill["status"] === "مدفوعة"): ?>
            openModal("billModal");
        <?php elseif ($electricityVerificationReady): ?>
            openModal("electricityConfirmModal");
        <?php else: ?>
            openModal("paymentModal");
        <?php endif; ?>
    }
    function protectedModal(id) {
        <?php if (!$isLoggedIn): ?>
            window.location.href = "login.php";
            return;
        <?php endif; ?>
        openModal(id);
    }

    function protectedPayment() {
        <?php if (!$isLoggedIn): ?>
            window.location.href = "login.php";
            return;
        <?php endif; ?>
        openPayment();
    }


    document.addEventListener("keydown", function(event) {
        if (event.key === "Escape") {
            document.querySelectorAll(".smart-modal.show").forEach(modal => {
                modal.classList.remove("show");
            });
            document.body.style.overflow = "";
        }
    });

    // ========================================
    // Service Card Animation
    // ========================================

    const cards =
        document.querySelectorAll(
            ".service-card"
        );


    cards.forEach(card => {

        card.addEventListener(
            "mouseenter",
            () => {
                card.style.transform =
                    "translateY(-7px)";
            }
        );


        card.addEventListener(
            "mouseleave",
            () => {
                card.style.transform = "";
            }
        );

    });

</script>



<!-- ========================================
     ELECTRICITY MODALS
======================================== -->

<div class="smart-modal" id="consumptionModal" onclick="closeOutside(event,'consumptionModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-bolt"></i> استهلاك الكهرباء</h3>
            <button class="modal-close" type="button" onclick="closeModal('consumptionModal')">×</button>
        </div>

        <div class="bill-info">
            <div>المواطن: <strong><?php echo htmlspecialchars($user_name, ENT_QUOTES, "UTF-8"); ?></strong></div>
            <div>الاستهلاك الحالي:
                <strong><?php echo number_format($electricityConsumption, 0); ?> ك.و.س</strong>
            </div>
            <div>الحد الشهري:
                <strong><?php echo number_format($monthlyLimit, 0); ?> ك.و.س</strong>
            </div>
            <div>نسبة الاستهلاك:
                <strong><?php echo $consumptionPercent; ?>%</strong>
            </div>
            <div>آخر قراءة:
                <strong><?php echo htmlspecialchars($lastReadingDate, ENT_QUOTES, "UTF-8"); ?></strong>
            </div>
        </div>
    </div>
</div>

<div class="smart-modal" id="billModal" onclick="closeOutside(event,'billModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-file-invoice"></i> فاتورة الكهرباء</h3>
            <button class="modal-close" type="button" onclick="closeModal('billModal')">×</button>
        </div>

        <div class="bill-info">
            <div>اسم المواطن: <strong><?php echo htmlspecialchars($user_name, ENT_QUOTES, "UTF-8"); ?></strong></div>
            <div>الشهر: <strong><?php echo htmlspecialchars($currentBill["billing_month"], ENT_QUOTES, "UTF-8"); ?></strong></div>
            <div>المبلغ:
                <strong><?php echo number_format((float)$currentBill["amount"], 2); ?> ₪</strong>
            </div>
            <div>آخر موعد:
                <strong><?php echo htmlspecialchars($currentBill["due_date"], ENT_QUOTES, "UTF-8"); ?></strong>
            </div>
            <div>الحالة:
                <strong><?php echo htmlspecialchars($currentBill["status"], ENT_QUOTES, "UTF-8"); ?></strong>
            </div>
            <?php if (!empty($currentBill["paid_at"])): ?>
                <div>تاريخ الدفع:
                    <strong><?php echo htmlspecialchars($currentBill["paid_at"], ENT_QUOTES, "UTF-8"); ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($currentBill["status"] !== "مدفوعة"): ?>
            <button class="modal-submit" type="button" onclick="closeModal('billModal');openPayment();">
                <i class="fa-solid fa-credit-card"></i>
                دفع الفاتورة الآن
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="smart-modal" id="paymentModal" onclick="closeOutside(event,'paymentModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-envelope-circle-check"></i> التحقق من البريد الإلكتروني</h3>
            <button class="modal-close" type="button" onclick="closeModal('paymentModal')">×</button>
        </div>

        <div class="bill-info">
            <div>المواطن: <strong><?php echo htmlspecialchars($user_name, ENT_QUOTES, "UTF-8"); ?></strong></div>
            <div>المبلغ المستحق:
                <strong><?php echo number_format((float)$currentBill["amount"], 2); ?> ₪</strong>
            </div>
            <div style="margin-top:8px;">
                قبل إتمام الدفع، أدخل البريد الإلكتروني المرتبط بحسابك للتحقق من هويتك.
            </div>
        </div>

        <?php if ($currentBill["status"] === "مدفوعة"): ?>
            <div style="margin-top:15px;color:#35e7ad;text-align:center;">
                <i class="fa-solid fa-circle-check"></i>
                هذه الفاتورة مدفوعة بالفعل.
            </div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="action" value="verify_electricity_email">
                <input type="hidden" name="bill_id" value="<?php echo (int)$currentBill["id"]; ?>">

                <label>البريد الإلكتروني المسجل في الحساب</label>
                <input
                    type="email"
                    name="account_email"
                    required
                    autocomplete="email"
                    placeholder="example@email.com">

                <button class="modal-submit" type="submit">
                    <i class="fa-solid fa-shield-check"></i>
                    التحقق من البريد الإلكتروني
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="smart-modal" id="electricityConfirmModal" onclick="closeOutside(event,'electricityConfirmModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-circle-check"></i> تم التحقق من البريد</h3>
            <button class="modal-close" type="button" onclick="closeModal('electricityConfirmModal')">×</button>
        </div>

        <div class="bill-info">
            <div style="color:#35e7ad;text-align:center;margin-bottom:12px;">
                <i class="fa-solid fa-circle-check" style="font-size:28px;"></i>
            </div>

            <div style="text-align:center;line-height:1.9;">
                البريد الإلكتروني مطابق للبريد المسجل في حسابك.
                <br>
                يمكنك الآن تأكيد دفع فاتورة الكهرباء.
            </div>

            <div style="margin-top:12px;">
                المبلغ المستحق:
                <strong><?php echo number_format((float)$currentBill["amount"], 2); ?> ₪</strong>
            </div>

            <div>
                طريقة التحقق:
                <strong>التحقق من البريد الإلكتروني</strong>
            </div>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="confirm_electricity_payment">
            <input type="hidden" name="bill_id" value="<?php echo (int)$currentBill["id"]; ?>">

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-lock"></i>
                تأكيد دفع الفاتورة — <?php echo number_format((float)$currentBill["amount"], 2); ?> ₪
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="maintenanceModal" onclick="closeOutside(event,'maintenanceModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-wrench"></i> طلب صيانة كهرباء</h3>
            <button class="modal-close" type="button" onclick="closeModal('maintenanceModal')">×</button>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="maintenance_request">

            <label>وصف المشكلة</label>
            <textarea name="description" required placeholder="اكتب تفاصيل مشكلة الكهرباء داخل المنزل..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال طلب الصيانة
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="outageModal" onclick="closeOutside(event,'outageModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-triangle-exclamation"></i> الإبلاغ عن انقطاع</h3>
            <button class="modal-close" type="button" onclick="closeModal('outageModal')">×</button>
        </div>

        <form method="post">
            <input type="hidden" name="action" value="outage_report">

            <label>موقع الانقطاع</label>
            <input type="text" name="location" required placeholder="مثال: حي المدينة الذكية - شارع 5">

            <label>تفاصيل البلاغ</label>
            <textarea name="description" required placeholder="اكتب تفاصيل انقطاع الكهرباء..."></textarea>

            <button class="modal-submit" type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال البلاغ
            </button>
        </form>
    </div>
</div>

<div class="smart-modal" id="requestsModal" onclick="closeOutside(event,'requestsModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fa-solid fa-clock-rotate-left"></i> متابعة طلبات الكهرباء</h3>
            <button class="modal-close" type="button" onclick="closeModal('requestsModal')">×</button>
        </div>

        <div class="request-list">
            <?php if (empty($electricityRequests)): ?>
                <div class="bill-info" style="text-align:center;">
                    لا توجد طلبات كهرباء مسجلة حاليًا.
                </div>
            <?php else: ?>
                <?php foreach ($electricityRequests as $request): ?>
                    <div class="request-item">
                        <strong>
                            #<?php echo (int)$request["id"]; ?>
                            —
                            <?php echo htmlspecialchars($request["service"], ENT_QUOTES, "UTF-8"); ?>
                        </strong>

                        <p>
                            <?php echo htmlspecialchars($request["description"], ENT_QUOTES, "UTF-8"); ?>
                        </p>

                        <span>
                            الحالة:
                            <?php echo htmlspecialchars($request["status"], ENT_QUOTES, "UTF-8"); ?>
                            |
                            <?php echo htmlspecialchars($request["created_at"], ENT_QUOTES, "UTF-8"); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($message !== ""): ?>
    <div class="flash-message <?php echo $message_type === "error" ? "error" : ""; ?>">
        <i class="fa-solid <?php echo $message_type === "error" ? "fa-circle-exclamation" : "fa-circle-check"; ?>"></i>
        <?php echo $message; ?>
    </div>
<?php endif; ?>


</body>
</html>