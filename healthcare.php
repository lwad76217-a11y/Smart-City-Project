<?php
session_start();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* الاتصال بقاعدة بيانات المدينة الذكية */
$conn = new mysqli("localhost", "root", "", "smartcity");
$dbReady = !$conn->connect_error;
if ($dbReady) {
    $conn->set_charset("utf8mb4");
}

/* بيانات المستخدم الحالي */
$user_id = (int)($_SESSION["user_id"] ?? $_SESSION["id"] ?? 0);
$userName = "زائر";
$userRole = "مواطن";

if ($dbReady && $user_id > 0) {
    $userStmt = $conn->prepare("SELECT name, role FROM users WHERE id = ? LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param("i", $user_id);
        if ($userStmt->execute()) {
            $userResult = $userStmt->get_result();
            if ($userResult && ($userRow = $userResult->fetch_assoc())) {
                $userName = $userRow["name"] ?? ($_SESSION["name"] ?? "مواطن");
                $roleValue = $userRow["role"] ?? "مواطن";
                $userRole = ($roleValue === "admin") ? "مدير" : (($roleValue === "employee") ? "موظف" : "مواطن");
            }
        }
        $userStmt->close();
    }
} elseif (!empty($_SESSION["name"])) {
    $userName = $_SESSION["name"];
}

