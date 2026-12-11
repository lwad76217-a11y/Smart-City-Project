<?php

session_start();

$conn = new mysqli("localhost", "root", "", "smartcity");

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// الحصول على رقم العقار من الرابط
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;


// إذا لم يتم تحديد عقار
if ($id <= 0) {
    die("لم يتم تحديد العقار.");
}


// جلب العقار من قاعدة البيانات
$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();


// التأكد من وجود العقار
if ($result->num_rows === 0) {
    die("العقار غير موجود.");
}


$property = $result->fetch_assoc();


// بيانات العقار
$title = htmlspecialchars($property["title"]);
$location = htmlspecialchars($property["location"]);
$type = htmlspecialchars($property["type"]);
$status = htmlspecialchars($property["status"]);
$image = htmlspecialchars($property["image"]);

$price = number_format((float)$property["price"], 2);


// إغلاق الاستعلام
$stmt->close();

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $title; ?> | Smart City
    </title>


    <!-- Font Awesome -->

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
            font-family: Arial, sans-serif;
            background: #06111b;
            color: #ffffff;
            min-height: 100vh;
        }


        .page {
            max-width: 1200px;
            margin: auto;
            padding: 35px;
        }


        /* العودة */

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #35d9ff;
            margin-bottom: 25px;
            font-size: 16px;
            transition: .3s;
        }


        .back-btn:hover {
            color: #ffffff;
            transform: translateX(4px);
        }


        /* البطاقة الرئيسية */

        .details-container {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            gap: 30px;

            background: #0b1b28;

            border: 1px solid rgba(53, 217, 255, .18);

            border-radius: 25px;

            padding: 25px;

            box-shadow:
                0 20px 60px rgba(0, 0, 0, .35);
        }


        /* الصورة */

        .property-image {
            position: relative;

            height: 500px;

            border-radius: 20px;

            overflow: hidden;
        }


        .property-image img {
            width: 100%;
            height: 100%;

            object-fit: cover;

            transition: transform .5s;
        }


        .property-image:hover img {
            transform: scale(1.03);
        }


        /* الحالة */

        .status {
            position: absolute;

            top: 20px;
            right: 20px;

            padding: 9px 18px;

            border-radius: 30px;

            background: #35d9ff;

            color: #031018;

            font-weight: bold;

            box-shadow:
                0 5px 20px rgba(53, 217, 255, .25);
        }


        /* المعلومات */

        .property-info {
            padding: 20px;

            display: flex;
            flex-direction: column;
            justify-content: center;
        }


        .small-title {
            color: #35d9ff;

            font-size: 14px;

            margin-bottom: 12px;
        }


        .property-info h1 {
            font-size: 36px;

            margin-bottom: 15px;

            line-height: 1.4;
        }


        .location {
            color: #a9bac7;

            margin-bottom: 25px;

            font-size: 17px;
        }


        .location i {
            color: #35d9ff;

            margin-left: 7px;
        }


        /* المعلومات */

        .info-grid {
            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 15px;

            margin-bottom: 25px;
        }


        .info-box {
            background: #102534;

            border: 1px solid rgba(53, 217, 255, .12);

            padding: 18px;

            border-radius: 15px;

            transition: .3s;
        }


        .info-box:hover {
            border-color: rgba(53, 217, 255, .35);

            transform: translateY(-2px);
        }


        .info-box i {
            color: #35d9ff;

            font-size: 20px;

            margin-bottom: 10px;
        }


        .info-box span {
            display: block;

            color: #8fa5b3;

            font-size: 13px;

            margin-bottom: 5px;
        }


        .info-box strong {
            font-size: 16px;
        }


        /* السعر */

        .price-box {
            border-top: 1px solid rgba(255, 255, 255, .08);

            padding-top: 20px;

            margin-top: 5px;
        }


        .price-label {
            color: #8fa5b3;

            font-size: 14px;
        }


        .price {
            color: #35d9ff;

            font-size: 32px;

            font-weight: bold;

            margin-top: 5px;
        }


        .price small {
            font-size: 15px;

            color: #8fa5b3;
        }


        /* زر الطلب */

        .request-btn {
            margin-top: 25px;

            width: 100%;

            padding: 16px;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    #35d9ff,
                    #1686ad
                );

            color: #031018;

            font-size: 17px;

            font-weight: bold;

            cursor: pointer;

            text-decoration: none;

            text-align: center;

            display: block;

            transition: .3s;
        }


        .request-btn:hover {
            transform: translateY(-3px);

            box-shadow:
                0 10px 30px rgba(53, 217, 255, .25);
        }


        /* الوصف */

        .description {
            margin-top: 30px;

            background: #0b1b28;

            border: 1px solid rgba(53, 217, 255, .12);

            border-radius: 20px;

            padding: 25px;
        }


        .description h2 {
            color: #35d9ff;

            margin-bottom: 15px;
        }


        .description p {
            color: #a9bac7;

            line-height: 1.9;

            font-size: 16px;
        }


        /* Responsive */

        @media (max-width: 850px) {

            .details-container {
                grid-template-columns: 1fr;
            }


            .property-image {
                height: 350px;
            }


            .property-info h1 {
                font-size: 28px;
            }

        }


        @media (max-width: 500px) {

            .page {
                padding: 15px;
            }


            .info-grid {
                grid-template-columns: 1fr;
            }


            .property-image {
                height: 280px;
            }


            .property-info {
                padding: 10px;
            }


            .property-info h1 {
                font-size: 24px;
            }

        }

    </style>

