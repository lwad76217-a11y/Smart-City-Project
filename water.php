<?php

// ========================================
// SMART CITY - WATER SERVICES
// ========================================

session_start();

// ========================================
// الوصول العام للمدينة
// ========================================

$isLoggedIn = isset($_SESSION["user_id"]);

// بيانات المواطن الحالي عند تسجيل الدخول
$user_id = $isLoggedIn ? (int)$_SESSION["user_id"] : 0;
$user_name = $isLoggedIn ? ($_SESSION["user_name"] ?? "المواطن") : "زائر";

// ========================================
// الاتصال بقاعدة البيانات
// ========================================

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

    // ========================================
    // تنفيذ خدمات المياه
    // ========================================

    $flash = "";
    $flashType = "success";

    if ($_SERVER["REQUEST_METHOD"] === "POST" && $isLoggedIn) {
        $action = $_POST["action"] ?? "";

        // الخطوة الأولى: التحقق من البريد الإلكتروني المسجل في الحساب
        if ($action === "verify_water_email") {
            $postBillId = (int)($_POST["bill_id"] ?? 0);
            $enteredEmail = strtolower(trim($_POST["email"] ?? ""));

            $stmt = $conn->prepare("SELECT email FROM users WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $userResult = $stmt->get_result();

            if ($userResult->num_rows !== 1) {
                $flash = "تعذر التحقق من بيانات الحساب.";
                $flashType = "error";
            } else {
                $userData = $userResult->fetch_assoc();
                $accountEmail = strtolower(trim($userData["email"]));

                if ($enteredEmail === "" || !filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
                    $flash = "يرجى إدخال بريد إلكتروني صحيح.";
                    $flashType = "error";
                } elseif ($enteredEmail !== $accountEmail) {
                    $flash = "البريد الإلكتروني غير مطابق للبريد المسجل في حسابك.";
                    $flashType = "error";
                } else {
                    $stmtBill = $conn->prepare("
                        SELECT id, amount, status
                        FROM water_bills
                        WHERE id = ? AND user_id = ?
                        LIMIT 1
                    ");
                    $stmtBill->bind_param("ii", $postBillId, $user_id);
                    $stmtBill->execute();
                    $billCheck = $stmtBill->get_result();

                    if ($billCheck->num_rows !== 1) {
                        $flash = "الفاتورة غير موجودة أو لا تخص حسابك.";
                        $flashType = "error";
                    } else {
                        $payBillData = $billCheck->fetch_assoc();

                        if ($payBillData["status"] === "مدفوعة") {
                            $flash = "هذه الفاتورة مدفوعة مسبقًا.";
                            $flashType = "error";
                        } else {
                            // حفظ نجاح التحقق في الجلسة فقط، ثم إظهار تأكيد الدفع
                            $_SESSION["water_payment_verified"] = [
                                "bill_id" => $postBillId,
                                "user_id" => $user_id,
                                "email" => $accountEmail,
                                "verified_at" => time()
                            ];

                            $flash = "تم التحقق من البريد الإلكتروني بنجاح. يمكنك الآن تأكيد دفع الفاتورة.";
                            $flashType = "success";
                        }
                    }
                    $stmtBill->close();
                }
            }
            $stmt->close();
        }

        // الخطوة الثانية: تنفيذ الدفع بعد نجاح التحقق من البريد
        if ($action === "confirm_water_payment") {
            $postBillId = (int)($_POST["bill_id"] ?? 0);
            $verification = $_SESSION["water_payment_verified"] ?? null;

            $validVerification = is_array($verification)
                && (int)($verification["bill_id"] ?? 0) === $postBillId
                && (int)($verification["user_id"] ?? 0) === $user_id
                && (time() - (int)($verification["verified_at"] ?? 0)) <= 300;

            if (!$validVerification) {
                unset($_SESSION["water_payment_verified"]);
                $flash = "انتهت صلاحية التحقق. يرجى إدخال البريد الإلكتروني مرة أخرى.";
                $flashType = "error";
            } else {
                $stmt = $conn->prepare("
                    SELECT id, amount, status
                    FROM water_bills
                    WHERE id = ? AND user_id = ?
                    LIMIT 1
                ");
                $stmt->bind_param("ii", $postBillId, $user_id);
                $stmt->execute();
                $billCheck = $stmt->get_result();

                if ($billCheck->num_rows !== 1) {
                    $flash = "الفاتورة غير موجودة أو لا تخص حسابك.";
                    $flashType = "error";
                } else {
                    $payBillData = $billCheck->fetch_assoc();

                    if ($payBillData["status"] === "مدفوعة") {
                        $flash = "هذه الفاتورة مدفوعة مسبقًا.";
                        $flashType = "error";
                    } else {
                        $amount = (float)$payBillData["amount"];
                        $reference = "WTR-" . date("YmdHis") . "-" . $user_id . "-" . $postBillId;

                        $conn->begin_transaction();

                        try {
                            $stmtPay = $conn->prepare("
                                INSERT INTO water_payments
                                (bill_id, user_id, amount, payment_method, payment_date, status, transaction_reference)
                                VALUES (?, ?, ?, 'الدفع الإلكتروني بعد التحقق من البريد', NOW(), 'ناجحة', ?)
                            ");
                            $stmtPay->bind_param("iids", $postBillId, $user_id, $amount, $reference);
                            $stmtPay->execute();
                            $stmtPay->close();

                            $stmtBill = $conn->prepare("
                                UPDATE water_bills
                                SET status = 'مدفوعة', paid_at = NOW()
                                WHERE id = ? AND user_id = ?
                            ");
                            $stmtBill->bind_param("ii", $postBillId, $user_id);
                            $stmtBill->execute();
                            $stmtBill->close();

                            $service = "دفع فاتورة المياه";
                            $description = "تم دفع فاتورة المياه إلكترونيًا بمبلغ " . number_format($amount, 2) . " ₪ بعد التحقق من البريد الإلكتروني.";
                            $status = "مكتمل";
                            $notes = "رقم العملية: " . $reference . " | تم التحقق من البريد الإلكتروني.";

                            $stmtReq = $conn->prepare("
                                INSERT INTO requests
                                (user_id, service, description, status, created_at, notes)
                                VALUES (?, ?, ?, ?, NOW(), ?)
                            ");
                            $stmtReq->bind_param("issss", $user_id, $service, $description, $status, $notes);
                            $stmtReq->execute();
                            $stmtReq->close();

                            $conn->commit();
                            unset($_SESSION["water_payment_verified"]);
                            $flash = "تم دفع فاتورة المياه بنجاح. رقم العملية: " . $reference;
                            $flashType = "success";
                        } catch (Throwable $e) {
                            $conn->rollback();
                            $flash = "حدث خطأ أثناء عملية الدفع، ولم يتم خصم المبلغ.";
                            $flashType = "error";
                        }
                    }
                }
                $stmt->close();
            }
        }

        // طلب صيانة
        if ($action === "maintenance_request") {
            $location = trim($_POST["location"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($location === "" || $description === "") {
                $flash = "يرجى تعبئة موقع المشكلة ووصف العطل.";
                $flashType = "error";
            } else {
                $service = "طلب صيانة المياه";
                $fullDescription = "الموقع: " . $location . " | المشكلة: " . $description;
                $status = "قيد المعالجة";
                $notes = "تم استلام طلب الصيانة وسيتم تحويله للقسم المختص.";

                $stmt = $conn->prepare("
                    INSERT INTO requests
                    (user_id, service, description, status, created_at, notes)
                    VALUES (?, ?, ?, ?, NOW(), ?)
                ");
                $stmt->bind_param("issss", $user_id, $service, $fullDescription, $status, $notes);

                if ($stmt->execute()) {
                    $requestNumber = $conn->insert_id;
                    $flash = "تم إرسال طلب الصيانة بنجاح. رقم الطلب: #" . $requestNumber;
                    $flashType = "success";
                } else {
                    $flash = "تعذر إرسال طلب الصيانة.";
                    $flashType = "error";
                }
                $stmt->close();
            }
        }

        // بلاغ تسرب
        if ($action === "leak_report") {
            $location = trim($_POST["location"] ?? "");
            $description = trim($_POST["description"] ?? "");

            if ($location === "" || $description === "") {
                $flash = "يرجى تعبئة موقع التسرب ووصفه.";
                $flashType = "error";
            } else {
                $service = "بلاغ تسرب مياه";
                $fullDescription = "موقع التسرب: " . $location . " | التفاصيل: " . $description;
                $status = "قيد المعالجة";
                $notes = "تم تسجيل البلاغ وسيتم تحويله للفريق المختص.";

                $stmt = $conn->prepare("
                    INSERT INTO requests
                    (user_id, service, description, status, created_at, notes)
                    VALUES (?, ?, ?, ?, NOW(), ?)
                ");
                $stmt->bind_param("issss", $user_id, $service, $fullDescription, $status, $notes);

                if ($stmt->execute()) {
                    $requestNumber = $conn->insert_id;
                    $flash = "تم إرسال بلاغ التسرب بنجاح. رقم البلاغ: #" . $requestNumber;
                    $flashType = "success";
                } else {
                    $flash = "تعذر إرسال بلاغ التسرب.";
                    $flashType = "error";
                }
                $stmt->close();
            }
        }
    }



if ($isLoggedIn) {

// ========================================
// إنشاء بيانات أولية تلقائيًا للمواطن الجديد
// ========================================

$stmt = $conn->prepare("SELECT id FROM water_consumption WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$hasConsumption = $stmt->get_result()->num_rows > 0;
$stmt->close();

if (!$hasConsumption) {
    $defaultConsumption = 18.5;
    $defaultLimit = 30;
    $defaultDate = date("Y-m-d");

    $stmt = $conn->prepare("
        INSERT INTO water_consumption
        (user_id, consumption, reading_date, monthly_limit)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("idsd", $user_id, $defaultConsumption, $defaultDate, $defaultLimit);
    $stmt->execute();
    $stmt->close();
}

$stmt = $conn->prepare("SELECT id FROM water_bills WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$hasBill = $stmt->get_result()->num_rows > 0;
$stmt->close();

/*
 * قيمة فاتورة المياه تكون مستقلة لكل مستخدم.
 * إذا لم تكن للمواطن فاتورة، ينشئ النظام قيمة مختلفة
 * اعتمادًا على user_id، بدون إدخال يدوي لكل مواطن.
 */
$personalWaterBillAmount = 15.00 + (($user_id * 7) % 51) + 0.50;

if (!$hasBill) {
    $defaultMonth = "سبتمبر 2026";
    $defaultAmount = $personalWaterBillAmount;
    $defaultDueDate = "2026-09-30";
    $defaultStatus = "غير مدفوعة";

    $stmt = $conn->prepare("
        INSERT INTO water_bills
        (user_id, billing_month, amount, due_date, status)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("isdss", $user_id, $defaultMonth, $defaultAmount, $defaultDueDate, $defaultStatus);
    $stmt->execute();
    $stmt->close();
} else {
    /*
     * الحسابات التي أُنشئت سابقًا بالقيمة العامة 24.50
     * يتم تحويلها تلقائيًا إلى قيمة خاصة بالمستخدم.
     * لا نغيّر الفاتورة إذا كانت مدفوعة.
     */
    $stmt = $conn->prepare("
        UPDATE water_bills
        SET amount = ?
        WHERE user_id = ?
          AND amount = 24.50
          AND status = 'غير مدفوعة'
    ");
    $stmt->bind_param("di", $personalWaterBillAmount, $user_id);
    $stmt->execute();
    $stmt->close();
}

// ========================================
// استهلاك المياه للمواطن الحالي
// ========================================

$waterConsumption = 0;
$monthlyLimit = 30;

$stmt = $conn->prepare("
    SELECT consumption, monthly_limit
    FROM water_consumption
    WHERE user_id = ?
    ORDER BY reading_date DESC, id DESC
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $waterData = $result->fetch_assoc();

    $waterConsumption = (float)$waterData["consumption"];
    $monthlyLimit = (float)$waterData["monthly_limit"];
}

$stmt->close();

// حساب نسبة الاستهلاك
if ($monthlyLimit > 0) {
    $consumptionPercent = round(
        ($waterConsumption / $monthlyLimit) * 100
    );
} else {
    $consumptionPercent = 0;
}

$consumptionPercent = min($consumptionPercent, 100);

// ========================================
// جلب آخر فاتورة للمواطن الحالي
// ========================================

$billId = 0;
$billAmount = 0;
$billStatus = "لا توجد فاتورة";
$billMonth = "لا توجد فاتورة";
$billDueDate = "";

$stmt = $conn->prepare("
    SELECT id, billing_month, amount, due_date, status, paid_at
    FROM water_bills
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$billResult = $stmt->get_result();

if ($billResult->num_rows > 0) {

    $billData = $billResult->fetch_assoc();

    $billId = (int)$billData["id"];
    $billAmount = (float)$billData["amount"];
    $billMonth = $billData["billing_month"];
    $billStatus = $billData["status"];
    $billDueDate = $billData["due_date"];
}

$stmt->close();

// ========================================
// عدد طلبات المواطن
// ========================================

$requestCount = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM requests
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requestResult = $stmt->get_result();

if ($requestResult->num_rows > 0) {

    $requestData = $requestResult->fetch_assoc();
    $requestCount = (int)$requestData["total"];
}

$stmt->close();

// ========================================
// آخر طلبات المواطن
// ========================================

$waterRequests = [];

$stmt = $conn->prepare("
    SELECT id, service, description, status, created_at, notes
    FROM requests
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 5
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requestsResult = $stmt->get_result();

while ($row = $requestsResult->fetch_assoc()) {
    $waterRequests[] = $row;
}

$stmt->close();


} else {
    $waterConsumption = 0;
    $monthlyLimit = 30;
    $consumptionPercent = 0;
    $billId = 0;
    $billAmount = 0;
    $billStatus = "يتطلب تسجيل الدخول";
    $billMonth = "—";
    $billDueDate = "";
    $requestCount = 0;
    $waterRequests = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>خدمات المياه | المدينة الذكية</title>

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        /* ========================================
           GENERAL
        ======================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Tahoma", Arial, sans-serif;
        }

        body {
            background:
                radial-gradient(circle at 80% 10%, rgba(0, 217, 255, .08), transparent 25%),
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
                linear-gradient(
                    180deg,
                    rgba(2, 15, 25, .98),
                    rgba(2, 11, 19, .98)
                );
            border-left: 1px solid rgba(53, 217, 255, .25);
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 10px 0 40px rgba(0, 0, 0, .25);
        }

        .sidebar-logo {
            text-align: center;
            padding: 28px 15px 22px;
            border-bottom: 1px solid rgba(53, 217, 255, .12);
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
            position: relative;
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
            background: linear-gradient(
                90deg,
                rgba(53,217,255,.16),
                rgba(53,217,255,.05)
            );
            box-shadow:
                inset 3px 0 #35d9ff,
                0 0 18px rgba(53,217,255,.06);
        }

        .sidebar-menu a:hover i,
        .sidebar-menu a.active i {
            text-shadow: 0 0 12px #35d9ff;
        }

        .notification-badge {
            margin-right: auto;
            background: #ff3e58;
            color: white;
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
            background: rgba(2, 12, 20, .72);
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
            color: #35d9ff;
            font-size: 27px;
            filter: drop-shadow(0 0 8px rgba(53,217,255,.5));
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
            color: white;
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
            color: white;
        }


        /* ========================================
           HERO
        ======================================== */

        .water-hero {
            margin: 28px 35px;
            min-height: 300px;
            border-radius: 24px;
            overflow: hidden;
            position: relative;

            background-image:
                linear-gradient(
                    90deg,
                    rgba(2,12,22,.92) 0%,
                    rgba(2,12,22,.72) 35%,
                    rgba(2,12,22,.20) 70%,
                    rgba(2,12,22,.05)
                ),
                url("images/water.jpg");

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
            background: rgba(0,217,255,.12);
            border: 1px solid #35d9ff;
            color: #35d9ff;
            font-size: 28px;
            margin-bottom: 18px;
            box-shadow: 0 0 22px rgba(53,217,255,.2);
        }

        .hero-content h1 {
            font-size: 40px;
            margin-bottom: 14px;
        }

        .hero-content h1 span {
            color: #35d9ff;
            text-shadow: 0 0 15px rgba(53,217,255,.4);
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
            border: 1px solid rgba(53,217,255,.25);
            background: rgba(0,0,0,.18);
            border-radius: 12px;
            font-size: 12px;
        }

        .hero-feature i {
            color: #35d9ff;
        }

        .drop {
            position: absolute;
            width: 8px;
            height: 12px;
            border-radius: 60% 60% 60% 0;
            background: #35d9ff;
            transform: rotate(-45deg);
            opacity: .65;
            animation: dropFloat 4s infinite ease-in-out;
        }

        .drop:nth-child(1) {
            right: 20%;
            top: 25%;
        }

        .drop:nth-child(2) {
            right: 28%;
            top: 65%;
            animation-delay: 1s;
        }

        .drop:nth-child(3) {
            right: 45%;
            top: 35%;
            animation-delay: 2s;
        }

        @keyframes dropFloat {

            0%,100% {
                transform: translateY(0) rotate(-45deg);
                opacity: .25;
            }

            50% {
                transform: translateY(-18px) rotate(-45deg);
                opacity: .9;
            }

        }


        /* ========================================
           STATUS CARDS
        ======================================== */

        .section {
            padding: 0 35px;
            margin-bottom: 24px;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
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
            border-color: #35d9ff;
            box-shadow: 0 10px 30px rgba(53,217,255,.12);
        }

        .status-card::after {
            content: "";
            position: absolute;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: rgba(53,217,255,.05);
            left: -25px;
            bottom: -35px;
        }

        .status-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(53,217,255,.12);
            border: 1px solid rgba(53,217,255,.35);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #35d9ff;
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
            color: #35d9ff;
            margin-left: 7px;
        }

        .select-box {
            border: 1px solid rgba(53,217,255,.25);
            border-radius: 8px;
            padding: 6px 10px;
            color: #9fb6c0;
            background: #061c28;
            font-size: 11px;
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
                    #087ca8,
                    #35d9ff
                );
            box-shadow: 0 0 15px rgba(53,217,255,.18);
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
            height: 38%;
            animation-delay: .2s;
        }

        .bar-wrapper:nth-child(4) .bar {
            height: 62%;
            animation-delay: .3s;
        }

        .bar-wrapper:nth-child(5) .bar {
            height: 72%;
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
                    #35d9ff <?php echo $consumptionPercent; ?>%,
                    rgba(53,217,255,.12) 0
                );
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            box-shadow: 0 0 30px rgba(53,217,255,.08);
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
            color: #35d9ff;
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
            border: 1px solid rgba(53,217,255,.16);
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
            border-color: rgba(53,217,255,.4);
        }

        .tip i {
            color: #2ee6a6;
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
            color: #35d9ff;
            margin-left: 8px;
        }

        .section-heading p {
            color: #839ca7;
            font-size: 12px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            background: rgba(53,217,255,.05);
            border-radius: 50%;
            left: -50px;
            bottom: -50px;
        }

        .service-card:hover {
            transform: translateY(-7px);
            border-color: #35d9ff;
            box-shadow: 0 15px 35px rgba(53,217,255,.12);
        }

        .service-icon {
            width: 53px;
            height: 53px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(53,217,255,.10);
            border: 1px solid rgba(53,217,255,.35);
            color: #35d9ff;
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
            border: 1px solid #35d9ff;
            border-radius: 20px;
            padding: 7px 16px;
            color: #35d9ff;
            font-size: 11px;
            transition: .25s;
        }

        .service-btn:hover {
            background: #35d9ff;
            color: #021018;
            box-shadow: 0 0 18px rgba(53,217,255,.3);
        }


        /* ========================================
           BOTTOM
        ======================================== */

        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 1.15fr .85fr;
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
            color: #35d9ff;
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
            color: #35d9ff;
            font-size: 18px;
        }

        .pay-btn {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 13px;
            background: linear-gradient(90deg, #35d9ff, #1db7e0);
            color: #021018;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .pay-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(53,217,255,.25);
        }



        /* ========================================
           ACTIONS / MODALS
        ======================================== */

        .flash-message {
            margin: 20px 35px 0;
            padding: 14px 18px;
            border-radius: 13px;
            border: 1px solid rgba(46,230,166,.35);
            background: rgba(46,230,166,.08);
            color: #dffef3;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 25px rgba(0,0,0,.18);
        }

        .flash-message.error {
            border-color: rgba(255,82,107,.4);
            background: rgba(255,82,107,.08);
        }

        .action-modal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 5000;
            background: rgba(0,0,0,.72);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .action-modal.show {
            display: flex;
        }

        .modal-box {
            width: min(520px, 100%);
            background: linear-gradient(145deg,#062536,#03151f);
            border: 1px solid rgba(53,217,255,.35);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 20px 70px rgba(0,0,0,.55);
            animation: modalIn .3s ease;
        }

        @keyframes modalIn {
            from { transform: translateY(20px) scale(.96); opacity: 0; }
            to { transform: translateY(0) scale(1); opacity: 1; }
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

        .modal-head h3 i {
            color: #35d9ff;
            margin-left: 8px;
        }

        .close-modal {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(255,255,255,.04);
            color: #fff;
            cursor: pointer;
            font-size: 16px;
        }

        .modal-label {
            display: block;
            color: #a9c0ca;
            font-size: 12px;
            margin: 12px 0 7px;
        }

        .modal-input,
        .modal-textarea {
            width: 100%;
            border: 1px solid rgba(53,217,255,.22);
            background: rgba(0,0,0,.22);
            color: #fff;
            border-radius: 11px;
            padding: 12px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
        }

        .modal-input:focus,
        .modal-textarea:focus {
            border-color: #35d9ff;
            box-shadow: 0 0 15px rgba(53,217,255,.08);
        }

        .modal-textarea {
            min-height: 105px;
            resize: vertical;
        }

        .modal-submit {
            width: 100%;
            margin-top: 18px;
            border: none;
            border-radius: 11px;
            padding: 13px;
            background: linear-gradient(90deg,#35d9ff,#1db7e0);
            color: #021018;
            font-weight: bold;
            cursor: pointer;
        }

        .modal-submit:hover {
            box-shadow: 0 8px 25px rgba(53,217,255,.22);
            transform: translateY(-2px);
        }

        .request-list {
            margin-top: 18px;
        }

        .request-item {
            padding: 12px;
            margin-bottom: 8px;
            border-radius: 11px;
            border: 1px solid rgba(53,217,255,.13);
            background: rgba(0,0,0,.12);
        }

        .request-item strong {
            font-size: 12px;
        }

        .request-item small {
            display: block;
            margin-top: 5px;
            color: #7f9aa5;
            line-height: 1.7;
        }

        .status-pill {
            display: inline-block;
            margin-top: 7px;
            padding: 4px 9px;
            border-radius: 12px;
            background: rgba(53,217,255,.09);
            color: #35d9ff;
            font-size: 10px;
        }

        /* ========================================
           RESPONSIVE
        ======================================== */

        @media (max-width: 1200px) {

            .status-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .analytics-grid {
                grid-template-columns: 1fr 1fr;
            }

            .analytics-grid .chart-panel {
                grid-column: 1 / -1;
            }

            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 850px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-right: 210px;
            }

            .water-hero {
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

        @media (max-width: 650px) {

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

        <a href="<?php echo $isLoggedIn ? 'settings.php' : 'register.php'; ?>">
            <i class="fa-solid fa-gear"></i>
            <?php echo $isLoggedIn ? 'الإعدادات' : 'إنشاء حساب'; ?>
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

            <i class="fa-solid fa-droplet"></i>

            خدمات المياه

        </div>


        <div class="top-actions">

            <div class="search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    placeholder="البحث ..."
                >

            </div>


            <a href="notifications.php" class="top-icon">

                <i class="fa-solid fa-bell"></i>

                <span class="badge">3</span>

            </a>


            <a href="<?php echo $isLoggedIn ? 'profile.php' : 'login.php'; ?>" class="top-icon">

                <i class="fa-solid fa-user"></i>

            </a>

        </div>

    </header>



    <?php if ($flash !== ""): ?>
        <div class="flash-message <?php echo $flashType === "error" ? "error" : ""; ?>">
            <i class="fa-solid <?php echo $flashType === "error" ? "fa-circle-exclamation" : "fa-circle-check"; ?>"></i>
            <span><?php echo htmlspecialchars($flash); ?></span>
        </div>
    <?php endif; ?>

    <!-- ========================================
         HERO
    ======================================== -->

    <section class="water-hero">

        <span class="drop"></span>
        <span class="drop"></span>
        <span class="drop"></span>


        <div class="hero-content">






            <div class="hero-features">




     

            </div>

        </div>

    </section>


    <!-- ========================================
         STATUS
    ======================================== -->

    <section class="section">

        <div class="status-grid">


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-circle-check"></i>

                </div>

                <small>
                    حالة الشبكة
                </small>

                <h3>
                    مستقرة
                </h3>

                <p>

                    <span class="pulse-dot"></span>

                    الخدمة تعمل بشكل طبيعي

                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-droplet"></i>

                </div>

                <small>
                    الاستهلاك الشهري
                </small>

                <h3>

                    <span id="consumption">0</span> م³

                </h3>

                <p>
                    <?php echo $isLoggedIn ? 'استهلاك المواطن الحالي' : 'سجّل الدخول لعرض استهلاكك'; ?>
                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-gauge-high"></i>

                </div>

                <small>
                    ضغط المياه
                </small>

                <h3>
                    جيد
                </h3>

                <p>
                    الضغط 3.8 بار
                </p>

            </div>


            <div class="status-card">

                <div class="status-icon">

                    <i class="fa-solid fa-calendar-check"></i>

                </div>

                <small>
                    حالة الفاتورة
                </small>

                <h3>
                    <?php echo htmlspecialchars($billStatus); ?>
                </h3>

                <p>
                    <?php echo $isLoggedIn ? 'بيانات حسابك الحالية' : 'الخدمة متاحة للجميع'; ?>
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

                        تحليل استهلاك المياه

                    </h2>


                    <div class="select-box">

                        آخر 6 أشهر

                        <i class="fa-solid fa-chevron-down"></i>

                    </div>

                </div>


                <div class="chart">

                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">أبريل</span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">مايو</span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">يونيو</span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">يوليو</span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">أغسطس</span>

                    </div>


                    <div class="bar-wrapper">

                        <div class="bar"></div>

                        <span class="month">سبتمبر</span>

                    </div>

                </div>

            </div>


            <!-- DONUT -->

            <div class="panel">

                <div class="panel-title">

                    <h2>
                        <?php echo $isLoggedIn ? 'نسبة استهلاكك' : 'استهلاك المياه'; ?>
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


                <div style="text-align:center;color:#9ab0ba;font-size:11px;">

                    <?php echo $isLoggedIn ? 'استهلاكك الحالي:' : 'بيانات الاستهلاك الشخصية:'; ?>

                    <b style="color:#35d9ff;">

                        <?php echo $isLoggedIn ? number_format($waterConsumption, 1) . ' م³' : 'متاحة بعد تسجيل الدخول'; ?>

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

                        <i class="fa-solid fa-wrench"></i>

                        إصلاح التسريبات فورًا

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-leaf"></i>

                        استخدام الأجهزة الموفرة

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-faucet-drip"></i>

                        إغلاق الصنابير جيدًا

                    </div>


                    <div class="tip">

                        <i class="fa-solid fa-recycle"></i>

                        إعادة استخدام المياه الرمادية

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

                    <i class="fa-solid fa-grid-2"></i>

                    خدمات المياه

                </h2>

                <p>
                    اختر الخدمة التي تحتاجها
                </p>

            </div>

        </div>


        <div class="services-grid">


            <!-- 1 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-chart-simple"></i>

                </div>

                <h3>
                    استهلاك المياه
                </h3>

                <p>
                    الاطلاع على استهلاك المياه الشهري
                    وتحليل القراءات.
                </p>

                <a href="<?php echo $isLoggedIn ? '#consumption-section' : 'login.php'; ?>" class="service-btn">

                    <?php echo $isLoggedIn ? 'عرض الاستهلاك' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- 2 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-file-invoice"></i>

                </div>

                <h3>
                    فاتورة المياه
                </h3>

                <p>
                    عرض تفاصيل الفاتورة الحالية
                    والفواتير السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? '#bill-section' : 'login.php'; ?>" class="service-btn">

                    <?php echo $isLoggedIn ? 'عرض الفاتورة' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- 3 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-credit-card"></i>

                </div>

                <h3>
                    دفع الفاتورة
                </h3>

                <p>
                    تسديد فاتورة المياه إلكترونيًا
                    بطريقة سهلة وآمنة.
                </p>

                <a href="<?php echo $isLoggedIn ? '#bill-section' : 'login.php'; ?>" class="service-btn">

                    <?php echo $isLoggedIn ? 'دفع الآن' : 'تسجيل الدخول للدفع'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- 4 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-wrench"></i>

                </div>

                <h3>
                    طلب صيانة
                </h3>

                <p>
                    إرسال طلب لإصلاح مشاكل المياه
                    داخل المنزل.
                </p>

                <a href="<?php echo $isLoggedIn ? '#' : 'login.php'; ?>"
                   class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('maintenanceModal'); return false;"<?php endif; ?>>

                    <?php echo $isLoggedIn ? 'تقديم طلب' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- 5 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-droplet-slash"></i>

                </div>

                <h3>
                    الإبلاغ عن تسرب
                </h3>

                <p>
                    الإبلاغ عن تسرب مياه داخل الحي
                    أو في أحد الشوارع.
                </p>

                <a href="<?php echo $isLoggedIn ? '#' : 'login.php'; ?>"
                   class="service-btn"
                   <?php if ($isLoggedIn): ?>onclick="openModal('leakModal'); return false;"<?php endif; ?>>

                    <?php echo $isLoggedIn ? 'إرسال بلاغ' : 'تسجيل الدخول'; ?>

                    <i class="fa-solid fa-arrow-left"></i>

                </a>

            </div>


            <!-- 6 -->

            <div class="service-card">

                <div class="service-icon">

                    <i class="fa-solid fa-clock-rotate-left"></i>

                </div>

                <h3>
                    متابعة الطلبات
                </h3>

                <p>
                    متابعة حالة طلبات المياه
                    والصيانة والبلاغات السابقة.
                </p>

                <a href="<?php echo $isLoggedIn ? 'requests.php' : 'login.php'; ?>" class="service-btn">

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



            <!-- MY REQUESTS -->
            <div class="panel" id="requests-section">
                <div class="panel-title">
                    <h2>
                        <i class="fa-solid fa-list-check"></i>
                        آخر طلباتي
                    </h2>
                    <a href="<?php echo $isLoggedIn ? 'requests.php' : 'login.php'; ?>" style="font-size:11px;color:#35d9ff;">
                        <?php echo $isLoggedIn ? 'عرض الكل' : 'تسجيل الدخول'; ?>
                    </a>
                </div>

                <div class="request-list">
                    <?php if (!$isLoggedIn): ?>
                        <div class="request-item">
                            <strong>الطلبات الشخصية متاحة بعد تسجيل الدخول</strong>
                            <small>سجّل الدخول لعرض طلباتك ومتابعتها.</small>
                            <a href="login.php" class="status-pill">تسجيل الدخول</a>
                        </div>
                    <?php elseif (count($waterRequests) > 0): ?>
                        <?php foreach ($waterRequests as $request): ?>
                            <div class="request-item">
                                <strong>
                                    #<?php echo (int)$request["id"]; ?>
                                    — <?php echo htmlspecialchars($request["service"]); ?>
                                </strong>
                                <small>
                                    <?php echo htmlspecialchars($request["description"]); ?>
                                </small>
                                <span class="status-pill">
                                    <?php echo htmlspecialchars($request["status"]); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="request-item">
                            <strong>لا توجد طلبات حتى الآن</strong>
                            <small>عند تقديم طلب صيانة أو بلاغ تسرب سيظهر هنا مباشرة.</small>
                        </div>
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

                    <span style="font-size:11px;color:#35d9ff;">
                        عرض الكل
                    </span>

                </div>


                <div class="notifications">


                    <div class="notice">

                        <div class="notice-icon">

                            <i class="fa-solid fa-check"></i>

                        </div>

                        <div>

                            <strong>
                                تم تحديث بيانات استهلاك المياه
                            </strong>

                            <span>
                                بيانات الاستهلاك مرتبطة بحساب المواطن الحالي
                            </span>

                        </div>

                    </div>


                    <div class="notice">

                        <div class="notice-icon">

                            <i class="fa-solid fa-info"></i>

                        </div>

                        <div>

                            <strong>
                                متابعة خدمات المياه
                            </strong>

                            <span>
                                يمكنك تقديم طلبات الصيانة والبلاغات من خلال المنصة
                            </span>

                        </div>

                    </div>


                    <?php if ($consumptionPercent >= 80): ?>

                    <div class="notice warning">

                        <div class="notice-icon">

                            <i class="fa-solid fa-triangle-exclamation"></i>

                        </div>

                        <div>

                            <strong>
                                تنبيه: استهلاك مرتفع
                            </strong>

                            <span>
                                استهلاكك اقترب من الحد الشهري المحدد
                            </span>

                        </div>

                    </div>

                    <?php else: ?>

                    <div class="notice">

                        <div class="notice-icon">

                            <i class="fa-solid fa-leaf"></i>

                        </div>

                        <div>

                            <strong>
                                استهلاكك ضمن المعدل
                            </strong>

                            <span>
                                استهلاك المياه الحالي ضمن الحد الشهري
                            </span>

                        </div>

                    </div>

                    <?php endif; ?>


                </div>

            </div>


            <!-- BILL -->

            <div class="panel bill" id="bill-section">

                <div class="bill-top">

                    <div>

                        <h2>
                            الفاتورة الحالية
                        </h2>

                        <div class="bill-date">

                            <?php echo htmlspecialchars($user_name); ?>

                            <br>

                            حساب المواطن الحالي

                        </div>

                    </div>

                    <i class="fa-solid fa-file-invoice"></i>

                </div>


                <?php if (!$isLoggedIn): ?>

                    <div class="bill-date">

                        تفاصيل الفاتورة الشخصية والدفع متاحة بعد تسجيل الدخول.

                    </div>

                    <div class="bill-price">

                        — <span>₪</span>

                    </div>

                    <a href="login.php" class="pay-btn" style="display:block;text-align:center;">

                        <i class="fa-solid fa-right-to-bracket"></i>

                        تسجيل الدخول للوصول إلى الفاتورة

                    </a>

                <?php elseif ($billId > 0): ?>

                    <div class="bill-date">

                        فاتورة شهر:

                        <b style="color:#fff;">
                            <?php echo htmlspecialchars($billMonth); ?>
                        </b>

                        <br>

                        آخر موعد للدفع:

                        <b style="color:#fff;">
                            <?php echo htmlspecialchars($billDueDate); ?>
                        </b>

                        <br>

                        حالة الفاتورة:

                        <b style="color:#35e7ad;">
                            <?php echo htmlspecialchars($billStatus); ?>
                        </b>

                    </div>


                    <div class="bill-price">

                        <?php echo number_format($billAmount, 2); ?>

                        <span>
                            ₪
                        </span>

                    </div>


                    <?php if ($billStatus === "مدفوعة"): ?>

                        <button
                            class="pay-btn"
                            style="background:linear-gradient(90deg,#2ee6a6,#1bbf89);"
                            disabled
                        >

                            <i class="fa-solid fa-circle-check"></i>

                            الفاتورة مدفوعة

                        </button>

                    <?php else: ?>

                        <button
                            type="button"
                            class="pay-btn"
                            onclick="openModal('waterEmailModal')"
                        >

                            <i class="fa-solid fa-shield-halved"></i>

                            تأكيد ودفع الفاتورة

                        </button>

                    <?php endif; ?>

                <?php else: ?>

                    <div class="bill-date">

                        لا توجد فاتورة مياه مسجلة حاليًا على حسابك.

                    </div>


                    <div class="bill-price">

                        0.00

                        <span>
                            ₪
                        </span>

                    </div>


                    <button
                        class="pay-btn"
                        disabled
                        style="opacity:.5;cursor:not-allowed;"
                    >

                        لا توجد فاتورة للدفع

                    </button>

                <?php endif; ?>


            </div>


        </div>

    </section>



    <!-- ========================================
         WATER ACTION MODALS
    ======================================== -->

    <div class="action-modal" id="maintenanceModal" onclick="closeModalOutside(event, 'maintenanceModal')">
        <div class="modal-box">
            <div class="modal-head">
                <h3><i class="fa-solid fa-wrench"></i> طلب صيانة المياه</h3>
                <button type="button" class="close-modal" onclick="closeModal('maintenanceModal')">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="maintenance_request">

                <label class="modal-label">موقع المشكلة</label>
                <input class="modal-input"
                       type="text"
                       name="location"
                       placeholder="مثال: المنزل - حي النخيل"
                       required>

                <label class="modal-label">وصف المشكلة</label>
                <textarea class="modal-textarea"
                          name="description"
                          placeholder="اكتبي تفاصيل العطل أو المشكلة..."
                          required></textarea>

                <button class="modal-submit" type="submit">
                    <i class="fa-solid fa-paper-plane"></i>
                    إرسال طلب الصيانة
                </button>
            </form>
        </div>
    </div>

    <div class="action-modal" id="leakModal" onclick="closeModalOutside(event, 'leakModal')">
        <div class="modal-box">
            <div class="modal-head">
                <h3><i class="fa-solid fa-droplet-slash"></i> الإبلاغ عن تسرب</h3>
                <button type="button" class="close-modal" onclick="closeModal('leakModal')">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="leak_report">

                <label class="modal-label">موقع التسرب</label>
                <input class="modal-input"
                       type="text"
                       name="location"
                       placeholder="مثال: شارع 12 - حي المدينة الذكية"
                       required>

                <label class="modal-label">تفاصيل التسرب</label>
                <textarea class="modal-textarea"
                          name="description"
                          placeholder="اكتبي وصف التسرب ومكانه بالتفصيل..."
                          required></textarea>

                <button class="modal-submit" type="submit">
                    <i class="fa-solid fa-paper-plane"></i>
                    إرسال البلاغ
                </button>
            </form>
        </div>
    </div>

    <!-- ==============================
         WATER PAYMENT EMAIL VERIFICATION
    ============================== -->

    <div class="action-modal" id="waterEmailModal" onclick="closeModalOutside(event, 'waterEmailModal')">
        <div class="modal-box">

            <div class="modal-head">
                <h3>
                    <i class="fa-solid fa-shield-halved"></i>
                    تأكيد هوية صاحب الحساب
                </h3>

                <button type="button" class="close-modal" onclick="closeModal('waterEmailModal')">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <p style="color:#a9c0ca;line-height:1.9;font-size:13px;">
                قبل دفع فاتورة المياه، يرجى إدخال البريد الإلكتروني المسجل في حسابك.
                سيتم السماح بالدفع فقط إذا كان البريد مطابقًا لبيانات الحساب.
            </p>

            <form method="POST">
                <input type="hidden" name="action" value="verify_water_email">
                <input type="hidden" name="bill_id" value="<?php echo (int)$billId; ?>">

                <label class="modal-label">البريد الإلكتروني المسجل بالحساب</label>
                <input
                    type="email"
                    name="email"
                    class="modal-input"
                    placeholder="أدخل البريد الإلكتروني"
                    autocomplete="email"
                    required
                >

                <button class="modal-submit" type="submit">
                    <i class="fa-solid fa-check"></i>
                    التحقق من البريد
                </button>
            </form>

        </div>
    </div>

    <?php if (isset($_SESSION["water_payment_verified"]) && (int)($_SESSION["water_payment_verified"]["bill_id"] ?? 0) === (int)$billId): ?>
    <div class="action-modal show" id="waterConfirmModal" onclick="closeModalOutside(event, 'waterConfirmModal')">
        <div class="modal-box">

            <div class="modal-head">
                <h3>
                    <i class="fa-solid fa-circle-check"></i>
                    تم التحقق من البريد
                </h3>

                <button type="button" class="close-modal" onclick="closeModal('waterConfirmModal')">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div style="padding:14px;border:1px solid rgba(46,230,166,.25);background:rgba(46,230,166,.07);border-radius:12px;line-height:1.9;">
                <strong style="color:#2ee6a6;">البريد الإلكتروني مطابق لحسابك ✓</strong>
                <br>
                <span style="color:#c4d3d9;font-size:13px;">
                    مبلغ الفاتورة: <?php echo number_format($billAmount, 2); ?> ₪
                </span>
            </div>

            <p style="color:#a9c0ca;line-height:1.9;font-size:13px;margin-top:15px;">
                هل تريد تأكيد دفع فاتورة المياه؟ بعد التأكيد سيتم تسجيل الفاتورة كمدفوعة.
            </p>

            <form method="POST">
                <input type="hidden" name="action" value="confirm_water_payment">
                <input type="hidden" name="bill_id" value="<?php echo (int)$billId; ?>">

                <button class="modal-submit" type="submit" style="background:linear-gradient(90deg,#2ee6a6,#1bbf89);">
                    <i class="fa-solid fa-circle-check"></i>
                    تأكيد دفع الفاتورة
                </button>
            </form>

        </div>
    </div>
    <?php endif; ?>

</main>


<!-- ========================================
     JAVASCRIPT
======================================== -->

<script>


// ========================================
// Animated Consumption Counter
// ========================================

const counter = document.getElementById("consumption");

const target = <?php echo $waterConsumption; ?>;

let current = 0;

const duration = 1300;

const startTime = performance.now();


function animateCounter(time) {

    const progress =
        Math.min((time - startTime) / duration, 1);

    current = target * progress;

    counter.textContent =
        current.toFixed(1);

    if (progress < 1) {

        requestAnimationFrame(animateCounter);

    }

}


requestAnimationFrame(animateCounter);


// ========================================
// Modal Controls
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

function closeModalOutside(event, id) {
    if (event.target.id === id) {
        closeModal(id);
    }
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        document.querySelectorAll(".action-modal.show").forEach(modal => {
            closeModal(modal.id);
        });
    }
});

// ========================================
// Service Hover Effect
// ========================================

const cards =
    document.querySelectorAll(".service-card");


cards.forEach(card => {

    card.addEventListener("mouseenter", () => {

        card.style.transform = "translateY(-7px)";

    });


    card.addEventListener("mouseleave", () => {

        card.style.transform = "";

    });

});

</script>


</body>

</html>