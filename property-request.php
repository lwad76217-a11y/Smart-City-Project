<?php

session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// =========================
// التحقق من تسجيل الدخول
// =========================

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];


// =========================
// الحصول على رقم العقار
// =========================

$property_id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

if ($property_id <= 0) {
    die("رقم العقار غير صحيح.");
}


// =========================
// جلب بيانات العقار
// =========================

$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");

if (!$stmt) {
    die("خطأ في تجهيز الاستعلام: " . $conn->error);
}

$stmt->bind_param("i", $property_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("العقار غير موجود.");
}

$property = $result->fetch_assoc();

$stmt->close();


// =========================
// بيانات العقار
// =========================

$title = $property["title"];
$location = $property["location"];
$price = $property["price"];
$image = $property["image"];
$status = $property["status"];


// =========================
// معالجة إرسال الطلب + التحقق من البريد
// =========================

$success = false;
$error = "";
$flash = "";
$flashType = "success";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if ($action === "verify_property_email") {

        $enteredEmail = strtolower(trim($_POST["email"] ?? ""));
        $postPropertyId = (int)($_POST["property_id"] ?? 0);
        $description = trim($_POST["description"] ?? "");

        if ($postPropertyId !== $property_id) {
            $flash = "العقار غير صحيح.";
            $flashType = "error";

        } elseif ($description === "") {
            $flash = "يرجى كتابة تفاصيل الطلب.";
            $flashType = "error";

        } else {

            $stmtEmail = $conn->prepare("
                SELECT email
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            if (!$stmtEmail) {
                $flash = "تعذر تجهيز عملية التحقق.";
                $flashType = "error";

            } else {

                $stmtEmail->bind_param("i", $user_id);
                $stmtEmail->execute();
                $emailResult = $stmtEmail->get_result();

                if ($emailResult->num_rows !== 1) {
                    $flash = "تعذر التحقق من بيانات الحساب.";
                    $flashType = "error";

                } else {

                    $userData = $emailResult->fetch_assoc();
                    $accountEmail = strtolower(trim($userData["email"]));

                    if ($enteredEmail === "" || !filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
                        $flash = "يرجى إدخال بريد إلكتروني صحيح.";
                        $flashType = "error";

                    } elseif ($enteredEmail !== $accountEmail) {
                        $flash = "البريد الإلكتروني غير مطابق للبريد المسجل في حسابك.";
                        $flashType = "error";

                    } else {

                        $_SESSION["property_request_verified"] = [
                            "property_id" => $property_id,
                            "user_id" => $user_id,
                            "email" => $accountEmail,
                            "description" => $description,
                            "verified_at" => time()
                        ];

                        $flash = "تم التحقق من البريد الإلكتروني بنجاح. يمكنك الآن تأكيد إرسال طلب العقار.";
                        $flashType = "success";
                    }
                }

                $stmtEmail->close();
            }
        }
    }

    if ($action === "confirm_property_request") {

        $postPropertyId = (int)($_POST["property_id"] ?? 0);
        $verification = $_SESSION["property_request_verified"] ?? null;

        $validVerification =
            is_array($verification)
            && (int)($verification["property_id"] ?? 0) === $postPropertyId
            && (int)($verification["user_id"] ?? 0) === $user_id
            && (time() - (int)($verification["verified_at"] ?? 0)) <= 300;

        if (!$validVerification) {

            unset($_SESSION["property_request_verified"]);
            $flash = "انتهت صلاحية التحقق. يرجى إدخال البريد الإلكتروني مرة أخرى.";
            $flashType = "error";

        } else {

            $description = trim($verification["description"] ?? "");

            if ($description === "") {

                unset($_SESSION["property_request_verified"]);
                $flash = "يرجى كتابة تفاصيل الطلب.";
                $flashType = "error";

            } else {

                $service = "طلب عقار: " . $title;
                $request_status = "قيد المعالجة";
                $notes = "طلب عقار رقم " . $property_id . " | تم التحقق من البريد الإلكتروني.";

                $insert = $conn->prepare("
                    INSERT INTO requests
                    (user_id, service, description, status, created_at, notes)
                    VALUES (?, ?, ?, ?, NOW(), ?)
                ");

                if (!$insert) {

                    $flash = "خطأ في تجهيز طلب قاعدة البيانات: " . $conn->error;
                    $flashType = "error";

                } else {

                    $insert->bind_param(
                        "issss",
                        $user_id,
                        $service,
                        $description,
                        $request_status,
                        $notes
                    );

                    if ($insert->execute()) {
                        $success = true;
                        unset($_SESSION["property_request_verified"]);
                    } else {
                        $flash = "حدث خطأ أثناء إرسال الطلب: " . $insert->error;
                        $flashType = "error";
                    }

                    $insert->close();
                }
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>طلب العقار | Smart City</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background:
                radial-gradient(circle at top right, rgba(53,217,255,.08), transparent 35%),
                #06131d;
            color: #ffffff;
            min-height: 100vh;
        }


        /* =========================
           الصفحة
        ========================= */

        .page {
            width: 100%;
            min-height: 100vh;
            padding: 35px 20px;
        }


        /* =========================
           زر العودة
        ========================= */

        .back {
            width: 810px;
            max-width: 100%;
            margin: 0 auto 25px;
            text-align: right;
        }

        .back a {
            color: #35d9ff;
            text-decoration: none;
            font-size: 15px;
            transition: .3s;
        }

        .back a:hover {
            color: #ffffff;
        }

        .back i {
            margin-left: 7px;
        }


        /* =========================
           الصندوق الرئيسي
        ========================= */

        .request-box {
            width: 810px;
            max-width: 100%;
            margin: auto;
            background: rgba(10, 29, 42, .92);
            border: 1px solid rgba(53, 217, 255, .25);
            border-radius: 24px;
            padding: 22px;
            box-shadow:
                0 20px 60px rgba(0,0,0,.4),
                0 0 30px rgba(53,217,255,.05);
        }


        /* =========================
           رسائل النجاح والخطأ
        ========================= */

        .alert {
            padding: 15px 18px;
            border-radius: 14px;
            margin-bottom: 18px;
            font-size: 15px;
            line-height: 1.7;
        }

        .error {
            background: rgba(255, 70, 90, .10);
            border: 1px solid rgba(255, 70, 90, .45);
            color: #ff777f;
        }

        .success {
            background: rgba(50, 220, 150, .10);
            border: 1px solid rgba(50, 220, 150, .4);
            color: #52e6a5;
        }

        .alert i {
            margin-left: 8px;
        }


        /* =========================
           بيانات العقار
        ========================= */

        .property-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            padding: 10px 5px 25px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }

        .property-text {
            flex: 1;
        }

        .property-text h1 {
            font-size: 28px;
            margin-bottom: 12px;
        }

        .location {
            color: #9db4c2;
            margin-bottom: 12px;
            font-size: 15px;
        }

        .location i {
            color: #35d9ff;
            margin-left: 7px;
        }

        .price {
            color: #35d9ff;
            font-size: 22px;
            font-weight: bold;
        }

        .price span {
            color: #9db4c2;
            font-size: 14px;
            font-weight: normal;
            margin-right: 5px;
        }

        .property-image {
            width: 195px;
            height: 140px;
            object-fit: cover;
            border-radius: 18px;
            border: 1px solid rgba(53,217,255,.25);
        }


        /* =========================
           العنوان
        ========================= */

        .form-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #35d9ff;
            font-size: 20px;
            margin: 25px 0 20px;
        }


        /* =========================
           النموذج
        ========================= */

        label {
            display: block;
            margin-bottom: 10px;
            color: #dce8ee;
            font-size: 15px;
        }

        textarea {
            width: 100%;
            height: 160px;
            resize: vertical;
            background: #071923;
            color: #ffffff;
            border: 1px solid rgba(53,217,255,.25);
            border-radius: 16px;
            padding: 18px;
            outline: none;
            font-family: inherit;
            font-size: 15px;
            line-height: 1.8;
            transition: .3s;
        }

        textarea::placeholder {
            color: #647c89;
        }

        textarea:focus {
            border-color: #35d9ff;
            box-shadow: 0 0 18px rgba(53,217,255,.10);
        }


        /* =========================
           زر الإرسال
        ========================= */

        .submit-btn {
            width: 100%;
            margin-top: 20px;
            padding: 16px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(
                90deg,
                #35d9ff,
                #168fb8
            );
            color: #041018;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(53,217,255,.20);
        }

        .submit-btn i {
            margin-right: 8px;
        }


        /* =========================
           زر العودة بعد النجاح
        ========================= */

        .success-actions {
            display: flex;
            gap: 12px;
            margin-top: 15px;
        }

        .success-actions a {
            flex: 1;
            text-align: center;
            padding: 13px;
            border-radius: 12px;
            text-decoration: none;
            color: #ffffff;
            border: 1px solid rgba(53,217,255,.25);
            background: rgba(53,217,255,.06);
            transition: .3s;
        }

        .success-actions a:hover {
            background: rgba(53,217,255,.15);
        }



        /* =========================
           رسالة التحقق الجانبية
        ========================= */

        .flash-message {
            position: fixed;
            top: 92px;
            right: 28px;
            width: min(390px, calc(100% - 40px));
            padding: 16px 20px;
            border-radius: 15px;
            background: linear-gradient(135deg, rgba(8,30,43,.98), rgba(12,49,63,.98));
            border: 1px solid rgba(50,220,150,.55);
            color: #52e6a5;
            box-shadow: 0 15px 40px rgba(0,0,0,.45), 0 0 25px rgba(50,220,150,.10);
            z-index: 10000;
            font-size: 14px;
            line-height: 1.8;
            animation: toastIn .45s ease forwards;
        }

        .flash-message.error {
            border-color: rgba(255,70,90,.55);
            color: #ff777f;
        }

        .flash-message i {
            margin-left: 8px;
        }

        @keyframes toastIn {
            from { opacity: 0; transform: translateX(120%); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes toastOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(120%); }
        }

        /* =========================
           نوافذ التحقق والتأكيد
        ========================= */

        .property-modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.72);
            backdrop-filter: blur(7px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 9000;
        }

        .property-modal.show {
            display: flex;
        }

        .property-modal-box {
            width: 500px;
            max-width: 100%;
            background: linear-gradient(145deg, #0a1d2a, #07151f);
            border: 1px solid rgba(53,217,255,.28);
            border-radius: 22px;
            padding: 24px;
            box-shadow: 0 25px 70px rgba(0,0,0,.55), 0 0 35px rgba(53,217,255,.08);
            animation: modalIn .3s ease;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(15px) scale(.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .property-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 18px;
        }

        .property-modal-head h3 {
            color: #35d9ff;
            font-size: 20px;
        }

        .property-modal-head h3 i {
            margin-left: 8px;
        }

        .property-modal-close {
            width: 36px;
            height: 36px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px;
            background: rgba(255,255,255,.05);
            color: #fff;
            cursor: pointer;
            font-size: 17px;
        }

        .property-modal-text {
            color: #a9c0ca;
            line-height: 1.9;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .property-modal-label {
            display: block;
            color: #dce8ee;
            margin-bottom: 9px;
            font-size: 14px;
        }

        .property-modal-input {
            width: 100%;
            background: #071923;
            color: #fff;
            border: 1px solid rgba(53,217,255,.25);
            border-radius: 13px;
            padding: 14px;
            outline: none;
            font-family: inherit;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .property-modal-input:focus {
            border-color: #35d9ff;
            box-shadow: 0 0 18px rgba(53,217,255,.10);
        }

        .property-modal-description {
            color: #dce8ee;
            background: rgba(53,217,255,.05);
            border: 1px solid rgba(53,217,255,.12);
            border-radius: 12px;
            padding: 12px;
            line-height: 1.8;
            font-size: 13px;
            margin-bottom: 16px;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .property-modal-submit {
            width: 100%;
            border: none;
            border-radius: 13px;
            padding: 15px;
            background: linear-gradient(90deg, #35d9ff, #168fb8);
            color: #041018;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .property-modal-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(53,217,255,.20);
        }

        .property-modal-submit.confirm {
            background: linear-gradient(90deg, #2ee6a6, #1bbf89);
        }

        .verified-box {
            padding: 14px;
            border: 1px solid rgba(46,230,166,.25);
            background: rgba(46,230,166,.07);
            border-radius: 12px;
            line-height: 1.9;
            margin-bottom: 15px;
        }

        .verified-box strong {
            color: #2ee6a6;
        }

        /* =========================
           الهاتف
        ========================= */

        @media (max-width: 700px) {

            .page {
                padding: 20px 12px;
            }

            .property-info {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .property-image {
                width: 100%;
                height: 220px;
            }

            .property-text h1 {
                font-size: 23px;
            }

            .success-actions {
                flex-direction: column;
            }

            .flash-message {
                top: 75px;
                right: 12px;
                width: calc(100% - 24px);
            }
        }

    </style>

</head>


<body>

<?php if ($flash !== ""): ?>
    <div class="flash-message <?php echo $flashType === "error" ? "error" : ""; ?>">
        <i class="fa-solid <?php echo $flashType === "error" ? "fa-triangle-exclamation" : "fa-circle-check"; ?>"></i>
        <?php echo htmlspecialchars($flash); ?>
    </div>
<?php endif; ?>

<div class="page">


    <!-- العودة -->

    <div class="back">

        <a href="property-details.php?id=<?php echo $property_id; ?>">

            <i class="fa-solid fa-arrow-right"></i>

            العودة إلى تفاصيل العقار

        </a>

    </div>


    <!-- الصندوق الرئيسي -->

    <div class="request-box">


        <?php if ($success): ?>

            <div class="alert success">

                <i class="fa-solid fa-circle-check"></i>

                تم إرسال طلب العقار بنجاح وحفظه في قاعدة البيانات.

            </div>

        <?php endif; ?>


        <?php if ($error !== ""): ?>

            <div class="alert error">

                <i class="fa-solid fa-triangle-exclamation"></i>

                <?php echo htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>


        <!-- بيانات العقار -->

        <div class="property-info">

            <div class="property-text">

                <h1>
                    <?php echo htmlspecialchars($title); ?>
                </h1>

                <div class="location">

                    <i class="fa-solid fa-location-dot"></i>

                    <?php echo htmlspecialchars($location); ?>

                </div>

                <div class="price">

                    $<?php echo number_format($price, 2); ?>

                    <?php if ($status === "للإيجار"): ?>

                        <span>/ شهر</span>

                    <?php endif; ?>

                </div>

            </div>


            <img
                class="property-image"
                src="images/<?php echo htmlspecialchars($image); ?>"
                alt="<?php echo htmlspecialchars($title); ?>"
            >

        </div>


        <!-- عنوان النموذج -->

        <div class="form-title">

            <i class="fa-solid fa-paper-plane"></i>

            إرسال طلب العقار

        </div>


        <?php if (!$success): ?>

            <form method="POST" id="propertyRequestForm">

                <label for="description">
                    تفاصيل الطلب
                </label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="اكتبي تفاصيل طلبك هنا، مثل رغبتك في شراء العقار أو استئجاره أو الاستفسار عنه..."
                    required
                ></textarea>

                <button type="button" class="submit-btn" onclick="openPropertyEmailModal()">

                    إرسال الطلب

                    <i class="fa-solid fa-paper-plane"></i>

                </button>

            </form>

        <?php else: ?>

            <div class="success-actions">

                <a href="requests.php">

                    <i class="fa-solid fa-list-check"></i>

                    عرض طلباتي

                </a>

                <a href="property-details.php?id=<?php echo $property_id; ?>">

                    <i class="fa-solid fa-house"></i>

                    العودة للعقار

                </a>

            </div>

        <?php endif; ?>


    </div>

</div>



<!-- =========================
     التحقق من البريد الإلكتروني
========================= -->

<div class="property-modal" id="propertyEmailModal" onclick="closePropertyModalOutside(event, 'propertyEmailModal')">
    <div class="property-modal-box">

        <div class="property-modal-head">
            <h3>
                <i class="fa-solid fa-shield-halved"></i>
                تأكيد هوية صاحب الحساب
            </h3>

            <button type="button" class="property-modal-close" onclick="closePropertyModal('propertyEmailModal')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <p class="property-modal-text">
            قبل إرسال طلب العقار، يرجى إدخال البريد الإلكتروني المسجل في حسابك.
            سيتم السماح بإرسال الطلب فقط إذا كان البريد مطابقًا لبيانات الحساب.
        </p>

        <label class="property-modal-label">البريد الإلكتروني المسجل بالحساب</label>

        <input
            type="email"
            id="propertyEmailInput"
            class="property-modal-input"
            placeholder="أدخل البريد الإلكتروني"
            autocomplete="email"
        >

        <button type="button" class="property-modal-submit" onclick="verifyPropertyEmail()">
            <i class="fa-solid fa-check"></i>
            التحقق من البريد
        </button>

    </div>
</div>


<?php if (
    isset($_SESSION["property_request_verified"])
    && (int)($_SESSION["property_request_verified"]["property_id"] ?? 0) === (int)$property_id
    && (int)($_SESSION["property_request_verified"]["user_id"] ?? 0) === (int)$user_id
    && (time() - (int)($_SESSION["property_request_verified"]["verified_at"] ?? 0)) <= 300
): ?>

<div class="property-modal show" id="propertyConfirmModal" onclick="closePropertyModalOutside(event, 'propertyConfirmModal')">
    <div class="property-modal-box">

        <div class="property-modal-head">
            <h3>
                <i class="fa-solid fa-circle-check"></i>
                تم التحقق من البريد
            </h3>

            <button type="button" class="property-modal-close" onclick="closePropertyModal('propertyConfirmModal')">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="verified-box">
            <strong>البريد الإلكتروني مطابق لحسابك ✓</strong>
        </div>

        <p class="property-modal-text">
            هل تريد تأكيد إرسال طلب العقار؟
            بعد التأكيد سيتم حفظ الطلب في قاعدة البيانات ومتابعته من خلال قسم الطلبات.
        </p>

        <div class="property-modal-description">
            <?php echo htmlspecialchars($_SESSION["property_request_verified"]["description"] ?? ""); ?>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="confirm_property_request">
            <input type="hidden" name="property_id" value="<?php echo (int)$property_id; ?>">

            <button class="property-modal-submit confirm" type="submit">
                <i class="fa-solid fa-circle-check"></i>
                تأكيد إرسال الطلب
            </button>
        </form>

    </div>
</div>

<?php endif; ?>

<script>
function openPropertyEmailModal() {
    const description = document.getElementById("description");

    if (!description || description.value.trim() === "") {
        alert("يرجى كتابة تفاصيل الطلب أولاً.");
        if (description) description.focus();
        return;
    }

    const modal = document.getElementById("propertyEmailModal");

    if (modal) {
        modal.classList.add("show");
        document.body.style.overflow = "hidden";

        setTimeout(() => {
            const input = document.getElementById("propertyEmailInput");
            if (input) input.focus();
        }, 100);
    }
}

function verifyPropertyEmail() {
    const emailInput = document.getElementById("propertyEmailInput");
    const description = document.getElementById("description");
    const form = document.getElementById("propertyRequestForm");

    if (!emailInput || !description || !form) return;

    const email = emailInput.value.trim();

    if (email === "") {
        alert("يرجى إدخال البريد الإلكتروني.");
        emailInput.focus();
        return;
    }

    if (!emailInput.checkValidity()) {
        alert("يرجى إدخال بريد إلكتروني صحيح.");
        emailInput.focus();
        return;
    }

    const actionInput = document.createElement("input");
    actionInput.type = "hidden";
    actionInput.name = "action";
    actionInput.value = "verify_property_email";

    const propertyInput = document.createElement("input");
    propertyInput.type = "hidden";
    propertyInput.name = "property_id";
    propertyInput.value = "<?php echo (int)$property_id; ?>";

    const emailHidden = document.createElement("input");
    emailHidden.type = "hidden";
    emailHidden.name = "email";
    emailHidden.value = email;

    form.appendChild(actionInput);
    form.appendChild(propertyInput);
    form.appendChild(emailHidden);

    const originalButton = form.querySelector(".submit-btn");

    if (originalButton) {
        originalButton.disabled = true;
        originalButton.style.opacity = ".6";
        originalButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جارٍ التحقق...';
    }

    form.submit();
}

function closePropertyModal(id) {
    const modal = document.getElementById(id);

    if (modal) {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }
}

function closePropertyModalOutside(event, id) {
    if (event.target.id === id) {
        closePropertyModal(id);
    }
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        document.querySelectorAll(".property-modal.show").forEach(modal => {
            closePropertyModal(modal.id);
        });
    }
});

const flashMessage = document.querySelector(".flash-message");

if (flashMessage) {
    setTimeout(() => {
        flashMessage.style.animation = "toastOut .45s ease forwards";

        setTimeout(() => {
            flashMessage.remove();
        }, 450);

    }, 5000);
}
</script>

</body>

</html>

<?php

$conn->close();

?>