</head>


<body>


<div class="page">


    <!-- العودة إلى العقارات -->

    <a
        href="real-estate.php"
        class="back-btn"
    >

        <i class="fa-solid fa-arrow-right"></i>

        العودة إلى العقارات

    </a>


    <!-- تفاصيل العقار -->

    <div class="details-container">


        <!-- =========================
             صورة العقار
        ========================== -->

        <div class="property-image">

            <img
                src="images/<?php echo $image; ?>"
                alt="<?php echo $title; ?>"
            >


            <span class="status">

                <?php echo $status; ?>

            </span>

        </div>


        <!-- =========================
             معلومات العقار
        ========================== -->

        <div class="property-info">


            <div class="small-title">

                <i class="fa-solid fa-building"></i>

                تفاصيل العقار

            </div>


            <h1>

                <?php echo $title; ?>

            </h1>


            <p class="location">

                <i class="fa-solid fa-location-dot"></i>

                <?php echo $location; ?>

            </p>


            <!-- المعلومات -->

            <div class="info-grid">


                <div class="info-box">

                    <i class="fa-solid fa-building"></i>

                    <span>
                        نوع العقار
                    </span>

                    <strong>

                        <?php echo $type; ?>

                    </strong>

                </div>


                <div class="info-box">

                    <i class="fa-solid fa-circle-check"></i>

                    <span>
                        الحالة
                    </span>

                    <strong>

                        <?php echo $status; ?>

                    </strong>

                </div>


                <div class="info-box">

                    <i class="fa-solid fa-location-dot"></i>

                    <span>
                        الموقع
                    </span>

                    <strong>

                        <?php echo $location; ?>

                    </strong>

                </div>


                <div class="info-box">

                    <i class="fa-solid fa-city"></i>

                    <span>
                        المدينة
                    </span>

                    <strong>

                        المدينة الذكية

                    </strong>

                </div>


            </div>


            <!-- السعر -->

            <div class="price-box">

                <div class="price-label">

                    السعر

                </div>


                <div class="price">

                    $<?php echo $price; ?>


                    <?php if ($status === "للإيجار"): ?>

                        <small>
                            / شهر
                        </small>

                    <?php endif; ?>

                </div>

            </div>


            <!-- =========================
                 طلب العقار
            ========================== -->

            <?php
            /*
             * المدينة متاحة للزوار بدون تسجيل دخول.
             * عند محاولة تنفيذ عملية شخصية مثل طلب العقار:
             * - المستخدم المسجل ينتقل إلى صفحة الطلب.
             * - الزائر ينتقل إلى صفحة تسجيل الدخول.
             */

            if (isset($_SESSION["user_id"])) {
                $requestLink = "property-request.php?id=" . $id;
            } else {
                $requestLink = "login.php";
            }
            ?>

            <a
                href="<?php echo $requestLink; ?>"
                class="request-btn"
            >

                <i class="fa-solid fa-paper-plane"></i>

                طلب هذا العقار

            </a>


        </div>


    </div>


    <!-- =========================
         وصف العقار
    ========================== -->

    <section class="description">

        <h2>

            <i class="fa-solid fa-circle-info"></i>

            عن العقار

        </h2>


        <p>

            هذا العقار متاح ضمن منظومة العقارات في المدينة الذكية.
            يمكنك الاطلاع على بيانات العقار وموقعه وحالته وسعره
            من خلال منصة المدينة الذكية، وإرسال طلب للاستفسار
            أو التقدم للحصول على العقار.

        </p>

    </section>


</div>


</body>

</html>


<?php

$conn->close();

?>