/* إنشاء جدول طلبات حجز المستشفيات عند الحاجة */
if ($dbReady) {
    $conn->query("CREATE TABLE IF NOT EXISTS hospital_appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_code VARCHAR(40) NOT NULL UNIQUE,
        hospital_name VARCHAR(190) NOT NULL,
        specialty VARCHAR(120) NOT NULL,
        doctor_name VARCHAR(190) NOT NULL,
        patient_name VARCHAR(190) NOT NULL,
        phone VARCHAR(40) NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        reason TEXT NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'قيد المراجعة',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$bookingMessage = "";
$bookingSuccess = false;

/* استقبال طلب الحجز */
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "book_hospital") {
    if (!$dbReady) {
        $bookingMessage = "تعذر الاتصال بقاعدة البيانات. تأكدي من تشغيل MySQL ووجود قاعدة smartcity.";
    } elseif ($user_id <= 0) {
        $bookingMessage = "يجب تسجيل الدخول بحساب المواطن قبل إرسال طلب الحجز.";
    } else {
        $hospitalName = trim($_POST["hospital_name"] ?? "");
        $specialty = trim($_POST["specialty"] ?? "");
        $doctorName = trim($_POST["doctor_name"] ?? "");
        $patientName = trim($_POST["patient_name"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $appointmentDate = trim($_POST["appointment_date"] ?? "");
        $appointmentTime = trim($_POST["appointment_time"] ?? "");
        $reason = trim($_POST["reason"] ?? "");
        $dateObject = DateTime::createFromFormat("Y-m-d", $appointmentDate);
        $validDate = $dateObject && $dateObject->format("Y-m-d") === $appointmentDate && $appointmentDate >= date("Y-m-d");
        $validTime = preg_match('/^(09|10|11|12|13|14):[0-5][0-9]$/', $appointmentTime);

        if ($hospitalName === "" || $specialty === "" || $doctorName === "" || $patientName === "" || $phone === "" || !$validDate || !$validTime) {
            $bookingMessage = "يرجى تعبئة جميع الحقول المطلوبة واختيار تاريخ ووقت صحيحين.";
        } else {
            $bookingCode = "SC-" . strtoupper(bin2hex(random_bytes(4)));
            $status = "قيد المراجعة";
            $insert = $conn->prepare("INSERT INTO hospital_appointments (user_id, booking_code, hospital_name, specialty, doctor_name, patient_name, phone, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($insert) {
                $insert->bind_param("issssssssss", $user_id, $bookingCode, $hospitalName, $specialty, $doctorName, $patientName, $phone, $appointmentDate, $appointmentTime, $reason, $status);
                if ($insert->execute()) {
                    $bookingSuccess = true;
                    $bookingMessage = "تم إرسال طلبك بنجاح. رقم الطلب: " . $bookingCode . " — الحالة: قيد المراجعة.";
                } else {
                    $bookingMessage = "تعذر حفظ طلب الحجز. تأكدي من بنية جدول قاعدة البيانات وحاولي مرة أخرى.";
                }
                $insert->close();
            } else {
                $bookingMessage = "تعذر تجهيز طلب الحجز في قاعدة البيانات.";
            }
        }
    }
}


/* =========================
   بيانات الأطباء ونظام الحجز الموحد
   إعدادات السعة والفواصل تقديرية للمشروع وقابلة للتعديل.
========================= */
$doctors = [
    "arafat" => [
        "name" => "د. عرفات الوزني", "specialty" => "طبيب أسنان",
        "phone" => "+970 599 776 369", "address" => "نابلس، شارع سفيان، مجمع القوقا التجاري",
        "hours" => "يومياً من 9:00 صباحاً حتى 5:00 مساءً، ما عدا الجمعة",
        "capacity" => 20, "interval" => 24, "open_days" => [1,2,3,4,6,7],
        "start" => "09:00", "end" => "17:00", "place" => "العيادة الخاصة",
        "locations" => []
    ],
    "ramz" => [
        "name" => "د. رامز الخياط", "specialty" => "أخصائي الأنف والأذن والحنجرة",
        "phone" => "09-2376678", "address" => "نابلس، وسط البلد، شارع العدل، عمارة النمر (فوق أزياء حواء)، الطابق الأول",
        "hours" => "يومياً من 10:00 صباحاً حتى 5:00 مساءً، ما عدا الجمعة",
        "capacity" => 22, "interval" => 24, "open_days" => [1,2,3,4,6,7],
        "start" => "10:00", "end" => "17:00", "place" => "العيادة الخاصة",
        "locations" => []
    ],
    "ziad" => [
        "name" => "د. زياد العقاد", "specialty" => "طبيب عيون",
        "phone" => "0598224226", "address" => "نابلس، نهاية شارع فلسطين، عمارة التربية والتعليم، بالقرب من حلويات أبو سير",
        "hours" => "يومياً من 8:00 صباحاً حتى 2:00 مساءً، ما عدا الجمعة",
        "capacity" => 20, "interval" => 18, "open_days" => [1,2,3,4,6,7],
        "start" => "08:00", "end" => "14:00", "place" => "العيادة",
        "locations" => []
    ],
    "khalil" => [
        "name" => "د. خليل عيسى", "specialty" => "أخصائي العظام والمفاصل",
        "phone" => "092384833", "address" => "العيادة الخاصة: نابلس، وسط البلد، شارع العدل، عمارة عالول وأبو صالحة، الطابق الثاني. مستشفى النجاح الوطني الجامعي: شارع عصيرة، نابلس.",
        "hours" => "العيادة الخاصة: من 9:00 صباحاً حتى 6:00 مساءً ما عدا الجمعة. عيادة المستشفى: الاثنين والخميس من 2:00 حتى 5:00 مساءً.",
        "capacity" => 16, "interval" => 25, "open_days" => [1,2,3,4,6,7],
        "start" => "09:00", "end" => "18:00", "place" => "العيادة الخاصة",
        "locations" => [
            "clinic" => ["label" => "العيادة الخاصة — شارع العدل", "days" => [1,2,3,4,6,7], "start" => "09:00", "end" => "18:00"],
            "hospital" => ["label" => "مستشفى النجاح الوطني الجامعي", "days" => [1,4], "start" => "14:00", "end" => "17:00"]
        ]
    ],
    "jihad" => [
        "name" => "د. جهاد جعارة", "specialty" => "أخصائي أمراض القلب",
        "phone" => "", "address" => "العيادة الخاصة يوم الأربعاء (العنوان ورقم الهاتف غير متوفرين ضمن البيانات المرسلة). باقي الأيام في مستشفى نابلس التخصصي.",
        "hours" => "الأربعاء في العيادة الخاصة من 9:00 صباحاً حتى 3:00 مساءً، وباقي الأيام في مستشفى نابلس التخصصي من 9:00 صباحاً حتى 3:00 مساءً.",
        "capacity" => 18, "interval" => 20, "open_days" => [1,2,3,4,5,6,7],
        "start" => "09:00", "end" => "15:00", "place" => "حسب يوم الحجز",
        "locations" => []
    ],
    "fatima" => [
        "name" => "د. فاطمة شلبي", "specialty" => "أخصائية النسائية والتوليد",
        "phone" => "092379478", "address" => "نابلس، امتداد شارع فلسطين، مقابل مجمع القرى الغربي",
        "hours" => "يومياً من 9:00 صباحاً حتى 2:00 مساءً، ما عدا الثلاثاء والجمعة",
        "capacity" => 24, "interval" => 15, "open_days" => [1,3,4,6,7],
        "start" => "09:00", "end" => "14:00", "place" => "العيادة الخاصة",
        "locations" => []
    ]
];

$doctorSectionKeys = [
    "dentists" => "arafat", "ent" => "ramz", "eyes" => "ziad",
    "bones" => "khalil", "heart" => "jihad", "women" => "fatima"
];
$doctorMessage = "";
$doctorSuccess = false;
$doctorModalOpen = false;
$selectedDoctorKey = $_GET["doctor"] ?? "arafat";
if (!isset($doctors[$selectedDoctorKey])) $selectedDoctorKey = "arafat";
$doctorSelectedDate = $_GET["doctor_date"] ?? date("Y-m-d");
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $doctorSelectedDate) ||
    date("Y-m-d", strtotime($doctorSelectedDate)) !== $doctorSelectedDate) {
    $doctorSelectedDate = date("Y-m-d");
}
$doctorLocation = $_GET["doctor_location"] ?? "clinic";
if (!isset($doctors[$selectedDoctorKey]["locations"][$doctorLocation])) $doctorLocation = "clinic";

if ($dbReady) {
    $conn->query("CREATE TABLE IF NOT EXISTS doctor_appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        doctor_name VARCHAR(150) NOT NULL,
        patient_name VARCHAR(150) NOT NULL,
        national_id VARCHAR(20) NOT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'محجوز',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_doctor_slot (doctor_name, appointment_date, appointment_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $conn->query("CREATE TABLE IF NOT EXISTS doctor_booking_days (
        appointment_date DATE PRIMARY KEY
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function getDoctorSchedule($doctor, $date, $location = "clinic") {
    $day = (int)date("N", strtotime($date));
    if (!empty($doctor["locations"])) {
        if (!isset($doctor["locations"][$location])) return null;
        $schedule = $doctor["locations"][$location];
        if (!in_array($day, $schedule["days"], true)) return null;
        return $schedule;
    }
    if (!in_array($day, $doctor["open_days"], true)) return null;
    if ($doctor["name"] === "د. جهاد جعارة") {
        return ["label" => ($day === 3 ? "العيادة الخاصة" : "مستشفى نابلس التخصصي"),
                "start" => "09:00", "end" => "15:00", "days" => $doctor["open_days"]];
    }
    return ["label" => $doctor["place"], "start" => $doctor["start"], "end" => $doctor["end"], "days" => $doctor["open_days"]];
}

function makeDoctorSlots($doctor, $schedule) {
    $slots = [];
    if (!$schedule) return $slots;
    [$sh, $sm] = array_map('intval', explode(':', $schedule["start"]));
    [$eh, $em] = array_map('intval', explode(':', $schedule["end"]));
    $startMinutes = $sh * 60 + $sm;
    $endMinutes = $eh * 60 + $em;
    for ($minute = $startMinutes; $minute + (int)$doctor["interval"] <= $endMinutes; $minute += (int)$doctor["interval"]) {
        $slots[] = sprintf("%02d:%02d", intdiv($minute, 60), $minute % 60);
    }
    return array_slice($slots, 0, (int)$doctor["capacity"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "book_doctor") {
    $doctorModalOpen = true;
    $selectedDoctorKey = $_POST["doctor_key"] ?? "arafat";
    if (!isset($doctors[$selectedDoctorKey])) $selectedDoctorKey = "arafat";
    $doctor = $doctors[$selectedDoctorKey];
    $doctorNameForBooking = $doctor["name"];
    $doctorSelectedDate = trim($_POST["doctor_appointment_date"] ?? "");
    $doctorLocation = $_POST["doctor_location"] ?? "clinic";
    if (!isset($doctor["locations"][$doctorLocation])) $doctorLocation = "clinic";
    $patientName = trim($_POST["doctor_patient_name"] ?? "");
    $nationalId = trim($_POST["doctor_national_id"] ?? "");
    $appointmentTime = trim($_POST["doctor_appointment_time"] ?? "");
    $dateObject = DateTime::createFromFormat("Y-m-d", $doctorSelectedDate);
    $validDate = $dateObject && $dateObject->format("Y-m-d") === $doctorSelectedDate && $doctorSelectedDate >= date("Y-m-d");
    $schedule = $validDate ? getDoctorSchedule($doctor, $doctorSelectedDate, $doctorLocation) : null;
    $validSlots = makeDoctorSlots($doctor, $schedule);
    if (!$dbReady) {
        $doctorMessage = "تعذر الاتصال بقاعدة البيانات.";
    } elseif ($user_id <= 0) {
        $doctorMessage = "يجب تسجيل الدخول أولاً لحجز موعد.";
    } elseif ($patientName === "" || !preg_match('/^[0-9]{9,10}$/', $nationalId) || !$validDate || !$schedule || !in_array($appointmentTime, $validSlots, true)) {
        $doctorMessage = "تأكدي من الاسم ورقم الهوية والتاريخ والموعد؛ قد يكون الطبيب غير متاح في هذا اليوم أو المكان.";
    } else {
        try {
            $conn->begin_transaction();
            $lock = $conn->prepare("INSERT IGNORE INTO doctor_booking_days (appointment_date) VALUES (?)");
            $lock->bind_param("s", $doctorSelectedDate);
            $lock->execute();
            $lock->close();
            $lock = $conn->prepare("SELECT appointment_date FROM doctor_booking_days WHERE appointment_date = ? FOR UPDATE");
            $lock->bind_param("s", $doctorSelectedDate);
            $lock->execute();
            $lock->close();
            $countStmt = $conn->prepare("SELECT COUNT(*) AS total FROM doctor_appointments WHERE doctor_name = ? AND appointment_date = ? AND status = 'محجوز'");
            $countStmt->bind_param("ss", $doctorNameForBooking, $doctorSelectedDate);
            $countStmt->execute();
            $countRow = $countStmt->get_result()->fetch_assoc();
            $countStmt->close();
            if ((int)$countRow["total"] >= (int)$doctor["capacity"]) {
                $conn->rollback();
                $doctorMessage = "اكتملت الحجوزات لهذا الطبيب في هذا اليوم. اختاري يوماً آخر.";
            } else {
                $insertDoctor = $conn->prepare("INSERT INTO doctor_appointments (user_id, doctor_name, patient_name, national_id, appointment_date, appointment_time) VALUES (?, ?, ?, ?, ?, ?)");
                $insertDoctor->bind_param("isssss", $user_id, $doctorNameForBooking, $patientName, $nationalId, $doctorSelectedDate, $appointmentTime);
                $insertDoctor->execute();
                $insertDoctor->close();
                $conn->commit();
                $doctorSuccess = true;
                $doctorMessage = "تم حجز الموعد بنجاح مع " . $doctorNameForBooking . ".";
            }
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $doctorMessage = ($ex->getCode() === 1062) ? "هذا الموعد محجوز بالفعل. اختاري موعداً آخر." : "حدث خطأ أثناء حفظ الحجز. حاولي مرة أخرى.";
        }
    }
}

$doctor = $doctors[$selectedDoctorKey];
$doctorSchedule = getDoctorSchedule($doctor, $doctorSelectedDate, $doctorLocation);
$doctorSlots = makeDoctorSlots($doctor, $doctorSchedule);
$doctorBookedTimes = [];
if ($dbReady) {
    $bookedStmt = $conn->prepare("SELECT appointment_time FROM doctor_appointments WHERE doctor_name = ? AND appointment_date = ? AND status = 'محجوز'");
    $bookedStmt->bind_param("ss", $doctor["name"], $doctorSelectedDate);
    $bookedStmt->execute();
    $bookedResult = $bookedStmt->get_result();
    while ($bookedRow = $bookedResult->fetch_assoc()) $doctorBookedTimes[] = substr($bookedRow["appointment_time"], 0, 5);
    $bookedStmt->close();
}
$doctorBookedCount = count($doctorBookedTimes);
$doctorAvailableCount = max(0, (int)$doctor["capacity"] - $doctorBookedCount);
$doctorIsAvailableDay = (bool)$doctorSchedule;

/* الأقسام الصحية */
$sections = [
    "hospitals" => ["المستشفيات", "", "fa-hospital", "images/hh2.png", ""],
    "pharmacies" => ["الصيدليات", "", "fa-prescription-bottle-medical", "images/hh3.png", ""],
    "dentists" => ["الأسنان", "", "fa-tooth", "images/hh3..png", "د. عرفات الوزني"],
    "ent" => ["الأنف والأذن والحنجرة", "", "fa-ear-listen", "images/hh4.1.png", "د. رامز الخياط"],
    "eyes" => ["العيون", "", "fa-eye", "images/hh6.png", "د. زياد العقاد"],
    "bones" => ["العظام", "", "fa-bone", "images/hh7.png", "د. خليل عيسى"],
    "heart" => ["القلب", "", "fa-heart-pulse", "images/hh8.png", "د. جهاد جعارة"],
    "women" => ["النسائية والتوليد", "", "fa-person-pregnant", "images/hh9.png", "د. فاطمة شلبي"]
];

/* القسم المختار */
$activeSection = $_GET["section"] ?? "";

// عند فتح طبيب، نبقى على الصفحة الرئيسية ونظهر نافذة الحجز فوقها مباشرة.
// تجاهل أي section قديم في الرابط حتى لا تظهر صفحة تفاصيل القسم أولاً.
if (isset($_GET["doctor"]) && isset($doctors[$_GET["doctor"]])) {
    $activeSection = "";
}

if (!array_key_exists($activeSection, $sections)) {
    $activeSection = "";
}

/* بيانات الأقسام الأخرى */
$placeholderData = [
    "hospitals" => [],

    "pharmacies" => [
        ["صيدلية المدينة", "صيدلية", "اسم توضيحي مؤقت. سيتم إضافة العنوان ورقم الهاتف وأوقات العمل بعد التحقق من البيانات."],
        ["صيدلية الشفاء", "صيدلية", "سيتم إضافة معلومات الصيدلية وموقعها وأوقات دوامها."]
    ],

    "dentists" => [
        ["د. عرفات الوزني", "طبيب أسنان", "اضغطي على بطاقة الأسنان لعرض بيانات الطبيب والحجز."]
    ],

    "ent" => [
        ["د. رامز الخياط", "أخصائي الأنف والأذن والحنجرة", "اضغطي على بطاقة القسم لعرض بيانات الطبيب والحجز."]
    ],

    "eyes" => [
        ["د. زياد العقاد", "طبيب عيون", "اضغطي على بطاقة القسم لعرض بيانات الطبيب والحجز."]
    ],

    "bones" => [
        ["د. خليل عيسى", "أخصائي العظام والمفاصل", "اضغطي على بطاقة القسم لعرض بيانات الطبيب والحجز."]
    ],

    "heart" => [
        ["د. جهاد جعارة", "أخصائي أمراض القلب", "اضغطي على بطاقة القسم لعرض بيانات الطبيب والحجز."]
    ],

    "women" => [
        ["د. فاطمة شلبي", "أخصائية النسائية والتوليد", "اضغطي على بطاقة القسم لعرض بيانات الطبيبة والحجز."]
    ]
];

/*
 * بيانات المستشفيات:
 * ترتيب الحقول:
 * الاسم، المحافظة، النوع، عبارة البحث في الخريطة، الموقع الرسمي
 *
 * الموقع الرسمي فارغ إذا لم يتوفر رابط مؤكد.
 */

$hospitalData = [

    // نابلس
    ["مستشفى رفيديا الحكومي", "نابلس", "حكومي", "مستشفى رفيديا نابلس", ""],
    ["المستشفى الوطني الحكومي", "نابلس", "حكومي", "المستشفى الوطني نابلس", ""],
    ["مستشفى النجاح الوطني الجامعي", "نابلس", "جامعي", "مستشفى النجاح الوطني الجامعي نابلس", "https://www.nnuh.org/"],
    ["المستشفى العربي التخصصي", "نابلس", "خاص", "المستشفى العربي التخصصي نابلس", ""],
    ["مستشفى نابلس التخصصي", "نابلس", "خاص", "مستشفى نابلس التخصصي", ""],
    ["مستشفى الاتحاد النسائي", "نابلس", "أهلي", "مستشفى الاتحاد النسائي نابلس", ""],
    ["المستشفى الإنجيلي", "نابلس", "أهلي", "المستشفى الإنجيلي نابلس", ""],

    // جنين
    ["مستشفى الشهيد خليل سليمان", "جنين", "حكومي", "مستشفى الشهيد خليل سليمان جنين", ""],
    ["مستشفى الرازي", "جنين", "خاص", "مستشفى الرازي جنين", ""],

    // طوباس
    ["مستشفى طوباس التركي", "طوباس", "حكومي", "مستشفى طوباس التركي", ""],
    ["مستشفى طوباس الحكومي", "طوباس", "حكومي", "مستشفى طوباس الحكومي", ""],

    // طولكرم
    ["مستشفى الشهيد د. ثابت ثابت", "طولكرم", "حكومي", "مستشفى ثابت ثابت طولكرم", ""],
    ["مستشفى عتيل", "طولكرم", "حكومي", "مستشفى عتيل طولكرم", ""],

    // قلقيلية
    ["مستشفى د. درويش نزال", "قلقيلية", "حكومي", "مستشفى درويش نزال قلقيلية", ""],
    ["مستشفى وكالة الغوث", "قلقيلية", "تابع لوكالة الغوث - يحتاج تأكيد التصنيف", "مستشفى وكالة الغوث قلقيلية", ""],

    // سلفيت
    ["مستشفى الشهيد ياسر عرفات", "سلفيت", "حكومي", "مستشفى ياسر عرفات سلفيت", ""],
    ["مستشفى سلفيت الحكومي", "سلفيت", "يحتاج تأكيداً قبل الاعتماد", "مستشفى سلفيت الحكومي", ""],

    // رام الله والبيرة
    ["مجمع فلسطين الطبي", "رام الله والبيرة", "حكومي", "مجمع فلسطين الطبي رام الله", ""],
    ["المستشفى الاستشاري العربي", "رام الله والبيرة", "خاص", "المستشفى الاستشاري العربي رام الله", ""],

    // أريحا
    ["مستشفى أريحا الحكومي", "أريحا", "حكومي", "مستشفى أريحا الحكومي", ""],
    ["منشأة طبية ثانية في أريحا", "أريحا", "تحتاج تحديد مستشفى عامل", "مستشفيات أريحا", ""],

    // القدس
    ["مستشفى المقاصد", "القدس", "أهلي", "مستشفى المقاصد القدس", ""],
    ["مستشفى أوغستا فكتوريا (المطلع)", "القدس", "أهلي", "مستشفى أوغستا فكتوريا المطلع القدس", "https://www.avh.org/"],

    // بيت لحم
    ["مستشفى الحسين - بيت جالا", "بيت لحم", "حكومي", "مستشفى الحسين بيت جالا", ""],
    ["مستشفى بيت لحم للأمراض النفسية", "بيت لحم", "حكومي تخصصي", "مستشفى بيت لحم للأمراض النفسية", ""],

    // الخليل
    ["مستشفى عالية الحكومي", "الخليل", "حكومي", "مستشفى عالية الحكومي الخليل", ""],
    ["المستشفى الأهلي", "الخليل", "أهلي", "المستشفى الأهلي الخليل", "https://ahli.org/ar/"]
];
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>المنطقة الصحية | Smart City</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="css/residential.css">

<style>

.sidebar {
    position: fixed !important;
    top: 0 !important;
    right: 0 !important;
    left: auto !important;
    width: 250px !important;
    height: 100vh !important;
    z-index: 1000 !important;
}

.main-content {
    margin-right: 250px !important;
    margin-left: 75px !important;
    width: calc(100% - 325px) !important;
    box-sizing: border-box !important;
}

.right-column { display: none !important; }

.page-layout {
    display: block !important;
    width: 100% !important;
}

.center-column {
    width: 100% !important;
    max-width: none !important;
    min-width: 0 !important;
}

/* العبارة الطبية */

.medical-banner {
    width: 100%;
    min-height: 155px;
    margin: 0 0 24px;
    padding: 25px 35px;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 25px;
    position: relative;
    overflow: hidden;
    border-radius: 15px;
    background:
        radial-gradient(circle at 10% 20%, rgba(53,217,255,.18), transparent 35%),
        linear-gradient(120deg, #062b49, #03162a, #073b58);
    border: 1px solid rgba(53,217,255,.55);
    box-shadow: 0 8px 25px rgba(0,0,0,.22);
    text-align: center;
}

.medical-banner::before {
    content: "";
    position: absolute;
    width: 180px;
    height: 180px;
    border: 1px solid rgba(53,217,255,.13);
    border-radius: 50%;
    right: -45px;
    top: -75px;
}

.medical-banner::after {
    content: "";
    position: absolute;
    width: 130px;
    height: 130px;
    border: 1px solid rgba(53,217,255,.12);
    border-radius: 50%;
    left: -35px;
    bottom: -65px;
}

.medical-banner-icon {
    width: 75px;
    height: 75px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(53,217,255,.12);
    border: 2px solid #35d9ff;
    color: #35d9ff;
    font-size: 35px;
    box-shadow: 0 0 20px rgba(53,217,255,.15);
}

.medical-banner-text {
    position: relative;
    z-index: 2;
}

.medical-banner-text h2 {
    color: #35d9ff;
    font-size: 25px;
    font-weight: 900;
    margin: 0 0 10px;
}

.medical-banner-text p {
    color: #e5f5ff;
    font-size: 17px;
    line-height: 1.8;
    margin: 0;
}

.medical-banner-text span {
    display: block;
    color: #91bcd6;
    font-size: 12px;
    margin-top: 8px;
    direction: ltr;
}

/* بطاقات الخدمات */

#healthServices.services-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 12px !important;
    width: 100% !important;
    direction: rtl !important;
}

#healthServices .service-card {
    width: 100% !important;
    height: auto !important;
    min-height: 0 !important;
    aspect-ratio: 1.25 / 1 !important;
    display: flex !important;
    flex-direction: column !important;
    position: relative !important;
    overflow: hidden !important;
    border-radius: 11px !important;
    box-sizing: border-box !important;
    background: linear-gradient(160deg, #06213b, #03162a) !important;
    border: 1px solid rgba(0, 190, 255, .72) !important;
    box-shadow: 0 8px 22px rgba(0,0,0,.24) !important;
    text-decoration: none !important;
    cursor: pointer !important;
    transition: .25s !important;
}

#healthServices .service-card:hover {
    transform: translateY(-5px) !important;
    border-color: #35d9ff !important;
    box-shadow: 0 12px 28px rgba(0,174,255,.18) !important;
}

#healthServices .service-image {
    width: 100% !important;
    height: 70% !important;
    min-height: 0 !important;
    flex: 0 0 70% !important;
    overflow: hidden !important;
    padding: 0 !important;
    margin: 0 !important;
    background: #061a30 !important;
}

#healthServices .service-image img {
    display: block !important;
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    object-position: center 20% !important;
}

#healthServices .service-info {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow: hidden !important;
    padding: 7px 10px 23px !important;
    box-sizing: border-box !important;
}

#healthServices .service-info h3 {
    color: #f4fbff !important;
    font-size: 19px !important;
    line-height: 1.5 !important;
    margin: 0 0 4px !important;
    font-weight: 900 !important;
}

#healthServices .service-info p { display: none !important; }

#healthServices .doctor-name {
    display: block !important;
    color: #35d9ff !important;
    font-size: 15px !important;
    font-weight: 800 !important;
    margin-top: 4px !important;
    line-height: 1.5 !important;
}

#healthServices .service-arrow {
    position: absolute !important;
    left: 6px !important;
    bottom: 5px !important;
    width: 19px !important;
    height: 19px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 50% !important;
    background: #35d9ff !important;
    color: #03223b !important;
}

/* لوحة تفاصيل القسم */

.health-panel {
    margin: 22px 0;
    padding: 22px;
    background: linear-gradient(160deg, #06213b, #03162a);
    border: 1px solid rgba(53,217,255,.5);
    border-radius: 18px;
    color: #eaf7ff;
    box-shadow: 0 8px 24px rgba(0,0,0,.2);
}

.health-panel h2,
.health-panel h3 { color: #f4fbff; }

.panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}

.back-btn {
    border: 0;
    border-radius: 10px;
    padding: 10px 15px;
    background: #35d9ff;
    color: #03223b;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.info-card {
    background: rgba(255,255,255,.035);
    border: 1px solid rgba(53,217,255,.2);
    border-radius: 13px;
    padding: 16px;
    min-width: 0;
}

.info-card h3 {
    font-size: 17px;
    margin: 0 0 10px;
}

.info-card p {
    color: #b8cfe0;
    line-height: 1.8;
    margin: 6px 0;
    font-size: 13px;
}

.empty-note {
    color: #b8cfe0;
    padding: 20px;
    text-align: center;
}

.health-note {
    margin-top: 18px;
    padding: 15px;
    border-radius: 12px;
    background: linear-gradient(90deg, #04182d, #082943);
    border: 1px solid rgba(53,217,255,.45);
    border-right: 4px solid #35d9ff;
    color: #c6e4f6;
    line-height: 1.8;
}

.focused-health-page .center-column > .medical-banner,
.focused-health-page .center-column > .section-heading {
    display: none !important;
}

.focused-health-page .page-layout { display: block !important; }

.focused-health-page .center-column {
    width: 100% !important;
    max-width: none !important;
}

/* المستشفيات */

.hospital-tools {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 12px;
    margin: 18px 0;
}

.hospital-tools input,
.hospital-tools select {
    width: 100%;
    padding: 13px;
    border-radius: 11px;
    border: 1px solid rgba(53,217,255,.35);
    background: #041b30;
    color: white;
    outline: none;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
}

.hospital-tools select option {
    background: #08233a;
    color: white;
}

.hospital-count {
    margin-bottom: 16px;
    padding: 13px;
    border-radius: 11px;
    background: rgba(53,217,255,.07);
    border: 1px solid rgba(53,217,255,.22);
    color: #35d9ff;
    font-size: 14px;
    font-weight: bold;
    line-height: 1.8;
}

.hospital-count span {
    color: #b8cfe0;
    font-weight: normal;
}

.hospital-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 13px;
}

.hospital-item {
    padding: 17px;
    border-radius: 14px;
    background: linear-gradient(145deg, #0a2b46, #041a2e);
    border: 1px solid rgba(53,217,255,.25);
    transition: .25s;
    min-width: 0;
}

.hospital-item:hover {
    transform: translateY(-3px);
    border-color: #35d9ff;
    box-shadow: 0 8px 20px rgba(0,0,0,.2);
}

.hospital-item-top {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
}

.hospital-symbol {
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    color: #35d9ff;
    background: rgba(53,217,255,.12);
    font-size: 22px;
}

.hospital-title h3 {
    color: #f4fbff;
    font-size: 16px;
    line-height: 1.7;
    margin: 0 0 4px;
}

.hospital-title p {
    color: #b8cfe0;
    font-size: 13px;
    margin: 0;
}

.hospital-type {
    display: inline-block;
    padding: 5px 11px;
    border-radius: 20px;
    background: rgba(53,217,255,.1);
    color: #35d9ff;
    font-size: 12px;
    margin-bottom: 13px;
}

.hospital-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.hospital-actions a {
    flex: 1 1 145px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 10px 8px;
    border-radius: 9px;
    text-decoration: none;
    text-align: center;
    font-size: 12px;
    font-weight: bold;
    transition: .2s;
}

.hospital-map-btn {
    background: #35d9ff;
    color: #03223b;
}

.hospital-site-btn {
    color: #eaf7ff;
    background: #123954;
    border: 1px solid rgba(53,217,255,.45);
}

.hospital-no-site {
    flex: 1 1 145px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    padding: 10px 8px;
    border-radius: 9px;
    color: #9bb6c9;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.12);
    font-size: 12px;
    text-align: center;
}

.hospital-actions a:hover { filter: brightness(1.12); }

.hospital-data-warning {
    display: flex;
    gap: 10px;
    margin-top: 17px;
    padding: 13px;
    border-radius: 11px;
    border-right: 4px solid #35d9ff;
    background: rgba(53,217,255,.06);
    color: #b8cfe0;
    font-size: 12px;
    line-height: 1.9;
}

.hospital-data-warning i { color: #35d9ff; }

/* نموذج حجز موعد المستشفى */
.hospital-book-btn {
    width: 100%;
    margin-top: 10px;
    padding: 11px;
    border: 0;
    border-radius: 9px;
    background: linear-gradient(90deg,#35d9ff,#19a9d2);
    color: #03223b;
    font-family: inherit;
    font-weight: 900;
    cursor: pointer;
}

.hospital-book-btn:hover { filter: brightness(1.1); }

.booking-box {
    display: none;
    margin-top: 22px;
    padding: 20px;
    border-radius: 15px;
    background: #041b30;
    border: 1px solid rgba(53,217,255,.5);
}

.booking-box.open { display: block; }

.booking-box h3 {
    color: #35d9ff;
    margin: 0 0 15px;
}

.booking-form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 12px;
}

.booking-form-grid label {
    display: block;
    color: #cce7f5;
    font-size: 13px;
}

.booking-form-grid input,
.booking-form-grid select,
.booking-form-grid textarea {
    width: 100%;
    margin-top: 6px;
    padding: 12px;
    box-sizing: border-box;
    border: 1px solid rgba(53,217,255,.3);
    border-radius: 9px;
    background: #082943;
    color: #fff;
    font: inherit;
    outline: none;
}

.booking-form-grid textarea {
    min-height: 85px;
    resize: vertical;
}

.booking-full { grid-column: 1 / -1; }

.booking-submit {
    margin-top: 14px;
    padding: 12px 22px;
    border: 0;
    border-radius: 9px;
    background: #35d9ff;
    color: #03223b;
    font: inherit;
    font-weight: 900;
    cursor: pointer;
}

.booking-message {
    margin: 14px 0;
    padding: 13px;
    border-radius: 10px;
    line-height: 1.8;
    color: #eaf7ff;
    background: rgba(53,217,255,.1);
    border: 1px solid rgba(53,217,255,.4);
}

.booking-message.success {
    border-color: #36d98b;
    background: rgba(54,217,139,.1);
}

.booking-warning {
    color: #a9c8d9;
    font-size: 12px;
    line-height: 1.8;
    margin-top: 12px;
}

@media(max-width: 1250px) {
    #healthServices.services-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }
}

@media(max-width: 1050px) {
    .sidebar { width: 220px !important; }

    .main-content {
        margin-right: 220px !important;
        margin-left: 35px !important;
        width: calc(100% - 255px) !important;
    }

    #healthServices.services-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media(max-width: 700px) {
    .sidebar {
        position: relative !important;
        width: 100% !important;
        height: auto !important;
        right: auto !important;
        left: auto !important;
    }

    .main-content {
        margin: 0 !important;
        width: 100% !important;
    }

    .medical-banner {
        flex-direction: column;
        padding: 22px 15px;
        gap: 12px;
    }

    .medical-banner-text h2 { font-size: 21px; }
    .medical-banner-text p { font-size: 15px; }

    .hospital-tools,
    .hospital-grid {
        grid-template-columns: 1fr;
    }

    #healthServices.services-grid,
    .info-grid,
    .booking-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .booking-full { grid-column: 1 / -1; }
}

@media(max-width: 420px) {
    #healthServices.services-grid,
    .info-grid,
    .booking-form-grid {
        grid-template-columns: 1fr !important;
    }

    .booking-full { grid-column: auto; }
}


/* نافذة تفاصيل د. عرفات */
.doctor-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 5000;
    background: rgba(0, 8, 18, .82);
    padding: 22px;
    overflow-y: auto;
    align-items: center;
    justify-content: center;
}
.doctor-modal.show { display: flex; }
.doctor-modal-content {
    width: min(850px, 100%);
    max-height: 92vh;
    overflow-y: auto;
    position: relative;
    padding: 26px;
    border-radius: 20px;
    background: linear-gradient(155deg, #082943, #03162a);
    border: 1px solid rgba(53,217,255,.65);
    box-shadow: 0 18px 60px rgba(0,0,0,.55);
    color: #eaf7ff;
}
.doctor-modal-close {
    position: sticky;
    top: 0;
    float: left;
    z-index: 2;
    width: 38px;
    height: 38px;
    border: 0;
    border-radius: 50%;
    background: #35d9ff;
    color: #03223b;
    font-size: 23px;
    font-weight: bold;
    cursor: pointer;
}
.doctor-modal-title { color: #35d9ff; font-size: 25px; margin: 5px 0 15px; }
.doctor-modal-details {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 12px;
    margin: 18px 0;
}
.doctor-detail {
    background: rgba(255,255,255,.045);
    border: 1px solid rgba(53,217,255,.2);
    border-radius: 12px;
    padding: 13px;
    color: #c8dfed;
    min-width: 0;
}
.doctor-detail i { color: #35d9ff; margin-left: 7px; }
.doctor-detail a { color: #35d9ff; text-decoration: none; }
.doctor-booking-area {
    margin-top: 18px;
    padding: 18px;
    border-radius: 14px;
    background: rgba(0,0,0,.16);
    border: 1px solid rgba(53,217,255,.25);
}
.doctor-booking-area h3 { color: #35d9ff; margin-bottom: 12px; }
.doctor-booking-area label { display:block; color:#d7eaf5; margin:10px 0 6px; }
.doctor-booking-area input {
    width:100%; box-sizing:border-box; padding:12px; border-radius:9px;
    border:1px solid rgba(53,217,255,.35); background:#041b30; color:#fff;
    font:inherit;
}
.doctor-slots {
    display:grid; grid-template-columns:repeat(auto-fit,minmax(90px,1fr));
    gap:8px; margin:12px 0;
}
.doctor-slot {
    display:flex !important; align-items:center; justify-content:center;
    min-height:42px; margin:0 !important; padding:8px;
    border:1px solid #35d9ff; border-radius:8px;
    color:#35d9ff !important; cursor:pointer;
    background:rgba(53,217,255,.07);
}
.doctor-slot input { width:auto; margin-left:6px; }
.doctor-slot.taken {
    color:#e9a1aa !important; border-color:#9a4b56;
    background:rgba(154,75,86,.18); cursor:not-allowed;
}
.doctor-submit {
    width:100%; padding:13px; border:0; border-radius:9px;
    background:#35d9ff; color:#03223b; font:inherit;
    font-weight:900; cursor:pointer; margin-top:10px;
}
.doctor-status {
    padding:12px; margin:12px 0; border-radius:9px;
    background:rgba(53,217,255,.1); border:1px solid rgba(53,217,255,.4);
    color:#eaf7ff;
}
.doctor-status.success { border-color:#36d98b; color:#8af0bb; }
.doctor-login-link { color:#35d9ff; font-weight:bold; }
@media(max-width:600px) {
    .doctor-modal { padding:10px; }
    .doctor-modal-content { padding:17px; }
    .doctor-modal-details { grid-template-columns:1fr; }
    .doctor-modal-title { font-size:21px; }
}

</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">
            <i class="fa-solid fa-city"></i>
        </div>

        <h2>SMART CITY</h2>
        <span>A Better Tomorrow</span>
    </div>

    <nav class="side-menu">

        <a href="index.php">
            <i class="fa-solid fa-house"></i>
            <span>الرئيسية</span>
        </a>

        <a href="residential.php">
            <i class="fa-solid fa-house-chimney"></i>
            <span>المنطقة السكنية</span>
        </a>

        <a href="healthcare.php" class="active">
            <i class="fa-solid fa-heart-pulse"></i>
            <span>المنطقة الصحية</span>
        </a>

        <a href="education.php">
            <i class="fa-solid fa-graduation-cap"></i>
            <span>منطقة التعليم</span>
        </a>

        <a href="transportation.php">
            <i class="fa-solid fa-car"></i>
            <span>النقل والمرور</span>
        </a>

        <a href="commercial.php">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>المنطقة التجارية</span>
        </a>

        <a href="environmental.php">
            <i class="fa-solid fa-leaf"></i>
            <span>المنطقة البيئية</span>
        </a>

        <a href="emergency.php">
            <i class="fa-solid fa-shield-halved"></i>
            <span>الأمن والطوارئ</span>
        </a>

        <a href="city-center.php">
            <i class="fa-solid fa-building-columns"></i>
            <span>مركز المدينة</span>
        </a>

        <div class="menu-line"></div>

        <a href="map.php">
            <i class="fa-solid fa-map"></i>
            <span>خريطة المدينة</span>
        </a>

        <a href="notifications.php" class="notification-link">
            <i class="fa-solid fa-bell"></i>
            <span>الإشعارات</span>
            <b>3</b>
        </a>

        <a href="profile.php">
            <i class="fa-solid fa-user"></i>
            <span>الملف الشخصي</span>
        </a>

        <a href="settings.php">
            <i class="fa-solid fa-gear"></i>
            <span>الإعدادات</span>
        </a>

        <a href="logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>تسجيل الخروج</span>
        </a>

    </nav>

    <div class="sidebar-footer">
        <strong>مدينتنا.. مستقبل أفضل</strong>
        <small>Our City .. A Smarter Tomorrow</small>
    </div>

</aside>

<main class="main-content">

    <header class="topbar">

        <div class="search-box">
            <input
                type="text"
                id="healthSearch"
                placeholder="ابحث عن خدمة صحية..."
            >
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>

        <div class="top-actions">

            <div class="top-notification">
                <i class="fa-regular fa-bell"></i>
                <span>3</span>
            </div>

            <div class="language">
                <i class="fa-solid fa-globe"></i>
                <span>AR</span>
            </div>

            <div class="user-info">
                <div>
                    <strong><?= e($userName) ?></strong>
                    <small><?= e($userRole) ?></small>
                </div>

                <div class="user-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>

        </div>

    </header>

    <section class="page-layout <?= $activeSection !== "" ? "focused-health-page" : "" ?>">

        <div class="center-column">

            <section class="medical-banner">

                <div class="medical-banner-icon">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>

                <div class="medical-banner-text">
                    <h2>صحتك أولويتنا</h2>

                    <p>
                        الطب رسالة إنسانية، والأمل يبدأ بابتسامة وصحة أفضل.
                    </p>

                    <span>Your Health Is Our Priority</span>
                </div>

            </section>

            <div class="section-heading">
                <div>
                    <h2>خدمات المنطقة الصحية</h2>
                    <span></span>
                </div>

                <p>كل ما تحتاجه لصحتك في مكان واحد</p>
            </div>

            <?php if ($activeSection === ""): ?>

                <section class="services-grid" id="healthServices">

                    <?php foreach ($sections as $key => $section): ?>

                        <a
href="<?= isset($doctorSectionKeys[$key]) ? 'healthcare.php?doctor=' . e($doctorSectionKeys[$key]) . '#doctorModal' : ($key === 'hospitals' ? 'hospitals.php' : ($key === 'pharmacies' ? 'https://www.ppa.ps/PPAMS/Reports/PharmacyListReportPublic.php' : 'healthcare.php?section=' . e($key) . '#sectionContent')) ?>"
target="<?= $key === 'pharmacies' ? '_blank' : '_self' ?>"
<?= isset($doctorSectionKeys[$key]) ? 'data-open-doctor="' . e($doctorSectionKeys[$key]) . '"' : '' ?>
class="service-card"
                            data-search="<?= e($section[0] . " " . $section[4]) ?>"
                        >

                            <div class="service-image">
                                <img
                                    src="<?= e($section[3]) ?>"
                                    alt="<?= e($section[0]) ?>"
                                    onerror="this.style.display='none';this.parentElement.style.background='linear-gradient(135deg,#07365a,#03162a)'"
                                >
                            </div>

                            <div class="service-info">
                                <h3><?= e($section[0]) ?></h3>

                                <?php if (!empty($section[4])): ?>
                                    <span class="doctor-name">
                                        <i class="fa-solid fa-user-doctor"></i>
                                        <?= e($section[4]) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="service-arrow">
                                <i class="fa-solid fa-arrow-left"></i>
                            </div>

                        </a>

                    <?php endforeach; ?>

                </section>

                <p id="noHealthResults" class="empty-note" style="display:none">
                    لا توجد خدمات مطابقة لبحثك.
                </p>

            <?php else: ?>

                <section class="health-panel" id="sectionContent">

                    <div class="panel-heading">

                        <h2>
                            <i class="fa-solid <?= e($sections[$activeSection][2]) ?>"></i>
                            <?= e($sections[$activeSection][0]) ?>
                        </h2>

                        <a class="back-btn" href="healthcare.php">
                            <i class="fa-solid fa-arrow-right"></i>
                            العودة للأقسام
                        </a>

                    </div>

                    <?php if ($activeSection === "hospitals"): ?>

                        <p>
                            تعرّفي على المستشفيات في نابلس ومحافظات الضفة الغربية،
                            وشاهدي مواقعها وروابطها الإلكترونية الرسمية عند توفرها.
                        </p>

                        <div class="hospital-tools">

                            <input
                                type="search"
                                id="hospitalSearch"
                                placeholder="ابحثي باسم المستشفى أو المحافظة..."
                            >

                            <select id="hospitalCity">
                                <option value="">جميع المحافظات</option>

                                <?php
                                $hospitalCities = [
                                    "نابلس", "جنين", "طوباس", "طولكرم",
                                    "قلقيلية", "سلفيت", "رام الله والبيرة",
                                    "أريحا", "القدس", "بيت لحم", "الخليل"
                                ];

                                foreach ($hospitalCities as $city):
                                ?>
                                    <option value="<?= e($city) ?>">
                                        <?= e($city) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="hospital-count">
                            <i class="fa-solid fa-hospital"></i>
                            عدد المنشآت المدرجة: <?= count($hospitalData) ?>
                            <span>— القائمة الأولية تحتاج إلى مراجعة بيانات التشغيل والتصنيف.</span>
                        </div>

                        <div class="hospital-grid" id="hospitalGrid">

                            <?php foreach ($hospitalData as $hospital):

                                $mapUrl = "https://www.google.com/maps/search/?api=1&query="
                                        . urlencode($hospital[3]);

                            ?>

                                <article
                                    class="hospital-item"
                                    data-name="<?= e($hospital[0]) ?>"
                                    data-city="<?= e($hospital[1]) ?>"
                                >

                                    <div class="hospital-item-top">

                                        <div class="hospital-symbol">
                                            <i class="fa-solid fa-hospital"></i>
                                        </div>

                                        <div class="hospital-title">

                                            <h3><?= e($hospital[0]) ?></h3>

                                            <p>
                                                <i class="fa-solid fa-location-dot"></i>
                                                <?= e($hospital[1]) ?>
                                            </p>

                                        </div>

                                    </div>

                                    <span class="hospital-type">
                                        <?= e($hospital[2]) ?>
                                    </span>

                                    <div class="hospital-actions">

                                        <a
                                            class="hospital-map-btn"
                                            href="<?= e($mapUrl) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <i class="fa-solid fa-map-location-dot"></i>
                                            عرض على الخريطة
                                        </a>

                                        <?php if (!empty($hospital[4])): ?>

                                            <a
                                                class="hospital-site-btn"
                                                href="<?= e($hospital[4]) ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <i class="fa-solid fa-globe"></i>
                                                الموقع الرسمي للمستشفى
                                            </a>

                                        <?php else: ?>

                                            <span class="hospital-no-site">
                                                <i class="fa-solid fa-circle-info"></i>
                                                لا يتوفر موقع رسمي مؤكد
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                    <button type="button" class="hospital-book-btn" onclick="openHospitalBooking(<?= json_encode($hospital[0], JSON_UNESCAPED_UNICODE) ?>)">
                                        <i class="fa-regular fa-calendar-check"></i>
                                        احجزي موعداً في هذا المستشفى
                                    </button>

                                </article>

                            <?php endforeach; ?>

                        </div>
                                                <p
                            id="hospitalNoResults"
                            class="empty-note"
                            style="display:none;"
                        >
                            لا توجد مستشفيات مطابقة للبحث.
                        </p>

                        <div class="hospital-data-warning">
                            <i class="fa-solid fa-circle-info"></i>

                            <span>
                                روابط الخرائط تفتح البحث باسم المستشفى وليست إحداثيات GPS مؤكدة.
                                زر الموقع الرسمي يظهر فقط للمستشفيات التي توفرنا على رابط رسمي.
                                باقي البيانات تحتاج إلى مراجعة قبل اعتمادها نهائياً.
                            </span>
                        </div>

                        <!-- رسالة نتيجة الحجز -->
                        <?php if ($bookingMessage !== ""): ?>
                            <div class="booking-message <?= $bookingSuccess ? 'success' : '' ?>">
                                <i class="fa-solid <?= $bookingSuccess ? 'fa-circle-check' : 'fa-circle-info' ?>"></i>
                                <?= e($bookingMessage) ?>
                            </div>
                        <?php endif; ?>

                        <!-- نموذج حجز موعد -->
                        <div class="booking-box" id="bookingBox">

                            <h3>
                                <i class="fa-regular fa-calendar-check"></i>
                                حجز موعد طبي
                            </h3>

                            <p>
                                المستشفى المختار:
                                <strong id="selectedHospitalName" style="color:#35d9ff;"></strong>
                            </p>

                            <?php if ($user_id <= 0): ?>

                                <div class="booking-message">
                                    <i class="fa-solid fa-lock"></i>
                                    يجب تسجيل الدخول بحساب المواطن حتى تتمكني من إرسال طلب الحجز.
                                    <br>
                                    <a href="login.php" style="color:#35d9ff;font-weight:bold;">
                                        تسجيل الدخول الآن
                                    </a>
                                </div>

                            <?php else: ?>

                                <form method="POST" action="healthcare.php?section=hospitals#bookingBox">

                                    <input type="hidden" name="action" value="book_hospital">

                                    <input
                                        type="hidden"
                                        name="hospital_name"
                                        id="bookingHospitalInput"
                                        value=""
                                    >

                                    <div class="booking-form-grid">

                                        <label>
                                            التخصص الطبي *
                                            <select name="specialty" required>
                                                <option value="">اختاري التخصص</option>
                                                <option value="طب عام">طب عام</option>
                                                <option value="طب الأطفال">طب الأطفال</option>
                                                <option value="أمراض القلب">أمراض القلب</option>
                                                <option value="العظام والمفاصل">العظام والمفاصل</option>
                                                <option value="العيون">العيون</option>
                                                <option value="الأسنان">الأسنان</option>
                                                <option value="النسائية والتوليد">النسائية والتوليد</option>
                                                <option value="الأنف والأذن والحنجرة">الأنف والأذن والحنجرة</option>
                                                <option value="الأعصاب">الأعصاب</option>
                                                <option value="الجراحة العامة">الجراحة العامة</option>
                                            </select>
                                        </label>

                                        <label>
                                            الطبيب *
                                            <select name="doctor_name" required>
                                                <option value="">اختاري الطبيب</option>
                                                <option value="أول طبيب متاح في التخصص">
                                                    أول طبيب متاح في التخصص
                                                </option>
                                                <option value="لا يوجد اختيار محدد">
                                                    لا يوجد اختيار محدد
                                                </option>
                                            </select>
                                        </label>

                                        <label>
                                            اسم المريض *
                                            <input
                                                type="text"
                                                name="patient_name"
                                                placeholder="أدخلي اسم المريض"
                                                required
                                            >
                                        </label>

                                        <label>
                                            رقم الهاتف *
                                            <input
                                                type="tel"
                                                name="phone"
                                                placeholder="05xxxxxxxx"
                                                required
                                            >
                                        </label>

                                        <label>
                                            تاريخ الموعد *
                                            <input
                                                type="date"
                                                name="appointment_date"
                                                min="<?= date('Y-m-d') ?>"
                                                required
                                            >
                                        </label>

                                        <label>
                                            وقت الموعد *
                                            <select name="appointment_time" required>
                                                <option value="">اختاري الوقت</option>
                                                <option value="09:00">09:00 صباحاً</option>
                                                <option value="10:00">10:00 صباحاً</option>
                                                <option value="11:00">11:00 صباحاً</option>
                                                <option value="12:00">12:00 ظهراً</option>
                                                <option value="13:00">01:00 ظهراً</option>
                                                <option value="14:00">02:00 ظهراً</option>
                                            </select>
                                        </label>

                                        <label class="booking-full">
                                            سبب الزيارة
                                            <textarea
                                                name="reason"
                                                placeholder="اكتبي سبب الزيارة أو الأعراض إن وجدت..."
                                            ></textarea>
                                        </label>

                                    </div>

                                    <button type="submit" class="booking-submit">
                                        <i class="fa-solid fa-calendar-check"></i>
                                        إرسال طلب الحجز
                                    </button>

                                </form>

                            <?php endif; ?>


                        </div>

                    <?php else: ?>

                        <div class="info-grid">

                            <?php foreach (($placeholderData[$activeSection] ?? []) as $item): ?>

                                <article class="info-card">

                                    <h3><?= e($item[0]) ?></h3>

                                    <p>
                                        <i class="fa-solid fa-circle-info"></i>
                                        <?= e($item[1]) ?>
                                    </p>

                                    <p><?= e($item[2]) ?></p>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                    <div class="health-note">
                        <i class="fa-solid fa-circle-info"></i>
                        سيتم إضافة بيانات التواصل ومواعيد العمل والخدمات التفصيلية بعد التحقق منها.
                    </div>

                </section>

            <?php endif; ?>

        </div>

    </section>


<!-- نافذة موحدة لمعلومات وحجز الأطباء -->
<div class="doctor-modal <?= ($doctorModalOpen || isset($_GET["doctor"])) ? "show" : "" ?>" id="doctorModal" aria-hidden="<?= ($doctorModalOpen || isset($_GET["doctor"])) ? "false" : "true" ?>">
    <div class="doctor-modal-content" role="dialog" aria-modal="true" aria-labelledby="doctorModalTitle">
        <button type="button" class="doctor-modal-close" id="closeDoctorModal" aria-label="إغلاق">&times;</button>
        <h2 class="doctor-modal-title" id="doctorModalTitle"><i class="fa-solid fa-user-doctor"></i> <?= e($doctor["name"]) ?></h2>
        <p style="color:#c8dfed;"><?= e($doctor["specialty"]) ?></p>
        <div class="doctor-modal-details">
            <div class="doctor-detail"><i class="fa-solid fa-phone"></i> الهاتف:
                <?php if ($doctor["phone"] !== ""): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $doctor["phone"])) ?>"><?= e($doctor["phone"]) ?></a><?php else: ?>غير متوفر ضمن البيانات المرسلة<?php endif; ?>
            </div>
            <div class="doctor-detail"><i class="fa-solid fa-location-dot"></i> العنوان: <?= e($doctor["address"]) ?></div>
            <div class="doctor-detail"><i class="fa-solid fa-clock"></i> الدوام: <?= e($doctor["hours"]) ?></div>
            <div class="doctor-detail"><i class="fa-solid fa-users"></i> السعة التقديرية: <?= (int)$doctor["capacity"] ?> مريضاً يومياً، بفاصل <?= (int)$doctor["interval"] ?> دقيقة بين المواعيد.</div>
            <?php if ($doctor["name"] === "د. خليل عيسى"): ?>
                <div class="doctor-detail" style="grid-column:1/-1"><i class="fa-solid fa-circle-info"></i> رقم الهاتف المعروض هو رقم العيادة الخاصة، وليس رقم المستشفى.</div>
            <?php endif; ?>
        </div>
        <?php if ($doctorMessage !== ""): ?><div class="doctor-status <?= $doctorSuccess ? 'success' : '' ?>"><?= e($doctorMessage) ?></div><?php endif; ?>
        <div class="doctor-booking-area">
            <h3><i class="fa-regular fa-calendar-check"></i> حجز موعد</h3>
            <form method="GET" action="healthcare.php" style="margin-bottom:15px;">
                <input type="hidden" name="doctor" value="<?= e($selectedDoctorKey) ?>">
                <label for="doctorDate">اختاري تاريخ الموعد</label>
                <input type="date" id="doctorDate" name="doctor_date" min="<?= date('Y-m-d') ?>" value="<?= e($doctorSelectedDate) ?>" onchange="this.form.submit()">
                <?php if (!empty($doctor["locations"])): ?>
                    <label for="doctorLocation">مكان الحجز</label>
                    <select id="doctorLocation" name="doctor_location" onchange="this.form.submit()" style="width:100%;padding:12px;border-radius:9px;background:#041b30;color:#fff;border:1px solid rgba(53,217,255,.35);font:inherit;">
                        <?php foreach ($doctor["locations"] as $locKey => $loc): ?><option value="<?= e($locKey) ?>" <?= $doctorLocation === $locKey ? 'selected' : '' ?>><?= e($loc["label"]) ?></option><?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </form>
            <?php if (!$doctorIsAvailableDay): ?>
                <div class="doctor-status">لا توجد عيادة لهذا الطبيب في التاريخ/المكان المختار. اختاري يوماً آخر أو مكاناً آخر.</div>
            <?php else: ?>
                <div class="doctor-status">
                    مكان الموعد: <?= e($doctorSchedule["label"]) ?><br>
                    المواعيد المحجوزة: <?= $doctorBookedCount ?> من <?= (int)$doctor["capacity"] ?> — المواعيد المتاحة: <?= $doctorAvailableCount ?>
                </div>
                <?php if ($doctorAvailableCount <= 0): ?>
                    <div class="doctor-status">اكتملت حجوزات هذا اليوم. يرجى اختيار تاريخ آخر.</div>
                <?php elseif ($user_id <= 0): ?>
                    <div class="doctor-status">يجب تسجيل الدخول بحساب المواطن قبل الحجز.<br><a class="doctor-login-link" href="login.php">تسجيل الدخول الآن</a></div>
                <?php else: ?>
                    <form method="POST" action="healthcare.php?doctor=<?= e($selectedDoctorKey) ?>&doctor_date=<?= e($doctorSelectedDate) ?>&doctor_location=<?= e($doctorLocation) ?>#doctorModal">
                        <input type="hidden" name="action" value="book_doctor">
                        <input type="hidden" name="doctor_key" value="<?= e($selectedDoctorKey) ?>">
                        <input type="hidden" name="doctor_location" value="<?= e($doctorLocation) ?>">
                        <input type="hidden" name="doctor_appointment_date" value="<?= e($doctorSelectedDate) ?>">
                        <label for="doctorPatientName">الاسم الكامل</label>
                        <input type="text" id="doctorPatientName" name="doctor_patient_name" maxlength="150" required placeholder="أدخل الاسم الكامل">
                        <label for="doctorNationalId">رقم الهوية</label>
                        <input type="number" id="doctorNationalId" name="doctor_national_id" inputmode="numeric" pattern="[0-9]{9,10}" minlength="9" maxlength="10" required placeholder="9 أو 10 أرقام">
                        <label>اختاري الموعد المتاح</label>
                        <div class="doctor-slots">
                            <?php foreach ($doctorSlots as $slot): ?>
                                <?php $taken = in_array($slot, $doctorBookedTimes, true); ?>
                                <?php if ($taken): ?><div class="doctor-slot taken"><i class="fa-solid fa-lock"></i> <?= e($slot) ?> — محجوز</div>
                                <?php else: ?><label class="doctor-slot"><input type="radio" name="doctor_appointment_time" value="<?= e($slot) ?>" required><?= e($slot) ?></label><?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="doctor-submit"><i class="fa-solid fa-calendar-check"></i> تأكيد حجز الموعد</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</main>

<script>

/* البحث في الأقسام الصحية */

const healthSearch = document.getElementById("healthSearch");

if (healthSearch) {

    const cards = document.querySelectorAll("#healthServices .service-card");
    const noResults = document.getElementById("noHealthResults");

    healthSearch.addEventListener("input", function () {

        const q = this.value.trim().toLocaleLowerCase("ar");
        let count = 0;

        cards.forEach(card => {

            const match = (card.dataset.search || "")
                .toLocaleLowerCase("ar").includes(q);

            card.style.display = match ? "" : "none";

            if (match) count++;

        });

        if (noResults) {
            noResults.style.display = count ? "none" : "block";
        }

    });

}


/* البحث والتصفية في المستشفيات */

const hospitalSearch = document.getElementById("hospitalSearch");
const hospitalCity = document.getElementById("hospitalCity");

if (hospitalSearch && hospitalCity) {

    const hospitalCards = document.querySelectorAll(".hospital-item");
    const hospitalNoResults = document.getElementById("hospitalNoResults");

    function filterHospitals() {

        const query = hospitalSearch.value.trim().toLocaleLowerCase("ar");
        const selectedCity = hospitalCity.value;

        let visibleCount = 0;

        hospitalCards.forEach(card => {

            const name = (card.dataset.name || "").toLocaleLowerCase("ar");
            const city = card.dataset.city || "";

            const matchesText =
                name.includes(query) ||
                city.toLocaleLowerCase("ar").includes(query);

            const matchesCity =
                selectedCity === "" || city === selectedCity;

            const show = matchesText && matchesCity;

            card.style.display = show ? "" : "none";

            if (show) visibleCount++;

        });

        if (hospitalNoResults) {
            hospitalNoResults.style.display =
                visibleCount ? "none" : "block";
        }

    }

    hospitalSearch.addEventListener("input", filterHospitals);
    hospitalCity.addEventListener("change", filterHospitals);

}


/* فتح نموذج حجز المستشفى */

function openHospitalBooking(hospitalName) {

    const bookingBox = document.getElementById("bookingBox");
    const selectedHospitalName = document.getElementById("selectedHospitalName");
    const bookingHospitalInput = document.getElementById("bookingHospitalInput");

    if (!bookingBox) return;

    if (selectedHospitalName) {
        selectedHospitalName.textContent = hospitalName;
    }

    if (bookingHospitalInput) {
        bookingHospitalInput.value = hospitalName;
    }

    bookingBox.classList.add("open");

    bookingBox.scrollIntoView({
        behavior: "smooth",
        block: "start"
    });

}


/* فتح النموذج تلقائياً عند وجود نتيجة حجز */

<?php if ($bookingMessage !== ""): ?>

document.addEventListener("DOMContentLoaded", function () {

    const bookingBox = document.getElementById("bookingBox");

    if (bookingBox) {

        bookingBox.classList.add("open");

        bookingBox.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });

    }

});

<?php endif; ?>


/* فتح وإغلاق نافذة تفاصيل الطبيب المحدد */
(function () {
    const modal = document.getElementById("doctorModal");
    const closeBtn = document.getElementById("closeDoctorModal");
    function openDoctorModal(key) {
        if (!modal) return;
        // تحميل نفس الصفحة مع مفتاح الطبيب حتى تظهر بياناته وحجوزاته الصحيحة
        // افتحي نافذة الطبيب فوق الصفحة الرئيسية مباشرة، دون المرور بصفحة القسم.
        window.location.href = "healthcare.php?doctor=" + encodeURIComponent(key) + "#doctorModal";
    }
    function closeDoctorModal() {
        if (!modal) return;
        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
        window.history.replaceState({}, document.title, "healthcare.php");
    }
    document.querySelectorAll("[data-open-doctor]").forEach(card => {
        card.addEventListener("click", function (event) {
            event.preventDefault();
            openDoctorModal(this.getAttribute("data-open-doctor"));
        });
    });
    if (closeBtn) closeBtn.addEventListener("click", closeDoctorModal);
    if (modal) {
        modal.addEventListener("click", event => { if (event.target === modal) closeDoctorModal(); });
        if (modal.classList.contains("show")) document.body.style.overflow = "hidden";
    }
    document.addEventListener("keydown", event => { if (event.key === "Escape") closeDoctorModal(); });
})();
</script>

</body>
</html>